<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use OTPHP\TOTP;

class TwoFactorAuthentication
{
    public function newSecret(): string
    {
        return TOTP::generate()->getSecret();
    }

    public function provisioningUri(User $user): string
    {
        $totp = TOTP::createFromSecret($user->two_factor_secret);
        $totp->setLabel($user->email);
        $totp->setIssuer((string) config('app.name'));

        return $totp->getProvisioningUri();
    }

    public function verifyTotp(User $user, string $code): bool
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

    public function verifyOrConsume(User $user, string $code): bool
    {
        if ($this->verifyTotp($user, $code)) {
            return true;
        }

        $hash = $this->recoveryHash($code);

        return DB::transaction(function () use ($user, $hash): bool {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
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

    private function recoveryHash(string $code): string
    {
        $normalized = strtoupper(str_replace([' ', '-'], '', trim($code)));

        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }
}
