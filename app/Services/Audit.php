<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    public static function record(string $action, Model $model, array $before = [], array $after = []): void
    {
        $redact = function (array $values): array {
            foreach (['password', 'remember_token', 'request_id', 'path', 'logo_path'] as $key) {
                if (array_key_exists($key, $values)) {
                    $values[$key] = '[oculto]';
                }
            }
            unset($values['created_at'], $values['updated_at']);

            return $values;
        };
        AuditLog::create(['user_id' => auth()->id(), 'action' => $action, 'subject_type' => class_basename($model),
            'subject_id' => $model->getKey(), 'before' => $redact($before), 'after' => $redact($after), 'created_at' => now()]);
    }
}
