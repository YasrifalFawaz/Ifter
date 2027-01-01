<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\JadwalSupervisi;
use App\Models\PenugasanKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PharData;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $staff;

    private PenugasanKegiatan $task;

    private JadwalSupervisi $schedule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 20));
        Storage::fake('local');
        $principal = User::factory()->create(['role' => UserRole::Kepsek]);
        $this->actingAs($principal);
        $this->guru = User::factory()->create(['role' => UserRole::Guru, 'name' => 'Rina Sari']);
        $this->staff = User::factory()->create(['role' => UserRole::Staff, 'name' => 'Dedi']);
        User::factory()->create(['role' => UserRole::Guru, 'name' => 'Yuni']);
        $this->task = PenugasanKegiatan::create(['penerima_id' => $this->guru->id, 'pemberi_id' => $principal->id, 'deskripsi' => 'Pembimbing lomba', 'jenis' => 'Penugasan Tambahan', 'bukti_url' => 'bukti/test.pdf', 'feedback_kepsek' => 'Kegiatan berhasil']);
        Storage::disk('local')->put('bukti/test.pdf', 'dokumen');
        $this->schedule = $this->guru->jadwalSupervisi()->create(['kelas' => 'IV A', 'semester' => 'Ganjil', 'tahun_ajaran' => '2026/2027', 'tanggal_supervisi' => '2026-11-17']);
        $this->schedule->penilaian()->create(['guru_id' => $this->guru->id, 'mapel' => 'Bahasa', 'nilai_perencanaan' => 89.25, 'nilai_proses' => 88, 'nilai_penilaian' => 91, 'catatan_kepsek' => 'Hasil pengamatan', 'detail_perencanaan' => ['scores' => [1 => 4], 'deskripsi' => [1 => 'Lengkap']], 'detail_proses' => ['tindak_lanjut' => 'Diskusi berikutnya']]);
    }

    public function test_teacher_reports_and_downloads_are_private(): void
    {
        $other = User::where('name', 'Yuni')->firstOrFail();
        $this->actingAs($this->guru);
        $foreign = $other->penugasanDiterima()->create(['pemberi_id' => $this->task->pemberi_id, 'deskripsi' => 'Tugas rahasia', 'jenis' => 'Penugasan Tambahan']);
        $schedule = $other->jadwalSupervisi()->create(['kelas' => 'Kelas privat', 'semester' => 'Ganjil', 'tahun_ajaran' => '2026/2027', 'tanggal_supervisi' => '2026-11-18']);
        $entry = $this->guru->jurnalHarian()->create(['tanggal' => today(), 'isi_kegiatan' => 'Membaca bersama']);
        $journal = $other->jurnalHarian()->create(['tanggal' => today(), 'isi_kegiatan' => 'Jurnal rahasia']);
        $mine = $this->guru->rekapKehadiran()->create(['periode_bulan' => 11, 'tahun' => 2026, 'hadir' => 18, 'persentase_kehadiran' => 90]);
        $record = $other->rekapKehadiran()->create(['periode_bulan' => 11, 'tahun' => 2026, 'hadir' => 13, 'persentase_kehadiran' => 65, 'file_pdf' => 'private.pdf']);
        Storage::disk('local')->put('private.pdf', 'private');
        $params = ['guru_id' => $other->id, 'user_id' => $other->id, 'penerima_id' => $other->id, 'nama' => 'Yuni'];
        $this->get(route('guru.rekap.index', $params))->assertOk()->assertSee('90%')->assertDontSee('65%')->assertDontSee('Cari pegawai');
        $this->get(route('guru.rekap.index', ['jenis' => 'semester']))->assertOk()->assertSee('November')->assertSee('1/6');
        $this->get(route('guru.rekap.show', $mine))->assertOk();
        $this->get(route('guru.rekap.show', $record))->assertNotFound();
        $this->get(route('guru.rekap.pdf', $record))->assertNotFound();
        foreach ([
            ['penugasan', $this->task->id, $foreign->id, 'Pembimbing lomba', 'Tugas rahasia', 'Kegiatan berhasil'],
            ['supel', $this->schedule->id, $schedule->id, '89.25', 'Kelas privat', 'Hasil pengamatan'],
            ['jurnal', $entry->id, $journal->id, 'Membaca bersama', 'Jurnal rahasia', 'Membaca bersama'],
        ] as [$tab,$id,$foreignId,$expected,$hidden,$detail]) {
            $this->get(route('guru.rekap.laporan', [$tab] + $params))->assertOk()->assertSee($expected)->assertDontSee($hidden)->assertDontSee('Cari nama');
            $this->get(route('guru.rekap.detail', [$tab, $id]))->assertOk()->assertSee($detail);
            $this->get(route('guru.rekap.detail', [$tab, $foreignId]))->assertNotFound();
            $this->get(route('guru.rekap.detail', [$tab, $foreignId, 'pdf']))->assertNotFound();
            $excel = $this->get(route('guru.rekap.unduh', [$tab, 'xlsx'] + $params))->assertOk();
            $this->assertStringContainsString($expected, $excel->getContent());
            $this->assertStringNotContainsString($hidden, $excel->getContent());
        }
        $this->get(route('guru.rekap.laporan', ['jurnal', 'periode' => 'bulanan']))->assertOk()->assertSee('Membaca bersama');
        $this->get(route('guru.rekap.laporan', ['penugasan', 'q' => 'tidak cocok']))->assertOk()->assertDontSee('Pembimbing lomba');
        $this->get(route('guru.rekap.export', ['xlsx'] + $params))->assertOk()->assertDontSee('65%');
    }

    public function test_teacher_can_download_personal_pdfs_and_evidence(): void
    {
        $this->actingAs($this->guru);
        $this->guru->jurnalHarian()->create(['tanggal' => today(), 'isi_kegiatan' => 'Belajar']);
        $this->get(route('guru.penugasan-tambahan.download-bukti', $this->task))->assertStreamedContent('dokumen');
        foreach (['penugasan', 'supel', 'jurnal'] as $tab) {
            $response = $this->get(route('guru.rekap.unduh', [$tab, 'pdf']))->assertOk();
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
        $this->get(route('guru.rekap.export', 'pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('guru.rekap.detail', ['supel', $this->schedule->id, 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_task_filters_and_evidence(): void
    {
        $url = route('kepsek.rekap.laporan', 'penugasan');
        $this->get($url)->assertOk()->assertSee('Pembimbing lomba')->assertViewHas('stats', fn ($stats) => $stats['Sudah Diberi Feedback'] === 1);
        $this->get($url.'?tampilan=pegawai')->assertOk()->assertSee('Dedi')->assertSee('Yuni')->assertViewHas('rows', fn ($rows) => $rows->total() === 3);
        $this->get($url.'?role=staff')->assertDontSee('Pembimbing lomba');
        $this->get($url.'?periode=semester&semester=Ganjil&ajaran=2026')->assertSee('Pembimbing lomba');
        $this->get($url.'?periode=semester&semester=Genap&ajaran=2026')->assertDontSee('Pembimbing lomba');
        $this->get($url.'?bulan=12')->assertDontSee('Pembimbing lomba');
        $this->get(route('kepsek.rekap.detail', ['penugasan', $this->task->id]))->assertOk()->assertSee('Kegiatan berhasil')->assertSee('Lihat bukti');
        $this->get(route('penugasan.bukti', $this->task))->assertOk()->assertStreamedContent('dokumen');
        $this->task->update(['feedback_kepsek' => null]);
        $this->get($url.'?status=Menunggu%20Feedback')->assertSee('Pembimbing lomba');
        $this->task->update(['bukti_url' => null]);
        $this->get($url.'?status=Belum%20Upload%20Bukti')->assertSee('Pembimbing lomba');
    }

    public function test_supervision_counts_distinct_teachers_and_shows_saved_scores(): void
    {
        $url = route('kepsek.rekap.laporan', 'supel');
        $other = $this->guru->jadwalSupervisi()->create(['kelas' => 'IV B', 'semester' => 'Ganjil', 'tahun_ajaran' => '2026/2027', 'tanggal_supervisi' => '2026-12-02']);
        $this->get($url)->assertOk()->assertSee('89.25')->assertSee('Yuni')->assertViewHas('progress', 0)->assertViewHas('rows', fn ($rows) => $rows->total() === 3);
        $this->get($url.'?kelas=IV%20B')->assertOk()->assertDontSee('89.25')->assertDontSee('Yuni')->assertViewHas('stats', fn ($stats) => $stats['Belum Dimulai'] === 1);
        $this->get($url.'?semester=Genap')->assertDontSee('89.25');
        $this->get($url.'?status=Belum%20Dijadwalkan')->assertSee('Yuni')->assertDontSee('Rina Sari');
        $this->get(route('kepsek.rekap.detail', ['supel', $other->id]))->assertOk()->assertSee('Terjadwal');
        $this->get(route('kepsek.rekap.detail', ['supel', $this->schedule->id]))->assertOk()->assertSee('Hasil pengamatan')->assertSee('Lengkap')->assertSee('Diskusi berikutnya')->assertSee('Remedial / Pengayaan')->assertViewHas('sections', fn ($sections) => array_map(fn ($section) => count($section['items']), $sections) === [16, 48, 10]);
    }

    public function test_partial_supel_shows_only_completed_scores_and_excludes_draft_notes(): void
    {
        $schedule = $this->guru->jadwalSupervisi()->create([
            'kelas' => 'VI', 'tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil',
            'tanggal_supervisi' => '2026-11-01', 'tanggal_proses' => '2026-11-08', 'tanggal_penilaian' => '2026-11-22',
        ]);
        $schedule->tahapan()->create(['jenis' => 'perencanaan', 'selesai' => true, 'detail' => [
            'scores' => array_fill(1, 16, 3), 'catatan' => 'Sudah lengkap',
        ]]);
        $schedule->tahapan()->create(['jenis' => 'proses', 'selesai' => false, 'detail' => [
            'scores' => [1 => 4], 'catatan' => 'Catatan privat draf',
        ]]);
        $this->get(route('kepsek.rekap.laporan', ['supel', 'status' => 'Dalam Proses']))
            ->assertOk()->assertSee('01/11/2026')->assertSee('08/11/2026')->assertSee('22/11/2026')
            ->assertSee('75.00 (B)')->assertSee('Draf')->assertSee('Dalam Proses 1/3')->assertDontSee('89.25');
        $this->get(route('kepsek.rekap.detail', ['supel', $schedule->id]))
            ->assertOk()->assertSee('Sudah lengkap')->assertDontSee('Catatan privat draf')->assertDontSee('Unduh PDF');
        $this->get(route('kepsek.rekap.detail', ['supel', $schedule->id, 'pdf']))->assertNotFound();
        $this->actingAs($this->guru)->get(route('guru.rekap.detail', ['supel', $schedule->id]))
            ->assertOk()->assertDontSee('Sudah lengkap')->assertDontSee('Catatan privat draf');
    }

    public function test_reports_only_available_to_principal(): void
    {
        foreach ([$this->guru, $this->staff] as $user) {
            $this->actingAs($user);
            foreach (['penugasan', 'supel'] as $tab) {
                $this->get(route('kepsek.rekap.laporan', $tab))->assertForbidden();
                $this->get(route('kepsek.rekap.unduh', [$tab, 'xlsx']))->assertForbidden();
                $this->get(route('kepsek.rekap.detail', [$tab, 1, 'pdf']))->assertForbidden();
            }
        }
    }

    public function test_supel_defaults_to_latest_scheduled_period_and_respects_manual_filters(): void
    {
        $url = route('kepsek.rekap.laporan', 'supel');
        $this->travelTo(now()->setDate(2029, 2, 10));
        $this->get($url)->assertOk()->assertViewHas('period', 'Semester Ganjil 2026/2027')->assertSee('89.25');

        $this->guru->jadwalSupervisi()->create([
            'kelas' => 'IV A', 'semester' => 'Genap', 'tahun_ajaran' => '2026/2027', 'tanggal_supervisi' => '2027-02-10',
        ]);
        $this->get($url)->assertViewHas('period', 'Semester Genap 2026/2027');

        $this->guru->jadwalSupervisi()->create([
            'kelas' => 'V A', 'semester' => 'Ganjil', 'tahun_ajaran' => '2027/2028', 'tanggal_supervisi' => '2027-08-10',
        ]);
        $this->get($url)->assertViewHas('period', 'Semester Ganjil 2027/2028')->assertSee('V A');
        $this->get($url.'?ajaran=2026%2F2027&semester=Ganjil')->assertSee('89.25');
    }

    public function test_supel_uses_current_period_when_no_schedule_exists(): void
    {
        $this->schedule->delete();
        $this->get(route('kepsek.rekap.laporan', 'supel'))->assertOk()->assertViewHas('period', 'Semester Ganjil 2026/2027');
    }

    public function test_journal_counts_activity_dates_and_preserves_period_on_detail(): void
    {
        foreach (['2026-11-20', '2026-11-20', '2026-11-01', '2026-10-31'] as $index => $date) {
            $this->guru->jurnalHarian()->create(['tanggal' => $date, 'isi_kegiatan' => 'Catatan nomor '.$index]);
        }
        $this->get(route('kepsek.dashboard'))->assertOk()->assertSee('2 jurnal dari 1 guru hari ini');
        $url = route('kepsek.rekap.laporan', 'jurnal');
        $this->get($url)->assertOk()->assertSee('Yuni')->assertDontSee('Dedi')->assertDontSee('Belum Mengisi')
            ->assertViewHas('stats', fn ($stats) => $stats['Jumlah jurnal'] === 2);
        $this->get($url.'?periode=bulanan&nama=Rina')->assertOk()->assertDontSee('Yuni')
            ->assertViewHas('rows', fn ($rows) => $rows->first()['cells'] === ['Rina Sari', 2, 3, '20/11/2026']);
        $detail = route('kepsek.rekap.detail', ['jurnal', $this->guru->id]);
        $this->get($detail.'?tanggal=2026-11-01')->assertOk()->assertSee('Catatan nomor 2')->assertDontSee('Catatan nomor 0');
        $this->get($detail.'?periode=bulanan')->assertOk()->assertSee('Catatan nomor 0')->assertDontSee('Catatan nomor 3');
        $this->get(route('kepsek.rekap.detail', ['jurnal', $this->staff->id]))->assertNotFound();
        $this->actingAs($this->guru)->get($url)->assertForbidden();
        $this->actingAs($this->staff)->get($detail)->assertForbidden();
    }

    public function test_journal_exports(): void
    {
        $this->guru->jurnalHarian()->create(['tanggal' => '2026-10-15', 'isi_kegiatan' => 'Latihan membaca']);
        $filters = ['periode' => 'bulanan', 'bulan' => 10, 'tahun' => 2026];
        foreach (['xlsx' => 'PK', 'pdf' => '%PDF-'] as $format => $signature) {
            $response = $this->get(route('kepsek.rekap.unduh', ['jurnal', $format] + $filters))->assertOk();
            $this->assertStringStartsWith($signature, $response->getContent());
        }
        $file = $this->get(route('kepsek.rekap.detail', ['jurnal', $this->guru->id, 'pdf'] + $filters))->assertOk();
        $this->assertStringContainsString('oktober-2026', $file->headers->get('Content-Disposition'));
    }

    public function test_exports(): void
    {
        foreach ([['penugasan', 'daftar', 'Pembimbing lomba'], ['penugasan', 'pegawai', 'Dedi'], ['supel', 'daftar', '89.25']] as [$tab,$mode,$expected]) {
            $params = ['laporan' => $tab, 'tampilan' => $mode];
            $pdf = $this->get(route('kepsek.rekap.unduh', ['format' => 'pdf'] + $params))->assertOk();
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
            $excel = $this->get(route('kepsek.rekap.unduh', ['format' => 'xlsx'] + $params))->assertOk();
            $path = storage_path('framework/testing/'.$tab.'-'.$mode.'.zip');
            file_put_contents($path, $excel->getContent());
            try {
                $archive = new PharData($path);
                $xml = $archive['xl/worksheets/sheet1.xml']->getContent();
                unset($archive);
                $this->assertStringContainsString($expected, $xml);
                if ($tab === 'supel') {
                    $this->assertStringContainsString('Tanggal proses', $xml);
                    $this->assertStringContainsString('Predikat penilaian', $xml);
                    $this->assertStringContainsString('<v>89.25</v>', $xml);
                }
                $this->assertNotFalse(simplexml_load_string($xml));
            } finally {
                unlink($path);
            }
        }
        foreach (['penugasan' => $this->task->id, 'supel' => $this->schedule->id] as $tab => $id) {
            $file = $this->get(route('kepsek.rekap.detail', [$tab, $id, 'pdf']))->assertOk();
            $this->assertStringStartsWith('%PDF-', $file->getContent());
        }
    }
}
