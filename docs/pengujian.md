# Laporan Pengujian

Pengujian dilakukan dalam dua tahap. Tahap 1 menguji versi awal aplikasi (service `web` dan satu service `db`) di Docker Desktop dan di VM Ubuntu. Tahap 2 menguji versi akhir setelah arahan dosen pada 1 Desember 2026: database dipisah menjadi `db-masuk` dan `db-keluar`, dan ditambah fitur upload bukti transaksi. Versi akhir diuji di Docker Desktop dan di VM Ubuntu yang sama dengan tahap 1.

| Tahap | Lingkungan | Tanggal | Alamat | Bukti |
|---|---|---|---|---|
| 1 (versi awal) | Docker Desktop di Windows | 26 November 2026 | `http://localhost:8080` | [bukti/](bukti/) |
| 1 (versi awal) | VM Ubuntu Server 24.04 LTS (VirtualBox, jaringan bridged) dengan Docker Engine dan Compose v5.8.0 | 27 November 2026 | `http://192.168.1.16:8080` | [bukti-vm/](bukti-vm/) |
| 2 (versi akhir) | Docker Desktop di Windows | 1 Desember 2026 | `http://localhost:8080` | [bukti-v2/](bukti-v2/) |
| 2 (versi akhir) | VM Ubuntu Server 24.04 LTS (VirtualBox, jaringan bridged), VM yang sama dengan tahap 1 | 4 Desember 2026 | `http://192.168.1.16:8080` | [bukti-vm-v2/](bukti-vm-v2/) |

## Ringkasan tahap 1 (versi awal)

| No | Skenario | Docker Desktop | VM Ubuntu |
|---|---|---|---|
| 1 | Akses web | Lulus | Lulus |
| 2 | Tambah transaksi | Lulus | Lulus |
| 3 | Hitung saldo | Lulus | Lulus |
| 4 | Persistensi data | Lulus | Lulus |
| 5 | Validasi input | Lulus | Tidak diuji ulang (kode aplikasi sama) |

## Ringkasan tahap 2 (versi akhir: dua database dan upload)

| No | Skenario | Docker Desktop | VM Ubuntu |
|---|---|---|---|
| C1 | Tambah transaksi dan hitung saldo dari dua database | Lulus | Lulus |
| C2 | Pemasukan dan pengeluaran tersimpan di container yang berbeda | Lulus | Tidak diulang (lihat catatan di bawah) |
| C3 | Upload bukti transaksi dan buka kembali | Lulus | Lulus |
| C4 | File bukti tersimpan di dalam container (volume) | Lulus | Lulus |
| C5 | Persistensi data dan file setelah `down` dan `up -d` | Lulus | Lulus |
| C6 | Penolakan file bertipe salah dan file lebih dari 2 MB | Lulus | Lulus |

Validasi nominal dan keterangan kosong tidak diuji ulang pada tahap 2 karena kodenya tidak berubah. Query langsung ke tiap database (C2) tidak diulang di VM karena `compose.yaml` dan kode aplikasinya sama dengan yang diuji di Docker Desktop; di VM, label `database: db-masuk` dan `database: db-keluar` pada kartu total menunjukkan sumber tiap angka. Hasil di VM ada di Bagian D.

# Bagian A. Docker Desktop (Windows), tahap 1

## Kondisi awal

Stack dijalankan dengan `docker compose up -d`. `web` berstatus Up dan `db` berstatus healthy.

![docker compose ps](bukti/00-compose-ps.png)

## Skenario 1: Akses web

- **Langkah:** buka `http://localhost:8080`.
- **Diharapkan:** halaman aplikasi tampil.
- **Hasil:** halaman tampil dengan 5 transaksi awal. Saldo Rp 425.000 (pemasukan Rp 510.000 dikurangi pengeluaran Rp 85.000).

![Halaman aplikasi](bukti/01-halaman-tampil.png)

## Skenario 2: Tambah transaksi

