-- FashionStore - database export for deployment
-- Import into an EMPTY database (utf8mb4). Tables keep PascalCase names to match the Laravel code.
-- mysql -u USER -p DB_NAME < database/fashionstore.sql

SET NAMES utf8mb4;
-- MySQL dump 10.13  Distrib 8.0.44, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: fashionstore
-- ------------------------------------------------------
-- Server version	8.0.44

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `CartItems`
--

DROP TABLE IF EXISTS `CartItems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `CartItems` (
  `CartItemID` int unsigned NOT NULL AUTO_INCREMENT,
  `CartID` int unsigned NOT NULL,
  `VariantID` int unsigned NOT NULL,
  `Quantity` int NOT NULL,
  `AddedAt` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`CartItemID`),
  UNIQUE KEY `UQ_Cart_Variant` (`CartID`,`VariantID`),
  KEY `cartitems_variantid_foreign` (`VariantID`),
  CONSTRAINT `cartitems_cartid_foreign` FOREIGN KEY (`CartID`) REFERENCES `Carts` (`CartID`) ON DELETE CASCADE,
  CONSTRAINT `cartitems_variantid_foreign` FOREIGN KEY (`VariantID`) REFERENCES `ProductVariants` (`VariantID`),
  CONSTRAINT `CK_CartItems_Quantity` CHECK ((`Quantity` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `CartItems`
--

LOCK TABLES `CartItems` WRITE;
/*!40000 ALTER TABLE `CartItems` DISABLE KEYS */;
INSERT INTO `CartItems` VALUES (3,2,3,1,'2026-09-13 19:07:07'),(4,2,5,2,'2026-09-13 19:07:07'),(5,3,6,1,'2026-09-13 19:07:07'),(6,3,9,1,'2026-09-13 19:07:07'),(7,4,10,3,'2026-09-13 19:07:07'),(8,4,12,1,'2026-09-13 19:07:07'),(9,5,13,1,'2026-09-13 19:07:07'),(10,5,15,2,'2026-09-13 19:07:07'),(11,6,18,1,'2026-09-13 19:07:07'),(12,6,19,1,'2026-09-13 19:07:07'),(13,7,20,1,'2026-09-13 19:07:07'),(14,7,22,2,'2026-09-13 19:07:07'),(15,8,24,1,'2026-09-13 19:07:07'),(16,8,26,1,'2026-09-13 19:07:07'),(17,9,28,2,'2026-09-13 19:07:07'),(18,9,29,1,'2026-09-13 19:07:07'),(19,10,30,1,'2026-09-13 19:07:07'),(20,10,31,1,'2026-09-13 19:07:07'),(21,11,33,2,'2026-09-13 19:07:07'),(22,11,35,1,'2026-09-13 19:07:07'),(23,12,36,1,'2026-09-13 19:07:07'),(24,12,38,1,'2026-09-13 19:07:07'),(25,13,40,2,'2026-09-13 19:07:07'),(26,13,41,1,'2026-09-13 19:07:07'),(27,14,43,1,'2026-09-13 19:07:07'),(28,14,44,1,'2026-09-13 19:07:07'),(29,15,45,2,'2026-09-13 19:07:07'),(30,15,47,1,'2026-09-13 19:07:07'),(31,16,48,1,'2026-09-13 19:07:07'),(32,16,50,2,'2026-09-13 19:07:07'),(33,17,52,1,'2026-09-13 19:07:07'),(34,17,53,1,'2026-09-13 19:07:07'),(35,18,55,2,'2026-09-13 19:07:07'),(36,18,56,1,'2026-09-13 19:07:07'),(37,19,58,1,'2026-09-13 19:07:07'),(38,19,60,1,'2026-09-13 19:07:07'),(39,20,61,2,'2026-09-13 19:07:07'),(40,20,62,1,'2026-09-13 19:07:07'),(41,21,64,1,'2026-09-13 19:07:07'),(42,21,66,1,'2026-09-13 19:07:07'),(43,22,67,2,'2026-09-13 19:07:07'),(44,22,68,1,'2026-09-13 19:07:07'),(45,23,70,1,'2026-09-13 19:07:07'),(46,23,71,1,'2026-09-13 19:07:07'),(47,24,72,1,'2026-09-13 19:07:07'),(48,24,73,2,'2026-09-13 19:07:07'),(49,25,74,1,'2026-09-13 19:07:07'),(50,25,75,1,'2026-09-13 19:07:07'),(51,26,76,2,'2026-09-13 19:07:07'),(52,26,77,1,'2026-09-13 19:07:07'),(53,27,78,1,'2026-09-13 19:07:07'),(54,27,79,1,'2026-09-13 19:07:07'),(55,28,80,2,'2026-09-13 19:07:07'),(56,28,81,1,'2026-09-13 19:07:07'),(57,29,82,1,'2026-09-13 19:07:07'),(58,29,83,1,'2026-09-13 19:07:07'),(59,30,84,2,'2026-09-13 19:07:07'),(60,30,85,1,'2026-09-13 19:07:07'),(61,31,1,1,'2026-09-20 14:19:55');
/*!40000 ALTER TABLE `CartItems` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Carts`
--

