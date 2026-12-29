<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminKey;
use App\Mail\WeeklyReportMail;
use App\Models\Branch;
use App\Models\Event;
use App\Models\ManagerMessage;
use App\Models\Report;
use App\Models\Restaurant;
use App\Models\SurveyAnswer;
use App\Models\SurveyQuestion;
use App\Models\Waiter;
use App\Services\Reports\ReportLabels;
use App\Services\Reports\ReportSummarizer;
use App\Services\Reports\WeeklyReport;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-admin-key-0123456789';
    private const TZ = 'America/Mexico_City';
    private const WEEK = '2026-11-16'; // a Monday

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->restaurant()->update(['alert_email' => 'alertas@example.test', 'report_email' => null]);
    }

    private function restaurant(): Restaurant
    {
        return Restaurant::where('slug', 'tunaazul')->firstOrFail();
    }

    private function question(string $key): SurveyQuestion
    {
        return $this->restaurant()->questions()->where('key', $key)->firstOrFail();
    }

    private function admin(): static
    {
        config(['tapflower.admin_key' => self::KEY]);

        return $this->withSession([AdminKey::SESSION => hash('sha256', self::KEY)]);
    }

    /** Local (restaurant) time → stored UTC timestamp. */
    private static function at(string $local): CarbonImmutable
    {
        return CarbonImmutable::parse($local, self::TZ)->utc();
    }

    private function seen(string $local, string $type = 'tap', ?Waiter $waiter = null, ?string $visitor = null): Event
    {
        $r = $this->restaurant();

        return Event::create([
            'type' => $type, 'source' => ['tap' => 'nfc', 'scan' => 'qr'][$type] ?? null,
            'restaurant_id' => $r->id, 'branch_id' => $waiter?->branch_id ?? $r->defaultBranch()->id,
            'waiter_id' => $waiter?->id, 'locale' => 'es', 'session_token' => Str::random(20),
            'visitor_hash' => $visitor ?? Str::random(64), 'occurred_at' => self::at($local),
        ]);
    }

    private function click(string $local, string $target, ?Waiter $waiter = null): void
    {
        $r = $this->restaurant();
        Event::create([
            'type' => 'click', 'target' => $target, 'restaurant_id' => $r->id, 'waiter_id' => $waiter?->id,
            'branch_id' => $waiter?->branch_id ?? $r->defaultBranch()->id,
            'session_token' => Str::random(20), 'occurred_at' => self::at($local),
        ]);
    }

    /** A raw event with the self-scan fields under the test's control. */
    private function ev(string $local, string $type, ?Waiter $waiter, string $session, array $more = []): void
    {
        $r = $this->restaurant();
        Event::create($more + [
            'type' => $type, 'restaurant_id' => $r->id, 'waiter_id' => $waiter?->id,
            'branch_id' => $waiter?->branch_id ?? $r->defaultBranch()->id,
            'session_token' => $session, 'occurred_at' => self::at($local),
        ]);
    }

    private function answer(string $local, string $key, int|string $value, ?Waiter $waiter = null, ?string $other = null): void
    {
        $q = $this->question($key);
        $r = $this->restaurant();
        SurveyAnswer::create([
            'restaurant_id' => $r->id, 'branch_id' => $waiter?->branch_id, 'question_id' => $q->id,
            'waiter_id' => $waiter?->id, 'session_token' => Str::random(20),
            'value_int' => match ($q->type) { 'rating' => (int) $value, 'yesno' => $value === 'yes' ? 1 : 0, default => null },
            'value_text' => in_array($q->type, ['yesno', 'choice'], true) ? (string) $value : null,
            'value_other' => $other, 'locale' => 'es', 'answered_at' => self::at($local),
        ]);
    }

    private function waiter(string $name, string $branch = 'versalles'): Waiter
    {
        $r = $this->restaurant();

        return Waiter::create(['restaurant_id' => $r->id, 'name' => $name,
            'branch_id' => Branch::where('restaurant_id', $r->id)->where('slug', $branch)->value('id')]);
    }

    private function build(string $week = self::WEEK): array
    {
        return app(WeeklyReport::class)->build($this->restaurant(), CarbonImmutable::parse($week, self::TZ));
    }

    private function fakeSummarizer(?string $text = 'Buena semana.', ?\Throwable $error = null): object
    {
        $fake = new class($text, $error) extends ReportSummarizer {
            public array $seen = [];

            public function __construct(private ?string $text, private ?\Throwable $error) {}

            public function enabled(): bool { return true; }

            public function model(): string { return 'test-model'; }

            public function summarize(array $data): string
            {
                $this->seen[] = $this->input($data);
                if ($this->error) {
                    throw $this->error;
                }

                return $this->text;
            }
        };
        $this->app->instance(ReportSummarizer::class, $fake);

        return $fake;
    }

    // ---- Numbers -------------------------------------------------------------------

    public function test_week_numbers_per_waiter_and_branch_in_the_restaurant_time_zone(): void
    {
        $ana = $this->waiter('Ana');
        $luis = $this->waiter('Luis', 'olas-altas');

        $this->seen('2026-11-16 00:05', 'tap', $ana, 'phone-1');   // Monday just after midnight: in
        $this->seen('2026-11-18 14:00', 'scan', $ana, 'phone-1');  // same phone again
        $this->seen('2026-11-22 23:30', 'tap', $luis);             // Sunday 23:30 local = Monday UTC: still in
        $this->seen('2026-11-20 20:00', 'visit');                  // direct link, no waiter
        $this->seen('2026-11-15 23:59', 'tap', $ana);              // Sunday before: previous week
        $this->seen('2026-11-23 00:00', 'tap', $ana);              // next Monday: out

        $this->click('2026-11-17 13:00', 'review:google', $ana);
        $this->click('2026-11-17 13:01', 'review:tripadvisor', $ana);
        $this->click('2026-11-19 13:00', 'menu');

        $this->answer('2026-11-16 21:00', 'food_taste', 5, $ana);
        $this->answer('2026-11-17 21:00', 'food_taste', 4, $ana);
        $this->answer('2026-11-18 21:00', 'wait_time', 2, $luis);
        $this->answer('2026-11-19 21:00', 'waiter_intro', 'yes', $ana);
        $this->answer('2026-11-19 21:05', 'waiter_intro', 'no', $luis);
        $this->answer('2026-11-19 21:06', 'how_found', 'other', $ana, 'Un blog');
        $this->answer('2026-11-12 21:00', 'food_taste', 1, $ana); // previous week

        ManagerMessage::create(['restaurant_id' => $this->restaurant()->id, 'waiter_id' => $luis->id, 'branch_id' => $luis->branch_id,
            'message' => 'Tardaron mucho', 'contact_phone' => '3220000000', 'created_at' => self::at('2026-11-18 21:10')]);

        $d = $this->build();

        $this->assertSame('2026-11-16', $d['period']['start']);
        $this->assertSame('2026-11-22', $d['period']['end']);
        $this->assertSame('Semana del 16 al 22 de noviembre de 2026', $d['period']['label']);
        $this->assertSame(['total' => 4, 'tap' => 2, 'scan' => 1, 'link' => 1], array_intersect_key($d['visits'], array_flip(['total', 'tap', 'scan', 'link'])));
        $this->assertSame(3, $d['visits']['unique_phones']);
        $this->assertSame(1, $d['visits']['by_day'][0]['visits']);
        $this->assertSame(1, $d['visits']['by_day'][6]['visits']); // the Sunday-night tap

        $this->assertSame(2, $d['clicks']['reviews']);
        $this->assertSame(['google' => 1, 'tripadvisor' => 1], $d['clicks']['review_sites']);
        $this->assertSame(1, $d['clicks']['menu']);

        $this->assertSame(6, $d['survey']['responses']);
        $this->assertEquals(3.67, $d['survey']['rating_avg']);
        $this->assertSame(1, $d['survey']['low_ratings']);
        $food = collect($d['survey']['questions'])->firstWhere('key', 'food_taste');
        $this->assertEquals(4.5, $food['avg']);
        $this->assertSame(2, $food['answers']);
        $intro = collect($d['survey']['questions'])->firstWhere('key', 'waiter_intro');
        $this->assertSame([1, 1], [$intro['yes'], $intro['no']]);
        $found = collect($d['survey']['questions'])->firstWhere('key', 'how_found');
        $this->assertSame(['Un blog'], $found['other_texts']);

        $waiters = collect($d['waiters'])->keyBy('name');
        $this->assertSame(['Ana', 'Luis', 'Sin mesero asignado'], array_column($d['waiters'], 'name'));
        $this->assertSame(2, $waiters['Ana']['visits']);
        $this->assertSame(2, $waiters['Ana']['review_clicks']);
        $this->assertSame(['google' => 1, 'tripadvisor' => 1], $waiters['Ana']['review_sites']);
        $this->assertSame([], $waiters['Luis']['review_sites']);
        $this->assertEquals(4.5, $waiters['Ana']['rating_avg']);
        $this->assertEquals(1.0, $waiters['Ana']['intro_yes_share']);
        $this->assertSame(1, $waiters['Luis']['low_ratings']);
        $this->assertSame(1, $waiters['Luis']['messages']);
        $this->assertSame(['Olas Altas', 'Versalles'], collect($d['branches'])->pluck('name')->sort()->values()->all());

        $this->assertSame('Tardaron mucho', $d['messages'][0]['message']);
        $this->assertTrue($d['messages'][0]['has_contact']);
        $this->assertArrayNotHasKey('contact_phone', $d['messages'][0]);

        $this->assertSame(1, $d['previous']['visits']);
        $this->assertEquals(1.0, $d['previous']['rating_avg']);
    }

    public function test_pain_points_need_enough_answers(): void
    {
        $ana = $this->waiter('Ana');
        $this->answer('2026-11-17 20:00', 'wait_time', 2, $ana);
        $this->answer('2026-11-17 20:10', 'wait_time', 1, $ana);
        $this->answer('2026-11-17 20:20', 'cleanliness', 1, $ana);

        $this->assertSame([], $this->build()['pain_points'], 'two answers is too few to call it a pattern');

        $this->answer('2026-11-18 20:00', 'wait_time', 3, $ana);
        foreach (['yes', 'no', 'no'] as $v) {
            $this->answer('2026-11-18 21:00', 'waiter_intro', $v, $ana);
        }
        $points = $this->build()['pain_points'];

        $this->assertCount(2, $points);
        $this->assertSame('yesno', $points[0]['kind']); // 33% "yes" ranks below an average of 2/5
        $this->assertStringContainsString('33%', $points[0]['text']);
        $this->assertSame('rating', $points[1]['kind']);
        $this->assertStringContainsString('promedio 2/5 con 2 de 3', $points[1]['text']);
    }

    public function test_click_targets_have_spanish_labels(): void
    {
        $this->assertSame('Reseña Google', ReportLabels::target('review:google'));
        $this->assertSame('Instagram', ReportLabels::target('social:instagram'));
        $this->assertSame('Cómo llegar (Olas altas)', ReportLabels::target('directions:olas-altas'));
        $this->assertSame('Llamar (Versalles)', ReportLabels::target('call:versalles'));
        $this->assertSame('Abrió «Avisar al gerente»', ReportLabels::target('manager_open'));
        $this->assertSame('Menú', ReportLabels::target('menu'));
        $this->assertSame('Wi-Fi', ReportLabels::target('wifi'));
    }

    public function test_review_clicks_split_by_site_google_first(): void
    {
        $this->assertSame('2 Google · 3 TripAdvisor · 4 Yelp · 1 Opentable',
            ReportLabels::reviewSplit(['opentable' => 1, 'yelp' => 4, 'tripadvisor' => 3, 'google' => 2]));
        $this->assertSame('1 TripAdvisor', ReportLabels::reviewSplit(['google' => 0, 'tripadvisor' => 1]));
        $this->assertSame('', ReportLabels::reviewSplit([]));
    }

    // ---- Summary -------------------------------------------------------------------

    public function test_self_scan_repeat_phone_on_one_waiters_cards(): void
    {
        $ana = $this->waiter('Ana');
        $luis = $this->waiter('Luis');
        $review = fn (string $local, Waiter $w, string $session, array $phone) => $this->ev($local, 'click', $w, $session, ['target' => 'review:google'] + $phone);
        [$a, $b, $c] = [['device_hash' => str_repeat('a', 64)], ['device_hash' => str_repeat('b', 64)], ['device_hash' => str_repeat('c', 64)]];

        $review('2026-11-01 20:00', $ana, 's1', $a);   // 15 days before the week: looked back at
        $review('2026-11-17 20:00', $ana, 's2', $a);   // same phone, Ana's cards again: flagged
        $review('2026-11-18 20:00', $ana, 's3', $b);   // another phone, once: fine
        $review('2026-11-17 21:00', $luis, 's4', $a);  // same phone on Luis's card, once: fine for Luis
        $review('2026-09-01 20:00', $ana, 's5', $c);   // older than the lookback
        $review('2026-11-19 20:00', $ana, 's6', $c);
        // Without a phone id, the IP + browser hash must repeat on 3 different days (shared Wi-Fi).
        $review('2026-11-17 13:00', $ana, 's7', ['visitor_hash' => 'wifi-iphone']);
        $review('2026-11-18 13:00', $ana, 's8', ['visitor_hash' => 'wifi-iphone']);
        foreach (['2026-11-17', '2026-11-18', '2026-11-19'] as $i => $day) {
            $review("{$day} 14:00", $luis, "s9{$i}", ['visitor_hash' => 'luis-phone']);
        }

        $d = $this->build();
        $w = collect($d['waiters'])->keyBy('name');
        $this->assertSame(['repeat' => 1, 'quick' => 0, 'flagged' => 1], $w['Ana']['review_flags']);
        $this->assertSame(['repeat' => 3, 'quick' => 0, 'flagged' => 3], $w['Luis']['review_flags']);
        $this->assertSame(5, $w['Ana']['review_clicks']);   // flagged clicks still count: nothing is blocked
        $checks = collect($d['pain_points'])->where('kind', 'review_check')->pluck('text');
        $this->assertCount(1, $checks);                     // one flagged click alone isn't a pain point
        $this->assertStringContainsString('Luis: clics a reseñas por revisar (3 clics de un teléfono que repite', $checks[0]);
    }

    public function test_self_scan_quick_click_with_nothing_else_done(): void
    {
        $ana = $this->waiter('Ana');
        $view = fn (string $local, string $s) => $this->ev($local, 'tap', $ana, $s);
        $click = fn (string $local, string $s, string $target = 'review:google') => $this->ev($local, 'click', $ana, $s, ['target' => $target]);

        $view('2026-11-17 20:00:00', 'q1'); $click('2026-11-17 20:00:05', 'q1');                    // quick
        $view('2026-11-17 20:10:00', 'q2'); $click('2026-11-17 20:10:30', 'q2');                    // took its time
        $view('2026-11-17 20:20:00', 'q3'); $click('2026-11-17 20:20:04', 'q3');                    // but answered the survey
        SurveyAnswer::create(['restaurant_id' => $this->restaurant()->id, 'question_id' => $this->question('food_taste')->id,
            'waiter_id' => $ana->id, 'session_token' => 'q3', 'value_int' => 5, 'locale' => 'es', 'answered_at' => self::at('2026-11-17 20:20:02')]);
        $view('2026-11-17 20:30:00', 'q4'); $click('2026-11-17 20:30:02', 'q4', 'menu'); $click('2026-11-17 20:30:04', 'q4'); // looked at the menu first
        $view('2026-11-18 21:00:00', 'q5'); $click('2026-11-18 21:00:03', 'q5', 'review:tripadvisor'); // quick

        $d = $this->build();
        $this->assertSame(['repeat' => 0, 'quick' => 2, 'flagged' => 2], $d['waiters'][0]['review_flags']);
        $this->assertContains('Ana: clics a reseñas por revisar (2 clics a los pocos segundos de abrir, sin encuesta). Puede ser el mesero escaneando su propia tarjeta.',
            collect($d['pain_points'])->pluck('text')->all());
    }

    public function test_self_scan_review_rate_far_above_the_team(): void
    {
        $this->fakeSummarizer();
        $ana = $this->waiter('Ana');
        $luis = $this->waiter('Luis');
        for ($i = 0; $i < 6; $i++) {
            $this->seen("2026-11-17 1{$i}:00", 'tap', $ana);
            $this->ev("2026-11-17 1{$i}:30", 'click', $ana, "r{$i}", ['target' => 'review:google']);
        }
        for ($i = 0; $i < 12; $i++) {
            $this->seen('2026-11-18 '.(10 + $i).':00', 'tap', $luis);
        }
        $this->ev('2026-11-18 12:30', 'click', $luis, 'l1', ['target' => 'review:google']);
        $this->ev('2026-11-18 13:30', 'click', $luis, 'l2', ['target' => 'review:google']);

        $w = collect($this->build()['waiters'])->keyBy('name');
        $this->assertSame(['rate' => 1.0, 'team_rate' => 0.167, 'ratio' => 6.0, 'outlier' => true], $w['Ana']['review_rate']);
        $this->assertFalse($w['Luis']['review_rate']['outlier']);   // below the team, and too few clicks
        $this->assertSame(['repeat' => 0, 'quick' => 0, 'flagged' => 0], $w['Ana']['review_flags']);
        $this->assertSame(['6× más clics a reseñas por visita que el resto del equipo'], WeeklyReport::reviewReasons($w['Ana']));

        $this->artisan('tapflower:weekly-report', ['slug' => 'tunaazul', '--week' => self::WEEK])->assertSuccessful();
        $mail = new WeeklyReportMail(Report::sole());
        $mail->assertSeeInHtml('Por revisar');
        $mail->assertSeeInHtml('6× más clics a reseñas');
    }

    public function test_summary_input_has_no_contact_data_and_no_message_text_by_default(): void
    {
        $fake = $this->fakeSummarizer();
        ManagerMessage::create(['restaurant_id' => $this->restaurant()->id, 'message' => 'Me llamo Pedro, 322 111 2222',
            'contact_name' => 'Pedro', 'contact_email' => 'pedro@example.test', 'created_at' => self::at('2026-11-18 21:10')]);

        $this->artisan('tapflower:weekly-report', ['slug' => 'tunaazul', '--week' => '2026-11-18'])->assertSuccessful();

        $report = Report::sole();
        $this->assertSame('Buena semana.', $report->summary);
        $this->assertSame('test-model', $report->summary_model);
        $sent = json_encode($fake->seen[0]);
        $this->assertStringNotContainsString('Pedro', $sent);
        $this->assertStringNotContainsString('example.test', $sent);
        $this->assertSame(['count' => 1], $fake->seen[0]['messages']);

        config(['tapflower.report.summary_includes_messages' => true]);
        $this->artisan('tapflower:weekly-report', ['slug' => 'tunaazul', '--week' => '2026-11-18'])->assertSuccessful();
        $this->assertSame('Me llamo Pedro, 322 111 2222', $fake->seen[1]['messages'][0]['message']);
        $this->assertStringNotContainsString('pedro@example.test', json_encode($fake->seen[1]));
        $this->assertSame(1, Report::count(), 'rebuilding replaces the stored report');
    }

    public function test_summary_input_has_no_diner_written_text(): void
    {
        $fake = $this->fakeSummarizer();
        $this->answer('2026-11-18 20:00', 'how_found', 'other', null, 'Mi vecina Lupita Ramírez');
        $this->answer('2026-11-18 20:05', 'how_found', 'instagram');

        $this->artisan('tapflower:weekly-report', ['slug' => 'tunaazul', '--week' => '2026-11-18'])->assertSuccessful();
        $sent = json_encode($fake->seen[0], JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('Lupita', $sent);
        $row = collect($fake->seen[0]['survey']['questions'])->firstWhere('key', 'how_found');
        $this->assertSame(['count' => 1], $row['other_texts']);
        // The owner's own report still shows it.
        $this->assertContains('Mi vecina Lupita Ramírez', collect(Report::sole()->data['survey']['questions'])->firstWhere('key', 'how_found')['other_texts']);
    }

    public function test_a_failed_report_email_is_resent_without_a_new_summary(): void
    {
        $fake = $this->fakeSummarizer();
        $this->restaurant()->update(['report_email' => 'dueno@example.test']);
        $this->travelTo(self::at('2026-11-19 12:00'));
        $this->seen('2026-11-19 11:00');

        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));
        $this->travelTo(self::at('2026-11-23 08:05'));
        $this->artisan('tapflower:weekly-report', ['--scheduled' => true]);
        $this->travelTo(self::at('2026-11-23 09:05'));
        $this->artisan('tapflower:weekly-report', ['--scheduled' => true]);
        $this->travelTo(self::at('2026-11-23 10:05'));
        $this->artisan('tapflower:weekly-report', ['--scheduled' => true]);
        $this->assertCount(1, $fake->seen, 'Claude is asked once, not on every retry');
        $this->assertNull(Report::sole()->emailed_at);
        $this->assertNotNull(Report::sole()->email_error);
    }

    public function test_response_rate_never_passes_100_percent(): void
    {
        // Two visits this week, one of them answered; plus answers from visits that began last week.
        $v = $this->seen('2026-11-18 20:00');
        $this->seen('2026-11-18 21:00');
        SurveyAnswer::create(['restaurant_id' => $this->restaurant()->id, 'question_id' => $this->question('food_taste')->id,
            'session_token' => $v->session_token, 'value_int' => 5, 'locale' => 'es', 'answered_at' => self::at('2026-11-18 20:03')]);
        $this->answer('2026-11-16 00:10', 'food_taste', 4);
        $this->answer('2026-11-16 00:12', 'food_taste', 4);
        $this->answer('2026-11-16 00:14', 'food_taste', 3);

        $d = $this->build('2026-11-18');
        $this->assertSame(0.5, $d['survey']['response_rate']);
    }

    public function test_summary_failure_still_stores_the_report(): void
    {
        $this->fakeSummarizer(null, new RuntimeException('Error de la API de Claude: overloaded'));

        $this->artisan('tapflower:weekly-report', ['slug' => 'tunaazul', '--week' => self::WEEK])->assertSuccessful();

        $report = Report::sole();
        $this->assertNull($report->summary);
        $this->assertStringContainsString('overloaded', $report->summary_error);
    }

    public function test_without_an_api_key_there_is_no_summary(): void
    {
        config(['tapflower.report.anthropic_key' => null]);
        $this->assertFalse(app(ReportSummarizer::class)->enabled());

        $this->artisan('tapflower:weekly-report', ['slug' => 'tunaazul', '--week' => self::WEEK])->assertSuccessful();
        $this->assertNull(Report::sole()->summary);
        $this->assertNull(Report::sole()->summary_error);
    }

    // ---- Schedule and email --------------------------------------------------------

    public function test_scheduled_run_emails_last_week_once_after_monday_send_time(): void
    {
        Mail::fake();
        config(['tapflower.report.anthropic_key' => null]);
        $this->restaurant()->update(['report_email' => 'dueno@example.test, gerente@example.test']);
        $this->travelTo(self::at('2026-11-19 12:00'));
        $this->seen('2026-11-19 11:00', 'tap', $this->waiter('Ana'));

        $this->travelTo(self::at('2026-11-23 07:30')); // Monday, before 08:00
        $this->artisan('tapflower:weekly-report', ['--scheduled' => true])->assertSuccessful();
        Mail::assertNothingSent();
        $this->assertSame(0, Report::count());

        $this->travelTo(self::at('2026-11-23 08:05'));
        $this->artisan('tapflower:weekly-report', ['--scheduled' => true])->assertSuccessful();
        Mail::assertSent(WeeklyReportMail::class, fn ($m) => $m->hasTo('dueno@example.test') && $m->hasTo('gerente@example.test')
            && str_contains($m->envelope()->subject, 'Semana del 16 al 22 de noviembre de 2026'));
        $report = Report::sole();
        $this->assertSame('2026-11-16', $report->period_start->toDateString());
        $this->assertNotNull($report->emailed_at);
        $this->assertSame('dueno@example.test, gerente@example.test', $report->recipients);

        $this->travelTo(self::at('2026-11-23 09:05'));
        $this->artisan('tapflower:weekly-report', ['--scheduled' => true])->assertSuccessful();
        Mail::assertSentCount(1);
    }

    public function test_quiet_weeks_are_stored_but_not_emailed(): void
    {
        Mail::fake();
        config(['tapflower.report.anthropic_key' => null]);
        $this->travelTo(self::at('2026-11-23 08:05'));

        $this->artisan('tapflower:weekly-report', ['--scheduled' => true])->assertSuccessful();
        $this->artisan('tapflower:weekly-report', ['--scheduled' => true])->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertNull(Report::sole()->emailed_at);
    }

    public function test_report_email_renders_numbers_summary_and_messages(): void
    {
        $this->fakeSummarizer("Semana tranquila.\n- Revisar tiempos de espera.");
        $this->seen('2026-11-17 14:00', 'tap', $this->waiter('Ana'));
        ManagerMessage::create(['restaurant_id' => $this->restaurant()->id, 'message' => 'La sopa llegó fría',
            'created_at' => self::at('2026-11-18 21:10')]);
        $this->artisan('tapflower:weekly-report', ['slug' => 'tunaazul', '--week' => self::WEEK])->assertSuccessful();

        $mail = new WeeklyReportMail(Report::sole());
        $mail->assertSeeInHtml('Semana tranquila.');
        $mail->assertSeeInHtml('La sopa llegó fría');
        $mail->assertSeeInHtml('Ana');
        $mail->assertSeeInText('Visitas: 1 (chip 1');
        $mail->assertSeeInText('La sopa llegó fría');
        $mail->assertDontSeeInHtml('/admin');
    }

    // ---- A restaurant's own weeks (Tuna Azul: Tuesday to Monday from 2026-12-29) ---------

    private function ownWeeks(string $from = '2026-12-29'): void
    {
        $this->restaurant()->update(['report_weeks_from' => $from]);
    }

    public function test_own_weeks_start_on_the_restaurants_day(): void
    {
        $this->ownWeeks();
        $r = $this->restaurant();
        $span = function (string $day) use ($r) {
            $start = WeeklyReport::weekStart($r, $day);

            return [$start->toDateString(), WeeklyReport::weekEnd($r, $start)->subDay()->toDateString()];
        };

        $this->assertSame(['2026-12-14', '2026-12-20'], $span('2026-12-20'));   // before: Monday weeks
        $this->assertSame(['2026-12-21', '2026-12-28'], $span('2026-12-21'));   // the last one runs up to the change
        $this->assertSame(['2026-12-21', '2026-12-28'], $span('2026-12-28'));
        $this->assertSame(['2026-12-29', '2027-01-04'], $span('2026-12-29'));   // Tuesday to Monday
        $this->assertSame(['2026-12-29', '2027-01-04'], $span('2027-01-04'));
        $this->assertSame(['2027-01-05', '2027-01-11'], $span('2027-01-05'));

        $this->ownWeeks('2027-01-04');                                          // a Monday: nothing left over
        $r = $this->restaurant();
        $this->assertSame('2026-12-28', WeeklyReport::weekStart($r, '2027-01-03')->toDateString());
        $this->assertSame('2027-01-04', WeeklyReport::weekEnd($r, WeeklyReport::weekStart($r, '2027-01-03'))->toDateString());

        // Other restaurants keep Monday to Sunday.
        $r->update(['report_weeks_from' => null]);
        $this->assertSame('2026-12-28', WeeklyReport::weekStart($r, '2026-12-29')->toDateString());
    }

    public function test_own_weeks_numbers_labels_and_comparison(): void
    {
        $this->ownWeeks();
        $this->travelTo(self::at('2027-01-05 09:00'));
        $this->seen('2026-12-21 13:00');
        $this->seen('2026-12-28 23:30');
        $this->seen('2026-12-29 00:10');
        $this->seen('2027-01-04 22:00');
        $this->seen('2027-01-05 01:00');

        $first = $this->build('2026-12-24');
        $this->assertSame('Semana del 21 al 28 de diciembre de 2026', $first['period']['label']);
        $this->assertSame([2, 8], [$first['visits']['total'], count($first['visits']['by_day'])]);
        $this->assertSame('2026-12-13', $first['previous']['start']);

        $second = $this->build('2027-01-04');
        $this->assertSame(['2026-12-29', '2027-01-04'], [$second['period']['start'], $second['period']['end']]);
        $this->assertSame([2, 7], [$second['visits']['total'], count($second['visits']['by_day'])]);
        $this->assertSame(['2026-12-22', 1], [$second['previous']['start'], $second['previous']['visits']]);   // the 7 days before
    }

    public function test_own_weeks_are_emailed_on_their_first_day_and_the_change_sends_nothing(): void
    {
        Mail::fake();
        config(['tapflower.report.anthropic_key' => null]);
        $this->restaurant()->update(['report_email' => 'dueno@example.test']);
        $run = fn (string $at) => [$this->travelTo(self::at($at)), $this->artisan('tapflower:weekly-report', ['--scheduled' => true])->assertSuccessful()];

        $this->seen('2026-12-23 14:00');
        $run('2026-12-28 08:05');                        // Monday weeks: Dec 21 to 27
        Mail::assertSentCount(1);
        $this->seen('2026-12-28 14:00');

        $this->ownWeeks();                               // changed on Tuesday Dec 29, after send time
        $run('2026-12-29 16:05');
        $run('2027-01-04 09:05');                        // Monday: not their day any more
        Mail::assertSentCount(1);

        $this->seen('2027-01-02 14:00');
        $run('2027-01-05 07:05');                        // Tuesday before 08:00
        Mail::assertSentCount(1);
        $run('2027-01-05 08:05');
        $run('2027-01-05 09:05');
        Mail::assertSentCount(2);
        Mail::assertSent(WeeklyReportMail::class, fn ($m) => str_contains($m->envelope()->subject, 'Semana del 29 de diciembre de 2026 al 4 de enero de 2027'));
    }

    public function test_own_weeks_in_the_admin(): void
    {
        config(['tapflower.report.anthropic_key' => null]);
        $this->travelTo(self::at('2026-12-28 08:05'));
        $this->seen('2026-12-21 14:00');
        $this->artisan('tapflower:weekly-report', ['slug' => 'tunaazul'])->assertSuccessful();   // stored: Dec 21 to 27
        $this->seen('2026-12-28 07:00');

        $this->ownWeeks();
        $this->travelTo(self::at('2027-01-06 10:00'));
        $this->seen('2027-01-03 14:00');
        $this->admin()->get('/admin/reportes')->assertOk()
            ->assertSee('cada martes a las 08:00')
            ->assertSeeInOrder(['Semana del 5 al 11 de enero de 2027', 'Semana del 29 de diciembre de 2026 al 4 de enero de 2027',
                'Semana del 21 al 27 de diciembre de 2026', 'Semana del 14 al 20 de diciembre de 2026']);

        $this->admin()->get('/admin/reportes/tunaazul/2027-01-04')->assertRedirect('/admin/reportes/tunaazul/2026-12-29');
        $this->admin()->get('/admin/reportes/tunaazul/2026-12-29')->assertOk()
            ->assertSee('/admin/reportes/tunaazul/2026-12-21')->assertSee('/admin/reportes/tunaazul/2027-01-05');

        // The stored report keeps its numbers until it is rebuilt, then covers the extra Monday.
        $this->admin()->post('/admin/reportes/tunaazul/2026-12-21/generar', ['summary' => 0])->assertRedirect('/admin/reportes/tunaazul/2026-12-21');
        $this->assertSame(['2026-12-28', 2], [Report::sole()->period_end->toDateString(), Report::sole()->data['visits']['total']]);

        // Inicio follows the same weeks.
        $page = $this->admin()->get('/admin/r/tunaazul?periodo=pasada')->assertOk();
        $this->assertSame(['2026-12-29', '2027-01-04'], [$page->viewData('filter')->start->toDateString(), $page->viewData('filter')->end->subDay()->toDateString()]);
        $page->assertSee('/admin/reportes/tunaazul/2026-12-29');
        $trend = $page->viewData('trend');
        $this->assertSame(['14 dic.' => 0, '21 dic.' => 2, '29 dic.' => 1, '5 ene.' => 0], array_slice(array_column($trend, 'visits', 'label'), -4));
    }

    // ---- Admin ---------------------------------------------------------------------

    public function test_admin_report_pages_and_downloads(): void
    {
        config(['tapflower.report.anthropic_key' => null]);
        $this->get('/admin/reportes')->assertRedirect('/entrar');

        $ana = $this->waiter('Ana');
        $this->seen('2026-11-17 14:00', 'tap', $ana);
        $this->answer('2026-11-17 21:00', 'food_taste', 5, $ana);
        ManagerMessage::create(['restaurant_id' => $this->restaurant()->id, 'message' => '=HYPERLINK("http://x")',
            'created_at' => self::at('2026-11-18 21:10')]);

        $this->travelTo(self::at('2026-11-25 10:00'));
        $this->admin()->get('/admin')->assertRedirect('/admin/r/tunaazul');
        $this->admin()->get('/admin/reportes')->assertOk()
            ->assertSee('Semana del 16 al 22 de noviembre de 2026')
            ->assertSee('alertas@example.test');

        // Any day redirects to its Monday; the page is a live preview until generated.
        $this->admin()->get('/admin/reportes/tunaazul/2026-11-18')->assertRedirect('/admin/reportes/tunaazul/2026-11-16');
        $this->admin()->get('/admin/reportes/tunaazul/'.self::WEEK)->assertOk()
            ->assertSee('Vista previa')->assertSee('Ana')->assertSee('Puntos a atender');
        $this->assertSame(0, Report::count());

        $this->admin()->post('/admin/reportes/tunaazul/'.self::WEEK.'/generar', ['summary' => 0])
            ->assertRedirect('/admin/reportes/tunaazul/'.self::WEEK);
        $this->assertSame(1, Report::count());

        Mail::fake();
        $this->admin()->post('/admin/reportes/tunaazul/'.self::WEEK.'/enviar')->assertRedirect();
        Mail::assertSent(WeeklyReportMail::class, fn ($m) => $m->hasTo('alertas@example.test'));

        $json = $this->admin()->get('/admin/reportes/tunaazul/'.self::WEEK.'/json')->assertOk();
        $this->assertSame(1, $json->json('visits.total'));

        $csv = $this->admin()->get('/admin/reportes/tunaazul/'.self::WEEK.'/csv?tabla=meseros')->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFMesero,Visitas", $csv);
        $this->assertStringContainsString('Ana,1,1,0,1,1,5', $csv);

        $messages = $this->admin()->get('/admin/reportes/tunaazul/'.self::WEEK.'/csv?tabla=mensajes')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $messages, 'formulas from diners are neutralised');

        $this->admin()->get('/admin/reportes/tunaazul/'.self::WEEK.'/csv?tabla=nope')->assertNotFound();
    }

    public function test_admin_sets_report_recipients(): void
    {
        $this->admin()->post('/admin/reportes/tunaazul/destinatarios', ['report_email' => 'a@example.test, no-es-correo'])
            ->assertSessionHasErrors('report_email');
        $this->assertNull($this->restaurant()->report_email);

        $this->admin()->post('/admin/reportes/tunaazul/destinatarios', ['report_email' => ' a@example.test ,b@example.test '])
            ->assertSessionHasNoErrors();
        $this->assertSame('a@example.test, b@example.test', $this->restaurant()->report_email);
        $this->assertSame(['a@example.test', 'b@example.test'], Report::recipientsFor($this->restaurant()));

        $this->admin()->post('/admin/reportes/tunaazul/destinatarios', ['report_email' => ''])->assertSessionHasNoErrors();
        $this->assertSame(['alertas@example.test'], Report::recipientsFor($this->restaurant()));
    }
}
