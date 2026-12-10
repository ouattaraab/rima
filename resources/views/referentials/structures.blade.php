@extends('layouts.app')

@section('title', 'Structures')
@section('header', 'Structures')

@section('content')
<div x-data="{
    editItem: { id: '', code: '', name: '', sigle: '', direction_id: '', site: '', type: '', region: '', is_active: true },
    openEdit(item) {
        this.editItem = item;
        document.getElementById('modal-modifier').showModal();
    }
}">
    <x-page-header title="Structures" description="Structures organisationnelles et exploitations." :back="route('referentials.index')">
        <x-slot name="actions">
            <x-btn variant="secondary" icon="download-02" :href="route('referentials.structures.export')">Exporter</x-btn>
            <x-btn variant="secondary" icon="upload-02" data-modal-open="modal-importer">Importer</x-btn>
            <x-btn icon="plus-sign" data-modal-open="modal-ajouter">Ajouter une structure</x-btn>
        </x-slot>
    </x-page-header>

    @include('referentials._erreurs')

    @if($items->isEmpty())
        <x-empty-state title="Aucune structure" description="Utilisez le bouton d'ajout en haut de la page." icon="building-03" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>CI</th>
                    <th>Exploitation</th>
                    <th>Sigle direction</th>
                    <th>Direction</th>
                    <th>Site</th>
                    <th>Type</th>
                    <th>Statut</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td class="font-mono">{{ $item->code }}</td>
                        <td class="font-semibold">{{ $item->name }}</td>
                        <td>{{ $item->sigle ?? '—' }}</td>
                        <td>{{ $item->directionRelation?->name ?? '—' }}</td>
                        <td>{{ $item->site ?? '—' }}</td>
                        <td>{{ $item->type ? ucfirst(mb_strtolower($item->type)) : '—' }}</td>
                        <td><x-badge :tone="$item->is_active ? 'success' : 'neutral'">{{ $item->is_active ? 'Actif' : 'Inactif' }}</x-badge></td>
                        <td class="actions">
                            <x-btn size="sm" variant="outline" icon="edit-02" @click="openEdit(JSON.parse($el.dataset.item))"
                                data-item="{{ json_encode(['id' => $item->id, 'code' => $item->code, 'name' => $item->name, 'sigle' => $item->sigle ?? '', 'direction_id' => $item->direction_id ?? '', 'site' => $item->site ?? '', 'type' => $item->type ?? '', 'region' => $item->region ?? '', 'is_active' => (bool) $item->is_active]) }}">Modifier</x-btn>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            @if($items->hasPages())
                <x-slot name="footer">{{ $items->links() }}</x-slot>
            @endif
        </x-table>
    @endif

    <x-modal id="modal-ajouter" title="Ajouter une structure" size="lg">
        <form id="form-ajouter" action="{{ route('referentials.structures.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            @csrf
            <x-form-field label="CI" for="add-code" required>
                <input type="text" name="code" id="add-code" value="{{ old('code') }}" placeholder="Ex. : 0200" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Exploitation" for="add-name" required class="md:col-span-2">
                <input type="text" name="name" id="add-name" value="{{ old('name') }}" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Sigle direction" for="add-sigle">
                <input type="text" name="sigle" id="add-sigle" value="{{ old('sigle') }}" placeholder="Ex. : DRANE">
            </x-form-field>
            <x-form-field label="Direction" for="add-direction" class="md:col-span-2">
                <select name="direction_id" id="add-direction">
                    <option value="">Sélectionner</option>
                    @foreach($directions as $dir)
                        <option value="{{ $dir->id }}" @selected(old('direction_id') == $dir->id)>{{ $dir->code }} - {{ $dir->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Site" for="add-site">
                <input type="text" name="site" id="add-site" value="{{ old('site') }}" placeholder="Code site">
            </x-form-field>
            <x-form-field label="Type" for="add-type">
                <select name="type" id="add-type">
                    <option value="">Sélectionner</option>
                    <option value="FONCTIONNELLE" @selected(old('type') === 'FONCTIONNELLE')>Fonctionnelle</option>
                    <option value="EXPLOITATION" @selected(old('type') === 'EXPLOITATION')>Exploitation</option>
                </select>
            </x-form-field>
        </form>
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-ajouter">Enregistrer</x-btn>
        </x-slot>
    </x-modal>

    <x-modal id="modal-modifier" title="Modifier la structure" size="lg">
        <form id="form-modifier" :action="'{{ route('referentials.structures.update', ':id') }}'.replace(':id', editItem.id)" method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            @csrf
            @method('PUT')
            <x-form-field label="CI" for="edit-code" required>
                <input type="text" name="code" id="edit-code" x-model="editItem.code" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Exploitation" for="edit-name" required class="md:col-span-2">
                <input type="text" name="name" id="edit-name" x-model="editItem.name" required pattern=".*\S.*">
            </x-form-field>
            <x-form-field label="Sigle direction" for="edit-sigle">
                <input type="text" name="sigle" id="edit-sigle" x-model="editItem.sigle">
            </x-form-field>
            <x-form-field label="Direction" for="edit-direction" class="md:col-span-2">
                <select name="direction_id" id="edit-direction" x-model="editItem.direction_id">
                    <option value="">Sélectionner</option>
                    @foreach($directions as $dir)
                        <option value="{{ $dir->id }}">{{ $dir->code }} - {{ $dir->name }}</option>
                    @endforeach
                </select>
            </x-form-field>
            <x-form-field label="Site" for="edit-site">
                <input type="text" name="site" id="edit-site" x-model="editItem.site">
            </x-form-field>
            <x-form-field label="Type" for="edit-type">
                <select name="type" id="edit-type" x-model="editItem.type">
                    <option value="">Sélectionner</option>
                    <option value="FONCTIONNELLE">Fonctionnelle</option>
                    <option value="EXPLOITATION">Exploitation</option>
                </select>
            </x-form-field>
            <div class="sm:col-span-2 md:col-span-3">@include('referentials._statut')</div>
        </form>
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-modifier">Mettre à jour</x-btn>
        </x-slot>
    </x-modal>

    @include('referentials._import', [
        'titre' => 'Importer des structures',
        'action' => route('referentials.structures.import'),
        'aide' => 'Fichier Excel (.xlsx, .xls) avec les colonnes <strong>CI</strong>, <strong>Exploitation</strong>, <strong>Sigle Direction</strong>, <strong>Libelle Direction</strong>, <strong>Site</strong>, <strong>Type Direction</strong>. Les directions absentes sont créées automatiquement.',
    ])
</div>
@endsection
