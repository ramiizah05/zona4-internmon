export const JAM_MASUK = '07:00'
export const TOLERANSI_MENIT = 15
export const MAKS_MENIT_PER_HARI = 12 * 60

export const pad = (n) => String(n).padStart(2, '0')

export function waktuServer(d = new Date()) {
  const s = d.toLocaleString('sv-SE', { timeZone: 'Asia/Jakarta' })
  return { tanggal: s.slice(0, 10), jam: s.slice(11, 16), iso: `${s.slice(0, 10)}T${s.slice(11, 19)}+07:00` }
}

export const hariIni = () => waktuServer().tanggal

const utc = (t) => new Date(`${t}T00:00:00Z`)

export function tambahHari(t, n) {
  const d = utc(t)
  d.setUTCDate(d.getUTCDate() + n)
  return d.toISOString().slice(0, 10)
}

export const selisihHari = (a, b) => Math.round((utc(b) - utc(a)) / 86400000)
export const hariKe = (t) => utc(t).getUTCDay()
export const seninDari = (t) => tambahHari(t, -((hariKe(t) + 6) % 7))
export const hariKerja = (t, libur) => hariKe(t) !== 0 && hariKe(t) !== 6 && !libur.has(t)

export function rentangTanggal(dari, sampai) {
  const hasil = []
  for (let t = dari; t <= sampai; t = tambahHari(t, 1)) hasil.push(t)
  return hasil
}

export const keMenit = (jam) => {
  const [h, m] = jam.split(':').map(Number)
  return h * 60 + m
}

export const totalMenit = (kegiatan) =>
  kegiatan.reduce((n, k) => (k.jam_mulai && k.jam_selesai ? n + Math.max(0, keMenit(k.jam_selesai) - keMenit(k.jam_mulai)) : n), 0)

export function cekKegiatan(kegiatan) {
  const e = {}
  kegiatan.forEach((k, i) => {
    if (!k.uraian?.trim()) e[`kegiatan.${i}.uraian`] = 'Uraian kegiatan wajib diisi.'
    if (!k.jam_mulai) e[`kegiatan.${i}.jam_mulai`] = 'Jam mulai wajib diisi.'
    if (!k.jam_selesai) e[`kegiatan.${i}.jam_selesai`] = 'Jam selesai wajib diisi.'
    if (!k.jam_mulai || !k.jam_selesai) return
    if (k.jam_selesai <= k.jam_mulai) {
      e[`kegiatan.${i}.jam_selesai`] = 'Jam selesai harus setelah jam mulai.'
      return
    }
    const bentrok = kegiatan.findIndex(
      (l, j) => j < i && l.jam_mulai && l.jam_selesai && k.jam_mulai < l.jam_selesai && l.jam_mulai < k.jam_selesai,
    )
    if (bentrok >= 0) e[`kegiatan.${i}.jam_mulai`] = `Jam tumpang tindih dengan kegiatan ${bentrok + 1}.`
  })
  if (totalMenit(kegiatan) > MAKS_MENIT_PER_HARI) e.kegiatan = 'Total jam kegiatan maksimal 12 jam per hari.'
  return e
}

export const statusCheckIn = (jam) => (keMenit(jam) <= keMenit(JAM_MASUK) + TOLERANSI_MENIT ? 'hadir' : 'terlambat')

/** Jarak dua koordinat (haversine) dalam meter; padanan Aturan::jarakMeter di backend. */
export function jarakMeter(a, b) {
  const rad = (d) => (d * Math.PI) / 180
  const h = Math.sin(rad(b.latitude - a.latitude) / 2) ** 2
    + Math.cos(rad(a.latitude)) * Math.cos(rad(b.latitude)) * Math.sin(rad(b.longitude - a.longitude) / 2) ** 2
  return 2 * 6371000 * Math.asin(Math.min(1, Math.sqrt(h)))
}

export const NILAI_MAKSIMAL = 90

/** Padanan Aturan::predikat di backend. */
export function predikat(nilai) {
  const n = Math.round(nilai)
  if (n >= 80) return { huruf: 'A', arti: 'Baik Sekali' }
  if (n >= 71) return { huruf: 'B', arti: 'Baik' }
  return n >= 60 ? { huruf: 'C', arti: 'Cukup' } : { huruf: 'D', arti: 'Kurang' }
}

const KELOMPOK = [['presentasi', 'Presentasi'], ['materi', 'Materi & inisiatif']]

/** Kriteria per kelompok formulir. Penilaian lama tidak punya kelompok, jadi tampil sebagai satu daftar. */
export function perKelompok(detail) {
  const isi = KELOMPOK.map(([id, nama]) => ({ id, nama, baris: detail.filter((d) => d.kelompok === id) })).filter((k) => k.baris.length)
  const lain = detail.filter((d) => !KELOMPOK.some(([id]) => id === d.kelompok))
  return lain.length ? [...isi, { id: 'lain', nama: null, baris: lain }] : isi
}

/** Nilai satu kelompok: rata-rata skor menurut bobot di dalam kelompok itu. */
export const nilaiKelompok = (baris) => {
  const bobot = baris.reduce((n, b) => n + b.bobot, 0)
  return bobot ? Math.round((baris.reduce((n, b) => n + Number(b.skor || 0) * b.bobot, 0) / bobot) * 100) / 100 : 0
}

export const nilaiAkhir = (baris) => Math.round(baris.reduce((n, b) => n + Number(b.skor || 0) * b.bobot, 0)) / 100

export function statusPeriode(p, hari = hariIni()) {
  if (hari < p.tanggal_mulai) return 'akan_datang'
  return hari > p.tanggal_selesai ? 'selesai' : 'berjalan'
}

const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']

export function fmtTanggal(t, denganHari = false) {
  if (!t) return '–'
  const [y, m, d] = t.slice(0, 10).split('-').map(Number)
  return `${denganHari ? `${HARI[hariKe(t.slice(0, 10))]}, ` : ''}${d} ${BULAN[m - 1]} ${y}`
}

export const fmtWaktu = (iso) => (iso ? `${fmtTanggal(iso)}, ${iso.slice(11, 16)}` : '–')
export const fmtBulan = (b) => `${BULAN[Number(b.slice(5, 7)) - 1]} ${b.slice(0, 4)}`
export const fmtJam = (menit) => `${Math.floor(menit / 60)} j ${pad(menit % 60)} m`
export const fmtAngka = (n) => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 })
export const fmtJarak = (m) => (m < 1000 ? `${Math.ceil(m)} m` : `${(m / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} km`)
