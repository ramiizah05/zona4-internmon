import { Check, Clock, RotateCcw } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Avatar, Berkas, Button, ConfirmModal, cx, EmptyState, Halaman, Kartu, Muat, StatusBadge, useToast } from '../../components/ui'
import { api, useData } from '../../lib/api'
import { fmtJam, fmtTanggal } from '../../lib/aturan'
import { RiwayatJurnal } from './Jurnal'

function JamHadir({ j }) {
  const d = useData(`/absensi?peserta_id=${j.peserta_id}&dari=${j.tanggal}&sampai=${j.tanggal}`)
  const a = d.data?.hari[0]
  return (
    <div className="mt-2 flex flex-wrap gap-2 text-[12.5px]">
      <span className="inline-flex items-center gap-1.5 rounded-lg border border-garis bg-kanvas px-2.5 py-1 text-sekunder">
        Jam hadir:{' '}
        <strong className="font-semibold text-teks tabular-nums">
          {d.memuat ? '…' : a?.check_in ? `${a.check_in} – ${a.check_out ?? 'belum check-out'}` : 'tidak ada absensi'}
        </strong>
        {a?.status === 'alpa' && <Link className="tautan" to={`/bimbingan/${j.peserta_id}`}>Catat absensi</Link>}
      </span>
      <span className="inline-flex items-center gap-1.5 rounded-lg border border-pending-garis bg-pending-bg/70 px-2.5 py-1 text-primary">
        <Clock size={13} aria-hidden /> Jam kegiatan: <strong className="font-bold tabular-nums">{fmtJam(j.menit)}</strong>
      </span>
    </div>
  )
}

