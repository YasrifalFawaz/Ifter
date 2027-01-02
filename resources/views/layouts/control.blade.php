@php
    $name = $control['name'];
    $type = $control['type'] ?? 'text';
    $id = ($control['scope'] ?? 'entry').'-'.$name;
    $restore = old('_scope', 'entry') === ($control['scope'] ?? 'entry');
    $initial = $control['value'] ?? '';
    $value = $restore && is_scalar(old($name)) ? old($name) : $initial;
    $invalid = $restore && $errors->has($name);
@endphp
<div class="if-field">
    <label for="{{ $id }}">{{ $control['label'] }}</label>
    @isset($control['help'])
        <small id="{{ $id }}-help">{{ $control['help'] }}</small>
    @endisset
    @if($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $control['rows'] ?? 4 }}" required
            @if($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ $value }}</textarea>
    @elseif($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" required
            @if($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
            @foreach($control['options'] as $key => $text)
                <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif($type === 'file')
        <div class="if-file">
            <input id="{{ $id }}" name="{{ $name }}" type="file" accept="{{ $control['accept'] }}" required
                aria-describedby="{{ $id }}-help{{ $invalid ? ' '.$id.'-error' : '' }}" @if($invalid) aria-invalid="true" @endif>
            <span hidden aria-hidden="true">Pilih berkas</span>
            <output hidden for="{{ $id }}">Belum ada berkas</output>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @required(!($control['optional'] ?? false))
            @if($type === 'password') autocomplete="new-password"
            @else value="{{ $value }}"
            @endif
            @isset($control['max']) maxlength="{{ $control['max'] }}" @endisset
            @if($invalid) aria-invalid="true" @endif
            @if(isset($control['help']) || $invalid)
                aria-describedby="{{ trim((isset($control['help']) ? $id.'-help ' : '').($invalid ? $id.'-error' : '')) }}"
            @endif
        >
    @endif
    @if($invalid)
        <p class="if-field-error" id="{{ $id }}-error">{{ $errors->first($name) }}</p>
    @endif
</div>
