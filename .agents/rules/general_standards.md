# SDN Project Management — Pedoman Agent AI & Standar Proyek

## 1. Bahasa Komunikasi & Pesan Git
- **Bahasa Indonesia**: Gunakan Bahasa Indonesia yang jelas, ringkas, dan to-the-point dalam setiap penjelasan, dokumentasi, maupun pesan commit Git.
- **Pesan Commit**: Gunakan format konvensional berbahasa Indonesia (misal: `feat:`, `fix:`, `refactor:`, `docs:`, `chore:`).

## 2. Arsitektur Modular Controller & View
Setiap modul memiliki folder controller dan folder view tersendiri, dengan **1 controller per menu**:
- **Controller**: `app/Http/Controllers/{Module}/{Menu}Controller.php` (atau `Workspace/Documentation/{Menu}Controller.php` untuk sub-modul dokumentasi), minimal memiliki method `index()`.
- **View**: `resources/views/{module}/{menu}/index.blade.php` (dan partial bersama pada `resources/views/{module}/partials/` atau `resources/views/layouts/partials/`).
- **Routing**: Seluruh route aplikasi berada di `routes/web.php` dalam grup `middleware('auth')` dengan penamaan konsisten (`{module}.{menu}`), sedangkan route autentikasi berada di `routes/auth.php`.

## 3. Database & Larangan Migrasi Sepihak
- **DILARANG** menjalankan `php artisan migrate`, `migrate:fresh`, `db:seed`, atau operasi perubahan skema database secara otomatis tanpa instruksi eksplisit dari user.
- Aplikasi menggunakan dua koneksi utama di `config/database.php`:
  - `sqlsrv` (`DB_DATABASE`, schema `DB_SCHEMA`) sebagai database utama aplikasi.
  - `identity_db` (`IDENTITY_DB_DATABASE`) khusus untuk tabel autentikasi (`users`) dan autorisasi (`spatie_*`).

## 4. Template UI & Frontend
- Halaman login wajib menggunakan template **Enterprise 2-Column Split Curtain** bawaan `SDN_MockupProjectKanban` (`resources/views/auth/login.blade.php` + `public/assets/js/auth.js` + `public/assets/css/styles.css`).
- Layout utama aplikasi menggunakan `resources/views/layouts/app.blade.php` dengan `navbar.blade.php`, `sidebar.blade.php`, dan `splash_screen.blade.php`.
