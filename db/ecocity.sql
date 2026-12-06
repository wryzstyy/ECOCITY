-- MySQL dump 10.13  Distrib 8.4.8, for Win64 (x86_64)
--
-- Host: 127.0.1.31    Database: ecocity
-- ------------------------------------------------------
-- Server version	8.4.8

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
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `directions`
--

DROP TABLE IF EXISTS `directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `directions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `placeholder_image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` tinyint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `directions_slug_unique` (`slug`),
  UNIQUE KEY `directions_name_unique` (`name`),
  KEY `directions_sort_order_index` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `directions`
--

LOCK TABLES `directions` WRITE;
/*!40000 ALTER TABLE `directions` DISABLE KEYS */;
INSERT INTO `directions` VALUES (1,'parks','Уборка парков и скверов','Очищаем зелёные зоны города от мусора, листвы и сухих веток, поддерживаем чистоту парков и скверов для отдыха жителей.','images/event-park.jpg',1,'2026-12-06 14:01:09','2026-12-06 14:01:09'),(2,'water','Очистка берегов водоёмов','Собираем пластик и бытовые отходы на берегах рек и озёр, предотвращая загрязнение водных экосистем.','images/event-river.jpg',2,'2026-12-06 14:01:09','2026-12-06 14:01:09'),(3,'streets','Уборка городских улиц','Приводим в порядок дворы, улицы, тротуары и общественные пространства, популяризируем раздельный сбор отходов.','images/event-street.jpg',3,'2026-12-06 14:01:09','2026-12-06 14:01:09'),(4,'greening','Озеленение территорий','Высаживаем молодые деревья, кустарники и цветы, ухаживаем за городскими насаждениями и создаём новые зелёные уголки.','images/event-greening.jpg',4,'2026-12-06 14:01:09','2026-12-06 14:01:09');
/*!40000 ALTER TABLE `directions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registration_participants`
--

DROP TABLE IF EXISTS `event_registration_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registration_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attended` tinyint(1) DEFAULT NULL,
  `attendance_marked_at` datetime DEFAULT NULL,
  `attendance_marked_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `erp_registration_user_unique` (`event_registration_id`,`user_id`),
  KEY `event_registration_participants_attendance_marked_by_foreign` (`attendance_marked_by`),
  KEY `event_registration_participants_user_id_attended_index` (`user_id`,`attended`),
  KEY `event_registration_participants_attended_index` (`attended`),
  CONSTRAINT `event_registration_participants_attendance_marked_by_foreign` FOREIGN KEY (`attendance_marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_registration_participants_event_registration_id_foreign` FOREIGN KEY (`event_registration_id`) REFERENCES `event_registrations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `event_registration_participants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registration_participants`
--

LOCK TABLES `event_registration_participants` WRITE;
/*!40000 ALTER TABLE `event_registration_participants` DISABLE KEYS */;
INSERT INTO `event_registration_participants` VALUES (1,1,3,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(2,1,4,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(3,1,5,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(4,1,6,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(5,1,7,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(6,2,8,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(7,2,9,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(8,2,10,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(9,2,11,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(10,2,12,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(11,2,13,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(12,2,14,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(13,3,15,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(14,3,16,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(15,3,17,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(16,3,18,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(17,3,19,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(18,3,20,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(19,3,21,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(20,3,22,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(21,4,15,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(22,4,16,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(23,4,17,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(24,4,18,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(25,4,19,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(26,4,20,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(27,4,21,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(28,4,22,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(29,6,23,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(30,6,24,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(31,6,25,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(32,7,26,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(33,7,27,NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(34,8,3,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(35,8,4,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(36,8,5,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(37,8,6,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(38,9,15,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(39,9,16,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(40,9,17,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(41,9,18,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(42,9,19,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(43,9,20,1,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(44,9,21,0,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(45,9,22,0,'2026-11-18 10:00:00',1,'2026-12-06 14:01:10','2026-12-06 14:01:10');
/*!40000 ALTER TABLE `event_registration_participants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registrations`
--

DROP TABLE IF EXISTS `event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `registered_by` bigint unsigned DEFAULT NULL,
  `status` enum('confirmed','waitlisted','cancelled_by_team','excluded_by_admin','cancelled_event','waitlist_expired') COLLATE utf8mb4_unicode_ci NOT NULL,
  `participants_count` int unsigned NOT NULL,
  `waitlisted_at` datetime DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `exclusion_reason` text COLLATE utf8mb4_unicode_ci,
  `active_event_team_key` varchar(64) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`status` in (_utf8mb4'confirmed',_utf8mb4'waitlisted')),concat(`event_id`,_utf8mb4':',`team_id`),NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_registrations_active_event_team_unique` (`active_event_team_key`),
  KEY `event_registrations_registered_by_foreign` (`registered_by`),
  KEY `event_registrations_event_id_status_index` (`event_id`,`status`),
  KEY `event_registrations_team_id_status_index` (`team_id`,`status`),
  KEY `er_waitlist_fifo_idx` (`event_id`,`status`,`waitlisted_at`,`id`),
  CONSTRAINT `event_registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `event_registrations_registered_by_foreign` FOREIGN KEY (`registered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_event_registrations_participants_count` CHECK ((`participants_count` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registrations`
--

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
INSERT INTO `event_registrations` (`id`, `event_id`, `team_id`, `registered_by`, `status`, `participants_count`, `waitlisted_at`, `confirmed_at`, `cancelled_at`, `exclusion_reason`, `created_at`, `updated_at`) VALUES (1,1,1,3,'confirmed',5,NULL,'2026-12-03 07:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(2,1,2,8,'confirmed',7,NULL,'2026-12-03 09:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(3,2,3,15,'confirmed',8,NULL,'2026-12-03 10:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(4,3,3,15,'confirmed',8,NULL,'2026-12-05 05:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(5,3,1,3,'waitlisted',5,'2026-12-05 07:00:00',NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(6,4,4,23,'confirmed',3,NULL,'2026-11-29 06:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(7,4,5,26,'confirmed',2,NULL,'2026-11-30 10:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(8,5,1,3,'confirmed',4,NULL,'2026-11-07 05:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(9,5,3,15,'confirmed',8,NULL,'2026-11-08 05:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(10,6,2,8,'cancelled_event',7,NULL,'2026-11-29 07:00:00','2026-12-04 11:00:00','Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-06 14:01:10','2026-12-06 14:01:10');
/*!40000 ALTER TABLE `event_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_status_histories`
--

DROP TABLE IF EXISTS `event_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `from_status` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `event_status_histories_changed_by_foreign` (`changed_by`),
  KEY `event_status_histories_event_id_created_at_index` (`event_id`,`created_at`),
  CONSTRAINT `event_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_status_histories_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_status_histories`
--

LOCK TABLES `event_status_histories` WRITE;
/*!40000 ALTER TABLE `event_status_histories` DISABLE KEYS */;
INSERT INTO `event_status_histories` VALUES (1,1,1,0,'draft','registration_open','Мероприятие опубликовано','2026-12-01 00:00:00'),(2,2,1,0,'draft','registration_open','Мероприятие опубликовано','2026-12-01 01:00:00'),(3,3,1,0,'draft','registration_open','Мероприятие опубликовано','2026-12-03 00:00:00'),(4,8,1,0,'draft','registration_open','Мероприятие опубликовано','2026-12-05 00:00:00'),(5,4,1,0,'draft','registration_open','Публикация мероприятия','2026-11-26 00:00:00'),(6,4,1,0,'registration_open','registration_closed','Регистрация закрыта по завершении приёма заявок','2026-12-06 13:59:00'),(7,5,1,0,'draft','registration_open','Публикация мероприятия','2026-11-01 00:00:00'),(8,5,1,0,'registration_open','registration_closed','Закрытие регистрации перед мероприятием','2026-11-15 13:59:00'),(9,5,1,0,'registration_closed','completed','Мероприятие успешно проведено','2026-11-17 04:00:00'),(10,6,1,0,'draft','registration_open','Публикация эко-марафона','2026-11-26 02:00:00'),(11,6,1,0,'registration_open','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-04 06:00:00');
/*!40000 ALTER TABLE `event_status_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `direction_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_participants` int unsigned NOT NULL,
  `registration_starts_at` datetime NOT NULL,
  `registration_ends_at` datetime NOT NULL,
  `status` enum('draft','registration_open','registration_closed','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `image_thumb` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_full` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancel_reason` text COLLATE utf8mb4_unicode_ci,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_created_by_foreign` (`created_by`),
  KEY `events_status_index` (`status`),
  KEY `events_starts_at_index` (`starts_at`),
  KEY `events_registration_ends_at_index` (`registration_ends_at`),
  KEY `events_status_starts_at_index` (`status`,`starts_at`),
  KEY `events_direction_id_status_index` (`direction_id`,`status`),
  CONSTRAINT `events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `events_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_events_dates` CHECK ((`ends_at` > `starts_at`)),
  CONSTRAINT `chk_events_max_participants` CHECK ((`max_participants` > 0)),
  CONSTRAINT `chk_events_registration_before_start` CHECK ((`registration_ends_at` <= `starts_at`)),
  CONSTRAINT `chk_events_registration_dates` CHECK ((`registration_ends_at` >= `registration_starts_at`))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,1,1,'Субботник в Центральном парке','Приглашаем команды волонтёров на весеннюю уборку аллей, газонов и зон отдыха Центрального парка.\n\nМы соберём бытовой мусор, сухую листву и ветки, а собранный пластик отправим на переработку. Всем участникам на месте выдаются перчатки, мешки, инвентарь и проводится инструктаж по технике безопасности.','2026-12-14 05:00:00','2026-12-14 09:00:00','Центральный парк культуры и отдыха, главный вход, Астана',20,'2026-12-02 04:00:00','2026-12-12 18:59:00','registration_open',NULL,NULL,NULL,1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(2,2,1,'Очистка берега реки Есиль','Экологическая акция по очистке прибрежной линии реки Есиль от пластика и бытового мусора.\n\nЧистый берег — это чистая вода и сохранённая природа для жителей города. Весь собранный пластик и стекло сортируются на месте и передаются партнёрам на переработку.','2026-12-14 08:00:00','2026-12-14 12:00:00','Набережная реки Есиль, район моста Караоткель, Астана',15,'2026-12-02 04:00:00','2026-12-13 18:59:00','registration_open',NULL,NULL,NULL,1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(3,3,1,'Чистые улицы Старого города','Командная уборка тротуаров, скверов и дворовых территорий в исторической части города.\n\nУчастники наведут порядок на общественных пространствах и проведут мини-акцию по раздельному сбору отходов для жителей района.','2026-12-19 04:00:00','2026-12-19 07:00:00','ул. Кенесары, площадь у сквера, Старый город, Астана',10,'2026-12-04 04:00:00','2026-12-17 18:59:00','registration_open',NULL,NULL,NULL,1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(4,4,1,'Высадка деревьев в сквере Победы','Масштабная акция по озеленению сквера Победы: высаживаем молодые саженцы берёзы, сосны и декоративных кустарников.\n\nИнвентарь, саженцы и поливочный материал предоставляет EcoCity. После высадки команды закрепляют информационные таблички.','2026-12-09 05:00:00','2026-12-09 10:00:00','Сквер Победы, проспект Женис, Астана',30,'2026-11-27 04:00:00','2026-12-06 18:59:00','registration_closed',NULL,NULL,NULL,1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(5,2,1,'Весенняя уборка набережной','Традиционная весенняя акция по уборке набережной после таяния снега.\n\nВолонтёрские команды очистили более двух километров береговой линии и собрали десятки мешков пластика и бытовых отходов для дальнейшей переработки.','2026-11-17 05:00:00','2026-11-17 08:00:00','Центральная набережная реки Есиль, Астана',25,'2026-11-02 04:00:00','2026-11-15 18:59:00','completed',NULL,NULL,NULL,1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(6,3,1,'Эко-марафон','Городской экологический марафон по сбору и сортировке мусора вдоль центральных проспектов.\n\nКоманды соревнуются в объёме собранного вторсырья и чистоте закреплённых участков.','2026-12-22 03:00:00','2026-12-22 07:00:00','Проспект Мангилик Ел, 1, Астана',50,'2026-11-27 04:00:00','2026-12-17 18:59:00','cancelled',NULL,NULL,'Неблагоприятный прогноз погоды: штормовое предупреждение',1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(7,4,1,'Озеленение школьного двора','Совместная акция по благоустройству и озеленению территории школьного двора: посадка аллеи деревьев и оформление цветочных клумб.\n\nМероприятие готовится к публикации после согласования точного количества саженцев.','2027-01-06 05:00:00','2027-01-06 08:00:00','Школа-гимназия №17, ул. Сарыарка, 24, Астана',20,'2026-12-12 04:00:00','2027-01-01 18:59:00','draft',NULL,NULL,NULL,1,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(8,1,1,'Уборка лесопарка','Большой субботник в пригородной зоне зелёного пояса и лесопарке.\n\nОчистим лесные тропы и поляны от бытовых отходов, оставленных после пикников, и установим информационные таблички о бережном отношении к природе.','2027-01-01 05:00:00','2027-01-01 09:00:00','Зелёный пояс, лесопарк «Коктал», Астана',40,'2026-12-09 04:00:00','2026-12-27 18:59:00','registration_open',NULL,NULL,NULL,1,'2026-12-06 14:01:10','2026-12-06 14:01:10');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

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

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000010_create_directions_table',1),(5,'2026_01_01_000020_create_teams_and_memberships_tables',1),(6,'2026_01_01_000030_create_events_and_registrations_tables',1),(7,'2026_01_01_000040_create_volunteer_applications_table',1),(8,'2026_01_01_000050_create_notifications_and_audit_logs_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_unread_idx` (`notifiable_id`,`notifiable_type`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('411003b6-7b11-45da-943c-7d8af471f1cf','App\\Notifications\\EcoCityNotification','App\\Models\\User',3,'{\"title\":\"Регистрация подтверждена\",\"message\":\"Регистрация команды «Зелёный патруль» на мероприятие «Субботник в Центральном парке» подтверждена.\",\"url\":\"\\/events\\/1\"}','2026-12-04 08:00:00','2026-12-03 02:00:00','2026-12-04 08:00:00'),('b644fb4d-5898-4f44-9cbc-7737e00fc357','App\\Notifications\\EcoCityNotification','App\\Models\\User',3,'{\"title\":\"Команда в листе ожидания\",\"message\":\"Команда «Зелёный патруль» добавлена в лист ожидания мероприятия «Чистые улицы Старого города».\",\"url\":\"\\/events\\/3\"}',NULL,'2026-12-05 02:00:00','2026-12-05 02:00:00'),('cd90cfee-816d-4739-b1af-fc4dfbbebc42','App\\Notifications\\EcoCityNotification','App\\Models\\User',3,'{\"title\":\"Новая заявка в команду\",\"message\":\"Пользователь Гульнар Абилова подал заявку на вступление в команду «Зелёный патруль».\",\"url\":\"\\/teams\\/1\"}',NULL,'2026-12-06 04:00:00','2026-12-06 04:00:00');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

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

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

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
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_invitations`
--

DROP TABLE IF EXISTS `team_invitations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_invitations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_uses` int unsigned NOT NULL,
  `uses_count` int unsigned NOT NULL DEFAULT '0',
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_invitations_token_hash_unique` (`token_hash`),
  KEY `team_invitations_created_by_foreign` (`created_by`),
  KEY `team_invitations_team_id_created_at_index` (`team_id`,`created_at`),
  KEY `team_invitations_expires_at_index` (`expires_at`),
  CONSTRAINT `team_invitations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `team_invitations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_team_invitations_max_uses` CHECK ((`max_uses` > 0)),
  CONSTRAINT `chk_team_invitations_uses_count` CHECK ((`uses_count` <= `max_uses`))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_invitations`
--

LOCK TABLES `team_invitations` WRITE;
/*!40000 ALTER TABLE `team_invitations` DISABLE KEYS */;
INSERT INTO `team_invitations` VALUES (1,2,8,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049',5,0,'2026-12-09 19:01:09',NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(2,2,8,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04',5,0,'2026-12-05 19:01:09',NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10');
/*!40000 ALTER TABLE `team_invitations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_join_requests`
--

DROP TABLE IF EXISTS `team_join_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_join_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` enum('pending','approved','rejected','withdrawn','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `comment` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `active_pending_key` varchar(64) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),concat(`team_id`,_utf8mb4':',`user_id`),NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_join_requests_active_pending_unique` (`active_pending_key`),
  KEY `team_join_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `team_join_requests_team_id_status_index` (`team_id`,`status`),
  KEY `team_join_requests_user_id_status_index` (`user_id`,`status`),
  KEY `tjr_cooldown_idx` (`team_id`,`user_id`,`status`,`reviewed_at`),
  CONSTRAINT `team_join_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `team_join_requests_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `team_join_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_join_requests`
--

LOCK TABLES `team_join_requests` WRITE;
/*!40000 ALTER TABLE `team_join_requests` DISABLE KEYS */;
INSERT INTO `team_join_requests` (`id`, `team_id`, `user_id`, `status`, `comment`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES (1,4,29,'pending',NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(2,1,30,'pending',NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(3,3,30,'pending',NULL,NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(4,2,31,'rejected','На данный момент набор временно закрыт.',8,'2026-12-06 17:01:09','2026-12-06 14:01:10','2026-12-06 14:01:10');
/*!40000 ALTER TABLE `team_join_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_memberships`
--

DROP TABLE IF EXISTS `team_memberships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_memberships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_captain` tinyint(1) NOT NULL DEFAULT '0',
  `joined_at` datetime NOT NULL,
  `left_at` datetime DEFAULT NULL,
  `leave_reason` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active_user_id` bigint unsigned GENERATED ALWAYS AS (if((`left_at` is null),`user_id`,NULL)) STORED,
  `active_captain_team_id` bigint unsigned GENERATED ALWAYS AS (if(((`left_at` is null) and (`is_captain` = 1)),`team_id`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_memberships_active_user_unique` (`active_user_id`),
  UNIQUE KEY `team_memberships_active_captain_team_unique` (`active_captain_team_id`),
  KEY `team_memberships_team_id_left_at_index` (`team_id`,`left_at`),
  KEY `team_memberships_user_id_left_at_index` (`user_id`,`left_at`),
  KEY `team_memberships_joined_at_index` (`joined_at`),
  CONSTRAINT `team_memberships_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `team_memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_memberships`
--

LOCK TABLES `team_memberships` WRITE;
/*!40000 ALTER TABLE `team_memberships` DISABLE KEYS */;
INSERT INTO `team_memberships` (`id`, `team_id`, `user_id`, `is_captain`, `joined_at`, `left_at`, `leave_reason`, `created_at`, `updated_at`) VALUES (1,1,3,1,'2026-10-28 05:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(2,1,4,0,'2026-10-28 05:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(3,1,5,0,'2026-10-28 05:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(4,1,6,0,'2026-10-28 05:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(5,1,7,0,'2026-11-27 06:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(6,2,8,1,'2026-10-28 06:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(7,2,9,0,'2026-10-28 06:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(8,2,10,0,'2026-10-28 06:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(9,2,11,0,'2026-10-28 06:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(10,2,12,0,'2026-10-28 06:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(11,2,13,0,'2026-10-28 06:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(12,2,14,0,'2026-10-28 06:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(13,3,15,1,'2026-10-28 07:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(14,3,16,0,'2026-10-28 07:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(15,3,17,0,'2026-10-28 07:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(16,3,18,0,'2026-10-28 07:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(17,3,19,0,'2026-10-28 07:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(18,3,20,0,'2026-10-28 07:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(19,3,21,0,'2026-10-28 07:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(20,3,22,0,'2026-10-28 07:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(21,4,23,1,'2026-10-28 08:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(22,4,24,0,'2026-10-28 08:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(23,4,25,0,'2026-10-28 08:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(24,5,26,1,'2026-10-28 09:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(25,5,27,0,'2026-10-28 09:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(26,6,28,1,'2026-10-28 10:00:00',NULL,NULL,'2026-12-06 14:01:10','2026-12-06 14:01:10'),(27,7,29,1,'2026-10-08 05:00:00','2026-11-07 13:00:00','team_disbanded','2026-12-06 14:01:10','2026-12-06 14:01:10');
/*!40000 ALTER TABLE `team_memberships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teams`
--

DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `normalized_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `disbanded_at` datetime DEFAULT NULL,
  `active_normalized_name` varchar(50) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`disbanded_at` is null),`normalized_name`,NULL)) STORED,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_active_normalized_name_unique` (`active_normalized_name`),
  KEY `teams_name_index` (`name`),
  KEY `teams_disbanded_at_index` (`disbanded_at`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `name`, `normalized_name`, `disbanded_at`, `description`, `created_at`, `updated_at`) VALUES (1,'Зелёный патруль','зелёный патруль',NULL,'Активная команда волонтёров, регулярно участвующая в уборке парков, скверов и городских территорий.','2026-10-23 00:00:00','2026-10-23 00:00:00'),(2,'Чистый берег','чистый берег',NULL,'Волонтёрская инициатива по очистке берегов рек и водоёмов от пластика и бытовых отходов.','2026-10-23 01:00:00','2026-10-23 01:00:00'),(3,'Эко-десант','эко-десант',NULL,'Большая дружная команда добровольцев для масштабных городских субботников и эко-акций.','2026-10-23 02:00:00','2026-10-23 02:00:00'),(4,'Листопад','листопад',NULL,'Команда любителей природы, специализирующаяся на озеленении и уходе за зелёными насаждениями.','2026-10-23 03:00:00','2026-10-23 03:00:00'),(5,'Городские садовники','городские садовники',NULL,'Высаживаем деревья, кустарники и цветы в скверах и дворах нашего города.','2026-10-23 04:00:00','2026-10-23 04:00:00'),(6,'Одиночка','одиночка',NULL,'Новая команда в поиске единомышленников для совместного участия в акциях EcoCity.','2026-10-23 05:00:00','2026-10-23 05:00:00'),(7,'Старая гвардия','старая гвардия','2026-11-07 13:00:00','Архивная команда волонтёров прошлых сезонов.','2026-10-03 00:00:00','2026-11-07 08:00:00');
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_reason` text COLLATE utf8mb4_unicode_ci,
  `blocked_at` datetime DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_name_index` (`name`),
  KEY `users_role_index` (`role`),
  KEY `users_is_blocked_index` (`is_blocked`),
  KEY `users_created_at_index` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор EcoCity','admin@ecocity.wsk','+77001000001','2026-10-07 23:00:00','$2y$12$CzLX0RYtoV44V9ZJvJ/IZOpluA0rsQ432weI6rEhzcbH2QCY/UZpO','admin',0,NULL,NULL,0,NULL,'2026-10-07 23:00:00','2026-10-07 23:00:00'),(2,'Второй администратор','admin2@ecocity.wsk','+77001000002','2026-10-12 23:00:00','$2y$12$eLBTvvEw5ekZ2YCui0lcNeBhr2S3o56SiYYSa88CfSGuibRa2k7G2','admin',0,NULL,NULL,0,NULL,'2026-10-12 23:00:00','2026-10-12 23:00:00'),(3,'Айгерим Садыкова','user01@ecocity.wsk','+77011000001','2026-10-19 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-19 00:00:00','2026-10-19 00:00:00'),(4,'Дамир Нурланов','user02@ecocity.wsk','+77011000002','2026-10-20 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-20 00:00:00','2026-10-20 00:00:00'),(5,'Елена Морозова','user03@ecocity.wsk','+77011000003','2026-10-21 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-21 00:00:00','2026-10-21 00:00:00'),(6,'Тимур Алиев','user04@ecocity.wsk','+77011000004','2026-10-22 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-22 00:00:00','2026-10-22 00:00:00'),(7,'Мадина Касымова','user05@ecocity.wsk','+77011000005','2026-10-23 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-23 00:00:00','2026-10-23 00:00:00'),(8,'Арман Жумабеков','user06@ecocity.wsk','+77011000006','2026-10-24 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-24 00:00:00','2026-10-24 00:00:00'),(9,'Ольга Соколова','user07@ecocity.wsk','+77011000007','2026-10-25 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-25 00:00:00','2026-10-25 00:00:00'),(10,'Нурсултан Беков','user08@ecocity.wsk','+77011000008','2026-10-26 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-26 00:00:00','2026-10-26 00:00:00'),(11,'Динара Ахметова','user09@ecocity.wsk','+77011000009','2026-10-27 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-27 00:00:00','2026-10-27 00:00:00'),(12,'Игорь Петров','user10@ecocity.wsk','+77011000010','2026-10-28 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-28 00:00:00','2026-10-28 00:00:00'),(13,'Асем Тулегенова','user11@ecocity.wsk','+77011000011','2026-10-29 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-29 00:00:00','2026-10-29 00:00:00'),(14,'Максим Волков','user12@ecocity.wsk','+77011000012','2026-10-30 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-30 00:00:00','2026-10-30 00:00:00'),(15,'Серик Омаров','user13@ecocity.wsk','+77011000013','2026-10-31 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-10-31 00:00:00','2026-10-31 00:00:00'),(16,'Наталья Кузнецова','user14@ecocity.wsk','+77011000014','2026-11-01 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-01 00:00:00','2026-11-01 00:00:00'),(17,'Руслан Искаков','user15@ecocity.wsk','+77011000015','2026-11-02 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-02 00:00:00','2026-11-02 00:00:00'),(18,'Камила Ермекова','user16@ecocity.wsk','+77011000016','2026-11-03 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-03 00:00:00','2026-11-03 00:00:00'),(19,'Дмитрий Смирнов','user17@ecocity.wsk','+77011000017','2026-11-04 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-04 00:00:00','2026-11-04 00:00:00'),(20,'Алина Сеитова','user18@ecocity.wsk','+77011000018','2026-11-05 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-05 00:00:00','2026-11-05 00:00:00'),(21,'Бауржан Тасимов','user19@ecocity.wsk','+77011000019','2026-11-06 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-06 00:00:00','2026-11-06 00:00:00'),(22,'Светлана Попова','user20@ecocity.wsk','+77011000020','2026-11-07 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-07 00:00:00','2026-11-07 00:00:00'),(23,'Ерлан Мухамедов','user21@ecocity.wsk','+77011000021','2026-11-08 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-08 00:00:00','2026-11-08 00:00:00'),(24,'Татьяна Фёдорова','user22@ecocity.wsk','+77011000022','2026-11-09 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-09 00:00:00','2026-11-09 00:00:00'),(25,'Жандос Кенжебаев','user23@ecocity.wsk','+77011000023','2026-11-10 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-10 00:00:00','2026-11-10 00:00:00'),(26,'Виктория Новикова','user24@ecocity.wsk','+77011000024','2026-11-11 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-11 00:00:00','2026-11-11 00:00:00'),(27,'Азамат Рахимов','user25@ecocity.wsk','+77011000025','2026-11-12 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-12 00:00:00','2026-11-12 00:00:00'),(28,'Ксения Орлова','user26@ecocity.wsk','+77011000026','2026-11-13 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-13 00:00:00','2026-11-13 00:00:00'),(29,'Марат Сулейменов','user27@ecocity.wsk','+77011000027','2026-11-14 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-14 00:00:00','2026-11-14 00:00:00'),(30,'Гульнар Абилова','user28@ecocity.wsk','+77011000028','2026-11-15 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-15 00:00:00','2026-11-15 00:00:00'),(31,'Артём Васильев','user29@ecocity.wsk','+77011000029','2026-11-16 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',0,NULL,NULL,0,NULL,'2026-11-16 00:00:00','2026-11-16 00:00:00'),(32,'Кирилл Захаров','user30@ecocity.wsk','+77011000030','2026-11-17 00:00:00','$2y$12$xuLXDRzcrAujcE.5gYAoouCypCrfVvmRN17rxB1sF0zVU5X9zR6kq','user',1,'Нарушение правил сообщества','2026-12-02 07:00:00',0,NULL,'2026-11-17 00:00:00','2026-11-17 00:00:00');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_applications`
--

DROP TABLE IF EXISTS `volunteer_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `participation_format` enum('individual','team') COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `preferred_times` json NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_user_id` bigint unsigned DEFAULT NULL,
  `active_pending_email` varchar(255) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),`email`,NULL)) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_applications_pending_email_unique` (`active_pending_email`),
  KEY `volunteer_applications_direction_id_foreign` (`direction_id`),
  KEY `volunteer_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `volunteer_applications_status_created_at_index` (`status`,`created_at`),
  KEY `volunteer_applications_email_index` (`email`),
  KEY `volunteer_applications_created_user_id_index` (`created_user_id`),
  CONSTRAINT `volunteer_applications_created_user_id_foreign` FOREIGN KEY (`created_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_applications`
--

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` (`id`, `full_name`, `email`, `phone`, `participation_format`, `team_name`, `direction_id`, `preferred_times`, `comment`, `status`, `rejection_reason`, `reviewed_by`, `reviewed_at`, `created_user_id`, `created_at`, `updated_at`) VALUES (1,'Айжан Бектурова','aizhan.bekturova@example.kz','+77021112233','individual',NULL,1,'[\"weekends\"]','Хочу участвовать в уборке парков по выходным.','pending',NULL,NULL,NULL,NULL,'2026-12-04 00:00:00','2026-12-04 00:00:00'),(2,'Данияр Оразбаев','daniyar.orazbaev@example.kz','+77021112244','team','Листопад',4,'[\"weekday_evening\", \"weekends\"]','Друзья порекомендовали команду «Листопад».','pending',NULL,NULL,NULL,NULL,'2026-12-05 04:00:00','2026-12-05 04:00:00'),(3,'Мария Соловьёва','maria.solovyeva@example.kz','+77021112255','team','Новые лица',3,'[\"weekday_morning\", \"weekends\"]','Планируем участвовать студенческой группой «Новые лица».','pending',NULL,NULL,NULL,NULL,'2026-12-06 06:00:00','2026-12-06 06:00:00'),(4,'Артём Васильев','user29@ecocity.wsk','+77011000029','individual',NULL,2,'[\"weekends\", \"weekday_evening\"]','Готов помогать с очисткой берегов.','approved',NULL,1,'2026-11-19 07:00:00',31,'2026-11-16 23:00:00','2026-11-16 23:00:00'),(5,'Олег Тарасов','oleg.tarasov@example.kz','+77021112266','individual',NULL,1,'[\"weekday_morning\"]','Тестовая заявка.','rejected','Не удалось связаться по указанным контактным данным для подтверждения участия.',1,'2026-11-22 06:00:00',NULL,'2026-11-20 00:00:00','2026-11-20 00:00:00');
/*!40000 ALTER TABLE `volunteer_applications` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-07  0:01:10
