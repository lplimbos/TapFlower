<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Models\Waiter;
use App\Support\CardCode;
use App\Support\VisitToken;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SurveyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function restaurant(): Restaurant
    {
        return Restaurant::where('slug', 'tunaazul')->firstOrFail();
    }

    private function question(string $key): SurveyQuestion
    {
        return $this->restaurant()->questions()->where('key', $key)->firstOrFail();
    }

    private function token(TestResponse $page): string
    {
        preg_match('/var TOKEN = ("[^"]+");/', $page->getContent(), $m);
        $this->assertNotEmpty($m, 'page has a visit token');

        return json_decode($m[1]);
    }

    /** @return list<int> question ids shown on the page */
    private function shown(TestResponse $page): array
    {
        preg_match_all('/data-q="(\d+)"/', $page->getContent(), $m);

        return array_map('intval', $m[1]);
    }

    /** A different diner each time (their own phone): repeat loads from one phone continue one visit. */
    private function diner(): static
    {
        static $n = 0;

        return $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.(++$n % 250 + 1)]);
    }

    private function setMode(string $mode, int $percent = 100, bool $comment = false): void
    {
        $this->restaurant()->update(['survey_settings' => ['mode' => $mode, 'percent' => $percent, 'comment' => $comment]]);
    }

    // ---- Modes ---------------------------------------------------------------------

    public function test_rotate_mode_gives_each_visit_the_next_main_question(): void
    {
        $main = $this->restaurant()->questions()->where('group', 'main')->orderBy('position')->pluck('id')->all();
        $followup = $this->restaurant()->questions()->where('group', 'followup')->orderBy('position')->pluck('id')->all();
        $this->assertCount(6, $main);
        $this->assertCount(2, $followup);

        $seen = [];
        for ($i = 0; $i < 7; $i++) {
            $ids = $this->shown($this->diner()->get('/tunaazul'));
            $this->assertCount(1, array_intersect($ids, $followup), 'one follow-up question, not all of them');
            $mainShown = array_values(array_intersect($ids, $main));
            $this->assertCount(1, $mainShown);
            $seen[] = $mainShown[0];
        }
        $this->assertSame([...$main, $main[0]], $seen); // round robin, wraps around
    }

    public function test_rotate_mode_also_shows_one_optional_question_and_pairs_each_with_every_main_one(): void
    {
        $r = $this->restaurant();
        $main = $r->questions()->where('group', 'main')->orderBy('position')->pluck('id')->all();
        $followup = $r->questions()->where('group', 'followup')->orderBy('position')->pluck('id')->all();

        $pairs = [];
        for ($i = 0; $i < count($main) * count($followup); $i++) {
            $page = $this->diner()->get('/tunaazul');
            $ids = $this->shown($page);
            $this->assertCount(2, $ids, 'one main + one optional question');
            $this->assertContains($ids[0], $main);
            $this->assertContains($ids[1], $followup);
            $this->assertSame($ids, VisitToken::read($this->token($page))['q'], 'only the shown questions can be answered');
            $pairs[] = implode('-', $ids);
        }
        $this->assertCount(count($main) * count($followup), array_unique($pairs));

        // One main question left (or none): the optional ones still come one at a time, in turns.
        foreach ([1, 0] as $left) {
            $r->questions()->where('group', 'main')->whereNotIn('id', array_slice($main, 0, $left))->update(['active' => false]);
            $a = $this->shown($this->diner()->get('/tunaazul'));
            $b = $this->shown($this->diner()->get('/tunaazul'));
            $this->assertCount($left + 1, $a);
            $this->assertCount($left + 1, $b);
            $this->assertEqualsCanonicalizing($followup, [end($a), end($b)]);
        }
    }

    public function test_reload_in_rotate_mode_keeps_the_same_optional_question(): void
    {
        $this->restaurant()->update(['survey_rotation' => 6]); // second optional question's turn
        $diner = $this->diner();
        $page = $diner->get('/tunaazul');
        $sid = VisitToken::read($this->token($page))['sid'];
        $this->assertSame($this->question('since_when')->id, $this->shown($page)[1]);
        $this->assertSame($this->shown($page), $this->shown($diner->get("/tunaazul?v={$sid}")));
    }

    public function test_full_off_and_percent_modes(): void
    {
        $this->setMode('full');
        $this->assertCount(8, $this->shown($this->diner()->get('/tunaazul')));

        $this->setMode('off');
        $page = $this->diner()->get('/tunaazul');
        $this->assertSame([], $this->shown($page));
        $page->assertDontSee('id="survey"', false)
            ->assertSee('data-review="google"', false)
            ->assertSee('Avisar al gerente directamente'); // always offered

        $this->setMode('percent', 0);
        $this->assertSame([], $this->shown($this->diner()->get('/tunaazul')));
        $this->setMode('percent', 100);
        $this->assertCount(8, $this->shown($this->diner()->get('/tunaazul')));
    }

    public function test_comment_box_follows_the_setting(): void
    {
        // Tuna Azul has no comment question of its own; add one like the default template's.
        SurveyQuestion::create(['restaurant_id' => $this->restaurant()->id, 'key' => 'comment', 'type' => 'text', 'group' => 'comment',
            'prompt' => ['es' => '¿Algo más?', 'en' => 'Anything else?'], 'position' => 99]);
        $comment = $this->question('comment')->id;

        $this->setMode('full', comment: false);
        $this->assertNotContains($comment, $this->shown($this->get('/tunaazul')));
        $this->setMode('full', comment: true);
        $this->assertContains($comment, $this->shown($this->get('/tunaazul')));
    }

    // ---- Answers -------------------------------------------------------------------

    public function test_answers_are_stored_with_the_card_waiter_and_branch_at_tap_time(): void
    {
        $r = $this->restaurant();
        $olas = $r->branches()->where('slug', 'olas-altas')->first();
        $waiter = Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $olas->id, 'name' => 'Ana']);
        $card = Card::create(['code' => CardCode::generate()]);
        $card->assignTo($r, $waiter);
        $this->setMode('full');

        $token = $this->token($this->get("/c/{$card->code}?n"));
        $how = $this->question('how_found');

        $this->postJson('/s/answers', ['token' => $token, 'answers' => [
            ['q' => $this->question('food_taste')->id, 'v' => 4],
            ['q' => $this->question('waiter_intro')->id, 'v' => 'no'],
            ['q' => $how->id, 'v' => 'other', 'other' => 'Un amigo del hotel'],
        ]])->assertOk()->assertExactJson(['ok' => true]);

        $this->assertSame(3, SurveyAnswer::count());
        foreach (SurveyAnswer::all() as $a) {
            $this->assertSame([$r->id, $olas->id, $card->id, $waiter->id], array_map('intval', [$a->restaurant_id, $a->branch_id, $a->card_id, $a->waiter_id]));
        }
        $this->assertSame(4, (int) SurveyAnswer::where('question_id', $this->question('food_taste')->id)->value('value_int'));
        $this->assertSame(0, (int) SurveyAnswer::where('question_id', $this->question('waiter_intro')->id)->value('value_int'));
        $other = SurveyAnswer::where('question_id', $how->id)->first();
        $this->assertSame(['other', 'Un amigo del hotel'], [$other->value_text, $other->value_other]);

        // Reassigning the card later doesn't rewrite history.
        $card->assignTo($r);
        $this->assertSame($waiter->id, (int) SurveyAnswer::first()->waiter_id);
    }

    public function test_answering_again_updates_instead_of_duplicating(): void
    {
        $this->setMode('full');
        $token = $this->token($this->get('/tunaazul'));
        $q = $this->question('cleanliness')->id;
        $this->postJson('/s/answers', ['token' => $token, 'answers' => [['q' => $q, 'v' => 2]]])->assertOk();
        $this->postJson('/s/answers', ['token' => $token, 'answers' => [['q' => $q, 'v' => 3]]])->assertOk();
        $this->assertSame(1, SurveyAnswer::count());
        $this->assertSame(3, (int) SurveyAnswer::first()->value_int);
    }

    public function test_rejects_bad_tokens_unshown_questions_and_bad_values(): void
    {
        $token = $this->token($this->get('/tunaazul')); // rotate: one main question shown
        $shown = $this->shown($this->get('/tunaazul'));  // (another visit; different question)
        $notShownInFirst = collect($this->restaurant()->questions()->where('group', 'main')->pluck('id'))
            ->first(fn ($id) => ! in_array($id, VisitToken::read($token)['q'], true));

        $this->postJson('/s/answers', ['token' => 'nope', 'answers' => [['q' => $shown[0], 'v' => 5]]])->assertStatus(422);
        $this->postJson('/s/answers', ['token' => $token, 'answers' => [['q' => $notShownInFirst, 'v' => 5]]])->assertStatus(422);

        $this->setMode('full');
        $full = $this->token($this->get('/tunaazul'));
        foreach ([
            [$this->question('food_taste')->id, 6],
            [$this->question('food_taste')->id, 0],
            [$this->question('food_taste')->id, '3.5'],
            [$this->question('waiter_intro')->id, 'maybe'],
            [$this->question('how_found')->id, 'carrier-pigeon'],
        ] as [$q, $v]) {
            $this->postJson('/s/answers', ['token' => $full, 'answers' => [['q' => $q, 'v' => $v]]])->assertStatus(422);
        }
        $this->assertSame(0, SurveyAnswer::count());

        // Token for another restaurant can't answer this one's questions.
        $other = Restaurant::create(['slug' => 'otro', 'name' => 'Otro']);
        $forged = VisitToken::issue(['r' => $other->id, 'b' => null, 'c' => null, 'w' => null, 'q' => [$this->question('food_taste')->id], 'l' => 'es']);
        $this->postJson('/s/answers', ['token' => $forged, 'answers' => [['q' => $this->question('food_taste')->id, 'v' => 5]]])->assertStatus(422);
    }

    public function test_expired_tokens_are_rejected(): void
    {
        $this->setMode('full');
        $token = $this->token($this->get('/tunaazul'));
        $this->travel(13)->hours();
        $this->postJson('/s/answers', ['token' => $token, 'answers' => [['q' => $this->question('food_taste')->id, 'v' => 5]]])->assertStatus(422);
    }

    // ---- No review gating ----------------------------------------------------------

    public function test_review_links_do_not_depend_on_survey_answers(): void
    {
        $this->setMode('full');
        $q = $this->question('food_taste')->id;
        $reviewBlock = fn (TestResponse $page) => preg_match('/<section class="section" id="reviews".*?<\/section>/s', $page->getContent(), $m) ? $m[0] : null;

        $low = $this->get('/tunaazul');
        $high = $this->get('/tunaazul');
        $lowResponse = $this->postJson('/s/answers', ['token' => $this->token($low), 'answers' => [['q' => $q, 'v' => 1]]]);
        $highResponse = $this->postJson('/s/answers', ['token' => $this->token($high), 'answers' => [['q' => $q, 'v' => 5]]]);

        // The server answers a 1/5 and a 5/5 identically: nothing for the page to act on.
        $this->assertSame($highResponse->getContent(), $lowResponse->getContent());

        // Review links and "tell the manager" sit side by side for everyone.
        foreach ([$low, $high] as $page) {
            $block = $reviewBlock($page);
            $this->assertNotNull($block);
            $this->assertStringContainsString('https://g.page/r/Ceb9uR15XGUEEAE/review', $block);
            $this->assertStringContainsString('UserReviewEdit-g150793-d26724927', $block);
            $this->assertStringContainsString('manager-open', $block);
        }

        // After a 1/5, the next visit still shows every review link.
        $this->get('/tunaazul')->assertSee('data-review="google"', false)->assertSee('data-review="tripadvisor"', false);

        // The page's script never touches the review links.
        $script = $low->getContent();
        $this->assertDoesNotMatchRegularExpression('/data-review|#reviews|getElementById\(.reviews.\)/', substr($script, strpos($script, 'var TOKEN')));
    }

    // ---- Tell the manager ----------------------------------------------------------

    public function test_manager_message_is_stored_with_optional_contact(): void
    {
        $token = $this->token($this->get('/tunaazul'));

        $this->postJson('/s/manager', ['token' => $token, 'message' => 'La sopa llegó fría', 'name' => 'Laura', 'phone' => '+52 322 000 0000'])
            ->assertOk()->assertExactJson(['ok' => true]);
        $m = ManagerMessage::sole();
        $this->assertSame(['La sopa llegó fría', 'Laura', '+52 322 000 0000', null], [$m->message, $m->contact_name, $m->contact_phone, $m->contact_email]);
        $this->assertSame($this->restaurant()->defaultBranch()->id, (int) $m->branch_id);
        $this->assertSame(64, strlen($m->ip_hash));

        // Anonymous is fine; empty message isn't; bad email isn't.
        $this->postJson('/s/manager', ['token' => $token, 'message' => 'Todo bien'])->assertOk();
        $this->postJson('/s/manager', ['token' => $token, 'message' => ''])->assertStatus(422);
        $this->postJson('/s/manager', ['token' => $token, 'message' => 'x', 'email' => 'not-an-email'])->assertStatus(422);
        $this->postJson('/s/manager', ['token' => 'forged', 'message' => 'x'])->assertStatus(422);

        // Honeypot filled (a bot): accepted silently, not stored.
        $this->postJson('/s/manager', ['token' => $token, 'message' => 'buy now', 'website' => 'http://spam'])->assertOk();
        $this->assertSame(2, ManagerMessage::count());
    }

    public function test_manager_messages_are_rate_limited(): void
    {
        $token = $this->token($this->get('/tunaazul'));
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/s/manager', ['token' => $token, 'message' => "m{$i}"])->assertOk();
        }
        $this->postJson('/s/manager', ['token' => $token, 'message' => 'm6'])->assertStatus(429);

        // Another diner on the same Wi-Fi (same IP) is not blocked by the first one's limit.
        $neighbour = $this->token($this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14) Mobile')->get('/tunaazul'));
        $this->postJson('/s/manager', ['token' => $neighbour, 'message' => 'El baño no tiene papel'])->assertOk();
    }

    // ---- Privacy -------------------------------------------------------------------

    public function test_diner_pages_set_no_session_or_csrf_cookie(): void
    {
        $card = Card::create(['code' => CardCode::generate()]);
        $card->assignTo($this->restaurant());

        foreach (['/tunaazul', "/c/{$card->code}?n", '/privacidad'] as $url) {
            $this->get($url)->assertOk()
                ->assertCookieMissing(config('session.cookie'))
                ->assertCookieMissing('XSRF-TOKEN');
        }
        $token = $this->token($this->get('/tunaazul'));
        $this->postJson('/s/manager', ['token' => $token, 'message' => 'hola'])
            ->assertOk()->assertCookieMissing(config('session.cookie'));
    }
}
