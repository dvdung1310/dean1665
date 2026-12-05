<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        if (($guard ?? config('auth.defaults.guard')) === 'web') {
            $this->withSession(['staff_otp_user' => $user->getAuthIdentifier()]);
        }

        return parent::actingAs($user, $guard);
    }
}
