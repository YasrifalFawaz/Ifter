<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_supervisi', function (Blueprint $table): void {
            $table->dateTime('tanggal_proses')->nullable();
            $table->dateTime('tanggal_penilaian')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_supervisi', function (Blueprint $table): void {
            $table->dropColumn(['tanggal_proses', 'tanggal_penilaian']);
        });
    }
};
