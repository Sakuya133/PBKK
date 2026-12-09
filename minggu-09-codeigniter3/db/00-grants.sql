-- Hanya dijalankan otomatis oleh container MariaDB saat volume masih kosong.
CREATE DATABASE IF NOT EXISTS biodata CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS siakad  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS toko    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON biodata.* TO 'ci3'@'%';
GRANT ALL PRIVILEGES ON siakad.*  TO 'ci3'@'%';
GRANT ALL PRIVILEGES ON toko.*    TO 'ci3'@'%';
FLUSH PRIVILEGES;
