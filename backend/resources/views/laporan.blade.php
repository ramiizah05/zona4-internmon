<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 12mm 12mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: {{ $jenis === 'kehadiran' ? '9pt' : '7.5pt' }}; color: #17212B; }
    h1 { font-size: 12pt; margin: 0 0 2pt; }
    h2 { font-size: 10pt; margin: 0 0 2pt; }
    p { margin: 0; font-size: 8pt; color: #5B6775; }
    table.data { width: 100%; border-collapse: collapse; margin-top: 10pt; }
    table.data th { background: #0B4F8A; color: #fff; text-align: left; padding: 4pt; }
    table.data td { border-bottom: 0.5pt solid #D5DBE3; padding: 4pt; vertical-align: top; }
    table.ttd { width: 100%; margin-top: 24pt; page-break-inside: avoid; font-size: 9pt; }
    table.ttd td { width: 50%; padding: 0 30pt; }
    .garis { margin-top: 56pt; border-top: 0.7pt solid #17212B; width: 180pt; padding-top: 3pt; }
</style>
</head>
<body>
    <h1>{{ $kop[0] }}</h1>
    <h2>{{ $kop[1] }}</h2>
    <p>{{ $kop[2] }}</p>
    <p>{{ $kop[3] }}</p>

    <table class="data">
        <thead>
            <tr>@foreach ($kolom as $k)<th>{{ $k }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @foreach ($baris as $b)
                <tr>@foreach ($b as $v)<td>{{ is_float($v) ? str_replace('.', ',', (string) $v) : ($v ?? '-') }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>

    @if ($jenis === 'nilai')
        <table class="ttd">
            <tr>
                <td>Pembimbing lapangan<div class="garis">Nama:</div></td>
                <td>Admin<div class="garis">Nama:</div></td>
            </tr>
        </table>
    @endif
</body>
</html>
