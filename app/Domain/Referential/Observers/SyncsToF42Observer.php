<?php

namespace App\Domain\Referential\Observers;

use App\Domain\Referential\Concerns\SyncsToF42;
use App\Domain\Referential\Services\LegacyReferentialSyncService;
use Illuminate\Database\Eloquent\Model;

/**
 * Observer generique applique a tous les modeles legacy qui implementent SyncsToF42.
 * A chaque create/update/delete sur une table legacy, la valeur F42 correspondante
 * est automatiquement synchronisee.
 */
class SyncsToF42Observer
{
    public function __construct(private readonly LegacyReferentialSyncService $sync) {}

    public function created(Model $model): void
    {
        $this->push($model);
    }

    public function updated(Model $model): void
    {
        $this->push($model);
    }

    public function deleted(Model $model): void
    {
        if (!$model instanceof SyncsToF42) {
            return;
        }
        $this->sync->inactivate(
            $model->f42ReferentialCode(),
            $model->f42ValueCode(),
            (string) $model->getKey(),
        );
    }

    private function push(Model $model): void
    {
        if (!$model instanceof SyncsToF42) {
            return;
        }
        $this->sync->upsert(
            referentialCode: $model->f42ReferentialCode(),
            valueCode: $model->f42ValueCode(),
            label: $model->f42Label(),
            valueJson: $model->f42ValueJson(),
            scopeJson: $model->f42ScopeJson(),
            active: $model->f42IsActive(),
        );
    }
}
