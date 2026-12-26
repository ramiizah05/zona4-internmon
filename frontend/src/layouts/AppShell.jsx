import {
  Bell, BookOpen, Building2, CalendarDays, CalendarOff, ClipboardCheck, Clock, FileText, FolderOpen, LayoutDashboard, LogOut, MapPin, Menu, Sparkles, TrendingUp,
  UserCog, UserRound, Users, X,
} from 'lucide-react'
import { useEffect, useState } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router'
import logo from '../assets/logo_pertamina.png'
import { Avatar, cx } from '../components/ui'
import { useDemo } from '../lib/api'
import { useSesi } from '../lib/sesi'

const MENU = {
  admin: [['/', 'Dashboard', LayoutDashboard], ['/peserta', 'Peserta', Users], ['/lokasi', 'Lokasi penugasan', MapPin], ['/periode', 'Periode', CalendarDays], ['/master', 'Master data', Building2], ['/pengguna', 'Pengguna dan role', UserCog], ['/laporan', 'Laporan', FileText]],
  pembimbing: [['/', 'Dashboard', LayoutDashboard], ['/validasi', 'Validasi jurnal', ClipboardCheck], ['/persetujuan-izin', 'Persetujuan izin', CalendarOff], ['/bimbingan', 'Peserta bimbingan', Users], ['/laporan', 'Laporan', FileText]],
  peserta: [['/', 'Beranda', LayoutDashboard], ['/jurnal', 'Jurnal', BookOpen], ['/progress', 'Progress', TrendingUp], ['/izin', 'Izin', CalendarOff], ['/timesheet', 'Timesheet', Clock], ['/dokumen', 'Dokumen dan hasil', FolderOpen]],
}
export const ROLE = { admin: 'Admin', pembimbing: 'Pembimbing lapangan', peserta: 'Peserta KP/TA' }

export const Logo = () => (
  <span className="flex min-w-0 flex-col items-start gap-1.5">
    <img src={logo} alt="Pertamina Hulu Rokan" className="h-9 w-auto object-contain lg:h-10" />
    <span className="flex items-center gap-1.5">
      <span className="text-[13.5px] leading-5 font-bold tracking-[-0.01em] whitespace-nowrap text-teks">Zona4 Internmon</span>
      <span className="rounded-md bg-pending-bg px-1.5 py-0.5 text-[10.5px] leading-none font-semibold text-primary ring-1 ring-inset ring-white/70">PHR</span>
    </span>
  </span>
)

export function CahayaLatar() {
  return (
    <div aria-hidden className="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
      <div className="absolute -top-24 -left-16 size-96 rounded-full bg-sky-400/28 blur-3xl" />
      <div className="absolute top-1/4 right-[-5rem] size-[28rem] rounded-full bg-[#6ab038]/20 blur-3xl" />
      <div className="absolute bottom-[-6rem] left-1/3 size-[26rem] rounded-full bg-[#0b4f8a]/20 blur-3xl" />
    </div>
  )
}

// Kapsul menu HP: ikon saja, yang aktif diberi oval di dalamnya.
const tombolKapsul = (aktif) => cx(
  'flex h-12 items-center justify-center rounded-full transition-[background-color,color,transform] duration-200 -outline-offset-2 active:scale-92',
  aktif ? 'bg-primary/12 text-primary' : 'text-sekunder',
)

