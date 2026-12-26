import { Plus } from 'lucide-react'
import { useState } from 'react'
import { Alert, Button, ConfirmModal, DataTable, FormField, Kartu, Modal, Pilih, Toolbar, useDaftar, useKirim, useToast } from '../../components/ui'
import { api, query, useData } from '../../lib/api'

function ModalForm({ alamat, label, fields, awal, tutup, selesai }) {
  const [f, setF] = useState(() => Object.fromEntries(fields.map((x) => [x.k, awal[x.k] ?? ''])))
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  return (
    <Modal judul={`${awal.id ? 'Ubah' : 'Tambah'} ${label.toLowerCase()}`} tutup={tutup} lebar="max-w-md">
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          const r = await kirim(() => (awal.id ? api.put(`/${alamat}/${awal.id}`, f) : api.post(`/${alamat}`, f)))
          if (r.ok) {
            toast(`${label} disimpan.`)
            selesai()
            tutup()
          }
        }}
      >
        {pesan && <Alert nada="error">{pesan}</Alert>}
        {fields.map((x) => {
          const p = { key: x.k, label: x.label, ket: x.ket, wajib: x.wajib ?? true, value: f[x.k], onChange: (e) => setF({ ...f, [x.k]: e.target.value }), error: errors[x.k] }
          return x.opsi ? <Pilih {...p} opsi={x.opsi} /> : <FormField {...p} type={x.type ?? 'text'} />
        })}
        <div className="flex justify-end gap-2">
          <Button jenis="secondary" onClick={tutup}>Batal</Button>
          <Button type="submit" memuat={memuat}>Simpan</Button>
        </div>
      </form>
    </Modal>
  )
}

export function Crud({ alamat, label, kolom, fields, sort = 'nama', aksiLain }) {
  const [q, ubah] = useDaftar({ sort })
  const d = useData(`/${alamat}${query(q)}`)
  const [form, setForm] = useState(null)
  const [hapus, setHapus] = useState(null)
  const toast = useToast()
  const aksi = {
    judul: '',
    kanan: true,
    isi: (x) => (
      <span className="inline-flex flex-wrap justify-end gap-1">
        {aksiLain?.(x, d.muatUlang)}
        <Button kecil jenis="ghost" onClick={() => setForm(x)} aria-label={`Ubah ${x.nama}`}>Ubah</Button>
        <Button kecil jenis="ghost" className="text-bahaya! hover:bg-bahaya-bg!" onClick={() => setHapus(x)} aria-label={`Hapus ${x.nama}`}>Hapus</Button>
      </span>
    ),
  }
  return (
    <Kartu polos>
      <Toolbar q={q} ubah={ubah} cari={`Cari ${label.toLowerCase()}`}>
        <Button className="sm:ml-auto" ikon={Plus} onClick={() => setForm({})}>Tambah {label.toLowerCase()}</Button>
      </Toolbar>
      <DataTable d={d} q={q} ubah={ubah} kosong={`Belum ada ${label.toLowerCase()} yang cocok.`} kolom={[...kolom, aksi]} />
      {form && <ModalForm alamat={alamat} label={label} fields={fields} awal={form} tutup={() => setForm(null)} selesai={d.muatUlang} />}
      {hapus && (
        <ConfirmModal
          judul={`Hapus ${label.toLowerCase()}`} isi={<p>"{hapus.nama}" akan dihapus permanen.</p>} label="Hapus" nada="danger"
          jalankan={() => api.hapus(`/${alamat}/${hapus.id}`).then(() => { d.muatUlang(); toast(`${label} dihapus.`) })}
          tutup={() => setHapus(null)}
        />
      )}
    </Kartu>
  )
}
