// Pintu HTTPS untuk mode Wi-Fi: node https.mjs FOLDER_SERTIFIKAT PORT IP [IP...]
// Browser HP hanya memberi lokasi lewat HTTPS, sedangkan server bawaan PHP tidak mendukungnya.
// Permintaan diteruskan ke server PHP di 127.0.0.1 pada port yang sama. http:// dialihkan ke https://.
import { readFileSync } from 'node:fs'
import http from 'node:http'
import https from 'node:https'
import net from 'node:net'
import { join } from 'node:path'

const [folder, port, ...alamat] = process.argv.slice(2)

const aman = https.createServer({ key: readFileSync(join(folder, 'kunci.pem')), cert: readFileSync(join(folder, 'sertifikat.pem')) }, (req, res) => {
  const terusan = http.request({ host: '127.0.0.1', port, method: req.method, path: req.url, headers: req.headers, agent: false }, (balasan) => {
    res.writeHead(balasan.statusCode, balasan.headers)
    balasan.pipe(res)
    balasan.on('error', () => res.destroy())
  })
  terusan.on('error', () => {
    if (res.headersSent) return res.destroy()
    res.writeHead(502, { 'Content-Type': 'text/plain; charset=utf-8' })
    res.end('Aplikasi belum siap. Muat ulang beberapa saat lagi.')
  })
  res.on('close', () => terusan.destroy())
  req.pipe(terusan)
})

const biasa = http.createServer((req, res) => {
  res.writeHead(307, { Location: `https://${req.socket.localAddress.replace('::ffff:', '')}:${port}${req.url}` })
  res.end()
})

for (const ip of alamat) {
  net
    .createServer((soket) => {
      soket.on('error', () => soket.destroy())
      soket.setTimeout(120000, () => soket.destroy())
      // Byte pertama sambungan TLS selalu 0x16; selain itu berarti http biasa.
      soket.once('data', (data) => {
        soket.pause()
        soket.unshift(data)
        ;(data[0] === 0x16 ? aman : biasa).emit('connection', soket)
        process.nextTick(() => soket.resume())
      })
    })
    .on('error', (e) => {
      console.error(`Alamat ${ip}:${port} tidak bisa dibuka: ${e.message}`)
      process.exit(1)
    })
    .listen(Number(port), ip)
}
