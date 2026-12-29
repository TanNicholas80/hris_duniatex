<x-layouts.app
    title="Upload User via Excel"
    heading="Upload Data Karyawan (Excel)"
    subheading="Unggah banyak akun karyawan sekaligus menggunakan format sheet Upload Data (HR)."
>
    <div class="max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-l-4 border-brand-600 pl-4 py-1">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">User Management</p>
                <h2 class="text-xl font-bold text-slate-900">Upload Data Karyawan (HR) via Excel</h2>
                <p class="text-xs text-slate-500 mt-0.5">Mendukung import parsial — baris valid langsung tersimpan, sedangkan baris error dapat diunduh ulang lengkap dengan penanda merah &amp; keterangan error.</p>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button :href="route('admin.users.index')" variant="secondary" size="sm">Kembali ke Daftar</x-ui.button>
                <x-ui.button :href="route('admin.users.create')" variant="outline-brand" size="sm">+ Tambah Manual</x-ui.button>
            </div>
        </div>

        {{-- Hasil Upload / Ringkasan Partial Import --}}
        @if (is_array($importSummary))
            <x-ui.card title="Hasil Upload Excel" subtitle="Ringkasan pemrosesan baris data dari file terakhir yang diunggah.">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Baris Diproses</p>
                        <p class="mt-1 text-2xl font-extrabold text-slate-900 tabular-nums">{{ $importSummary['total'] }}</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Berhasil Disimpan</p>
                        <p class="mt-1 text-2xl font-extrabold text-emerald-700 tabular-nums">{{ $importSummary['imported'] }}</p>
                    </div>
                    <div class="rounded-xl border border-brand-200 bg-brand-50/70 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">Gagal Validasi (Error)</p>
                        <p class="mt-1 text-2xl font-extrabold text-brand-700 tabular-nums">{{ $importSummary['failed'] }}</p>
                    </div>
                </div>

                @if (($importSummary['failed'] ?? 0) > 0 && ! empty($importSummary['error_token']))
                    <div class="rounded-xl border border-brand-200 bg-brand-50 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <div class="text-sm text-brand-900">
                            <p class="font-bold">Ditemukan {{ $importSummary['failed'] }} baris bermasalah</p>
                            <p class="text-xs text-brand-800 mt-0.5">
                                Unduh file Excel Error berikut. Setiap sel yang salah sudah ditandai warna merah beserta penjelasan di kolom terakhir <strong>KETERANGAN ERROR</strong>. Setelah diperbaiki, file tersebut dapat langsung diunggah ulang di halaman ini.
                            </p>
                        </div>
                        <x-ui.button
                            :href="route('admin.users.import.errors', ['token' => $importSummary['error_token']])"
                            variant="primary"
                            size="sm"
                            class="shrink-0"
                        >
                            Download Excel Error
                        </x-ui.button>
                    </div>

                    @if (! empty($importSummary['preview_errors']))
                        <div class="overflow-x-auto border border-slate-200 rounded-xl">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2.5 text-left w-16">Baris</th>
                                        <th class="px-3 py-2.5 text-left">No KTP</th>
                                        <th class="px-3 py-2.5 text-left">ID Karyawan</th>
                                        <th class="px-3 py-2.5 text-left">Nama</th>
                                        <th class="px-3 py-2.5 text-left">Keterangan Error</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($importSummary['preview_errors'] as $err)
                                        <tr class="bg-brand-50/30">
                                            <td class="px-3 py-2 font-bold text-slate-700 tabular-nums">{{ $err['row'] }}</td>
                                            <td class="px-3 py-2 tabular-nums text-slate-700">{{ $err['ktp'] !== '' ? $err['ktp'] : '—' }}</td>
                                            <td class="px-3 py-2 tabular-nums text-slate-700">{{ $err['employee_code'] !== '' ? $err['employee_code'] : '—' }}</td>
                                            <td class="px-3 py-2 text-slate-900 font-medium">{{ $err['name'] !== '' ? $err['name'] : '—' }}</td>
                                            <td class="px-3 py-2 text-brand-700">{{ $err['messages'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif
            </x-ui.card>
        @endif

        {{-- Langkah 1 & 2 --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <x-ui.card title="1. Unduh Template & Panduan" subtitle="Template sudah disusun persis seperti sheet Upload Data (HR) lengkap dengan referensi Master Data.">
                <div class="space-y-3 text-xs text-slate-600">
                    <ul class="list-disc pl-4 space-y-1.5">
                        <li><strong>NO KTP (16 digit)</strong> &amp; <strong>ID KARYAWAN (9 digit)</strong> wajib unik (tidak boleh kembar di database maupun di dalam file).</li>
                        <li><span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-900 font-semibold">Blok Biru (Kolom E–I)</span> wajib diisi jika <strong>WNI</strong> dan <strong>tidak boleh diisi</strong> jika WNA.</li>
                        <li><span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-semibold">Blok Kuning (Kolom J–Q)</span> wajib diisi jika <strong>WNA</strong> dan <strong>tidak boleh diisi</strong> jika WNI.</li>
                        <li><strong>TANGGAL AKHIR</strong> kontrak dan <strong>TANGGAL BERHENTI BEKERJA</strong> boleh dikosongkan untuk karyawan tetap/aktif.</li>
                        <li><strong>NOMER REKENING</strong> wajib angka; gunakan format Text agar angka <code>0</code> di depan tidak hilang.</li>
                        <li><strong>Akun Login &amp; Role:</strong> Kolom <code>ROLE</code> <strong>wajib diisi</strong> memilih dari daftar Master Role Pengguna. Jika kolom <code>EMAIL (OPSIONAL)</code> kosong → otomatis <code>{ID KARYAWAN}@hris.local</code> dan password awal = <code>ID KARYAWAN</code>.</li>
                    </ul>

                    <div class="pt-2">
                        <x-ui.button :href="route('admin.users.import.template')" variant="outline-brand" size="sm">
                            Download Template Excel (.xlsx)
                        </x-ui.button>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="2. Unggah File Excel (.xlsx)" subtitle="Maksimal 5MB. File hasil Download Excel Error yang telah diperbaiki dapat langsung diunggah ulang di sini.">
                <form method="POST" action="{{ route('admin.users.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label for="file" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Pilih File Excel (.xlsx) <span class="text-brand-600">*</span>
                        </label>
                        <input
                            id="file"
                            name="file"
                            type="file"
                            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                            required
                            class="block w-full text-sm text-slate-700 rounded-lg border border-slate-300 bg-slate-50 file:mr-4 file:py-2.5 file:px-4 file:border-0 file:text-xs file:font-semibold file:bg-brand-600 file:text-white hover:file:bg-brand-700 cursor-pointer"
                        >
                        @error('file')
                            <p class="mt-1.5 text-xs text-brand-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end pt-2 border-t border-slate-100">
                        <x-ui.button type="submit" variant="primary">
                            Proses Upload &amp; Validasi
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
