@extends('layouts.app')
@section('title', 'Ajouter photos — ' . $vehicle->chassis_number)
@section('header', 'Dossier photographique')
@section('content')
<div class="mx-auto max-w-5xl">

@php
    $vues = ['avant'=>'Avant','arriere'=>'Arrière','cote_gauche'=>'Côté gauche','cote_droit'=>'Côté droit','habitacle'=>'Habitacle','tableau_bord'=>'Tableau de bord','plaque'=>'Plaque','chassis'=>'Châssis','dommage'=>'Dommage / réserve','autre'=>'Autre'];
    $etapes = ['reception' => 'Réception'];
@endphp

<div x-data="photoUpload(@js($requiredViews), @js($vues))">

    <x-page-header title="Ajouter des photos" :description="'Véhicule '.($vehicle->chassis_number ?? $vehicle->id).' — étape '.($etapes[$step] ?? ucfirst(str_replace('_', ' ', $step)))" :back="route('f09.index', ['vehicle' => $vehicle->id, 'step' => $step])" />

    @if($errors->any())
    <x-alert type="danger" class="mb-4">
        <ul class="list-disc pl-4">
            @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
        </ul>
    </x-alert>
    @endif

    <div class="space-y-4" x-data="{ tab: 'single' }">
        <div class="flex flex-wrap gap-2">
            <x-btn size="sm" variant="secondary" x-on:click="tab = 'single'" x-bind:class="tab === 'single' && '!bg-[#2DB56B] !text-white'">Une photo</x-btn>
            <x-btn size="sm" variant="secondary" x-on:click="tab = 'batch'" x-bind:class="tab === 'batch' && '!bg-[#2DB56B] !text-white'">Plusieurs photos</x-btn>
        </div>

        {{-- Une photo --}}
        <form x-show="tab === 'single'"
              method="POST"
              action="{{ route('f09.store', ['vehicle' => $vehicle->id]) }}"
              enctype="multipart/form-data"
              class="space-y-4">
            @csrf
            <input type="hidden" name="step" value="{{ $step }}">

            <x-card>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <x-form-field label="Photo" for="photo" required help="Formats JPG ou PNG, 5 Mo au maximum, 1280 px de large au minimum.">
                        <input type="file" name="photo" id="photo" accept="image/jpeg,image/jpg,image/png" required class="w-full text-[13px]">
                    </x-form-field>

                    <x-select name="view_type" label="Vue" required placeholder="— Choisir une vue —">
                        @foreach($requiredViews as $v)
                            <option value="{{ $v }}">{{ $vues[$v] ?? ucfirst(str_replace('_', ' ', $v)) }} (obligatoire)</option>
                        @endforeach
                        <option value="dommage">Dommage / réserve</option>
                        <option value="autre">Autre</option>
                    </x-select>

                    <x-input name="location_text" label="Lieu" maxlength="255" placeholder="ex : Agence Treichville" />
                    <x-input name="gps_coordinates" label="Coordonnées GPS" maxlength="100" placeholder="5.3600, -4.0083" />
                    <x-textarea name="comment" label="Commentaire" rows="2" maxlength="1000" class="md:col-span-2" />
                </div>
            </x-card>

            <div class="flex items-center justify-end gap-3">
                <x-btn variant="outline" :href="route('f09.index', ['vehicle' => $vehicle->id, 'step' => $step])">Annuler</x-btn>
                <x-btn type="submit" icon="upload-02">Envoyer la photo</x-btn>
            </div>
        </form>

        {{-- Plusieurs photos --}}
        <form x-show="tab === 'batch'" x-cloak
              method="POST"
              action="{{ route('f09.storeBatch', ['vehicle' => $vehicle->id]) }}"
              enctype="multipart/form-data"
              class="space-y-4">
            @csrf
            <input type="hidden" name="step" value="{{ $step }}">

            <x-card>
                <div class="rounded-md border border-dashed border-slate-300 bg-white p-5 text-center hover:border-[#2DB56B] transition-colors"
                     @dragover.prevent="$event.currentTarget.classList.add('!bg-[#ECFDF5]')"
                     @dragleave="$event.currentTarget.classList.remove('!bg-[#ECFDF5]')"
                     @drop.prevent="handleDrop($event); $event.currentTarget.classList.remove('!bg-[#ECFDF5]')">
                    <p class="text-[13px] text-slate-600 mb-2">Glissez vos images ici</p>
                    <label class="inline-flex items-center gap-2 h-9 px-4 rounded-full bg-[#E8ECF2] hover:bg-[#DCE2EA] text-[12px] font-bold uppercase text-slate-800 cursor-pointer">
                        <x-icon name="upload-02" size="sm" /> Parcourir
                        <input type="file" multiple accept="image/jpeg,image/png" class="hidden" @change="handleFiles($event.target.files)">
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">
                    <x-input name="location_text" id="batch_location_text" label="Lieu (commun)" maxlength="255" />
                    <x-input name="gps_coordinates" id="batch_gps_coordinates" label="Coordonnées GPS (communes)" maxlength="100" />
                </div>

                <div x-show="photos.length > 0" x-cloak class="space-y-2 max-h-96 overflow-y-auto mt-3">
                    <template x-for="(p, idx) in photos" :key="idx">
                        <div class="flex items-center gap-3 rounded-md bg-white p-2">
                            <img :src="p.preview" :alt="p.name" class="w-14 h-14 object-cover rounded-md">
                            <div class="flex-1 min-w-0 grid grid-cols-1 sm:grid-cols-2 gap-2 items-center">
                                <p class="text-[13px] font-medium text-slate-900 truncate" x-text="p.name"></p>
                                <select :name="`photos[${idx}][view_type]`" x-model="p.viewType" required aria-label="Vue">
                                    <option value="">— Vue —</option>
                                    <template x-for="v in allViews">
                                        <option :value="v" x-text="labels[v] || v"></option>
                                    </template>
                                </select>
                            </div>
                            <input type="hidden" :name="`photos[${idx}][file]`" :value="p.name">
                            <button type="button" @click="removePhoto(idx)" aria-label="Retirer" class="w-9 h-9 shrink-0 rounded-full flex items-center justify-center text-rose-700 hover:bg-rose-50 cursor-pointer">
                                <x-icon name="cancel-01" size="sm" />
                            </button>
                        </div>
                    </template>
                </div>
            </x-card>

            <div class="flex items-center justify-end gap-3">
                <x-btn variant="outline" :href="route('f09.index', ['vehicle' => $vehicle->id, 'step' => $step])">Annuler</x-btn>
                <x-btn type="submit" icon="upload-02" x-bind:disabled="photos.length === 0">Envoyer <span x-text="photos.length"></span> photo(s)</x-btn>
            </div>
        </form>

        <x-alert type="info">Seule l’étape « Réception » est disponible pour le moment.</x-alert>
    </div>
</div>

<script>
function photoUpload(requiredViews, labels) {
    return {
        labels,
        allViews: [...requiredViews, 'dommage', 'autre'],
        photos: [],
        handleDrop(e) {
            this.handleFiles(e.dataTransfer.files);
        },
        handleFiles(files) {
            for (const f of files) {
                if (!f.type.startsWith('image/')) continue;
                const reader = new FileReader();
                reader.onload = (ev) => {
                    this.photos.push({ name: f.name, preview: ev.target.result, viewType: '' });
                };
                reader.readAsDataURL(f);
            }
        },
        removePhoto(idx) {
            this.photos.splice(idx, 1);
        },
    };
}
</script>
</div>
@endsection
