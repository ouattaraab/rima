@extends('layouts.app')

@section('title', 'Options de formulaire')
@section('header', 'Options de formulaire')

@section('content')
@php
    $libelles = [
        'vehicle_type' => 'Type de véhicule',
        'category' => 'Catégorie',
        'fuel_type' => 'Carburant',
        'transmission' => 'Transmission',
        'status' => 'Statut véhicule',
        'contract_type' => 'Type de contrat',
        'coverage_type' => 'Type de couverture',
        'color' => 'Couleur',
    ];
    $libelle = fn ($t) => $libelles[$t] ?? ucfirst(str_replace('_', ' ', $t));
@endphp

<div x-data="{
    editItem: { id: '', type: '', type_label: '', value: '', parent_type: '', parent_value: '', sort_order: 0, is_active: true },
    openEdit(item) {
        this.editItem = item;
        document.getElementById('modal-modifier').showModal();
    }
}">
    <x-page-header title="Options de formulaire" description="Valeurs proposées dans les listes déroulantes." :back="route('referentials.index')">
        <x-slot name="actions">
            <x-btn icon="plus-sign" data-modal-open="modal-ajouter">Ajouter une option</x-btn>
        </x-slot>
    </x-page-header>

    @include('referentials._erreurs')

    <x-filters :action="route('referentials.form-options')" :keys="['type']">
        <select name="type" aria-label="Type">
            <option value="">Type : tous</option>
            @foreach($types as $t)
                <option value="{{ $t }}" @selected($currentType === $t)>{{ $libelle($t) }}</option>
            @endforeach
        </select>
    </x-filters>

    @if($items->isEmpty())
        <x-empty-state title="Aucune option" description="Modifiez le filtre ou ajoutez une option." icon="check-list" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Valeur</th>
                    <th>Parent</th>
                    <th class="num">Ordre</th>
                    <th>Statut</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td>{{ $libelle($item->type) }}</td>
                        <td class="font-semibold">{{ $item->value }}</td>
                        <td>{{ $item->parent_type ? $libelle($item->parent_type) . ' : ' . $item->parent_value : '—' }}</td>
                        <td class="num">{{ $item->sort_order }}</td>
                        <td><x-badge :tone="$item->is_active ? 'success' : 'neutral'">{{ $item->is_active ? 'Actif' : 'Inactif' }}</x-badge></td>
                        <td class="actions">
                            <x-btn size="sm" variant="outline" icon="edit-02" @click="openEdit(JSON.parse($el.dataset.item))"
                                data-item="{{ json_encode(['id' => $item->id, 'type' => $item->type, 'type_label' => $libelle($item->type), 'value' => $item->value, 'parent_type' => $item->parent_type ?? '', 'parent_value' => $item->parent_value ?? '', 'sort_order' => $item->sort_order ?? 0, 'is_active' => (bool) $item->is_active]) }}">Modifier</x-btn>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            @if($items->hasPages())
                <x-slot name="footer">{{ $items->links() }}</x-slot>
            @endif
        </x-table>
    @endif

    <x-modal id="modal-ajouter" title="Ajouter une option">
        <form id="form-ajouter" action="{{ route('referentials.form-options.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @csrf
            <x-form-field label="Type" for="add-type" required>
                <select name="type" id="add-type" required>
                    <option value="">Sélectionner un type</option>
                    @foreach($types as $t)
                        <option value="{{ $t }}" @selected(old('type') === $t)>{{ $libelle($t) }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Valeur" for="add-value" required>
                <input type="text" name="value" id="add-value" value="{{ old('value') }}" placeholder="Ex. : Essence, Blanc…" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Type parent" for="add-parent-type">
                <input type="text" name="parent_type" id="add-parent-type" value="{{ old('parent_type') }}" placeholder="Ex. : vehicle_type">
            </x-form-field>
            <x-form-field label="Valeur parent" for="add-parent-value">
                <input type="text" name="parent_value" id="add-parent-value" value="{{ old('parent_value') }}" placeholder="Ex. : Auto">
            </x-form-field>
            <x-form-field label="Ordre d'affichage" for="add-sort">
                <input type="number" name="sort_order" id="add-sort" value="{{ old('sort_order', 0) }}" min="0">
            </x-form-field>
        </form>
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-ajouter">Enregistrer</x-btn>
        </x-slot>
    </x-modal>

    <x-modal id="modal-modifier" title="Modifier l'option">
        <form id="form-modifier" :action="'{{ route('referentials.form-options.update', ':id') }}'.replace(':id', editItem.id)" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @csrf
            @method('PUT')
            <x-form-field label="Type" for="edit-type">
                <input type="text" id="edit-type" disabled :value="editItem.type_label">
            </x-form-field>
            <x-form-field label="Valeur" for="edit-value" required>
                <input type="text" name="value" id="edit-value" x-model="editItem.value" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Type parent" for="edit-parent-type">
                <input type="text" name="parent_type" id="edit-parent-type" x-model="editItem.parent_type">
            </x-form-field>
            <x-form-field label="Valeur parent" for="edit-parent-value">
                <input type="text" name="parent_value" id="edit-parent-value" x-model="editItem.parent_value">
            </x-form-field>
            <x-form-field label="Ordre d'affichage" for="edit-sort">
                <input type="number" name="sort_order" id="edit-sort" x-model="editItem.sort_order" min="0">
            </x-form-field>
            <div class="sm:col-span-2">@include('referentials._statut')</div>
        </form>
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-modifier">Mettre à jour</x-btn>
        </x-slot>
    </x-modal>
</div>
@endsection
