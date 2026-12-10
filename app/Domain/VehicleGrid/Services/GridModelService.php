<?php

namespace App\Domain\VehicleGrid\Services;

use App\Domain\VehicleGrid\Models\Grid;
use App\Domain\VehicleGrid\Models\GridModel;
use App\Domain\VehicleGrid\Models\GridModelVersion;
use App\Providers\Phase2NotificationServiceProvider;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F41 - Logique metier de la grille des vehicules.
 * - Toute modification d'un modele Actif est historisee (RG-F41-11)
 * - Le code modele est permanent, jamais reutilise (RG-F41-07)
 * - Substitution : un modele remplace un autre (replaces_model_id)
 */
class GridModelService
{
    /**
     * Cree un modele dans une grille, historise en 'create'.
     */
    public function create(Grid $grid, array $data, ?string $changedBy = null): GridModel
    {
        if (!$grid->isEditable()) {
            throw new RuntimeException("La grille {$grid->version} n'est pas en revision, impossible d'ajouter un modele.");
        }

        if (GridModel::where('code', $data['code'])->exists()) {
            // RG-F41-07 : code permanent, jamais reutilise
            throw new RuntimeException("Le code modele {$data['code']} existe deja (actif ou inactif). Choisir un nouveau code.");
        }

        // CT-F41-04 : rejet d'un doublon (marque + modele + version + categorie) sur un modele Actif.
        // On verifie uniquement contre les modeles actifs : le substitut d'un ancien modele
        // peut legitimement reutiliser le meme couple marque/modele avec un nouveau code.
        if (!empty($data['brand']) && !empty($data['model'])) {
            $dupe = GridModel::where('status', 'active')
                ->where('brand', $data['brand'])
                ->where('model', $data['model'])
                ->where('version', $data['version'] ?? null)
                ->where('category_code', $data['category_code'] ?? null)
                ->exists();
            if ($dupe) {
                throw new RuntimeException("CT-F41-04 : un modele actif existe deja pour {$data['brand']} {$data['model']} {$data['version']} / {$data['category_code']}. Soumettez une evolution F41 (substitution) au lieu d'un doublon.");
            }
        }

        return DB::transaction(function () use ($grid, $data, $changedBy) {
            $model = GridModel::create(array_merge($data, [
                'grid_id' => $grid->id,
                'status' => $data['status'] ?? 'draft',
                'created_by' => $changedBy,
            ]));

            GridModelVersion::create([
                'grid_model_id' => $model->id,
                'version_data' => $model->toArray(),
                'diff' => null,
                'change_type' => 'create',
                'motif' => $data['motif'] ?? null,
                'changed_by' => $changedBy,
                'changed_at' => now(),
            ]);

            return $model;
        });
    }

    /**
     * Modifie un modele, historise diff avant/apres (RG-F41-11).
     * Les champs sensibles : reference_price, warranty_*, technical_specs, options, dealer_ids.
     */
    public function update(GridModel $model, array $data, ?string $motif = null, ?string $changedBy = null): GridModel
    {
        return DB::transaction(function () use ($model, $data, $motif, $changedBy) {
            $before = $model->toArray();
            $model->update($data);
            $after = $model->fresh()->toArray();

            $diff = $this->computeDiff($before, $after);

            GridModelVersion::create([
                'grid_model_id' => $model->id,
                'version_data' => $after,
                'diff' => $diff,
                'change_type' => 'update',
                'motif' => $motif,
                'changed_by' => $changedBy,
                'changed_at' => now(),
            ]);

            return $model;
        });
    }

    /**
     * Fait passer un modele Draft -> Active.
     */
    public function activate(GridModel $model, ?string $changedBy = null): GridModel
    {
        if ($model->status === 'active') {
            return $model;
        }
        if ($model->status === 'inactive') {
            throw new RuntimeException("Impossible de reactiver un modele inactive (RG-F41-07). Creer un nouveau code.");
        }

        return DB::transaction(function () use ($model, $changedBy) {
            $model->update([
                'status' => 'active',
                'activated_at' => now()->toDateString(),
                'activated_by' => $changedBy,
            ]);

            GridModelVersion::create([
                'grid_model_id' => $model->id,
                'version_data' => $model->fresh()->toArray(),
                'change_type' => 'activate',
                'changed_by' => $changedBy,
                'changed_at' => now(),
            ]);

            return $model;
        });
    }

