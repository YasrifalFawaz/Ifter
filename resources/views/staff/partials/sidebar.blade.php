@include('layouts.nav-link', ['destination' => 'staff.dashboard', 'pattern' => 'staff.dashboard', 'icon' => 'home', 'label' => 'Beranda'])
@include('layouts.nav-link', ['destination' => 'staff.penugasan.index', 'pattern' => 'staff.penugasan.*', 'icon' => 'tasks', 'label' => 'Penugasan'])
