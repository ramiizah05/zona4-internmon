import { UserPlus } from 'lucide-react'
import { useState } from 'react'
import { Link, Navigate } from 'react-router'
import bgLogin from '../../assets/bg_login.png'
import { Alert, Button, FileUpload, FormField, useKirim } from '../../components/ui'
import { api, useData } from '../../lib/api'
import { useSesi } from '../../lib/sesi'
import { FieldProgram } from '../admin/FormAkun'
import { Bingkai } from './Masuk'

const KOSONG = { universitas: [], prodi: [], periode: [] }

export function Daftar() {
  const { user, setUser } = useSesi()
  const pilihan = useData('/pendaftaran/pilihan')
  const [f, setF] = useState({ nama: '', email: '', telepon: '', password: '', password_konfirmasi: '' })
  const [surat, setSurat] = useState(null)
  const { errors, pesan, memuat, kirim } = useKirim()
  const isi = (k) => ({ wajib: true, value: f[k], onChange: (e) => setF({ ...f, [k]: e.target.value }), error: errors[k] })

  if (user) return <Navigate to="/" replace />
  return (
    <Bingkai judul="Daftar KP/TA" ket="Untuk mahasiswa Kerja Praktik atau Tugas Akhir di ICT Zona 4. Akun langsung aktif." lebar="max-w-xl" latar={bgLogin}>
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          const body = new FormData()
          for (const [k, v] of Object.entries(f)) body.append(k, v)
          if (surat) body.append('surat', surat)
          const r = await kirim(() => api.post('/pendaftaran', body))
          if (r.ok) setUser(r.data)
        }}
      >
        {pilihan.error && <Alert nada="error">{pilihan.error.message}</Alert>}
        <div className="grid gap-4 sm:grid-cols-2">
          <FormField label="Nama lengkap" autoComplete="name" {...isi('nama')} />
          <FormField label="Email" type="email" autoComplete="email" {...isi('email')} />
          <FormField label="Nomor HP" type="tel" autoComplete="tel" {...isi('telepon')} />
          <FieldProgram f={f} setF={setF} errors={errors} rujukan={pilihan.data ?? KOSONG} ketUniversitas="Kampus atau prodi Anda belum ada? Hubungi admin." />
        </div>
        <div>
          <p className="mb-1.5 text-[12.5px] leading-[18px] font-semibold text-teks">Surat pengantar dari kampus<span className="text-bahaya"> *</span></p>
          <FileUpload pilih={setSurat} label={surat?.name ?? 'Pilih berkas'} error={errors.surat} maks={5} />
        </div>
        <div className="grid gap-4 sm:grid-cols-2">
          <FormField label="Buat password" type="password" autoComplete="new-password" ket="Minimal 8 karakter. Dipakai untuk login." {...isi('password')} />
          <FormField label="Ulangi password" type="password" autoComplete="new-password" {...isi('password_konfirmasi')} />
        </div>
        {pesan && <Alert nada="error">{pesan}</Alert>}
        <Button type="submit" ikon={UserPlus} memuat={memuat} className="w-full">Daftar dan masuk</Button>
      </form>
      <p className="border-t border-garis/80 pt-4 text-center text-[13.5px] text-sekunder">
        Sudah punya akun? <Link className="tautan font-semibold" to="/login">Masuk</Link>
      </p>
    </Bingkai>
  )
}
