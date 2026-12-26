import { BarElement, CategoryScale, Chart, Legend, LinearScale, Tooltip } from 'chart.js'
import { Award, CalendarCheck2, Clock, MapPin, TrendingUp, Users } from 'lucide-react'
import { useState } from 'react'
import { Bar } from 'react-chartjs-2'
import { Avatar, EmptyState, Kartu, Muat, ProgressBar, StatCard } from '../../components/ui'
import { fmtAngka, fmtTanggal } from '../../lib/aturan'
import { query, useData } from '../../lib/api'

Chart.register(BarElement, CategoryScale, LinearScale, Tooltip, Legend)
Chart.defaults.font.family = "'Plus Jakarta Sans Variable', system-ui, sans-serif"
Chart.defaults.color = '#475569'
if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) Chart.defaults.animation = false

const SERI = [
  ['Hadir', '#157347', (x) => x.hadir],
  ['Terlambat', '#d97706', (x) => x.terlambat],
  ['Izin atau sakit', '#0b4f8a', (x) => x.izin + x.sakit],
  ['Alpa', '#b42318', (x) => x.alpa],
  ['Tanpa check-out', '#64748b', (x) => x.belum_lengkap],
]

function Tabel({ kepala, baris }) {
  return (
    <details className="mt-3 rounded-lg border border-garis/80 bg-kanvas/50 px-3.5 py-2">
      <summary className="tautan text-[13px]">Lihat sebagai tabel</summary>
      <div className="mt-2 overflow-x-auto">
        <table className="w-full text-left">
          <thead className="border-b border-garis text-[12px] text-sekunder">
            <tr>{kepala.map((k) => <th key={k} scope="col" className="py-1.5 pr-4 font-semibold">{k}</th>)}</tr>
          </thead>
          <tbody className="divide-y divide-garis">
            {baris.map((b) => <tr key={b[0]}>{b.map((v, i) => <td key={i} className="py-1.5 pr-4">{v}</td>)}</tr>)}
          </tbody>
        </table>
      </div>
    </details>
  )
}

