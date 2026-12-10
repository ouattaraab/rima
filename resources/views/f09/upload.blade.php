@extends('layouts.app')
@section('title', 'Ajouter photos — ' . $vehicle->chassis_number)
@section('header', 'Dossier photographique')
@section('content')

<div x-data="photoUpload({{ json_encode($requiredViews) }})">

    <nav class="text-[12px] text-slate-500 mb-4">
        <a href="{{ route('vehicles.show', $vehicle->id) }}" class="hover:text-[#2DB56B] underline">{{ $vehicle->chassis_number ?? $vehicle->id }}</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route('f09.index', ['vehicle' => $vehicle->id, 'step' => $step]) }}" class="hover:text-[#2DB56B] underline">Dossier photographique</a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="text-slate-900 font-medium">Ajouter</span>
    </nav>

    <x-page-header title="Ajouter des photos" description="Étape : {{ ucfirst(str_replace('_', ' ', $step)) }}" :back="route('f09.index', ['vehicle' => $vehicle->id, 'step' => $step])" />

    @if($errors->any())
    <div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
        <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
            @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
        </ul>
    </div>
    @endif

    <div class="mx-auto max-w-4xl">
        <div class="border border-slate-200" x-data="{ tab: 'single' }">
            {{-- Onglets --}}
            <div class="border-b border-slate-200 px-6">
                <nav class="flex gap-6">
                    <button type="button" @click="tab = 'single'"
                            :class="tab === 'single' ? 'border-[#2DB56B] text-[#2DB56B]' : 'border-transparent text-slate-500 hover:text-slate-900'"
                            class="py-3 px-1 border-b-2 text-[13px] font-medium transition-colors">
                        Upload simple
                    </button>
                    <button type="button" @click="tab = 'batch'"
                            :class="tab === 'batch' ? 'border-[#2DB56B] text-[#2DB56B]' : 'border-transparent text-slate-500 hover:text-slate-900'"
                            class="py-3 px-1 border-b-2 text-[13px] font-medium transition-colors">
                        Upload multiple (batch)
                    </button>
                </nav>
            </div>

            {{-- SIMPLE --}}
            <form x-show="tab === 'single'"
                  method="POST"
                  action="{{ route('f09.store', ['vehicle' => $vehicle->id]) }}"
                  enctype="multipart/form-data"
                  class="p-6 space-y-5">
                @csrf
                <input type="hidden" name="step" value="{{ $step }}">

                <x-form-field label="Photo" for="photo" required help="Formats : jpg, jpeg, png. Taille max : 5 Mo (PRM-11). Largeur min : 1280 px (PRM-12).">
                    <input type="file" name="photo" id="photo" accept="image/jpeg,image/jpg,image/png" required
                           class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
                </x-form-field>

                <x-select name="view_type" label="Vue" required placeholder="— Choisir une vue —">
                    @foreach($requiredViews as $v)
                        <option value="{{ $v }}">{{ ucfirst(str_replace('_', ' ', $v)) }} (obligatoire)</option>
                    @endforeach
                    <option value="dommage">Dommage / réserve</option>
                    <option value="autre">Autre</option>
                </x-select>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="location_text" label="Lieu (texte)" maxlength="255" placeholder="ex : Agence Treichville" />
                    <x-input name="gps_coordinates" label="Coordonnées GPS" maxlength="100" placeholder="5.3600, -4.0083" class="font-mono" />
                </div>

                <x-textarea name="comment" label="Commentaire" rows="2" maxlength="1000" />

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-200">
                    <x-btn variant="secondary" href="{{ route('f09.index', ['vehicle' => $vehicle->id, 'step' => $step]) }}">Annuler</x-btn>
                    <x-btn type="submit" icon="upload-02">Uploader</x-btn>
                </div>
            </form>

            {{-- BATCH --}}
            <form x-show="tab === 'batch'" x-cloak
                  method="POST"
                  action="{{ route('f09.storeBatch', ['vehicle' => $vehicle->id]) }}"
                  enctype="multipart/form-data"
                  class="p-6 space-y-5">
                @csrf
                <input type="hidden" name="step" value="{{ $step }}">

                <div class="border-2 border-dashed border-slate-300 p-8 text-center hover:border-[#2DB56B] transition-colors"
                     @dragover.prevent="$event.currentTarget.classList.add('bg-[#ECFDF5]')"
                     @dragleave="$event.currentTarget.classList.remove('bg-[#ECFDF5]')"
                     @drop.prevent="handleDrop($event); $event.currentTarget.classList.remove('bg-[#ECFDF5]')">
                    <div class="text-slate-400 mb-3 flex justify-center">
                        <x-icon name="upload-02" size="2xl" />
                    </div>
                    <p class="text-[13px] text-slate-600">Glissez des fichiers ici OU</p>
                    <label class="inline-block mt-3 cursor-pointer">
                        <span class="inline-flex items-center justify-center rounded-full bg-white text-slate-700 text-[13px] font-medium h-10 px-5 hover:bg-slate-50 transition-colors">
                            Parcourir
                        </span>
                        <input type="file" multiple accept="image/jpeg,image/png" class="hidden" @change="handleFiles($event.target.files)">
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input name="location_text" label="Lieu (commun)" maxlength="255" />
                    <x-input name="gps_coordinates" label="GPS (commun)" maxlength="100" class="font-mono" />
                </div>

                {{-- Liste des photos sélectionnées --}}
                <div x-show="photos.length > 0" class="space-y-2 max-h-96 overflow-y-auto p-3 bg-slate-50">
                    <template x-for="(p, idx) in photos" :key="idx">
                        <div class="flex items-center gap-3 bg-white p-2">
                            <img :src="p.preview" class="w-16 h-16 object-cover">
                            <div class="flex-1 min-w-0">
                                <p class="text-[13px] font-medium text-slate-900 truncate" x-text="p.name"></p>
                                <select :name="`photos[${idx}][view_type]`" x-model="p.viewType" required
                                        class="mt-1 block w-full focus:border-[#2DB56B] focus:outline-none focus:ring-0 p-1 text-[12px] bg-white">
                                    <option value="">— Vue —</option>
                                    <template x-for="v in allViews">
                                        <option :value="v" x-text="v"></option>
                                    </template>
                                </select>
                            </div>
                            <input type="hidden" :name="`photos[${idx}][file]`" :value="p.name">
                            <button type="button" @click="removePhoto(idx)" class="text-rose-600 hover:text-rose-800 text-xl">&times;</button>
                        </div>
                    </template>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-200">
                    <x-btn variant="secondary" href="{{ route('f09.index', ['vehicle' => $vehicle->id, 'step' => $step]) }}">Annuler</x-btn>
                    <button type="submit" :disabled="photos.length === 0"
                            class="inline-flex items-center justify-center gap-2 rounded-full h-10 px-5 text-[13px] font-medium whitespace-nowrap bg-[#2DB56B] hover:bg-[#2AAE64] text-white transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        <x-icon name="upload-02" size="sm" />
                        Uploader <span x-text="photos.length"></span> photo(s)
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-6 border-l-4 border-sky-500 bg-sky-50 px-4 py-3 text-[13px] text-sky-700">
            <p class="font-semibold mb-1">Rappel MVP1 (RG-F09-01)</p>
            <ul class="list-disc pl-5 text-[12px]">
                <li>Seule l'étape <strong>réception</strong> est disponible en MVP1.</li>
                <li>Les autres étapes (restitution, remise, etc.) seront livrées en MVP2+.</li>
            </ul>
        </div>
    </div>
</div>

<script>
function photoUpload(requiredViews) {
    return {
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
@endsection