export default function AppShell() {
  const { user, notif, keluar } = useSesi()
  const demo = useDemo()
  const [buka, setBuka] = useState(false)
  const lokasi = useLocation()
  useEffect(() => setBuka(false), [lokasi.pathname])
  const menu = MENU[user.role]
  const peserta = user.role === 'peserta'
  // Peserta membuka sisanya lewat Profil; role lain lewat tombol menu di ujung kapsul.
  const bawah = peserta ? [...menu.slice(0, 4), ['/profil', 'Profil', UserRound]] : menu.slice(0, 4)
  const diMenuLain = menu.slice(4).some(([ke]) => lokasi.pathname.startsWith(ke))

  return (
    <div className="relative min-h-dvh lg:pl-64">
      <CahayaLatar />
      <a href="#isi" className="sr-only z-50 rounded-lg bg-primary px-4 py-2.5 font-semibold text-white shadow-modal focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Lewati ke isi</a>
      {buka && <button type="button" aria-label="Tutup menu" onClick={() => setBuka(false)} className="fixed inset-0 z-30 bg-slate-900/30 backdrop-blur-xs lg:hidden" />}

      <aside className={cx('kaca-nav fixed inset-y-0 left-0 z-40 w-64 flex-col border-r border-white/75 shadow-[4px_0_28px_rgb(11_55_96/0.08)]', buka ? 'flex' : 'hidden lg:flex')}>
        <div className="pita-pertamina h-1 w-full flex-none" aria-hidden />
        <div className="flex items-start justify-between border-b border-white/55 px-4 pt-4 pb-3.5">
          <Logo />
          <button type="button" aria-label="Tutup menu" onClick={() => setBuka(false)} className="rounded-lg p-1.5 text-sekunder hover:bg-white/55 hover:text-teks lg:hidden"><X size={18} /></button>
        </div>

        <div className="px-4 pt-3.5 pb-1">
          <p className="text-[11px] font-semibold tracking-[0.07em] text-sekunder uppercase">
            {ROLE[user.role]}{user.unit_kerja ? ` · ${user.unit_kerja}` : ''}
          </p>
        </div>

        <nav aria-label="Menu utama" className="flex-1 space-y-1 overflow-y-auto px-3 py-2">
          {menu.map(([ke, teks, Ikon]) => (
            <NavLink
              key={ke}
              to={ke}
              end={ke === '/'}
              className={({ isActive }) => cx(
                'flex h-10 items-center gap-3 rounded-xl px-3 text-[13.5px] transition-colors',
                isActive
                  ? 'bg-white/65 font-bold text-primary shadow-[0_2px_10px_rgb(11_79_138/0.08),inset_3px_0_0_var(--color-primary)] ring-1 ring-white/80'
                  : 'font-medium text-sekunder hover:bg-white/42 hover:text-teks',
              )}
            >
              <Ikon size={18} aria-hidden />
              {teks}
            </NavLink>
          ))}
        </nav>

        {demo && (
          <div className="mx-3 mb-3 rounded-xl border border-white/70 bg-white/42 p-3 backdrop-blur-md">
            <p className="flex items-center gap-1.5 text-[11.5px] font-semibold text-primary">
              <Sparkles size={13} aria-hidden /> Mode demo
            </p>
            <p className="mt-0.5 text-[11.5px] leading-[16px] text-sekunder">Semua nama dan angka adalah data contoh.</p>
          </div>
        )}
      </aside>

      <header className="kaca-nav sticky top-0 z-20 flex h-14 items-center gap-2 border-b border-white/75 px-4 shadow-[0_4px_20px_rgb(11_55_96/0.06)] lg:h-16 lg:px-6">
        <img src={logo} alt="Pertamina Hulu Rokan" className="h-7 max-w-28 min-w-0 object-contain object-left lg:hidden" />
        <span className="hidden text-[13.5px] font-bold whitespace-nowrap text-teks sm:block lg:hidden">Zona4 Internmon</span>
        <span className="hidden items-center gap-2 text-[12.5px] font-semibold text-sekunder lg:inline-flex">
          <span className="size-2 rounded-full bg-primary" aria-hidden />
          PT Pertamina Hulu Rokan · Regional 1 Zona 4 Prabumulih
        </span>
        <span className="flex-1" />
        <NavLink
          to="/notifikasi"
          aria-label={`Notifikasi, ${notif} belum dibaca`}
          className="relative rounded-xl p-2.5 text-sekunder transition-colors hover:bg-white/55 hover:text-teks"
        >
          <Bell size={20} />
          {notif > 0 && <span className="absolute top-1 right-1 min-w-[18px] rounded-full bg-bahaya px-1 text-center text-[11px] leading-[18px] font-bold text-white ring-2 ring-white/80">{notif}</span>}
        </NavLink>
        <NavLink
          to="/profil"
          aria-label="Profil"
          className="flex items-center gap-2.5 rounded-xl border border-transparent px-2 py-1 transition-colors hover:border-white/75 hover:bg-white/52"
        >
          <Avatar nama={user.nama} foto={user.foto} />
          <span className="hidden leading-tight sm:block">
            <span className="block text-[13.5px] font-semibold text-teks">{user.nama}</span>
            <span className="block text-[11.5px] text-sekunder">{ROLE[user.role]}</span>
          </span>
        </NavLink>
        <button type="button" onClick={keluar} aria-label="Keluar" title="Keluar" className="hidden rounded-xl p-2.5 text-sekunder transition-colors hover:bg-bahaya-bg hover:text-bahaya lg:inline-flex"><LogOut size={18} /></button>
      </header>

      <main id="isi" className="mx-auto max-w-[1184px] p-4 pb-[calc(6.5rem+env(safe-area-inset-bottom))] lg:p-6">
        <Outlet />
      </main>

      <nav aria-label="Menu bawah" className="kaca-tebal fixed inset-x-5 bottom-[max(0.875rem,env(safe-area-inset-bottom))] z-20 mx-auto grid max-w-sm grid-cols-5 rounded-full p-1.5 lg:hidden">
        {bawah.map(([ke, teks, Ikon]) => (
          <NavLink key={ke} to={ke} end={ke === '/'} aria-label={teks} title={teks} className={({ isActive }) => tombolKapsul(isActive)}>
            {({ isActive }) => <Ikon size={23} strokeWidth={isActive ? 2.5 : 2} aria-hidden />}
          </NavLink>
        ))}
        {!peserta && (
          <button type="button" aria-label="Buka menu" title="Menu lengkap" aria-expanded={buka} onClick={() => setBuka(true)} className={tombolKapsul(diMenuLain)}>
            <Menu size={23} strokeWidth={diMenuLain ? 2.5 : 2} aria-hidden />
          </button>
        )}
      </nav>
    </div>
  )
}
