@extends('layouts.app')

@section('title', 'Catégories')
@section('header', 'Catégories')

@section('content')
<div x-data="{
    editItem: { id: '', name: '', vehicle_type: '', is_active: true },
    openEdit(item) {
        this.editItem = item;
        document.getElementById('modal-modifier').showModal();
    }
}">
    <x-page-header title="Catégories" description="Berline, pick-up, SUV…" :back="route('referentials.index')">
        <x-slot name="actions">
            <x-btn variant="secondary" icon="download-02" :href="route('referentials.vehicle-categories.export')">Exporter</x-btn>
            <x-btn variant="secondary" icon="upload-02" data-modal-open="modal-importer">Importer</x-btn>
            <x-btn icon="plus-sign" data-modal-open="modal-ajouter">Ajouter une catégorie</x-btn>
        </x-slot>
    </x-page-header>

    @include('referentials._erreurs')

    @if($items->isEmpty())
        <x-empty-state title="Aucune catégorie" description="Utilisez le bouton d'ajout en haut de la page." icon="folder-01" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Type de véhicule</th>
                    <th>Statut</th>
                    <th>Créé le</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td class="font-semibold">{{ $item->name }}</td>
                        <td>{{ $item->vehicle_type ?? '—' }}</td>
                        <td><x-badge :tone="$item->is_active ? 'success' : 'neutral'">{{ $item->is_active ? 'Actif' : 'Inactif' }}</x-badge></td>
                        <td class="whitespace-nowrap">{{ optional($item->created_at)->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="actions">
                            <x-btn size="sm" variant="outline" icon="edit-02" @click="openEdit(JSON.parse($el.dataset.item))"
                                data-item="{{ json_encode(['id' => $item->id, 'name' => $item->name, 'vehicle_type' => $item->vehicle_type ?? '', 'is_active' => (bool) $item->is_active]) }}">Modifier</x-btn>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            @if($items->hasPages())
                <x-slot name="footer">{{ $items->links() }}</x-slot>
            @endif
        </x-table>
    @endif

    <x-modal id="modal-ajouter" title="Ajouter une catégorie">
        <form id="form-ajouter" action="{{ route('referentials.vehicle-categories.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-form-field label="Nom" for="add-name" required>
                <input type="text" name="name" id="add-name" value="{{ old('name') }}" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Type de véhicule" for="add-vehicle-type">
                <select name="vehicle_type" id="add-vehicle-type">
                    <option value="">Aucun</option>
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->name }}" @selected(old('vehicle_type') == $vt->name)>{{ $vt->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
        </form>
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-ajouter">Enregistrer</x-btn>
        </x-slot>
    </x-modal>

    <x-modal id="modal-modifier" title="Modifier la catégorie">
        <form id="form-modifier" :action="'{{ route('referentials.vehicle-categories.update', ':id') }}'.replace(':id', editItem.id)" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <x-form-field label="Nom" for="edit-name" required>
                <input type="text" name="name" id="edit-name" x-model="editItem.name" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Type de véhicule" for="edit-vehicle-type">
                <select name="vehicle_type" id="edit-vehicle-type" x-model="editItem.vehicle_type">
                    <option value="">Aucun</option>
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->name }}">{{ $vt->name }}</option>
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

    @include('referentials._import', [
        'titre' => 'Importer des catégories',
        'action' => route('referentials.vehicle-categories.import'),
        'aide' => 'Fichier Excel (.xlsx, .xls) ou CSV : colonne <strong>Nom</strong> et, en option, <strong>Type véhicule</strong>.',
    ])
</div>
@endsection
