-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: monitoring
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES (1,'yolanda','yolan','yolanda@gmail.com','$2y$10$on8w/ZTSamhAumjQXdPDUeuNuNEEiRHGEjk7BVIsR5Q/ScWRwMaX.','1767230558_Marin 01.jpg');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `anak`
--

DROP TABLE IF EXISTS `anak`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `anak` (
  `id_anak` int(11) NOT NULL AUTO_INCREMENT,
  `nama_anak` varchar(100) NOT NULL,
  `nama_panggilan` varchar(10) NOT NULL,
  `jenis_kelamin` varchar(10) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_ortu` int(11) DEFAULT NULL,
  `nomor_induk` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_anak`),
  KEY `id_kelas` (`id_kelas`),
  KEY `anak_ibfk_2` (`id_ortu`),
  CONSTRAINT `anak_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`),
  CONSTRAINT `anak_ibfk_2` FOREIGN KEY (`id_ortu`) REFERENCES `orang_tua` (`id_ortu`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `anak`
--

LOCK TABLES `anak` WRITE;
/*!40000 ALTER TABLE `anak` DISABLE KEYS */;
INSERT INTO `anak` VALUES (9,'Cyra Hanifah Nur','Cicil','Perempuan',2,4,929211111,'cicil','$2y$10$8TXEkT1RPfAS4oXL5MXUZOdeEPqLkf0qnRxuprG68HihreSxGIV4y','anak_1767230675.jpg'),(10,'Dinda Makayla','Dinda','Perempuan',1,5,2147483647,'dinda','$2y$10$ZIwMBuRjGwsK5nA4bdTbtO4KvzHYAZol7qHqXfthCO657LGVu9mV6','anak_1767237433_6955e7392bb6c.jpg'),(13,'Citra Karisma','Citra','Perempuan',7,8,42987123,'citra','$2y$10$TNDi5A5r/hrwf6gOiGpPUeiPoxvu/snZOVJCr8II6a3aE0UEWqd1e','anak_1767241531_6955f73b3dc16.jpg'),(14,'Kaveh Khswar','Kaveh','Laki-laki',8,9,45413257,'kaveh','$2y$10$7.NNlXBIDDxLKrZ.o/VKc.sTiehLnK7cs.VIH1KAFJIIPrMgwO2aa','anak_1767245657_69560759c04b7.jpeg'),(15,'Ajax','Ajax','Laki-laki',11,10,44354432,'ajax','$2y$10$dNDlrnSzwqKhdmnYnQUHM.R35vJ0NVG9jUH81F3jv3926LQSyNuti','anak_1767248725_695613555a2ec.jpg');
/*!40000 ALTER TABLE `anak` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `guru`
--

DROP TABLE IF EXISTS `guru`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `guru` (
  `id_guru` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `nip` varchar(50) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_guru`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `guru`
--

LOCK TABLES `guru` WRITE;
/*!40000 ALTER TABLE `guru` DISABLE KEYS */;
INSERT INTO `guru` VALUES (1,'Irma Nirmala','1111121','irma','Irmanirmala@gmail.com','$2y$10$N/9qfpZNVm8Q/r44ZwswOO0Jr3PoxTEHnI9Jwv/lUCptp1pMk20Qu','guru_1767230627.jpg'),(2,'Rani Hujan Kirana','12443','Ranihujan','Ranihujan@gmail.com','$2y$10$Fq6fL2Oj4oeOQ8KcM8Axl.nSIYvZDsDOXK.3yUIRC/94kaO56xCEO','1767233333_6955d73595773.jpg'),(12,'Ida Farida','11111102929','ida','ida@gmail.com','$2y$10$7XPUPFMWXJo0NYxPZapAhOwYsYfWoL1THO/vpT0b0ySw1uWRaZxZm','1767237302_6955e6b666261.jpg'),(13,'Bibah Nur','11111123344','bibah','bibah@gmail.com','$2y$10$Q2XvDIHP4r4.LzwLE68n0ewkVcRAQ1z3Ow6NwuA7/FQdX/WXM3jCW','1767237309_6955e6bd59837.jpg'),(17,'Karina Diandrea','221212121','karina','karina@gmail.com','$2y$10$VxOnZtV5xIfsMtcLqsPfT.fEid8HKJdFemZBDPKxFUiUN9U8IIgPi','1767240658_Cute dog.jpg'),(18,'Kokomi Suikana','7762612612','kokomi','kokomi@gmail.com','$2y$10$ZXf5TNbb.ioMriHPU/BPh.B3cH3K0i2IqMVuCSjB4d1JxumfcoHVO','1767240731_Cre_ τ║┐µ¥íσ░ÅτïùMaltese.jpg'),(19,'Hutao Hihihi','2221212123','hutao','hutao@gmail.com','$2y$10$iJpX3YCxl0aHEMyRSpR7ROn9PwZRVnLgIcRarqkk8NcaCJ0cUfrDi','1767245306_download (4).jpg'),(20,'Qiqi hohoho','111453212','qiqi','qiqi@gmail.com','$2y$10$wSDBlbiPy/5dtqtkBKjChu8kIBhThaBQBeXvzhe7iI4GNRpEGijDi','1767245383_download (5).jpg'),(21,'Nilou yuhu','3441232133','nilou','nilou@gmail.com','$2y$10$1X1eFJ92RuljQeun5n6tL.w7QhGXNSqWybakBepuQko9Trsa2ccwa','1767246705_Alhaitham 02.jpeg'),(22,'Dehya Gista','22212133212','dehya','dehya@gmail.com','$2y$10$F348UhY/c7LAy.bwa56nwejs/GduxWS2yu7i764dfoDvoYXEdYBX.','1767246824_Kamisato Ayato 01.jpg');
/*!40000 ALTER TABLE `guru` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jadwal`
--

DROP TABLE IF EXISTS `jadwal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jadwal` (
  `id_jadwal` int(11) NOT NULL AUTO_INCREMENT,
  `id_kelas` int(11) DEFAULT NULL,
  `id_kegiatan` int(11) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `kegiatan` text NOT NULL,
  PRIMARY KEY (`id_jadwal`),
  KEY `id_kelas` (`id_kelas`),
  KEY `fk_jadwal_kegiatan` (`id_kegiatan`),
  CONSTRAINT `fk_jadwal_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `jadwal_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jadwal`
--

LOCK TABLES `jadwal` WRITE;
/*!40000 ALTER TABLE `jadwal` DISABLE KEYS */;
INSERT INTO `jadwal` VALUES (2,1,NULL,'0000-00-00','Membaca Iqro');
/*!40000 ALTER TABLE `jadwal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kegiatan`
--

DROP TABLE IF EXISTS `kegiatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kegiatan` (
  `id_kegiatan` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kegiatan` varchar(255) NOT NULL,
  PRIMARY KEY (`id_kegiatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kegiatan`
--

LOCK TABLES `kegiatan` WRITE;
/*!40000 ALTER TABLE `kegiatan` DISABLE KEYS */;
/*!40000 ALTER TABLE `kegiatan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas`
--

DROP TABLE IF EXISTS `kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kelas` (
  `id_kelas` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kelas` varchar(50) NOT NULL,
  `id_wali_kelas` int(11) DEFAULT NULL,
  `id_guru` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_kelas`),
  KEY `id_guru` (`id_guru`),
  CONSTRAINT `kelas_ibfk_1` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas`
--

LOCK TABLES `kelas` WRITE;
/*!40000 ALTER TABLE `kelas` DISABLE KEYS */;
INSERT INTO `kelas` VALUES (1,'Kelas A',1,1),(2,'Kelas B',2,2),(7,'Kelas C',17,17),(8,'Kelas D',19,19),(11,'Kelas E',21,21);
/*!40000 ALTER TABLE `kelas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_guru`
--

DROP TABLE IF EXISTS `kelas_guru`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kelas_guru` (
  `id_kelas_guru` int(11) NOT NULL AUTO_INCREMENT,
  `id_kelas` int(11) NOT NULL,
  `id_guru` int(11) NOT NULL,
  PRIMARY KEY (`id_kelas_guru`),
  KEY `id_kelas` (`id_kelas`),
  KEY `id_guru` (`id_guru`),
  CONSTRAINT `kelas_guru_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE CASCADE,
  CONSTRAINT `kelas_guru_ibfk_2` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_guru`
--

LOCK TABLES `kelas_guru` WRITE;
/*!40000 ALTER TABLE `kelas_guru` DISABLE KEYS */;
INSERT INTO `kelas_guru` VALUES (25,1,12),(26,1,1),(38,2,13),(39,2,2),(48,7,18),(49,7,17),(50,8,20),(51,8,19),(52,11,22),(53,11,21);
/*!40000 ALTER TABLE `kelas_guru` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `laporan`
--

DROP TABLE IF EXISTS `laporan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `laporan` (
  `id_laporan` int(11) NOT NULL AUTO_INCREMENT,
  `id_guru` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_anak` int(11) NOT NULL,
  `tanggal_laporan` date NOT NULL,
  `file_laporan` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_laporan`),
  KEY `id_guru` (`id_guru`),
  KEY `id_kelas` (`id_kelas`),
  KEY `id_anak` (`id_anak`),
  CONSTRAINT `laporan_ibfk_1` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`),
  CONSTRAINT `laporan_ibfk_2` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`),
  CONSTRAINT `laporan_ibfk_3` FOREIGN KEY (`id_anak`) REFERENCES `anak` (`id_anak`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `laporan`
--

LOCK TABLES `laporan` WRITE;
/*!40000 ALTER TABLE `laporan` DISABLE KEYS */;
INSERT INTO `laporan` VALUES (11,1,1,10,'2025-12-31','1767171104_Rekap_ABACAGA_12_2025_Dinda Makayla (2).pdf','2025-12-31 08:51:44'),(15,2,2,9,'2026-01-01','1767236632_Rekap_Penilaian_Umum_1_2026_Cyra_Hanifah_Nur.pdf','2026-01-01 03:03:52'),(16,1,1,10,'2026-10-22','1792654449_226349-implementasi-metode-simple-additive-weig-a09936c9.pdf','2026-10-22 07:34:09');
/*!40000 ALTER TABLE `laporan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orang_tua`
--

DROP TABLE IF EXISTS `orang_tua`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orang_tua` (
  `id_ortu` int(11) NOT NULL AUTO_INCREMENT,
  `nama_ortu` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text NOT NULL,
  PRIMARY KEY (`id_ortu`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orang_tua`
--

LOCK TABLES `orang_tua` WRITE;
/*!40000 ALTER TABLE `orang_tua` DISABLE KEYS */;
INSERT INTO `orang_tua` VALUES (4,'Mika Lina','mika@gmail.com','0987-6798-7621','Jl. Kampung Lama'),(5,'Yunita','yunita@gmail.com','9898-9898-98','Jl baru'),(8,'Zani Mailani','zani@gmail.com','0897-6562-8184','Jalan Kasih, no.14'),(9,'Vivian ','vivian@gmail.com','0897-6563-212','Jl ZZZ keren abies'),(10,'Lumine','lumine@gmail.com','0897-6765-43','jl abyss');
/*!40000 ALTER TABLE `orang_tua` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penilaian_abacaga`
--

DROP TABLE IF EXISTS `penilaian_abacaga`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penilaian_abacaga` (
  `id_penilaian_abacaga` int(11) NOT NULL AUTO_INCREMENT,
  `id_anak` int(11) NOT NULL,
  `id_guru` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `minggu` int(11) NOT NULL,
  `tahun_ajaran` varchar(20) NOT NULL,
  `tanggal_nilai` date NOT NULL,
  `jilid` varchar(10) DEFAULT NULL,
  `halaman` varchar(10) DEFAULT NULL,
  `nilai` enum('LANCAR','ULANGI') NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `catatan_guru` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_penilaian_abacaga`),
  UNIQUE KEY `unik_abacaga_harian` (`id_anak`,`tanggal_nilai`),
  KEY `id_guru` (`id_guru`),
  KEY `id_kelas` (`id_kelas`),
  CONSTRAINT `penilaian_abacaga_ibfk_1` FOREIGN KEY (`id_anak`) REFERENCES `anak` (`id_anak`),
  CONSTRAINT `penilaian_abacaga_ibfk_2` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`),
  CONSTRAINT `penilaian_abacaga_ibfk_3` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penilaian_abacaga`
--

LOCK TABLES `penilaian_abacaga` WRITE;
/*!40000 ALTER TABLE `penilaian_abacaga` DISABLE KEYS */;
INSERT INTO `penilaian_abacaga` VALUES (1,10,1,1,1,'','2025-12-30','2','34','LANCAR','nice','tingkatkan','2025-12-30 16:37:15'),(2,10,1,1,1,'','2025-12-31','2','35','LANCAR','lanjutkn','keren','2025-12-31 03:45:13'),(5,9,13,2,1,'','2025-12-31','2','34','LANCAR','lancar banget','keren bagus','2025-12-31 15:21:00'),(6,15,21,11,1,'','2026-01-01','3','20','LANCAR','sudah sangat lancar','belajar lagi','2026-01-01 08:08:11');
/*!40000 ALTER TABLE `penilaian_abacaga` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penilaian_iqro`
--

DROP TABLE IF EXISTS `penilaian_iqro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penilaian_iqro` (
  `id_penilaian_iqro` int(11) NOT NULL AUTO_INCREMENT,
  `id_anak` int(11) NOT NULL,
  `id_guru` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `minggu` int(11) NOT NULL,
  `tahun_ajaran` varchar(20) NOT NULL,
  `tanggal_nilai` date NOT NULL,
  `jilid` varchar(10) DEFAULT NULL,
  `halaman` varchar(10) DEFAULT NULL,
  `nilai` enum('LANCAR','ULANGI') NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `catatan_guru` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_penilaian_iqro`),
  UNIQUE KEY `unik_iqro_harian` (`id_anak`,`tanggal_nilai`),
  KEY `id_guru` (`id_guru`),
  KEY `id_kelas` (`id_kelas`),
  CONSTRAINT `penilaian_iqro_ibfk_1` FOREIGN KEY (`id_anak`) REFERENCES `anak` (`id_anak`),
  CONSTRAINT `penilaian_iqro_ibfk_2` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`),
  CONSTRAINT `penilaian_iqro_ibfk_3` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penilaian_iqro`
--

LOCK TABLES `penilaian_iqro` WRITE;
/*!40000 ALTER TABLE `penilaian_iqro` DISABLE KEYS */;
INSERT INTO `penilaian_iqro` VALUES (1,10,1,1,1,'2024/2025','2025-12-30','1','2','LANCAR','lancar lanjutkan','alhamdulillah','2025-12-30 15:54:43'),(2,10,1,1,1,'2025','2025-12-31','1','3','LANCAR','lanjutkan','bagus','2025-12-31 03:50:00'),(5,9,13,2,1,'2025','2025-12-31','2','25','LANCAR','sudah lancar','ayo belajar lagi','2025-12-31 15:20:12'),(6,10,1,1,1,'2026','2026-01-01','1','4','LANCAR','alhamdulillah sudah paham hijaiyah dasar','perbanyak ngaji lagi','2026-01-01 00:41:06'),(7,13,17,7,1,'2026','2026-01-01','1','1','ULANGI','Masih kurang pahamnya hijaiyah dasar','Ayo belajar lagi dan keraskan suara saat mengaji ya','2026-01-01 04:47:20'),(8,15,21,11,1,'2026','2026-01-01','3','2','LANCAR','sudah sangat lancar','tingkatkan lagi','2026-01-01 08:02:33');
/*!40000 ALTER TABLE `penilaian_iqro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penilaian_umum`
--

DROP TABLE IF EXISTS `penilaian_umum`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penilaian_umum` (
  `id_penilaian_umum` int(11) NOT NULL AUTO_INCREMENT,
  `id_anak` int(11) NOT NULL,
  `id_guru` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `minggu` int(11) NOT NULL,
  `tahun_ajaran` varchar(20) NOT NULL,
  `tanggal_nilai` date NOT NULL,
  `motorik` enum('BSB','BSH','MM','BM') NOT NULL,
  `kognitif` enum('BSB','BSH','MM','BM') NOT NULL,
  `sosial` enum('BSB','BSH','MM','BM') NOT NULL,
  `agama_moral` enum('BSB','BSH','MM','BM') NOT NULL,
  `kepribadian_emosi` enum('BSB','BSH','MM','BM') NOT NULL,
  `bahasa` enum('BSB','BSH','MM','BM') NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `catatan_guru` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_penilaian_umum`),
  UNIQUE KEY `unik_harian` (`id_anak`,`tanggal_nilai`),
  KEY `id_guru` (`id_guru`),
  KEY `id_kelas` (`id_kelas`),
  CONSTRAINT `penilaian_umum_ibfk_1` FOREIGN KEY (`id_anak`) REFERENCES `anak` (`id_anak`),
  CONSTRAINT `penilaian_umum_ibfk_2` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`),
  CONSTRAINT `penilaian_umum_ibfk_3` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penilaian_umum`
--

LOCK TABLES `penilaian_umum` WRITE;
/*!40000 ALTER TABLE `penilaian_umum` DISABLE KEYS */;
INSERT INTO `penilaian_umum` VALUES (1,10,1,1,0,'','2025-12-29','BSH','BSH','BSB','BSH','BSB','BSB','sudah cukup baik','tingkatkan lagi','2025-12-29 10:58:08'),(6,10,1,1,0,'','2025-12-30','BSH','BSB','BSH','BSH','MM','BSH','sudah cukup\r\n','baik','2025-12-30 04:53:33'),(8,10,1,1,0,'','2025-12-31','BSB','BSH','MM','BSB','BSH','MM','baik','baik','2025-12-31 03:50:39'),(11,9,13,2,0,'','2025-12-31','BSB','BSB','BSH','BSB','BSB','BSB','bagus banget','keren banget','2025-12-31 15:19:02'),(13,10,1,1,0,'2025/2026','2026-01-01','BSH','BSH','BSH','BSH','BSH','BSH','sudah sangat baik di sosialnya bersama teman-temannya','ditingkatkan lagi hapalan doa hariannya','2026-01-01 00:22:48'),(14,13,17,7,0,'2025/2026','2026-01-01','MM','MM','MM','MM','MM','MM','Sudah mulau untuk menulis namanya di buku absen, mengikuti gerakan meniru saat senam','Tingkatkan lagi dan semangat','2026-01-01 04:46:17'),(15,9,2,2,0,'2025/2026','2026-01-01','BSH','BSH','BSH','BSH','BSH','BSH','Sudah cukup mengerti untuk mengerjakan tugasnya','Ayo belajar lebih giat lagi','2026-01-01 04:55:21'),(16,14,19,8,0,'2025/2026','2026-01-01','BSH','BSH','BSH','BSH','BSH','BSH','Sudah menguasai doa harian dengan lancar','Ayo belajar lagi','2026-01-01 05:35:54'),(17,15,21,11,0,'2025/2026','2026-01-01','BSB','BSB','BSB','BSB','BSB','BSB','Semua sudah bagus','Pertahankan','2026-01-01 08:00:00');
/*!40000 ALTER TABLE `penilaian_umum` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tugas`
--

DROP TABLE IF EXISTS `tugas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tugas` (
  `id_tugas` int(11) NOT NULL AUTO_INCREMENT,
  `id_guru` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `deadline` datetime NOT NULL,
  `status` enum('sedang berlangsung','selesai') DEFAULT 'sedang berlangsung',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_tugas`),
  KEY `id_guru` (`id_guru`),
  KEY `id_kelas` (`id_kelas`),
  CONSTRAINT `tugas_ibfk_1` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE,
  CONSTRAINT `tugas_ibfk_2` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tugas`
--

LOCK TABLES `tugas` WRITE;
/*!40000 ALTER TABLE `tugas` DISABLE KEYS */;
INSERT INTO `tugas` VALUES (13,12,1,'membaca cerpen','buat cerpen dan baca','2026-01-01 15:00:00','selesai','2025-12-31 14:29:03'),(15,21,11,'berhitung','menghitung dengan jumlah apel','2026-01-02 15:00:00','selesai','2026-01-01 06:37:10');
/*!40000 ALTER TABLE `tugas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-31 11:17:59
