<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Sincroniza la sesión de pruebas al alternar de usuario con actingAs()
     * para evitar falsos cierres de sesión en AuthenticateSession.
     */
    public function be(UserContract $user, $guard = null): static
    {
        $driver = $guard ?? $this->app['auth']->getDefaultDriver();

        $this->startSession();
        $this->app['session']->forget('password_hash_'.$driver);
        $this->app['session']->save();

        return parent::be($user, $guard);
    }
}