- **Langkah:** pilih Pemasukan, isi keterangan `Iuran November` dan nominal `100000`, lalu klik **Simpan transaksi**.
- **Diharapkan:** transaksi muncul di daftar.
- **Hasil:** baris `Iuran November + Rp 100.000` muncul di paling atas riwayat. Jumlah transaksi menjadi 6 dan saldo Rp 525.000.

![Transaksi baru](bukti/02-tambah-transaksi.png)

## Skenario 3: Hitung saldo

- **Langkah:** tambah satu pengeluaran, yaitu `Beli spanduk` dengan nominal `30000`.
- **Diharapkan:** saldo sama dengan total pemasukan dikurangi total pengeluaran.
- **Hasil:** total pemasukan Rp 610.000 dan total pengeluaran Rp 115.000, sehingga saldo Rp 495.000 (610.000 − 115.000 = 495.000).

![Saldo](bukti/03-saldo.png)

## Skenario 4: Persistensi data

- **Langkah:** jalankan `docker compose down`, `docker compose ps`, lalu `docker compose up -d`, kemudian muat ulang halaman.
- **Diharapkan:** data transaksi masih ada.
- **Hasil:** setelah `down`, `docker compose ps` kosong (container dan jaringan dihapus). Setelah `up -d` dan halaman dimuat ulang, ketujuh transaksi dan saldo Rp 495.000 sama dengan sebelumnya, karena data tersimpan di volume `db_data`.

![down dan up](bukti/04a-down-up.png)

![Data tetap ada](bukti/04b-data-tetap.png)

## Skenario 5: Validasi input

- **Langkah:** isi keterangan `Tes validasi`, kosongkan nominal, lalu klik **Simpan transaksi**.
- **Diharapkan:** ditolak dengan pesan kesalahan.
- **Hasil:** muncul pesan "Nominal harus berupa angka lebih dari 0." Data tidak bertambah (tetap 7 transaksi dan saldo Rp 495.000).

![Validasi](bukti/05-validasi.png)

# Bagian B. VM Ubuntu Server, tahap 1

Proyek diambil dari repositori dengan `git clone`, file `.env` dibuat di VM, lalu stack dijalankan dengan `docker compose up -d --build`. Database di VM berdiri sendiri, jadi datanya berbeda dari Docker Desktop (mulai dari 2 transaksi awal pada `init.sql`).

## Kondisi awal: host siap

- **Langkah:** jalankan `docker compose version` dan `docker compose ps` di VM.
- **Diharapkan:** Compose terpasang, `web` berstatus Up dan `db` berstatus healthy.
- **Hasil:** Docker Compose versi v5.8.0. `web` Up dan `db` Up (healthy).

![Compose di VM](bukti-vm/vm-01-compose-ps.png)

## Skenario 1: Akses web

- **Langkah:** dari browser di laptop (host VirtualBox), buka `http://192.168.1.16:8080`.
- **Diharapkan:** halaman aplikasi tampil.
- **Hasil:** halaman tampil dengan 2 transaksi awal. Saldo Rp 425.000 (pemasukan Rp 500.000 dikurangi pengeluaran Rp 75.000).

![Halaman di VM](bukti-vm/vm-02-halaman-ip.png)

## Skenario 2 dan 3: Tambah transaksi dan hitung saldo

- **Langkah:** tambah pemasukan `Iuran November` Rp 100.000 dan pengeluaran `Beli spanduk` Rp 30.000.
- **Diharapkan:** kedua transaksi muncul di daftar dan saldo sama dengan total pemasukan dikurangi total pengeluaran.
- **Hasil:** 4 transaksi. Total pemasukan Rp 600.000 dan total pengeluaran Rp 105.000, sehingga saldo Rp 495.000 (600.000 − 105.000 = 495.000).

![Saldo di VM](bukti-vm/vm-03-saldo.png)

## Skenario 4: Persistensi data

- **Langkah:** jalankan `docker compose down`, lalu `docker compose up -d`, kemudian muat ulang halaman.
- **Diharapkan:** data transaksi masih ada.
- **Hasil:** `down` menghapus container `web` dan `db` beserta jaringannya. Setelah `up -d`, kedua container berjalan lagi dan halaman menampilkan 4 transaksi dengan saldo Rp 495.000, sama seperti sebelumnya. Data tersimpan di volume `db_data`.

