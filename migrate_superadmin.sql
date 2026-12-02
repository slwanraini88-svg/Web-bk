-- Jalankan HANYA jika database lama sudah terlanjur di-import (data lama tetap aman)
USE db_bk;
ALTER TABLE users
  MODIFY role ENUM('superadmin','admin','wali','siswa') NOT NULL,
  ADD COLUMN status ENUM('aktif','menunggu','nonaktif') NOT NULL DEFAULT 'aktif';
INSERT INTO users (nama, username, password, role) VALUES ('Super Admin','superadmin','$2b$12$wcwIiiHnwuCcNn9VxLa6HermvpVnxA.mxXJPinvkTCMfWyZaBExfa','superadmin');
