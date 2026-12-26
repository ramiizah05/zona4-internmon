import { Copy } from 'lucide-react'
import { useState } from 'react'
import { Alert, Button, FormField, Modal, Pilih, useKirim, useToast } from '../../components/ui'
import { ROLE } from '../../layouts/AppShell'
import { api, useData } from '../../lib/api'

export function useRujukan() {
  // Prodi berjumlah ratusan, melebihi batas per halaman daftar master.
  const { universitas = [], prodi = [] } = useData('/pendaftaran/pilihan').data ?? {}
  const periode = useData('/periode?per_page=100&sort=-tanggal_mulai').data ?? []
  return { universitas, prodi, periode }
}

const JENIS = [{ id: 'KP', nama: 'Kerja Praktik (KP)' }, { id: 'TA', nama: 'Tugas Akhir (TA)' }]

export function FieldProgram({ f, setF, errors, disabled, rujukan, ketUniversitas, tanpaPeriode }) {
  const { universitas, prodi, periode } = rujukan
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })
  return (
    <>
      <FormField label="NIM" wajib value={f.nim ?? ''} onChange={set('nim')} error={errors.nim} disabled={disabled} />
      <Pilih label="Jenis program" wajib opsi={JENIS} value={f.jenis ?? ''} onChange={set('jenis')} error={errors.jenis} disabled={disabled} />
      <Pilih label="Universitas" wajib opsi={universitas} value={f.universitas_id ?? ''} onChange={(e) => setF({ ...f, universitas_id: e.target.value, prodi_id: '' })} ket={ketUniversitas} disabled={disabled} />
      <Pilih
        label="Program studi" wajib opsi={prodi.filter((p) => p.universitas_id === Number(f.universitas_id))} value={f.prodi_id ?? ''} onChange={set('prodi_id')} error={errors.prodi_id}
        kosong={f.universitas_id ? 'Pilih…' : 'Pilih universitas dulu'} disabled={disabled}
      />
      {!tanpaPeriode && <Pilih label="Periode" wajib opsi={periode} value={f.periode_id ?? ''} onChange={set('periode_id')} error={errors.periode_id} disabled={disabled} />}
    </>
  )
}

export function FieldPeserta(p) {
  return <FieldProgram {...p} rujukan={useRujukan()} />
}

export function FieldLokasi(p) {
  const lokasi = useData('/unit-kerja?per_page=100&sort=nama').data ?? []
  return <Pilih label="Lokasi penugasan" wajib opsi={lokasi} {...p} />
}

/** Akun yang siap diberikan ke pemiliknya. */
export function SandiSementara({ akun, tutup }) {
  const toast = useToast()
  const gagal = () => toast('Tidak bisa menyalin otomatis. Blok teksnya lalu salin manual.', 'error')
  const teks = `Akun Zona4 Internmon\nAlamat: ${window.location.origin}\nEmail: ${akun.email}\nPassword: ${akun.password_sementara}`
  return (
    <Modal judul="Akun siap diberikan" tutup={tutup} lebar="max-w-md">
      <div className="space-y-4">
        <p className="text-sekunder">Berikan email dan password ini ke <strong className="text-teks">{akun.nama}</strong>. Password hanya ditampilkan sekali dan wajib diganti saat login pertama.</p>
        <dl className="space-y-3 rounded-xl border border-pending-garis bg-pending-bg/60 px-4 py-3.5">
          <div>
            <dt className="text-[12px] text-sekunder">Email</dt>
            <dd className="font-semibold break-all text-teks select-all">{akun.email}</dd>
          </div>
          <div>
            <dt className="text-[12px] text-sekunder">Password</dt>
            <dd data-sandi className="font-mono text-[20px] font-bold break-all text-primary select-all">{akun.password_sementara}</dd>
          </div>
        </dl>
        <div className="flex justify-end gap-2">
          <Button jenis="secondary" ikon={Copy} onClick={() => (navigator.clipboard ? navigator.clipboard.writeText(teks).then(() => toast('Akun disalin.'), gagal) : gagal())}>Salin akun</Button>
          <Button onClick={tutup}>Selesai</Button>
        </div>
      </div>
    </Modal>
  )
}

export function ModalAkun({ role, periode, tutup, selesai }) {
  const [f, setF] = useState({ nama: '', email: '', password: '', role: role ?? '', ...(periode && { periode_id: periode.id }) })
  const [akun, setAkun] = useState(null)
  const { errors, pesan, memuat, kirim } = useKirim()
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })
  if (akun) return <SandiSementara akun={akun} tutup={tutup} />
  return (
    <Modal judul={periode ? `Akun peserta, ${periode.nama}` : role === 'peserta' ? 'Tambah peserta' : 'Buat akun'} tutup={tutup} lebar="max-w-2xl">
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          const r = await kirim(() => api.post('/users', f))
          if (r.ok) {
            setAkun(r.data)
            selesai()
          }
        }}
      >
        {pesan && <Alert nada="error">{pesan}</Alert>}
        <div className="grid gap-4 sm:grid-cols-2">
          <FormField label="Nama lengkap" wajib value={f.nama} onChange={set('nama')} error={errors.nama} />
          <FormField label="Email" type="email" wajib value={f.email} onChange={set('email')} error={errors.email} />
          {!role && <Pilih label="Role" wajib opsi={Object.entries(ROLE).map(([id, nama]) => ({ id, nama }))} value={f.role} onChange={set('role')} error={errors.role} />}
          {f.role === 'pembimbing' && <FieldLokasi value={f.unit_kerja_id ?? ''} onChange={set('unit_kerja_id')} error={errors.unit_kerja_id} />}
          {f.role === 'peserta' && <FieldPeserta f={f} setF={setF} errors={errors} tanpaPeriode={!!periode} />}
          <FormField label="Password awal" type="password" autoComplete="new-password" value={f.password} onChange={set('password')} error={errors.password} ket="Minimal 8 karakter. Kosongkan untuk dibuatkan otomatis." />
        </div>
        <div className="flex justify-end gap-2">
          <Button jenis="secondary" onClick={tutup}>Batal</Button>
          <Button type="submit" memuat={memuat}>Buat akun</Button>
        </div>
      </form>
    </Modal>
  )
}
