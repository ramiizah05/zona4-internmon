import {
  AlertTriangle, ArrowUpDown, CheckCircle2, ChevronDown, ChevronLeft, ChevronRight, ChevronUp, Eye, EyeOff, FileText, Inbox, Info, Loader2, Printer, Search, Upload, X,
} from 'lucide-react'
import { createContext, useCallback, useContext, useEffect, useId, useRef, useState } from 'react'
import { api } from '../lib/api'

export const cx = (...k) => k.filter(Boolean).join(' ')

const TOMBOL = {
  primary: 'border border-white/25 bg-[linear-gradient(180deg,rgb(14_98_170/0.92)_0%,rgb(11_79_138/0.96)_100%)] text-white shadow-[0_4px_14px_rgb(11_79_138/0.26),inset_0_1px_0_rgb(255_255_255/0.35)] hover:bg-primary-hover active:scale-[0.99]',
  secondary: 'border border-white/75 bg-white/48 text-teks backdrop-blur-md shadow-[0_2px_8px_rgb(11_55_96/0.06),inset_0_1px_0_rgb(255_255_255/0.85)] hover:border-white hover:bg-white/72 active:scale-[0.99]',
  ghost: 'text-primary hover:bg-white/50 active:bg-white/65',
  danger: 'border border-white/20 bg-bahaya/92 text-white shadow-[0_4px_14px_rgb(180_35_24/0.25),inset_0_1px_0_rgb(255_255_255/0.3)] hover:bg-[#911b12] active:scale-[0.99]',
}
export function Button({ jenis = 'primary', kecil, memuat, ikon: Ikon, className, children, disabled, type = 'button', ...p }) {
  return (
    <button
      type={type}
      disabled={disabled || memuat}
      aria-busy={memuat || undefined}
      className={cx(
        'inline-flex items-center justify-center gap-2 rounded-lg font-semibold whitespace-nowrap transition-[background-color,border-color,color,box-shadow,transform] duration-150 disabled:cursor-not-allowed',
        kecil ? 'h-8 px-3 text-[12px]' : 'h-10 px-4 text-[13.5px]',
        disabled && !memuat ? 'border border-garis bg-draft-bg text-nonaktif shadow-none' : TOMBOL[jenis],
        className,
      )}
      {...p}
    >
      {memuat ? <Loader2 size={16} className="animate-spin" /> : Ikon && <Ikon size={16} aria-hidden />}
      {children}
    </button>
  )
}

export function Kartu({ judul, ket, ikon: Ikon, aksi, className, children, polos }) {
  return (
    <section className={cx('kaca min-w-0 overflow-hidden rounded-2xl', className)}>
      {judul && (
        <header className="flex flex-wrap items-center justify-between gap-2.5 border-b border-white/55 bg-white/25 px-5 py-3.5">
          <div className="flex min-w-0 items-center gap-2.5">
            {Ikon && (
              <span className="grid size-7 flex-none place-items-center rounded-lg bg-pending-bg text-primary ring-1 ring-inset ring-white/70" aria-hidden>
                <Ikon size={15} />
              </span>
            )}
            <div className="min-w-0">
              <h2>{judul}</h2>
              {ket && <p className="text-[12px] leading-[18px] text-sekunder">{ket}</p>}
            </div>
          </div>
          {aksi}
        </header>
      )}
      <div className={polos ? '' : 'p-5'}>{children}</div>
    </section>
  )
}

export function Halaman({ judul, ket, aksi, children }) {
  useEffect(() => {
    document.title = `${judul} · Zona4 Internmon`
  }, [judul])
  return (
    <div className="space-y-5">
      <div className="kaca flex flex-wrap items-center justify-between gap-3 rounded-2xl border-l-4 border-l-primary px-5 py-4">
        <div className="min-w-0">
          <h1>{judul}</h1>
          {ket && <p className="mt-1 max-w-prose text-[13.5px] leading-5 text-sekunder">{ket}</p>}
        </div>
        {aksi && <div className="flex flex-wrap items-center gap-2">{aksi}</div>}
      </div>
      {children}
    </div>
  )
}