function Grafik({ x }) {
  const minggu = x.per_minggu.map((m) => fmtTanggal(m.senin).replace(/ \d{4}$/, ''))
  return (
    <div className="grid items-start gap-5 lg:grid-cols-2">
      <Kartu judul="Kehadiran per minggu" ikon={CalendarCheck2} className="lg:col-span-2">
        {minggu.length ? (
          <>
            <div className="h-72">
              <Bar
                aria-label="Grafik batang bertumpuk jumlah hari hadir, terlambat, izin atau sakit, alpa, dan tanpa check-out per minggu" role="img"
                data={{
                  labels: minggu,
                  datasets: SERI.map(([label, warna, ambil]) => ({
                    label,
                    backgroundColor: warna,
                    data: x.per_minggu.map(ambil),
                    borderColor: '#fff',
                    borderWidth: { top: 2 },
                    borderRadius: 3,
                    maxBarThickness: 38,
                  })),
                }}
                options={{
                  maintainAspectRatio: false,
                  interaction: { mode: 'index', intersect: false },
                  scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#e2e8f0' }, title: { display: true, text: 'Hari-orang' } },
                  },
                  plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, boxHeight: 12, useBorderRadius: true, borderRadius: 3, padding: 16 } } },
                }}
              />
            </div>
            <Tabel kepala={['Minggu', ...SERI.map((s) => s[0])]} baris={x.per_minggu.map((m, i) => [minggu[i], ...SERI.map((s) => s[2](m))])} />
          </>
        ) : (
          <EmptyState teks="Belum ada data kehadiran untuk periode ini." />
        )}
      </Kartu>
      <Kartu judul="Peserta per lokasi penugasan" ikon={MapPin}>
        <div style={{ height: x.per_unit.length * 44 + 32 }}>
          <Bar
            aria-label="Grafik batang jumlah peserta per lokasi penugasan" role="img"
            data={{ labels: x.per_unit.map((u) => u.nama), datasets: [{ label: 'Peserta', data: x.per_unit.map((u) => u.jumlah), backgroundColor: '#0b4f8a', borderRadius: 5, maxBarThickness: 22 }] }}
            options={{
              indexAxis: 'y',
              maintainAspectRatio: false,
              layout: { padding: { left: 8, right: 8 } },
              plugins: { legend: { display: false } },
              scales: {
                x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(255,255,255,0.55)' } },
                y: {
                  grid: { display: false },
                  ticks: { autoSkip: false },
                  afterFit: (s) => { s.width = Math.max(s.width, 160) },
                },
              },
            }}
          />
        </div>
        <Tabel kepala={['Lokasi penugasan', 'Peserta']} baris={x.per_unit.map((u) => [u.nama, u.jumlah])} />
      </Kartu>
      <Kartu judul="Progress peserta aktif" ikon={TrendingUp}>
        {x.progress.length ? (
          <ul className="space-y-3">
            {x.progress.map((p) => (
              <li key={p.id} className="space-y-1.5 rounded-xl border border-garis/80 bg-kanvas/40 p-3">
                <div className="flex items-center justify-between gap-3">
                  <span className="flex min-w-0 items-center gap-2">
                    <Avatar nama={p.nama} foto={p.foto} />
                    <span className="truncate font-semibold text-teks">{p.nama}</span>
                  </span>
                  <span className="flex-none text-[12px] text-sekunder">{p.unit_kerja ?? 'Belum ditempatkan'}</span>
                </div>
                <ProgressBar label={`Progress ${p.nama}`} nilai={p.progress} />
              </li>
            ))}
          </ul>
        ) : (
          <EmptyState teks="Tidak ada peserta aktif pada periode ini." />
        )}
      </Kartu>
    </div>
  )
}

/** Bagian analitik di Dashboard admin. Dimuat terpisah karena Chart.js cukup besar. */
export default function DashboardAnalitik() {
  const [periode, setPeriode] = useState('')
  const daftarPeriode = useData('/periode?per_page=100&sort=-tanggal_mulai').data ?? []
  const d = useData(`/dashboard/analitik${query({ periode_id: periode })}`)
  return (
    <section aria-labelledby="analitik" className="space-y-5">
      <div className="flex flex-wrap items-center justify-between gap-3 pt-2">
        <h2 id="analitik" className="text-[18px] font-bold">Analitik</h2>
        <select aria-label="Periode" className="field w-auto" value={periode} onChange={(e) => setPeriode(e.target.value)}>
          <option value="">Semua periode</option>
          {daftarPeriode.map((p) => <option key={p.id} value={p.id}>{p.nama}</option>)}
        </select>
      </div>
      <Muat d={d}>
        {(x) => (
          <>
            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
              <StatCard label="Peserta" nilai={x.total} ket={`${x.aktif} aktif`} ikon={Users} nada="primary" />
              <StatCard label="Kehadiran" nilai={x.kehadiran.persen == null ? '–' : `${fmtAngka(x.kehadiran.persen)}%`} ket={`${x.kehadiran.alpa} alpa, ${x.kehadiran.terlambat} terlambat, ${x.kehadiran.belum_lengkap} tanpa check-out`} ikon={CalendarCheck2} nada="sukses" />
              <StatCard label="Jam kegiatan disetujui" nilai={fmtAngka(Math.round(x.menit / 60))} ikon={Clock} nada="primary" />
              <StatCard label="Rata-rata nilai akhir" nilai={x.rata_nilai == null ? '–' : fmtAngka(x.rata_nilai)} ket={`dari ${x.jumlah_nilai} penilaian final`} ikon={Award} nada="sukses" />
            </div>
            <Grafik x={x} />
          </>
        )}
      </Muat>
    </section>
  )
}
