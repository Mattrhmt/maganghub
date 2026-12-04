# Portal Seleksi MagangHub — BPS Kabupaten Barru

Aplikasi web mandiri berbasis **Next.js (App Router)**, **Tailwind CSS**, **Node.js API Routes**, dan **MySQL** untuk seleksi formasi **Asistensi Publisitas dan Kehumasan** BPS Kabupaten Barru.

## Fitur Utama
- **Halaman Publik (`/`)**: Tampilan bio-link mobile-first (maks. `520px`), viewer PDF untuk **Ketentuan Seleksi** & **Informasi Wawancara**, formulir submit portofolio PDF terintegrasi (maks. 5 MB + nomor bukti pengiriman), dan tombol **Zoom Wawancara** dinamis.
- **Dashboard Panitia (`/admin`)**: Login panitia, upload draf PDF untuk Ketentuan Seleksi & Informasi Wawancara, pengaturan jadwal/tautan/toggle tombol, rekap pelamar, preview/unduh PDF pelamar, dan **Export CSV/Excel**.

## Instalasi Lokal

1. **Install dependensi**
   ```bash
   npm install
   ```

2. **Siapkan database MySQL**
   Import file `database/schema.sql` ke MySQL lokal Anda:
   ```bash
   mysql -u root < database/schema.sql
   ```

3. **Konfigurasi environment**
   Salin `.env.example` menjadi `.env.local` dan sesuaikan kredensial MySQL serta login admin.

4. **Jalankan server pengembangan**
   ```bash
   npm run dev
   ```
   - Portal Publik: `http://localhost:3000`
   - Dashboard Panitia: `http://localhost:3000/admin`
