import { ArrowLeft, CheckCircle2, Circle, LockOpen, MapPin, Save } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router'
import { Dokumen } from '../../components/Dokumen'
import { CetakPresensi, masaMagang, UbahMasa, UnduhPaket } from '../../components/Magang'
import { RincianNilai } from '../../components/Nilai'
import {
  Alert, Avatar, Button, ConfirmModal, cx, Data, EmptyState, FormField, GagalMuat, Halaman, Kartu, Modal, Muat, Pilih, ProgressBar, Rangka, StatusBadge, Tabs, Timeline, TombolCetak, useKirim,
  useToast,
} from '../../components/ui'
import { api, useData } from '../../lib/api'
import { fmtTanggal, fmtWaktu } from '../../lib/aturan'
import { FieldPeserta } from './FormAkun'

function TabData({ p, selesai }) {
  const arsip = p.status === 'diarsipkan'
  const [f, setF] = useState({ nama: p.nama, email: p.email, nim: p.nim, universitas_id: p.universitas_id, prodi_id: p.prodi_id, periode_id: p.periode_id, jenis: p.jenis })
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })
  return (
    <>
      <Kartu judul="Data diri">
        <form
          noValidate className="space-y-4"
          onSubmit={async (e) => {
            e.preventDefault()
            if ((await kirim(() => api.put(`/peserta/${p.id}`, f))).ok) {
              toast('Data peserta disimpan.')
              selesai()
            }
          }}
        >
          {pesan && <Alert nada="error">{pesan}</Alert>}
          <div className="grid gap-4 sm:grid-cols-2">
            <FormField label="Nama lengkap" wajib value={f.nama} onChange={set('nama')} error={errors.nama} disabled={arsip} />
            <FormField label="Email" type="email" wajib value={f.email} onChange={set('email')} error={errors.email} disabled={arsip} />
            <FieldPeserta f={f} setF={setF} errors={errors} disabled={arsip} />
          </div>
          {!arsip && <Button type="submit" ikon={Save} memuat={memuat}>Simpan perubahan</Button>}
        </form>
      </Kartu>
      {p.audit.length > 0 && (
        <Kartu judul="Riwayat perubahan" ket="Catatan audit perubahan status, penempatan, dokumen, dan nilai.">
          <Timeline
            item={p.audit.map((a) => ({
              kunci: a.id,
              isi: (
                <div>
                  <p><strong>{a.aksi}</strong> oleh <span className="font-medium">{a.nama}</span></p>
                  <p className="break-words text-[13px] text-sekunder">{a.lama ?? '–'} → {a.baru ?? '–'}</p>
                  <p className="text-[12px] text-sekunder">{fmtWaktu(a.at)}</p>
                </div>
              ),
            }))}
          />
        </Kartu>
      )}
    </>
  )
}

