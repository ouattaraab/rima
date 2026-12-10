<?php

namespace App\Domain\VehicleGrid\Controllers\Web\F41;

use App\Domain\VehicleGrid\Models\Grid;
use App\Http\Controllers\Controller;
use App\Providers\Phase2NotificationServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * F41 - CRUD des versions de la grille des vehicules.
 * Une seule version Validated est applicable a la fois.
 */
class GridController extends Controller
{
    public function index(Request $request): View
    {
        $grids = Grid::query()
            ->withCount('models')
            ->orderByDesc('effective_from')
            ->orderByDesc('created_at')
            ->paginate(15);

        $activeGrid = Grid::where('status', 'validated')->orderByDesc('effective_from')->first();

        return view('f41.index', compact('grids', 'activeGrid'));
    }

    public function show(Grid $grid, Request $request): View
    {
        $nature = $request->query('nature');
        $categoryCode = $request->query('category');
        $status = $request->query('status');

        $models = $grid->models()
            ->when($nature, fn ($q) => $q->where('nature', $nature))
            ->when($categoryCode, fn ($q) => $q->where('category_code', $categoryCode))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('nature')
            ->orderBy('category_code')
            ->orderBy('brand')
            ->paginate(25)
            ->withQueryString();

        $categories = $grid->models()->distinct()->pluck('category_code');

        return view('f41.show', compact('grid', 'models', 'categories', 'nature', 'categoryCode', 'status'));
    }

    public function create(): View
    {
        return view('f41.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = Validator::make($request->all(), [
            'version' => ['required', 'string', 'max:20', 'unique:vehicle_grids,version'],
            'effective_from' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ])->validate();

        $grid = Grid::create(array_merge($data, ['status' => 'revision']));

        return redirect()
            ->route('f41.show', $grid)
            ->with('success', "Grille {$grid->version} creee (en revision).");
    }

    /**
     * Soumet une grille en revision a la validation (gestionnaire DLA).
     * RG-F41-02 : premiere etape du workflow 4-yeux.
     * Notif CDC #1 : DBCG prevenu de la grille soumise.
     */
    public function submit(Grid $grid): RedirectResponse
    {
        if (!$grid->isSubmittable()) {
            return back()->with('error', "Seule une grille en revision avec au moins un modele peut etre soumise.");
        }

        $grid->update([
            'status' => 'submitted',
            'submitted_by' => auth()->id(),
            'submitted_at' => now(),
        ]);

        // CDC F41 Notif #1 : evolutions soumises a validation -> DBCG + validateur DLA
        Phase2NotificationServiceProvider::writeDbNotifications(
            roles: ['validateur_dla', 'agent_dbcg', 'validateur_dbcg'],
            type: 'f41.grid_submitted',
            title: 'Grille vehicules soumise a validation',
            body: "La grille {$grid->version} a ete soumise pour validation par la DLA.",
            data: [
                'grid_id' => $grid->id,
                'version' => $grid->version,
                'url' => url("/f41/{$grid->id}"),
            ],
        );

        return back()->with('success', "Grille {$grid->version} soumise a validation.");
    }

    /**
     * Validation finale (validateur DLA uniquement, permission grid.validate).
     * RG-F41-02 + RG-F41-03 : archive automatiquement toute autre grille validated.
     * Notif CDC #2 : DLA + DBCG + DFC + DCGFL.
     */
    public function validateGrid(Grid $grid): RedirectResponse
    {
        if (!$grid->isValidatable()) {
            return back()->with('error', "Seule une grille soumise peut etre validee.");
        }

        // RG-F41-03 : une seule grille validated effective a la fois.
        DB::transaction(function () use ($grid) {
            Grid::where('status', 'validated')
                ->where('id', '!=', $grid->id)
                ->update(['status' => 'archived']);

            $grid->update([
                'status' => 'validated',
                'validated_by' => auth()->id(),
                'validated_at' => now(),
                'effective_from' => $grid->effective_from ?? now()->toDateString(),
            ]);
        });

        // CDC F41 Notif #2 : grille validee -> DLA + DBCG + DFC + DCGFL
        Phase2NotificationServiceProvider::writeDbNotifications(
            roles: [
                'agent_dla', 'validateur_dla',
                'agent_dbcg', 'validateur_dbcg',
                'agent_dfc', 'validateur_dfc',
                'agent_dcgfl', 'validateur_dcgfl',
            ],
            type: 'f41.grid_validated',
            title: 'Grille vehicules validee et en vigueur',
            body: "La grille {$grid->version} est validee et en vigueur depuis le {$grid->effective_from?->format('d/m/Y')}. Elle sera appliquee a F01, F03, F04 et F05.",
            data: [
                'grid_id' => $grid->id,
                'version' => $grid->version,
                'effective_from' => $grid->effective_from?->toDateString(),
                'url' => url("/f41/{$grid->id}"),
            ],
        );

        return back()->with('success', "Grille {$grid->version} validee. Autres grilles validees archivees automatiquement.");
    }

    /**
     * Rejet par le validateur DLA : repasse en revision avec motif.
     */
    public function reject(Grid $grid, Request $request): RedirectResponse
    {
        if ($grid->status !== 'submitted') {
            return back()->with('error', "Seule une grille soumise peut etre rejetee.");
        }

        $data = Validator::make($request->all(), [
            'rejection_motif' => ['required', 'string', 'min:10'],
        ])->validate();

        $grid->update([
            'status' => 'revision',
            'rejected_by' => auth()->id(),
            'rejected_at' => now(),
            'rejection_motif' => $data['rejection_motif'],
            'submitted_by' => null,
            'submitted_at' => null,
        ]);

        return back()->with('success', "Grille {$grid->version} renvoyee en revision.");
    }

    public function archive(Grid $grid): RedirectResponse
    {
        if ($grid->status === 'archived') {
            return back();
        }
        $grid->update(['status' => 'archived']);
        return back()->with('success', "Grille {$grid->version} archivee.");
    }

    /**
     * Suppression (RG-F41-10) : uniquement grille en revision ET sans aucun modele.
     * Permission grid.delete.
     */
    public function destroy(Grid $grid): RedirectResponse
    {
        if ($grid->status !== 'revision') {
            return back()->with('error', "Seule une grille en revision peut etre supprimee.");
        }
        if ($grid->models()->count() > 0) {
            return back()->with('error', "Cette grille contient des modeles et ne peut pas etre supprimee.");
        }
        $version = $grid->version;
        $grid->delete();
        return redirect()->route('f41.index')->with('success', "Grille {$version} supprimee.");
    }

    /**
     * Export CSV de la grille active (ou grille donnee).
     */
    public function exportCsv(Grid $grid)
    {
        $filename = "grille_{$grid->version}_" . now()->format('Ymd') . ".csv";

        return response()->streamDownload(function () use ($grid) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 pour ouverture propre dans Excel (P2-14).
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Code', 'Nature', 'Categorie', 'Marque', 'Modele', 'Version',
                'Prix reference', 'Date prix', 'Garantie mois', 'Garantie km',
                'Delai livraison (sem)', 'Statut',
            ], ';');

            foreach ($grid->models()->orderBy('nature')->orderBy('brand')->get() as $m) {
                fputcsv($out, [
                    $m->code,
                    $m->nature,
                    $m->category_code,
                    $m->brand,
                    $m->model,
                    $m->version,
                    $m->reference_price,
                    optional($m->price_date)->format('Y-m-d'),
                    $m->warranty_duration_months,
                    $m->warranty_km,
                    $m->delivery_lead_weeks,
                    $m->status,
                ], ';');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
