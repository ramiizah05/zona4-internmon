import { ChevronLeft, ChevronRight, Clock, Plus, Send, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { Alert, Berkas, Button, cx, EmptyState, FileUpload, FormField, Halaman, Kartu, Muat, Pilih, StatusBadge, Timeline, useKirim, useToast, STATUS } from '../../components/ui'
import { fmtJam, fmtTanggal, fmtWaktu, hariIni, keMenit, tambahHari, totalMenit } from '../../lib/aturan'
import { api, useData } from '../../lib/api'

let urut = 0
const barisKosong = () => ({ kunci: ++urut, uraian: '', jam_mulai: '', jam_selesai: '', milestone_id: '' })
const durasiBaris = (k) => (k.jam_mulai && k.jam_selesai && k.jam_selesai > k.jam_mulai ? fmtJam(keMenit(k.jam_selesai) - keMenit(k.jam_mulai)) : null)

export function RiwayatJurnal({ riwayat }) {
  return (
    <Timeline
      item={riwayat.map((r, i) => ({
        kunci: i,
        isi: (
          <>
            <p><strong>{STATUS[r.status]?.[0] ?? r.status}</strong> oleh {r.oleh}</p>
            {r.catatan && <p className="mt-0.5 rounded-lg bg-kanvas px-3 py-1.5 break-words text-teks">"{r.catatan}"</p>}
            <p className="mt-0.5 text-[12px] text-sekunder">{fmtWaktu(r.at)}</p>
          </>
        ),
      }))}
    />
  )
}

function FormJurnal({ tanggal, jurnal, milestone, tanpaAbsensi, selesai }) {
  const terkunci = !!jurnal && !['draft', 'perlu_revisi'].includes(jurnal.status)
  const [kegiatan, setKegiatan] = useState(() => jurnal?.kegiatan.map((k) => ({ ...k, kunci: ++urut, milestone_id: k.milestone_id ?? '' })) ?? [barisKosong()])
  const [lampiran, setLampiran] = useState(jurnal?.lampiran ?? [])
  const [id, setId] = useState(jurnal?.id)
  const [aksi, setAksi] = useState('')
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  const set = (kunci, k, v) => setKegiatan((s) => s.map((b) => (b.kunci === kunci ? { ...b, [k]: v } : b)))

  const simpan = async (ajukan) => {
    setAksi(ajukan ? 'ajukan' : 'simpan')
    const r = await kirim(async () => {
      const body = { tanggal, kegiatan, lampiran: lampiran.map((f) => f.id) }
      const hasil = id ? await api.put(`/jurnal/${id}`, body) : await api.post('/jurnal', body)
      setId(hasil.data.id)
      return ajukan ? api.post(`/jurnal/${hasil.data.id}/ajukan`) : hasil
    })
    if (r.ok) {
      toast(ajukan ? 'Jurnal diajukan ke pembimbing.' : 'Draft disimpan.')
      selesai()
    }
  }

  return (
    <div className="space-y-4">
      {jurnal?.status === 'diajukan' && <Alert>Menunggu validasi pembimbing. Jurnal tidak bisa diubah sampai ada keputusan.</Alert>}
      {jurnal?.status === 'disetujui' && <Alert nada="sukses">Jurnal sudah disetujui dan terkunci. Semua isian hanya bisa dibaca.</Alert>}
      {jurnal?.status === 'perlu_revisi' && <Alert nada="peringatan"><strong>Perlu revisi:</strong> {jurnal.catatan_pembimbing}</Alert>}
      {tanpaAbsensi && !terkunci && (
        <Alert nada="peringatan">
          {tanggal === hariIni() ? 'Anda belum check-in hari ini.' : 'Tidak ada absensi di tanggal ini. Kalau Anda masuk, minta pembimbing mencatatkannya.'} Jurnal bisa disimpan sebagai draft, dan bisa diajukan setelah absensinya tercatat.
        </Alert>
      )}
      {pesan && <Alert nada="error">{errors.kegiatan ?? errors.tanggal ?? pesan}</Alert>}

      <fieldset disabled={terkunci} className="min-w-0 space-y-3">
        {kegiatan.map((k, i) => {
          const durasi = durasiBaris(k)
          return (
            <section key={k.kunci} aria-label={`Kegiatan ${i + 1}`} className="kaca space-y-3 rounded-2xl p-4">
              <div className="flex items-center justify-between gap-2">
                <div className="flex items-center gap-2">
                  <span className="grid size-6 place-items-center rounded-full bg-pending-bg text-[12px] font-bold text-primary">{i + 1}</span>
                  <h2>Kegiatan {i + 1}</h2>
                  {durasi && <span className="rounded-full bg-kanvas px-2 py-0.5 text-[11.5px] font-semibold text-sekunder ring-1 ring-garis tabular-nums">{durasi}</span>}
                </div>
                {!terkunci && kegiatan.length > 1 && (
                  <Button jenis="ghost" kecil className="text-bahaya hover:bg-bahaya-bg" aria-label={`Hapus kegiatan ${i + 1}`} onClick={() => setKegiatan(kegiatan.filter((x) => x.kunci !== k.kunci))}><Trash2 size={16} /></Button>
                )}
              </div>
              <FormField as="textarea" label="Uraian" placeholder="Jelaskan aktivitas, analisis, atau pekerjaan yang dilakukan…" wajib value={k.uraian} onChange={(e) => set(k.kunci, 'uraian', e.target.value)} error={errors[`kegiatan.${i}.uraian`]} />
              <div className="grid grid-cols-2 gap-3 sm:grid-cols-[8.5rem_8.5rem_minmax(0,1fr)]">
                <FormField label="Jam mulai" type="time" wajib value={k.jam_mulai} onChange={(e) => set(k.kunci, 'jam_mulai', e.target.value)} error={errors[`kegiatan.${i}.jam_mulai`]} />
                <FormField label="Jam selesai" type="time" wajib value={k.jam_selesai} onChange={(e) => set(k.kunci, 'jam_selesai', e.target.value)} error={errors[`kegiatan.${i}.jam_selesai`]} />
                <Pilih
                  className="col-span-2 sm:col-span-1" label="Milestone" kosong="Tidak terkait" opsi={milestone.map((m) => ({ id: m.id, nama: m.judul }))}
                  value={k.milestone_id} onChange={(e) => set(k.kunci, 'milestone_id', e.target.value)}
                />
              </div>
            </section>
          )
        })}
        {!terkunci && <Button jenis="secondary" ikon={Plus} onClick={() => setKegiatan([...kegiatan, barisKosong()])}>Tambah kegiatan</Button>}
      </fieldset>

      <Kartu judul="Lampiran">
        {lampiran.length > 0 && (
          <ul className="mb-3 flex flex-wrap gap-2">
            {lampiran.map((f) => <li key={f.id}><Berkas file={f} hapus={terkunci ? undefined : () => setLampiran(lampiran.filter((x) => x.id !== f.id))} /></li>)}
          </ul>
        )}
        {terkunci ? !lampiran.length && <p className="text-sekunder">Tidak ada lampiran.</p> : <FileUpload label="Tambah lampiran" selesai={(f) => setLampiran((s) => [...s, f])} />}
      </Kartu>

      <div className="kaca flex flex-wrap items-center justify-between gap-3 rounded-2xl px-4 py-3.5">
        <p className="flex items-center gap-2">
          <Clock size={16} className="text-primary" aria-hidden />
          <span className="text-sekunder">Total jam kegiatan:</span>
          <strong className="text-[16px] text-teks tabular-nums">{fmtJam(totalMenit(kegiatan))}</strong>
        </p>
        {!terkunci && (
          <div className="flex gap-2">
            <Button jenis="secondary" memuat={memuat && aksi === 'simpan'} disabled={memuat} onClick={() => simpan(false)}>Simpan draft</Button>
            <Button ikon={Send} memuat={memuat && aksi === 'ajukan'} disabled={memuat || tanpaAbsensi} onClick={() => simpan(true)}>Ajukan</Button>
          </div>
        )}
      </div>

      {jurnal?.riwayat.length > 0 && <Kartu judul="Riwayat status"><RiwayatJurnal riwayat={jurnal.riwayat} /></Kartu>}
    </div>
  )
}

export function Jurnal() {
  const [params, setParams] = useSearchParams()
  const hari = hariIni()
  const tanggal = params.get('tanggal') || hari
  const d = useData('/jurnal?sort=-tanggal&per_page=100')
  const ms = useData('/milestone')
  const absen = useData('/absensi').data
  // Hari kerja tanpa check-in, sama seperti Kehadiran::tanpaAbsensi di backend.
  const h = absen?.hari.find((x) => x.tanggal === tanggal)
  const tanpaAbsensi = h ? !h.check_in : tanggal === hari && !!absen?.hari_kerja
  const pilih = (t) => setParams({ tanggal: t })

  return (
    <Halaman judul="Jurnal harian" ket="Isi kegiatan beserta jamnya. Timesheet dihitung dari jurnal yang sudah disetujui.">
      <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
        <div className="min-w-0 space-y-4">
          <div className="kaca flex flex-wrap items-end gap-2 rounded-2xl p-3.5">
            <FormField className="w-48" label="Tanggal" type="date" max={hari} value={tanggal} onChange={(e) => e.target.value && pilih(e.target.value)} />
            <div className="flex gap-1.5">
              <Button jenis="secondary" onClick={() => pilih(tambahHari(tanggal, -1))} aria-label="Hari sebelumnya"><ChevronLeft size={16} /></Button>
              <Button jenis="secondary" disabled={tanggal >= hari} onClick={() => pilih(tambahHari(tanggal, 1))} aria-label="Hari berikutnya"><ChevronRight size={16} /></Button>
            </div>
            <span className="ml-auto hidden text-[13px] font-medium text-sekunder sm:inline">{fmtTanggal(tanggal, true)}</span>
          </div>
          <Muat d={d}>
            {(data) => {
              const j = data.find((x) => x.tanggal === tanggal)
              return <FormJurnal key={`${tanggal}-${j?.id ?? 'baru'}-${j?.status}`} tanggal={tanggal} jurnal={j} milestone={ms.data ?? []} tanpaAbsensi={tanpaAbsensi} selesai={d.muatUlang} />
            }}
          </Muat>
        </div>
        <Kartu judul="Riwayat jurnal" polos>
          <Muat d={d}>
            {(data) => (data.length ? (
              <ul className="max-h-[30rem] divide-y divide-garis overflow-y-auto">
                {data.map((j) => (
                  <li key={j.id}>
                    <button
                      type="button"
                      aria-current={j.tanggal === tanggal || undefined}
                      onClick={() => { pilih(j.tanggal); window.scrollTo({ top: 0 }) }}
                      className={cx(
                        'flex w-full items-center justify-between gap-2 px-5 py-3 text-left transition-colors -outline-offset-2 hover:bg-kanvas',
                        j.tanggal === tanggal && 'bg-pending-bg shadow-[inset_3px_0_0_var(--color-primary)]',
                      )}
                    >
                      <span className="min-w-0">
                        <span className="block font-medium text-teks">{fmtTanggal(j.tanggal)}</span>
                        <span className="block text-[11.5px] text-sekunder tabular-nums">{fmtJam(j.menit)}</span>
                      </span>
                      <StatusBadge status={j.status} />
                    </button>
                  </li>
                ))}
              </ul>
            ) : (
              <EmptyState teks="Belum ada jurnal." />
            ))}
          </Muat>
        </Kartu>
      </div>
    </Halaman>
  )
}
