import { Bell, CheckCheck, ChevronRight } from 'lucide-react'
import { useNavigate } from 'react-router'
import { Button, cx, Halaman, Kartu, Muat, useDaftar } from '../../components/ui'
import { fmtWaktu } from '../../lib/aturan'
import { api, query, useData } from '../../lib/api'
import { useSesi } from '../../lib/sesi'

export function Notifikasi() {
  const [q, ubah] = useDaftar()
  const d = useData(`/notifikasi${query(q)}`)
  const { segarkanNotif } = useSesi()
  const navigate = useNavigate()
  const baca = async (body) => {
    await api.post('/notifikasi/baca', body)
    segarkanNotif()
    d.muatUlang()
  }
  const belum = d.meta?.belum_dibaca ?? 0
  return (
    <Halaman
      judul="Notifikasi"
      ket={belum > 0 ? `${belum} pemberitahuan belum dibaca.` : 'Semua pemberitahuan sudah dibaca.'}
      aksi={belum > 0 && <Button jenis="secondary" ikon={CheckCheck} onClick={() => baca({})}>Tandai semua dibaca</Button>}
    >
      <Kartu polos>
        <Muat d={d} kosong="Belum ada notifikasi. Persetujuan, revisi, dan tenggat akan muncul di sini.">
          {(data) => (
            <ul className="divide-y divide-garis">
              {data.map((n) => (
                <li key={n.id}>
                  <button
                    type="button"
                    onClick={async () => { await baca({ id: n.id }); navigate(n.tautan) }}
                    className={cx(
                      'flex w-full items-start gap-3.5 px-5 py-4 text-left transition-colors -outline-offset-2 hover:bg-kanvas',
                      !n.dibaca && 'bg-pending-bg/55 hover:bg-pending-bg/80',
                    )}
                  >
                    <span className={cx('mt-0.5 grid size-8 flex-none place-items-center rounded-lg', !n.dibaca ? 'bg-primary text-white' : 'bg-draft-bg text-sekunder')} aria-hidden>
                      <Bell size={15} />
                    </span>
                    <span className="min-w-0 flex-1">
                      <span className="flex flex-wrap items-center gap-2">
                        <span className="font-semibold text-teks">{n.judul}</span>
                        {!n.dibaca && <span className="rounded-full bg-primary px-2 py-0.5 text-[11px] leading-4 font-semibold text-white">Baru</span>}
                      </span>
                      <span className="mt-0.5 block break-words text-teks/90">{n.isi}</span>
                      <span className="mt-1 block text-[12px] text-sekunder">{fmtWaktu(n.dibuat_at)}</span>
                    </span>
                    <ChevronRight size={16} className="mt-1 flex-none text-sekunder" aria-hidden />
                  </button>
                </li>
              ))}
            </ul>
          )}
        </Muat>
        {d.meta?.last_page > 1 && (
          <div className="flex items-center justify-between border-t border-garis bg-kanvas/40 p-4">
            <Button kecil jenis="secondary" disabled={d.meta.page === 1} onClick={() => ubah({ page: d.meta.page - 1 })}>Lebih baru</Button>
            <Button kecil jenis="secondary" disabled={d.meta.page === d.meta.last_page} onClick={() => ubah({ page: d.meta.page + 1 })}>Lebih lama</Button>
          </div>
        )}
      </Kartu>
    </Halaman>
  )
}
