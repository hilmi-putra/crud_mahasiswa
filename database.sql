CREATE DATABASE IF NOT EXISTS crud_mahasiswa;
USE crud_mahasiswa;

CREATE TABLE IF NOT EXISTS mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jurusan VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO mahasiswa (nim, nama, jurusan, email) VALUES
('2026001', 'Ahmad Fauzi', 'Teknik Informatika', 'ahmad@gmail.com'),
('2026002', 'Siti Aminah', 'Sistem Informasi', 'siti@gmail.com'),
('2026003', 'Budi Santoso', 'Manajemen Informatika', 'budi@gmail.com'),
('2026004', 'Dewi Lestari', 'Teknik Informatika', 'dewi@gmail.com');
