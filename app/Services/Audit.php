<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    public static function record(string $action, Model $model, array $before = [], array $after = []): void
    {
        $redact = function (array $values): array {
            foreach (['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'request_id', 'path', 'logo_path'] as $key) {
                if (array_key_exists($key, $values)) {
                    $values[$key] = '[oculto]';
                }
            }
            unset($values['created_at'], $values['updated_at']);

            return $values;
        };
        $actor = auth()->user();
        AuditLog::create(['user_id' => $actor instanceof User ? $actor->id : null, 'action' => $action, 'subject_type' => class_basename($model),
            'subject_id' => $model->getKey(), 'before' => $redact($before), 'after' => $redact($after), 'created_at' => now()]);
    }
}