Tangkapan layar `down` diambil saat `up -d` masih menunggu database siap, karena VM sedang lambat memulai MySQL.

![down di VM](bukti-vm/vm-04a-down.png)

![up di VM](bukti-vm/vm-04b-up.png)

![Data tetap ada di VM](bukti-vm/vm-05-data-tetap.png)

# Bagian C. Docker Desktop (Windows), tahap 2: dua database dan upload

Tanggal pengujian: 1 Desember 2026. Stack berisi tiga service: `web`, `db-masuk`, dan `db-keluar`, ditambah volume `uploads_data` untuk file bukti. Database memakai volume baru, sehingga dimulai dari data awal pada `init-masuk.sql` (pemasukan Rp 500.000) dan `init-keluar.sql` (pengeluaran Rp 75.000).

## Kondisi awal

Stack dijalankan dengan `docker compose up -d`. `web` berstatus Up, sedangkan `db-masuk` dan `db-keluar` berstatus healthy. Port 3306 kedua database tidak dipublikasikan ke host.

![docker compose ps](bukti-v2/01-compose-ps.png)

## Skenario C1: Tambah transaksi dan hitung saldo

- **Langkah:** tambah pemasukan `Iuran Desember` Rp 100.000 dan pengeluaran `Beli spanduk` Rp 30.000 (tanpa file bukti).
- **Diharapkan:** kedua transaksi muncul di riwayat, dan saldo sama dengan total pemasukan dikurangi total pengeluaran.
- **Hasil:** 4 transaksi. Total pemasukan Rp 600.000 (ditandai `database: db-masuk`) dan total pengeluaran Rp 105.000 (ditandai `database: db-keluar`), sehingga saldo Rp 495.000 (600.000 − 105.000 = 495.000).

![Halaman dengan 4 transaksi](bukti-v2/02-halaman-saldo.png)

## Skenario C2: Data tersimpan di dua container yang berbeda

- **Langkah:** jalankan query langsung di masing-masing container database:
  - `docker compose exec db-masuk mysql -u app -p kas_masuk -e "SELECT id, keterangan, nominal FROM pemasukan;"`
  - `docker compose exec db-keluar mysql -u app -p kas_keluar -e "SELECT id, keterangan, nominal FROM pengeluaran;"`
- **Diharapkan:** pemasukan hanya ada di `db-masuk` dan pengeluaran hanya di `db-keluar`.
- **Hasil:** `db-masuk` berisi `Iuran awal anggota` (500000) dan `Iuran Desember` (100000). `db-keluar` berisi `Beli alat tulis` (75000) dan `Beli spanduk` (30000).

![Isi kedua database](bukti-v2/03-db-terpisah.png)

## Skenario C3: Upload bukti transaksi

- **Langkah:** pada form tersedia kolom **Bukti transaksi (opsional)**. Pilih Pengeluaran, isi keterangan `Beli kertas HVS` dan nominal `25000`, lampirkan satu file PDF, lalu klik **Simpan transaksi**. Setelah itu klik tautan **Lihat bukti**.
- **Diharapkan:** transaksi tersimpan dengan tautan bukti, dan file dapat dibuka kembali.
- **Hasil:** baris `Beli kertas HVS - Rp 25.000` muncul paling atas dengan tautan **Lihat bukti**. Jumlah transaksi menjadi 5, total pengeluaran Rp 130.000, dan saldo Rp 470.000 (600.000 − 130.000 = 470.000). File PDF terbuka di tab baru melalui `bukti.php`.

![Form dengan kolom bukti](bukti-v2/04-form-upload.png)

![Transaksi dengan tautan Lihat bukti](bukti-v2/05-upload-berhasil.png)

![File bukti terbuka](bukti-v2/06-bukti-terbuka.png)

## Skenario C4: File bukti tersimpan di dalam container

