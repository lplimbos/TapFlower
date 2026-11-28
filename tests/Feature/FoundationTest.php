<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Event;
use App\Models\Restaurant;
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

        $this->assertCount(3, $r->questions);
        $this->assertCount(3, $r->waiters);
        $this->get('/tunaazul')->assertOk()->assertSee('Tuna Azul');
        $this->get('/nope')->assertNotFound();
        $this->get('/')->assertOk();
    }

    public function test_seed_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(3, Card::count());
        $this->assertSame(3, Restaurant::first()->questions()->count());
    }

    public function test_tap_is_credited_to_holder_at_tap_time(): void
    {
        $this->seed(DatabaseSeeder::class);
        $card = Card::first();
        $first = $card->holderAt();
        $r = Restaurant::first();
        $other = $r->waiters()->where('id', '!=', $first->waiter_id)->first();

        $this->travel(1)->hours();
        $card->assignTo($r, $other);

        $this->assertSame($other->id, $card->holderAt()->waiter_id);
        $this->assertSame($first->waiter_id, $card->holderAt(now()->subMinutes(30))->waiter_id);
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
}
