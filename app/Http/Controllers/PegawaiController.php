<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StorePegawaiRequest;
use App\Http\Requests\UpdatePegawaiRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PegawaiController extends Controller
{
    /**
     * Display the employee account management page.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $selectedRole = trim((string) $request->string('role'));

        $pegawai = User::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('nuptk', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(UserRole::tryFrom($selectedRole) !== null, function (Builder $query) use ($selectedRole): void {
                $query->where('role', $selectedRole);
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $countsByRole = User::query()
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('kepsek.pegawai.index', [
            'pegawai' => $pegawai,
            'roles' => UserRole::cases(),
            'search' => $search,
            'selectedRole' => $selectedRole,
            'stats' => [
                'total' => (int) $countsByRole->sum(),
                'kepsek' => (int) ($countsByRole[UserRole::Kepsek->value] ?? 0),
                'guru' => (int) ($countsByRole[UserRole::Guru->value] ?? 0),
                'staff' => (int) ($countsByRole[UserRole::Staff->value] ?? 0),
            ],
        ]);
    }

    /**
     * Store a newly created employee account.
     */
    public function store(StorePegawaiRequest $request): RedirectResponse
    {
        $pegawai = User::create($request->validated());

        return to_route('pegawai.index')
            ->with('status', "Akun pegawai {$pegawai->name} berhasil ditambahkan.");
    }

    /**
     * Update an existing employee account.
     */
    public function update(UpdatePegawaiRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->except(['password']);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        return to_route('pegawai.index')
            ->with('status', "Data pegawai {$user->name} berhasil diperbarui.");
    }

    /**
     * Remove an employee account if safe to delete.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return to_route('pegawai.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($this->hasRelatedAuditRecords($user)) {
            return to_route('pegawai.index')
                ->with('error', "Akun {$user->name} tidak dapat dihapus karena sudah memiliki riwayat data audit.");
        }

        $name = $user->name;
        $user->delete();

        return to_route('pegawai.index')
            ->with('status', "Akun pegawai {$name} berhasil dihapus.");
    }

    /**
     * Check whether the user already owns audit or activity records.
     */
    private function hasRelatedAuditRecords(User $user): bool
    {
        return $user->jurnalHarian()->exists()
            || $user->bahanAjar()->exists()
            || $user->jadwalSupervisi()->exists()
            || $user->penilaianGuru()->exists()
            || $user->penugasanDiterima()->exists()
            || $user->penugasanDiberikan()->exists()
            || $user->rekapKehadiran()->exists()
            || $user->catatanAnekdot()->exists();
    }
}
