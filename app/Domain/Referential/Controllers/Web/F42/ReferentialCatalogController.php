<?php

namespace App\Domain\Referential\Controllers\Web\F42;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Requests\F42\StoreReferentialRequest;
use App\Domain\Referential\Requests\F42\UpdateReferentialRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F42 - CRUD du catalogue des referentiels.
 * Admin fonctionnel : cree/modifie les cartouches (code, libelle, famille, proprietaire).
 */
class ReferentialCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $family = $request->query('family');
        $search = $request->query('q');

        $referentials = Referential::query()
            ->when($family, fn ($q) => $q->where('family', $family))
            ->when($search, fn ($q) => $q->where(function ($qq) use ($search) {
                $qq->where('code', 'like', "%{$search}%")
                   ->orWhere('label', 'like', "%{$search}%");
            }))
            ->orderBy('family')
            ->orderBy('code')
            ->paginate(25)
            ->withQueryString();

        $families = Referential::FAMILIES;
        $counts = Referential::selectRaw('family, count(*) as n')
            ->groupBy('family')
            ->pluck('n', 'family')
            ->toArray();

        return view('f42.index', compact('referentials', 'families', 'counts', 'family', 'search'));
    }

    public function show(Referential $referential): View
    {
        $referential->load(['values' => fn ($q) => $q->orderByDesc('effective_from')]);
        return view('f42.show', compact('referential'));
    }

    public function create(): View
    {
        $families = Referential::FAMILIES;
        return view('f42.create', compact('families'));
    }

    public function store(StoreReferentialRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $referential = Referential::create($data);

        return redirect()
            ->route('f42.show', $referential)
            ->with('success', "Referentiel {$referential->code} cree.");
    }

    public function edit(Referential $referential): View
    {
        $families = Referential::FAMILIES;
        return view('f42.edit', compact('referential', 'families'));
    }

    public function update(UpdateReferentialRequest $request, Referential $referential): RedirectResponse
    {
        // Seules meta-donnees modifiables : libelle, description, proprietaire, is_active
        // Le code et la famille ne changent jamais (RG-F42-05 stabilite identifiant)
        $referential->update($request->validated());

        return redirect()
            ->route('f42.show', $referential)
            ->with('success', "Referentiel {$referential->code} mis a jour.");
    }
}
