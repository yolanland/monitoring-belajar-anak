-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: monitoring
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
INSERT INTO `admin` VALUES (1,'yolanda','yolan','admin_secret@test.com','$2y$10$on8w/ZTSamhAumjQXdPDUeuNuNEEiRHGEjk7BVIsR5Q/ScWRwMaX.','1767230558_Marin 01.jpg');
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
  `nama_panggilan` varchar(30) NOT NULL,
  `tempat_lahir` varchar(50) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` varchar(10) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_ortu` int(11) DEFAULT NULL,
  `nomor_induk` varchar(20) NOT NULL,
  `nisn` varchar(25) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_anak`),
  KEY `id_kelas` (`id_kelas`),
  KEY `anak_ibfk_2` (`id_ortu`),
  CONSTRAINT `anak_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`),
  CONSTRAINT `anak_ibfk_2` FOREIGN KEY (`id_ortu`) REFERENCES `orang_tua` (`id_ortu`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `anak`
--

LOCK TABLES `anak` WRITE;
/*!40000 ALTER TABLE `anak` DISABLE KEYS */;
INSERT INTO `anak` VALUES (9,'Arafah Dwi Oktaviani','Ara','Bogor','2020-10-25','Perempuan',1,4,'3201296510200001','-','ara','$2y$10$AwVL3yhIbKO7MiD6nxdhCOrDhQ/4yRTJ4inZebXJjisKuL/kPCmES','anak_1793435757_6ae5a86d6dc28.png'),(10,'Baby Zivanna Putri Anggruwella','Ziva','Bogor','2020-08-25','Perempuan',2,5,'3271036508200001','-','ziva','$2y$10$kXIDYePxiplXUbNTFu1wcuB9huD36U5Ncn/DDD5ubT9X3MePFC1u.','anak_1793435808_6ae5a8a0bed3b.png'),(13,'Bella Ramadhani Putri','Bella','Bogor','2020-05-01','Perempuan',2,8,'3201294105200001','-','bella','$2y$10$0m0C2NEl.1CbZYav0J11jec6eBVh9JzEDGrqMHvGSrD5Rp.ga5uGu','anak_1793435711_6ae5a83f26a05.png'),(15,'Adnan Syahputra','Adnan','Bogor','2021-05-19','Laki-laki',1,10,'3201291905210002','-','adnansya','$2y$10$dNDlrnSzwqKhdmnYnQUHM.R35vJ0NVG9jUH81F3jv3926LQSyNuti','anak_1793435648_6ae5a80024401.png'),(19,'Bilal Alsyaddad Permana','Bilal','Kota Bogor','2020-09-26','Laki-laki',1,11,'3271042609200007','-','bilal','$2y$10$gXQioV6dXsPZGbL9w5yT..ifA4XTEOUZ24OoTA9btH98GqEZaPyeC','anak_1794236875_6af1e1cb16c5a.png'),(20,'Arsyla Shaqueena Afsheen','Queen','Bogor','2020-06-17','Perempuan',2,9,'3201295706200004','-','queen','$2y$10$sKug6GeaUlYzC151k97cgO/Sdz.mxflHhqEkgEqeUD8pqPuGJqN9.','anak_1794236962_6af1e2228b627.png'),(21,'Cinta Syahdania Ramadani','Cinta','Jakarta','2020-05-08','Perempuan',2,12,'3173014805200011','-','cinta','$2y$10$WVHfly/w3WoMKYzyqCce1Oz4CsGjAX58bK/TABKB2NCIAC1E17.WW','anak_1794237017_6af1e259705bc.png'),(22,'Cyra Annasya Makailah','Cicil','Bogor','2020-11-20','Perempuan',2,13,'3201296011200004','-','cicil','$2y$10$nvMlHXwG.W42xB3VZkxs6uNjDbWxzrRYc5GYUo8gRXdac3hj3SP8q','anak_1794237453_6af1e40df1adb.png'),(23,'Delova Elshanum Zhafira Ahmad','Delova','Jakarta','2021-09-21','Perempuan',1,14,'3201294409210002','-','delova','$2y$10$sk9TPxIOFkZF1HDbXEEAA.EiqoVEDjp5M.pmQxOQimjHsKnMux0KK','anak_1794237504_6af1e440c5839.png'),(24,'Dinar Syaputri Wijaya','Dinar','Bogor','2020-04-14','Perempuan',2,15,'3201295404200003','-','dinar','$2y$10$a0Gl5DsjbchRsY/qQzQd3OyRkKbJIEVkDu/4LbFsFPZ4210mdK8gi','anak_1794237553_6af1e4711aa70.png'),(25,'Elvina Mufida Arisandi','Elvina','Bogor','2020-05-07','Perempuan',2,24,'3201294705200001','-','elvina','$2y$10$TtBhxJAXLI9SsX1uUpuRuexKO7y8.loOeHZZAmPs2V4up3.3UKB9u','anak_1794238795_6af1e94b9bcca.png'),(26,'Erlangga Wira Kencana','Elang','Bogor','2020-09-29','Laki-laki',2,25,'-','3205557921','elang','$2y$10$26TS5pZ5IJbhSyh8k9l0HOz95fw/MOlm9Y7.1EaHvIJ/1sgqAFiQa','anak_1794238864_6af1e99071ffe.png'),(27,'Fadhnan Fahreza Ramadhan','Fadhnan','Bogor','2021-05-07','Laki-laki',1,26,'3271040705210009','-','fadhnan','$2y$10$a/aYJBhNKCxs0.lgt4N8sucfmYiqdn7.vo1n30TbYP4eJeEHIX4Fa','anak_1794238916_6af1e9c4ba0ca.png'),(28,'Kayesa Asma Fatina Z','Kayesa','Bogor','2020-08-01','Perempuan',2,27,'3201294108200003','-','kayesa','$2y$10$5SQC4cSqd7ZcEHwt5Ykr1e/Ie1X8xPETxSZ4Zpg07RbWooX3rGmkG','anak_1794238979_6af1ea037787e.png'),(29,'Kenzie Kasyafani','Kenzie','Kota Bogor','2021-03-23','Laki-laki',1,28,'3201292303210003','-','kenzie','$2y$10$Y8Q1woTNgl/5sAq.SqtPQ.1J4QW1Elw23g6G12dZC2uQkywdI.hci','anak_1794239040_6af1ea401412f.png'),(30,'Khaliza Almahizra Septianti','Alia','Bogor','2020-09-17','Perempuan',2,29,'3201295709200007','-','alia','$2y$10$lke/2Kf3c6JXTsIYQhJct.AxmRAg0vGO5hJ57nKcR6s155gTpuXTu','anak_1794239085_6af1ea6d95cba.png'),(31,'M. Abdul Safei','Abdul','Bogor','2020-04-07','Laki-laki',2,30,'3202040704200003','-','abdul','$2y$10$zYMszPLFJ43AQvm9AlUyQOS7Zr5nJdKGzpCs8WRU3ow5Vb33qU856','anak_1794239172_6af1eac490cc8.png'),(32,'Mohammad Daffin Fa\'az Ilman','Daffin','Bogor','2021-08-14','Laki-laki',1,31,'3201291408210002','-','daffin','$2y$10$lkVpuyrPWNc8aZ6OE1tUUeCtD5Hs5iYBObLjletjNiMDQaiDQeB3q','anak_1794239228_6af1eafc56c8e.png'),(33,'Muhamad Daniyal Kahf','Kahfi','Sukabumi','2020-11-16','Laki-laki',2,32,'3202111611200002','-','kahfi','$2y$10$RaR7U2q7bMVp11.ktMTXAO02Uw34EsF3ASztDV8OGhmX6.ZE0AjWi','anak_1794239299_6af1eb43bd360.png'),(34,'Muhamad Lutfi','Lutfi','Bogor','2020-04-02','Laki-laki',2,33,'3201290204200003','-','lutfi','$2y$10$QJH7jrzjMwU3JC4Ai2iOiO7fzgfvAWkfez0yGwkXpLtUM0Kd4QrX6','anak_1794239374_6af1eb8eccdb4.png');
/*!40000 ALTER TABLE `anak` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ci_sessions`
--

