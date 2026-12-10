@props(['photo'])

<div class="overflow-hidden group">
    <div class="aspect-square bg-slate-100 overflow-hidden relative">
        <img src="{{ $photo->thumbnail_url ?: $photo->url }}"
             alt="{{ $photo->view_type }}"
             class="w-full h-full object-cover cursor-zoom-in"
             @click="$dispatch('lightbox-open', { src: '{{ $photo->url }}', caption: '{{ $photo->view_type }} - {{ $photo->step }}' })">

        @if($photo->mandatory)
            <span class="absolute top-2 left-2 bg-rose-600 text-white text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full">
                Obligatoire
            </span>
        @endif

        @if($photo->reserve_id)
            <span class="absolute top-2 right-2 bg-amber-500 text-white text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full">
                Réserve
            </span>
        @endif
    </div>

    <div class="p-3">
        <p class="text-[13px] font-semibold text-slate-900 capitalize">{{ str_replace('_', ' ', $photo->view_type) }}</p>
        <p class="text-[11px] text-slate-500 mt-0.5">
            @if($photo->taken_at)
                {{ $photo->taken_at->format('d/m/Y H:i') }}
            @else
                {{ $photo->created_at->format('d/m/Y H:i') }}
            @endif
        </p>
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
            <form method="POST"
                  action="{{ route('f09.destroy', ['vehicle' => $photo->vehicle_id, 'photo' => $photo->id]) }}"
                  class="mt-3"
                  onsubmit="const m=prompt('Motif de suppression (10+ car.) :'); if(!m||m.length<10){alert('Motif obligatoire >= 10 caractères');return false;} this.querySelector('input[name=motif]').value=m;">
                @csrf
                @method('DELETE')
                <input type="hidden" name="motif" value="">
                <button type="submit" class="text-[11px] text-rose-600 hover:text-rose-800 underline">Supprimer</button>
            </form>
        @endcan
    </div>
</div>