const ABU = 'bg-draft-bg text-sekunder border-batas/70'
const BIRU = 'bg-pending-bg text-primary border-pending-garis'
const KUNING = 'bg-revisi-bg text-revisi border-revisi-garis'
const HIJAU = 'bg-sukses-bg text-sukses border-sukses-garis'
const MERAH = 'bg-bahaya-bg text-bahaya border-bahaya-garis'
export const STATUS = {
  draft: ['Draft', ABU], diajukan: ['Menunggu', BIRU], perlu_revisi: ['Perlu revisi', KUNING], disetujui: ['Disetujui', HIJAU],
  diterima: ['Diterima', HIJAU], ditolak: ['Ditolak', MERAH],
  hadir: ['Hadir', HIJAU], terlambat: ['Terlambat', KUNING], izin: ['Izin', BIRU], sakit: ['Sakit', BIRU], alpa: ['Alpa', MERAH], belum_lengkap: ['Tanpa check-out', KUNING],
  aktif: ['Aktif', HIJAU], selesai: ['Selesai', ABU], diarsipkan: ['Diarsipkan', ABU], nonaktif: ['Nonaktif', ABU],
  diunggah: ['Menunggu', BIRU], diverifikasi: ['Terverifikasi', HIJAU],
  akan_datang: ['Akan datang', BIRU], berjalan: ['Berjalan', HIJAU], difinalisasi: ['Final', HIJAU], lewat: ['Lewat tenggat', MERAH],
  belum_ditempatkan: ['Belum ditempatkan', KUNING],
}
export function StatusBadge({ status }) {
  const [teks, warna] = STATUS[status] ?? [status, ABU]
  return (
    <span className={cx('inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[12px] leading-[18px] font-semibold whitespace-nowrap', warna)}>
      <span className="size-1.5 rounded-full bg-current" aria-hidden />
      {teks}
    </span>
  )
}

const AKSEN_STAT = {
  primary: ['border-white/75 bg-[linear-gradient(145deg,rgb(255_255_255/0.58)_0%,rgb(209_232_255/0.40)_100%)] backdrop-blur-lg', 'bg-pending-bg text-primary ring-white/75'],
  sukses: ['border-white/75 bg-[linear-gradient(145deg,rgb(255_255_255/0.58)_0%,rgb(205_245_222/0.40)_100%)] backdrop-blur-lg', 'bg-sukses-bg text-sukses ring-white/75'],
  revisi: ['border-white/75 bg-[linear-gradient(145deg,rgb(255_255_255/0.58)_0%,rgb(254_240_195/0.44)_100%)] backdrop-blur-lg', 'bg-revisi-bg text-revisi ring-white/75'],
  bahaya: ['border-white/75 bg-[linear-gradient(145deg,rgb(255_255_255/0.58)_0%,rgb(254_218_218/0.44)_100%)] backdrop-blur-lg', 'bg-bahaya-bg text-bahaya ring-white/75'],
  netral: ['kaca', 'bg-white/45 text-sekunder ring-white/75'],
}
export function StatCard({ label, nilai, ket, ikon: Ikon, nada = 'primary' }) {
  const [kartu, lencana] = AKSEN_STAT[nada] ?? AKSEN_STAT.primary
  return (
    <div className={cx('min-w-0 rounded-2xl border p-4 shadow-kartu', kartu)}>
      <div className="flex items-start justify-between gap-2">
        <p className="text-[13px] leading-5 font-medium text-sekunder">{label}</p>
        {Ikon && (
          <span className={cx('grid size-8 flex-none place-items-center rounded-lg ring-1 ring-inset', lencana)} aria-hidden>
            <Ikon size={16} />
          </span>
        )}
      </div>
      <p className="mt-1.5 text-[28px] leading-9 font-bold tracking-[-0.02em] text-teks tabular-nums">{nilai}</p>
      {ket && <p className="mt-1 text-[12px] leading-[18px] text-sekunder">{ket}</p>}
    </div>
  )
}

