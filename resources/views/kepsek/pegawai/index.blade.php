@extends('layouts.app')

@section('title', 'Data Pegawai')

@section('content')
    <div class="space-y-6">
        {{-- Flash Notifications --}}
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        {{-- Ringkasan Jumlah Pegawai --}}
        <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Total Akun Pegawai</p>
                <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ $stats['total'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Seluruh pengguna terdaftar</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Kepala Sekolah</p>
                <p class="mt-1.5 text-2xl font-bold text-school-navy">{{ $stats['kepsek'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Pimpinan &amp; auditor</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Guru</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-700">{{ $stats['guru'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Tenaga pendidik</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Staff Sekolah</p>
                <p class="mt-1.5 text-2xl font-bold text-amber-700">{{ $stats['staff'] }}</p>
                <p class="mt-0.5 text-xs text-slate-500">Operator &amp; layanan khusus</p>
            </div>
        </div>

        {{-- Daftar Pegawai --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-2xs">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Manajemen Akun &amp; Data Pegawai</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Kelola akun Kepala Sekolah, Guru, dan Staff Sekolah (autentikasi menggunakan NUPTK).
                    </p>
                </div>

                <button
                    type="button"
                    data-open-create-modal
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl bg-school-navy px-4 text-sm font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                >
                    + Tambah Pegawai
                </button>
            </div>

            {{-- Filter & Pencarian --}}
            <form method="GET" action="{{ route('pegawai.index') }}" class="mt-5 flex flex-col gap-2.5 sm:flex-row sm:items-center">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama, NUPTK, atau email..."
                    aria-label="Cari pegawai"
                    class="h-10 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15 sm:max-w-sm"
                >

                <select
                    name="role"
                    aria-label="Filter peran"
                    class="h-10 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-700 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15 sm:w-48"
                >
                    <option value="">Semua Peran</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected($selectedRole === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-10 items-center justify-center rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white transition hover:bg-slate-800 cursor-pointer"
                    >
                        Filter
                    </button>

                    @if ($search !== '' || $selectedRole !== '')
                        <a
                            href="{{ route('pegawai.index') }}"
                            class="inline-flex h-10 items-center justify-center rounded-xl border border-slate-300 px-3.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            {{-- Tabel Pegawai --}}
            @if ($pegawai->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Tidak ada data pegawai yang sesuai dengan filter.
                </div>
            @else
                <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Nama</th>
                                <th class="px-4 py-3">NUPTK</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">Peran</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($pegawai as $item)
                                @php
                                    $badgeClass = match ($item->role) {
                                        \App\Enums\UserRole::Kepsek => 'bg-school-navy/10 text-school-navy',
                                        \App\Enums\UserRole::Guru => 'bg-emerald-50 text-emerald-700',
                                        \App\Enums\UserRole::Staff => 'bg-amber-50 text-amber-700',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/75">
                                    <td class="px-4 py-3 font-semibold text-slate-900">
                                        {{ $item->name }}
                                        @if (auth()->user()->is($item))
                                            <span class="ml-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                                Anda
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-sm text-slate-700">{{ $item->nuptk }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item->email }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                            {{ $item->role->label() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                data-open-edit-modal
                                                data-id="{{ $item->id }}"
                                                data-name="{{ $item->name }}"
                                                data-nuptk="{{ $item->nuptk }}"
                                                data-email="{{ $item->email }}"
                                                data-role="{{ $item->role->value }}"
                                                data-action="{{ route('pegawai.update', $item) }}"
                                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 cursor-pointer"
                                            >
                                                Edit
                                            </button>

                                            @if (! auth()->user()->is($item))
                                                <form
                                                    method="POST"
                                                    action="{{ route('pegawai.destroy', $item) }}"
                                                    onsubmit="return confirm('Hapus akun pegawai {{ $item->name }}?')"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 cursor-pointer"
                                                    >
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($pegawai->hasPages())
                    <div class="mt-4">
                        {{ $pegawai->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- Modal Tambah / Edit Pegawai --}}
    <div
        id="pegawai-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="pegawai-modal-title"
    >
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3.5">
                <h3 id="pegawai-modal-title" class="text-base font-bold text-slate-900">
                    Tambah Pegawai
                </h3>
                <button
                    type="button"
                    data-close-modal
                    aria-label="Tutup modal"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/>
                    </svg>
                </button>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                id="pegawai-modal-form"
                method="POST"
                action="{{ old('_form_action', route('pegawai.store')) }}"
                class="mt-4 space-y-4"
            >
                @csrf
                <input type="hidden" name="_method" id="pegawai-form-method" value="{{ old('_method', 'POST') }}">
                <input type="hidden" name="_form_mode" id="pegawai-form-mode" value="{{ old('_form_mode', 'create') }}">
                <input type="hidden" name="_form_action" id="pegawai-form-action" value="{{ old('_form_action', route('pegawai.store')) }}">

                <div>
                    <label for="pegawai-name" class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                    <input
                        id="pegawai-name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                </div>

                <div>
                    <label for="pegawai-nuptk" class="block text-xs font-semibold text-slate-700">NUPTK</label>
                    <input
                        id="pegawai-nuptk"
                        type="text"
                        name="nuptk"
                        value="{{ old('nuptk') }}"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                </div>

                <div>
                    <label for="pegawai-email" class="block text-xs font-semibold text-slate-700">Email</label>
                    <input
                        id="pegawai-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                </div>

                <div>
                    <label for="pegawai-role" class="block text-xs font-semibold text-slate-700">Peran (Role)</label>
                    <select
                        id="pegawai-role"
                        name="role"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', 'guru') === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pegawai-password" class="block text-xs font-semibold text-slate-700">
                        Kata Sandi
                        <span id="pegawai-password-hint" class="hidden font-normal text-slate-500">(kosongkan jika tidak diubah)</span>
                    </label>
                    <input
                        id="pegawai-password"
                        type="password"
                        name="password"
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                    <button
                        type="button"
                        data-close-modal
                        class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="pegawai-submit-btn"
                        class="rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                    >
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (() => {
            const modal = document.getElementById('pegawai-modal');
            const title = document.getElementById('pegawai-modal-title');
            const form = document.getElementById('pegawai-modal-form');
            const methodInput = document.getElementById('pegawai-form-method');
            const modeInput = document.getElementById('pegawai-form-mode');
            const actionInput = document.getElementById('pegawai-form-action');
            const nameInput = document.getElementById('pegawai-name');
            const nuptkInput = document.getElementById('pegawai-nuptk');
            const emailInput = document.getElementById('pegawai-email');
            const roleInput = document.getElementById('pegawai-role');
            const passwordInput = document.getElementById('pegawai-password');
            const passwordHint = document.getElementById('pegawai-password-hint');
            const submitBtn = document.getElementById('pegawai-submit-btn');

            const openModal = () => {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            document.querySelector('[data-open-create-modal]')?.addEventListener('click', () => {
                title.textContent = 'Tambah Pegawai';
                form.action = @json(route('pegawai.store'));
                methodInput.value = 'POST';
                modeInput.value = 'create';
                actionInput.value = form.action;
                nameInput.value = '';
                nuptkInput.value = '';
                emailInput.value = '';
                roleInput.value = 'guru';
                passwordInput.value = '';
                passwordInput.required = true;
                passwordHint.classList.add('hidden');
                submitBtn.textContent = 'Simpan';
                openModal();
            });

            document.querySelectorAll('[data-open-edit-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    title.textContent = 'Edit Data Pegawai';
                    form.action = btn.dataset.action;
                    methodInput.value = 'PUT';
                    modeInput.value = 'edit';
                    actionInput.value = btn.dataset.action;
                    nameInput.value = btn.dataset.name;
                    nuptkInput.value = btn.dataset.nuptk;
                    emailInput.value = btn.dataset.email;
                    roleInput.value = btn.dataset.role;
                    passwordInput.value = '';
                    passwordInput.required = false;
                    passwordHint.classList.remove('hidden');
                    submitBtn.textContent = 'Perbarui';
                    openModal();
                });
            });

            document.querySelectorAll('[data-close-modal]').forEach((btn) => {
                btn.addEventListener('click', closeModal);
            });

            modal?.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            @if ($errors->any())
                if (modeInput.value === 'edit') {
                    title.textContent = 'Edit Data Pegawai';
                    passwordInput.required = false;
                    passwordHint.classList.remove('hidden');
                    submitBtn.textContent = 'Perbarui';
                } else {
                    passwordInput.required = true;
                }
                openModal();
            @endif
        })();
    </script>
@endsection
