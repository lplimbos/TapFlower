<?php

namespace Tests;

use App\Services\SignIn;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Signed in as SignIn would leave it (the admin only accepts sessions it completed). */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        return $this->withSession([SignIn::EPOCH => (int) ($user->auth_epoch ?? 0), SignIn::AT => now()->getTimestamp()]);
    }
}
