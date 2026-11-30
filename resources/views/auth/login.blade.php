<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login &mdash; SDN 115 Turangga</title>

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
                    Login
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    @auth
                        Sesi akun Anda sedang aktif.
                    @else
                        Masukkan NUPTK dan kata sandi Anda.
                    @endauth
                </p>
            </div>

            @if (session('status'))
                <div role="status" class="mb-5 flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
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

            @auth
                <div class="space-y-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                            <span class="inline-flex items-center rounded-full bg-school-navy/10 px-2.5 py-0.5 text-xs font-medium text-school-navy">
                                {{ auth()->user()->role->label() }}
                            </span>
                        </div>
                        <p class="mt-1 text-slate-600">NUPTK: {{ auth()->user()->nuptk }}</p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center rounded-xl bg-school-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-school-navy-light focus:outline-none focus:ring-4 focus:ring-school-navy/25 cursor-pointer"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('login.store') }}" class="space-y-4" data-login-form>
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
                            autocomplete="username"
                            placeholder="Masukkan NUPTK"
                            @error('nuptk') aria-invalid="true" aria-describedby="nuptk-error" @enderror
                            class="mt-1.5 block w-full rounded-xl border {{ $errors->has('nuptk') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-300 focus:border-school-navy focus:ring-school-navy/15' }} bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-4"
                        >
                        @error('nuptk')
                            <p id="nuptk-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-sm font-medium text-slate-700">
                                Kata Sandi
                            </label>
                            <a href="{{ route('password.request') }}" class="text-xs font-medium text-school-crimson hover:text-school-crimson-dark hover:underline">
                                Lupa password?
                            </a>
                        </div>
                        <div class="relative mt-1.5">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                                class="block w-full rounded-xl border {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-300 focus:border-school-navy focus:ring-school-navy/15' }} bg-white py-2.5 pl-3.5 pr-11 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-4"
                            >
                            <button
                                type="button"
                                data-password-toggle="password"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-slate-600 focus:outline-none"
                            >
                                <svg data-eye-open class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M10 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z"/>
                                    <path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 010-1.186A10.004 10.004 0 0110 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0110 17c-4.257 0-7.893-2.66-9.336-6.41zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/>
                                </svg>
                                <svg data-eye-closed class="hidden h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 00-1.06 1.06l14.5 14.5a.75.75 0 101.06-1.06l-1.745-1.745a10.029 10.029 0 003.3-4.38 1.651 1.651 0 000-1.185A10.004 10.004 0 009.999 3a9.956 9.956 0 00-4.744 1.194L3.28 2.22zM7.752 6.69l1.092 1.092a2.5 2.5 0 013.374 3.373l1.091 1.092a4 4 0 00-5.557-5.557z" clip-rule="evenodd"/>
                                    <path d="M10.748 13.93l2.523 2.523a9.987 9.987 0 01-3.27.547c-4.258 0-7.894-2.66-9.337-6.41a1.651 1.651 0 010-1.186A10.007 10.007 0 012.839 6.02L6.07 9.252a4 4 0 004.678 4.678z"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-0.5">
                        <label for="remember" class="inline-flex cursor-pointer items-center gap-2 select-none">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                {{ old('remember') ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-slate-300 text-school-navy focus:ring-school-navy/25"
                            >
                            <span class="text-sm text-slate-600">Ingat saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        data-submit-button
                        class="inline-flex w-full items-center justify-center rounded-xl bg-school-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-school-navy-light focus:outline-none focus:ring-4 focus:ring-school-navy/25 cursor-pointer"
                    >
                        <span data-submit-text>Masuk</span>
                    </button>
                </form>
            @endauth
        </div>
    </main>
</body>
</html>
