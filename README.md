# FixKampus — Sistem Pengaduan Kerusakan Fasilitas Kampus

Aplikasi web **PHP Native + MySQL + Pure Native CSS** yang diimplementasikan berdasarkan dokumen perancangan UML ([Makalah_UML_Team_FixKampus Lengkap.pdf](Makalah_UML_Team_FixKampus%20Lengkap.pdf)).

## Fitur Utama

1. **Pelapor (Mahasiswa & Dosen)**
   - Registrasi akun baru dan Login terpadu.
   - Mengirim pengaduan kerusakan fasilitas (kategori, lokasi, deskripsi, dan unggah hingga 5 foto bukti).
   - Mendapatkan nomor laporan unik otomatis (contoh: `FK-20261213-0001`).
   - Memantau status penanganan dan timeline `RiwayatStatus` secara real-time.
   - Memperbaiki dan mengirim ulang laporan apabila berstatus **Ditolak** oleh Admin.

2. **Admin Sarpras**
   - Dashboard ringkasan status pengaduan, antrean menunggu verifikasi, dan rekapitulasi kategori kerusakan.
   - Memeriksa detail & foto laporan, lalu memvalidasi & menugaskan ke Petugas (`Diproses`) atau menolak dengan alasan (`Ditolak`).
   - Kelola data **Petugas** (CRUD lengkap beserta kontak, spesialisasi, status aktif/nonaktif).
   - Kelola data **Pengguna** (CRUD akun Pelapor, Petugas, Admin).

3. **Petugas Fasilitas**
   - Melihat daftar tugas yang ditugaskan oleh Admin.
   - Melihat detail lokasi, deskripsi, serta foto bukti dari pelapor.
   - Memperbarui status penanganan (`Diproses` / `Selesai`) beserta catatan pekerjaan.

## Struktur Folder

```text
RPL-006/
├── admin/                  # Halaman khusus Admin (dashboard, verifikasi, CRUD petugas & pengguna)
├── assets/
│   ├── css/style.css       # Pure Native CSS (tanpa CDN/library eksternal)
│   └── js/app.js           # Vanilla JS (sidebar toggle, preview foto, lightbox)
├── config/
│   ├── config.php          # Konfigurasi aplikasi, kategori, base URL otomatis
│   └── database.php        # Koneksi PDO MySQL
├── database/
│   └── fixkampus.sql       # Skema database & seed data awal
├── includes/
│   ├── auth.php            # Session, CSRF token, otorisasi role, flash messages
│   ├── helpers.php         # Helper umum, upload multi-foto, nomor laporan, riwayat status
│   └── layout.php          # Komponen layout sidebar, topbar, footer, modal lightbox
├── pelapor/                # Halaman khusus Pelapor (dashboard, buat, riwayat, detail, edit ulang)
├── petugas/                # Halaman khusus Petugas (dashboard, daftar tugas, detail & update)
├── uploads/                # Direktori penyimpanan foto bukti pengaduan
├── index.php
├── login.php
├── register.php
├── logout.php
└── profil.php
```

## Cara Menjalankan

1. **Import Database MySQL**
   - Jalankan MySQL/MariaDB melalui Laragon atau XAMPP.
   - Import file `database/fixkampus.sql` ke MySQL (via phpMyAdmin, HeidiSQL, atau CLI):
     ```bash
     mysql -u root < database/fixkampus.sql
     ```
   - Sesuaikan kredensial di `config/config.php` (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`) bila perlu.

2. **Jalankan Web Server**
   - **Menggunakan PHP Built-in Server** (langsung dari folder proyek):
     ```bash
     php -S localhost:8000
     ```
     Lalu buka `http://localhost:8000` di browser.
   - **Menggunakan Laragon / XAMPP**:
     Tempatkan folder proyek di `www/` (Laragon) atau `htdocs/` (XAMPP), lalu akses melalui browser (mis. `http://localhost/RPL-006`).

## Akun Demo Bawaan

| Peran | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@fixkampus.ac.id` | `admin123` |
| **Petugas 1** | `budi.petugas@fixkampus.ac.id` | `petugas123` |
| **Petugas 2** | `andi.petugas@fixkampus.ac.id` | `petugas123` |
| **Pelapor (Mahasiswa)** | `reinhard@student.undipa.ac.id` | `pelapor123` |
| **Pelapor (Dosen)** | `hendra.dosen@undipa.ac.id` | `pelapor123` |
