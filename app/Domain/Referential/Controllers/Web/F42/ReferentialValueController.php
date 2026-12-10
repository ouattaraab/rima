<?php

namespace App\Domain\Referential\Controllers\Web\F42;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use App\Domain\Referential\Models\ReferentialValueVersion;
use App\Domain\Referential\Requests\F42\StoreReferentialValueRequest;
use App\Domain\Referential\Requests\F42\UpdateReferentialValueRequest;
use App\Domain\Referential\Services\ReferentialResolver;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * F42 - CRUD des valeurs de référentiels avec versionnage temporel.
 *
 * Règles respectées :
 *   RG-F42-03 : modification = nouvelle version (jamais UPDATE destructif)
 *   RG-F42-04 : pas de chevauchement de périodes (assertNoOverlap)
 *   RG-F42-07 : valeur ayant pris effet verrouillée (CT-F42-07)
 *   RG-F42-08 : rétroactif accepté uniquement si motif de correction
 *   Historisation systématique via ReferentialValueVersion
 */
class ReferentialValueController extends Controller
{
    public function create(Referential $referential): View
    {
        return view('f42.values.create', compact('referential'));
    }

    public function store(StoreReferentialValueRequest $request, Referential $referential): RedirectResponse
    {
        $data = $request->validated();
        $data['referential_id'] = $referential->id;
        $data['created_by'] = $request->user()?->id;

        $effectiveFrom = CarbonImmutable::parse($data['effective_from'])->startOfDay();
        $today = CarbonImmutable::today();
        $data['status'] = $effectiveFrom->lte($today) ? 'active' : 'scheduled';

        try {
            ReferentialResolver::assertNoOverlap(
                $referential->id,
                $data['code'],
                $data['scope_json'] ?? null,
                $effectiveFrom,
                isset($data['effective_to']) ? CarbonImmutable::parse($data['effective_to'])->startOfDay() : null
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors(['effective_from' => $e->getMessage()])->withInput();
        }

        // P2-18 : upload justificatif réel si fourni.
        if ($request->hasFile('justificatif_file')) {
            $data['justificatif_path'] = $request->file('justificatif_file')
                ->store("f42/{$referential->id}", 'public');
        }
        unset($data['justificatif_file'], $data['retroactive_correction_motif']);

        DB::transaction(function () use ($data) {
            $created = ReferentialValue::create($data);

            ReferentialValueVersion::create([
                'referential_value_id' => $created->id,
                'version_data' => $created->toArray(),
                'changed_by' => $data['created_by'] ?? null,
                'changed_at' => now(),
                'change_type' => 'create',
                'motif' => $data['motif'] ?? 'Création initiale',
            ]);
        });

        return redirect()
            ->route('f42.show', $referential)
            ->with('success', "Valeur {$data['code']} ajoutée.");
    }

    public function edit(Referential $referential, ReferentialValue $value): View
    {
        abort_if($value->referential_id !== $referential->id, 404);

        // CT-F42-07 : si la valeur est active et a déjà pris effet, on redirige vers création
        // d'une nouvelle version. On n'édite jamais une valeur ayant pris effet.
        if ($value->status === 'active' && $value->effective_from <= CarbonImmutable::today()) {
            return view('f42.values.edit', compact('referential', 'value'))
                ->with('lockedForNewVersion', true);
        }

        return view('f42.values.edit', compact('referential', 'value'));
    }

    public function update(UpdateReferentialValueRequest $request, Referential $referential, ReferentialValue $value): RedirectResponse
    {
        abort_if($value->referential_id !== $referential->id, 404);

        $data = $request->validated();

        // P2-18 : upload justificatif réel si fourni.
        $justificatifPath = $data['justificatif_path'] ?? null;
        if ($request->hasFile('justificatif_file')) {
            $justificatifPath = $request->file('justificatif_file')
                ->store("f42/{$referential->id}", 'public');
        }

        try {
            ReferentialResolver::updateValue(
                $value,
                [
                    'label' => $data['label'],
                    'value_json' => $data['value_json'] ?? null,
                    'scope_json' => $data['scope_json'] ?? null,
                    'owner_metier' => $data['owner_metier'],
                    'value_type' => $data['value_type'],
                    'unit' => $data['unit'] ?? null,
                    'effective_to' => $data['effective_to'] ?? null,
                ],
                $data['motif'],
                $data['effective_from'],
                $justificatifPath,
                $request->user()?->id,
                $data['retroactive_correction_motif'] ?? null
            );
        } catch (\RuntimeException $e) {
            return back()->withErrors(['effective_from' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('f42.show', $referential)
            ->with('success', "Nouvelle version créée pour {$value->code}. Effet : {$data['effective_from']}.");
    }

    public function deactivate(Request $request, Referential $referential, ReferentialValue $value): RedirectResponse
    {
        abort_if($value->referential_id !== $referential->id, 404);

        $motif = $request->validate(['motif' => 'required|string|min:5|max:500'])['motif'];

        // CT-F42-13 : avertissement non-bloquant + comptage des dossiers.
        $usageCount = $this->countUsage($referential, $value);
        if ($usageCount > 0 && !$request->has('confirmed_inactivation')) {
            return back()->with('warning',
                "CT-F42-13 : cette valeur est référencée dans {$usageCount} dossier(s). Confirmez l'inactivation pour continuer."
            )->withInput();
        }

        ReferentialResolver::deactivate($value, $motif, $request->user()?->id);

        return redirect()
            ->route('f42.show', $referential)
            ->with('success', "Valeur {$value->code} inactivée. {$usageCount} dossier(s) continueront à référencer cette version historique.");
    }

    /**
     * CT-F42-13 : approximation du nombre de dossiers référençant une valeur.
     * On regarde selon la famille du référentiel.
     */
    protected function countUsage(Referential $referential, ReferentialValue $value): int
    {
        return match ($referential->family) {
            'PRM' => 0,
            'VEH' => (int) DB::table('vehicles')->where('model_code', $value->code)->count(),
            default => 0,
        };
    }
}
