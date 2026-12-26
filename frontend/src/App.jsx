import { Component, Suspense } from 'react'
import { Navigate, Outlet, Route, Routes, useLocation } from 'react-router'
import { Rangka } from './components/ui'
import { DashboardAdmin } from './features/admin/DashboardAdmin'
import { DaftarPeserta } from './features/admin/DaftarPeserta'
import { DetailPeserta } from './features/admin/DetailPeserta'
import { Lokasi } from './features/admin/Lokasi'
import { MasterData } from './features/admin/MasterData'
import { Pengguna } from './features/admin/Pengguna'
import { Periode } from './features/admin/Periode'
import { Daftar } from './features/akun/Daftar'
import { GantiPassword, Login } from './features/akun/Masuk'
import { Notifikasi } from './features/akun/Notifikasi'
import { Profil } from './features/akun/Profil'
import { AkunNonaktif, KesalahanServer, SesiHabis, TidakBerhak, TidakDitemukan } from './features/akun/Sistem'
import { Beranda } from './features/aktivitas/Beranda'
import { Izin, PersetujuanIzin } from './features/aktivitas/Izin'
import { Jurnal } from './features/aktivitas/Jurnal'
import { Progress } from './features/aktivitas/Progress'
import { Timesheet } from './features/aktivitas/Timesheet'
import { Validasi } from './features/aktivitas/Validasi'
import { DetailBimbingan, PesertaBimbingan } from './features/evaluasi/Bimbingan'
import { DashboardPembimbing } from './features/evaluasi/DashboardPembimbing'
import { DokumenHasil } from './features/evaluasi/DokumenHasil'
import { Laporan } from './features/evaluasi/Laporan'
import { Penilaian } from './features/evaluasi/Penilaian'
import { useSesi } from './lib/sesi'
import AppShell from './layouts/AppShell'

class BatasError extends Component {
  state = { error: false }
  static getDerivedStateFromError() {
    return { error: true }
  }
  render() {
    return this.state.error ? <KesalahanServer /> : this.props.children
  }
}

function PerluLogin() {
  const { user, putus } = useSesi()
  const l = useLocation()
  if (user === undefined) return <Rangka />
  if (!user) {
    if (putus === 'nonaktif') return <Navigate to="/akun-nonaktif" replace />
    const tujuan = putus === 'habis' ? '/sesi-habis' : '/login'
    return <Navigate to={l.pathname === '/' ? tujuan : `${tujuan}?lanjut=${encodeURIComponent(l.pathname + l.search)}`} replace />
  }
  if (user.wajib_ganti_password) return <Navigate to="/ganti-password" replace />
  return <AppShell />
}

function Untuk({ role }) {
  const { user } = useSesi()
  return role.split(' ').includes(user.role) ? <Outlet /> : <TidakBerhak />
}

const BERANDA = { admin: DashboardAdmin, pembimbing: DashboardPembimbing, peserta: Beranda }
function Depan() {
  const B = BERANDA[useSesi().user.role]
  return <B />
}

export default function App() {
  return (
    <BatasError>
      <Suspense fallback={<Rangka />}>
        <Routes>
          <Route path="/login" element={<Login />} />
          <Route path="/daftar" element={<Daftar />} />
          <Route path="/ganti-password" element={<GantiPassword />} />
          <Route path="/sesi-habis" element={<SesiHabis />} />
          <Route path="/akun-nonaktif" element={<AkunNonaktif />} />
          <Route path="/500" element={<KesalahanServer />} />
          <Route element={<PerluLogin />}>
            <Route index element={<Depan />} />
            <Route path="/notifikasi" element={<Notifikasi />} />
            <Route path="/profil" element={<Profil />} />
            <Route element={<Untuk role="admin" />}>
              <Route path="/peserta" element={<DaftarPeserta />} />
              <Route path="/peserta/:id" element={<DetailPeserta />} />
              <Route path="/lokasi" element={<Lokasi />} />
              <Route path="/master" element={<MasterData />} />
              <Route path="/periode" element={<Periode />} />
              <Route path="/pengguna" element={<Pengguna />} />
            </Route>
            <Route element={<Untuk role="peserta" />}>
              <Route path="/jurnal" element={<Jurnal />} />
              <Route path="/timesheet" element={<Timesheet />} />
              <Route path="/progress" element={<Progress />} />
              <Route path="/izin" element={<Izin />} />
              <Route path="/dokumen" element={<DokumenHasil />} />
            </Route>
            <Route element={<Untuk role="pembimbing" />}>
              <Route path="/validasi" element={<Validasi />} />
              <Route path="/persetujuan-izin" element={<PersetujuanIzin />} />
              <Route path="/bimbingan" element={<PesertaBimbingan />} />
              <Route path="/bimbingan/:id" element={<DetailBimbingan />} />
              <Route path="/bimbingan/:id/penilaian" element={<Penilaian />} />
            </Route>
            <Route element={<Untuk role="admin pembimbing" />}>
              <Route path="/laporan" element={<Laporan />} />
            </Route>
            <Route path="*" element={<TidakDitemukan />} />
          </Route>
        </Routes>
      </Suspense>
    </BatasError>
  )
}
