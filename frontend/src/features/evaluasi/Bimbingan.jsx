import { ArrowLeft, Award, BookOpen, CalendarCheck2, ClipboardCheck, Clock, FolderOpen, History, MessageSquare, TrendingUp } from 'lucide-react'
import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { Dokumen } from '../../components/Dokumen'
import { Feedback } from '../../components/Feedback'
import { CetakPresensi, masaMagang, RiwayatAktivitas, UbahMasa, UnduhPaket } from '../../components/Magang'
import {
  Alert, Avatar, Berkas, Button, cx, EmptyState, FormField, GagalMuat, Halaman, Kartu, Modal, Muat, ProgressBar, Rangka, StatCard, StatusBadge, useKirim, useToast,
} from '../../components/ui'
import { fmtAngka, fmtJam, fmtTanggal } from '../../lib/aturan'
import { api, useData } from '../../lib/api'
import { Milestone } from '../aktivitas/Progress'

const persen = (n) => (n == null ? '–' : `${fmtAngka(n)}%`)

export function PesertaBimbingan() {
  const d = useData('/peserta?per_page=100&sort=nama')
  return (
    <Halaman judul="Peserta bimbingan" ket="Daftar peserta KP/TA yang ditempatkan di bawah bimbingan Anda.">
      <Muat d={d} kosong="Belum ada peserta yang ditempatkan di bawah bimbingan Anda.">
        {(data) => (
          <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            {data.map((p) => (
              <Link
                key={p.id}
                to={`/bimbingan/${p.id}`}
                className="kaca group block min-w-0 space-y-3.5 rounded-2xl p-5 transition-[border-color,box-shadow,background-color] hover:border-white hover:bg-white/62 hover:shadow-naik"
              >
                <div className="flex items-start justify-between gap-2.5">
                  <div className="flex min-w-0 items-center gap-3">
                    <Avatar nama={p.nama} foto={p.foto} />
                    <div className="min-w-0">
                      <h2 className="truncate group-hover:text-primary">{p.nama}</h2>
                      <p className="truncate text-[12.5px] text-sekunder">{p.unit_kerja} · {p.jenis}</p>
                    </div>
                  </div>
                  <StatusBadge status={p.status} />
                </div>
                <ProgressBar label={`Progress ${p.nama}`} nilai={p.progress} />
                <dl className="grid grid-cols-3 gap-2 rounded-xl border border-garis/80 bg-kanvas/70 p-2.5 text-center text-[12px]">
                  <div>
                    <dt className="text-sekunder">Kehadiran</dt>
                    <dd className="mt-0.5 text-[15px] font-bold text-teks tabular-nums">{persen(p.kehadiran.persen)}</dd>
                  </div>
                  <div className="border-x border-garis">
                    <dt className="text-sekunder">Jam</dt>
                    <dd className="mt-0.5 text-[15px] font-bold text-teks tabular-nums">{Math.floor(p.menit / 60)}</dd>
                  </div>
                  <div>
                    <dt className="text-sekunder">Menunggu</dt>
                    <dd className={cx('mt-0.5 text-[15px] font-bold tabular-nums', p.menunggu > 0 ? 'text-primary' : 'text-teks')}>{p.menunggu}</dd>
                  </div>
                </dl>
              </Link>
            ))}
          </div>
        )}
      </Muat>
    </Halaman>
  )
}

function ModalKoreksi({ a, tutup, selesai }) {
  const [jam, setJam] = useState('')
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  return (
    <Modal judul="Koreksi check-out" tutup={tutup} lebar="max-w-sm">
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          if ((await kirim(() => api.put(`/absensi/${a.id}`, { check_out: jam }))).ok) {
            toast('Check-out dikoreksi.')
            selesai()
            tutup()
          }
        }}
      >
        <p>{fmtTanggal(a.tanggal, true)}, check-in {a.check_in}.</p>
        {pesan && !errors.check_out && <Alert nada="error">{pesan}</Alert>}
        <FormField label="Jam check-out" type="time" wajib value={jam} onChange={(e) => setJam(e.target.value)} error={errors.check_out} />
        <div className="flex justify-end gap-2">
          <Button jenis="secondary" onClick={tutup}>Batal</Button>
          <Button type="submit" memuat={memuat}>Simpan</Button>
        </div>
      </form>
    </Modal>
  )
}

