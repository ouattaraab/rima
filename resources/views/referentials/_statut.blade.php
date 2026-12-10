{{-- Case « actif » des modales de modification (état Alpine : editItem). --}}
<div>
    <input type="hidden" name="is_active" value="0">
    <label class="inline-flex items-center gap-2 cursor-pointer select-none text-[13px] text-slate-700">
        <input type="checkbox" name="is_active" value="1" x-model="editItem.is_active" class="w-4 h-4 accent-[#2DB56B]">
        Élément actif
    </label>
</div>
