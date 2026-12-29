@php
    $canEdit = $permissions['education']['editable'] ?? false;
    $educationsMap = $targetUser->educations->keyBy(fn ($e): string => $e->level->value);
    $presetEducations = old('educations');
    if ($presetEducations === null) {
        $presetEducations = collect($enums['educationLevels'])->map(function ($level) use ($educationsMap): array {
            $existing = $educationsMap->get($level->value);

            return [
                'level' => $level->value,
                'school_name' => $existing?->school_name ?? '',
                'major' => $existing?->major ?? '',
                'gpa' => $existing?->gpa ?? '',
                'start_year' => $existing?->start_year ? (string) $existing->start_year : '',
                'end_year' => $existing?->end_year ? (string) $existing->end_year : '',
            ];
        })->all();
    }

    $coursesData = old('courses') ?? $targetUser->courses->map(fn ($c): array => [
        'course_name' => $c->course_name,
        'year' => $c->year ? (string) $c->year : '',
        'duration' => $c->duration ?? '',
        'certificate_status' => $c->certificate_status->value,
        'funded_by' => $c->funded_by ?? '',
    ])->values()->all();

    $languagesData = old('languages') ?? $targetUser->languages->map(fn ($l): array => [
        'type' => $l->type->value,
        'language_name' => $l->language_name,
        'proficiency' => $l->proficiency->value,
    ])->values()->all();
@endphp

