import { cx } from './ui'
import { fmtAngka, NILAI_MAKSIMAL, nilaiKelompok, perKelompok, predikat } from '../lib/aturan'

export function RincianNilai({ nilai }) {
  const lengkap = nilai.detail.every((d) => d.skor != null)
  const p = predikat(nilai.nilai_akhir)
  return (
    <div className="space-y-3">
      <div className="overflow-hidden rounded-xl border border-garis">
        <table className="w-full text-left">
          <thead className="border-b border-garis bg-kanvas/80 text-[12px] text-sekunder">
            <tr>
              <th scope="col" className="px-3.5 py-2.5 font-semibold">Unsur penilaian</th>
              <th scope="col" className="px-3.5 py-2.5 text-right font-semibold">Bobot</th>
              <th scope="col" className="px-3.5 py-2.5 text-right font-semibold">Nilai</th>
            </tr>
          </thead>
          {perKelompok(nilai.detail).map((k) => (
            <tbody key={k.id} className="divide-y divide-white/50 border-t border-garis bg-white/25 first-of-type:border-t-0">
              {k.nama && (
                <tr className="bg-kanvas/60">
                  <th scope="rowgroup" colSpan={2} className="px-3.5 py-2 font-semibold text-teks">{k.nama}</th>
                  <td className="px-3.5 py-2 text-right font-bold text-teks tabular-nums">{k.baris.some((d) => d.skor == null) ? '–' : fmtAngka(nilaiKelompok(k.baris))}</td>
                </tr>
              )}
              {k.baris.map((d) => (
                <tr key={d.kriteria_id}>
                  <td className={cx('px-3.5 py-2.5 text-teks', k.nama && 'pl-6')}>{d.nama}</td>
                  <td className="px-3.5 py-2.5 text-right text-sekunder tabular-nums">{fmtAngka(d.bobot)}%</td>
                  <td className="px-3.5 py-2.5 text-right font-semibold text-teks tabular-nums">{d.skor == null ? '–' : fmtAngka(d.skor)}</td>
                </tr>
              ))}
            </tbody>
          ))}
        </table>
      </div>
      <div className="flex items-center justify-between gap-3 rounded-xl border border-pending-garis bg-pending-bg/60 px-4 py-3">
        <div>
          <span className="block font-semibold text-teks">{lengkap ? 'Nilai akhir' : 'Nilai sementara'}</span>
          <span className="text-[12px] text-sekunder">{lengkap ? `${p.huruf}, ${p.arti}. ` : ''}Skala 0–{NILAI_MAKSIMAL}</span>
        </div>
        <span className="text-[28px] leading-9 font-bold text-primary tabular-nums">{fmtAngka(nilai.nilai_akhir)}</span>
      </div>
    </div>
  )
}
