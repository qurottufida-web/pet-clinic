-- Migrasi v2 (OPSIONAL). Panel admin versi baru menjalankan perubahan ini otomatis
-- saat admin pertama kali login. Pakai file ini hanya bila database kamu tidak
-- mengizinkan ALTER dari aplikasi. phpMyAdmin > pilih database mochi_pet > Import.
-- Aman dijalankan sekali. Bila muncul "Duplicate column name", artinya sudah terpasang.
USE mochi_pet;

ALTER TABLE janji
  ADD COLUMN total             INT UNSIGNED NULL,
  ADD COLUMN diskon            INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN metode_bayar      VARCHAR(20)  NULL,
  ADD COLUMN dibayar_pada      DATETIME     NULL,
  ADD COLUMN pengingat_dikirim TINYINT(1)   NOT NULL DEFAULT 0,
  ADD COLUMN catatan_admin     VARCHAR(255) NULL,
  ADD INDEX idx_bayar (dibayar_pada);

CREATE TABLE IF NOT EXISTS janji_item (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  janji_id  INT          NOT NULL,
  nama_item VARCHAR(80)  NOT NULL,
  harga     INT UNSIGNED NOT NULL,
  qty       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (janji_id) REFERENCES janji(id) ON DELETE CASCADE,
  INDEX idx_janji (janji_id)
);
