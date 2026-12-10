@extends('layouts.app')

@section('title', 'Garages')
@section('header', 'Garages')

@section('content')
<div class="space-y-5" x-data="{
    showModal: false,
    editMode: false,
    formAction: '{{ route('maintenance.garages.store') }}',
    formMethod: 'POST',
    garage: {
        name: '', type: 'externe', address: '', phone: '', email: '',
        contact_person: '', specialties: [], notes: ''
    },
    openCreate() {
        this.editMode = false;
        this.formAction = '{{ route('maintenance.garages.store') }}';
        this.formMethod = 'POST';
        this.garage = { name: '', type: 'externe', address: '', phone: '', email: '', contact_person: '', specialties: [], notes: '' };
        this.showModal = true;
    },
    openEdit(g) {
        this.editMode = true;
        this.formAction = '{{ url('maintenance/garages') }}/' + g.id;
        this.formMethod = 'PUT';
        this.garage = {
            name: g.name || '', type: g.type || 'externe', address: g.address || '',
            phone: g.phone || '', email: g.email || '', contact_person: g.contact_person || '',
            specialties: g.specialties || [], notes: g.notes || ''
        };
        this.showModal = true;
    },
    hasSpecialty(s) { return this.garage.specialties && this.garage.specialties.includes(s); },
    toggleSpecialty(s) {
        if (!this.garage.specialties) this.garage.specialties = [];
        const idx = this.garage.specialties.indexOf(s);
        if (idx > -1) { this.garage.specialties.splice(idx, 1); } else { this.garage.specialties.push(s); }
    }
}">
    <x-page-header title="Garages" :back="route('maintenance.index')" />

    <div class="flex items-center justify-between">
        <p class="text-[13px] text-slate-500"><span class="font-semibold text-slate-900">{{ $garages->total() }}</span> garage(s)</p>
        @can('maintenance.create')
        <button @@click="openCreate()" class="inline-flex items-center gap-2 px-4 py-2 text-[13px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Nouveau garage
        </button>
        @endcan
    </div>

    {{-- Tableau --}}
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead>
                <tr class="bg-slate-50">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase">Nom</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase">Contact</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase">Telephone</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-600 uppercase">Specialites</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase">Nb interventions</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-600 uppercase">Statut</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-600 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($garages as $garage)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-3 text-[13px] font-medium text-slate-900 whitespace-nowrap">{{ $garage->name }}</td>
                    <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ $garage->type_label }}</td>
                    <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ $garage->contact_person ?? '-' }}</td>
                    <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ $garage->phone ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap gap-1">
                            @if($garage->specialties)
                                @foreach($garage->specialties as $spec)
                                    <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-medium bg-slate-100 text-slate-600 rounded-full">{{ ucfirst($spec) }}</span>
                                @endforeach
                            @else
                                <span class="text-[12px] text-slate-400">-</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3 text-[13px] text-slate-700 text-right font-medium">{{ $garage->maintenance_orders_count ?? 0 }}</td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($garage->is_active)
                            <span class="rounded-full inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Actif</span>
                        @else
                            <span class="rounded-full inline-flex items-center px-2.5 py-0.5 text-xs font-medium bg-slate-50 text-slate-700">Inactif</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        @can('maintenance.update')
                        <button type="button" @@click="openEdit({{ $garage->toJson() }})" class="text-[#1B4F72] hover:text-[#2E86C1] text-[13px] font-medium">Modifier</button>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-4 py-12 text-center text-slate-400 text-[13px]">
                        Aucun garage enregistre.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($garages->hasPages())
    <div class="flex justify-center">{{ $garages->links() }}</div>
    @endif

    {{-- Modal creation/edition garage --}}
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @@keydown.escape.window="showModal = false">
        <div class="bg-white  shadow-xl w-full max-w-lg p-6" @@click.away="showModal = false">
            <h3 class="text-[15px] font-bold text-slate-900 mb-4" x-text="editMode ? 'Modifier le garage' : 'Nouveau garage'"></h3>
            <form :action="formAction" method="POST" class="space-y-3">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <x-input name="name" label="Nom" required placeholder="Nom du garage" x-model="garage.name" />

                <div class="grid grid-cols-2 gap-3">
                    <x-select name="type" label="Type" required x-model="garage.type">
                        @foreach(\App\Domain\Maintenance\Models\Garage::TYPES as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </x-select>
                    <x-input name="phone" label="Telephone" placeholder="Ex: 01 02 03 04" x-model="garage.phone" />
                </div>

                <x-input name="address" label="Adresse" placeholder="Adresse complete" x-model="garage.address" />

                <div class="grid grid-cols-2 gap-3">
                    <x-input type="email" name="email" label="Email" placeholder="email@garage.com" x-model="garage.email" />
                    <x-input name="contact_person" label="Personne de contact" placeholder="Nom du contact" x-model="garage.contact_person" />
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">Specialites</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach(\App\Domain\Maintenance\Models\Garage::SPECIALTIES as $spec)
                        <label class="inline-flex items-center gap-1.5 text-[12px] text-slate-700 cursor-pointer">
                            <input type="checkbox" name="specialties[]" value="{{ $spec }}"
                                   :checked="hasSpecialty('{{ $spec }}')"
                                   @@change="toggleSpecialty('{{ $spec }}')"
                                   class="border-slate-300 text-[#2DB56B] focus:ring-[#2DB56B]">
                            {{ ucfirst($spec) }}
                        </label>
                        @endforeach
                    </div>
                </div>

                <x-textarea name="notes" label="Notes" rows="2" placeholder="Informations supplementaires..." x-model="garage.notes" />

                <div class="flex items-center justify-end gap-3 mt-5">
                    <x-btn type="button" variant="secondary" size="sm" @click="showModal = false">Annuler</x-btn>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 h-9 px-4 text-[12px] font-medium text-white bg-[#2DB56B] rounded-full hover:bg-[#2AAE64] transition" x-text="editMode ? 'Mettre a jour' : 'Creer'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
