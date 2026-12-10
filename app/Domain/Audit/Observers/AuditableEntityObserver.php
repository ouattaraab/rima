<?php

namespace App\Domain\Audit\Observers;

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Observer générique qui journalise les créations / modifications / suppressions
 * sur les entités métier Phase 2. Enregistré par Phase2NotificationServiceProvider.
 *
 * Le hash chain est géré séparément par App\Domain\Audit\Observers\AuditLogObserver,
 * qui se déclenche sur l'insert des audit_logs créés ici.
 */
class AuditableEntityObserver
{
    public function created(Model $model): void
    {
        $this->log($model, 'created', [
            'after' => $this->sanitize($model->getAttributes()),
        ]);
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        if (empty($changes)) {
            return;
        }

        $before = [];
        foreach (array_keys($changes) as $key) {
            $before[$key] = $model->getOriginal($key);
        }

        $this->log($model, 'updated', [
            'before' => $this->sanitize($before),
            'after' => $this->sanitize($changes),
        ]);
    }

    public function deleted(Model $model): void
    {
        $this->log($model, 'deleted', [
            'before' => $this->sanitize($model->getOriginal()),
        ]);
    }

    private function log(Model $model, string $action, array $diff): void
    {
        $entityType = method_exists($model, 'getMorphClass')
            ? $model->getMorphClass()
            : get_class($model);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action . '.' . class_basename($model),
            'entity_type' => $entityType,
            'entity_id' => (string) $model->getKey(),
            'ip_address' => $this->getIp(),
            'user_agent' => $this->getUserAgent(),
            'request_body' => $diff,
            'response_status' => null,
            'source' => 'observer',
        ]);
    }

    private function sanitize(array $attributes): array
    {
        unset($attributes['password'], $attributes['remember_token'], $attributes['two_factor_secret']);

        return array_map(function ($value) {
            if (is_resource($value) || is_object($value)) {
                return '[non-scalar]';
            }
            return $value;
        }, $attributes);
    }

    private function getIp(): ?string
    {
        try {
            return Request::ip();
        } catch (\Throwable) {
            return null;
        }
    }

    private function getUserAgent(): ?string
    {
        try {
            return substr((string) Request::userAgent(), 0, 500);
        } catch (\Throwable) {
            return null;
        }
    }
}
