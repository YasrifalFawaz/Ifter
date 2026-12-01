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
        Schema::create('penugasan_kegiatan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penerima_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pemberi_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 50);
            $table->text('deskripsi');
            $table->string('bukti_url')->nullable();
            $table->text('feedback_kepsek')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penugasan_kegiatan');
    }
};
