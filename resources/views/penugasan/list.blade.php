@include('layouts.feedback')
<section class="if-panel">
    <div class="if-row if-pad">
        <h2>Daftar penugasan</h2>
        <span>{{ $assignments->count() }} tugas</span>
    </div>
    @forelse($assignments as $assignment)
        @include('penugasan.assignment')
    @empty
        <p class="if-entry">Belum ada penugasan dari kepala sekolah.</p>
    @endforelse
</section>
