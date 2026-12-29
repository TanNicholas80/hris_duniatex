@php
    $customOccupationIds = $masters['occupations']->where('requires_custom_text', true)->pluck('id')->values()->all();
    $canEdit = $permissions['family']['editable'] ?? false;
    $canCreate = $permissions['family']['create'] ?? false;

    $existingMembers = old('members');
    if ($existingMembers === null) {
        $existingMembers = $targetUser->familyMembers->map(fn ($m): array => [
            'family_group' => $m->family_group->value,
            'relation' => $m->relation->value,
            'name' => $m->name,
            'gender_id' => $m->gender_id ? (string) $m->gender_id : '',
            'age' => $m->age !== null ? (string) $m->age : '',
            'education_level_id' => $m->education_level_id ? (string) $m->education_level_id : '',
            'occupation_id' => $m->occupation_id ? (string) $m->occupation_id : '',
            'occupation_other' => $m->occupation_other ?? '',
            'marital_status' => $m->marital_status?->value ?? '',
        ])->values()->all();

        if ($existingMembers === [] && $canCreate) {
            $existingMembers = [
                ['family_group' => 'asal', 'relation' => 'ayah', 'name' => '', 'gender_id' => '', 'age' => '', 'education_level_id' => '', 'occupation_id' => '', 'occupation_other' => '', 'marital_status' => 'M'],
                ['family_group' => 'asal', 'relation' => 'ibu', 'name' => '', 'gender_id' => '', 'age' => '', 'education_level_id' => '', 'occupation_id' => '', 'occupation_other' => '', 'marital_status' => 'M'],
            ];
        }
    }
@endphp

<x-ui.card title="2. Susunan Keluarga" subtitle="Isi data Keluarga Asal (Ayah, Ibu, Saudara) dan Keluarga Inti (Istri/Suami, Anak). Nama otomatis tersimpan HURUF KAPITAL (CAPS LOCK).">
    @if (! $canEdit)
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
            Mode Hanya Baca — Role Anda hanya dapat melihat informasi pada bagian ini.
        </div>
    @endif

    <form
        method="POST"
        action="{{ $routes['family'] }}"
        class="space-y-6"
        x-data="{
            members: @js($existingMembers),
            customOccupationIds: @js(array_map('strval', $customOccupationIds)),
            isCustomOccupation(id) {
                return this.customOccupationIds.includes(String(id));
            },
            addMember(group, relation) {
                this.members.push({
                    family_group: group,
                    relation: relation,
                    name: '',
                    gender_id: '',
                    age: '',
                    education_level_id: '',
                    occupation_id: '',
                    occupation_other: '',
                    marital_status: 'BM'
                });
            },
            removeMember(index) {
                this.members.splice(index, 1);
            },
            relationLabel(rel) {
                return { ayah: 'Ayah', ibu: 'Ibu', saudara: 'Saudara', pasangan: 'Istri / Suami', anak: 'Anak' }[rel] || rel;
            }
        }"
    >
        @csrf
        @method('PUT')

        <fieldset @disabled(! $canEdit) class="space-y-6">
        @if ($canCreate)
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="button" variant="outline-brand" size="sm" @click="addMember('asal', 'ayah')">+ Ayah</x-ui.button>
                <x-ui.button type="button" variant="outline-brand" size="sm" @click="addMember('asal', 'ibu')">+ Ibu</x-ui.button>
                <x-ui.button type="button" variant="outline-brand" size="sm" @click="addMember('asal', 'saudara')">+ Tambah Saudara</x-ui.button>
                <x-ui.button type="button" variant="secondary" size="sm" @click="addMember('inti', 'pasangan')">+ Istri / Suami</x-ui.button>
                <x-ui.button type="button" variant="secondary" size="sm" @click="addMember('inti', 'anak')">+ Tambah Anak</x-ui.button>
            </div>
        @endif

        <div class="space-y-3">
            <template x-for="(member, index) in members" :key="index">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="member.family_group === 'asal' ? 'bg-brand-50 text-brand-700' : 'bg-slate-200 text-slate-800'"
                                x-text="member.family_group === 'asal' ? 'Keluarga Asal' : 'Keluarga Inti'"
                            ></span>
                            <span class="text-sm font-bold text-slate-900" x-text="relationLabel(member.relation)"></span>
                        </div>
                        @if ($canEdit)
                            <button
                                type="button"
                                @click="removeMember(index)"
                                class="text-xs font-semibold text-brand-700 hover:underline cursor-pointer"
                            >
                                Hapus Baris
                            </button>
                        @endif
                    </div>

                    <input type="hidden" :name="`members[${index}][family_group]`" x-model="member.family_group">
                    <input type="hidden" :name="`members[${index}][relation]`" x-model="member.relation">

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                        <div class="lg:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Nama (Auto CAPS LOCK)</label>
                            <input
                                type="text"
                                :name="`members[${index}][name]`"
                                x-model="member.name"
                                @input="member.name = member.name.toUpperCase()"
                                placeholder="NAMA LENGKAP"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm uppercase focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Kelamin</label>
                            <select
                                :name="`members[${index}][gender_id]`"
                                x-model="member.gender_id"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                            >
                                <option value="">-- Pilih --</option>
                                @foreach ($masters['genders'] as $g)
                                    <option value="{{ $g->id }}">{{ $g->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Usia</label>
                            <input
                                type="number"
                                min="0"
                                max="120"
                                :name="`members[${index}][age]`"
                                x-model="member.age"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm tabular-nums focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Pendidikan</label>
                            <select
                                :name="`members[${index}][education_level_id]`"
                                x-model="member.education_level_id"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                            >
                                <option value="">-- Pilih --</option>
                                @foreach ($masters['educationLevels'] as $edu)
                                    <option value="{{ $edu->id }}">{{ $edu->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">M / BM</label>
                            <select
                                :name="`members[${index}][marital_status]`"
                                x-model="member.marital_status"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                            >
                                <option value="">-- Pilih --</option>
                                @foreach ($enums['familyMaritalStatuses'] as $st)
                                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Pekerjaan</label>
                            <select
                                :name="`members[${index}][occupation_id]`"
                                x-model="member.occupation_id"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                            >
                                <option value="">-- Pilih Pekerjaan --</option>
                                @foreach ($masters['occupations'] as $occ)
                                    <option value="{{ $occ->id }}">{{ $occ->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2 lg:col-span-3" x-show="isCustomOccupation(member.occupation_id)" x-cloak>
                            <label class="block text-xs font-medium text-slate-600 mb-1">
                                Sebutkan Pekerjaan Lainnya <span class="text-brand-600">*</span>
                            </label>
                            <input
                                type="text"
                                :name="`members[${index}][occupation_other]`"
                                x-model="member.occupation_other"
                                :required="isCustomOccupation(member.occupation_id) && member.name.trim() !== ''"
                                placeholder="Tuliskan jenis pekerjaan lainnya"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                            >
                        </div>
                    </div>
                </div>
            </template>
        </div>

        </fieldset>

        @if ($canEdit)
            <div class="flex justify-end pt-3 border-t border-slate-100">
                <x-ui.button type="submit" variant="primary">Simpan Susunan Keluarga</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
