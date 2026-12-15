-- MySQL dump 10.13  Distrib 8.4.7, for Win64 (x86_64)
--
-- Host: 127.0.1.31    Database: admin_polls
-- ------------------------------------------------------
-- Server version	8.4.7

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
-- Table structure for table `api_tokens`
--

DROP TABLE IF EXISTS `api_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_hash_unique` (`token_hash`),
  KEY `api_tokens_created_by_foreign` (`created_by`),
  CONSTRAINT `api_tokens_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `api_tokens`
--

LOCK TABLES `api_tokens` WRITE;
/*!40000 ALTER TABLE `api_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `api_tokens` ENABLE KEYS */;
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
  `action` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `audit_logs_entity_type_entity_id_index` (`entity_type`,`entity_id`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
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
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title_normalized` varchar(255) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (lower(trim(`title`))) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_title_normalized_unique` (`title_normalized`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` (`id`, `title`, `created_at`, `updated_at`) VALUES (1,'Образование','2026-12-15 01:46:04','2026-12-15 01:46:04'),(2,'IT и технологии','2026-12-15 01:46:04','2026-12-15 01:46:04'),(3,'Студенческая жизнь','2026-12-15 01:46:04','2026-12-15 01:46:04'),(4,'Спорт и здоровье','2026-12-15 01:46:04','2026-12-15 01:46:04'),(5,'Питание','2026-12-15 01:46:04','2026-12-15 01:46:04'),(6,'Культура и досуг','2026-12-15 01:46:04','2026-12-15 01:46:04'),(7,'Карьера и трудоустройство','2026-12-15 01:46:04','2026-12-15 01:46:04');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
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
-- Table structure for table `form_tokens`
--

DROP TABLE IF EXISTS `form_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `form_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `short_link_id` bigint unsigned NOT NULL,
  `token` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `visitor_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issued_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `form_tokens_token_unique` (`token`),
  KEY `form_tokens_short_link_id_foreign` (`short_link_id`),
  CONSTRAINT `form_tokens_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `form_tokens`
--

LOCK TABLES `form_tokens` WRITE;
/*!40000 ALTER TABLE `form_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `form_tokens` ENABLE KEYS */;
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
-- Table structure for table `link_visits`
--

DROP TABLE IF EXISTS `link_visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `link_visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `short_link_id` bigint unsigned NOT NULL,
  `visitor_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visited_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `link_visits_short_link_id_visitor_id_visited_at_index` (`short_link_id`,`visitor_id`,`visited_at`),
  CONSTRAINT `link_visits_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `link_visits`
--

LOCK TABLES `link_visits` WRITE;
/*!40000 ALTER TABLE `link_visits` DISABLE KEYS */;
/*!40000 ALTER TABLE `link_visits` ENABLE KEYS */;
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
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_14_000001_create_categories_table',1),(5,'2026_12_14_000002_create_polls_table',1),(6,'2026_12_14_000003_create_questions_table',1),(7,'2026_12_14_000004_create_question_options_table',1),(8,'2026_12_14_000005_create_short_links_table',1),(9,'2026_12_14_000006_create_link_visits_table',1),(10,'2026_12_14_000007_create_form_tokens_table',1),(11,'2026_12_14_000008_create_poll_responses_table',1),(12,'2026_12_14_000009_create_response_answers_table',1),(13,'2026_12_14_000010_create_api_tokens_table',1),(14,'2026_12_14_000011_create_audit_logs_table',1),(15,'2026_12_14_120335_add_stats_covering_index_to_response_answers_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `poll_responses`
--

DROP TABLE IF EXISTS `poll_responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `poll_responses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `short_link_id` bigint unsigned NOT NULL,
  `form_token_id` bigint unsigned NOT NULL,
  `visitor_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `started_at` datetime NOT NULL,
  `submitted_at` datetime NOT NULL,
  `duration_seconds` int unsigned NOT NULL,
  `is_suspicious` tinyint(1) NOT NULL DEFAULT '0',
  `is_excluded` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `poll_responses_form_token_id_unique` (`form_token_id`),
  KEY `poll_responses_poll_id_is_excluded_submitted_at_index` (`poll_id`,`is_excluded`,`submitted_at`),
  KEY `poll_responses_poll_id_submitted_at_index` (`poll_id`,`submitted_at`),
  KEY `poll_responses_short_link_id_is_excluded_index` (`short_link_id`,`is_excluded`),
  KEY `poll_responses_poll_id_is_suspicious_index` (`poll_id`,`is_suspicious`),
  CONSTRAINT `poll_responses_form_token_id_foreign` FOREIGN KEY (`form_token_id`) REFERENCES `form_tokens` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `poll_responses_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `poll_responses_short_link_id_foreign` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `poll_responses`
--

LOCK TABLES `poll_responses` WRITE;
/*!40000 ALTER TABLE `poll_responses` DISABLE KEYS */;
/*!40000 ALTER TABLE `poll_responses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `polls`
--

DROP TABLE IF EXISTS `polls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `polls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `auto_publish` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `polls_category_id_foreign` (`category_id`),
  KEY `polls_created_by_foreign` (`created_by`),
  KEY `polls_status_deleted_at_index` (`status`,`deleted_at`),
  KEY `polls_created_at_index` (`created_at`),
  KEY `polls_title_index` (`title`),
  KEY `polls_auto_publish_status_starts_at_index` (`auto_publish`,`status`,`starts_at`),
  KEY `polls_status_ends_at_index` (`status`,`ends_at`),
  CONSTRAINT `polls_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `polls_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `polls`
--

LOCK TABLES `polls` WRITE;
/*!40000 ALTER TABLE `polls` DISABLE KEYS */;
INSERT INTO `polls` VALUES (1,1,'Оценка курса «Основы backend-разработки»','Помогите сделать курс лучше: оцените лекции, практические занятия и нагрузку. Опрос анонимный и займёт около 3 минут.','published',NULL,NULL,0,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(2,2,'Языки программирования и инструменты студентов','Опрос о том, какими языками и инструментами разработки пользуются студенты IT-специальностей.','published','2026-09-01 00:00:00',NULL,0,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(3,3,'Условия проживания в общежитии','Опрос для студентов, проживающих в общежитии. Результаты будут переданы в студенческий совет.','published','2026-11-01 06:00:00','2027-01-31 18:00:00',0,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(4,4,'Физическая активность студентов','Узнаем, как часто студенты занимаются спортом и какие секции стоит открыть в университете.','published',NULL,NULL,0,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(5,5,'Качество питания в столовой','Оцените работу университетской столовой и буфетов. Опрос завершён, результаты переданы администрации.','closed','2026-03-01 05:00:00','2026-06-30 18:00:00',0,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(6,6,'Мероприятия на весенний семестр','Выберите мероприятия, которые студенческий совет проведёт весной. Опрос начнётся после зимней сессии.','published','2027-02-01 04:00:00','2027-02-28 18:00:00',0,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(7,7,'Планы после выпуска','Опрос для студентов старших курсов о планах на трудоустройство. Опрос ещё готовится и не опубликован.','draft',NULL,NULL,0,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL);
/*!40000 ALTER TABLE `polls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `question_options`
--

DROP TABLE IF EXISTS `question_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `question_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` tinyint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `question_options_question_id_text_unique` (`question_id`,`text`),
  KEY `question_options_question_id_position_index` (`question_id`,`position`),
  CONSTRAINT `question_options_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `question_options`
--

LOCK TABLES `question_options` WRITE;
/*!40000 ALTER TABLE `question_options` DISABLE KEYS */;
INSERT INTO `question_options` VALUES (1,2,'Слишком простые',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(2,2,'Оптимальные',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(3,2,'Сложные, но выполнимые',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(4,2,'Слишком сложные',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(5,3,'Маршрутизация и контроллеры',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(6,3,'Eloquent ORM',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(7,3,'Миграции и сидеры',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(8,3,'Валидация и Form Request',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(9,3,'Аутентификация и авторизация',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(10,3,'Тестирование',6,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(11,4,'Меньше 2 часов',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(12,4,'2–4 часа',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(13,4,'5–8 часов',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(14,4,'Больше 8 часов',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(15,6,'PHP',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(16,6,'Python',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(17,6,'JavaScript / TypeScript',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(18,6,'C# / .NET',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(19,6,'Java / Kotlin',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(20,6,'C / C++',6,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(21,7,'VS Code',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(22,7,'PhpStorm',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(23,7,'Visual Studio',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(24,7,'IntelliJ IDEA',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(25,7,'Vim / Neovim',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(26,7,'Sublime Text',6,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(27,8,'Да, постоянно',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(28,8,'Иногда',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(29,8,'Пробовал(а), но отказался(-ась)',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(30,8,'Нет, никогда',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(31,9,'Генерация кода',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(32,9,'Поиск ошибок',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(33,9,'Объяснение чужого кода',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(34,9,'Написание тестов',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(35,9,'Документация и комментарии',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(36,11,'MySQL / MariaDB',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(37,11,'PostgreSQL',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(38,11,'SQLite',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(39,11,'MS SQL Server',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(40,11,'MongoDB',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(41,12,'1',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(42,12,'2',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(43,12,'3',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(44,12,'4 и более',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(45,15,'Кухни',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(46,15,'Душевые',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(47,15,'Интернет',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(48,15,'Прачечная',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(49,15,'Учебные комнаты',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(50,15,'Охрана и пропускной режим',6,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(51,17,'Каждый день',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(52,17,'2–3 раза в неделю',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(53,17,'Раз в неделю',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(54,17,'Реже раза в неделю',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(55,17,'Не занимаюсь',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(56,18,'Футбол',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(57,18,'Волейбол',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(58,18,'Баскетбол',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(59,18,'Плавание',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(60,18,'Настольный теннис',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(61,18,'Киберспорт',6,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(62,19,'Меньше 5',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(63,19,'5–6',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(64,19,'7–8',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(65,19,'Больше 8',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(66,21,'Каждый учебный день',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(67,21,'Несколько раз в неделю',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(68,21,'Редко',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(69,21,'Никогда',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(70,24,'Вегетарианские блюда',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(71,24,'Бизнес-ланчи',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(72,24,'Выпечку и десерты',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(73,24,'Кофе «с собой»',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(74,24,'Полезные перекусы',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(75,26,'Хакатон',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(76,26,'Квиз',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(77,26,'Концерт «Студенческая весна»',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(78,26,'Кинопоказ',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(79,26,'Турнир по настольным играм',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(80,26,'Экскурсия на IT-предприятие',6,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(81,27,'Будни, после пар',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(82,27,'Суббота, днём',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(83,27,'Воскресенье, днём',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(84,28,'Да',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(85,28,'Нет',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(86,30,'Да, по специальности',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(87,30,'Да, не по специальности',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(88,30,'Нет, но ищу работу',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(89,30,'Нет и не ищу',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(90,31,'Backend-разработка',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(91,31,'Frontend-разработка',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(92,31,'Мобильная разработка',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(93,31,'Тестирование (QA)',4,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(94,31,'DevOps',5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(95,31,'Анализ данных',6,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(96,32,'До 300 000 ₸',1,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(97,32,'300 000 – 500 000 ₸',2,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(98,32,'500 000 – 800 000 ₸',3,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(99,32,'Больше 800 000 ₸',4,'2026-12-15 01:46:04','2026-12-15 01:46:04');
/*!40000 ALTER TABLE `question_options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questions`
--

DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `position` smallint unsigned NOT NULL,
  `min_choices` tinyint unsigned DEFAULT NULL,
  `max_choices` tinyint unsigned DEFAULT NULL,
  `scale_max` tinyint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questions_poll_id_position_index` (`poll_id`,`position`),
  CONSTRAINT `questions_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questions`
--

LOCK TABLES `questions` WRITE;
/*!40000 ALTER TABLE `questions` DISABLE KEYS */;
INSERT INTO `questions` VALUES (1,1,'scale','Насколько в целом вы довольны курсом?',1,1,NULL,NULL,10,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(2,1,'single','Как вы оцениваете сложность практических заданий?',1,2,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(3,1,'multiple','Какие темы курса оказались для вас наиболее полезными?',1,3,1,3,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(4,1,'single','Сколько часов в неделю вы тратите на самостоятельную работу по курсу?',1,4,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(5,1,'text','Что бы вы изменили в курсе?',0,5,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(6,2,'single','Какой язык программирования вы считаете для себя основным?',1,1,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(7,2,'multiple','Какими редакторами кода и IDE вы пользуетесь?',1,2,1,4,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(8,2,'single','Пользуетесь ли вы ИИ-ассистентами при написании кода?',1,3,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(9,2,'multiple','Для каких задач вы применяете ИИ-ассистентов?',0,4,1,5,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(10,2,'scale','Насколько уверенно вы работаете с Git?',1,5,NULL,NULL,5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(11,2,'single','Какую СУБД вы используете чаще всего?',1,6,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(12,3,'single','Сколько человек проживает в вашей комнате?',1,1,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(13,3,'scale','Оцените чистоту мест общего пользования',1,2,NULL,NULL,5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(14,3,'scale','Оцените качество Wi-Fi в общежитии',1,3,NULL,NULL,5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(15,3,'multiple','Что нужно улучшить в первую очередь?',1,4,1,2,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(16,3,'text','Опишите проблему, с которой вы столкнулись (если есть)',0,5,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(17,4,'single','Как часто вы занимаетесь спортом?',1,1,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(18,4,'multiple','Какие секции вы хотели бы посещать?',1,2,1,3,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(19,4,'single','Сколько часов вы обычно спите в будние дни?',1,3,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(20,4,'scale','Оцените своё самочувствие во время сессии',0,4,NULL,NULL,10,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(21,5,'single','Как часто вы обедаете в столовой университета?',1,1,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(22,5,'scale','Оцените вкус блюд',1,2,NULL,NULL,5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(23,5,'scale','Оцените соотношение цены и качества',1,3,NULL,NULL,5,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(24,5,'multiple','Что бы вы хотели видеть в меню?',0,4,1,4,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(25,5,'text','Ваши пожелания столовой',0,5,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(26,6,'multiple','Какие мероприятия вы готовы посетить?',1,1,2,4,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(27,6,'single','Какое время проведения вам удобнее?',1,2,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(28,6,'single','Готовы ли вы помочь в организации?',1,3,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(29,6,'text','Предложите своё мероприятие',0,4,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(30,7,'single','Работаете ли вы сейчас?',1,1,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(31,7,'multiple','Какие направления вам интересны?',1,2,1,3,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(32,7,'single','Какую зарплату вы ожидаете на первой работе?',1,3,NULL,NULL,NULL,'2026-12-15 01:46:04','2026-12-15 01:46:04'),(33,7,'scale','Насколько вы готовы к техническому собеседованию?',1,4,NULL,NULL,10,'2026-12-15 01:46:04','2026-12-15 01:46:04');
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `response_answers`
--

DROP TABLE IF EXISTS `response_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `response_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_response_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `question_option_id` bigint unsigned DEFAULT NULL,
  `question_text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `option_text` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scale_value` tinyint unsigned DEFAULT NULL,
  `text_value` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `response_answers_question_option_id_foreign` (`question_option_id`),
  KEY `response_answers_question_id_question_option_id_index` (`question_id`,`question_option_id`),
  KEY `response_answers_question_id_scale_value_index` (`question_id`,`scale_value`),
  KEY `response_answers_stats_index` (`poll_response_id`,`question_id`,`question_option_id`,`scale_value`),
  CONSTRAINT `response_answers_poll_response_id_foreign` FOREIGN KEY (`poll_response_id`) REFERENCES `poll_responses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `response_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `response_answers_question_option_id_foreign` FOREIGN KEY (`question_option_id`) REFERENCES `question_options` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `response_answers`
--

LOCK TABLES `response_answers` WRITE;
/*!40000 ALTER TABLE `response_answers` DISABLE KEYS */;
/*!40000 ALTER TABLE `response_answers` ENABLE KEYS */;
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
  KEY `sessions_last_activity_index` (`last_activity`),
  CONSTRAINT `sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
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
-- Table structure for table `short_links`
--

DROP TABLE IF EXISTS `short_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `short_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` bigint unsigned NOT NULL,
  `code` char(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_responses` int unsigned DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `short_links_code_unique` (`code`),
  KEY `short_links_created_by_foreign` (`created_by`),
  KEY `short_links_poll_id_deleted_at_index` (`poll_id`,`deleted_at`),
  CONSTRAINT `short_links_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `short_links_poll_id_foreign` FOREIGN KEY (`poll_id`) REFERENCES `polls` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `short_links`
--

LOCK TABLES `short_links` WRITE;
/*!40000 ALTER TABLE `short_links` DISABLE KEYS */;
INSERT INTO `short_links` VALUES (1,1,'5df072877935','Основная ссылка',NULL,NULL,1,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(2,2,'ab343482a36a','Основная ссылка',NULL,NULL,1,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(3,3,'d6958060c6f8','Основная ссылка',NULL,NULL,1,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(4,4,'ab2fd53fdbf8','Основная ссылка',NULL,NULL,1,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(5,5,'9bf648eb8d8a','Основная ссылка',NULL,NULL,1,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(6,6,'86c8b28f6a4a','Основная ссылка',NULL,NULL,1,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(7,1,'7711f3bb4491','Группа ИС-21 (лимит 25)',25,'2027-01-15 06:46:04',1,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(8,1,'97fac8791387','Старая рассылка',NULL,NULL,0,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL),(9,1,'10c515d716cc','Неделя первокурсника',NULL,'2026-12-14 06:46:04',1,1,'2026-12-15 01:46:04','2026-12-15 01:46:04',NULL);
/*!40000 ALTER TABLE `short_links` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `login` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_login_unique` (`login`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор','admin','$2y$12$iVox3uxIDJp6nXqZFaCxgeC/SDGOlJgft8AEvWTQtYkyLGQbjsVU2','admin','2026-12-15 01:46:03','2026-12-15 01:46:03'),(2,'Аналитик','analyst','$2y$12$fmMmj4CW6Ak4U6XM1pVlZuUDwlUdNLlI2KoQrWgC3ml01C1U27lA.','analyst','2026-12-15 01:46:03','2026-12-15 01:46:03'),(3,'system','system','$2y$12$ghp4hAkjp8OWWRnQx/2D.uR2wx8iuTVDCFNLqv74kugsHVwCrm4.y','system','2026-12-15 01:46:04','2026-12-15 01:46:04');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'admin_polls_dump'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