function ModalPenempatan({ p, tutup, selesai }) {
  const unit = useData('/unit-kerja?per_page=100&sort=nama').data ?? []
  const pembimbing = useData('/pembimbing').data ?? []
  const periode = useData('/periode?per_page=100').data?.find((x) => x.id === p.periode_id)
  const t = p.penempatan
  const [f, setF] = useState({
    unit_kerja_id: t?.unit_kerja_id ?? '', pembimbing_id: t?.pembimbing_id ?? '', pendamping_ids: t?.pendamping_ids ?? [],
    mulai: t?.mulai ?? '', selesai: t?.selesai ?? '',
  })
  useEffect(() => {
    if (periode) setF((s) => ({ ...s, mulai: s.mulai || periode.tanggal_mulai, selesai: s.selesai || periode.tanggal_selesai }))
  }, [periode?.id])
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })
  // Pembimbing yang bisa dipilih mengikuti lokasi; kalau hanya satu, langsung terpilih.
  const diLokasi = (id) => pembimbing.filter((x) => x.unit_kerja_id === Number(id))
  const setPembimbing = (x) => setF({ ...f, ...x, pendamping_ids: f.pendamping_ids.filter((i) => i !== Number(x.pembimbing_id)) })
  const setLokasi = (e) => {
    const p = diLokasi(e.target.value)
    setPembimbing({ unit_kerja_id: e.target.value, pembimbing_id: p.length === 1 ? p[0].id : '' })
  }
  const pilihan = diLokasi(f.unit_kerja_id)
  const tanpaPembimbing = f.unit_kerja_id && !pilihan.length
  const lainnya = pembimbing.filter((x) => x.id !== Number(f.pembimbing_id))
  const pilihPendamping = (id) => setF({ ...f, pendamping_ids: f.pendamping_ids.includes(id) ? f.pendamping_ids.filter((i) => i !== id) : [...f.pendamping_ids, id] })
  const salahPendamping = Object.entries(errors).find(([k]) => k.startsWith('pendamping_ids'))?.[1]
  return (
    <Modal judul={t ? 'Ubah penempatan' : 'Tempatkan peserta'} tutup={tutup}>
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          if ((await kirim(() => api.post(`/peserta/${p.id}/penempatan`, f))).ok) {
            toast('Penempatan disimpan.')
            selesai()
            tutup()
          }
        }}
      >
        {pesan && <Alert nada="error">{pesan}</Alert>}
        <Pilih label="Lokasi penugasan" wajib opsi={unit} value={f.unit_kerja_id} onChange={setLokasi} error={errors.unit_kerja_id} />
        <Pilih
          label="Pembimbing utama" wajib opsi={pilihan} value={f.pembimbing_id} onChange={(e) => setPembimbing({ pembimbing_id: e.target.value })} error={errors.pembimbing_id}
          kosong={!f.unit_kerja_id ? 'Pilih lokasi dulu' : tanpaPembimbing ? 'Belum ada pembimbing di lokasi ini' : 'Pilih…'}
          ket={tanpaPembimbing ? 'Atur lokasi pembimbing di menu Pengguna dan role.' : 'Yang memberi nilai.'}
        />
        <fieldset>
          <legend className="mb-1.5 text-[12.5px] font-semibold text-teks">Pembimbing pendamping</legend>
          <div className="max-h-44 divide-y divide-garis overflow-y-auto rounded-xl border border-garis bg-kanvas/50">
            {lainnya.map((x) => (
              <label key={x.id} className="flex cursor-pointer items-center gap-2.5 px-3.5 py-2.5 hover:bg-pending-bg/40">
                <input type="checkbox" className="size-4 accent-primary" checked={f.pendamping_ids.includes(x.id)} onChange={() => pilihPendamping(x.id)} />
                <span className="min-w-0 font-medium text-teks">{x.nama}</span>
                <span className="ml-auto text-right text-[12px] text-sekunder">{unit.find((u) => u.id === x.unit_kerja_id)?.nama}</span>
              </label>
            ))}
            {!lainnya.length && <p className="px-3.5 py-2.5 text-sekunder">Belum ada pembimbing lain.</p>}
          </div>
          <p className={cx('mt-1.5 text-[12px]', salahPendamping ? 'font-medium text-bahaya' : 'text-sekunder')}>{salahPendamping ?? 'Boleh lebih dari satu, maksimal lima. Bisa memvalidasi dan melihat semua data, tetapi tidak memberi nilai.'}</p>
        </fieldset>
        <div className="grid grid-cols-2 gap-4">
          <FormField label="Mulai magang" type="date" wajib value={f.mulai} onChange={set('mulai')} error={errors.mulai} />
          <FormField label="Selesai magang" type="date" wajib value={f.selesai} onChange={set('selesai')} error={errors.selesai} />
        </div>
        {t && <p className="text-[12.5px] text-sekunder">Kalau hanya pindah lokasi atau pembimbing, biarkan tanggalnya. Ini masa magang seluruhnya, bukan tanggal pindah.</p>}
        <div className="flex justify-end gap-2">
          <Button jenis="secondary" onClick={tutup}>Batal</Button>
          <Button type="submit" memuat={memuat}>Simpan penempatan</Button>
        </div>
      </form>
    </Modal>
  )
}

