<?php

namespace App\Support;

class SupelInstruments
{
    public const COUNTS = ['perencanaan' => 16, 'proses' => 48, 'penilaian' => 10];

    /**
     * Get the rating scale options for Perencanaan and Penilaian.
     *
     * @return array<int, string>
     */
    public static function kondisiDokumenOptions(): array
    {
        return [
            4 => 'Ada / sesuai / terisi dengan lengkap',
            3 => 'Ada / sesuai sebagian besar terisi',
            2 => 'Ada / sebagian kecil terisi',
            1 => 'Ada belum terisi',
            0 => 'Tidak ada',
        ];
    }

    /**
     * Get the rating scale options for Proses Pembelajaran.
     *
     * @return array<int, string>
     */
    public static function kondisiProsesOptions(): array
    {
        return [
            4 => 'Sesuai / dilakukan dan efektif',
            3 => 'Sebagian besar dilakukan dengan efektif',
            2 => 'Sebagian besar dilakukan namun belum efektif',
            1 => 'Sebagian kecil dilakukan dan tidak efektif',
            0 => 'Tidak dilakukan',
        ];
    }

    /**
     * Part 1: Instrumen Supervisi Perencanaan Pembelajaran (16 items, SM = 64).
     *
     * @return array<int, string>
     */
    public static function perencanaanItems(): array
    {
        return [
            1 => 'Kalender Pendidikan',
            2 => 'Capaian Pembelajaran',
            3 => 'Program Tahunan',
            4 => 'Analisis CP',
            5 => 'Alur Tujuan Pembelajaran (ATP)',
            6 => 'Program Semester',
            7 => 'RPP / Modul Ajar',
            8 => 'Modul Proyek (P5)',
            9 => 'Jurnal 7 Kebiasaan Anak Indonesia Hebat',
            10 => 'Jadwal Tatap Muka',
            11 => 'Agenda Harian',
            12 => 'Absensi Siswa',
            13 => 'Rekapitulasi Absen',
            14 => 'Buku Naik / Tinggal',
            15 => 'Program BK',
            16 => 'Buku Pembimbingan Siswa',
        ];
    }

