<?php

namespace Tests\Feature;

use App\Console\Commands\SendAlerts;
use App\Mail\VisitAlert;
use App\Models\Alert;
use App\Models\Card;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Restaurant;
use App\Models\SurveyQuestion;
use App\Models\Waiter;
use App\Support\CardCode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TrackingAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';
    private const ANDROID = 'Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';
    private const ALERTS_TO = 'alertas@example.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->restaurant()->update([
            'alert_email' => self::ALERTS_TO,
            'survey_settings' => ['mode' => 'full', 'percent' => 100, 'comment' => false],
        ]);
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

        return json_decode($m[1]);
    }

    private function card(?Waiter $waiter = null): Card
    {
        $card = Card::create(['code' => CardCode::generate()]);
        $card->assignTo($this->restaurant(), $waiter);

        return $card;
    }

    private function phone(string $ua = self::IPHONE, string $ip = '203.0.113.10'): static
    {
        return $this->withHeader('User-Agent', $ua)->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    private static function ints(iterable $values): array
    {
        return collect($values)->map(fn ($v) => $v === null ? null : (int) $v)->all();
    }

    // ---- Events --------------------------------------------------------------------

    public function test_tap_scan_and_visit_are_recorded_with_who_held_the_card(): void
    {
        $r = $this->restaurant();
        $olas = $r->branches()->where('slug', 'olas-altas')->first();
        $ana = Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $olas->id, 'name' => 'Ana']);
        $card = $this->card($ana);

        $this->phone(self::IPHONE, '203.0.113.10')->get("/c/{$card->code}?n")->assertOk();
        $this->phone(self::ANDROID, '203.0.113.11')->get("/c/{$card->code}?q")->assertOk();
        $this->phone(self::IPHONE, '203.0.113.12')->get('/tunaazul')->assertOk();

        $events = Event::orderBy('id')->get();
        $this->assertSame(['tap', 'scan', 'visit'], $events->pluck('type')->all());
        $this->assertSame(['nfc', 'qr', null], $events->pluck('source')->all());
        $this->assertSame([$card->id, $card->id, null], self::ints($events->pluck('card_id')));
        $this->assertSame([$ana->id, $ana->id, null], self::ints($events->pluck('waiter_id')));
        $this->assertSame([$olas->id, $olas->id, $r->defaultBranch()->id], self::ints($events->pluck('branch_id')));
        $this->assertSame(['ios', 'android', 'ios'], $events->pluck('meta')->pluck('device')->all());

        // Privacy: hashes only.
        foreach ($events as $e) {
            $this->assertSame(64, strlen($e->ip_hash));
            $this->assertStringNotContainsString('203.0.113', json_encode($e->getAttributes()));
        }
    }

    public function test_a_card_link_without_a_marker_counts_as_a_chip_tap(): void
    {
        $r = $this->restaurant();
        $ana = Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $r->defaultBranch()->id, 'name' => 'Ana']);
        $card = $this->card($ana);

        // A chip locked without the ?n, then a reload of that page: one tap, on the card's waiter.
        $page = $this->phone(self::IPHONE, '203.0.113.10')->get("/c/{$card->code}")->assertOk();
        $this->phone(self::IPHONE, '203.0.113.10')->get("/c/{$card->code}?v=".$this->visitId($page))->assertOk();
        // The same card's QR is still a scan, and the restaurant's own link is still a link visit.
        $this->phone(self::ANDROID, '203.0.113.11')->get("/c/{$card->code}?q")->assertOk();
        $this->phone(self::IPHONE, '203.0.113.12')->get('/tunaazul')->assertOk();
        // Written in lowercase: the redirect lands on the canonical link and counts the same way.
        $lower = '/c/'.strtolower($card->code);
        $this->phone(self::ANDROID, '203.0.113.13')->get($lower)->assertRedirect("/c/{$card->code}");
        $this->phone(self::ANDROID, '203.0.113.13')->followingRedirects()->get($lower)->assertOk();

        $events = Event::orderBy('id')->get();
        $this->assertSame(['tap', 'scan', 'visit', 'tap'], $events->pluck('type')->all());
        $this->assertSame(['nfc', 'qr', null, 'nfc'], $events->pluck('source')->all());
        $this->assertSame([$ana->id, $ana->id, null, $ana->id], self::ints($events->pluck('waiter_id')));
    }

    public function test_bots_link_previews_and_prefetches_are_not_counted_and_get_no_survey(): void
    {
        $card = $this->card();
        $this->restaurant()->update(['survey_settings' => ['mode' => 'rotate']]);

        foreach ([
            'WhatsApp/2.24.1.76 A',
            'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'TelegramBot (like TwitterBot)',
            '',
        ] as $ua) {
            $this->phone($ua)->get("/c/{$card->code}?n")->assertOk()->assertDontSee('id="survey"', false);
        }
        $this->phone()->withHeader('Sec-Purpose', 'prefetch;prerender')->get("/c/{$card->code}?n")->assertOk();

        $this->assertSame(0, Event::count());
        $this->assertSame(0, (int) $this->restaurant()->fresh()->survey_rotation);
    }

    private function visitId(TestResponse $page): ?string
    {
        preg_match('/var VISIT = ("[^"]+"|null);/', $page->getContent(), $m);

        return json_decode($m[1]);
    }

    public function test_double_reads_within_seconds_collapse(): void
    {
        $card = $this->card();
        $other = $this->card();

        $first = $this->phone()->get("/c/{$card->code}?n");
        $second = $this->phone()->get("/c/{$card->code}?n");    // chip read twice: collapsed
        $this->phone()->get("/c/{$card->code}?q");              // scanned the QR right after: same visit
        $this->phone()->get("/c/{$other->code}?n");             // a different card: counted
        $this->phone(self::ANDROID)->get("/c/{$card->code}?n"); // a different phone on the same wifi: counted
        $this->assertSame(3, Event::count());
        $this->assertSame($this->visitId($first), $this->visitId($second), 'the collapsed page continues the same visit');
    }

    public function test_two_iphones_at_one_table_count_as_two_visits(): void
    {
        // Same Wi-Fi IP and the same iPhone browser string: only the page's own visit id tells them apart.
        $this->restaurant()->update(['survey_settings' => ['mode' => 'rotate', 'percent' => 100, 'comment' => false]]);
        $card = $this->card();
        $a = $this->phone()->get("/c/{$card->code}?n");
        $this->travel(20)->seconds();
        $b = $this->phone()->get("/c/{$card->code}?n");
        $this->assertSame(2, Event::count());
        $this->assertNotSame($this->visitId($a), $this->visitId($b));
        $this->assertSame(2, (int) $this->restaurant()->fresh()->survey_rotation);
    }

    public function test_a_reload_continues_the_visit_with_the_same_question(): void
    {
        $this->restaurant()->update(['survey_settings' => ['mode' => 'rotate', 'percent' => 100, 'comment' => false]]);
        $card = $this->card();
        $page = $this->phone()->get("/c/{$card->code}?n");
        $vid = $this->visitId($page);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $vid);
        $page->assertSee('history.replaceState', false);
        preg_match('/data-q="([0-9]+)"/', $page->getContent(), $q1);
        $this->assertSame(1, (int) $this->restaurant()->fresh()->survey_rotation);

        // Ten minutes later the diner reloads (the address now carries ?v=): no new visit, same question.
        $this->travel(10)->minutes();
        $again = $this->phone()->get("/c/{$card->code}?n=&v={$vid}");
        $this->assertSame(1, Event::count());
        $this->assertSame(1, (int) $this->restaurant()->fresh()->survey_rotation);
        $this->assertSame($vid, $this->visitId($again));
        preg_match('/data-q="([0-9]+)"/', $again->getContent(), $q2);
        $this->assertSame($q1[1] ?? null, $q2[1] ?? null);

        // Answers given after the reload belong to the same visit.
        $this->assertSame($vid, \App\Support\VisitToken::read($this->token($again))['sid']);

        // The link shared to a friend's phone (other IP): a visit of its own.
        $this->phone(self::IPHONE, '198.51.100.7')->get("/c/{$card->code}?n=&v={$vid}");
        $this->assertSame(2, Event::count());

        // Hours later the same address counts again.
        $this->travel(4)->hours();
        $this->phone()->get("/c/{$card->code}?n=&v={$vid}");
        $this->assertSame(3, Event::count());

        // Bots and the admin preview get no visit id.
        $this->assertNull($this->visitId($this->phone('facebookexternalhit/1.1')->get("/c/{$card->code}?n")));
    }

    public function test_clicks_are_recorded_against_the_visit(): void
    {
        $waiter = Waiter::create(['restaurant_id' => $this->restaurant()->id, 'name' => 'Luis']);
        $card = $this->card($waiter);
        $token = $this->token($this->phone()->get("/c/{$card->code}?q"));

        foreach (['review:google', 'menu', 'social:instagram', 'directions:olas-altas', 'manager_open'] as $target) {
            $this->phone()->postJson('/s/event', ['token' => $token, 'target' => $target])->assertNoContent();
        }
        $this->phone()->postJson('/s/event', ['token' => $token, 'target' => 'review:google'])->assertNoContent(); // double click: collapsed
        $this->phone()->postJson('/s/event', ['token' => $token, 'target' => '<script>'])->assertStatus(422);
        $this->phone()->postJson('/s/event', ['token' => 'forged', 'target' => 'menu'])->assertStatus(422);
        $this->phone('WhatsApp/2.24')->postJson('/s/event', ['token' => $token, 'target' => 'menu'])->assertNoContent(); // bot: ignored

        $clicks = Event::where('type', 'click')->orderBy('id')->get();
        $this->assertSame(['review:google', 'menu', 'social:instagram', 'directions:olas-altas', 'manager_open'], $clicks->pluck('target')->all());
        $view = Event::where('type', 'scan')->sole();
        foreach ($clicks as $c) {
            $this->assertSame($view->session_token, $c->session_token);
            $this->assertSame($waiter->id, (int) $c->waiter_id);
        }
    }

    public function test_anonymous_phone_id_is_stored_hashed_on_the_visit_and_its_clicks(): void
    {
        $card = $this->card();
        $page = $this->phone()->get("/c/{$card->code}?q");
        $page->assertSee("localStorage.getItem('tf_d')", false)->assertSee(json_encode(url('/s/device')), false);
        $token = $this->token($page);
        $id = str_repeat('ab12', 8);

        $this->phone()->postJson('/s/device', ['token' => $token, 'd' => $id])->assertNoContent();
        $this->phone()->postJson('/s/device', ['token' => $token, 'd' => 'not-a-phone-id'])->assertStatus(422);
        $this->phone()->postJson('/s/device', ['token' => 'forged', 'd' => $id])->assertStatus(422);

        $view = Event::where('type', 'scan')->sole();
        $this->assertSame(Event::hashDevice($id), $view->device_hash);
        $this->assertSame(64, strlen($view->device_hash));
        $this->assertStringNotContainsString($id, $view->device_hash); // only the salted hash is kept

        // A second id for the same visit doesn't replace the first; a bot can't set one.
        $this->phone()->postJson('/s/device', ['token' => $token, 'd' => str_repeat('cd34', 8)])->assertNoContent();
        $this->assertSame(Event::hashDevice($id), $view->fresh()->device_hash);

        $other = $this->token($this->phone(self::ANDROID, '198.51.100.7')->get("/c/{$card->code}?n"));
        $this->phone('WhatsApp/2.24')->postJson('/s/device', ['token' => $other, 'd' => $id])->assertNoContent();
        $this->assertNull(Event::where('type', 'tap')->sole()->device_hash);

        // Clicks carry it too; a malformed one is simply left out.
        $this->phone()->postJson('/s/event', ['token' => $token, 'target' => 'review:google', 'd' => $id])->assertNoContent();
        $this->phone()->postJson('/s/event', ['token' => $token, 'target' => 'menu', 'd' => 'x'])->assertNoContent();
        $this->assertSame([Event::hashDevice($id), null], Event::where('type', 'click')->orderBy('id')->pluck('device_hash')->all());
    }

    public function test_every_link_on_the_page_is_tracked(): void
    {
        $html = $this->phone()->get('/tunaazul')->getContent();
        foreach (['menu', 'review:google', 'review:tripadvisor', 'social:instagram', 'directions:versalles',
            'directions:olas-altas', 'call:olas-altas', 'manager_open'] as $target) {
            $this->assertStringContainsString('data-track="'.$target.'"', $html);
        }
    }

    // ---- Alerts --------------------------------------------------------------------

    private function answer(string $token, string $key, mixed $v): void
    {
        $this->phone()->postJson('/s/answers', ['token' => $token, 'answers' => [['q' => $this->question($key)->id, 'v' => $v]]])->assertOk();
    }

    public function test_low_rating_and_manager_message_from_one_visit_send_one_email(): void
    {
        Mail::fake();
        $ana = Waiter::create(['restaurant_id' => $this->restaurant()->id, 'branch_id' => $this->restaurant()->defaultBranch()->id, 'name' => 'Ana']);
        $card = $this->card($ana);
        $token = $this->token($this->phone()->get("/c/{$card->code}?n"));

        $this->answer($token, 'food_taste', 2);
        $this->answer($token, 'waiter_intro', 'no');
        $this->phone()->postJson('/s/manager', ['token' => $token, 'message' => 'El pescado llegó frío', 'name' => 'Diner', 'email' => 'diner@example.test'])->assertOk();
        $this->assertSame(2, Alert::where('status', 'pending')->count());

        // Not before the grace period.
        $this->artisan('tapflower:send-alerts')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travel(4)->minutes();
        $this->artisan('tapflower:send-alerts')->assertSuccessful();

        Mail::assertSent(VisitAlert::class, 1);
        Mail::assertSent(VisitAlert::class, function (VisitAlert $mail) use ($card) {
            $a = $mail->alert;

            return $mail->hasTo(self::ALERTS_TO)
                && $mail->hasReplyTo('diner@example.test')
                && $mail->subjectLine() === 'Tuna Azul · Versalles · Calificación baja 2/5 + Mensaje para el gerente'
                && $a['waiter'] === 'Ana' && $a['card'] === $card->code && $a['via'] === 'chip NFC'
                && $a['low'] === [['question' => '¿Sabor de sus alimentos?', 'score' => 2]]
                && $a['messages'][0]['text'] === 'El pescado llegó frío'
                && in_array(['question' => '¿El mesero se presentó con su nombre?', 'answer' => 'No'], $a['others'], true);
        });
        $this->assertSame(2, Alert::where('status', 'sent')->count());
        $this->assertNotNull(ManagerMessage::sole()->alerted_at);

        // Nothing is sent twice.
        $this->artisan('tapflower:send-alerts');
        Mail::assertSent(VisitAlert::class, 1);
    }

    public function test_rating_and_message_seconds_apart_still_send_one_email(): void
    {
        // Found on staging: the rating's grace period ended before the message's, so the visit got
        // two emails (the second repeating the rating).
        Mail::fake();
        $token = $this->token($this->phone()->get('/tunaazul'));
        $this->answer($token, 'food_taste', 1);
        $this->travel(20)->seconds();
        $this->phone()->postJson('/s/manager', ['token' => $token, 'message' => 'Tardaron mucho'])->assertOk();

        $this->travel(170)->seconds(); // rating ready, message not yet
        $this->artisan('tapflower:send-alerts');
        Mail::assertNothingSent();

        $this->travel(30)->seconds();  // both ready
        $this->artisan('tapflower:send-alerts');
        $this->travel(5)->minutes();
        $this->artisan('tapflower:send-alerts');

        Mail::assertSent(VisitAlert::class, 1);
        Mail::assertSent(VisitAlert::class, fn (VisitAlert $m) => $m->alert['low'] && $m->alert['messages']);
        $this->assertSame(['sent', 'sent'], Alert::orderBy('id')->pluck('status')->all());
    }

    public function test_no_alert_for_good_ratings_or_a_no_on_the_waiter_introduction(): void
    {
        Mail::fake();
        $token = $this->token($this->phone()->get('/tunaazul'));
        $this->answer($token, 'food_taste', 3);
        $this->answer($token, 'cleanliness', 5);
        $this->answer($token, 'waiter_intro', 'no'); // goes in the report, not an alert

        $this->assertSame(0, Alert::count());
        $this->travel(5)->minutes();
        $this->artisan('tapflower:send-alerts');
        Mail::assertNothingSent();
    }

    public function test_rating_raised_during_the_grace_period_is_not_reported(): void
    {
        Mail::fake();
        $token = $this->token($this->phone()->get('/tunaazul'));
        $this->answer($token, 'food_taste', 1);
        $this->answer($token, 'food_taste', 4); // mis-tap corrected

        $this->travel(5)->minutes();
        $this->artisan('tapflower:send-alerts');
        Mail::assertNothingSent();
        $this->assertSame('cancelled', Alert::sole()->status);
    }

    public function test_failed_sends_are_retried_then_given_up(): void
    {
        $token = $this->token($this->phone()->get('/tunaazul'));
        $this->phone()->postJson('/s/manager', ['token' => $token, 'message' => 'Hola'])->assertOk();
        $this->travel(5)->minutes();

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $this->artisan('tapflower:send-alerts')->assertSuccessful();
        $this->assertSame(1, (int) Alert::sole()->attempts);

        // Retries wait longer each time: nothing again within the first 5 minutes.
        $this->travel(4)->minutes();
        $this->artisan('tapflower:send-alerts')->assertSuccessful();
        $this->assertSame(1, (int) Alert::sole()->attempts);

        // Every minute for a day (what the cron does): 8 tries spread over ~16 hours, then it stops.
        for ($i = 0; $i < 24 * 12; $i++) {
            $this->travel(5)->minutes();
            $this->artisan('tapflower:send-alerts');
        }
        $alert = Alert::sole();
        $this->assertSame('failed', $alert->status);
        $this->assertSame(SendAlerts::MAX_ATTEMPTS, (int) $alert->attempts);
        $this->assertStringContainsString('SMTP down', $alert->error);
        $this->assertNull(ManagerMessage::sole()->alerted_at);

        // The restaurant's dashboard says so.
        $owner = \App\Models\User::create(['name' => 'Dueña', 'email' => 'duena@example.test', 'active' => true]);
        $owner->restaurants()->attach($this->restaurant()->id, ['role' => 'owner']);
        $this->actingAs($owner)->get('/admin/r/tunaazul')->assertOk()->assertSee('Un aviso por correo no se pudo enviar');
    }

    public function test_mail_back_within_hours_still_delivers_the_alert(): void
    {
        $token = $this->token($this->phone()->get('/tunaazul'));
        $this->phone()->postJson('/s/manager', ['token' => $token, 'message' => 'Hola'])->assertOk();
        $this->travel(5)->minutes();

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        for ($i = 0; $i < 6 * 12; $i++) {   // six hours down
            $this->artisan('tapflower:send-alerts');
            $this->travel(5)->minutes();
        }
        $this->assertSame('failed', Alert::sole()->status);
        $this->assertLessThan(SendAlerts::MAX_ATTEMPTS, (int) Alert::sole()->attempts);

        Mail::swap(new \Illuminate\Support\Testing\Fakes\MailFake(new \Illuminate\Mail\MailManager($this->app)));   // mail server back
        $this->travel(8)->hours();
        $this->artisan('tapflower:send-alerts');
        Mail::assertSent(VisitAlert::class, 1);
        $this->assertSame('sent', Alert::sole()->status);
    }

    public function test_a_later_message_does_not_repeat_ratings_already_emailed(): void
    {
        Mail::fake();
        $token = $this->token($this->phone()->get('/tunaazul'));
        $this->answer($token, 'cleanliness', 1);
        $this->travel(5)->minutes();
        $this->artisan('tapflower:send-alerts');
        Mail::assertSent(VisitAlert::class, fn ($m) => count($m->alert['low']) === 1);

        // Twenty minutes later the same diner writes to the manager: the email has the message only.
        $this->travel(20)->minutes();
        $this->phone()->postJson('/s/manager', ['token' => $token, 'message' => 'Sigue sucio el baño'])->assertOk();
        $this->travel(5)->minutes();
        $this->artisan('tapflower:send-alerts');
        Mail::assertSent(VisitAlert::class, 2);
        Mail::assertSent(VisitAlert::class, fn ($m) => $m->alert['low'] === [] && count($m->alert['messages']) === 1);
    }

    public function test_alert_email_renders_in_html_and_text(): void
    {
        $alert = [
            'restaurant' => 'Tuna Azul', 'branch' => 'Olas Altas', 'waiter' => null, 'card' => 'K7Q2MX', 'via' => 'código QR',
            'when' => 'sábado 28 de noviembre, 14:30', 'language' => 'en',
            'low' => [['question' => 'Limpieza del restaurante (áreas comunes, baños)', 'score' => 1]],
            'others' => [['question' => '¿Cómo nos conoció?', 'answer' => 'Otro: Un amigo']],
            'messages' => [['text' => "Los baños\nestaban sucios", 'name' => null, 'phone' => '+52 322 111 2233', 'email' => null]],
        ];
        $html = (new VisitAlert($alert))->render();
        $this->assertStringContainsString('Calificación baja', $html);
        $this->assertStringContainsString('1/5', $html);
        $this->assertStringContainsString('tel:+523221112233', $html);
        $this->assertStringContainsString('Sin asignar', $html);
        $this->assertStringContainsString('Otro: Un amigo', $html);

        $text = view('mail.visit-alert-text', ['alert' => $alert])->render();
        $this->assertStringContainsString('Limpieza del restaurante (áreas comunes, baños): 1/5', $text);
        $this->assertStringContainsString('Contacto: +52 322 111 2233', $text);
    }

    public function test_send_alerts_is_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('tapflower:send-alerts')->assertSuccessful();
    }
}
