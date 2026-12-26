import { Check, XCircle } from 'lucide-react'
import { useState } from 'react'
import { api, useData } from '../lib/api'
import { fmtWaktu } from '../lib/aturan'
import { Alert, Berkas, Button, ConfirmModal, FileUpload, Muat, Pilih, StatusBadge, useKirim, useToast } from './ui'

const UMUM = ['pdf', 'jpg', 'jpeg', 'png']
// Tipe berkas mengikuti Dokumen::JENIS di backend.
export const JENIS_DOKUMEN = [
  { id: 'laporan_akhir', nama: 'Laporan akhir', tipe: UMUM },
  { id: 'presentasi', nama: 'Presentasi (PPT)', tipe: ['ppt', 'pptx', 'pdf'] },
  { id: 'foto', nama: 'Foto kegiatan', tipe: ['jpg', 'jpeg', 'png'] },
  { id: 'proposal', nama: 'Proposal', tipe: UMUM },
  { id: 'surat_pengantar', nama: 'Surat pengantar', tipe: UMUM },
  { id: 'lainnya', nama: 'Lainnya', tipe: UMUM },
]
const namaJenis = (id) => JENIS_DOKUMEN.find((j) => j.id === id)?.nama ?? id

export function Dokumen({ pesertaId, bolehUnggah, bolehPeriksa, berubah }) {
  const d = useData(`/peserta/${pesertaId}/dokumen`)
  const [jenis, setJenis] = useState('laporan_akhir')
  const [tolak, setTolak] = useState(null)
  const { errors, pesan, kirim } = useKirim()
  const toast = useToast()

  const segarkan = () => {
    d.muatUlang()
    berubah?.()
  }
  const unggah = async (file) => {
    const r = await kirim(() => api.post(`/peserta/${pesertaId}/dokumen`, { jenis, file_id: file.id }))
    if (r.ok) {
      toast('Dokumen terunggah.')
      segarkan()
    }
  }
  const putuskan = (id, status, catatan) => api.post(`/dokumen/${id}/keputusan`, { status, catatan }).then(segarkan)

  return (
    <div className="space-y-4">
      {bolehUnggah && (
        <div className="grid gap-3 rounded-xl border border-garis bg-kanvas/50 p-3.5 sm:grid-cols-[13rem_1fr] sm:items-end">
          <Pilih label="Jenis dokumen" opsi={JENIS_DOKUMEN} value={jenis} onChange={(e) => setJenis(e.target.value)} error={errors.jenis} />
          <FileUpload key={jenis} selesai={unggah} error={errors.file_id} tipe={JENIS_DOKUMEN.find((j) => j.id === jenis).tipe} />
          <p className="text-[12px] text-sekunder sm:col-span-2">Nama berkas otomatis diberi waktu unggah dan nama peserta.</p>
        </div>
      )}
      {pesan && !errors.jenis && !errors.file_id && <Alert nada="error">{pesan}</Alert>}
      <Muat d={d} baris={2} kosong="Belum ada dokumen yang diunggah.">
        {(data) => (
          <ul className="space-y-2.5">
            {data.map((x) => (
              <li key={x.id} className="flex flex-wrap items-center gap-x-4 gap-y-2.5 rounded-xl border border-white/70 bg-white/42 p-3.5">
                <div className="min-w-0 flex-1 basis-56 space-y-1.5">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="font-semibold text-teks">{namaJenis(x.jenis)}</p>
                    <StatusBadge status={x.status} />
                  </div>
                  <Berkas file={x.file} />
                  <p className="text-[12px] text-sekunder">
                    Diunggah {fmtWaktu(x.dibuat_at)}
                    {x.catatan && <span className="block font-medium text-bahaya">Catatan: {x.catatan}</span>}
                  </p>
                </div>
                {bolehPeriksa && x.status === 'diunggah' && (
                  <div className="flex gap-2">
                    <Button kecil ikon={Check} onClick={() => putuskan(x.id, 'diverifikasi').then(() => toast('Dokumen diverifikasi.'), (e) => toast(e.message, 'error'))}>Verifikasi</Button>
                    <Button kecil jenis="secondary" ikon={XCircle} onClick={() => setTolak(x)}>Tolak</Button>
                  </div>
                )}
              </li>
            ))}
          </ul>
        )}
      </Muat>
      {tolak && <ConfirmModal judul="Tolak dokumen" label="Tolak" nada="danger" catatan jalankan={(c) => putuskan(tolak.id, 'ditolak', c)} tutup={() => setTolak(null)} />}
    </div>
  )
}
