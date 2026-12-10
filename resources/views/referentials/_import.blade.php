{{-- Modale d'import. Variables : $titre, $action, $aide (HTML fixe écrit dans la vue appelante). --}}
<x-modal id="modal-importer" :title="$titre">
    <form id="form-importer" action="{{ $action }}" method="POST" enctype="multipart/form-data" class="space-y-3">
        @csrf
        <p class="text-[13px] text-slate-600">{!! $aide !!}</p>
        <x-form-field label="Fichier" for="import-file" required>
            <input type="file" name="file" id="import-file" accept=".xlsx,.xls,.csv" required class="w-full text-[13px]">
        </x-form-field>
    </form>
    <x-slot name="footer">
        <x-btn variant="outline" data-modal-close>Annuler</x-btn>
        <x-btn type="submit" form="form-importer">Importer</x-btn>
    </x-slot>
</x-modal>
