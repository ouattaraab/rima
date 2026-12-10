@props(['photo'])

@php
    $vues = ['avant'=>'Avant','arriere'=>'Arrière','cote_gauche'=>'Côté gauche','cote_droit'=>'Côté droit','habitacle'=>'Habitacle','tableau_bord'=>'Tableau de bord','plaque'=>'Plaque','chassis'=>'Châssis','dommage'=>'Dommage / réserve','autre'=>'Autre'];
    $vue = $vues[$photo->view_type] ?? ucfirst(str_replace('_', ' ', $photo->view_type));
@endphp

<div class="prima-card overflow-hidden">
    <div class="aspect-square bg-slate-100 overflow-hidden relative">
        <img src="{{ $photo->thumbnail_url ?: $photo->url }}"
             alt="{{ $vue }}"
             class="w-full h-full object-cover cursor-zoom-in"
             @click="$dispatch('lightbox-open', { src: @js($photo->url), caption: @js($vue) })">

        @if($photo->mandatory)
            <x-badge tone="danger" size="sm" class="absolute top-2 left-2">Obligatoire</x-badge>
        @endif

        @if($photo->reserve_id)
            <x-badge tone="warning" size="sm" class="absolute top-2 right-2">Réserve</x-badge>
        @endif
    </div>

    <div class="p-3">
        <p class="text-[13px] font-semibold text-slate-900">{{ $vue }}</p>
        <p class="text-[11px] text-slate-500 mt-0.5">{{ ($photo->taken_at ?? $photo->created_at)->format('d/m/Y H:i') }}</p>
        @if($photo->photographer_name_snapshot)
            <p class="text-[11px] text-slate-500">par {{ $photo->photographer_name_snapshot }}</p>
        @endif
        @if($photo->location_text)
            <p class="text-[11px] text-slate-500 truncate flex items-center gap-1 mt-0.5" title="{{ $photo->location_text }}">
                <x-icon name="location-01" size="xs" />
                {{ $photo->location_text }}
            </p>
        @endif
        @if($photo->comment)
            <p class="text-[11px] text-slate-600 mt-2 italic">{{ \Illuminate\Support\Str::limit($photo->comment, 80) }}</p>
        @endif

        @can('photos.manage')
            <x-btn size="sm" variant="danger-outline" icon="delete-02" class="mt-2" :data-modal-open="'suppr-photo-'.$photo->id">Supprimer</x-btn>

            <x-modal :id="'suppr-photo-'.$photo->id" title="Supprimer la photo ?" :subtitle="$vue" size="sm">
                <form id="form-suppr-{{ $photo->id }}" method="POST"
                      action="{{ route('f09.destroy', ['vehicle' => $photo->vehicle_id, 'photo' => $photo->id]) }}">
                    @csrf
                    @method('DELETE')
                    <x-textarea name="motif" :id="'motif-'.$photo->id" label="Motif de suppression" rows="3" required minlength="10" maxlength="500" help="10 caractères au minimum." />
                </form>
                <x-slot name="footer">
                    <x-btn variant="outline" data-modal-close>Annuler</x-btn>
                    <x-btn type="submit" variant="danger" form="form-suppr-{{ $photo->id }}">Supprimer</x-btn>
                </x-slot>
            </x-modal>
        @endcan
    </div>
</div>
