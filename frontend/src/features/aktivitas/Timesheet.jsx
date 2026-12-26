import { CalendarCheck2, Clock, Layers } from 'lucide-react'
import { useState } from 'react'
import { Link } from 'react-router'
import { EmptyState, Halaman, Kartu, Muat, StatCard } from '../../components/ui'
import { fmtBulan, fmtJam, fmtTanggal, MAKS_MENIT_PER_HARI, seninDari, tambahHari } from '../../lib/aturan'
import { useData } from '../../lib/api'

const jumlah = (baris) => baris.reduce((n, x) => n + x.menit, 0)

export function Timesheet() {
  const d = useData('/timesheet')
  const [pilihan, setPilihan] = useState('')
  return (
    <Halaman judul="Timesheet" ket="Jumlah jam kegiatan dari jurnal yang sudah disetujui.">
      <Muat d={d}>
        {(data) => {
          if (!data.length) return <Kartu><EmptyState teks="Belum ada jurnal yang disetujui, jadi belum ada jam yang dihitung." /></Kartu>
          const daftarBulan = [...new Set(data.map((x) => x.tanggal.slice(0, 7)))].reverse()
          const bulan = pilihan || daftarBulan[0]
          const isi = data.filter((x) => x.tanggal.startsWith(bulan))
          const minggu = isi.reduce((m, x) => {
            (m[seninDari(x.tanggal)] ??= []).push(x)
            return m
          }, {})
          return (
            <>
              <div className="flex items-center gap-2.5">
                <label htmlFor="pilih-bulan" className="text-[13px] font-semibold text-sekunder">Periode bulan:</label>
                <select id="pilih-bulan" aria-label="Bulan" className="field w-auto" value={bulan} onChange={(e) => setPilihan(e.target.value)}>
                  {daftarBulan.map((b) => <option key={b} value={b}>{fmtBulan(b)}</option>)}
                </select>
              </div>
              <div className="grid grid-cols-2 gap-3 lg:grid-cols-3">
                <StatCard label={`Total ${fmtBulan(bulan)}`} nilai={fmtJam(jumlah(isi))} ikon={Clock} nada="primary" />
                <StatCard label="Hari terisi" nilai={isi.length} ket="jurnal disetujui" ikon={CalendarCheck2} nada="sukses" />
                <StatCard label="Total selama program" nilai={fmtJam(jumlah(data))} ikon={Layers} nada="primary" />
              </div>
              <div className="grid items-start gap-5 lg:grid-cols-2">
                {Object.entries(minggu).sort(([a], [b]) => b.localeCompare(a)).map(([senin, baris]) => (
                  <Kartu
                    key={senin}
                    judul={`${fmtTanggal(senin)} – ${fmtTanggal(tambahHari(senin, 4))}`}
                    aksi={<span className="rounded-full bg-pending-bg px-2.5 py-0.5 text-[12.5px] font-bold text-primary tabular-nums">{fmtJam(jumlah(baris))}</span>}
                  >
                    <ul className="divide-y divide-garis">
                      {baris.map((x) => (
                        <li key={x.tanggal} className="space-y-1.5 py-2.5 tabular-nums">
                          <div className="flex justify-between gap-3">
                            <Link className="tautan font-medium" to={`/jurnal?tanggal=${x.tanggal}`}>{fmtTanggal(x.tanggal, true)}</Link>
                            <span className="font-semibold text-teks">{fmtJam(x.menit)}</span>
                          </div>
                          <div className="h-1.5 overflow-hidden rounded-full bg-draft-bg" aria-hidden>
                            <div className="h-full rounded-full bg-primary/75" style={{ width: `${Math.min(100, Math.round((x.menit / (MAKS_MENIT_PER_HARI * 0.75)) * 100))}%` }} />
                          </div>
                        </li>
                      ))}
                    </ul>
                  </Kartu>
                ))}
              </div>
            </>
          )
        }}
      </Muat>
    </Halaman>
  )
}
