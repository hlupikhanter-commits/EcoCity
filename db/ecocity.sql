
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
DROP TABLE IF EXISTS `applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `format` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `team` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `times` json NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned DEFAULT NULL,
  `pending_email` varchar(255) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),`email`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pending_email` (`pending_email`),
  KEY `status` (`status`,`created_at`),
  KEY `email` (`email`),
  KEY `name` (`name`),
  KEY `direction_id` (`direction_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `applications` WRITE;
/*!40000 ALTER TABLE `applications` DISABLE KEYS */;
INSERT INTO `applications` (`id`, `created_at`, `updated_at`, `name`, `email`, `phone`, `format`, `team`, `direction_id`, `times`, `comment`, `status`, `reason`, `user_id`) VALUES (1,'2026-12-22 18:17:08','2026-12-22 18:17:08','Анна Ким','guest0@example.org','+77010002220','solo',NULL,1,'[\"weekend\"]',NULL,'pending',NULL,NULL),(2,'2026-12-22 18:17:08','2026-12-22 18:17:08','Али Омаров','guest1@example.org','+77010002221','team','Листопад',1,'[\"weekend\"]',NULL,'pending',NULL,NULL),(3,'2026-12-22 18:17:08','2026-12-22 18:17:08','Ирина Ли','guest2@example.org','+77010002222','team','Новые лица',1,'[\"weekend\"]',NULL,'pending',NULL,NULL),(4,'2026-12-22 18:17:08','2026-12-22 18:17:08','Дарья Ахметова','user29@ecocity.wsk','+77010000029','solo',NULL,1,'[\"weekend\"]',NULL,'approved',NULL,29),(5,'2026-12-22 18:17:08','2026-12-22 18:17:08','Иван Иванов','guest4@example.org','+77010002224','solo',NULL,1,'[\"weekend\"]',NULL,'rejected','Недостаточно данных',NULL);
/*!40000 ALTER TABLE `applications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `actor_id` bigint unsigned DEFAULT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `object_id` bigint unsigned DEFAULT NULL,
  `before_data` json DEFAULT NULL,
  `after_data` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `action` (`action`),
  KEY `entity` (`entity`),
  KEY `created_at` (`created_at`),
  KEY `actor_id` (`actor_id`),
  CONSTRAINT `audits_ibfk_1` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audits` WRITE;
/*!40000 ALTER TABLE `audits` DISABLE KEYS */;
/*!40000 ALTER TABLE `audits` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `directions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `photo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `directions` WRITE;
/*!40000 ALTER TABLE `directions` DISABLE KEYS */;
INSERT INTO `directions` VALUES (1,'2026-12-22 18:17:07','2026-12-22 18:17:07','Уборка парков и скверов','park'),(2,'2026-12-22 18:17:07','2026-12-22 18:17:07','Очистка берегов водоёмов','river'),(3,'2026-12-22 18:17:07','2026-12-22 18:17:07','Уборка городских улиц','street'),(4,'2026-12-22 18:17:07','2026-12-22 18:17:07','Озеленение территорий','greening');
/*!40000 ALTER TABLE `directions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts` datetime NOT NULL,
  `ends` datetime NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` int NOT NULL,
  `opens` datetime NOT NULL,
  `closes` datetime NOT NULL,
  `status` enum('draft','open','closed','done','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int DEFAULT '1',
  `closed_deadline` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `starts` (`starts`),
  KEY `status` (`status`,`closes`),
  KEY `name` (`name`),
  KEY `address` (`address`),
  KEY `direction_id` (`direction_id`),
  CONSTRAINT `events_ibfk_1` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `events_chk_1` CHECK ((`capacity` > 0)),
  CONSTRAINT `events_chk_2` CHECK ((`ends` > `starts`)),
  CONSTRAINT `events_chk_3` CHECK (((`closes` >= `opens`) and (`closes` <= `starts`)))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,'2026-11-13 18:00:00','2026-12-22 18:17:08','Субботник в Центральном парке',1,'Уберём мусор и сухие ветки с дорожек и газонов. Перчатки и инвентарь предоставит EcoCity. Встречаемся у главного входа.','2026-12-30 04:00:00','2026-12-30 08:00:00','Астана, Центральный парк',20,'2026-12-17 18:00:00','2026-12-27 18:00:00','open',NULL,NULL,1,NULL),(2,'2026-11-13 18:00:00','2026-12-22 18:17:08','Очистка берега реки Есиль',2,'Соберём пластик и стекло у воды и отправим на переработку. Перчатки и инвентарь предоставит EcoCity. Встречаемся у главного входа.','2026-12-30 07:00:00','2026-12-30 11:00:00','Астана, Набережная Есиля',15,'2026-12-17 18:00:00','2026-12-28 18:00:00','open',NULL,NULL,1,NULL),(3,'2026-11-13 18:00:00','2026-12-22 18:17:08','Чистые улицы Старого города',3,'Приведём в порядок тротуары и дворы вместе с соседями. Перчатки и инвентарь предоставит EcoCity. Встречаемся у главного входа.','2027-01-04 03:00:00','2027-01-04 06:00:00','Астана, Улица Кенесары, 40',10,'2026-12-19 18:00:00','2027-01-01 18:00:00','open',NULL,NULL,1,NULL),(4,'2026-11-13 18:00:00','2026-12-22 18:17:08','Высадка деревьев в сквере Победы',4,'Посадим молодые деревья и научимся ухаживать за саженцами. Перчатки и инвентарь предоставит EcoCity. Встречаемся у главного входа.','2026-12-25 04:00:00','2026-12-25 09:00:00','Астана, Сквер Победы',30,'2026-12-12 18:00:00','2026-12-21 18:00:00','closed',NULL,NULL,1,'2026-12-21 18:00:00'),(5,'2026-11-13 18:00:00','2026-12-22 18:17:08','Весенняя уборка набережной',2,'Соберём пластик и стекло у воды и отправим на переработку. Перчатки и инвентарь предоставит EcoCity. Встречаемся у главного входа.','2026-12-03 04:00:00','2026-12-03 07:00:00','Астана, Набережная, мост Атырау',25,'2026-11-17 18:00:00','2026-11-30 18:00:00','done',NULL,NULL,1,NULL),(6,'2026-11-13 18:00:00','2026-12-22 18:17:08','Эко-марафон',3,'Приведём в порядок тротуары и дворы вместе с соседями. Перчатки и инвентарь предоставит EcoCity. Встречаемся у главного входа.','2027-01-07 02:00:00','2027-01-07 06:00:00','Астана, Проспект Мангилик Ел',50,'2026-12-12 18:00:00','2027-01-01 18:00:00','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение',NULL,1,NULL),(7,'2026-11-13 18:00:00','2026-12-22 18:17:08','Озеленение школьного двора',4,'Посадим молодые деревья и научимся ухаживать за саженцами. Перчатки и инвентарь предоставит EcoCity. Встречаемся у главного входа.','2027-01-22 04:00:00','2027-01-22 06:00:00','Астана, Школа № 7',20,'2026-12-17 18:00:00','2027-01-16 18:00:00','draft',NULL,NULL,1,NULL),(8,'2026-11-13 18:00:00','2026-12-22 18:17:08','Уборка лесопарка',1,'Уберём мусор и сухие ветки с дорожек и газонов. Перчатки и инвентарь предоставит EcoCity. Встречаемся у главного входа.','2027-01-17 03:00:00','2027-01-17 07:00:00','Астана, Лесопарк, северный вход',40,'2026-12-24 18:00:00','2027-01-11 18:00:00','open',NULL,NULL,1,NULL);
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `invites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `team_id` bigint unsigned NOT NULL,
  `digest` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires` datetime NOT NULL,
  `uses` int DEFAULT '0',
  `max_uses` int NOT NULL,
  `revoked` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `digest` (`digest`),
  KEY `team_id` (`team_id`),
  CONSTRAINT `invites_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `invites` WRITE;
/*!40000 ALTER TABLE `invites` DISABLE KEYS */;
INSERT INTO `invites` VALUES (1,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049','2026-12-25 18:00:00',0,5,0),(2,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04','2026-12-21 18:00:00',0,5,0);
/*!40000 ALTER TABLE `invites` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `memberships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `memberships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `joined` datetime NOT NULL,
  `ended` datetime DEFAULT NULL,
  `reason` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active_user` bigint unsigned GENERATED ALWAYS AS (if((`ended` is null),`user_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `active_user` (`active_user`),
  KEY `team_id` (`team_id`,`ended`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `memberships_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `memberships_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `memberships` WRITE;
/*!40000 ALTER TABLE `memberships` DISABLE KEYS */;
INSERT INTO `memberships` (`id`, `created_at`, `updated_at`, `team_id`, `user_id`, `joined`, `ended`, `reason`) VALUES (1,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,1,'2026-11-12 18:00:00',NULL,NULL),(2,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,2,'2026-11-12 18:00:00',NULL,NULL),(3,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,3,'2026-11-12 18:00:00',NULL,NULL),(4,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,4,'2026-11-12 18:00:00',NULL,NULL),(5,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,5,'2026-12-12 18:00:00',NULL,NULL),(6,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,6,'2026-11-12 18:00:00',NULL,NULL),(7,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,7,'2026-11-12 18:00:00',NULL,NULL),(8,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,8,'2026-11-12 18:00:00',NULL,NULL),(9,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,9,'2026-11-12 18:00:00',NULL,NULL),(10,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,10,'2026-11-12 18:00:00',NULL,NULL),(11,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,11,'2026-11-12 18:00:00',NULL,NULL),(12,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,12,'2026-11-12 18:00:00',NULL,NULL),(13,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,13,'2026-11-12 18:00:00',NULL,NULL),(14,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,14,'2026-11-12 18:00:00',NULL,NULL),(15,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,15,'2026-11-12 18:00:00',NULL,NULL),(16,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,16,'2026-11-12 18:00:00',NULL,NULL),(17,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,17,'2026-11-12 18:00:00',NULL,NULL),(18,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,18,'2026-11-12 18:00:00',NULL,NULL),(19,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,19,'2026-11-12 18:00:00',NULL,NULL),(20,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,20,'2026-11-12 18:00:00',NULL,NULL),(21,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,21,'2026-11-12 18:00:00',NULL,NULL),(22,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,22,'2026-11-12 18:00:00',NULL,NULL),(23,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,23,'2026-11-12 18:00:00',NULL,NULL),(24,'2026-12-22 18:17:08','2026-12-22 18:17:08',5,24,'2026-11-12 18:00:00',NULL,NULL),(25,'2026-12-22 18:17:08','2026-12-22 18:17:08',5,25,'2026-11-12 18:00:00',NULL,NULL),(26,'2026-12-22 18:17:08','2026-12-22 18:17:08',6,26,'2026-11-12 18:00:00',NULL,NULL),(27,'2026-12-22 18:17:08','2026-12-22 18:17:08',7,27,'2026-11-12 18:00:00','2026-11-22 18:00:00','Команда расформирована');
/*!40000 ALTER TABLE `memberships` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000001_ecocity',1),(5,'2026_01_02_000001_link_sessions',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `user_id` bigint unsigned NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`read_at`),
  CONSTRAINT `notices_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notices` WRITE;
/*!40000 ALTER TABLE `notices` DISABLE KEYS */;
INSERT INTO `notices` VALUES (1,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,'Добро пожаловать в EcoCity','2026-12-22 18:17:08'),(2,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,'Команда в листе ожидания',NULL),(3,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,'Новая заявка от Арсена',NULL);
/*!40000 ALTER TABLE `notices` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `present` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `registration_id` (`registration_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `participants_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `participants_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `participants` WRITE;
/*!40000 ALTER TABLE `participants` DISABLE KEYS */;
INSERT INTO `participants` VALUES (1,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,1,0),(2,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,2,0),(3,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,3,0),(4,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,4,0),(5,'2026-12-22 18:17:08','2026-12-22 18:17:08',1,5,0),(6,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,6,0),(7,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,7,0),(8,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,8,0),(9,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,9,0),(10,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,10,0),(11,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,11,0),(12,'2026-12-22 18:17:08','2026-12-22 18:17:08',2,12,0),(13,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,13,0),(14,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,14,0),(15,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,15,0),(16,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,16,0),(17,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,17,0),(18,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,18,0),(19,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,19,0),(20,'2026-12-22 18:17:08','2026-12-22 18:17:08',3,20,0),(21,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,13,0),(22,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,14,0),(23,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,15,0),(24,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,16,0),(25,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,17,0),(26,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,18,0),(27,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,19,0),(28,'2026-12-22 18:17:08','2026-12-22 18:17:08',4,20,0),(29,'2026-12-22 18:17:08','2026-12-22 18:17:08',5,1,0),(30,'2026-12-22 18:17:08','2026-12-22 18:17:08',5,2,0),(31,'2026-12-22 18:17:08','2026-12-22 18:17:08',5,3,0),(32,'2026-12-22 18:17:08','2026-12-22 18:17:08',5,4,0),(33,'2026-12-22 18:17:08','2026-12-22 18:17:08',5,5,0),(34,'2026-12-22 18:17:08','2026-12-22 18:17:08',6,21,0),(35,'2026-12-22 18:17:08','2026-12-22 18:17:08',6,22,0),(36,'2026-12-22 18:17:08','2026-12-22 18:17:08',6,23,0),(37,'2026-12-22 18:17:08','2026-12-22 18:17:08',7,24,0),(38,'2026-12-22 18:17:08','2026-12-22 18:17:08',7,25,0),(39,'2026-12-22 18:17:08','2026-12-22 18:17:08',8,1,1),(40,'2026-12-22 18:17:08','2026-12-22 18:17:08',8,2,1),(41,'2026-12-22 18:17:08','2026-12-22 18:17:08',8,3,1),(42,'2026-12-22 18:17:08','2026-12-22 18:17:08',8,4,1),(43,'2026-12-22 18:17:08','2026-12-22 18:17:08',9,13,1),(44,'2026-12-22 18:17:08','2026-12-22 18:17:08',9,14,1),(45,'2026-12-22 18:17:08','2026-12-22 18:17:08',9,15,1),(46,'2026-12-22 18:17:08','2026-12-22 18:17:08',9,16,1),(47,'2026-12-22 18:17:08','2026-12-22 18:17:08',9,17,1),(48,'2026-12-22 18:17:08','2026-12-22 18:17:08',9,18,1),(49,'2026-12-22 18:17:08','2026-12-22 18:17:08',9,19,0),(50,'2026-12-22 18:17:08','2026-12-22 18:17:08',9,20,0),(51,'2026-12-22 18:17:08','2026-12-22 18:17:08',10,6,0),(52,'2026-12-22 18:17:08','2026-12-22 18:17:08',10,7,0),(53,'2026-12-22 18:17:08','2026-12-22 18:17:08',10,8,0),(54,'2026-12-22 18:17:08','2026-12-22 18:17:08',10,9,0),(55,'2026-12-22 18:17:08','2026-12-22 18:17:08',10,10,0),(56,'2026-12-22 18:17:08','2026-12-22 18:17:08',10,11,0),(57,'2026-12-22 18:17:08','2026-12-22 18:17:08',10,12,0);
/*!40000 ALTER TABLE `participants` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `team_id` bigint unsigned NOT NULL,
  `event_id` bigint unsigned NOT NULL,
  `status` enum('confirmed','waiting','withdrawn','excluded','cancelled','expired') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `active_team` bigint unsigned GENERATED ALWAYS AS (if((`status` in (_utf8mb4'confirmed',_utf8mb4'waiting')),`team_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_id` (`event_id`,`active_team`),
  KEY `event_id_2` (`event_id`,`status`,`created_at`),
  KEY `team_id` (`team_id`,`status`),
  CONSTRAINT `registrations_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `registrations_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `registrations` WRITE;
/*!40000 ALTER TABLE `registrations` DISABLE KEYS */;
INSERT INTO `registrations` (`id`, `created_at`, `updated_at`, `team_id`, `event_id`, `status`, `reason`) VALUES (1,'2026-12-18 18:00:00','2026-12-22 18:17:08',1,1,'confirmed',NULL),(2,'2026-12-18 18:00:00','2026-12-22 18:17:08',2,1,'confirmed',NULL),(3,'2026-12-18 18:00:00','2026-12-22 18:17:08',3,2,'confirmed',NULL),(4,'2026-12-20 18:00:00','2026-12-22 18:17:08',3,3,'confirmed',NULL),(5,'2026-12-20 18:00:00','2026-12-22 18:17:08',1,3,'waiting',NULL),(6,'2026-12-13 18:00:00','2026-12-22 18:17:08',4,4,'confirmed',NULL),(7,'2026-12-13 18:00:00','2026-12-22 18:17:08',5,4,'confirmed',NULL),(8,'2026-11-18 18:00:00','2026-12-22 18:17:08',1,5,'confirmed',NULL),(9,'2026-11-18 18:00:00','2026-12-22 18:17:08',3,5,'confirmed',NULL),(10,'2026-12-13 18:00:00','2026-12-22 18:17:08',2,6,'cancelled',NULL);
/*!40000 ALTER TABLE `registrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` enum('pending','approved','rejected','withdrawn','void') COLLATE utf8mb4_unicode_ci NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `pending` bigint unsigned GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),`user_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_id` (`team_id`,`pending`),
  KEY `status` (`status`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `requests` WRITE;
/*!40000 ALTER TABLE `requests` DISABLE KEYS */;
INSERT INTO `requests` (`id`, `created_at`, `updated_at`, `team_id`, `user_id`, `status`, `comment`) VALUES (1,'2026-12-22 15:17:08','2026-12-22 15:17:08',4,27,'pending',NULL),(2,'2026-12-22 15:17:08','2026-12-22 15:17:08',1,28,'pending',NULL),(3,'2026-12-22 15:17:08','2026-12-22 15:17:08',3,28,'pending',NULL),(4,'2026-12-22 15:17:08','2026-12-22 16:17:08',2,29,'rejected',NULL);
/*!40000 ALTER TABLE `requests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`),
  CONSTRAINT `sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `captain_id` bigint unsigned NOT NULL,
  `ended` datetime DEFAULT NULL,
  `active_name` varchar(50) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`ended` is null),lower(regexp_replace(trim(`name`),_utf8mb4' +',_utf8mb4' ')),NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `active_name` (`active_name`),
  KEY `name` (`name`),
  KEY `ended` (`ended`),
  KEY `captain_id` (`captain_id`),
  CONSTRAINT `teams_ibfk_1` FOREIGN KEY (`captain_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `created_at`, `updated_at`, `name`, `description`, `captain_id`, `ended`) VALUES (1,'2026-11-12 18:00:00','2026-12-22 18:17:08','Зелёный патруль','Команда «Зелёный патруль» объединяет соседей и друзей для заботы о зелёных уголках Астаны.',1,NULL),(2,'2026-11-12 18:00:00','2026-12-22 18:17:08','Чистый берег','Команда «Чистый берег» объединяет соседей и друзей для заботы о зелёных уголках Астаны.',6,NULL),(3,'2026-11-12 18:00:00','2026-12-22 18:17:08','Эко-десант','Команда «Эко-десант» объединяет соседей и друзей для заботы о зелёных уголках Астаны.',13,NULL),(4,'2026-11-12 18:00:00','2026-12-22 18:17:08','Листопад','Команда «Листопад» объединяет соседей и друзей для заботы о зелёных уголках Астаны.',21,NULL),(5,'2026-11-12 18:00:00','2026-12-22 18:17:08','Городские садовники','Команда «Городские садовники» объединяет соседей и друзей для заботы о зелёных уголках Астаны.',24,NULL),(6,'2026-11-12 18:00:00','2026-12-22 18:17:08','Одиночка','Команда «Одиночка» объединяет соседей и друзей для заботы о зелёных уголках Астаны.',26,NULL),(7,'2026-11-12 18:00:00','2026-12-22 18:17:08','Старая гвардия','Команда «Старая гвардия» объединяет соседей и друзей для заботы о зелёных уголках Астаны.',27,'2026-11-22 18:00:00');
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `transitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transitions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `event_id` bigint unsigned NOT NULL,
  `actor_id` bigint unsigned DEFAULT NULL,
  `previous` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `current_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `event_id` (`event_id`),
  KEY `actor_id` (`actor_id`),
  CONSTRAINT `transitions_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transitions_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `transitions` WRITE;
/*!40000 ALTER TABLE `transitions` DISABLE KEYS */;
INSERT INTO `transitions` VALUES (1,'2026-12-17 18:00:00','2026-12-22 18:17:08',1,31,'draft','open',NULL),(2,'2026-12-17 18:00:00','2026-12-22 18:17:08',2,31,'draft','open',NULL),(3,'2026-12-17 18:00:00','2026-12-22 18:17:08',3,31,'draft','open',NULL),(4,'2026-12-12 18:00:00','2026-12-22 18:17:08',4,31,'draft','open',NULL),(5,'2026-12-21 18:00:00','2026-12-22 18:17:08',4,31,'open','closed',NULL),(6,'2026-11-17 18:00:00','2026-12-22 18:17:08',5,31,'draft','open',NULL),(7,'2026-11-30 18:00:00','2026-12-22 18:17:08',5,31,'open','closed',NULL),(8,'2026-12-03 18:00:00','2026-12-22 18:17:08',5,31,'closed','done',NULL),(9,'2026-12-12 18:00:00','2026-12-22 18:17:08',6,31,'draft','open',NULL),(10,'2026-12-21 18:00:00','2026-12-22 18:17:08',6,31,'open','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение'),(11,'2026-12-17 18:00:00','2026-12-22 18:17:08',8,31,'draft','open',NULL);
/*!40000 ALTER TABLE `transitions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'user',
  `is_blocked` tinyint(1) DEFAULT '0',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `temporary` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `phone` (`phone`),
  KEY `name` (`name`),
  KEY `created_at` (`created_at`),
  KEY `is_blocked` (`is_blocked`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Алия Ким','user01@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000001','user',0,NULL,0),(2,'Арман Садыков','user02@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000002','user',0,NULL,0),(3,'Дана Орлова','user03@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000003','user',0,NULL,0),(4,'Марат Ли','user04@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000004','user',0,NULL,0),(5,'Диана Ахметова','user05@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000005','user',0,NULL,0),(6,'Нурлан Петров','user06@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000006','user',0,NULL,0),(7,'Алина Ким','user07@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000007','user',0,NULL,0),(8,'Руслан Садыков','user08@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000008','user',0,NULL,0),(9,'Айша Орлова','user09@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000009','user',0,NULL,0),(10,'Алан Ли','user10@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000010','user',0,NULL,0),(11,'Мария Ахметова','user11@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000011','user',0,NULL,0),(12,'Антон Петров','user12@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000012','user',0,NULL,0),(13,'София Ким','user13@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000013','user',0,NULL,0),(14,'Бекзат Садыков','user14@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000014','user',0,NULL,0),(15,'Айжан Орлова','user15@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000015','user',0,NULL,0),(16,'Самат Ли','user16@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000016','user',0,NULL,0),(17,'Камилла Ахметова','user17@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000017','user',0,NULL,0),(18,'Егор Петров','user18@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000018','user',0,NULL,0),(19,'Алия Ким','user19@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000019','user',0,NULL,0),(20,'Кирилл Садыков','user20@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000020','user',0,NULL,0),(21,'Елена Орлова','user21@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000021','user',0,NULL,0),(22,'Алихан Ли','user22@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000022','user',0,NULL,0),(23,'Жанна Ахметова','user23@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000023','user',0,NULL,0),(24,'Роман Петров','user24@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000024','user',0,NULL,0),(25,'Аделя Ким','user25@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000025','user',0,NULL,0),(26,'Дамир Садыков','user26@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000026','user',0,NULL,0),(27,'Карина Орлова','user27@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000027','user',0,NULL,0),(28,'Арсен Ли','user28@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000028','user',0,NULL,0),(29,'Дарья Ахметова','user29@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000029','user',0,NULL,0),(30,'Тимур Петров','user30@ecocity.wsk',NULL,'$2y$12$8ihqnVpi4KKntDMkyH6fc.DVuGeSduJiNB.bCh41HbY/gk2UhLgye',NULL,'2026-10-23 18:00:00',NULL,'+77010000030','user',1,'Нарушение правил сообщества',0),(31,'Администратор EcoCity','admin@ecocity.wsk',NULL,'$2y$12$NI6ZZy/IsxGCD9drPHdUze25sorwZW02D7jABItto1T6JqPNC14TO',NULL,'2026-09-23 18:00:00',NULL,'+77010001111','admin',0,NULL,0),(32,'Второй администратор','admin2@ecocity.wsk',NULL,'$2y$12$jn/cMHpTJyTBrD.od2WgS.PEmiVNwnRwkY7hQVyGf0ZzT/i8RS.5e',NULL,'2026-09-23 18:00:00',NULL,'+77010001112','admin',0,NULL,0);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

