# SDN Project Management — Pedoman Agent AI & Standar Proyek

## 1. Bahasa Komunikasi & Aturan Ketat Git
- **Bahasa Indonesia**: Gunakan Bahasa Indonesia yang jelas, ringkas, dan to-the-point dalam setiap penjelasan, dokumentasi, maupun pesan commit Git.
- **DILARANG Operasi Git Otomatis**: Agent **TIDAK BOLEH** menjalankan operasi Git (`git init`, `git add`, `git commit`, `git push`, `git pull`, `git merge`, `git rebase`, `git reset`, `git checkout`, `git remote`, dll.) secara otomatis setelah membuat atau mengubah kode. Operasi Git **HANYA** boleh dijalankan apabila user secara eksplisit memerintahkannya.
- **Pesan Commit**: Jika diminta melakukan commit, gunakan format konvensional berbahasa Indonesia (misal: `feat:`, `fix:`, `refactor:`, `docs:`, `chore:`).

## 2. Arsitektur Modular Controller & View
Setiap modul memiliki folder controller dan folder view tersendiri, dengan **1 controller per menu**:
- **Controller**: `app/Http/Controllers/{Module}/{Menu}Controller.php` (atau `Workspace/Documentation/{Menu}Controller.php` untuk sub-modul dokumentasi), minimal memiliki method `index()`.
- **View**: `resources/views/{module}/{menu}/index.blade.php` (dan partial bersama pada `resources/views/{module}/partials/` atau `resources/views/layouts/partials/`).
- **Routing**: Seluruh route aplikasi berada di `routes/web.php` dalam grup `middleware('auth')` dengan penamaan konsisten (`{module}.{menu}`), sedangkan route autentikasi berada di `routes/auth.php`.

## 3. Database & Larangan Migrasi Sepihak
- **DILARANG** menjalankan `php artisan migrate`, `migrate:fresh`, `db:seed`, atau operasi perubahan skema database secara otomatis tanpa instruksi eksplisit dari user.
- Database utama aplikasi adalah **`db_sdnprojectmanagement`** (koneksi `db_sdnprojectmanagement` pada `config/database.php`) yang digunakan baik untuk tabel bisnis aplikasi maupun tabel autentikasi (`users`) dan autorisasi (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`).

## 4. Template UI, Async Table & Frontend
- Halaman login dan pemulihan password wajib menggunakan template **Enterprise 2-Column Split Curtain** bawaan `SDN_MockupProjectKanban` (`resources/views/auth/{login,forgot-password,otp,reset-password}.blade.php` + `public/assets/js/auth.js` + `public/assets/css/styles.css`).
- Layout utama aplikasi menggunakan `resources/views/layouts/app.blade.php` dengan `navbar.blade.php`, `sidebar.blade.php`, `splash_screen.blade.php` (tanpa duplikasi transisi link di `splash_screen.js`), serta **Global Bootstrap 5 Toast** (`window.showAppToast`) untuk seluruh umpan balik CRUD.
- **Pola Data Table Async**: Halaman daftar data menggunakan `index()` (shell + filter form) dan `indexAsync()` (`GET .../async` merender `index_async.blade.php`), dengan pemicu search/filter berbasis **submit tombol Cari** (`#filterForm`), pagination AJAX, serta **loading overlay** (`showAsyncLoading()`) di atas kontainer tabel. Rujuk pola lengkap di `.ai/brain/ASYNC_VIEW_PATTERN.md`.
