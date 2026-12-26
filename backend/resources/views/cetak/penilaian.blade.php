@php
    use App\Services\Cetak;
    use App\Support\Aturan;
    $huruf = fn (?float $v) => $v === null ? ['', ''] : Aturan::predikat($v);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Formulir penilaian {{ $p['nama'] }}</title>
<style>
    @page { margin: 6mm 24mm 6mm 34mm; }
    body { font-family: Helvetica, sans-serif; font-size: 8.5pt; color: #000; }
    .logo { text-align: right; padding-right: 4mm; }
    .logo img { width: 40mm; }
    .judul { text-align: center; font-size: 11pt; font-weight: bold; line-height: 1.15; margin-top: 1mm; }
    .sub { font-size: 11pt; font-weight: bold; margin: 3mm 0 1mm; }
    .draf { float: right; font-size: 8.5pt; font-weight: normal; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    td { border: 0.6pt solid #000; padding: 0 1.8mm; height: 7mm; vertical-align: middle; }
    .t { text-align: center; }
    .b { font-weight: bold; }
    .atas { vertical-align: top; padding-top: 1mm; }
    .lebar td { height: 0; padding: 0; border: 0; font-size: 0; line-height: 0; }
    .kepala td { height: 11.5mm; }
    .total td { background: #D0D0D0; font-weight: bold; height: 8mm; }
    .isi { font-weight: normal; }
    .legenda { border: 0; }
    .legenda td { border: 0; height: auto; padding: 0; vertical-align: top; font-weight: bold; line-height: 1.2; }
</style>
</head>
<body>
    <div class="logo"><img src="{{ $logo }}" alt=""></div>
    <div class="judul">FORMULIR PENILAIAN PELAKSANAAN PRAKTEK KERJA LAPANGAN / TUGAS AKHIR<br>PT PERTAMINA HULU ROKAN ZONA 4</div>
    <div class="sub">@if (! $final)<span class="draf">Draf, belum difinalisasi</span>@endif LEMBAR PENILAIAN</div>

    <table>
        {{-- Lebar kolom ditentukan baris pertama. --}}
        <tr class="lebar"><td style="width: 47%"></td><td style="width: 8%"></td><td style="width: 11.5%"></td><td style="width: 11%"></td><td style="width: 22.5%"></td></tr>
        <tr class="kepala">
            <td colspan="2" class="b">NAMA PESERTA: <span class="isi">{{ $p['nama'] }}</span></td>
            <td colspan="3" rowspan="2" class="b atas">JUDUL : <span class="isi">{{ $n['judul'] }}</span></td>
        </tr>
        <tr class="kepala">
            <td colspan="2" class="b">NAMA PERGURUAN TINGGI / SEKOLAH : <span class="isi">{{ $p['universitas'] }}</span></td>
        </tr>
        <tr>
            <td class="t b">UNSUR PENILAIAN</td><td class="t b">BOBOT</td><td class="t b">NILAI*</td><td class="t b">KONVERSI**</td><td class="t b">KETERANGAN</td>
        </tr>
        @foreach ($bagian as $i => $b)
            @if ($b['judul'])
                <tr><td class="b">{{ chr(65 + $i) }}. &nbsp;{{ $b['judul'] }}</td><td></td><td></td><td></td><td></td></tr>
            @endif
            @foreach ($b['detail'] as $d)
                @php
                    $bobot = $b['judul'] ? $d['bobot'] / 5 : $d['bobot'];
                    [$h, $ket] = $huruf($d['skor']);
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}. &nbsp;{{ mb_strtoupper($d['nama']) }}</td>
                    <td class="t">{{ Cetak::angka($bobot) }}{{ $b['judul'] ? '' : '%' }}</td>
                    <td class="t">
                        @if ($b['judul'])
                            {{ Cetak::angka($d['skor']) }} x {{ Cetak::angka($bobot) }} = {{ $d['skor'] === null ? '' : Cetak::angka($d['skor'] * $bobot) }}
                        @else
                            {{ Cetak::angka($d['skor']) }}
                        @endif
                    </td>
                    <td class="t">{{ $h }}</td>
                    <td class="t">{{ $ket }}</td>
                </tr>
            @endforeach
            @if ($b['judul'])
                @php([$h, $ket] = $huruf($b['nilai']))
                <tr>
                    <td colspan="2" class="t b">NILAI {{ $b['judul'] }} = SUB TOTAL {{ $b['judul'] }} / 10</td>
                    <td class="t b">{{ Cetak::angka($b['nilai']) }}</td><td class="t b">{{ $h }}</td><td class="t">{{ $ket }}</td>
                </tr>
            @endif
        @endforeach
        @php([$h, $ket] = $huruf($total))
        <tr class="total">
            <td colspan="2" class="t">{{ $bagian[0]['judul'] ? '**NILAI TOTAL = NILAI PRESENTASI + NILAI MATERI & INISIATIF / 2' : '**NILAI TOTAL = JUMLAH (NILAI x BOBOT)' }}</td>
            <td class="t">{{ Cetak::angka($total) }}</td><td class="t">{{ $h }}</td><td class="t">{{ $ket }}</td>
        </tr>
        <tr>
            <td colspan="3" rowspan="2" class="atas b" style="height: 26mm">
                CATATAN : <span class="isi">{{ $n['catatan'] }}</span>
                <table class="legenda">
                    <tr>
                        <td style="width: 45%">*) SKALA NILAI ANTARA 0 – {{ config('internmon.nilai_maksimal') }}</td>
                        <td>**) KONVERSI<br>A : 80 – 90 = Baik Sekali<br>B : 71 – 79 = Baik<br>C : 60 – 70 = Cukup<br>D : &lt; 60 = Kurang</td>
                    </tr>
                </table>
            </td>
            <td colspan="2" class="atas b" style="height: 20mm">PENILAI,<div class="isi" style="margin-top: 14mm">{{ $penilai }}</div></td>
        </tr>
        <tr><td colspan="2" class="b" style="height: 6mm">Tanggal : <span class="isi">{{ $tanggal }}</span></td></tr>
    </table>
</body>
</html>