- **Langkah:** jalankan `docker compose exec web ls -l /var/www/uploads` dan `docker volume ls`.
- **Diharapkan:** file bukti ada di folder upload pada container `web`, dan volume `uploads_data` terdaftar di Docker.
- **Hasil:** folder berisi satu file PDF berukuran 1.406.480 byte dengan nama acak (`129614cc…ec6.pdf`) milik pengguna `www-data`. Daftar volume memuat `kas-organisasi_uploads_data`, `kas-organisasi_db_masuk_data`, dan `kas-organisasi_db_keluar_data`. Volume lain pada daftar berasal dari versi awal dan dari proyek praktikum lain.

![File di dalam container](bukti-v2/07-file-di-container.png)

## Skenario C5: Persistensi data dan file

- **Langkah:** jalankan `docker compose down`, `docker compose ps`, lalu `docker compose up -d`. Muat ulang halaman dan klik **Lihat bukti** lagi.
- **Diharapkan:** data di kedua database dan file bukti masih ada.
- **Hasil:** `down` menghapus ketiga container dan jaringannya, dan `docker compose ps` kosong. Setelah `up -d`, kedua database berstatus healthy dan `web` berjalan. Halaman menampilkan 5 transaksi dengan saldo Rp 470.000, dan file bukti yang sama (nama acak sama) tetap bisa dibuka, karena data tersimpan di volume `db_masuk_data`, `db_keluar_data`, dan `uploads_data`.

![down dan up](bukti-v2/08-down-up.png)

![Data tetap ada](bukti-v2/09-data-tetap.png)

![File bukti tetap bisa dibuka](bukti-v2/10-bukti-tetap.png)

## Skenario C6: Penolakan file yang tidak valid

- **Langkah:** (a) unggah file selain JPG, PNG, atau PDF; (b) unggah file berukuran lebih dari 2 MB.
- **Diharapkan:** kedua file ditolak dengan pesan kesalahan dan tidak ada transaksi yang tersimpan.
- **Hasil:** (a) muncul pesan "Tipe file harus JPG, PNG, atau PDF." (b) muncul pesan "Ukuran file maksimal 2 MB." Pada keduanya jumlah transaksi tetap 5 dan saldo tetap Rp 470.000.

![File bertipe salah ditolak](bukti-v2/11-tolak-tipe.png)

![File terlalu besar ditolak](bukti-v2/12-tolak-ukuran.png)

# Bagian D. VM Ubuntu Server, tahap 2: dua database dan upload

Tanggal pengujian: 4 Desember 2026, di VM yang sama dengan Bagian B (`http://192.168.1.16:8080`). Kode di VM sudah sama dengan `origin/main` (`git pull` menjawab *Already up to date*), dan file `.env` di VM memuat `DB_PASSWORD` dan `DB_ROOT_PASSWORD`. Database memakai volume baru, sehingga dimulai dari data awal pada `init-masuk.sql` (pemasukan Rp 500.000) dan `init-keluar.sql` (pengeluaran Rp 75.000).

## Catatan pemasangan di VM

VM hanya memiliki RAM sekitar 2 GB. Pada percobaan pemasangan sebelumnya, VM membeku dan `up -d` tertahan pada status `Waiting`. Penyebab yang paling mungkin adalah RAM yang terbatas, dua inisialisasi MySQL yang berjalan bersamaan, dan Docker Desktop di laptop yang berebut virtualisasi dengan VirtualBox.

Pemasangan yang berhasil dilakukan sebagai berikut:

1. Docker Desktop di laptop dimatikan dan `wsl --shutdown` dijalankan sebelum VM dinyalakan.
2. Sisa percobaan sebelumnya dibersihkan: `docker compose down`, lalu `docker volume rm kas-organisasi_db_masuk_data` (volume setengah jadi dari inisialisasi yang gagal).
3. Inisialisasi pertama dilakukan bertahap: `docker compose up -d db-masuk` dan tunggu `healthy`, lalu `docker compose up -d db-keluar` dan tunggu `healthy`, lalu `docker compose up -d --build web`.

Pada `down` dan `up -d` berikutnya (Skenario D4), ketiga service dinyalakan sekaligus tanpa masalah karena tidak ada inisialisasi baru.

## Skenario D1: Tambah transaksi dan hitung saldo

