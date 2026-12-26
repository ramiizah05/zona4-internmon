import { UserPlus } from 'lucide-react'
import { useState } from 'react'
import { Button, Halaman, StatusBadge } from '../../components/ui'
import { fmtTanggal } from '../../lib/aturan'
import { Crud } from './Crud'
import { ModalAkun } from './FormAkun'

export function Periode() {
  const [akun, setAkun] = useState(null)
  return (
    <Halaman judul="Periode" ket="Atur gelombang KP/TA dan buat akun pesertanya. Status periode dihitung otomatis dari tanggalnya.">
      <Crud
        alamat="periode" label="Periode" sort="-tanggal_mulai"
        fields={[{ k: 'nama', label: 'Nama periode' }, { k: 'tanggal_mulai', label: 'Tanggal mulai', type: 'date' }, { k: 'tanggal_selesai', label: 'Tanggal selesai', type: 'date' }]}
        aksiLain={(x, muatUlang) => x.status !== 'selesai' && (
          <Button kecil jenis="secondary" ikon={UserPlus} onClick={() => setAkun({ periode: x, muatUlang })} aria-label={`Buat akun peserta ${x.nama}`}>Buat akun peserta</Button>
        )}
        kolom={[
          { judul: 'Nama', sort: 'nama', isi: (x) => <span className="font-semibold text-teks">{x.nama}</span> },
          { judul: 'Mulai', sort: 'tanggal_mulai', isi: (x) => fmtTanggal(x.tanggal_mulai) },
          { judul: 'Selesai', sort: 'tanggal_selesai', isi: (x) => fmtTanggal(x.tanggal_selesai) },
          { judul: 'Peserta', kanan: true, isi: (x) => <span className="font-semibold tabular-nums">{x.jumlah_peserta}</span> },
          { judul: 'Status', isi: (x) => <StatusBadge status={x.status} /> },
        ]}
      />
      {akun && <ModalAkun role="peserta" periode={akun.periode} tutup={() => setAkun(null)} selesai={akun.muatUlang} />}
    </Halaman>
  )
}
