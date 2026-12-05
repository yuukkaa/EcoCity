-- MySQL dump 10.13  Distrib 8.0.45, for Win64 (x86_64)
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
-- Table structure for table `areas`
--

DROP TABLE IF EXISTS `areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `areas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `placeholder_image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `areas_slug_unique` (`slug`),
  UNIQUE KEY `areas_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `areas`
--

LOCK TABLES `areas` WRITE;
/*!40000 ALTER TABLE `areas` DISABLE KEYS */;
INSERT INTO `areas` VALUES (1,'parks','Уборка парков и скверов','Очищаем зелёные зоны города от мусора, листвы и сухих веток.','assets/images/event-park.jpg',1,'2026-12-05 01:44:15','2026-12-05 01:44:15'),(2,'rivers','Очистка берегов водоёмов','Собираем пластик и бытовые отходы на берегах рек и озёр.','assets/images/event-river.jpg',2,'2026-12-05 01:44:15','2026-12-05 01:44:15'),(3,'streets','Уборка городских улиц','Приводим в порядок дворы, улицы и общественные пространства.','assets/images/event-street.jpg',3,'2026-12-05 01:44:15','2026-12-05 01:44:15'),(4,'greening','Озеленение территорий','Высаживаем деревья, кустарники и цветы, ухаживаем за посадками.','assets/images/event-greening.jpg',4,'2026-12-05 01:44:15','2026-12-05 01:44:15');
/*!40000 ALTER TABLE `areas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `actor_label` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_entity_type_index` (`entity_type`),
  KEY `audit_logs_entity_id_index` (`entity_id`),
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
-- Table structure for table `event_registration_participants`
--

DROP TABLE IF EXISTS `event_registration_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registration_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attended` tinyint(1) NOT NULL DEFAULT '0',
  `marked_at` timestamp NULL DEFAULT NULL,
  `marked_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_registration_participants_registration_id_user_id_unique` (`registration_id`,`user_id`),
  KEY `event_registration_participants_marked_by_foreign` (`marked_by`),
  KEY `event_registration_participants_user_id_index` (`user_id`),
  CONSTRAINT `event_registration_participants_marked_by_foreign` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_registration_participants_registration_id_foreign` FOREIGN KEY (`registration_id`) REFERENCES `event_registrations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `event_registration_participants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registration_participants`
--

LOCK TABLES `event_registration_participants` WRITE;
/*!40000 ALTER TABLE `event_registration_participants` DISABLE KEYS */;
INSERT INTO `event_registration_participants` VALUES (1,1,3,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(2,1,4,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(3,1,5,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(4,1,6,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(5,1,7,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(6,2,8,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(7,2,9,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(8,2,10,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(9,2,11,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(10,2,12,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(11,2,13,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(12,2,14,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(13,3,15,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(14,3,16,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(15,3,17,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(16,3,18,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(17,3,19,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(18,3,20,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(19,3,21,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(20,3,22,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(21,4,15,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(22,4,16,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(23,4,17,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(24,4,18,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(25,4,19,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(26,4,20,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(27,4,21,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(28,4,22,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(29,6,23,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(30,6,24,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(31,6,25,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(32,7,26,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(33,7,27,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(34,8,3,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(35,8,4,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(36,8,5,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(37,8,6,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(38,9,15,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(39,9,16,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(40,9,17,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(41,9,18,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(42,9,19,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(43,9,20,1,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(44,9,21,0,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(45,9,22,0,'2026-11-16 01:44:16',1,'2026-12-05 01:44:16','2026-12-05 01:44:16');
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
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_size` int unsigned NOT NULL DEFAULT '0',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `waitlisted_at` timestamp(6) NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_reg_key` varchar(64) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`status` in (_utf8mb4'confirmed',_utf8mb4'waitlisted')),concat(`event_id`,_utf8mb4':',`team_id`),NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_registrations_active_unique` (`active_reg_key`),
  KEY `event_registrations_event_id_status_index` (`event_id`,`status`),
  KEY `event_registrations_team_id_status_index` (`team_id`,`status`),
  KEY `event_registrations_event_id_status_waitlisted_at_index` (`event_id`,`status`,`waitlisted_at`),
  KEY `event_registrations_status_index` (`status`),
  CONSTRAINT `event_registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `event_registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registrations`
--

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
INSERT INTO `event_registrations` (`id`, `event_id`, `team_id`, `status`, `team_size`, `reason`, `waitlisted_at`, `confirmed_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES (1,1,1,'confirmed',5,NULL,NULL,'2026-11-30 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(2,1,2,'confirmed',7,NULL,NULL,'2026-11-30 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(3,2,3,'confirmed',8,NULL,NULL,'2026-11-30 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(4,3,3,'confirmed',8,NULL,NULL,'2026-11-30 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(5,3,1,'waitlisted',5,NULL,'2026-12-05 00:44:16.000000',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(6,4,4,'confirmed',3,NULL,NULL,'2026-11-30 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(7,4,5,'confirmed',2,NULL,NULL,'2026-11-30 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(8,5,1,'confirmed',4,NULL,NULL,'2026-11-30 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(9,5,3,'confirmed',8,NULL,NULL,'2026-11-30 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(10,6,2,'cancelled_by_event',7,'Неблагоприятный прогноз погоды: штормовое предупреждение',NULL,NULL,'2026-12-04 01:44:16','2026-12-05 01:44:16','2026-12-05 01:44:16');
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
  `from_status` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `event_status_histories_changed_by_foreign` (`changed_by`),
  KEY `event_status_histories_event_id_index` (`event_id`),
  CONSTRAINT `event_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `event_status_histories_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_status_histories`
--

LOCK TABLES `event_status_histories` WRITE;
/*!40000 ALTER TABLE `event_status_histories` DISABLE KEYS */;
INSERT INTO `event_status_histories` VALUES (1,4,NULL,'draft',1,0,'Мероприятие создано','2026-11-23 01:44:16'),(2,4,'draft','registration_open',1,0,'Регистрация открыта','2026-11-25 01:44:16'),(3,4,'registration_open','registration_closed',1,0,'Регистрация закрыта','2026-12-04 01:44:16'),(4,5,NULL,'draft',1,0,'Мероприятие создано','2026-10-28 01:44:16'),(5,5,'draft','registration_open',1,0,'Регистрация открыта','2026-10-31 01:44:16'),(6,5,'registration_open','registration_closed',1,0,'Регистрация закрыта','2026-11-13 01:44:16'),(7,5,'registration_closed','completed',1,0,'Мероприятие завершено','2026-11-15 01:44:16'),(8,6,NULL,'draft',1,0,'Мероприятие создано','2026-11-23 01:44:16'),(9,6,'draft','registration_open',1,0,'Регистрация открыта','2026-11-25 01:44:16'),(10,6,'registration_open','cancelled',1,0,'Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-04 01:44:16');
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
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `area_id` bigint unsigned NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_participants` int unsigned NOT NULL,
  `registration_starts_at` datetime NOT NULL,
  `registration_ends_at` datetime NOT NULL,
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `thumb_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_created_by_foreign` (`created_by`),
  KEY `events_status_starts_at_index` (`status`,`starts_at`),
  KEY `events_area_id_status_index` (`area_id`,`status`),
  KEY `events_starts_at_index` (`starts_at`),
  KEY `events_registration_ends_at_index` (`registration_ends_at`),
  KEY `events_status_index` (`status`),
  CONSTRAINT `events_area_id_foreign` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_events_ends_after_starts` CHECK ((`ends_at` > `starts_at`)),
  CONSTRAINT `chk_events_max_participants` CHECK ((`max_participants` > 0)),
  CONSTRAINT `chk_events_reg_ends_after_starts` CHECK ((`registration_ends_at` >= `registration_starts_at`))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,'Субботник в Центральном парке',1,'Весенний субботник на аллеях и газонах Центрального парка. Соберём мусор, листву и сухие ветки, приведём в порядок зоны отдыха.','2026-12-12 05:00:00','2026-12-12 09:00:00','Центральный парк, Астана',20,'2026-11-29 19:00:00','2026-12-10 18:59:00','registration_open',NULL,NULL,NULL,1,1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(2,'Очистка берега реки Есиль',2,'Очищаем береговую линию от пластика и бытовых отходов, которые попадают в воду. Собранный пластик отправим на переработку.','2026-12-12 08:00:00','2026-12-12 12:00:00','Набережная реки Есиль, Астана',15,'2026-11-29 19:00:00','2026-12-11 18:59:00','registration_open',NULL,NULL,NULL,1,1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(3,'Чистые улицы Старого города',3,'Уборка тротуаров, газонов и остановочных павильонов вдоль улиц исторической части города. Весь инвентарь выдаётся на месте.','2026-12-17 04:00:00','2026-12-17 07:00:00','ул. Кенесары, Старый город, Астана',10,'2026-12-01 19:00:00','2026-12-15 18:59:00','registration_open',NULL,NULL,NULL,1,1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(4,'Высадка деревьев в сквере Победы',4,'Высаживаем молодые саженцы деревьев и кустарников, обустраиваем приствольные лунки и поливаем новые насаждения.','2026-12-07 05:00:00','2026-12-07 10:00:00','Сквер Победы, Астана',30,'2026-11-24 19:00:00','2026-12-04 18:59:00','registration_closed',NULL,NULL,NULL,1,1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(5,'Весенняя уборка набережной',2,'Масштабная акция по очистке набережной после таяния снега. Убраны береговая полоса и пешеходные дорожки.','2026-11-15 05:00:00','2026-11-15 08:00:00','Центральная набережная, Астана',25,'2026-10-30 19:00:00','2026-11-13 18:59:00','completed',NULL,NULL,NULL,1,1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(6,'Эко-марафон',3,'Городской эко-марафон по раздельному сбору отходов и уборке улиц с участием команд из разных районов города.','2026-12-20 03:00:00','2026-12-20 07:00:00','пр. Мангилик Ел, Астана',50,'2026-11-24 19:00:00','2026-12-15 18:59:00','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение',NULL,NULL,1,1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(7,'Озеленение школьного двора',4,'Совместная посадка декоративных кустарников и цветов на территории школьного двора вместе с преподавателями и родителями.','2027-01-04 05:00:00','2027-01-04 08:00:00','ул. Сейфуллина, 15, Астана',20,'2026-12-09 19:00:00','2026-12-30 18:59:00','draft',NULL,NULL,NULL,1,1,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(8,'Уборка лесопарка',1,'Санитарная очистка лесопарковой зоны от случайного бытового мусора и сушняка на прогулочных тропах.','2026-12-30 05:00:00','2026-12-30 09:00:00','Зелёный пояс, южный сектор, Астана',40,'2026-12-06 19:00:00','2026-12-25 18:59:00','registration_open',NULL,NULL,NULL,1,1,'2026-12-05 01:44:16','2026-12-05 01:44:16');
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
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'0001_01_01_000003_create_areas_table',1),(5,'0001_01_01_000004_create_teams_and_members_tables',1),(6,'0001_01_01_000005_create_events_and_registrations_tables',1),(7,'0001_01_01_000006_create_volunteer_applications_table',1),(8,'0001_01_01_000007_create_notifications_and_audit_logs_tables',1);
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
  KEY `notifications_read_at_index` (`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('023b43df-e446-4cf3-8ec6-fd5fd7e9d334','App\\Notifications\\EcoCityNotification','App\\Models\\User',3,'{\"title\":\"\\u041d\\u043e\\u0432\\u0430\\u044f \\u0437\\u0430\\u044f\\u0432\\u043a\\u0430 \\u043d\\u0430 \\u0432\\u0441\\u0442\\u0443\\u043f\\u043b\\u0435\\u043d\\u0438\\u0435 \\u0432 \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0443\",\"message\":\"\\u041f\\u043e\\u043b\\u044c\\u0437\\u043e\\u0432\\u0430\\u0442\\u0435\\u043b\\u044c \\u0425\\u0430\\u0441\\u0430\\u043d \\u0411\\u0430\\u0439\\u0436\\u0430\\u043d\\u043e\\u0432 \\u043f\\u043e\\u0434\\u0430\\u043b \\u0437\\u0430\\u044f\\u0432\\u043a\\u0443 \\u0432 \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0443 \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb.\",\"url\":\"http:\\/\\/localhost:8000\\/teams\\/1\"}','2026-12-05 01:44:16','2026-12-05 01:44:16','2026-12-05 01:44:16'),('17ad4ac9-8488-4aff-acd2-69b22975c501','App\\Notifications\\EcoCityNotification','App\\Models\\User',3,'{\"title\":\"\\u0414\\u043e\\u0431\\u0440\\u043e \\u043f\\u043e\\u0436\\u0430\\u043b\\u043e\\u0432\\u0430\\u0442\\u044c \\u0432 EcoCity\",\"message\":\"\\u0412\\u044b \\u043d\\u0430\\u0437\\u043d\\u0430\\u0447\\u0435\\u043d\\u044b \\u043a\\u0430\\u043f\\u0438\\u0442\\u0430\\u043d\\u043e\\u043c \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u044b \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb.\",\"url\":\"http:\\/\\/localhost:8000\\/teams\\/1\"}',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),('6e797f62-5a48-4878-8f5e-418fd2f9227c','App\\Notifications\\EcoCityNotification','App\\Models\\User',3,'{\"title\":\"\\u0420\\u0435\\u0433\\u0438\\u0441\\u0442\\u0440\\u0430\\u0446\\u0438\\u044f \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u044b \\u043f\\u043e\\u0434\\u0442\\u0432\\u0435\\u0440\\u0436\\u0434\\u0435\\u043d\\u0430\",\"message\":\"\\u041a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0430 \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb \\u0437\\u0430\\u0440\\u0435\\u0433\\u0438\\u0441\\u0442\\u0440\\u0438\\u0440\\u043e\\u0432\\u0430\\u043d\\u0430 \\u043d\\u0430 \\u043c\\u0435\\u0440\\u043e\\u043f\\u0440\\u0438\\u044f\\u0442\\u0438\\u0435 \\u00ab\\u0421\\u0443\\u0431\\u0431\\u043e\\u0442\\u043d\\u0438\\u043a \\u0432 \\u0426\\u0435\\u043d\\u0442\\u0440\\u0430\\u043b\\u044c\\u043d\\u043e\\u043c \\u043f\\u0430\\u0440\\u043a\\u0435\\u00bb.\",\"url\":\"http:\\/\\/localhost:8000\\/events\\/1\"}',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16');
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
-- Table structure for table `team_invites`
--

DROP TABLE IF EXISTS `team_invites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_invites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_uses` int unsigned NOT NULL,
  `uses_count` int unsigned NOT NULL DEFAULT '0',
  `expires_at` timestamp NOT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_invites_token_hash_unique` (`token_hash`),
  KEY `team_invites_created_by_foreign` (`created_by`),
  KEY `team_invites_team_id_index` (`team_id`),
  KEY `team_invites_expires_at_index` (`expires_at`),
  CONSTRAINT `team_invites_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `team_invites_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_invites`
--

LOCK TABLES `team_invites` WRITE;
/*!40000 ALTER TABLE `team_invites` DISABLE KEYS */;
INSERT INTO `team_invites` VALUES (1,2,8,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049',5,0,'2026-12-08 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(2,2,8,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04',5,0,'2026-12-05 00:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16');
/*!40000 ALTER TABLE `team_invites` ENABLE KEYS */;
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
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `team_join_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `team_join_requests_team_id_status_index` (`team_id`,`status`),
  KEY `team_join_requests_user_id_status_index` (`user_id`,`status`),
  KEY `team_join_requests_team_id_user_id_status_index` (`team_id`,`user_id`,`status`),
  KEY `team_join_requests_status_index` (`status`),
  CONSTRAINT `team_join_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `team_join_requests_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `team_join_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_join_requests`
--

LOCK TABLES `team_join_requests` WRITE;
/*!40000 ALTER TABLE `team_join_requests` DISABLE KEYS */;
INSERT INTO `team_join_requests` VALUES (1,4,29,'pending',NULL,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(2,1,30,'pending',NULL,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(3,3,30,'pending',NULL,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(4,2,31,'rejected','Временно приостановлен набор новичков.',8,'2026-12-04 23:44:16','2026-12-05 01:44:16','2026-12-05 01:44:16');
/*!40000 ALTER TABLE `team_join_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_members`
--

DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_captain` tinyint(1) NOT NULL DEFAULT '0',
  `joined_at` timestamp NOT NULL,
  `left_at` timestamp NULL DEFAULT NULL,
  `leave_reason` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_user_id` bigint unsigned GENERATED ALWAYS AS (if((`left_at` is null),`user_id`,NULL)) STORED,
  `active_captain_team_id` bigint unsigned GENERATED ALWAYS AS (if(((`left_at` is null) and (`is_captain` = 1)),`team_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_members_active_user_unique` (`active_user_id`),
  UNIQUE KEY `team_members_active_captain_unique` (`active_captain_team_id`),
  KEY `team_members_team_id_left_at_index` (`team_id`,`left_at`),
  KEY `team_members_user_id_left_at_index` (`user_id`,`left_at`),
  KEY `team_members_left_at_index` (`left_at`),
  CONSTRAINT `team_members_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_members`
--

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` (`id`, `team_id`, `user_id`, `is_captain`, `joined_at`, `left_at`, `leave_reason`, `created_at`, `updated_at`) VALUES (1,1,3,1,'2026-10-26 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(2,1,4,0,'2026-10-26 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(3,1,5,0,'2026-10-26 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(4,1,6,0,'2026-10-26 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(5,1,7,0,'2026-11-25 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(6,2,8,1,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(7,2,9,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(8,2,10,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(9,2,11,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(10,2,12,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(11,2,13,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(12,2,14,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(13,3,15,1,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(14,3,16,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(15,3,17,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(16,3,18,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(17,3,19,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(18,3,20,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(19,3,21,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(20,3,22,0,'2026-10-31 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(21,4,23,1,'2026-11-10 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(22,4,24,0,'2026-11-10 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(23,4,25,0,'2026-11-10 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(24,5,26,1,'2026-11-15 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(25,5,27,0,'2026-11-15 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(26,6,28,1,'2026-11-20 01:44:16',NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(27,7,29,1,'2026-10-06 01:44:16','2026-11-05 01:44:16','team_disbanded','2026-12-05 01:44:16','2026-12-05 01:44:16');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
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
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_disbanded` tinyint(1) NOT NULL DEFAULT '0',
  `disbanded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_name_key` varchar(50) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`is_disbanded` = 0),lower(regexp_replace(trim(`name`),_utf8mb4'[[:space:]]+',_utf8mb4' ')),NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_active_name_key_unique` (`active_name_key`),
  KEY `teams_name_index` (`name`),
  KEY `teams_is_disbanded_index` (`is_disbanded`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `name`, `description`, `is_disbanded`, `disbanded_at`, `created_at`, `updated_at`) VALUES (1,'Зелёный патруль','Уборка парков, скверов и общественных пространств.',0,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(2,'Чистый берег','Очистка берегов рек и озёр от пластика и бытового мусора.',0,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(3,'Эко-десант','Активная волонтёрская команда городских уборок.',0,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(4,'Листопад','Озеленение скверов и уход за саженцами.',0,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(5,'Городские садовники','Посадка деревьев, кустарников и цветников.',0,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(6,'Одиночка','Команда из одного участника.',0,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(7,'Старая гвардия','Расформированная команда.',1,'2026-11-05 01:44:16','2026-12-05 01:44:16','2026-12-05 01:44:16');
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
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_reason` text COLLATE utf8mb4_unicode_ci,
  `blocked_at` timestamp NULL DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `volunteer_preferences` json DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_name_index` (`name`),
  KEY `users_created_at_index` (`created_at`),
  KEY `users_role_index` (`role`),
  KEY `users_is_blocked_index` (`is_blocked`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор EcoCity','admin@ecocity.wsk','+77000000001','$2y$12$2b/zN1os0FNBmKeVM4aljOLabu8pVb9MhPB8CZD30mmxOOZXhKujy','admin',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(2,'Второй администратор','admin2@ecocity.wsk','+77000000002','$2y$12$PxLlQAZU4OP8HWj5t9n7B.OloA9GVfu/eXpMFchugjBcxwu55BCpi','admin',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(3,'Айгерим Садыкова','user01@ecocity.wsk','+77011000001','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(4,'Данияр Нурланов','user02@ecocity.wsk','+77011000002','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(5,'Мадина Касымова','user03@ecocity.wsk','+77011000003','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(6,'Тимур Алимов','user04@ecocity.wsk','+77011000004','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(7,'Алина Серикова','user05@ecocity.wsk','+77011000005','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(8,'Ерлан Жумабаев','user06@ecocity.wsk','+77011000006','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(9,'Сауле Бекова','user07@ecocity.wsk','+77011000007','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(10,'Арман Тулегенов','user08@ecocity.wsk','+77011000008','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(11,'Динара Омарова','user09@ecocity.wsk','+77011000009','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(12,'Нурсултан Абенов','user10@ecocity.wsk','+77011000010','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(13,'Камила Исаева','user11@ecocity.wsk','+77011000011','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(14,'Руслан Кенжебаев','user12@ecocity.wsk','+77011000012','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(15,'Жанар Мусаева','user13@ecocity.wsk','+77011000013','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(16,'Олжас Смагулов','user14@ecocity.wsk','+77011000014','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(17,'Асель Бектурова','user15@ecocity.wsk','+77011000015','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(18,'Бауржан Есенов','user16@ecocity.wsk','+77011000016','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(19,'Гульназ Рахимова','user17@ecocity.wsk','+77011000017','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(20,'Ильяс Кожахметов','user18@ecocity.wsk','+77011000018','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(21,'Лаура Досанова','user19@ecocity.wsk','+77011000019','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(22,'Мурат Сапаров','user20@ecocity.wsk','+77011000020','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(23,'Назерке Тасова','user21@ecocity.wsk','+77011000021','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(24,'Павел Ким','user22@ecocity.wsk','+77011000022','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(25,'Раушан Ахметова','user23@ecocity.wsk','+77011000023','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(26,'Санжар Болатов','user24@ecocity.wsk','+77011000024','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(27,'Томирис Ержанова','user25@ecocity.wsk','+77011000025','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(28,'Улан Каримов','user26@ecocity.wsk','+77011000026','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(29,'Фарида Сулейменова','user27@ecocity.wsk','+77011000027','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(30,'Хасан Байжанов','user28@ecocity.wsk','+77011000028','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(31,'Шолпан Куанышева','user29@ecocity.wsk','+77011000029','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',0,NULL,NULL,0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(32,'Эльдар Маратов','user30@ecocity.wsk','+77011000030','$2y$12$HCfo0MXM2NrvT9y6w6MCkemRASlWR55II1n4YxwO/e0sLLYgFeCCC','user',1,'Нарушение правил сообщества','2026-12-05 01:44:16',0,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16');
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
  `participation_format` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `preferred_area_id` bigint unsigned NOT NULL,
  `preferred_times` json NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `volunteer_applications_preferred_area_id_foreign` (`preferred_area_id`),
  KEY `volunteer_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `volunteer_applications_created_user_id_foreign` (`created_user_id`),
  KEY `volunteer_applications_status_created_at_index` (`status`,`created_at`),
  KEY `volunteer_applications_email_index` (`email`),
  KEY `volunteer_applications_status_index` (`status`),
  CONSTRAINT `volunteer_applications_created_user_id_foreign` FOREIGN KEY (`created_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_preferred_area_id_foreign` FOREIGN KEY (`preferred_area_id`) REFERENCES `areas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_applications`
--

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` VALUES (1,'Амиржан Бекетов','amirzhan@example.com','+77012223344','individual',NULL,1,'[\"Выходные дни\"]','Готов участвовать по субботам.','pending',NULL,NULL,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(2,'Дана Ермекова','dana.ermekova@example.com','+77012223355','team','Листопад',4,'[\"Будние дни вечером\", \"Выходные дни\"]',NULL,'pending',NULL,NULL,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(3,'Еркебулан Сатов','erkebulan@example.com','+77012223366','team','Новые лица',3,'[\"Будние дни утром\"]',NULL,'pending',NULL,NULL,NULL,NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(4,'Шолпан Куанышева','user29@ecocity.wsk','+77011000029','individual',NULL,2,'[\"Выходные дни\"]',NULL,'approved',NULL,1,'2026-11-30 01:44:16',31,'2026-12-05 01:44:16','2026-12-05 01:44:16'),(5,'Болат Ибраев','bolat.rejected@example.com','+77012223377','individual',NULL,1,'[\"Будние дни вечером\"]',NULL,'rejected','Указаны некорректные контактные данные для связи.',1,'2026-12-02 01:44:16',NULL,'2026-12-05 01:44:16','2026-12-05 01:44:16');
/*!40000 ALTER TABLE `volunteer_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'ecocity'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-05 11:44:17
