import { useCallback, useEffect, useState } from 'react'
import { ApiError } from './api'

const OPSI = { enableHighAccuracy: true, timeout: 20000, maximumAge: 10000 }
const PESAN = {
  1: 'Izin lokasi ditolak. Izinkan akses lokasi untuk situs ini di browser, lalu coba lagi.',
  2: 'Lokasi perangkat tidak ditemukan. Nyalakan GPS atau Wi-Fi, lalu coba lagi.',
  3: 'Lokasi perangkat terlalu lama terbaca. Coba lagi, sebaiknya di dekat jendela atau di luar ruangan.',
}

const dari = ({ coords }) => ({ latitude: coords.latitude, longitude: coords.longitude, akurasi: coords.accuracy })

const ambilPosisi = () =>
  new Promise((ya, tidak) => {
    const gagal = (pesan) => tidak(new ApiError(0, { message: pesan }))
    // Browser hanya memberi lokasi di HTTPS atau localhost.
    if (!window.isSecureContext || !navigator.geolocation) return gagal('Browser ini tidak bisa membaca lokasi. Buka aplikasi lewat HTTPS.')
    navigator.geolocation.getCurrentPosition((p) => ya(dari(p)), (e) => gagal(PESAN[e.code]), OPSI)
  })

/** Posisi perangkat. Selama `pantau`, ikut diperbarui, tapi baru setelah pengguna memberi izin. */
export function usePosisi(pantau) {
  const [posisi, setPosisi] = useState(null)
  const [diizinkan, setDiizinkan] = useState(false)

  useEffect(() => {
    let batal = false
    navigator.permissions?.query({ name: 'geolocation' }).then((p) => !batal && p.state === 'granted' && setDiizinkan(true), () => {})
    return () => {
      batal = true
    }
  }, [])

  useEffect(() => {
    if (!pantau || !diizinkan || !navigator.geolocation) return
    const id = navigator.geolocation.watchPosition((p) => setPosisi(dari(p)), (e) => {
      if (e.code !== 1) return
      setPosisi(null)
      setDiizinkan(false)
    }, OPSI)
    return () => navigator.geolocation.clearWatch(id)
  }, [pantau, diizinkan])

  const ambil = useCallback(async () => {
    const p = await ambilPosisi()
    setPosisi(p)
    setDiizinkan(true)
    return p
  }, [])

  return { posisi, ambil }
}
