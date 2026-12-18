# Sistem Informasi Inventaris Infrastruktur TI Kampus (Lab TKITI)

Aplikasi web manajemen inventaris infrastruktur TI berbasis PHP Native (PDO) dan MySQL untuk tugas besar magang Laboratorium Tata Kelola dan Infrastruktur Teknologi Informasi (TKITI).

## Fitur Utama
- Autentikasi Login, Registrasi User, dan Logout dengan password hashing (BCRYPT) serta proteksi CSRF.
- Dua peran pengguna: **Admin** dan **User**.
- **Dashboard** ringkasan stok real-time, total transaksi, dan daftar pengadaan terbaru.
- **Modul 1 — Barang Masuk**: CRUD transaksi barang masuk dengan sinkronisasi stok otomatis.
- **Modul 2 — Barang Keluar**: CRUD transaksi distribusi barang keluar dengan validasi anti-stok minus.
- **Modul 3 — Pengadaan Barang**: CRUD pengajuan pengadaan oleh User dan persetujuan oleh Admin.

## Deployment Menggunakan Docker Compose (VM Linux)
1. Clone repository ke VM:
   ```bash
   git clone <URL_REPO_ANDA>
   cd inventaris-tkiti
   ```
2. Salin template environment dan sesuaikan password database:
   ```bash
   cp .env.example .env
   nano .env
   ```
3. Build dan jalankan container:
   ```bash
   docker compose up -d --build
   ```
4. Cek status container dan log inisialisasi:
   ```bash
   docker compose ps
   docker compose logs -n 20 web
   ```
5. Akses melalui browser di `http://<IP_VM>:8080`.

## Akun Default (Hasil Seeding)
- **Admin:** `admin` / `admin123`
- **User:** `user` / `user123`
