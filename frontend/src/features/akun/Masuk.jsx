import { KeyRound, LogIn, ShieldCheck } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router'
import bgLogin from '../../assets/bg_login.png'
import { Alert, Button, cx, FormField, useKirim, useToast } from '../../components/ui'
import { CahayaLatar, Logo } from '../../layouts/AppShell'
import { api, useDemo } from '../../lib/api'
import { useSesi } from '../../lib/sesi'

const SANDI_DEMO = 'demo1234'
const AKUN_CONTOH = [
  ['Admin', 'admin@contoh.id'],
  ['Peserta', 'peserta@contoh.id'],
  ['Pembimbing', 'pembimbing@contoh.id'],
]

export function Bingkai({ judul, ket, lebar = 'max-w-[420px]', latar, children }) {
  useEffect(() => {
    document.title = `${judul} · Zona4 Internmon`
  }, [judul])
  const demo = useDemo()
  return (
    <main className="relative flex min-h-dvh w-full flex-col items-center justify-center px-4 py-10">
      {latar ? (
        <div aria-hidden className="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
          <img src={latar} alt="" className="h-full w-full object-cover object-center" />
          <div className="absolute inset-0 bg-gradient-to-br from-[#082b4d]/50 via-[#0b4f8a]/30 to-slate-950/50" />
        </div>
      ) : (
        <CahayaLatar />
      )}
      <div className={cx('relative w-full', lebar)}>
        <div className={cx('overflow-hidden rounded-2xl', latar ? 'kaca-tebal' : 'kaca-auth')}>
          <div className="pita-pertamina h-1.5 w-full" aria-hidden />
          <div className="space-y-6 p-6 sm:p-8">
            <div className="space-y-4">
              <Logo />
              <div className="border-t border-white/60 pt-4">
                <h1>{judul}</h1>
                {ket && <p className="mt-1 text-[13.5px] leading-5 text-sekunder">{ket}</p>}
              </div>
            </div>
            {children}
          </div>
        </div>
        <p className={cx('mt-4 text-center text-[12px] leading-[18px] font-medium', latar ? 'text-white/95 drop-shadow-[0_1px_2px_rgb(0_0_0/0.5)]' : 'text-sekunder')}>
          PT Pertamina Hulu Rokan · Regional 1 Zona 4 Prabumulih
          {demo && <span className="mt-0.5 block">Mode demo. Semua nama dan angka adalah data contoh.</span>}
        </p>
      </div>
    </main>
  )
}

function alamatAman(s) {
  const u = new URL(s || '/', window.location.origin)
  const jalur = u.pathname + u.search
  return u.origin === window.location.origin && !jalur.startsWith('//') ? jalur : '/'
}

export function Login() {
  const { user, setUser } = useSesi()
  const [f, setF] = useState({ email: '', password: '' })
  const { errors, pesan, memuat, kirim } = useKirim()
  const navigate = useNavigate()
  const [q] = useSearchParams()
  // Tombol akun contoh hanya muncul bila server dijalankan dalam mode demo.
  const demo = useDemo()
  if (user) return <Navigate to={user.wajib_ganti_password ? '/ganti-password' : alamatAman(q.get('lanjut'))} replace />
  return (
    <Bingkai judul="Masuk" ket="Jurnal, kehadiran, dan penilaian mahasiswa KP/TA di ICT Zona 4." latar={bgLogin}>
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          const r = await kirim(() => api.post('/auth/login', f))
          if (r.ok) setUser(r.data)
          else if (r.error.errors.akun === 'nonaktif') navigate('/akun-nonaktif')
        }}
      >
        {pesan && !errors.email && !errors.password && (
          <Alert nada="error">{pesan}</Alert>
        )}
        <FormField label="Email" type="email" autoComplete="username" placeholder="nama@email.com" value={f.email} onChange={(e) => setF({ ...f, email: e.target.value })} error={errors.email} />
        <FormField label="Password" type="password" autoComplete="current-password" value={f.password} onChange={(e) => setF({ ...f, password: e.target.value })} error={errors.password} ket="Lupa password? Hubungi admin." />
        <Button type="submit" ikon={LogIn} memuat={memuat} className="w-full">Masuk</Button>
      </form>
      <p className="border-t border-garis/80 pt-4 text-center text-[13.5px] text-sekunder">
        Belum punya akun dari admin? <Link className="tautan font-semibold" to="/daftar">Daftar di sini</Link>
      </p>
      {demo && (
        <section className="rounded-xl border border-garis bg-kanvas/70 p-4">
          <div className="flex items-center justify-between gap-2">
            <h2 className="text-[13.5px]">Akun contoh</h2>
            <span className="rounded bg-white/55 px-2 py-0.5 font-mono text-[11.5px] font-semibold text-sekunder ring-1 ring-white/75">{SANDI_DEMO}</span>
          </div>
          <p className="mt-0.5 mb-3 text-[12px] text-sekunder">Pilih peran untuk mengisi kredensial demo secara instan.</p>
          <div className="grid grid-cols-3 gap-2">
            {AKUN_CONTOH.map(([role, email]) => (
              <Button
                key={email}
                kecil
                jenis="secondary"
                className={cx('justify-center', f.email === email && 'border-primary bg-pending-bg text-primary')}
                onClick={() => setF({ email, password: SANDI_DEMO })}
              >
                {role}
              </Button>
            ))}
          </div>
        </section>
      )}
    </Bingkai>
  )
}

export function FormPassword({ selesai, label = 'Simpan password' }) {
  const [f, setF] = useState({ password_lama: '', password: '', password_konfirmasi: '' })
  const { errors, memuat, kirim } = useKirim()
  const isi = (k) => ({ type: 'password', wajib: true, value: f[k], onChange: (e) => setF({ ...f, [k]: e.target.value }), error: errors[k] })
  return (
    <form
      noValidate className="space-y-4"
      onSubmit={async (e) => {
        e.preventDefault()
        const r = await kirim(() => api.put('/auth/password', f))
        if (r.ok) selesai(r.data)
      }}
    >
      <FormField label="Password saat ini" autoComplete="current-password" {...isi('password_lama')} />
      <FormField label="Password baru" autoComplete="new-password" ket="Minimal 8 karakter dan berbeda dari password sebelumnya." {...isi('password')} />
      <FormField label="Ulangi password baru" autoComplete="new-password" {...isi('password_konfirmasi')} />
      <Button type="submit" ikon={ShieldCheck} memuat={memuat} className="w-full">{label}</Button>
    </form>
  )
}

export function GantiPassword() {
  const { user, setUser, keluar } = useSesi()
  const toast = useToast()
  if (user === undefined) return null
  if (!user) return <Navigate to="/login" replace />
  if (!user.wajib_ganti_password) return <Navigate to="/" replace />
  return (
    <Bingkai judul="Ganti password" ket={`Masuk sebagai ${user.nama} (${user.email}).`}>
      <Alert nada="peringatan">
        <span className="inline-flex items-center gap-1.5 font-semibold"><KeyRound size={15} aria-hidden /> Password sementara aktif</span>
        <span className="mt-0.5 block">Buat password baru pribadi Anda sebelum melanjutkan ke aplikasi.</span>
      </Alert>
      <FormPassword label="Simpan dan masuk" selesai={(u) => { setUser(u); toast('Password sudah diganti.') }} />
      <button type="button" className="tautan self-start text-[13px]" onClick={keluar}>Keluar</button>
    </Bingkai>
  )
}
