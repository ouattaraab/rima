{{-- Unique boîte de confirmation de l'application (remplace confirm() du navigateur).
     Usage : <form data-confirm="Message" data-confirm-title="Titre" data-confirm-label="Supprimer" data-confirm-danger> --}}
<dialog id="confirm-dialog" class="prima-modal max-w-[400px]" aria-labelledby="confirm-title">
    <div class="flex items-start gap-3 px-6 pt-6 pb-5">
        <span data-confirm-icon class="w-10 h-10 shrink-0 rounded-md flex items-center justify-center bg-[#ECFDF5] text-[#009845]"><x-icon name="help-circle" size="lg" /></span>
        <div class="min-w-0">
            <h3 id="confirm-title" class="text-[18px] leading-7 font-bold text-slate-900"></h3>
            <p data-confirm-message class="text-[14px] text-slate-600 mt-1"></p>
        </div>
    </div>
    <div class="flex justify-end gap-2 px-6 py-4 bg-[#F5F7FA]">
        <x-btn variant="outline" data-modal-close>Annuler</x-btn>
        <x-btn data-confirm-ok>Confirmer</x-btn>
    </div>
</dialog>
