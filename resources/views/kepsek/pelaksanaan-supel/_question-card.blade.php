@props([
    'group',
    'no',
    'label',
    'options',
    'selectedScore',
    'deskripsiValue' => '',
])

@php
    $selectedLabel = $selectedScore === null ? null : ($options[$selectedScore] ?? null);
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs space-y-3.5">
    <div class="flex items-start gap-3">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-school-navy/10 text-xs font-bold text-school-navy">
            {{ $no }}
        </span>
        <p class="pt-0.5 text-sm font-semibold leading-snug text-slate-900">
            {{ $label }}
        </p>
    </div>

    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-5">
        @foreach ($options as $score => $optLabel)
            @php
                $inputId = "{$group}-{$no}-score-{$score}";
            @endphp
            <label for="{{ $inputId }}" class="cursor-pointer">
                <input
                    id="{{ $inputId }}"
                    type="radio"
                    name="{{ $group }}_scores[{{ $no }}]"
                    value="{{ $score }}"
                    data-score-group="{{ $group }}"
                    data-score-target="{{ $group }}-{{ $no }}"
                    data-score-label="{{ $optLabel }}"
                    @checked($selectedScore === $score)
                    class="peer sr-only"
                >
                <span class="flex h-full flex-col items-center justify-center rounded-xl border border-slate-200 bg-white px-2.5 py-3 text-center transition hover:border-school-navy/40 hover:bg-slate-50 peer-focus-visible:ring-2 peer-checked:border-school-navy peer-checked:bg-school-navy/5 peer-checked:ring-2 peer-checked:ring-school-navy/20">
                    <span class="text-lg font-bold leading-none text-slate-900">{{ $score }}</span>
                    <span class="mt-1.5 text-[11px] leading-tight text-slate-500">{{ $optLabel }}</span>
                </span>
            </label>
        @endforeach
    </div>

    <div
        data-auto-note="{{ $group }}-{{ $no }}"
        class="flex items-center gap-2 rounded-xl bg-sky-50/80 px-3.5 py-2 text-xs text-slate-600"
    >
        <svg class="h-4 w-4 shrink-0 text-school-navy" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path d="M15.98 1.804a1 1 0 00-1.96 0l-.24 1.192a1 1 0 01-.784.785l-1.192.238a1 1 0 000 1.962l1.192.238a1 1 0 01.785.785l.238 1.192a1 1 0 001.962 0l.238-1.192a1 1 0 01.785-.785l1.192-.238a1 1 0 000-1.962l-1.192-.238a1 1 0 01-.785-.785l-.238-1.192zM6.949 5.684a1 1 0 00-1.898 0l-.683 2.051a1 1 0 01-.633.633l-2.051.683a1 1 0 000 1.898l2.051.684a1 1 0 01.633.632l.683 2.051a1 1 0 001.898 0l.683-2.051a1 1 0 01.633-.633l2.051-.683a1 1 0 000-1.898l-2.051-.683a1 1 0 01-.633-.633L6.95 5.684z"/>
        </svg>
        <span data-auto-note-text>
            @if ($selectedLabel !== null)
                Skor {{ $selectedScore }}: {{ $selectedLabel }}
            @else
                Catatan otomatis muncul setelah skor dipilih
            @endif
        </span>
    </div>

    <input
        type="text"
        name="{{ $group }}_deskripsi[{{ $no }}]"
        value="{{ $deskripsiValue }}"
        placeholder="Catatan khusus kepala sekolah (opsional)"
        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
    >
</div>
