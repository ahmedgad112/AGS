<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** Records who created, changed or deleted a model. Hidden attributes are never stored. */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => AuditLog::record($model, 'created', new: self::auditValues($model, $model->getAttributes())));

        static::updated(function (Model $model): void {
            $new = self::auditValues($model, $model->getChanges());

            if ($new !== []) {
                AuditLog::record($model, 'updated', self::auditValues($model, array_intersect_key($model->getPrevious(), $new)), $new);
            }
        });

        static::deleted(fn (Model $model) => AuditLog::record($model, 'deleted', self::auditValues($model, $model->getAttributes())));
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function auditValues(Model $model, array $values): array
    {
        return array_diff_key($values, array_flip([...$model->getHidden(), 'created_at', 'updated_at']));
    }
}
