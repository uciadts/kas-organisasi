# Arsitektur Sistem

Aplikasi kas organisasi berjalan sebagai satu stack Docker Compose berisi tiga service: `web` (PHP-Apache), `db-masuk` (MySQL untuk pemasukan), dan `db-keluar` (MySQL untuk pengeluaran). File bukti transaksi disimpan di volume pada container `web`.

```mermaid
flowchart LR
    U["Pengguna<br/>(browser)"] -->|"HTTP :8080"| W
    subgraph H["Host Docker"]
        subgraph N["Jaringan Compose"]
            W["service web<br/>php:8.3-apache<br/>port 80"]
            DM["service db-masuk<br/>mysql:8.4<br/>database kas_masuk"]
            DK["service db-keluar<br/>mysql:8.4<br/>database kas_keluar"]
        end
        A["folder ./app<br/>(bind mount)"]
        VM[("volume<br/>db_masuk_data")]
        VK[("volume<br/>db_keluar_data")]
        VU[("volume<br/>uploads_data")]
    end
    W -->|"tabel pemasukan<br/>port 3306"| DM
    W -->|"tabel pengeluaran<br/>port 3306"| DK
    A -.->|"/var/www/html"| W
    VU -.->|"/var/www/uploads"| W
    DM --- VM
    DK --- VK
```

Versi gambar untuk laporan atau slide: [arsitektur.png](arsitektur.png).

## Komponen

| Komponen | Fungsi |
|---|---|
| Pengguna (browser) | Mengirim permintaan HTTP ke host Docker pada port 8080. |
| Host Docker | Mesin yang menjalankan Docker Engine dan Compose. Berbeda dari container yang berjalan di dalamnya. |
| Service `web` | Container `php:8.3-apache` (dibangun dari `Dockerfile` yang menambah ekstensi mysqli dan folder upload). Memvalidasi input dan file, menjalankan query ke kedua database, serta menyimpan file bukti. Port host 8080 diteruskan ke port 80 container. |
| Service `db-masuk` | Container `mysql:8.4` dengan database `kas_masuk` yang berisi tabel `pemasukan`. Port 3306 tidak dipublikasikan ke host dan hanya diakses dari service `web`. |
| Service `db-keluar` | Container `mysql:8.4` dengan database `kas_keluar` yang berisi tabel `pengeluaran`. Port 3306 tidak dipublikasikan ke host dan hanya diakses dari service `web`. |
| Jaringan Compose | Jaringan bawaan Compose. Service `web` menghubungi MySQL lewat nama service (`db-masuk` dan `db-keluar`, port 3306). |
| Named volume `db_masuk_data` dan `db_keluar_data` | Masing-masing terpasang ke `/var/lib/mysql` pada container database-nya, agar data tetap ada setelah container dibuat ulang. |
| Named volume `uploads_data` | Terpasang ke `/var/www/uploads` pada service `web`. Menyimpan file bukti transaksi, sehingga file tetap ada setelah container dibuat ulang. |
| Bind mount `./app` | Kode aplikasi dipasang ke `/var/www/html` pada service `web`. |
| Konfigurasi | `DB_USER=app`, `DB_MASUK_HOST=db-masuk`, `DB_MASUK_NAME=kas_masuk`, `DB_KELUAR_HOST=db-keluar`, `DB_KELUAR_NAME=kas_keluar`, `UPLOAD_DIR=/var/www/uploads`. Password dibaca dari file `.env` (tidak diunggah ke repositori). |

## Alasan pemisahan database

Pemasukan dan pengeluaran disimpan di dua container database yang terpisah, masing-masing dengan volume sendiri. Aplikasi menghitung total dari masing-masing database, lalu menggabungkan keduanya untuk saldo dan riwayat transaksi. Pemisahan ini diminta dosen pada 1 Desember 2026 dan menggantikan rancangan awal yang memakai satu service `db`.

## Alur satu transaksi

1. Bendahara mengisi form (jenis, keterangan, nominal, dan file bukti jika ada) lalu menekan **Simpan** (HTTP POST ke `host:8080`).
2. Service `web` memvalidasi input: jenis valid, keterangan tidak kosong, nominal berupa angka lebih dari 0.
3. Jika ada file, `web` memeriksa ukuran (maksimal 2 MB) dan tipe asli file (JPG, PNG, atau PDF). File yang lolos disimpan dengan nama acak di `/var/www/uploads` (volume `uploads_data`).
4. Service `web` menjalankan `INSERT` ke database sesuai jenis transaksi: pemasukan ke `db-masuk` (tabel `pemasukan`), pengeluaran ke `db-keluar` (tabel `pengeluaran`). Kolom `bukti` menyimpan nama acak file dan `bukti_nama` menyimpan nama aslinya.
5. Aplikasi membuka kembali halaman utama, menjalankan `SELECT` ke kedua database, menggabungkan hasilnya, lalu menampilkan transaksi terbaru beserta total saldo.
6. Saat tautan **Lihat bukti** diklik, `bukti.php` membaca file dari `/var/www/uploads` dan mengirimkannya ke browser. Folder upload berada di luar folder web, sehingga file tidak bisa diakses langsung lewat URL.

## Catatan host

Versi awal (satu database) diuji di Docker Desktop (Windows) dan di VM Ubuntu Server 24.04 LTS (VirtualBox). Versi akhir (dua database dan upload) diuji di Docker Desktop dan di VM yang sama. File Compose yang sama dapat dipakai di kedua host. Hasilnya ada di [pengujian.md](pengujian.md).