<x-ui.card title="3. Pendidikan &amp; Ketrampilan" subtitle="Riwayat pendidikan formal, kursus/penataran, serta bahasa daerah dan bahasa asing yang dikuasai.">
    @if (! $canEdit)
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
            Mode Hanya Baca — Role Anda hanya dapat melihat informasi pada bagian ini.
        </div>
    @endif

    <form
        method="POST"
        action="{{ $routes['education'] }}"
        class="space-y-8"
        x-data="{
            courses: @js($coursesData),
            languages: @js($languagesData),
            addCourse() {
                this.courses.push({ course_name: '', year: '', duration: '', certificate_status: 'berijazah', funded_by: '' });
            },
            removeCourse(i) { this.courses.splice(i, 1); },
            addLanguage(type) {
                this.languages.push({ type: type, language_name: '', proficiency: 'aktif' });
            },
            removeLanguage(i) { this.languages.splice(i, 1); }
        }"
    >
        @csrf
        @method('PUT')

        <fieldset @disabled(! $canEdit) class="space-y-8">
        {{-- 3A. Pendidikan Formal --}}
        <div class="space-y-3">
            <h3 class="text-sm font-bold text-slate-900">Pendidikan Formal</h3>
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5 text-left w-36">Jenjang</th>
                            <th class="px-3 py-2.5 text-left">Nama Sekolah / Institusi</th>
                            <th class="px-3 py-2.5 text-left">Jurusan</th>
                            <th class="px-3 py-2.5 text-left w-24">IPK / Nilai</th>
                            <th class="px-3 py-2.5 text-left w-24">Masuk</th>
                            <th class="px-3 py-2.5 text-left w-24">Lulus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($presetEducations as $i => $edu)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-800 whitespace-nowrap">
                                    {{ $edu['level'] }}
                                    <input type="hidden" name="educations[{{ $i }}][level]" value="{{ $edu['level'] }}">
                                </td>
                                <td class="px-2 py-2">
                                    <input type="text" name="educations[{{ $i }}][school_name]" value="{{ $edu['school_name'] ?? '' }}" placeholder="Nama sekolah/kampus" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-600 focus:outline-none">
                                </td>
                                <td class="px-2 py-2">
                                    <input type="text" name="educations[{{ $i }}][major]" value="{{ $edu['major'] ?? '' }}" placeholder="Jurusan" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-600 focus:outline-none">
                                </td>
                                <td class="px-2 py-2">
                                    <input type="text" name="educations[{{ $i }}][gpa]" value="{{ $edu['gpa'] ?? '' }}" placeholder="3.50" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs tabular-nums focus:border-brand-600 focus:outline-none">
                                </td>
                                <td class="px-2 py-2">
                                    <input type="number" name="educations[{{ $i }}][start_year]" value="{{ $edu['start_year'] ?? '' }}" placeholder="2015" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs tabular-nums focus:border-brand-600 focus:outline-none">
                                </td>
                                <td class="px-2 py-2">
                                    <input type="number" name="educations[{{ $i }}][end_year]" value="{{ $edu['end_year'] ?? '' }}" placeholder="2019" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs tabular-nums focus:border-brand-600 focus:outline-none">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 3B. Kursus / Penataran --}}
        <div class="space-y-3 pt-4 border-t border-slate-100">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Kursus / Penataran</h3>
                @if ($canEdit)
                    <x-ui.button type="button" variant="outline-brand" size="sm" @click="addCourse()">+ Tambah Kursus</x-ui.button>
                @endif
            </div>

            <template x-if="courses.length === 0">
                <p class="text-xs text-slate-400 italic">Belum ada data kursus/penataran.</p>
            </template>

            <div class="space-y-3">
                <template x-for="(course, idx) in courses" :key="idx">
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                        <div class="lg:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Kursus / Penataran</label>
                            <input type="text" :name="`courses[${idx}][course_name]`" x-model="course.course_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
                            <input type="number" :name="`courses[${idx}][year]`" x-model="course.year" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm tabular-nums focus:border-brand-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Lama Kursus</label>
                            <input type="text" :name="`courses[${idx}][duration]`" x-model="course.duration" placeholder="3 Bulan" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Keterangan</label>
                            <select :name="`courses[${idx}][certificate_status]`" x-model="course.certificate_status" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                                @foreach ($enums['certificateStatuses'] as $cs)
                                    <option value="{{ $cs->value }}">{{ $cs->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end gap-2">
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Dibiayai Oleh</label>
                                <input type="text" :name="`courses[${idx}][funded_by]`" x-model="course.funded_by" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                            </div>
                            @if ($canEdit)
                                <button type="button" @click="removeCourse(idx)" class="text-xs font-semibold text-brand-700 pb-2 cursor-pointer">Hapus</button>
                            @endif
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- 3C. Bahasa Daerah & Asing --}}
        <div class="space-y-3 pt-4 border-t border-slate-100">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900">Bahasa Daerah &amp; Bahasa Asing yang Dikuasai</h3>
                @if ($canEdit)
                    <div class="flex gap-2">
                        <x-ui.button type="button" variant="outline-brand" size="sm" @click="addLanguage('daerah')">+ Bahasa Daerah</x-ui.button>
                        <x-ui.button type="button" variant="secondary" size="sm" @click="addLanguage('asing')">+ Bahasa Asing</x-ui.button>
                    </div>
                @endif
            </div>

            <template x-if="languages.length === 0">
                <p class="text-xs text-slate-400 italic">Belum ada data bahasa.</p>
            </template>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <template x-for="(lang, idx) in languages" :key="idx">
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 flex flex-wrap items-end gap-3">
                        <input type="hidden" :name="`languages[${idx}][type]`" x-model="lang.type">
                        <div class="w-full flex items-center justify-between">
                            <span
                                class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                :class="lang.type === 'daerah' ? 'bg-brand-50 text-brand-700' : 'bg-slate-200 text-slate-700'"
                                x-text="lang.type === 'daerah' ? 'Bahasa Daerah' : 'Bahasa Asing'"
                            ></span>
                            @if ($canEdit)
                                <button type="button" @click="removeLanguage(idx)" class="text-xs font-semibold text-brand-700 cursor-pointer">Hapus</button>
                            @endif
                        </div>
                        <div class="flex-1 min-w-[140px]">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Nama Bahasa</label>
                            <input type="text" :name="`languages[${idx}][language_name]`" x-model="lang.language_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                        </div>
                        <div class="w-32">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Penguasaan</label>
                            <select :name="`languages[${idx}][proficiency]`" x-model="lang.proficiency" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                                @foreach ($enums['languageProficiencies'] as $prof)
                                    <option value="{{ $prof->value }}">{{ $prof->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        </fieldset>

        @if ($canEdit)
            <div class="flex justify-end pt-3 border-t border-slate-100">
                <x-ui.button type="submit" variant="primary">Simpan Pendidikan &amp; Ketrampilan</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
