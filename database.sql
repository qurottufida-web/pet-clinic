-- Database Mochi Pet Clinic. Cara pakai: phpMyAdmin > Import > pilih file ini.
CREATE DATABASE IF NOT EXISTS mochi_pet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mochi_pet;

-- Akun pengelola
CREATE TABLE IF NOT EXISTS admin (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,        -- yang disimpan HASH, bukan password asli
  nama          VARCHAR(100) NOT NULL
);

-- Jenis layanan klinik
CREATE TABLE IF NOT EXISTS layanan (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(50)  NOT NULL,
  deskripsi   VARCHAR(200) NOT NULL,
  ikon        VARCHAR(20)  NOT NULL,           -- id ikon di includes/ikon.php
  warna       VARCHAR(10)  NOT NULL,           -- class warna di CSS
  perlu_ambil TINYINT(1)   NOT NULL DEFAULT 0  -- 1 = butuh tanggal dikembalikan (Penitipan)
);

-- Daftar harga per layanan (satu layanan punya banyak harga)
CREATE TABLE IF NOT EXISTS harga_layanan (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  layanan_id INT         NOT NULL,
  nama_item  VARCHAR(80) NOT NULL,
  harga      INT         NOT NULL,
  FOREIGN KEY (layanan_id) REFERENCES layanan(id) ON DELETE CASCADE
);

-- Janji temu dari pemilik hewan
CREATE TABLE IF NOT EXISTS janji (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  kode           VARCHAR(20)  NOT NULL UNIQUE,
  nama_pemilik   VARCHAR(100) NOT NULL,
  telepon        VARCHAR(15)  NOT NULL,
  nama_hewan     VARCHAR(60)  NOT NULL,
  jenis_hewan    VARCHAR(20)  NOT NULL,
  usia_hewan     TINYINT UNSIGNED NOT NULL,
  layanan_id     INT          NOT NULL,
  tanggal        DATE         NOT NULL,
  jam            VARCHAR(5)   NOT NULL,
  tanggal_ambil  DATE         NULL,
  catatan        VARCHAR(200) NULL,
  status         ENUM('baru','dikonfirmasi','selesai','batal') NOT NULL DEFAULT 'baru',
  dikirim_sheets TINYINT(1)   NOT NULL DEFAULT 0,
  dibuat_pada    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Kolom pembayaran dan pengingat (dipakai panel admin untuk omset dan notifikasi)
  total             INT UNSIGNED NULL,                  -- total yang dibayar (setelah diskon)
  diskon            INT UNSIGNED NOT NULL DEFAULT 0,
  metode_bayar      VARCHAR(20)  NULL,
  dibayar_pada      DATETIME     NULL,
  pengingat_dikirim TINYINT(1)   NOT NULL DEFAULT 0,    -- 1 = pengingat H-1 sudah dikirim
  catatan_admin     VARCHAR(255) NULL,
  FOREIGN KEY (layanan_id) REFERENCES layanan(id),
  INDEX idx_tanggal_jam (tanggal, jam),
  INDEX idx_status (status),
  INDEX idx_bayar (dibayar_pada)
);

-- Rincian tagihan per janji (salinan nama dan harga saat dibayar, jadi aman bila harga layanan berubah)
CREATE TABLE IF NOT EXISTS janji_item (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  janji_id  INT          NOT NULL,
  nama_item VARCHAR(80)  NOT NULL,
  harga     INT UNSIGNED NOT NULL,
  qty       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (janji_id) REFERENCES janji(id) ON DELETE CASCADE,
  INDEX idx_janji (janji_id)
);

-- Data awal. Login admin: username "admin", password "admin123" (SEGERA GANTI, lihat README)
INSERT INTO admin (username, password_hash, nama) VALUES
('admin', '$2b$12$ci5FqVVA51JzfeVdlfvNT.98SmhK0URgG5t1WQW2g3vFhPI1Qvudi', 'Admin Klinik');

INSERT INTO layanan (id, nama, deskripsi, ikon, warna, perlu_ambil) VALUES
(1, 'Periksa kesehatan', 'Pemeriksaan rutin dan konsultasi dokter hewan.', 'i-steto', 'rose', 0),
(2, 'Vaksinasi', 'Vaksin lengkap agar hewanmu terlindungi.', 'i-vaksin', 'lilac', 0),
(3, 'Grooming', 'Mandi, potong bulu, dan perawatan kuku.', 'i-gunting', 'aqua', 0),
(4, 'Penitipan', 'Tempat menginap yang nyaman saat kamu bepergian.', 'i-rumah', 'peach', 1);

INSERT INTO harga_layanan (layanan_id, nama_item, harga) VALUES
(1, 'Konsultasi dokter', 75000), (1, 'Pemeriksaan lengkap', 150000), (1, 'Cek darah', 220000),
(2, 'Vaksin kucing F3', 180000), (2, 'Vaksin anjing DHPPi', 200000), (2, 'Vaksin rabies', 120000),
(3, 'Mandi anti kutu', 60000), (3, 'Mandi + potong bulu', 110000), (3, 'Grooming lengkap', 160000),
(4, 'Kucing per hari', 50000), (4, 'Anjing per hari', 80000), (4, 'Paket 7 hari (kucing)', 300000);
