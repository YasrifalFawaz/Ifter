<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_teachers_can_record_journals_and_anecdotes_and_review_their_own_history(): void
    {
        $guru = User::factory()->create(['role' => UserRole::Guru]);
        $other = User::factory()->create(['role' => UserRole::Guru]);
        $this->actingAs($guru);
        $this->post(route('guru.jurnal-harian.store'), [])->assertSessionHasErrors(['tanggal', 'isi_kegiatan']);
        $this->post(route('guru.jurnal-harian.store'), [
            'tanggal' => '2026-12-14', 'isi_kegiatan' => 'Diskusi ekosistem',
        ])->assertSessionHasNoErrors();
        $this->get(route('guru.jurnal-harian.index'))->assertOk()->assertSee('Diskusi ekosistem');
        $this->post(route('guru.anekdot.store'), [
            'tanggal' => '2026-12-14', 'nama_siswa' => 'Siswa A', 'kelas' => '5A',
            'uraian_kejadian' => 'Membantu diskusi', 'tindak_lanjut' => 'Apresiasi kelas',
        ])->assertSessionHasNoErrors();
        $this->get(route('guru.anekdot.index'))->assertOk()->assertSee('Apresiasi kelas');
        $this->actingAs($other)->get(route('guru.anekdot.index'))->assertDontSee('Apresiasi kelas');
        $this->get(route('guru.jurnal-harian.index'))->assertDontSee('Diskusi ekosistem');
        $this->get(route('kepsek.anekdot.index'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Kepsek]));
        $this->get(route('kepsek.anekdot.index', ['guru_id' => $guru->id]))->assertOk()->assertSee('Apresiasi kelas');
        $this->get(route('kepsek.anekdot.index', ['guru_id' => $other->id]))->assertDontSee('Apresiasi kelas');
    }

    public function test_material_upload_validation_download_and_deletion(): void
    {
        Storage::fake('local');
        $guru = User::factory()->create(['role' => UserRole::Guru]);
        $fields = ['judul' => 'Materi pengukuran', 'semester' => 'Genap', 'tahun_ajaran' => '2026/2027'];
        $this->actingAs($guru);
        $this->post(route('guru.bahan-ajar.store'), $fields + [
            'file' => UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf'),
        ])->assertSessionHasErrors('file');
        $this->post(route('guru.bahan-ajar.store'), $fields + [
            'file' => UploadedFile::fake()->create('materi.pdf', 12, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $material = $guru->bahanAjar()->firstOrFail();
        $preview = route('bahan-ajar.preview', $material);
        $this->get(route('guru.bahan-ajar.index'))->assertOk()->assertSee('Materi pengukuran')
            ->assertSee('href="'.$preview.'" target="_blank"', false)->assertDontSee('<iframe', false);
        Storage::disk('local')->put($material->file_url, "%PDF-1.4\n%%EOF");
        $this->get($preview)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('bahan-ajar.download', $material))->assertOk();
        $this->get(route('kepsek.dokumen-guru.index'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Kepsek]));
        $this->get(route('kepsek.dokumen-guru.index', ['guru_id' => $guru->id]))->assertOk()->assertSee('Materi pengukuran')
            ->assertSee('href="'.$preview.'" target="_blank"', false)->assertDontSee('<iframe', false);
        $this->get($preview)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('kepsek.dokumen-guru.download', $material))->assertOk();
        $this->actingAs(User::factory()->create(['role' => UserRole::Guru]))->get($preview)->assertForbidden();
        $this->actingAs($guru);
        $this->delete(route('guru.bahan-ajar.destroy', $material))->assertSessionHas('status');
        Storage::disk('local')->assertMissing($material->file_url);
        $this->assertModelMissing($material);
    }

    public function test_material_images_open_in_dialogs_and_office_files_only_allow_downloads(): void
    {
        $disk = Storage::fake('local');
        $guru = User::factory()->create(['role' => UserRole::Guru]);
        $principal = User::factory()->create(['role' => UserRole::Kepsek]);
        $fields = ['judul' => 'Materi', 'semester' => 'Genap', 'tahun_ajaran' => '2026/2027'];
        $this->actingAs($guru)->post(route('guru.bahan-ajar.store'), $fields + [
            'file' => UploadedFile::fake()->createWithContent('materi.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')),
        ])->assertSessionHasNoErrors();
        $image = $guru->bahanAjar()->sole();
        foreach (['doc', 'docx', 'ppt', 'pptx'] as $extension) {
            $file = 'materi.'.$extension;
            $disk->put($file, 'Materi');
            $guru->bahanAjar()->create($fields + ['file_url' => $file]);
        }
        foreach ([$guru, $principal] as $user) {
            $personal = $user->is($guru);
            $page = $this->actingAs($user)->get(route($personal ? 'guru.bahan-ajar.index' : 'kepsek.dokumen-guru.index'));
            $page->assertOk()->assertSee('Lihat gambar')->assertSee('if-proof-dialog')->assertSee(route('bahan-ajar.preview', $image));
            $this->get(route('bahan-ajar.preview', $image))->assertOk()->assertHeader('Content-Type', 'image/png');
            foreach ($guru->bahanAjar()->whereKeyNot($image->id)->get() as $material) {
                $url = route($personal ? 'bahan-ajar.download' : 'kepsek.dokumen-guru.download', $material);
                $page->assertSee($url)->assertDontSee(route('bahan-ajar.preview', $material));
                $this->get($url)->assertDownload();
                $this->get(route('bahan-ajar.preview', $material))->assertNotFound();
            }
        }
    }

    public function test_employee_forms_keep_the_correct_dialog_after_validation_failure(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Kepsek]));
        $user = User::factory()->create(['role' => UserRole::Guru]);
        $this->followingRedirects()->from(route('pegawai.index'))->put(route('pegawai.update', $user), [
            '_scope' => 'pegawai-'.$user->id, 'email' => 'invalid', 'name' => 'Nama revisi', 'role' => 'guru',
        ])->assertOk()->assertSee('Nama revisi')->assertSee('aria-invalid="true"', false);
    }

    public function test_employee_can_be_created_filtered_updated_and_deleted(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Kepsek]));
        $fields = ['name' => 'Guru Alam', 'email' => 'alam@example.test', 'role' => 'guru'];
        $this->post(route('pegawai.store'), $fields + ['password' => 'Example123!'])->assertSessionHasNoErrors();
        $user = User::where('email', $fields['email'])->firstOrFail();
        $this->get(route('pegawai.index', ['search' => 'Alam', 'role' => 'guru']))->assertOk()->assertSee('Guru Alam');
        $fields['name'] = 'Guru Alam Baru';
        $this->put(route('pegawai.update', $user), $fields)->assertSessionHasNoErrors();
        $this->assertSame($fields['name'], $user->refresh()->name);
        $this->delete(route('pegawai.destroy', $user))->assertSessionHas('status');
        $this->assertModelMissing($user);
    }

    public function test_teacher_and_staff_can_submit_evidence_and_read_feedback(): void
    {
        Storage::fake('local');
        $principal = User::factory()->create(['role' => UserRole::Kepsek]);
        foreach (['guru.penugasan-tambahan' => UserRole::Guru, 'staff.penugasan' => UserRole::Staff] as $prefix => $role) {
            $recipient = User::factory()->create(['role' => $role]);
            $this->actingAs($principal)->post(route('penugasan.store'), [
                'penerima_id' => $recipient->id, 'jenis' => 'Penugasan Tambahan', 'deskripsi' => 'Pendampingan kegiatan',
            ])->assertSessionHasNoErrors();
            $task = $recipient->penugasanDiterima()->firstOrFail();
            $this->get(route('penugasan.index'))->assertOk()->assertSee('Pendampingan kegiatan');
            $this->actingAs($recipient)->get(route($prefix.'.index'))->assertOk()->assertSee('Unggah Bukti');
            $this->post(route($prefix.'.submit-bukti', $task), [
                'file' => UploadedFile::fake()->create('bukti.png', 20, 'image/png'),
            ])->assertSessionHasNoErrors();
            $this->get(route($prefix.'.index'))->assertOk()
                ->assertSeeInOrder(['Lihat bukti', '<dialog', 'class="if-proof"', 'Unduh bukti', '</dialog>'], false)
                ->assertSee('src="'.route($prefix.'.download-bukti', $task).'?v=', false)
                ->assertSee('Unduh bukti')->assertSee('Ganti Bukti');
            $this->get(route($prefix.'.download-bukti', $task))->assertOk();
            if ($role === UserRole::Guru) {
                $this->get(route('guru.rekap.detail', ['penugasan', $task->id]))->assertOk()->assertSee('if-proof-dialog');
            }
            $this->actingAs($principal)->get(route('penugasan.index'))->assertOk()
                ->assertSee('src="'.route('penugasan.bukti', $task).'?v=', false)
                ->assertSee('download="bukti-penugasan-'.$task->id.'.png"', false);
            $this->get(route('kepsek.rekap.detail', ['penugasan', $task->id]))->assertOk()->assertSee('if-proof-dialog');
            $this->actingAs($recipient);
            $this->post(route($prefix.'.submit-bukti', $task), [
                'file' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
            ])->assertSessionHasNoErrors();
            $this->get(route($prefix.'.index'))->assertDontSee('Lihat bukti')->assertSee('Unduh bukti');
            $this->get(route($prefix.'.download-bukti', $task))->assertOk();
            $this->actingAs($principal)->get(route('penugasan.bukti', $task))->assertOk();
            $this->put(route('penugasan.update', $task), ['feedback_kepsek' => 'Bukti sudah sesuai'])->assertSessionHasNoErrors();
            $this->actingAs($recipient)->get(route($prefix.'.index'))->assertOk()->assertSee('Bukti sudah sesuai')->assertDontSee('Ganti Bukti');
        }
    }
}
