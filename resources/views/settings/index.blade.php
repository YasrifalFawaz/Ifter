@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Informasi Akun --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <h2 class="text-base font-bold text-slate-900">Profil Pengguna</h2>
            <p class="mt-1 text-sm text-slate-500">Informasi identitas akun yang terdaftar di sistem.</p>

            <dl class="mt-5 space-y-4 text-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <dt class="text-slate-500">Nama</dt>
                    <dd class="font-semibold text-slate-900">{{ $user->name }}</dd>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <dt class="text-slate-500">NUPTK</dt>
                    <dd class="font-semibold text-slate-900">{{ $user->nuptk }}</dd>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <dt class="text-slate-500">Email</dt>
                    <dd class="font-semibold text-slate-900">{{ $user->email }}</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Role</dt>
                    <dd>
                        <span class="inline-flex rounded-full bg-school-navy/10 px-2.5 py-0.5 text-xs font-semibold text-school-navy">
                            {{ $user->role->label() }}
                        </span>
                    </dd>
                </div>
            </dl>
        </div>

        {{-- Ubah Kata Sandi --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <h2 class="text-base font-bold text-slate-900">Pembaruan Kata Sandi</h2>
            <p class="mt-1 text-sm text-slate-500">Gunakan kata sandi minimal 8 karakter untuk menjaga keamanan akun.</p>

            @if (session('status'))
                <div role="status" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('settings.password') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700">
                        Kata Sandi Saat Ini
                    </label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        required
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                    @error('current_password')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">
                        Kata Sandi Baru
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700">
                        Konfirmasi Kata Sandi Baru
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                </div>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-school-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-school-navy-light focus:outline-none focus:ring-4 focus:ring-school-navy/25 cursor-pointer"
                >
                    Simpan Kata Sandi
                </button>
            </form>
        </div>
    </div>
@endsection
