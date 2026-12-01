@extends('layouts.app')

@section('title', 'Audit Trail')

@section('content')
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Log Audit Aktivitas Sistem</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Catatan permanen (*append-only*) aktivitas autentikasi, perubahan kata sandi, dan data sensitif.
                    </p>
                </div>

                <form method="GET" action="{{ route('kepsek.audit-trail.index') }}" class="flex items-center gap-2">
                    <select
                        name="action"
                        aria-label="Filter berdasarkan aksi"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                        <option value="">Semua Aksi</option>
                        @foreach ($actions as $action)
                            <option value="{{ $action }}" @selected($selectedAction === $action)>
                                {{ $action }}
                            </option>
                        @endforeach
                    </select>
                    <button
                        type="submit"
                        class="rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                    >
                        Filter
                    </button>
                </form>
            </div>

            @if ($logs->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Belum ada aktivitas yang tercatat di audit trail.
                </div>
            @else
                <div class="mt-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Waktu</th>
                                <th class="px-4 py-3">Aktor (NUPTK)</th>
                                <th class="px-4 py-3">Role</th>
                                <th class="px-4 py-3">Aksi</th>
                                <th class="px-4 py-3">IP Address</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                        {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-slate-900">{{ $log->user?->name ?? 'Tamu / Tidak Terautentikasi' }}</p>
                                        <p class="text-xs text-slate-500">{{ $log->actor_nuptk ?? '-' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                        {{ $log->actor_role ?? '-' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="inline-flex rounded-full bg-school-navy/10 px-2.5 py-0.5 text-xs font-semibold text-school-navy">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                                        {{ $log->ip_address ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="mt-4">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
