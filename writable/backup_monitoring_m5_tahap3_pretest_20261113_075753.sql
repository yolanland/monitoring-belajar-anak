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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
INSERT INTO `ci_sessions` VALUES ('spk_session:03dcc77cc8ad4018878757d4be3cdc03','::1',4294967295,'__ci_last_regenerate|i:1793863104;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:065fbb845181545d6391a90b8b2e293c','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489176;'),('spk_session:07c3abb75c0ed889527a0d793d29b732','::1',4294967295,'__ci_last_regenerate|i:1793864889;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:09b3d13ce3f8ae029a7bebbb3fd4c8d6','::1',4294967295,'__ci_last_regenerate|i:1793863443;__ci_vars|a:0:{}_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:0aab85a2387a1a365886db36ca23f954','::1',4294967295,'__ci_last_regenerate|i:1793863285;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:0c265b8d5a5d70ba1753c8939a43e1b8','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489210;'),('spk_session:0e814aa48292bca64880612c1f573ed4','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489325;user_id|s:1:\"6\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:19:\"test_adm_1794489325\";user_nama|s:17:\"Admin Test Stage3\";user_foto|N;user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"6\";'),('spk_session:100653f6c83eb69285e5755f26cd9e4f','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489177;'),('spk_session:10c260e66e89702189795c8ca60a86bb','::1',4294967295,'__ci_last_regenerate|i:1793787636;_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:131006b0514980a0f3831348a24870d8','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489172;user_id|s:2:\"29\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:20:\"test_guru_1794489172\";user_nama|s:16:\"Guru Test Stage3\";user_foto|N;user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:2:\"29\";'),('spk_session:18f03a47da9aae07f9bff984cc2a02c9','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489175;'),('spk_session:1a131158cc9bed4030a754037500b0ed','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489172;'),('spk_session:1a2ada5195d820be353368f9d757652d','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489172;user_id|s:1:\"2\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:19:\"test_adm_1794489172\";user_nama|s:17:\"Admin Test Stage3\";user_foto|N;user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"2\";'),('spk_session:1f226c9b5a21d9f75d48cef9af5dcbea','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489176;'),('spk_session:22c499e623152e72736d929b8d1ff2b4','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489173;'),('spk_session:247e913bef42ba0bf208c26b7065c7e9','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794486490;user_id|s:2:\"27\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:25:\"__tmp_guru_rev_1794486490\";user_nama|s:13:\"Guru Temp Uji\";user_foto|s:18:\"default-avatar.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:2:\"27\";'),('spk_session:25927586758557c637221e1c4be647e6','::1',4294967295,'__ci_last_regenerate|i:1793863143;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:261338f38f10af11c02cc8c3361152a6','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489174;'),('spk_session:2636a70d7eb118847cf746e110336d77','::1',4294967295,'__ci_last_regenerate|i:1794232538;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:2862d52112be1271abf978493e29ed85','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794408063;'),('spk_session:29b3a2b293f3b6772890b9355cdf1644','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489211;user_id|s:2:\"44\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:21:\"test_anak1_1794489210\";user_nama|s:14:\"Anak Satu Test\";user_foto|N;user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:2:\"44\";id_ortu|s:2:\"39\";'),('spk_session:29fc3c22ac3dd37666558544f6812c57','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489176;'),('spk_session:31256a5d92c4a7e7103165e548405e27','::1',4294967295,'__ci_last_regenerate|i:1794231399;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:3143705365170104dee39495673b3306','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489279;user_id|s:2:\"48\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:21:\"test_anak1_1794489278\";user_nama|s:14:\"Anak Satu Test\";user_foto|N;user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:2:\"48\";id_ortu|s:2:\"41\";'),('spk_session:330d269ecdc5bae1f0dd16647336801f','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489278;'),('spk_session:34959e3024d60bec435bce4ca703a856','::1',4294967295,'__ci_last_regenerate|i:1793861463;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:3588ddb37f10f490d826e812a59d6ba8','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489176;'),('spk_session:36222d3a2efd48c6577c341fc2d2146a','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489246;'),('spk_session:36697bbd87da122ceba0c2bfbcbd504e','::1',4294967295,'__ci_last_regenerate|i:1793863005;error|s:40:\"The action you requested is not allowed.\";__ci_vars|a:1:{s:5:\"error\";s:3:\"new\";}'),('spk_session:38d4608e3696291fffd1cf8c8dd8416d','::1',4294967295,'__ci_last_regenerate|i:1793866000;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:3956e5e7ef894fc047941d16a798864a','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489172;'),('spk_session:3d8a258a3114bed8049086017733b36a','::1',4294967295,'__ci_last_regenerate|i:1793789238;_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";__ci_vars|a:0:{}'),('spk_session:3e0fa48f03f9c05d05457d097a577d3b','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794410252;'),('spk_session:4366a7fd6070ce9098f6ae3a66cff648','::1',4294967295,'__ci_last_regenerate|i:1793861452;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:468fd88c97ab3e9bf5dd1c991da214c9','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489177;'),('spk_session:481bb49175490b9b3723c0cdabe0d17d','::1',4294967295,'__ci_last_regenerate|i:1794155060;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:49db310a5c3b319bc7ad3e7b669860ee','::1',4294967295,'__ci_last_regenerate|i:1793789238;__ci_vars|a:0:{}_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:4a1fa8790cfbbd696c472c5134ea5281','::1',4294967295,'__ci_last_regenerate|i:1794231399;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:4d345dbe8c6b31d65aa201246030f41d','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489175;'),('spk_session:4dc79cc8b1e71a7bcdd50d6e8b6bcf26','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489176;'),('spk_session:4f95ef3c8ce201fffa36cf71aabcd3d2','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489278;user_id|s:2:\"32\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:20:\"test_guru_1794489278\";user_nama|s:16:\"Guru Test Stage3\";user_foto|N;user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:2:\"32\";'),('spk_session:556aeee6b7b34e6799e1ea4fa6db299c','::1',4294967295,'__ci_last_regenerate|i:1793861029;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:5604b32fa761620170586b441f29a3a5','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489210;user_id|s:1:\"3\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:19:\"test_adm_1794489210\";user_nama|s:17:\"Admin Test Stage3\";user_foto|N;user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"3\";'),('spk_session:589f2a5fffffa9265b75bf1a3911e9fa','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489174;'),('spk_session:592437edbd89f92c2334ccb4fa1b486b','::1',4294967295,'__ci_last_regenerate|i:1793863312;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:5a53a4bf8106010bcb4d3dec607329cc','::1',4294967295,'__ci_last_regenerate|i:1793798101;_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";__ci_vars|a:0:{}'),('spk_session:5ae12e3a45e659ec1121107e9d4727d8','::1',4294967295,'__ci_last_regenerate|i:1794154881;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:5bec097dda146834d44176e30f8674b9','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489177;'),('spk_session:5f97bd76ef3c660b801d67f8e9ebc134','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489175;'),('spk_session:6235eb03a904fe3f0c0180618cd500c2','::1',4294967295,'__ci_last_regenerate|i:1794403429;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:66c64568fcadac5d0ffef607a11e2e22','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794409396;'),('spk_session:6b07c1eb5338491c23c523e138eaab3f','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794410253;'),('spk_session:6d6a2b0b5764ad5d7c579aa5062a04e1','::1',4294967295,'__ci_last_regenerate|i:1793798101;__ci_vars|a:0:{}_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:6e8cbe848dd8d0ee19561e936d1fdd3f','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489278;user_id|s:1:\"5\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:19:\"test_adm_1794489278\";user_nama|s:17:\"Admin Test Stage3\";user_foto|N;user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"5\";'),('spk_session:6ef2890e2ca52a27d93a39210903d22e','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489325;user_id|s:2:\"33\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:20:\"test_guru_1794489325\";user_nama|s:16:\"Guru Test Stage3\";user_foto|N;user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:2:\"33\";'),('spk_session:7073a669dfe2533580e8efc673353444','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489175;'),('spk_session:746efb5f53400e520e4449144b2ab3c4','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489246;'),('spk_session:760c114548a0de4e1caff409a3a1d5d4','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489173;'),('spk_session:767b407374913ce11e4fb9594e72ab70','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489210;'),('spk_session:79499b62a09a1aa79e1680e1d8937b00','::1',4294967295,'__ci_last_regenerate|i:1794149658;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:7a677c2b9b4b8c78d57191b8ecc5e57e','::1',4294967295,'__ci_last_regenerate|i:1793864926;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:7b172bc4d367e5c61f792bec3f304a96','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489174;'),('spk_session:7f48fc4c0ad06366bf45b111169a777a','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489176;'),('spk_session:851c922a490037120163eabb3f9b547f','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794486617;'),('spk_session:87cba7198c05c7b5ef485e3cfa41489b','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489173;user_id|s:2:\"42\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:21:\"test_anak1_1794489172\";user_nama|s:14:\"Anak Satu Test\";user_foto|N;user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:2:\"42\";id_ortu|s:2:\"38\";'),('spk_session:89613670b96c8d4fc4ace29509db8d41','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489325;'),('spk_session:8c24cfaeedce54e154b00f66d72c1c62','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489174;'),('spk_session:8e09ec427fecbab761d0f3ddfe080a83','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489326;user_id|s:2:\"50\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:21:\"test_anak1_1794489325\";user_nama|s:14:\"Anak Satu Test\";user_foto|N;user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:2:\"50\";id_ortu|s:2:\"42\";'),('spk_session:91662edb04f338d1086a249b785ba610','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489174;'),('spk_session:92a06fa1736d0d787e882e246337398b','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489278;'),('spk_session:94ff32d88357bab2a82b6023f02f1d1e','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489173;'),('spk_session:95f4462d983b5dd690af5e4455923433','::1',4294967295,'__ci_last_regenerate|i:1794231539;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:9a29a5259f9ab56506f64a78933c9168','::1',4294967295,'__ci_last_regenerate|i:1793861471;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:9cff654bcd641f43edc848b8b36b3815','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489246;'),('spk_session:9e82f9e21f645a76828c74f5cf61a405','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489175;'),('spk_session:9f359ba3c9245266e0678f18206f9d59','::1',4294967295,'__ci_last_regenerate|i:1794153510;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:9f36e7cb7d986789553077d7e2631002','::1',4294967295,'__ci_last_regenerate|i:1794231752;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:a0f5889cd9afcb44a88dcc2c8e4b3bfe','::1',4294967295,'__ci_last_regenerate|i:1793862085;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:a15186b3d1e1c4ca81214e24638c589d','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794486618;user_id|s:2:\"28\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:25:\"__tmp_guru_rev_1794486617\";user_nama|s:13:\"Guru Temp Uji\";user_foto|s:18:\"default-avatar.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:2:\"28\";'),('spk_session:a20a09c167452b2b05ade59f10536148','::1',4294967295,'__ci_last_regenerate|i:1794403400;'),('spk_session:a4cf10f9c51071c4d24033be075f4528','::1',4294967295,'__ci_last_regenerate|i:1793440809;_ci_previous_url|s:45:\"http://localhost/monitoring/public/index.php/\";'),('spk_session:a7a4d76eaf58548d71a94084563e95a7','::1',4294967295,'__ci_last_regenerate|i:1794154597;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:a7fb7dabe5f06f37627f41b848b34e16','::1',4294967295,'__ci_last_regenerate|i:1793866021;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:a9e4547b3697008441b4614896c36092','::1',4294967295,'__ci_last_regenerate|i:1793861102;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:ac4ffddf5de3f58c1e9cf646a52e18cd','::1',4294967295,'__ci_last_regenerate|i:1794403767;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:acfa1d9c2277bb655eb226cccceeb600','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489177;'),('spk_session:ad1c800ee9ded6323329e491b412c9e8','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794409395;'),('spk_session:ad4dee40bd3e9bb47bf7b9d105a73a08','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794486490;'),('spk_session:ad7f73b2b234b940b8a6bd17e529b785','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489278;'),('spk_session:ae574d4217822b98f65242d5a618be6c','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489247;user_id|s:2:\"31\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:20:\"test_guru_1794489247\";user_nama|s:16:\"Guru Test Stage3\";user_foto|N;user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:2:\"31\";'),('spk_session:b4b42a3c0a75afaa499aae2407e139f9','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489175;'),('spk_session:b6f47cbe9b1cfef3acb9093ffb2a5df2','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489173;'),('spk_session:b8c9a6c1ac77961cd06a61c8138a4d0e','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489210;user_id|s:2:\"30\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:20:\"test_guru_1794489210\";user_nama|s:16:\"Guru Test Stage3\";user_foto|N;user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:2:\"30\";'),('spk_session:b925d133be1b59afe6c3bcd5d8f5f915','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489173;'),('spk_session:ba34906c20c7e02e8330e7a277e4c1ab','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489173;'),('spk_session:bc4556abd5dac9a56e03dd6d74a29a43','::1',4294967295,'__ci_last_regenerate|i:1793861019;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:c10aec454cbc4872249ad0e5f972969f','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489175;'),('spk_session:c3862e07aad42c5f23fa77c2da717361','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794408062;'),('spk_session:c499ebdb9e6fe51764bf16c47881ebd5','::1',4294967295,'__ci_last_regenerate|i:1794231538;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:c52b7442a674e323bd1fb8c327c7cf60','::1',4294967295,'__ci_last_regenerate|i:1793861005;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:cbdf2f6c226e9d9d7893dc8d9875c736','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794486490;'),('spk_session:cd6a9c3e5523a426e42799e6c1084446','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489210;'),('spk_session:ce6438255b2f766eec051cacef17d971','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794408062;'),('spk_session:cfa1dd364a9460db4189970b61eac332','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794409395;'),('spk_session:d2c74a7293467b136b77bd9f40618761','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489325;'),('spk_session:d4dcf6873c76366ab524c23d5bcebc47','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489174;'),('spk_session:d9b5f09eb100faff98f918ba9d179f2b','::1',4294967295,'__ci_last_regenerate|i:1793863336;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:dc0defb6620010311dd4cf2b5187c48f','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489172;'),('spk_session:dc5ced01471ced1d8b097d38d968ecd3','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489174;'),('spk_session:dc99a028aafc025621ac0bc8dbcd29d2','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489175;'),('spk_session:de194ed35fe43009847f340ac3302656','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489247;user_id|s:2:\"46\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:21:\"test_anak1_1794489247\";user_nama|s:14:\"Anak Satu Test\";user_foto|N;user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:2:\"46\";id_ortu|s:2:\"40\";'),('spk_session:e04f5477ecd0a31ac953e1e26c192d90','::1',4294967295,'__ci_last_regenerate|i:1794152444;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:e0bf59f3b919fa3445a0a29efd57d20d','::1',4294967295,'__ci_last_regenerate|i:1793863074;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:e14e509bc8b906b9721bc07e35020e37','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794410253;'),('spk_session:e3f73f9d11936e772ecb219eec0e8dbc','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489176;'),('spk_session:e4b32c808708c45b88e5c36a93701076','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489174;'),('spk_session:e92b8129c696982793c8b06e6a8a92ac','::1',4294967295,'__ci_last_regenerate|i:1793862974;user_id|s:1:\"1\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:5:\"yolan\";user_nama|s:7:\"yolanda\";user_foto|s:23:\"1767230558_Marin 01.jpg\";user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"1\";'),('spk_session:ea64bbfd8dc204dd817797a3ec48f8b5','::1',4294967295,'__ci_last_regenerate|i:1794231539;user_id|s:1:\"9\";user_role|s:8:\"orangtua\";role|s:8:\"orangtua\";username|s:3:\"ara\";user_nama|s:20:\"Arafah Dwi Oktaviani\";user_foto|s:33:\"anak_1793435757_6ae5a86d6dc28.png\";user_tabel|s:4:\"anak\";user_idcol|s:7:\"id_anak\";id_anak|s:1:\"9\";id_ortu|s:1:\"4\";'),('spk_session:ea6f768f754ce53e092b8d8844edc5a3','::1',4294967295,'__ci_last_regenerate|i:1793866021;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:ec0b8ffd8aeff047f9b814ba0246d1fe','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489176;'),('spk_session:f2bfda723c7eeec2f0de6d2c92e2e397','::1',4294967295,'__ci_last_regenerate|i:1794231399;user_id|s:1:\"1\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"irma\";user_nama|s:12:\"Irma Nirmala\";user_foto|s:19:\"guru_1767230627.jpg\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:1:\"1\";'),('spk_session:f6c32c21e08e13115ad44b05be226a0c','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489247;user_id|s:1:\"4\";user_role|s:5:\"admin\";role|s:5:\"admin\";username|s:19:\"test_adm_1794489247\";user_nama|s:17:\"Admin Test Stage3\";user_foto|N;user_tabel|s:5:\"admin\";user_idcol|s:8:\"id_admin\";id_admin|s:1:\"4\";'),('spk_session:f748978b9d1715ff4db71332bfcfbaaf','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794486617;'),('spk_session:fdd49ee540fc39c0c2d5e8819e145565','127.0.0.1',4294967295,'__ci_last_regenerate|i:1794489325;'),('spk_session:ff44adecf61875467e503c212f02e86a','::1',4294967295,'__ci_last_regenerate|i:1794492040;user_id|s:2:\"13\";user_role|s:4:\"guru\";role|s:4:\"guru\";username|s:4:\"yola\";user_nama|s:21:\"Siti Yolanda Hareniza\";user_foto|s:28:\"1794236318_6af1df9eb716a.png\";user_tabel|s:4:\"guru\";user_idcol|s:7:\"id_guru\";id_guru|s:2:\"13\";');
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
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
-- Table structure for table `indikator_perkembangan`
--

