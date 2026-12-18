CREATE DATABASE IF NOT EXISTS db_inventaris_tkiti CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_inventaris_tkiti;

-- Autentikasi & Role (Admin / User)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Stok Internal (Disinkronkan otomatis oleh Modul Barang Masuk & Barang Keluar)
CREATE TABLE IF NOT EXISTS barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(30) NOT NULL UNIQUE,
    nama_barang VARCHAR(120) NOT NULL,
    kategori ENUM('Jaringan', 'Server', 'Komputer Lab', 'Kabel & Konektor', 'Lainnya') NOT NULL DEFAULT 'Jaringan',
    satuan VARCHAR(20) NOT NULL DEFAULT 'Unit',
    stok INT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Modul 1: Transaksi Barang Masuk
CREATE TABLE IF NOT EXISTS barang_masuk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT NOT NULL,
    admin_id INT NOT NULL,
    jumlah INT NOT NULL,
    sumber_barang VARCHAR(120) NOT NULL,
    tanggal_masuk DATE NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Modul 2: Transaksi Barang Keluar
CREATE TABLE IF NOT EXISTS barang_keluar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT NOT NULL,
    admin_id INT NOT NULL,
    jumlah INT NOT NULL,
    tujuan_lab VARCHAR(120) NOT NULL,
    penerima VARCHAR(100) NOT NULL,
    tanggal_keluar DATE NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Modul 3: Pengadaan Barang
CREATE TABLE IF NOT EXISTS pengadaan_barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pengaju_id INT NOT NULL,
    nama_barang_diajukan VARCHAR(120) NOT NULL,
    spesifikasi TEXT NOT NULL,
    jumlah_diajukan INT NOT NULL,
    estimasi_harga DECIMAL(14,2) NOT NULL DEFAULT 0,
    alasan_kebutuhan TEXT NOT NULL,
    status_pengajuan ENUM('Pending', 'Disetujui', 'Ditolak') NOT NULL DEFAULT 'Pending',
    catatan_admin VARCHAR(255) DEFAULT NULL,
    tanggal_pengajuan DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengaju_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
