-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: ecocity
-- ------------------------------------------------------
-- Server version	8.4.13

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
-- Table structure for table `activity_directions`
--

DROP TABLE IF EXISTS `activity_directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_directions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `placeholder_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `activity_directions_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_directions`
--

LOCK TABLES `activity_directions` WRITE;
/*!40000 ALTER TABLE `activity_directions` DISABLE KEYS */;
INSERT INTO `activity_directions` VALUES (1,'Уборка парков и скверов','images/directions/park.jpg','2026-12-15 01:42:17','2026-12-15 01:42:17'),(2,'Очистка берегов водоёмов','images/directions/river.jpg','2026-12-15 01:42:17','2026-12-15 01:42:17'),(3,'Уборка городских улиц','images/directions/street.jpg','2026-12-15 01:42:17','2026-12-15 01:42:17'),(4,'Озеленение территорий','images/directions/greening.jpg','2026-12-15 01:42:17','2026-12-15 01:42:17');
/*!40000 ALTER TABLE `activity_directions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_marks`
--

DROP TABLE IF EXISTS `attendance_marks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_marks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `registration_participant_id` bigint unsigned NOT NULL,
  `present` tinyint(1) NOT NULL,
  `marked_by` bigint unsigned DEFAULT NULL,
  `marked_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_marks_registration_participant_id_unique` (`registration_participant_id`),
  KEY `attendance_marks_marked_by_foreign` (`marked_by`),
  KEY `attendance_marks_present_index` (`present`),
  CONSTRAINT `attendance_marks_marked_by_foreign` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_marks_registration_participant_id_foreign` FOREIGN KEY (`registration_participant_id`) REFERENCES `registration_participants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_marks`
--

LOCK TABLES `attendance_marks` WRITE;
/*!40000 ALTER TABLE `attendance_marks` DISABLE KEYS */;
INSERT INTO `attendance_marks` VALUES (1,1,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(2,2,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(3,3,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(4,4,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(5,5,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(6,6,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(7,7,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(8,8,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(9,9,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(10,10,1,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(11,11,0,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00'),(12,12,0,31,'2026-11-25 08:30:00','2026-11-25 08:30:00','2026-11-25 08:30:00');
/*!40000 ALTER TABLE `attendance_marks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` bigint unsigned DEFAULT NULL,
  `actor_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `object_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `object_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_log_actor_id_created_at_index` (`actor_id`,`created_at`),
  KEY `audit_log_object_type_object_id_index` (`object_type`,`object_id`),
  KEY `audit_log_action_index` (`action`),
  KEY `audit_log_created_at_index` (`created_at`),
  CONSTRAINT `audit_log_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_log`
--

LOCK TABLES `audit_log` WRITE;
/*!40000 ALTER TABLE `audit_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_log` ENABLE KEYS */;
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
  `expiration` int NOT NULL,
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
  `expiration` int NOT NULL,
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
-- Table structure for table `event_registrations`
--

DROP TABLE IF EXISTS `event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmed',
  `team_size` smallint unsigned NOT NULL,
  `waitlisted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_flag` tinyint unsigned GENERATED ALWAYS AS (if((`status` in (_utf8mb4'confirmed',_utf8mb4'waitlist')),1,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_registrations_one_active` (`team_id`,`event_id`,`active_flag`),
  KEY `event_registrations_event_id_status_waitlisted_at_index` (`event_id`,`status`,`waitlisted_at`),
  KEY `event_registrations_team_id_status_index` (`team_id`,`status`),
  KEY `event_registrations_status_index` (`status`),
  CONSTRAINT `event_registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_registrations_status_check` CHECK ((`status` in (_utf8mb4'confirmed',_utf8mb4'waitlist',_utf8mb4'cancelled_by_team',_utf8mb4'excluded_by_admin',_utf8mb4'cancelled_by_event',_utf8mb4'waitlist_expired')))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registrations`
--

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
INSERT INTO `event_registrations` (`id`, `event_id`, `team_id`, `status`, `team_size`, `waitlisted_at`, `created_at`, `updated_at`) VALUES (1,1,1,'confirmed',5,NULL,'2026-12-11 04:00:00','2026-12-11 04:00:00'),(2,1,2,'confirmed',7,NULL,'2026-12-12 05:00:00','2026-12-12 05:00:00'),(3,2,3,'confirmed',8,NULL,'2026-12-13 04:00:00','2026-12-13 04:00:00'),(4,3,3,'confirmed',8,NULL,'2026-12-13 04:00:00','2026-12-13 04:00:00'),(5,3,1,'waitlist',5,'2026-12-14 04:00:00','2026-12-14 04:00:00','2026-12-14 04:00:00'),(6,4,4,'confirmed',3,NULL,'2026-12-06 05:00:00','2026-12-06 05:00:00'),(7,4,5,'confirmed',2,NULL,'2026-12-07 05:00:00','2026-12-07 05:00:00'),(8,5,1,'confirmed',5,NULL,'2026-11-11 05:00:00','2026-11-11 05:00:00'),(9,5,3,'confirmed',8,NULL,'2026-11-12 05:00:00','2026-11-12 05:00:00'),(10,6,2,'cancelled_by_event',7,NULL,'2026-12-10 05:00:00','2026-12-10 05:00:00');
/*!40000 ALTER TABLE `event_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_status_history`
--

DROP TABLE IF EXISTS `event_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_status_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `from_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `comment` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `event_status_history_changed_by_foreign` (`changed_by`),
  KEY `event_status_history_event_id_created_at_index` (`event_id`,`created_at`),
  KEY `event_status_history_to_status_index` (`to_status`),
  CONSTRAINT `event_status_history_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `event_status_history_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_status_history`
--

LOCK TABLES `event_status_history` WRITE;
/*!40000 ALTER TABLE `event_status_history` DISABLE KEYS */;
INSERT INTO `event_status_history` VALUES (1,1,NULL,'draft',31,0,NULL,'2026-12-08 07:00:00'),(2,1,'draft','registration_open',31,0,NULL,'2026-12-09 19:00:00'),(3,2,NULL,'draft',31,0,NULL,'2026-12-08 07:00:00'),(4,2,'draft','registration_open',31,0,NULL,'2026-12-09 19:00:00'),(5,3,NULL,'draft',31,0,NULL,'2026-12-10 07:00:00'),(6,3,'draft','registration_open',31,0,NULL,'2026-12-11 19:00:00'),(7,4,NULL,'draft',31,0,NULL,'2026-12-03 07:00:00'),(8,4,'draft','registration_open',31,0,NULL,'2026-12-04 19:00:00'),(9,4,'registration_open','registration_closed',31,0,NULL,'2026-12-14 18:59:00'),(10,5,NULL,'draft',31,0,NULL,'2026-11-08 07:00:00'),(11,5,'draft','registration_open',31,0,NULL,'2026-11-09 19:00:00'),(12,5,'registration_open','registration_closed',31,0,NULL,'2026-11-23 18:59:00'),(13,5,'registration_closed','completed',31,0,NULL,'2026-11-25 08:10:00'),(14,6,NULL,'draft',31,0,NULL,'2026-12-03 07:00:00'),(15,6,'draft','registration_open',31,0,NULL,'2026-12-04 19:00:00'),(16,6,'registration_open','cancelled',31,0,'Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-14 10:00:00'),(17,7,NULL,'draft',31,0,NULL,'2026-12-16 07:00:00'),(18,8,NULL,'draft',31,0,NULL,'2026-12-16 07:00:00'),(19,8,'draft','registration_open',31,0,NULL,'2026-12-16 07:05:00');
/*!40000 ALTER TABLE `event_status_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `activity_direction_id` bigint unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `registration_starts_at` datetime NOT NULL,
  `registration_ends_at` datetime NOT NULL,
  `max_participants` int unsigned NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `cancel_reason` text COLLATE utf8mb4_unicode_ci,
  `image_preview_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_full_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_activity_direction_id_foreign` (`activity_direction_id`),
  KEY `events_status_index` (`status`),
  KEY `events_starts_at_index` (`starts_at`),
  KEY `events_title_index` (`title`),
  KEY `events_address_index` (`address`),
  CONSTRAINT `events_activity_direction_id_foreign` FOREIGN KEY (`activity_direction_id`) REFERENCES `activity_directions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `events_cancel_reason_required_check` CHECK (((`status` <> _utf8mb4'cancelled') or ((`cancel_reason` is not null) and (char_length(`cancel_reason`) >= 10)))),
  CONSTRAINT `events_max_duration_check` CHECK ((timestampdiff(MINUTE,`starts_at`,`ends_at`) <= 720)),
  CONSTRAINT `events_max_participants_check` CHECK ((`max_participants` > 0)),
  CONSTRAINT `events_registration_before_start_check` CHECK ((`registration_ends_at` <= `starts_at`)),
  CONSTRAINT `events_registration_window_check` CHECK ((`registration_ends_at` >= `registration_starts_at`)),
  CONSTRAINT `events_time_order_check` CHECK ((`ends_at` > `starts_at`))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,1,'Субботник в Центральном парке','Классический субботник в самом сердце города: собираем листву и мусор, приводим в порядок дорожки и газоны центральной аллеи. Инструменты и перчатки выдаём на месте, после работы — горячий чай и угощения для всех команд.','Алматы, Центральный парк, вход с ул. Гоголя','2026-12-22 05:00:00','2026-12-22 09:00:00','2026-12-09 19:00:00','2026-12-20 18:59:00',20,'registration_open',NULL,NULL,NULL,1,'2026-12-08 07:00:00','2026-12-09 19:00:00'),(2,2,'Очистка берега реки Есиль','Большая уборка береговой линии: выносим накопившийся за сезон мусор, собираем пластик на переработку и обследуем прибрежную зону. Резиновые сапоги и перчатки предоставляются организаторами, приходите в удобной одежде.','Астана, набережная реки Есиль, у моста через ул. Турана','2026-12-22 08:00:00','2026-12-22 12:00:00','2026-12-09 19:00:00','2026-12-21 18:59:00',15,'registration_open',NULL,NULL,NULL,1,'2026-12-08 07:00:00','2026-12-09 19:00:00'),(3,3,'Чистые улицы Старого города','Утренняя уборка исторических кварталов: приводим в порядок тротуары, скверики и дворы Старого города. Маршрут небольшой, но насыщенный, поэтому участвует ограниченное число команд.','Алматы, Старый город, сбор у Дворца Республики','2026-12-27 04:00:00','2026-12-27 07:00:00','2026-12-11 19:00:00','2026-12-25 18:59:00',10,'registration_open',NULL,NULL,NULL,1,'2026-12-10 07:00:00','2026-12-11 19:00:00'),(4,4,'Высадка деревьев в сквере Победы','Совместная посадка саженцев клёна и берёзы в сквере Победы. Готовим ямы, высаживаем и поливаем деревья, устанавливаем защиту стволов на зиму. Лопаты и тачки выдаём на месте, с собой — рабочая одежда и хорошее настроение.','Караганда, сквер Победы, со стороны ул. Муткенова','2026-12-17 05:00:00','2026-12-17 10:00:00','2026-12-04 19:00:00','2026-12-14 18:59:00',30,'registration_closed',NULL,NULL,NULL,1,'2026-12-03 07:00:00','2026-12-14 18:59:00'),(5,2,'Весенняя уборка набережной','Итоговая весенняя уборка берегов озера Саяран: за три часа команды очистили прибрежную зону, вывезли более сорока мешков мусора и передали пластик на переработку. Благодарим всех участников — берег стал заметно чище.','Алматы, набережная озера Саяран, западный вход','2026-11-25 05:00:00','2026-11-25 08:00:00','2026-11-09 19:00:00','2026-11-23 18:59:00',25,'completed',NULL,NULL,NULL,1,'2026-11-08 07:00:00','2026-11-25 08:10:00'),(6,3,'Эко-марафон','Масштабный экологический марафон: командные эстафеты по раздельному сбору мусора и уборке прилегающих улиц. К сожалению, мероприятие отменено из-за погодных условий — следите за анонсами, мы вернёмся к этой идее.','Шымкент, центральный стадион, ул. Тауке хана','2026-12-30 03:00:00','2026-12-30 07:00:00','2026-12-04 19:00:00','2026-12-25 18:59:00',50,'cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение',NULL,NULL,1,'2026-12-03 07:00:00','2026-12-14 10:00:00'),(7,4,'Озеленение школьного двора','Проект в подготовке: превращаем школьный двор в зелёный сад. Планируем посадить декоративные кустарники, разбить цветники и обустроить зону отдыха для учеников. Черновик опубликован не будет до утверждения плана со школой.','Алматы, школа-гимназия № 12, ул. Курмангазы, 51','2027-01-14 05:00:00','2027-01-14 08:00:00','2026-12-19 19:00:00','2027-01-09 18:59:00',20,'draft',NULL,NULL,NULL,1,'2026-12-16 07:00:00','2026-12-16 07:00:00'),(8,1,'Уборка лесопарка','Большая уборка лесопарка на склоне города: убираем бытовой мусор вдоль протоптанных троп, выносим то, что накопилось за зиму. Период регистрации откроется позже — следите за расписанием. Лимит большой, места найдутся всем.','Алматы, лесопарк санатория «Алматы»','2027-01-09 05:00:00','2027-01-09 09:00:00','2026-12-16 19:00:00','2027-01-04 18:59:00',40,'registration_open',NULL,NULL,NULL,1,'2026-12-16 07:00:00','2026-12-16 07:05:00');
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
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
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
  `attempts` tinyint unsigned NOT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2025_01_01_000001_create_activity_directions_table',1),(5,'2025_01_01_000002_create_teams_table',1),(6,'2025_01_01_000003_create_team_memberships_table',1),(7,'2025_01_01_000004_create_team_join_requests_table',1),(8,'2025_01_01_000005_create_team_invites_table',1),(9,'2025_01_01_000006_create_events_table',1),(10,'2025_01_01_000007_create_event_status_history_table',1),(11,'2025_01_01_000008_create_event_registrations_table',1),(12,'2025_01_01_000009_create_registration_participants_table',1),(13,'2025_01_01_000010_create_volunteer_applications_table',1),(14,'2025_01_01_000011_create_notifications_table',1),(15,'2025_01_01_000012_create_audit_log_table',1);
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
INSERT INTO `notifications` VALUES ('2c577b12-54e8-420f-9253-c0afb14edb63','App\\Notifications\\RegistrationConfirmed','App\\Models\\User',1,'{\"type\":\"registration_confirmed\",\"event_id\":5,\"event_title\":\"Весенняя уборка набережной\",\"message\":\"Регистрация вашей команды «Зелёный патруль» на мероприятие «Весенняя уборка набережной» подтверждена.\"}','2026-11-12 03:00:00','2026-11-11 05:05:00','2026-11-11 05:05:00'),('5a380832-8727-43ff-aeab-ab2f004b7385','App\\Notifications\\JoinRequestCreated','App\\Models\\User',1,'{\"type\":\"join_request_created\",\"applicant_id\":28,\"applicant_name\":\"Дина Айдарова\",\"team_id\":1,\"team_name\":\"Зелёный патруль\",\"message\":\"Пользователь Дина Айдарова подал заявку на вступление в команду «Зелёный патруль».\"}',NULL,'2026-12-14 22:42:17','2026-12-14 22:42:17'),('fb79dba3-fcbc-4941-9027-81fff361f9cf','App\\Notifications\\RegistrationConfirmed','App\\Models\\User',1,'{\"type\":\"registration_confirmed\",\"event_id\":1,\"event_title\":\"Субботник в Центральном парке\",\"message\":\"Регистрация вашей команды «Зелёный патруль» на мероприятие «Субботник в Центральном парке» подтверждена.\"}',NULL,'2026-12-11 04:05:00','2026-12-11 04:05:00');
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
-- Table structure for table `registration_participants`
--

DROP TABLE IF EXISTS `registration_participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registration_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `joined_team_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `registration_participants_registration_id_user_id_unique` (`registration_id`,`user_id`),
  KEY `registration_participants_user_id_index` (`user_id`),
  CONSTRAINT `registration_participants_registration_id_foreign` FOREIGN KEY (`registration_id`) REFERENCES `event_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `registration_participants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registration_participants`
--

LOCK TABLES `registration_participants` WRITE;
/*!40000 ALTER TABLE `registration_participants` DISABLE KEYS */;
INSERT INTO `registration_participants` VALUES (1,8,1,'2026-11-05 07:00:00','2026-11-11 05:00:00','2026-11-11 05:00:00'),(2,8,2,'2026-11-05 07:00:00','2026-11-11 05:00:00','2026-11-11 05:00:00'),(3,8,3,'2026-11-05 07:00:00','2026-11-11 05:00:00','2026-11-11 05:00:00'),(4,8,4,'2026-11-05 07:00:00','2026-11-11 05:00:00','2026-11-11 05:00:00'),(5,9,13,'2026-10-26 07:00:00','2026-11-12 05:00:00','2026-11-12 05:00:00'),(6,9,14,'2026-10-26 07:00:00','2026-11-12 05:00:00','2026-11-12 05:00:00'),(7,9,15,'2026-10-26 07:00:00','2026-11-12 05:00:00','2026-11-12 05:00:00'),(8,9,16,'2026-10-26 07:00:00','2026-11-12 05:00:00','2026-11-12 05:00:00'),(9,9,17,'2026-10-26 07:00:00','2026-11-12 05:00:00','2026-11-12 05:00:00'),(10,9,18,'2026-10-26 07:00:00','2026-11-12 05:00:00','2026-11-12 05:00:00'),(11,9,19,'2026-10-26 07:00:00','2026-11-12 05:00:00','2026-11-12 05:00:00'),(12,9,20,'2026-10-26 07:00:00','2026-11-12 05:00:00','2026-11-12 05:00:00');
/*!40000 ALTER TABLE `registration_participants` ENABLE KEYS */;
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
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `expires_at` timestamp NOT NULL,
  `max_uses` smallint unsigned NOT NULL,
  `used_count` smallint unsigned NOT NULL DEFAULT '0',
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_invites_token_hash_unique` (`token_hash`),
  KEY `team_invites_created_by_foreign` (`created_by`),
  KEY `team_invites_team_id_created_at_index` (`team_id`,`created_at`),
  CONSTRAINT `team_invites_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_invites_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_invites_max_uses_check` CHECK ((`max_uses` > 0)),
  CONSTRAINT `team_invites_used_count_check` CHECK ((`used_count` <= `max_uses`))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_invites`
--

LOCK TABLES `team_invites` WRITE;
/*!40000 ALTER TABLE `team_invites` DISABLE KEYS */;
INSERT INTO `team_invites` VALUES (1,2,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049',6,'2026-12-18 01:42:17',5,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(2,2,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04',6,'2026-12-13 01:42:17',5,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18');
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
  `user_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `decided_at` timestamp NULL DEFAULT NULL,
  `decision_comment` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `team_join_requests_team_id_status_index` (`team_id`,`status`),
  KEY `team_join_requests_user_id_status_index` (`user_id`,`status`),
  KEY `team_join_requests_created_at_index` (`created_at`),
  CONSTRAINT `team_join_requests_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_join_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_join_requests_decided_check` CHECK (((`status` = _utf8mb4'pending') or (`decided_at` is not null))),
  CONSTRAINT `team_join_requests_status_check` CHECK ((`status` in (_utf8mb4'pending',_utf8mb4'approved',_utf8mb4'rejected',_utf8mb4'withdrawn',_utf8mb4'annulled')))
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_join_requests`
--

LOCK TABLES `team_join_requests` WRITE;
/*!40000 ALTER TABLE `team_join_requests` DISABLE KEYS */;
INSERT INTO `team_join_requests` VALUES (1,27,4,'pending',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(2,28,1,'pending',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(3,28,3,'pending',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(4,29,2,'rejected','2026-12-14 23:42:17',NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18');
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
  `user_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `joined_at` datetime NOT NULL,
  `left_at` datetime DEFAULT NULL,
  `leave_reason` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_flag` tinyint unsigned GENERATED ALWAYS AS (if((`left_at` is null),1,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_memberships_one_active` (`user_id`,`active_flag`),
  KEY `team_memberships_team_id_left_at_index` (`team_id`,`left_at`),
  KEY `team_memberships_joined_at_index` (`joined_at`),
  CONSTRAINT `team_memberships_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_memberships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_memberships_leave_reason_check` CHECK (((`leave_reason` is null) or (`left_at` is not null)))
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_memberships`
--

LOCK TABLES `team_memberships` WRITE;
/*!40000 ALTER TABLE `team_memberships` DISABLE KEYS */;
INSERT INTO `team_memberships` (`id`, `user_id`, `team_id`, `joined_at`, `left_at`, `leave_reason`, `created_at`, `updated_at`) VALUES (1,1,1,'2026-11-05 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(2,2,1,'2026-11-05 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(3,3,1,'2026-11-05 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(4,4,1,'2026-11-05 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(5,5,1,'2026-12-05 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(6,6,2,'2026-11-15 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(7,7,2,'2026-11-15 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(8,8,2,'2026-11-15 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(9,9,2,'2026-11-15 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(10,10,2,'2026-11-15 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(11,11,2,'2026-11-15 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(12,12,2,'2026-11-15 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(13,13,3,'2026-10-26 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(14,14,3,'2026-10-26 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(15,15,3,'2026-10-26 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(16,16,3,'2026-10-26 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(17,17,3,'2026-10-26 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(18,18,3,'2026-10-26 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(19,19,3,'2026-10-26 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(20,20,3,'2026-10-26 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(21,21,4,'2026-11-25 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(22,22,4,'2026-11-25 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(23,23,4,'2026-11-25 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(24,24,5,'2026-11-30 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(25,25,5,'2026-11-30 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(26,26,6,'2026-10-31 07:00:00',NULL,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(27,27,7,'2026-08-17 07:00:00','2026-11-15 07:00:00','team_dissolved','2026-12-15 01:42:18','2026-12-15 01:42:18');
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
  `description` text COLLATE utf8mb4_unicode_ci,
  `captain_id` bigint unsigned NOT NULL,
  `is_dissolved` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `unique_name_ci` varchar(50) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if(`is_dissolved`,NULL,lower(regexp_replace(`name`,_utf8mb4'\\s+',_utf8mb4' ')))) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_captain_id_unique` (`captain_id`),
  UNIQUE KEY `teams_unique_name_ci` (`unique_name_ci`),
  KEY `teams_is_dissolved_index` (`is_dissolved`),
  KEY `teams_name_index` (`name`),
  CONSTRAINT `teams_captain_id_foreign` FOREIGN KEY (`captain_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `name`, `description`, `captain_id`, `is_dissolved`, `created_at`, `updated_at`) VALUES (1,'Зелёный патруль','Убираем парки и скверы города каждую неделю.',1,0,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(2,'Чистый берег','Заботимся о берегах городских водоёмов.',6,0,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(3,'Эко-десант','Оперативно выезжаем на самые загрязнённые участки.',13,0,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(4,'Листопад','Команда любителей озеленения и ухода за деревьями.',21,0,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(5,'Городские садовники','Разбиваем и оберегаем зелёные уголки города.',24,0,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(6,'Одиночка','Индивидуалист, но надёжный как часы.',26,0,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(7,'Старая гвардия','Команда расформирована в D−30.',27,1,'2026-12-15 01:42:18','2026-12-15 01:42:18');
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
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'volunteer',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `block_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  CONSTRAINT `users_phone_format_check` CHECK (regexp_like(`phone`,_utf8mb4'^\\+7[0-9]{10}$')),
  CONSTRAINT `users_role_check` CHECK ((`role` in (_utf8mb4'admin',_utf8mb4'volunteer')))
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Алексей Смирнов','user01@ecocity.wsk','+77000000001',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(2,'Ольга Иванова','user02@ecocity.wsk','+77000000002',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(3,'Дмитрий Жумабаев','user03@ecocity.wsk','+77000000003',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(4,'Елена Кузнецова','user04@ecocity.wsk','+77000000004',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(5,'Артём Волков','user05@ecocity.wsk','+77000000005',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(6,'Асем Каирова','user06@ecocity.wsk','+77000000006',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(7,'Игорь Петренко','user07@ecocity.wsk','+77000000007',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(8,'Мария Орлова','user08@ecocity.wsk','+77000000008',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(9,'Нурлан Абдиев','user09@ecocity.wsk','+77000000009',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(10,'Светлана Морозова','user10@ecocity.wsk','+77000000010',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(11,'Кирилл Захаров','user11@ecocity.wsk','+77000000011',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(12,'Дана Ержановна','user12@ecocity.wsk','+77000000012',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(13,'Максим Тарасов','user13@ecocity.wsk','+77000000013',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(14,'Жанна Сулейменова','user14@ecocity.wsk','+77000000014',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(15,'Павел Кузьмин','user15@ecocity.wsk','+77000000015',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(16,'Инна Белова','user16@ecocity.wsk','+77000000016',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(17,'Ерлан Тохтаров','user17@ecocity.wsk','+77000000017',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(18,'Ксения Лебедева','user18@ecocity.wsk','+77000000018',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(19,'Роман Гаврилов','user19@ecocity.wsk','+77000000019',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(20,'Алия Мухамедиева','user20@ecocity.wsk','+77000000020',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(21,'Сергей Плотников','user21@ecocity.wsk','+77000000021',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(22,'Вера Никитина','user22@ecocity.wsk','+77000000022',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(23,'Тимур Бекмуханов','user23@ecocity.wsk','+77000000023',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(24,'Анна Соколова','user24@ecocity.wsk','+77000000024',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(25,'Владимир Егоров','user25@ecocity.wsk','+77000000025',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(26,'Лариса Фомина','user26@ecocity.wsk','+77000000026',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(27,'Глеб Степанов','user27@ecocity.wsk','+77000000027',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(28,'Дина Айдарова','user28@ecocity.wsk','+77000000028',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(29,'Никита Румянцев','user29@ecocity.wsk','+77000000029',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(30,'Тамара Юсупова','user30@ecocity.wsk','+77000000030',NULL,'$2y$12$qdj7I4R4gy2fQQCoLgG4Ae5VqPhDCXVJE72OQtIB5jQdg6/UFcV3a','volunteer',1,'Нарушение правил сообщества',0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(31,'Администратор EcoCity','admin@ecocity.wsk','+77017770001',NULL,'$2y$12$Xp13UQQpUv57Tn4d/UcR8.uLaWzMiajo3aCrNfJ0OaU64zptGDL.e','admin',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18'),(32,'Второй администратор','admin2@ecocity.wsk','+77017770002',NULL,'$2y$12$XKyzxZ5nAhzJsnE.g.yXh.TvicaLFDFgOSjaUzKjhoGc6fWeDYhxi','admin',0,NULL,0,NULL,'2026-12-15 01:42:18','2026-12-15 01:42:18');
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
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `participation_format` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activity_direction_id` bigint unsigned NOT NULL,
  `available_time` json NOT NULL,
  `comment` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `decided_at` timestamp NULL DEFAULT NULL,
  `decision_comment` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `volunteer_applications_activity_direction_id_foreign` (`activity_direction_id`),
  KEY `volunteer_applications_status_created_at_index` (`status`,`created_at`),
  KEY `volunteer_applications_email_index` (`email`),
  CONSTRAINT `volunteer_applications_activity_direction_id_foreign` FOREIGN KEY (`activity_direction_id`) REFERENCES `activity_directions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `volunteer_applications_decided_check` CHECK (((`status` = _utf8mb4'pending') or (`decided_at` is not null))),
  CONSTRAINT `volunteer_applications_format_check` CHECK ((`participation_format` in (_utf8mb4'individual',_utf8mb4'team'))),
  CONSTRAINT `volunteer_applications_no_team_name_check` CHECK (((`participation_format` = _utf8mb4'team') or ((`participation_format` = _utf8mb4'individual') and (`team_name` is null)))),
  CONSTRAINT `volunteer_applications_status_check` CHECK ((`status` in (_utf8mb4'pending',_utf8mb4'approved',_utf8mb4'rejected'))),
  CONSTRAINT `volunteer_applications_team_name_check` CHECK (((`participation_format` = _utf8mb4'individual') or ((`participation_format` = _utf8mb4'team') and (`team_name` is not null))))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_applications`
--

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` VALUES (1,'Айгуль Сериккызы','aigul.serik@example.com','+77015550001','individual',NULL,3,'[\"Выходные дни\"]','Хочу помогать городу в свободное время.','pending',NULL,NULL,'127.0.0.1','2026-12-13 01:42:17','2026-12-13 01:42:17'),(2,'Дмитрий Соколов','dmitry.sokolov@example.com','+77015550002','team','Листопад',4,'[\"Будние дни вечером\"]','Команда друзей, хотим присоединиться к озеленению.','pending',NULL,NULL,'127.0.0.1','2026-12-14 01:42:17','2026-12-14 01:42:17'),(3,'Марина Ким','marina.kim@example.com','+77015550003','team','Новые лица',1,'[\"Будние дни утром\", \"Выходные дни\"]','Просим рассмотреть нашу новую команду.','pending',NULL,NULL,'127.0.0.1','2026-12-14 05:42:17','2026-12-14 05:42:17'),(4,'Никита Румянцев','user29@ecocity.wsk','+77000000029','individual',NULL,2,'[\"Выходные дни\"]','Занимаюсь сёрфингом, берегам не привыкать.','approved','2026-12-12 01:42:17',NULL,'127.0.0.1','2026-12-10 01:42:17','2026-12-10 01:42:17'),(5,'Виктор Пестов','viktor.pestov@example.com','+77015550005','individual',NULL,1,'[\"Будние дни утром\"]','Готов выходить на субботники по будням.','rejected','2026-12-14 01:42:17','Заявка не соответствует текущим потребностям направления','127.0.0.1','2026-12-11 01:42:17','2026-12-11 01:42:17');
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

-- Dump completed on 2026-12-15  1:42:19
