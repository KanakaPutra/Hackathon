# KALDERA — Platform Mitigasi Bencana Geologi & PWA

**KALDERA** adalah aplikasi web **Progressive Web App (PWA)** berbasis **Laravel 13 + Livewire 4 + Flux UI + Tailwind CSS v4 + Leaflet** yang terintegrasi dengan **API resmi MAGMA Indonesia (PVMBG, Badan Geologi ESDM)** untuk pemantauan gunung api, gerakan tanah, gempa bumi & tsunami, arah angin abu vulkanik, peringatan dini radius bahaya via email, serta asisten AI kebencanaan **KALDERAI** yang tetap berfungsi saat **offline**.

---

## Fitur Utama

- **Peta Interaktif Seluruh Indonesia (Leaflet)**:
  - Layer peta **Relief**, **Satelit (Google Satellite Hybrid)**, **Modern**, dan **Topografi**.
  - Titik seluruh gunung api aktif Indonesia dari API MAGMA PVMBG dengan **3 lingkaran radius resmi** (🔴 Zona Bahaya, 🟡 Zona Waspada/Sektoral, 🟢 Zona Aman) serta status posisi pengguna secara real-time.
  - Panel detail gunung (foto visual VAR, riwayat erupsi terakhir VEN, rekomendasi resmi PVMBG, jarak & arah angin abu).
- **Monitoring Real-Time & Dashboard Mitigasi**:
  - **Gunung Api (`/gunung-api`)**: Perubahan Tingkat Aktivitas (Level I–IV), VAR, VEN, VONA, Peta KRB, Pengamatan Visual, dan Live Seismograf.
  - **Gerakan Tanah (`/gerakan-tanah`)**: Laporan tanggapan kejadian longsor + tanda awal longsor + modal detail laporan.
  - **Gempa Bumi & Tsunami (`/gempa-bumi-tsunami`)**: Kajian kejadian gempabumi PVMBG + protokol cepat 20-20-20 + modal detail.
  - **Edukasi (`/edukasi`)**: Panduan kesiapsiagaan, checklist Tas Siaga 72 jam, prosedur evakuasi, dan tombol 1-ketuk Nomor Darurat Nasional.
- **Email Peringatan Dini Radius Bahaya**:
  - Otomatis mengirim email peringatan bertema merah bahaya saat pengguna login berada dalam radius gunung api **Level III (Siaga)** atau **Level IV (Awas)**, lengkap dengan **Peta & Rute Titik Aman (Google Maps)**, pencarian Posko/RS terdekat, dan link langsung ke peta KALDERA.
- **Asisten AI Kebencanaan (`KALDERAI`) — Online & Offline**:
  - Didukung 114 panduan resmi BNPB, BMKG, PVMBG, dan BASARNAS (`public/knowledge.json`) yang di-precache oleh **Service Worker** sehingga tetap bisa digunakan tanpa koneksi internet.

---

## Prasyarat (Yang Dibutuhkan Sebelum Clone)

Pastikan perangkat Anda sudah terpasang perangkat lunak berikut:

| Kebutuhan | Versi Minimal | Keterangan |
| :--- | :--- | :--- |
| **Git** | Terbaru | Untuk clone repository |
| **PHP** | `>= 8.3` | Wajib aktifkan ekstensi: `pdo_sqlite` (atau `pdo_mysql`), `mbstring`, `openssl`, `curl`, `fileinfo`, `json`, `tokenizer`, `xml`, `ctype`, `gd` |
| **Composer** | `>= 2.x` | Package manager PHP / Laravel |
| **Node.js & npm** | Node `>= 20.x` / npm `>= 10.x` | Untuk build aset Vite & Tailwind CSS v4 |
| **Database** | SQLite (default) atau MySQL/MariaDB | SQLite sudah siap pakai tanpa konfigurasi server database tambahan |
| **Web Server Lokal** *(opsional)* | Laragon / Herd / XAMPP / `php artisan serve` | Bisa langsung pakai `php artisan serve` |

> **Catatan Windows:** Jika memakai **Laragon**, PHP, Composer, Node.js, dan MySQL biasanya sudah tersedia dan langsung siap dipakai.

---

## Cara Clone & Instalasi

### 1. Clone Repository

```bash
git clone <URL_REPOSITORY_ANDA>
cd Hackathon
```

