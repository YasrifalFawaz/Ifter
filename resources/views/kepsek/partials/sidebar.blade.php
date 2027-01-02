@include('layouts.nav-link', ['destination' => 'kepsek.dashboard', 'pattern' => 'kepsek.dashboard', 'icon' => 'home', 'label' => 'Beranda'])
@include('layouts.nav-link', ['destination' => 'kepsek.presensi.index', 'pattern' => 'kepsek.presensi.*', 'icon' => 'calendar', 'label' => 'Presensi Saya'])
@include('layouts.nav-link', ['destination' => 'pegawai.index', 'pattern' => 'pegawai.*', 'icon' => 'users', 'label' => 'Data Pegawai'])
<p>Program dan jadwal</p>
@include('layouts.nav-link', ['destination' => 'jadwal-supervisi.index', 'pattern' => 'jadwal-supervisi.*', 'icon' => 'calendar', 'label' => 'Jadwal Supervisi'])
@include('layouts.nav-link', ['destination' => 'penugasan.index', 'pattern' => 'penugasan.*', 'icon' => 'tasks', 'label' => 'Penugasan'])
<p>Supervisi dan audit</p>
@include('layouts.nav-link', ['destination' => 'kepsek.pelaksanaan-supel.index', 'pattern' => 'kepsek.pelaksanaan-supel.*', 'icon' => 'tasks', 'label' => 'Pelaksanaan Supel'])
@include('layouts.nav-link', ['destination' => 'kepsek.dokumen-guru.index', 'pattern' => 'kepsek.dokumen-guru.*', 'icon' => 'folder', 'label' => 'Dokumen Guru'])
@include('layouts.nav-link', ['destination' => 'kepsek.anekdot.index', 'pattern' => 'kepsek.anekdot.*', 'icon' => 'note', 'label' => 'Catatan Anekdot'])
@include('layouts.nav-link', ['destination' => 'kepsek.rekap.index', 'pattern' => 'kepsek.rekap.*', 'icon' => 'report', 'label' => 'Rekap & Laporan'])
@include('layouts.nav-link', ['destination' => 'kepsek.arsip.index', 'pattern' => 'kepsek.arsip.*', 'icon' => 'archive', 'label' => 'Arsip'])
