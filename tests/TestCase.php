<?php

namespace Tests;

use App\Actions\v1\Billing\RegisterPaymentAction;
use App\Actions\v1\Enrollment\EnrollStudentAction;
use App\DTOs\v1\Billing\RegisterPaymentDto;
use App\DTOs\v1\Enrollment\EnrollStudentDto;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    /** Los datos de las pruebas pertenecen al año escolar 2026: el reloj no debe depender del día real. */
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-20 10:00:00');
    }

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

    /** Matricula a un alumno con la Action y devuelve la matrícula creada. */
    protected function enrollStudent(array $data, int $userId): Enrollment
    {
        $action = new EnrollStudentAction(new Enrollment);
        $action->execute(EnrollStudentDto::fromArray($data, $userId));

        return $action->getElement();
    }

    /** Registra un pago con la Action y devuelve el pago creado. */
    protected function registerPayment(Charge $charge, array $data, int $userId): Payment
    {
        $action = new RegisterPaymentAction($charge);
        $action->execute(RegisterPaymentDto::fromArray($data, $userId));

        return $action->getPayment();
    }
}
