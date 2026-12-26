import { useCallback, useEffect, useState } from 'react'

export class ApiError extends Error {
  constructor(status, { message, errors } = {}) {
    super(message || 'Terjadi kesalahan di server.')
    this.status = status
    this.errors = errors ?? {}
  }
}

const DASAR = '/api/v1'
// Penanda "tab ini pernah login", untuk membedakan sesi habis dari belum login.
const TANDA = 'zona4-internmon-masuk'

const tokenCsrf = () => decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '')
const ambilCsrf = () => fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' })

async function kirimPermintaan(metode, url, body) {
  if (metode !== 'GET' && !tokenCsrf()) await ambilCsrf()
  const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
  if (metode !== 'GET') headers['X-XSRF-TOKEN'] = tokenCsrf()
  let isi
  if (body instanceof File) {
    isi = new FormData()
    isi.append('file', body)
  } else if (body instanceof FormData) {
    isi = body
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
    isi = JSON.stringify(body)
  }
  return fetch(DASAR + url, { method: metode, headers, body: isi, credentials: 'same-origin' })
}

async function minta(metode, url, body) {
  let res
  try {
    res = await kirimPermintaan(metode, url, body)
    if (res.status === 419) {
      await ambilCsrf()
      res = await kirimPermintaan(metode, url, body)
    }
  } catch {
    throw new ApiError(0, { message: 'Tidak bisa terhubung ke server. Periksa jaringan, lalu coba lagi.' })
  }

  if (!res.ok) {
    const e = new ApiError(res.status, await res.json().catch(() => ({})))
    if (e.status === 401 && sessionStorage.getItem(TANDA)) {
      sessionStorage.removeItem(TANDA)
      e.errors = { ...e.errors, sesi: 'habis' }
    }
    if (e.status === 401 || e.errors.akun === 'nonaktif') window.dispatchEvent(new CustomEvent('api:sesi', { detail: e }))
    throw e
  }

  if (url === '/auth/login' || url === '/auth/me') sessionStorage.setItem(TANDA, '1')
  if (url === '/auth/logout') sessionStorage.removeItem(TANDA)
  // Berkas dan ekspor dibalas sebagai isi mentah, selain itu JSON.
  if (res.headers.get('content-disposition')) return { data: await res.blob() }
  return res.json()
}

export const api = {
  get: (url) => minta('GET', url),
  post: (url, body) => minta('POST', url, body),
  put: (url, body) => minta('PUT', url, body),
  hapus: (url) => minta('DELETE', url),
}

let info
// Mode demo ditentukan server (AKUN_CONTOH); ditanyakan sekali saja.
export function useDemo() {
  const [demo, setDemo] = useState(false)
  useEffect(() => {
    info ??= api.get('/info').then((r) => r.data.akun_contoh, () => {
      info = null
      return false
    })
    info.then(setDemo)
  }, [])
  return demo
}

export function query(params) {
  const s = new URLSearchParams(Object.entries(params).filter(([, v]) => v !== '' && v != null)).toString()
  return s ? `?${s}` : ''
}

export function useData(url) {
  const [s, setS] = useState({ url: null, data: null, meta: null, error: null })
  const [n, setN] = useState(0)
  useEffect(() => {
    if (!url) return
    let batal = false
    api.get(url).then(
      (r) => !batal && setS({ url, data: r.data, meta: r.meta, error: null }),
      (error) => !batal && setS({ url, data: null, meta: null, error }),
    )
    return () => {
      batal = true
    }
  }, [url, n])
  const muatUlang = useCallback(() => setN((x) => x + 1), [])
  const basi = s.url !== url
  return { data: basi ? null : s.data, meta: basi ? null : s.meta, error: basi ? null : s.error, memuat: basi, muatUlang }
}
