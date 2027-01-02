<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PresensiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => UserRole::Guru]));
    }

    private function preview(): string
    {
        $path = base_path('docs/contoh-data-kehadiran.pdf');
        if (! is_file($path)) {
            $this->markTestSkipped('PDF lokal belum tersedia.');
        }
        $this->post(route(auth()->user()->role->value.'.presensi.preview'), ['pdf' => new UploadedFile($path, 'kehadiran.pdf', 'application/pdf', null, true)])->assertSessionHasNoErrors()->assertOk()->assertSee('November 2025');

        return session('presensi.token');
    }

    public function test_kepsek_can_manage_only_personal_attendance_in_presensi(): void
    {
        $guru = auth()->user();
        $token = $this->preview();
        $this->post(route('guru.presensi.store'), compact('token'))->assertRedirect();
        $other = $guru->rekapKehadiran()->sole();
        $kepsek = User::factory()->create(['role' => UserRole::Kepsek]);
        $this->actingAs($kepsek);
        $this->get(route('kepsek.presensi.index'))->assertOk()->assertSee('Presensi Saya')->assertSee(route('kepsek.presensi.preview'))->assertDontSee('November 2025');
        $this->get(route('kepsek.presensi.pdf', $other))->assertNotFound();
        $this->get(route('kepsek.presensi.show', $other))->assertNotFound();
        $token = $this->preview();
        $this->post(route('kepsek.presensi.store'), ['token' => $token, 'user_id' => $guru->id])->assertSessionHasNoErrors();
        $own = $kepsek->rekapKehadiran()->sole();
        $this->get(route('kepsek.presensi.show', $own))->assertOk()
            ->assertSee(route('kepsek.presensi.pdf', $own))
            ->assertSeeInOrder(['Riwayat presensi', route('kepsek.presensi.index').'#unggah', 'Unggah ulang', 'Rincian harian']);
        $this->get(route('kepsek.presensi.pdf', $own))->assertOk();
        $token = $this->preview();
        $this->post(route('kepsek.presensi.store'), ['token' => $token, 'replace' => 1])->assertRedirect(route('kepsek.presensi.show', $own));
        $this->assertDatabaseCount('rekap_kehadiran', 2);
        Storage::disk('local')->assertExists($other->file_pdf);
        $this->actingAs($guru);
        $this->get(route('guru.presensi.pdf', $own))->assertNotFound();
    }

    public function test_import_and_replace(): void
    {
        $this->travelTo(now()->setDate(2025, 11, 30));
        $this->get(route('guru.dashboard'))->assertOk()->assertSee('Belum diunggah');
        $this->get(route('guru.presensi.index'))->assertOk();
        $token = $this->preview();
        $this->assertDatabaseCount('rekap_kehadiran', 0);
        $this->post(route('guru.presensi.store'), compact('token'))->assertRedirect();
        $record = auth()->user()->rekapKehadiran()->sole();
        $this->assertSame(20, $record->detail()->count());
        $this->assertEquals(100, $record->persentase_kehadiran);
        $this->assertEquals(686, $record->terlambat_detik);
        $this->get(route('guru.dashboard'))->assertOk()->assertSee('100%');
        $this->get(route('guru.presensi.index', ['bulan' => 10]))->assertOk()->assertDontSee('November 2025');
        $this->get(route('guru.presensi.index', ['tahun' => 2025]))->assertOk()->assertSee('November 2025');
        $this->assertDatabaseHas('detail_kehadiran', ['tanggal' => '2025-11-04', 'status' => 'Dinas luar']);
        $this->assertDatabaseHas('detail_kehadiran', ['tanggal' => '2025-11-25', 'status' => 'Sakit']);
        $this->assertDatabaseHas('detail_kehadiran', ['tanggal' => '2025-11-28', 'jam_pulang' => '15:25:09']);
        $this->get(route('guru.presensi.show', $record))->assertOk()
            ->assertSeeInOrder(['Riwayat presensi', route('guru.presensi.index').'#unggah', 'Unggah ulang', 'Rincian harian']);
        $this->get(route('guru.presensi.pdf', $record))->assertOk();
        $token = $this->preview();
        $this->post(route('guru.presensi.store'), compact('token'))->assertSessionHasErrors('replace');
        $this->post(route('guru.presensi.store'), ['token' => $token, 'replace' => 1])->assertRedirect();
        $this->assertDatabaseCount('rekap_kehadiran', 1);
        $this->assertDatabaseCount('detail_kehadiran', 20);
        Storage::disk('local')->assertMissing($record->file_pdf);
        $this->actingAs(User::factory()->create(['role' => UserRole::Guru]));
        $this->get(route('guru.presensi.show', $record))->assertNotFound();
        $this->get(route('guru.presensi.pdf', $record))->assertNotFound();
    }

    public function test_unrelated_pdf_is_rejected(): void
    {
        Process::fake(['*' => Process::result(output: 'Surat Keterangan')]);
        $file = UploadedFile::fake()->create('lain.pdf', 12, 'application/pdf');
        $this->post(route('guru.presensi.preview'), ['pdf' => $file])->assertSessionHasErrors('pdf');
        $this->assertDatabaseCount('rekap_kehadiran', 0);
    }

    public function test_cancel(): void
    {
        $token = $this->preview();
        $this->post(route('guru.presensi.cancel'), compact('token'))->assertRedirect();
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->post(route('guru.presensi.store'), compact('token'))->assertSessionHasErrors('pdf');
        $this->assertDatabaseCount('rekap_kehadiran', 0);
    }

    public function test_invalid_uploads(): void
    {
        foreach ([UploadedFile::fake()->createWithContent('rusak.pdf', '%PDF-1.4 invalid'), UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf'), UploadedFile::fake()->create('test.txt', 1, 'text/plain')] as $pdf) {
            $this->post(route('guru.presensi.preview'), compact('pdf'))->assertSessionHasErrors('pdf');
        }
        $this->actingAs(User::factory()->create(['role' => UserRole::Staff]))->get(route('guru.presensi.index'))->assertForbidden();
    }
}
