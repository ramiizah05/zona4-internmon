import { AlertTriangle, Award, CalendarOff, ChevronRight, ClipboardCheck, Users } from 'lucide-react'
import { Link } from 'react-router'
import { Avatar, EmptyState, Halaman, Kartu, Muat, StatCard } from '../../components/ui'
import { fmtJam, fmtTanggal } from '../../lib/aturan'
import { useData } from '../../lib/api'

export function DashboardPembimbing() {
  const d = useData('/dashboard')
  return (
    <Halaman judul="Dashboard pembimbing" ket="Pantau antrian jurnal, izin peserta, dan indikator kehadiran bimbingan Anda.">
      <Muat d={d}>
        {(x) => (
          <>
            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
              <StatCard label="Bimbingan aktif" nilai={x.bimbingan} ikon={Users} nada="primary" />
              <StatCard label="Jurnal menunggu" nilai={x.antrian.length} ikon={ClipboardCheck} nada={x.antrian.length ? 'primary' : 'sukses'} />
              <StatCard label="Izin menunggu" nilai={x.izin_menunggu} ikon={CalendarOff} nada={x.izin_menunggu ? 'revisi' : 'netral'} ket={x.izin_menunggu > 0 && <Link className="tautan" to="/persetujuan-izin">Buka persetujuan</Link>} />
              <StatCard label="Belum dinilai" nilai={x.belum_dinilai} ikon={Award} nada={x.belum_dinilai ? 'revisi' : 'sukses'} />
            </div>
            <div className="grid items-start gap-5 lg:grid-cols-2">
              <Kartu
                judul="Antrian validasi"
                ikon={ClipboardCheck}
                polos
                aksi={x.antrian.length > 0 && <span className="rounded-full bg-pending-bg px-2.5 py-0.5 text-[12px] font-bold text-primary tabular-nums">{x.antrian.length}</span>}
              >
                {x.antrian.length ? (
                  <ul className="divide-y divide-garis">
                    {x.antrian.map((j) => (
                      <li key={j.id}>
                        <Link to={`/validasi?id=${j.id}`} className="group flex items-center gap-3 px-5 py-3.5 transition-colors -outline-offset-2 hover:bg-pending-bg/40">
                          <Avatar nama={j.peserta} foto={j.foto} />
                          <span className="min-w-0 flex-1">
                            <span className="block truncate font-semibold text-teks group-hover:text-primary">{j.peserta}</span>
                            <span className="block text-[12.5px] text-sekunder">{fmtTanggal(j.tanggal)} · {fmtJam(j.menit)}</span>
                          </span>
                          <ChevronRight size={16} className="flex-none text-sekunder transition-transform group-hover:translate-x-0.5 group-hover:text-primary" aria-hidden />
                        </Link>
                      </li>
                    ))}
                  </ul>
                ) : (
                  <EmptyState teks="Antrian kosong. Tidak ada jurnal yang menunggu." />
                )}
              </Kartu>
              <Kartu
                judul="Peserta perlu perhatian"
                ikon={AlertTriangle}
                polos
                aksi={x.perhatian.length > 0 && <span className="rounded-full bg-revisi-bg px-2.5 py-0.5 text-[12px] font-bold text-revisi tabular-nums">{x.perhatian.length}</span>}
              >
                {x.perhatian.length ? (
                  <ul className="divide-y divide-garis">
                    {x.perhatian.map((p) => (
                      <li key={p.id}>
                        <Link to={`/bimbingan/${p.id}`} className="group flex items-center justify-between gap-3 px-5 py-3.5 transition-colors -outline-offset-2 hover:bg-revisi-bg/40">
                          <div className="min-w-0 space-y-1">
                            <span className="block font-semibold text-teks group-hover:text-primary">{p.nama}</span>
                            <div className="flex flex-wrap gap-1.5">
                              {p.alasan.map((a) => (
                                <span key={a} className="rounded-md border border-revisi-garis bg-revisi-bg px-2 py-0.5 text-[11.5px] font-semibold text-revisi">{a}</span>
                              ))}
                            </div>
                          </div>
                          <ChevronRight size={16} className="flex-none text-sekunder group-hover:text-primary" aria-hidden />
                        </Link>
                      </li>
                    ))}
                  </ul>
                ) : (
                  <EmptyState teks="Tidak ada catatan kehadiran atau tenggat yang perlu ditindaklanjuti." />
                )}
              </Kartu>
            </div>
          </>
        )}
      </Muat>
    </Halaman>
  )
}
