CREATE DATABASE IF NOT EXISTS db_bk CHARACTER SET utf8mb4;
USE db_bk;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS konseling, catatan, jenis, users, siswa, kelas, guru;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE guru (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nip VARCHAR(25) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  jabatan ENUM('Guru BK','Wali Kelas','Guru Mapel') NOT NULL
);
CREATE TABLE kelas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kelas VARCHAR(30) NOT NULL UNIQUE,
  id_wali INT NULL,
  FOREIGN KEY (id_wali) REFERENCES guru(id) ON DELETE SET NULL
);
CREATE TABLE siswa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nis VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  id_kelas INT NOT NULL,
  jenis_kelamin ENUM('L','P') NOT NULL,
  nama_ortu VARCHAR(100) NULL,
  poin INT NOT NULL DEFAULT 100,
  FOREIGN KEY (id_kelas) REFERENCES kelas(id)
);
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('superadmin','guru_bk','wali_kelas','siswa') NOT NULL,
  id_siswa INT NULL,
  id_guru INT NULL,
  FOREIGN KEY (id_siswa) REFERENCES siswa(id) ON DELETE CASCADE,
  FOREIGN KEY (id_guru) REFERENCES guru(id) ON DELETE SET NULL
);
CREATE TABLE jenis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  kategori ENUM('Pelanggaran','Prestasi') NOT NULL,
  poin INT NOT NULL
);
CREATE TABLE catatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_siswa INT NOT NULL,
  id_jenis INT NOT NULL,
  tanggal DATE NOT NULL,
  keterangan VARCHAR(255) NULL,
  poin INT NOT NULL,            -- negatif = pelanggaran, positif = prestasi
  id_pencatat INT NULL,
  FOREIGN KEY (id_siswa) REFERENCES siswa(id) ON DELETE CASCADE,
  FOREIGN KEY (id_jenis) REFERENCES jenis(id),
  FOREIGN KEY (id_pencatat) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE konseling (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_siswa INT NOT NULL,
  tanggal DATE NOT NULL,
  topik VARCHAR(255) NOT NULL,
  status ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  catatan_bk VARCHAR(255) NULL,
  FOREIGN KEY (id_siswa) REFERENCES siswa(id) ON DELETE CASCADE
);

INSERT INTO guru (nip,nama,jabatan) VALUES
('198001012005011001','Bu Ratna Sari, S.Pd','Guru BK'),
('198505052010012002','Pak Budi Hartono, S.Kom','Wali Kelas');
INSERT INTO kelas (nama_kelas,id_wali) VALUES ('XI PPLG 1',2),('XI PPLG 2',NULL);
INSERT INTO siswa (nis,nama,id_kelas,jenis_kelamin,nama_ortu) VALUES
('2425001','Ahmad Fauzi',1,'L','Bapak Hasan'),
('2425002','Siti Nurhaliza',1,'P','Ibu Aminah'),
('2425003','Rizky Pratama',2,'L','Bapak Joko');
INSERT INTO jenis (nama,kategori,poin) VALUES
('Terlambat masuk sekolah','Pelanggaran',5),
('Tidak memakai atribut lengkap','Pelanggaran',5),
('Membolos','Pelanggaran',20),
('Berkelahi','Pelanggaran',40),
('Juara lomba tingkat kota','Prestasi',15),
('Aktif organisasi/OSIS','Prestasi',10);
-- Akun admin awal (admin / admin123) dibuat otomatis oleh config/app.php saat pertama kali dibuka.
