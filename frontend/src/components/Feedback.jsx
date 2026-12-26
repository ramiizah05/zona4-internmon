import { MessageSquarePlus } from 'lucide-react'
import { useState } from 'react'
import { api, useData } from '../lib/api'
import { fmtWaktu } from '../lib/aturan'
import { Avatar, Button, FormField, Muat, useKirim, useToast } from './ui'

export function Feedback({ pesertaId, bisaTulis }) {
  const d = useData(`/peserta/${pesertaId}/feedback`)
  const [isi, setIsi] = useState('')
  const { errors, memuat, kirim } = useKirim()
  const toast = useToast()
  return (
    <div className="space-y-4">
      {bisaTulis && (
        <form
          noValidate className="space-y-2.5 rounded-xl border border-garis bg-kanvas/50 p-3.5"
          onSubmit={async (e) => {
            e.preventDefault()
            const r = await kirim(() => api.post(`/peserta/${pesertaId}/feedback`, { isi }))
            if (r.ok) {
              setIsi('')
              toast('Feedback terkirim.')
              d.muatUlang()
            }
          }}
        >
          <FormField as="textarea" label="Feedback untuk peserta" placeholder="Tulis arahan, apresiasi, atau catatan evaluasi untuk peserta…" value={isi} onChange={(e) => setIsi(e.target.value)} error={errors.isi} />
          <Button type="submit" ikon={MessageSquarePlus} memuat={memuat}>Kirim feedback</Button>
        </form>
      )}
      <Muat d={d} baris={2} kosong="Belum ada feedback dari pembimbing.">
        {(data) => (
          <ul className="space-y-2.5">
            {data.map((f) => (
              <li key={f.id} className="flex items-start gap-3 rounded-xl border border-garis bg-kanvas/40 p-3.5">
                {f.penulis && <Avatar nama={f.penulis} foto={f.foto} />}
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-baseline justify-between gap-2">
                    <span className="text-[13px] font-semibold text-teks">{f.penulis}</span>
                    <span className="text-[12px] text-sekunder">{fmtWaktu(f.dibuat_at)}</span>
                  </div>
                  <p className="mt-1 break-words text-teks">{f.isi}</p>
                </div>
              </li>
            ))}
          </ul>
        )}
      </Muat>
    </div>
  )
}
