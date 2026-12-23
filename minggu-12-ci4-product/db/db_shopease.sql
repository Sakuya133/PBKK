/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
DROP TABLE IF EXISTS `addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `addresses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned NOT NULL,
  `label` varchar(50) NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address_line` varchar(255) NOT NULL,
  `city` varchar(80) NOT NULL,
  `province` varchar(80) NOT NULL,
  `postal_code` varchar(10) NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `addresses_user_id_foreign` (`user_id`),
  CONSTRAINT `addresses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `addresses` WRITE;
/*!40000 ALTER TABLE `addresses` DISABLE KEYS */;
/*!40000 ALTER TABLE `addresses` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `auth_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `auth_logs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned DEFAULT NULL,
  `email_attempted` varchar(100) DEFAULT NULL,
  `event` enum('login_success','login_failed','locked','logout','register','password_changed','role_changed') NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `detail` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`detail`)),
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `auth_logs_user_id_foreign` (`user_id`),
  KEY `event` (`event`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `auth_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `auth_logs` WRITE;
/*!40000 ALTER TABLE `auth_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `auth_logs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cart_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` int(10) unsigned NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_id_product_id` (`cart_id`,`product_id`),
  KEY `cart_items_product_id_foreign` (`product_id`),
  CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `cart_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id_product`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `carts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned NOT NULL,
  `status` enum('active','converted','abandoned') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `carts_user_id_foreign` (`user_id`),
  CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `carts` WRITE;
/*!40000 ALTER TABLE `carts` DISABLE KEYS */;
/*!40000 ALTER TABLE `carts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id_category` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_category`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES
(1,'Fashion','fashion','Produk fashion','bi-handbag','2026-12-24 02:43:12','2026-12-24 02:43:12'),
(2,'Elektronik','elektronik','Produk elektronik','bi-phone','2026-12-24 02:43:12','2026-12-24 02:43:12'),
(3,'Olahraga','olahraga','Perlengkapan olahraga','bi-trophy','2026-12-24 02:43:12','2026-12-24 02:43:12'),
(4,'Rumah & Dapur','rumah-dapur','Perlengkapan memasak dan penataan rumah.','bi-house-heart','2026-12-24 02:43:12','2026-12-24 02:43:12'),
(5,'Aksesoris','aksesoris','Pelengkap gaya yang praktis dipakai setiap hari.','bi-watch','2026-12-24 02:43:12','2026-12-24 02:43:12');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `email` varchar(120) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `batch` int(11) unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=137 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(120,'2026-12-09-000001','App\\Database\\Migrations\\CreateUsers','default','App',1798054991,1),
(121,'2026-12-09-000002','App\\Database\\Migrations\\CreateCategories','default','App',1798054991,1),
(122,'2026-12-09-000003','App\\Database\\Migrations\\CreateProducts','default','App',1798054991,1),
(123,'2026-12-09-000004','App\\Database\\Migrations\\CreateCarts','default','App',1798054991,1),
(124,'2026-12-09-000005','App\\Database\\Migrations\\CreateCartItems','default','App',1798054991,1),
(125,'2026-12-09-000006','App\\Database\\Migrations\\CreateAddresses','default','App',1798054991,1),
(126,'2026-12-09-000007','App\\Database\\Migrations\\CreateOrders','default','App',1798054991,1),
(127,'2026-12-09-000008','App\\Database\\Migrations\\CreateOrderItems','default','App',1798054991,1),
(128,'2026-12-09-000009','App\\Database\\Migrations\\CreatePayments','default','App',1798054991,1),
(129,'2026-12-09-000010','App\\Database\\Migrations\\CreateShipments','default','App',1798054991,1),
(130,'2026-12-09-000011','App\\Database\\Migrations\\CreateContactMessages','default','App',1798054991,1),
(131,'2026-12-09-000012','App\\Database\\Migrations\\AddSoldCountToProducts','default','App',1798054991,1),
(132,'2026-12-09-000013','App\\Database\\Migrations\\CreateProductImages','default','App',1798054991,1),
(133,'2026-12-16-000001','App\\Database\\Migrations\\AddLoginLockToUsers','default','App',1798054991,1),
(134,'2026-12-16-000002','App\\Database\\Migrations\\CreateAuthLogs','default','App',1798054992,1),
(135,'2026-12-24-000001','App\\Database\\Migrations\\AddProductManagementColumns','default','App',1798054992,1),
(136,'2026-12-24-000002','App\\Database\\Migrations\\CreateStockMovements','default','App',1798054992,1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id_product`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned NOT NULL,
  `address_id` int(10) unsigned NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','paid','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_address_id_foreign` (`address_id`),
  KEY `status` (`status`),
  CONSTRAINT `orders_address_id_foreign` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `method` varchar(40) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `reference` varchar(80) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_order_id_foreign` (`order_id`),
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `product_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_images` (
  `id_image` int(11) NOT NULL AUTO_INCREMENT,
  `id_product` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_image`),
  KEY `fk_image_product` (`id_product`),
  CONSTRAINT `fk_image_product` FOREIGN KEY (`id_product`) REFERENCES `products` (`id_product`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `product_images` WRITE;
/*!40000 ALTER TABLE `product_images` DISABLE KEYS */;
INSERT INTO `product_images` VALUES
(1,1,'seed-sepatu-sneakers-1.jpg',1,0,'2026-12-24 02:43:12'),
(2,1,'seed-sepatu-sneakers-2.jpg',0,1,'2026-12-24 02:43:12'),
(3,2,'seed-headphone-bluetooth-1.jpg',1,0,'2026-12-24 02:43:12'),
(4,2,'seed-headphone-bluetooth-2.jpg',0,1,'2026-12-24 02:43:12'),
(5,3,'seed-earbuds-nirkabel-aero-1.jpg',1,0,'2026-12-24 02:43:12'),
(6,4,'seed-smartwatch-fit-pro-1.jpg',1,0,'2026-12-24 02:43:12'),
(7,4,'seed-smartwatch-fit-pro-2.jpg',0,1,'2026-12-24 02:43:12'),
(8,5,'seed-speaker-bluetooth-mini-1.jpg',1,0,'2026-12-24 02:43:12'),
(9,5,'seed-speaker-bluetooth-mini-2.jpg',0,1,'2026-12-24 02:43:12'),
(10,5,'seed-speaker-bluetooth-mini-3.jpg',0,2,'2026-12-24 02:43:12'),
(11,6,'seed-power-bank-20000-mah-1.jpg',1,0,'2026-12-24 02:43:12'),
(12,7,'seed-kemeja-linen-putih-1.jpg',1,0,'2026-12-24 02:43:12'),
(13,7,'seed-kemeja-linen-putih-2.jpg',0,1,'2026-12-24 02:43:12'),
(14,8,'seed-sneakers-kanvas-urban-1.jpg',1,0,'2026-12-24 02:43:12'),
(15,8,'seed-sneakers-kanvas-urban-2.jpg',0,1,'2026-12-24 02:43:12'),
(16,8,'seed-sneakers-kanvas-urban-3.jpg',0,2,'2026-12-24 02:43:12'),
(17,9,'seed-jaket-bomber-hijau-1.jpg',1,0,'2026-12-24 02:43:12'),
(18,10,'seed-tas-selempang-kanvas-1.jpg',1,0,'2026-12-24 02:43:12'),
(19,10,'seed-tas-selempang-kanvas-2.jpg',0,1,'2026-12-24 02:43:12'),
(20,11,'seed-panci-anti-lengket-24-cm-1.jpg',1,0,'2026-12-24 02:43:12'),
(21,11,'seed-panci-anti-lengket-24-cm-2.jpg',0,1,'2026-12-24 02:43:12'),
(22,11,'seed-panci-anti-lengket-24-cm-3.jpg',0,2,'2026-12-24 02:43:12'),
(23,12,'seed-blender-portabel-1.jpg',1,0,'2026-12-24 02:43:12'),
(24,13,'seed-lampu-meja-led-1.jpg',1,0,'2026-12-24 02:43:12'),
(25,13,'seed-lampu-meja-led-2.jpg',0,1,'2026-12-24 02:43:12'),
(26,14,'seed-mug-keramik-matte-1.jpg',1,0,'2026-12-24 02:43:12'),
(27,14,'seed-mug-keramik-matte-2.jpg',0,1,'2026-12-24 02:43:12'),
(28,14,'seed-mug-keramik-matte-3.jpg',0,2,'2026-12-24 02:43:12'),
(29,15,'seed-matras-yoga-premium-1.jpg',1,0,'2026-12-24 02:43:12'),
(30,16,'seed-dumbbell-neoprene-5-kg-1.jpg',1,0,'2026-12-24 02:43:12'),
(31,16,'seed-dumbbell-neoprene-5-kg-2.jpg',0,1,'2026-12-24 02:43:12'),
(32,17,'seed-botol-minum-sport-1-l-1.jpg',1,0,'2026-12-24 02:43:12'),
(33,17,'seed-botol-minum-sport-1-l-2.jpg',0,1,'2026-12-24 02:43:12'),
(34,17,'seed-botol-minum-sport-1-l-3.jpg',0,2,'2026-12-24 02:43:12'),
(35,18,'seed-bola-futsal-pro-1.jpg',1,0,'2026-12-24 02:43:12'),
(36,19,'seed-dompet-kulit-slim-1.jpg',1,0,'2026-12-24 02:43:12'),
(37,19,'seed-dompet-kulit-slim-2.jpg',0,1,'2026-12-24 02:43:12'),
(38,20,'seed-kacamata-hitam-retro-1.jpg',1,0,'2026-12-24 02:43:12'),
(39,20,'seed-kacamata-hitam-retro-2.jpg',0,1,'2026-12-24 02:43:12'),
(40,20,'seed-kacamata-hitam-retro-3.jpg',0,2,'2026-12-24 02:43:12'),
(41,21,'seed-topi-baseball-polos-1.jpg',1,0,'2026-12-24 02:43:12'),
(42,22,'seed-gelang-tali-anyaman-1.jpg',1,0,'2026-12-24 02:43:12'),
(43,22,'seed-gelang-tali-anyaman-2.jpg',0,1,'2026-12-24 02:43:12');
/*!40000 ALTER TABLE `product_images` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id_product` int(11) NOT NULL AUTO_INCREMENT,
  `id_category` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 0,
  `sold_count` int(10) unsigned DEFAULT 0,
  `status` enum('tersedia','tidak_tersedia') NOT NULL DEFAULT 'tersedia',
  `is_featured` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_product`),
  UNIQUE KEY `slug` (`slug`),
  KEY `fk_product_category` (`id_category`),
  KEY `idx_products_deleted` (`deleted_at`),
  KEY `idx_products_status` (`status`),
  CONSTRAINT `fk_product_category` FOREIGN KEY (`id_category`) REFERENCES `categories` (`id_category`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES
(1,1,'Sepatu Sneakers','sepatu-sneakers','Sepatu casual',299000.00,15,64,'tersedia',0,'2026-12-24 02:43:12','2026-12-24 02:43:12',NULL),
(2,2,'Headphone Bluetooth','headphone-bluetooth','Headphone wireless',350000.00,10,41,'tersedia',1,'2026-12-24 02:43:12','2026-12-24 02:43:12',NULL),
(3,2,'Earbuds Nirkabel Aero','earbuds-nirkabel-aero','Earbuds Bluetooth 5.3 dengan casing pengisi daya. Baterai hingga 24 jam bersama casing.',349000.00,40,128,'tersedia',1,'2026-12-23 06:43:12','2026-12-23 06:43:12',NULL),
(4,2,'Smartwatch Fit Pro','smartwatch-fit-pro','Jam pintar dengan pemantau detak jantung, tidur, dan 20 mode olahraga.',799000.00,3,74,'tersedia',1,'2026-12-23 07:43:12','2026-12-23 07:43:12',NULL),
(5,2,'Speaker Bluetooth Mini','speaker-bluetooth-mini','Speaker portabel tahan cipratan air dengan suara jernih dan baterai 12 jam.',259000.00,60,96,'tersedia',0,'2026-12-23 08:43:12','2026-12-23 08:43:12',NULL),
(6,2,'Power Bank 20.000 mAh','power-bank-20000-mah','Power bank kapasitas besar dengan dua port USB-C dan satu USB-A, pengisian cepat 22,5 W.',289000.00,55,143,'tersedia',0,'2026-12-23 09:43:12','2026-12-23 09:43:12',NULL),
(7,1,'Kemeja Linen Putih','kemeja-linen-putih','Kemeja linen ringan yang sejuk dipakai harian, tersedia ukuran S sampai XL.',189000.00,70,88,'tersedia',1,'2026-12-23 10:43:12','2026-12-23 10:43:12',NULL),
(8,1,'Sneakers Kanvas Urban','sneakers-kanvas-urban','Sepatu kanvas dengan sol karet empuk, cocok untuk aktivitas santai.',329000.00,45,112,'tersedia',1,'2026-12-23 11:43:12','2026-12-23 11:43:12',NULL),
(9,1,'Jaket Bomber Hijau','jaket-bomber-hijau','Jaket bomber warna hijau tua. Produk sedang tidak tersedia.',459000.00,0,31,'tidak_tersedia',0,'2026-12-23 12:43:12','2026-12-23 12:43:12',NULL),
(10,1,'Tas Selempang Kanvas','tas-selempang-kanvas','Tas selempang kanvas tebal dengan dua kompartemen dan saku tersembunyi.',215000.00,38,67,'tersedia',0,'2026-12-23 13:43:12','2026-12-23 13:43:12',NULL),
(11,4,'Panci Anti Lengket 24 cm','panci-anti-lengket-24-cm','Panci berlapis anti lengket, aman untuk kompor gas dan listrik.',235000.00,50,59,'tersedia',1,'2026-12-23 14:43:12','2026-12-23 14:43:12',NULL),
(12,4,'Blender Portabel','blender-portabel','Blender botol isi ulang USB untuk jus dan smoothie, mudah dibawa.',275000.00,0,82,'tersedia',0,'2026-12-23 15:43:12','2026-12-23 15:43:12',NULL),
(13,4,'Lampu Meja LED','lampu-meja-led','Lampu meja dengan tiga tingkat kecerahan dan lengan yang bisa diatur.',169000.00,5,54,'tersedia',1,'2026-12-23 16:43:12','2026-12-23 16:43:12',NULL),
(14,4,'Mug Keramik Matte','mug-keramik-matte','Mug keramik doff 350 ml, nyaman digenggam dan aman untuk pencuci piring.',59000.00,120,210,'tersedia',0,'2026-12-23 17:43:12','2026-12-23 17:43:12',NULL),
(15,3,'Matras Yoga Premium','matras-yoga-premium','Matras yoga 6 mm anti selip dengan permukaan halus dan tali pengikat.',199000.00,42,77,'tersedia',1,'2026-12-23 18:43:12','2026-12-23 18:43:12',NULL),
(16,3,'Dumbbell Neoprene 5 kg','dumbbell-neoprene-5-kg','Sepasang dumbbell berlapis neoprene yang tidak licin, bobot 5 kg per sisi.',149000.00,1,91,'tersedia',0,'2026-12-23 19:43:12','2026-12-23 19:43:12',NULL),
(17,3,'Botol Minum Sport 1 L','botol-minum-sport-1-l','Botol minum 1 liter bebas BPA dengan penanda waktu minum.',79000.00,90,156,'tersedia',0,'2026-12-23 20:43:12','2026-12-23 20:43:12',NULL),
(18,3,'Bola Futsal Pro','bola-futsal-pro','Bola futsal ukuran 4 dengan jahitan tahan lama dan pantulan rendah.',175000.00,4,48,'tersedia',0,'2026-12-23 21:43:12','2026-12-23 21:43:12',NULL),
(19,5,'Dompet Kulit Slim','dompet-kulit-slim','Dompet tipis dengan enam slot kartu dan satu kantong uang.',145000.00,52,119,'tersedia',1,'2026-12-23 22:43:12','2026-12-23 22:43:12',NULL),
(20,5,'Kacamata Hitam Retro','kacamata-hitam-retro','Kacamata hitam berlensa polarisasi dengan perlindungan UV400.',125000.00,44,63,'tersedia',0,'2026-12-23 23:43:12','2026-12-23 23:43:12',NULL),
(21,5,'Topi Baseball Polos','topi-baseball-polos','Topi baseball katun polos. Produk sedang tidak tersedia.',85000.00,0,22,'tidak_tersedia',0,'2026-12-24 00:43:12','2026-12-24 00:43:12',NULL),
(22,5,'Gelang Tali Anyaman','gelang-tali-anyaman','Gelang tali anyaman dengan kait magnet, tersedia dalam beberapa warna.',49000.00,150,187,'tidak_tersedia',0,'2026-12-24 01:43:12','2026-12-24 01:43:12',NULL);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `shipments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `shipments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `courier` varchar(40) NOT NULL,
  `service` varchar(40) DEFAULT NULL,
  `tracking_number` varchar(60) DEFAULT NULL,
  `status` enum('pending','shipped','delivered') NOT NULL DEFAULT 'pending',
  `shipped_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `shipments_order_id_foreign` (`order_id`),
  CONSTRAINT `shipments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `shipments` WRITE;
/*!40000 ALTER TABLE `shipments` DISABLE KEYS */;
/*!40000 ALTER TABLE `shipments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id_movement` int(11) NOT NULL AUTO_INCREMENT,
  `id_product` int(11) NOT NULL,
  `type` enum('in','out','adjustment') NOT NULL,
  `qty` int(11) unsigned NOT NULL,
  `stock_before` int(11) NOT NULL,
  `stock_after` int(11) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `id_user` int(11) unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_movement`),
  KEY `fk_movement_user` (`id_user`),
  KEY `id_product_created_at` (`id_product`,`created_at`),
  CONSTRAINT `fk_movement_product` FOREIGN KEY (`id_product`) REFERENCES `products` (`id_product`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_movement_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES
(1,1,'in',15,0,15,'Stok awal',NULL,'2026-12-24 02:43:12'),
(2,2,'in',10,0,10,'Stok awal',NULL,'2026-12-24 02:43:12'),
(3,3,'in',40,0,40,'Stok awal',NULL,'2026-12-23 06:43:12'),
(4,4,'in',3,0,3,'Stok awal',NULL,'2026-12-23 07:43:12'),
(5,5,'in',60,0,60,'Stok awal',NULL,'2026-12-23 08:43:12'),
(6,6,'in',55,0,55,'Stok awal',NULL,'2026-12-23 09:43:12'),
(7,7,'in',70,0,70,'Stok awal',NULL,'2026-12-23 10:43:12'),
(8,8,'in',45,0,45,'Stok awal',NULL,'2026-12-23 11:43:12'),
(9,10,'in',38,0,38,'Stok awal',NULL,'2026-12-23 13:43:12'),
(10,11,'in',50,0,50,'Stok awal',NULL,'2026-12-23 14:43:12'),
(11,13,'in',5,0,5,'Stok awal',NULL,'2026-12-23 16:43:12'),
(12,14,'in',120,0,120,'Stok awal',NULL,'2026-12-23 17:43:12'),
(13,15,'in',42,0,42,'Stok awal',NULL,'2026-12-23 18:43:12'),
(14,16,'in',1,0,1,'Stok awal',NULL,'2026-12-23 19:43:12'),
(15,17,'in',90,0,90,'Stok awal',NULL,'2026-12-23 20:43:12'),
(16,18,'in',4,0,4,'Stok awal',NULL,'2026-12-23 21:43:12'),
(17,19,'in',52,0,52,'Stok awal',NULL,'2026-12-23 22:43:12'),
(18,20,'in',44,0,44,'Stok awal',NULL,'2026-12-23 23:43:12'),
(19,22,'in',150,0,150,'Stok awal',NULL,'2026-12-24 01:43:12');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id_user` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','admin','operator') NOT NULL DEFAULT 'customer',
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `failed_login_attempts` tinyint(3) unsigned DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Admin ShopEase','admin@shopease.test','$2y$10$9w0kkMJPWF8s0E3c8rocWeuDb0wDRPyBrXteiaKQQ.JsCdq7Zmv/2','admin','081234567801','Jl. Contoh Raya No. 10, Surabaya',0,NULL,'2026-12-24 02:43:12','2026-12-24 02:43:12'),
(2,'Operator ShopEase','operator@shopease.test','$2y$10$G2RS.OXg90e1GPGix4wmxuzhg3FctrALNKAA96FPXa57t.C.LGmd6','operator','081234567802','Jl. Contoh Raya No. 10, Surabaya',0,NULL,'2026-12-24 02:43:12','2026-12-24 02:43:12'),
(3,'Pelanggan Contoh','customer@shopease.test','$2y$10$0WzYM9cgn9.E3HT2O6AzmuA0sgLIR5lX5BzPZF4XHiE0l2pyfpI8e','customer','081234567803','Jl. Contoh Raya No. 10, Surabaya',0,NULL,'2026-12-24 02:43:12','2026-12-24 02:43:12');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

