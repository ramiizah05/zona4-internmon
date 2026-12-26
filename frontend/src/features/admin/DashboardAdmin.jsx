import { CalendarClock, CheckCircle2, ChevronRight, FileClock, MapPinOff, Users } from 'lucide-react'
import { lazy, Suspense } from 'react'
import { Link } from 'react-router'
import { EmptyState, Halaman, Kartu, Muat, Rangka, StatCard } from '../../components/ui'
import { fmtTanggal } from '../../lib/aturan'
import { useData } from '../../lib/api'

const DashboardAnalitik = lazy(() => import('../evaluasi/DashboardAnalitik'))

function Antrian({ judul, ikon, data, kosong, tautan, utama, ket }) {
  return (
    <Kartu
      judul={judul}
      ikon={ikon}
      polos
      aksi={data.length > 0 && <span className="rounded-full bg-pending-bg px-2.5 py-0.5 text-[12px] font-bold text-primary tabular-nums">{data.length}</span>}
    >
      {data.length ? (
        <ul className="divide-y divide-garis">
          {data.map((x) => (
            <li key={x.id}>
              <Link to={tautan(x)} className="group flex items-center justify-between gap-3 px-5 py-3.5 transition-colors -outline-offset-2 hover:bg-pending-bg/40">
                <div className="min-w-0">
                  <span className="block truncate font-semibold text-teks group-hover:text-primary">{utama(x)}</span>
                  <span className="block truncate text-[12.5px] text-sekunder">{ket(x)}</span>
                </div>
                <ChevronRight size={16} className="flex-none text-sekunder transition-transform group-hover:translate-x-0.5 group-hover:text-primary" aria-hidden />
              </Link>
            </li>
          ))}
        </ul>
      ) : (
        <EmptyState teks={kosong} />
      )}
    </Kartu>
  )
}

export function DashboardAdmin() {
  const d = useData('/dashboard')
  return (
    <Halaman judul="Dashboard admin" ket="Yang perlu ditindaklanjuti, serta statistik kehadiran, lokasi, dan nilai peserta KP/TA.">
      <Muat d={d}>
        {(x) => (
            <>
              <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatCard label="Peserta aktif" nilai={x.aktif} ikon={Users} nada="primary" />
                <StatCard label="Belum ditempatkan" nilai={x.belum_ditempatkan.length} ikon={MapPinOff} nada={x.belum_ditempatkan.length ? 'revisi' : 'sukses'} />
                <StatCard label="Dokumen menunggu" nilai={x.dokumen_menunggu.length} ket="perlu diperiksa" ikon={FileClock} nada={x.dokumen_menunggu.length ? 'primary' : 'sukses'} />
                <StatCard label="Akan selesai" nilai={x.akan_selesai.length} ket="dalam 14 hari" ikon={CalendarClock} nada={x.akan_selesai.length ? 'revisi' : 'netral'} />
              </div>
              <div className="grid items-start gap-5 lg:grid-cols-2">
                <Antrian
                  judul="Belum ditempatkan" ikon={MapPinOff} data={x.belum_ditempatkan} kosong="Semua peserta aktif sudah ditempatkan."
                  tautan={(p) => `/peserta/${p.id}?tab=penempatan`} utama={(p) => p.nama} ket={(p) => `${p.jenis} · ${p.universitas}`}
                />
                <Antrian
                  judul="Dokumen menunggu verifikasi" ikon={FileClock} data={x.dokumen_menunggu} kosong="Tidak ada dokumen yang menunggu."
                  tautan={(v) => `/peserta/${v.peserta_id}?tab=dokumen`} utama={(v) => v.peserta} ket={(v) => v.jenis.replace('_', ' ')}
                />
                <Antrian
                  judul="Akan selesai" ikon={CalendarClock} data={x.akan_selesai} kosong="Belum ada program yang selesai dalam 14 hari."
                  tautan={(p) => `/peserta/${p.id}`} utama={(p) => p.nama} ket={(p) => `sampai ${fmtTanggal(p.penempatan.selesai)}`}
                />
                <Antrian
                  judul="Siap ditutup" ikon={CheckCircle2} data={x.siap_ditutup} kosong="Belum ada peserta yang semua syaratnya lengkap."
                  tautan={(p) => `/peserta/${p.id}`} utama={(p) => p.nama} ket={(p) => p.unit_kerja}
                />
              </div>
            </>
        )}
      </Muat>
      <Suspense fallback={<Rangka />}><DashboardAnalitik /></Suspense>
    </Halaman>
  )
}
