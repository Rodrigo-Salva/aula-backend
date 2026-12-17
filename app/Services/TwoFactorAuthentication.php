<?php

namespace App\Services;

use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OTPHP\TOTP;

class TwoFactorAuthentication
{
    public function newSecret(): string
    {
        return TOTP::generate()->getSecret();
    }

    public function provisioningUri(User|PlatformAdmin $user): string
    {
        $totp = TOTP::createFromSecret($user->two_factor_secret);
        $totp->setLabel($user->email);
        $totp->setIssuer((string) config('app.name'));

        return $totp->getProvisioningUri();
    }

    public function verifyTotp(User|PlatformAdmin $user, string $code): bool
    {
        if (! $user->two_factor_secret || ! preg_match('/^\d{6}$/D', $code)) {
            return false;
        }

        return TOTP::createFromSecret($user->two_factor_secret)->verify($code, null, 15);
    }

    public function generateRecoveryCodes(): array
    {
        return array_map(
            fn () => implode('-', str_split(strtoupper(bin2hex(random_bytes(5))), 5)),
            range(1, 8),
        );
    }

    public function hashRecoveryCodes(array $codes): array
    {
        return array_map(fn (string $code) => $this->recoveryHash($code), $codes);
    }

    public function verifyOrConsume(User|PlatformAdmin $user, string $code): bool
    {
        if ($this->verifyTotp($user, $code)) {
            return true;
        }

        $hash = $this->recoveryHash($code);

        return DB::transaction(function () use ($user, $hash): bool {
            $lockedUser = $user->newQuery()->lockForUpdate()->findOrFail($user->getKey());
            $codes = $lockedUser->two_factor_recovery_codes ?? [];
            $index = array_search($hash, $codes, true);
            if ($index === false) {
                return false;
            }

            unset($codes[$index]);
            $lockedUser->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

            return true;
        });
    }

    public function beginSetup(User|PlatformAdmin $user, string $currentPassword): array
    {
        abort_if($user->two_factor_confirmed_at, 409, 'La verificación en dos pasos ya está activa.');
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages(['current_password' => trans('auth.password')]);
        }

        $user->forceFill([
            'two_factor_secret' => $this->newSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return ['secret' => $user->two_factor_secret, 'provisioning_uri' => $this->provisioningUri($user)];
    }

    public function confirmSetup(User|PlatformAdmin $user, string $code): array
    {
        abort_if($user->two_factor_confirmed_at, 409, 'La verificación en dos pasos ya está activa.');
        if (! $user->two_factor_secret || ! $this->verifyTotp($user, $code)) {
            throw ValidationException::withMessages(['code' => 'El código de verificación no es válido.']);
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => $this->hashRecoveryCodes($recoveryCodes),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->revokeOtherTokens($user);

        return $recoveryCodes;
    }

    public function disable(User|PlatformAdmin $user, string $currentPassword, string $code): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages(['current_password' => trans('auth.password')]);
        }
        if (! $user->two_factor_confirmed_at || ! $this->verifyOrConsume($user, $code)) {
            throw ValidationException::withMessages(['code' => 'El código de verificación no es válido.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $this->revokeOtherTokens($user);
    }

    private function revokeOtherTokens(User|PlatformAdmin $user): void
    {
        $currentId = $user->currentAccessToken()?->getKey();
        $user->tokens()->when($currentId, fn ($query) => $query->whereKeyNot($currentId))->delete();
    }

    private function recoveryHash(string $code): string
    {
        $normalized = strtoupper(str_replace([' ', '-'], '', trim($code)));

        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }
}
