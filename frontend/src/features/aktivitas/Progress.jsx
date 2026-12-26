import { Plus, Target } from 'lucide-react'
import { useState } from 'react'
import { Alert, Button, FormField, Halaman, Kartu, Modal, Muat, ProgressBar, StatusBadge, useKirim, useToast } from '../../components/ui'
import { api, query, useData } from '../../lib/api'
import { fmtTanggal, hariIni } from '../../lib/aturan'

function ModalMilestone({ awal, pesertaId, tutup, selesai }) {
  const [f, setF] = useState({ judul: awal.judul ?? '', target_tanggal: awal.target_tanggal ?? '', progress: awal.progress ?? 0 })
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })
  return (
    <Modal judul={awal.id ? 'Ubah milestone' : 'Tambah milestone'} tutup={tutup} lebar="max-w-md">
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          const body = { ...f, peserta_id: pesertaId }
          if ((await kirim(() => (awal.id ? api.put(`/milestone/${awal.id}`, body) : api.post('/milestone', body)))).ok) {
            toast('Milestone disimpan.')
            selesai()
            tutup()
          }
        }}
      >
        {pesan && <Alert nada="error">{pesan}</Alert>}
        <FormField label="Judul" placeholder="Contoh: Pengumpulan data lapangan" wajib value={f.judul} onChange={set('judul')} error={errors.judul} />
        <FormField label="Target tanggal" type="date" wajib value={f.target_tanggal} onChange={set('target_tanggal')} error={errors.target_tanggal} />
        <FormField label="Progress (%)" type="number" min="0" max="100" value={f.progress} onChange={set('progress')} error={errors.progress} />
        <div className="flex justify-end gap-2">
          <Button jenis="secondary" onClick={tutup}>Batal</Button>
          <Button type="submit" memuat={memuat}>Simpan</Button>
        </div>
      </form>
    </Modal>
  )
}

export function Milestone({ pesertaId, bisaUbah }) {
  const d = useData(`/milestone${query({ peserta_id: pesertaId })}`)
  const [form, setForm] = useState(null)
  const hari = hariIni()
  return (
    <Kartu judul="Milestone" ikon={Target} aksi={bisaUbah && <Button kecil ikon={Plus} onClick={() => setForm({})}>Tambah milestone</Button>}>
      <Muat d={d} kosong="Belum ada milestone. Tambahkan target pertama beserta tanggalnya.">
        {(data) => (
          <ol className="space-y-3">
            {data.map((m, i) => (
              <li key={m.id} className="space-y-2 rounded-xl border border-garis bg-kanvas/40 p-3.5">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex min-w-0 items-center gap-2.5">
                    <span className="grid size-6 flex-none place-items-center rounded-full bg-pending-bg text-[12px] font-bold text-primary">{i + 1}</span>
                    <p className="font-semibold text-teks">{m.judul}</p>
                  </div>
                  {bisaUbah && <Button kecil jenis="ghost" onClick={() => setForm(m)} aria-label={`Perbarui ${m.judul}`}>Perbarui</Button>}
                </div>
                <p className="flex flex-wrap items-center gap-2 text-[12.5px] text-sekunder">
                  <span>Target {fmtTanggal(m.target_tanggal)}</span>
                  {m.progress === 100 ? <StatusBadge status="selesai" /> : m.target_tanggal < hari && <StatusBadge status="lewat" />}
                </p>
                <ProgressBar label={m.judul} nilai={m.progress} />
              </li>
            ))}
          </ol>
        )}
      </Muat>
      {form && <ModalMilestone awal={form} pesertaId={pesertaId} tutup={() => setForm(null)} selesai={d.muatUlang} />}
    </Kartu>
  )
}

export function Progress() {
  return (
    <Halaman judul="Progress dan milestone" ket="Perbarui persentase tiap target. Pembimbing melihat angka yang sama.">
      <Milestone bisaUbah />
    </Halaman>
  )
}