    /**
     * Part 2: Instrumen Supervisi Observasi Proses Pembelajaran (48 items, SM = 192).
     *
     * @return array<int, array{section: string, subsection: string|null, items: array<int, string>}>
     */
    public static function prosesGroups(): array
    {
        return [
            [
                'section' => 'I. Kegiatan Pendahuluan',
                'subsection' => null,
                'items' => [
                    1 => 'Menyampaikan salam dan menyiapkan fisik dan psikis peserta didik dalam mengawali kegiatan pembelajaran',
                    2 => 'Guru menyampaikan dan mengingatkan keyakinan kelas yang telah disepakati bersama',
                    3 => 'Guru mengajukan pertanyaan sebagai asesmen formatif di awal pembelajaran untuk menilai kesiapan setiap individu peserta didik mempelajari materi yang telah dirancang',
                    4 => 'Memberikan apersepsi dengan cara menghubungkan materi pembelajaran dengan pengalaman peserta didik',
                    5 => 'Menyampaikan tujuan pembelajaran, dan kompetensi yang akan dicapai oleh peserta didik',
                    6 => 'Menyampaikan manfaat pembelajaran',
                    7 => 'Menyampaikan langkah-langkah kegiatan pembelajaran dan kompetensi yang akan dinilai yang mencerminkan tujuan pembelajaran',
                    8 => 'Guru mengelola kesadaran sosial dan emosional (KSE) siswa untuk fokus pada materi yang akan diajarkan',
                ],
            ],
            [
                'section' => 'II. Kegiatan Inti',
                'subsection' => 'A. Guru menguasai materi yang diajarkan',
                'items' => [
                    9 => 'Kemampuan menyesuaikan materi dengan tujuan pembelajaran',
                    10 => 'Kemampuan mengaitkan materi dengan pengetahuan lain yang diintegrasikan secara relevan dengan perkembangan Iptek, budaya positif dan kehidupan nyata sehari-hari',
                    11 => 'Menggunakan pertanyaan terbuka yang menstimulasi pemikiran yang mendalam',
                    12 => 'Memotivasi peserta didik untuk berpartisipasi aktif agar terbangun sikap pembelajar mandiri',
                    13 => 'Guru menyajikan materi secara sistematis (mudah ke sulit, dari konkrit ke abstrak)',
                ],
            ],
            [
                'section' => 'II. Kegiatan Inti',
                'subsection' => 'B. Guru menerapkan strategi pembelajaran yang mendidik',
                'items' => [
                    14 => 'Melaksanakan pembelajaran mengikuti kerangka Alur Tujuan Pembelajaran',
                    15 => 'Guru melaksanakan pembelajaran sesuai dengan kompetensi yang akan dicapai (menggunakan kelompok berbeda)',
                    16 => 'Guru melaksanakan pembelajaran yang menumbuhkan partisipasi aktif murid dalam mengajukan pertanyaan',
                    17 => 'Guru melaksanakan pembelajaran yang menumbuhkan partisipasi aktif murid dalam mengemukakan pendapat (mendorong dan menumbuhkan KSE siswa)',
                    18 => 'Menguasai pengelolaan kelas dengan baik',
                    19 => 'Melaksanakan asesmen formatif dalam Proses Pembelajaran',
                    20 => 'Melaksanakan umpan balik pelaksanaan proses pembelajaran',
                    21 => 'Pembelajaran yang dilaksanakan menumbuhkan kemampuan berliterasi dan numerasi',
                    22 => 'Guru melaksanakan pembelajaran yang memungkinkan tumbuhnya kebiasaan dan sikap positif (nurturant effect) (Menumbuhkan KSE Siswa)',
                    23 => 'Melaksanakan pembelajaran sesuai dengan alokasi waktu yang direncanakan',
                ],
            ],
            [
                'section' => 'II. Kegiatan Inti',
                'subsection' => 'C. Guru memanfaatkan sumber belajar / media dalam pembelajaran',
                'items' => [
                    24 => 'Menunjukkan keterampilan dalam menggunakan sumber dan media pembelajaran sehingga menghasilkan pesan yang menarik dan bermakna',
                    25 => 'Melibatkan peserta didik dalam pemanfaatan media dan sumber pembelajaran',
                ],
            ],
            [
                'section' => 'II. Kegiatan Inti',
                'subsection' => 'D. Implementasi Keterampilan Pembelajaran Abad 21',
                'items' => [
                    26 => 'Pembelajaran yang dilaksanakan bersifat interaktif sehingga memiliki kemampuan komunikatif dan kerjasama yang baik (communication)',
                    27 => 'Pembelajaran yang dilaksanakan menantang sehingga memunculkan kemampuan berpikir kritis dan penyelesaian masalah (critical thinking and problem solving)',
                    28 => 'Pembelajaran mendorong peserta didik untuk membiasakan bekerja sama secara berpasangan atau kelompok (collaboration)',
                    29 => 'Pendidik memberikan ruang yang cukup bagi prakarsa, kreativitas, kemandirian sesuai bakat, minat, dan perkembangan fisik, serta psikologis peserta didik (creativity and innovation)',
                    30 => 'Guru menciptakan suasana kelas yang kondusif untuk proses belajar mengajar (sesuai dengan kesepakatan kelas dan KSE)',
                    31 => 'Guru menerapkan prinsip disiplin positif (reinforcement atau pembentukan perilaku adaptif) dalam menegakkan aturan kelas yang telah disepakati bersama',
                ],
            ],
            [
                'section' => 'II. Kegiatan Inti',
                'subsection' => 'E. Guru memicu dan/atau memelihara keterlibatan peserta didik dalam pembelajaran',
                'items' => [
                    32 => 'Melaksanakan pembelajaran yang berpusat pada siswa',
                    33 => 'Guru memberikan perhatian dan bantuan ekstra kepada peserta didik sesuai dengan kebutuhan belajarnya',
                    34 => 'Guru senantiasa memberikan umpan balik langsung yang mendorong kemampuan peserta didik untuk terus belajar dan meningkatkan kemampuannya',
                    35 => 'Guru memberikan respon positif terhadap partisipasi peserta didik',
                    36 => 'Guru melaksanakan praktik adaptasi pengajaran sebagai respon atas umpan balik dan respon murid terhadap kebutuhan belajarnya (Diferensiasi Konten)',
                    37 => 'Guru memberi penjelasan dalam kelompok yang berbeda dengan proses diferensiasi yang terstruktur tentang materi pelajaran serta contoh penerapannya (Diferensiasi Proses)',
                    38 => 'Guru melaksanakan Penilaian Produk melalui Projek/Hasil Produk siswa yang berbeda dalam mencapai kompetensi pembelajaran yang sama (Diferensiasi Produk)',
                    39 => 'Menumbuhkan keceriaan dan antusiasme peserta didik dalam pembelajaran',
                ],
            ],
            [
                'section' => 'II. Kegiatan Inti',
                'subsection' => 'F. Guru menggunakan bahasa yang benar dan tepat dalam pembelajaran',
                'items' => [
                    40 => 'Menggunakan bahasa Indonesia yang baik, benar, dan kontekstual',
                    41 => 'Menggunakan pilihan kata yang mudah dipahami oleh peserta didik',
                    42 => 'Menyampaikan pesan dan gaya yang sesuai',
                ],
            ],
            [
                'section' => 'III. Kegiatan Penutup',
                'subsection' => 'Guru mengakhiri pembelajaran dengan efektif',
                'items' => [
                    43 => 'Membuat rangkuman dan/atau kesimpulan dengan melibatkan peserta didik',
                    44 => 'Melakukan refleksi pembelajaran (kebermaknaan pembelajaran) untuk memahami kekuatan diri dan area yang perlu dikembangkan',
                    45 => 'Melaksanakan Asesmen sumatif / penilaian pembelajaran di akhir pembelajaran berdasarkan tujuan pembelajaran (bila pembelajaran di akhir pertemuan)',
                    46 => 'Melaksanakan tindak lanjut dengan memberikan arahan kegiatan lanjutan atau tugas',
                    47 => 'Menyampaikan rencana pembelajaran berikutnya',
                    48 => 'Menutup Pembelajaran',
                ],
            ],
        ];
    }

