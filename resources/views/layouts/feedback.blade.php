@if(session('status'))
    <p class="if-notice mb-4" role="status">{{ session('status') }}</p>
@endif
@if(session('error') || $errors->any())
    <p class="if-error mb-4" role="alert">{{ session('error') ?: $errors->first() }}</p>
@endif
