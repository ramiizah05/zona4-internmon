import { CalendarRange, FileArchive } from 'lucide-react'
import { useState } from 'react'
import { api, query, useData } from '../lib/api'
import { fmtBulan, fmtTanggal, fmtWaktu, hariIni } from '../lib/aturan'
import { Alert, Button, EmptyState, FormField, GagalMuat, Modal, Pilih, Rangka, simpanUnduhan, Timeline, TombolCetak, useKirim, useToast } from './ui'

/** Masa magang hanya bisa diubah admin dan pembimbing. */
export function UbahMasa({ p, selesai }) {
  const [buka, setBuka] = useState(false)
  return (
    <>
      <Button kecil jenis="secondary" ikon={CalendarRange} onClick={() => setBuka(true)}>Ubah masa magang</Button>
      {buka && <ModalMasa p={p} tutup={() => setBuka(false)} selesai={selesai} />}
    </>
  )
}

function ModalMasa({ p, tutup, selesai }) {
  const [f, setF] = useState({ mulai: p.penempatan.mulai, selesai: p.penempatan.selesai })
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  const isi = (k) => ({ type: 'date', wajib: true, value: f[k], onChange: (e) => setF({ ...f, [k]: e.target.value }), error: errors[k] })
  return (
    <Modal judul="Ubah masa magang" tutup={tutup} lebar="max-w-md">
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          if ((await kirim(() => api.put(`/peserta/${p.id}/masa`, f))).ok) {
            toast('Masa magang disimpan.')
            selesai()
            tutup()
          }
        }}
      >
        {pesan && !errors.mulai && !errors.selesai && <Alert nada="error">{pesan}</Alert>}
        <div className="grid grid-cols-2 gap-4">
          <FormField label="Mulai" {...isi('mulai')} />
          <FormField label="Selesai" {...isi('selesai')} />
        </div>
        <p className="text-[12.5px] text-sekunder">{p.nama} mendapat notifikasi kalau tanggalnya berubah.</p>
        <div className="flex justify-end gap-2">
          <Button jenis="secondary" onClick={tutup}>Batal</Button>
          <Button type="submit" memuat={memuat}>Simpan</Button>
        </div>
      </form>
    </Modal>
  )
}

export const masaMagang = (p) => (p.penempatan ? `${fmtTanggal(p.penempatan.mulai)} – ${fmtTanggal(p.penempatan.selesai)}` : 'Belum diatur')

function bulanMagang({ mulai, selesai }) {
  const akhir = (selesai < hariIni() ? selesai : hariIni()).slice(0, 7)
  const hasil = []
  for (let b = mulai.slice(0, 7); b <= akhir;) {
    hasil.unshift({ id: b, nama: fmtBulan(b) })
    const [y, m] = b.split('-').map(Number)
    b = m === 12 ? `${y + 1}-01` : `${y}-${String(m + 1).padStart(2, '0')}`
  }
  return hasil
}

export function CetakPresensi({ p }) {
  const [bulan, setBulan] = useState('')
  if (!p?.penempatan) return null
  return (
    <div className="flex flex-wrap items-end gap-2">
      <Pilih className="min-w-40 flex-1" label="Presensi yang dicetak" opsi={bulanMagang(p.penempatan)} kosong="Semua bulan" value={bulan} onChange={(e) => setBulan(e.target.value)} />
      <TombolCetak url={`/absensi/cetak${query({ peserta_id: p.id, bulan })}`} nama={`Daftar hadir ${p.nama} ${bulan}`.trim()}>Cetak presensi</TombolCetak>
    </div>
  )
}

/** Laporan, foto, PPT, dan nilai dalam satu .zip. Tersedia setelah program selesai. */
export function UnduhPaket({ p }) {
  const { memuat, kirim } = useKirim()
  const toast = useToast()
  if (p.status === 'aktif') return null
  return (
    <Button
      jenis="secondary" ikon={FileArchive} memuat={memuat}
      onClick={async () => {
        const r = await kirim(() => api.get(`/peserta/${p.id}/paket`))
        if (r.ok) simpanUnduhan(r.data, `Berkas magang ${p.nama}.zip`)
        else toast(r.error.message, 'error')
      }}
    >
      Unduh semua berkas (.zip)
    </Button>
  )
}

const JENIS = [
  { id: 'absensi', nama: 'Absensi' }, { id: 'jurnal', nama: 'Jurnal' }, { id: 'izin', nama: 'Izin' }, { id: 'dokumen', nama: 'Dokumen' },
  { id: 'feedback', nama: 'Feedback' }, { id: 'penilaian', nama: 'Penilaian' },
]

export function RiwayatAktivitas({ pesertaId }) {
  const [jenis, setJenis] = useState('')
  const [page, setPage] = useState(1)
  const d = useData(`/peserta/${pesertaId}/aktivitas${query({ 'filter[jenis]': jenis, page, per_page: 10 })}`)
  return (
    <div className="space-y-4">
      <Pilih className="max-w-56" label="Jenis aktivitas" kosong="Semua aktivitas" opsi={JENIS} value={jenis} onChange={(e) => { setJenis(e.target.value); setPage(1) }} />
      {d.error ? <GagalMuat error={d.error} ulang={d.muatUlang} /> : d.memuat ? <Rangka baris={6} /> : !d.data.length ? <EmptyState teks="Belum ada aktivitas." /> : (
        <>
          <Timeline
            item={d.data.map((a) => ({
              kunci: a.id,
              isi: (
                <div className="min-w-0">
                  <p className="font-medium break-words text-teks">{a.teks}</p>
                  {a.ket && <p className="text-[13px] break-words text-sekunder">{a.ket}</p>}
                  <p className="text-[12px] text-sekunder">{fmtWaktu(a.at)}</p>
                </div>
              ),
            }))}
          />
          {d.meta.last_page > 1 && (
            <div className="flex items-center justify-between gap-3 border-t border-garis pt-3 text-[13px] text-sekunder">
              <span className="tabular-nums">Halaman {d.meta.page} dari {d.meta.last_page}</span>
              <span className="flex gap-2">
                <Button kecil jenis="secondary" disabled={d.meta.page === 1} onClick={() => setPage(d.meta.page - 1)}>Lebih baru</Button>
                <Button kecil jenis="secondary" disabled={d.meta.page === d.meta.last_page} onClick={() => setPage(d.meta.page + 1)}>Lebih lama</Button>
              </span>
            </div>
          )}
        </>
      )}
    </div>
  )
}