export function FormField({ label, error, ket, wajib, as: Tag = 'input', className, type, children, ...p }) {
  const id = useId()
  const [lihat, setLihat] = useState(false)
  const sandi = Tag === 'input' && type === 'password'
  const pesan = error || ket
  return (
    <div className={cx('min-w-0', className)}>
      <label htmlFor={id} className="mb-1.5 block text-[12.5px] leading-[18px] font-semibold text-teks">
        {label}
        {wajib && <span className="text-bahaya"> *</span>}
      </label>
      {sandi ? (
        <div className="relative">
          <input
            id={id}
            type={lihat ? 'text' : 'password'}
            className="field pr-10"
            aria-invalid={!!error}
            aria-required={wajib}
            aria-describedby={pesan ? `${id}-p` : undefined}
            {...p}
          />
          <button
            type="button"
            onClick={() => setLihat((v) => !v)}
            aria-label={lihat ? 'Sembunyikan password' : 'Tampilkan password'}
            className="absolute inset-y-1 right-1 grid w-8 place-items-center rounded-md text-sekunder hover:bg-latar hover:text-teks"
          >
            {lihat ? <EyeOff size={16} aria-hidden /> : <Eye size={16} aria-hidden />}
          </button>
        </div>
      ) : (
        <Tag
          id={id}
          type={type}
          className="field"
          aria-invalid={!!error}
          aria-required={wajib}
          aria-describedby={pesan ? `${id}-p` : undefined}
          {...p}
        >
          {children}
        </Tag>
      )}
      {pesan && (
        <p id={`${id}-p`} className={cx('mt-1.5 text-[12px] leading-[18px]', error ? 'font-medium text-bahaya' : 'text-sekunder')}>
          {pesan}
        </p>
      )}
    </div>
  )
}

export function Pilih({ opsi, kosong = 'Pilih…', ...p }) {
  return (
    <FormField as="select" {...p}>
      <option value="">{kosong}</option>
      {opsi.map((o) => (
        <option key={o.id} value={o.id}>{o.nama}</option>
      ))}
    </FormField>
  )
}

const NADA = { info: [BIRU, Info], peringatan: [KUNING, AlertTriangle], error: [MERAH, AlertTriangle], sukses: [HIJAU, CheckCircle2] }
export function Alert({ nada = 'info', className, children }) {
  const [warna, Ikon] = NADA[nada]
  return (
    <div role={nada === 'error' ? 'alert' : undefined} className={cx('flex gap-3 rounded-xl border px-4 py-3', warna, className)}>
      <Ikon size={18} className="mt-0.5 flex-none" aria-hidden />
      <div className="min-w-0 flex-1">{children}</div>
    </div>
  )
}

export function ProgressBar({ nilai, label }) {
  const aman = Math.max(0, Math.min(100, Number(nilai) || 0))
  return (
    <div className="flex items-center gap-3">
      <div role="progressbar" aria-label={label} aria-valuenow={aman} aria-valuemin={0} aria-valuemax={100} className="h-2.5 min-w-16 flex-1 overflow-hidden rounded-full bg-draft-bg">
        <div
          className={cx('h-full rounded-full transition-[width] duration-300', aman >= 100 ? 'bg-sukses' : 'bg-primary')}
          style={{ width: `${aman}%` }}
        />
      </div>
      <span className="w-11 text-right text-[13px] font-semibold text-teks tabular-nums">{aman}%</span>
    </div>
  )
}

export function EmptyState({ teks, aksi, ikon: Ikon = Inbox }) {
  return (
    <div className="flex flex-col items-center gap-3 px-4 py-10 text-center text-sekunder">
      <span className="grid size-12 place-items-center rounded-full bg-kanvas text-sekunder ring-1 ring-garis" aria-hidden>
        <Ikon size={22} />
      </span>
      <p className="max-w-sm text-[13.5px] leading-5">{teks}</p>
      {aksi}
    </div>
  )
}

const LEBAR_RANGKA = ['w-3/4', 'w-full', 'w-5/6', 'w-2/3', 'w-4/5']
export function Rangka({ baris = 5 }) {
  return (
    <div className="space-y-3 p-5" role="status" aria-label="Memuat data">
      {Array.from({ length: baris }, (_, i) => (
        <div key={i} className={cx('h-4 animate-pulse rounded-md bg-draft-bg', LEBAR_RANGKA[i % LEBAR_RANGKA.length])} />
      ))}
    </div>
  )
}

export function GagalMuat({ error, ulang }) {
  return (
    <div className="flex flex-col items-center gap-3 px-4 py-10 text-center">
      <span className="grid size-12 place-items-center rounded-full bg-bahaya-bg text-bahaya ring-1 ring-bahaya-garis" aria-hidden>
        <AlertTriangle size={22} />
      </span>
      <p className="max-w-sm font-medium text-teks">{error.message}</p>
      <Button jenis="secondary" onClick={ulang}>Coba lagi</Button>
    </div>
  )
}

export function Muat({ d, baris, kosong, children }) {
  if (d.error) return <GagalMuat error={d.error} ulang={d.muatUlang} />
  if (d.memuat) return <Rangka baris={baris} />
  if (kosong && Array.isArray(d.data) && !d.data.length) return <EmptyState teks={kosong} />
  return children(d.data)
}

