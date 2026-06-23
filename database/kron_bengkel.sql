-- =========================================
-- KRON BENGKEL - Database Schema
-- =========================================

CREATE DATABASE IF NOT EXISTS kron_bengkel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kron_bengkel;

-- -----------------------------------------
-- Tabel: users
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    role ENUM('admin','kasir','mekanik','pelanggan') NOT NULL DEFAULT 'pelanggan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: sparepart
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS sparepart (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_part VARCHAR(30) NOT NULL UNIQUE,
    nama_part VARCHAR(100) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0,
    harga_jual DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: jasa_servis
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS jasa_servis (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_jasa VARCHAR(100) NOT NULL,
    biaya DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: pelanggan
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS pelanggan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED,
    nama_pelanggan VARCHAR(100) NOT NULL,
    no_telepon VARCHAR(20),
    no_plat_kendaraan VARCHAR(20) NOT NULL,
    merk_kendaraan VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: transaksi_servis
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS transaksi_servis (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    no_invoice VARCHAR(30) NOT NULL UNIQUE,
    pelanggan_id INT UNSIGNED NOT NULL,
    mekanik_id INT UNSIGNED,
    kasir_id INT UNSIGNED,
    tgl_servis DATE NOT NULL,
    keluhan TEXT,
    total_bayar DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('antri','proses','selesai','dibayar') NOT NULL DEFAULT 'antri',
    catatan_mekanik TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id),
    FOREIGN KEY (mekanik_id) REFERENCES users(id),
    FOREIGN KEY (kasir_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: detail_servis_jasa
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS detail_servis_jasa (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT UNSIGNED NOT NULL,
    jasa_id INT UNSIGNED NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi_servis(id) ON DELETE CASCADE,
    FOREIGN KEY (jasa_id) REFERENCES jasa_servis(id)
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: detail_servis_sparepart
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS detail_servis_sparepart (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT UNSIGNED NOT NULL,
    sparepart_id INT UNSIGNED NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi_servis(id) ON DELETE CASCADE,
    FOREIGN KEY (sparepart_id) REFERENCES sparepart(id)
) ENGINE=InnoDB;

-- =========================================
-- TRIGGER: Kurangi stok otomatis saat dibayar
-- =========================================
DELIMITER //
CREATE TRIGGER IF NOT EXISTS trg_kurangi_stok
AFTER UPDATE ON transaksi_servis
FOR EACH ROW
BEGIN
    IF NEW.status = 'dibayar' AND OLD.status != 'dibayar' THEN
        UPDATE sparepart s
        JOIN detail_servis_sparepart d ON d.sparepart_id = s.id
        SET s.stok = s.stok - d.jumlah
        WHERE d.transaksi_id = NEW.id;
    END IF;
END//
DELIMITER ;

-- =========================================
-- SEED DATA
-- =========================================

-- Users (password semua: admin##@!123)
INSERT INTO users (username, password, nama, role) VALUES
('admin', '$2y$10$Jww6q1hIlE2KXruqzDRUeuMwwBRrJZPJRdSDwjYRZqBodo3cQoh7e', 'Administrator', 'admin'),
('kasir1', '$2y$10$Jww6q1hIlE2KXruqzDRUeuMwwBRrJZPJRdSDwjYRZqBodo3cQoh7e', 'Budi Santoso', 'kasir'),
('mekanik1', '$2y$10$Jww6q1hIlE2KXruqzDRUeuMwwBRrJZPJRdSDwjYRZqBodo3cQoh7e', 'Dedi Mekanikal', 'mekanik'),
('mekanik2', '$2y$10$Jww6q1hIlE2KXruqzDRUeuMwwBRrJZPJRdSDwjYRZqBodo3cQoh7e', 'Agus Bengkel', 'mekanik');

-- Sparepart
INSERT INTO sparepart (kode_part, nama_part, stok, harga_beli, harga_jual) VALUES
('SP001', 'Oli Mesin 1L (Shell Helix)', 50, 45000, 65000),
('SP002', 'Filter Oli', 30, 25000, 40000),
('SP003', 'Busi NGK', 100, 15000, 25000),
('SP004', 'Kampas Rem Depan', 20, 80000, 120000),
('SP005', 'Kampas Rem Belakang', 20, 70000, 110000),
('SP006', 'Aki 45Ah', 10, 350000, 500000),
('SP007', 'V-Belt Motor', 40, 30000, 50000),
('SP008', 'Filter Udara', 35, 20000, 35000),
('SP009', 'Minyak Rem', 50, 18000, 30000),
('SP010', 'Bearing Roda', 25, 55000, 90000);

-- Jasa Servis
INSERT INTO jasa_servis (nama_jasa, biaya) VALUES
('Ganti Oli Mesin', 25000),
('Tune Up Ringan', 75000),
('Tune Up Berat', 150000),
('Servis Rem', 50000),
('Ganti Aki', 30000),
('Servis Karburator', 80000),
('Ganti Ban Depan', 40000),
('Ganti Ban Belakang', 50000),
('Spooring & Balancing', 100000),
('Cuci Motor', 15000);

-- Pelanggan
INSERT INTO pelanggan (nama_pelanggan, no_telepon, no_plat_kendaraan, merk_kendaraan) VALUES
('Ahmad Fauzi', '081234567890', 'B 1234 ABC', 'Honda Beat'),
('Siti Rahayu', '082345678901', 'D 5678 XYZ', 'Yamaha NMAX'),
('Budi Prakoso', '083456789012', 'F 9012 DEF', 'Honda Vario'),
('Dewi Lestari', '084567890123', 'Z 3456 GHI', 'Suzuki Nex'),
('Rizky Ananda', '085678901234', 'B 7890 JKL', 'Honda CBR');
