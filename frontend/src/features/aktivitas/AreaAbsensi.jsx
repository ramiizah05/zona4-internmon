import { LocateFixed } from 'lucide-react'
import { lazy, Suspense } from 'react'
import { Alert, Button, useKirim, useToast } from '../../components/ui'
import { fmtJarak, jarakMeter } from '../../lib/aturan'

const Peta = lazy(() => import('./Peta'))

function Keterangan({ area, posisi }) {
  if (!posisi) return <p className="text-[12px] text-sekunder">Check-in dan check-out hanya bisa dalam radius {area.radius} m dari {area.nama}.</p>
  if (posisi.akurasi > area.radius) {
    return <Alert nada="peringatan">Lokasi perangkat belum akurat (±{fmtJarak(posisi.akurasi)}). Nyalakan GPS atau Wi-Fi.</Alert>
  }
  const jarak = jarakMeter(posisi, area)
  return jarak <= area.radius
    ? <Alert nada="sukses">Anda di dalam area absensi, {fmtJarak(jarak)} dari {area.nama}.</Alert>
    : <Alert nada="peringatan">Anda di luar area absensi, {fmtJarak(jarak)} dari {area.nama}. Batasnya {area.radius} m.</Alert>
}

/** Peta dan status posisi. Keputusan akhirnya tetap di server. */
export function AreaAbsensi({ area, posisi, ambil, perlu }) {
  const toast = useToast()
  const { memuat, kirim } = useKirim()
  if (!area) return <Alert nada="peringatan">Titik absensi lokasi Anda belum diatur. Hubungi admin.</Alert>

  const aktifkan = async () => {
    const r = await kirim(ambil)
    if (!r.ok) toast(r.error.message, 'error')
  }

  return (
    <div className="space-y-3">
      {/* isolate: lapisan Leaflet memakai z-index tinggi dan tidak boleh menutupi menu. */}
      <div className="isolate h-56 overflow-hidden rounded-xl border border-garis bg-kanvas">
        <Suspense fallback={null}>
          <Peta area={area} posisi={perlu ? posisi : null} />
        </Suspense>
      </div>
      {perlu && (
        <div aria-live="polite">
          <Keterangan area={area} posisi={posisi} />
        </div>
      )}
      {perlu && !posisi && <Button jenis="secondary" className="w-full" ikon={LocateFixed} memuat={memuat} onClick={aktifkan}>Tampilkan posisi saya</Button>}
    </div>
  )
}
