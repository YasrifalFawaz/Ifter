@extends('layouts.app')

@section('title', 'Penugasan Tambahan')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daftar Penugasan Tambahan</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Penugasan tambahan dari Kepala Sekolah (seperti pembimbingan lomba) beserta unggah bukti pelaksanaan.
                    </p>
                </div>
                <span class="inline-flex rounded-full bg-school-navy/10 px-3 py-1 text-xs font-semibold text-school-navy">
                    {{ $assignments->count() }} Penugasan
                </span>
            </div>

            @if ($assignments->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Belum ada penugasan tambahan yang diberikan oleh Kepala Sekolah.
                </div>
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($assignments as $assignment)
                        <article class="rounded-xl border border-slate-200 p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-school-navy/10 px-2.5 py-0.5 text-xs font-semibold text-school-navy">
                                            {{ $assignment->jenis }}
                                        </span>
                                        @if ($assignment->feedback_kepsek)
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                                Sudah Ada Feedback
                                            </span>
                                        @elseif ($assignment->bukti_url)
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                                Menunggu Feedback Kepsek
                                            </span>
                                        @else
                                            <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800">
                                                Belum Unggah Bukti
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-2 text-xs text-slate-500">
                                        Pemberi Tugas: <span class="font-semibold text-slate-700">{{ $assignment->pemberi?->name ?? 'Kepala Sekolah' }}</span>
                                    </p>
                                </div>

                                @if ($assignment->bukti_url)
                                    <a
                                        href="{{ route('guru.penugasan-tambahan.download-bukti', $assignment) }}"
                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                    >
                                        Unduh Bukti
                                    </a>
                                @endif
                            </div>

                            <p class="mt-3 text-sm leading-relaxed text-slate-800">
                                {{ $assignment->deskripsi }}
                            </p>

                            @if ($assignment->feedback_kepsek)
                                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs text-emerald-900">
                                    <span class="font-semibold">Feedback Kepala Sekolah:</span> {{ $assignment->feedback_kepsek }}
                                </div>
                            @else
                                <form
                                    method="POST"
                                    action="{{ route('guru.penugasan-tambahan.submit-bukti', $assignment) }}"
                                    enctype="multipart/form-data"
                                    class="mt-4 space-y-2 border-t border-slate-100 pt-4"
                                >
                                    @csrf

                                    <label for="file-{{ $assignment->id }}" class="block text-xs font-medium text-slate-700">
                                        {{ $assignment->bukti_url ? 'Perbarui Bukti Pelaksanaan' : 'Unggah Bukti / Laporan Pelaksanaan' }}
                                        <span class="text-slate-400">(PDF, JPG, PNG, DOC/DOCX, maks 5 MB)</span>
                                    </label>

                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                        <input
                                            id="file-{{ $assignment->id }}"
                                            name="file"
                                            type="file"
                                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                            required
                                            class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-school-navy/10 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-school-navy hover:file:bg-school-navy/15"
                                        >
                                        <button
                                            type="submit"
                                            class="rounded-xl bg-school-navy px-4 py-2 text-xs font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                                        >
                                            Unggah Bukti
                                        </button>
                                    </div>
                                    @error('file')
                                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                                    @enderror
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
