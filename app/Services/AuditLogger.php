<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public function record(Model $model, string $action): void
    {
        $exclude = property_exists($model, 'auditExclude') ? $model::$auditExclude : [];

        $oldData = $action === 'updated'
            ? collect($model->getOriginal())->only(array_keys($model->getChanges()))->except($exclude)->toArray()
            : null;

        $newData = $action === 'updated'
            ? collect($model->getChanges())->except($exclude)->toArray()
            : collect($model->getAttributes())->except($exclude)->toArray();

        AuditLog::create([
            'user_id' => auth()->id(),
            'entity' => class_basename($model),
            'entity_id' => $model->getKey(),
            'action' => $action,
            'old_data' => $oldData,
            'new_data' => $newData,
            'ip_address' => request()->ip(),
        ]);
    }
}
