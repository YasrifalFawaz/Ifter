@extends('layouts.app')
@section('title','Arsip Sekolah')
@section('content')
<div class="if-panel if-archive">
    @if($errors->any())<p role="alert" class="if-error">{{ $errors->first() }}</p>@endif
    <div class="if-pad">
        <div>
            <h2>Arsip per tahun ajaran</h2>
            <p>Arsip aktif mengikuti data terbaru. Finalisasi menyimpan salinan tetap untuk audit.</p>
        </div>
    </div>
    <div>
        <table class="if-table if-years">
            <caption class="sr-only">Arsip per tahun ajaran dan semester</caption>
            <thead>
                <tr>
                    @foreach(['Tahun ajaran','Semester','Jumlah dokumen','Status','Aksi'] as $label)
                        <th scope="col">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            @forelse($years as $year=>$cards)
                <tbody>
                    @foreach($cards as $term=>$card)
                        <tr>
                            @if($loop->first)
                                <th rowspan="{{ count($cards) }}" scope="rowgroup">
                                    <div>{{ $year }}</div>
                                    @if(collect($cards)->sum('count'))
                                        <a class="if-btn if-secondary" href="{{ route('kepsek.arsip.zip',['tahun_ajaran'=>$year,'semester'=>'semua']) }}">@include('layouts.icon', ['icon' => 'download']) Unduh ZIP tahun ajaran</a>
                                    @endif
                                </th>
                            @endif
                            <th scope="row">{{ $term }}</th>
                            <td data-label="Jumlah">{{ $card['available']?$card['count'].' dokumen':'Belum ada dokumen' }}</td>
                            <td data-label="Status">
                                @if($card['available'])
                                    <div class="if-actions">
                                        <span class="if-state {{ $card['final'] ? 'is-done' : '' }}">{{ $card['final']?'Final · V'.$card['final']->versi:'Aktif' }}</span>
                                        @if($card['final'])
                                            @if($comparisons[$card['final']->id] === true)
                                                <a class="if-btn if-ghost" href="{{ route('kepsek.arsip.prepare',['tahun_ajaran'=>$year,'semester'=>$term]) }}">Ada perubahan @include('layouts.icon', ['icon' => 'right'])</a>
                                            @elseif($comparisons[$card['final']->id] === null)
                                                <span>Perubahan belum dapat diperiksa</span>
                                            @endif
                                        @endif
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($card['available'])
                                    <a class="if-btn if-soft" href="{{ route('kepsek.arsip.semester',['tahun_ajaran'=>$year,'semester'=>$term]) }}">Buka semester @include('layouts.icon', ['icon' => 'right'])</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @empty
                <tbody><tr><td colspan="5">Belum ada data sekolah. Semester akan muncul saat dokumen tersedia.</td></tr></tbody>
            @endforelse
        </table>
    </div>
</div>
@endsection
