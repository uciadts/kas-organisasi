# Petunjuk Demo

Demo berlangsung sekitar 5 menit. Alamat `localhost` diganti dengan IP host jika demo dilakukan di VM.

## Persiapan

1. Pastikan Docker berjalan (Docker Desktop berstatus *running*, atau Docker Engine aktif di VM).
2. Pastikan file `.env` sudah dibuat dari `.env.example` (lihat README).
3. Di folder proyek, jalankan:
   ```
   docker compose up -d
   docker compose ps
   ```
   Harus ada tiga container: `web` berstatus **Up**, serta `db-masuk` dan `db-keluar` berstatus **healthy**.
4. Pastikan `http://localhost:8080` menampilkan aplikasi.
5. Siapkan satu file JPG, PNG, atau PDF kecil (di bawah 2 MB) sebagai contoh bukti, dan satu file lain bertipe selain itu (misalnya `.docx`) untuk uji penolakan.
6. Jangan menampilkan isi `.env` di layar. Siapkan nilai `DB_PASSWORD` di catatan terpisah untuk langkah 5.

## Alur demo

| No | Langkah | Yang disampaikan |
|---|---|---|
| 1 | Buka `compose.yaml` | Ada tiga service: `web` (PHP-Apache), `db-masuk` dan `db-keluar` (masing-masing MySQL 8.4). Setiap database punya volume sendiri, dan ada volume `uploads_data` untuk file bukti. Port 8080 di host diteruskan ke port 80 container. Password dibaca dari `.env`, bukan ditulis di file. |
| 2 | `docker compose ps` | Ketiga container berjalan; kedua database berstatus healthy, jadi `web` baru menyala setelah keduanya siap. |
| 3 | Buka `http://localhost:8080` | Halaman menampilkan saldo, total pemasukan (dari `db-masuk`), total pengeluaran (dari `db-keluar`), dan riwayat transaksi. |
| 4 | Tambah satu pemasukan dan satu pengeluaran (tanpa file). Pastikan tab jenis yang benar sedang aktif | Transaksi muncul di riwayat. Saldo sama dengan total pemasukan dikurangi total pengeluaran. |
| 5 | Cek database terpisah: `docker compose exec db-masuk mysql -u app -p kas_masuk -e "SELECT id, keterangan, nominal FROM pemasukan;"`, ketik password. Ulangi untuk `db-keluar` dengan `kas_keluar` dan tabel `pengeluaran` | Pemasukan hanya ada di `db-masuk`, pengeluaran hanya di `db-keluar`. |
| 6 | Tambah satu pengeluaran dengan file bukti, lalu klik **Lihat bukti** | File tersimpan bersama transaksi dan bisa dibuka kembali. |
| 7 | `docker compose exec web ls -l /var/www/uploads` | File bukti tersimpan di dalam container `web`, pada folder yang terpasang ke volume `uploads_data`. |
| 8 | Unggah file bertipe lain, lalu file lebih dari 2 MB | Ditolak dengan pesan kesalahan. Tidak ada transaksi yang tersimpan. |
| 9 | `docker compose down`, `docker compose ps`, `docker compose up -d`, tunggu sekitar 15 detik, muat ulang halaman, klik **Lihat bukti** | Container dihapus dan dibuat ulang, tetapi data kedua database dan file bukti tetap ada karena disimpan di volume. |

Jangan menambahkan `-v` pada `docker compose down`, karena opsi itu menghapus volume beserta datanya, termasuk file bukti.

Jangan menekan F5 pada halaman yang menampilkan pesan kesalahan, karena form akan terkirim ulang.

## Jika terjadi masalah

| Gejala | Penyebab dan solusi |
|---|---|
| `port is already allocated` | Port 8080 dipakai stack lain. Jalankan `docker compose down` di folder stack tersebut, atau ubah pemetaan port di `compose.yaml` (misalnya `8081:80`). |
| Tidak bisa terhubung ke Docker | Docker Desktop belum selesai menyala. Tunggu lalu ulangi. |
| "Gagal terhubung ke database." setelah `up -d` | Salah satu database belum siap. Tunggu sekitar 15 detik lalu muat ulang. Cek `docker compose ps`. |
| "File tidak bisa disimpan di server." | Image `web` belum dibangun ulang sehingga folder upload belum siap. Jalankan `docker compose up -d --build`. |
| Transaksi tidak muncul di sisi yang diharapkan | Periksa tab jenis (Pemasukan atau Pengeluaran) yang aktif saat menyimpan. Pemasukan masuk ke `db-masuk`, pengeluaran ke `db-keluar`. |
| Halaman tidak tampil | Cek `docker compose ps`; jika perlu baca `docker compose logs web`. |

## Cadangan

Jika demo langsung bermasalah, tunjukkan bukti pengujian di [pengujian.md](pengujian.md) dan folder [bukti-v2](bukti-v2/).
