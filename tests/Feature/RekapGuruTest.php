<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PharData;
use Tests\TestCase;

class RekapGuruTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2025, 11, 30));
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => UserRole::Kepsek]));
        $this->teacher = User::factory()->create(['role' => UserRole::Guru, 'name' => 'Ani & Sari']);
        User::factory()->create(['role' => UserRole::Guru, 'name' => 'Budi']);
    }

    private function add(int $month, int $year = 2025, ?int $rate = 90): void
    {
        $this->teacher->rekapKehadiran()->create(['periode_bulan' => $month, 'tahun' => $year, 'persentase_kehadiran' => $rate, 'hadir' => 18, 'kategori_absensi' => ['Dinas luar' => 2]]);
    }

    public function test_monthly_report_tracks_submission_and_replacement(): void
    {
        $url = route('kepsek.rekap.index');
        $this->get($url)->assertOk()->assertViewHas('uploaded', 0);
        $this->add(11);
        $this->get($url)->assertOk()->assertViewHas('uploaded', 1)->assertViewHas('progress', 33.3)->assertSee('Ani & Sari')->assertSee('Budi')->assertSee('90%');
        $this->get(route('kepsek.dashboard'))->assertOk()->assertSee('1 / 3 pegawai');
        $this->get($url.'?status=belum')->assertOk()->assertDontSee('Ani & Sari')->assertSee('Budi');
        $this->get($url.'?nama=ani&status=sudah')->assertOk()->assertDontSee('Budi');
        $this->get($url.'?tahun=2024&bulan=11')->assertViewHas('uploaded', 0);
        $this->teacher->rekapKehadiran()->update(['persentase_kehadiran' => 0]);
        $this->get($url)->assertViewHas('stats', fn ($stats) => $stats['Rata-rata kehadiran'] === '0%');
    }

    public function test_semester_uses_correct_year_and_requires_all_six_rates(): void
    {
        $url = route('kepsek.rekap.index').'?jenis=semester&ajaran=2025&semester=';
        foreach (range(7, 11) as $month) {
            $this->add($month);
        }
        $this->get($url.'ganjil')->assertOk()->assertSee('5/6')->assertViewHas('stats', fn ($stats) => $stats['Rata-rata kehadiran'] === '—');
        $this->add(12, 2025, 100);
        $this->add(1, 2026, 70);
        $this->get($url.'ganjil')->assertSee('91,67%')->assertSee('6/6');
        $this->get($url.'genap')->assertSee('1/6')->assertSee('70%')->assertDontSee('91,67%');
    }

    public function test_school_report_combines_principal_and_teachers(): void
    {
        $this->add(11);
        $record = auth()->user()->rekapKehadiran()->create(['periode_bulan' => 11, 'tahun' => 2025, 'persentase_kehadiran' => 100, 'file_pdf' => 'presensi/principal.pdf']);
        Storage::disk('local')->put('presensi/principal.pdf', '%PDF-1.4');
        $this->get(route('kepsek.rekap.index'))->assertOk()->assertSee('(Kepala Sekolah)')->assertSee('Ani & Sari')->assertViewHas('uploaded', 2)->assertViewHas('total', 3)->assertSee('95%');
        $this->get(route('kepsek.rekap.index', ['jenis' => 'semester']))->assertViewHas('uploaded', 2)->assertSee('(Kepala Sekolah)');
        $this->get(route('kepsek.rekap.show', $record))->assertOk();
        $this->get(route('kepsek.rekap.pdf', $record))->assertStreamedContent('%PDF-1.4');
        $scope = ['tahun_ajaran' => '2025/2026', 'semester' => 'Ganjil'];
        $this->get(route('kepsek.arsip.index'))->assertSee('5 dokumen');
        $this->get(route('kepsek.arsip.semester', $scope))->assertOk()->assertSee(auth()->user()->name);
    }

    public function test_detail_and_pdf_access(): void
    {
        $this->add(11);
        $record = $this->teacher->rekapKehadiran()->first();
        $record->update(['file_pdf' => 'presensi/file.pdf']);
        Storage::disk('local')->put('presensi/file.pdf', '%PDF-1.4');
        $detail = route('kepsek.rekap.show', $record);
        $pdf = route('kepsek.rekap.pdf', $record);
        $this->get($detail)->assertOk()->assertSee('Ani & Sari')->assertDontSee('Unggah ulang');
        $this->get($pdf)->assertOk()->assertStreamedContent('%PDF-1.4');
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $record->update(['user_id' => $staff->id]);
        $this->get($pdf)->assertNotFound();
        foreach ([$this->teacher, $staff] as $user) {
            $this->actingAs($user);
            foreach ([$detail, $pdf, route('kepsek.rekap.index'), route('kepsek.rekap.export', 'xlsx')] as $url) {
                $this->get($url)->assertForbidden();
            }
        }
    }

    public function test_excel_includes_filtered_rows_beyond_page_one(): void
    {
        $this->add(11);
        User::factory()->count(16)->create(['role' => UserRole::Guru]);
        $this->get(route('kepsek.rekap.index'))->assertOk()->assertViewHas('rows', fn ($rows) => $rows->count() === 15);
        $response = $this->get(route('kepsek.rekap.export', 'xlsx').'?status=belum')->assertOk();
        $path = storage_path('framework/testing/rekap-test.zip');
        file_put_contents($path, $response->getContent());
        try {
            $zip = new PharData($path);
            $xml = $zip['xl/worksheets/sheet1.xml']->getContent();
            $this->assertSame(18, substr_count($xml, '<t>Belum Upload</t>'));
            $this->assertStringNotContainsString('Ani &amp; Sari', $xml);
            $this->assertNotFalse(simplexml_load_string($xml));
            unset($zip);
        } finally {
            unlink($path);
        }
    }

    public function test_pdf_export(): void
    {
        $this->add(11);
        foreach (['bulanan', 'semester'] as $kind) {
            $response = $this->get(route('kepsek.rekap.export', 'pdf').'?jenis='.$kind)->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_semester_export_and_missing_percentage(): void
    {
        foreach (range(7, 12) as $month) {
            $this->add($month, 2025, $month === 10 ? null : 90);
        }
        $this->get(route('kepsek.rekap.index').'?jenis=semester')->assertSee('6/6')
            ->assertViewHas('stats', fn ($stats) => $stats['Rata-rata kehadiran'] === '—');
        $file = $this->get(route('kepsek.rekap.export', 'xlsx').'?jenis=semester')->assertOk();
        $this->assertStringStartsWith('PK', $file->getContent());
    }
}