    /**
     * Fait passer un modele Active -> Inactive. Conserve l'historique, code jamais reutilise.
     */
    public function deactivate(GridModel $model, string $motif, ?string $changedBy = null): GridModel
    {
        if ($model->status !== 'active') {
            throw new RuntimeException("Seul un modele Actif peut etre desactive.");
        }

        return DB::transaction(function () use ($model, $motif, $changedBy) {
            $model->update([
                'status' => 'inactive',
                'inactivated_at' => now()->toDateString(),
                'inactivated_by' => $changedBy,
                'inactivation_motif' => $motif,
            ]);

            GridModelVersion::create([
                'grid_model_id' => $model->id,
                'version_data' => $model->fresh()->toArray(),
                'change_type' => 'deactivate',
                'motif' => $motif,
                'changed_by' => $changedBy,
                'changed_at' => now(),
            ]);

            // RG-F41-12 + CT-F41-07 : alerte DLA + DBCG si des offres F04 retenues
            // ne sont pas encore engagees en commande F05 sur ce modele.
            $pendingOffers = DB::table('sourcing_offers as so')
                ->leftJoin('order_lines as ol', 'ol.model_code', '=', 'so.model_code')
                ->where('so.model_code', $model->code)
                ->where('so.is_retained', true)
                ->whereNull('ol.id')
                ->count();

            if ($pendingOffers > 0) {
                Phase2NotificationServiceProvider::writeDbNotifications(
                    roles: ['agent_dla', 'validateur_dla', 'agent_dbcg', 'validateur_dbcg'],
                    type: 'f41.model_inactivated_with_pending_f04',
                    title: 'Modele desactive avec lignes F04 non commandees',
                    body: "Le modele {$model->code} ({$model->brand} {$model->model}) a ete desactive mais reste reference sur {$pendingOffers} offre(s) F04 retenue(s) non encore commandee(s). Reorientez ces lignes vers un modele actif.",
                    data: [
                        'grid_model_id' => $model->id,
                        'model_code' => $model->code,
                        'pending_offers' => $pendingOffers,
                        'url' => url("/f41/{$model->grid_id}/models/{$model->id}"),
                    ],
                );
            }

            return $model;
        });
    }

    /**
     * Cree un nouveau modele qui remplace un ancien (substitution).
     * L'ancien passe Inactif, le nouveau est Draft (puis Active apres validation).
     */
    public function substitute(GridModel $old, array $newData, string $motif, ?string $changedBy = null): GridModel
    {
        return DB::transaction(function () use ($old, $newData, $motif, $changedBy) {
            // 1. Creer le remplacant
            $new = $this->create($old->grid, array_merge($newData, [
                'replaces_model_id' => $old->id,
                'substitution_motif' => $motif,
                'status' => 'draft',
            ]), $changedBy);

            // 2. Historiser la substitution cote ancien
            GridModelVersion::create([
                'grid_model_id' => $old->id,
                'version_data' => $old->fresh()->toArray(),
                'change_type' => 'substitution',
                'motif' => "Remplace par {$new->code} : {$motif}",
                'changed_by' => $changedBy,
                'changed_at' => now(),
            ]);

            // 3. Desactiver l'ancien
            if ($old->status === 'active') {
                $this->deactivate($old, "Substitution par {$new->code}", $changedBy);
            }

            return $new;
        });
    }

    /**
     * Supprime un modele qui n'a jamais ete rattache a un vehicule ou une ligne F04.
     * RG-F41-08 + RG-F41-10 + CT-F41-05.
     */
    public function delete(GridModel $model): void
    {
        // RG-F41-08 : modele deja rattache a un vehicule -> blocage.
        $vehicleCount = DB::table('vehicles')->where('model_code', $model->code)->count();
        if ($vehicleCount > 0) {
            throw new RuntimeException("CT-F41-05 : ce modele est rattache a {$vehicleCount} vehicule(s). La suppression est interdite (RG-F41-08).");
        }

        // CT-F41-05 : modele deja rattache a une ligne F04 (sourcing offer) -> blocage.
        $offerCount = DB::table('sourcing_offers')->where('model_code', $model->code)->count();
        if ($offerCount > 0) {
            throw new RuntimeException("CT-F41-05 : ce modele est rattache a {$offerCount} offre(s) de sourcing F04. La suppression est interdite.");
        }

        // CT-F41-05 : modele deja rattache a une ligne d'ordre F05 -> blocage.
        $orderLineCount = DB::table('order_lines')->where('model_code', $model->code)->count();
        if ($orderLineCount > 0) {
            throw new RuntimeException("CT-F41-05 : ce modele est rattache a {$orderLineCount} ligne(s) de commande F05. La suppression est interdite.");
        }

        // RG-F41-10 : seuls les brouillons jamais rattaches peuvent etre supprimes.
        if ($model->status !== 'draft') {
            throw new RuntimeException("RG-F41-10 : seul un modele en brouillon jamais rattache peut etre supprime. Utilisez la desactivation ou la substitution.");
        }

        DB::transaction(function () use ($model) {
            // On garde l'historique (versions) pour tracabilite; soft delete logique
            // via suppression physique ici car aucun lien metier n'existe.
            GridModelVersion::where('grid_model_id', $model->id)->delete();
            $model->delete();
        });
    }

    protected function computeDiff(array $before, array $after): array
    {
        $diff = [];
        $tracked = [
            'nature',
            'reference_price', 'price_date',
            'warranty_duration_months', 'warranty_km',
            'delivery_lead_weeks',
            'technical_specs', 'options', 'dealer_ids', 'attachments',
            'brand', 'model', 'version', 'usage', 'category_code',
        ];

        foreach ($tracked as $key) {
            $b = $before[$key] ?? null;
            $a = $after[$key] ?? null;
            if ($b !== $a) {
                $diff[$key] = ['before' => $b, 'after' => $a];
            }
        }

        return $diff;
    }
}
