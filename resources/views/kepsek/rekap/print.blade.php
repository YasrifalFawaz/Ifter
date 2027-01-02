<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; font-src data:">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        @font-face {
            font-family: Inter;
            src: url(data:font/woff2;base64,{{ base64_encode(file_get_contents(resource_path('css/fonts/inter.woff2'))) }}) format('woff2');
            font-weight: 100 900;
        }
        @font-face {
            font-family: Jakarta;
            src: url(data:font/woff2;base64,{{ base64_encode(file_get_contents(resource_path('css/fonts/plus-jakarta-sans.woff2'))) }}) format('woff2');
            font-weight: 200 800;
        }
        body { margin: 0; font: 10.5pt/1.45 Inter, sans-serif; color: #172536; print-color-adjust: exact; overflow-wrap: anywhere; }
        header { padding-bottom: 3mm; border-bottom: 2pt solid #102a43; margin-bottom: 4mm; break-after: avoid; }
        h1, h2, h3 { color: #102a43; font: 700 13pt/1.35 Jakarta, sans-serif; margin: 4mm 0 2mm; break-after: avoid; }
        h1 { font-size: 18pt; margin-top: 0; }
        p { margin: 1.5mm 0; orphans: 3; widows: 3; }
        table { border-collapse: collapse; width: 100%; font-size: 10pt; margin: 4mm 0; font-variant-numeric: tabular-nums; }
        thead { display: table-header-group; }
        tr, footer, dl > div, .if-grades { break-inside: avoid; }
        th, td { border: 1px solid #9eafbe; padding: 2mm; text-align: left; vertical-align: top; }
        th { background: #e5edf4; color: #102a43; }
        td { white-space: pre-line; max-width: 75mm; }
        tbody tr:nth-child(even) { background: #f6f8fa; }
        .instrument td:nth-child(2) { width: 52%; }
        .instrument td:last-child { width: 30%; }
        .instrument td:nth-child(3) { text-align: center; }
        dl > div { display: grid; grid-template-columns: 55mm 1fr; border-bottom: 1px solid #ced8e0; padding: 2mm; }
        dt { font-weight: 600; }
        dd { margin: 0; white-space: pre-line; }
        .if-grades { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4mm; }
        .if-grades > div { padding: 3mm; background: #eff4fa; }
        .if-grades strong { font-size: 14pt; }
        article { margin-bottom: 4mm; }
        footer { margin: 6mm 0 0 auto; width: 72mm; }
    </style>
</head>
<body>
    <header>
        <h1>{{ $title }}</h1>
        <p>{{ $description }}</p>
    </header>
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