DROP TABLE IF EXISTS `Carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Carts` (
  `CartID` int unsigned NOT NULL AUTO_INCREMENT,
  `CustomerID` int unsigned DEFAULT NULL,
  `CartToken` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `CreatedAt` datetime DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`CartID`),
  UNIQUE KEY `carts_carttoken_unique` (`CartToken`),
  UNIQUE KEY `UQ_Customer_Cart` (`CustomerID`),
  CONSTRAINT `carts_customerid_foreign` FOREIGN KEY (`CustomerID`) REFERENCES `Customers` (`CustomerID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Carts`
--

LOCK TABLES `Carts` WRITE;
/*!40000 ALTER TABLE `Carts` DISABLE KEYS */;
INSERT INTO `Carts` VALUES (1,1,'CART-0001-7f0b4f6b8a','2026-09-13 19:07:07','2026-09-20 14:24:27'),(2,2,'CART-0002-a9183cc1d2','2026-09-13 19:07:07','2026-09-13 19:07:07'),(3,3,'CART-0003-13f8b92e77','2026-09-13 19:07:07','2026-09-13 19:07:07'),(4,4,'CART-0004-5b0d2ef091','2026-09-13 19:07:07','2026-09-13 19:07:07'),(5,5,'CART-0005-8c71a23bde','2026-09-13 19:07:07','2026-09-13 19:07:07'),(6,6,'CART-0006-3a9d6f21c4','2026-09-13 19:07:07','2026-09-13 19:07:07'),(7,7,'CART-0007-9b2f1e34a7','2026-09-13 19:07:07','2026-09-13 19:07:07'),(8,8,'CART-0008-4e1a7c93bd','2026-09-13 19:07:07','2026-09-13 19:07:07'),(9,9,'CART-0009-2f8b6e71ac','2026-09-13 19:07:07','2026-09-13 19:07:07'),(10,10,'CART-0010-d3a7b9c18e','2026-09-13 19:07:07','2026-09-13 19:07:07'),(11,11,'CART-0011-71c8de934a','2026-09-13 19:07:07','2026-09-13 19:07:07'),(12,12,'CART-0012-5a3e9b1c7d','2026-09-13 19:07:07','2026-09-13 19:07:07'),(13,13,'CART-0013-8e7a1d3c5b','2026-09-13 19:07:07','2026-09-13 19:07:07'),(14,14,'CART-0014-19bc7e5ad3','2026-09-13 19:07:07','2026-09-13 19:07:07'),(15,15,'CART-0015-6d7e1a9c3b','2026-09-13 19:07:07','2026-09-13 19:07:07'),(16,16,'CART-0016-3c5b7e9a1d','2026-09-13 19:07:07','2026-09-13 19:07:07'),(17,17,'CART-0017-9a1d3c5b7e','2026-09-13 19:07:07','2026-09-13 19:07:07'),(18,18,'CART-0018-7e9a1d3c5b','2026-09-13 19:07:07','2026-09-13 19:07:07'),(19,19,'CART-0019-1d3c5b7e9a','2026-09-13 19:07:07','2026-09-13 19:07:07'),(20,20,'CART-0020-b7e9a1d3c5','2026-09-13 19:07:07','2026-09-13 19:07:07'),(21,21,'CART-0021-e9a1d3c5b7','2026-09-13 19:07:07','2026-09-13 19:07:07'),(22,22,'CART-0022-a1d3c5b7e9','2026-09-13 19:07:07','2026-09-13 19:07:07'),(23,23,'CART-0023-d3c5b7e9a1','2026-09-13 19:07:07','2026-09-13 19:07:07'),(24,24,'CART-0024-3c5b7e9a1d','2026-09-13 19:07:07','2026-09-13 19:07:07'),(25,25,'CART-0025-5b7e9a1d3c','2026-09-13 19:07:07','2026-09-13 19:07:07'),(26,26,'CART-0026-7e9a1d3c5b','2026-09-13 19:07:07','2026-09-13 19:07:07'),(27,27,'CART-0027-9a1d3c5b7e','2026-09-13 19:07:07','2026-09-13 19:07:07'),(28,28,'CART-0028-1d3c5b7e9a','2026-09-13 19:07:07','2026-09-13 19:07:07'),(29,29,'CART-0029-c5b7e9a1d3','2026-09-13 19:07:07','2026-09-13 19:07:07'),(30,30,'CART-0030-b1a2c3d4e5','2026-09-13 19:07:07','2026-09-13 19:07:07'),(31,NULL,'2d5cbfbc-1ce2-41b5-b585-06f7d78a49f4','2026-09-20 14:19:55','2026-09-20 14:19:55'),(32,52,'7e7d29b1-edfc-40c9-82da-27a53f376907','2026-10-25 15:51:28','2026-10-25 15:51:39'),(33,53,'6c410f8a-7d02-431a-bdfb-6832432328f4','2026-12-02 15:53:16','2026-12-02 15:54:06');
/*!40000 ALTER TABLE `Carts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Categories`
--

DROP TABLE IF EXISTS `Categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Categories` (
  `CategoryID` int unsigned NOT NULL AUTO_INCREMENT,
  `CategoryName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `GroupID` int unsigned DEFAULT NULL,
  PRIMARY KEY (`CategoryID`),
  UNIQUE KEY `UQ_CategoryName_GroupID` (`CategoryName`,`GroupID`),
  KEY `categories_groupid_foreign` (`GroupID`),
  CONSTRAINT `categories_groupid_foreign` FOREIGN KEY (`GroupID`) REFERENCES `CategoryGroups` (`GroupID`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Categories`
--

LOCK TABLES `Categories` WRITE;
/*!40000 ALTER TABLE `Categories` DISABLE KEYS */;
INSERT INTO `Categories` VALUES (4,'Áo hoodie Nam',1),(11,'Áo hoodie Nữ',2),(3,'Áo khoác Nam',1),(10,'Áo khoác Nữ',2),(2,'Áo sơ mi Nam',1),(9,'Áo sơ mi Nữ',2),(1,'Áo thun Nam',1),(8,'Áo thun Nữ',2),(5,'Quần jean Nam',1),(12,'Quần jean Nữ',2),(6,'Quần kaki Nam',1),(13,'Quần kaki Nữ',2),(7,'Quần short Nam',1),(14,'Quần short Nữ',2);
/*!40000 ALTER TABLE `Categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `CategoryGroups`
--

DROP TABLE IF EXISTS `CategoryGroups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `CategoryGroups` (
  `GroupID` int unsigned NOT NULL AUTO_INCREMENT,
  `GroupName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Description` longtext COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`GroupID`),
  UNIQUE KEY `categorygroups_groupname_unique` (`GroupName`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `CategoryGroups`
--

LOCK TABLES `CategoryGroups` WRITE;
/*!40000 ALTER TABLE `CategoryGroups` DISABLE KEYS */;
INSERT INTO `CategoryGroups` VALUES (1,'Thời trang Nam','Các sản phẩm dành cho nam giới'),(2,'Thời trang Nữ','Các sản phẩm dành cho nữ giới');
/*!40000 ALTER TABLE `CategoryGroups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Colors`
--

DROP TABLE IF EXISTS `Colors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Colors` (
  `ColorID` int unsigned NOT NULL AUTO_INCREMENT,
  `ColorName` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `HexCode` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`ColorID`),
  UNIQUE KEY `colors_colorname_unique` (`ColorName`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Colors`
--

LOCK TABLES `Colors` WRITE;
/*!40000 ALTER TABLE `Colors` DISABLE KEYS */;
INSERT INTO `Colors` VALUES (1,'Đen','#000000'),(2,'Trắng','#FFFFFF'),(3,'Xám','#808080'),(4,'Xanh Navy','#000080'),(5,'Xanh Denim','#1560BD'),(6,'Be','#F5F5DC'),(7,'Nâu','#A52A2A'),(8,'Đỏ','#FF0000'),(9,'Xanh Lá','#008000'),(10,'Vàng','#FFD700');
/*!40000 ALTER TABLE `Colors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `CustomerProfile`
--

DROP TABLE IF EXISTS `CustomerProfile`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `CustomerProfile` (
  `ProfileID` int unsigned NOT NULL,
  `FullName` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `PhoneNumber` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `DateOfBirth` date DEFAULT NULL,
  `Gender` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `City` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `District` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`ProfileID`),
  CONSTRAINT `customerprofile_profileid_foreign` FOREIGN KEY (`ProfileID`) REFERENCES `Customers` (`CustomerID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `CustomerProfile`
--

LOCK TABLES `CustomerProfile` WRITE;
/*!40000 ALTER TABLE `CustomerProfile` DISABLE KEYS */;
INSERT INTO `CustomerProfile` VALUES (1,'Nguyễn Văn A','0901234567','1990-05-15','Nam','123 Nguyễn Huệ','Hồ Chí Minh','Quận 1'),(2,'Trần Thị B','0912345678','1995-08-20','Nữ','456 Lê Lợi','Hồ Chí Minh','Quận 3'),(3,'Lê Văn C','0923456789','1988-03-10','Nam','789 Hai Bà Trưng','Hà Nội','Hoàn Kiếm'),(4,'Phạm Thị D','0934567890','1992-11-25','Nữ','321 Trần Hưng Đạo','Đà Nẵng','Hải Châu'),(5,'Hoàng Văn E','0945678901','1985-07-30','Nam','654 Lý Thường Kiệt','Hồ Chí Minh','Quận 10'),(6,'Vũ Thị F','0956789012','1998-12-05','Nữ','987 Nguyễn Trãi','Hồ Chí Minh','Quận 5'),(7,'Đỗ Văn H','0967890123','1991-04-18','Nam','147 Điện Biên Phủ','Hà Nội','Ba Đình'),(8,'Ngô Thị I','0978901234','1994-09-22','Nữ','258 Cách Mạng Tháng 8','Hồ Chí Minh','Quận 3'),(9,'Bùi Văn K','0989012345','1987-06-14','Nam','369 Võ Văn Tần','Hồ Chí Minh','Quận 3'),(10,'Lý Đăng M','0990123456','1996-01-28','Nữ','741 Phan Xích Long','Hồ Chí Minh','Phú Nhuận'),(11,'Dương Văn ','0901112233','1989-10-09','Nam','852 Nguyễn Thị Minh Khai','Hồ Chí Minh','Quận 1'),(12,'Trương Thị O','0912223344','1993-02-17','Nữ','963 Lê Văn Sỹ','Hồ Chí Minh','Quận 3'),(13,'Đặng Văn P','0923334455','1986-08-03','Nam','159 Hoàng Diệu','Đà Nẵng','Hải Châu'),(14,'Nguyễn Thị Q','0934445566','1997-05-21','Nữ','357 Trường Chinh','Hà Nội','Đống Đa'),(15,'Phan Văn R','0945556677','1984-12-12','Nam','753 Xô Viết Nghệ Tĩnh','Hồ Chí Minh','Bình Thạnh'),(16,'Võ Thị S','0956667788','1999-03-07','Nữ','951 Cộng Hòa','Hồ Chí Minh','Tân Bình'),(17,'Đinh Văn T','0967778899','1990-11-19','Nam','246 Hoàng Văn Thụ','Hồ Chí Minh','Tân Bình'),(18,'Mai Thị U','0978889900','1995-07-26','Nữ','468 Nguyễn Đình Chiểu','Hồ Chí Minh','Quận 3'),(19,'Nguyễn Văn V','0989990011','1988-04-15','Nam','135 Pasteur','Hồ Chí Minh','Quận 1'),(20,'Trần Thị W','0990001122','1992-09-30','Nữ','579 Nam Kỳ Khởi Nghĩa','Hồ Chí Minh','Quận 3'),(21,'Lê Văn X','0901223344','1987-06-08','Nam','802 Lý Tự Trọng','Hồ Chí Minh','Quận 1'),(22,'Phạm Thị Y','0912334455','1994-01-14','Nữ','913 Hai Bà Trưng','Hà Nội','Hoàn Kiếm'),(23,'Hoàng Văn Z','0923445566','1991-08-23','Nam','246 Trần Phú','Đà Nẵng','Hải Châu'),(24,'Vũ Thị A1','0934556677','1996-03-11','Nữ','357 Lê Duẩn','Đà Nẵng','Hải Châu'),(25,'Đỗ Văn B2','0945667788','1985-10-27','Nam','468 Nguyễn Văn Linh','Đà Nẵng','Thanh Khê'),(26,'Ngô Thị C3','0956778899','1998-05-16','Nữ','579 Điện Biên Phủ','Hồ Chí Minh','Bình Thạnh'),(27,'Bùi Văn D4','0967889900','1989-12-04','Nam','680 Phan Đăng Lưu','Hồ Chí Minh','Bình Thạnh'),(28,'Lý Đăng E5','0978990011','1993-07-22','Nữ','791 Nguyễn Oanh','Hồ Chí Minh','Gò Vấp'),(29,'Dương Văn F6','0989001122','1986-02-09','Nam','902 Quang Trung','Hồ Chí Minh','Gò Vấp'),(30,'Trương Thị G7','0990112233','1997-09-18','Nữ','123 Lê Văn Việt','Hồ Chí Minh','Quận 9'),(31,'Đặng Văn H8','0901334455','1984-04-25','Nam','234 Kha Vạn Cân','Hồ Chí Minh','Thủ Đức'),(32,'Nguyễn Thị I9','0912445566','1999-11-13','Nữ','345 Võ Văn Ngân','Hồ Chí Minh','Thủ Đức'),(33,'Phan Văn K10','0923556677','1990-06-01','Nam','456 Tô Ngọc Vân','Hà Nội','Tây Hồ'),(34,'Võ Thị L11','0934667788','1995-01-20','Nữ','567 Âu Cơ','Hà Nội','Tây Hồ'),(35,'Đinh Văn M12','0945778899','1988-08-08','Nam','678 Nguyễn Văn Cừ','Hà Nội','Long Biên'),(36,'Mai Thị N13','0956889900','1992-03-17','Nữ','789 Phạm Văn Đồng','Hà Nội','Bắc Từ Liêm'),(37,'Nguyễn Văn O14','0967990011','1987-10-26','Nam','890 Xuân Thủy','Hà Nội','Cầu Giấy'),(38,'Trần Thị P15','0978001122','1994-05-14','Nữ','901 Trần Duy Hưng','Hà Nội','Cầu Giấy'),(39,'Lê Văn Q16','0989112233','1991-12-03','Nam','112 Nguyễn Chí Thanh','Hà Nội','Đống Đa'),(40,'Phạm Thị R17','0990223344','1996-07-21','Nữ','223 Láng Hạ','Hà Nội','Đống Đa'),(41,'Hoàng Văn S18','0901445566','1985-02-28','Nam','334 Giải Phóng','Hà Nội','Hai Bà Trưng'),(42,'Vũ Thị T19','0912556677','1998-09-16','Nữ','445 Minh Khai','Hà Nội','Hai Bà Trưng'),(43,'Đỗ Văn U20','0923667788','1989-04-05','Nam','556 Nguyễn Xiển','Hà Nội','Thanh Xuân'),(44,'Ngô Thị V21','0934778899','1993-11-23','Nữ','667 Khuất Duy Tiến','Hà Nội','Thanh Xuân'),(45,'Bùi Văn W22','0945889900','1986-06-12','Nam','778 Lê Trọng Tấn','Hà Nội','Thanh Xuân'),(46,'Lý Đăng X23','0956990011','1997-01-31','Nữ','889 Tôn Thất Tùng','Hà Nội','Đống Đa'),(47,'Dương Văn Y24','0967001122','1984-08-19','Nam','990 Nguyễn Lương Bằng','Đà Nẵng','Liên Chiểu'),(48,'Trương Thị Z25','0978112233','1999-03-08','Nữ','111 Tôn Đức Thắng','Đà Nẵng','Liên Chiểu'),(49,'Đặng Văn A26','0989223344','1990-10-17','Nam','222 Ngô Quyền','Đà Nẵng','Sơn Trà'),(50,'Nguyễn Thị B27','0990334455','1995-05-26','Nữ','333 Lê Lợi','Đà Nẵng','Thanh Khê'),(51,'Quản trị viên',NULL,NULL,NULL,NULL,NULL,NULL),(52,NULL,NULL,'1900-01-01','Nam','140 Lê Trọng Tấn','Hồ Chí Minh','Quận Tân Phú'),(53,'32. Nguyễn Minh Trí',NULL,'1900-01-01','Nam','140 Lê Trọng Tấn','Hồ Chí Minh','Quận Tân Phú');
/*!40000 ALTER TABLE `CustomerProfile` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Customers`
--

DROP TABLE IF EXISTS `Customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Customers` (
  `CustomerID` int unsigned NOT NULL AUTO_INCREMENT,
  `UserName` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `PasswordHash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `GoogleID` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Avatar` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `IsActive` tinyint(1) DEFAULT '1',
  `CreatedAt` datetime DEFAULT CURRENT_TIMESTAMP,
  `RoleID` int unsigned DEFAULT NULL,
  PRIMARY KEY (`CustomerID`),
  UNIQUE KEY `customers_username_unique` (`UserName`),
  UNIQUE KEY `customers_email_unique` (`Email`),
  UNIQUE KEY `UQ_Customers_GoogleID` (`GoogleID`),
  KEY `FK_Customers_Role` (`RoleID`),
  CONSTRAINT `FK_Customers_Role` FOREIGN KEY (`RoleID`) REFERENCES `Roles` (`RoleID`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Customers`
--

LOCK TABLES `Customers` WRITE;
/*!40000 ALTER TABLE `Customers` DISABLE KEYS */;
INSERT INTO `Customers` VALUES (1,'nguyenvana','juVyrK8p/LRsKceVDGWPXVxkVZQw1odntpa9af+lYvf789itTeqZiY/qxJ+B63Zq','nguyenvana@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(2,'tranthib','5iAWJA+d9koqed1TbJ6VTzvJnR6nI34znYWC9HaoMQsNULUM/x54mkRrDqLhEF7m','tranthib@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',2),(3,'levanc','O3uPblvfhFJeASx7IR161ZJ2RWH9zPkWqR7biXiTBjvIqLeIU7wv/cgfLTpNHfnl','levanc@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(4,'phamthid','3n0cmwAwhFI+h6E3O2lLFu2zwP3wb4jQWxj/7g6rvEKt0jYp8rU2GqWAAUymKVeS','phamthid@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(5,'hoangvane','9OSLfuLqDzHqrG1L48YAvIwhsDLc+538e6rQXynBxZwU2cRJmOO48ri/PsZdK38T','hoangvane@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(6,'vuthif','XNIZBO2VcjUcwLJvbcsd9IBFBLF3/rG8/G8r0AXLv7k6pCDrRNkEKk5Yi2jnb6sl','vuthif@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(7,'dovanh','aaeJdJgieEq6Ah5WS283OK68qgBiLsEegC7XTXgN/oRL/ZITfz4FZdteTKQ7XKOp','dovanh@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(8,'ngothii','UArhq08YxuwT+HMy/jKUmntIfSRgGKKNfXzZUzKImz3o8/ODfnp++sqY2Qeilmr/','ngothii@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(9,'buivank','4jjoD2neVYLgiva5KVhwesdFBrQ2mep8kEooFc39zsy9hi+JJ5aszaUcbODcO9WY','buivank@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(10,'lydangm','AGKdF4DQ/pEaDtvMmLs2T7iNOpLa9Ff7Yhpzy5U8mksotgMR/p/n/AxSyjf/t4jg','lydangm@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(11,'duongvann','9TL5cTejTSbMqoqqlMJqI9NxpngF2YNv3U8ukeUdiIJn5igHH380mLcpSDwcFBx3','duongvann@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(12,'truongthi0','PHyo3J7132fewISJ0J+AAj+SmkvA2NCrTjPboKNPnkydOSwI09NDoIQRv3/2fYYL','truongthi0@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(13,'dangvanp','0RtaEdyIgFFZ2Rldi6l22sZkDQ+/sLIH+mzHM1g7N0m0n4LRSa/qvh+kV7Qt468o','dangvanp@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(14,'nguyenthiq','dpIHd9RJ2bWeZSIRcgG0lPA/kj0h/lq86E1jJu8AVf421TtBpXHvNCuyE515vrO4','nguyenthiq@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(15,'phanvanr','dYMfVycTTFwBPk6TI0puqf/36kPA/hG8UzetyHb1jEPihzTpTZ8Ujm+UN5h23PRK','phanvanr@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(16,'voThis','tvE4Cz+HDVzTIXEU8Hjm9bXRoSgZvWxCj5IJyInABLPWdWULMPyRNNkxdgWHzuR/','vothis@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(17,'dinhvant','AfRRgZyXn1Ej4tq50vJ9lEVD0hJMDEDSNzof26kMUwSuZsS3XL3MEWgYiK+OfBqR','dinhvant@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(18,'maithi u','K/OtoaXNJCVSnsCZTlx5XZLPsi86tX+jz158IedgKIDRNaIn6EzZr+kCgZFMwBtM','maithiu@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(19,'nguyenvanv','be7iOA4VnVeIv1jRslV30JtvaQIbseR6ozYAh0ystaL5R8HVcwdFCBTs0+V4b/mq','nguyenvanv@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(20,'tranthiw','tSehWde/tSPfUUP4DvmT7CkS95eTdygEez9+2TQJYYMswhbSFCPYSeOwLsg0e9uB','tranthiw@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(21,'levanx','Ot3qcBP4tOQ7uCKf5nahsabrnRTT307WwYLkmuPpphRMMkxYUgczTjuNNnsAMn/9','levanx@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(22,'phamthiy','aO3MIAzh+nIoaTFdTeO7+NvTxc49yXool/LtuoCotmLQcflOyJeRr/2uMa4kEaT4','phamthiy@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(23,'hoangvanz','icGz13OE6CBuU3KNNikvr8DwIB2HMIQsTZFjMNBu3qam11BN5Ku9HpB9GSLQFSv4','hoangvanz@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(24,'vuthia1','E96whQV/7NwxWJOgGxnh7RjwnR+jTTdQ8TL6C/mILMdyCanThLZRjHTdLXOvbN5T','vuthia1@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(25,'dovanb2','TX9X/kUHMut59bcsTx/7IJfyY7Tx7i8bUuO1jqlivasyBxWP99eRp/Km6uQn4aJx','dovanb2@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(26,'ngothic3','lH/LlhuXM41PnKo1G0Vbi8HxXvy946C+lOvBCusaaXPBIQQplMs/LeThD2wgaEck','ngothic3@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(27,'buivand4','sn06VHZ/O3M8oXzl5Lun/7wlTR+0FJm2g8TyJizoaRjpFtISfdQrVdC7hBzrEl6u','buivand4@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(28,'lydange5','5jn4xVcT5n5LR3glsGJaKUAY6EIc7nVigMf+7oZy0JUL718YhfmJXzev46Fnctlt','lydange5@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(29,'duongvanf6','rp0NlB/0AE02nYE9BqqCgbzNnbBsCo42pFg/VcsfEawQTQPJDbc+PvdL3euC6AQq','duongvanf6@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(30,'truongthig7','5dXhW+ZHHIwDOhNwTHodZz7Gk4MpAFREZoX3MT2jt+32wPUxkxwKu3uT0Q9MBMPv','truongthig7@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(31,'dangvanh8','m7HMdHqjMwROnrgDXePmhogn9tmdwXwL8ijxcNhVU7IaKP2ox5+BSjo58WXC57st','dangvanh8@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(32,'nguyenthii9','HMSo3Lx0OxLrRfpbLLIsecEFwcWz6sbGZpYgFn4LcEIHPNP4WVSxZNZPwXtP0oFz','nguyenthii9@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(33,'phanvank10','lDLMP9w2F57HO1HgUYRYSe/zVq4dYha2R8zj4iClOJpOXEeCDP/c0cbxvDGK4VrE','phanvank10@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(34,'vothil11','7374o1uthpRSx7+jck8nxHzkmFLf+Ga76jx/+E2j7XH4Q+yGsNGE/SJS1UztGdNI','vothil11@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(35,'dinhvanm12','GYaZenDDVw6lPGuYmYnJaLH49jPIU8uKvFBYWf6l3Im3zoPvc20D85ur7Gn+mmbQ','dinhvanm12@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(36,'maithin13','pHU+xqwQ+7KVx0ytIT1NP06Qo9ZOoXczfDwX8fdcWuJEvqYUKD2EijosENqKX58/','maithin13@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(37,'nguyenvano14','lubabAGFqvI/+aBS02l7Fr1VjCOlANzagMKhDS3xjLB69bHNgE+CjT3u1/y90Yt6','nguyenvano14@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(38,'tranthip15','OohnuOUQTPEhRM6fESRBgQpf06VSk5dXZz9cEF1Vg1GKD0Y4PoC09U8TJdeQabkC','tranthip15@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(39,'levanq16','LpL2rcYG3nPyG7Ni7jJNot7Qy/V8b64fJ2kF47qMz9JTnknnV08HMbj0ubsEsaYM','levanq16@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(40,'phamthir17','FZYPlK+fyG0NdsyJg1NI0IaHWZ1+zvWKFrNTi+FmkgIeEGsj48Ee9zfLAvPnY8Lg','phamthir17@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(41,'hoangvans18','CaMRc9Err3VUQ5JdeBKMZ20ydBTT8SKocA+rS5P1r1HXp9I1GPOZaPuhYLKAB6D9','hoangvans18@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(42,'vuthit19','vBULBQ5z9yKo6p7FpOQKER0g8YNvtGx3IQ75zsZLlqfKb2yIr4WFycV9KQp9Y6fs','vuthit19@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(43,'dovanu20','mx8JLYYeK92WmvDEmg+jjL5i/RRGVCxo0emUStOQ+cqBblN5/91e8b7Z6X8WvQWp','dovanu20@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(44,'ngothiv21','CJ7a+kjSd3SSTKkdmLARumMxKYQx7PEUorJnCWDuhSpDdtQv0Q+cKe0YK4ToeGBF','ngothiv21@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(45,'buivanw22','8Xgt54dCyevbdcInv4azmn6L2W2erkdRM4ajYu8n9xR3JiM3/PeodpVq87SfFqLs','buivanw22@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(46,'lydangx23','llQEaSAIWBKbjX4aTX72Vxi1kIJt82pJK96TG5wuWoctyYgVebK94NBq2CqM1Mlq','lydangx23@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(47,'duongvany24','xyTx/uIvGqeE8LLAH8SvgJDvdeM8Jza7mwLea3C/jHuvFEJPAREEQquhumKwtLQT','duongvany24@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(48,'truongthiz25','JAvLwvWZm8ZDb6PRBXozK6LXtfRiVk05bYaekIcVauKcrf9QltapYH83A9IFakb6','truongthiz25@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(49,'dangvana26','MEPMAPlr2X2tL8OeBqlBzSmlialkqFQEMTsHjlbwspy83iXO8V2AhpQqHTy9AsmN','dangvana26@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',2),(50,'nguyenthib27','3kf9KGIMCsDjrkmsN64/gn0XVCQvcGbIiL/7qwcRjaiKLcXogFhUStwcL9ZLPcNj','nguyenthib27@gmail.com',NULL,NULL,1,'2026-09-13 19:07:07',3),(51,'admin','deUg0U7q0KP5sNxx9+NhVYu9Vb8jz38WQIrhbrQWuiXDTeEskQU1Zb74yErJrdc3','admin@fashionstore.vn',NULL,NULL,1,'2026-09-13 19:07:07',1),(52,'triprozx','JwIMOx3LwTgirGbv9F1uq2+C5LNK/ZWSl3uKVAGrSt3tWVmdwznp4drpF1JWZKB3','triprozx@gmail.com',NULL,NULL,1,'2026-10-25 15:43:50',3),(53,'triprozx3',NULL,'triprozx3@gmail.com','102608787999183401719','https://lh3.googleusercontent.com/a/ACg8ocLrJRfxzZnwYVwuZ9ar6p27UPL9s-w9-5TMXRtTMAxBw9J_UQ=s96-c',1,'2026-11-29 14:44:08',3);
/*!40000 ALTER TABLE `Customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_09_13_000001_create_roles_table',1),(2,'2026_09_13_000002_create_customers_table',1),(3,'2026_09_13_000003_create_customer_profile_table',1),(4,'2026_09_13_000004_create_category_groups_table',1),(5,'2026_09_13_000005_create_categories_table',1),(6,'2026_09_13_000006_create_products_table',1),(7,'2026_09_13_000007_create_colors_table',1),(8,'2026_09_13_000008_create_sizes_table',1),(9,'2026_09_13_000009_create_product_variants_table',1),(10,'2026_09_13_000010_create_product_images_table',1),(11,'2026_09_13_000011_create_orders_table',1),(12,'2026_09_13_000012_create_order_details_table',1),(13,'2026_09_13_000013_create_order_status_history_table',1),(14,'2026_09_13_000014_create_carts_table',1),(15,'2026_09_13_000015_create_cart_items_table',1),(16,'2026_11_29_000001_add_google_login_to_customers_table',2),(17,'2026_12_02_000001_add_payment_info_to_orders_table',3);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `OrderDetails`
--

DROP TABLE IF EXISTS `OrderDetails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `OrderDetails` (
  `OrderDetailID` int unsigned NOT NULL AUTO_INCREMENT,
  `OrderID` int unsigned DEFAULT NULL,
  `VariantID` int unsigned DEFAULT NULL,
  `Quantity` int NOT NULL,
  `Price` decimal(18,2) NOT NULL,
  `DiscountPercent` decimal(5,2) DEFAULT '0.00',
  PRIMARY KEY (`OrderDetailID`),
  KEY `orderdetails_orderid_foreign` (`OrderID`),
  KEY `orderdetails_variantid_foreign` (`VariantID`),
  CONSTRAINT `orderdetails_orderid_foreign` FOREIGN KEY (`OrderID`) REFERENCES `Orders` (`OrderID`) ON DELETE CASCADE,
  CONSTRAINT `orderdetails_variantid_foreign` FOREIGN KEY (`VariantID`) REFERENCES `ProductVariants` (`VariantID`)
) ENGINE=InnoDB AUTO_INCREMENT=130 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `OrderDetails`
--

LOCK TABLES `OrderDetails` WRITE;
/*!40000 ALTER TABLE `OrderDetails` DISABLE KEYS */;
INSERT INTO `OrderDetails` VALUES (1,1,1,2,199000.00,0.00),(2,1,25,1,199000.00,0.00),(3,2,32,1,399000.00,10.00),(4,2,49,1,599000.00,15.00),(5,3,62,1,459000.00,0.00),(6,3,117,1,199000.00,0.00),(7,3,150,1,519000.00,20.00),(8,4,7,2,199000.00,0.00),(9,4,95,1,499000.00,20.00),(10,4,80,1,279000.00,5.00),(11,5,101,1,499000.00,20.00),(12,5,109,1,429000.00,10.00),(13,6,30,1,399000.00,10.00),(14,7,42,1,599000.00,15.00),(15,7,68,1,459000.00,0.00),(16,8,96,1,499000.00,20.00),(17,8,119,1,199000.00,0.00),(18,9,32,1,399000.00,10.00),(19,9,96,1,499000.00,20.00),(20,9,80,1,279000.00,5.00),(21,10,117,1,159000.00,0.00),(22,10,139,1,399000.00,10.00),(23,11,43,1,599000.00,15.00),(24,11,85,1,279000.00,5.00),(25,12,63,1,459000.00,0.00),(26,12,96,1,499000.00,20.00),(27,12,110,1,429000.00,10.00),(28,13,106,1,649000.00,20.00),(29,13,125,1,349000.00,10.00),(30,14,2,2,199000.00,0.00),(31,14,96,1,499000.00,20.00),(32,14,127,1,189000.00,5.00),(33,15,97,1,499000.00,20.00),(34,15,110,1,429000.00,10.00),(35,16,43,1,599000.00,15.00),(36,16,63,1,459000.00,0.00),(37,16,110,1,429000.00,10.00),(38,17,32,1,399000.00,10.00),(39,17,96,1,499000.00,20.00),(40,17,119,1,189000.00,5.00),(41,18,106,1,649000.00,20.00),(42,18,125,1,349000.00,10.00),(43,19,43,1,599000.00,15.00),(44,19,96,1,499000.00,20.00),(45,19,127,1,189000.00,5.00),(46,20,117,1,159000.00,0.00),(47,20,139,1,399000.00,10.00),(48,21,32,1,399000.00,10.00),(49,21,96,1,499000.00,20.00),(50,21,80,1,279000.00,5.00),(51,22,43,1,599000.00,15.00),(52,22,63,1,459000.00,0.00),(53,22,96,1,499000.00,20.00),(54,23,106,1,649000.00,20.00),(55,23,125,1,349000.00,10.00),(56,24,2,2,199000.00,0.00),(57,24,96,1,499000.00,20.00),(58,24,127,1,189000.00,5.00),(59,25,97,1,499000.00,20.00),(60,25,110,1,429000.00,10.00),(61,26,43,1,599000.00,15.00),(62,26,96,1,499000.00,20.00),(63,26,119,1,189000.00,5.00),(64,27,32,1,399000.00,10.00),(65,27,96,1,499000.00,20.00),(66,27,80,1,279000.00,5.00),(67,28,106,1,649000.00,20.00),(68,28,125,1,349000.00,10.00),(69,29,43,1,599000.00,15.00),(70,29,96,1,499000.00,20.00),(71,29,127,1,189000.00,5.00),(72,30,117,1,159000.00,0.00),(73,30,139,1,399000.00,10.00),(74,31,43,1,599000.00,15.00),(75,31,63,1,459000.00,0.00),(76,31,96,1,499000.00,20.00),(77,32,32,1,399000.00,10.00),(78,32,96,1,499000.00,20.00),(79,32,119,1,189000.00,5.00),(80,33,2,2,199000.00,0.00),(81,33,96,1,499000.00,20.00),(82,33,80,1,279000.00,5.00),(83,34,97,1,499000.00,20.00),(84,34,110,1,429000.00,10.00),(85,35,43,1,599000.00,15.00),(86,35,96,1,499000.00,20.00),(87,35,127,1,189000.00,5.00),(88,36,32,1,399000.00,10.00),(89,36,96,1,499000.00,20.00),(90,36,80,1,279000.00,5.00),(91,37,43,1,599000.00,15.00),(92,37,63,1,459000.00,0.00),(93,37,96,1,499000.00,20.00),(94,38,106,1,649000.00,20.00),(95,38,125,1,349000.00,10.00),(96,39,32,1,399000.00,10.00),(97,39,96,1,499000.00,20.00),(98,39,119,1,189000.00,5.00),(99,40,43,1,599000.00,15.00),(100,40,96,1,499000.00,20.00),(101,40,127,1,189000.00,5.00),(102,41,2,2,199000.00,0.00),(103,41,96,1,499000.00,20.00),(104,41,80,1,279000.00,5.00),(105,42,43,1,599000.00,15.00),(106,42,63,1,459000.00,0.00),(107,42,96,1,499000.00,20.00),(108,43,97,1,499000.00,20.00),(109,43,110,1,429000.00,10.00),(110,44,32,1,399000.00,10.00),(111,44,96,1,499000.00,20.00),(112,44,119,1,189000.00,5.00),(113,45,43,1,599000.00,15.00),(114,45,96,1,499000.00,20.00),(115,45,127,1,189000.00,5.00),(116,46,117,1,159000.00,0.00),(117,46,139,1,399000.00,10.00),(118,47,32,1,399000.00,10.00),(119,47,49,1,599000.00,15.00),(120,48,30,1,399000.00,10.00),(121,49,101,1,499000.00,20.00),(122,49,109,1,429000.00,10.00),(123,50,42,1,599000.00,15.00),(124,50,68,1,459000.00,0.00),(125,51,1,2,199000.00,0.00),(126,51,2,1,199000.00,0.00),(127,52,2,1,199000.00,0.00),(128,53,33,2,399000.00,0.00),(129,53,54,1,599000.00,0.00);
/*!40000 ALTER TABLE `OrderDetails` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Orders`
--

DROP TABLE IF EXISTS `Orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Orders` (
  `OrderID` int unsigned NOT NULL AUTO_INCREMENT,
  `CustomerID` int unsigned DEFAULT NULL,
  `OrderDate` datetime DEFAULT CURRENT_TIMESTAMP,
  `Status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `FullName` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `PhoneNumber` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ShippingAddress` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `TotalAmount` decimal(18,2) NOT NULL,
  `PaymentMethod` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `PaymentStatus` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unpaid',
  `PaidAt` datetime DEFAULT NULL,
  `TransactionCode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ShippingMethod` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Standard',
  `ShippingFee` decimal(18,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`OrderID`),
  KEY `orders_customerid_foreign` (`CustomerID`),
  CONSTRAINT `orders_customerid_foreign` FOREIGN KEY (`CustomerID`) REFERENCES `Customers` (`CustomerID`),
  CONSTRAINT `CK_Orders_ShippingFee_NonNegative` CHECK ((`ShippingFee` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Orders`
--

LOCK TABLES `Orders` WRITE;
/*!40000 ALTER TABLE `Orders` DISABLE KEYS */;
INSERT INTO `Orders` VALUES (1,1,'2024-11-28 00:00:00','Pending','Bùi Thị An','0733218196','123 Nguyễn Huệ, Q1, HCM',597000.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(2,5,'2024-11-29 00:00:00','Pending','Nguyễn Văn Cường','0338908386','654 Lý Thường Kiệt, Q10, HCM',868250.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(3,12,'2024-11-29 00:00:00','Pending','Phạm Anh Yến','0702654235','963 Lê Văn Sỹ, Q3, HCM',1073200.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(4,18,'2024-11-30 00:00:00','Pending','Trần Thị Quân','0955940781','468 Nguyễn Đình Chiểu, Q3, HCM',1062250.00,'Ví MoMo','Unpaid',NULL,NULL,'Standard',0.00),(5,25,'2024-11-30 00:00:00','Pending','Dương Quốc Cường','0795931034','468 Nguyễn Văn Linh, Thanh Khê, Đà Nẵng',785300.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(6,30,'2024-12-01 00:00:00','Pending','Trần Tuấn Linh','0964752553','123 Lê Văn Việt, Q9, HCM',359100.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(7,35,'2024-12-01 00:00:00','Completed','Bùi Đức Thắng','0992832764','678 Nguyễn Văn Cừ, Long Biên, Hà Nội',968150.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(8,40,'2024-12-01 00:00:00','Processing','Dương Kim Thắng','0350305641','223 Láng Hạ, Đống Đa, Hà Nội',598200.00,'Ví ZaloPay','Unpaid',NULL,NULL,'Standard',0.00),(9,45,'2024-12-02 00:00:00','Completed','Phạm Xuân Yến','0737672423','778 Lê Trọng Tấn, Thanh Xuân, Hà Nội',1023350.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(10,48,'2024-12-02 00:00:00','Shipped','Đỗ Bảo Vân','0796965328','111 Tôn Đức Thắng, Liên Chiểu, Đà Nẵng',518100.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(11,2,'2024-11-25 00:00:00','Processing','Vũ Thị Việt','0912269166','456 Lê Lợi, Q3, HCM',774200.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(12,7,'2024-11-26 00:00:00','Processing','Đặng Anh Uyên','0780184514','147 Điện Biên Phủ, Ba Đình, Hà Nội',1244300.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(13,13,'2024-11-26 00:00:00','Processing','Phan Minh Thảo','0948281489','159 Hoàng Diệu, Hải Châu, Đà Nẵng',833300.00,'Ví MoMo','Unpaid',NULL,NULL,'Standard',0.00),(14,20,'2024-11-27 00:00:00','Processing','Phạm Minh Phúc','0388095701','579 Nam Kỳ Khởi Nghĩa, Q3, HCM',976750.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(15,27,'2024-11-27 00:00:00','Processing','Dương Thanh Nam','0303911718','680 Phan Đăng Lưu, Bình Thạnh, HCM',785300.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(16,32,'2024-11-28 00:00:00','Processing','Hồ Minh Hà','0882489638','345 Võ Văn Ngân, Thủ Đức, HCM',1354250.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(17,38,'2024-11-28 00:00:00','Processing','Hồ Phương Thắng','0346578713','901 Trần Duy Hưng, Cầu Giấy, Hà Nội',937850.00,'Ví VNPay','Unpaid',NULL,NULL,'Standard',0.00),(18,42,'2024-11-29 00:00:00','Processing','Phạm Thị Oanh','0998393010','445 Minh Khai, Hai Bà Trưng, Hà Nội',833300.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(19,46,'2024-11-29 00:00:00','Processing','Phạm Thị Bình','0718347382','889 Tôn Thất Tùng, Đống Đa, Hà Nội',1087900.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(20,50,'2024-11-30 00:00:00','Shipped','Đỗ Xuân Yến','0837631165','333 Lê Lợi, Thanh Khê, Đà Nẵng',518100.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(21,3,'2024-11-22 00:00:00','Shipped','Phan Quốc Thảo','0910651333','789 Hai Bà Trưng, Hoàn Kiếm, Hà Nội',1023350.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(22,8,'2024-11-23 00:00:00','Shipped','Võ Anh Hà','0824731781','258 Cách Mạng Tháng 8, Q3, HCM',1367350.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(23,14,'2024-11-23 00:00:00','Shipped','Nguyễn Kim Vân','0913267736','357 Trường Chinh, Đống Đa, Hà Nội',833300.00,'Ví MoMo','Unpaid',NULL,NULL,'Standard',0.00),(24,21,'2024-11-24 00:00:00','Shipped','Dương Văn Hương','0806474687','802 Lý Tự Trọng, Q1, HCM',976750.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(25,28,'2024-11-24 00:00:00','Shipped','Lê Hoàng Nam','0309805009','791 Nguyễn Oanh, Gò Vấp, HCM',785300.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(26,33,'2024-11-25 00:00:00','Shipped','Vũ Bảo Uyên','0308121913','456 Tô Ngọc Vân, Tây Hồ, Hà Nội',1087900.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(27,39,'2024-11-25 00:00:00','Shipped','Phan Thị Yến','0399091699','112 Nguyễn Chí Thanh, Đống Đa, Hà Nội',1023350.00,'Ví ZaloPay','Unpaid',NULL,NULL,'Standard',0.00),(28,43,'2024-11-26 00:00:00','Shipped','Võ Thanh Mai','0353462475','556 Nguyễn Xiển, Thanh Xuân, Hà Nội',833300.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(29,47,'2024-11-26 00:00:00','Shipped','Dương Hữu Cường','0979911838','990 Nguyễn Lương Bằng, Liên Chiểu, Đà Nẵng',1087900.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(30,49,'2024-11-27 00:00:00','Shipped','Hoàng Minh Phúc','0935427849','222 Ngô Quyền, Sơn Trà, Đà Nẵng',518100.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(31,4,'2024-11-15 00:00:00','Completed','Hồ Kim Uyên','0984124118','321 Trần Hưng Đạo, Hải Châu, Đà Nẵng',1367350.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(32,6,'2024-11-16 00:00:00','Completed','Bùi Thị An','0314332181','987 Nguyễn Trãi, Q5, HCM',937850.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(33,9,'2024-11-17 00:00:00','Completed','Đặng Quốc Bình','0331338908','369 Võ Văn Tần, Q3, HCM',1062250.00,'Ví MoMo','Unpaid',NULL,NULL,'Standard',0.00),(34,10,'2024-11-17 00:00:00','Completed','Phạm Đức Việt','0883794026','741 Phan Xích Long, Phú Nhuận, HCM',785300.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(35,11,'2024-11-18 00:00:00','Completed','Huỳnh Anh Hà','0835116155','852 Nguyễn Thị Minh Khai, Q1, HCM',1087900.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(36,15,'2024-11-18 00:00:00','Completed','Đặng Anh Bình','0317816184','753 Xô Viết Nghệ Tĩnh, Bình Thạnh, HCM',1023350.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(37,16,'2024-11-19 00:00:00','Completed','Dương Hữu Quân','0973103413','951 Cộng Hòa, Tân Bình, HCM',1367350.00,'Ví VNPay','Unpaid',NULL,NULL,'Standard',0.00),(38,17,'2024-11-19 00:00:00','Completed','Dương Thị Thảo','0857525534','246 Hoàng Văn Thụ, Tân Bình, HCM',833300.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(39,22,'2024-11-20 00:00:00','Completed','Đỗ Hữu Cường','0982832764','913 Hai Bà Trưng, Hoàn Kiếm, Hà Nội',937850.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(40,23,'2024-11-20 00:00:00','Completed','Bùi Đức Việt','0845030564','246 Trần Phú, Hải Châu, Đà Nẵng',1087900.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(41,24,'2024-11-21 00:00:00','Completed','Trần Hoàng Phúc','0837672423','357 Lê Duẩn, Hải Châu, Đà Nẵng',1062250.00,'Ví MoMo','Unpaid',NULL,NULL,'Standard',0.00),(42,26,'2024-11-21 00:00:00','Completed','Đỗ Kim Việt','0859696532','579 Điện Biên Phủ, Bình Thạnh, HCM',1367350.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(43,29,'2024-11-22 00:00:00','Completed','Võ Bảo Cường','0701226916','902 Quang Trung, Gò Vấp, HCM',785300.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(44,31,'2024-11-22 00:00:00','Completed','Phan Xuân Vân','0904801845','234 Kha Vạn Cân, Thủ Đức, HCM',937850.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(45,34,'2024-11-23 00:00:00','Completed','Trần Anh Uyên','0787048281','567 Âu Cơ, Tây Hồ, Hà Nội',1087900.00,'Ví ZaloPay','Unpaid',NULL,NULL,'Standard',0.00),(46,19,'2024-11-26 00:00:00','Cancelled','Dương Hữu Oanh','0358932528','135 Pasteur, Q1, HCM',518100.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(47,36,'2024-11-27 00:00:00','Cancelled','Hồ Kim An','0985701543','789 Phạm Văn Đồng, Bắc Từ Liêm, Hà Nội',868250.00,'Chuyển khoản','Unpaid',NULL,NULL,'Standard',0.00),(48,37,'2024-11-27 00:00:00','Cancelled','Nguyễn Hoàng Cường','0797182278','890 Xuân Thủy, Cầu Giấy, Hà Nội',359100.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(49,41,'2024-11-28 00:00:00','Cancelled','Lê Anh Thắng','0986383465','334 Giải Phóng, Hai Bà Trưng, Hà Nội',785300.00,'Ví MoMo','Unpaid',NULL,NULL,'Standard',0.00),(50,44,'2024-11-29 00:00:00','Cancelled','Vũ Kim Vân','0773315098','667 Khuất Duy Tiến, Thanh Xuân, Hà Nội',968150.00,'COD','Unpaid',NULL,NULL,'Standard',0.00),(51,1,'2026-09-20 14:24:27','Completed','Nguyễn Văn A','0901234567','123 Nguyễn Huệ, Quận 1, Hồ Chí Minh',617000.00,'COD','Unpaid',NULL,NULL,'Standard',20000.00),(52,52,'2026-10-25 15:51:39','Pending','Tri Nguyen Minh','0704841059','140 Lê Trọng Tấn, Quận Tân Phú, Hồ Chí Minh',219000.00,'COD','Unpaid',NULL,NULL,'Standard',20000.00),(53,53,'2026-12-02 15:54:06','Pending','Nguyễn Minh Trí','0704841059','140 Lê Trọng Tấn, Quận Tân Phú, Hồ Chí Minh',1417000.00,'BankTransfer','Paid','2026-12-02 15:54:06','SIM20261202-000053-I37RKM','Standard',20000.00);
/*!40000 ALTER TABLE `Orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `OrderStatusHistory`
--

DROP TABLE IF EXISTS `OrderStatusHistory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `OrderStatusHistory` (
  `HistoryID` int unsigned NOT NULL AUTO_INCREMENT,
  `OrderID` int unsigned NOT NULL,
  `OldStatus` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `NewStatus` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ChangedBy` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'System',
  `ChangedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`HistoryID`),
  KEY `orderstatushistory_orderid_foreign` (`OrderID`),
  CONSTRAINT `orderstatushistory_orderid_foreign` FOREIGN KEY (`OrderID`) REFERENCES `Orders` (`OrderID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `OrderStatusHistory`
--

LOCK TABLES `OrderStatusHistory` WRITE;
/*!40000 ALTER TABLE `OrderStatusHistory` DISABLE KEYS */;
INSERT INTO `OrderStatusHistory` VALUES (1,51,NULL,'Pending','nguyenvana','2026-09-20 14:24:27','Order created'),(2,10,'Pending','Processing','admin','2026-09-20 14:32:02',NULL),(3,51,'Pending','Processing','admin','2026-09-20 14:32:53',NULL),(4,51,'Processing','Shipped','admin','2026-09-20 14:49:18',NULL),(5,51,'Shipped','Completed','admin','2026-09-20 14:49:26',NULL),(6,10,'Processing','Shipped','admin','2026-09-20 14:49:32',NULL),(7,8,'Pending','Processing','admin','2026-09-20 14:49:49',NULL),(8,9,'Pending','Processing','admin','2026-09-20 14:50:08',NULL),(9,9,'Processing','Shipped','admin','2026-09-20 14:50:47',NULL),(10,9,'Shipped','Completed','admin','2026-09-20 14:50:55',NULL),(11,7,'Pending','Processing','admin','2026-09-20 14:51:08',NULL),(12,7,'Processing','Shipped','admin','2026-09-20 14:51:15',NULL),(13,7,'Shipped','Completed','admin','2026-09-20 14:51:28',NULL),(14,20,'Processing','Shipped','admin','2026-09-20 14:52:48',NULL),(15,52,NULL,'Pending','triprozx','2026-10-25 15:51:39','Order created'),(16,53,NULL,'Pending','triprozx3','2026-12-02 15:54:06','Order created');
/*!40000 ALTER TABLE `OrderStatusHistory` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ProductImages`
--

DROP TABLE IF EXISTS `ProductImages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ProductImages` (
  `ImageID` int unsigned NOT NULL AUTO_INCREMENT,
  `ProductID` int unsigned NOT NULL,
  `ImageUrl` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `IsPrimary` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`ImageID`),
  KEY `productimages_productid_foreign` (`ProductID`),
  CONSTRAINT `productimages_productid_foreign` FOREIGN KEY (`ProductID`) REFERENCES `Products` (`ProductID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ProductImages`
--

LOCK TABLES `ProductImages` WRITE;
/*!40000 ALTER TABLE `ProductImages` DISABLE KEYS */;
INSERT INTO `ProductImages` VALUES (1,1,'product_001.jpg',1),(2,1,'product_002.jpg',0),(3,1,'product_003.jpg',0),(4,2,'product_004.jpg',1),(5,2,'product_005.jpg',0),(6,2,'product_006.jpg',0),(7,3,'product_007.jpg',1),(8,3,'product_008.jpg',0),(9,3,'product_009.jpg',0),(10,4,'product_010.jpg',1),(11,4,'product_011.jpg',0),(12,4,'product_012.jpg',0),(13,5,'product_013.jpg',1),(14,5,'product_014.jpg',0),(15,5,'product_015.jpg',0),(16,6,'product_016.jpg',1),(17,6,'product_017.jpg',0),(18,6,'product_018.jpg',0),(19,7,'product_019.jpg',1),(20,7,'product_020.jpg',0),(21,7,'product_021.jpg',0),(22,8,'product_022.jpg',1),(23,8,'product_023.jpg',0),(24,8,'product_024.jpg',0),(25,9,'product_025.jpg',1),(26,9,'product_026.jpg',0),(27,9,'product_027.jpg',0),(28,10,'product_028.jpg',1),(29,10,'product_029.jpg',0),(30,10,'product_030.jpg',0),(31,11,'product_031.jpg',1),(32,11,'product_032.jpg',0),(33,11,'product_033.jpg',0),(34,12,'product_034.jpg',1),(35,12,'product_035.jpg',0),(36,12,'product_036.jpg',0),(37,13,'product_037.jpg',1),(38,13,'product_038.jpg',0),(39,13,'product_039.jpg',0),(40,14,'product_040.jpg',1),(41,14,'product_041.jpg',0),(42,14,'product_042.jpg',0),(43,15,'product_043.jpg',1),(44,15,'product_044.jpg',0),(45,15,'product_045.jpg',0),(46,16,'product_046.jpg',1),(47,16,'product_047.jpg',0),(48,16,'product_048.jpg',0),(49,17,'product_049.jpg',1),(50,17,'product_050.jpg',0),(51,17,'product_051.jpg',0),(52,18,'product_052.jpg',1),(53,18,'product_053.jpg',0),(54,18,'product_054.jpg',0),(55,19,'product_055.jpg',1),(56,19,'product_056.jpg',0),(57,19,'product_057.jpg',0),(58,20,'product_058.jpg',1),(59,20,'product_059.jpg',0),(60,20,'product_060.jpg',0);
/*!40000 ALTER TABLE `ProductImages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Products`
--

DROP TABLE IF EXISTS `Products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Products` (
  `ProductID` int unsigned NOT NULL AUTO_INCREMENT,
  `ProductName` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Description` longtext COLLATE utf8mb4_unicode_ci,
  `BasePrice` decimal(18,2) NOT NULL,
  `DiscountPercent` decimal(5,2) DEFAULT '0.00',
  `CategoryID` int unsigned DEFAULT NULL,
  `IsActive` tinyint(1) DEFAULT '1',
  `CreatedAt` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ProductID`),
  KEY `products_categoryid_foreign` (`CategoryID`),
  CONSTRAINT `products_categoryid_foreign` FOREIGN KEY (`CategoryID`) REFERENCES `Categories` (`CategoryID`),
  CONSTRAINT `CK_Products_DiscountPercent` CHECK (((`DiscountPercent` >= 0) and (`DiscountPercent` <= 100)))
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Products`
--

LOCK TABLES `Products` WRITE;
/*!40000 ALTER TABLE `Products` DISABLE KEYS */;
INSERT INTO `Products` VALUES (1,'Áo Thun Nam Basic','Áo thun cotton 100% form regular fit',199000.00,0.00,1,1,'2026-09-13 19:07:07'),(2,'Áo Sơ Mi Nam Oxford','Áo sơ mi vải oxford cao cấp',399000.00,10.00,2,1,'2026-09-13 19:07:07'),(3,'Áo Khoác Dù Nam','Áo khoác dù chống nước, chống gió',599000.00,15.00,3,1,'2026-09-13 19:07:07'),(4,'Áo Hoodie Nam','Áo hoodie nỉ bông basic',459000.00,0.00,4,1,'2026-09-13 19:07:07'),(5,'Áo Thun Nam Polo','Áo thun polo phối viền',279000.00,5.00,1,1,'2026-09-13 19:07:07'),(6,'Quần Jean Nam Slim Fit','Quần jean co giãn form slim',499000.00,20.00,5,1,'2026-09-13 19:07:07'),(7,'Quần Kaki Nam','Quần kaki vải Hàn Quốc',429000.00,10.00,6,1,'2026-09-13 19:07:07'),(8,'Quần Short Jean Nam','Quần short jean dáng suông',299000.00,0.00,7,1,'2026-09-13 19:07:07'),(9,'Quần Jean Nam Baggy','Quần jean form rộng thời trang',549000.00,15.00,5,1,'2026-09-13 19:07:07'),(10,'Quần Kaki Short Nam','Quần short kaki đi biển',259000.00,0.00,7,1,'2026-09-13 19:07:07'),(11,'Áo Thun Nữ Croptop','Áo thun croptop form ôm',159000.00,0.00,8,1,'2026-09-13 19:07:07'),(12,'Áo Sơ Mi Nữ','Áo sơ mi nữ công sở',349000.00,10.00,9,1,'2026-09-13 19:07:07'),(13,'Áo Khoác Denim Nữ','Áo khoác jean nữ oversize',649000.00,20.00,10,1,'2026-09-13 19:07:07'),(14,'Áo Hoodie Nữ','Áo hoodie nữ form rộng',429000.00,0.00,11,1,'2026-09-13 19:07:07'),(15,'Áo Thun Nữ Basic','Áo thun nữ cotton 100%',189000.00,5.00,8,1,'2026-09-13 19:07:07'),(16,'Quần Jean Nữ Skinny','Quần jean nữ ôm body',459000.00,15.00,12,1,'2026-09-13 19:07:07'),(17,'Quần Kaki Nữ','Quần kaki nữ lưng cao',399000.00,10.00,13,1,'2026-09-13 19:07:07'),(18,'Quần Short Jean Nữ','Quần short jean lưng cao',279000.00,0.00,14,1,'2026-09-13 19:07:07'),(19,'Quần Jean Nữ Baggy','Quần jean nữ form rộng',519000.00,20.00,12,1,'2026-09-13 19:07:07'),(20,'Quần Short Kaki Nữ','Quần short kaki nữ thể thao',239000.00,0.00,14,1,'2026-09-13 19:07:07');
/*!40000 ALTER TABLE `Products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ProductVariants`
--

DROP TABLE IF EXISTS `ProductVariants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ProductVariants` (
  `VariantID` int unsigned NOT NULL AUTO_INCREMENT,
  `ProductID` int unsigned NOT NULL,
  `ColorID` int unsigned NOT NULL,
  `SizeID` int unsigned NOT NULL,
  `SKU` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Stock` int NOT NULL DEFAULT '0',
  `Status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Available',
  PRIMARY KEY (`VariantID`),
  UNIQUE KEY `UQ_Product_Color_Size` (`ProductID`,`ColorID`,`SizeID`),
  UNIQUE KEY `productvariants_sku_unique` (`SKU`),
  KEY `productvariants_colorid_foreign` (`ColorID`),
  KEY `productvariants_sizeid_foreign` (`SizeID`),
  CONSTRAINT `productvariants_colorid_foreign` FOREIGN KEY (`ColorID`) REFERENCES `Colors` (`ColorID`),
  CONSTRAINT `productvariants_productid_foreign` FOREIGN KEY (`ProductID`) REFERENCES `Products` (`ProductID`) ON DELETE CASCADE,
  CONSTRAINT `productvariants_sizeid_foreign` FOREIGN KEY (`SizeID`) REFERENCES `Sizes` (`SizeID`)
) ENGINE=InnoDB AUTO_INCREMENT=251 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ProductVariants`
--

LOCK TABLES `ProductVariants` WRITE;
/*!40000 ALTER TABLE `ProductVariants` DISABLE KEYS */;
INSERT INTO `ProductVariants` VALUES (1,1,1,1,'P0001-0101',48,'Available'),(2,1,1,2,'P0001-0102',98,'Available'),(3,1,1,3,'P0001-0103',80,'Available'),(4,1,1,4,'P0001-0104',60,'Available'),(5,1,1,5,'P0001-0105',40,'Available'),(6,1,2,1,'P0001-0201',45,'Available'),(7,1,2,2,'P0001-0202',95,'Available'),(8,1,2,3,'P0001-0203',75,'Available'),(9,1,2,4,'P0001-0204',55,'Available'),(10,1,2,5,'P0001-0205',35,'Available'),(11,1,3,1,'P0001-0301',40,'Available'),(12,1,3,2,'P0001-0302',90,'Available'),(13,1,3,3,'P0001-0303',70,'Available'),(14,1,3,4,'P0001-0304',50,'Available'),(15,1,3,5,'P0001-0305',30,'Available'),(16,1,4,1,'P0001-0401',35,'Available'),(17,1,4,2,'P0001-0402',85,'Available'),(18,1,4,3,'P0001-0403',65,'Available'),(19,1,4,4,'P0001-0404',45,'Available'),(20,1,4,5,'P0001-0405',25,'Available'),(21,1,5,1,'P0001-0501',30,'Available'),(22,1,5,2,'P0001-0502',80,'Available'),(23,1,5,3,'P0001-0503',60,'Available'),(24,1,5,4,'P0001-0504',40,'Available'),(25,1,5,5,'P0001-0505',20,'Available'),(26,2,2,1,'P0002-0201',40,'Available'),(27,2,2,2,'P0002-0202',90,'Available'),(28,2,2,3,'P0002-0203',70,'Available'),(29,2,2,4,'P0002-0204',50,'Available'),(30,2,2,5,'P0002-0205',30,'Available'),(31,2,4,1,'P0002-0401',35,'Available'),(32,2,4,2,'P0002-0402',85,'Available'),(33,2,4,3,'P0002-0403',63,'Available'),(34,2,4,4,'P0002-0404',45,'Available'),(35,2,4,5,'P0002-0405',25,'Available'),(36,2,6,1,'P0002-0601',30,'Available'),(37,2,6,2,'P0002-0602',80,'Available'),(38,2,6,3,'P0002-0603',60,'Available'),(39,2,6,4,'P0002-0604',40,'Available'),(40,2,6,5,'P0002-0605',20,'Available'),(41,3,1,1,'P0003-0101',25,'Available'),(42,3,1,2,'P0003-0102',60,'Available'),(43,3,1,3,'P0003-0103',50,'Available'),(44,3,1,4,'P0003-0104',35,'Available'),(45,3,1,5,'P0003-0105',20,'Available'),(46,3,4,1,'P0003-0401',25,'Available'),(47,3,4,2,'P0003-0402',60,'Available'),(48,3,4,3,'P0003-0403',50,'Available'),(49,3,4,4,'P0003-0404',35,'Available'),(50,3,4,5,'P0003-0405',20,'Available'),(51,3,3,1,'P0003-0301',20,'Available'),(52,3,3,2,'P0003-0302',55,'Available'),(53,3,3,3,'P0003-0303',45,'Available'),(54,3,3,4,'P0003-0304',29,'Available'),(55,3,3,5,'P0003-0305',15,'Available'),(56,4,1,1,'P0004-0101',30,'Available'),(57,4,1,2,'P0004-0102',70,'Available'),(58,4,1,3,'P0004-0103',60,'Available'),(59,4,1,4,'P0004-0104',40,'Available'),(60,4,1,5,'P0004-0105',25,'Available'),(61,4,3,1,'P0004-0301',30,'Available'),(62,4,3,2,'P0004-0302',70,'Available'),(63,4,3,3,'P0004-0303',60,'Available'),(64,4,3,4,'P0004-0304',40,'Available'),(65,4,3,5,'P0004-0305',25,'Available'),(66,4,4,1,'P0004-0401',25,'Available'),(67,4,4,2,'P0004-0402',65,'Available'),(68,4,4,3,'P0004-0403',55,'Available'),(69,4,4,4,'P0004-0404',35,'Available'),(70,4,4,5,'P0004-0405',20,'Available'),(71,5,1,1,'P0005-0101',40,'Available'),(72,5,1,2,'P0005-0102',80,'Available'),(73,5,1,3,'P0005-0103',65,'Available'),(74,5,1,4,'P0005-0104',45,'Available'),(75,5,1,5,'P0005-0105',28,'Available'),(76,5,2,1,'P0005-0201',40,'Available'),(77,5,2,2,'P0005-0202',80,'Available'),(78,5,2,3,'P0005-0203',65,'Available'),(79,5,2,4,'P0005-0204',45,'Available'),(80,5,2,5,'P0005-0205',28,'Available'),(81,5,4,1,'P0005-0401',35,'Available'),(82,5,4,2,'P0005-0402',75,'Available'),(83,5,4,3,'P0005-0403',60,'Available'),(84,5,4,4,'P0005-0404',40,'Available'),(85,5,4,5,'P0005-0405',23,'Available'),(86,6,1,1,'P0006-0101',35,'Available'),(87,6,1,2,'P0006-0102',75,'Available'),(88,6,1,3,'P0006-0103',60,'Available'),(89,6,1,4,'P0006-0104',42,'Available'),(90,6,1,5,'P0006-0105',25,'Available'),(91,6,5,1,'P0006-0501',35,'Available'),(92,6,5,2,'P0006-0502',75,'Available'),(93,6,5,3,'P0006-0503',60,'Available'),(94,6,5,4,'P0006-0504',42,'Available'),(95,6,5,5,'P0006-0505',25,'Available'),(96,6,3,1,'P0006-0301',30,'Available'),(97,6,3,2,'P0006-0302',70,'Available'),(98,6,3,3,'P0006-0303',55,'Available'),(99,6,3,4,'P0006-0304',37,'Available'),(100,6,3,5,'P0006-0305',20,'Available'),(101,7,6,1,'P0007-0601',30,'Available'),(102,7,6,2,'P0007-0602',70,'Available'),(103,7,6,3,'P0007-0603',55,'Available'),(104,7,6,4,'P0007-0604',38,'Available'),(105,7,6,5,'P0007-0605',22,'Available'),(106,7,7,1,'P0007-0701',30,'Available'),(107,7,7,2,'P0007-0702',70,'Available'),(108,7,7,3,'P0007-0703',55,'Available'),(109,7,7,4,'P0007-0704',38,'Available'),(110,7,7,5,'P0007-0705',22,'Available'),(111,7,4,1,'P0007-0401',28,'Available'),(112,7,4,2,'P0007-0402',68,'Available'),(113,7,4,3,'P0007-0403',52,'Available'),(114,7,4,4,'P0007-0404',35,'Available'),(115,7,4,5,'P0007-0405',20,'Available'),(116,8,1,1,'P0008-0101',45,'Available'),(117,8,1,2,'P0008-0102',90,'Available'),(118,8,1,3,'P0008-0103',72,'Available'),(119,8,1,4,'P0008-0104',50,'Available'),(120,8,1,5,'P0008-0105',30,'Available'),(121,8,5,1,'P0008-0501',45,'Available'),(122,8,5,2,'P0008-0502',90,'Available'),(123,8,5,3,'P0008-0503',72,'Available'),(124,8,5,4,'P0008-0504',50,'Available'),(125,8,5,5,'P0008-0505',30,'Available'),(126,9,1,1,'P0009-0101',32,'Available'),(127,9,1,2,'P0009-0102',72,'Available'),(128,9,1,3,'P0009-0103',58,'Available'),(129,9,1,4,'P0009-0104',40,'Available'),(130,9,1,5,'P0009-0105',24,'Available'),(131,9,5,1,'P0009-0501',32,'Available'),(132,9,5,2,'P0009-0502',72,'Available'),(133,9,5,3,'P0009-0503',58,'Available'),(134,9,5,4,'P0009-0504',40,'Available'),(135,9,5,5,'P0009-0505',24,'Available'),(136,9,3,1,'P0009-0301',28,'Available'),(137,9,3,2,'P0009-0302',68,'Available'),(138,9,3,3,'P0009-0303',54,'Available'),(139,9,3,4,'P0009-0304',36,'Available'),(140,9,3,5,'P0009-0305',20,'Available'),(141,10,6,1,'P0010-0601',50,'Available'),(142,10,6,2,'P0010-0602',100,'Available'),(143,10,6,3,'P0010-0603',80,'Available'),(144,10,6,4,'P0010-0604',55,'Available'),(145,10,6,5,'P0010-0605',33,'Available'),(146,10,7,1,'P0010-0701',50,'Available'),(147,10,7,2,'P0010-0702',100,'Available'),(148,10,7,3,'P0010-0703',80,'Available'),(149,10,7,4,'P0010-0704',55,'Available'),(150,10,7,5,'P0010-0705',33,'Available'),(151,11,1,1,'P0011-0101',55,'Available'),(152,11,1,2,'P0011-0102',95,'Available'),(153,11,1,3,'P0011-0103',70,'Available'),(154,11,1,4,'P0011-0104',45,'Available'),(155,11,2,1,'P0011-0201',55,'Available'),(156,11,2,2,'P0011-0202',95,'Available'),(157,11,2,3,'P0011-0203',70,'Available'),(158,11,2,4,'P0011-0204',45,'Available'),(159,11,8,1,'P0011-0801',50,'Available'),(160,11,8,2,'P0011-0802',90,'Available'),(161,11,8,3,'P0011-0803',65,'Available'),(162,11,8,4,'P0011-0804',40,'Available'),(163,12,2,1,'P0012-0201',42,'Available'),(164,12,2,2,'P0012-0202',88,'Available'),(165,12,2,3,'P0012-0203',66,'Available'),(166,12,2,4,'P0012-0204',44,'Available'),(167,12,6,1,'P0012-0601',42,'Available'),(168,12,6,2,'P0012-0602',88,'Available'),(169,12,6,3,'P0012-0603',66,'Available'),(170,12,6,4,'P0012-0604',44,'Available'),(171,13,5,1,'P0013-0501',28,'Available'),(172,13,5,2,'P0013-0502',65,'Available'),(173,13,5,3,'P0013-0503',52,'Available'),(174,13,5,4,'P0013-0504',35,'Available'),(175,13,1,1,'P0013-0101',28,'Available'),(176,13,1,2,'P0013-0102',65,'Available'),(177,13,1,3,'P0013-0103',52,'Available'),(178,13,1,4,'P0013-0104',35,'Available'),(179,14,1,1,'P0014-0101',38,'Available'),(180,14,1,2,'P0014-0102',78,'Available'),(181,14,1,3,'P0014-0103',62,'Available'),(182,14,1,4,'P0014-0104',42,'Available'),(183,14,3,1,'P0014-0301',38,'Available'),(184,14,3,2,'P0014-0302',78,'Available'),(185,14,3,3,'P0014-0303',62,'Available'),(186,14,3,4,'P0014-0304',42,'Available'),(187,14,8,1,'P0014-0801',35,'Available'),(188,14,8,2,'P0014-0802',75,'Available'),(189,14,8,3,'P0014-0803',58,'Available'),(190,14,8,4,'P0014-0804',38,'Available'),(191,15,1,1,'P0015-0101',60,'Available'),(192,15,1,2,'P0015-0102',105,'Available'),(193,15,1,3,'P0015-0103',82,'Available'),(194,15,1,4,'P0015-0104',55,'Available'),(195,15,2,1,'P0015-0201',60,'Available'),(196,15,2,2,'P0015-0202',105,'Available'),(197,15,2,3,'P0015-0203',82,'Available'),(198,15,2,4,'P0015-0204',55,'Available'),(199,15,3,1,'P0015-0301',55,'Available'),(200,15,3,2,'P0015-0302',100,'Available'),(201,15,3,3,'P0015-0303',78,'Available'),(202,15,3,4,'P0015-0304',50,'Available'),(203,16,1,1,'P0016-0101',40,'Available'),(204,16,1,2,'P0016-0102',85,'Available'),(205,16,1,3,'P0016-0103',68,'Available'),(206,16,1,4,'P0016-0104',46,'Available'),(207,16,5,1,'P0016-0501',40,'Available'),(208,16,5,2,'P0016-0502',85,'Available'),(209,16,5,3,'P0016-0503',68,'Available'),(210,16,5,4,'P0016-0504',46,'Available'),(211,17,6,1,'P0017-0601',35,'Available'),(212,17,6,2,'P0017-0602',78,'Available'),(213,17,6,3,'P0017-0603',62,'Available'),(214,17,6,4,'P0017-0604',42,'Available'),(215,17,7,1,'P0017-0701',35,'Available'),(216,17,7,2,'P0017-0702',78,'Available'),(217,17,7,3,'P0017-0703',62,'Available'),(218,17,7,4,'P0017-0704',42,'Available'),(219,17,1,1,'P0017-0101',32,'Available'),(220,17,1,2,'P0017-0102',75,'Available'),(221,17,1,3,'P0017-0103',58,'Available'),(222,17,1,4,'P0017-0104',38,'Available'),(223,18,1,1,'P0018-0101',48,'Available'),(224,18,1,2,'P0018-0102',95,'Available'),(225,18,1,3,'P0018-0103',75,'Available'),(226,18,1,4,'P0018-0104',50,'Available'),(227,18,5,1,'P0018-0501',48,'Available'),(228,18,5,2,'P0018-0502',95,'Available'),(229,18,5,3,'P0018-0503',75,'Available'),(230,18,5,4,'P0018-0504',50,'Available'),(231,19,1,1,'P0019-0101',35,'Available'),(232,19,1,2,'P0019-0102',75,'Available'),(233,19,1,3,'P0019-0103',60,'Available'),(234,19,1,4,'P0019-0104',40,'Available'),(235,19,5,1,'P0019-0501',35,'Available'),(236,19,5,2,'P0019-0502',75,'Available'),(237,19,5,3,'P0019-0503',60,'Available'),(238,19,5,4,'P0019-0504',40,'Available'),(239,19,3,1,'P0019-0301',30,'Available'),(240,19,3,2,'P0019-0302',70,'Available'),(241,19,3,3,'P0019-0303',55,'Available'),(242,19,3,4,'P0019-0304',35,'Available'),(243,20,6,1,'P0020-0601',52,'Available'),(244,20,6,2,'P0020-0602',102,'Available'),(245,20,6,3,'P0020-0603',82,'Available'),(246,20,6,4,'P0020-0604',56,'Available'),(247,20,7,1,'P0020-0701',52,'Available'),(248,20,7,2,'P0020-0702',102,'Available'),(249,20,7,3,'P0020-0703',82,'Available'),(250,20,7,4,'P0020-0704',56,'Available');
/*!40000 ALTER TABLE `ProductVariants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Roles`
--

DROP TABLE IF EXISTS `Roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Roles` (
  `RoleID` int unsigned NOT NULL AUTO_INCREMENT,
  `RoleName` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`RoleID`),
  UNIQUE KEY `roles_rolename_unique` (`RoleName`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Roles`
--

LOCK TABLES `Roles` WRITE;
/*!40000 ALTER TABLE `Roles` DISABLE KEYS */;
INSERT INTO `Roles` VALUES (1,'Admin'),(3,'Khách hàng'),(2,'Nhân viên');
/*!40000 ALTER TABLE `Roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Sizes`
--

DROP TABLE IF EXISTS `Sizes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Sizes` (
  `SizeID` int unsigned NOT NULL AUTO_INCREMENT,
  `SizeName` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`SizeID`),
  UNIQUE KEY `sizes_sizename_unique` (`SizeName`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Sizes`
--

LOCK TABLES `Sizes` WRITE;
/*!40000 ALTER TABLE `Sizes` DISABLE KEYS */;
INSERT INTO `Sizes` VALUES (3,'L'),(2,'M'),(1,'S'),(4,'XL'),(5,'XXL');
/*!40000 ALTER TABLE `Sizes` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-04 22:28:03
