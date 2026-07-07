-- =========================================
-- KRON BENGKEL - Database Migration V2
-- Jalankan setelah kron_bengkel.sql sudah ada
-- =========================================
USE kron_bengkel;

-- -----------------------------------------
-- Tabel: pengaturan
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS pengaturan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(100) NOT NULL UNIQUE,
    `value` TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed pengaturan default
INSERT INTO pengaturan (`key`, `value`) VALUES
('nama_bengkel',    'KRON Bengkel'),
('alamat_bengkel',  'Jl. Raya Bengkel No. 1, Kota'),
('telp_bengkel',    '021-1234-5678'),
('jam_operasional', 'Senin - Sabtu, 08.00 - 17.00'),
('struk_header',    'Terima kasih telah mempercayakan kendaraan Anda kepada kami.'),
('struk_footer',    'Barang yang sudah dibeli tidak dapat ditukar/dikembalikan. Garansi servis 7 hari.'),
('pajak_persen',    '0'),
('komisi_persen',   '10'),
('stok_kritis',     '5'),
('logo_bengkel',    '')
ON DUPLICATE KEY UPDATE `key` = `key`;

-- -----------------------------------------
-- Tabel: kendaraan (Multi-kendaraan per pelanggan)
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS kendaraan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pelanggan_id INT UNSIGNED NOT NULL,
    no_plat VARCHAR(20) NOT NULL,
    merk_kendaraan VARCHAR(100),
    tipe_kendaraan VARCHAR(100),
    tahun_kendaraan YEAR,
    warna VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed: migrasi data kendaraan lama dari tabel pelanggan
INSERT INTO kendaraan (pelanggan_id, no_plat, merk_kendaraan)
SELECT id, no_plat_kendaraan, merk_kendaraan FROM pelanggan
WHERE no_plat_kendaraan IS NOT NULL AND no_plat_kendaraan != ''
ON DUPLICATE KEY UPDATE no_plat = no_plat;

