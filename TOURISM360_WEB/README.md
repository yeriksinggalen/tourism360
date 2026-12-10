# Tourism360

Tourism360 adalah aplikasi pembelajaran dan simulasi pariwisata. Proyek ini menggunakan Laravel 13, PHP 8.5 bawaan XAMPP, Livewire 4, Tailwind CSS 4, dan MariaDB. Seluruh alur yang tersedia dapat dijalankan secara lokal tanpa langganan atau kunci API.

## Menjalankan aplikasi

Nyalakan MariaDB di XAMPP. Dari terminal VS Code yang terbuka di folder ini, jalankan perintah berikut.

```sh
/Applications/XAMPP/xamppfiles/bin/php artisan serve --host=127.0.0.1 --port=8000
```

Buka [Tourism360](http://localhost:8000) untuk mengakses aplikasi. Skema `tourism360_db` dapat diperiksa melalui [phpMyAdmin](http://localhost/phpmyadmin/). Laravel berjalan melalui server pengembangan dan menggunakan MariaDB dari XAMPP.

## Alur yang tersedia

- Cari, filter, dan lihat 13 destinasi Indonesia di katalog publik. Profil mencakup informasi kunjungan, koordinat, referensi, waktu verifikasi sumber, dan terjemahan Inggris jika tersedia.
- Pengelola destinasi dapat menerbitkan pengumuman akses, cuaca, keselamatan, fasilitas, dan konservasi dengan sumber serta waktu berakhir. Pengumuman yang lewat masa berlaku otomatis tidak ditampilkan.
- Halaman publik mendukung Bahasa Indonesia dan Inggris. PWA menyimpan aset serta halaman destinasi publik yang pernah dibuka; saat offline, aplikasi memberi tahu bahwa informasi tersimpan dapat kedaluwarsa. Halaman akun dan transaksi tidak disimpan.
- Peta memakai batas wilayah offline dari Natural Earth dan atribusi koordinat OpenStreetMap. Peta ubin OpenStreetMap dapat diaktifkan terpisah.
- Daftar sebagai wisatawan, pilih jadwal dan jumlah tiket, lalu jalankan simulasi pembayaran. Sistem menahan kuota selama 15 menit. Jika simulasi berhasil, tiket QR muncul di detail reservasi.
- Dasbor menampilkan ringkasan data sesuai peran pengguna. Pendaftaran publik selalu membuat akun wisatawan. Peran lain dapat disiapkan dari terminal dengan perintah berikut.

```sh
/Applications/XAMPP/xamppfiles/bin/php artisan tourism:create-account
```

Harga, jadwal, kuota, dan transaksi pada data awal dibuat untuk simulasi. Email lokal dicatat di `storage/logs/laravel.log`. Akun wisatawan dapat mencoba alur lokal segera setelah mendaftar.

## Akun demo lokal

Ketujuh akun demo dapat digunakan di [halaman masuk](http://localhost:8000/login) dengan password `1234567890`.

| Peran | Email |
| --- | --- |
| Wisatawan | `sandbox-tourist@tourism360.example` |
| Pelaku Usaha | `sandbox-business@tourism360.example` |
| Pengelola Destinasi | `sandbox-destination-manager@tourism360.example` |
| Analis Data | `sandbox-data-analyst@tourism360.example` |
| Dosen | `sandbox-lecturer@tourism360.example` |
| Mahasiswa | `sandbox-student@tourism360.example` |
| Administrator | `sandbox-super-admin@tourism360.example` |

Seeder membuat akun ini saat `APP_ENV=local`. Akun Pelaku Usaha memiliki tiga layanan simulasi dari data awal.

## Portal smart tourism

Katalog berisi 13 destinasi dengan panduan kunjungan dan sumber resmi. Halaman detail menautkan ulasan, aktivitas, dan akomodasi dari penyedia yang relevan. Tautan membuka situs pihak ketiga; Tourism360 tidak mengambil harga, rating, ketersediaan, atau pemesanan melalui API mitra. Tur virtual Borobudur tersedia melalui Google Arts & Culture.

- Wisatawan dapat menyusun rencana kunjungan, menjalankan reservasi simulasi, menerima tiket QR, memberi ulasan setelah kunjungan, dan mengirim masukan ke pengelola.
- Pelaku usaha dapat mengelola layanan, jadwal, kuota, serta memvalidasi token tiket untuk check-in sekali pakai.
- Pengelola dapat menyunting profil destinasi yang ditugaskan, menangani masukan, mencatat risiko, dan memantau pembacaan kapasitas virtual.
- Analis dapat membandingkan indikator, melihat tren, menyimpan laporan, dan mengekspor CSV. Rekomendasi publik memakai kategori dan lokasi dengan aturan lokal.
- Dosen dan mahasiswa dapat memakai Learning Lab untuk publikasi kasus, simulasi, pengumpulan solusi, dan penilaian.
- Administrator dapat mengatur akun, penugasan, publikasi awal destinasi, dan membaca jejak audit.

Data operasional demo tersedia di localhost. Lingkungan produksi menerima data katalog bersumber dan peran dasar saat seeding. Sensor virtual dan pembayaran simulasi tetap ditandai pada antarmuka. Peta dasar Natural Earth bekerja tanpa kunci API atau layanan berbayar; peta ubin OpenStreetMap bersifat opsional dan tunduk pada [kebijakan penggunaan tile](https://operations.osmfoundation.org/policies/tiles/). PWA perlu HTTPS di lingkungan publik; localhost dapat digunakan untuk pengembangan.

Untuk memasang proyek pada mesin lain, siapkan MariaDB dan akun database, salin `.env.example` ke `.env`, lalu sesuaikan koneksinya. Dengan PHP 8.5, Composer 2, dan Node.js 22.12 atau lebih baru, jalankan perintah berikut.

```sh
composer install
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
```

Jalankan `php artisan test` untuk menguji proyek. Tes memakai SQLite dalam memori.

## Deploy ke produksi

Gunakan [konfigurasi produksi contoh](.env.production.example). Isi domain HTTPS, koneksi MariaDB, dan SMTP server di `.env`. Arahkan document root server web ke `public/` dan beri pengguna proses aplikasi izin tulis pada `storage/` serta `bootstrap/cache/`. Simpan `APP_KEY` bersama cadangan database untuk mempertahankan sesi dan dapat membuka tiket yang terenkripsi. [Panduan deployment Laravel](https://laravel.com/framework/docs/13.x/deployment)

Jalankan perintah berikut dari direktori release. Pakai `php artisan key:generate` hanya saat pemasangan baru dengan `APP_KEY` kosong.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
```

Siapkan administrator melalui `php artisan tourism:create-account`, masuk dengan akun tersebut, dan ikuti verifikasi email. Gunakan `/up` untuk pemeriksaan HTTP dan koneksi database. Aktifkan `TOURISM_RESERVATION_SIMULATION=true` jika instalasi digunakan untuk latihan reservasi. Peta dasar offline tersedia secara default. Konfigurasikan `TOURISM_MAP_TILES_URL` beserta atribusinya hanya jika Anda ingin memakai penyedia tile eksternal; patuhi kebijakan penyedia tersebut.
