@if(session('status'))
    <p class="if-notice" role="status">{{ session('status') }}</p>
@endif
@if($errors->any())
    <div class="if-error" role="alert">
        {{ $errors->has('token') ? $errors->first('token') : 'Periksa kembali isian yang ditandai.' }}
    </div>
@endif
