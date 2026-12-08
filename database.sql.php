CREATE DATABASE IF NOT EXISTS db_pbo_lab11 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_pbo_lab11;

CREATE TABLE IF NOT EXISTS mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jurusan VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO mahasiswa (nim, nama, jurusan) VALUES
('2424001', 'Andi Wijaya', 'Teknik Informatika'),
('2424002', 'Siti Aminah', 'Sistem Informasi'),
('2424003', 'Budi Santoso', 'Teknik Informatika');