- **Langkah:** buka `http://192.168.1.16:8080` dari browser di laptop. Pada tab Pemasukan, tambah `Iuran bulan Desember` Rp 100.000 (tanpa file). Pada tab Pengeluaran, tambah `Beli spanduk` Rp 150.000 dengan lampiran satu file PDF.
- **Diharapkan:** kedua transaksi muncul di riwayat, dan saldo sama dengan total pemasukan dikurangi total pengeluaran.
- **Hasil:** 4 transaksi. Total pemasukan Rp 600.000 (ditandai `database: db-masuk`) dan total pengeluaran Rp 225.000 (ditandai `database: db-keluar`), sehingga saldo Rp 375.000 (600.000 − 225.000 = 375.000). Baris `Beli spanduk` memiliki tautan **Lihat bukti**.

![Halaman di VM dengan 4 transaksi](bukti-vm-v2/vm2-01-halaman-saldo.png)

## Skenario D2: Buka kembali file bukti

- **Langkah:** klik tautan **Lihat bukti** pada baris `Beli spanduk`.
- **Diharapkan:** file bukti terbuka.
- **Hasil:** PDF terbuka di tab baru melalui `bukti.php`, dengan nama file acak pada alamatnya (`bukti.php?f=c749e56f…`).

![File bukti terbuka di VM](bukti-vm-v2/vm2-02-bukti-terbuka.png)

## Skenario D3: File bukti tersimpan di dalam container

- **Langkah:** jalankan `docker compose exec web ls -l /var/www/uploads` dan `docker compose ps` di VM.
- **Diharapkan:** file bukti ada di folder upload pada container `web`, dan ketiga service berjalan.
- **Hasil:** folder berisi satu file PDF berukuran 1.004.502 byte dengan nama acak (`c749e56f…2544.pdf`) milik pengguna `www-data`. `docker compose ps` menampilkan `db-masuk` dan `db-keluar` berstatus healthy, serta `web` berstatus Up dengan port 8080 diteruskan ke port 80.

![File di dalam container di VM](bukti-vm-v2/vm2-03-file-di-container.png)

## Skenario D4: Persistensi data dan file

- **Langkah:** jalankan `docker compose down`, `docker compose ps`, lalu `docker compose up -d`. Muat ulang halaman dan klik **Lihat bukti** lagi.
- **Diharapkan:** data di kedua database dan file bukti masih ada.
- **Hasil:** `down` menghapus ketiga container dan jaringannya, dan `docker compose ps` kosong. Setelah `up -d`, kedua database berstatus healthy dalam sekitar 74 detik, lalu `web` berjalan. Halaman menampilkan 4 transaksi dengan saldo Rp 375.000, dan file bukti yang sama (nama acak sama) tetap bisa dibuka, karena data tersimpan di volume `db_masuk_data`, `db_keluar_data`, dan `uploads_data`.

![down dan up di VM](bukti-vm-v2/vm2-04-down-up.png)

![Data tetap ada di VM](bukti-vm-v2/vm2-05-data-tetap.png)

![File bukti tetap bisa dibuka di VM](bukti-vm-v2/vm2-06-bukti-tetap.png)

## Skenario D5: Penolakan file yang tidak valid

- **Langkah:** pada tab Pengeluaran, (a) isi `Uji tipe file` Rp 1.000 dengan file selain JPG, PNG, atau PDF; (b) isi `Uji ukuran file` Rp 1.000 dengan file berukuran lebih dari 2 MB.
- **Diharapkan:** kedua file ditolak dengan pesan kesalahan dan tidak ada transaksi yang tersimpan.
- **Hasil:** (a) muncul pesan "Tipe file harus JPG, PNG, atau PDF." (b) muncul pesan "Ukuran file maksimal 2 MB." Pada keduanya jumlah transaksi tetap 4 dan saldo tetap Rp 375.000.

![File bertipe salah ditolak di VM](bukti-vm-v2/vm2-07-tolak-tipe.png)

![File terlalu besar ditolak di VM](bukti-vm-v2/vm2-08-tolak-ukuran.png)
