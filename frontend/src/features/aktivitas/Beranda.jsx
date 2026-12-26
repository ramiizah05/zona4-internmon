import { BookOpen, CalendarCheck2, CheckCircle2, Clock, LogIn, LogOut, TrendingUp } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import { CetakPresensi, masaMagang } from '../../components/Magang'
import { Alert, Button, ConfirmModal, cx, Halaman, Kartu, Muat, ProgressBar, StatusBadge, useKirim, useToast } from '../../components/ui'
import { fmtJam, fmtTanggal, hariIni, JAM_MASUK, TOLERANSI_MENIT, totalMenit, waktuServer } from '../../lib/aturan'
import { api, useData } from '../../lib/api'
import { usePosisi } from '../../lib/posisi'
import { useSesi } from '../../lib/sesi'
import { AreaAbsensi } from './AreaAbsensi'

function Absensi({ d, bisa }) {
  const toast = useToast()
  const [keluar, setKeluar] = useState(false)
  const { memuat, kirim } = useKirim()
  const [jam, setJam] = useState(() => waktuServer().jam)
  // Posisi hanya dibaca selama masih ada check-in atau check-out yang harus dilakukan hari ini.
  const perlu = bisa && !!d.data && (d.data.hari_ini ? !d.data.hari_ini.check_out : d.data.hari_kerja)
  const { posisi, ambil } = usePosisi(perlu)
  useEffect(() => {
    const t = setInterval(() => setJam(waktuServer().jam), 15000)
    return () => clearInterval(t)
  }, [])

  const masuk = async () => {
    const r = await kirim(async () => api.post('/absensi/check-in', await ambil()))
    if (r.ok) {
      toast(`Check-in ${r.data.check_in} tercatat.`)
      d.muatUlang()
    } else toast(r.error.message, 'error')
  }

  return (
    <Kartu judul="Absensi hari ini" ikon={Clock}>
      <Muat d={d} baris={3}>
        {(x) => (
          <div className="space-y-4">
            <div className="flex items-center justify-between gap-3 rounded-xl border border-garis bg-kanvas/80 px-4 py-3">
              <div>
                <p className="text-[12px] font-medium text-sekunder">Waktu server (WIB)</p>
                <p className="font-semibold text-teks">{fmtTanggal(hariIni(), true)}</p>
              </div>
              <p className="text-[28px] leading-9 font-bold text-primary tabular-nums">{jam}</p>
            </div>
            {bisa && <AreaAbsensi area={x.area} posisi={posisi} ambil={ambil} perlu={perlu} />}
            {x.hari_ini ? (
              <>
                <dl className="grid grid-cols-2 gap-3">
                  <div className="rounded-xl border border-garis bg-kanvas/50 p-3.5">
                    <dt className="text-[12px] font-medium text-sekunder">Jam masuk</dt>
                    <dd className="mt-1 flex flex-wrap items-center gap-2 text-[18px] font-bold tabular-nums">
                      {x.hari_ini.check_in} <StatusBadge status={x.hari_ini.status} />
                    </dd>
                  </div>
                  <div className="rounded-xl border border-garis bg-kanvas/50 p-3.5">
                    <dt className="text-[12px] font-medium text-sekunder">Jam pulang</dt>
                    <dd className="mt-1 text-[18px] font-bold tabular-nums">{x.hari_ini.check_out ?? '–'}</dd>
                  </div>
                </dl>
                {x.hari_ini.check_out ? (
                  <p className="flex items-center gap-2 rounded-lg bg-sukses-bg px-3 py-2 text-[13px] font-medium text-sukses">
                    <CheckCircle2 size={16} aria-hidden /> Absensi hari ini sudah lengkap.
                  </p>
                ) : (
                  <Button className="w-full" ikon={LogOut} disabled={!bisa} onClick={() => setKeluar(true)}>Check-out</Button>
                )}
              </>
            ) : x.hari_kerja ? (
              <>
                <Button className="h-11 w-full" ikon={LogIn} memuat={memuat} disabled={!bisa} onClick={masuk}>Check-in</Button>
                <p className="text-[12px] text-sekunder">Jam masuk {JAM_MASUK}, toleransi {TOLERANSI_MENIT} menit. Jam diambil otomatis dari server.</p>
              </>
            ) : (
              <p className="rounded-lg bg-kanvas px-3.5 py-2.5 text-sekunder">Hari ini bukan hari kerja, jadi tidak perlu absen.</p>
            )}
          </div>
        )}
      </Muat>
      {keluar && (
        <ConfirmModal
          judul="Check-out sekarang?" isi={<p>Jam pulang dicatat {jam} dan tidak bisa diubah sendiri.</p>} label="Check-out"
          jalankan={async () => {
            await api.post('/absensi/check-out', await ambil())
            toast('Check-out tercatat.')
            d.muatUlang()
          }}
          tutup={() => setKeluar(false)}
        />
      )}
    </Kartu>
  )
}

const TILE_REKAP = [
  ['Hadir', 'hadir', 'bg-sukses-bg/70 border-sukses-garis text-sukses'],
  ['Terlambat', 'terlambat', 'bg-revisi-bg/70 border-revisi-garis text-revisi'],
  ['Izin', 'izin', 'bg-pending-bg/70 border-pending-garis text-primary'],
  ['Sakit', 'sakit', 'bg-pending-bg/70 border-pending-garis text-primary'],
  ['Alpa', 'alpa', 'bg-bahaya-bg/70 border-bahaya-garis text-bahaya'],
  ['Tanpa check-out', 'belum_lengkap', 'bg-revisi-bg/70 border-revisi-garis text-revisi'],
]

