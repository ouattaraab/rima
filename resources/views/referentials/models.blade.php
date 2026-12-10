@extends('layouts.app')

@section('title', 'Modèles')
@section('header', 'Modèles')

@section('content')
<div x-data="{
    editItem: { id: '', brand_id: '', name: '', category: '', is_active: true },
    importTab: 'combined',
    openEdit(item) {
        this.editItem = item;
        document.getElementById('modal-modifier').showModal();
    }
}">
    <x-page-header title="Modèles" description="Modèles de véhicules par marque." :back="route('referentials.index')">
        <x-slot name="actions">
            <x-btn variant="secondary" icon="download-02" :href="route('referentials.models.export')">Exporter</x-btn>
            <x-btn variant="secondary" icon="upload-02" data-modal-open="modal-importer">Importer</x-btn>
            <x-btn icon="plus-sign" data-modal-open="modal-ajouter">Ajouter un modèle</x-btn>
        </x-slot>
    </x-page-header>

    @include('referentials._erreurs')

    @if($items->isEmpty())
        <x-empty-state title="Aucun modèle" description="Utilisez le bouton d'ajout en haut de la page." icon="truck" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>Marque</th>
                    <th>Nom</th>
                    <th>Catégorie</th>
                    <th>Statut</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td>{{ $item->brand?->name ?? '—' }}</td>
                        <td class="font-semibold">{{ $item->name }}</td>
                        <td>{{ $item->category ?? '—' }}</td>
                        <td><x-badge :tone="$item->is_active ? 'success' : 'neutral'">{{ $item->is_active ? 'Actif' : 'Inactif' }}</x-badge></td>
                        <td class="actions">
                            <x-btn size="sm" variant="outline" icon="edit-02" @click="openEdit(JSON.parse($el.dataset.item))"
                                data-item="{{ json_encode(['id' => $item->id, 'brand_id' => $item->brand_id, 'name' => $item->name, 'category' => $item->category ?? '', 'is_active' => (bool) $item->is_active]) }}">Modifier</x-btn>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            @if($items->hasPages())
                <x-slot name="footer">{{ $items->links() }}</x-slot>
            @endif
        </x-table>
    @endif

    <x-modal id="modal-ajouter" title="Ajouter un modèle">
        <form id="form-ajouter" action="{{ route('referentials.models.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-form-field label="Marque" for="add-brand_id" required>
                <select name="brand_id" id="add-brand_id" required>
                    <option value="">Sélectionner une marque</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}" @selected(old('brand_id') == $brand->id)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Nom" for="add-name" required>
                <input type="text" name="name" id="add-name" value="{{ old('name') }}" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Catégorie" for="add-category">
                <select name="category" id="add-category">
                    <option value="">Sélectionner une catégorie</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->name }}" @selected(old('category') == $cat->name)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
        </form>
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-ajouter">Enregistrer</x-btn>
        </x-slot>
    </x-modal>

    <x-modal id="modal-modifier" title="Modifier le modèle">
        <form id="form-modifier" :action="'{{ route('referentials.models.update', ':id') }}'.replace(':id', editItem.id)" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <x-form-field label="Marque" for="edit-brand_id" required>
                <select name="brand_id" id="edit-brand_id" x-model="editItem.brand_id" required>
                    <option value="">Sélectionner une marque</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Nom" for="edit-name" required>
                <input type="text" name="name" id="edit-name" x-model="editItem.name" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Catégorie" for="edit-category">
                <select name="category" id="edit-category" x-model="editItem.category">
                    <option value="">Sélectionner une catégorie</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            @include('referentials._statut')
        </form>
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-modifier">Mettre à jour</x-btn>
        </x-slot>
    </x-modal>

    <x-modal id="modal-importer" title="Importer des modèles">
        <div class="flex flex-wrap gap-2 mb-3">
            <button type="button" @click="importTab = 'combined'" :aria-pressed="importTab === 'combined'" :class="importTab === 'combined' ? 'bg-[#2DB56B] text-white' : 'bg-slate-100 text-slate-600'" class="rounded-full px-3 h-8 text-[12px] font-semibold cursor-pointer">Marques et modèles</button>
            <button type="button" @click="importTab = 'standard'" :aria-pressed="importTab === 'standard'" :class="importTab === 'standard' ? 'bg-[#2DB56B] text-white' : 'bg-slate-100 text-slate-600'" class="rounded-full px-3 h-8 text-[12px] font-semibold cursor-pointer">Modèles seuls</button>
        </div>

        {{-- Import combiné : marques, modèles et catégories --}}
        <form id="form-importer-combine" x-show="importTab === 'combined'" action="{{ route('referentials.models.import-combined') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <p class="text-[13px] text-slate-600">Fichier Excel à 3 colonnes : <strong>Marque</strong>, <strong>Modele</strong>, <strong>Categorie</strong>. Les marques et catégories absentes sont créées automatiquement.</p>
            <x-form-field label="Fichier" for="import-combined-file" required>
                <input type="file" name="file" id="import-combined-file" accept=".xlsx,.xls,.csv" required class="w-full text-[13px]">
            </x-form-field>
        </form>

        {{-- Import standard : la marque doit exister --}}
        <form id="form-importer-standard" x-show="importTab === 'standard'" x-cloak action="{{ route('referentials.models.import') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <p class="text-[13px] text-slate-600">Colonnes : <strong>Marque</strong> (doit exister), <strong>Nom</strong> et, en option, <strong>Categorie</strong>.</p>
            <x-form-field label="Fichier" for="import-file" required>
                <input type="file" name="file" id="import-file" accept=".xlsx,.xls,.csv" required class="w-full text-[13px]">
            </x-form-field>
        </form>

        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-importer-combine" x-show="importTab === 'combined'">Importer</x-btn>
            <x-btn type="submit" form="form-importer-standard" x-show="importTab === 'standard'" x-cloak>Importer</x-btn>
        </x-slot>
    </x-modal>
</div>
@endsection
