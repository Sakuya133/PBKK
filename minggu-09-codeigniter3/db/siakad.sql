-- Latihan 2 soal 1: database siakad (idempoten)
CREATE DATABASE IF NOT EXISTS siakad CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siakad;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS krs_detail, krs, kelas, periode, matkul, mahasiswa, dosen, prodi, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  role ENUM('admin','dosen','mahasiswa') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE prodi (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(10) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_prodi_kode (kode)
) ENGINE=InnoDB;

CREATE TABLE dosen (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nidn VARCHAR(10) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  prodi_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_dosen_nidn (nidn), UNIQUE KEY uq_dosen_user (user_id),
  CONSTRAINT fk_dosen_prodi FOREIGN KEY (prodi_id) REFERENCES prodi (id),
  CONSTRAINT fk_dosen_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE mahasiswa (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nrp VARCHAR(10) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  prodi_id INT UNSIGNED NOT NULL,
  angkatan SMALLINT UNSIGNED NOT NULL,
  dosen_wali_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mahasiswa_nrp (nrp), UNIQUE KEY uq_mahasiswa_user (user_id),
  CONSTRAINT fk_mhs_prodi FOREIGN KEY (prodi_id) REFERENCES prodi (id),
  CONSTRAINT fk_mhs_wali FOREIGN KEY (dosen_wali_id) REFERENCES dosen (id) ON DELETE SET NULL,
  CONSTRAINT fk_mhs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE matkul (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(10) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  sks TINYINT UNSIGNED NOT NULL,
  semester TINYINT UNSIGNED NOT NULL,
  prodi_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_matkul_kode (kode),
  CONSTRAINT ck_matkul_sks CHECK (sks BETWEEN 1 AND 6),
  CONSTRAINT fk_matkul_prodi FOREIGN KEY (prodi_id) REFERENCES prodi (id)
) ENGINE=InnoDB;

CREATE TABLE periode (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(10) NOT NULL,
  nama VARCHAR(50) NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id), UNIQUE KEY uq_periode_kode (kode)
) ENGINE=InnoDB;

CREATE TABLE kelas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  matkul_id INT UNSIGNED NOT NULL,
  dosen_id INT UNSIGNED NOT NULL,
  periode_id INT UNSIGNED NOT NULL,
  nama VARCHAR(5) NOT NULL,
  hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  ruang VARCHAR(20) NOT NULL,
  kuota SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_kelas (matkul_id, periode_id, nama),
  CONSTRAINT ck_kelas_jam CHECK (jam_selesai > jam_mulai),
  CONSTRAINT fk_kelas_matkul FOREIGN KEY (matkul_id) REFERENCES matkul (id),
  CONSTRAINT fk_kelas_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id),
  CONSTRAINT fk_kelas_periode FOREIGN KEY (periode_id) REFERENCES periode (id)
) ENGINE=InnoDB;

CREATE TABLE krs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  mahasiswa_id INT UNSIGNED NOT NULL,
  periode_id INT UNSIGNED NOT NULL,
  status ENUM('draft','diajukan','disetujui','ditolak') NOT NULL DEFAULT 'draft',
  diajukan_at DATETIME NULL,
  diputuskan_at DATETIME NULL,
  catatan VARCHAR(250) NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_krs (mahasiswa_id, periode_id),
  CONSTRAINT fk_krs_mhs FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa (id) ON DELETE CASCADE,
  CONSTRAINT fk_krs_periode FOREIGN KEY (periode_id) REFERENCES periode (id)
) ENGINE=InnoDB;

CREATE TABLE krs_detail (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  krs_id INT UNSIGNED NOT NULL,
  kelas_id INT UNSIGNED NOT NULL,
  matkul_id INT UNSIGNED NOT NULL,
  nilai ENUM('A','AB','B','BC','C','D','E') NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_detail_kelas (krs_id, kelas_id),
  UNIQUE KEY uq_detail_matkul (krs_id, matkul_id),
  CONSTRAINT fk_detail_krs FOREIGN KEY (krs_id) REFERENCES krs (id) ON DELETE CASCADE,
  CONSTRAINT fk_detail_kelas FOREIGN KEY (kelas_id) REFERENCES kelas (id),
  CONSTRAINT fk_detail_matkul FOREIGN KEY (matkul_id) REFERENCES matkul (id)
) ENGINE=InnoDB;