### 2. Instalasi Cepat (Otomatis)

Anda dapat menjalankan script setup bawaan Composer:

```bash
composer run setup
```

Atau ikuti langkah manual di bawah ini agar lebih jelas:

### 3. Instalasi Manual (Langkah demi Langkah)

1. **Install dependensi PHP (Backend):**
   ```bash
   composer install
   ```

2. **Install dependensi JavaScript (Frontend):**
   ```bash
   npm install
   ```

3. **Salin file environment (`.env`):**
   - **Windows (PowerShell):**
     ```powershell
     Copy-Item .env.example .env
     ```
   - **macOS / Linux / Git Bash:**
     ```bash
     cp .env.example .env
     ```

4. **Generate Application Key:**
   ```bash
   php artisan key:generate
   ```

5. **Siapkan Database (Default SQLite):**
   - **Windows (PowerShell):**
     ```powershell
     New-Item -ItemType File -Path database/database.sqlite -Force
     ```
   - **macOS / Linux / Git Bash:**
     ```bash
     touch database/database.sqlite
     ```
   Lalu jalankan migrasi tabel:
   ```bash
   php artisan migrate
   ```

6. **Build aset frontend (Tailwind CSS + Vite + Leaflet):**
   ```bash
   npm run build
   ```

---

## Konfigurasi `.env`

Buka file `.env` lalu sesuaikan bagian penting berikut:

### 1. Kredensial API MAGMA Indonesia (PVMBG)

Seluruh permintaan ke API MAGMA dilakukan dari **sisi server (backend)** dengan token yang di-cache otomatis. Isi kredensial tim Anda di `.env`:

```env
MAGMA_API_BASE_URL=https://vsi.esdm.go.id/data
MAGMA_APP_ID=isi_app_id_magma_anda
MAGMA_SECRET_KEY=isi_secret_key_magma_anda
MAGMA_TOKEN_TTL_MINUTES=55
MAGMA_CACHE_TTL_SECONDS=120
MAGMA_ALERT_RADIUS_KM=15
MAGMA_ALERT_MIN_LEVEL=3
MAGMA_ALERT_COOLDOWN_MINUTES=360
```

> **Keamanan:** Jangan pernah menaruh `MAGMA_APP_ID` atau `MAGMA_SECRET_KEY` di kode sumber maupun meng-commit file `.env` ke repository publik.

### 2. Konfigurasi Email SMTP (Untuk Notifikasi Peringatan & Verifikasi)

Secara default, `.env.example` menggunakan `MAIL_MAILER=log` (email tersimpan di `storage/logs/laravel.log` tanpa terkirim ke internet).

Jika ingin mengirim email peringatan langsung ke Gmail, gunakan **Google App Password**:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=emailanda@gmail.com
MAIL_PASSWORD=app_password_16_karakter_google
MAIL_FROM_ADDRESS="emailanda@gmail.com"
MAIL_FROM_NAME="KALDERA"
```

### 3. Database MySQL *(Opsional, jika tidak memakai SQLite)*

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kaldera
DB_USERNAME=root
DB_PASSWORD=
```

---

## Menjalankan Aplikasi

### Mode Pengembangan (Development)

Jalankan Laravel dan Vite secara bersamaan:

```bash
composer run dev
```

Atau jalankan di dua terminal terpisah:

```bash
# Terminal 1 (Backend Laravel)
php artisan serve

# Terminal 2 (Frontend Vite)
npm run dev
```

Buka di browser: **`http://127.0.0.1:8000`** (atau virtual host Laragon seperti `http://hackathon.test`).

---

## Pengujian & Code Quality

Pastikan seluruh fitur berjalan normal dengan menjalankan:

```bash
# Jalankan seluruh test suite (PHPUnit)
php artisan test

# Cek standar format kode PHP (Laravel Pint)
php vendor/bin/pint --test

# Bersihkan cache view & config bila diperlukan
php artisan optimize:clear
```

---

## Tips Troubleshooting

- **Perubahan tampilan/JS belum muncul di browser?**  
  Karena aplikasi menggunakan **Service Worker (PWA)**, lakukan hard refresh (`Ctrl + Shift + R`) atau buka *DevTools → Application → Service Workers → Unregister* lalu refresh.
