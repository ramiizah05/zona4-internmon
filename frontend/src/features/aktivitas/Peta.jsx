import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { useEffect, useRef, useState } from 'react'

const BIRU = '#0b4f8a'
const MERAH = '#e31e24'

// Leaflet membaca string sebagai HTML, jadi nama dari database dipasang sebagai teks.
function teks(isi) {
  const el = document.createElement('span')
  el.textContent = isi
  return el
}

/** Peta area absensi dan posisi perangkat. Dimuat terpisah karena Leaflet cukup besar. */
export default function Peta({ area, posisi }) {
  const wadah = useRef(null)
  const peta = useRef(null)
  const { nama, latitude, longitude, radius } = area
  const [putus, setPutus] = useState(false)

  useEffect(() => {
    // Di layar sentuh, geser satu jari tetap menggulir halaman; peta diperbesar dengan dua jari.
    const m = L.map(wadah.current, { scrollWheelZoom: false, dragging: !L.Browser.mobile })
    m.attributionControl.setPrefix(false)
    const pusat = [latitude, longitude]
    m.fitBounds(L.latLng(pusat).toBounds(radius * 2.2))
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">OpenStreetMap</a>',
    }).on('tileerror', () => setPutus(true)).on('tileload', () => setPutus(false)).addTo(m)
    L.circle(pusat, { radius, color: BIRU, weight: 2, fillOpacity: 0.12, interactive: false }).addTo(m)
    L.circleMarker(pusat, { radius: 6, color: '#fff', weight: 2, fillColor: BIRU, fillOpacity: 1 })
      .bindTooltip(teks(nama), { permanent: true, direction: 'top', offset: [0, -6] })
      .addTo(m)
    peta.current = { m, saya: null }
    return () => {
      m.remove()
      peta.current = null
    }
  }, [nama, latitude, longitude, radius])

  useEffect(() => {
    const p = peta.current
    if (!posisi) {
      p.saya?.grup.remove()
      p.saya = null
      return
    }
    const titik = [posisi.latitude, posisi.longitude]
    if (p.saya) {
      p.saya.akurasi.setLatLng(titik).setRadius(posisi.akurasi)
      p.saya.titik.setLatLng(titik)
      return
    }
    const akurasi = L.circle(titik, { radius: posisi.akurasi, stroke: false, fillColor: MERAH, fillOpacity: 0.12, interactive: false })
    const penanda = L.circleMarker(titik, { radius: 7, color: '#fff', weight: 2, fillColor: MERAH, fillOpacity: 1 }).bindTooltip('Posisi Anda')
    p.saya = { akurasi, titik: penanda, grup: L.layerGroup([akurasi, penanda]).addTo(p.m) }
    // Hanya saat posisi pertama muncul, supaya peta tidak bergeser sendiri sewaktu dilihat.
    p.m.fitBounds(L.latLng([latitude, longitude]).toBounds(radius * 2.2).extend(titik), { padding: [16, 16] })
  }, [posisi, nama, latitude, longitude, radius])

  return (
    <div className="relative h-full w-full">
      <div ref={wadah} role="region" aria-label={`Peta area absensi ${nama}`} className="h-full w-full" />
      {putus && <p className="absolute inset-x-0 top-0 z-[1000] bg-white/90 px-3 py-1.5 text-center text-[12px] text-sekunder">Gambar peta perlu internet. Absensi tetap bisa dipakai.</p>}
    </div>
  )
}