DROP TABLE IF EXISTS `indikator_perkembangan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `indikator_perkembangan` (
  `id_indikator` int(11) NOT NULL AUTO_INCREMENT,
  `id_aspek` int(11) NOT NULL,
  `nama_indikator` varchar(255) NOT NULL,
  `contoh_kegiatan` text DEFAULT NULL,
  `kriteria_rubrik` text DEFAULT NULL,
  `urutan` smallint(5) NOT NULL DEFAULT 1,
  `status_persetujuan` enum('disetujui','usulan_baru','usulan_ubah','ditolak') NOT NULL DEFAULT 'disetujui',
  `id_indikator_induk` int(11) DEFAULT NULL,
  `status_validasi` enum('draft','tervalidasi') NOT NULL DEFAULT 'draft',
  `diusulkan_oleh_guru` int(11) DEFAULT NULL,
  `nama_guru_pengusul` varchar(100) DEFAULT NULL,
  `catatan_usulan` text DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL,
  `disetujui_oleh_admin` int(11) DEFAULT NULL,
  `disetujui_pada` datetime DEFAULT NULL,
  `created_by_guru` int(11) DEFAULT NULL,
  `updated_by_guru` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_indikator`),
  KEY `id_aspek` (`id_aspek`),
  KEY `id_indikator_induk` (`id_indikator_induk`),
  KEY `status_persetujuan` (`status_persetujuan`),
  KEY `diusulkan_oleh_guru` (`diusulkan_oleh_guru`),
  KEY `disetujui_oleh_admin` (`disetujui_oleh_admin`),
  KEY `idx_indikator_created_guru` (`created_by_guru`),
  KEY `idx_indikator_updated_guru` (`updated_by_guru`),
  CONSTRAINT `fk_indikator_admin_setuju` FOREIGN KEY (`disetujui_oleh_admin`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_indikator_aspek` FOREIGN KEY (`id_aspek`) REFERENCES `ref_aspek_perkembangan` (`id_aspek`) ON UPDATE CASCADE,
  CONSTRAINT `fk_indikator_created_by_guru` FOREIGN KEY (`created_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_indikator_guru_pengusul` FOREIGN KEY (`diusulkan_oleh_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_indikator_updated_by_guru` FOREIGN KEY (`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `indikator_perkembangan`
--

LOCK TABLES `indikator_perkembangan` WRITE;
/*!40000 ALTER TABLE `indikator_perkembangan` DISABLE KEYS */;
INSERT INTO `indikator_perkembangan` VALUES (1,1,'Mengenali angka dan bentuk.','Mencocokkan angka dengan jumlah gambar.','Amati konsistensi anak menunjuk dan menyebutkan angka serta bentuk dasar.',1,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(2,1,'Mengelompokkan benda berdasarkan warna, bentuk, atau ukuran.','Mengelompokkan gambar hewan; mengurutkan benda berdasarkan ukuran.','Amati ketepatan anak memilah dan mengklasifikasikan objek.',2,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(3,1,'Mencocokkan gambar dengan jumlah.','Mencocokkan angka dengan jumlah gambar.','Amati kemampuan membilang dan memasangkan jumlah benda secara tepat.',3,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(4,1,'Mengenali pola sederhana.','Menyusun puzzle sederhana.','Amati kemampuan meneruskan urutan pola atau menyusun bagian menjadi utuh.',4,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(5,1,'Memahami hubungan sebab dan akibat sederhana.','Diskusi dan tanya jawab kegiatan eksplorasi sederhana.','Amati pemahaman anak tentang akibat logis dari suatu tindakan sederhana.',5,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(6,2,'Menggunakan jari untuk mengambil benda kecil.','Memindahkan biji/manik-manik dengan jari secara terarah.','Amati kekuatan jepitan jari (pincer grasp) dan koordinasi mengambil benda kecil.',1,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(7,2,'Meremas dan membentuk plastisin.','Meremas dan membentuk clay.','Amati kelenturan jari dalam menekan, memilin, dan membentuk adonan lunak.',2,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(8,2,'Memasukkan manik-manik ke tali.','Meronce manik-manik.','Amati koordinasi dua tangan serta fokus mata dalam memasukkan tali ke lubang manik.',3,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(9,2,'Menggunakan gunting dengan pengawasan.','Menggunting pola sederhana.','Amati cara memegang gunting aman serta ketepatan menggunting mengikuti garis sederhana.',4,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(10,2,'Menebalkan garis dan menggambar bentuk sederhana.','Menebalkan garis lurus dan lengkung; menjahit pola sederhana dengan media aman.','Amati kestabilan tarikan garis dan kontrol alat tulis.',5,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(11,3,'Berjalan dan berlari dengan koordinasi.','Berjalan mengikuti garis.','Amati ritme langkah dan keseimbangan saat berjalan terarah maupun berlari ringan.',1,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(12,3,'Melompat menggunakan dua kaki.','Melompat melewati rintangan rendah.','Amati tolakan kedua kaki bersamaan dan posisi mendarat yang seimbang.',2,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(13,3,'Menjaga keseimbangan tubuh.','Permainan keseimbangan.','Amati ketahanan anak menjaga keseimbangan tanpa mudah terjatuh.',3,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(14,3,'Melempar dan menangkap bola.','Bermain lempar tangkap bola.','Amati arah lemparan serta kesiapan kedua tangan menangkap bola.',4,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(15,3,'Mengikuti gerakan senam sederhana.','Senam ceria.','Amati kemampuan meniru dan mengoordinasikan gerakan tubuh sesuai contoh.',5,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(16,4,'Memahami instruksi sederhana.','Permainan instruksi langkah sederhana.','Amati kesesuaian tindakan anak setelah mendengar instruksi 1-2 tahap.',1,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(17,4,'Menyebutkan nama benda atau gambar.','Menyebutkan nama hewan; bermain tebak gambar.','Amati ketepatan kosakata dalam menamai objek atau gambar.',2,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(18,4,'Menceritakan pengalaman sederhana.','Bercerita menggunakan gambar.','Amati alur penyampaian dan kejelasan kalimat sederhana saat bercerita.',3,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(19,4,'Menjawab pertanyaan.','Menjawab pertanyaan dari cerita.','Amati relevansi jawaban terhadap pertanyaan guru dari isi cerita.',4,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(20,4,'Mengungkapkan keinginan dan perasaan secara lisan.','Bernyanyi bersama dan percakapan bebas terbimbing.','Amati keberanian anak mengutarakan pendapat/keinginan dengan kata-kata sopan.',5,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(21,5,'Mau bermain bersama teman.','Bermain kelompok.','Amati keterlibatan aktif dan keramahan saat bermain bersama teman sebaya.',1,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(22,5,'Bersedia berbagi mainan.','Kegiatan berbagi alat permainan.','Amati kerelaan meminjamkan atau memakai alat permainan secara bergantian.',2,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(23,5,'Mampu menunggu giliran.','Permainan bergiliran.','Amati kesabaran anak saat mengantre atau menunggu giliran bermain.',3,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(24,5,'Mengungkapkan perasaan.','Mengenali dan menyebutkan ekspresi emosi.','Amati kemampuan mengenali emosi diri serta mengekspresikannya secara wajar.',4,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(25,5,'Mengikuti aturan permainan sederhana.','Bermain peran.','Amati kepatuhan anak pada kesepakatan atau tata tertib permainan.',5,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(26,5,'Menunjukkan kemandirian dalam kegiatan.','Merapikan kembali alat bermain dan kegiatan rutin kelas.','Amati inisiatif kemandirian melakukan tugas harian sesuai arahan ringan.',6,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(27,6,'Mengenali dan menggunakan warna.','Mewarnai gambar.','Amati ketepatan membedakan warna dasar dan pilihan warna dalam karya.',1,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(28,6,'Membuat karya gambar atau hasil kreativitas.','Menggambar bebas.','Amati imajinasi dan keberanian menuangkan bentuk melalui coretan/gambar.',2,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(29,6,'Mengikuti irama lagu.','Bernyanyi dan mengikuti irama.','Amati kepekaan menyesuaikan tepukan atau suara dengan tempo lagu.',3,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(30,6,'Mengekspresikan diri melalui gerakan.','Menari dengan gerakan sederhana.','Amati keluwesan dan kegembiraan berekspresi mengikuti musik.',4,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(31,6,'Menggunakan berbagai media seni.','Membuat kolase.','Amati ketekunan menyusun dan menempel beragam bahan kolase secara kreatif.',5,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(32,7,'Mengenal doa-doa harian.','Menghafalkan doa harian.','Amati kelancaran dan kesungguhan sikap anak saat berdoa bersama.',1,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(33,7,'Mengucapkan salam.','Membiasakan mengucapkan salam dan berdoa.','Amati inisiatif mengucapkan dan menjawab salam saat datang/bertemu guru & teman.',2,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(34,7,'Mengenal perilaku baik dan buruk.','Bercerita tentang perilaku terpuji.','Amati pemahaman anak membedakan sikap yang patut ditiru dan yang dihindari.',3,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(35,7,'Menunjukkan sikap sopan kepada guru dan teman.','Mempraktikkan adab sehari-hari.','Amati tutur kata halus, sikap mendengarkan, dan cara meminta izin atau berterima kasih.',4,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(36,7,'Mengenal kebiasaan ibadah sesuai pembelajaran.','Mengenal gerakan salat.','Amati ketertiban anak menirukan gerakan dan adab ibadah dasar.',5,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07'),(37,7,'Membiasakan perilaku jujur, santun, dan saling membantu.','Praktik berbagi dan menolong teman di kelas.','Amati keikhlasan membantu teman dan mengakui tindakan secara jujur.',6,'disetujui',NULL,'tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-11-11 21:15:07','2026-11-11 21:15:07');
/*!40000 ALTER TABLE `indikator_perkembangan` ENABLE KEYS */;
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
  `deskripsi_kegiatan` text DEFAULT NULL,
  `tujuan_pembelajaran` text DEFAULT NULL,
  `indikator_dilatih` text DEFAULT NULL,
  `tingkat_kesulitan` enum('mudah','sedang','sulit') NOT NULL DEFAULT 'sedang',
  `alat_bahan` text DEFAULT NULL,
  `langkah_pelaksanaan` text DEFAULT NULL,
  `hasil_diharapkan` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by_guru` int(11) DEFAULT NULL,
  `updated_by_guru` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_kegiatan`),
  KEY `idx_kegiatan_active_diff` (`is_active`,`tingkat_kesulitan`),
  KEY `idx_kegiatan_created_guru` (`created_by_guru`),
  KEY `idx_kegiatan_updated_guru` (`updated_by_guru`),
  CONSTRAINT `fk_kegiatan_created_guru` FOREIGN KEY (`created_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_kegiatan_updated_guru` FOREIGN KEY (`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=155 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kegiatan`
--

LOCK TABLES `kegiatan` WRITE;
/*!40000 ALTER TABLE `kegiatan` DISABLE KEYS */;
/*!40000 ALTER TABLE `kegiatan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kegiatan_aspek`
--

DROP TABLE IF EXISTS `kegiatan_aspek`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kegiatan_aspek` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kegiatan` int(11) NOT NULL,
  `id_aspek` int(11) NOT NULL,
  `bobot_relevansi` decimal(4,2) NOT NULL DEFAULT 1.00,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kegiatan_aspek` (`id_kegiatan`,`id_aspek`),
  KEY `id_aspek` (`id_aspek`),
  CONSTRAINT `fk_keg_aspek_aspek` FOREIGN KEY (`id_aspek`) REFERENCES `ref_aspek_perkembangan` (`id_aspek`) ON UPDATE CASCADE,
  CONSTRAINT `fk_keg_aspek_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=167 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kegiatan_aspek`
--

LOCK TABLES `kegiatan_aspek` WRITE;
/*!40000 ALTER TABLE `kegiatan_aspek` DISABLE KEYS */;
/*!40000 ALTER TABLE `kegiatan_aspek` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kegiatan_indikator`
--

DROP TABLE IF EXISTS `kegiatan_indikator`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kegiatan_indikator` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kegiatan` int(11) NOT NULL,
  `id_indikator` int(11) NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kegiatan_indikator` (`id_kegiatan`,`id_indikator`),
  KEY `id_indikator` (`id_indikator`),
  CONSTRAINT `fk_keg_ind_indikator` FOREIGN KEY (`id_indikator`) REFERENCES `indikator_perkembangan` (`id_indikator`) ON UPDATE CASCADE,
  CONSTRAINT `fk_keg_ind_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kegiatan_indikator`
--

LOCK TABLES `kegiatan_indikator` WRITE;
/*!40000 ALTER TABLE `kegiatan_indikator` DISABLE KEYS */;
/*!40000 ALTER TABLE `kegiatan_indikator` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kegiatan_periode`
--

DROP TABLE IF EXISTS `kegiatan_periode`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kegiatan_periode` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kegiatan` int(11) NOT NULL,
  `id_periode` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `catatan_semester` varchar(255) DEFAULT NULL,
  `created_by_guru` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kegiatan_periode` (`id_kegiatan`,`id_periode`),
  KEY `idx_kp_periode` (`id_periode`),
  KEY `idx_kp_guru` (`created_by_guru`),
  CONSTRAINT `fk_kp_guru` FOREIGN KEY (`created_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `fk_kp_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_kp_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_penilaian` (`id_periode`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=149 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kegiatan_periode`
--

LOCK TABLES `kegiatan_periode` WRITE;
/*!40000 ALTER TABLE `kegiatan_periode` DISABLE KEYS */;
/*!40000 ALTER TABLE `kegiatan_periode` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_10_31_000001','App\\Database\\Migrations\\CreateCiSessionsTable','default','App',1793440601,1),(2,'2026_10_31_000002','App\\Database\\Migrations\\CreateSettingsTable','default','App',1793440602,1),(3,'2026_11_12_000001','App\\Database\\Migrations\\CreatePenilaianUmumModul3Tables','default','App',1794406468,2),(4,'2026_11_12_000002','App\\Database\\Migrations\\ReviseModul3AndExpandModul4Kegiatan','default','App',1794485993,3),(5,'2026_11_12_000003','App\\Database\\Migrations\\CreateModul5SpkSawTables','default','App',1794493756,4);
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
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
-- Table structure for table `penilaian_umum_detail`
--

DROP TABLE IF EXISTS `penilaian_umum_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penilaian_umum_detail` (
  `id_detail` int(11) NOT NULL AUTO_INCREMENT,
  `id_penilaian` int(11) NOT NULL,
  `id_aspek` int(11) NOT NULL,
  `nama_aspek_snapshot` varchar(100) NOT NULL,
  `nilai` tinyint(3) unsigned NOT NULL,
  `indikator_teramati_json` longtext DEFAULT NULL,
  `catatan_aspek` text DEFAULT NULL,
  PRIMARY KEY (`id_detail`),
  UNIQUE KEY `uq_header_aspek` (`id_penilaian`,`id_aspek`),
  KEY `id_penilaian` (`id_penilaian`),
  KEY `id_aspek` (`id_aspek`),
  CONSTRAINT `fk_pumum_detail_aspek` FOREIGN KEY (`id_aspek`) REFERENCES `ref_aspek_perkembangan` (`id_aspek`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pumum_detail_header` FOREIGN KEY (`id_penilaian`) REFERENCES `penilaian_umum_header` (`id_penilaian`) ON UPDATE CASCADE,
  CONSTRAINT `chk_penilaian_umum_nilai` CHECK (`nilai` >= 1 and `nilai` <= 100)
) ENGINE=InnoDB AUTO_INCREMENT=393 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penilaian_umum_detail`
--

LOCK TABLES `penilaian_umum_detail` WRITE;
/*!40000 ALTER TABLE `penilaian_umum_detail` DISABLE KEYS */;
INSERT INTO `penilaian_umum_detail` VALUES (85,13,1,'Kognitif',40,'[{\"id_indikator\":1,\"nama_indikator\":\"Mengenali angka dan bentuk.\",\"contoh_kegiatan\":\"Mencocokkan angka dengan jumlah gambar.\"}]',NULL),(86,13,2,'Motorik Halus',28,'[{\"id_indikator\":6,\"nama_indikator\":\"Menggunakan jari untuk mengambil benda kecil.\",\"contoh_kegiatan\":\"Memindahkan biji\\/manik-manik dengan jari secara terarah.\"}]',NULL),(87,13,3,'Motorik Kasar',59,'[{\"id_indikator\":11,\"nama_indikator\":\"Berjalan dan berlari dengan koordinasi.\",\"contoh_kegiatan\":\"Berjalan mengikuti garis.\"}]',NULL),(88,13,4,'Bahasa',40,'[{\"id_indikator\":16,\"nama_indikator\":\"Memahami instruksi sederhana.\",\"contoh_kegiatan\":\"Permainan instruksi langkah sederhana.\"}]',NULL),(89,13,5,'Sosial-Emosional',19,'[{\"id_indikator\":21,\"nama_indikator\":\"Mau bermain bersama teman.\",\"contoh_kegiatan\":\"Bermain kelompok.\"}]',NULL),(90,13,6,'Seni',28,'[{\"id_indikator\":27,\"nama_indikator\":\"Mengenali dan menggunakan warna.\",\"contoh_kegiatan\":\"Mewarnai gambar.\"}]',NULL),(91,13,7,'Keagamaan dan Moral',50,'[{\"id_indikator\":32,\"nama_indikator\":\"Mengenal doa-doa harian.\",\"contoh_kegiatan\":\"Menghafalkan doa harian.\"}]',NULL);
/*!40000 ALTER TABLE `penilaian_umum_detail` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penilaian_umum_header`
--

DROP TABLE IF EXISTS `penilaian_umum_header`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penilaian_umum_header` (
  `id_penilaian` int(11) NOT NULL AUTO_INCREMENT,
  `id_anak` int(11) NOT NULL,
  `nama_anak_snapshot` varchar(100) NOT NULL,
  `nomor_induk_snapshot` varchar(20) DEFAULT NULL,
  `nisn_snapshot` varchar(25) DEFAULT NULL,
  `id_guru` int(11) NOT NULL,
  `nama_guru_snapshot` varchar(100) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `nama_kelas_snapshot` varchar(50) NOT NULL DEFAULT '',
  `id_periode` int(11) NOT NULL,
  `tanggal_nilai` date NOT NULL,
  `catatan_guru` text DEFAULT NULL,
  `versi` int(11) NOT NULL DEFAULT 1,
  `updated_by_guru` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_penilaian`),
  UNIQUE KEY `uq_anak_periode_tanggal` (`id_anak`,`id_periode`,`tanggal_nilai`),
  KEY `id_anak` (`id_anak`),
  KEY `id_guru` (`id_guru`),
  KEY `id_kelas` (`id_kelas`),
  KEY `id_periode` (`id_periode`),
  KEY `tanggal_nilai` (`tanggal_nilai`),
  KEY `updated_by_guru` (`updated_by_guru`),
  CONSTRAINT `fk_pumum_header_anak` FOREIGN KEY (`id_anak`) REFERENCES `anak` (`id_anak`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pumum_header_guru` FOREIGN KEY (`id_guru`) REFERENCES `guru` (`id_guru`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pumum_header_kelas` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pumum_header_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_penilaian` (`id_periode`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pumum_header_updated_guru` FOREIGN KEY (`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penilaian_umum_header`
--

LOCK TABLES `penilaian_umum_header` WRITE;
/*!40000 ALTER TABLE `penilaian_umum_header` DISABLE KEYS */;
INSERT INTO `penilaian_umum_header` VALUES (13,15,'Adnan Syahputra','3201291905210002','-',13,'Siti Yolanda Hareniza',1,'Kelas A',1,'2026-11-12',NULL,1,NULL,'2026-11-12 21:02:46',NULL);
/*!40000 ALTER TABLE `penilaian_umum_header` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penilaian_umum_log`
--

DROP TABLE IF EXISTS `penilaian_umum_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penilaian_umum_log` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `id_penilaian` int(11) NOT NULL,
  `versi_sebelumnya` int(11) NOT NULL,
  `id_guru_penilai_sebelumnya` int(11) DEFAULT NULL,
  `nama_guru_penilai_sebelumnya` varchar(100) NOT NULL,
  `id_guru_pengubah` int(11) DEFAULT NULL,
  `nama_guru_pengubah_snapshot` varchar(100) NOT NULL,
  `tanggal_nilai_sebelumnya` date NOT NULL,
  `id_periode_sebelumnya` int(11) NOT NULL,
  `periode_snapshot_json` text NOT NULL,
  `catatan_guru_sebelumnya` text DEFAULT NULL,
  `snapshot_aspek_json` longtext NOT NULL,
  `alasan_perubahan` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id_log`),
  KEY `id_penilaian` (`id_penilaian`),
  KEY `id_guru_penilai_sebelumnya` (`id_guru_penilai_sebelumnya`),
  KEY `id_guru_pengubah` (`id_guru_pengubah`),
  CONSTRAINT `fk_pumum_log_guru_awal` FOREIGN KEY (`id_guru_penilai_sebelumnya`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pumum_log_guru_ubah` FOREIGN KEY (`id_guru_pengubah`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pumum_log_header` FOREIGN KEY (`id_penilaian`) REFERENCES `penilaian_umum_header` (`id_penilaian`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penilaian_umum_log`
--

LOCK TABLES `penilaian_umum_log` WRITE;
/*!40000 ALTER TABLE `penilaian_umum_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `penilaian_umum_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `periode_penilaian`
--

DROP TABLE IF EXISTS `periode_penilaian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `periode_penilaian` (
  `id_periode` int(11) NOT NULL AUTO_INCREMENT,
  `nama_periode` varchar(100) NOT NULL,
  `tahun_ajaran` varchar(20) NOT NULL,
  `semester` enum('Ganjil','Genap') NOT NULL,
  `jenis_periode` enum('Mingguan','Bulanan','Triwulan','Semester') NOT NULL DEFAULT 'Bulanan',
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `keterangan` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by_admin` int(11) DEFAULT NULL,
  `created_by_guru` int(11) DEFAULT NULL,
  `updated_by_guru` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_periode`),
  KEY `tahun_ajaran` (`tahun_ajaran`),
  KEY `is_active` (`is_active`),
  KEY `created_by_admin` (`created_by_admin`),
  KEY `idx_periode_created_guru` (`created_by_guru`),
  KEY `idx_periode_updated_guru` (`updated_by_guru`),
  CONSTRAINT `fk_periode_admin` FOREIGN KEY (`created_by_admin`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_periode_created_by_guru` FOREIGN KEY (`created_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_periode_updated_by_guru` FOREIGN KEY (`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `periode_penilaian`
--

LOCK TABLES `periode_penilaian` WRITE;
/*!40000 ALTER TABLE `periode_penilaian` DISABLE KEYS */;
INSERT INTO `periode_penilaian` VALUES (1,'Semester Ganjil 2026/2027','2026/2027','Ganjil','Semester','2026-07-01','2026-12-31','Periode awal rancangan sistem. Admin dapat menambah atau menyesuaikan periode bulanan/mingguan/semester sesuai kalender lembaga.',1,NULL,NULL,NULL,'2026-11-11 21:15:07','2026-11-11 21:15:07');
/*!40000 ALTER TABLE `periode_penilaian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_aspek_perkembangan`
--

DROP TABLE IF EXISTS `ref_aspek_perkembangan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_aspek_perkembangan` (
  `id_aspek` int(11) NOT NULL AUTO_INCREMENT,
  `kode_aspek` varchar(40) NOT NULL,
  `nama_aspek` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `pedoman_penilaian` text DEFAULT NULL,
  `rubrik_json` longtext DEFAULT NULL,
  `status_validasi` enum('draft','tervalidasi') NOT NULL DEFAULT 'draft',
  `catatan_validasi` text DEFAULT NULL,
  `divalidasi_oleh_admin` int(11) DEFAULT NULL,
  `divalidasi_pada` datetime DEFAULT NULL,
  `usulan_rubrik_catatan` text DEFAULT NULL,
  `usulan_rubrik_oleh_guru` int(11) DEFAULT NULL,
  `usulan_rubrik_pada` datetime DEFAULT NULL,
  `updated_by_guru` int(11) DEFAULT NULL,
  `urutan` tinyint(3) NOT NULL DEFAULT 1,
  `is_wajib` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_aspek`),
  UNIQUE KEY `uq_kode_aspek` (`kode_aspek`),
  KEY `divalidasi_oleh_admin` (`divalidasi_oleh_admin`),
  KEY `usulan_rubrik_oleh_guru` (`usulan_rubrik_oleh_guru`),
  KEY `idx_aspek_updated_guru` (`updated_by_guru`),
  CONSTRAINT `fk_aspek_admin_validasi` FOREIGN KEY (`divalidasi_oleh_admin`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_aspek_guru_usulan` FOREIGN KEY (`usulan_rubrik_oleh_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_aspek_updated_by_guru` FOREIGN KEY (`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_aspek_perkembangan`
--

LOCK TABLES `ref_aspek_perkembangan` WRITE;
/*!40000 ALTER TABLE `ref_aspek_perkembangan` DISABLE KEYS */;
INSERT INTO `ref_aspek_perkembangan` VALUES (1,'kognitif','Kognitif','Menilai kemampuan berpikir, mengenali, memahami, mengingat, mengelompokkan, dan memecahkan masalah sederhana.','Amati ketepatan anak memahami konsep angka, bentuk, warna, ukuran, pola sederhana, serta kemandirian memecahkan masalah.','{\"catatan_standar\":\"Pedoman rancangan awal tanpa standar rentang nilai baku. Nilai 1-100 ditetapkan oleh Guru berdasarkan pengamatan langsung dan rubrik yang divalidasi lembaga.\",\"dimensi_observasi\":[{\"kriteria\":\"Pemahaman Konsep\",\"panduan\":\"Ketepatan mengenali angka, bentuk, warna, ukuran, dan pola sederhana.\"},{\"kriteria\":\"Pengelompokan & Logika\",\"panduan\":\"Kemampuan mengelompokkan, mengurutkan, mencocokkan, serta memahami sebab akibat sederhana.\"},{\"kriteria\":\"Kemandirian Berpikir\",\"panduan\":\"Tingkat kemandirian anak menyelesaikan tantangan (mandiri, perlu pancingan, atau pendampingan penuh).\"}]}','tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,1,1,'2026-11-11 21:15:07','2026-11-11 21:41:05'),(2,'motorik_halus','Motorik Halus','Menilai kemampuan koordinasi otot kecil, terutama tangan dan jari, serta koordinasi mata dan tangan.','Amati kontrol jari-jemari, koordinasi mata-tangan, keluwesan menggunakan alat aman, dan kerapian saat beraktivitas.','{\"catatan_standar\":\"Pedoman rancangan awal tanpa standar rentang nilai baku. Nilai 1-100 ditetapkan oleh Guru berdasarkan pengamatan langsung dan rubrik yang divalidasi lembaga.\",\"dimensi_observasi\":[{\"kriteria\":\"Kontrol Otot Jari\",\"panduan\":\"Keluwesan dan kekuatan genggaman jari dalam menjepit, meremas, atau meronce.\"},{\"kriteria\":\"Koordinasi Mata dan Tangan\",\"panduan\":\"Ketepatan mengarahkan gerakan tangan mengikuti pola atau garis.\"},{\"kriteria\":\"Kemandirian & Keamanan Media\",\"panduan\":\"Kemampuan menggunakan media (clay, manik-manik, gunting aman) dengan\\/tanpa bantuan fisik guru.\"}]}','tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,2,1,1,'2026-11-11 21:15:07','2026-11-11 21:41:05'),(3,'motorik_kasar','Motorik Kasar','Menilai kemampuan koordinasi gerakan tubuh, keseimbangan, kekuatan, dan kelincahan.','Amati kestabilan postur, keseimbangan statis/dinamis, koordinasi gerak anggota tubuh, serta ketangkasan.','{\"catatan_standar\":\"Pedoman rancangan awal tanpa standar rentang nilai baku. Nilai 1-100 ditetapkan oleh Guru berdasarkan pengamatan langsung dan rubrik yang divalidasi lembaga.\",\"dimensi_observasi\":[{\"kriteria\":\"Keseimbangan Tubuh\",\"panduan\":\"Kemampuan menjaga postur tetap stabil saat berdiri, berjalan mengikuti garis, atau melompat.\"},{\"kriteria\":\"Koordinasi & Kelincahan\",\"panduan\":\"Keselarasan gerak tangan, kaki, dan tubuh saat berlari, senam, atau lempar tangkap bola.\"},{\"kriteria\":\"Kepercayaan Gerak\",\"panduan\":\"Antusiasme dan keberanian melakukan aktivitas fisik tanpa rasa cemas berlebihan.\"}]}','tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,3,1,1,'2026-11-11 21:15:07','2026-11-11 21:41:05'),(4,'bahasa','Bahasa','Menilai kemampuan memahami bahasa, menyampaikan pendapat, berkomunikasi, dan mengenali simbol atau bunyi bahasa.','Amati kemampuan menyimak instruksi, keluasan kosakata, kejelasan pengucapan, serta keterbukaan berkomunikasi lisan.','{\"catatan_standar\":\"Pedoman rancangan awal tanpa standar rentang nilai baku. Nilai 1-100 ditetapkan oleh Guru berdasarkan pengamatan langsung dan rubrik yang divalidasi lembaga.\",\"dimensi_observasi\":[{\"kriteria\":\"Pemahaman Reseptif\",\"panduan\":\"Ketepatan menyimak dan memahami pertanyaan atau instruksi sederhana.\"},{\"kriteria\":\"Bahasa Ekspresif\",\"panduan\":\"Kejelasan pengucapan, susunan kata, dan ketepatan menyampaikan keinginan\\/pengalaman.\"},{\"kriteria\":\"Keaktifan Komunikasi\",\"panduan\":\"Keberanian merespons cerita, bertanya, dan berinteraksi lisan bersama guru\\/teman.\"}]}','tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,4,1,1,'2026-11-11 21:15:07','2026-11-11 21:41:05'),(5,'sosial_emosional','Sosial-Emosional','Menilai kemampuan berinteraksi, mengelola emosi, bekerja sama, dan menunjukkan kemandirian.','Amati interaksi bersama teman sebaya, kesabaran menunggu giliran, pengendalian emosi, kepatuhan aturan, dan kemandirian.','{\"catatan_standar\":\"Pedoman rancangan awal tanpa standar rentang nilai baku. Nilai 1-100 ditetapkan oleh Guru berdasarkan pengamatan langsung dan rubrik yang divalidasi lembaga.\",\"dimensi_observasi\":[{\"kriteria\":\"Interaksi & Kerja Sama\",\"panduan\":\"Kesediaan bermain kelompok, berbagi mainan, dan berempati kepada teman.\"},{\"kriteria\":\"Regulasi Emosi & Disiplin\",\"panduan\":\"Kemampuan menunggu giliran, mengikuti aturan permainan, serta meredakan emosi dengan wajar.\"},{\"kriteria\":\"Kemandirian\",\"panduan\":\"Inisiatif mengurus perlengkapan pribadi dan berpartisipasi tanpa terlalu bergantung pada guru.\"}]}','tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,5,1,1,'2026-11-11 21:15:07','2026-11-11 21:41:05'),(6,'seni','Seni','Menilai kemampuan mengekspresikan kreativitas melalui seni, musik, gerak, warna, dan karya sederhana.','Amati minat artistik, eksplorasi warna/media, keselarasan gerak dengan irama lagu, dan ekspresi kreativitas karya.','{\"catatan_standar\":\"Pedoman rancangan awal tanpa standar rentang nilai baku. Nilai 1-100 ditetapkan oleh Guru berdasarkan pengamatan langsung dan rubrik yang divalidasi lembaga.\",\"dimensi_observasi\":[{\"kriteria\":\"Eksplorasi Warna & Media\",\"panduan\":\"Ketepatan mengenali warna serta kreativitas memanfaatkan berbagai media karya seni.\"},{\"kriteria\":\"Ritme & Ekspresi Gerak\",\"panduan\":\"Keserasian menyanyi mengikuti irama lagu atau menari dengan gerakan ekspresif.\"},{\"kriteria\":\"Orisinalitas Karya\",\"panduan\":\"Antusiasme menuntaskan karya gambar, kolase, atau bentuk seni sederhana versi dirinya sendiri.\"}]}','tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,6,1,1,'2026-11-11 21:15:07','2026-11-11 21:41:05'),(7,'keagamaan_moral','Keagamaan dan Moral','Menilai perkembangan nilai agama, kebiasaan ibadah, akhlak, dan perilaku baik dalam kehidupan sehari-hari.','Amati pembiasaan doa, salam, adab terhadap guru dan teman, pengenalan ibadah, serta perilaku jujur dan santun.','{\"catatan_standar\":\"Pedoman rancangan awal tanpa standar rentang nilai baku. Nilai 1-100 ditetapkan oleh Guru berdasarkan pengamatan langsung dan rubrik yang divalidasi lembaga.\",\"dimensi_observasi\":[{\"kriteria\":\"Pembiasaan Doa & Ibadah\",\"panduan\":\"Partisipasi melafalkan doa harian dan mengenal gerakan praktik ibadah sederhana.\"},{\"kriteria\":\"Adab & Kesopanan\",\"panduan\":\"Kebiasaan mengucapkan salam, berkata santun, dan menghormati guru serta teman.\"},{\"kriteria\":\"Akhlak & Perilaku Terpuji\",\"panduan\":\"Pemahaman baik\\/buruk serta praktik perilaku jujur, amanah, dan saling membantu.\"}]}','tervalidasi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,1,1,'2026-11-11 21:15:07','2026-11-11 21:41:05');
/*!40000 ALTER TABLE `ref_aspek_perkembangan` ENABLE KEYS */;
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
-- Table structure for table `spk_alternatif_nilai`
--

DROP TABLE IF EXISTS `spk_alternatif_nilai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_alternatif_nilai` (
  `id_nilai_alternatif` int(11) NOT NULL AUTO_INCREMENT,
  `id_kegiatan` int(11) NOT NULL,
  `id_aspek` int(11) NOT NULL,
  `id_kriteria` int(11) NOT NULL,
  `nilai` decimal(6,2) NOT NULL,
  `catatan_penilaian` text DEFAULT NULL,
  `dinilai_oleh_guru` int(11) DEFAULT NULL,
  `updated_by_guru` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_nilai_alternatif`),
  UNIQUE KEY `uq_alt_keg_aspek_krit` (`id_kegiatan`,`id_aspek`,`id_kriteria`),
  KEY `fk_alt_aspek` (`id_aspek`),
  KEY `fk_alt_crt_guru` (`dinilai_oleh_guru`),
  KEY `fk_alt_upd_guru` (`updated_by_guru`),
  KEY `idx_alt_kriteria` (`id_kriteria`),
  CONSTRAINT `fk_alt_aspek` FOREIGN KEY (`id_aspek`) REFERENCES `ref_aspek_perkembangan` (`id_aspek`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_alt_crt_guru` FOREIGN KEY (`dinilai_oleh_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `fk_alt_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_alt_kriteria` FOREIGN KEY (`id_kriteria`) REFERENCES `spk_kriteria` (`id_kriteria`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_alt_upd_guru` FOREIGN KEY (`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=461 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `spk_alternatif_nilai`
--

LOCK TABLES `spk_alternatif_nilai` WRITE;
/*!40000 ALTER TABLE `spk_alternatif_nilai` DISABLE KEYS */;
/*!40000 ALTER TABLE `spk_alternatif_nilai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `spk_konfigurasi_saw`
--

DROP TABLE IF EXISTS `spk_konfigurasi_saw`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_konfigurasi_saw` (
  `id_konfigurasi` int(11) NOT NULL AUTO_INCREMENT,
  `kode_versi` varchar(40) NOT NULL,
  `nama_konfigurasi` varchar(120) NOT NULL,
  `id_periode` int(11) DEFAULT NULL,
  `status_validasi` enum('draft','tervalidasi','arsip') NOT NULL DEFAULT 'draft',
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `catatan_validasi` text DEFAULT NULL,
  `divalidasi_oleh_guru` int(11) DEFAULT NULL,
  `divalidasi_pada` datetime DEFAULT NULL,
  `created_by_guru` int(11) DEFAULT NULL,
  `updated_by_guru` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_konfigurasi`),
  UNIQUE KEY `uq_spk_kode_versi` (`kode_versi`),
  KEY `fk_spk_konfig_val_guru` (`divalidasi_oleh_guru`),
  KEY `fk_spk_konfig_crt_guru` (`created_by_guru`),
  KEY `fk_spk_konfig_upd_guru` (`updated_by_guru`),
  KEY `idx_spk_konfig_status` (`status_validasi`,`is_active`),
  KEY `idx_spk_konfig_periode` (`id_periode`),
  CONSTRAINT `fk_spk_konfig_crt_guru` FOREIGN KEY (`created_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `fk_spk_konfig_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_penilaian` (`id_periode`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `fk_spk_konfig_upd_guru` FOREIGN KEY (`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `fk_spk_konfig_val_guru` FOREIGN KEY (`divalidasi_oleh_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `spk_konfigurasi_saw`
--

LOCK TABLES `spk_konfigurasi_saw` WRITE;
/*!40000 ALTER TABLE `spk_konfigurasi_saw` DISABLE KEYS */;
INSERT INTO `spk_konfigurasi_saw` VALUES (1,'V1-DRAFT-AWAL','Rancangan Awal Kriteria & Pemetaan SAW (Draft Belum Divalidasi)',NULL,'draft',0,'Usulan awal bobot kriteria (C1=35%, C2=30%, C3=20%, C4=15%) dan ilustrasi rentang skor anak masih berstatus DRAFT dan belum divalidasi pihak sekolah/Guru.',NULL,NULL,NULL,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16');
/*!40000 ALTER TABLE `spk_konfigurasi_saw` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `spk_kriteria`
--

DROP TABLE IF EXISTS `spk_kriteria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_kriteria` (
  `id_kriteria` int(11) NOT NULL AUTO_INCREMENT,
  `id_konfigurasi` int(11) NOT NULL,
  `kode_kriteria` varchar(20) NOT NULL,
  `nama_kriteria` varchar(120) NOT NULL,
  `jenis_kriteria` enum('benefit','cost') NOT NULL DEFAULT 'benefit',
  `bobot_persen` decimal(5,2) NOT NULL,
  `sumber_nilai` enum('pemetaan_skor_anak','manual_alternatif') NOT NULL DEFAULT 'manual_alternatif',
  `skala_min` decimal(5,2) NOT NULL DEFAULT 1.00,
  `skala_max` decimal(5,2) NOT NULL DEFAULT 5.00,
  `keterangan` text DEFAULT NULL,
  `panduan_penilaian` text DEFAULT NULL,
  `urutan` tinyint(3) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_kriteria`),
  UNIQUE KEY `uq_konfig_kode_kriteria` (`id_konfigurasi`,`kode_kriteria`),
  KEY `idx_spk_kriteria_aktif` (`id_konfigurasi`,`is_active`),
  CONSTRAINT `fk_spk_kriteria_konfig` FOREIGN KEY (`id_konfigurasi`) REFERENCES `spk_konfigurasi_saw` (`id_konfigurasi`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=145 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `spk_kriteria`
--

LOCK TABLES `spk_kriteria` WRITE;
/*!40000 ALTER TABLE `spk_kriteria` DISABLE KEYS */;
INSERT INTO `spk_kriteria` VALUES (1,1,'C1','Kesesuaian dengan kemampuan anak','benefit',35.00,'pemetaan_skor_anak',1.00,5.00,'Mengukur kesesuaian tingkat tantangan kegiatan dengan skor perkembangan anak terkini (1-100) pada aspek terkait.','Nilai 1-5 dihitung otomatis dari tabel pemetaan skor anak vs tingkat kesulitan kegiatan yang dikonfigurasi Guru.',1,1,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(2,1,'C2','Kesesuaian dengan indikator perkembangan','benefit',30.00,'manual_alternatif',1.00,5.00,'Seberapa kuat kegiatan melatih indikator pengamatan pada aspek perkembangan terkait.','1=Sangat lemah, 2=Kurang relevan, 3=Cukup relevan, 4=Relevan, 5=Sangat relevan melatih indikator inti.',2,1,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(3,1,'C3','Kesesuaian tingkat kesulitan','benefit',20.00,'manual_alternatif',1.00,5.00,'Kelayakan keterlaksanaan tingkat kesulitan kegiatan untuk kelompok usia anak PAUD/TK.','1=Terlalu berat/tidak aman, 2=Kurang sesuai usia, 3=Cukup sesuai, 4=Sesuai, 5=Sangat sesuai tahapan usia.',3,1,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(4,1,'C4','Kesesuaian kebutuhan stimulasi','benefit',15.00,'manual_alternatif',1.00,5.00,'Daya dorong kegiatan dalam menstimulasi kebutuhan praktik harian dan keterlibatan alat/bahan di kelas.','1=Stimulasi minimal, 2=Terbatas, 3=Cukup menstimulasi, 4=Menstimulasi aktif, 5=Stimulasi menyeluruh & variatif.',4,1,'2026-11-12 21:29:16','2026-11-12 21:29:16');
/*!40000 ALTER TABLE `spk_kriteria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `spk_pemetaan_skor`
--

DROP TABLE IF EXISTS `spk_pemetaan_skor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_pemetaan_skor` (
  `id_pemetaan` int(11) NOT NULL AUTO_INCREMENT,
  `id_konfigurasi` int(11) NOT NULL,
  `id_aspek` int(11) NOT NULL,
  `tingkat_kesulitan` enum('mudah','sedang','sulit') NOT NULL,
  `skor_min` tinyint(3) unsigned NOT NULL,
  `skor_max` tinyint(3) unsigned NOT NULL,
  `nilai_kesesuaian` decimal(5,2) NOT NULL,
  `label_kategori` varchar(80) NOT NULL,
  `dasar_pedagogis` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by_guru` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_pemetaan`),
  KEY `fk_pemetaan_aspek` (`id_aspek`),
  KEY `fk_pemetaan_guru` (`updated_by_guru`),
  KEY `idx_pemetaan_lookup` (`id_konfigurasi`,`id_aspek`,`tingkat_kesulitan`,`is_active`),
  CONSTRAINT `fk_pemetaan_aspek` FOREIGN KEY (`id_aspek`) REFERENCES `ref_aspek_perkembangan` (`id_aspek`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pemetaan_guru` FOREIGN KEY (`updated_by_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `fk_pemetaan_konfig` FOREIGN KEY (`id_konfigurasi`) REFERENCES `spk_konfigurasi_saw` (`id_konfigurasi`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2269 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `spk_pemetaan_skor`
--

LOCK TABLES `spk_pemetaan_skor` WRITE;
/*!40000 ALTER TABLE `spk_pemetaan_skor` DISABLE KEYS */;
INSERT INTO `spk_pemetaan_skor` VALUES (1,1,1,'mudah',1,35,5.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(2,1,1,'sedang',1,35,3.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(3,1,1,'sulit',1,35,1.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(4,1,1,'mudah',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(5,1,1,'sedang',36,70,5.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(6,1,1,'sulit',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(7,1,1,'mudah',71,100,2.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(8,1,1,'sedang',71,100,4.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(9,1,1,'sulit',71,100,5.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(10,1,2,'mudah',1,35,5.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(11,1,2,'sedang',1,35,3.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(12,1,2,'sulit',1,35,1.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(13,1,2,'mudah',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(14,1,2,'sedang',36,70,5.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(15,1,2,'sulit',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(16,1,2,'mudah',71,100,2.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(17,1,2,'sedang',71,100,4.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(18,1,2,'sulit',71,100,5.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(19,1,3,'mudah',1,35,5.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(20,1,3,'sedang',1,35,3.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(21,1,3,'sulit',1,35,1.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(22,1,3,'mudah',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(23,1,3,'sedang',36,70,5.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(24,1,3,'sulit',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(25,1,3,'mudah',71,100,2.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(26,1,3,'sedang',71,100,4.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(27,1,3,'sulit',71,100,5.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(28,1,4,'mudah',1,35,5.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(29,1,4,'sedang',1,35,3.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(30,1,4,'sulit',1,35,1.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(31,1,4,'mudah',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(32,1,4,'sedang',36,70,5.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(33,1,4,'sulit',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(34,1,4,'mudah',71,100,2.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(35,1,4,'sedang',71,100,4.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(36,1,4,'sulit',71,100,5.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(37,1,5,'mudah',1,35,5.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(38,1,5,'sedang',1,35,3.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(39,1,5,'sulit',1,35,1.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(40,1,5,'mudah',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(41,1,5,'sedang',36,70,5.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(42,1,5,'sulit',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(43,1,5,'mudah',71,100,2.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(44,1,5,'sedang',71,100,4.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(45,1,5,'sulit',71,100,5.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(46,1,6,'mudah',1,35,5.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(47,1,6,'sedang',1,35,3.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(48,1,6,'sulit',1,35,1.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(49,1,6,'mudah',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(50,1,6,'sedang',36,70,5.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(51,1,6,'sulit',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(52,1,6,'mudah',71,100,2.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(53,1,6,'sedang',71,100,4.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(54,1,6,'sulit',71,100,5.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(55,1,7,'mudah',1,35,5.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(56,1,7,'sedang',1,35,3.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(57,1,7,'sulit',1,35,1.00,'Tahap Awal (Stimulasi Dasar)','Ilustrasi draft: anak butuh stimulasi bertahap sehingga kegiatan mudah diprioritaskan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(58,1,7,'mudah',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(59,1,7,'sedang',36,70,5.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(60,1,7,'sulit',36,70,3.00,'Tahap Berkembang (Pemantapan)','Ilustrasi draft: anak siap tantangan menengah untuk konsolidasi keterampilan.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(61,1,7,'mudah',71,100,2.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(62,1,7,'sedang',71,100,4.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16'),(63,1,7,'sulit',71,100,5.00,'Tahap Mahir (Pengayaan)','Ilustrasi draft: anak siap kegiatan pengayaan dengan kompleksitas lebih tinggi.',1,NULL,'2026-11-12 21:29:16','2026-11-12 21:29:16');
/*!40000 ALTER TABLE `spk_pemetaan_skor` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `spk_perhitungan`
--

DROP TABLE IF EXISTS `spk_perhitungan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_perhitungan` (
  `id_perhitungan` int(11) NOT NULL AUTO_INCREMENT,
  `kode_perhitungan` varchar(64) NOT NULL,
  `id_anak` int(11) NOT NULL,
  `id_penilaian` int(11) DEFAULT NULL,
  `versi_penilaian` int(11) DEFAULT NULL,
  `id_periode` int(11) NOT NULL,
  `id_konfigurasi` int(11) DEFAULT NULL,
  `kode_versi_konfigurasi` varchar(40) DEFAULT NULL,
  `pemicu` enum('auto_modul3','manual_guru','hitung_ulang_guru') NOT NULL DEFAULT 'manual_guru',
  `status_perhitungan` enum('selesai','sebagian','terkendala') NOT NULL DEFAULT 'selesai',
  `is_latest` tinyint(1) NOT NULL DEFAULT 1,
  `nama_anak_snapshot` varchar(100) NOT NULL,
  `nama_kelas_snapshot` varchar(50) DEFAULT NULL,
  `nama_periode_snapshot` varchar(100) NOT NULL,
  `tahun_ajaran_snapshot` varchar(20) NOT NULL,
  `semester_snapshot` varchar(20) NOT NULL,
  `kriteria_bobot_snapshot_json` longtext DEFAULT NULL,
  `pemetaan_skor_snapshot_json` longtext DEFAULT NULL,
  `ringkasan_catatan` text DEFAULT NULL,
  `dihitung_oleh_guru` int(11) DEFAULT NULL,
  `nama_guru_snapshot` varchar(100) DEFAULT NULL,
  `dihitung_pada` datetime NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_perhitungan`),
  UNIQUE KEY `uq_spk_kode_perhitungan` (`kode_perhitungan`),
  KEY `fk_spk_hitung_periode` (`id_periode`),
  KEY `fk_spk_hitung_konfig` (`id_konfigurasi`),
  KEY `fk_spk_hitung_guru` (`dihitung_oleh_guru`),
  KEY `idx_spk_anak_periode_latest` (`id_anak`,`id_periode`,`is_latest`),
  KEY `idx_spk_perhitungan_penilaian` (`id_penilaian`),
  KEY `idx_spk_perhitungan_waktu` (`dihitung_pada`),
  CONSTRAINT `fk_spk_hitung_anak` FOREIGN KEY (`id_anak`) REFERENCES `anak` (`id_anak`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_hitung_guru` FOREIGN KEY (`dihitung_oleh_guru`) REFERENCES `guru` (`id_guru`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `fk_spk_hitung_konfig` FOREIGN KEY (`id_konfigurasi`) REFERENCES `spk_konfigurasi_saw` (`id_konfigurasi`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_hitung_penilaian` FOREIGN KEY (`id_penilaian`) REFERENCES `penilaian_umum_header` (`id_penilaian`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_hitung_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_penilaian` (`id_periode`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `spk_perhitungan`
--

LOCK TABLES `spk_perhitungan` WRITE;
/*!40000 ALTER TABLE `spk_perhitungan` DISABLE KEYS */;
/*!40000 ALTER TABLE `spk_perhitungan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `spk_perhitungan_alternatif`
--

DROP TABLE IF EXISTS `spk_perhitungan_alternatif`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_perhitungan_alternatif` (
  `id_alt_hasil` int(11) NOT NULL AUTO_INCREMENT,
  `id_perhitungan` int(11) NOT NULL,
  `id_rekomendasi` int(11) NOT NULL,
  `id_aspek` int(11) NOT NULL,
  `id_kegiatan` int(11) NOT NULL,
  `nama_kegiatan_snapshot` varchar(255) NOT NULL,
  `tingkat_kesulitan_snapshot` varchar(20) NOT NULL,
  `bobot_relevansi_aspek` decimal(4,2) NOT NULL DEFAULT 1.00,
  `status_kelengkapan` enum('lengkap','tidak_lengkap') NOT NULL DEFAULT 'lengkap',
  `kriteria_kurang_json` text DEFAULT NULL,
  `nilai_awal_json` longtext DEFAULT NULL,
  `nilai_normalisasi_json` longtext DEFAULT NULL,
  `kontribusi_bobot_json` longtext DEFAULT NULL,
  `nilai_preferensi` decimal(10,6) DEFAULT NULL,
  `peringkat_aspek` int(11) DEFAULT NULL,
  `is_terpilih` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id_alt_hasil`),
  KEY `fk_spk_alt_aspek` (`id_aspek`),
  KEY `idx_spk_alt_perhitungan_aspek` (`id_perhitungan`,`id_aspek`),
  KEY `idx_spk_alt_rekomendasi` (`id_rekomendasi`),
  KEY `idx_spk_alt_kegiatan` (`id_kegiatan`),
  CONSTRAINT `fk_spk_alt_aspek` FOREIGN KEY (`id_aspek`) REFERENCES `ref_aspek_perkembangan` (`id_aspek`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_alt_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_alt_perhitungan` FOREIGN KEY (`id_perhitungan`) REFERENCES `spk_perhitungan` (`id_perhitungan`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_alt_rekomendasi` FOREIGN KEY (`id_rekomendasi`) REFERENCES `spk_rekomendasi_detail` (`id_rekomendasi`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=271 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `spk_perhitungan_alternatif`
--

LOCK TABLES `spk_perhitungan_alternatif` WRITE;
/*!40000 ALTER TABLE `spk_perhitungan_alternatif` DISABLE KEYS */;
/*!40000 ALTER TABLE `spk_perhitungan_alternatif` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `spk_rekomendasi_detail`
--

DROP TABLE IF EXISTS `spk_rekomendasi_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spk_rekomendasi_detail` (
  `id_rekomendasi` int(11) NOT NULL AUTO_INCREMENT,
  `id_perhitungan` int(11) NOT NULL,
  `id_anak` int(11) NOT NULL,
  `id_periode` int(11) NOT NULL,
  `id_penilaian` int(11) NOT NULL,
  `id_aspek` int(11) NOT NULL,
  `kode_aspek_snapshot` varchar(40) NOT NULL,
  `nama_aspek_snapshot` varchar(100) NOT NULL,
  `urutan_aspek` tinyint(3) NOT NULL DEFAULT 1,
  `skor_perkembangan_anak` tinyint(3) unsigned NOT NULL,
  `status_aspek` enum('direkomendasikan','belum_tersedia','seri_perlu_konfirmasi') NOT NULL DEFAULT 'belum_tersedia',
  `id_kegiatan` int(11) DEFAULT NULL,
  `nama_kegiatan_snapshot` varchar(255) DEFAULT NULL,
  `tingkat_kesulitan_snapshot` varchar(20) DEFAULT NULL,
  `deskripsi_kegiatan_snapshot` text DEFAULT NULL,
  `nilai_preferensi` decimal(10,6) DEFAULT NULL,
  `jumlah_alternatif_dievaluasi` int(11) NOT NULL DEFAULT 0,
  `is_tie` tinyint(1) NOT NULL DEFAULT 0,
  `tie_kandidat_json` longtext DEFAULT NULL,
  `catatan_tie_break` text DEFAULT NULL,
  `alasan_rekomendasi` text DEFAULT NULL,
  `rincian_nilai_kriteria_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id_rekomendasi`),
  UNIQUE KEY `uq_spk_perhitungan_aspek` (`id_perhitungan`,`id_aspek`),
  KEY `fk_spk_rek_periode` (`id_periode`),
  KEY `fk_spk_rek_penilaian` (`id_penilaian`),
  KEY `fk_spk_rek_aspek` (`id_aspek`),
  KEY `idx_spk_rek_anak_periode` (`id_anak`,`id_periode`),
  KEY `idx_spk_rek_kegiatan` (`id_kegiatan`),
  CONSTRAINT `fk_spk_rek_anak` FOREIGN KEY (`id_anak`) REFERENCES `anak` (`id_anak`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_rek_aspek` FOREIGN KEY (`id_aspek`) REFERENCES `ref_aspek_perkembangan` (`id_aspek`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_rek_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_rek_penilaian` FOREIGN KEY (`id_penilaian`) REFERENCES `penilaian_umum_header` (`id_penilaian`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_rek_perhitungan` FOREIGN KEY (`id_perhitungan`) REFERENCES `spk_perhitungan` (`id_perhitungan`) ON DELETE CASCADE,
  CONSTRAINT `fk_spk_rek_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_penilaian` (`id_periode`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=400 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `spk_rekomendasi_detail`
--

LOCK TABLES `spk_rekomendasi_detail` WRITE;
/*!40000 ALTER TABLE `spk_rekomendasi_detail` DISABLE KEYS */;
/*!40000 ALTER TABLE `spk_rekomendasi_detail` ENABLE KEYS */;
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

-- Dump completed on 2026-11-13 13:57:54
