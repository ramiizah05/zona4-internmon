import { Halaman } from '../../components/ui'
import { Crud } from './Crud'

export function Lokasi() {
  return (
    <Halaman judul="Lokasi penugasan" ket="Field tempat peserta ditugaskan, beserta titik pusat area absensinya. Lokasi pembimbing diatur di menu Pengguna dan role.">
      <Crud
        alamat="unit-kerja" label="Lokasi penugasan" fields={[
          { k: 'nama', label: 'Nama lokasi', ket: 'Contoh: PEP Limau Field' },
          { k: 'wilayah', label: 'Area', wajib: false, ket: 'Contoh: Muara Enim' },
          { k: 'latitude', label: 'Latitude titik absensi', wajib: false, ket: 'Contoh: -3.4399872. Di Google Maps, klik kanan titiknya untuk melihat koordinat.' },
          { k: 'longitude', label: 'Longitude titik absensi', wajib: false, ket: 'Contoh: 104.2294182. Tanpa titik, peserta di lokasi ini belum bisa absen.' },
        ]}
        kolom={[
          { judul: 'Nama', sort: 'nama', isi: (x) => <span className="font-semibold text-teks">{x.nama}</span> },
          { judul: 'Area', sort: 'wilayah', isi: (x) => x.wilayah || <span className="text-sekunder">–</span> },
          {
            judul: 'Pembimbing',
            isi: (x) => (x.pembimbing.length ? (
              <div className="flex flex-wrap justify-end gap-1.5 lg:justify-start">
                {x.pembimbing.map((n) => (
                  <span key={n} className="rounded-md border border-garis bg-kanvas px-2 py-0.5 text-[12px] font-medium text-teks">{n}</span>
                ))}
              </div>
            ) : <span className="text-sekunder">Belum ada</span>),
          },
          {
            judul: 'Titik absensi',
            isi: (x) => (x.latitude == null ? <span className="text-revisi">Belum diatur</span> : (
              <a className="tautan tabular-nums" href={`https://www.openstreetmap.org/?mlat=${x.latitude}&mlon=${x.longitude}#map=18/${x.latitude}/${x.longitude}`} target="_blank" rel="noreferrer">
                {x.latitude}, {x.longitude}
              </a>
            )),
          },
        ]}
      />
    </Halaman>
  )
}
