import { Award, FolderOpen, MessageSquare } from 'lucide-react'
import { Dokumen } from '../../components/Dokumen'
import { Feedback } from '../../components/Feedback'
import { UnduhPaket } from '../../components/Magang'
import { RincianNilai } from '../../components/Nilai'
import { EmptyState, Halaman, Kartu, Muat, TombolCetak } from '../../components/ui'
import { useData } from '../../lib/api'
import { useSesi } from '../../lib/sesi'

export function DokumenHasil() {
  const id = useSesi().user.peserta_id
  const p = useData(`/peserta/${id}`)
  const nilai = useData(`/peserta/${id}/penilaian`)
  return (
    <Halaman judul="Dokumen dan hasil" ket="Unggah berkas administrasi KP/TA serta lihat nilai akhir dan catatan pembimbing." aksi={p.data && <UnduhPaket p={p.data} />}>
      <div className="grid items-start gap-5 lg:grid-cols-2">
        <Kartu judul="Dokumen Anda" ikon={FolderOpen}>
          <Dokumen pesertaId={id} bolehUnggah={p.data?.status === 'aktif'} />
        </Kartu>
        <div className="min-w-0 space-y-5">
          <Kartu
            judul="Nilai" ikon={Award}
            aksi={nilai.data?.status === 'difinalisasi' && <TombolCetak kecil url={`/peserta/${id}/penilaian/cetak`} nama="Formulir penilaian">Cetak formulir</TombolCetak>}
          >
            <Muat d={nilai}>
              {(n) => (n.status === 'difinalisasi' ? <RincianNilai nilai={n} /> : <EmptyState teks="Nilai belum keluar. Akan tampil di sini setelah pembimbing memfinalisasinya." />)}
            </Muat>
          </Kartu>
          <Kartu judul="Feedback pembimbing" ikon={MessageSquare}>
            <Feedback pesertaId={id} />
          </Kartu>
        </div>
      </div>
    </Halaman>
  )
}
