@extends('layouts.app')

@section('title', 'Jadwal Supervisi')

@section('content')
    <div class="space-y-6">
        {{-- Flash Notifications --}}
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        {{-- Ringkasan Jadwal Supervisi --}}
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Total Jadwal Supervisi</p>
                <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ $stats['total'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Siklus 6 bulan sekali (per semester)</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Belum Selesai</p>
                <p class="mt-1.5 text-2xl font-bold text-school-navy">{{ $stats['belum_dinilai'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Termasuk supervisi dalam proses</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Sudah Dinilai</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-700">{{ $stats['sudah_dinilai'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Telah melalui penilaian Supel</p>
            </div>
        </div>

        {{-- Daftar Jadwal Supervisi --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-2xs">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Jadwal Supervisi Kelas</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Tentukan tanggal dan jam Perencanaan, Proses, dan Penilaian untuk setiap guru.
                    </p>
                </div>

                <button
                    type="button"
                    data-open-create-modal
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl bg-school-navy px-4 text-sm font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                >
                    + Tambah Jadwal
                </button>
            </div>

            {{-- Filter --}}
            <form method="GET" action="{{ route('jadwal-supervisi.index') }}" class="mt-5 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                <select
                    name="guru_id"
                    aria-label="Filter guru"
                    class="h-10 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-700 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15 sm:w-52"
                >
                    <option value="">Semua Guru</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected($selectedGuruId === $teacher->id)>
                            {{ $teacher->name }}
                        </option>
                    @endforeach
                </select>

                <select
                    name="semester"
                    aria-label="Filter semester"
                    class="h-10 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-700 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15 sm:w-40"
                >
                    <option value="">Semua Semester</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester }}" @selected($selectedSemester === $semester)>
                            Semester {{ $semester }}
                        </option>
                    @endforeach
                </select>

                <select
                    name="tahun_ajaran"
                    aria-label="Filter tahun ajaran"
                    class="h-10 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-700 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15 sm:w-44"
                >
                    <option value="">Semua Tahun Ajaran</option>
                    @foreach ($tahunAjaranList as $tahun)
                        <option value="{{ $tahun }}" @selected($selectedTahunAjaran === $tahun)>
                            {{ $tahun }}
                        </option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-10 items-center justify-center rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white transition hover:bg-slate-800 cursor-pointer"
                    >
                        Filter
                    </button>

                    @if ($selectedGuruId !== null || $selectedSemester !== '' || $selectedTahunAjaran !== '')
                        <a
                            href="{{ route('jadwal-supervisi.index') }}"
                            class="inline-flex h-10 items-center justify-center rounded-xl border border-slate-300 px-3.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Tabel Jadwal --}}
            @if ($schedules->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Belum ada jadwal supervisi yang tercatat.
                </div>
            @else
                <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Guru</th>
                                <th class="px-4 py-3">Kelas</th>
                                <th class="px-4 py-3">Tanggal &amp; Jam</th>
                                <th class="px-4 py-3">Semester / TA</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($schedules as $item)
                                <tr class="hover:bg-slate-50/75">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $item->guru->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $item->guru->email }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $item->kelas }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                        @foreach (\App\Support\SupelInstruments::COUNTS as $key => $count)
                                            <p class="text-xs leading-6"><span class="font-semibold">{{ ucfirst($key) }}</span> &middot; {{ $item->tanggalTahap($key)?->format('d/m/Y H:i') ?? 'Belum dijadwalkan' }}</p>
                                        @endforeach
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                        {{ $item->semester }} &mdash; {{ $item->tahun_ajaran }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($item->penilaian)
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                                Sudah Dinilai
                                            </span>
                                        @elseif ($item->tahapan->isNotEmpty())
                                            <span class="text-xs font-semibold text-amber-700">Dalam Proses</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                                                Terjadwal
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                data-open-edit-modal
                                                data-guru-id="{{ $item->guru_id }}"
                                                data-kelas="{{ $item->kelas }}"
                                                @foreach (\App\Support\SupelInstruments::COUNTS as $key => $count)
                                                    data-{{ $key }}="{{ $item->tanggalTahap($key)?->format('Y-m-d\TH:i') }}"
                                                @endforeach
                                                data-semester="{{ $item->semester }}"
                                                data-tahun-ajaran="{{ $item->tahun_ajaran }}"
                                                data-action="{{ route('jadwal-supervisi.update', $item) }}"
                                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 cursor-pointer"
                                            >
                                                Edit
                                            </button>

                                            @if (! $item->penilaian && $item->tahapan->isEmpty())
                                                <form
                                                    method="POST"
                                                    action="{{ route('jadwal-supervisi.destroy', $item) }}"
                                                    onsubmit="return confirm('Hapus jadwal supervisi untuk {{ $item->guru->name }}?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 cursor-pointer"
                                                    >
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($schedules->hasPages())
                    <div class="mt-4">
                        {{ $schedules->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit Jadwal Supervisi --}}
    <div
        id="jadwal-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="jadwal-modal-title"
    >
        <div class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3.5">
                <h3 id="jadwal-modal-title" class="text-base font-bold text-slate-900">
                    Tambah Jadwal Supervisi
                </h3>
                <button
                    type="button"
                    data-close-modal
                    aria-label="Tutup modal"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/>
                    </svg>
                </button>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                id="jadwal-modal-form"
                method="POST"
                action="{{ old('_form_action', route('jadwal-supervisi.store')) }}"
                class="mt-4 space-y-4"
            >
                @csrf
                <input type="hidden" name="_method" id="jadwal-form-method" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_form_mode" id="jadwal-form-mode" value="{{ old('_form_mode', 'create') }}">
                <input type="hidden" name="_form_action" id="jadwal-form-action" value="{{ old('_form_action', route('jadwal-supervisi.store')) }}">

                <div>
                    <label for="jadwal-guru" class="block text-xs font-semibold text-slate-700">Guru</label>
                    <select
                        id="jadwal-guru"
                        name="guru_id"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                        <option value="">-- Pilih Guru --</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) old('guru_id') === (string) $teacher->id)>
                                {{ $teacher->name }} ({{ $teacher->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="jadwal-kelas" class="block text-xs font-semibold text-slate-700">Kelas</label>
                        <input
                            id="jadwal-kelas"
                            type="text"
                            name="kelas"
                            value="{{ old('kelas') }}"
                            placeholder="Contoh: 4A"
                            required
                            class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >
                    </div>

                    <div>
                        <label for="jadwal-semester" class="block text-xs font-semibold text-slate-700">Semester</label>
                        <select
                            id="jadwal-semester"
                            name="semester"
                            required
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester }}" @selected(old('semester', 'Ganjil') === $semester)>
                                    {{ $semester }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <fieldset class="space-y-2">
                    <legend class="text-sm font-semibold text-school-navy">Tanggal dan jam setiap tahap</legend>
                    <p class="text-xs text-slate-500">Pilih tiga tanggal yang berbeda.</p>
                    @foreach (\App\Support\SupelInstruments::COUNTS as $key => $count)
                        <label class="grid gap-1 text-xs font-semibold text-slate-700 sm:grid-cols-3 sm:items-center">
                            {{ ucfirst($key) }}
                            <input type="datetime-local" name="tanggal_{{ $key }}" data-stage="{{ $key }}"
                                value="{{ old('tanggal_'.$key) }}" required
                                class="min-w-0 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-normal text-slate-900 sm:col-span-2">
                        </label>
                    @endforeach
                </fieldset>

                <div>
                    <label for="jadwal-tahun" class="block text-xs font-semibold text-slate-700">Tahun Ajaran</label>
                    <input
                        id="jadwal-tahun"
                        type="text"
                        name="tahun_ajaran"
                        value="{{ old('tahun_ajaran', now()->year . '/' . (now()->year + 1)) }}"
                        placeholder="Contoh: 2026/2027"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button
                        type="button"
                        data-close-modal
                        class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="jadwal-submit-btn"
                        class="rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                    >
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (() => {
            const modal = document.getElementById('jadwal-modal');
            const title = document.getElementById('jadwal-modal-title');
            const form = document.getElementById('jadwal-modal-form');
            const methodInput = document.getElementById('jadwal-form-method');
            const modeInput = document.getElementById('jadwal-form-mode');
            const actionInput = document.getElementById('jadwal-form-action');
            const guruInput = document.getElementById('jadwal-guru');
            const kelasInput = document.getElementById('jadwal-kelas');
            const dates = form.querySelectorAll('[data-stage]');
            const semesterInput = document.getElementById('jadwal-semester');
            const tahunInput = document.getElementById('jadwal-tahun');
            const submitBtn = document.getElementById('jadwal-submit-btn');

            const openModal = () => {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            document.querySelector('[data-open-create-modal]')?.addEventListener('click', () => {
                title.textContent = 'Tambah Jadwal Supervisi';
                form.action = @json(route('jadwal-supervisi.store'));
                methodInput.value = 'POST';
                modeInput.value = 'create';
                actionInput.value = form.action;
                guruInput.value = '';
                kelasInput.value = '';
                dates.forEach(input => input.value = '');
                semesterInput.value = 'Ganjil';
                tahunInput.value = @json(now()->year . '/' . (now()->year + 1));
                submitBtn.textContent = 'Simpan';
                openModal();
            });

            document.querySelectorAll('[data-open-edit-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    title.textContent = 'Edit Jadwal Supervisi';
                    form.action = btn.dataset.action;
                    methodInput.value = 'PUT';
                    modeInput.value = 'edit';
                    actionInput.value = btn.dataset.action;
                    guruInput.value = btn.dataset.guruId;
                    kelasInput.value = btn.dataset.kelas;
                    dates.forEach(input => input.value = btn.dataset[input.dataset.stage]);
                    semesterInput.value = btn.dataset.semester;
                    tahunInput.value = btn.dataset.tahunAjaran;
                    submitBtn.textContent = 'Perbarui';
                    openModal();
                });
            });

            document.querySelectorAll('[data-close-modal]').forEach((btn) => {
                btn.addEventListener('click', closeModal);
            });

            modal?.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            @if ($errors->any())
                if (modeInput.value === 'edit') {
                    title.textContent = 'Edit Jadwal Supervisi';
                    submitBtn.textContent = 'Perbarui';
                }
                openModal();
            @endif
        })();
    </script>
@endsection
