<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(function ($model) {
            app(AuditLogger::class)->record($model, 'created');
        });

        static::updated(function ($model) {
            if ($model->getChanges() === []) {
                return;
            }

            app(AuditLogger::class)->record($model, 'updated');
        });
    }
}
