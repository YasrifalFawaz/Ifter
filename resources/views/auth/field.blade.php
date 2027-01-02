<label class="if-label" for="{{ $field }}">{{ $label }}</label>
<div class="if-input">
    <input id="{{ $field }}" name="{{ $field }}" required autocomplete="{{ $autocomplete }}"
        @if($field === 'email')
            type="email" value="{{ old('email', $email ?? '') }}"
        @else
            type="password" @if($autocomplete === 'new-password') minlength="8" @endif
        @endif
        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror
    >
    @if($field !== 'email')
        <button type="button" data-password-toggle="{{ $field }}" aria-controls="{{ $field }}" aria-pressed="false" aria-label="Tampilkan kata sandi">
            <span data-eye-open>@include('layouts.icon', ['icon' => 'eye'])</span>
            <span data-eye-closed class="hidden">@include('layouts.icon', ['icon' => 'eye-off'])</span>
        </button>
    @endif
</div>
@error($field)
    <span class="if-field-error" id="{{ $field }}-error">{{ $message }}</span>
@enderror
