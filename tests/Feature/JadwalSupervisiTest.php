<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\JadwalSupervisi;
use App\Models\PenilaianGuru;
use App\Models\User;
use App\Support\SupelInstruments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalSupervisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kepsek_can_save_a_draft_and_complete_all_three_instruments(): void
    {
        $guru = User::factory()->create(['role' => UserRole::Guru]);
        $this->actingAs($guru)->get(route('kepsek.pelaksanaan-supel.index'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Kepsek]));
        $fields = [
            '_scope' => 'jadwal-baru',
            'guru_id' => $guru->id,
            'kelas' => '5A',
            'semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'tanggal_perencanaan' => '2026-12-10T08:00',
            'tanggal_proses' => '2026-12-11T09:00',
            'tanggal_penilaian' => '2026-12-12T10:00',
        ];
        $this->post(route('jadwal-supervisi.store'), ['tanggal_proses' => '2026-12-10T13:00'] + $fields)
            ->assertSessionHasErrors('tanggal_proses');
        $this->post(route('jadwal-supervisi.store'), $fields)->assertSessionHasNoErrors();
        $schedule = JadwalSupervisi::firstOrFail();
        $save = route('kepsek.pelaksanaan-supel.save', $schedule);
        $this->get(route('kepsek.pelaksanaan-supel.index'))->assertOk()->assertSee('Mulai');
        foreach (SupelInstruments::COUNTS as $key => $count) {
            $show = route('kepsek.pelaksanaan-supel.show', [$schedule, 'tahap' => $key]);
            $this->get($show)->assertOk()->assertSee("Catatan pertanyaan $count (opsional)");
            $partial = ['tahap' => $key, $key.'_scores' => [1 => 0], $key.'_deskripsi' => [1 => 'Perlu ditinjau']];
            $this->put($save, ['aksi' => 'selesai'] + $partial)->assertSessionHasErrors($key.'_scores');
            $this->put($save, ['aksi' => 'draf'] + $partial)->assertRedirect($show);
            $this->get($show)->assertSee('Perlu ditinjau')->assertSee('Simpan Draf');
            $this->assertSame(0, $schedule->fresh()->tahap($key)->detail['scores'][1]);
            $this->put($save, [
                'tahap' => $key, 'aksi' => 'selesai', $key.'_scores' => array_fill(1, $count, 3),
            ])->assertRedirect($show)->assertSessionHasNoErrors();
            $this->get($show)->assertSee('Simpan Perubahan')->assertDontSee('Simpan Draf');
        }
        $this->get(route('kepsek.pelaksanaan-supel.index'))->assertSee('Tinjau')->assertSee('75.00');
        $this->get(route('jadwal-supervisi.index'))->assertSee('Guru tidak dapat diganti')->assertDontSee('data-confirm-delete=', false);
    }

    public function test_only_kepsek_can_access_jadwal_supervisi(): void
    {
        $guru = User::factory()->create(['role' => UserRole::Guru]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $kepsek = User::factory()->create(['role' => UserRole::Kepsek]);

        $this->actingAs($guru)
            ->get(route('jadwal-supervisi.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('jadwal-supervisi.index'))
            ->assertForbidden();

        $this->actingAs($kepsek)
            ->get(route('jadwal-supervisi.index'))
            ->assertOk()
            ->assertSee('Jadwal Supervisi Kelas');
    }

    public function test_kepsek_can_create_and_filter_jadwal_supervisi(): void
    {
        $kepsek = User::factory()->create(['role' => UserRole::Kepsek]);
        $guru1 = User::factory()->create(['name' => 'Guru Pertama', 'role' => UserRole::Guru]);
        $guru2 = User::factory()->create(['name' => 'Guru Kedua', 'role' => UserRole::Guru]);

        $this->actingAs($kepsek)->post(route('jadwal-supervisi.store'), [
            'guru_id' => $guru1->id,
            'kelas' => '4A',
            'tanggal_perencanaan' => '2026-12-10T08:30',
            'tanggal_proses' => '2026-12-18T09:00',
            'tanggal_penilaian' => '2026-12-19T09:00',
            'semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ])->assertRedirect(route('jadwal-supervisi.index'));

        $this->assertDatabaseHas('jadwal_supervisi', [
            'guru_id' => $guru1->id,
            'kelas' => '4A',
            'semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ]);

        JadwalSupervisi::create([
            'guru_id' => $guru2->id,
            'kelas' => '5B',
            'tanggal_supervisi' => '2026-12-11 09:00:00',
            'semester' => 'Genap',
            'tahun_ajaran' => '2026/2027',
        ]);

        $this->actingAs($kepsek)
            ->get(route('jadwal-supervisi.index', ['semester' => 'Ganjil', 'guru_id' => $guru1->id]))
            ->assertOk()
            ->assertSee('Guru Pertama')
            ->assertSee('4A')
            ->assertDontSee('5B');
    }

    public function test_jadwal_supervisi_requires_guru_role(): void
    {
        $kepsek = User::factory()->create(['role' => UserRole::Kepsek]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);

        $this->actingAs($kepsek)->post(route('jadwal-supervisi.store'), [
            'guru_id' => $staff->id,
            'kelas' => '3A',
            'tanggal_perencanaan' => '2026-12-12T10:00',
            'tanggal_proses' => '2026-12-18T09:00',
            'tanggal_penilaian' => '2026-12-19T09:00',
            'semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ])->assertSessionHasErrors('guru_id');
    }

    public function test_kepsek_can_update_and_delete_unassessed_schedule(): void
    {
        $kepsek = User::factory()->create(['role' => UserRole::Kepsek]);
        $guru = User::factory()->create(['role' => UserRole::Guru]);

        $jadwal = JadwalSupervisi::create([
            'guru_id' => $guru->id,
            'kelas' => '1A',
            'tanggal_supervisi' => '2026-12-15 08:00:00',
            'semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ]);

        $this->actingAs($kepsek)->put(route('jadwal-supervisi.update', $jadwal), [
            'guru_id' => $guru->id,
            'kelas' => '1B',
            'tanggal_perencanaan' => '2026-12-16T09:30',
            'tanggal_proses' => '2026-12-18T09:00',
            'tanggal_penilaian' => '2026-12-19T09:00',
            'semester' => 'Genap',
            'tahun_ajaran' => '2026/2027',
        ])->assertRedirect(route('jadwal-supervisi.index'));

        $this->assertDatabaseHas('jadwal_supervisi', [
            'id' => $jadwal->id,
            'kelas' => '1B',
            'semester' => 'Genap',
        ]);

        $this->actingAs($kepsek)->delete(route('jadwal-supervisi.destroy', $jadwal))
            ->assertRedirect(route('jadwal-supervisi.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('jadwal_supervisi', ['id' => $jadwal->id]);
    }

    public function test_cannot_delete_jadwal_supervisi_that_already_has_evaluation(): void
    {
        $kepsek = User::factory()->create(['role' => UserRole::Kepsek]);
        $guru = User::factory()->create(['role' => UserRole::Guru]);

        $jadwal = JadwalSupervisi::create([
            'guru_id' => $guru->id,
            'kelas' => '6A',
            'tanggal_supervisi' => '2026-12-20 08:00:00',
            'semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ]);

        PenilaianGuru::create([
            'guru_id' => $guru->id,
            'jadwal_supervisi_id' => $jadwal->id,
            'nilai_bahan_ajar' => 88,
            'nilai_kbm' => 90,
            'nilai_kehadiran' => 95,
            'nilai_tambahan' => 5,
            'catatan_kepsek' => 'Baik sekali.',
        ]);

        $this->actingAs($kepsek)->delete(route('jadwal-supervisi.destroy', $jadwal))
            ->assertRedirect(route('jadwal-supervisi.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('jadwal_supervisi', ['id' => $jadwal->id]);
    }
}
