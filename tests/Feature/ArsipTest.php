<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Arsip;
use App\Models\ArsipFinalisasi;
use App\Models\BahanAjar;
use App\Models\PenugasanKegiatan;
use App\Models\User;
use App\Support\ArsipSources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PharData;
use Tests\TestCase;

class ArsipTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private array $scope = ['tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 20));
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => UserRole::Kepsek]));
        $this->guru = User::factory()->create(['role' => UserRole::Guru, 'name' => 'Guru Contoh']);
        $this->guru->rekapKehadiran()->create(['tahun' => 2026, 'periode_bulan' => 11, 'file_pdf' => 'presensi/test.pdf', 'persentase_kehadiran' => 98]);
        Storage::disk('local')->put('presensi/test.pdf', '%PDF-1.4 test');
    }

    private function finalizeSemester(): void
    {
        $preview = $this->get(route('kepsek.arsip.prepare', $this->scope))->assertOk()->assertViewHas('ready', true);
        $this->post(route('kepsek.arsip.store'), ['token' => $preview->viewData('token'), 'setuju' => 1])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_supel_warning_allows_finalization_without_archiving_partial_individual_results(): void
    {
        $schedule = $this->guru->jadwalSupervisi()->create($this->scope + [
            'kelas' => 'V', 'tanggal_supervisi' => '2026-11-03', 'tanggal_proses' => '2026-11-09', 'tanggal_penilaian' => '2026-11-17',
        ]);
        $schedule->tahapan()->create(['jenis' => 'proses', 'detail' => ['catatan' => 'Draf']]);
        $this->get(route('kepsek.arsip.prepare', $this->scope))->assertOk()->assertSee('Supervisi belum lengkap')
            ->assertSee('1 dalam proses')->assertViewHas('ready', true);
        [$items] = app(ArsipSources::class)->plan($this->scope + ['kategori' => 'supel']);
        $this->assertCount(2, $items);
        foreach ($items as $item) {
            $this->assertSame('rekap', $item['meta']['jenis_dokumen']);
            $this->assertSame('Dalam Proses 0/3', $item['data']['rows']->first()['cells'][5]);
        }
    }

    public function test_original_versions_survive_deletion(): void
    {
        $this->get(route('kepsek.arsip.index'))->assertOk()->assertSee('2026/2027')->assertSee('5 dokumen');
        $page = $this->get(route('kepsek.arsip.semester', $this->scope))->assertOk()->assertSee('Guru Contoh')->assertSee('Aktif');
        $doc = $page->viewData('rows')->first(fn ($doc) => $doc->metadata['jenis_dokumen'] === 'asli');
        $this->get(route('kepsek.arsip.active-file', ['key' => $doc->arsip_id, 'action' => 'lihat'] + $this->scope))->assertOk();
        $this->assertDatabaseCount('arsip', 0);
        $index = route('kepsek.arsip.index');
        $this->get($index)->assertOk()->assertDontSee('Ada perubahan');
        $this->finalizeSemester();
        $this->get($index)->assertOk()->assertSee('Final · V1')->assertDontSee('Ada perubahan');
        $this->get(route('kepsek.arsip.prepare', $this->scope))->assertViewHas('ready', false);
        Storage::disk('local')->put('presensi/test.pdf', '%PDF-1.4 revised');
        $this->get($index)->assertOk()->assertSee('Ada perubahan')->assertSee(route('kepsek.arsip.prepare', $this->scope));
        $this->get(route('kepsek.arsip.semester', $this->scope))->assertViewHas('changed', true);
        $this->finalizeSemester();
        $this->get($index)->assertOk()->assertSee('Final · V2')->assertDontSee('Ada perubahan');
        $this->assertDatabaseCount('arsip', 5);
        $this->assertDatabaseCount('arsip_versi', 6);
        $this->assertDatabaseCount('arsip_finalisasi_detail', 10);
        $this->get(route('kepsek.arsip.semester', $this->scope + ['versi' => 1]))->assertOk()->assertSee('Final · V1');
        $this->guru->delete();
        Storage::disk('local')->delete('presensi/test.pdf');
        $archive = Arsip::where('jenis_dokumen', 'asli')->sole();
        $this->assertNull($archive->pegawai_id);
        $this->get(route('kepsek.arsip.semester', $this->scope + ['cari' => 'Contoh', 'bulan' => 11]))->assertOk()->assertSee('Guru Contoh');
        $first = $archive->versions()->oldest('id')->first();
        $response = $this->get(route('kepsek.arsip.file', [$first, 'lihat']))->assertOk();
        $this->assertSame('%PDF-1.4 test', file_get_contents($response->baseResponse->getFile()->getPathname()));
        $this->get(route('kepsek.arsip.file', [$first, 'unduh']))->assertDownload();
        $this->get(route('kepsek.arsip.zip', $this->scope))->assertOk();
        $this->checkZip($this->scope + ['kategori' => 'kehadiran', 'versi' => 1], 5);
        $this->checkZip($this->scope + ['versi' => 2], 5);
        Storage::disk('local')->put($first->file_path, 'broken');
        $this->get(route('kepsek.arsip.file', [$first, 'unduh']))->assertStatus(409);
    }

    private function checkZip(array $scope, int $expected): void
    {
        $response = $this->post(route('kepsek.arsip.zip'), $scope)->assertOk()->assertDownload();
        $zip = new PharData($response->baseResponse->getFile()->getPathname());
        $this->assertCount($expected + 1, $zip);
        $path = storage_path('framework/testing/index-'.uniqid().'.zip');
        file_put_contents($path, $zip['Daftar_Isi_Arsip.xlsx']->getContent());
        $book = new PharData($path);
        $xml = simplexml_load_string($book['xl/worksheets/sheet1.xml']->getContent());
        $this->assertCount($expected + 5, $xml->sheetData->row);
        foreach ($xml->sheetData->row as $i => $row) {
            if ((int) $row['r'] > 5) {
                $name = (string) $row->c[8]->is->t;
                $this->assertTrue(isset($zip[$name]), $name);
                $this->assertNotEmpty($zip[$name]->getContent());
            }
        }
        unset($book,$zip);
        unlink($path);
    }

    public function test_semester_archives_all_categories_and_skips_identical_reports(): void
    {
        $this->guru->jurnalHarian()->create(['tanggal' => '2026-11-15', 'isi_kegiatan' => 'Materi']);
        $lesson = BahanAjar::create($this->scope + ['guru_id' => $this->guru->id, 'judul' => 'Modul Fisika', 'file_url' => 'materi/test.docx']);
        Storage::disk('local')->put('materi/test.docx', 'materi');
        $task = PenugasanKegiatan::create(['pemberi_id' => auth()->id(), 'penerima_id' => $this->guru->id, 'jenis' => 'Penugasan Tambahan', 'deskripsi' => 'Piket', 'bukti_url' => 'bukti/a.jpg']);
        Storage::disk('local')->put('bukti/a.jpg', 'bukti');
        $schedule = $this->guru->jadwalSupervisi()->create($this->scope + ['kelas' => 'III', 'tanggal_supervisi' => '2026-11-10']);
        $schedule->penilaian()->create(['guru_id' => $this->guru->id, 'mapel' => 'IPA', 'nilai_perencanaan' => 89]);
        $this->get(route('kepsek.arsip.index'))->assertOk()->assertSee('20 dokumen');
        $images = route('kepsek.arsip.semester', ['format' => 'jpg'] + $this->scope);
        $active = $this->get($images)->assertOk()->assertSee('Lihat bukti')->viewData('rows')->first();
        $this->get(route('kepsek.arsip.active-file', ['key' => $active->arsip_id, 'kategori' => 'penugasan', 'action' => 'lihat'] + $this->scope))
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->finalizeSemester();
        $final = $this->get($images)->assertOk()->assertSee('Lihat bukti')->viewData('rows')->first();
        $this->get(route('kepsek.arsip.file', [$final, 'lihat']))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('kepsek.arsip.file', [$final, 'unduh']))->assertDownload();
        $this->assertEqualsCanonicalizing(array_keys(Arsip::CATEGORIES), Arsip::distinct()->pluck('kategori')->all());
        $this->assertDatabaseCount('arsip', 20);
        $this->travel(1)->day();
        $this->get(route('kepsek.arsip.prepare', $this->scope))->assertViewHas('ready', false);
        $this->assertDatabaseCount('arsip_versi', 20);
        $this->checkZip($this->scope, 20);
        $this->checkZip(['tahun_ajaran' => '2026/2027', 'semester' => 'semua'], 20);
        $this->assertDatabaseHas('audit_logs', ['action' => 'arsip.zip']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'arsip.created']);
    }

    public function test_year_contains_both_semesters_and_uses_active_and_final(): void
    {
        $this->finalizeSemester();
        $this->guru->rekapKehadiran()->create(['tahun' => 2027, 'periode_bulan' => 2, 'file_pdf' => 'presensi/test.pdf']);
        $this->get(route('kepsek.arsip.index'))->assertOk()->assertSee('Final · V1')->assertSee('Aktif');
        $this->checkZip(['tahun_ajaran' => '2026/2027', 'semester' => 'semua'], 10);
        $this->checkZip(['tahun_ajaran' => '2026/2027', 'semester' => 'Genap'], 5);
        $this->assertDatabaseCount('arsip_finalisasi', 1);
        $this->assertDatabaseCount('arsip_versi', 5);
    }

    public function test_failed_write_rolls_back_files_and_database(): void
    {
        $preview = $this->get(route('kepsek.arsip.prepare', $this->scope))->assertOk();
        ArsipFinalisasi::creating(function (): void {
            throw new \RuntimeException('Simulasi kegagalan');
        });
        $this->post(route('kepsek.arsip.store'), ['token' => $preview->viewData('token'), 'setuju' => 1])->assertSessionHasErrors('arsip');
        $this->assertDatabaseCount('arsip', 0);
        $this->assertDatabaseCount('arsip_versi', 0);
        $this->assertDatabaseCount('arsip_finalisasi', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('arsip'));
    }

    public function test_alternate_year_label_does_not_duplicate_calendar_reports(): void
    {
        $scope = ['tahun_ajaran' => '2026-2027'] + $this->scope;
        [$items] = app(ArsipSources::class)->plan($scope);
        $this->assertEmpty($items);
    }

    public function test_missing_material_blocks_finalization_and_manual_archives_are_inaccessible(): void
    {
        BahanAjar::create($this->scope + ['guru_id' => $this->guru->id, 'judul' => 'Dokumen luar', 'file_url' => 'https://example.org/materi.pdf']);
        $this->get(route('kepsek.arsip.prepare', $this->scope))->assertOk()->assertSee('tidak dapat disalin')->assertViewHas('ready', false);
        $archive = Arsip::create($this->scope + ['identitas' => str_repeat('a', 64), 'kategori' => 'bahan', 'nama_dokumen' => 'Dokumen manual', 'format' => 'pdf', 'jenis_dokumen' => 'asli', 'sumber' => 'Bahan Ajar', 'filter_laporan' => []]);
        $manualVersion = $archive->versions()->create(['versi' => 1, 'file_path' => 'presensi/test.pdf', 'format' => 'pdf', 'ukuran_file' => 13, 'data_hash' => str_repeat('a', 64), 'file_hash' => hash('sha256', '%PDF-1.4 test'), 'nama_pengarsip' => 'Admin', 'metadata' => $archive->fresh()->toArray()]);
        $url = route('kepsek.arsip.index');
        $this->get($url)->assertOk()->assertDontSee('Arsip terdahulu');
        $this->get($url.'/terdahulu')->assertNotFound();
        $this->get($url.'/terdahulu/zip')->assertNotFound();
        $this->get($url.'/'.$archive->id)->assertNotFound();
        foreach (['lihat', 'unduh'] as $action) {
            $this->get(route('kepsek.arsip.file', [$manualVersion, $action]))->assertNotFound();
        }
        $this->assertModelExists($manualVersion);
    }

    public function test_role_and_change_protection(): void
    {
        $token = $this->get(route('kepsek.arsip.prepare', $this->scope))->assertOk()->viewData('token');
        Storage::disk('local')->put('presensi/test.pdf', 'changed');
        $this->post(route('kepsek.arsip.store'), ['token' => $token, 'setuju' => 1])->assertSessionHasErrors('arsip');
        $token = $this->get(route('kepsek.arsip.prepare', $this->scope))->viewData('token');
        $this->get(route('kepsek.arsip.progress', $token))->assertOk()->assertJson(['total' => 5]);
        $this->post(route('kepsek.arsip.cancel', $token))->assertOk();
        $this->post(route('kepsek.arsip.store'), ['token' => $token, 'setuju' => 1])->assertSessionHasErrors('arsip');
        $this->assertDatabaseCount('arsip', 0);
        foreach ([$this->guru, User::factory()->create(['role' => UserRole::Staff])] as $user) {
            $this->actingAs($user);
            foreach (['index', 'semester', 'prepare', 'zip'] as $name) {
                $this->get(route('kepsek.arsip.'.$name, $this->scope))->assertForbidden();
            }
            $this->post(route('kepsek.arsip.store'))->assertForbidden();
        }
    }
}
