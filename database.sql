-- Membuat Tabel Akun
CREATE TABLE akun (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    role ENUM('sysadmin', 'petugas_pmb', 'mahasiswa') NOT NULL
);

-- Memasukkan Data Akun Dummy (Password untuk ketiganya adalah: password123)
INSERT INTO akun (username, password, nama, role) VALUES 
('admin', '$2y$10$8C3g35S9v8m7uR7e.m8GMeG8K8G6yX5w2h6G4M5V7m1E6g8O1g7bG', 'Sistem Admin', 'sysadmin'),
('petugas', '$2y$10$8C3g35S9v8m7uR7e.m8GMeG8K8G6yX5w2h6G4M5V7m1E6g8O1g7bG', 'Budi PMB', 'petugas_pmb'),
('ekky', '$2y$10$8C3g35S9v8m7uR7e.m8GMeG8K8G6yX5w2h6G4M5V7m1E6g8O1g7bG', 'Ekky Mulia Lasardi', 'mahasiswa');

-- Membuat Tabel Mahasiswa
CREATE TABLE mahasiswa (
    nim VARCHAR(15) PRIMARY KEY,
    nama VARCHAR(100),
    ipk DECIMAL(3,2),
    akun_id INT UNIQUE,
    FOREIGN KEY (akun_id) REFERENCES akun(id) ON DELETE CASCADE
);

INSERT INTO mahasiswa (nim, nama, ipk, akun_id) VALUES 
('PMB3', 'Ekky Mulia Lasardi', 0.00, 3);

-- Membuat Tabel Fakultas & Pendaftaran Fakultas (PMB)
CREATE TABLE fakultas (
    kode_fakultas VARCHAR(10) PRIMARY KEY,
    nama_fakultas VARCHAR(50),
    kuota_maks INT,
    terisi INT DEFAULT 0
);

CREATE TABLE pendaftaran_fakultas (
    id_daftar INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(15),
    kode_fakultas VARCHAR(10),
    waktu_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Trigger untuk menolak pendaftaran Fakultas jika kuota penuh
DELIMITER //
CREATE TRIGGER cek_kuota_fakultas
BEFORE INSERT ON pendaftaran_fakultas
FOR EACH ROW
BEGIN
    DECLARE kapasitas INT;
    DECLARE sisa INT;
    SELECT kuota_maks, terisi INTO kapasitas, sisa FROM fakultas WHERE kode_fakultas = NEW.kode_fakultas;
    IF sisa >= kapasitas THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gagal: Kuota fakultas sudah penuh!';
    ELSE
        UPDATE fakultas SET terisi = terisi + 1 WHERE kode_fakultas = NEW.kode_fakultas;
    END IF;
END;
//
DELIMITER ;