import { ClockAlert, FileQuestion, ServerCrash, ShieldAlert, UserX } from 'lucide-react'
import { useNavigate, useSearchParams } from 'react-router'
import { Button } from '../../components/ui'

function Pesan({ kode, ikon: Ikon, nada = 'bg-pending-bg text-primary', judul, isi, tombol, aksi }) {
  return (
    <div className="grid min-h-[72dvh] place-items-center p-6 text-center">
      <div className="kaca-tebal w-full max-w-md rounded-2xl p-8">
        <span className={`mx-auto grid size-14 place-items-center rounded-2xl ${nada}`} aria-hidden>
          <Ikon size={26} />
        </span>
        {kode && <p className="mt-3 text-[13px] font-bold tracking-widest text-primary uppercase">Galat {kode}</p>}
        <h1 className="mt-1.5">{judul}</h1>
        <p className="mt-2 mb-6 text-sekunder">{isi}</p>
        <Button onClick={aksi}>{tombol}</Button>
      </div>
    </div>
  )
}

export function TidakBerhak() {
  const n = useNavigate()
  return <Pesan kode="403" ikon={ShieldAlert} nada="bg-revisi-bg text-revisi" judul="Anda tidak berhak membuka halaman ini" isi="Halaman ini hanya tersedia untuk peran pengguna yang berbeda." tombol="Kembali ke beranda" aksi={() => n('/')} />
}
export function TidakDitemukan() {
  const n = useNavigate()
  return <Pesan kode="404" ikon={FileQuestion} judul="Halaman tidak ditemukan" isi="Alamatnya mungkin salah ketik atau halamannya sudah dipindahkan." tombol="Kembali ke beranda" aksi={() => n('/')} />
}
export function KesalahanServer() {
  return <Pesan kode="500" ikon={ServerCrash} nada="bg-bahaya-bg text-bahaya" judul="Ada kesalahan di server" isi="Data Anda tidak berubah. Coba muat ulang halaman ini." tombol="Coba lagi" aksi={() => (window.location.pathname === '/500' ? window.location.assign('/') : window.location.reload())} />
}
export function SesiHabis() {
  const n = useNavigate()
  const [q] = useSearchParams()
  return <Pesan ikon={ClockAlert} nada="bg-revisi-bg text-revisi" judul="Sesi Anda habis" isi="Login lagi untuk melanjutkan. Anda akan dikembalikan ke halaman terakhir." tombol="Login lagi" aksi={() => n(`/login?lanjut=${encodeURIComponent(q.get('lanjut') || '/')}`)} />
}
export function AkunNonaktif() {
  const n = useNavigate()
  return <Pesan ikon={UserX} nada="bg-bahaya-bg text-bahaya" judul="Akun Anda nonaktif" isi="Hubungi admin untuk mengaktifkannya kembali." tombol="Kembali ke login" aksi={() => n('/login')} />
}
