import { describe, expect, it } from 'vitest'
import { cekKegiatan, fmtJarak, jarakMeter, nilaiAkhir, nilaiKelompok, perKelompok, predikat, rentangTanggal, seninDari, statusCheckIn, statusPeriode, totalMenit } from '../src/lib/aturan'

const k = (jam_mulai, jam_selesai, uraian = 'Kerja') => ({ uraian, jam_mulai, jam_selesai })

describe('jam kegiatan', () => {
  it('menjumlahkan jam', () => expect(totalMenit([k('07:30', '11:30'), k('13:00', '16:15')])).toBe(435))
  it('menolak jam tumpang tindih', () => expect(cekKegiatan([k('08:00', '10:00'), k('09:00', '11:00')])).toHaveProperty(['kegiatan.1.jam_mulai']))
  it('membolehkan jam bersambung', () => expect(cekKegiatan([k('08:00', '10:00'), k('10:00', '11:00')])).toEqual({}))
  it('menolak jam selesai sebelum mulai', () => expect(cekKegiatan([k('10:00', '09:00')])).toHaveProperty(['kegiatan.0.jam_selesai']))
  it('membatasi 12 jam per hari', () => {
    expect(cekKegiatan([k('06:00', '18:00')])).toEqual({})
    expect(cekKegiatan([k('06:00', '18:01')])).toHaveProperty('kegiatan')
  })
})

describe('kehadiran, nilai, tanggal', () => {
  it('terlambat setelah toleransi 15 menit', () => {
    expect(statusCheckIn('07:15')).toBe('hadir')
    expect(statusCheckIn('07:16')).toBe('terlambat')
  })
  it('menghitung jarak dua titik', () => {
    const jarak = jarakMeter({ latitude: -3.4399872, longitude: 104.2294182 }, { latitude: -3.4398376, longitude: 104.2282569 })
    expect(Math.round(jarak)).toBe(130)
    expect([fmtJarak(jarak), fmtJarak(1540)]).toEqual(['130 m', '1,5 km'])
  })
  it('nilai akhir = jumlah(skor x bobot) / 100, dua desimal', () => {
    expect(nilaiAkhir([{ skor: 85, bobot: 30 }, { skor: 90, bobot: 20 }, { skor: 80, bobot: 20 }, { skor: 75, bobot: 15 }, { skor: 88, bobot: 15 }])).toBe(83.95)
    expect(nilaiAkhir([{ skor: 100, bobot: 100 }])).toBe(100)
  })
  it('nilai akhir formulir = rata-rata nilai dua kelompok', () => {
    const p = [[86, 5], [88, 5], [82, 10], [85, 5], [84, 25]].map(([skor, bobot]) => ({ skor, bobot, kelompok: 'presentasi' }))
    const m = [[87, 20], [85, 30]].map(([skor, bobot]) => ({ skor, bobot, kelompok: 'materi' }))
    expect([nilaiKelompok(p), nilaiKelompok(m), nilaiAkhir([...p, ...m])]).toEqual([84.3, 85.8, 85.05])
    expect(perKelompok([...m, ...p]).map((k) => [k.id, k.baris.length])).toEqual([['presentasi', 5], ['materi', 2]])
    expect(perKelompok([{ skor: 80, bobot: 100, kelompok: null }])).toMatchObject([{ nama: null }])
  })
  it('predikat mengikuti formulir', () => expect([90, 80, 79, 71, 70, 60, 59].map((n) => predikat(n).huruf).join('')).toBe('AABBCCD'))
  it('status periode mengikuti tanggal', () => {
    const p = { tanggal_mulai: '2026-01-10', tanggal_selesai: '2026-02-10' }
    expect([statusPeriode(p, '2026-01-09'), statusPeriode(p, '2026-02-10'), statusPeriode(p, '2026-02-11')]).toEqual(['akan_datang', 'berjalan', 'selesai'])
  })
  it('menghitung tanggal lintas bulan dan tahun', () => {
    expect(rentangTanggal('2026-12-30', '2027-01-02')).toHaveLength(4)
    expect(seninDari('2027-01-03')).toBe('2026-12-28')
  })
})
