-- Database terpisah untuk pengujian PHPUnit. Hak akses diberikan ke user aplikasi.
CREATE DATABASE IF NOT EXISTS db_tiketin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
GRANT ALL PRIVILEGES ON db_tiketin_test.* TO 'tiketin'@'%';
FLUSH PRIVILEGES;
