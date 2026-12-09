# Flowchart Sistem — SDN Project Management

## 1. Flowchart Autentikasi & Pemulihan Password

```mermaid
flowchart TD
    A["User Buka Halaman /login"] --> B["Input id_user & password"]
    B --> C{"Rate Limit > 5x / 60s?"}
    C -- Ya --> D["Tampilkan Error 429 & Timer Tunggu"]
    C -- Tidak --> E{"Email @sdn.id?"}
    E -- Ya --> F["Verifikasi LDAP Active Directory"]
    F -- Gagal --> G["Catat Rate Limiter & Error 401"]
    F -- Sukses --> H["Cari User di db_sdnprojectmanagement.users"]
    H -- Tidak Ada --> G
    E -- Tidak --> I["Auth::attempt email / username ke db_sdnprojectmanagement.users"]
    I -- Gagal --> G
    I -- Sukses --> J["Regenerate Session & Clear Rate Limiter"]
    H -- Ada --> J
    J --> K["Animasi Curtain & Redirect ke Workspace"]

    A -- Klik Lupa Password --> L["Input Email / Username (/forgot-password)"]
    L --> M{"Akun Ditemukan & Bukan @sdn.id?"}
    M -- Tidak --> N["Tampilkan Pesan Penolakan"]
    M -- Ya --> O["Generate OTP 6-Digit di Cache (10m) & Kirim Email"]
    O --> P["Input 6-Digit OTP (/forgot-password/otp)"]
    P --> Q{"OTP Valid / Bypass?"}
    Q -- Tidak --> R["Hit Rate Limiter & Error 422"]
    Q -- Ya --> S["Set Session password_reset_verified"]
    S --> T["Input Password Baru (/reset-password)"]
    T --> U["Update Hash Password di db_sdnprojectmanagement.users & Redirect Login"]
```

## 2. Flowchart Siklus Proyek, Kanban Task & SLA

```mermaid
flowchart LR
    P1["Buat Proyek (Kanban Project)"] --> P2["Assign Tim & Target SLA"]
    P2 --> P3["Buat Dokumen (BRD / FSD / PRD / ERD / Blueprints)"]
    P3 --> T1["Buat Task (Kanban Task: To Do)"]
    T1 --> T2["Kerjakan Task (In Progress)"]
    T2 --> T3["Code & QA Review (Review)"]
    T3 --> D1{"Lolos Review?"}
    D1 -- Tidak --> T2
    D1 -- Ya --> T4["Selesai (Completed)"]
    T4 --> V1["Catat Rilis di Tracking Version"]
    V1 --> M1["Pantau Domain, Server & SLA di Monitoring"]
```

## 3. Flowchart Otorisasi Aplikasi (Global RBAC) & Project Workspace

```mermaid
flowchart TD
    R1["Request Masuk ke Route Aplikasi"] --> R2{"Sudah Login (middleware auth)?"}
    R2 -- Tidak --> R3["Redirect ke /login"]
    R2 -- Ya --> R4{"Role = super admin (Gate::before)?"}
    R4 -- Ya --> R6["Izinkan Akses Penuh (Aplikasi & Semua Project)"]
    R4 -- Tidak --> R5{"Memiliki Role / Permission Menu Global?"}
    R5 -- Tidak --> R7["HTTP 403: [Autorisasi Aplikasi]"]
    R5 -- Ya --> P1{"Route Terikat Proyek (Workspace / Docs)?"}
    P1 -- Tidak --> R6
    P1 -- Ya --> P2["Visibility Filter: getAccessibleProjectIds() (lead_user_id / workspace_project_members)"]
    P2 --> P3{"Aksi Mutasi (Middleware project.can)?"}
    P3 -- Tidak --> P4["Render View + Guard @canPermissionInProject (11 Tab & Tombol Aksi)"]
    P3 -- Ya --> P5{"canPermissionInProject(user, projectId, slug)?"}
    P5 -- Tidak --> P6["HTTP 403: [Autorisasi Project]"]
    P5 -- Ya --> P4
```
