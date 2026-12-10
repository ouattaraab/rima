<?php

namespace App\Domain\VehicleGrid\Controllers\Web\F41;

use App\Domain\VehicleGrid\Models\Grid;
use App\Domain\VehicleGrid\Models\GridModel;
use App\Domain\VehicleGrid\Models\GridModelVersion;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F41 - §États et reporting (5 vues CDC).
 */
class GridReportController extends Controller
{
    /**
     * §État 1 : Grille en vigueur par categorie/usage.
     * Repartition des modeles actifs de la grille validee courante.
     */
    public function active(Request $request): View
    {
        $grid = Grid::where('status', 'validated')->orderByDesc('effective_from')->first();
        $groupBy = $request->query('group_by', 'category_code');

        $byGroup = collect();
        $models = collect();
        if ($grid) {
            $models = $grid->models()->where('status', 'active')->orderBy($groupBy)->orderBy('brand')->get();
            $byGroup = $models->groupBy($groupBy);
        }

        return view('f41.reports.active', compact('grid', 'models', 'byGroup', 'groupBy'));
    }

    /**
     * §État 2 : Historique des versions d'un modele + comparatif avant/apres.
     */
    public function history(Request $request): View
    {
        $modelCode = $request->query('model_code');
        $model = null;
        $versions = collect();
        if ($modelCode) {
            $model = GridModel::where('code', $modelCode)->first();
            if ($model) {
                $versions = GridModelVersion::where('grid_model_id', $model->id)
                    ->orderByDesc('changed_at')
                    ->get();
            }
        }

        $allModels = GridModel::orderBy('code')->get(['id', 'code', 'brand', 'model']);

        return view('f41.reports.history', compact('model', 'versions', 'allModels', 'modelCode'));
    }

    /**
     * §État 3 : Table de correspondance remplaces/substitutions.
     * Montre les chaines de substitution (replaces_model_id).
     */
    public function substitutions(): View
    {
        $chains = GridModel::whereNotNull('replaces_model_id')
            ->with(['replacedModel', 'grid'])
            ->orderByDesc('created_at')
            ->get();

        return view('f41.reports.substitutions', compact('chains'));
    }

    /**
     * §État 4 : Modeles inactifs encore rattaches a des vehicules au parc.
     * Compte les vehicules par modele inactif.
     */
    public function inactiveStillInFleet(): View
    {
        // On passe par la table vehicles filtree par code.
        $rows = DB::table('grid_models as gm')
            ->leftJoin('vehicles as v', 'v.model_code', '=', 'gm.code')
            ->where('gm.status', 'inactive')
            ->select('gm.code', 'gm.brand', 'gm.model', 'gm.version', 'gm.inactivated_at', 'gm.inactivation_motif',
                DB::raw('COUNT(v.id) as vehicle_count'))
            ->groupBy('gm.code', 'gm.brand', 'gm.model', 'gm.version', 'gm.inactivated_at', 'gm.inactivation_motif')
            ->orderByDesc('vehicle_count')
            ->get();

        return view('f41.reports.inactive_in_fleet', compact('rows'));
    }

    /**
     * §État 5 : Lignes d'acquisition (F04 retenues, F05 non emises) a reorienter.
     * Offres F04 retenues sur un modele inactif, sans ligne F05 encore engagee.
     */
    public function toReorient(): View
    {
        $rows = DB::table('sourcing_offers as so')
            ->join('grid_models as gm', 'gm.code', '=', 'so.model_code')
            ->join('sourcings as s', 's.id', '=', 'so.sourcing_id')
            ->leftJoin('order_lines as ol', 'ol.model_code', '=', 'so.model_code')
            ->where('so.is_retained', true)
            ->where('gm.status', 'inactive')
            ->whereNull('ol.id')
            ->select('so.id as offer_id', 'so.model_code', 'gm.brand', 'gm.model', 'gm.version',
                'gm.inactivated_at', 'so.price_ht', 'so.sourcing_id', 's.sourcing_number')
            ->orderByDesc('so.updated_at')
            ->get();

        return view('f41.reports.to_reorient', compact('rows'));
    }
}
