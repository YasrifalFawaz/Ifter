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
        Schema::table('penilaian_guru', function (Blueprint $table): void {
            $table->string('mapel', 100)->nullable()->after('jadwal_supervisi_id');
            $table->decimal('nilai_perencanaan', 5, 2)->default(0)->after('mapel');
            $table->decimal('nilai_proses', 5, 2)->default(0)->after('nilai_perencanaan');
            $table->decimal('nilai_penilaian', 5, 2)->default(0)->after('nilai_proses');
            $table->unsignedSmallInteger('skor_perencanaan')->default(0)->after('nilai_penilaian');
            $table->unsignedSmallInteger('skor_proses')->default(0)->after('skor_perencanaan');
            $table->unsignedSmallInteger('skor_penilaian')->default(0)->after('skor_proses');
            $table->json('detail_perencanaan')->nullable()->after('catatan_kepsek');
            $table->json('detail_proses')->nullable()->after('detail_perencanaan');
            $table->json('detail_penilaian')->nullable()->after('detail_proses');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penilaian_guru', function (Blueprint $table): void {
            $table->dropColumn([
                'mapel',
                'nilai_perencanaan',
                'nilai_proses',
                'nilai_penilaian',
                'skor_perencanaan',
                'skor_proses',
                'skor_penilaian',
                'detail_perencanaan',
                'detail_proses',
                'detail_penilaian',
            ]);
        });
    }
};