-- -----------------------------------------
-- Tabel: supplier
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS supplier (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_supplier VARCHAR(30) NOT NULL UNIQUE,
    nama_supplier VARCHAR(100) NOT NULL,
    nama_pic VARCHAR(100),
    no_telepon VARCHAR(20),
    email VARCHAR(100),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO supplier (kode_supplier, nama_supplier, nama_pic, no_telepon) VALUES
('SUP001', 'PT. Indopart Mandiri', 'Bpk. Hendra', '021-8765-4321'),
('SUP002', 'CV. Sumber Oli Jaya', 'Ibu. Sari', '021-2345-6789');

-- -----------------------------------------
-- Tabel: pembelian_stok (Purchase Order)
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS pembelian_stok (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    no_po VARCHAR(30) NOT NULL UNIQUE,
    supplier_id INT UNSIGNED,
    user_id INT UNSIGNED NOT NULL,
    tgl_beli DATE NOT NULL,
    total_beli DECIMAL(14,2) NOT NULL DEFAULT 0,
    catatan TEXT,
    status ENUM('draft','selesai') NOT NULL DEFAULT 'selesai',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: detail_pembelian_stok
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS detail_pembelian_stok (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pembelian_id INT UNSIGNED NOT NULL,
    sparepart_id INT UNSIGNED NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0,
    subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (pembelian_id) REFERENCES pembelian_stok(id) ON DELETE CASCADE,
    FOREIGN KEY (sparepart_id) REFERENCES sparepart(id)
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: mutasi_stok (Kartu stok)
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS mutasi_stok (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sparepart_id INT UNSIGNED NOT NULL,
    tgl_mutasi DATE NOT NULL,
    jenis ENUM('masuk','keluar','penyesuaian') NOT NULL,
    jumlah INT NOT NULL DEFAULT 0,
    stok_sebelum INT NOT NULL DEFAULT 0,
    stok_sesudah INT NOT NULL DEFAULT 0,
    keterangan VARCHAR(255),
    referensi_id INT UNSIGNED,
    referensi_tipe VARCHAR(50),
    user_id INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sparepart_id) REFERENCES sparepart(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: kas_operasional
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS kas_operasional (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tgl_kas DATE NOT NULL,
    jenis ENUM('masuk','keluar') NOT NULL DEFAULT 'keluar',
    kategori VARCHAR(100),
    keterangan TEXT,
    nominal DECIMAL(12,2) NOT NULL DEFAULT 0,
    user_id INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: komisi_mekanik
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS komisi_mekanik (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT UNSIGNED NOT NULL UNIQUE,
    mekanik_id INT UNSIGNED NOT NULL,
    total_jasa DECIMAL(12,2) NOT NULL DEFAULT 0,
    persen_komisi DECIMAL(5,2) NOT NULL DEFAULT 10,
    nominal_komisi DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('pending','dibayar') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi_servis(id) ON DELETE CASCADE,
    FOREIGN KEY (mekanik_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: absensi
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS absensi (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    tgl_absensi DATE NOT NULL,
    jam_masuk TIME,
    jam_keluar TIME,
    status ENUM('hadir','izin','alpha','sakit') NOT NULL DEFAULT 'hadir',
    keterangan VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_absensi (user_id, tgl_absensi),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: activity_log (Audit Trail)
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED,
    user_nama VARCHAR(100),
    action VARCHAR(100) NOT NULL,
    target_tipe VARCHAR(100),
    target_id INT UNSIGNED,
    detail TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------
-- Tabel: booking (Reservasi Servis)
-- -----------------------------------------
CREATE TABLE IF NOT EXISTS booking (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_booking VARCHAR(20) NOT NULL UNIQUE,
    nama_pemesan VARCHAR(100) NOT NULL,
    no_telepon VARCHAR(20),
    no_plat VARCHAR(20),
    merk_kendaraan VARCHAR(100),
    keluhan TEXT,
    tgl_booking DATE NOT NULL,
    jam_booking TIME,
    status ENUM('pending','dikonfirmasi','dibatalkan','selesai') NOT NULL DEFAULT 'pending',
    catatan_admin VARCHAR(255),
    transaksi_id INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi_servis(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------
-- ALTER: transaksi_servis — tambah kolom baru
-- -----------------------------------------
ALTER TABLE transaksi_servis
    ADD COLUMN IF NOT EXISTS kendaraan_id INT UNSIGNED DEFAULT NULL AFTER pelanggan_id,
    ADD COLUMN IF NOT EXISTS metode_bayar ENUM('tunai','transfer','qris','debit','kredit') DEFAULT NULL AFTER kasir_id,
    ADD COLUMN IF NOT EXISTS diskon_nominal DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER total_bayar,
    ADD COLUMN IF NOT EXISTS pajak_nominal DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER diskon_nominal,
    ADD COLUMN IF NOT EXISTS uang_bayar DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER pajak_nominal;

-- -----------------------------------------
-- ALTER: sparepart — tambah lokasi_rak
-- -----------------------------------------
ALTER TABLE sparepart
    ADD COLUMN IF NOT EXISTS lokasi_rak VARCHAR(50) DEFAULT NULL AFTER harga_jual;

-- =========================================
-- TRIGGER V2: Tambah mutasi stok keluar saat dibayar
-- =========================================
DROP TRIGGER IF EXISTS trg_mutasi_stok_keluar;

DELIMITER //
CREATE TRIGGER trg_mutasi_stok_keluar
AFTER UPDATE ON transaksi_servis
FOR EACH ROW
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_part_id INT UNSIGNED;
    DECLARE v_jumlah INT;
    DECLARE v_stok_now INT;

    DECLARE cur CURSOR FOR
        SELECT sparepart_id, jumlah FROM detail_servis_sparepart WHERE transaksi_id = NEW.id;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

    IF NEW.status = 'dibayar' AND OLD.status != 'dibayar' THEN
        OPEN cur;
        read_loop: LOOP
            FETCH cur INTO v_part_id, v_jumlah;
            IF done THEN LEAVE read_loop; END IF;

            SELECT stok INTO v_stok_now FROM sparepart WHERE id = v_part_id;

            INSERT INTO mutasi_stok (sparepart_id, tgl_mutasi, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, referensi_id, referensi_tipe)
            VALUES (v_part_id, CURDATE(), 'keluar', v_jumlah, v_stok_now, v_stok_now - v_jumlah,
                    CONCAT('Keluar: Transaksi ', NEW.no_invoice), NEW.id, 'transaksi_servis');

            UPDATE sparepart SET stok = stok - v_jumlah WHERE id = v_part_id;
        END LOOP;
        CLOSE cur;
    END IF;
END//
DELIMITER ;
