<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    public static function bootAuditable()
    {
        static::created(function ($model) {
            static::logAudit($model, 'created', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            if ($model->isDirty()) {
                $dirty = $model->getDirty();
                $original = [];
                $new = [];

                foreach ($dirty as $key => $value) {
                    // Ignore updated_at column
                    if ($key === 'updated_at') {
                        continue;
                    }
                    $original[$key] = $model->getOriginal($key);
                    $new[$key] = $value;
                }

                if (!empty($new)) {
                    static::logAudit($model, 'updated', $original, $new);
                }
            }
        });

        static::deleted(function ($model) {
            static::logAudit($model, 'deleted', $model->getAttributes(), null);
        });
    }

    protected static function logAudit($model, $action, $previous, $new)
    {
        $modelName = strtolower(class_basename($model));
        $fullAction = "{$modelName}_{$action}";

        // If the action is user-created but it's a login, it's already logged.
        // We log standard Eloquent edits here.
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $fullAction,
            'entity_type' => class_basename($model),
            'entity_id' => $model->id,
            'previous_value' => $previous,
            'new_value' => $new,
        ]);
    }
}