export function Beranda() {
  const { user } = useSesi()
  const peserta = useData(`/peserta/${user.peserta_id}`)
  const absen = useData('/absensi')
  const jurnal = useData('/jurnal?sort=-tanggal&per_page=100')
  const milestone = useData('/milestone')
  const p = peserta.data
  const bisa = p?.status === 'aktif' && !!p.penempatan
  const hari = hariIni()

  return (
    <Halaman judul={`Halo, ${user.nama.split(' ')[0]}`} ket={p?.penempatan ? `${p.unit_kerja} · dibimbing ${p.pembimbing}. Masa magang ${masaMagang(p)}.` : undefined}>
      {p && !p.penempatan && <Alert nada="peringatan">Anda belum punya lokasi penugasan. Absensi dan jurnal aktif setelah admin menempatkan Anda.</Alert>}
      {p && p.status !== 'aktif' && <Alert>Program Anda sudah selesai. Data hanya bisa dibaca.</Alert>}
      {jurnal.data?.filter((j) => j.status === 'perlu_revisi').map((j) => (
        <Alert key={j.id} nada="peringatan">
          <p><strong>Jurnal {fmtTanggal(j.tanggal)} perlu revisi.</strong> {j.catatan_pembimbing}</p>
          <Link className="tautan mt-1 inline-block" to={`/jurnal?tanggal=${j.tanggal}`}>Perbaiki jurnal</Link>
        </Alert>
      ))}
      <div className="grid items-start gap-5 lg:grid-cols-2">
        <Absensi d={absen} bisa={bisa} />
        <div className="min-w-0 space-y-5">
          <Kartu judul="Jurnal hari ini" ikon={BookOpen}>
            <Muat d={jurnal} baris={3}>
              {(data) => {
                const j = data.find((x) => x.tanggal === hari)
                return (
                  <div className="space-y-4">
                    {j ? (
                      <div className="space-y-2.5 rounded-xl border border-garis bg-kanvas/60 p-3.5">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                          <StatusBadge status={j.status} />
                          <span className="text-[12.5px] font-semibold text-sekunder tabular-nums">{j.kegiatan.length} kegiatan · {fmtJam(totalMenit(j.kegiatan))}</span>
                        </div>
                        {j.kegiatan.slice(0, 2).map((k, i) => (
                          <p key={i} className="truncate text-[13px] text-teks">
                            <span className="font-semibold text-sekunder tabular-nums">{k.jam_mulai}</span> · {k.uraian}
                          </p>
                        ))}
                      </div>
                    ) : (
                      <p className="rounded-xl border border-dashed border-batas bg-kanvas/40 px-4 py-5 text-center text-sekunder">Belum ada catatan kegiatan hari ini.</p>
                    )}
                    <Link to="/jurnal" className="flex h-10 items-center justify-center rounded-xl border border-white/75 bg-white/50 font-semibold text-teks shadow-[0_2px_8px_rgb(11_55_96/0.06)] backdrop-blur-md transition-colors hover:border-white hover:bg-white/75">
                      {j ? 'Buka jurnal' : 'Isi jurnal'}
                    </Link>
                  </div>
                )
              }}
            </Muat>
          </Kartu>
          <Kartu judul="Rekap kehadiran" ikon={CalendarCheck2}>
            <Muat d={absen} baris={2}>
              {({ rekap }) => (
                <dl className="grid grid-cols-3 gap-2.5">
                  {TILE_REKAP.map(([label, kunci, warna]) => (
                    <div key={kunci} className={cx('flex flex-col justify-between rounded-xl border px-1 py-2.5 text-center', warna)}>
                      <dt className="text-[11.5px] font-semibold">{label}</dt>
                      <dd className="mt-0.5 text-[24px] leading-8 font-bold tabular-nums">{rekap[kunci]}</dd>
                    </div>
                  ))}
                </dl>
              )}
            </Muat>
            {absen.data?.rekap.belum_lengkap > 0 && <p className="mt-3 text-[12.5px] text-sekunder">Hari tanpa check-out belum dihitung hadir. Minta pembimbing mengoreksinya.</p>}
            {p?.penempatan && <div className="mt-4 border-t border-garis pt-4"><CetakPresensi p={p} /></div>}
          </Kartu>
          <Kartu judul="Progress" ikon={TrendingUp} aksi={<Link className="tautan text-[13px]" to="/progress">Semua milestone</Link>}>
            <Muat d={milestone} baris={2} kosong="Belum ada milestone.">
              {(data) => {
                const lanjut = data.find((m) => m.progress < 100)
                return (
                  <div className="space-y-3">
                    <ProgressBar label="Progress keseluruhan" nilai={Math.round(data.reduce((n, m) => n + m.progress, 0) / data.length)} />
                    {lanjut ? (
                      <div className="rounded-xl border border-garis bg-kanvas/60 px-3.5 py-2.5 text-[13px]">
                        <span className="text-sekunder">Target berikutnya: </span>
                        <strong className="font-semibold text-teks">{lanjut.judul}</strong>
                        <span className="block text-[12px] text-sekunder">Tenggat {fmtTanggal(lanjut.target_tanggal)}</span>
                      </div>
                    ) : (
                      <p className="text-[13px] font-medium text-sukses">Seluruh milestone telah mencapai 100%.</p>
                    )}
                  </div>
                )
              }}
            </Muat>
          </Kartu>
        </div>
      </div>
    </Halaman>
  )
}
