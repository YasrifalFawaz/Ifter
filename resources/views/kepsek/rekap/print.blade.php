<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm }
        body { font: 11pt Arial,sans-serif; color:#162f4a; print-color-adjust:exact }
        h1 { font-size:18pt; margin-bottom:6px }
        p { margin:6px 0; overflow-wrap:anywhere }
        table { border-collapse:collapse; width:100%; font-size:10pt; margin:18px 0 }
        tr,footer { break-inside:avoid }
        th,td { border:1px solid #cbd5e1; padding:7px; text-align:center }
        th { background:#eaf0f6 }
        td:first-child,th:first-child { text-align:left; max-width:65mm; overflow-wrap:anywhere }
        footer { margin:20px 0 0 auto; width:70mm }
        td { overflow-wrap:anywhere; white-space:pre-line }
        h2,h3 { break-after:avoid; font-size:13pt }
        dd { margin:3px 0 10px; overflow-wrap:anywhere; white-space:pre-line }
        dt { font-weight:bold }
        .instrument td:nth-child(2) { text-align:left; width:55% }
        .instrument td:last-child { text-align:left; width:28% }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>{{ $description }}</p>
    @if($individual ?? false)
        @include('kepsek.rekap.isi-detail',['printing'=>true])
    @else
    <p>{{ $summary }}</p>
    <table>
        <thead><tr>
            @foreach($headers as $label)<th>{{ $label }}</th>@endforeach
        </tr></thead>
        <tbody>
            @foreach($rows as $row)
                <tr>@foreach($row['cells'] as $value)<td>{{ $value }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
    <p>{{ $rows->count() }} baris ditampilkan. {{ $note ?? ($semester ? 'Rata-rata dihitung jika enam persentase tersedia.' : 'DL = dinas luar.') }}</p>
    @endif
    <footer>Bandung, {{ $printed }}<br>{{ ($personal ?? false) ? 'Guru' : 'Kepala Sekolah' }}<br><br><br><br><strong>{{ $principal }}</strong></footer>
</body>
</html>