- **Data MAGMA menampilkan status menunggu sinkronisasi?**  
  Pastikan `MAGMA_APP_ID` dan `MAGMA_SECRET_KEY` di `.env` sudah benar dan jalankan `php artisan config:clear`.
- **File yang tidak boleh di-commit ke Git:**  
  `.env`, `database/database.sqlite`, `storage/app/magma-token.json`, `vendor/`, dan `node_modules/` (sudah masuk `.gitignore`).

---

## Sumber Data Pihak Ketiga & Open-Source

Aplikasi **KALDERA** memanfaatkan berbagai layanan data publik, peta open-source, dan pustaka open-source berikut:

### 1. Sumber Data Kebencanaan
| Sumber | Penggunaan | Keterangan |
| :--- | :--- | :--- |
| **MAGMA Indonesia — PVMBG** ([magma.esdm.go.id](https://magma.esdm.go.id/)) | Status tingkat aktivitas gunung api (Level I–IV), VAR, VEN, VONA, pengamatan visual, seismograf, gerakan tanah, kajian gempabumi & tsunami, serta radius rekomendasi resmi | API resmi (membutuhkan kredensial di `.env`) |
| **Pedoman Resmi BNPB, BMKG, PVMBG & BASARNAS** (`public/knowledge.json`) | 114 materi tanggap darurat & mitigasi bencana untuk asisten AI offline **KALDERAI** | Disimpan lokal & di-precache Service Worker |

### 2. API Cuaca, Lokasi & Peta Pihak Ketiga (Open-Source / Publik)
| Layanan | Lisensi / Sifat | Penggunaan di KALDERA |
| :--- | :--- | :--- |
| **Open-Meteo Weather API** ([open-meteo.com](https://open-meteo.com/)) | Open-Source (AGPLv3 / CC BY 4.0) | Data kecepatan angin, arah angin (`wind_direction_10m`), embusan angin, dan analisis arah sebaran abu vulkanik |
| **Open-Meteo Geocoding API** | Open-Source | Pencarian wilayah/kota pada fitur lokasi & cuaca |
| **OpenStreetMap & CyclOSM** ([cyclosm.org](https://www.cyclosm.org/)) | Open-Source (ODbL) | Layer peta default **Relief** |
| **Humanitarian OpenStreetMap (HOT OSM)** | Open-Source (ODbL) | Layer peta **Modern** |
| **OpenTopoMap** ([opentopomap.org](https://opentopomap.org/)) | Open-Source (CC-BY-SA) | Layer peta **Topografi** |
| **OpenStreetMap Static Map** (`staticmap.openstreetmap.de`) | Open-Source (ODbL) | Pratinjau peta statis (kawah, posisi pengguna, titik zona aman) di dalam email peringatan dini |
| **BigDataCloud Reverse Geocoding** | Publik (Gratis, tanpa API key) | Mengubah koordinat GPS pengguna menjadi nama kota/provinsi berbahasa Indonesia |
| **ip-api.com** | Publik (Gratis, tanpa API key) | Deteksi lokasi fallback berbasis IP bila akses GPS belum diaktifkan |
| **Google Satellite Hybrid & Google Maps Links** | Layanan Peta Publik | Layer peta **Satelit** beresolusi tinggi serta tautan rute navigasi titik aman & pencarian Posko/RS di email peringatan |

### 3. Framework & Library Open-Source Utama
- **Backend**: [Laravel](https://laravel.com/) (MIT), [Laravel Fortify](https://laravel.com/docs/fortify) (MIT), [Livewire](https://livewire.laravel.com/) (MIT), [Laravel Pint](https://laravel.com/docs/pint) (MIT), [PHPUnit](https://phpunit.de/) (BSD-3-Clause)
- **Frontend & Peta**: [Tailwind CSS v4](https://tailwindcss.com/) (MIT), [Vite](https://vite.dev/) (MIT), [Leaflet](https://leafletjs.com/) (BSD-2-Clause), [Flux UI](https://fluxui.dev/)

---

## Disclaimer

Data aktivitas gunung api, laporan erupsi (VEN), laporan aktivitas (VAR), VONA, gerakan tanah, dan kajian gempabumi bersumber dari **MAGMA Indonesia, PVMBG (Badan Geologi, Kementerian ESDM)**. Aplikasi **KALDERA** dikembangkan sebagai alat bantu mitigasi bencana dan **bukan merupakan kanal peringatan resmi PVMBG**.
