# Panduan Alur Sistem Tourism360 (Smart Tourism & Learning Lab)

Dokumen ini ditulis untuk pemula. Bacalah berurutan: gambaran besar, peran pengguna, alur kerja, lalu struktur database. Semua diagram ditulis dengan [Mermaid](https://mermaid.js.org/) sehingga langsung tampil sebagai gambar di GitHub. Kode aplikasi ada di folder [`TOURISM360_WEB`](../TOURISM360_WEB), dan README di sana berisi detail instalasi serta deploy.

## 1. Aplikasi ini untuk apa?

Tourism360 adalah aplikasi **pembelajaran dan simulasi pariwisata cerdas**. Ada tiga bagian besar:

1. **Portal publik**: katalog 13 destinasi Indonesia, dwibahasa (Indonesia dan Inggris), peta offline, pengumuman destinasi, dan PWA yang tetap bisa dibuka saat offline.
2. **Operasional**: wisatawan memesan tiket (pembayaran simulasi), pelaku usaha mengelola layanan dan check-in, pengelola destinasi memantau kapasitas, keluhan, dan risiko, sementara analis membaca tren data.
3. **Learning Lab**: dosen menerbitkan studi kasus, mahasiswa menjalankan simulasi lalu mengumpulkan solusi untuk dinilai.

## 2. Teknologi yang dipakai

| Lapisan | Teknologi | Fungsinya |
|---|---|---|
| Backend | Laravel 13 (PHP 8.5) | Routing, logika bisnis |
| Autentikasi | Laravel Fortify + Passkeys | Login, 2FA, verifikasi email, passkey |
| Tampilan | Livewire 4 + Flux + Tailwind CSS 4 | Halaman interaktif tanpa banyak JavaScript |
| Peta | Leaflet + Natural Earth (offline), OpenStreetMap opsional | Peta destinasi |
| Logika domain | `app/Services/*` | Reservasi, intelijen data, learning lab, ekspor laporan |
| Database | MariaDB (XAMPP), SQLite untuk tes | Menyimpan semua data |

## 3. Gambaran besar arsitektur

```mermaid
flowchart LR
    U["Pengguna<br/>(browser / PWA)"] --> R["routes/<br/>web, reservations, itineraries,<br/>operations, learning, intelligence"]
    R --> MW{"Middleware<br/>auth, active, verified, role"}
    MW --> C["Controller & komponen Livewire"]
    C --> S["Service<br/>ReservationService, Intelligence/*,<br/>Learning/*, Operations/*,<br/>DashboardOverview, PerformanceReportExporter"]
    S <--> M["Model Eloquent"]
    C <--> M
    M <--> DB[("MariaDB")]
    C --> V["View Blade / Livewire / Flux"] --> U
    U -.->|"cache halaman publik"| SW["Service worker PWA"]
```

## 4. Peran pengguna

Peran didefinisikan di `TOURISM360_WEB/app/Enums/RoleName.php`. Pendaftaran publik selalu membuat akun **wisatawan**. Peran lain dibuat admin atau lewat perintah `php artisan tourism:create-account`.

```mermaid
flowchart TB
    G["Tamu"] --> G1["Katalog & detail destinasi, peta,<br/>pengumuman, rekomendasi, ganti bahasa"]
    T["tourist<br/>(wisatawan)"] --> T1["Rencana kunjungan (itinerary)<br/>Reservasi + simulasi bayar + tiket QR<br/>Ulasan & keluhan"]
    B["business_owner<br/>(pelaku usaha)"] --> B1["Kelola layanan, jadwal & kuota<br/>Lihat pesanan, check-in tiket"]
    DM["destination_manager<br/>(pengelola destinasi)"] --> D1["Edit profil destinasi, tur virtual,<br/>pengumuman, keluhan, risiko<br/>Monitoring kapasitas & peringatan"]
    DA["data_analyst"] --> A1["Analitik indikator & tren<br/>Simpan laporan, ekspor CSV"]
    L["lecturer<br/>(dosen)"] --> L1["Buat kasus + dataset, publikasi,<br/>menilai solusi mahasiswa"]
    S["student<br/>(mahasiswa)"] --> S1["Jalankan skenario simulasi,<br/>kirim solusi"]
    SA["super_admin"] --> SA1["Kelola akun & penugasan,<br/>tambah destinasi, audit log"]
```

## 5. Alur utama

### 5a. Wisatawan memesan tiket sampai check-in

```mermaid
sequenceDiagram
    actor W as Wisatawan
    participant APP as Tourism360
    participant DB as Database
    actor U as Pelaku Usaha

    W->>APP: Pilih destinasi lalu reservasi
    W->>APP: Pilih jadwal (service slot) & jumlah tiket
    APP->>DB: Buat booking "pending", tahan kuota 15 menit
    W->>APP: Jalankan simulasi pembayaran
    alt Pembayaran berhasil
        APP->>DB: payments "succeeded", booking "confirmed"
        APP->>DB: Terbitkan tickets "issued" dengan token QR
        APP-->>W: Tampilkan tiket QR
    else Gagal atau lewat 15 menit
        APP->>DB: Kuota dilepas kembali
    end
    W->>U: Tunjukkan QR di lokasi
    U->>APP: Check-in token tiket (sekali pakai)
    APP->>DB: Ticket "checked_in"
    W->>APP: Beri ulasan setelah kunjungan
```

### 5b. Pengelola memantau kapasitas destinasi

```mermaid
flowchart LR
    SN["Sensor virtual<br/>per destinasi"] --> RD["Pembacaan<br/>(sensor_readings)"]
    RD --> CK{"Melewati<br/>ambang kapasitas?"}
    CK -->|"Ya"| AL["Peringatan (alerts)<br/>open"]
    AL --> AK["Pengelola: acknowledged"]
    AK --> RS["resolved"]
    CK -->|"Tidak"| OK["Normal"]
    RD --> AN["Analis: tren & laporan"]
```

### 5c. Learning Lab

```mermaid
flowchart LR
    D1["Dosen membuat kasus<br/>(draft)"] --> D2["Tambah dataset<br/>& skenario"]
    D2 --> D3["Publikasikan kasus"]
    D3 --> M1["Mahasiswa menjalankan<br/>skenario simulasi"]
    M1 --> M2["Mahasiswa menyusun solusi<br/>+ roadmap"]
    M2 --> M3["Kirim solusi (submitted)"]
    M3 --> D4["Dosen menilai (assessed)<br/>+ ekspor hasil"]
```

## 6. Struktur database (ERD, disederhanakan)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "peran"
    USERS ||--o{ STAKEHOLDERS : "ditugaskan"
    DESTINATIONS ||--o{ STAKEHOLDERS : "penugasan"
    DESTINATIONS ||--o{ DESTINATION_NOTICES : "pengumuman"
    DESTINATIONS ||--o{ VIRTUAL_TOURS : "tur virtual"
    DESTINATIONS ||--o{ COMPLAINTS : "keluhan"
    DESTINATIONS ||--o{ RISK_ASSESSMENTS : "risiko"
    STAKEHOLDERS ||--o{ PRODUCTS : "layanan usaha"
    PRODUCTS ||--o{ SERVICE_SLOTS : "jadwal & kuota"
    SERVICE_SLOTS ||--o{ BOOKINGS : "dipesan"
    USERS ||--o{ BOOKINGS : "memesan"
    BOOKINGS ||--o| PAYMENTS : "dibayar"
    BOOKINGS ||--o{ TICKETS : "tiket QR"
    BOOKINGS ||--o| REVIEWS : "diulas"
    USERS ||--o{ ITINERARIES : "rencana"
    ITINERARIES ||--o{ ITINERARY_ITEMS : "berisi"
    DESTINATIONS ||--o{ SENSORS : "dipantau"
    SENSORS ||--o{ SENSOR_READINGS : "membaca"
    SENSORS ||--o{ ALERTS : "peringatan"
    USERS ||--o{ ANALYTICS_RUNS : "laporan analis"
    DESTINATIONS ||--o{ CASES : "studi kasus"
    CASES ||--o{ DATASETS : "data"
    DATASETS ||--o{ SCENARIOS : "skenario"
    SCENARIOS ||--o{ SIMULATION_RUNS : "dijalankan"
    SIMULATION_RUNS ||--o| SUBMISSIONS : "solusi"
    SUBMISSIONS ||--o{ ASSESSMENTS : "dinilai"
    SUBMISSIONS ||--o{ ROADMAP_ITEMS : "roadmap"

    DESTINATIONS {
        string name
        string slug
        enum status "draft, published, archived"
    }
    BOOKINGS {
        int user_id FK
        int service_slot_id FK
        enum status "pending, confirmed, cancelled, completed"
    }
    TICKETS {
        int booking_id FK
        enum status "issued, checked_in, void"
    }
    ALERTS {
        int sensor_id FK
        enum status "open, acknowledged, resolved"
    }
    SUBMISSIONS {
        int simulation_run_id FK
        enum status "draft, submitted, assessed"
    }
```

## 7. Di mana mencari kodenya?

Semua path di bawah ada di dalam `TOURISM360_WEB/`.

| Kalau ingin mengubah... | Buka file ini |
|---|---|
| Halaman publik | `routes/web.php`, `app/Http/Controllers/PublicDestinationController.php` |
| Reservasi & tiket | `routes/reservations.php`, `app/Services/ReservationService.php` |
| Pelaku usaha, pengelola, admin | `routes/operations.php`, `app/Http/Controllers/Operations/` |
| Kapasitas, analitik, rekomendasi | `routes/intelligence.php`, `app/Http/Controllers/Intelligence/`, `app/Services/Intelligence/` |
| Learning Lab | `routes/learning.php`, `app/Http/Controllers/Learning/`, `app/Services/Learning/` |
| Daftar peran | `app/Enums/RoleName.php` |
| Struktur tabel | `database/migrations/` |

Desain sistem versi draw.io ada di [`Tourism360_System_Design.drawio`](../Tourism360_System_Design.drawio). Buka di [app.diagrams.net](https://app.diagrams.net).

## 8. Menjalankan di komputer sendiri

```bash
cd TOURISM360_WEB
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

Saat `APP_ENV=local`, seeder membuat akun demo untuk setiap peran. Daftarnya ada di `TOURISM360_WEB/README.md`.
