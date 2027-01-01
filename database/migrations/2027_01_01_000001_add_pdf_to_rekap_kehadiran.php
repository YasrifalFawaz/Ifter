<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekap_kehadiran', function (Blueprint $table): void {
            $table->string('file_pdf')->nullable();
            $table->decimal('persentase_kehadiran', 5, 2)->nullable();
            $table->unsignedTinyInteger('hari_kerja')->nullable();
            $table->json('kategori_absensi')->nullable();
            $table->unsignedInteger('terlambat_detik')->default(0);
            $table->unsignedInteger('pulang_cepat_detik')->default(0);
        });
        Schema::create('detail_kehadiran', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rekap_kehadiran_id')->constrained('rekap_kehadiran')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_datang')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->string('status');
            $table->string('kode_pagi')->nullable();
            $table->string('kode_pulang')->nullable();
            $table->unsignedInteger('terlambat_detik');
            $table->unsignedInteger('pulang_cepat_detik');
            $table->timestamps();
            $table->unique(['rekap_kehadiran_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_kehadiran');
        Schema::table('rekap_kehadiran', function (Blueprint $table): void {
            $table->dropColumn(['file_pdf', 'persentase_kehadiran', 'hari_kerja', 'kategori_absensi', 'terlambat_detik', 'pulang_cepat_detik']);
        });
    }
};
