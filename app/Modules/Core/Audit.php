<?php

namespace App\Modules\Core;

use App\Modules\Core\Models\AuditLog;
use App\Modules\Organization\Models\Unit;

class Audit
{
    public static function record(string $action, $model, ?array $before = null): void
    {
        $safe = fn ($data) => array_diff_key($data, array_flip(['password', 'remember_token', 'body']));
        AuditLog::create(['user_id' => auth()->id(), 'unit_id' => $model instanceof Unit ? $model->id : ($model->unit_id ?? null), 'action' => $action, 'entity' => get_class($model), 'entity_id' => $model->id, 'before' => $before ? $safe($before) : null, 'after' => $safe($model->toArray())]);
    }
}
