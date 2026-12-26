import { UserPlus } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { Avatar, Button, DataTable, Halaman, Kartu, Saring, StatusBadge, Toolbar, useDaftar } from '../../components/ui'
import { query, useData } from '../../lib/api'
import { ModalAkun, useRujukan } from './FormAkun'

const STATUS = [{ id: 'aktif', nama: 'Aktif' }, { id: 'selesai', nama: 'Selesai' }, { id: 'diarsipkan', nama: 'Diarsipkan' }]

export function DaftarPeserta() {
  const [q, ubah] = useDaftar({ sort: 'nama' })
  const d = useData(`/peserta${query(q)}`)
  const { periode } = useRujukan()
  const unit = useData('/unit-kerja?per_page=100&sort=nama').data ?? []
  const [tambah, setTambah] = useState(false)
  const saring = (label, kunci, opsi) => <Saring label={label} nilai={q[`filter[${kunci}]`]} ganti={(v) => ubah({ [`filter[${kunci}]`]: v })} opsi={opsi} />

  return (
    <Halaman judul="Daftar peserta" ket="Kelola biodata, lokasi penugasan, dokumen, dan status kelulusan peserta KP/TA." aksi={<Button ikon={UserPlus} onClick={() => setTambah(true)}>Tambah peserta</Button>}>
      <Kartu polos>
        <Toolbar q={q} ubah={ubah} cari="Cari nama, NIM, universitas">
          {saring('Periode', 'periode_id', periode)}
          {saring('Lokasi', 'unit_kerja_id', [...unit, { id: 'belum', nama: 'Belum ditempatkan' }])}
          {saring('Status', 'status', STATUS)}
        </Toolbar>
        <DataTable
          d={d} q={q} ubah={ubah} kosong="Tidak ada peserta yang cocok dengan pencarian atau filter ini."
          kolom={[
            {
              judul: 'Nama', sort: 'nama',
              isi: (p) => (
                <div className="flex items-center gap-2.5">
                  <span className="hidden sm:inline-grid"><Avatar nama={p.nama} foto={p.foto} /></span>
                  <div className="min-w-0">
                    <Link className="tautan font-semibold" to={`/peserta/${p.id}`}>{p.nama}</Link>
                    <span className="block text-[12px] text-sekunder">{p.nim} · {p.jenis}</span>
                  </div>
                </div>
              ),
            },
            {
              judul: 'Universitas', sort: 'universitas',
              isi: (p) => (
                <div>
                  <span className="block font-medium text-teks">{p.universitas}</span>
                  {p.prodi && <span className="block text-[12px] text-sekunder">{p.prodi}</span>}
                </div>
              ),
            },
            { judul: 'Lokasi penugasan', sort: 'unit_kerja', isi: (p) => p.unit_kerja ?? <StatusBadge status="belum_ditempatkan" /> },
            { judul: 'Pembimbing', isi: (p) => p.pembimbing ?? '–' },
            { judul: 'Periode', sort: 'periode', isi: (p) => p.periode },
            { judul: 'Status', sort: 'status', isi: (p) => <StatusBadge status={p.status} /> },
          ]}
        />
      </Kartu>
      {tambah && <ModalAkun role="peserta" tutup={() => setTambah(false)} selesai={d.muatUlang} />}
    </Halaman>
  )
}
