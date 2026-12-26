import { Camera, Clock, FolderOpen, KeyRound, LogOut, Save, Trash2 } from 'lucide-react'
import { useRef, useState } from 'react'
import { Link } from 'react-router'
import { masaMagang } from '../../components/Magang'
import { Avatar, Button, Data, FormField, Halaman, Kartu, Modal, Muat, useKirim, useToast } from '../../components/ui'
import { ROLE } from '../../layouts/AppShell'
import { api, useData } from '../../lib/api'
import { useSesi } from '../../lib/sesi'
import { FormPassword } from './Masuk'

function DataPeserta({ id }) {
  const d = useData(`/peserta/${id}`)
  return (
    <Kartu judul="Data program">
      <Muat d={d}>
        {(p) => (
          <>
          <Data item={[
            ['NIM', p.nim], ['Program', p.jenis], ['Universitas', p.universitas], ['Program studi', p.prodi], ['Lokasi penugasan', p.unit_kerja], ['Pembimbing', p.pembimbing],
            ['Masa magang', masaMagang(p)], ['Periode', p.periode],
          ]} />
          <p className="mt-3 text-[12.5px] text-sekunder">Masa magang hanya bisa diubah admin atau pembimbing.</p>
          </>
        )}
      </Muat>
    </Kartu>
  )
}

/** Foto kamera HP bisa belasan MB; dikecilkan dulu supaya cepat terkirim. */
async function kecilkan(file) {
  const g = await createImageBitmap(file)
  const sisi = Math.min(g.width, g.height)
  const kanvas = Object.assign(document.createElement('canvas'), { width: 512, height: 512 })
  const k = kanvas.getContext('2d')
  k.fillStyle = '#fff'
  k.fillRect(0, 0, 512, 512)
  k.drawImage(g, (g.width - sisi) / 2, (g.height - sisi) / 2, sisi, sisi, 0, 0, 512, 512)
  return new Promise((r) => kanvas.toBlob(r, 'image/jpeg', 0.9))
}

function FotoProfil() {
  const { user, setUser } = useSesi()
  const input = useRef(null)
  const { errors, pesan, memuat, kirim, setErrors } = useKirim()
  const toast = useToast()
  const simpan = async (fn, teks) => {
    const r = await kirim(fn)
    if (r.ok) {
      setUser(r.data)
      toast(teks)
    }
  }
  const pilih = async (file) => {
    if (!file) return
    const kecil = await kecilkan(file).catch(() => null)
    if (!kecil) return setErrors({ foto: 'Foto tidak bisa dibaca. Pakai JPG atau PNG.' })
    const body = new FormData()
    body.append('foto', kecil, 'foto.jpg')
    await simpan(() => api.post('/auth/foto', body), 'Foto profil disimpan.')
  }
  const salah = errors.foto ?? pesan
  return (
    <div className="mt-2">
      <div className="flex flex-wrap gap-2">
        <Button kecil jenis="secondary" ikon={Camera} memuat={memuat} onClick={() => input.current.click()}>{user.foto ? 'Ganti foto' : 'Pasang foto'}</Button>
        {user.foto && <Button kecil jenis="ghost" ikon={Trash2} disabled={memuat} onClick={() => simpan(() => api.hapus('/auth/foto'), 'Foto profil dihapus.')}>Hapus foto</Button>}
      </div>
      <input ref={input} type="file" accept="image/jpeg,image/png" className="hidden" data-foto onChange={(e) => { pilih(e.target.files[0]); e.target.value = '' }} />
      {salah && <p role="alert" className="mt-1.5 text-[12px] font-medium text-bahaya">{salah}</p>}
    </div>
  )
}

export function Profil() {
  const { user, setUser, keluar } = useSesi()
  const [telepon, setTelepon] = useState(user.telepon)
  const [modal, setModal] = useState(false)
  const { errors, memuat, kirim } = useKirim()
  const toast = useToast()
  return (
    <Halaman judul="Profil" ket="Kelola informasi kontak dan keamanan akun Anda." aksi={<Button jenis="secondary" ikon={LogOut} onClick={keluar}>Keluar</Button>}>
      {user.role === 'peserta' && (
        <div className="grid grid-cols-2 gap-3 lg:hidden">
          <Link to="/timesheet" className="kaca flex items-center gap-2.5 rounded-2xl p-3.5 font-semibold text-primary">
            <Clock size={18} aria-hidden /> Timesheet
          </Link>
          <Link to="/dokumen" className="kaca flex items-center gap-2.5 rounded-2xl p-3.5 font-semibold text-primary">
            <FolderOpen size={18} aria-hidden /> Dokumen dan hasil
          </Link>
        </div>
      )}
      <div className="grid items-start gap-5 lg:grid-cols-2">
        <Kartu judul="Data diri">
          <div className="mb-4 flex items-center gap-3.5 rounded-xl border border-garis bg-kanvas/70 p-3.5">
            <Avatar nama={user.nama} foto={user.foto} besar />
            <div className="min-w-0">
              <p className="truncate text-[16px] font-bold text-teks">{user.nama}</p>
              <p className="truncate text-[13px] text-sekunder">{user.email}</p>
              <p className="mt-1 inline-flex rounded-full bg-pending-bg px-2.5 py-0.5 text-[11.5px] font-semibold text-primary">
                {ROLE[user.role]}{user.unit_kerja ? ` · ${user.unit_kerja}` : ''}
              </p>
              <FotoProfil />
            </div>
          </div>
          <Data item={[['Nama', user.nama], ['Role', ROLE[user.role]], ['Email', user.email], ...(user.unit_kerja ? [['Lokasi tugas', user.unit_kerja]] : [])]} />
          <form
            noValidate className="mt-5 space-y-4 border-t border-garis pt-4"
            onSubmit={async (e) => {
              e.preventDefault()
              const r = await kirim(() => api.put('/auth/profil', { telepon }))
              if (r.ok) { setUser(r.data); toast('Profil disimpan.') }
            }}
          >
            <FormField label="Nomor telepon" type="tel" placeholder="Contoh: 0812-3456-7890" value={telepon} onChange={(e) => setTelepon(e.target.value)} error={errors.telepon} ket="Nama dan email dikelola oleh admin." />
            <div className="flex flex-wrap gap-2">
              <Button type="submit" ikon={Save} memuat={memuat}>Simpan</Button>
              <Button jenis="secondary" ikon={KeyRound} onClick={() => setModal(true)}>Ganti password</Button>
            </div>
          </form>
        </Kartu>
        {user.peserta_id && <DataPeserta id={user.peserta_id} />}
      </div>
      {modal && (
        <Modal judul="Ganti password" tutup={() => setModal(false)} lebar="max-w-md">
          <FormPassword selesai={() => { setModal(false); toast('Password sudah diganti.') }} />
        </Modal>
      )}
    </Halaman>
  )
}
