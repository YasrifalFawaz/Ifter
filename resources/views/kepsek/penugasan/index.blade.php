@extends('layouts.app')

@section('title', 'Penugasan')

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

        {{-- Ringkasan Penugasan --}}
        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Total Penugasan</p>
                <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ $stats['total'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Tugas rutin SOP &amp; tambahan guru</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Menunggu Feedback</p>
                <p class="mt-1.5 text-2xl font-bold text-school-crimson">{{ $stats['menunggu_feedback'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Bukti sudah diunggah</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Feedback Diberikan</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-700">{{ $stats['selesai_feedback'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Sudah dievaluasi Kepala Sekolah</p>
            </div>
        </div>

        {{-- Daftar Penugasan --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-2xs">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Mandat &amp; Penugasan Pegawai</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Tetapkan tugas rutin SOP bagi Staff atau penugasan tambahan bagi Guru (misal: pembimbingan lomba) secara langsung.
                    </p>
                </div>

                <button
                    type="button"
                    data-open-create-modal
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl bg-school-navy px-4 text-sm font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                >
                    + Buat Penugasan
                </button>
            </div>

            {{-- Filter --}}
            <form method="GET" action="{{ route('penugasan.index') }}" class="mt-5 flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                <select
                    name="penerima_id"
                    aria-label="Filter penerima"
                    class="h-10 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-700 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15 sm:w-56"
                >
                    <option value="">Semua Penerima</option>
                    @foreach ($recipients as $recipient)
                        <option value="{{ $recipient->id }}" @selected($selectedPenerimaId === $recipient->id)>
                            {{ $recipient->name }} ({{ $recipient->role->label() }})
                        </option>
                    @endforeach
                </select>

                <select
                    name="jenis"
                    aria-label="Filter jenis penugasan"
                    class="h-10 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-700 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15 sm:w-48"
                >
                    <option value="">Semua Jenis</option>
                    @foreach ($jenisOptions as $jenis)
                        <option value="{{ $jenis }}" @selected($selectedJenis === $jenis)>
                            {{ $jenis }}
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

                    @if ($selectedPenerimaId !== null || $selectedJenis !== '')
                        <a
                            href="{{ route('penugasan.index') }}"
                            class="inline-flex h-10 items-center justify-center rounded-xl border border-slate-300 px-3.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Tabel Penugasan --}}
            @if ($assignments->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Belum ada penugasan yang tercatat.
                </div>
            @else
                <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Penerima</th>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3">Deskripsi</th>
                                <th class="px-4 py-3">Bukti</th>
                                <th class="px-4 py-3">Feedback Kepsek</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($assignments as $item)
                                @php
                                    $roleBadge = $item->penerima->role === \App\Enums\UserRole::Guru
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : 'bg-amber-50 text-amber-700';
                                @endphp
                                <tr class="hover:bg-slate-50/75">
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $item->penerima->name }}</p>
                                        <span class="mt-0.5 inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $roleBadge }}">
                                            {{ $item->penerima->role->label() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="inline-flex rounded-full bg-school-navy/10 px-2.5 py-0.5 text-xs font-semibold text-school-navy">
                                            {{ $item->jenis }}
                                        </span>
                                    </td>
                                    <td class="max-w-xs px-4 py-3 text-slate-700">
                                        <p class="line-clamp-2">{{ $item->deskripsi }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($item->bukti_url)
                                            <a
                                                href="{{ str_starts_with($item->bukti_url, 'http') ? $item->bukti_url : route('penugasan.bukti', $item) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-xs font-semibold text-school-navy underline hover:text-school-crimson"
                                            >
                                                Lihat Bukti
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">Belum diunggah</span>
                                        @endif
                                    </td>
                                    <td class="max-w-xs px-4 py-3 text-slate-700">
                                        @if ($item->feedback_kepsek)
                                            <p class="line-clamp-2 text-xs text-slate-700">{{ $item->feedback_kepsek }}</p>
                                        @else
                                            <span class="text-xs text-slate-400">Belum ada feedback</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                data-open-edit-modal
                                                data-penerima-name="{{ $item->penerima->name }}"
                                                data-jenis="{{ $item->jenis }}"
                                                data-deskripsi="{{ $item->deskripsi }}"
                                                data-feedback="{{ $item->feedback_kepsek ?? '' }}"
                                                data-action="{{ route('penugasan.update', $item) }}"
                                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 cursor-pointer"
                                            >
                                                {{ $item->feedback_kepsek ? 'Ubah Feedback' : 'Beri Feedback' }}
                                            </button>

                                            @if ($item->bukti_url === null && $item->feedback_kepsek === null)
                                                <form
                                                    method="POST"
                                                    action="{{ route('penugasan.destroy', $item) }}"
                                                    onsubmit="return confirm('Hapus penugasan untuk {{ $item->penerima->name }}?')"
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

                @if ($assignments->hasPages())
                    <div class="mt-4">
                        {{ $assignments->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit Penugasan --}}
    <div
        id="penugasan-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="penugasan-modal-title"
    >
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3.5">
                <h3 id="penugasan-modal-title" class="text-base font-bold text-slate-900">
                    Buat Penugasan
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
                id="penugasan-modal-form"
                method="POST"
                action="{{ old('_form_action', route('penugasan.store')) }}"
                class="mt-4 space-y-4"
            >
                @csrf
                <input type="hidden" name="_method" id="penugasan-form-method" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_form_mode" id="penugasan-form-mode" value="{{ old('_form_mode', 'create') }}">
                <input type="hidden" name="_form_action" id="penugasan-form-action" value="{{ old('_form_action', route('penugasan.store')) }}">

                <div id="penugasan-create-fields" class="space-y-4">
                    <div>
                        <label for="penugasan-penerima" class="block text-xs font-semibold text-slate-700">Penerima Tugas</label>
                        <select
                            id="penugasan-penerima"
                            name="penerima_id"
                            required
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >
                            <option value="">-- Pilih Guru / Staff --</option>
                            @foreach ($recipients as $recipient)
                                <option value="{{ $recipient->id }}" @selected((string) old('penerima_id') === (string) $recipient->id)>
                                    {{ $recipient->name }} ({{ $recipient->role->label() }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="penugasan-jenis" class="block text-xs font-semibold text-slate-700">Jenis Penugasan</label>
                        <select
                            id="penugasan-jenis"
                            name="jenis"
                            required
                            class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >
                            @foreach ($jenisOptions as $jenis)
                                <option value="{{ $jenis }}" @selected(old('jenis', 'Penugasan Tambahan') === $jenis)>
                                    {{ $jenis }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="penugasan-deskripsi" class="block text-xs font-semibold text-slate-700">Deskripsi Tugas</label>
                        <textarea
                            id="penugasan-deskripsi"
                            name="deskripsi"
                            rows="3"
                            required
                            placeholder="Uraikan mandat tugas sesuai SOP atau penugasan lomba..."
                            class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >{{ old('deskripsi') }}</textarea>
                    </div>
                </div>

                <div id="penugasan-feedback-summary" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-700 space-y-1">
                    <p><span class="font-semibold text-slate-900">Penerima:</span> <span id="penugasan-summary-penerima"></span></p>
                    <p><span class="font-semibold text-slate-900">Jenis:</span> <span id="penugasan-summary-jenis"></span></p>
                    <p><span class="font-semibold text-slate-900">Tugas:</span> <span id="penugasan-summary-deskripsi"></span></p>
                </div>

                <div id="penugasan-feedback-group" class="hidden">
                    <label for="penugasan-feedback" class="block text-xs font-semibold text-slate-700">
                        Feedback Kepala Sekolah
                    </label>
                    <textarea
                        id="penugasan-feedback"
                        name="feedback_kepsek"
                        rows="3"
                        placeholder="Catatan evaluasi atas pelaksanaan / bukti kegiatan..."
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >{{ old('feedback_kepsek') }}</textarea>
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
                        id="penugasan-submit-btn"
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
            const modal = document.getElementById('penugasan-modal');
            const title = document.getElementById('penugasan-modal-title');
            const form = document.getElementById('penugasan-modal-form');
            const methodInput = document.getElementById('penugasan-form-method');
            const modeInput = document.getElementById('penugasan-form-mode');
            const actionInput = document.getElementById('penugasan-form-action');
            const penerimaInput = document.getElementById('penugasan-penerima');
            const jenisInput = document.getElementById('penugasan-jenis');
            const deskripsiInput = document.getElementById('penugasan-deskripsi');
            const createFieldsGroup = document.getElementById('penugasan-create-fields');
            const feedbackSummary = document.getElementById('penugasan-feedback-summary');
            const summaryPenerima = document.getElementById('penugasan-summary-penerima');
            const summaryJenis = document.getElementById('penugasan-summary-jenis');
            const summaryDeskripsi = document.getElementById('penugasan-summary-deskripsi');
            const feedbackGroup = document.getElementById('penugasan-feedback-group');
            const feedbackInput = document.getElementById('penugasan-feedback');
            const submitBtn = document.getElementById('penugasan-submit-btn');

            const setCreateMode = () => {
                createFieldsGroup.classList.remove('hidden');
                penerimaInput.disabled = false;
                jenisInput.disabled = false;
                deskripsiInput.disabled = false;
                feedbackSummary.classList.add('hidden');
                feedbackGroup.classList.add('hidden');
                feedbackInput.required = false;
            };

            const setFeedbackMode = () => {
                createFieldsGroup.classList.add('hidden');
                penerimaInput.disabled = true;
                jenisInput.disabled = true;
                deskripsiInput.disabled = true;
                feedbackSummary.classList.remove('hidden');
                feedbackGroup.classList.remove('hidden');
                feedbackInput.required = true;
            };

            const openModal = () => {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            document.querySelector('[data-open-create-modal]')?.addEventListener('click', () => {
                title.textContent = 'Buat Penugasan';
                form.action = @json(route('penugasan.store'));
                methodInput.value = 'POST';
                modeInput.value = 'create';
                actionInput.value = form.action;
                penerimaInput.value = '';
                jenisInput.value = 'Penugasan Tambahan';
                deskripsiInput.value = '';
                feedbackInput.value = '';
                setCreateMode();
                submitBtn.textContent = 'Simpan';
                openModal();
            });

            document.querySelectorAll('[data-open-edit-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    title.textContent = 'Feedback Penugasan';
                    form.action = btn.dataset.action;
                    methodInput.value = 'PUT';
                    modeInput.value = 'edit';
                    actionInput.value = btn.dataset.action;
                    summaryPenerima.textContent = btn.dataset.penerimaName;
                    summaryJenis.textContent = btn.dataset.jenis;
                    summaryDeskripsi.textContent = btn.dataset.deskripsi;
                    feedbackInput.value = btn.dataset.feedback;
                    setFeedbackMode();
                    submitBtn.textContent = 'Simpan Feedback';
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
                    title.textContent = 'Feedback Penugasan';
                    setFeedbackMode();
                    submitBtn.textContent = 'Simpan Feedback';
                }
                openModal();
            @endif
        })();
    </script>
@endsection
