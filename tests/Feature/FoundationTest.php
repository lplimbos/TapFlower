<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Card;
use App\Models\Event;
use App\Models\Restaurant;
use App\Models\Waiter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_loads_tuna_azul_and_page_renders(): void
    {
        $this->seed(DatabaseSeeder::class);
        $r = Restaurant::where('slug', 'tunaazul')->firstOrFail();

        $this->assertCount(8, $r->questions);    // the owner-approved Tuna Azul survey
        $this->assertCount(0, $r->waiters);      // names pending from the owner
        $this->assertSame(0, Card::count());     // cards come from batches, not the seed
        $this->assertSame(['versalles', 'olas-altas'], $r->branches->pluck('slug')->all());
        $this->assertSame('versalles', $r->defaultBranch()->slug);
        $this->get('/tunaazul')->assertOk()->assertSee('Tuna Azul');
        $this->get('/tunaazul/')->assertOk()->assertSee('Tuna Azul');   // old static URL; .htaccess doesn't redirect it
        $this->get('/nope')->assertNotFound();
        $this->get('/')->assertOk();
    }

    public function test_seed_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(1, Restaurant::count());
        $this->assertSame(2, Branch::count());
        $this->assertSame(8, Restaurant::first()->questions()->count());
    }

    public function test_tap_is_credited_to_holder_at_tap_time(): void
    {
        $this->seed(DatabaseSeeder::class);
        $r = Restaurant::first();
        [$versalles, $olas] = $r->branches->all();
        $ana = Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $versalles->id, 'name' => 'Ana']);
        $luis = Waiter::create(['restaurant_id' => $r->id, 'branch_id' => $olas->id, 'name' => 'Luis']);
        $card = Card::create(['code' => 'K7Q2MX']);
        $card->assignTo($r, $ana);

        $this->travel(1)->hours();
        $card->assignTo($r, $luis);

        $this->assertSame($luis->id, $card->holderAt()->waiter_id);
        $this->assertSame($olas->id, $card->holderAt()->branch_id);   // branch follows the waiter
        $this->assertSame($ana->id, $card->holderAt(now()->subMinutes(30))->waiter_id);
        $this->assertSame($versalles->id, $card->holderAt(now()->subMinutes(30))->branch_id);
    }

    public function test_ip_is_hashed_not_stored_raw(): void
    {
        $h = Event::hashIp('203.0.113.9');
        $this->assertSame(64, strlen($h));
        $this->assertStringNotContainsString('203.0.113.9', $h);
        $this->assertNull(Event::hashIp(null));
    }

    public function test_ip_hash_depends_on_salt(): void
    {
        config(['tapflower.ip_salt' => 'salt-a']);
        $a = Event::hashIp('203.0.113.9');
        config(['tapflower.ip_salt' => 'salt-b']);
        $this->assertNotSame($a, Event::hashIp('203.0.113.9'));
        $this->assertNotSame(hash('sha256', '|203.0.113.9'), $a);
    }

    public function test_empty_ip_salt_env_falls_back_to_app_key_and_never_hashes_unsalted(): void
    {
        // phpunit.xml sets TAPFLOWER_IP_SALT="" (the .env.example default).
        $this->assertNotSame('', config('tapflower.ip_salt'));
        $this->assertNotSame(hash('sha256', '|203.0.113.9'), Event::hashIp('203.0.113.9'));

        config(['tapflower.ip_salt' => '']);
        $this->expectException(\RuntimeException::class);
        Event::hashIp('203.0.113.9');
    }

    public function test_heartbeat_writes_log_line(): void
    {
        config(['tapflower.heartbeat_log' => $f = tempnam(sys_get_temp_dir(), 'hb')]);
        $this->artisan('tapflower:heartbeat')->assertSuccessful();
        $this->assertStringContainsString('scheduler heartbeat', file_get_contents($f));
        unlink($f);
    }

    public function test_robots_txt_blocks_crawlers_outside_production(): void
    {
        $this->app['env'] = 'staging';
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /", false);

        $this->app['env'] = 'production';
        $body = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString("Disallow: /staging/\n", $body);
        $this->assertStringNotContainsString("Disallow: /\n", $body);
    }
}
