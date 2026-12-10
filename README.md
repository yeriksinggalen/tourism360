<p align="center">
  <img src="docs/banner.svg" alt="Tourism360" width="100%">
</p>

<p align="center">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.4%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white">
  <img alt="Tailwind CSS" src="https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white">
  <img alt="Livewire" src="https://img.shields.io/badge/Livewire-4-FB70A9?style=for-the-badge&logo=livewire&logoColor=white">
  <img alt="PWA" src="https://img.shields.io/badge/PWA-Offline-5A0FC8?style=for-the-badge&logo=pwa&logoColor=white">
  <img alt="Lisensi" src="https://img.shields.io/badge/Lisensi-MIT-16A34A?style=for-the-badge">
    <img alt="Studi Kasus" src="https://img.shields.io/badge/Studi%20Kasus-BUKU%20SIM-0F766E?style=for-the-badge&logo=bookstack&logoColor=white">
</p>

<p align="center">
  <b>Aplikasi pembelajaran dan simulasi pariwisata cerdas: katalog destinasi dwibahasa, reservasi tiket QR, monitoring kapasitas, analitik, dan Learning Lab.</b>
</p>

<p align="center">
  <a href="docs/ALUR-SISTEM.md">📘 Panduan Alur Sistem</a> ·
  <a href="#-fitur-utama">✨ Fitur</a> ·
  <a href="#️-tampilan-aplikasi">🖼️ Tampilan</a> ·
  <a href="#-menjalankan-secara-lokal">🚀 Instalasi</a> ·
  <a href="#-sitasi">📚 Sitasi</a>
</p>

---

## 📖 Tentang

**Tourism360** menggabungkan tiga dunia dalam satu aplikasi. **Portal publik** menampilkan 13 destinasi Indonesia dalam dua bahasa, dengan peta offline dan PWA. **Operasional** mencakup reservasi dengan pembayaran simulasi dan tiket QR untuk wisatawan, pengelolaan layanan dan check-in untuk pelaku usaha, serta monitoring kapasitas, keluhan, dan risiko untuk pengelola destinasi. **Learning Lab** memungkinkan dosen menerbitkan studi kasus dan mahasiswa menjalankan simulasi lalu mengumpulkan solusi.

> [!TIP]
> **Baru belajar?** Mulailah dari [**Panduan Alur Sistem**](docs/ALUR-SISTEM.md). Panduan ini menjelaskan arsitektur, peran pengguna, alur proses, dan struktur database lewat diagram yang mudah diikuti.

## ✨ Fitur Utama

- **Katalog dwibahasa**: 13 destinasi dengan sumber resmi, koordinat, dan panduan kunjungan
- **PWA offline**: halaman destinasi yang pernah dibuka tetap bisa diakses tanpa internet
- **Reservasi & tiket QR**: kuota ditahan 15 menit, pembayaran simulasi, check-in sekali pakai
- **Itinerary**: wisatawan menyusun rencana kunjungan
- **Monitoring kapasitas**: sensor virtual, ambang kapasitas, dan peringatan
- **Pengumuman destinasi**: akses, cuaca, keselamatan dengan masa berlaku
- **Analitik**: indikator, tren, laporan, ekspor CSV/PDF/DOCX/XLSX
- **Learning Lab**: kasus, dataset, skenario simulasi, pengumpulan dan penilaian solusi
- **Keamanan akun**: Laravel Fortify, 2FA, dan passkey

## 👥 Peran Pengguna

| Peran | Yang bisa dilakukan |
|---|---|
| Tamu | Katalog, detail destinasi, peta, rekomendasi |
| `tourist` | Itinerary, reservasi, tiket QR, ulasan, keluhan |
| `business_owner` | Layanan, jadwal & kuota, check-in tiket |
| `destination_manager` | Profil destinasi, pengumuman, keluhan, risiko, monitoring kapasitas |
| `data_analyst` | Analitik, laporan, ekspor |
| `lecturer` / `student` | Learning Lab: kasus, simulasi, penilaian |
| `super_admin` | Akun, penugasan, destinasi baru, audit log |

## 🖼️ Tampilan Aplikasi

<table>
<tr><td width="50%" align="center"><img src="docs/screenshots/01_beranda.jpg" alt="Beranda"><br><sub><b>Beranda</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/02_katalog.jpg" alt="Katalog destinasi"><br><sub><b>Katalog destinasi</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/03_detail_destinasi.jpg" alt="Detail destinasi"><br><sub><b>Detail destinasi</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/04_dashboard_pengelola.jpg" alt="Dasbor pengelola destinasi"><br><sub><b>Dasbor pengelola destinasi</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/05_monitoring_kapasitas.jpg" alt="Monitoring kapasitas"><br><sub><b>Monitoring kapasitas</b></sub></td></tr>
</table>



