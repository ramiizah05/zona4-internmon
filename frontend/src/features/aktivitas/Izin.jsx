import { CalendarOff, Check, Send, XCircle } from 'lucide-react'
import { useState } from 'react'
import { Alert, Avatar, Button, ConfirmModal, FormField, Halaman, Kartu, Muat, Pilih, StatusBadge, Tabs, useKirim, useToast } from '../../components/ui'
import { api, query, useData } from '../../lib/api'
import { fmtTanggal } from '../../lib/aturan'

const JENIS = [{ id: 'izin', nama: 'Izin' }, { id: 'sakit', nama: 'Sakit' }]
const rentang = (i) => (i.mulai === i.selesai ? fmtTanggal(i.mulai) : `${fmtTanggal(i.mulai)} – ${fmtTanggal(i.selesai)}`)
const KOSONG = { jenis: '', mulai: '', selesai: '', alasan: '' }

export function Izin() {
  const d = useData('/izin?sort=-mulai&per_page=100')
  const [f, setF] = useState(KOSONG)
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })
  return (
    <Halaman judul="Izin" ket="Pengajuan ketidakhadiran diputuskan oleh pembimbing lapangan.">
      <div className="grid items-start gap-5 lg:grid-cols-2">
        <Kartu judul="Ajukan izin" ikon={CalendarOff}>
          <form
            noValidate className="space-y-4"
            onSubmit={async (e) => {
              e.preventDefault()
              if ((await kirim(() => api.post('/izin', f))).ok) {
                setF(KOSONG)
                toast('Izin diajukan.')
                d.muatUlang()
              }
            }}
          >
            {pesan && <Alert nada="error">{pesan}</Alert>}
            <Pilih label="Jenis" wajib opsi={JENIS} value={f.jenis} onChange={set('jenis')} error={errors.jenis} />
            <div className="grid grid-cols-2 gap-3">
              <FormField label="Mulai" type="date" wajib value={f.mulai} onChange={(e) => setF({ ...f, mulai: e.target.value, selesai: f.selesai || e.target.value })} error={errors.mulai} />
              <FormField label="Selesai" type="date" wajib value={f.selesai} onChange={set('selesai')} error={errors.selesai} />
            </div>
            <FormField as="textarea" label="Alasan" placeholder="Jelaskan keperluan izin atau keterangan sakit…" wajib value={f.alasan} onChange={set('alasan')} error={errors.alasan} />
            <Button type="submit" ikon={Send} memuat={memuat} className="w-full sm:w-auto">Ajukan izin</Button>
          </form>
        </Kartu>
        <Kartu judul="Riwayat pengajuan">
          <Muat d={d} kosong="Belum ada pengajuan izin.">
            {(data) => (
              <ul className="space-y-2.5">
                {data.map((i) => (
                  <li key={i.id} className="space-y-1.5 rounded-xl border border-garis bg-kanvas/40 p-3.5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <p className="font-semibold text-teks">{i.jenis === 'sakit' ? 'Sakit' : 'Izin'} · {rentang(i)}</p>
                      <StatusBadge status={i.status} />
                    </div>
                    <p className="break-words text-teks">{i.alasan}</p>
                    {i.catatan && <p className="rounded-lg bg-white/50 px-2.5 py-1.5 text-[12.5px] break-words text-sekunder ring-1 ring-white/70">Catatan {i.pemutus}: {i.catatan}</p>}
                  </li>
                ))}
              </ul>
            )}
          </Muat>
        </Kartu>
      </div>
    </Halaman>
  )
}

export function PersetujuanIzin() {
  const [status, setStatus] = useState('diajukan')
  const d = useData(`/izin${query({ 'filter[status]': status, sort: '-mulai', per_page: 100 })}`)
  const [putusan, setPutusan] = useState(null)
  const toast = useToast()
  return (
    <Halaman judul="Persetujuan izin" ket="Tinjau dan putuskan pengajuan izin atau sakit dari peserta bimbingan.">
      <Tabs tab={status} ganti={setStatus} pilihan={[['diajukan', 'Menunggu'], ['diterima', 'Diterima'], ['ditolak', 'Ditolak']]} />
      <Muat d={d} kosong={status === 'diajukan' ? 'Tidak ada pengajuan yang menunggu keputusan.' : 'Belum ada pengajuan di sini.'}>
        {(data) => (
          <div className="grid items-start gap-4 lg:grid-cols-2">
            {data.map((i) => (
              <Kartu
                key={i.id}
                judul={(
                  <span className="inline-flex items-center gap-2.5">
                    <Avatar nama={i.peserta} foto={i.foto} />
                    <span>{i.peserta}</span>
                  </span>
                )}
                aksi={<StatusBadge status={i.status} />}
              >
                <div className="space-y-2">
                  <p className="inline-flex items-center gap-1.5 rounded-lg bg-kanvas px-2.5 py-1 text-[13px] font-semibold text-teks ring-1 ring-garis">
                    <CalendarOff size={14} className="text-primary" aria-hidden />
                    {i.jenis === 'sakit' ? 'Sakit' : 'Izin'} · {rentang(i)}
                  </p>
                  <p className="break-words text-teks">{i.alasan}</p>
                  {i.catatan && <p className="rounded-lg bg-kanvas px-3 py-1.5 text-[12.5px] text-sekunder">Catatan: {i.catatan}</p>}
                </div>
                {i.status === 'diajukan' && (
                  <div className="mt-4 flex gap-2 border-t border-garis pt-3.5">
                    <Button ikon={Check} onClick={() => setPutusan([i, 'diterima'])}>Terima</Button>
                    <Button jenis="secondary" ikon={XCircle} onClick={() => setPutusan([i, 'ditolak'])}>Tolak</Button>
                  </div>
                )}
              </Kartu>
            ))}
          </div>
        )}
      </Muat>
      {putusan && (
        <ConfirmModal
          judul={putusan[1] === 'diterima' ? 'Terima izin' : 'Tolak izin'}
          isi={<p>{putusan[0].peserta}, {rentang(putusan[0])}. Keputusan tidak bisa diubah.</p>}
          label={putusan[1] === 'diterima' ? 'Terima' : 'Tolak'} nada={putusan[1] === 'diterima' ? 'primary' : 'danger'} catatan={putusan[1] === 'ditolak'}
          jalankan={(catatan) => api.post(`/izin/${putusan[0].id}/keputusan`, { status: putusan[1], catatan }).then(() => { toast('Keputusan disimpan.'); d.muatUlang() })}
          tutup={() => setPutusan(null)}
        />
      )}
    </Halaman>
  )
}
