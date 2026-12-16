-- ====================================================================
-- DATA CONTOH (dummy) Mochi Pet Clinic, supaya filter, agenda, dan dashboard langsung terisi.
-- Cara pakai: phpMyAdmin > pilih database mochi_pet > Import > pilih file ini.
-- Tanggalnya RELATIF terhadap hari ini (CURDATE), jadi "Jadwal hari ini" dan "Sedang dititipkan"
-- selalu terisi kapan pun file ini diimpor. Semua kode diawali DEMO- dan semua nomor telepon palsu.
-- Menghapus semua data contoh: impor hapus_dummy.sql. Aman diimpor ulang (data DEMO lama diganti).
-- ====================================================================
USE mochi_pet;

DELETE FROM janji WHERE kode LIKE 'DEMO-%';

INSERT INTO janji (kode, nama_pemilik, telepon, nama_hewan, jenis_hewan, usia_bulan, layanan_id, tanggal, jam, tanggal_ambil, catatan, status, dikirim_sheets) VALUES
-- Hari ini (mengisi "Agenda hari ini")
('DEMO-001', 'Siti Aminah',     '081200000001', 'Mochi',   'Kucing',  24, 1, CURDATE(), '09:00', NULL, 'Bulu rontok akhir-akhir ini.',      'dikonfirmasi', 1),
('DEMO-002', 'Budi Santoso',    '081200000002', 'Bruno',   'Anjing',  48, 2, CURDATE(), '10:00', NULL, 'Vaksin rabies tahunan.',           'dikonfirmasi', 1),
('DEMO-003', 'Dewi Lestari',    '081200000003', 'Kopi',    'Kucing',  12, 3, CURDATE(), '13:00', NULL, NULL,                               'baru',         0),
-- Perlu konfirmasi (status baru), jadwal mendatang
('DEMO-004', 'Rina Wijaya',     '081200000004', 'Luna',    'Kucing',  36, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00', NULL, 'Nafsu makan menurun.',      'baru', 0),
('DEMO-005', 'Agus Pratama',    '081200000005', 'Rocky',   'Anjing',  72, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00', NULL, NULL,                        'baru', 1),
('DEMO-006', 'Maya Sari',       '081200000006', 'Nori',    'Kelinci', 12, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00', NULL, 'Kuku terlalu panjang.',     'baru', 0),
('DEMO-007', 'Hendra Kusuma',   '081200000007', 'Simba',   'Kucing',  60, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '15:00', NULL, NULL,                        'baru', 0),
('DEMO-008', 'Putri Ayu',       '081200000008', 'Choco',   'Hamster', 12, 1, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '10:00', NULL, 'Kurang aktif.',             'baru', 1),
-- Sudah dikonfirmasi, mendatang
('DEMO-009', 'Fajar Nugroho',   '081200000009', 'Milo',    'Anjing',  24, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00', NULL, NULL,                        'dikonfirmasi', 1),
('DEMO-010', 'Lestari Dewanti', '081200000010', 'Pudding', 'Kucing',  48, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '13:00', NULL, 'Mandi anti kutu.',          'dikonfirmasi', 1),
('DEMO-011', 'Rudi Hartono',    '081200000011', 'Bella',   'Anjing',  36, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '11:00', NULL, NULL,                        'dikonfirmasi', 0),
-- Penitipan: sedang menginap (hari ini berada di antara tanggal titip dan tanggal ambil)
('DEMO-012', 'Anita Rahma',     '081200000012', 'Oreo',    'Kucing',  24, 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:00', DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Makan 2x sehari.',  'dikonfirmasi', 1),
('DEMO-013', 'Yoga Prasetyo',   '081200000013', 'Max',     'Anjing',  60, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:00', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Alergi ayam.',       'dikonfirmasi', 1),
-- Penitipan: dijemput hari ini
('DEMO-014', 'Nadia Putri',     '081200000014', 'Teddy',   'Kucing',  36, 4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '11:00', CURDATE(), NULL,                                       'dikonfirmasi', 1),
-- Selesai (riwayat)
('DEMO-015', 'Bambang Susilo',  '081200000015', 'Snowy',   'Kucing',  72, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '10:00', NULL, 'Kontrol rutin.',            'selesai', 1),
('DEMO-016', 'Citra Dewi',      '081200000016', 'Coco',    'Anjing',  24, 3, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '14:00', NULL, NULL,                        'selesai', 1),
('DEMO-017', 'Eko Wahyudi',     '081200000017', 'Kiki',    'Burung',  12, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '09:00', NULL, NULL,                        'selesai', 1),
('DEMO-018', 'Lina Marlina',    '081200000018', 'Bolt',    'Anjing',  84, 2, DATE_SUB(CURDATE(), INTERVAL 9 DAY), '15:00', NULL, NULL,                        'selesai', 0),
-- Dibatalkan
('DEMO-019', 'Taufik Hidayat',  '081200000019', 'Garfield','Kucing',  96, 3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '13:00', NULL, 'Pemilik berhalangan.',      'batal', 1),
('DEMO-020', 'Wulan Sari',      '081200000020', 'Peanut',  'Hamster', 12, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '16:00', NULL, 'Dijadwalkan ulang.',        'batal', 0);

UPDATE janji j SET biaya = (SELECT MIN(harga) FROM harga_layanan h WHERE h.layanan_id = j.layanan_id) WHERE status = 'selesai';
