import { fmtBulan } from './aturan'

export const JENIS_LAPORAN = { peserta: 'Rekap peserta', kehadiran: 'Rekap kehadiran', nilai: 'Rekap nilai' }
const STATUS = { aktif: 'Aktif', selesai: 'Selesai', diarsipkan: 'Diarsipkan' }

// Kolom pratinjau. Berkas PDF/Excel dibuat server: backend/app/Services/Rekap.php.
export function susun(jenis, data) {
  if (jenis === 'kehadiran')
    return {
      kolom: ['Nama', 'NIM', 'Bulan', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Tanpa check-out'],
      baris: data.map((x) => [x.nama, x.nim, fmtBulan(x.bulan), x.hadir, x.terlambat, x.izin, x.sakit, x.alpa, x.belum_lengkap]),
    }
  if (jenis === 'nilai') {
    const judul = (d) => `${d.nama} (${d.bobot}%)`
    const kriteria = [...new Set(data.flatMap((x) => x.detail.map(judul)))]
    return {
      kolom: ['Nama', 'NIM', ...kriteria, 'Nilai akhir', 'Pembimbing'],
      baris: data.map((x) => [x.nama, x.nim, ...kriteria.map((k) => x.detail.find((d) => judul(d) === k)?.skor ?? null), x.nilai_akhir, x.pembimbing]),
    }
  }
  return {
    kolom: ['Nama', 'NIM', 'Universitas', 'Program studi', 'Lokasi penugasan', 'Pembimbing', 'Periode', 'Total jam', 'Kehadiran (%)', 'Nilai akhir', 'Status'],
    baris: data.map((x) => [
      x.nama, x.nim, x.universitas, x.prodi, x.unit_kerja ?? null, x.pembimbing ?? null, x.periode,
      Math.round((x.menit / 60) * 100) / 100, x.persen ?? null, x.nilai_akhir ?? null, STATUS[x.status],
    ]),
  }
}

export const namaBerkas = (jenis, dari, sampai, ekstensi) => `rekap-${jenis}_${dari}_${sampai}.${ekstensi}`
