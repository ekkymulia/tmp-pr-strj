-- Membuat Tabel Akun
CREATE TABLE akun (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    role ENUM('sysadmin', 'petugas_krs', 'mahasiswa') NOT NULL
);

-- Memasukkan Data Akun Dummy (Password untuk ketiganya adalah: password123)
INSERT INTO akun (username, password, nama, role) VALUES 
('admin', '$2y$10$8C3g35S9v8m7uR7e.m8GMeG8K8G6yX5w2h6G4M5V7m1E6g8O1g7bG', 'Sistem Admin', 'sysadmin'),
('petugas', '$2y$10$8C3g35S9v8m7uR7e.m8GMeG8K8G6yX5w2h6G4M5V7m1E6g8O1g7bG', 'Budi KRS', 'petugas_krs'),
('ekky', '$2y$10$8C3g35S9v8m7uR7e.m8GMeG8K8G6yX5w2h6G4M5V7m1E6g8O1g7bG', 'Ekky Mulia Lasardi', 'mahasiswa');

-- Membuat Tabel Mahasiswa
CREATE TABLE mahasiswa (
    nim VARCHAR(15) PRIMARY KEY,
    nama VARCHAR(100),
    ipk DECIMAL(3,2)
);

-- Memasukkan Data Mahasiswa Dummy
INSERT INTO mahasiswa (nim, nama, ipk) VALUES 
('J3C11001', 'Andi Pratama', 3.50),
('J3C11002', 'Budi Santoso', 3.25);

-- Membuat Tabel Mata Kuliah & KRS (Tambahan jika ingin melengkapi modul)
CREATE TABLE mata_kuliah (
    kode_mk VARCHAR(10) PRIMARY KEY,
    nama_mk VARCHAR(50),
    kapasitas_maks INT,
    terisi INT DEFAULT 0
);

CREATE TABLE krs (
    id_krs INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(15),
    kode_mk VARCHAR(10),
    waktu_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Trigger untuk menolak pendaftaran KRS jika kelas penuh
DELIMITER //
CREATE TRIGGER cek_kapasitas_krs
BEFORE INSERT ON krs
FOR EACH ROW
BEGIN
    DECLARE kapasitas INT;
    DECLARE sisa INT;
    SELECT kapasitas_maks, terisi INTO kapasitas, sisa FROM mata_kuliah WHERE kode_mk = NEW.kode_mk;
    IF sisa >= kapasitas THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Gagal: Kapasitas mata kuliah sudah penuh!';
    ELSE
        UPDATE mata_kuliah SET terisi = terisi + 1 WHERE kode_mk = NEW.kode_mk;
    END IF;
END;
//
DELIMITER ;