<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arsip_finalisasi', function (Blueprint $table): void {
            $table->id();
            $table->string('tahun_ajaran', 20);
            $table->string('semester', 10);
            $table->unsignedInteger('versi');
            $table->unsignedInteger('jumlah_dokumen');
            $table->unsignedBigInteger('total_ukuran');
            $table->char('data_hash', 64);
            $table->text('catatan')->nullable();
            $table->foreignId('difinalisasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pengarsip');
            $table->timestamps();
            $table->unique(['tahun_ajaran', 'semester', 'versi']);
        });
        Schema::create('arsip_finalisasi_detail', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('arsip_finalisasi_id')->constrained('arsip_finalisasi')->restrictOnDelete();
            $table->foreignId('arsip_versi_id')->constrained('arsip_versi')->restrictOnDelete();
            $table->string('lokasi_zip', 512);
            $table->timestamps();
            $table->unique(['arsip_finalisasi_id', 'arsip_versi_id'], 'arsip_detail_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arsip_finalisasi_detail');
        Schema::dropIfExists('arsip_finalisasi');
    }
};
