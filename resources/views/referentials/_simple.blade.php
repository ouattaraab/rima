{{-- Écran commun des référentiels « nom + statut ».
     Variables : $base (préfixe de route), $titre, $description, $ajouter, $modifier, $vide
     Options   : $code (champ code), $date (colonne date), $export (bool), $aideImport (active l'import), $titreImport --}}
@php
    $code = $code ?? false;
    $date = $date ?? false;
    $export = $export ?? false;
    $aideImport = $aideImport ?? null;
@endphp

<div x-data="{
    editItem: { id: '', code: '', name: '', is_active: true },
    openEdit(item) {
        this.editItem = item;
        document.getElementById('modal-modifier').showModal();
    }
}">
    <x-page-header :title="$titre" :description="$description" :back="route('referentials.index')">
        <x-slot name="actions">
            @if($export)
                <x-btn variant="secondary" icon="download-02" :href="route($base . '.export')">Exporter</x-btn>
            @endif
            @if($aideImport)
                <x-btn variant="secondary" icon="upload-02" data-modal-open="modal-importer">Importer</x-btn>
            @endif
            <x-btn icon="plus-sign" data-modal-open="modal-ajouter">{{ $ajouter }}</x-btn>
        </x-slot>
    </x-page-header>

    @include('referentials._erreurs')

    @if($items->isEmpty())
        <x-empty-state :title="$vide" description="Utilisez le bouton d'ajout en haut de la page." icon="database" />
    @else
        <x-table>
            <thead>
                <tr>
                    @if($code)<th>Code</th>@endif
                    <th>Nom</th>
                    <th>Statut</th>
                    @if($date)<th>Créé le</th>@endif
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        @if($code)<td class="font-mono">{{ $item->code }}</td>@endif
                        <td class="font-semibold">{{ $item->name }}</td>
                        <td><x-badge :tone="$item->is_active ? 'success' : 'neutral'">{{ $item->is_active ? 'Actif' : 'Inactif' }}</x-badge></td>
                        @if($date)<td class="whitespace-nowrap">{{ optional($item->created_at)->format('d/m/Y H:i') ?? '—' }}</td>@endif
                        <td class="actions">
                            <x-btn size="sm" variant="outline" icon="edit-02" @click="openEdit(JSON.parse($el.dataset.item))"
                                data-item="{{ json_encode(['id' => $item->id, 'code' => $item->code ?? '', 'name' => $item->name, 'is_active' => (bool) $item->is_active]) }}">Modifier</x-btn>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            @if($items->hasPages())
                <x-slot name="footer">{{ $items->links() }}</x-slot>
            @endif
        </x-table>
    @endif

    <x-modal id="modal-ajouter" :title="$ajouter">
        <form id="form-ajouter" action="{{ route($base . '.store') }}" method="POST" class="space-y-3">
            @csrf
            @if($code)
                <x-form-field label="Code" for="add-code" required>
                    <input type="text" name="code" id="add-code" value="{{ old('code') }}" required pattern=".*\S.*">
                </x-form-field>
            @endif
            <x-form-field label="Nom" for="add-name" required>
                <input type="text" name="name" id="add-name" value="{{ old('name') }}" required pattern=".*\S.*">
            </x-form-field>
        </form>
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-ajouter">Enregistrer</x-btn>
        </x-slot>
    </x-modal>

    <x-modal id="modal-modifier" :title="$modifier">
        <form id="form-modifier" :action="'{{ route($base . '.update', ':id') }}'.replace(':id', editItem.id)" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            @if($code)
                <x-form-field label="Code" for="edit-code" required>
                    <input type="text" name="code" id="edit-code" x-model="editItem.code" required pattern=".*\S.*">
                </x-form-field>
            @endif
            <x-form-field label="Nom" for="edit-name" required>
                <input type="text" name="name" id="edit-name" x-model="editItem.name" required pattern=".*\S.*">
            </x-form-field>
            @include('referentials._statut')
        </form>
        <x-slot name="footer">
            <x-btn variant="outline" data-modal-close>Annuler</x-btn>
            <x-btn type="submit" form="form-modifier">Mettre à jour</x-btn>
        </x-slot>
    </x-modal>

    @if($aideImport)
        @include('referentials._import', ['titre' => $titreImport, 'action' => route($base . '.import'), 'aide' => $aideImport])
    @endif
</div>