-- ===== Seed =====
INSERT INTO users (id, username, password_hash, nama, role) VALUES
 (1,'admin','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Administrator Akademik','admin'),
 (2,'dosen1','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Dr. Ahmad Syafii, M.Kom.','dosen'),
 (3,'dosen2','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Prof. Ratna Dewi, Ph.D.','dosen'),
 (4,'dosen3','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Ir. Bambang Hartono, M.T.','dosen'),
 (5,'dosen4','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Dr. Citra Anindya, M.Sc.','dosen'),
 (6,'5025241001','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Aditya Pratama','mahasiswa'),
 (7,'5025241002','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Bella Safitri','mahasiswa'),
 (8,'5025241003','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Candra Wijaya','mahasiswa'),
 (9,'5025241218','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Ida Bagus Gde Dimas Sutha Maha','mahasiswa'),
 (10,'5025241004','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Dewi Anggraini','mahasiswa'),
 (11,'5025241005','$2y$10$TQbnY4q7NVa3r8wbykxN4uWl4OCCjdTM/6FxgkPg/imrtC59HaMUO','Eko Prasetyo','mahasiswa');

INSERT INTO prodi (id, kode, nama) VALUES (1,'TI','Teknik Informatika'),(2,'SI','Sistem Informasi');

INSERT INTO dosen (id, nidn, nama, prodi_id, user_id) VALUES
 (1,'0011018501','Dr. Ahmad Syafii, M.Kom.',1,2),
 (2,'0022029002','Prof. Ratna Dewi, Ph.D.',1,3),
 (3,'0033037503','Ir. Bambang Hartono, M.T.',1,4),
 (4,'0044048804','Dr. Citra Anindya, M.Sc.',2,5);

INSERT INTO mahasiswa (id, nrp, nama, prodi_id, angkatan, dosen_wali_id, user_id) VALUES
 (1,'5025241001','Aditya Pratama',1,2024,1,6),
 (2,'5025241002','Bella Safitri',1,2024,1,7),
 (3,'5025241003','Candra Wijaya',1,2024,2,8),
 (4,'5025241218','Ida Bagus Gde Dimas Sutha Maha',1,2024,1,9),
 (5,'5025241004','Dewi Anggraini',2,2024,2,10),
 (6,'5025241005','Eko Prasetyo',2,2024,2,11);

INSERT INTO matkul (id, kode, nama, sks, semester, prodi_id) VALUES
 (1,'IF1101','Pemrograman Dasar',3,1,1),
 (2,'IF1102','Matematika Diskrit',3,1,1),
 (3,'IF1103','Logika Informatika',2,1,1),
 (4,'IF1201','Struktur Data',4,2,1),
 (5,'IF1202','Basis Data',3,2,1),
 (6,'IF1203','Organisasi Komputer',3,2,1),
 (7,'IF1204','Aljabar Linear',3,2,1),
 (8,'IF1205','Pemrograman Web',3,2,1),
 (9,'IF1206','Jaringan Komputer',3,2,1),
 (10,'IF1207','Statistika',2,2,1),
 (11,'IF1208','Kriptografi Dasar',3,2,1),
 (12,'SI1201','Analisis Sistem Informasi',3,2,2);

INSERT INTO periode (id, kode, nama, aktif) VALUES
 (1,'20251','2025/2026 Ganjil',0),
 (2,'20252','2025/2026 Genap',1);

-- Periode 1 (lalu): kelas IF1101-IF1103
INSERT INTO kelas (id, matkul_id, dosen_id, periode_id, nama, hari, jam_mulai, jam_selesai, ruang, kuota) VALUES
 (1,1,1,1,'A','Senin','07:30','10:00','R.201',40),
 (2,2,2,1,'A','Selasa','07:30','10:00','R.202',40),
 (3,3,3,1,'A','Rabu','07:30','09:10','R.203',40);
