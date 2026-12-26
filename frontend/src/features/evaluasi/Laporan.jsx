import { FileSpreadsheet, FileText, SlidersHorizontal } from 'lucide-react'
import { useState } from 'react'
import { Button, cx, EmptyState, FormField, Halaman, Kartu, Muat, Pilih, simpanUnduhan, useToast } from '../../components/ui'
import { fmtAngka, hariIni } from '../../lib/aturan'
import { api, query, useData } from '../../lib/api'
import { JENIS_LAPORAN, namaBerkas, susun } from '../../lib/ekspor'

// Ekspor besar dikerjakan antrean di server: tunggu sampai berkasnya siap.
async function ambilEkspor(params) {
  let r = await api.get(`/laporan/export${query(params)}`)
  if (r.data instanceof Blob) return r.data
  const { id } = r.data
  for (let i = 0; i < 200; i++) {
    await new Promise((lanjut) => setTimeout(lanjut, 1500))
    r = await api.get(`/laporan/ekspor/${id}`)
    if (r.data.status === 'selesai') return (await api.get(`/laporan/ekspor/${id}/unduh`)).data
    if (r.data.status === 'gagal') break
  }
  throw new Error('Ekspor gagal di server.')
}

const rentang = (p) => ({ dari: p.tanggal_mulai, sampai: p.tanggal_selesai < hariIni() || p.tanggal_mulai > hariIni() ? p.tanggal_selesai : hariIni() })

function Isi({ periode }) {
  const unit = useData('/unit-kerja?per_page=100&sort=nama').data ?? []
  const [f, setF] = useState(() => {
    const p = periode.find((x) => x.status === 'berjalan') ?? periode[0]
    return { jenis: 'peserta', periode_id: p?.id ?? '', unit_kerja_id: '', ...(p ? rentang(p) : { dari: hariIni(), sampai: hariIni() }) }
  })
  const [proses, setProses] = useState('')
  const toast = useToast()
  const terbalik = f.dari && f.sampai && f.sampai < f.dari
  const siap = f.dari && f.sampai && !terbalik
  const d = useData(siap ? `/rekap${query(f)}` : null)
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })

  const gantiPeriode = (e) => {
    const p = periode.find((x) => x.id === Number(e.target.value))
    const semua = { dari: periode.map((x) => x.tanggal_mulai).sort()[0], sampai: hariIni() }
    setF({ ...f, periode_id: e.target.value, ...(p ? rentang(p) : semua) })
  }
  const ekspor = async (ekstensi) => {
    setProses(ekstensi)
    try {
      const nama = namaBerkas(f.jenis, f.dari, f.sampai, ekstensi)
      simpanUnduhan(await ambilEkspor({ ...f, format: ekstensi }), nama)
      toast(`${nama} diunduh.`)
    } catch (e) {
      console.error(e)
      toast('Ekspor gagal. Coba lagi.', 'error')
    } finally {
      setProses('')
    }
  }
  const tabel = d.data && susun(f.jenis, d.data)
  const kosong = !tabel?.baris.length

  return (
    <>
      <Kartu judul="Filter" ikon={SlidersHorizontal}>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
          <FormField as="select" label="Jenis laporan" value={f.jenis} onChange={set('jenis')}>
            {Object.entries(JENIS_LAPORAN).map(([id, nama]) => <option key={id} value={id}>{nama}</option>)}
          </FormField>
          <Pilih label="Periode" kosong="Semua periode" opsi={periode} value={f.periode_id} onChange={gantiPeriode} />
          <Pilih label="Lokasi penugasan" kosong="Semua lokasi" opsi={unit} value={f.unit_kerja_id} onChange={set('unit_kerja_id')} />
          <FormField label="Dari tanggal" type="date" value={f.dari} onChange={set('dari')} error={!f.dari && 'Tanggal awal wajib diisi.'} />
          <FormField label="Sampai tanggal" type="date" value={f.sampai} onChange={set('sampai')} error={terbalik ? 'Tidak boleh sebelum tanggal awal.' : !f.sampai && 'Tanggal akhir wajib diisi.'} />
        </div>
      </Kartu>
      <Kartu
        polos judul={`Pratinjau${tabel ? ` (${tabel.baris.length} baris)` : ''}`}
        aksi={(
          <div className="flex flex-wrap gap-2">
            <Button jenis="secondary" ikon={FileText} memuat={proses === 'pdf'} disabled={kosong || !!proses} onClick={() => ekspor('pdf')}>Ekspor PDF</Button>
            <Button ikon={FileSpreadsheet} memuat={proses === 'xlsx'} disabled={kosong || !!proses} onClick={() => ekspor('xlsx')}>Ekspor Excel</Button>
          </div>
        )}
      >
        {siap ? (
          <Muat d={d}>
            {() => (kosong ? (
              <EmptyState teks={f.jenis === 'nilai' ? 'Belum ada penilaian final untuk filter ini.' : 'Tidak ada data untuk filter ini.'} />
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full text-left whitespace-nowrap">
                  <thead className="border-b border-white/60 bg-white/32 text-[12px] text-sekunder">
                    <tr>{tabel.kolom.map((k) => <th key={k} scope="col" className="px-4 py-3 font-semibold">{k}</th>)}</tr>
                  </thead>
                  <tbody className="divide-y divide-white/50">
                    {tabel.baris.slice(0, 100).map((b, i) => (
                      <tr key={i} className="transition-colors even:bg-white/16 hover:bg-white/42">
                        {b.map((v, n) => (
                          <td key={n} className={cx('px-4 py-2.5', n === 0 && 'font-medium text-teks', typeof v === 'number' && 'text-right tabular-nums')}>
                            {typeof v === 'number' ? fmtAngka(v) : v ?? '–'}
                          </td>
                        ))}
                      </tr>
                    ))}
                  </tbody>
                </table>
                {tabel.baris.length > 100 && <p className="border-t border-garis bg-kanvas/40 px-4 py-3 text-[13px] text-sekunder">Pratinjau menampilkan 100 baris pertama. Berkas ekspor berisi semuanya.</p>}
              </div>
            ))}
          </Muat>
        ) : (
          <EmptyState teks="Lengkapi rentang tanggal untuk melihat pratinjau." />
        )}
      </Kartu>
    </>
  )
}

export function Laporan() {
  const periode = useData('/periode?per_page=100&sort=-tanggal_mulai')
  return (
    <Halaman judul="Laporan" ket="Pratinjau dan ekspor rekap resmi KP/TA ke format PDF atau Excel.">
      <Muat d={periode}>{(data) => <Isi periode={data} />}</Muat>
    </Halaman>
  )
}
