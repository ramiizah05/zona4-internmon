import { UserPlus } from 'lucide-react'
import { useState } from 'react'
import { Alert, Avatar, Button, ConfirmModal, DataTable, FormField, Halaman, Kartu, Modal, Saring, StatusBadge, Toolbar, useDaftar, useKirim, useToast } from '../../components/ui'
import { ROLE } from '../../layouts/AppShell'
import { api, query, useData } from '../../lib/api'
import { useSesi } from '../../lib/sesi'
import { FieldLokasi, ModalAkun, SandiSementara } from './FormAkun'

function ModalUbah({ akun, tutup, selesai }) {
  const pembimbing = akun.role === 'pembimbing'
  const [f, setF] = useState({ nama: akun.nama, email: akun.email, ...(pembimbing && { unit_kerja_id: akun.unit_kerja_id ?? '' }) })
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  return (
    <Modal judul="Ubah akun" tutup={tutup} lebar="max-w-md">
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          if ((await kirim(() => api.put(`/users/${akun.id}`, f))).ok) {
            toast('Akun disimpan.')
            selesai()
            tutup()
          }
        }}
      >
        {pesan && <Alert nada="error">{pesan}</Alert>}
        <FormField label="Nama lengkap" wajib value={f.nama} onChange={(e) => setF({ ...f, nama: e.target.value })} error={errors.nama} />
        <FormField label="Email" type="email" wajib value={f.email} onChange={(e) => setF({ ...f, email: e.target.value })} error={errors.email} />
        {pembimbing && <FieldLokasi value={f.unit_kerja_id} onChange={(e) => setF({ ...f, unit_kerja_id: e.target.value })} error={errors.unit_kerja_id} ket="Peserta bimbingan yang masih aktif ikut pindah ke lokasi ini." />}
        <div className="flex justify-end gap-2">
          <Button jenis="secondary" onClick={tutup}>Batal</Button>
          <Button type="submit" memuat={memuat}>Simpan</Button>
        </div>
      </form>
    </Modal>
  )
}

export function Pengguna() {
  const { user } = useSesi()
  const [q, ubah] = useDaftar({ sort: 'nama' })
  const d = useData(`/users${query(q)}`)
  const [tambah, setTambah] = useState(false)
  const [edit, setEdit] = useState(null)
  const [reset, setReset] = useState(null)
  const [status, setStatus] = useState(null)
  const [hapus, setHapus] = useState(null)
  const [sandi, setSandi] = useState(null)
  const toast = useToast()

  return (
    <Halaman judul="Pengguna dan role" ket="Kelola akun admin, pembimbing, dan peserta." aksi={<Button ikon={UserPlus} onClick={() => setTambah(true)}>Buat akun</Button>}>
      <Kartu polos>
        <Toolbar q={q} ubah={ubah} cari="Cari nama atau email">
          <Saring label="Role" nilai={q['filter[role]']} ganti={(v) => ubah({ 'filter[role]': v })} opsi={Object.entries(ROLE).map(([id, nama]) => ({ id, nama }))} />
        </Toolbar>
        <DataTable
          d={d} q={q} ubah={ubah} kosong="Tidak ada akun yang cocok."
          kolom={[
            {
              judul: 'Nama', sort: 'nama',
              isi: (u) => (
                <div className="flex items-center gap-2.5">
                  <span className="hidden sm:inline-grid"><Avatar nama={u.nama} foto={u.foto} /></span>
                  <div className="min-w-0">
                    <span className="font-semibold text-teks">{u.nama}</span>
                    <span className="block text-[12px] break-all text-sekunder">{u.email}</span>
                  </div>
                </div>
              ),
            },
            {
              judul: 'Role', sort: 'role',
              isi: (u) => (
                <div>
                  <span className="font-medium">{ROLE[u.role]}</span>
                  {u.role === 'pembimbing' && <span className="block text-[12px] text-sekunder">{u.unit_kerja ?? 'Lokasi belum diatur'}</span>}
                </div>
              ),
            },
            {
              judul: 'Status',
              isi: (u) => (
                <div>
                  <StatusBadge status={u.aktif ? 'aktif' : 'nonaktif'} />
                  {u.wajib_ganti_password && <span className="mt-0.5 block text-[11.5px] text-revisi">Belum ganti password</span>}
                </div>
              ),
            },
            {
              judul: '',
              isi: (u) => (
                <span className="inline-flex flex-wrap justify-end gap-1">
                  <Button kecil jenis="ghost" onClick={() => setEdit(u)} aria-label={`Ubah ${u.nama}`}>Ubah</Button>
                  <Button kecil jenis="ghost" onClick={() => setReset(u)} aria-label={`Reset password ${u.nama}`}>Reset password</Button>
                  {u.id !== user.id && (
                    <Button kecil jenis="ghost" className={u.aktif ? 'text-bahaya! hover:bg-bahaya-bg!' : ''} onClick={() => setStatus(u)} aria-label={`${u.aktif ? 'Nonaktifkan' : 'Aktifkan'} ${u.nama}`}>
                      {u.aktif ? 'Nonaktifkan' : 'Aktifkan'}
                    </Button>
                  )}
                  {u.id !== user.id && <Button kecil jenis="ghost" className="text-bahaya! hover:bg-bahaya-bg!" onClick={() => setHapus(u)} aria-label={`Hapus ${u.nama}`}>Hapus</Button>}
                </span>
              ),
            },
          ]}
        />
      </Kartu>
      {tambah && <ModalAkun tutup={() => setTambah(false)} selesai={d.muatUlang} />}
      {edit && <ModalUbah akun={edit} tutup={() => setEdit(null)} selesai={d.muatUlang} />}
      {reset && (
        <ConfirmModal
          judul="Reset password" isi={<p>Password lama {reset.nama} tidak bisa dipakai lagi.</p>} label="Reset password"
          jalankan={() => api.post(`/users/${reset.id}/reset-password`).then((r) => { setSandi({ ...reset, ...r.data }); d.muatUlang() })}
          tutup={() => setReset(null)}
        />
      )}
      {status && (
        <ConfirmModal
          judul={status.aktif ? 'Nonaktifkan akun' : 'Aktifkan akun'}
          isi={<p>{status.aktif ? `${status.nama} tidak bisa login sampai diaktifkan lagi.` : `${status.nama} bisa login lagi.`}</p>}
          label={status.aktif ? 'Nonaktifkan' : 'Aktifkan'} nada={status.aktif ? 'danger' : 'primary'}
          jalankan={() => api.put(`/users/${status.id}`, { aktif: !status.aktif }).then(() => { toast('Status akun diubah.'); d.muatUlang() })}
          tutup={() => setStatus(null)}
        />
      )}
      {hapus && (
        <ConfirmModal
          judul="Hapus akun" label="Hapus permanen" nada="danger"
          isi={(
            <p>
              Akun <strong className="text-teks">{hapus.nama}</strong> ({hapus.email}) dihapus permanen dan tidak bisa dikembalikan.
              {hapus.role === 'peserta' && ' Semua absensi, jurnal, dokumen, dan nilainya ikut terhapus.'}
            </p>
          )}
          jalankan={() => api.hapus(`/users/${hapus.id}`).then(() => { toast('Akun dihapus.'); d.muatUlang() })}
          tutup={() => setHapus(null)}
        />
      )}
      {sandi && <SandiSementara akun={sandi} tutup={() => setSandi(null)} />}
    </Halaman>
  )
}
