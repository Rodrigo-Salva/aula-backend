<?php

namespace App\Observers;

use App\Services\Audit;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    public function created(Model $model): void
    {
        Audit::record('created', $model, [], $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        unset($changes['updated_at']);
        if ($changes) {
            Audit::record('updated', $model, array_intersect_key($model->getRawOriginal(), $changes), $changes);
        }
    }

    public function deleted(Model $model): void
    {
        Audit::record('deleted', $model, $model->getAttributes());
    }
}
