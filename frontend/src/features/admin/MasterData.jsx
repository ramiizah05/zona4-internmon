import { Plus, Save, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { Alert, Button, cx, FormField, Halaman, Kartu, Muat, Tabs, useKirim, useToast } from '../../components/ui'
import { api, useData } from '../../lib/api'
import { fmtTanggal } from '../../lib/aturan'
import { Crud } from './Crud'

let urut = 0

const KELOMPOK = [['presentasi', 'Presentasi'], ['materi', 'Materi & inisiatif']]
const jumlah = (baris) => Math.round(baris.reduce((n, b) => n + (Number(b.bobot) || 0), 0) * 100) / 100

function FormKriteria({ awal, selesai }) {
  const [baris, setBaris] = useState(() => awal.map((k) => ({ ...k, kunci: ++urut })))
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  const set = (kunci, k, v) => setBaris(baris.map((b) => (b.kunci === kunci ? { ...b, [k]: v } : b)))
  return (
    <form
      noValidate className="space-y-6"
      onSubmit={async (e) => {
        e.preventDefault()
        if ((await kirim(() => api.put('/kriteria', { kriteria: baris }))).ok) {
          toast('Bobot penilaian disimpan.')
          selesai()
        }
      }}
    >
      {pesan && <Alert nada="error">{errors.total ?? pesan}</Alert>}
      {KELOMPOK.map(([id, nama]) => {
        const isi = baris.filter((b) => b.kelompok === id)
        const total = jumlah(isi)
        const pas = Math.abs(total - 50) < 0.001
        return (
          <fieldset key={id} className="min-w-0 space-y-3">
            <legend className="mb-1 flex w-full items-baseline justify-between gap-3">
              <span className="text-[15px] font-bold text-teks">{nama}</span>
              <span className="text-[13px] text-sekunder">
                Jumlah bobot <strong className={cx('tabular-nums', pas ? 'text-sukses' : 'text-bahaya')}>{total}%</strong>{!pas && ' (harus tepat 50%)'}
              </span>
            </legend>
            {isi.map((b) => {
              const i = baris.indexOf(b)
              return (
                <div key={b.kunci} className="grid grid-cols-[minmax(0,1fr)_6.5rem_auto] items-start gap-3 rounded-xl border border-garis bg-kanvas/40 p-3">
                  <FormField label="Unsur" value={b.nama} onChange={(e) => set(b.kunci, 'nama', e.target.value)} error={errors[`${i}.nama`]} />
                  <FormField label="Bobot (%)" type="number" min="1" max="50" value={b.bobot} onChange={(e) => set(b.kunci, 'bobot', e.target.value)} error={errors[`${i}.bobot`]} />
                  <Button jenis="ghost" className="mt-[25px] text-bahaya hover:bg-bahaya-bg" aria-label={`Hapus unsur ${b.nama}`} onClick={() => setBaris(baris.filter((x) => x.kunci !== b.kunci))}><Trash2 size={16} /></Button>
                </div>
              )
            })}
            <Button kecil jenis="secondary" ikon={Plus} onClick={() => setBaris([...baris, { kunci: ++urut, kelompok: id, nama: '', bobot: '' }])}>Tambah unsur {nama.toLowerCase()}</Button>
          </fieldset>
        )
      })}
      <div className="flex justify-end border-t border-garis pt-4">
        <Button type="submit" ikon={Save} memuat={memuat}>Simpan bobot</Button>
      </div>
    </form>
  )
}

function Kriteria() {
  const d = useData('/kriteria')
  return (
    <Kartu judul="Bobot penilaian" className="max-w-2xl">
      <p className="mb-4 text-sekunder">Bobot awal mengikuti Formulir Penilaian PKL/TA: angka 1 di formulir sama dengan 5% di sini. Perubahan berlaku untuk penilaian yang belum difinalisasi.</p>
      <Muat d={d}>{(data) => <FormKriteria key={data.map((k) => `${k.id}:${k.bobot}:${k.nama}`).join()} awal={data} selesai={d.muatUlang} />}</Muat>
    </Kartu>
  )
}

const TAB = [['universitas', 'Universitas'], ['prodi', 'Program studi'], ['libur', 'Hari libur'], ['kriteria', 'Kriteria penilaian']]

export function MasterData() {
  const [params, setParams] = useSearchParams()
  const tab = params.get('tab') || 'universitas'
  const universitas = useData('/universitas?per_page=100&sort=nama')
  const nama = { judul: 'Nama', sort: 'nama', isi: (x) => <span className="font-medium text-teks">{x.nama}</span> }
  return (
    <Halaman judul="Master data" ket="Kelola referensi perguruan tinggi, hari libur kerja, dan komponen penilaian.">
      <Tabs tab={tab} pilihan={TAB} ganti={(t) => { setParams({ tab: t }, { replace: true }); universitas.muatUlang() }} />
      {tab === 'universitas' && <Crud key={tab} alamat="universitas" label="Universitas" fields={[{ k: 'nama', label: 'Nama universitas' }]} kolom={[nama]} />}
      {tab === 'prodi' && (
        <Crud
          key={tab} alamat="prodi" label="Program studi"
          fields={[{ k: 'nama', label: 'Nama program studi' }, { k: 'universitas_id', label: 'Universitas', opsi: universitas.data ?? [] }]}
          kolom={[nama, { judul: 'Universitas', sort: 'universitas', isi: (x) => x.universitas }]}
        />
      )}
      {tab === 'libur' && (
        <Crud
          key={tab} alamat="hari-libur" label="Hari libur" sort="tanggal" fields={[{ k: 'tanggal', label: 'Tanggal', type: 'date' }, { k: 'nama', label: 'Nama hari libur' }]}
          kolom={[{ judul: 'Tanggal', sort: 'tanggal', isi: (x) => fmtTanggal(x.tanggal, true) }, nama]}
        />
      )}
      {tab === 'kriteria' && <Kriteria />}
    </Halaman>
  )
}