function TabPenempatan({ p, selesai }) {
  const [buka, setBuka] = useState(false)
  const t = p.penempatan
  return (
    <>
      <Kartu judul="Penempatan saat ini" ikon={MapPin} aksi={p.status === 'aktif' && <Button kecil onClick={() => setBuka(true)}>{t ? 'Ubah penempatan' : 'Tempatkan'}</Button>}>
        {t ? (
          <div className="space-y-4">
            <Data item={[
              ['Lokasi penugasan', t.unit_kerja], ['Masa magang', masaMagang(p)],
              ['Pembimbing utama', t.pembimbing], ['Pembimbing pendamping', t.pendamping.join(', ') || 'Tidak ada'],
            ]} />
            {p.status === 'aktif' && <UbahMasa p={p} selesai={selesai} />}
          </div>
        ) : (
          <EmptyState teks="Peserta ini belum punya lokasi penugasan." />
        )}
      </Kartu>
      {t && <Kartu judul="Presensi"><CetakPresensi p={p} /></Kartu>}
      {p.riwayat_penempatan.length > 1 && (
        <Kartu judul="Riwayat penempatan">
          <ul className="divide-y divide-garis">
            {p.riwayat_penempatan.map((r) => (
              <li key={r.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5">
                <span className="font-medium">{r.unit_kerja} · {[r.pembimbing, ...(r.pendamping ?? [])].join(', ')}</span>
                <span className="text-sekunder">{fmtTanggal(r.mulai)} – {fmtTanggal(r.selesai)}{r.aktif && ' (dipakai sekarang)'}</span>
              </li>
            ))}
          </ul>
        </Kartu>
      )}
      {buka && <ModalPenempatan p={p} tutup={() => setBuka(false)} selesai={selesai} />}
    </>
  )
}

function TabNilai({ p, selesai }) {
  const d = useData(`/peserta/${p.id}/penilaian`)
  const [buka, setBuka] = useState(false)
  return (
    <Kartu
      judul="Nilai (hanya baca)"
      aksi={(
        <span className="flex flex-wrap justify-end gap-2">
          {d.data?.status === 'difinalisasi' && p.status === 'aktif' && <Button kecil jenis="secondary" ikon={LockOpen} onClick={() => setBuka(true)}>Buka kunci nilai</Button>}
          <TombolCetak kecil url={`/peserta/${p.id}/penilaian/cetak`} nama={`Formulir penilaian ${p.nama}`}>Cetak formulir</TombolCetak>
        </span>
      )}
    >
      <Muat d={d}>
        {(n) => (n.status ? (
          <div className="space-y-3">
            <p className="flex flex-wrap items-center gap-2"><StatusBadge status={n.status} /> <span className="text-sekunder">Dinilai oleh {n.pembimbing}</span></p>
            {n.judul && <p><span className="text-sekunder">Judul: </span><strong>{n.judul}</strong></p>}
            <RincianNilai nilai={n} />
          </div>
        ) : (
          <EmptyState teks="Pembimbing belum mengisi penilaian." />
        ))}
      </Muat>
      {buka && (
        <ConfirmModal
          judul="Buka kunci nilai" isi={<p>Nilai kembali menjadi draft dan pembimbing bisa mengubahnya. Tindakan ini masuk audit log.</p>}
          label="Buka kunci" nada="danger" catatan labelCatatan="Alasan"
          jalankan={(c) => api.post(`/peserta/${p.id}/penilaian/buka`, { catatan: c }).then(() => { d.muatUlang(); selesai() })}
          tutup={() => setBuka(false)}
        />
      )}
    </Kartu>
  )
}

export function DetailPeserta() {
  const { id } = useParams()
  const d = useData(`/peserta/${id}`)
  const [params, setParams] = useSearchParams()
  const tab = params.get('tab') || 'data'
  const [aksi, setAksi] = useState(null)
  const toast = useToast()

  if (d.error) return <Kartu><GagalMuat error={d.error} ulang={d.muatUlang} /></Kartu>
  if (d.memuat) return <Rangka />
  const p = d.data
  const terpenuhi = p.kelengkapan?.filter((k) => k.ok).length ?? 0
  const jalankan = () => api.post(`/peserta/${p.id}/${aksi}`).then(() => {
    toast(aksi === 'tutup' ? 'Program ditutup.' : 'Peserta diarsipkan.')
    d.muatUlang()
  })

  return (
    <Halaman judul={p.nama} ket={`${p.nim} · ${p.jenis} · ${p.universitas}`} aksi={<StatusBadge status={p.status} />}>
      <Link to="/peserta" className="tautan inline-flex items-center gap-1.5 text-[13.5px]"><ArrowLeft size={15} aria-hidden /> Kembali ke daftar peserta</Link>

      <div className="kaca flex flex-wrap items-center justify-between gap-4 rounded-2xl p-4">
        <div className="flex min-w-0 items-center gap-3.5">
          <Avatar nama={p.nama} foto={p.foto} besar />
          <div className="min-w-0">
            <p className="font-semibold text-teks">{p.prodi} · {p.periode}</p>
            <p className="text-[13px] text-sekunder">
              {p.unit_kerja ? `${p.unit_kerja} · Pembimbing: ${p.pembimbing ?? '–'}` : 'Belum ditempatkan ke lokasi penugasan'}
            </p>
          </div>
        </div>
        <div className="w-full sm:w-56">
          <p className="mb-1 text-[12px] font-medium text-sekunder">Rata-rata progress milestone</p>
          <ProgressBar label={`Progress ${p.nama}`} nilai={p.progress} />
        </div>
      </div>

      {p.status === 'aktif' && (
        <Kartu
          judul="Syarat menutup program"
          aksi={<span className="rounded-full bg-kanvas px-2.5 py-0.5 text-[12px] font-semibold text-sekunder ring-1 ring-garis">{terpenuhi}/{p.kelengkapan.length} terpenuhi</span>}
        >
          <ul className="grid gap-x-6 gap-y-2 sm:grid-cols-2">
            {p.kelengkapan.map((k) => (
              <li key={k.label} className="flex items-start gap-2.5 rounded-lg bg-kanvas/60 px-3 py-2">
                {k.ok ? <CheckCircle2 size={18} className="mt-0.5 flex-none text-sukses" aria-label="Terpenuhi" /> : <Circle size={18} className="mt-0.5 flex-none text-sekunder" aria-label="Belum" />}
                <span className={k.ok ? 'font-medium text-teks' : 'text-sekunder'}>{k.label}</span>
              </li>
            ))}
          </ul>
          <Button className="mt-4" jenis="secondary" disabled={p.kelengkapan.some((k) => !k.ok)} onClick={() => setAksi('tutup')}>Tutup program</Button>
        </Kartu>
      )}
      {p.status === 'selesai' && (
        <Alert>
          <p>Program sudah selesai. Peserta hanya bisa membaca datanya.</p>
          <Button kecil jenis="secondary" className="mt-2" onClick={() => setAksi('arsip')}>Arsipkan</Button>
        </Alert>
      )}
      <UnduhPaket p={p} />
      <Tabs tab={tab} ganti={(t) => setParams({ tab: t }, { replace: true })} pilihan={[['data', 'Data diri'], ['penempatan', 'Penempatan'], ['dokumen', 'Dokumen'], ['nilai', 'Nilai']]} />
      {tab === 'data' && <TabData key={p.id} p={p} selesai={d.muatUlang} />}
      {tab === 'penempatan' && <TabPenempatan p={p} selesai={d.muatUlang} />}
      {tab === 'dokumen' && (
        <Kartu judul="Dokumen administrasi">
          <Dokumen pesertaId={p.id} bolehUnggah={p.status === 'aktif'} bolehPeriksa={p.status === 'aktif'} berubah={d.muatUlang} />
        </Kartu>
      )}
      {tab === 'nilai' && <TabNilai p={p} selesai={d.muatUlang} />}
      {aksi && (
        <ConfirmModal
          judul={aksi === 'tutup' ? 'Tutup program' : 'Arsipkan peserta'}
          isi={<p>{aksi === 'tutup' ? `Program ${p.nama} ditutup. Datanya menjadi hanya-baca dan tidak bisa dibuka lagi.` : `Data ${p.nama} dipindahkan ke arsip dan tidak bisa diubah.`}</p>}
          label={aksi === 'tutup' ? 'Tutup program' : 'Arsipkan'} nada="danger" jalankan={jalankan} tutup={() => setAksi(null)}
        />
      )}
    </Halaman>
  )
}