export function Modal({ judul, tutup, lebar = 'max-w-lg', children }) {
  const ref = useRef(null)
  useEffect(() => {
    const el = ref.current
    if (!el.open) el.showModal()
    return () => el.close()
  }, [])
  const id = useId()
  return (
    <dialog
      ref={ref}
      aria-labelledby={id}
      onCancel={(e) => {
        e.preventDefault()
        tutup()
      }}
      className={cx('kaca-tebal m-auto max-h-[calc(100dvh-32px)] w-[calc(100%-32px)] overflow-y-auto rounded-2xl text-teks', lebar)}
    >
      <header className="flex items-center justify-between gap-4 border-b border-white/60 bg-white/25 px-5 py-3.5">
        <h2 id={id} className="text-[17px] leading-[24px] font-bold">{judul}</h2>
        <button type="button" onClick={tutup} aria-label="Tutup" className="rounded-lg p-2 text-sekunder transition-colors hover:bg-latar hover:text-teks">
          <X size={18} />
        </button>
      </header>
      <div className="px-5 pt-4 pb-5">{children}</div>
    </dialog>
  )
}

export function useKirim() {
  const [errors, setErrors] = useState({})
  const [pesan, setPesan] = useState('')
  const [memuat, setMemuat] = useState(false)
  const kirim = useCallback(async (fn) => {
    setMemuat(true)
    setErrors({})
    setPesan('')
    try {
      return { ok: true, data: (await fn())?.data }
    } catch (e) {
      setErrors(e.errors ?? {})
      setPesan(e.message)
      return { ok: false, error: e }
    } finally {
      setMemuat(false)
    }
  }, [])
  return { errors, pesan, memuat, kirim, setErrors }
}

export function ConfirmModal({ judul, isi, label, nada = 'primary', catatan, labelCatatan = 'Catatan', jalankan, tutup }) {
  const [teks, setTeks] = useState('')
  const { errors, pesan, memuat, kirim, setErrors } = useKirim()
  return (
    <Modal judul={judul} tutup={tutup} lebar="max-w-md">
      <form
        noValidate
        className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          if (catatan && !teks.trim()) return setErrors({ catatan: `${labelCatatan} wajib diisi.` })
          if ((await kirim(() => jalankan(teks))).ok) tutup()
        }}
      >
        {isi && <div className="text-sekunder">{isi}</div>}
        {catatan && <FormField as="textarea" label={labelCatatan} wajib value={teks} onChange={(e) => setTeks(e.target.value)} error={errors.catatan} />}
        {pesan && !errors.catatan && <Alert nada="error">{pesan}</Alert>}
        <div className="flex justify-end gap-2 pt-1">
          <Button jenis="secondary" onClick={tutup}>Batal</Button>
          <Button type="submit" jenis={nada} memuat={memuat}>{label}</Button>
        </div>
      </form>
    </Modal>
  )
}

let nomorToast = 0
const ToastCtx = createContext(() => {})
export const useToast = () => useContext(ToastCtx)
export function ToastProvider({ children }) {
  const [daftar, setDaftar] = useState([])
  const buang = (id) => setDaftar((d) => d.filter((t) => t.id !== id))
  const tampil = useCallback((teks, nada = 'sukses') => {
    const id = ++nomorToast
    setDaftar((d) => [...d, { id, teks, nada }])
    setTimeout(() => buang(id), 5000)
  }, [])
  return (
    <ToastCtx value={tampil}>
      {children}
      <div aria-live="polite" className="pointer-events-none fixed top-4 right-4 z-50 w-[min(368px,calc(100vw-32px))] space-y-2">
        {daftar.map((t) => {
          const [warna, Ikon] = NADA[t.nada]
          return (
            <div key={t.id} className="kaca-tebal pointer-events-auto flex animate-[roti-masuk_180ms_ease-out] items-start gap-3 rounded-2xl p-3.5">
              <span className={cx('rounded-lg border p-1.5', warna)}><Ikon size={17} aria-hidden /></span>
              <p className="flex-1 pt-0.5 font-medium text-teks">{t.teks}</p>
              <button type="button" aria-label="Tutup pesan" onClick={() => buang(t.id)} className="rounded-md p-1.5 text-sekunder hover:bg-latar hover:text-teks"><X size={16} /></button>
            </div>
          )
        })}
      </div>
    </ToastCtx>
  )
}

