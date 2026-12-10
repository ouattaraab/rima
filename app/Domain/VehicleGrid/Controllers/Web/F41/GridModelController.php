<?php

namespace App\Domain\VehicleGrid\Controllers\Web\F41;

use App\Domain\VehicleGrid\Models\Grid;
use App\Domain\VehicleGrid\Models\GridModel;
use App\Domain\VehicleGrid\Models\GridModelVersion;
use App\Domain\VehicleGrid\Requests\F41\StoreGridModelRequest;
use App\Domain\VehicleGrid\Requests\F41\SubstituteGridModelRequest;
use App\Domain\VehicleGrid\Requests\F41\UpdateGridModelRequest;
use App\Domain\VehicleGrid\Services\GridModelService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F41 - CRUD des modeles dans une grille.
 * Toutes les ecritures passent par GridModelService pour garantir historisation RG-F41-11.
 */
class GridModelController extends Controller
{
    public function __construct(private readonly GridModelService $service) {}

    public function create(Grid $grid): View
    {
        if (!$grid->isEditable()) {
            abort(403, "Cette grille n'est pas en revision.");
        }
        return view('f41.models.create', compact('grid'));
    }

    public function store(StoreGridModelRequest $request, Grid $grid): RedirectResponse
    {
        $model = $this->service->create($grid, $request->validated(), auth()->id());

        return redirect()
            ->route('f41.models.show', [$grid, $model])
            ->with('success', "Modele {$model->code} cree.");
    }

    public function show(Grid $grid, GridModel $model): View
    {
        if ($model->grid_id !== $grid->id) {
            abort(404);
        }

        $versions = GridModelVersion::where('grid_model_id', $model->id)
            ->orderByDesc('changed_at')
            ->get();

        return view('f41.models.show', compact('grid', 'model', 'versions'));
    }

    public function edit(Grid $grid, GridModel $model): View
    {
        if ($model->grid_id !== $grid->id) {
            abort(404);
        }
        if ($model->status === 'inactive') {
            abort(403, "Un modele inactive n'est plus modifiable (RG-F41-07).");
        }
        return view('f41.models.edit', compact('grid', 'model'));
    }

    public function update(UpdateGridModelRequest $request, Grid $grid, GridModel $model): RedirectResponse
    {
        if ($model->grid_id !== $grid->id) {
            abort(404);
        }

        $data = $request->validated();
        $motif = $data['motif'];
        unset($data['motif']);

        $this->service->update($model, $data, $motif, auth()->id());

        return redirect()
            ->route('f41.models.show', [$grid, $model])
            ->with('success', "Modele {$model->code} mis a jour.");
    }

    public function activate(Grid $grid, GridModel $model): RedirectResponse
    {
        if ($model->grid_id !== $grid->id) {
            abort(404);
        }
        $this->service->activate($model, auth()->id());

        $warnings = $this->collectWarnings($model->fresh());
        $redirect = back()->with('success', "Modele {$model->code} active.");
        if (!empty($warnings)) {
            $redirect = $redirect->with('warnings', $warnings);
        }
        return $redirect;
    }

    /**
     * CT-F41-08 + CT-F41-09 : regroupe les avertissements non-bloquants
     * detectes sur un modele apres son activation ou sa substitution.
     *
     * @return array<int, string>
     */
    private function collectWarnings(GridModel $model): array
    {
        $warnings = [];

        // CT-F41-09 : alerte si le prix date de plus de 12 mois (TODO PRM-41 configurable).
        $maxAgeMonths = 12;
        if ($model->price_date && $model->price_date->diffInMonths(now()) >= $maxAgeMonths) {
            $warnings[] = "CT-F41-09 : le prix de reference de ce modele ({$model->price_date->format('d/m/Y')}) a plus de {$maxAgeMonths} mois. Verifiez qu'il reste d'actualite.";
        }

        // CT-F41-08 : si c'est une substitution, prix nouveau > prix remplace.
        if ($model->replaces_model_id && $model->replacedModel) {
            $oldPrice = (float) $model->replacedModel->reference_price;
            $newPrice = (float) $model->reference_price;
            if ($newPrice > $oldPrice) {
                $diff = $newPrice - $oldPrice;
                $pct = $oldPrice > 0 ? round($diff / $oldPrice * 100, 1) : 0;
                $warnings[] = "CT-F41-08 : prix nouveau (" . number_format($newPrice, 0, ',', ' ') . " FCFA) superieur a l'ancien (" . number_format($oldPrice, 0, ',', ' ') . " FCFA), ecart +{$pct}%.";
            }
        }

        return $warnings;
    }

    public function deactivate(Request $request, Grid $grid, GridModel $model): RedirectResponse
    {
        if ($model->grid_id !== $grid->id) {
            abort(404);
        }
        $motif = $request->validate(['motif' => ['required', 'string', 'max:500']])['motif'];

        $this->service->deactivate($model, $motif, auth()->id());
        return back()->with('success', "Modele {$model->code} desactive.");
    }

    public function substituteForm(Grid $grid, GridModel $model): View
    {
        if ($model->grid_id !== $grid->id) {
            abort(404);
        }
        return view('f41.models.substitute', compact('grid', 'model'));
    }

    public function substitute(SubstituteGridModelRequest $request, Grid $grid, GridModel $model): RedirectResponse
    {
        if ($model->grid_id !== $grid->id) {
            abort(404);
        }

        $data = $request->validated();
        $motif = $data['motif'];
        unset($data['motif']);

        // RG-F41-06 : stocker les justificatifs obligatoires.
        $attachmentPaths = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                if ($file && $file->isValid()) {
                    $attachmentPaths[] = [
                        'path' => $file->store("f41/substitutions/{$grid->id}", 'public'),
                        'original_name' => $file->getClientOriginalName(),
                        'size' => $file->getSize(),
                        'uploaded_at' => now()->toIso8601String(),
                    ];
                }
            }
        }
        unset($data['attachments']);
        $data['attachments'] = $attachmentPaths;

        $new = $this->service->substitute($model, $data, $motif, auth()->id());

        $warnings = $this->collectWarnings($new->fresh());
        $redirect = redirect()
            ->route('f41.models.show', [$grid, $new])
            ->with('success', "Modele {$model->code} remplace par {$new->code}.");
        if (!empty($warnings)) {
            $redirect = $redirect->with('warnings', $warnings);
        }
        return $redirect;
    }

    public function destroy(Grid $grid, GridModel $model): RedirectResponse
    {
        if ($model->grid_id !== $grid->id) {
            abort(404);
        }

        try {
            $this->service->delete($model);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('f41.show', $grid)
            ->with('success', "Modele {$model->code} supprime (jamais rattache).");
    }
}
