<form class="if-filters" method="GET" action="{{ $url }}">
    <label>Guru
        <select name="guru_id">
            <option value="">Semua guru</option>
            @foreach($teachers as $teacher)
                <option value="{{ $teacher->id }}" @selected($selectedGuruId === $teacher->id)>{{ $teacher->name }}</option>
            @endforeach
        </select>
    </label>
    @isset($selectedSemester)
        <label>Semester
            <select name="semester">
                <option value="">Semua semester</option>
                @foreach($semesters ?? ['Ganjil', 'Genap'] as $semester)
                    <option @selected($selectedSemester === $semester)>{{ $semester }}</option>
                @endforeach
            </select>
        </label>
    @endisset
    @isset($tahunAjaranList)
        <label>Tahun ajaran
            <select name="tahun_ajaran">
                <option value="">Semua tahun ajaran</option>
                @foreach($tahunAjaranList as $year)
                    <option @selected($selectedTahunAjaran === $year)>{{ $year }}</option>
                @endforeach
            </select>
        </label>
    @endisset
    <button class="if-btn if-soft" type="submit">Terapkan</button>
    @if($selectedGuruId || ($selectedSemester ?? '') !== '' || ($selectedTahunAjaran ?? '') !== '')
        <a class="if-btn if-ghost" href="{{ $url }}">Atur ulang</a>
    @endif
</form>
