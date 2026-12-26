import { ArrowLeft, CheckCircle2, Save } from 'lucide-react'
import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { RincianNilai } from '../../components/Nilai'
import { Alert, Button, ConfirmModal, EmptyState, FormField, GagalMuat, Halaman, Kartu, Rangka, TombolCetak, useKirim, useToast } from '../../components/ui'
import { fmtAngka, fmtWaktu, NILAI_MAKSIMAL, nilaiAkhir, nilaiKelompok, perKelompok, predikat } from '../../lib/aturan'
import { api, useData } from '../../lib/api'
import { useSesi } from '../../lib/sesi'

const terisi = (v) => v !== '' && v != null && !Number.isNaN(Number(v))

function HanyaBaca({ nilai, children }) {
  return (
    <Kartu className="max-w-2xl">
      {children}
      {nilai.judul && <p className="mt-4"><span className="text-sekunder">Judul: </span><strong>{nilai.judul}</strong></p>}
      <div className="mt-4">{nilai.status ? <RincianNilai nilai={nilai} /> : <EmptyState teks="Penilaian belum diisi." />}</div>
      {nilai.catatan && <p className="mt-3 break-words text-sekunder">Catatan: {nilai.catatan}</p>}
    </Kartu>
  )
}

function FormNilai({ peserta, nilai, selesai }) {
  const { user } = useSesi()
  const [skor, setSkor] = useState(() => Object.fromEntries(nilai.detail.map((d) => [d.kriteria_id, d.skor ?? ''])))
  const [f, setF] = useState({ judul: nilai.judul, catatan: nilai.catatan })
  const [finalkan, setFinalkan] = useState(false)
  const { errors, pesan, memuat, kirim, setErrors } = useKirim()
  const toast = useToast()
  const detail = nilai.detail.map((d) => ({ ...d, skor: skor[d.kriteria_id] }))
  const akhir = nilaiAkhir(detail)
  const kosong = detail.filter((d) => !terisi(d.skor))
  const p = predikat(akhir)

  if (nilai.status === 'difinalisasi')
    return <HanyaBaca nilai={nilai}><Alert nada="sukses">Nilai sudah difinalisasi pada {fmtWaktu(nilai.difinalisasi_at)} dan terkunci. Hanya admin yang bisa membukanya.</Alert></HanyaBaca>
  if (peserta.status !== 'aktif') return <Alert>Program peserta sudah selesai tanpa penilaian final.</Alert>
  if (peserta.penilai_id !== user.id)
    return <HanyaBaca nilai={nilai}><Alert>Nilai hanya diberikan oleh {peserta.penilai} sebagai pembimbing utama. Anda bisa melihatnya di sini.</Alert></HanyaBaca>

  // Pesan salah hilang begitu isiannya diubah.
  const bersihkan = (k) => setErrors(({ [k]: _, ...lain }) => lain)
  const mulaiFinalisasi = () => {
    const e = Object.fromEntries(kosong.map((d) => [d.kriteria_id, 'Nilai wajib diisi.']))
    for (const d of detail) if (terisi(d.skor) && (Number(d.skor) < 0 || Number(d.skor) > NILAI_MAKSIMAL)) e[d.kriteria_id] = `Isi angka 0–${NILAI_MAKSIMAL}.`
    if (!f.judul.trim()) e.judul = 'Judul KP/TA wajib diisi.'
    setErrors(e)
    if (!Object.keys(e).length) setFinalkan(true)
  }

  return (
    <Kartu className="max-w-2xl">
      <form
        noValidate className="space-y-5"
        onSubmit={async (e) => {
          e.preventDefault()
          if ((await kirim(() => api.put(`/peserta/${peserta.id}/penilaian`, { skor, ...f }))).ok) toast('Draft penilaian disimpan.')
        }}
      >
        {pesan && <Alert nada="error">{pesan}</Alert>}
        <FormField label="Judul KP/TA" wajib value={f.judul} onChange={(e) => { setF({ ...f, judul: e.target.value }); bersihkan('judul') }} error={errors.judul} />
        {perKelompok(detail).map((k) => (
          <fieldset key={k.id} className="min-w-0">
            <legend className="flex w-full items-baseline justify-between gap-3 border-b border-garis pb-2">
              <span className="text-[15px] font-bold text-teks">{k.nama ?? 'Kriteria'}</span>
              <span className="text-[13px] text-sekunder">Nilai <strong className="text-teks tabular-nums">{fmtAngka(nilaiKelompok(k.baris))}</strong></span>
            </legend>
            <ul className="divide-y divide-garis">
              {k.baris.map((d) => (
                <li key={d.kriteria_id} className="flex items-start justify-between gap-4 py-3">
                  <label htmlFor={`skor-${d.kriteria_id}`} className="min-w-0 pt-1">
                    <span className="block font-semibold text-teks">{d.nama}</span>
                    <span className="block text-[12px] text-sekunder">Bobot {fmtAngka(d.bobot)}%{terisi(d.skor) && `, ${predikat(Number(d.skor)).arti.toLowerCase()}`}</span>
                  </label>
                  <div className="flex-none">
                    <div className="flex items-center gap-2">
                      <input
                        id={`skor-${d.kriteria_id}`} className="field w-24 text-right font-semibold tabular-nums" type="number" inputMode="decimal" min="0" max={NILAI_MAKSIMAL}
                        value={d.skor} onChange={(e) => { setSkor({ ...skor, [d.kriteria_id]: e.target.value }); bersihkan(d.kriteria_id) }}
                        aria-invalid={!!errors[d.kriteria_id]} aria-describedby={errors[d.kriteria_id] ? `salah-${d.kriteria_id}` : undefined}
                      />
                      <span className="w-8 text-sekunder">/ {NILAI_MAKSIMAL}</span>
                    </div>
                    {errors[d.kriteria_id] && <p id={`salah-${d.kriteria_id}`} className="mt-1 text-[12px] font-medium text-bahaya">{errors[d.kriteria_id]}</p>}
                  </div>
                </li>
              ))}
            </ul>
          </fieldset>
        ))}
        <FormField as="textarea" label="Catatan" ket="Opsional. Ikut tercetak di formulir." maxLength={300} value={f.catatan} onChange={(e) => setF({ ...f, catatan: e.target.value })} error={errors.catatan} />
        <div className="flex items-center justify-between gap-3 rounded-xl border border-pending-garis bg-pending-bg/60 p-4">
          <div>
            <span className="block font-semibold text-teks">{kosong.length ? 'Nilai sementara' : 'Nilai akhir'}</span>
            <span className="text-[12.5px] text-sekunder">{kosong.length ? `${kosong.length} unsur belum diisi` : `${p.huruf}, ${p.arti}`}</span>
          </div>
          <span className="text-[28px] leading-9 font-bold text-primary tabular-nums">{fmtAngka(akhir)}</span>
        </div>
        <div className="flex flex-wrap justify-end gap-2">
          <Button type="submit" jenis="secondary" ikon={Save} memuat={memuat}>Simpan draft</Button>
          <Button ikon={CheckCircle2} onClick={mulaiFinalisasi}>Finalisasi</Button>
        </div>
      </form>
      {finalkan && (
        <ConfirmModal
          judul="Finalisasi nilai" isi={<p>Nilai akhir {peserta.nama} adalah <strong>{fmtAngka(akhir)} ({p.huruf}, {p.arti})</strong>. Setelah difinalisasi nilai terkunci dan peserta bisa melihatnya.</p>}
          label="Finalisasi" nada="danger"
          jalankan={() => api.post(`/peserta/${peserta.id}/penilaian/finalisasi`, { skor, ...f }).then(() => { toast('Nilai difinalisasi.'); selesai() })}
          tutup={() => setFinalkan(false)}
        />
      )}
    </Kartu>
  )
}

export function Penilaian() {
  const { id } = useParams()
  const p = useData(`/peserta/${id}`)
  const n = useData(`/peserta/${id}/penilaian`)
  const error = p.error || n.error
  if (error) return <Kartu><GagalMuat error={error} ulang={() => { p.muatUlang(); n.muatUlang() }} /></Kartu>
  if (p.memuat || n.memuat) return <Rangka />
  return (
    <Halaman
      judul={`Penilaian ${p.data.nama}`} ket={`Nilai tiap unsur 0–${NILAI_MAKSIMAL}, sesuai Formulir Penilaian PKL/TA. Nilai akhir dihitung otomatis.`}
      aksi={<TombolCetak url={`/peserta/${id}/penilaian/cetak`} nama={`Formulir penilaian ${p.data.nama}`}>Cetak formulir</TombolCetak>}
    >
      <Link to={`/bimbingan/${id}`} className="tautan inline-flex items-center gap-1.5 text-[13.5px]"><ArrowLeft size={15} aria-hidden /> Kembali ke detail peserta</Link>
      <FormNilai key={n.data.status ?? 'baru'} peserta={p.data} nilai={n.data} selesai={n.muatUlang} />
    </Halaman>
  )
}
