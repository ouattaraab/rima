<?php

namespace App\Console\Commands;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use App\Providers\Phase2NotificationServiceProvider;
use Illuminate\Console\Command;

/**
 * F42 P1-14 : CT-F42-11 — alerte sur paramètre obligatoire sans valeur en vigueur.
 * Un référentiel 'is_system' est considéré obligatoire pour le fonctionnement de PRIMA.
 */
class F42MissingMandatoryAlert extends Command
{
    protected $signature = 'f42:missing-mandatory-alert';
    protected $description = 'F42 - Alerte sur les référentiels obligatoires sans valeur en vigueur (CT-F42-11).';

    public function handle(): int
    {
        $mandatory = Referential::where('is_system', true)->where('is_active', true)->get();
        $missing = [];

        foreach ($mandatory as $ref) {
            $hasActive = ReferentialValue::where('referential_id', $ref->id)
                ->where('status', 'active')
                ->exists();
            if (!$hasActive) {
                $missing[] = $ref;
            }
        }

        if (empty($missing)) {
            $this->info('F42 CT-F42-11 : tous les référentiels obligatoires ont une valeur en vigueur.');
            return self::SUCCESS;
        }

        foreach ($missing as $ref) {
            Phase2NotificationServiceProvider::writeDbNotifications(
                roles: ['admin_sodeci', 'admin_fonctionnel'],
                type: 'f42.missing_mandatory',
                title: 'Paramètre obligatoire sans valeur en vigueur',
                body: "Le référentiel obligatoire {$ref->code} ({$ref->label}) n'a aucune valeur en vigueur. Les fonctionnalités dépendantes vont dysfonctionner.",
                data: [
                    'referential_id' => $ref->id,
                    'referential_code' => $ref->code,
                    'url' => url("/f42/{$ref->id}"),
                ],
            );
        }

        $count = count($missing);
        $this->warn("F42 CT-F42-11 : {$count} référentiel(s) obligatoire(s) sans valeur en vigueur — admin notifié.");
        return self::SUCCESS;
    }
}
