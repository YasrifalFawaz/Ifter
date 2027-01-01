<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arsip', function (Blueprint $table): void {
            $table->id();
            $table->char('identitas', 64)->unique();
            $table->string('nama_dokumen');
            $table->string('kategori', 30);
            $table->string('jenis_dokumen', 60);
            $table->string('tahun_ajaran', 20);
            $table->string('semester', 10);
            $table->unsignedTinyInteger('periode_bulan')->nullable();
            $table->unsignedSmallInteger('periode_tahun')->nullable();
            $table->foreignId('pegawai_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pegawai')->nullable();
            $table->string('sumber');
            $table->unsignedBigInteger('referensi_sumber')->nullable();
            $table->json('filter_laporan');
            $table->string('format', 16);
            $table->timestamps();
            $table->index(['tahun_ajaran', 'semester', 'kategori']);
        });
        Schema::create('arsip_versi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('arsip_id')->constrained('arsip')->restrictOnDelete();
            $table->unsignedInteger('versi');
            $table->string('file_path')->unique();
            $table->string('format', 16);
            $table->unsignedBigInteger('ukuran_file');
            $table->char('file_hash', 64);
            $table->char('data_hash', 64);
            $table->text('catatan')->nullable();
            $table->foreignId('diarsipkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pengarsip');
            $table->json('metadata');
            $table->timestamps();
            $table->unique(['arsip_id', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arsip_versi');
        Schema::dropIfExists('arsip');
    }
};
