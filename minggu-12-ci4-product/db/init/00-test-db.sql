-- Database terpisah untuk PHPUnit.
CREATE DATABASE IF NOT EXISTS db_shopease_test CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
GRANT ALL PRIVILEGES ON db_shopease_test.* TO 'shopease'@'%';
GRANT ALL PRIVILEGES ON db_shopease.* TO 'shopease'@'%';
FLUSH PRIVILEGES;