function ModalCatat({ p, tanggal, tutup, selesai }) {
  const [f, setF] = useState({ check_in: '', check_out: '', alasan: '' })
  const { errors, pesan, memuat, kirim } = useKirim()
  const toast = useToast()
  const isi = (k) => ({ wajib: true, value: f[k], onChange: (e) => setF({ ...f, [k]: e.target.value }), error: errors[k] })
  return (
    <Modal judul="Catat absensi" tutup={tutup} lebar="max-w-md">
      <form
        noValidate className="space-y-4"
        onSubmit={async (e) => {
          e.preventDefault()
          if ((await kirim(() => api.post('/absensi', { ...f, peserta_id: p.id, tanggal }))).ok) {
            toast('Absensi dicatat.')
            selesai()
            tutup()
          }
        }}
      >
        <p>{p.nama}, {fmtTanggal(tanggal, true)}. Pakai kalau peserta masuk tetapi tidak bisa check-in.</p>
        {pesan && !Object.keys(errors).length && <Alert nada="error">{pesan}</Alert>}
        <div className="grid grid-cols-2 gap-4">
          <FormField label="Jam check-in" type="time" {...isi('check_in')} />
          <FormField label="Jam check-out" type="time" {...isi('check_out')} />
        </div>
        <FormField as="textarea" label="Alasan" placeholder="Misalnya HP mati, atau dinas di luar area…" {...isi('alasan')} />
        <p className="text-[12.5px] text-sekunder">Tersimpan di riwayat dengan nama Anda, dan peserta mendapat notifikasi.</p>
        <div className="flex justify-end gap-2">
          <Button jenis="secondary" onClick={tutup}>Batal</Button>
          <Button type="submit" memuat={memuat}>Simpan</Button>
        </div>
      </form>
    </Modal>
  )
}

function Kehadiran({ d, p, bisaUbah }) {
  const [koreksi, setKoreksi] = useState(null)
  const [catat, setCatat] = useState(null)
  return (
    <Kartu judul="Kehadiran" ikon={CalendarCheck2}>
      <Muat d={d}>
        {({ hari }) => (hari.length ? (
          <ul className="max-h-80 divide-y divide-garis overflow-y-auto">
            {hari.map((h) => (
              <li key={h.tanggal} className="flex flex-wrap items-center gap-x-3 gap-y-1 py-2.5 pr-1">
                <span className="min-w-36 flex-1 font-medium text-teks">{fmtTanggal(h.tanggal, true)}</span>
                {h.check_in && <span className="text-[13px] text-sekunder tabular-nums">{h.check_in} – {h.check_out ?? '…'}</span>}
                <StatusBadge status={h.status} />
                {bisaUbah && h.status === 'belum_lengkap' && <Button kecil jenis="secondary" onClick={() => setKoreksi(h)}>Koreksi</Button>}
                {bisaUbah && h.status === 'alpa' && <Button kecil jenis="secondary" onClick={() => setCatat(h.tanggal)}>Catat absensi</Button>}
              </li>
            ))}
          </ul>
        ) : (
          <EmptyState teks="Belum ada data kehadiran." />
        ))}
      </Muat>
      {p.penempatan && <div className="mt-4 border-t border-garis pt-4"><CetakPresensi p={p} /></div>}
      {koreksi && <ModalKoreksi a={koreksi} tutup={() => setKoreksi(null)} selesai={d.muatUlang} />}
      {catat && <ModalCatat p={p} tanggal={catat} tutup={() => setCatat(null)} selesai={d.muatUlang} />}
    </Kartu>
  )
}

