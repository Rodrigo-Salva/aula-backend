<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use OTPHP\TOTP;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_private_endpoints(): void
    {
        foreach (['/dashboard', '/students', '/enrollments', '/enrollments/export', '/years', '/users', '/auth/me'] as $url) {
            $this->getJson('/api/v1'.$url)->assertUnauthorized();
        }
    }

    public function test_login_returns_a_token_that_works_until_logout(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'password' => 'Correcta1234']);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'incorrecta'])->assertJsonValidationErrors('email');

        $login = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Correcta1234'])
            ->assertOk()->assertJsonStructure(['message', 'data' => ['token', 'token_type', 'user' => ['id', 'email', 'role']]])->assertJsonMissing(['password']);
        $token = $login->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', $user->email);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_disabled_accounts_cannot_login_and_their_tokens_are_revoked(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'password' => 'Correcta12345']);
        $token = $user->createToken('test')->plainTextToken;
        $user->update(['active' => false]);

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Correcta12345'])->assertJsonValidationErrors('email');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertForbidden();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_teacher_needs_an_active_teacher_record_to_login(): void
    {
        $teacher = Teacher::create(['document' => 'D001', 'name' => 'Docente', 'active' => false]);
        $user = User::factory()->create(['role' => 'docente', 'teacher_id' => $teacher->id, 'password' => 'Docente12345']);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Docente12345'])->assertJsonValidationErrors('email');
        $teacher->update(['active' => true]);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Docente12345'])->assertOk();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'mala'])->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'mala'])->assertStatus(429);
    }

    public function test_changing_password_revokes_other_tokens_but_keeps_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'Anterior123']);
        $current = $user->createToken('actual')->plainTextToken;
        $user->createToken('otro');

        $this->withToken($current)->putJson('/api/v1/auth/password', ['current_password' => 'incorrecta', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])
            ->assertJsonValidationErrors('current_password');
        $this->app['auth']->forgetGuards();
        $this->withToken($current)->putJson('/api/v1/auth/password', ['current_password' => 'Anterior123', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])->assertOk();

        $this->assertTrue(Hash::check('NuevaClave123', $user->fresh()->password));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_user_can_review_and_revoke_other_sessions(): void
    {
        $user = User::factory()->create();
        $current = $user->createToken('Chrome en Windows')->plainTextToken;
        $other = $user->createToken('Teléfono')->accessToken;

        $this->withToken($current)->getJson('/api/v1/auth/sessions')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['name' => 'Chrome en Windows', 'current' => true])
            ->assertJsonFragment(['name' => 'Teléfono', 'current' => false]);

        $this->deleteJson("/api/v1/auth/sessions/{$other->id}")->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $other->id]);

        $currentId = $user->tokens()->firstOrFail()->id;
        $this->deleteJson("/api/v1/auth/sessions/{$currentId}")->assertUnprocessable();

        $user->createToken('Otra sesión');
        $this->deleteJson('/api/v1/auth/sessions')->assertOk();
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_api_responses_include_defensive_security_headers(): void
    {
        $requestId = (string) Str::uuid();
        $this->withHeader('X-Request-ID', $requestId)->getJson('/api/v1/school')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'")
            ->assertHeader('X-Request-ID', $requestId);

        $generated = $this->withHeader('X-Request-ID', "invalid\nvalue")->getJson('/api/v1/school')->assertOk()->headers->get('X-Request-ID');
        $this->assertTrue(Str::isUuid($generated));
    }

    public function test_readiness_endpoint_checks_critical_dependencies_without_exposing_details(): void
    {
        $this->getJson('/api/health/ready')->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', true)
            ->assertJsonPath('checks.cache', true)
            ->assertJsonPath('checks.storage', true)
            ->assertJsonPath('checks.queue', true)
            ->assertJsonMissingPath('exception');
    }

    public function test_two_factor_authentication_setup_login_recovery_and_disable_flow(): void
    {
        $user = User::factory()->create(['password' => 'Correcta12345']);
        $this->asUser($user)->postJson('/api/v1/auth/two-factor/setup', ['current_password' => 'incorrecta'])
            ->assertJsonValidationErrors('current_password');
        $setup = $this->postJson('/api/v1/auth/two-factor/setup', ['current_password' => 'Correcta12345'])->assertOk()
            ->assertJsonStructure(['data' => ['secret', 'provisioning_uri']]);
        $secret = $setup->json('data.secret');
        $this->assertStringStartsWith('otpauth://totp/', $setup->json('data.provisioning_uri'));
        $this->assertNotSame($secret, $user->getRawOriginal('two_factor_secret'));

        $code = TOTP::createFromSecret($secret)->now();
        $recoveryCodes = $this->postJson('/api/v1/auth/two-factor/confirm', ['code' => $code])->assertOk()
            ->assertJsonCount(8, 'data.recovery_codes')->json('data.recovery_codes');
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.two_factor_enabled', true)->assertJsonMissing(['two_factor_secret']);

        $this->asGuest()->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Correcta12345'])
            ->assertJsonValidationErrors('two_factor_code');
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Correcta12345', 'two_factor_code' => '000000'])
            ->assertJsonValidationErrors('two_factor_code');
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Correcta12345', 'two_factor_code' => $code])->assertOk();

        $recoveryLogin = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Correcta12345', 'two_factor_code' => $recoveryCodes[0]])->assertOk();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Correcta12345', 'two_factor_code' => $recoveryCodes[0]])
            ->assertJsonValidationErrors('two_factor_code');

        $token = $recoveryLogin->json('data.token');
        $disableCode = TOTP::createFromSecret($secret)->now();
        $this->withToken($token)->deleteJson('/api/v1/auth/two-factor', ['current_password' => 'Correcta12345', 'code' => $disableCode])->assertOk();
        $this->assertNull($user->fresh()->two_factor_confirmed_at);
    }

    public function test_sensitive_account_changes_are_rate_limited(): void
    {
        $user = User::factory()->create(['password' => 'Correcta12345']);
        $this->asUser($user);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson('/api/v1/auth/two-factor/setup', ['current_password' => 'incorrecta'])
                ->assertJsonValidationErrors('current_password');
        }

        $this->postJson('/api/v1/auth/two-factor/setup', ['current_password' => 'incorrecta'])
            ->assertTooManyRequests();
    }

    public function test_recovery_email_links_to_the_frontend_and_response_is_generic(): void
    {
        Notification::fake();
        config(['app.frontend_url' => 'https://colegio.example']);
        $user = User::factory()->create();

        $message = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertStatus(202)->json('message');
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
            $this->assertStringStartsWith('https://colegio.example/restablecer-contrasena?token=', $notification->toMail($user)->actionUrl);

            return true;
        });
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'inexistente@test.local'])->assertStatus(202)->assertJsonPath('message', $message);
        $disabled = User::factory()->create(['active' => false]);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $disabled->email])->assertStatus(202)->assertJsonPath('message', $message);
        Notification::assertNotSentTo($disabled, ResetPasswordNotification::class);
    }

    public function test_reset_changes_password_once_revokes_tokens_and_rejects_bad_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('previo');
        $data = ['email' => $user->email, 'token' => Password::createToken($user), 'password' => 'NuevaClave12345', 'password_confirmation' => 'NuevaClave12345'];
        $oldRemember = $user->remember_token;

        $this->postJson('/api/v1/auth/reset-password', $data)->assertOk();
        $this->assertTrue(Hash::check($data['password'], $user->fresh()->password));
        $this->assertNotSame($oldRemember, $user->fresh()->remember_token);
        $this->assertSame(0, $user->tokens()->count());

        $this->postJson('/api/v1/auth/reset-password', $data)->assertJsonValidationErrors('email');
        $data['token'] = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->postJson('/api/v1/auth/reset-password', $data)->assertJsonValidationErrors('email');
        $data['token'] = Password::createToken($user);
        $user->update(['active' => false]);
        $this->postJson('/api/v1/auth/reset-password', $data)->assertJsonValidationErrors('email');
    }

    public function test_recovery_requests_are_rate_limited(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertStatus(202);
        }
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertStatus(429);
    }

    public function test_errors_are_always_json(): void
    {
        $this->get('/api/v1/students')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->get('/api/v1/ruta-inexistente')->assertNotFound()->assertJsonStructure(['message']);
        $this->asUser(User::factory()->create(['role' => 'apoderado']))->get('/api/v1/students')->assertForbidden()->assertJsonStructure(['message']);
    }
}