-- Periode 2 (aktif)
INSERT INTO kelas (id, matkul_id, dosen_id, periode_id, nama, hari, jam_mulai, jam_selesai, ruang, kuota) VALUES
 (4,4,1,2,'A','Senin','07:30','10:00','R.301',40),
 (5,5,2,2,'A','Senin','09:00','11:30','R.302',40),
 (6,6,3,2,'A','Selasa','07:30','10:00','R.303',40),
 (7,7,4,2,'A','Selasa','10:30','13:00','R.304',40),
 (8,8,1,2,'A','Rabu','07:30','10:00','Lab Web',40),
 (9,9,2,2,'A','Rabu','10:30','13:00','Lab Jaringan',40),
 (10,10,3,2,'A','Kamis','07:30','09:10','R.305',40),
 (11,11,4,2,'A','Kamis','13:00','15:30','R.306',2),
 (12,12,1,2,'A','Jumat','07:30','10:00','R.307',40),
 (13,4,2,2,'B','Jumat','13:00','16:00','R.308',40);

-- KRS periode 1 (disetujui, bernilai)
INSERT INTO krs (id, mahasiswa_id, periode_id, status, diajukan_at, diputuskan_at) VALUES
 (1,1,1,'disetujui','2025-08-20 09:00:00','2025-08-21 10:00:00'),
 (2,2,1,'disetujui','2025-08-20 09:10:00','2025-08-21 10:00:00'),
 (3,3,1,'disetujui','2025-08-20 09:20:00','2025-08-21 10:00:00'),
 (4,4,1,'disetujui','2025-08-20 09:30:00','2025-08-21 10:00:00'),
 (5,5,1,'disetujui','2025-08-20 09:40:00','2025-08-21 10:00:00'),
 (6,6,1,'disetujui','2025-08-20 09:50:00','2025-08-21 10:00:00');
INSERT INTO krs_detail (krs_id, kelas_id, matkul_id, nilai) VALUES
 (1,1,1,'A'),(1,2,2,'AB'),(1,3,3,'A'),
 (2,1,1,'B'),(2,2,2,'BC'),(2,3,3,'B'),
 (3,1,1,'A'),(3,2,2,'A'),(3,3,3,'AB'),
 (4,1,1,'A'),(4,2,2,'AB'),(4,3,3,'A'),
 (5,1,1,'C'),(5,2,2,'C'),(5,3,3,'BC'),
 (6,1,1,'AB'),(6,2,2,'B'),(6,3,3,'B');

-- KRS periode 2
-- Aditya: diajukan, menunggu persetujuan dosen wali (dosen1)
-- Bella : draft 18 SKS (IPS lalu 2,81 sehingga batas 20 SKS)
-- Candra: disetujui (peserta kelas Pemrograman Web)
INSERT INTO krs (id, mahasiswa_id, periode_id, status, diajukan_at, diputuskan_at) VALUES
 (7,1,2,'diajukan','2026-01-12 08:00:00',NULL),
 (8,2,2,'draft',NULL,NULL),
 (9,3,2,'disetujui','2026-01-12 08:30:00','2026-01-13 09:00:00');
INSERT INTO krs_detail (krs_id, kelas_id, matkul_id) VALUES
 (7,6,6),(7,7,7),(7,8,8),
 (8,4,4),(8,6,6),(8,7,7),(8,8,8),(8,9,9),(8,10,10),
 (9,4,4),(9,8,8),(9,9,9);

-- Dewi dan Eko sudah mengisi kelas Kriptografi Dasar (kuota 2) sehingga kelas penuh
INSERT INTO krs (id, mahasiswa_id, periode_id, status, diajukan_at) VALUES
 (10,5,2,'diajukan','2026-01-12 09:00:00'),
 (11,6,2,'diajukan','2026-01-12 09:10:00');
INSERT INTO krs_detail (krs_id, kelas_id, matkul_id) VALUES (10,11,11),(11,11,11);