export function Validasi() {
  const d = useData('/jurnal?filter[status]=diajukan&sort=tanggal&per_page=100')
  const [params] = useSearchParams()
  const [pilih, setPilih] = useState(() => Number(params.get('id')) || null)
  const [revisi, setRevisi] = useState(false)
  const sibuk = useRef(false)
  const toast = useToast()
  const data = d.data ?? []
  const posisi = Math.max(0, data.findIndex((x) => x.id === pilih))
  const j = data[posisi]

  const lanjut = () => {
    setPilih(data[posisi + 1]?.id ?? data[posisi - 1]?.id ?? null)
    d.muatUlang()
  }
  const setujui = async () => {
    if (!j || sibuk.current) return
    sibuk.current = true
    try {
      await api.post(`/jurnal/${j.id}/validasi`, { status: 'disetujui' })
      toast(`Jurnal ${j.peserta} disetujui.`)
      lanjut()
    } catch (e) {
      toast(e.message, 'error')
    } finally {
      sibuk.current = false
    }
  }

  useEffect(() => {
    const tombol = (e) => {
      if (e.ctrlKey || e.metaKey || e.altKey || e.repeat || document.querySelector('dialog[open]')) return
      if (e.target.closest('input, textarea, select')) return
      const k = e.key.toLowerCase()
      if (k === 'j' || k === 'k') {
        const x = data[Math.min(data.length - 1, Math.max(0, posisi + (k === 'j' ? 1 : -1)))]
        if (x) {
          setPilih(x.id)
          document.querySelector(`[data-antrian="${x.id}"]`)?.focus()
        }
      } else if (e.key === 'Enter' && (e.target.dataset.antrian || !e.target.closest('button, a'))) {
        e.preventDefault()
        setujui()
      }
    }
    window.addEventListener('keydown', tombol)
    return () => window.removeEventListener('keydown', tombol)
  })

  return (
    <Halaman
      judul="Validasi jurnal"
      ket={<span className="hidden lg:inline">Pintasan keyboard: <kbd className="rounded border border-white/75 bg-white/55 px-1.5 py-0.5 text-[11.5px] font-semibold">J</kbd> / <kbd className="rounded border border-white/75 bg-white/55 px-1.5 py-0.5 text-[11.5px] font-semibold">K</kbd> pindah antrian, <kbd className="rounded border border-white/75 bg-white/55 px-1.5 py-0.5 text-[11.5px] font-semibold">Enter</kbd> setujui.</span>}
    >
      <Muat d={d}>
        {() => (!j ? (
          <Kartu><EmptyState teks="Antrian kosong. Semua jurnal yang diajukan sudah divalidasi." /></Kartu>
        ) : (
          <div className="grid items-start gap-5 lg:grid-cols-[19rem_minmax(0,1fr)]">
            <Kartu judul={`Antrian (${data.length})`} polos>
              <ul className="max-h-72 divide-y divide-garis overflow-y-auto lg:max-h-[32rem]">
                {data.map((x) => (
                  <li key={x.id}>
                    <button
                      type="button"
                      data-antrian={x.id}
                      aria-current={x.id === j.id || undefined}
                      onClick={() => setPilih(x.id)}
                      className={cx(
                        'flex w-full items-center gap-3 px-4 py-3 text-left transition-colors -outline-offset-2 hover:bg-kanvas',
                        x.id === j.id && 'bg-pending-bg shadow-[inset_3px_0_0_var(--color-primary)]',
                      )}
                    >
                      <Avatar nama={x.peserta} foto={x.foto} />
                      <span className="min-w-0 flex-1">
                        <span className="block truncate font-semibold text-teks">{x.peserta}</span>
                        <span className="block text-[12px] text-sekunder">{fmtTanggal(x.tanggal, true)} · {fmtJam(x.menit)}</span>
                      </span>
                    </button>
                  </li>
                ))}
              </ul>
            </Kartu>
            <Kartu
              judul={(
                <span className="inline-flex items-center gap-2.5">
                  <Avatar nama={j.peserta} foto={j.foto} />
                  <span>{j.peserta}</span>
                </span>
              )}
              aksi={<StatusBadge status={j.status} />}
            >
              <div className="space-y-5">
                <div>
                  <p className="font-semibold text-teks">{fmtTanggal(j.tanggal, true)}</p>
                  <JamHadir key={j.id} j={j} />
                </div>
                <ul className="space-y-2.5">
                  {j.kegiatan.map((k, i) => (
                    <li key={i} className="grid gap-x-4 gap-y-1 rounded-xl border border-garis bg-kanvas/40 p-3.5 sm:grid-cols-[7.5rem_minmax(0,1fr)]">
                      <span className="font-bold text-primary tabular-nums">{k.jam_mulai} – {k.jam_selesai}</span>
                      <span className="break-words text-teks">
                        {k.uraian}
                        {k.milestone && <span className="mt-1 block text-[12px] font-medium text-sekunder">Milestone: {k.milestone}</span>}
                      </span>
                    </li>
                  ))}
                </ul>
                {j.lampiran.length > 0 && (
                  <div className="space-y-2">
                    <p className="text-[12px] font-semibold text-sekunder">Lampiran berkas</p>
                    <ul className="flex flex-wrap gap-2">{j.lampiran.map((f) => <li key={f.id}><Berkas file={f} /></li>)}</ul>
                  </div>
                )}
                {j.riwayat.length > 1 && <RiwayatJurnal riwayat={j.riwayat} />}
                <div className="flex flex-wrap gap-2 border-t border-garis pt-4">
                  <Button ikon={Check} onClick={setujui}>Setujui</Button>
                  <Button jenis="secondary" ikon={RotateCcw} onClick={() => setRevisi(true)}>Minta revisi</Button>
                </div>
              </div>
            </Kartu>
          </div>
        ))}
      </Muat>
      {revisi && j && (
        <ConfirmModal
          judul="Minta revisi" isi={<p>Jurnal {j.peserta}, {fmtTanggal(j.tanggal)}.</p>} label="Kirim revisi" catatan labelCatatan="Catatan untuk peserta"
          jalankan={(catatan) => api.post(`/jurnal/${j.id}/validasi`, { status: 'perlu_revisi', catatan }).then(() => { toast('Permintaan revisi dikirim.'); lanjut() })}
          tutup={() => setRevisi(false)}
        />
      )}
    </Halaman>
  )
}