DROP TABLE IF EXISTS `ci_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ci_sessions` (
  `id` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `timestamp` int(10) unsigned NOT NULL DEFAULT 0,
  `data` blob NOT NULL,
  PRIMARY KEY (`id`),
  KEY `timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ci_sessions`
--

LOCK TABLES `ci_sessions` WRITE;
/*!40000 ALTER TABLE `ci_sessions` DISABLE KEYS */;
INSERT INTO `ci_sessions` VALUES ('spk_session:03dcc77cc8ad4018878757d4be3cdc03','::1',4294967295,'__ci_last_regenerate|i:1793863104;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:07c3abb75c0ed889527a0d793d29b732','::1',4294967295,'__ci_last_regenerate|i:1793864889;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:09b3d13ce3f8ae029a7bebbb3fd4c8d6','::1',4294967295,'__ci_last_regenerate|i:1793863443;__ci_vars|a:0:{}_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:0aab85a2387a1a365886db36ca23f954','::1',4294967295,'__ci_last_regenerate|i:1793863285;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:10c260e66e89702189795c8ca60a86bb','::1',4294967295,'__ci_last_regenerate|i:1793787636;_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:25927586758557c637221e1c4be647e6','::1',4294967295,'__ci_last_regenerate|i:1793863143;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:2636a70d7eb118847cf746e110336d77','::1',4294967295,'__ci_last_regenerate|i:1794232538;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:31256a5d92c4a7e7103165e548405e27','::1',4294967295,'__ci_last_regenerate|i:1794231399;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:34959e3024d60bec435bce4ca703a856','::1',4294967295,'__ci_last_regenerate|i:1793861463;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:36697bbd87da122ceba0c2bfbcbd504e','::1',4294967295,'__ci_last_regenerate|i:1793863005;error|s:40:\"The action you requested is not allowed.\";__ci_vars|a:1:{s:5:\"error\";s:3:\"new\";}'),('spk_session:38d4608e3696291fffd1cf8c8dd8416d','::1',4294967295,'__ci_last_regenerate|i:1793866000;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:3d8a258a3114bed8049086017733b36a','::1',4294967295,'__ci_last_regenerate|i:1793789238;_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";__ci_vars|a:0:{}'),('spk_session:4366a7fd6070ce9098f6ae3a66cff648','::1',4294967295,'__ci_last_regenerate|i:1793861452;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:481bb49175490b9b3723c0cdabe0d17d','::1',4294967295,'__ci_last_regenerate|i:1794155060;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:49db310a5c3b319bc7ad3e7b669860ee','::1',4294967295,'__ci_last_regenerate|i:1793789238;__ci_vars|a:0:{}_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:4a1fa8790cfbbd696c472c5134ea5281','::1',4294967295,'__ci_last_regenerate|i:1794231399;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:556aeee6b7b34e6799e1ea4fa6db299c','::1',4294967295,'__ci_last_regenerate|i:1793861029;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:592437edbd89f92c2334ccb4fa1b486b','::1',4294967295,'__ci_last_regenerate|i:1793863312;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:5a53a4bf8106010bcb4d3dec607329cc','::1',4294967295,'__ci_last_regenerate|i:1793798101;_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";__ci_vars|a:0:{}'),('spk_session:5ae12e3a45e659ec1121107e9d4727d8','::1',4294967295,'__ci_last_regenerate|i:1794154881;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:6235eb03a904fe3f0c0180618cd500c2','::1',4294967295,'__ci_last_regenerate|i:1794403429;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:6d6a2b0b5764ad5d7c579aa5062a04e1','::1',4294967295,'__ci_last_regenerate|i:1793798101;__ci_vars|a:0:{}_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:79499b62a09a1aa79e1680e1d8937b00','::1',4294967295,'__ci_last_regenerate|i:1794149658;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:7a677c2b9b4b8c78d57191b8ecc5e57e','::1',4294967295,'__ci_last_regenerate|i:1793864926;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:95f4462d983b5dd690af5e4455923433','::1',4294967295,'__ci_last_regenerate|i:1794231539;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:9a29a5259f9ab56506f64a78933c9168','::1',4294967295,'__ci_last_regenerate|i:1793861471;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:9f359ba3c9245266e0678f18206f9d59','::1',4294967295,'__ci_last_regenerate|i:1794153510;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:9f36e7cb7d986789553077d7e2631002','::1',4294967295,'__ci_last_regenerate|i:1794231752;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:a0f5889cd9afcb44a88dcc2c8e4b3bfe','::1',4294967295,'__ci_last_regenerate|i:1793862085;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:a20a09c167452b2b05ade59f10536148','::1',4294967295,'__ci_last_regenerate|i:1794403400;'),('spk_session:a4cf10f9c51071c4d24033be075f4528','::1',4294967295,'__ci_last_regenerate|i:1793440809;_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:a7a4d76eaf58548d71a94084563e95a7','::1',4294967295,'__ci_last_regenerate|i:1794154597;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:a7fb7dabe5f06f37627f41b848b34e16','::1',4294967295,'__ci_last_regenerate|i:1793866021;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:a9e4547b3697008441b4614896c36092','::1',4294967295,'__ci_last_regenerate|i:1793861102;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:ac4ffddf5de3f58c1e9cf646a52e18cd','::1',4294967295,'__ci_last_regenerate|i:1794403767;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:bc4556abd5dac9a56e03dd6d74a29a43','::1',4294967295,'__ci_last_regenerate|i:1793861019;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:c499ebdb9e6fe51764bf16c47881ebd5','::1',4294967295,'__ci_last_regenerate|i:1794231538;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:c52b7442a674e323bd1fb8c327c7cf60','::1',4294967295,'__ci_last_regenerate|i:1793861005;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:d9b5f09eb100faff98f918ba9d179f2b','::1',4294967295,'__ci_last_regenerate|i:1793863336;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:e04f5477ecd0a31ac953e1e26c192d90','::1',4294967295,'__ci_last_regenerate|i:1794152444;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:e0bf59f3b919fa3445a0a29efd57d20d','::1',4294967295,'__ci_last_regenerate|i:1793863074;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:e92b8129c696982793c8b06e6a8a92ac','::1',4294967295,'__ci_last_regenerate|i:1793862974;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:ea64bbfd8dc204dd817797a3ec48f8b5','::1',4294967295,'__ci_last_regenerate|i:1794231539;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:ea6f768f754ce53e092b8d8844edc5a3','::1',4294967295,'__ci_last_regenerate|i:1793866021;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:f2bfda723c7eeec2f0de6d2c92e2e397','::1',4294967295,'__ci_last_regenerate|i:1794231399;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";');
/*!40000 ALTER TABLE `ci_sessions` ENABLE KEYS */;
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
  `username` varchar(50) NOT NULL,
  `nik` varchar(25) DEFAULT NULL,
  `tempat_lahir` varchar(50) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_guru`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `guru`
--

LOCK TABLES `guru` WRITE;
/*!40000 ALTER TABLE `guru` DISABLE KEYS */;
INSERT INTO `guru` VALUES (1,'Irma Suryani','irma','3201296112840004','Bogor','1984-12-21','Perempuan','085717590582','$2y$10$yD/7rSK6UhKvAAEVPfyYlOH9DoI1SoWiieNqMwrgc3M/d8W01ZTEW','1794236399_6af1dfef8e759.jpg'),(13,'Siti Yolanda Hareniza','yola','3201295408050002','Bogor','2005-08-14','Perempuan','089657208183','$2y$10$9an0uvoEvMhZImdB2hhODe4AqkAcHin7LOuT3YM5tz7mwF8/rRDsu','1794236318_6af1df9eb716a.png'),(17,'Alviah Hasanah','alvi','3201304812990004','Bogor','2009-12-08','Perempuan','085810915108','$2y$10$6IEwiodVmzMoq9WeJQu8MegJlTqYseThdZxANWq3mMj93ylfEwg/6','1794236564_6af1e0945ee18.jpg');
/*!40000 ALTER TABLE `guru` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas`
--

LOCK TABLES `kelas` WRITE;
/*!40000 ALTER TABLE `kelas` DISABLE KEYS */;
INSERT INTO `kelas` VALUES (1,'Kelas A',13,13),(2,'Kelas B',1,1);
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
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_guru`
--

LOCK TABLES `kelas_guru` WRITE;
/*!40000 ALTER TABLE `kelas_guru` DISABLE KEYS */;
INSERT INTO `kelas_guru` VALUES (61,1,13),(62,2,1),(63,2,17);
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
/*!40000 ALTER TABLE `laporan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `batch` int(11) unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_10_31_000001','App\\Database\\Migrations\\CreateCiSessionsTable','default','App',1793440601,1),(2,'2026_10_31_000002','App\\Database\\Migrations\\CreateSettingsTable','default','App',1793440602,1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orang_tua`
--

DROP TABLE IF EXISTS `orang_tua`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orang_tua` (
  `id_ortu` int(11) NOT NULL AUTO_INCREMENT,
  `nama_ayah` varchar(100) DEFAULT NULL,
  `nama_ibu` varchar(100) DEFAULT NULL,
  `nama_ortu` varchar(100) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text NOT NULL,
  PRIMARY KEY (`id_ortu`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orang_tua`
--

LOCK TABLES `orang_tua` WRITE;
/*!40000 ALTER TABLE `orang_tua` DISABLE KEYS */;
INSERT INTO `orang_tua` VALUES (4,'Endi Supardi','Anita Pambudi','Endi Supardi & Anita Pambudi','081567864097','Ciomas Harapan'),(5,'Muhamad Irfa’I','Roswati','Muhamad Irfa’I & Roswati','085987850181','Villa Ciomas'),(8,'Dani Suhendi','Ika Nur Fadilah','Dani Suhendi & Ika Nur Fadilah','089755672313','Ciper Cibinong Ciomas'),(9,'Muhamad Kresna Yudha','Fania Windasari','Muhamad Kresna Yudha & Fania Windasari','087856450183','Jl, Pintu Ledeng'),(10,'Yudha Ferdiansyah','Riasna Nurhamah','Yudha Ferdiansyah & Riasna Nurhamah','089678541254','Ciomas Harapan'),(11,'Ibnu Permana','Neni Suryani','Ibnu Permana & Neni Suryani','081176895465','Ciomas Harapan'),(12,'Suwanto','Yusi Nurhalisah','Suwanto & Yusi Nurhalisah','085676341331','Villa Ciomas'),(13,'Nendri','Raden Eli Agustina','Nendri & Raden Eli Agustina','085987805612','Jl, Pintu Ledeng'),(14,'Ahmad Muhamad','Siti Rohimah','Ahmad Muhamad & Siti Rohimah','085798870143','Jl, Pintu Ledeng'),(15,'Djaya Nugraha','Fadilah','Djaya Nugraha & Fadilah','081455612421','Jl, Pintu Ledeng'),(24,'Dery Arisandi','Rika Purnama Nurfitriany','Dery Arisandi & Rika Purnama Nurfitriany','0897865710293','Jl, Pintu Ledeng'),(25,'Surahno','Dinda Dwi Susan','Surahno & Dinda Dwi Susan','089758192743','Villa Ciomas'),(26,'Ahmad Firdaus','Anisa Karuniawatia.Md.','Ahmad Firdaus & Anisa Karuniawatia.Md.','087857241421','Ciomas Harapan'),(27,'Dodi Zulianto','Astuti Maina','Dodi Zulianto & Astuti Maina','085767120943','Ciomas Harapan kontrakan pelangi'),(28,'Moh Robby','Ameldayanti','Moh Robby & Ameldayanti','089768431432','Ciomas Harapan'),(29,'Lahiz Gustopa','Santi','Lahiz Gustopa & Santi','089678980954','Ciomas Rahayu'),(30,'Atmaja','Aan','Atmaja & Aan','085687943145','Bukit Asri'),(31,'Mohammad Fahrul Roji','Sentiana Dewi','Mohammad Fahrul Roji & Sentiana Dewi','085768971345','Taman Pagelaran'),(32,'Ardiyansah','Siti Penti Maulani','Ardiyansah & Siti Penti Maulani','087898651254','Ciomas Rahayu'),(33,'Jaenal Abidin','Suminar','Jaenal Abidin & Suminar','087896572606','Jl, Pintu Ledeng');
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
/*!40000 ALTER TABLE `penilaian_umum` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'nama_instansi','TKA PAUDQU Nurul Yaqin','2026-10-31 16:57:08','2026-10-31 16:57:08'),(2,'singkatan','PAUDQU Nurul Yaqin','2026-10-31 16:57:08','2026-10-31 16:57:08'),(3,'alamat','Bogor, Jawa Barat','2026-10-31 16:57:08','2026-10-31 16:57:08'),(4,'logo_path','assets/img/logo.png','2026-10-31 16:57:08','2026-10-31 16:57:08'),(5,'tahun_ajaran','2026/2027','2026-10-31 16:57:08','2026-10-31 16:57:08'),(6,'spk_metode','SAW','2026-10-31 16:57:08','2026-10-31 16:57:08'),(8,'login_photo','assets/img/login_photo_1793863474.png','2026-11-05 14:24:34','2026-11-05 14:24:34');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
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
/*!40000 ALTER TABLE `tugas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'monitoring'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-11 21:10:04
