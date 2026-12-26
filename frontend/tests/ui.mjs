// Uji tampilan di Chrome terhadap server asli. Jalankan `npm run build` dulu (MySQL harus menyala), lalu `npm run test:ui`.
// Memakai database zona4_ui dan folder penyimpanan sementara, jadi data aplikasi tidak tersentuh.
import { execFileSync, spawn } from 'node:child_process'
import { mkdirSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs'
import { homedir, tmpdir } from 'node:os'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'
import puppeteer from 'puppeteer-core'

// Server bawaan PHP melayani satu permintaan sekaligus, jadi tiap jalur uji punya server sendiri.
const PORT = { laptop: 8001, hp: 8002, demo: 8003, 'laptop-admin': 8004, 'hp-admin': 8005, akun: 8006 }
const asal = (nama) => `http://127.0.0.1:${PORT[nama]}`
const BACKEND = fileURLToPath(new URL('../../backend/', import.meta.url))
const PHP = process.env.PHP ?? join(homedir(), 'scoop/apps/php84/current/php.exe')
const CHROME = process.env.CHROME ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe'
export const HASIL = join(tmpdir(), 'zona4-internmon-ui')
rmSync(HASIL, { recursive: true, force: true })

const SIMPAN = join(HASIL, 'storage')
for (const d of ['framework/cache/data', 'framework/views', 'framework/sessions', 'logs', 'app/private']) mkdirSync(join(SIMPAN, d), { recursive: true })
const env = {
  ...process.env,
  PHP_INI_SCAN_DIR: process.env.PHP_INI_SCAN_DIR ?? `${join(dirname(PHP), 'cli')};${join(dirname(PHP), 'cli/conf.d')};`,
  DB_DATABASE: 'zona4_ui',
  AKUN_CONTOH: 'true',
  LARAVEL_STORAGE_PATH: SIMPAN,
  SANCTUM_STATEFUL_DOMAINS: Object.values(PORT).map((p) => `127.0.0.1:${p}`).join(),
  // Batas rendah supaya jalur ekspor lewat antrean ikut teruji.
  LAPORAN_BATAS_ANTREAN: '5',
}
const artisan = (...args) => execFileSync(PHP, ['artisan', ...args], { cwd: BACKEND, env, encoding: 'utf8' })
const db = (kode) => artisan('tinker', '--execute', kode)
artisan('migrate:fresh', '--seed', '--force')
// Beberapa server menyala bersamaan; tanpa ini mereka berebut menulis tampilan yang sama.
artisan('view:cache')

// variables_order=EGPCS supaya LARAVEL_STORAGE_PATH terbaca di server bawaan PHP.
const router = join(BACKEND, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')
const proses = [
  ...Object.values(PORT).map((p) => spawn(PHP, ['-d', 'variables_order=EGPCS', '-S', `127.0.0.1:${p}`, router], { cwd: join(BACKEND, 'public'), env, stdio: 'ignore' })),
  spawn(PHP, ['artisan', 'queue:work', '--sleep=1', '--tries=1'], { cwd: BACKEND, env, stdio: 'ignore' }),
]
process.on('exit', () => proses.forEach((p) => p.kill()))
for (let i = 0; ; i++) {
  const siapSemua = await Promise.all(Object.keys(PORT).map((n) => fetch(`${asal(n)}/up`).then((r) => r.ok, () => false)))
  if (siapSemua.every(Boolean)) break
  if (i > 50) throw new Error('server uji tidak menyala')
  await new Promise((r) => setTimeout(r, 200))
}

const temuan = []
// Status galat yang sengaja dipicu pada langkah tertentu.
const wajar = new Set()
let antre = 0
const jeda = (ms) => new Promise((r) => setTimeout(r, ms))
const browser = await puppeteer.launch({ executablePath: CHROME, headless: true })

async function halamanBaru(nama, lebar, tinggi) {
  const unduhan = join(HASIL, `unduhan-${nama}`)
  mkdirSync(unduhan)
  const konteks = await browser.createBrowserContext({ downloadBehavior: { policy: 'allow', downloadPath: unduhan } })
  // Perangkat uji berada di titik PEP Prabumulih Field, kecuali diubah langkah tertentu.
  await konteks.overridePermissions(asal(nama), ['geolocation'])
  const page = await konteks.newPage()
  await page.setGeolocation({ latitude: -3.4399872, longitude: 104.2294182, accuracy: 15 })
  page.asal = asal(nama)
  page.berjalan = new Set()
  page.on('request', (r) => {
    // Permintaan halaman sebelumnya dibatalkan browser tanpa selalu dilaporkan.
    if (r.isNavigationRequest()) page.berjalan.clear()
    if (r.url().includes('/api/')) page.berjalan.add(r)
    // Aplikasi dipakai di server tanpa internet; hanya gambar peta yang boleh diambil dari luar.
    const u = new URL(r.url())
    if (u.protocol.startsWith('http') && u.origin !== page.asal && u.hostname !== 'tile.openstreetmap.org') temuan.push(`${nama} ${page.url()} memuat dari luar: ${u.origin}`)
  })
  for (const e of ['requestfinished', 'requestfailed']) page.on(e, (r) => page.berjalan.delete(r))
  page.on('response', (r) => page.berjalan.delete(r.request()))
  await page.setViewport({ width: lebar, height: tinggi })
  page.setDefaultTimeout(20000)
  // 401 (belum login atau sesi habis) dan 422 (validasi) memang bagian dari alur.
  page.on('response', (r) => {
    if (r.status() === 202) antre++
    if (r.status() >= 400 && ![401, 422].includes(r.status()) && !wajar.has(r.status()))
      temuan.push(`${nama} ${page.url()} HTTP ${r.status()} ${new URL(r.url()).pathname}`)
  })
  page.on('pageerror', (e) => temuan.push(`${nama} ${page.url()} pageerror: ${e.message}`))
  page.on('console', (m) => ['error', 'warn'].includes(m.type()) && !m.text().startsWith('Failed to load resource') && temuan.push(`${nama} ${page.url()} console: ${m.text()}`))
  return page
}

const siap = async (page) => {
  await jeda(350)
  await page.waitForFunction(() => !document.querySelector('[aria-label="Memuat data"]'))
}
const buka = async (page, jalur) => {
  await page.goto(page.asal + jalur, { waitUntil: 'networkidle0' })
  await siap(page)
}
const tunggu = (page, teks) => page.waitForFunction((t) => document.body.innerText.includes(t), {}, teks)
async function klik(page, teks) {
  const cari = (t) => [...(document.querySelector('dialog[open]') ?? document).querySelectorAll('button, a')].find((b) => b.textContent.trim() === t && !b.disabled && b.offsetParent)
  await page.waitForFunction(`(${cari})(${JSON.stringify(teks)})`)
  await page.evaluate(`(${cari})(${JSON.stringify(teks)}).click()`)
  await siap(page)
}
async function isi(page, label, nilai, ke = 0) {
  const pasang = (l, v, n) => {
    const akar = document.querySelector('dialog[open]') ?? document
    const el = [...akar.querySelectorAll('label')].filter((x) => x.textContent.replace('*', '').trim().startsWith(l))[n]
    const input = el && document.getElementById(el.htmlFor)
    if (!input) return false
    let isian = v
    if (input.tagName === 'SELECT') {
      const opsi = [...input.options].find((o) => o.textContent === v) ?? (v === '*' ? input.options[1] : null)
      if (!opsi) return false
      isian = opsi.value
    }
    Object.getOwnPropertyDescriptor(Object.getPrototypeOf(input), 'value').set.call(input, isian)
    input.dispatchEvent(new Event('input', { bubbles: true }))
    input.dispatchEvent(new Event('change', { bubbles: true }))
    return true
  }
  await page.waitForFunction(pasang, {}, label, nilai, ke)
}
async function login(page, email, password = 'demo1234') {
  await buka(page, '/login')
  await isi(page, 'Email', email)
  await isi(page, 'Password', password)
  await klik(page, 'Masuk')
  await page.waitForFunction(() => location.pathname !== '/login')
  await siap(page)
}
const keluar = async (page) => {
  if (page.url() === 'about:blank') return
  // Balasan yang masih di jalan bisa memasang lagi cookie sesi yang baru dihapus.
  for (let sepi = 0, i = 0; sepi < 4; i++) {
    if (i > 150) throw new Error(`permintaan tidak selesai: ${[...page.berjalan].map((r) => r.url()).join(', ')}`)
    sepi = page.berjalan.size ? 0 : sepi + 1
    await jeda(100)
  }
  const konteks = page.browserContext()
  await konteks.deleteCookie(...(await konteks.cookies()))
  await page.evaluate(() => sessionStorage.clear())
}
const RUTE = {
  admin: ['/', '/peserta', '/peserta/1', '/peserta/1?tab=penempatan', '/peserta/1?tab=dokumen', '/peserta/7?tab=nilai', '/lokasi', '/periode', '/master', '/master?tab=libur', '/master?tab=kriteria', '/pengguna', '/laporan', '/profil', '/notifikasi', '/tidak-ada', '/jurnal'],
  peserta: ['/', '/jurnal', '/timesheet', '/progress', '/izin', '/dokumen', '/profil', '/notifikasi'],
  pembimbing: ['/', '/validasi', '/persetujuan-izin', '/bimbingan', '/bimbingan/1', '/bimbingan/1/penilaian', '/bimbingan/7', '/laporan', '/profil'],
}

async function jelajah(ukuran, lebar, tinggi, admin) {
  const page = await halamanBaru(admin ? `${ukuran}-admin` : ukuran, lebar, tinggi)
  if (!admin) {
    await buka(page, '/login')
    await page.screenshot({ path: join(HASIL, `${ukuran}-login.png`) })
    await buka(page, '/daftar')
    if (await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1)) temuan.push(`${ukuran} /daftar: melebar`)
    await page.screenshot({ path: join(HASIL, `${ukuran}-daftar.png`), fullPage: true })
  }
  for (const [role, rute] of Object.entries(RUTE).filter(([r]) => (r === 'admin') === admin)) {
    await keluar(page)
    await login(page, `${role}@contoh.id`)
    for (const jalur of rute) {
      await buka(page, jalur)
      const x = await page.evaluate(() => ({
        lebih: document.documentElement.scrollWidth - window.innerWidth,
        judul: document.querySelector('h1')?.textContent,
      }))
      if (x.lebih > 1) temuan.push(`${ukuran} ${role} ${jalur}: melebar ${x.lebih}px`)
      if (!x.judul) temuan.push(`${ukuran} ${role} ${jalur}: tanpa judul`)
      await page.screenshot({ path: join(HASIL, `${ukuran}-${role}${jalur.replace(/[/?=]/g, '_')}.png`), fullPage: true })
    }
  }
}

/** Dua jalur yang tidak saling bergantung: "demo" (dari akun sampai arsip) dan "akun" (daftar, sesi, laporan). */
async function demo(jalur) {
  let bagian = 'demo'
  const page = await halamanBaru(jalur, 1366, 768)
  const UNDUHAN = join(HASIL, `unduhan-${jalur}`)
  const tungguUnduhan = async (syarat) => {
    for (let i = 0; i < 300; i++) {
      const berkas = readdirSync(UNDUHAN).filter((f) => !f.endsWith('.crdownload') && !f.endsWith('.tmp'))
      if (syarat(berkas)) return berkas
      await jeda(100)
    }
    throw new Error(`unduhan tidak muncul, isi folder: ${readdirSync(UNDUHAN).join(', ') || 'kosong'}`)
  }
  // Seluruh alur ini dijalankan tanpa gambar peta, seperti di server offline.
  const cdp = await page.createCDPSession()
  await cdp.send('Network.enable')
  await cdp.send('Network.setBlockedURLs', { urls: ['*tile.openstreetmap.org*'] })
  const klikLabel = async (label) => {
    await (await page.waitForSelector(`button[aria-label="${label}"]`)).evaluate((b) => b.click())
    await siap(page)
  }
  const cetak = async (tombol) => {
    await page.evaluate(() => document.querySelector('iframe[data-cetak]')?.remove())
    await klik(page, tombol)
    const awal = await page.waitForSelector('iframe[data-cetak]').then((el) => el.evaluate((e) => fetch(e.src).then((r) => r.text()).then((t) => t.slice(0, 4))))
    if (awal !== '%PDF') throw new Error(`${tombol}: bukan PDF`)
    // Penampil PDF Chrome berjalan di proses lain dan mengganggu pencatatan navigasi puppeteer.
    await jeda(300)
    await page.evaluate(() => document.querySelector('iframe[data-cetak]')?.remove())
  }
  const unggah = async (jenis, berkas) => {
    await isi(page, 'Jenis dokumen', jenis)
    await jeda(100)
    const sebelum = await page.$$eval('main li', (l) => l.length)
    await (await page.$('main input[type=file]')).uploadFile(berkas)
    await page.waitForFunction((n) => document.querySelectorAll('main li').length > n, {}, sebelum)
    await siap(page)
  }
  const langkah = async (nama, fn) => {
    if (bagian !== jalur) return
    try {
      await fn()
      console.log('OK   ', nama)
    } catch (e) {
      await page.screenshot({ path: join(HASIL, `${jalur}-gagal.png`) })
      throw new Error(`Langkah "${nama}" gagal di ${page.url()}: ${e.message}`)
    }
  }
  let sandi
  await langkah('admin membuat akun peserta di Periode', async () => {
    await login(page, 'admin@contoh.id')
    await klik(page, 'Periode')
    await klikLabel('Buat akun peserta Gelombang berjalan')
    await klik(page, 'Buat akun')
    await tunggu(page, 'Nama wajib diisi.')
    await isi(page, 'Nama lengkap', 'Peserta Demo')
    await isi(page, 'Email', 'demo@contoh.id')
    await isi(page, 'NIM', '0000229999')
    await isi(page, 'Jenis program', 'Kerja Praktik (KP)')
    await isi(page, 'Universitas', '*')
    await isi(page, 'Program studi', '*')
    await isi(page, 'Password awal', 'magang2026')
    await klik(page, 'Buat akun')
    await page.waitForSelector('[data-sandi]')
    sandi = await page.$eval('[data-sandi]', (e) => e.textContent)
    if (sandi !== 'magang2026') throw new Error('password awal tidak sesuai')
    await page.screenshot({ path: join(HASIL, 'demo-akun-siap.png') })
    await klik(page, 'Selesai')
  })
  await langkah('admin menambah lokasi penugasan', async () => {
    await klik(page, 'Lokasi penugasan')
    await tunggu(page, 'PEP Prabumulih Field')
    await klik(page, 'Tambah lokasi penugasan')
    await isi(page, 'Nama lokasi', 'PEP Prabumulih Field')
    await klik(page, 'Simpan')
    await tunggu(page, 'Nama lokasi sudah ada.')
    await isi(page, 'Nama lokasi', 'Lokasi Uji')
    await isi(page, 'Area', 'Prabumulih')
    await klik(page, 'Simpan')
    await tunggu(page, 'Lokasi penugasan disimpan.')
    await tunggu(page, 'Lokasi Uji')
    await klik(page, 'Peserta')
  })
  await langkah('admin menempatkan dan menunjuk pembimbing', async () => {
    await klik(page, 'Peserta Demo')
    await klik(page, 'Penempatan')
    await klik(page, 'Tempatkan')
    await isi(page, 'Lokasi penugasan', 'Lokasi Uji')
    await tunggu(page, 'Atur lokasi pembimbing di menu Pengguna dan role.')
    await isi(page, 'Lokasi penugasan', 'PEP Prabumulih Field')
    await isi(page, 'Pembimbing utama', 'Budi Santoso')
    await page.evaluate(() => [...document.querySelectorAll('dialog[open] label')].find((l) => l.textContent.includes('Sari Wulandari')).click())
    await page.screenshot({ path: join(HASIL, 'demo-penempatan.png') })
    // Tanggal diisi otomatis dari periode; tunggu dulu supaya tidak terkirim kosong.
    await page.waitForFunction(() => [...document.querySelectorAll('dialog[open] input[type=date]')].every((i) => i.value))
    await klik(page, 'Simpan penempatan')
    await tunggu(page, 'Pembimbing pendamping')
    await tunggu(page, 'Sari Wulandari')
    await cetak('Cetak presensi')
  })
  await langkah('peserta ganti password, check-in, isi dan ajukan jurnal', async () => {
    await keluar(page)
    await login(page, 'demo@contoh.id', sandi)
    await isi(page, 'Password saat ini', sandi)
    await isi(page, 'Password baru', 'passwordbaru')
    await isi(page, 'Ulangi password baru', 'passwordbaru')
    await klik(page, 'Simpan dan masuk')
    await tunggu(page, 'Absensi hari ini')
    if (await page.evaluate(() => [...document.querySelectorAll('button')].some((b) => b.textContent.trim() === 'Check-in'))) {
      await page.waitForSelector('.leaflet-container')
      await page.setGeolocation({ latitude: -3.4499872, longitude: 104.2294182, accuracy: 15 })
      await buka(page, '/')
      await tunggu(page, 'Anda di luar area absensi, 1,1 km dari PEP Prabumulih Field.')
      await tunggu(page, 'Gambar peta perlu internet.')
      await page.screenshot({ path: join(HASIL, 'demo-luar-area.png'), fullPage: true })
      await klik(page, 'Check-in')
      await tunggu(page, 'Absensi hanya bisa dalam radius 200 m.')
      await page.setGeolocation({ latitude: -3.4405, longitude: 104.2298, accuracy: 15 })
      await buka(page, '/')
      await tunggu(page, 'Anda di dalam area absensi')
      await page.screenshot({ path: join(HASIL, 'demo-dalam-area.png'), fullPage: true })
      await klik(page, 'Check-in')
      await tunggu(page, 'Check-out')
    }
    await cetak('Cetak presensi')
    await buka(page, '/profil')
    await tunggu(page, 'Masa magang hanya bisa diubah admin atau pembimbing.')
    const foto = join(HASIL, 'foto.png')
    await page.screenshot({ path: foto, clip: { x: 0, y: 0, width: 600, height: 400 } })
    await (await page.$('input[data-foto]')).uploadFile(foto)
    await tunggu(page, 'Foto profil disimpan.')
    await page.waitForFunction(() => [...document.querySelectorAll('img[src*="/foto"]')].filter((i) => i.complete && i.naturalWidth === 512).length === 2)
    await page.screenshot({ path: join(HASIL, 'demo-profil.png'), fullPage: true })
    await buka(page, '/jurnal')
    await klik(page, 'Ajukan')
    await tunggu(page, 'Uraian kegiatan wajib diisi.')
    await isi(page, 'Uraian', 'Orientasi unit kerja dan membaca prosedur')
    await isi(page, 'Jam mulai', '07:30')
    await isi(page, 'Jam selesai', '11:30')
    await klik(page, 'Ajukan')
    await tunggu(page, 'Menunggu validasi pembimbing')
  })
  await langkah('pembimbing minta revisi, peserta ajukan ulang, pembimbing setujui', async () => {
    const pilih = () => page.evaluate(() => [...document.querySelectorAll('[data-antrian]')].find((b) => b.textContent.includes('Peserta Demo')).click())
    await keluar(page)
    await login(page, 'pembimbing@contoh.id')
    await buka(page, '/validasi')
    await pilih()
    await klik(page, 'Minta revisi')
    await klik(page, 'Kirim revisi')
    await tunggu(page, 'Catatan untuk peserta wajib diisi.')
    await isi(page, 'Catatan untuk peserta', 'Lengkapi uraiannya.')
    await klik(page, 'Kirim revisi')
    await keluar(page)
    await login(page, 'demo@contoh.id', 'passwordbaru')
    await buka(page, '/jurnal')
    await tunggu(page, 'Perlu revisi:')
    await klik(page, 'Ajukan')
    await tunggu(page, 'Menunggu validasi pembimbing')
    await keluar(page)
    await login(page, 'pembimbing@contoh.id')
    await buka(page, '/validasi')
    await pilih()
    await jeda(300)
    await page.focus('[data-antrian][aria-current]')
    await page.keyboard.press('Enter')
    await tunggu(page, 'Jurnal Peserta Demo disetujui.')
  })
  await langkah('pembimbing menilai dan memfinalisasi', async () => {
    await buka(page, '/bimbingan')
    await page.evaluate(() => [...document.querySelectorAll('a')].find((a) => a.textContent.includes('Peserta Demo')).click())
    await siap(page)
    await tunggu(page, 'Budi Santoso menyetujui jurnal')
    await page.screenshot({ path: join(HASIL, 'demo-bimbingan.png'), fullPage: true })
    // Peserta Demo ditempatkan sejak awal periode, jadi punya hari alpa yang bisa dicatatkan.
    if (await page.evaluate(() => [...document.querySelectorAll('button')].some((b) => b.textContent.trim() === 'Catat absensi'))) {
      await klik(page, 'Catat absensi')
      await klik(page, 'Simpan')
      await tunggu(page, 'Alasan wajib diisi.')
      await isi(page, 'Jam check-in', '07:00')
      await isi(page, 'Jam check-out', '16:00')
      await isi(page, 'Alasan', 'HP rusak')
      await page.screenshot({ path: join(HASIL, 'demo-catat-absensi.png') })
      await klik(page, 'Simpan')
      await tunggu(page, 'Absensi dicatat.')
      await tunggu(page, '07:00 – 16:00')
    }
    await klik(page, 'Ubah masa magang')
    await isi(page, 'Selesai', '2027-12-31')
    await klik(page, 'Simpan')
    await tunggu(page, '31 Des 2027')
    await klik(page, 'Form penilaian')
    await cetak('Cetak formulir')
    for (const k of ['Penampilan', 'Penggunaan waktu', 'Penggunaan bahasa', 'Penggunaan sarana presentasi', 'Penguasaan materi', 'Kualitas materi', 'Inisiatif & inovasi']) await isi(page, k, '91')
    await klik(page, 'Finalisasi')
    await tunggu(page, 'Isi angka 0–90.')
    await tunggu(page, 'Judul KP/TA wajib diisi.')
    await isi(page, 'Judul KP/TA', 'Inventaris perangkat jaringan')
    for (const k of ['Penampilan', 'Penggunaan waktu', 'Penggunaan bahasa', 'Penggunaan sarana presentasi', 'Penguasaan materi', 'Kualitas materi', 'Inisiatif & inovasi']) await isi(page, k, '85')
    await page.screenshot({ path: join(HASIL, 'demo-penilaian.png'), fullPage: true })
    await klik(page, 'Finalisasi')
    await klik(page, 'Finalisasi')
    await tunggu(page, 'terkunci')
    await cetak('Cetak formulir')
    // Pendamping melihat semuanya, tetapi tidak memberi nilai.
    const alamat = page.url().replace(page.asal, '')
    await keluar(page)
    db('App\\Models\\Penilaian::whereHas("peserta.user", fn ($q) => $q->where("email", "demo@contoh.id"))->update(["status" => "draft"]);')
    await login(page, 'sari@contoh.id')
    await buka(page, alamat)
    await tunggu(page, 'Nilai hanya diberikan oleh Budi Santoso')
    if (await page.$('main input')) throw new Error('pendamping bisa mengisi nilai')
    db('App\\Models\\Penilaian::whereHas("peserta.user", fn ($q) => $q->where("email", "demo@contoh.id"))->update(["status" => "difinalisasi"]);')
  })
  await langkah('peserta unggah laporan, PPT, dan foto; admin verifikasi, tutup, unduh .zip, arsipkan', async () => {
    const laporan = join(HASIL, 'laporan-akhir.pdf')
    writeFileSync(laporan, '%PDF-1.4\n%%EOF\n')
    writeFileSync(join(HASIL, 'foto.txt'), 'bukan foto')
    await keluar(page)
    await login(page, 'demo@contoh.id', 'passwordbaru')
    await buka(page, '/dokumen')
    await tunggu(page, 'Nilai akhir')
    await cetak('Cetak formulir')
    await (await page.$('main input[type=file]')).uploadFile(join(HASIL, 'foto.txt'))
    await tunggu(page, 'Tipe berkas harus PDF, JPG, PNG.')
    await unggah('Laporan akhir', laporan)
    await unggah('Presentasi (PPT)', laporan)
    await unggah('Foto kegiatan', join(HASIL, 'foto.png'))
    await page.screenshot({ path: join(HASIL, 'demo-dokumen.png'), fullPage: true })
    await keluar(page)
    await login(page, 'admin@contoh.id')
    await buka(page, '/peserta?q=')
    await klik(page, 'Peserta Demo')
    await klik(page, 'Dokumen')
    await page.evaluate(() => [...document.querySelectorAll('main li button')].find((b) => /^\d{8}-\d{6}_Peserta-Demo_laporan-akhir\.pdf$/.test(b.textContent)).click())
    const jumlahVerifikasi = () => page.evaluate(() => document.body.innerText.split('Terverifikasi').length - 1)
    for (let i = await jumlahVerifikasi(), akhir = i + 3; i < akhir; i++) {
      await klik(page, 'Verifikasi')
      await page.waitForFunction((n) => document.body.innerText.split('Terverifikasi').length - 1 > n, {}, i)
    }
    await klik(page, 'Tutup program')
    await klik(page, 'Tutup program')
    await tunggu(page, 'Program sudah selesai')
    await klik(page, 'Unduh semua berkas (.zip)')
    const [zip] = (await tungguUnduhan((b) => b.some((x) => x.endsWith('.zip')))).filter((x) => x.endsWith('.zip'))
    const isiZip = readFileSync(join(UNDUHAN, zip)).toString('latin1')
    for (const folder of ['Laporan/', 'PPT/', 'Foto/', 'Nilai/']) if (!isiZip.includes(folder)) throw new Error(`${folder} tidak ada di .zip`)
    await klik(page, 'Arsipkan')
    await klik(page, 'Arsipkan')
    await tunggu(page, 'Diarsipkan')
    await tungguUnduhan((b) => b.some((x) => x.endsWith('_laporan-akhir.pdf')))
  })
  bagian = 'akun'
  await langkah('mahasiswa mendaftar dan langsung masuk, admin menghapus akunnya', async () => {
    const surat = join(HASIL, 'surat-pengantar.pdf')
    writeFileSync(surat, '%PDF-1.4\n%%EOF\n')
    await keluar(page)
    await buka(page, '/login')
    await klik(page, 'Daftar di sini')
    await klik(page, 'Daftar dan masuk')
    await tunggu(page, 'Unggah surat pengantar dari kampus.')
    await isi(page, 'Nama lengkap', 'Calon Peserta')
    await isi(page, 'Email', 'calon@contoh.id')
    await isi(page, 'Nomor HP', '081200000000')
    await isi(page, 'NIM', '0000230001')
    await isi(page, 'Jenis program', 'Tugas Akhir (TA)')
    await isi(page, 'Universitas', '*')
    await isi(page, 'Program studi', '*')
    await isi(page, 'Periode', 'Gelombang berikutnya')
    await isi(page, 'Buat password', 'rahasia123')
    await isi(page, 'Ulangi password', 'rahasia123')
    await (await page.$('input[type=file]')).uploadFile(surat)
    await tunggu(page, 'surat-pengantar.pdf')
    await klik(page, 'Daftar dan masuk')
    await tunggu(page, 'Anda belum punya lokasi penugasan.')
    await keluar(page)
    await login(page, 'admin@contoh.id')
    await tunggu(page, 'Calon Peserta')
    await buka(page, '/pengguna?q=')
    await klikLabel('Hapus Calon Peserta')
    await page.screenshot({ path: join(HASIL, 'demo-hapus.png') })
    await klik(page, 'Hapus permanen')
    await tunggu(page, 'Akun dihapus.')
    await page.waitForFunction(() => !document.querySelector('main').innerText.includes('Calon Peserta'))
    await buka(page, '/pengguna')
    await klikLabel('Hapus Budi Santoso')
    await klik(page, 'Hapus permanen')
    await tunggu(page, 'Akun ini tercatat di data peserta')
  })
  await langkah('keluar dan sesi habis kembali ke halaman yang benar', async () => {
    await keluar(page)
    await login(page, 'admin@contoh.id')
    await buka(page, '/pengguna')
    await page.click('button[aria-label="Keluar"]')
    await tunggu(page, 'Akun contoh')
    await jeda(300)
    const setelahKeluar = await page.evaluate(() => location.pathname + location.search)
    if (setelahKeluar !== '/login') throw new Error(`setelah keluar ada di ${setelahKeluar}`)
    // Sesi dibuat kedaluwarsa di server, seperti setelah 30 menit diam.
    await login(page, 'dewi@contoh.id')
    db('DB::table("sessions")->where("user_id", 6)->update(["last_activity" => 0]);')
    await klik(page, 'Progress')
    await tunggu(page, 'Sesi Anda habis')
    await klik(page, 'Login lagi')
    await isi(page, 'Email', 'dewi@contoh.id')
    await isi(page, 'Password', 'demo1234')
    await klik(page, 'Masuk')
    await page.waitForFunction(() => location.pathname === '/progress')
  })
  await langkah('akun yang dinonaktifkan langsung dikeluarkan', async () => {
    db('App\\Models\\User::whereKey(6)->update(["aktif" => false]);')
    wajar.add(403)
    await klik(page, 'Izin')
    await tunggu(page, 'Akun Anda nonaktif')
    wajar.delete(403)
  })
  await langkah('admin melihat analitik dan mengunduh laporan', async () => {
    await keluar(page)
    await login(page, 'admin@contoh.id')
    await tunggu(page, 'Kehadiran per minggu')
    await buka(page, '/laporan')
    // Data contoh punya nilai final di periode sebelumnya.
    await isi(page, 'Periode', 'Semua periode')
    for (const jenis of ['Rekap peserta', 'Rekap kehadiran', 'Rekap nilai']) {
      await isi(page, 'Jenis laporan', jenis)
      await siap(page)
      for (const tombol of ['Ekspor PDF', 'Ekspor Excel']) {
        const sebelum = readdirSync(UNDUHAN).filter((f) => !f.endsWith('.crdownload')).length
        await klik(page, tombol)
        await tungguUnduhan((b) => b.length > sebelum)
      }
    }
    const berkas = await tungguUnduhan((b) => b.length === 6)
    if (!antre) throw new Error('tidak ada ekspor yang lewat antrean')
    for (const f of berkas) {
      const awal = readFileSync(join(UNDUHAN, f)).subarray(0, 4).toString('latin1')
      if (awal !== (f.endsWith('.pdf') ? '%PDF' : 'PK\u0003\u0004')) throw new Error(`${f} rusak`)
    }
    console.log('     ', berkas.join('\n      '))
  })
}

const hasil = await Promise.allSettled([false, true].flatMap((admin) => [jelajah('laptop', 1366, 768, admin), jelajah('hp', 390, 844, admin)]).concat(demo('demo'), demo('akun')))
await browser.close()
proses.forEach((p) => p.kill())
for (const h of hasil) if (h.status === 'rejected') temuan.push(h.reason.message)
console.log(temuan.length ? `${temuan.length} TEMUAN:\n${[...new Set(temuan)].join('\n')}` : 'Tidak ada temuan.')
console.log('Tangkapan layar:', HASIL)
process.exitCode = temuan.length ? 1 : 0
