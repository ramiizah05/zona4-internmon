<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Daftar hadir {{ $p['nama'] }}</title>
<style>
    @page { margin: 12mm 16mm; }
    body { font-family: Helvetica, sans-serif; font-size: 9pt; color: #000; }
    .logo { text-align: right; }
    .logo img { width: 40mm; }
    .judul { text-align: center; font-size: 12pt; font-weight: bold; line-height: 1.25; margin: 1mm 0 5mm; }
    table { width: 100%; border-collapse: collapse; }
    .data td { padding: 0.7mm 0; vertical-align: top; }
    .data td:first-child { width: 42mm; }
    .hadir { margin-top: 4mm; }
    .hadir th, .hadir td { border: 0.6pt solid #000; padding: 1.1mm 2mm; text-align: center; }
    .hadir th { background: #E4E4E4; }
    .hadir .kiri { text-align: left; }
    .rekap { margin-top: 4mm; }
    .ttd { margin-top: 9mm; page-break-inside: avoid; }
    .ttd td { width: 50%; text-align: center; }
    .ruang { height: 20mm; }
</style>
</head>
<body>
    <div class="logo"><img src="{{ $logo }}" alt=""></div>
    <div class="judul">DAFTAR HADIR PRAKTEK KERJA LAPANGAN / TUGAS AKHIR<br>PT PERTAMINA HULU ROKAN ZONA 4</div>

    <table class="data">
        <tr><td>Nama</td><td>: {{ $p['nama'] }}</td></tr>
        <tr><td>NIM</td><td>: {{ $p['nim'] }}</td></tr>
        <tr><td>Perguruan tinggi</td><td>: {{ $p['universitas'] }}, {{ $p['prodi'] }}</td></tr>
        <tr><td>Lokasi penugasan</td><td>: {{ $p['unit_kerja'] }}</td></tr>
        <tr><td>Pembimbing</td><td>: {{ $p['pembimbing'] }}</td></tr>
        <tr><td>Masa magang</td><td>: {{ $masa }}</td></tr>
        <tr><td>Presensi tanggal</td><td>: {{ $rentang }}</td></tr>
    </table>

    <table class="hadir">
        <thead>
            <tr><th style="width: 9mm">No</th><th>Hari, tanggal</th><th style="width: 24mm">Check-in</th><th style="width: 24mm">Check-out</th><th style="width: 38mm">Keterangan</th></tr>
        </thead>
        <tbody>
            @forelse ($baris as $b)
                <tr><td>{{ $loop->iteration }}</td><td class="kiri">{{ $b[0] }}</td><td>{{ $b[1] }}</td><td>{{ $b[2] }}</td><td>{{ $b[3] }}</td></tr>
            @empty
                <tr><td colspan="5">Belum ada presensi pada rentang ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="rekap">
        Hadir {{ $rekap['hadir'] }} &nbsp;|&nbsp; Terlambat {{ $rekap['terlambat'] }} &nbsp;|&nbsp; Izin {{ $rekap['izin'] }} &nbsp;|&nbsp; Sakit {{ $rekap['sakit'] }}
        &nbsp;|&nbsp; Alpa {{ $rekap['alpa'] }} &nbsp;|&nbsp; Tanpa check-out {{ $rekap['belum_lengkap'] }}
        @if ($rekap['persen'] !== null) &nbsp;|&nbsp; Kehadiran {{ \App\Services\Cetak::angka($rekap['persen']) }}% @endif
    </p>

    <table class="ttd">
        <tr><td>Peserta,</td><td>Pembimbing,</td></tr>
        <tr><td class="ruang"></td><td></td></tr>
        <tr><td>{{ $p['nama'] }}</td><td>{{ $p['penilai'] ?? $p['pembimbing'] }}</td></tr>
    </table>
    <p style="margin-top: 6mm; font-size: 7.5pt">Dicetak {{ $dicetak }} dari Zona4 Internmon</p>
</body>
</html>