export function Tabs({ tab, pilihan, ganti }) {
  return (
    <div role="tablist" className="flex gap-1 overflow-x-auto border-b border-garis">
      {pilihan.map(([id, teks]) => (
        <button
          key={id} type="button" role="tab" aria-selected={tab === id} onClick={() => ganti(id)}
          className={cx(
            '-mb-px border-b-2 px-4 py-2.5 text-[13.5px] font-semibold whitespace-nowrap transition-colors -outline-offset-2',
            tab === id ? 'border-primary text-primary' : 'border-transparent text-sekunder hover:border-batas hover:text-teks',
          )}
        >
          {teks}
        </button>
      ))}
    </div>
  )
}

export function useDaftar(awal = {}) {
  const [q, setQ] = useState({ page: 1, per_page: 20, q: '', sort: '', ...awal })
  const ubah = useCallback((x) => setQ((s) => ({ ...s, page: 1, ...x })), [])
  return [q, ubah]
}

export function Toolbar({ q, ubah, cari = 'Cari…', children }) {
  const [teks, setTeks] = useState(q.q)
  useEffect(() => {
    if (teks === q.q) return
    const t = setTimeout(() => ubah({ q: teks }), 250)
    return () => clearTimeout(t)
  }, [teks, q.q, ubah])
  return (
    <div className="flex flex-wrap items-center gap-2.5 border-b border-garis bg-kepala px-4 py-3.5">
      <div className="relative w-full sm:w-68">
        <Search size={16} className="pointer-events-none absolute top-3 left-3 text-placeholder" aria-hidden />
        <input
          type="search"
          aria-label={cari}
          placeholder={cari}
          value={teks}
          onChange={(e) => setTeks(e.target.value)}
          className={cx('field pl-9', teks && 'pr-8')}
        />
        {teks && (
          <button
            type="button"
            aria-label="Bersihkan pencarian"
            onClick={() => { setTeks(''); ubah({ q: '' }) }}
            className="absolute inset-y-1 right-1 grid w-7 place-items-center rounded-md text-sekunder hover:bg-latar hover:text-teks"
          >
            <X size={14} aria-hidden />
          </button>
        )}
      </div>
      {children}
    </div>
  )
}

export function Saring({ label, nilai, ganti, opsi }) {
  return (
    <select
      aria-label={label}
      value={nilai ?? ''}
      onChange={(e) => ganti(e.target.value)}
      className={cx('field w-auto max-w-56', nilai && 'border-primary bg-pending-bg/50 font-semibold text-primary')}
    >
      <option value="">{label}: semua</option>
      {opsi.map((o) => <option key={o.id} value={o.id}>{o.nama}</option>)}
    </select>
  )
}