export function DetailBimbingan() {
  const { id } = useParams()
  const d = useData(`/peserta/${id}`)
  const absen = useData(`/absensi?peserta_id=${id}`)
  const jurnal = useData(`/jurnal?peserta_id=${id}&sort=-tanggal&per_page=100`)
  const sheet = useData(`/timesheet?peserta_id=${id}`)
  if (d.error) return <Kartu><GagalMuat error={d.error} ulang={d.muatUlang} /></Kartu>
  if (d.memuat) return <Rangka />
  const p = d.data
  const aktif = p.status === 'aktif'
  return (
    <Halaman
      judul={p.nama} ket={`${p.jenis} · ${p.universitas} · ${p.unit_kerja}`}
      aksi={(
        <Link
          to={`/bimbingan/${p.id}/penilaian`}
          className="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-4 text-[13.5px] font-semibold text-white shadow-[0_1px_2px_rgb(11_79_138/0.25)] transition-colors hover:bg-primary-hover"
        >
          <Award size={16} aria-hidden />
          Form penilaian
        </Link>
      )}
    >
      <Link to="/bimbingan" className="tautan inline-flex items-center gap-1.5 text-[13.5px]"><ArrowLeft size={15} aria-hidden /> Kembali ke peserta bimbingan</Link>
      <div className="kaca flex flex-wrap items-center gap-4 rounded-2xl p-4">
        <Avatar nama={p.nama} foto={p.foto} besar />
        <div className="min-w-0 flex-1 basis-52">
          <p className="font-semibold text-teks">Masa magang {masaMagang(p)}</p>
          <p className="text-[13px] text-sekunder">Pembimbing: {p.pembimbing}. Nilai diberikan oleh {p.penilai}.</p>
        </div>
        {aktif ? p.penempatan && <UbahMasa p={p} selesai={() => { d.muatUlang(); absen.muatUlang() }} /> : <UnduhPaket p={p} />}
      </div>
      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <StatCard label="Kehadiran" nilai={persen(absen.data?.rekap.persen)} ikon={CalendarCheck2} nada="sukses" ket={absen.data && `${absen.data.rekap.terlambat} terlambat, ${absen.data.rekap.alpa} alpa, ${absen.data.rekap.belum_lengkap} tanpa check-out`} />
        <StatCard label="Jam disetujui" nilai={sheet.data ? fmtJam(sheet.data.reduce((n, x) => n + x.menit, 0)) : '…'} ikon={Clock} nada="primary" />
        <StatCard label="Progress" nilai={`${p.progress}%`} ikon={TrendingUp} nada="primary" />
        <StatCard label="Jurnal menunggu" nilai={jurnal.data?.filter((j) => j.status === 'diajukan').length ?? '…'} ikon={ClipboardCheck} nada="revisi" />
      </div>
      <div className="grid items-start gap-5 lg:grid-cols-2">
        <Milestone pesertaId={p.id} bisaUbah={aktif} />
        <Kehadiran d={absen} p={p} bisaUbah={aktif} />
        <Kartu judul="Jurnal" ikon={BookOpen}>
          <Muat d={jurnal} kosong="Peserta belum mengisi jurnal.">
            {(data) => (
              <div className="max-h-96 divide-y divide-garis overflow-y-auto">
                {data.map((j) => (
                  <details key={j.id} className="group py-2.5">
                    <summary className="flex items-center justify-between gap-3 rounded-lg px-2 py-1 hover:bg-kanvas">
                      <span className="font-medium text-teks">{fmtTanggal(j.tanggal, true)}</span>
                      <StatusBadge status={j.status} />
                    </summary>
                    <ul className="mt-2 space-y-1.5 rounded-lg bg-kanvas/60 p-3">
                      {j.kegiatan.map((k, i) => <li key={i} className="break-words"><span className="font-semibold text-primary tabular-nums">{k.jam_mulai} – {k.jam_selesai}</span> {k.uraian}</li>)}
                      {j.lampiran.map((f) => <li key={f.id}><Berkas file={f} /></li>)}
                    </ul>
                    {j.status === 'diajukan' && <Link className="tautan mt-2 inline-block px-2 text-[13px]" to={`/validasi?id=${j.id}`}>Validasi jurnal ini</Link>}
                  </details>
                ))}
              </div>
            )}
          </Muat>
        </Kartu>
        <Kartu judul="Dokumen" ikon={FolderOpen}>
          <Dokumen pesertaId={p.id} />
        </Kartu>
        <Kartu judul="Riwayat aktivitas" ikon={History}>
          <RiwayatAktivitas pesertaId={p.id} />
        </Kartu>
        <Kartu judul="Feedback" ikon={MessageSquare}>
          <Feedback pesertaId={p.id} bisaTulis />
        </Kartu>
      </div>
    </Halaman>
  )
}
