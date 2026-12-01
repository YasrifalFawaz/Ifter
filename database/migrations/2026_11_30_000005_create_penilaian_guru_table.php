<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('penilaian_guru', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('jadwal_supervisi_id')->constrained('jadwal_supervisi')->cascadeOnDelete();
            $table->decimal('nilai_bahan_ajar', 5, 2)->default(0);
            $table->decimal('nilai_kbm', 5, 2)->default(0);
            $table->decimal('nilai_kehadiran', 5, 2)->default(0);
            $table->decimal('nilai_tambahan', 5, 2)->default(0);
            $table->text('catatan_kepsek')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penilaian_guru');
    }
};