    /**
     * Part 3: Instrumen Supervisi Penilaian Hasil Belajar Peserta Didik (10 items, SM = 40).
     *
     * @return array<int, string>
     */
    public static function penilaianItems(): array
    {
        return [
            1 => 'Daftar Nilai',
            2 => 'Asesmen Awal Non Kognitif',
            3 => 'Asesmen Awal Kognitif',
            4 => 'Hasil pemetaan siswa',
            5 => 'Instrumen Asesmen Formatif (lembar observasi, PD, PAT, game, kuis, penugasan)',
            6 => 'Asesmen Sumatif Akhir TP berupa tes',
            7 => 'Asesmen Sumatif Akhir TP berupa non tes',
            8 => 'Soal SAS / SAT (Tes / Non tes)',
            9 => 'Instrumen Asesmen SAS / SAT (1. Analisis SAS, 2. Rubrik / Lembar Observasi, 3. Rekap nilai SAS/SAT)',
            10 => 'Remedial / Pengayaan',
        ];
    }

    /**
     * Calculate Skor Perolehan (SP) and Nilai Akhir = (SP / SM) * 100.
     *
     * @param  array<int|string, int|string>  $scores
     * @return array{sp: int, sm: int, nilai: float}
     */
    public static function calculateScore(array $scores, int $itemCount): array
    {
        $sm = $itemCount * 4;
        $sp = 0;

        for ($i = 1; $i <= $itemCount; $i++) {
            $val = (int) ($scores[$i] ?? $scores[(string) $i] ?? 0);
            $sp += max(0, min(4, $val));
        }

        $nilai = $sm > 0 ? round(($sp / $sm) * 100, 2) : 0.0;

        return [
            'sp' => $sp,
            'sm' => $sm,
            'nilai' => $nilai,
        ];
    }

    /**
     * Determine predicate letter and label based on the Excel threshold.
     *
     * @return array{grade: string, label: string}
     */
    public static function predicate(float $score): array
    {
        if ($score >= 86) {
            return ['grade' => 'A', 'label' => 'Sangat Baik'];
        }

        if ($score >= 70) {
            return ['grade' => 'B', 'label' => 'Baik'];
        }

        if ($score >= 55) {
            return ['grade' => 'C', 'label' => 'Cukup'];
        }

        return ['grade' => 'D', 'label' => 'Kurang'];
    }
}
