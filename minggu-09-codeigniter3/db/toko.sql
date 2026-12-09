-- Latihan 2 soal 2: database toko "Kios Komponen" (idempoten)
CREATE DATABASE IF NOT EXISTS toko CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE toko;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS pesanan_item, pesanan, produk, kategori, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','pelanggan') NOT NULL DEFAULT 'pelanggan',
  telp VARCHAR(20) NULL,
  alamat VARCHAR(250) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(60) NOT NULL,
  slug VARCHAR(80) NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_kategori_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE produk (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kategori_id INT UNSIGNED NOT NULL,
  nama VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL,
  deskripsi TEXT NULL,
  spesifikasi TEXT NULL,
  harga INT UNSIGNED NOT NULL,
  stok INT UNSIGNED NOT NULL DEFAULT 0,
  gambar VARCHAR(120) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_produk_slug (slug),
  CONSTRAINT fk_produk_kategori FOREIGN KEY (kategori_id) REFERENCES kategori (id)
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode VARCHAR(30) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('Menunggu Pembayaran','Diproses','Dikirim','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Pembayaran',
  nama_penerima VARCHAR(100) NOT NULL,
  telp VARCHAR(20) NOT NULL,
  alamat VARCHAR(250) NOT NULL,
  kurir VARCHAR(40) NOT NULL,
  ongkir INT UNSIGNED NOT NULL,
  metode_bayar ENUM('transfer','cod') NOT NULL,
  subtotal INT UNSIGNED NOT NULL,
  total INT UNSIGNED NOT NULL,
  resi VARCHAR(50) NULL,
  bukti_bayar VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_pesanan_kode (kode), KEY idx_pesanan_user (user_id), KEY idx_pesanan_created (created_at),
  CONSTRAINT fk_pesanan_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB;

-- Harga dan nama produk disalin (snapshot) saat checkout, tidak diambil ulang dari tabel produk
CREATE TABLE pesanan_item (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id INT UNSIGNED NOT NULL,
  produk_id INT UNSIGNED NOT NULL,
  nama_produk VARCHAR(120) NOT NULL,
  harga INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL,
  subtotal INT UNSIGNED NOT NULL,
  PRIMARY KEY (id), KEY idx_item_pesanan (pesanan_id),
  CONSTRAINT fk_item_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan (id) ON DELETE CASCADE,
  CONSTRAINT fk_item_produk FOREIGN KEY (produk_id) REFERENCES produk (id)
) ENGINE=InnoDB;

INSERT INTO users (id, nama, email, password_hash, role, telp, alamat) VALUES
 (1,'Admin Kios','admin@kios.test','$2y$10$vMlrl.wFKlk6BLCxzWl03.oOkbN06SocQopDyAb0Dq9a5GTK/jGTK','admin',NULL,NULL),
 (2,'Rina Kusuma','rina@kios.test','$2y$10$vjWn/MxleHtg6BhUL2b6ou4di3N8eKRRawBZGy/hmqhVhZeMGP6aC','pelanggan','081234500001','Jl. Dharmawangsa No. 8, Surabaya'),
 (3,'Agus Setiawan','agus@kios.test','$2y$10$vjWn/MxleHtg6BhUL2b6ou4di3N8eKRRawBZGy/hmqhVhZeMGP6aC','pelanggan','081234500002','Jl. Kaliurang Km 5, Sleman');

INSERT INTO kategori (id, nama, slug) VALUES
(1,'Mikrokontroler','mikrokontroler'),
(2,'Sensor','sensor'),
(3,'Modul','modul'),
(4,'Kabel & Konektor','kabel-konektor'),
(5,'Tools','tools');

INSERT INTO produk (id, kategori_id, nama, slug, deskripsi, spesifikasi, harga, stok, gambar, aktif, created_at) VALUES
(1,1,'ESP32 DevKit V1','esp32-devkit-v1','Board pengembangan dengan Wi-Fi dan Bluetooth untuk proyek IoT.','Chip: ESP32-WROOM-32
CPU: Dual-core 240 MHz
Wi-Fi: 802.11 b/g/n
Bluetooth: BLE 4.2
GPIO: 30 pin
Tegangan: 3,3 V',85000,40,'esp32-devkit-v1.png',1,'2026-07-01 10:00:00'),
(2,1,'Arduino Uno R3 Compatible','arduino-uno-r3','Board kompatibel Arduino Uno R3 untuk belajar elektronika dan pemrograman.','Chip: ATmega328P
Clock: 16 MHz
Flash: 32 KB
Pin digital: 14
Pin analog: 6
USB: Tipe B',95000,35,'arduino-uno-r3.png',1,'2026-08-02 10:00:00'),
(3,1,'Arduino Nano V3','arduino-nano-v3','Board kecil berbasis ATmega328P yang pas untuk breadboard.','Chip: ATmega328P
Clock: 16 MHz
Flash: 32 KB
USB: Mini-B
Dimensi: 45 x 18 mm',65000,28,'arduino-nano-v3.png',1,'2026-09-03 10:00:00'),
(4,1,'Raspberry Pi Pico W','raspberry-pi-pico-w','Mikrokontroler RP2040 dengan Wi-Fi. Stok terbatas.','Chip: RP2040
CPU: Dual Cortex-M0+ 133 MHz
RAM: 264 KB
Wi-Fi: 802.11n
GPIO: 26 pin',95000,2,'raspberry-pi-pico-w.png',1,'2026-010-04 10:00:00'),
(5,1,'STM32 Blue Pill','stm32-blue-pill','Board ARM Cortex-M3 murah untuk proyek yang membutuhkan performa lebih.','Chip: STM32F103C8T6
CPU: ARM Cortex-M3 72 MHz
Flash: 64 KB
RAM: 20 KB
GPIO: 37 pin',70000,22,'stm32-blue-pill.png',1,'2026-011-05 10:00:00'),
(6,1,'NodeMCU ESP8266 V3','nodemcu-esp8266','Board Wi-Fi populer dengan konverter USB-serial bawaan.','Chip: ESP8266 (ESP-12E)
Clock: 80 MHz
Flash: 4 MB
Wi-Fi: 802.11 b/g/n
Tegangan: 3,3 V',60000,45,'nodemcu-esp8266.png',1,'2026-07-06 10:00:00'),
(7,2,'Sensor Suhu dan Kelembapan DHT22','dht22','Sensor digital dengan akurasi lebih baik dari DHT11.','Suhu: -40 sampai 80 C
Kelembapan: 0 sampai 100 persen
Akurasi suhu: 0,5 C
Tegangan: 3,3 sampai 5 V
Antarmuka: 1-Wire',55000,50,'dht22.png',1,'2026-08-07 10:00:00'),
(8,2,'Sensor Ultrasonik HC-SR04','hc-sr04','Pengukur jarak dengan gelombang ultrasonik.','Jangkauan: 2 sampai 400 cm
Resolusi: 0,3 cm
Tegangan: 5 V
Sudut: 15 derajat',18000,80,'hc-sr04.png',1,'2026-09-08 10:00:00'),
(9,2,'MPU6050 Akselerometer dan Giroskop','mpu6050','Sensor gerak 6 sumbu dengan antarmuka I2C.','Sumbu: 3 akselerometer + 3 giroskop
Tegangan: 3,3 sampai 5 V
Antarmuka: I2C
Resolusi ADC: 16 bit',35000,30,'mpu6050.png',1,'2026-010-09 10:00:00'),
(10,2,'Sensor Tekanan BMP280','bmp280','Sensor tekanan udara dan suhu presisi tinggi.','Tekanan: 300 sampai 1100 hPa
Suhu: -40 sampai 85 C
Antarmuka: I2C dan SPI
Tegangan: 1,8 sampai 3,6 V',32000,26,'bmp280.png',1,'2026-011-10 10:00:00'),
(11,2,'Sensor Gerak PIR HC-SR501','pir-hc-sr501','Pendeteksi gerakan inframerah pasif.','Jangkauan: hingga 7 m
Sudut: 120 derajat
Tegangan: 5 sampai 20 V
Waktu tunda: dapat diatur',20000,60,'pir-hc-sr501.png',1,'2026-07-11 10:00:00'),
(12,3,'Modul Relay 4 Channel 5V','relay-4ch','Empat relay dengan optocoupler untuk mengendalikan beban AC atau DC.','Channel: 4
Tegangan koil: 5 V
Beban maksimum: 10 A 250 VAC
Isolasi: optocoupler',45000,33,'relay-4ch.png',1,'2026-08-12 10:00:00'),
(13,3,'Modul OLED 0.96 inci I2C','oled-096','Layar OLED monokrom 128x64 dengan antarmuka I2C.','Ukuran: 0,96 inci
Resolusi: 128 x 64
Driver: SSD1306
Antarmuka: I2C
Tegangan: 3,3 sampai 5 V',48000,38,'oled-096.png',1,'2026-09-13 10:00:00'),
(14,3,'Modul LoRa SX1278 433 MHz','lora-sx1278','Modul komunikasi jarak jauh berdaya rendah.','Frekuensi: 433 MHz
Daya keluaran: hingga 20 dBm
Jangkauan: sampai beberapa km (ruang terbuka)
Antarmuka: SPI',110000,15,'lora-sx1278.png',1,'2026-010-14 10:00:00'),
(15,3,'Modul Step Down LM2596','step-down-lm2596','Penurun tegangan DC-DC yang dapat diatur.','Input: 4 sampai 35 V
Output: 1,25 sampai 30 V
Arus maksimum: 3 A
Efisiensi: hingga 92 persen',22000,55,'step-down-lm2596.png',1,'2026-011-15 10:00:00'),
(16,3,'Modul Charger Baterai TP4056','tp4056','Pengisi baterai Li-ion 1 sel dengan proteksi.','Input: 5 V (USB)
Arus pengisian: 1 A
Proteksi: over-discharge dan short circuit
Konektor: Micro USB',8000,100,'tp4056.png',1,'2026-07-16 10:00:00'),
(17,4,'Kabel Jumper Male-Male 40 pcs','jumper-mm-40','Kabel jumper warna-warni untuk breadboard.','Isi: 40 kabel
Panjang: 20 cm
Konektor: Male-Male
Warna: campuran',15000,120,'jumper-mm-40.png',1,'2026-08-17 10:00:00'),
(18,4,'Breadboard 830 Titik','breadboard-830','Breadboard ukuran penuh dengan dua rel daya.','Titik: 830
Ukuran: 165 x 55 mm
Bahan: ABS dengan perekat
Rel daya: 2 pasang',38000,42,'breadboard-830.png',1,'2026-09-18 10:00:00'),
(19,4,'Kabel USB Micro 1 meter','kabel-micro-usb','Kabel data dan pengisi daya untuk board dengan port Micro USB.','Panjang: 1 m
Konektor: USB-A ke Micro USB
Fungsi: data dan daya',14000,90,'kabel-micro-usb.png',1,'2026-010-19 10:00:00'),
(20,5,'Solder Listrik 60W','solder-60w','Solder dengan pengatur suhu untuk perakitan komponen.','Daya: 60 W
Suhu: 200 sampai 450 C
Tegangan: 220 V
Mata solder: tipe runcing',110000,18,'solder-60w.png',1,'2026-011-20 10:00:00'),
(21,5,'Multimeter Digital','multimeter-digital','Multimeter dasar untuk mengukur tegangan, arus, dan hambatan.','Tegangan DC: hingga 600 V
Arus DC: hingga 10 A
Fitur: uji kontinuitas dan dioda
Layar: LCD 3,5 digit',125000,20,'multimeter-digital.png',1,'2026-07-21 10:00:00'),
(22,5,'Timah Solder 0.8 mm','timah-solder','Timah solder dengan flux di dalamnya.','Diameter: 0,8 mm
Komposisi: 60/40
Berat: 50 g
Flux: rosin core',25000,70,'timah-solder.png',1,'2026-08-22 10:00:00');

INSERT INTO pesanan (id, kode, user_id, status, nama_penerima, telp, alamat, kurir, ongkir, metode_bayar, subtotal, total, resi, bukti_bayar, created_at, updated_at) VALUES
(1,'INV-20260812-1001',2,'Selesai','Rina Kusuma','081234500001','Jl. Dharmawangsa No. 8, Surabaya','JNE Reguler',15000,'transfer',225000,240000,'JNE000112233',NULL,'2026-08-12 10:15:00','2026-08-12 10:15:00'),
(2,'INV-20260825-1002',3,'Selesai','Agus Setiawan','081234500002','Jl. Kaliurang Km 5, Sleman','J&T Express',18000,'transfer',206000,224000,'JT88221100',NULL,'2026-08-25 14:02:00','2026-08-25 14:02:00'),
(3,'INV-20260903-1003',2,'Selesai','Rina Kusuma','081234500001','Jl. Dharmawangsa No. 8, Surabaya','SiCepat Reg',12000,'cod',193000,205000,'SC77123400',NULL,'2026-09-03 09:30:00','2026-09-03 09:30:00'),
(4,'INV-20260917-1004',3,'Selesai','Agus Setiawan','081234500002','Jl. Kaliurang Km 5, Sleman','JNE Reguler',15000,'transfer',176000,191000,'JNE000345678',NULL,'2026-09-17 16:45:00','2026-09-17 16:45:00'),
(5,'INV-20261005-1005',2,'Selesai','Rina Kusuma','081234500001','Jl. Dharmawangsa No. 8, Surabaya','J&T Express',18000,'transfer',162000,180000,'JT88990011',NULL,'2026-10-05 11:20:00','2026-10-05 11:20:00'),
(6,'INV-20261022-1006',3,'Dikirim','Agus Setiawan','081234500002','Jl. Kaliurang Km 5, Sleman','SiCepat Reg',12000,'transfer',175000,187000,'SC77555100',NULL,'2026-10-22 13:10:00','2026-10-22 13:10:00'),
(7,'INV-20261111-1007',2,'Diproses','Rina Kusuma','081234500001','Jl. Dharmawangsa No. 8, Surabaya','JNE Reguler',15000,'transfer',223000,238000,NULL,NULL,'2026-11-11 08:55:00','2026-11-11 08:55:00'),
(8,'INV-20261128-1008',3,'Dibatalkan','Agus Setiawan','081234500002','Jl. Kaliurang Km 5, Sleman','J&T Express',18000,'transfer',60000,78000,NULL,NULL,'2026-11-28 19:40:00','2026-11-28 19:40:00');

INSERT INTO pesanan_item (pesanan_id, produk_id, nama_produk, harga, qty, subtotal) VALUES
(1,1,'ESP32 DevKit V1',85000,2,170000),
(1,7,'Sensor Suhu dan Kelembapan DHT22',55000,1,55000),
(2,14,'Modul LoRa SX1278 433 MHz',110000,1,110000),
(2,13,'Modul OLED 0.96 inci I2C',48000,2,96000),
(3,18,'Breadboard 830 Titik',38000,1,38000),
(3,17,'Kabel Jumper Male-Male 40 pcs',15000,3,45000),
(3,20,'Solder Listrik 60W',110000,1,110000),
(4,2,'Arduino Uno R3 Compatible',95000,1,95000),
(4,8,'Sensor Ultrasonik HC-SR04',18000,2,36000),
(4,12,'Modul Relay 4 Channel 5V',45000,1,45000),
(5,5,'STM32 Blue Pill',70000,2,140000),
(5,15,'Modul Step Down LM2596',22000,1,22000),
(6,21,'Multimeter Digital',125000,1,125000),
(6,22,'Timah Solder 0.8 mm',25000,2,50000),
(7,3,'Arduino Nano V3',65000,3,195000),
(7,19,'Kabel USB Micro 1 meter',14000,2,28000),
(8,6,'NodeMCU ESP8266 V3',60000,1,60000);
