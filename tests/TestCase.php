<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    /**
     * Autentica las siguientes peticiones como $user (token Sanctum).
     * Reinicia los guards para poder cambiar de usuario dentro de una misma prueba.
     */
    protected function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($user, ['*']);

        return $this;
    }

    /** Peticiones como visitante, sin token. */
    protected function asGuest(): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $this;
    }
}