## 🧭 Gambaran Arsitektur

```mermaid
flowchart LR
    PUB["Portal publik<br/>katalog, peta, PWA"] --> RES["Reservasi"] --> TIX["Tiket QR"] --> CHK["Check-in pelaku usaha"]
    SEN["Sensor virtual"] --> CAP["Monitoring kapasitas"] --> ALR["Peringatan"]
    CAP --> ANA["Analitik"]
    LAB["Learning Lab"] --> SIM["Simulasi mahasiswa"] --> NIL["Penilaian dosen"]
```

Penjelasan lengkap setiap alur, beserta diagram status dan ERD, ada di [**docs/ALUR-SISTEM.md**](docs/ALUR-SISTEM.md).

## 🛠️ Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.4+ |
| Autentikasi | Laravel Fortify, Passkeys, 2FA |
| Tampilan | Livewire 4, Flux, Tailwind CSS 4 |
| Peta | Leaflet, Natural Earth (offline), OpenStreetMap opsional |
| Database | MariaDB, SQLite untuk pengujian |

## 🚀 Menjalankan Secara Lokal

**Prasyarat:** PHP 8.4+, Composer 2, Node.js 20 atau lebih baru, dan MySQL/MariaDB (misalnya lewat XAMPP). SQLite juga bisa dipakai untuk mencoba.

```bash
git clone https://github.com/yeriksinggalen/tourism360.git
cd tourism360
cd TOURISM360_WEB
composer install
npm install
cp .env.example .env          # sesuaikan koneksi database
php artisan key:generate
php artisan migrate --seed    # membuat tabel dan data contoh
php artisan storage:link
npm run build
php artisan serve             # buka http://127.0.0.1:8000
```

Panduan instalasi dan deploy yang lebih lengkap ada di [`TOURISM360_WEB/README.md`](TOURISM360_WEB/README.md).


**Akun demo** (dibuat oleh seeder, hanya untuk komputer lokal):

| Peran | Login | Kata sandi |
|---|---|---|
| Wisatawan | `sandbox-tourist@tourism360.example` | `1234567890` |
| Pelaku usaha | `sandbox-business@tourism360.example` | `1234567890` |
| Pengelola destinasi | `sandbox-destination-manager@tourism360.example` | `1234567890` |
| Analis data | `sandbox-data-analyst@tourism360.example` | `1234567890` |
| Dosen / Mahasiswa | `sandbox-lecturer@ / sandbox-student@tourism360.example` | `1234567890` |
| Administrator | `sandbox-super-admin@tourism360.example` | `1234567890` |

## 📁 Struktur Proyek

```
TOURISM360_WEB/                 # aplikasi Laravel
├── app/
│   ├── Enums/RoleName.php      # daftar peran
│   ├── Http/Controllers/       # Intelligence, Learning, Operations, publik
│   └── Services/               # reservasi, intelijen, learning lab
├── routes/                     # web, reservations, operations, learning, intelligence
├── database/migrations/
└── resources/views/
docs/
├── ALUR-SISTEM.md              # panduan alur sistem untuk pemula
├── screenshots/
└── banner.svg
Tourism360_System_Design.drawio
```

## 📚 Sitasi

Repositori ini dipakai sebagai studi kasus dalam buku **Sistem Informasi Manajemen (BUKU SIM)**. Jika Anda merujuknya, gunakan format berikut:

```text
Yerik Afrianto Singgalen. (2026). Tourism360: Aplikasi Pembelajaran dan Simulasi Pariwisata Cerdas [Perangkat lunak]. GitHub. https://github.com/yeriksinggalen/tourism360
```

## ⚖️ Lisensi

Dirilis di bawah [Lisensi MIT](LICENSE). Anda bebas memakai, memodifikasi, dan membagikan kode ini, termasuk untuk pembelajaran, asalkan mencantumkan nama pengembang dan menyertakan teks lisensi.

## 👤 Pengembang

**Yerik Afrianto Singgalen**. Karya inovasi sistem informasi pariwisata.

Lihat juga karya lain dalam seri ini: [NusantaraXR](https://github.com/yeriksinggalen/ar-vr) · [GeoTour](https://github.com/yeriksinggalen/geotour) · [TourCom](https://github.com/yeriksinggalen/tourcom) · [TourDev](https://github.com/yeriksinggalen/tourdev) · [TourLink](https://github.com/yeriksinggalen/tourlink) · [UrbanCap](https://github.com/yeriksinggalen/urbancap)

---

<p align="center"><sub>Dibuat dengan Laravel · Dokumentasi alur sistem ada di <a href="docs/ALUR-SISTEM.md">docs/ALUR-SISTEM.md</a></sub></p>
