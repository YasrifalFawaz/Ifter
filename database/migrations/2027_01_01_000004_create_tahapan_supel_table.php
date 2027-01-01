<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahapan_supel', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jadwal_supervisi_id')->constrained('jadwal_supervisi')->cascadeOnDelete();
            $table->string('jenis', 20);
            $table->date('tanggal_pelaksanaan')->nullable();
            $table->boolean('selesai')->default(false);
            $table->longText('detail');
            $table->timestamps();
            $table->unique(['jadwal_supervisi_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahapan_supel');
    }
};
