# Portal Seleksi MagangHub — BPS Kabupaten Barru (Versi PHP Native)

Aplikasi web mandiri berbasis **PHP Native + MySQL (PDO) + Tailwind CSS** untuk seleksi formasi **Asistensi Publisitas dan Kehumasan** BPS Kabupaten Barru. Siap langsung jalan di shared hosting cPanel tanpa build maupun Node.js.

## Instalasi di cPanel Shared Hosting

1. Upload / `git clone` ke folder `public_html/maganghubbarru`.
2. Buat database MySQL di cPanel dan import `database/schema.sql` lewat phpMyAdmin.
3. Salin `.env.example` menjadi `.env` dan sesuaikan `DB_HOST`, `DB_USER`, `DB_PASSWORD`, `DB_NAME`, serta `ADMIN_USERNAME` & `ADMIN_PASSWORD`.
4. Selesai — langsung buka URL domain/folder Anda di browser:
   - **Portal Publik**: `https://domain-anda/maganghubbarru/`
   - **Dashboard Panitia**: `https://domain-anda/maganghubbarru/admin/`
