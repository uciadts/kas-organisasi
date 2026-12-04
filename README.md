# Kas Organisasi Mahasiswa

Aplikasi web sederhana untuk mencatat pemasukan dan pengeluaran kas organisasi mahasiswa. Berjalan sebagai stack Docker Compose berisi tiga container: PHP-Apache dan dua database MySQL (satu untuk pemasukan, satu untuk pengeluaran).

Proyek kelompok mata kuliah Cloud Computing, Kelompok 7, PTIK B.

## Anggota

| Nama | NIM | Kontribusi |
|---|---|---|
| **Uci Adityantikasari** | **240209502001** | **Persiapan host Docker, aplikasi PHP (form, daftar, saldo), skema database, Dockerfile, `compose.yaml`, dan uji persistensi.** |
| Muhammad Fauzan | 240209502034 | Dokumentasi: diagram dan petunjuk demo (tugas hingga UAS). |
| Fransisca Gabriela | 240209501089 | Pengujian fitur, pengumpulan bukti uji, dan pemeliharaan README (tugas hingga UAS). |
| Muhammad Fikri | 240209502016 | Review rancangan dan persiapan demo (tugas hingga UAS). |

Riwayat kontribusi lengkap dapat dilihat pada riwayat commit repositori.

## Fitur

- Tambah transaksi (pemasukan atau pengeluaran)
- Lampirkan bukti transaksi (opsional): file JPG, PNG, atau PDF, maksimal 2 MB, disimpan di volume Docker pada container `web`
- Lihat daftar transaksi dan tautan ke bukti
- Lihat total saldo kas

## Arsitektur

| Service | Image | Fungsi |
|---|---|---|
| `web` | `php:8.3-apache` (dibangun dari `Dockerfile`) | Menjalankan aplikasi PHP dan menyimpan file bukti di `/var/www/uploads`. Port 8080 host diteruskan ke port 80 container. |
| `db-masuk` | `mysql:8.4` | Database `kas_masuk` dengan tabel `pemasukan`. Tidak dipublikasikan ke host. |
| `db-keluar` | `mysql:8.4` | Database `kas_keluar` dengan tabel `pengeluaran`. Tidak dipublikasikan ke host. |

Aplikasi menghubungi kedua database lewat nama service pada jaringan Compose. Pemasukan disimpan di `db-masuk`, pengeluaran di `db-keluar`, lalu keduanya digabung oleh aplikasi saat menampilkan riwayat dan saldo. Data disimpan di tiga named volume: `db_masuk_data`, `db_keluar_data`, dan `uploads_data` (file bukti). Kode aplikasi dipasang dari folder `app`. Diagram dan alur transaksi ada di [docs/arsitektur.md](docs/arsitektur.md).

Pada tahap awal proyek, aplikasi memakai satu container database. Atas arahan dosen pada 1 Desember 2026, database dipisah menjadi dua container dan ditambah fitur upload file.

## Cara menjalankan

1. Salin `.env.example` menjadi `.env`, lalu isi password-nya. Di PowerShell: `copy .env.example .env`. Di Linux atau macOS: `cp .env.example .env`.
2. Jalankan `docker compose up -d --build`. Pertama kali butuh beberapa menit, karena Compose menunggu database sehat sebelum menyalakan web.
3. Buka `http://localhost:8080` (atau `http://IP-HOST:8080` dari komputer lain).

Petunjuk demo langkah demi langkah ada di [docs/petunjuk-demo.md](docs/petunjuk-demo.md).

## Menghentikan

Jalankan `docker compose down`. Data tetap tersimpan di volume. Jangan menambah opsi `-v` kecuali ingin menghapus seluruh data.

## Struktur proyek

- `app/index.php`: halaman aplikasi (form, upload bukti, daftar, saldo)
- `app/bukti.php`: menampilkan file bukti dari folder upload
- `Dockerfile`: image web (PHP-Apache, ekstensi mysqli, dan folder upload)
- `compose.yaml`: definisi service web, db-masuk, db-keluar, dan ketiga volume
- `init-masuk.sql`: skema tabel `pemasukan` dan data awal (hanya dijalankan saat volume masih kosong)
- `init-keluar.sql`: skema tabel `pengeluaran` dan data awal (hanya dijalankan saat volume masih kosong)
- `.env.example`: contoh variabel lingkungan (password diisi di `.env`, tidak diunggah)
- `docs/`: diagram arsitektur, petunjuk demo, laporan pengujian, dan folder `bukti/`, `bukti-vm/`, `bukti-v2/`, `bukti-vm-v2/` berisi tangkapan layar

## Pengujian

| No | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Buka `http://localhost:8080` | Halaman aplikasi tampil |
| 2 | Tambah transaksi | Transaksi muncul di daftar |
| 3 | Tambah satu pemasukan dan satu pengeluaran | Saldo = total pemasukan dikurangi total pengeluaran |
| 4 | `docker compose down` lalu `docker compose up -d` | Data transaksi masih ada |
| 5 | Kirim form dengan nominal atau keterangan kosong | Ditolak dengan pesan kesalahan |
| 6 | Cek isi `db-masuk` dan `db-keluar` | Pemasukan hanya ada di `db-masuk`, pengeluaran hanya di `db-keluar` |
| 7 | Simpan transaksi dengan file bukti (PDF, JPG, atau PNG) | Tautan "Lihat bukti" muncul dan file bisa dibuka |
| 8 | `docker compose exec web ls -l /var/www/uploads` | File bukti ada di dalam container `web` |
| 9 | `docker compose down` lalu `docker compose up -d` | Data di kedua database dan file bukti masih ada |
| 10 | Upload file bertipe lain atau lebih dari 2 MB | Ditolak dengan pesan kesalahan |

Hasil pengujian beserta tangkapan layar ada di [docs/pengujian.md](docs/pengujian.md): versi awal (satu database) di Docker Desktop dan VM Ubuntu Server, serta versi akhir (dua database dan upload) di Docker Desktop dan VM Ubuntu Server.

## Catatan

- Jika `init-masuk.sql` atau `init-keluar.sql` diubah setelah database terbentuk, jalankan `docker compose down -v` lalu `docker compose up -d` untuk membuat database ulang. Opsi `-v` menghapus semua volume, termasuk file bukti yang sudah diupload.
- Port 8080 harus kosong. Jika bentrok, ubah pemetaan port di `compose.yaml`, misalnya `8081:80`.
