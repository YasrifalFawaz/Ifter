<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password &mdash; SDN 115 Turangga</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased flex items-center justify-center px-4 py-8">
    <main class="w-full max-w-md">
        <div class="rounded-2xl border border-slate-200 bg-white p-7 sm:p-8 shadow-sm">
            <div class="mb-6 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-school-crimson">
                    SDN 115 Turangga
                </p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">
                    Lupa Password
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Masukkan NUPTK Anda untuk pemulihan kata sandi.
                </p>
            </div>

            @if (session('status'))
                <div role="status" class="mb-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('password.nuptk') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="nuptk" class="block text-sm font-medium text-slate-700">
                        NUPTK
                    </label>
                    <input
                        id="nuptk"
                        name="nuptk"
                        type="text"
                        inputmode="numeric"
                        value="{{ old('nuptk') }}"
                        required
                        autofocus
                        placeholder="Masukkan NUPTK Anda"
                        @error('nuptk') aria-invalid="true" aria-describedby="nuptk-error" @enderror
                        class="mt-1.5 block w-full rounded-xl border {{ $errors->has('nuptk') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-300 focus:border-school-navy focus:ring-school-navy/15' }} bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-4"
                    >
                    @error('nuptk')
                        <p id="nuptk-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="inline-flex w-full items-center justify-center rounded-xl bg-school-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-school-navy-light focus:outline-none focus:ring-4 focus:ring-school-navy/25 cursor-pointer"
                >
                    Kirim Permintaan
                </button>
            </form>

            <div class="mt-5 text-center">
                <a href="{{ route('login') }}" class="text-sm font-medium text-slate-600 hover:text-school-navy hover:underline">
                    Kembali ke Login
                </a>
            </div>
        </div>
    </main>
</body>
</html>
