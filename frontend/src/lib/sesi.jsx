import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import { useLocation } from 'react-router'
import { api } from './api'

const Ctx = createContext(null)
export const useSesi = () => useContext(Ctx)

export function SesiProvider({ children }) {
  const [user, setUser] = useState(undefined)
  const [notif, setNotif] = useState(0)
  const [putus, setPutus] = useState(null)
  const lokasi = useLocation()

  useEffect(() => {
    api.get('/auth/me').then((r) => setUser(r.data), () => setUser(null))
  }, [])

  useEffect(() => {
    // Hanya mencatat sebabnya; PerluLogin yang menentukan tujuan, supaya tidak ada dua pengalihan yang berebut.
    const f = ({ detail: e }) => {
      const sebab = e.errors.akun === 'nonaktif' ? 'nonaktif' : e.errors.sesi === 'habis' ? 'habis' : null
      setPutus((lama) => sebab ?? lama)
      setUser(null)
    }
    window.addEventListener('api:sesi', f)
    return () => window.removeEventListener('api:sesi', f)
  }, [])

  useEffect(() => {
    if (user) setPutus(null)
  }, [user])

  const segarkanNotif = useCallback(() => {
    api.get('/notifikasi?per_page=1').then((r) => setNotif(r.meta.belum_dibaca), () => {})
  }, [])
  const siap = user && !user.wajib_ganti_password
  useEffect(() => {
    if (siap) segarkanNotif()
  }, [siap, lokasi.pathname, segarkanNotif])

  // Muat ulang penuh: tidak ada alamat atau data pengguna sebelumnya yang terbawa.
  const keluar = async () => {
    await api.post('/auth/logout').catch(() => {})
    window.location.assign('/login')
  }
  return <Ctx value={{ user, setUser, putus, notif, segarkanNotif, keluar }}>{children}</Ctx>
}
