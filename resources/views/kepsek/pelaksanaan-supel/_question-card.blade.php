<div class="if-record if-question">
    <fieldset>
        <legend>{{ $no }}. {{ $label }}</legend>
        <div class="if-scale">
            @foreach($options as $score => $option)
                <label>
                    <input type="radio" name="{{ $group }}_scores[{{ $no }}]" value="{{ $score }}"
                        aria-label="{{ $score }} – {{ $option }}" data-score-label="{{ $option }}"
                        @checked($selectedScore === $score)>
                    <span>{{ $score }}</span>
                </label>
            @endforeach
        </div>
        <small aria-live="polite" data-score-text>{{ $options[$selectedScore] ?? 'Pilih skor 0–4' }}</small>
    </fieldset>
    <div class="if-field">
        <label for="note-{{ $no }}">Catatan pertanyaan {{ $no }} (opsional)</label>
        <input type="text" id="note-{{ $no }}" name="{{ $group }}_deskripsi[{{ $no }}]" value="{{ $deskripsiValue }}">
    </div>
</div>