export function DataTable({ d, kolom, q, ubah, kosong, kunci = (x) => x.id }) {
  if (d.error || d.memuat) return <Muat d={d} />
  if (!d.data.length) return <EmptyState teks={kosong} />
  const m = d.meta
  return (
    <>
      <div className="overflow-x-auto">
        <table className="hp-kartu w-full text-left">
          <thead className="border-b border-white/60 bg-white/32 text-[12px] leading-[18px] text-sekunder">
            <tr>
              {kolom.map((k) => {
                const arah = q?.sort === k.sort ? 'ascending' : q?.sort === `-${k.sort}` ? 'descending' : undefined
                return (
                  <th key={k.judul || 'aksi'} scope="col" aria-sort={k.sort && arah} className={cx('px-4 py-3 font-semibold', k.kanan && 'text-right')}>
                    {k.sort ? (
                      <button
                        type="button"
                        className="group inline-flex items-center gap-1.5 rounded px-1 -mx-1 py-0.5 transition-colors hover:text-teks"
                        onClick={() => ubah({ sort: arah === 'ascending' ? `-${k.sort}` : k.sort })}
                      >
                        {k.judul}
                        {arah === 'ascending' ? (
                          <ChevronUp size={14} className="text-primary" aria-hidden />
                        ) : arah === 'descending' ? (
                          <ChevronDown size={14} className="text-primary" aria-hidden />
                        ) : (
                          <ArrowUpDown size={13} className="opacity-40 transition-opacity group-hover:opacity-80" aria-hidden />
                        )}
                      </button>
                    ) : k.judul || <span className="sr-only">Aksi</span>}
                  </th>
                )
              })}
            </tr>
          </thead>
          <tbody className="divide-y divide-white/50">
            {d.data.map((x) => (
              <tr key={kunci(x)} className="transition-colors even:bg-white/16 hover:bg-white/42">
                {kolom.map((k) => (
                  <td key={k.judul || 'aksi'} data-label={k.judul} className={cx('px-4 py-3', k.kanan && 'lg:text-right', k.className)}>{k.isi(x)}</td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {m && ubah && (
        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-garis bg-kanvas/40 px-4 py-3 text-[13px] text-sekunder">
          <span>Menampilkan <strong className="font-semibold text-teks">{(m.page - 1) * m.per_page + 1}–{Math.min(m.page * m.per_page, m.total)}</strong> dari <strong className="font-semibold text-teks">{m.total}</strong></span>
          {m.last_page > 1 && (
            <span className="flex items-center gap-2">
              <Button jenis="secondary" kecil disabled={m.page === 1} onClick={() => ubah({ page: m.page - 1 })} aria-label="Halaman sebelumnya"><ChevronLeft size={16} /></Button>
              <span className="px-1 font-medium text-teks tabular-nums">{m.page} / {m.last_page}</span>
              <Button jenis="secondary" kecil disabled={m.page === m.last_page} onClick={() => ubah({ page: m.page + 1 })} aria-label="Halaman berikutnya"><ChevronRight size={16} /></Button>
            </span>
          )}
        </div>
      )}
    </>
  )
}

export function Timeline({ item }) {
  return (
    <ol className="space-y-4 border-l-2 border-pending-garis pl-5">
      {item.map((x) => (
        <li key={x.kunci} className="relative">
          <span className="absolute top-1.5 -left-[27px] size-3 rounded-full border-2 border-white bg-primary ring-2 ring-pending-bg" aria-hidden />
          {x.isi}
        </li>
      ))}
    </ol>
  )
}

export const ukuran = (b) => (b > 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(b / 1024))} KB`)

export function simpanUnduhan(blob, namaBerkas) {
  const url = URL.createObjectURL(blob)
  const a = Object.assign(document.createElement('a'), { href: url, download: namaBerkas })
  a.click()
  setTimeout(() => URL.revokeObjectURL(url), 10000)
}

/** Membuka dialog cetak untuk PDF dari server. Browser tanpa penampil PDF (kebanyakan HP) mengunduhnya. */
export function cetakPdf(blob, namaBerkas) {
  if (!navigator.pdfViewerEnabled) return simpanUnduhan(blob, namaBerkas)
  const url = URL.createObjectURL(blob)
  document.querySelector('iframe[data-cetak]')?.remove()
  const f = Object.assign(document.createElement('iframe'), { src: url, title: namaBerkas })
  f.dataset.cetak = ''
  f.className = 'fixed right-0 bottom-0 size-px border-0 opacity-0'
  f.onload = () => {
    try {
      f.contentWindow.focus()
      f.contentWindow.print()
    } catch {
      simpanUnduhan(blob, namaBerkas)
    }
  }
  // Jangan dilepas selagi dialog cetak terbuka; cukup dilepas saat halaman ditutup atau dicetak ulang.
  document.body.append(f)
}

export function TombolCetak({ url, nama, children, ...p }) {
  const { memuat, kirim } = useKirim()
  const toast = useToast()
  return (
    <Button
      jenis="secondary" ikon={Printer} memuat={memuat} {...p}
      onClick={async () => {
        const r = await kirim(() => api.get(url))
        if (r.ok) cetakPdf(r.data, `${nama}.pdf`)
        else toast(r.error.message, 'error')
      }}
    >
      {children}
    </Button>
  )
}

export function Berkas({ file, hapus }) {
  const toast = useToast()
  return (
    <span className="inline-flex max-w-full min-w-0 items-center gap-2 rounded-lg border border-garis bg-kanvas px-2.5 py-1.5">
      <FileText size={15} className="flex-none text-primary" aria-hidden />
      <button
        type="button" className="tautan truncate text-left text-[13px]"
        onClick={() => api.get(`/files/${file.id}`).then((r) => simpanUnduhan(r.data, file.nama_file), (e) => toast(e.message, 'error'))}
      >
        {file.nama_file}
      </button>
      <span className="flex-none rounded bg-white/55 px-1.5 py-0.5 text-[11px] font-medium text-sekunder ring-1 ring-white/75">{ukuran(file.ukuran)}</span>
      {hapus && <button type="button" onClick={hapus} aria-label={`Lepas ${file.nama_file}`} className="rounded p-1 text-sekunder hover:bg-bahaya-bg hover:text-bahaya"><X size={15} /></button>}
    </span>
  )
}

export function FileUpload({ selesai, pilih, error, label = 'Pilih berkas', tipe = ['pdf', 'jpg', 'jpeg', 'png'], maks = 20 }) {
  const [gagal, setGagal] = useState('')
  const [memuat, setMemuat] = useState(false)
  const [seret, setSeret] = useState(false)
  const id = useId()
  const unggah = async (file) => {
    if (!file) return
    setGagal('')
    const daftar = tipe.filter((t) => t !== 'jpeg').join(', ').toUpperCase()
    if (!tipe.includes(file.name.split('.').pop().toLowerCase())) return setGagal(`Tipe berkas harus ${daftar}.`)
    if (file.size > maks * 1048576) return setGagal(`Ukuran berkas lebih dari ${maks} MB.`)
    if (pilih) {
      pilih(file)
      return
    }
    setMemuat(true)
    try {
      selesai((await api.post('/files', file)).data)
    } catch (e) {
      setGagal(e.errors?.file ?? e.message)
    } finally {
      setMemuat(false)
    }
  }
  const salah = gagal || error
  return (
    <div>
      <label
        htmlFor={id}
        onDragOver={(e) => { e.preventDefault(); setSeret(true) }}
        onDragLeave={() => setSeret(false)}
        onDrop={(e) => { e.preventDefault(); setSeret(false); unggah(e.dataTransfer.files[0]) }}
        className={cx(
          'flex cursor-pointer items-center gap-3 rounded-xl border border-dashed bg-kanvas/60 px-4 py-3 transition-colors hover:border-primary/60 hover:bg-pending-bg/40 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary',
          salah ? 'border-bahaya bg-bahaya-bg/20' : 'border-batas',
          seret && 'border-primary bg-pending-bg',
        )}
      >
        <span className="grid size-9 flex-none place-items-center rounded-lg bg-white/65 text-primary shadow-xs ring-1 ring-white/80" aria-hidden>
          {memuat ? <Loader2 size={18} className="animate-spin" /> : <Upload size={18} />}
        </span>
        <span className="min-w-0">
          <span className="block font-semibold text-primary">{memuat ? 'Mengunggah…' : label}</span>
          <span className="block text-[12px] leading-[18px] text-sekunder">{tipe.filter((t) => t !== 'jpeg').join(', ').toUpperCase()}, maksimal {maks} MB. Klik atau tarik berkas.</span>
        </span>
        <input id={id} type="file" accept={tipe.map((t) => `.${t}`).join()} className="sr-only" disabled={memuat} onChange={(e) => { unggah(e.target.files[0]); e.target.value = '' }} />
      </label>
      {salah && <p role="alert" className="mt-1.5 text-[12px] font-medium text-bahaya">{salah}</p>}
    </div>
  )
}

export function Avatar({ nama, foto, besar }) {
  const [rusak, setRusak] = useState(null)
  if (foto && rusak !== foto) {
    return (
      <img
        src={foto} alt="" onError={() => setRusak(foto)}
        className={cx('flex-none rounded-full object-cover ring-1 ring-pending-garis', besar ? 'size-16' : 'size-8')}
      />
    )
  }
  return (
    <span
      aria-hidden
      className={cx(
        'grid flex-none place-items-center rounded-full bg-pending-bg font-bold text-primary ring-1 ring-inset ring-pending-garis',
        besar ? 'size-16 text-[19px]' : 'size-8 text-[12px]',
      )}
    >
      {nama.split(' ').slice(0, 2).map((k) => k[0]).join('')}
    </span>
  )
}

export function Data({ item }) {
  return (
    <dl className="grid gap-3 sm:grid-cols-2">
      {item.map(([k, v]) => (
        <div key={k} className="min-w-0 rounded-lg border border-garis/80 bg-kanvas/60 px-3.5 py-2.5">
          <dt className="text-[12px] leading-[18px] font-medium text-sekunder">{k}</dt>
          <dd className="mt-0.5 font-medium break-words text-teks">{v || '–'}</dd>
        </div>
      ))}
    </dl>
  )
}
