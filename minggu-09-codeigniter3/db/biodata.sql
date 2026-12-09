-- Latihan 1: database biodata (idempoten)
CREATE DATABASE IF NOT EXISTS biodata CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE biodata;
SET NAMES utf8mb4;

DROP TABLE IF EXISTS mahasiswa;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  role          ENUM('admin','operator') NOT NULL DEFAULT 'operator',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE mahasiswa (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nrp        VARCHAR(10)  NOT NULL,
  nama       VARCHAR(100) NOT NULL,
  prodi      VARCHAR(60)  NOT NULL,
  angkatan   SMALLINT UNSIGNED NOT NULL,
  email      VARCHAR(100) NOT NULL,
  no_hp      VARCHAR(20)  NULL,
  alamat     VARCHAR(250) NULL,
  foto       VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mahasiswa_nrp (nrp)
) ENGINE=InnoDB;

-- Akun uji (password hanya untuk pengembangan, lihat README)
INSERT INTO users (username, password_hash, nama, role) VALUES
 ('admin',    '$2y$10$vMlrl.wFKlk6BLCxzWl03.oOkbN06SocQopDyAb0Dq9a5GTK/jGTK', 'Administrator', 'admin'),
 ('operator', '$2y$10$W.Q4tsSUPjHROkTvdibn0efnq4s.vr3AmbbTEk0bqgcqAGCL5.khu',    'Operator Data', 'operator');

INSERT INTO mahasiswa (nrp, nama, prodi, angkatan, email, no_hp, alamat) VALUES
('5025241218','Ida Bagus Gde Dimas Sutha Maha','Teknik Informatika',2024,'ida1@student.its.ac.id','08123400000','Jl. Keputih Tegal No. 3, Surabaya'),
('5025241001','Aditya Pratama','Teknik Informatika',2024,'aditya2@student.its.ac.id','08133401317','Jl. Gebang Lor No. 8, Surabaya'),
('5025241002','Bella Safitri','Sistem Informasi',2024,'bella3@student.its.ac.id','08143402634','Jl. Mulyorejo No. 4, Surabaya'),
('5025241003','Candra Wijaya','Teknik Komputer',2024,'candra4@student.its.ac.id','08153403951','Jl. Keputih Tegal No. 6, Surabaya'),
('5025241004','Dewi Anggraini','Teknik Informatika',2024,'dewi5@student.its.ac.id','08163405268','Jl. Gebang Lor No. 11, Surabaya'),
('5025241005','Eko Prasetyo','Teknik Elektro',2024,'eko6@student.its.ac.id','08173406585','Jl. Mulyorejo No. 7, Surabaya'),
('5025241006','Farah Nabila','Sistem Informasi',2024,'farah7@student.its.ac.id','08183407902','Jl. Keputih Tegal No. 9, Surabaya'),
('5025241007','Galih Permana','Teknik Informatika',2024,'galih8@student.its.ac.id','08123409219','Jl. Gebang Lor No. 14, Surabaya'),
('5025241008','Hana Kusuma','Teknik Komputer',2024,'hana9@student.its.ac.id','08133410536','Jl. Mulyorejo No. 10, Surabaya'),
('5025241009','Irfan Maulana','Teknik Informatika',2024,'irfan10@student.its.ac.id','08143411853','Jl. Keputih Tegal No. 12, Surabaya'),
('5025241010','Jihan Puspita','Sistem Informasi',2024,'jihan11@student.its.ac.id','08153413170','Jl. Gebang Lor No. 17, Surabaya'),
('5025231011','Kevin Sanjaya','Teknik Informatika',2023,'kevin12@student.its.ac.id','08163414487','Jl. Mulyorejo No. 13, Surabaya'),
('5025231012','Laila Rahmawati','Teknik Elektro',2023,'laila13@student.its.ac.id','08173415804','Jl. Keputih Tegal No. 15, Surabaya'),
('5025231013','Made Surya Adi','Teknik Informatika',2023,'made14@student.its.ac.id','08183417121','Jl. Gebang Lor No. 20, Surabaya'),
('5025231014','Nadia Permatasari','Sistem Informasi',2023,'nadia15@student.its.ac.id','08123418438','Jl. Mulyorejo No. 16, Surabaya'),
('5025231015','Oka Mahendra','Teknik Komputer',2023,'oka16@student.its.ac.id','08133419755','Jl. Keputih Tegal No. 18, Surabaya'),
('5025231016','Putri Ayu Lestari','Teknik Informatika',2023,'putri17@student.its.ac.id','08143421072','Jl. Gebang Lor No. 23, Surabaya'),
('5025231017','Raka Firmansyah','Teknik Elektro',2023,'raka18@student.its.ac.id','08153422389','Jl. Mulyorejo No. 19, Surabaya'),
('5025231018','Sinta Maharani','Sistem Informasi',2023,'sinta19@student.its.ac.id','08163423706','Jl. Keputih Tegal No. 21, Surabaya'),
('5025231019','Tegar Nugroho','Teknik Informatika',2023,'tegar20@student.its.ac.id','08173425023','Jl. Gebang Lor No. 26, Surabaya'),
('5025221020','Umar Hidayat','Teknik Komputer',2022,'umar21@student.its.ac.id','08183426340','Jl. Mulyorejo No. 22, Surabaya'),
('5025221021','Vina Oktaviani','Teknik Informatika',2022,'vina22@student.its.ac.id','08123427657','Jl. Keputih Tegal No. 24, Surabaya'),
('5025221022','Wayan Dharma','Sistem Informasi',2022,'wayan23@student.its.ac.id','08133428974','Jl. Gebang Lor No. 29, Surabaya'),
('5025221023','Yoga Saputra','Teknik Informatika',2022,'yoga24@student.its.ac.id','08143430291','Jl. Mulyorejo No. 25, Surabaya');
