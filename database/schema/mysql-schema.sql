/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `academic_year_student_record`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `academic_year_student_record` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_year_class_unique` (`student_record_id`,`academic_year_id`,`my_class_id`),
  KEY `academic_year_student_record_academic_year_id_foreign` (`academic_year_id`),
  KEY `academic_year_student_record_student_record_id_foreign` (`student_record_id`),
  KEY `academic_year_student_record_my_class_id_foreign` (`my_class_id`),
  KEY `academic_year_student_record_section_id_foreign` (`section_id`),
  CONSTRAINT `academic_year_student_record_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `academic_year_student_record_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `academic_year_student_record_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `academic_year_student_record_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `academic_years`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `academic_years` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `start_year` varchar(100) NOT NULL,
  `stop_year` varchar(100) NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `academic_years_school_id_foreign` (`school_id`),
  CONSTRAINT `academic_years_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `account_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `account_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `account_applications_user_id_foreign` (`user_id`),
  KEY `account_applications_role_id_foreign` (`role_id`),
  CONSTRAINT `account_applications_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `account_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admission_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admission_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admission_registration_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `category` varchar(40) NOT NULL DEFAULT 'supporting',
  `original_name` varchar(100) NOT NULL,
  `path` varchar(2048) NOT NULL,
  `disk` varchar(24) NOT NULL DEFAULT 'local',
  `mime_type` varchar(120) DEFAULT NULL,
  `size_bytes` bigint(20) unsigned DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admission_documents_admission_registration_id_foreign` (`admission_registration_id`),
  KEY `admission_documents_uploaded_by_foreign` (`uploaded_by`),
  KEY `admission_documents_school_id_admission_registration_id_index` (`school_id`,`admission_registration_id`),
  CONSTRAINT `admission_documents_admission_registration_id_foreign` FOREIGN KEY (`admission_registration_id`) REFERENCES `admission_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_documents_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admission_fee_confirmations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admission_fee_confirmations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admission_registration_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'NGN',
  `payment_method` varchar(32) NOT NULL,
  `reference` varchar(120) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `confirmed_by` bigint(20) unsigned DEFAULT NULL,
  `confirmer_name` varchar(100) NOT NULL,
  `confirmed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `admission_fee_confirmations_admission_registration_id_unique` (`admission_registration_id`),
  KEY `admission_fee_confirmations_confirmed_by_foreign` (`confirmed_by`),
  KEY `admission_fee_confirmations_school_id_confirmed_at_index` (`school_id`,`confirmed_at`),
  CONSTRAINT `admission_fee_confirmations_admission_registration_id_foreign` FOREIGN KEY (`admission_registration_id`) REFERENCES `admission_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_fee_confirmations_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_fee_confirmations_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admission_internal_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admission_internal_notes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admission_registration_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `note` text NOT NULL,
  `author_id` bigint(20) unsigned DEFAULT NULL,
  `author_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `admission_internal_notes_school_id_foreign` (`school_id`),
  KEY `admission_internal_notes_author_id_foreign` (`author_id`),
  KEY `admission_notes_registration_date_index` (`admission_registration_id`,`created_at`),
  CONSTRAINT `admission_internal_notes_admission_registration_id_foreign` FOREIGN KEY (`admission_registration_id`) REFERENCES `admission_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_internal_notes_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_internal_notes_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admission_interviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admission_interviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admission_registration_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `scheduled_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `duration_minutes` smallint(5) unsigned NOT NULL DEFAULT 30,
  `mode` varchar(24) NOT NULL DEFAULT 'in_person',
  `location` varchar(100) DEFAULT NULL,
  `interviewer_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'scheduled',
  `outcome` varchar(24) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admission_interviews_admission_registration_id_foreign` (`admission_registration_id`),
  KEY `admission_interviews_interviewer_id_foreign` (`interviewer_id`),
  KEY `admission_interviews_created_by_foreign` (`created_by`),
  KEY `admission_interviews_school_id_scheduled_at_index` (`school_id`,`scheduled_at`),
  CONSTRAINT `admission_interviews_admission_registration_id_foreign` FOREIGN KEY (`admission_registration_id`) REFERENCES `admission_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_interviews_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_interviews_interviewer_id_foreign` FOREIGN KEY (`interviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_interviews_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admission_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admission_registrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned DEFAULT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
  `reference_no` varchar(100) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `student_email` varchar(100) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `guardian_name` varchar(100) NOT NULL,
  `guardian_phone` varchar(100) NOT NULL,
  `guardian_email` varchar(100) DEFAULT NULL,
  `guardian_relationship` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `previous_school` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `document_path` varchar(100) DEFAULT NULL,
  `document_name` varchar(100) DEFAULT NULL,
  `status` varchar(100) NOT NULL DEFAULT 'pending',
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `enrolled_user_id` bigint(20) unsigned DEFAULT NULL,
  `enrolled_student_record_id` bigint(20) unsigned DEFAULT NULL,
  `enrolled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admission_registrations_reference_no_unique` (`reference_no`),
  KEY `admission_registrations_my_class_id_foreign` (`my_class_id`),
  KEY `admission_registrations_section_id_foreign` (`section_id`),
  KEY `admission_registrations_processed_by_foreign` (`processed_by`),
  KEY `admission_registrations_enrolled_user_id_foreign` (`enrolled_user_id`),
  KEY `admission_registrations_enrolled_student_record_id_foreign` (`enrolled_student_record_id`),
  KEY `admission_registrations_school_id_status_index` (`school_id`,`status`),
  KEY `admission_registrations_school_id_created_at_index` (`school_id`,`created_at`),
  CONSTRAINT `admission_registrations_enrolled_student_record_id_foreign` FOREIGN KEY (`enrolled_student_record_id`) REFERENCES `student_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_registrations_enrolled_user_id_foreign` FOREIGN KEY (`enrolled_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_registrations_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_registrations_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_registrations_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_registrations_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admission_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admission_status_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admission_registration_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `from_status` varchar(100) DEFAULT NULL,
  `to_status` varchar(100) NOT NULL,
  `note` text DEFAULT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `changed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admission_status_histories_changed_by_foreign` (`changed_by`),
  KEY `admission_status_histories_school_id_to_status_index` (`school_id`,`to_status`),
  KEY `adm_hist_school_status_idx` (`school_id`,`to_status`),
  KEY `adm_hist_reg_created_idx` (`admission_registration_id`,`created_at`),
  CONSTRAINT `admission_status_histories_admission_registration_id_foreign` FOREIGN KEY (`admission_registration_id`) REFERENCES `admission_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admission_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `admission_status_histories_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `appointment_availability_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointment_availability_slots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `mode` varchar(24) NOT NULL DEFAULT 'in_person',
  `location` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'available',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `appointment_availability_slots_teacher_id_foreign` (`teacher_id`),
  KEY `appointment_availability_slots_created_by_foreign` (`created_by`),
  KEY `appointment_slots_teacher_start_index` (`school_id`,`teacher_id`,`starts_at`),
  KEY `appointment_slots_status_start_index` (`school_id`,`status`,`starts_at`),
  CONSTRAINT `appointment_availability_slots_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointment_availability_slots_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointment_availability_slots_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `appointment_notification_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointment_notification_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_teacher_appointment_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned DEFAULT NULL,
  `event` varchar(40) NOT NULL,
  `deduplication_key` varchar(100) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `sent_at` timestamp NULL DEFAULT NULL,
  `error` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_notification_deliveries_deduplication_key_unique` (`deduplication_key`),
  KEY `pta_deliveries_appointment_foreign` (`parent_teacher_appointment_id`),
  KEY `appointment_notification_deliveries_recipient_id_foreign` (`recipient_id`),
  CONSTRAINT `appointment_notification_deliveries_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pta_deliveries_appointment_foreign` FOREIGN KEY (`parent_teacher_appointment_id`) REFERENCES `parent_teacher_appointments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_attempt_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessment_attempt_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `attempt_number` int(10) unsigned NOT NULL,
  `current_question_index` int(10) unsigned NOT NULL DEFAULT 0,
  `status` varchar(30) NOT NULL DEFAULT 'in_progress',
  `started_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `last_activity_at` datetime DEFAULT NULL,
  `question_order` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `answers_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `flagged_question_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `security_violations` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assessment_attempt_sessions_attempt_unique` (`assessment_id`,`user_id`,`attempt_number`),
  KEY `assessment_attempt_sessions_user_id_foreign` (`user_id`),
  KEY `assessment_attempt_sessions_lookup_idx` (`assessment_id`,`user_id`,`status`),
  KEY `assessment_attempt_sessions_school_status_idx` (`school_id`,`status`),
  CONSTRAINT `assessment_attempt_sessions_assessment_id_foreign` FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_attempt_sessions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_attempt_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessment_student_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessment_student_locks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `locked_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assessment_student_lock_unique` (`assessment_id`,`user_id`),
  KEY `assessment_student_locks_user_id_foreign` (`user_id`),
  KEY `assessment_student_locks_locked_by_foreign` (`locked_by`),
  KEY `assessment_student_lock_school_assessment_idx` (`school_id`,`assessment_id`),
  CONSTRAINT `assessment_student_locks_assessment_id_foreign` FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_student_locks_locked_by_foreign` FOREIGN KEY (`locked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assessment_student_locks_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_student_locks_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assessments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assessments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint(20) unsigned DEFAULT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
  `lesson_id` bigint(20) unsigned DEFAULT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `type` varchar(100) NOT NULL DEFAULT 'quiz',
  `pass_percentage` int(10) unsigned NOT NULL DEFAULT 70,
  `estimated_duration_minutes` int(10) unsigned NOT NULL DEFAULT 60,
  `deadline` timestamp NULL DEFAULT NULL,
  `project_type` varchar(100) DEFAULT NULL,
  `required_skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `deliverables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `resources` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `is_mandatory` tinyint(1) NOT NULL DEFAULT 0,
  `weight` decimal(8,2) DEFAULT NULL,
  `allows_collaboration` tinyint(1) NOT NULL DEFAULT 0,
  `evaluation_criteria` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `due_date` timestamp NULL DEFAULT NULL,
  `max_score` int(10) unsigned NOT NULL DEFAULT 100,
  `instructions` longtext DEFAULT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 1,
  `max_attempts` int(10) unsigned DEFAULT NULL,
  `shuffle_questions` tinyint(1) NOT NULL DEFAULT 0,
  `shuffle_options` tinyint(1) NOT NULL DEFAULT 0,
  `results_published_at` timestamp NULL DEFAULT NULL,
  `results_published_by` bigint(20) unsigned DEFAULT NULL,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `exam_published_at` timestamp NULL DEFAULT NULL,
  `exam_published_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assessments_type_scope_idx` (`type`,`section_id`,`lesson_id`),
  KEY `assessments_slug_index` (`slug`),
  KEY `assessments_results_published_by_foreign` (`results_published_by`),
  KEY `assessments_exam_published_by_foreign` (`exam_published_by`),
  KEY `assessments_academic_year_id_foreign` (`academic_year_id`),
  KEY `assessments_semester_id_foreign` (`semester_id`),
  CONSTRAINT `assessments_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assessments_exam_published_by_foreign` FOREIGN KEY (`exam_published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assessments_results_published_by_foreign` FOREIGN KEY (`results_published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assessments_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_answers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assignment_submission_id` bigint(20) unsigned NOT NULL,
  `assignment_question_id` bigint(20) unsigned NOT NULL,
  `answer` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`answer`)),
  `score` decimal(8,2) unsigned DEFAULT NULL,
  `is_correct` tinyint(1) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assignment_answer_unique` (`assignment_submission_id`,`assignment_question_id`),
  KEY `assignment_answers_assignment_question_id_foreign` (`assignment_question_id`),
  CONSTRAINT `assignment_answers_assignment_question_id_foreign` FOREIGN KEY (`assignment_question_id`) REFERENCES `assignment_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignment_answers_assignment_submission_id_foreign` FOREIGN KEY (`assignment_submission_id`) REFERENCES `assignment_submissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_notification_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_notification_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assignment_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned NOT NULL,
  `event` varchar(40) NOT NULL,
  `deduplication_key` varchar(100) NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assignment_notification_deliveries_deduplication_key_unique` (`deduplication_key`),
  KEY `assignment_notification_deliveries_recipient_id_foreign` (`recipient_id`),
  KEY `assignment_notification_deliveries_assignment_id_event_index` (`assignment_id`,`event`),
  CONSTRAINT `assignment_notification_deliveries_assignment_id_foreign` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignment_notification_deliveries_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_questions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assignment_id` bigint(20) unsigned NOT NULL,
  `question_type` varchar(30) NOT NULL,
  `prompt` text NOT NULL,
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options`)),
  `correct_answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`correct_answers`)),
  `points` decimal(8,2) unsigned NOT NULL DEFAULT 1.00,
  `explanation` text DEFAULT NULL,
  `position` int(10) unsigned NOT NULL DEFAULT 1,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assignment_questions_assignment_id_position_index` (`assignment_id`,`position`),
  CONSTRAINT `assignment_questions_assignment_id_foreign` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_recipients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_recipients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assignment_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assignment_recipients_assignment_id_student_record_id_unique` (`assignment_id`,`student_record_id`),
  KEY `assignment_recipients_student_record_id_foreign` (`student_record_id`),
  CONSTRAINT `assignment_recipients_assignment_id_foreign` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignment_recipients_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignment_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignment_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assignment_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `response_text` text DEFAULT NULL,
  `attachment_path` varchar(2048) DEFAULT NULL,
  `attachment_name` varchar(100) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'submitted',
  `submitted_at` datetime NOT NULL,
  `score` decimal(8,2) unsigned DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `graded_by` bigint(20) unsigned DEFAULT NULL,
  `graded_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assignment_submissions_assignment_id_student_record_id_unique` (`assignment_id`,`student_record_id`),
  KEY `assignment_submissions_student_record_id_foreign` (`student_record_id`),
  KEY `assignment_submissions_graded_by_foreign` (`graded_by`),
  KEY `assignment_submissions_assignment_id_status_index` (`assignment_id`,`status`),
  CONSTRAINT `assignment_submissions_assignment_id_foreign` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignment_submissions_graded_by_foreign` FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assignment_submissions_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `audience_type` varchar(20) NOT NULL DEFAULT 'class',
  `audience_name` varchar(100) DEFAULT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `title` varchar(100) NOT NULL,
  `instructions` text NOT NULL,
  `due_at` datetime NOT NULL,
  `max_score` decimal(8,2) unsigned DEFAULT NULL,
  `attachment_path` varchar(2048) DEFAULT NULL,
  `attachment_name` varchar(100) DEFAULT NULL,
  `published_at` datetime NOT NULL,
  `notifications_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assignments_academic_year_id_foreign` (`academic_year_id`),
  KEY `assignments_semester_id_foreign` (`semester_id`),
  KEY `assignments_subject_id_foreign` (`subject_id`),
  KEY `assignments_teacher_id_foreign` (`teacher_id`),
  KEY `assignments_school_id_academic_year_id_semester_id_index` (`school_id`,`academic_year_id`,`semester_id`),
  KEY `assignments_my_class_id_subject_id_due_at_index` (`my_class_id`,`subject_id`,`due_at`),
  KEY `assignments_school_audience_index` (`school_id`,`audience_type`),
  CONSTRAINT `assignments_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignments_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignments_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignments_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignments_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assignments_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attendance_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attendance_session_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'present',
  `remark` text DEFAULT NULL,
  `marked_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_session_student_unique` (`attendance_session_id`,`student_record_id`),
  KEY `attendance_records_marked_by_foreign` (`marked_by`),
  KEY `attendance_records_student_record_id_status_index` (`student_record_id`,`status`),
  CONSTRAINT `attendance_records_attendance_session_id_foreign` FOREIGN KEY (`attendance_session_id`) REFERENCES `attendance_sessions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `attendance_records_marked_by_foreign` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `attendance_records_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `attendance_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `taken_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendance_sessions_academic_year_id_foreign` (`academic_year_id`),
  KEY `attendance_sessions_semester_id_foreign` (`semester_id`),
  KEY `attendance_sessions_section_id_foreign` (`section_id`),
  KEY `attendance_sessions_taken_by_foreign` (`taken_by`),
  KEY `attendance_sessions_school_id_attendance_date_index` (`school_id`,`attendance_date`),
  KEY `attendance_sessions_my_class_id_section_id_index` (`my_class_id`,`section_id`),
  CONSTRAINT `attendance_sessions_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `attendance_sessions_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `attendance_sessions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `attendance_sessions_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `attendance_sessions_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `attendance_sessions_taken_by_foreign` FOREIGN KEY (`taken_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `audit_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned DEFAULT NULL,
  `category` varchar(40) NOT NULL,
  `event` varchar(80) NOT NULL,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `actor_name` varchar(100) DEFAULT NULL,
  `subject_type` varchar(100) DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `subject_label` varchar(100) DEFAULT NULL,
  `description` text NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(1000) DEFAULT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_events_school_id_occurred_at_index` (`school_id`,`occurred_at`),
  KEY `audit_events_school_id_category_occurred_at_index` (`school_id`,`category`,`occurred_at`),
  KEY `audit_events_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `audit_events_actor_id_occurred_at_index` (`actor_id`,`occurred_at`),
  CONSTRAINT `audit_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `audit_events_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `authorized_pickup_guardians`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `authorized_pickup_guardians` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `relationship` varchar(80) NOT NULL,
  `phone` varchar(40) NOT NULL,
  `pickup_code_hash` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `authorized_by` bigint(20) unsigned DEFAULT NULL,
  `failed_verification_attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `verification_locked_until` datetime DEFAULT NULL,
  `last_verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `authorized_pickup_guardians_student_id_foreign` (`student_id`),
  KEY `authorized_pickup_guardians_user_id_foreign` (`user_id`),
  KEY `authorized_pickup_guardians_authorized_by_foreign` (`authorized_by`),
  KEY `pickup_guardians_student_active_index` (`school_id`,`student_id`,`is_active`),
  CONSTRAINT `authorized_pickup_guardians_authorized_by_foreign` FOREIGN KEY (`authorized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `authorized_pickup_guardians_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `authorized_pickup_guardians_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `authorized_pickup_guardians_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `behaviour_report_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `behaviour_report_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `behaviour_report_id` bigint(20) unsigned NOT NULL,
  `author_id` bigint(20) unsigned NOT NULL,
  `body` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `behaviour_messages_thread_index` (`behaviour_report_id`,`created_at`),
  KEY `behaviour_messages_unread_index` (`author_id`,`read_at`),
  CONSTRAINT `behaviour_report_messages_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `behaviour_report_messages_behaviour_report_id_foreign` FOREIGN KEY (`behaviour_report_id`) REFERENCES `behaviour_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `behaviour_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `behaviour_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `parent_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `teacher_context` varchar(20) NOT NULL,
  `category` varchar(40) NOT NULL,
  `severity` varchar(20) NOT NULL DEFAULT 'observation',
  `title` varchar(100) NOT NULL,
  `occurred_on` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `initiated_by` bigint(20) unsigned NOT NULL,
  `last_message_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL,
  `resolved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `behaviour_reports_subject_id_foreign` (`subject_id`),
  KEY `behaviour_reports_initiated_by_foreign` (`initiated_by`),
  KEY `behaviour_reports_resolved_by_foreign` (`resolved_by`),
  KEY `behaviour_reports_school_status_index` (`school_id`,`status`,`last_message_at`),
  KEY `behaviour_reports_student_index` (`student_id`,`last_message_at`),
  KEY `behaviour_reports_parent_index` (`parent_id`,`last_message_at`),
  KEY `behaviour_reports_teacher_index` (`teacher_id`,`last_message_at`),
  CONSTRAINT `behaviour_reports_initiated_by_foreign` FOREIGN KEY (`initiated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `behaviour_reports_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `behaviour_reports_resolved_by_foreign` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `behaviour_reports_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `behaviour_reports_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `behaviour_reports_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `behaviour_reports_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `birthday_email_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `birthday_email_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `celebrant_id` bigint(20) unsigned NOT NULL,
  `sender_id` bigint(20) unsigned DEFAULT NULL,
  `recipient_user_id` bigint(20) unsigned DEFAULT NULL,
  `kind` varchar(20) NOT NULL,
  `birthday_year` smallint(5) unsigned NOT NULL,
  `recipient_type` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'queued',
  `deduplication_key` varchar(100) DEFAULT NULL,
  `queued_at` timestamp NULL DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `failed_at` timestamp NULL DEFAULT NULL,
  `failure_code` varchar(80) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `birthday_email_deliveries_deduplication_key_unique` (`deduplication_key`),
  KEY `birthday_email_deliveries_celebrant_id_foreign` (`celebrant_id`),
  KEY `birthday_email_deliveries_recipient_user_id_foreign` (`recipient_user_id`),
  KEY `birthday_delivery_status_index` (`school_id`,`kind`,`birthday_year`,`status`),
  KEY `birthday_sender_rate_index` (`sender_id`,`created_at`),
  CONSTRAINT `birthday_email_deliveries_celebrant_id_foreign` FOREIGN KEY (`celebrant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `birthday_email_deliveries_recipient_user_id_foreign` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `birthday_email_deliveries_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `birthday_email_deliveries_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `birthday_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `birthday_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `feature_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `show_students` tinyint(1) NOT NULL DEFAULT 1,
  `show_staff` tinyint(1) NOT NULL DEFAULT 1,
  `viewer_scope` varchar(30) NOT NULL DEFAULT 'authenticated',
  `wishes_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `automated_emails_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `automated_student_emails` tinyint(1) NOT NULL DEFAULT 0,
  `automated_staff_emails` tinyint(1) NOT NULL DEFAULT 0,
  `delivery_time` time NOT NULL DEFAULT '08:00:00',
  `timezone` varchar(64) NOT NULL DEFAULT 'Africa/Lagos',
  `sender_name` varchar(100) DEFAULT NULL,
  `sender_email` varchar(100) DEFAULT NULL,
  `automated_subject` varchar(160) NOT NULL DEFAULT 'Happy Birthday, {name}!',
  `automated_message` text DEFAULT NULL,
  `public_visibility_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `greeting_wall_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `birthday_settings_school_id_unique` (`school_id`),
  CONSTRAINT `birthday_settings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `broadcast_message_recipients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `broadcast_message_recipients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `broadcast_message_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(100) DEFAULT NULL,
  `channels` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `portal_delivered_at` timestamp NULL DEFAULT NULL,
  `email_delivered_at` timestamp NULL DEFAULT NULL,
  `sms_delivered_at` timestamp NULL DEFAULT NULL,
  `sms_status` varchar(30) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `broadcast_message_user_unique` (`broadcast_message_id`,`user_id`),
  KEY `broadcast_message_recipients_school_id_foreign` (`school_id`),
  KEY `broadcast_message_recipients_user_id_portal_delivered_at_index` (`user_id`,`portal_delivered_at`),
  CONSTRAINT `broadcast_message_recipients_broadcast_message_id_foreign` FOREIGN KEY (`broadcast_message_id`) REFERENCES `broadcast_messages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `broadcast_message_recipients_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `broadcast_message_recipients_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `broadcast_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `broadcast_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `title` varchar(100) NOT NULL,
  `body` text NOT NULL,
  `target_type` varchar(30) NOT NULL DEFAULT 'school',
  `target_meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `send_portal` tinyint(1) NOT NULL DEFAULT 1,
  `send_email` tinyint(1) NOT NULL DEFAULT 0,
  `send_sms` tinyint(1) NOT NULL DEFAULT 0,
  `sent_at` timestamp NULL DEFAULT NULL,
  `email_sent_at` timestamp NULL DEFAULT NULL,
  `sms_sent_at` timestamp NULL DEFAULT NULL,
  `sms_status` varchar(30) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `broadcast_messages_created_by_foreign` (`created_by`),
  KEY `broadcast_messages_school_id_created_at_index` (`school_id`,`created_at`),
  KEY `broadcast_messages_target_type_sent_at_index` (`target_type`,`sent_at`),
  CONSTRAINT `broadcast_messages_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `broadcast_messages_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cbt_result_imports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cbt_result_imports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `result_id` bigint(20) unsigned NOT NULL,
  `imported_by` bigint(20) unsigned DEFAULT NULL,
  `score_column` varchar(20) NOT NULL,
  `attempt_number` smallint(5) unsigned NOT NULL,
  `percentage_score` decimal(5,2) NOT NULL,
  `scaled_score` decimal(5,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cbt_result_import_unique` (`assessment_id`,`student_record_id`,`score_column`),
  KEY `cbt_result_imports_student_record_id_foreign` (`student_record_id`),
  KEY `cbt_result_imports_result_id_foreign` (`result_id`),
  KEY `cbt_result_imports_imported_by_foreign` (`imported_by`),
  CONSTRAINT `cbt_result_imports_assessment_id_foreign` FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cbt_result_imports_imported_by_foreign` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cbt_result_imports_result_id_foreign` FOREIGN KEY (`result_id`) REFERENCES `results` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cbt_result_imports_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint(20) unsigned NOT NULL,
  `state_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `country_code` varchar(3) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_exam_participations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_exam_participations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `status` varchar(32) NOT NULL,
  `examination_name` varchar(100) DEFAULT NULL,
  `reason` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `recorded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_exam_participation_period_unique` (`school_id`,`academic_year_id`,`semester_id`,`my_class_id`),
  KEY `class_exam_participations_academic_year_id_foreign` (`academic_year_id`),
  KEY `class_exam_participations_semester_id_foreign` (`semester_id`),
  KEY `class_exam_participations_my_class_id_foreign` (`my_class_id`),
  KEY `class_exam_participations_recorded_by_foreign` (`recorded_by`),
  KEY `class_exam_participation_lookup_index` (`school_id`,`academic_year_id`,`semester_id`,`status`),
  CONSTRAINT `class_exam_participations_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_exam_participations_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_exam_participations_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_exam_participations_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_exam_participations_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_groups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_groups_school_id_name_unique` (`school_id`,`name`),
  CONSTRAINT `class_groups_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_pilot_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_pilot_materials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `author_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `my_class_id` bigint(20) unsigned DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `learning_plan_id` bigint(20) unsigned DEFAULT NULL,
  `personalised_course_id` bigint(20) unsigned DEFAULT NULL,
  `course_module_id` bigint(20) unsigned DEFAULT NULL,
  `personalised_lesson_id` bigint(20) unsigned DEFAULT NULL,
  `learning_objective_id` bigint(20) unsigned DEFAULT NULL,
  `source_material_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(40) NOT NULL,
  `title` varchar(100) NOT NULL,
  `topic` varchar(100) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`content`)),
  `curriculum_sources` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`curriculum_sources`)),
  `review_notes` text DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_pilot_materials_author_id_foreign` (`author_id`),
  KEY `class_pilot_materials_academic_year_id_foreign` (`academic_year_id`),
  KEY `class_pilot_materials_semester_id_foreign` (`semester_id`),
  KEY `class_pilot_materials_subject_id_foreign` (`subject_id`),
  KEY `class_pilot_materials_approved_by_foreign` (`approved_by`),
  KEY `class_pilot_materials_school_id_status_type_index` (`school_id`,`status`,`type`),
  KEY `class_pilot_materials_my_class_id_subject_id_index` (`my_class_id`,`subject_id`),
  KEY `class_pilot_materials_source_material_id_foreign` (`source_material_id`),
  KEY `class_pilot_materials_learning_plan_id_foreign` (`learning_plan_id`),
  KEY `class_pilot_materials_course_module_id_foreign` (`course_module_id`),
  KEY `class_pilot_materials_personalised_lesson_id_foreign` (`personalised_lesson_id`),
  KEY `class_pilot_materials_learning_objective_id_foreign` (`learning_objective_id`),
  KEY `class_pilot_materials_pl_course_status_index` (`personalised_course_id`,`status`),
  CONSTRAINT `class_pilot_materials_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_pilot_materials_course_module_id_foreign` FOREIGN KEY (`course_module_id`) REFERENCES `pl_course_modules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_learning_objective_id_foreign` FOREIGN KEY (`learning_objective_id`) REFERENCES `pl_learning_objectives` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_personalised_course_id_foreign` FOREIGN KEY (`personalised_course_id`) REFERENCES `pl_courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_personalised_lesson_id_foreign` FOREIGN KEY (`personalised_lesson_id`) REFERENCES `pl_lessons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_pilot_materials_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_source_material_id_foreign` FOREIGN KEY (`source_material_id`) REFERENCES `class_pilot_materials` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_materials_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_pilot_message_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_pilot_message_feedback` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `message_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `helpful` tinyint(1) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_pilot_message_feedback_message_id_user_id_unique` (`message_id`,`user_id`),
  KEY `class_pilot_message_feedback_user_id_foreign` (`user_id`),
  CONSTRAINT `class_pilot_message_feedback_message_id_foreign` FOREIGN KEY (`message_id`) REFERENCES `class_pilot_messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_pilot_message_feedback_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_pilot_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_pilot_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `class_pilot_session_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `role` varchar(20) NOT NULL,
  `content` longtext NOT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_pilot_messages_user_id_foreign` (`user_id`),
  KEY `class_pilot_messages_class_pilot_session_id_created_at_index` (`class_pilot_session_id`,`created_at`),
  CONSTRAINT `class_pilot_messages_class_pilot_session_id_foreign` FOREIGN KEY (`class_pilot_session_id`) REFERENCES `class_pilot_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_pilot_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_pilot_practice_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_pilot_practice_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `class_pilot_material_id` bigint(20) unsigned DEFAULT NULL,
  `activity_type` varchar(40) NOT NULL,
  `topic` varchar(100) DEFAULT NULL,
  `score` int(10) unsigned DEFAULT NULL,
  `max_score` int(10) unsigned DEFAULT NULL,
  `answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`answers`)),
  `feedback` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`feedback`)),
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_pilot_practice_attempts_school_id_foreign` (`school_id`),
  KEY `class_pilot_practice_attempts_subject_id_foreign` (`subject_id`),
  KEY `class_pilot_practice_attempts_class_pilot_material_id_foreign` (`class_pilot_material_id`),
  KEY `class_pilot_practice_attempts_student_record_id_created_at_index` (`student_record_id`,`created_at`),
  CONSTRAINT `class_pilot_practice_attempts_class_pilot_material_id_foreign` FOREIGN KEY (`class_pilot_material_id`) REFERENCES `class_pilot_materials` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_practice_attempts_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_pilot_practice_attempts_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_pilot_practice_attempts_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_pilot_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_pilot_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned DEFAULT NULL,
  `learning_plan_id` bigint(20) unsigned DEFAULT NULL,
  `personalised_course_id` bigint(20) unsigned DEFAULT NULL,
  `personalised_lesson_id` bigint(20) unsigned DEFAULT NULL,
  `my_class_id` bigint(20) unsigned DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `audience` varchar(20) NOT NULL,
  `feature` varchar(40) NOT NULL,
  `title` varchar(100) NOT NULL,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_pilot_sessions_user_id_foreign` (`user_id`),
  KEY `class_pilot_sessions_student_record_id_foreign` (`student_record_id`),
  KEY `class_pilot_sessions_my_class_id_foreign` (`my_class_id`),
  KEY `class_pilot_sessions_subject_id_foreign` (`subject_id`),
  KEY `class_pilot_sessions_school_id_user_id_audience_index` (`school_id`,`user_id`,`audience`),
  KEY `class_pilot_sessions_personalised_course_id_foreign` (`personalised_course_id`),
  KEY `class_pilot_sessions_personalised_lesson_id_foreign` (`personalised_lesson_id`),
  KEY `class_pilot_sessions_plan_activity_index` (`learning_plan_id`,`last_activity_at`),
  CONSTRAINT `class_pilot_sessions_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_sessions_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_sessions_personalised_course_id_foreign` FOREIGN KEY (`personalised_course_id`) REFERENCES `pl_courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_sessions_personalised_lesson_id_foreign` FOREIGN KEY (`personalised_lesson_id`) REFERENCES `pl_lessons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_sessions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_pilot_sessions_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_pilot_sessions_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_pilot_usage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_pilot_usage` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `provider` varchar(30) NOT NULL,
  `model` varchar(80) NOT NULL,
  `feature` varchar(40) NOT NULL,
  `status` varchar(20) NOT NULL,
  `input_characters` int(10) unsigned NOT NULL DEFAULT 0,
  `output_characters` int(10) unsigned NOT NULL DEFAULT 0,
  `duration_ms` int(10) unsigned DEFAULT NULL,
  `request_id` varchar(100) DEFAULT NULL,
  `error_code` varchar(80) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_pilot_usage_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `class_pilot_usage_school_id_feature_created_at_index` (`school_id`,`feature`,`created_at`),
  CONSTRAINT `class_pilot_usage_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_pilot_usage_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_subject`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_subject` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subject_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_subject_subject_id_my_class_id_unique` (`subject_id`,`my_class_id`),
  KEY `class_subject_my_class_id_foreign` (`my_class_id`),
  KEY `class_subject_school_id_foreign` (`school_id`),
  CONSTRAINT `class_subject_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_subject_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_subject_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `class_teacher`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_teacher` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `class_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_teacher_class_id_teacher_id_unique` (`class_id`,`teacher_id`),
  KEY `class_teacher_teacher_id_foreign` (`teacher_id`),
  CONSTRAINT `class_teacher_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_teacher_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `club_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `club_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `club_id` bigint(20) unsigned NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'scheduled',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `club_activities_created_by_foreign` (`created_by`),
  KEY `club_activities_club_id_starts_at_index` (`club_id`,`starts_at`),
  CONSTRAINT `club_activities_club_id_foreign` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `club_activities_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `club_instructors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `club_instructors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `club_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `is_lead` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `club_instructors_club_id_teacher_id_unique` (`club_id`,`teacher_id`),
  KEY `club_instructors_teacher_id_foreign` (`teacher_id`),
  CONSTRAINT `club_instructors_club_id_foreign` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `club_instructors_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `club_memberships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `club_memberships` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `club_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `joined_on` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `club_memberships_club_id_student_id_unique` (`club_id`,`student_id`),
  KEY `club_memberships_added_by_foreign` (`added_by`),
  KEY `club_memberships_student_id_status_index` (`student_id`,`status`),
  CONSTRAINT `club_memberships_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `club_memberships_club_id_foreign` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `club_memberships_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `club_term_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `club_term_plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `club_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `goal` text NOT NULL,
  `objectives` text NOT NULL,
  `strengths` text DEFAULT NULL,
  `focus_areas` text DEFAULT NULL,
  `resources_needed` text DEFAULT NULL,
  `success_indicators` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `club_term_plan_period_unique` (`club_id`,`academic_year_id`,`semester_id`),
  KEY `club_term_plans_academic_year_id_foreign` (`academic_year_id`),
  KEY `club_term_plans_semester_id_foreign` (`semester_id`),
  KEY `club_term_plans_created_by_foreign` (`created_by`),
  KEY `club_term_plans_updated_by_foreign` (`updated_by`),
  CONSTRAINT `club_term_plans_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `club_term_plans_club_id_foreign` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `club_term_plans_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `club_term_plans_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `club_term_plans_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `club_weekly_agendas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `club_weekly_agendas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `club_term_plan_id` bigint(20) unsigned NOT NULL,
  `week_number` smallint(5) unsigned NOT NULL,
  `scheduled_for` date DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `agenda` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'planned',
  `completion_notes` text DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `completed_by` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `club_weekly_agendas_club_term_plan_id_week_number_unique` (`club_term_plan_id`,`week_number`),
  KEY `club_weekly_agendas_completed_by_foreign` (`completed_by`),
  KEY `club_weekly_agendas_created_by_foreign` (`created_by`),
  KEY `club_weekly_agendas_status_scheduled_for_index` (`status`,`scheduled_for`),
  CONSTRAINT `club_weekly_agendas_club_term_plan_id_foreign` FOREIGN KEY (`club_term_plan_id`) REFERENCES `club_term_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `club_weekly_agendas_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `club_weekly_agendas_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `clubs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clubs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(80) DEFAULT NULL,
  `description` text NOT NULL,
  `meeting_day` varchar(20) DEFAULT NULL,
  `meeting_time` time DEFAULT NULL,
  `meeting_location` varchar(100) DEFAULT NULL,
  `capacity` int(10) unsigned DEFAULT NULL,
  `colour` varchar(20) NOT NULL DEFAULT 'sky',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clubs_school_id_name_unique` (`school_id`,`name`),
  KEY `clubs_created_by_foreign` (`created_by`),
  KEY `clubs_school_id_is_active_index` (`school_id`,`is_active`),
  CONSTRAINT `clubs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `clubs_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(100) DEFAULT NULL,
  `subject` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(100) NOT NULL DEFAULT 'new',
  `read_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `handled_by` bigint(20) unsigned DEFAULT NULL,
  `response_note` text DEFAULT NULL,
  `response_sent_at` timestamp NULL DEFAULT NULL,
  `response_sent_by` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contact_messages_handled_by_foreign` (`handled_by`),
  KEY `contact_messages_school_id_status_index` (`school_id`,`status`),
  KEY `contact_messages_school_id_created_at_index` (`school_id`,`created_at`),
  KEY `contact_messages_response_sent_by_foreign` (`response_sent_by`),
  CONSTRAINT `contact_messages_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `contact_messages_response_sent_by_foreign` FOREIGN KEY (`response_sent_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `contact_messages_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `content_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `content_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `subject_type` varchar(100) NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `workflow` varchar(60) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `submission_version` int(10) unsigned NOT NULL DEFAULT 1,
  `submitted_by` bigint(20) unsigned NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `decision_note` text DEFAULT NULL,
  `snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`snapshot`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `content_reviews_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `content_reviews_submitted_by_foreign` (`submitted_by`),
  KEY `content_reviews_decided_by_foreign` (`decided_by`),
  KEY `content_review_school_status_idx` (`school_id`,`status`,`submitted_at`),
  KEY `content_review_subject_version_idx` (`subject_type`,`subject_id`,`workflow`,`submission_version`),
  CONSTRAINT `content_reviews_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `content_reviews_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `content_reviews_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `countries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `iso2` varchar(2) NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `phone_code` varchar(5) NOT NULL,
  `iso3` varchar(3) NOT NULL,
  `region` varchar(100) NOT NULL,
  `subregion` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `currencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `currencies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(100) NOT NULL,
  `precision` tinyint(4) NOT NULL DEFAULT 2,
  `symbol` varchar(100) NOT NULL,
  `symbol_native` varchar(100) NOT NULL,
  `symbol_first` tinyint(4) NOT NULL DEFAULT 1,
  `decimal_mark` varchar(1) NOT NULL DEFAULT '.',
  `thousands_separator` varchar(1) NOT NULL DEFAULT ',',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `custom_timetable_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `custom_timetable_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `custom_timetable_items_school_id_name_unique` (`school_id`,`name`),
  CONSTRAINT `custom_timetable_items_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `discipline_incidents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `discipline_incidents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `incident_date` date NOT NULL,
  `category` varchar(120) NOT NULL,
  `severity` varchar(30) NOT NULL DEFAULT 'medium',
  `description` text NOT NULL,
  `action_taken` text DEFAULT NULL,
  `parent_visible` tinyint(1) NOT NULL DEFAULT 1,
  `reported_by` bigint(20) unsigned DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `discipline_incidents_student_record_id_foreign` (`student_record_id`),
  KEY `discipline_incidents_reported_by_foreign` (`reported_by`),
  KEY `discipline_incidents_school_id_incident_date_index` (`school_id`,`incident_date`),
  KEY `discipline_incidents_severity_parent_visible_index` (`severity`,`parent_visible`),
  CONSTRAINT `discipline_incidents_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `discipline_incidents_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `discipline_incidents_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dojo_awards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dojo_awards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `awarded_by` bigint(20) unsigned NOT NULL,
  `dojo_category_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `school_house_id` bigint(20) unsigned DEFAULT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'award',
  `points` smallint(5) unsigned NOT NULL,
  `reason` varchar(600) NOT NULL,
  `evidence_path` varchar(1000) DEFAULT NULL,
  `awarded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'approved',
  `deduplication_key` varchar(64) NOT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `corrects_award_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dojo_awards_deduplication_key_unique` (`deduplication_key`),
  KEY `dojo_awards_awarded_by_foreign` (`awarded_by`),
  KEY `dojo_awards_dojo_category_id_foreign` (`dojo_category_id`),
  KEY `dojo_awards_academic_year_id_foreign` (`academic_year_id`),
  KEY `dojo_awards_semester_id_foreign` (`semester_id`),
  KEY `dojo_awards_school_house_id_foreign` (`school_house_id`),
  KEY `dojo_awards_reviewed_by_foreign` (`reviewed_by`),
  KEY `dojo_awards_corrects_award_id_foreign` (`corrects_award_id`),
  KEY `dojo_awards_school_id_status_awarded_at_index` (`school_id`,`status`,`awarded_at`),
  KEY `dojo_awards_student_id_academic_year_id_semester_id_index` (`student_id`,`academic_year_id`,`semester_id`),
  KEY `dojo_awards_my_class_id_awarded_at_status_index` (`my_class_id`,`awarded_at`,`status`),
  CONSTRAINT `dojo_awards_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `dojo_awards_awarded_by_foreign` FOREIGN KEY (`awarded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `dojo_awards_corrects_award_id_foreign` FOREIGN KEY (`corrects_award_id`) REFERENCES `dojo_awards` (`id`),
  CONSTRAINT `dojo_awards_dojo_category_id_foreign` FOREIGN KEY (`dojo_category_id`) REFERENCES `dojo_categories` (`id`),
  CONSTRAINT `dojo_awards_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`),
  CONSTRAINT `dojo_awards_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dojo_awards_school_house_id_foreign` FOREIGN KEY (`school_house_id`) REFERENCES `school_houses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dojo_awards_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dojo_awards_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `dojo_awards_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dojo_badges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dojo_badges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(140) NOT NULL,
  `icon` varchar(80) NOT NULL DEFAULT 'fa-medal',
  `colour` varchar(20) NOT NULL DEFAULT '#0f766e',
  `description` text DEFAULT NULL,
  `group` varchar(20) DEFAULT NULL,
  `minimum_points` int(10) unsigned DEFAULT NULL,
  `recurring` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dojo_badges_school_id_name_unique` (`school_id`,`name`),
  CONSTRAINT `dojo_badges_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dojo_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dojo_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(140) NOT NULL,
  `group` varchar(20) NOT NULL,
  `default_points` smallint(5) unsigned NOT NULL,
  `description` text DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `requires_review` tinyint(1) NOT NULL DEFAULT 0,
  `restricted_to_selected_teachers` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dojo_categories_school_id_name_unique` (`school_id`,`name`),
  KEY `dojo_categories_created_by_foreign` (`created_by`),
  KEY `dojo_categories_school_id_group_active_index` (`school_id`,`group`,`active`),
  CONSTRAINT `dojo_categories_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dojo_categories_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dojo_category_teacher`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dojo_category_teacher` (
  `dojo_category_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`dojo_category_id`,`teacher_id`),
  KEY `dojo_category_teacher_teacher_id_foreign` (`teacher_id`),
  CONSTRAINT `dojo_category_teacher_dojo_category_id_foreign` FOREIGN KEY (`dojo_category_id`) REFERENCES `dojo_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dojo_category_teacher_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dojo_point_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dojo_point_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `dojo_award_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `dojo_category_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `school_house_id` bigint(20) unsigned DEFAULT NULL,
  `points` int(11) NOT NULL,
  `group` varchar(20) NOT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `recorded_by` bigint(20) unsigned NOT NULL,
  `corrects_transaction_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dojo_point_transactions_dojo_award_id_unique` (`dojo_award_id`),
  KEY `dojo_point_transactions_school_id_foreign` (`school_id`),
  KEY `dojo_point_transactions_dojo_category_id_foreign` (`dojo_category_id`),
  KEY `dojo_point_transactions_academic_year_id_foreign` (`academic_year_id`),
  KEY `dojo_point_transactions_semester_id_foreign` (`semester_id`),
  KEY `dojo_point_transactions_recorded_by_foreign` (`recorded_by`),
  KEY `dojo_point_transactions_corrects_transaction_id_foreign` (`corrects_transaction_id`),
  KEY `dojo_point_transactions_student_id_occurred_at_index` (`student_id`,`occurred_at`),
  KEY `dojo_point_transactions_my_class_id_occurred_at_index` (`my_class_id`,`occurred_at`),
  KEY `dojo_house_ranking_idx` (`school_house_id`,`academic_year_id`,`semester_id`),
  CONSTRAINT `dojo_point_transactions_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `dojo_point_transactions_corrects_transaction_id_foreign` FOREIGN KEY (`corrects_transaction_id`) REFERENCES `dojo_point_transactions` (`id`),
  CONSTRAINT `dojo_point_transactions_dojo_award_id_foreign` FOREIGN KEY (`dojo_award_id`) REFERENCES `dojo_awards` (`id`),
  CONSTRAINT `dojo_point_transactions_dojo_category_id_foreign` FOREIGN KEY (`dojo_category_id`) REFERENCES `dojo_categories` (`id`),
  CONSTRAINT `dojo_point_transactions_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`),
  CONSTRAINT `dojo_point_transactions_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `dojo_point_transactions_school_house_id_foreign` FOREIGN KEY (`school_house_id`) REFERENCES `school_houses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dojo_point_transactions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dojo_point_transactions_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `dojo_point_transactions_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dojo_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dojo_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `week_starts_on` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `week_starts_at` time NOT NULL DEFAULT '00:00:00',
  `week_closes_on` tinyint(3) unsigned NOT NULL DEFAULT 5,
  `week_closes_at` time NOT NULL DEFAULT '17:00:00',
  `minimum_weekly_points` smallint(5) unsigned NOT NULL DEFAULT 5,
  `prevent_consecutive_wins` tinyint(1) NOT NULL DEFAULT 0,
  `show_score_publicly` tinyint(1) NOT NULL DEFAULT 1,
  `significant_notification_points` smallint(5) unsigned NOT NULL DEFAULT 10,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dojo_settings_school_id_unique` (`school_id`),
  CONSTRAINT `dojo_settings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dojo_student_badges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dojo_student_badges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `dojo_badge_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `awarded_by` bigint(20) unsigned DEFAULT NULL,
  `source` varchar(30) NOT NULL DEFAULT 'automatic',
  `reason` varchar(600) DEFAULT NULL,
  `awarded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `occurrence_key` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dojo_student_badge_occurrence_unique` (`dojo_badge_id`,`student_id`,`occurrence_key`),
  KEY `dojo_student_badges_student_id_foreign` (`student_id`),
  KEY `dojo_student_badges_academic_year_id_foreign` (`academic_year_id`),
  KEY `dojo_student_badges_awarded_by_foreign` (`awarded_by`),
  CONSTRAINT `dojo_student_badges_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `dojo_student_badges_awarded_by_foreign` FOREIGN KEY (`awarded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dojo_student_badges_dojo_badge_id_foreign` FOREIGN KEY (`dojo_badge_id`) REFERENCES `dojo_badges` (`id`),
  CONSTRAINT `dojo_student_badges_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dojo_weekly_summaries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dojo_weekly_summaries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `week_start_date` date NOT NULL,
  `week_closes_at` datetime NOT NULL,
  `academic_points` int(11) NOT NULL DEFAULT 0,
  `behaviour_points` int(11) NOT NULL DEFAULT 0,
  `total_points` int(11) NOT NULL DEFAULT 0,
  `award_count` int(10) unsigned NOT NULL DEFAULT 0,
  `rank` int(10) unsigned DEFAULT NULL,
  `calculated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dojo_weekly_student_unique` (`school_id`,`my_class_id`,`student_id`,`week_start_date`),
  KEY `dojo_weekly_summaries_student_id_foreign` (`student_id`),
  KEY `dojo_weekly_summaries_academic_year_id_foreign` (`academic_year_id`),
  KEY `dojo_weekly_summaries_semester_id_foreign` (`semester_id`),
  KEY `dojo_weekly_class_points_idx` (`my_class_id`,`week_start_date`,`total_points`),
  CONSTRAINT `dojo_weekly_summaries_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `dojo_weekly_summaries_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`),
  CONSTRAINT `dojo_weekly_summaries_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dojo_weekly_summaries_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `dojo_weekly_summaries_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `dojo_weekly_winners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dojo_weekly_winners` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `week_start_date` date NOT NULL,
  `week_closes_at` datetime NOT NULL,
  `proposed_student_id` bigint(20) unsigned DEFAULT NULL,
  `selected_student_id` bigint(20) unsigned DEFAULT NULL,
  `winning_points` int(11) NOT NULL DEFAULT 0,
  `tied_student_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tied_student_ids`)),
  `status` varchar(24) NOT NULL DEFAULT 'proposed',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `override_reason` text DEFAULT NULL,
  `student_recognition_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dojo_weekly_class_unique` (`school_id`,`my_class_id`,`week_start_date`),
  KEY `dojo_weekly_winners_my_class_id_foreign` (`my_class_id`),
  KEY `dojo_weekly_winners_academic_year_id_foreign` (`academic_year_id`),
  KEY `dojo_weekly_winners_semester_id_foreign` (`semester_id`),
  KEY `dojo_weekly_winners_proposed_student_id_foreign` (`proposed_student_id`),
  KEY `dojo_weekly_winners_selected_student_id_foreign` (`selected_student_id`),
  KEY `dojo_weekly_winners_reviewed_by_foreign` (`reviewed_by`),
  KEY `dojo_weekly_winners_student_recognition_id_foreign` (`student_recognition_id`),
  KEY `dojo_weekly_winners_school_id_status_week_start_date_index` (`school_id`,`status`,`week_start_date`),
  CONSTRAINT `dojo_weekly_winners_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `dojo_weekly_winners_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`),
  CONSTRAINT `dojo_weekly_winners_proposed_student_id_foreign` FOREIGN KEY (`proposed_student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `dojo_weekly_winners_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dojo_weekly_winners_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dojo_weekly_winners_selected_student_id_foreign` FOREIGN KEY (`selected_student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `dojo_weekly_winners_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `dojo_weekly_winners_student_recognition_id_foreign` FOREIGN KEY (`student_recognition_id`) REFERENCES `student_recognitions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `exam_papers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_papers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `title` varchar(100) NOT NULL,
  `instructions` text DEFAULT NULL,
  `typed_content` longtext DEFAULT NULL,
  `attachment_path` varchar(100) DEFAULT NULL,
  `attachment_name` varchar(100) DEFAULT NULL,
  `attachment_mime_type` varchar(100) DEFAULT NULL,
  `attachment_size` bigint(20) unsigned DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by` bigint(20) unsigned DEFAULT NULL,
  `sealed_at` timestamp NULL DEFAULT NULL,
  `sealed_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `exam_papers_exam_class_subject_unique` (`exam_id`,`my_class_id`,`subject_id`),
  KEY `exam_papers_my_class_id_foreign` (`my_class_id`),
  KEY `exam_papers_subject_id_foreign` (`subject_id`),
  KEY `exam_papers_uploaded_by_foreign` (`uploaded_by`),
  KEY `exam_papers_published_by_foreign` (`published_by`),
  KEY `exam_papers_sealed_by_foreign` (`sealed_by`),
  CONSTRAINT `exam_papers_exam_id_foreign` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `exam_papers_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `exam_papers_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `exam_papers_sealed_by_foreign` FOREIGN KEY (`sealed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `exam_papers_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `exam_papers_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `exam_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `exam_slot_id` bigint(20) unsigned NOT NULL,
  `section_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `student_marks` int(10) unsigned DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `exam_records_user_id_subject_id_section_id_exam_slot_id_unique` (`user_id`,`subject_id`,`section_id`,`exam_slot_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `exam_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_slots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(100) DEFAULT NULL,
  `total_marks` int(10) unsigned NOT NULL,
  `exam_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exam_slots_exam_id_foreign` (`exam_id`),
  CONSTRAINT `exam_slots_exam_id_foreign` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `exams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exams` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` longtext DEFAULT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `stop_date` date NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 0,
  `publish_result` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exams_semester_id_foreign` (`semester_id`),
  CONSTRAINT `exams_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(100) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_approval_notification_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_approval_notification_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fee_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned DEFAULT NULL,
  `recipient_email` varchar(100) NOT NULL,
  `deduplication_key` varchar(190) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `queued_at` timestamp NULL DEFAULT NULL,
  `error` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_approval_notification_deliveries_deduplication_key_unique` (`deduplication_key`),
  KEY `fee_approval_notification_deliveries_recipient_id_foreign` (`recipient_id`),
  KEY `fee_approval_delivery_status_index` (`fee_id`,`status`),
  CONSTRAINT `fee_approval_notification_deliveries_fee_id_foreign` FOREIGN KEY (`fee_id`) REFERENCES `fees` (`id`),
  CONSTRAINT `fee_approval_notification_deliveries_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` longtext DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_categories_school_id_foreign` (`school_id`),
  CONSTRAINT `fee_categories_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_invoice_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_invoice_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fee_invoice_id` bigint(20) unsigned NOT NULL,
  `fee_id` bigint(20) unsigned NOT NULL,
  `amount` int(11) NOT NULL,
  `waiver` int(11) NOT NULL DEFAULT 0,
  `fine` int(11) NOT NULL DEFAULT 0,
  `paid` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_invoice_records_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `fee_invoice_records_fee_id_foreign` (`fee_id`),
  CONSTRAINT `fee_invoice_records_fee_id_foreign` FOREIGN KEY (`fee_id`) REFERENCES `fees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fee_invoice_records_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `note` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_invoices_user_id_foreign` (`user_id`),
  CONSTRAINT `fee_invoices_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_payment_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_payment_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `fee_invoice_id` bigint(20) unsigned NOT NULL,
  `fee_invoice_record_id` bigint(20) unsigned NOT NULL,
  `initiated_by` bigint(20) unsigned DEFAULT NULL,
  `provider` varchar(40) NOT NULL DEFAULT 'paystack',
  `reference` varchar(120) NOT NULL,
  `access_code` varchar(120) DEFAULT NULL,
  `authorization_url` text DEFAULT NULL,
  `provider_transaction_id` bigint(20) unsigned DEFAULT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `currency` char(3) NOT NULL,
  `payer_email` varchar(100) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'created',
  `gateway_response` varchar(100) DEFAULT NULL,
  `failure_reason` text DEFAULT NULL,
  `provider_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`provider_payload`)),
  `fee_payment_transaction_id` bigint(20) unsigned DEFAULT NULL,
  `initialized_at` timestamp NULL DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_payment_attempts_reference_unique` (`reference`),
  UNIQUE KEY `fee_attempts_provider_transaction_unique` (`provider`,`provider_transaction_id`),
  UNIQUE KEY `fee_payment_attempts_fee_payment_transaction_id_unique` (`fee_payment_transaction_id`),
  KEY `fee_payment_attempts_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `fee_payment_attempts_initiated_by_foreign` (`initiated_by`),
  KEY `fee_attempts_school_status_index` (`school_id`,`status`),
  KEY `fee_attempts_record_status_index` (`fee_invoice_record_id`,`status`),
  CONSTRAINT `fee_payment_attempts_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices` (`id`),
  CONSTRAINT `fee_payment_attempts_fee_invoice_record_id_foreign` FOREIGN KEY (`fee_invoice_record_id`) REFERENCES `fee_invoice_records` (`id`),
  CONSTRAINT `fee_payment_attempts_fee_payment_transaction_id_foreign` FOREIGN KEY (`fee_payment_transaction_id`) REFERENCES `fee_payment_transactions` (`id`),
  CONSTRAINT `fee_payment_attempts_initiated_by_foreign` FOREIGN KEY (`initiated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_payment_attempts_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_payment_notification_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_payment_notification_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fee_payment_transaction_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned DEFAULT NULL,
  `recipient_email` varchar(100) NOT NULL,
  `event` varchar(40) NOT NULL,
  `deduplication_key` varchar(190) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `queued_at` timestamp NULL DEFAULT NULL,
  `error` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_payment_notification_deliveries_deduplication_key_unique` (`deduplication_key`),
  KEY `fee_payment_notification_deliveries_recipient_id_foreign` (`recipient_id`),
  KEY `fee_notification_transaction_event_index` (`fee_payment_transaction_id`,`event`),
  CONSTRAINT `fee_notification_transaction_fk` FOREIGN KEY (`fee_payment_transaction_id`) REFERENCES `fee_payment_transactions` (`id`),
  CONSTRAINT `fee_payment_notification_deliveries_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_payment_reconciliations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_payment_reconciliations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fee_payment_transaction_id` bigint(20) unsigned NOT NULL,
  `status` varchar(24) NOT NULL,
  `statement_reference` varchar(120) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `reconciled_by` bigint(20) unsigned DEFAULT NULL,
  `reconciler_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fee_payment_reconciliations_reconciled_by_foreign` (`reconciled_by`),
  KEY `fee_reconciliation_transaction_date_index` (`fee_payment_transaction_id`,`created_at`),
  CONSTRAINT `fee_payment_reconciliations_fee_payment_transaction_id_foreign` FOREIGN KEY (`fee_payment_transaction_id`) REFERENCES `fee_payment_transactions` (`id`),
  CONSTRAINT `fee_payment_reconciliations_reconciled_by_foreign` FOREIGN KEY (`reconciled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fee_payment_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_payment_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `fee_invoice_id` bigint(20) unsigned NOT NULL,
  `fee_invoice_record_id` bigint(20) unsigned NOT NULL,
  `type` varchar(24) NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `currency` char(3) NOT NULL,
  `receipt_number` varchar(80) NOT NULL,
  `payment_method` varchar(32) NOT NULL,
  `external_reference` varchar(120) DEFAULT NULL,
  `provider` varchar(40) DEFAULT NULL,
  `provider_reference` varchar(120) DEFAULT NULL,
  `cashier_id` bigint(20) unsigned DEFAULT NULL,
  `cashier_name` varchar(100) NOT NULL,
  `payer_name` varchar(100) NOT NULL,
  `reverses_transaction_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `recorded_ip` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_payment_transactions_receipt_number_unique` (`receipt_number`),
  UNIQUE KEY `fee_payments_provider_reference_unique` (`provider`,`provider_reference`),
  UNIQUE KEY `fee_payment_transactions_reverses_transaction_id_unique` (`reverses_transaction_id`),
  KEY `fee_payment_transactions_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `fee_payment_transactions_cashier_id_foreign` (`cashier_id`),
  KEY `fee_payments_school_date_index` (`school_id`,`occurred_at`),
  KEY `fee_payments_record_type_index` (`fee_invoice_record_id`,`type`),
  CONSTRAINT `fee_payment_transactions_cashier_id_foreign` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_payment_transactions_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices` (`id`),
  CONSTRAINT `fee_payment_transactions_fee_invoice_record_id_foreign` FOREIGN KEY (`fee_invoice_record_id`) REFERENCES `fee_invoice_records` (`id`),
  CONSTRAINT `fee_payment_transactions_reverses_transaction_id_foreign` FOREIGN KEY (`reverses_transaction_id`) REFERENCES `fee_payment_transactions` (`id`),
  CONSTRAINT `fee_payment_transactions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fee_category_id` bigint(20) unsigned NOT NULL,
  `name` varchar(1024) NOT NULL,
  `description` longtext DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fees_fee_category_id_foreign` (`fee_category_id`),
  CONSTRAINT `fees_fee_category_id_foreign` FOREIGN KEY (`fee_category_id`) REFERENCES `fee_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `gallery_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `color` varchar(100) NOT NULL DEFAULT 'red',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gallery_categories_school_id_slug_unique` (`school_id`,`slug`),
  KEY `gallery_categories_school_id_is_active_index` (`school_id`,`is_active`),
  CONSTRAINT `gallery_categories_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `gallery_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `gallery_category_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `caption` text DEFAULT NULL,
  `media_url` varchar(2048) NOT NULL,
  `taken_on` date DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `gallery_items_uploaded_by_foreign` (`uploaded_by`),
  KEY `gallery_items_school_id_is_active_index` (`school_id`,`is_active`),
  KEY `gallery_items_gallery_category_id_is_active_index` (`gallery_category_id`,`is_active`),
  KEY `gallery_items_school_id_is_featured_index` (`school_id`,`is_featured`),
  CONSTRAINT `gallery_items_gallery_category_id_foreign` FOREIGN KEY (`gallery_category_id`) REFERENCES `gallery_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `gallery_items_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `gallery_items_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `grade_systems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grade_systems` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `remark` varchar(100) DEFAULT NULL,
  `grade_from` varchar(100) NOT NULL,
  `grade_till` varchar(100) NOT NULL,
  `class_group_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `grade_systems_class_group_id_foreign` (`class_group_id`),
  CONSTRAINT `grade_systems_class_group_id_foreign` FOREIGN KEY (`class_group_id`) REFERENCES `class_groups` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `graduations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `graduations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `graduation_class_id` bigint(20) unsigned NOT NULL,
  `graduation_section_id` bigint(20) unsigned DEFAULT NULL,
  `graduation_date` date NOT NULL,
  `certificate_number` varchar(100) NOT NULL,
  `remarks` text DEFAULT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `graduations_certificate_number_unique` (`certificate_number`),
  KEY `graduations_academic_year_id_foreign` (`academic_year_id`),
  KEY `graduations_graduation_class_id_foreign` (`graduation_class_id`),
  KEY `graduations_graduation_section_id_foreign` (`graduation_section_id`),
  KEY `graduations_school_id_academic_year_id_index` (`school_id`,`academic_year_id`),
  KEY `graduations_student_record_id_index` (`student_record_id`),
  CONSTRAINT `graduations_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `graduations_graduation_class_id_foreign` FOREIGN KEY (`graduation_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `graduations_graduation_section_id_foreign` FOREIGN KEY (`graduation_section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `graduations_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `graduations_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `house_badges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `house_badges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `icon` varchar(80) NOT NULL DEFAULT 'fa-medal',
  `description` text DEFAULT NULL,
  `minimum_points` int(10) unsigned DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `house_badges_school_id_name_unique` (`school_id`,`name`),
  CONSTRAINT `house_badges_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `house_challenge_participations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `house_challenge_participations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `house_challenge_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `school_house_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'joined',
  `score` decimal(10,2) DEFAULT NULL,
  `position` int(10) unsigned DEFAULT NULL,
  `result_note` text DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `challenge_student_unique` (`house_challenge_id`,`student_id`),
  KEY `house_challenge_participations_student_id_foreign` (`student_id`),
  KEY `house_challenge_participations_school_house_id_foreign` (`school_house_id`),
  KEY `house_challenge_participations_verified_by_foreign` (`verified_by`),
  CONSTRAINT `house_challenge_participations_house_challenge_id_foreign` FOREIGN KEY (`house_challenge_id`) REFERENCES `house_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `house_challenge_participations_school_house_id_foreign` FOREIGN KEY (`school_house_id`) REFERENCES `school_houses` (`id`),
  CONSTRAINT `house_challenge_participations_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `house_challenge_participations_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `house_challenges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `house_challenges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `starts_at` datetime NOT NULL,
  `deadline_at` datetime NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `completion_points` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `house_challenges_school_id_foreign` (`school_id`),
  KEY `house_challenges_academic_year_id_foreign` (`academic_year_id`),
  KEY `house_challenges_semester_id_foreign` (`semester_id`),
  KEY `house_challenges_created_by_foreign` (`created_by`),
  CONSTRAINT `house_challenges_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `house_challenges_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `house_challenges_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `house_challenges_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `house_point_awards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `house_point_awards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `school_house_id` bigint(20) unsigned NOT NULL,
  `house_point_rule_id` bigint(20) unsigned DEFAULT NULL,
  `student_activity_record_id` bigint(20) unsigned DEFAULT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `kind` varchar(12) NOT NULL DEFAULT 'award',
  `points` smallint(5) unsigned NOT NULL,
  `reason` varchar(500) NOT NULL,
  `occurred_on` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `deduplication_key` varchar(64) NOT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `house_point_awards_deduplication_key_unique` (`deduplication_key`),
  KEY `house_point_awards_student_id_foreign` (`student_id`),
  KEY `house_point_awards_school_house_id_foreign` (`school_house_id`),
  KEY `house_point_awards_house_point_rule_id_foreign` (`house_point_rule_id`),
  KEY `house_point_awards_student_activity_record_id_foreign` (`student_activity_record_id`),
  KEY `house_point_awards_academic_year_id_foreign` (`academic_year_id`),
  KEY `house_point_awards_semester_id_foreign` (`semester_id`),
  KEY `house_point_awards_requested_by_foreign` (`requested_by`),
  KEY `house_point_awards_reviewed_by_foreign` (`reviewed_by`),
  KEY `house_awards_status_date_idx` (`school_id`,`status`,`occurred_on`),
  CONSTRAINT `house_point_awards_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `house_point_awards_house_point_rule_id_foreign` FOREIGN KEY (`house_point_rule_id`) REFERENCES `house_point_rules` (`id`),
  CONSTRAINT `house_point_awards_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `house_point_awards_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `house_point_awards_school_house_id_foreign` FOREIGN KEY (`school_house_id`) REFERENCES `school_houses` (`id`),
  CONSTRAINT `house_point_awards_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `house_point_awards_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `house_point_awards_student_activity_record_id_foreign` FOREIGN KEY (`student_activity_record_id`) REFERENCES `student_activity_records` (`id`),
  CONSTRAINT `house_point_awards_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `house_point_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `house_point_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `default_points` smallint(5) unsigned NOT NULL,
  `duplicate_window_days` smallint(5) unsigned NOT NULL DEFAULT 1,
  `max_awards_per_student_per_term` smallint(5) unsigned DEFAULT NULL,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `house_point_rules_school_id_name_unique` (`school_id`,`name`),
  KEY `house_point_rules_created_by_foreign` (`created_by`),
  CONSTRAINT `house_point_rules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `house_point_rules_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `house_point_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `house_point_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `house_point_award_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `school_house_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `points` int(11) NOT NULL,
  `reason` varchar(500) NOT NULL,
  `occurred_on` date NOT NULL,
  `recorded_by` bigint(20) unsigned NOT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `house_point_transactions_house_point_award_id_unique` (`house_point_award_id`),
  KEY `house_point_transactions_school_id_foreign` (`school_id`),
  KEY `house_point_transactions_academic_year_id_foreign` (`academic_year_id`),
  KEY `house_point_transactions_semester_id_foreign` (`semester_id`),
  KEY `house_point_transactions_recorded_by_foreign` (`recorded_by`),
  KEY `house_points_ranking_idx` (`school_house_id`,`academic_year_id`,`semester_id`),
  KEY `house_points_student_date_idx` (`student_id`,`occurred_on`),
  CONSTRAINT `house_point_transactions_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `house_point_transactions_house_point_award_id_foreign` FOREIGN KEY (`house_point_award_id`) REFERENCES `house_point_awards` (`id`),
  CONSTRAINT `house_point_transactions_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `house_point_transactions_school_house_id_foreign` FOREIGN KEY (`school_house_id`) REFERENCES `school_houses` (`id`),
  CONSTRAINT `house_point_transactions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `house_point_transactions_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `house_point_transactions_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `intervention_alert_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intervention_alert_updates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_intervention_alert_id` bigint(20) unsigned NOT NULL,
  `author_id` bigint(20) unsigned NOT NULL,
  `event` varchar(30) NOT NULL,
  `note` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `intervention_alert_updates_student_intervention_alert_id_foreign` (`student_intervention_alert_id`),
  KEY `intervention_alert_updates_author_id_foreign` (`author_id`),
  CONSTRAINT `intervention_alert_updates_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`),
  CONSTRAINT `intervention_alert_updates_student_intervention_alert_id_foreign` FOREIGN KEY (`student_intervention_alert_id`) REFERENCES `student_intervention_alerts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `intervention_follow_ups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intervention_follow_ups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_intervention_alert_id` bigint(20) unsigned NOT NULL,
  `owner_id` bigint(20) unsigned NOT NULL,
  `title` varchar(180) NOT NULL,
  `notes` text DEFAULT NULL,
  `due_on` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `escalated_at` timestamp NULL DEFAULT NULL,
  `escalated_by` bigint(20) unsigned DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `completed_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `intervention_follow_ups_student_intervention_alert_id_foreign` (`student_intervention_alert_id`),
  KEY `intervention_follow_ups_escalated_by_foreign` (`escalated_by`),
  KEY `intervention_follow_ups_completed_by_foreign` (`completed_by`),
  KEY `intervention_followup_owner_idx` (`owner_id`,`status`,`due_on`),
  CONSTRAINT `intervention_follow_ups_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `intervention_follow_ups_escalated_by_foreign` FOREIGN KEY (`escalated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `intervention_follow_ups_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`),
  CONSTRAINT `intervention_follow_ups_student_intervention_alert_id_foreign` FOREIGN KEY (`student_intervention_alert_id`) REFERENCES `student_intervention_alerts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `intervention_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intervention_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(160) NOT NULL,
  `indicator` varchar(40) NOT NULL,
  `operator` varchar(8) NOT NULL DEFAULT '>=',
  `threshold` decimal(10,2) NOT NULL,
  `lookback_days` smallint(5) unsigned NOT NULL DEFAULT 30,
  `minimum_expected_records` smallint(5) unsigned NOT NULL DEFAULT 1,
  `severity` varchar(20) NOT NULL DEFAULT 'medium',
  `explanation` text NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `intervention_rules_school_id_name_unique` (`school_id`,`name`),
  KEY `intervention_rules_created_by_foreign` (`created_by`),
  CONSTRAINT `intervention_rules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `intervention_rules_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(100) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `languages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `languages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` char(2) NOT NULL,
  `name` varchar(100) NOT NULL,
  `name_native` varchar(100) NOT NULL,
  `dir` char(3) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `library_borrowing_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `library_borrowing_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `maximum_active_books` smallint(5) unsigned NOT NULL DEFAULT 3,
  `default_loan_days` smallint(5) unsigned NOT NULL DEFAULT 14,
  `student_requests_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `requests_require_approval` tinyint(1) NOT NULL DEFAULT 1,
  `overdue_notifications_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `library_borrowing_settings_school_id_unique` (`school_id`),
  KEY `library_borrowing_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `library_borrowing_settings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_borrowing_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `library_loan_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `library_loan_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_resource_loan_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned DEFAULT NULL,
  `event` varchar(40) NOT NULL,
  `deduplication_key` varchar(100) NOT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `library_loan_notifications_deduplication_key_unique` (`deduplication_key`),
  KEY `library_loan_notifications_school_resource_loan_id_foreign` (`school_resource_loan_id`),
  KEY `library_notifications_recipient_index` (`recipient_id`,`read_at`,`created_at`),
  CONSTRAINT `library_loan_notifications_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `library_loan_notifications_school_resource_loan_id_foreign` FOREIGN KEY (`school_resource_loan_id`) REFERENCES `school_resource_loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `media_assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `media_assets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `usage_area` varchar(40) NOT NULL DEFAULT 'general',
  `title` varchar(100) DEFAULT NULL,
  `alt_text` varchar(100) DEFAULT NULL,
  `disk` varchar(40) NOT NULL DEFAULT 'public',
  `path` varchar(100) NOT NULL,
  `optimized_path` varchar(100) DEFAULT NULL,
  `thumbnails` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `mime_type` varchar(150) DEFAULT NULL,
  `file_size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `width` int(10) unsigned DEFAULT NULL,
  `height` int(10) unsigned DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `media_assets_uploaded_by_foreign` (`uploaded_by`),
  KEY `media_assets_school_id_usage_area_index` (`school_id`,`usage_area`),
  KEY `media_assets_school_id_created_at_index` (`school_id`,`created_at`),
  CONSTRAINT `media_assets_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `media_assets_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `memory_book_consents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `memory_book_consents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `memory_book_entry_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `guardian_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL,
  `statement` text NOT NULL,
  `responded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `memory_book_entry_guardian_consent_unique` (`memory_book_entry_id`,`guardian_id`),
  KEY `memory_book_consents_student_id_foreign` (`student_id`),
  KEY `memory_book_consents_guardian_id_foreign` (`guardian_id`),
  CONSTRAINT `memory_book_consents_guardian_id_foreign` FOREIGN KEY (`guardian_id`) REFERENCES `users` (`id`),
  CONSTRAINT `memory_book_consents_memory_book_entry_id_foreign` FOREIGN KEY (`memory_book_entry_id`) REFERENCES `memory_book_entries` (`id`),
  CONSTRAINT `memory_book_consents_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `memory_book_editions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `memory_book_editions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `edition_type` varchar(20) NOT NULL,
  `title` varchar(180) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `cover_title` varchar(180) NOT NULL,
  `cover_subtitle` varchar(255) DEFAULT NULL,
  `cover_layout` varchar(40) NOT NULL DEFAULT 'classic',
  `default_page_layout` varchar(40) NOT NULL DEFAULT 'story',
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `published_by` bigint(20) unsigned DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `archived_by` bigint(20) unsigned DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `memory_book_editions_school_id_slug_unique` (`school_id`,`slug`),
  KEY `memory_book_editions_academic_year_id_foreign` (`academic_year_id`),
  KEY `memory_book_editions_semester_id_foreign` (`semester_id`),
  KEY `memory_book_editions_created_by_foreign` (`created_by`),
  KEY `memory_book_editions_approved_by_foreign` (`approved_by`),
  KEY `memory_book_editions_published_by_foreign` (`published_by`),
  KEY `memory_book_editions_archived_by_foreign` (`archived_by`),
  KEY `memory_book_edition_status_idx` (`school_id`,`academic_year_id`,`status`),
  CONSTRAINT `memory_book_editions_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `memory_book_editions_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `memory_book_editions_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `memory_book_editions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `memory_book_editions_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `memory_book_editions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `memory_book_editions_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `memory_book_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `memory_book_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `memory_book_edition_id` bigint(20) unsigned NOT NULL,
  `source_type` varchar(30) NOT NULL,
  `source_id` bigint(20) unsigned NOT NULL,
  `source_key` varchar(160) NOT NULL,
  `student_id` bigint(20) unsigned DEFAULT NULL,
  `media_asset_id` bigint(20) unsigned DEFAULT NULL,
  `headline` varchar(180) NOT NULL,
  `body` text DEFAULT NULL,
  `caption` varchar(500) DEFAULT NULL,
  `source_date` date DEFAULT NULL,
  `source_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`source_snapshot`)),
  `editorial_status` varchar(20) NOT NULL DEFAULT 'candidate',
  `approval_status` varchar(20) NOT NULL DEFAULT 'pending',
  `consent_required` tinyint(1) NOT NULL DEFAULT 0,
  `consent_revalidated_at` timestamp NULL DEFAULT NULL,
  `consent_revalidated_by` bigint(20) unsigned DEFAULT NULL,
  `page_number` int(10) unsigned DEFAULT NULL,
  `page_layout` varchar(40) NOT NULL DEFAULT 'story',
  `position` int(10) unsigned NOT NULL DEFAULT 0,
  `selected_by` bigint(20) unsigned DEFAULT NULL,
  `selected_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `editor_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `memory_book_entry_source_unique` (`memory_book_edition_id`,`source_key`),
  KEY `memory_book_entries_student_id_foreign` (`student_id`),
  KEY `memory_book_entries_media_asset_id_foreign` (`media_asset_id`),
  KEY `memory_book_entries_consent_revalidated_by_foreign` (`consent_revalidated_by`),
  KEY `memory_book_entries_selected_by_foreign` (`selected_by`),
  KEY `memory_book_entries_approved_by_foreign` (`approved_by`),
  KEY `memory_book_entry_workflow_idx` (`memory_book_edition_id`,`editorial_status`,`approval_status`),
  CONSTRAINT `memory_book_entries_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `memory_book_entries_consent_revalidated_by_foreign` FOREIGN KEY (`consent_revalidated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `memory_book_entries_media_asset_id_foreign` FOREIGN KEY (`media_asset_id`) REFERENCES `media_assets` (`id`),
  CONSTRAINT `memory_book_entries_memory_book_edition_id_foreign` FOREIGN KEY (`memory_book_edition_id`) REFERENCES `memory_book_editions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `memory_book_entries_selected_by_foreign` FOREIGN KEY (`selected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `memory_book_entries_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(100) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(100) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(100) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `my_classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `my_classes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `class_group_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `my_classes_class_group_id_name_unique` (`class_group_id`,`name`),
  CONSTRAINT `my_classes_class_group_id_foreign` FOREIGN KEY (`class_group_id`) REFERENCES `class_groups` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notice_reads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notice_reads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `notice_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notice_reads_notice_id_user_id_unique` (`notice_id`,`user_id`),
  KEY `notice_reads_user_id_read_at_index` (`user_id`,`read_at`),
  CONSTRAINT `notice_reads_notice_id_foreign` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notice_reads_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `attachment` varchar(100) DEFAULT NULL,
  `start_date` date NOT NULL,
  `stop_date` date NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `send_email` tinyint(1) NOT NULL DEFAULT 0,
  `email_subject` varchar(100) DEFAULT NULL,
  `email_body` text DEFAULT NULL,
  `email_recipient_roles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `email_sent_at` timestamp NULL DEFAULT NULL,
  `email_recipient_count` int(10) unsigned NOT NULL DEFAULT 0,
  `school_id` bigint(20) unsigned NOT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notices_school_id_foreign` (`school_id`),
  KEY `notices_created_by_foreign` (`created_by`),
  CONSTRAINT `notices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `notices_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `notices_chk_1` CHECK (json_valid(`email_recipient_roles`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `open_learning_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `open_learning_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(36) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `scheme_topic_id` bigint(20) unsigned NOT NULL,
  `title` varchar(100) NOT NULL,
  `teaching_style` varchar(30) NOT NULL,
  `progress_percentage` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `current_section` smallint(5) unsigned NOT NULL DEFAULT 1,
  `lesson_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`lesson_state`)),
  `conversation_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`conversation_state`)),
  `assessment_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`assessment_state`)),
  `last_activity_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `open_learning_records_public_id_unique` (`public_id`),
  KEY `open_learning_records_academic_year_id_foreign` (`academic_year_id`),
  KEY `open_learning_records_semester_id_foreign` (`semester_id`),
  KEY `open_learning_records_my_class_id_foreign` (`my_class_id`),
  KEY `open_learning_records_subject_id_foreign` (`subject_id`),
  KEY `open_learning_records_scheme_topic_id_foreign` (`scheme_topic_id`),
  KEY `open_learning_records_user_id_last_activity_at_index` (`user_id`,`last_activity_at`),
  KEY `open_learning_records_school_id_scheme_topic_id_index` (`school_id`,`scheme_topic_id`),
  CONSTRAINT `open_learning_records_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `open_learning_records_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `open_learning_records_scheme_topic_id_foreign` FOREIGN KEY (`scheme_topic_id`) REFERENCES `scheme_topics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `open_learning_records_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `open_learning_records_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `open_learning_records_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `open_learning_records_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `operations_health_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `operations_health_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned DEFAULT NULL,
  `issue_fingerprint` varchar(64) NOT NULL,
  `issue_type` varchar(60) NOT NULL,
  `action` varchar(30) NOT NULL,
  `outcome` varchar(20) NOT NULL DEFAULT 'completed',
  `note` text DEFAULT NULL,
  `acted_by` bigint(20) unsigned NOT NULL,
  `acted_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `operations_health_actions_acted_by_foreign` (`acted_by`),
  KEY `operations_health_action_issue_idx` (`school_id`,`issue_fingerprint`,`acted_at`),
  CONSTRAINT `operations_health_actions_acted_by_foreign` FOREIGN KEY (`acted_by`) REFERENCES `users` (`id`),
  CONSTRAINT `operations_health_actions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `parent_digest_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `parent_digest_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `guardian_id` bigint(20) unsigned NOT NULL,
  `week_start_date` date NOT NULL,
  `week_end_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'queued',
  `attempts` smallint(5) unsigned NOT NULL DEFAULT 0,
  `child_count` smallint(5) unsigned NOT NULL DEFAULT 0,
  `payload_hash` varchar(64) DEFAULT NULL,
  `queued_at` timestamp NULL DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `failed_at` timestamp NULL DEFAULT NULL,
  `failure_code` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `parent_digest_guardian_week_unique` (`guardian_id`,`week_start_date`),
  KEY `parent_digest_school_status_week_index` (`school_id`,`status`,`week_start_date`),
  CONSTRAINT `parent_digest_deliveries_guardian_id_foreign` FOREIGN KEY (`guardian_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `parent_digest_deliveries_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `parent_digest_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `parent_digest_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `delivery_day` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `delivery_time` time NOT NULL DEFAULT '07:00:00',
  `timezone` varchar(64) NOT NULL DEFAULT 'Africa/Lagos',
  `upcoming_days` tinyint(3) unsigned NOT NULL DEFAULT 7,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `parent_digest_settings_school_id_unique` (`school_id`),
  KEY `parent_digest_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `parent_digest_settings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `parent_digest_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `parent_record_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `parent_record_user` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_record_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `parent_record_user_parent_record_id_user_id_unique` (`parent_record_id`,`user_id`),
  KEY `parent_record_user_user_id_foreign` (`user_id`),
  CONSTRAINT `parent_record_user_parent_record_id_foreign` FOREIGN KEY (`parent_record_id`) REFERENCES `parent_records` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `parent_record_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `parent_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `parent_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `relationship_type` varchar(40) NOT NULL DEFAULT 'guardian',
  `is_primary_contact` tinyint(1) NOT NULL DEFAULT 0,
  `receives_digest` tinyint(1) NOT NULL DEFAULT 0,
  `can_view_academics` tinyint(1) NOT NULL DEFAULT 1,
  `can_view_attendance` tinyint(1) NOT NULL DEFAULT 1,
  `can_view_portfolio` tinyint(1) NOT NULL DEFAULT 1,
  `can_view_growth_timeline` tinyint(1) NOT NULL DEFAULT 1,
  `can_consent_events` tinyint(1) NOT NULL DEFAULT 0,
  `can_consent_memory_book` tinyint(1) NOT NULL DEFAULT 0,
  `active_from` date DEFAULT NULL,
  `active_until` date DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `parent_student_unique` (`user_id`,`student_id`),
  KEY `parent_records_user_id_foreign` (`user_id`),
  KEY `parent_records_student_id_foreign` (`student_id`),
  KEY `parent_records_verified_by_foreign` (`verified_by`),
  CONSTRAINT `parent_records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `parent_records_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `parent_records_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `parent_teacher_appointment_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `parent_teacher_appointment_notes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_teacher_appointment_id` bigint(20) unsigned NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `author_id` bigint(20) unsigned DEFAULT NULL,
  `author_name` varchar(100) NOT NULL,
  `type` varchar(24) NOT NULL,
  `note` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `parent_teacher_appointment_notes_school_id_foreign` (`school_id`),
  KEY `parent_teacher_appointment_notes_author_id_foreign` (`author_id`),
  KEY `appointment_notes_date_index` (`parent_teacher_appointment_id`,`created_at`),
  CONSTRAINT `parent_teacher_appointment_notes_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `parent_teacher_appointment_notes_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pta_notes_appointment_foreign` FOREIGN KEY (`parent_teacher_appointment_id`) REFERENCES `parent_teacher_appointments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `parent_teacher_appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `parent_teacher_appointments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `appointment_availability_slot_id` bigint(20) unsigned NOT NULL,
  `parent_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `reason` text NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'requested',
  `requested_at` datetime NOT NULL,
  `responded_at` datetime DEFAULT NULL,
  `responded_by` bigint(20) unsigned DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `parent_teacher_appointments_parent_id_foreign` (`parent_id`),
  KEY `parent_teacher_appointments_teacher_id_foreign` (`teacher_id`),
  KEY `parent_teacher_appointments_student_id_foreign` (`student_id`),
  KEY `parent_teacher_appointments_responded_by_foreign` (`responded_by`),
  KEY `appointments_parent_status_index` (`school_id`,`parent_id`,`status`),
  KEY `appointments_teacher_status_index` (`school_id`,`teacher_id`,`status`),
  KEY `appointments_slot_status_index` (`appointment_availability_slot_id`,`status`),
  CONSTRAINT `parent_teacher_appointments_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`),
  CONSTRAINT `parent_teacher_appointments_responded_by_foreign` FOREIGN KEY (`responded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `parent_teacher_appointments_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `parent_teacher_appointments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `parent_teacher_appointments_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`),
  CONSTRAINT `pta_slot_foreign` FOREIGN KEY (`appointment_availability_slot_id`) REFERENCES `appointment_availability_slots` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `email` varchar(100) NOT NULL,
  `token` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `guard_name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(100) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_ai_progress_suggestions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_ai_progress_suggestions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `learning_objective_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending_review',
  `record_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`record_snapshot`)),
  `suggestions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`suggestions`)),
  `generated_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_ai_progress_suggestions_learning_plan_id_foreign` (`learning_plan_id`),
  KEY `pl_ai_progress_suggestions_learning_objective_id_foreign` (`learning_objective_id`),
  KEY `pl_ai_progress_suggestions_generated_by_foreign` (`generated_by`),
  KEY `pl_ai_progress_suggestions_reviewed_by_foreign` (`reviewed_by`),
  KEY `pl_ai_suggestions_school_status_index` (`school_id`,`status`,`created_at`),
  CONSTRAINT `pl_ai_progress_suggestions_generated_by_foreign` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_ai_progress_suggestions_learning_objective_id_foreign` FOREIGN KEY (`learning_objective_id`) REFERENCES `pl_learning_objectives` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_ai_progress_suggestions_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`),
  CONSTRAINT `pl_ai_progress_suggestions_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_ai_progress_suggestions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_assessment_evidence`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_assessment_evidence` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `assessment_link_id` bigint(20) unsigned NOT NULL,
  `learning_objective_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `source_attempt_key` varchar(190) NOT NULL,
  `attempt_number` int(10) unsigned NOT NULL DEFAULT 1,
  `score` decimal(10,2) DEFAULT NULL,
  `maximum_score` decimal(10,2) DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `status` varchar(30) NOT NULL,
  `feedback` text DEFAULT NULL,
  `evidence_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`evidence_snapshot`)),
  `assessed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `synced_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_assessment_evidence_attempt_unique` (`assessment_link_id`,`learning_objective_id`,`source_attempt_key`),
  KEY `pl_assessment_evidence_school_id_foreign` (`school_id`),
  KEY `pl_assessment_evidence_learning_objective_id_foreign` (`learning_objective_id`),
  KEY `pl_assessment_evidence_synced_by_foreign` (`synced_by`),
  KEY `pl_assessment_evidence_student_objective_index` (`student_record_id`,`learning_objective_id`,`assessed_at`),
  CONSTRAINT `pl_assessment_evidence_assessment_link_id_foreign` FOREIGN KEY (`assessment_link_id`) REFERENCES `pl_assessment_links` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_assessment_evidence_learning_objective_id_foreign` FOREIGN KEY (`learning_objective_id`) REFERENCES `pl_learning_objectives` (`id`),
  CONSTRAINT `pl_assessment_evidence_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_assessment_evidence_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`),
  CONSTRAINT `pl_assessment_evidence_synced_by_foreign` FOREIGN KEY (`synced_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_assessment_link_objective`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_assessment_link_objective` (
  `assessment_link_id` bigint(20) unsigned NOT NULL,
  `learning_objective_id` bigint(20) unsigned NOT NULL,
  `weight` decimal(5,2) NOT NULL DEFAULT 100.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`assessment_link_id`,`learning_objective_id`),
  KEY `pl_assessment_link_objective_learning_objective_id_foreign` (`learning_objective_id`),
  CONSTRAINT `pl_assessment_link_objective_assessment_link_id_foreign` FOREIGN KEY (`assessment_link_id`) REFERENCES `pl_assessment_links` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_assessment_link_objective_learning_objective_id_foreign` FOREIGN KEY (`learning_objective_id`) REFERENCES `pl_learning_objectives` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_assessment_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_assessment_links` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `course_id` bigint(20) unsigned NOT NULL,
  `course_module_id` bigint(20) unsigned DEFAULT NULL,
  `lesson_id` bigint(20) unsigned DEFAULT NULL,
  `source_type` varchar(30) NOT NULL,
  `assignment_id` bigint(20) unsigned DEFAULT NULL,
  `assessment_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_course_assignment_link_unique` (`course_id`,`assignment_id`),
  UNIQUE KEY `pl_course_cbt_link_unique` (`course_id`,`assessment_id`),
  KEY `pl_assessment_links_course_module_id_foreign` (`course_module_id`),
  KEY `pl_assessment_links_lesson_id_foreign` (`lesson_id`),
  KEY `pl_assessment_links_assignment_id_foreign` (`assignment_id`),
  KEY `pl_assessment_links_assessment_id_foreign` (`assessment_id`),
  KEY `pl_assessment_links_created_by_foreign` (`created_by`),
  KEY `pl_assessment_links_school_source_index` (`school_id`,`source_type`,`status`),
  CONSTRAINT `pl_assessment_links_assessment_id_foreign` FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_assessment_links_assignment_id_foreign` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_assessment_links_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `pl_courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_assessment_links_course_module_id_foreign` FOREIGN KEY (`course_module_id`) REFERENCES `pl_course_modules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_assessment_links_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_assessment_links_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `pl_lessons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_assessment_links_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_baseline_assessments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_baseline_assessments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `assessment_type` varchar(100) NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `questions_or_criteria` longtext NOT NULL,
  `student_performance` longtext NOT NULL,
  `score` decimal(8,2) DEFAULT NULL,
  `maximum_score` decimal(8,2) DEFAULT NULL,
  `teacher_observations` longtext DEFAULT NULL,
  `assessment_date` date NOT NULL,
  `assessed_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_baseline_assessments_subject_id_foreign` (`subject_id`),
  KEY `pl_baseline_assessments_assessed_by_foreign` (`assessed_by`),
  KEY `pl_baselines_plan_date_index` (`learning_plan_id`,`assessment_date`),
  CONSTRAINT `pl_baseline_assessments_assessed_by_foreign` FOREIGN KEY (`assessed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_baseline_assessments_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_baseline_assessments_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_certificate_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_certificate_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `heading` varchar(100) NOT NULL DEFAULT 'Certificate of Completion',
  `body_template` text NOT NULL,
  `signatory_name` varchar(100) DEFAULT NULL,
  `signatory_title` varchar(100) DEFAULT NULL,
  `completion_rules` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`completion_rules`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_certificate_template_school_name_unique` (`school_id`,`name`),
  KEY `pl_certificate_templates_created_by_foreign` (`created_by`),
  CONSTRAINT `pl_certificate_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `pl_certificate_templates_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_certificates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `verification_id` char(36) NOT NULL,
  `scope_key` varchar(100) NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `enrolment_id` bigint(20) unsigned NOT NULL,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `course_id` bigint(20) unsigned DEFAULT NULL,
  `certificate_template_id` bigint(20) unsigned NOT NULL,
  `certificate_number` varchar(80) NOT NULL,
  `snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`snapshot`)),
  `issued_by` bigint(20) unsigned NOT NULL,
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `revoked_by` bigint(20) unsigned DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `revocation_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_certificates_verification_id_unique` (`verification_id`),
  UNIQUE KEY `pl_certificates_scope_key_unique` (`scope_key`),
  UNIQUE KEY `pl_certificates_certificate_number_unique` (`certificate_number`),
  KEY `pl_certificates_enrolment_id_foreign` (`enrolment_id`),
  KEY `pl_certificates_learning_plan_id_foreign` (`learning_plan_id`),
  KEY `pl_certificates_course_id_foreign` (`course_id`),
  KEY `pl_certificates_certificate_template_id_foreign` (`certificate_template_id`),
  KEY `pl_certificates_issued_by_foreign` (`issued_by`),
  KEY `pl_certificates_revoked_by_foreign` (`revoked_by`),
  KEY `pl_certificate_school_issued_idx` (`school_id`,`issued_at`),
  CONSTRAINT `pl_certificates_certificate_template_id_foreign` FOREIGN KEY (`certificate_template_id`) REFERENCES `pl_certificate_templates` (`id`),
  CONSTRAINT `pl_certificates_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `pl_courses` (`id`),
  CONSTRAINT `pl_certificates_enrolment_id_foreign` FOREIGN KEY (`enrolment_id`) REFERENCES `pl_enrolments` (`id`),
  CONSTRAINT `pl_certificates_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`),
  CONSTRAINT `pl_certificates_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`),
  CONSTRAINT `pl_certificates_revoked_by_foreign` FOREIGN KEY (`revoked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_certificates_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_course_class`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_course_class` (
  `course_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`course_id`,`my_class_id`),
  KEY `pl_course_class_my_class_id_foreign` (`my_class_id`),
  CONSTRAINT `pl_course_class_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `pl_courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_course_class_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_course_enrolments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_course_enrolments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `course_id` bigint(20) unsigned NOT NULL,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_course_enrolments_course_id_learning_plan_id_unique` (`course_id`,`learning_plan_id`),
  KEY `pl_course_enrolments_learning_plan_id_foreign` (`learning_plan_id`),
  KEY `pl_course_enrolments_assigned_by_foreign` (`assigned_by`),
  KEY `pl_course_enrolments_school_id_status_index` (`school_id`,`status`),
  CONSTRAINT `pl_course_enrolments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_course_enrolments_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `pl_courses` (`id`),
  CONSTRAINT `pl_course_enrolments_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`),
  CONSTRAINT `pl_course_enrolments_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_course_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_course_modules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint(20) unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_course_modules_course_id_sort_order_unique` (`course_id`,`sort_order`),
  CONSTRAINT `pl_course_modules_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `pl_courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_courses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `programme_id` bigint(20) unsigned NOT NULL,
  `pathway_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `instructor_profile_id` bigint(20) unsigned DEFAULT NULL,
  `cover_media_asset_id` bigint(20) unsigned DEFAULT NULL,
  `code` varchar(50) NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(230) NOT NULL,
  `description` longtext NOT NULL,
  `learning_area` varchar(180) DEFAULT NULL,
  `difficulty` varchar(30) NOT NULL DEFAULT 'foundation',
  `learning_objectives` longtext NOT NULL,
  `prerequisites` longtext DEFAULT NULL,
  `estimated_duration_minutes` int(10) unsigned DEFAULT NULL,
  `pricing_type` varchar(20) NOT NULL DEFAULT 'programme',
  `price` decimal(12,2) DEFAULT NULL,
  `currency` char(3) NOT NULL DEFAULT 'NGN',
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_courses_school_id_code_unique` (`school_id`,`code`),
  UNIQUE KEY `pl_courses_school_id_slug_unique` (`school_id`,`slug`),
  KEY `pl_courses_programme_id_foreign` (`programme_id`),
  KEY `pl_courses_pathway_id_foreign` (`pathway_id`),
  KEY `pl_courses_subject_id_foreign` (`subject_id`),
  KEY `pl_courses_instructor_profile_id_foreign` (`instructor_profile_id`),
  KEY `pl_courses_cover_media_asset_id_foreign` (`cover_media_asset_id`),
  KEY `pl_courses_created_by_foreign` (`created_by`),
  KEY `pl_courses_updated_by_foreign` (`updated_by`),
  KEY `pl_courses_reviewed_by_foreign` (`reviewed_by`),
  KEY `pl_courses_school_status_programme_index` (`school_id`,`status`,`programme_id`),
  CONSTRAINT `pl_courses_cover_media_asset_id_foreign` FOREIGN KEY (`cover_media_asset_id`) REFERENCES `media_assets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_courses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_courses_instructor_profile_id_foreign` FOREIGN KEY (`instructor_profile_id`) REFERENCES `pl_tutor_profiles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_courses_pathway_id_foreign` FOREIGN KEY (`pathway_id`) REFERENCES `pl_pathways` (`id`),
  CONSTRAINT `pl_courses_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `pl_programmes` (`id`),
  CONSTRAINT `pl_courses_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_courses_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_courses_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_courses_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_enrolments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_enrolments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `learning_request_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `programme_id` bigint(20) unsigned DEFAULT NULL,
  `pathway_id` bigint(20) unsigned NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'approved',
  `approval_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`approval_snapshot`)),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `activated_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_enrolments_learning_request_id_unique` (`learning_request_id`),
  KEY `pl_enrolments_programme_id_foreign` (`programme_id`),
  KEY `pl_enrolments_pathway_id_foreign` (`pathway_id`),
  KEY `pl_enrolments_created_by_foreign` (`created_by`),
  KEY `pl_enrolments_school_id_status_programme_id_index` (`school_id`,`status`,`programme_id`),
  KEY `pl_enrolments_student_record_id_status_index` (`student_record_id`,`status`),
  CONSTRAINT `pl_enrolments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_enrolments_learning_request_id_foreign` FOREIGN KEY (`learning_request_id`) REFERENCES `pl_learning_requests` (`id`),
  CONSTRAINT `pl_enrolments_pathway_id_foreign` FOREIGN KEY (`pathway_id`) REFERENCES `pl_pathways` (`id`),
  CONSTRAINT `pl_enrolments_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `pl_programmes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_enrolments_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_enrolments_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_financial_charges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_financial_charges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `enrolment_id` bigint(20) unsigned NOT NULL,
  `learning_plan_id` bigint(20) unsigned DEFAULT NULL,
  `course_id` bigint(20) unsigned DEFAULT NULL,
  `learning_group_id` bigint(20) unsigned DEFAULT NULL,
  `fee_invoice_id` bigint(20) unsigned NOT NULL,
  `fee_invoice_record_id` bigint(20) unsigned NOT NULL,
  `charge_scope` varchar(24) NOT NULL DEFAULT 'programme',
  `billing_type` varchar(24) NOT NULL DEFAULT 'one_time',
  `installment_number` smallint(5) unsigned NOT NULL DEFAULT 1,
  `installment_count` smallint(5) unsigned NOT NULL DEFAULT 1,
  `amount_minor` bigint(20) unsigned NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'NGN',
  `due_date` date NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_financial_charges_fee_invoice_record_id_unique` (`fee_invoice_record_id`),
  UNIQUE KEY `pl_charge_installment_unique` (`enrolment_id`,`charge_scope`,`course_id`,`learning_group_id`,`installment_number`),
  KEY `pl_financial_charges_learning_plan_id_foreign` (`learning_plan_id`),
  KEY `pl_financial_charges_course_id_foreign` (`course_id`),
  KEY `pl_financial_charges_learning_group_id_foreign` (`learning_group_id`),
  KEY `pl_financial_charges_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `pl_financial_charges_created_by_foreign` (`created_by`),
  KEY `pl_charge_school_due_idx` (`school_id`,`due_date`),
  CONSTRAINT `pl_financial_charges_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `pl_courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_financial_charges_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `pl_financial_charges_enrolment_id_foreign` FOREIGN KEY (`enrolment_id`) REFERENCES `pl_enrolments` (`id`),
  CONSTRAINT `pl_financial_charges_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices` (`id`),
  CONSTRAINT `pl_financial_charges_fee_invoice_record_id_foreign` FOREIGN KEY (`fee_invoice_record_id`) REFERENCES `fee_invoice_records` (`id`),
  CONSTRAINT `pl_financial_charges_learning_group_id_foreign` FOREIGN KEY (`learning_group_id`) REFERENCES `pl_learning_groups` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_financial_charges_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_financial_charges_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_financial_support_awards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_financial_support_awards` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `enrolment_id` bigint(20) unsigned NOT NULL,
  `financial_charge_id` bigint(20) unsigned DEFAULT NULL,
  `support_type` varchar(24) NOT NULL,
  `value_type` varchar(16) NOT NULL DEFAULT 'fixed',
  `amount_minor` bigint(20) unsigned DEFAULT NULL,
  `percentage_basis_points` smallint(5) unsigned DEFAULT NULL,
  `sponsor_name` varchar(100) DEFAULT NULL,
  `reason` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `requested_by` bigint(20) unsigned NOT NULL,
  `decided_by` bigint(20) unsigned DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_financial_support_awards_enrolment_id_foreign` (`enrolment_id`),
  KEY `pl_financial_support_awards_financial_charge_id_foreign` (`financial_charge_id`),
  KEY `pl_financial_support_awards_requested_by_foreign` (`requested_by`),
  KEY `pl_financial_support_awards_decided_by_foreign` (`decided_by`),
  KEY `pl_support_school_status_idx` (`school_id`,`status`,`support_type`),
  CONSTRAINT `pl_financial_support_awards_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_financial_support_awards_enrolment_id_foreign` FOREIGN KEY (`enrolment_id`) REFERENCES `pl_enrolments` (`id`),
  CONSTRAINT `pl_financial_support_awards_financial_charge_id_foreign` FOREIGN KEY (`financial_charge_id`) REFERENCES `pl_financial_charges` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_financial_support_awards_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `pl_financial_support_awards_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_financial_support_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_financial_support_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `financial_support_award_id` bigint(20) unsigned NOT NULL,
  `from_status` varchar(20) DEFAULT NULL,
  `to_status` varchar(20) NOT NULL,
  `comment` text DEFAULT NULL,
  `snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`snapshot`)),
  `actor_id` bigint(20) unsigned NOT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_financial_support_histories_actor_id_foreign` (`actor_id`),
  KEY `pl_support_history_award_fk` (`financial_support_award_id`),
  CONSTRAINT `pl_financial_support_histories_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `pl_support_history_award_fk` FOREIGN KEY (`financial_support_award_id`) REFERENCES `pl_financial_support_awards` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_learning_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_learning_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lesson_id` bigint(20) unsigned NOT NULL,
  `activity_type` varchar(30) NOT NULL,
  `title` varchar(200) NOT NULL,
  `instructions` longtext DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `external_url` varchar(1000) DEFAULT NULL,
  `media_asset_id` bigint(20) unsigned DEFAULT NULL,
  `assignment_id` bigint(20) unsigned DEFAULT NULL,
  `download_allowed` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_learning_activities_lesson_id_sort_order_unique` (`lesson_id`,`sort_order`),
  KEY `pl_learning_activities_media_asset_id_foreign` (`media_asset_id`),
  KEY `pl_learning_activities_assignment_id_foreign` (`assignment_id`),
  CONSTRAINT `pl_learning_activities_assignment_id_foreign` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_activities_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `pl_lessons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_learning_activities_media_asset_id_foreign` FOREIGN KEY (`media_asset_id`) REFERENCES `media_assets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_learning_group_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_learning_group_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_group_id` bigint(20) unsigned NOT NULL,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `added_by` bigint(20) unsigned DEFAULT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `left_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_group_student_unique` (`learning_group_id`,`student_record_id`),
  KEY `pl_learning_group_members_student_record_id_foreign` (`student_record_id`),
  KEY `pl_learning_group_members_added_by_foreign` (`added_by`),
  KEY `pl_learning_group_members_learning_plan_id_status_index` (`learning_plan_id`,`status`),
  CONSTRAINT `pl_learning_group_members_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_group_members_learning_group_id_foreign` FOREIGN KEY (`learning_group_id`) REFERENCES `pl_learning_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_learning_group_members_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`),
  CONSTRAINT `pl_learning_group_members_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_learning_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_learning_groups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `programme_id` bigint(20) unsigned NOT NULL,
  `course_id` bigint(20) unsigned NOT NULL,
  `pathway_id` bigint(20) unsigned NOT NULL,
  `tutor_profile_id` bigint(20) unsigned NOT NULL,
  `name` varchar(180) NOT NULL,
  `maximum_capacity` smallint(5) unsigned NOT NULL DEFAULT 10,
  `delivery_method` varchar(30) NOT NULL,
  `schedule_summary` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_learning_groups_school_id_name_unique` (`school_id`,`name`),
  KEY `pl_learning_groups_programme_id_foreign` (`programme_id`),
  KEY `pl_learning_groups_course_id_foreign` (`course_id`),
  KEY `pl_learning_groups_pathway_id_foreign` (`pathway_id`),
  KEY `pl_learning_groups_created_by_foreign` (`created_by`),
  KEY `pl_learning_groups_updated_by_foreign` (`updated_by`),
  KEY `pl_learning_groups_tutor_profile_id_status_index` (`tutor_profile_id`,`status`),
  CONSTRAINT `pl_learning_groups_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `pl_courses` (`id`),
  CONSTRAINT `pl_learning_groups_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_groups_pathway_id_foreign` FOREIGN KEY (`pathway_id`) REFERENCES `pl_pathways` (`id`),
  CONSTRAINT `pl_learning_groups_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `pl_programmes` (`id`),
  CONSTRAINT `pl_learning_groups_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_learning_groups_tutor_profile_id_foreign` FOREIGN KEY (`tutor_profile_id`) REFERENCES `pl_tutor_profiles` (`id`),
  CONSTRAINT `pl_learning_groups_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_learning_objectives`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_learning_objectives` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `target_outcome` text NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'medium',
  `target_date` date DEFAULT NULL,
  `progress_status` varchar(30) NOT NULL DEFAULT 'not_started',
  `assessment_method` varchar(255) DEFAULT NULL,
  `progress_percentage` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_learning_objectives_created_by_foreign` (`created_by`),
  KEY `pl_learning_objectives_updated_by_foreign` (`updated_by`),
  KEY `pl_objectives_plan_status_index` (`learning_plan_id`,`progress_status`,`priority`),
  CONSTRAINT `pl_learning_objectives_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_objectives_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_learning_objectives_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_learning_plan_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_learning_plan_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL,
  `identified_learning_needs` longtext NOT NULL,
  `recommended_teaching_approach` longtext NOT NULL,
  `learning_resources` longtext DEFAULT NULL,
  `learning_timetable` longtext DEFAULT NULL,
  `assessment_criteria` longtext NOT NULL,
  `expected_outcomes` longtext NOT NULL,
  `revision_reason` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `effective_from` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_plan_version_unique` (`learning_plan_id`,`version`),
  KEY `pl_learning_plan_versions_created_by_foreign` (`created_by`),
  CONSTRAINT `pl_learning_plan_versions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_plan_versions_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_learning_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_learning_plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `enrolment_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `pathway_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `learning_area` varchar(180) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `current_version` int(10) unsigned NOT NULL DEFAULT 1,
  `review_frequency` varchar(60) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `target_completion_date` date DEFAULT NULL,
  `next_review_date` date DEFAULT NULL,
  `primary_tutor_profile_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `activated_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_learning_plans_enrolment_id_unique` (`enrolment_id`),
  KEY `pl_learning_plans_pathway_id_foreign` (`pathway_id`),
  KEY `pl_learning_plans_subject_id_foreign` (`subject_id`),
  KEY `pl_learning_plans_created_by_foreign` (`created_by`),
  KEY `pl_learning_plans_updated_by_foreign` (`updated_by`),
  KEY `pl_plans_status_review_index` (`school_id`,`status`,`next_review_date`),
  KEY `pl_learning_plans_student_record_id_status_index` (`student_record_id`,`status`),
  KEY `pl_plans_primary_tutor_index` (`primary_tutor_profile_id`,`status`),
  CONSTRAINT `pl_learning_plans_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_plans_enrolment_id_foreign` FOREIGN KEY (`enrolment_id`) REFERENCES `pl_enrolments` (`id`),
  CONSTRAINT `pl_learning_plans_pathway_id_foreign` FOREIGN KEY (`pathway_id`) REFERENCES `pl_pathways` (`id`),
  CONSTRAINT `pl_learning_plans_primary_tutor_profile_id_foreign` FOREIGN KEY (`primary_tutor_profile_id`) REFERENCES `pl_tutor_profiles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_plans_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_learning_plans_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`),
  CONSTRAINT `pl_learning_plans_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_plans_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_learning_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_learning_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `programme_id` bigint(20) unsigned DEFAULT NULL,
  `pathway_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `requester_type` varchar(20) NOT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'draft',
  `learning_area` varchar(180) DEFAULT NULL,
  `reason` text NOT NULL,
  `learning_needs` text DEFAULT NULL,
  `interests` text DEFAULT NULL,
  `preferred_delivery_methods` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`preferred_delivery_methods`)),
  `recommended_intervention` text DEFAULT NULL,
  `suggested_objectives` text DEFAULT NULL,
  `confidential_observations` text DEFAULT NULL,
  `additional_comments` text DEFAULT NULL,
  `school_feedback` text DEFAULT NULL,
  `proposed_plan_summary` text DEFAULT NULL,
  `assigned_coordinator_id` bigint(20) unsigned DEFAULT NULL,
  `current_reviewer_id` bigint(20) unsigned DEFAULT NULL,
  `requires_parent_consent` tinyint(1) NOT NULL DEFAULT 1,
  `requires_coordinator_approval` tinyint(1) NOT NULL DEFAULT 1,
  `requires_admin_approval` tinyint(1) NOT NULL DEFAULT 0,
  `requires_financial_clearance` tinyint(1) NOT NULL DEFAULT 0,
  `quoted_fee` decimal(12,2) unsigned DEFAULT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'NGN',
  `financial_status` varchar(30) NOT NULL DEFAULT 'not_required',
  `rejection_reason` text DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `review_started_at` timestamp NULL DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `activated_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_learning_requests_pathway_id_foreign` (`pathway_id`),
  KEY `pl_learning_requests_subject_id_foreign` (`subject_id`),
  KEY `pl_learning_requests_current_reviewer_id_foreign` (`current_reviewer_id`),
  KEY `pl_requests_status_index` (`school_id`,`status`,`created_at`),
  KEY `pl_learning_requests_student_record_id_status_index` (`student_record_id`,`status`),
  KEY `pl_learning_requests_requested_by_requester_type_index` (`requested_by`,`requester_type`),
  KEY `pl_learning_requests_programme_id_status_index` (`programme_id`,`status`),
  KEY `pl_requests_coordinator_index` (`assigned_coordinator_id`,`status`),
  CONSTRAINT `pl_learning_requests_assigned_coordinator_id_foreign` FOREIGN KEY (`assigned_coordinator_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_requests_current_reviewer_id_foreign` FOREIGN KEY (`current_reviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_requests_pathway_id_foreign` FOREIGN KEY (`pathway_id`) REFERENCES `pl_pathways` (`id`),
  CONSTRAINT `pl_learning_requests_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `pl_programmes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `pl_learning_requests_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_learning_requests_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`),
  CONSTRAINT `pl_learning_requests_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_learning_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_learning_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `course_id` bigint(20) unsigned NOT NULL,
  `lesson_id` bigint(20) unsigned DEFAULT NULL,
  `learning_plan_id` bigint(20) unsigned DEFAULT NULL,
  `learning_group_id` bigint(20) unsigned DEFAULT NULL,
  `tutor_profile_id` bigint(20) unsigned NOT NULL,
  `delivery_method` varchar(30) NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `timezone` varchar(60) NOT NULL DEFAULT 'Africa/Lagos',
  `venue` varchar(255) DEFAULT NULL,
  `meeting_url` varchar(1000) DEFAULT NULL,
  `objectives` longtext NOT NULL,
  `observations` longtext DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'scheduled',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_learning_sessions_school_id_foreign` (`school_id`),
  KEY `pl_learning_sessions_course_id_foreign` (`course_id`),
  KEY `pl_learning_sessions_lesson_id_foreign` (`lesson_id`),
  KEY `pl_learning_sessions_created_by_foreign` (`created_by`),
  KEY `pl_learning_sessions_updated_by_foreign` (`updated_by`),
  KEY `pl_sessions_tutor_schedule_index` (`tutor_profile_id`,`starts_at`,`ends_at`),
  KEY `pl_sessions_plan_schedule_index` (`learning_plan_id`,`starts_at`),
  KEY `pl_sessions_group_schedule_index` (`learning_group_id`,`starts_at`),
  CONSTRAINT `pl_learning_sessions_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `pl_courses` (`id`),
  CONSTRAINT `pl_learning_sessions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_sessions_learning_group_id_foreign` FOREIGN KEY (`learning_group_id`) REFERENCES `pl_learning_groups` (`id`),
  CONSTRAINT `pl_learning_sessions_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`),
  CONSTRAINT `pl_learning_sessions_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `pl_lessons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_learning_sessions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_learning_sessions_tutor_profile_id_foreign` FOREIGN KEY (`tutor_profile_id`) REFERENCES `pl_tutor_profiles` (`id`),
  CONSTRAINT `pl_learning_sessions_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_lesson_progress`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_lesson_progress` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `lesson_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'not_started',
  `progress_percentage` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `video_position_seconds` int(10) unsigned NOT NULL DEFAULT 0,
  `bookmark` text DEFAULT NULL,
  `last_accessed_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_lesson_progress_lesson_id_student_record_id_unique` (`lesson_id`,`student_record_id`),
  KEY `pl_lesson_progress_student_record_id_foreign` (`student_record_id`),
  KEY `pl_lesson_progress_student_index` (`school_id`,`student_record_id`,`status`),
  CONSTRAINT `pl_lesson_progress_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `pl_lessons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_lesson_progress_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_lesson_progress_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_lessons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_lessons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `course_module_id` bigint(20) unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `summary` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `learning_objectives` longtext DEFAULT NULL,
  `delivery_method` varchar(30) NOT NULL DEFAULT 'self_paced',
  `estimated_duration_minutes` int(10) unsigned DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_lessons_course_module_id_sort_order_unique` (`course_module_id`,`sort_order`),
  KEY `pl_lessons_created_by_foreign` (`created_by`),
  KEY `pl_lessons_updated_by_foreign` (`updated_by`),
  KEY `pl_lessons_reviewed_by_foreign` (`reviewed_by`),
  CONSTRAINT `pl_lessons_course_module_id_foreign` FOREIGN KEY (`course_module_id`) REFERENCES `pl_course_modules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_lessons_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_lessons_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_lessons_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_objective_progress_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_objective_progress_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_objective_id` bigint(20) unsigned NOT NULL,
  `from_status` varchar(30) NOT NULL,
  `to_status` varchar(30) NOT NULL,
  `progress_percentage` tinyint(3) unsigned NOT NULL,
  `evidence` text NOT NULL,
  `evidence_url` varchar(1000) DEFAULT NULL,
  `recorded_by` bigint(20) unsigned DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_objective_progress_entries_recorded_by_foreign` (`recorded_by`),
  KEY `pl_objective_progress_timeline_index` (`learning_objective_id`,`recorded_at`),
  CONSTRAINT `pl_objective_progress_entries_learning_objective_id_foreign` FOREIGN KEY (`learning_objective_id`) REFERENCES `pl_learning_objectives` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_objective_progress_entries_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_parent_consents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_parent_consents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_request_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `parent_id` bigint(20) unsigned NOT NULL,
  `version` smallint(5) unsigned NOT NULL,
  `decision` varchar(20) NOT NULL,
  `statement` text NOT NULL,
  `terms_version` varchar(30) NOT NULL DEFAULT '1.0',
  `decided_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(1000) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_parent_consent_version_unique` (`learning_request_id`,`parent_id`,`version`),
  KEY `pl_parent_consents_student_record_id_foreign` (`student_record_id`),
  KEY `pl_parent_consents_parent_id_foreign` (`parent_id`),
  KEY `pl_parent_consent_latest_index` (`learning_request_id`,`decision`,`decided_at`),
  CONSTRAINT `pl_parent_consents_learning_request_id_foreign` FOREIGN KEY (`learning_request_id`) REFERENCES `pl_learning_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_parent_consents_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`),
  CONSTRAINT `pl_parent_consents_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_pathways`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_pathways` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `slug` varchar(140) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(60) NOT NULL DEFAULT 'fas fa-route',
  `colour` varchar(20) NOT NULL DEFAULT 'violet',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_pathways_school_id_slug_unique` (`school_id`,`slug`),
  KEY `pl_pathways_created_by_foreign` (`created_by`),
  KEY `pl_pathways_updated_by_foreign` (`updated_by`),
  KEY `pl_pathways_school_id_is_active_sort_order_index` (`school_id`,`is_active`,`sort_order`),
  CONSTRAINT `pl_pathways_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_pathways_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_pathways_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_programme_class`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_programme_class` (
  `programme_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`programme_id`,`my_class_id`),
  KEY `pl_programme_class_my_class_id_foreign` (`my_class_id`),
  CONSTRAINT `pl_programme_class_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_programme_class_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `pl_programmes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_programme_coordinator`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_programme_coordinator` (
  `programme_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`programme_id`,`user_id`),
  KEY `pl_programme_coordinator_assigned_by_foreign` (`assigned_by`),
  KEY `pl_programme_coordinator_user_id_assigned_at_index` (`user_id`,`assigned_at`),
  CONSTRAINT `pl_programme_coordinator_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_programme_coordinator_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `pl_programmes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_programme_coordinator_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_programme_pathway`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_programme_pathway` (
  `programme_id` bigint(20) unsigned NOT NULL,
  `pathway_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`programme_id`,`pathway_id`),
  KEY `pl_programme_pathway_pathway_id_foreign` (`pathway_id`),
  CONSTRAINT `pl_programme_pathway_pathway_id_foreign` FOREIGN KEY (`pathway_id`) REFERENCES `pl_pathways` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_programme_pathway_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `pl_programmes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_programmes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_programmes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `code` varchar(40) NOT NULL,
  `name` varchar(180) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `summary` varchar(500) DEFAULT NULL,
  `description` longtext NOT NULL,
  `requirements` longtext DEFAULT NULL,
  `expected_outcomes` longtext DEFAULT NULL,
  `delivery_methods` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`delivery_methods`)),
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `pricing_type` varchar(20) NOT NULL DEFAULT 'free',
  `price` decimal(12,2) unsigned DEFAULT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'NGN',
  `capacity` int(10) unsigned DEFAULT NULL,
  `enrolment_opens_at` datetime DEFAULT NULL,
  `enrolment_closes_at` datetime DEFAULT NULL,
  `requires_parent_consent` tinyint(1) NOT NULL DEFAULT 1,
  `requires_coordinator_approval` tinyint(1) NOT NULL DEFAULT 1,
  `requires_admin_approval` tinyint(1) NOT NULL DEFAULT 0,
  `requires_financial_clearance` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_programmes_school_id_code_unique` (`school_id`,`code`),
  UNIQUE KEY `pl_programmes_school_id_slug_unique` (`school_id`,`slug`),
  KEY `pl_programmes_created_by_foreign` (`created_by`),
  KEY `pl_programmes_updated_by_foreign` (`updated_by`),
  KEY `pl_programmes_availability_index` (`school_id`,`status`,`enrolment_opens_at`,`enrolment_closes_at`),
  KEY `pl_programmes_school_id_pricing_type_index` (`school_id`,`pricing_type`),
  CONSTRAINT `pl_programmes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_programmes_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_programmes_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_progress_report_objectives`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_progress_report_objectives` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `progress_report_id` bigint(20) unsigned NOT NULL,
  `learning_objective_id` bigint(20) unsigned DEFAULT NULL,
  `objective_title` varchar(255) NOT NULL,
  `progress_status` varchar(30) NOT NULL,
  `progress_percentage` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `evidence_count` int(10) unsigned NOT NULL DEFAULT 0,
  `latest_assessment_percentage` decimal(5,2) DEFAULT NULL,
  `evidence_summary` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_progress_report_objectives_progress_report_id_foreign` (`progress_report_id`),
  KEY `pl_progress_report_objectives_learning_objective_id_foreign` (`learning_objective_id`),
  CONSTRAINT `pl_progress_report_objectives_learning_objective_id_foreign` FOREIGN KEY (`learning_objective_id`) REFERENCES `pl_learning_objectives` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_progress_report_objectives_progress_report_id_foreign` FOREIGN KEY (`progress_report_id`) REFERENCES `pl_progress_reports` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_progress_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_progress_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `version` int(10) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `period_starts_on` date NOT NULL,
  `period_ends_on` date NOT NULL,
  `progress_summary` longtext NOT NULL,
  `achievements` longtext DEFAULT NULL,
  `areas_for_attention` longtext DEFAULT NULL,
  `recommended_next_steps` longtext DEFAULT NULL,
  `teacher_comments` longtext DEFAULT NULL,
  `confidential_observations` longtext DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `published_by` bigint(20) unsigned DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_progress_reports_learning_plan_id_version_unique` (`learning_plan_id`,`version`),
  KEY `pl_progress_reports_created_by_foreign` (`created_by`),
  KEY `pl_progress_reports_published_by_foreign` (`published_by`),
  KEY `pl_progress_reports_status_period_index` (`school_id`,`status`,`period_ends_on`),
  CONSTRAINT `pl_progress_reports_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_progress_reports_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`),
  CONSTRAINT `pl_progress_reports_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_progress_reports_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_progress_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_progress_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `plan_version` int(10) unsigned NOT NULL,
  `progress_made` longtext NOT NULL,
  `objectives_achieved` longtext DEFAULT NULL,
  `areas_for_attention` longtext DEFAULT NULL,
  `recommended_changes` longtext DEFAULT NULL,
  `teacher_comments` longtext DEFAULT NULL,
  `parent_feedback` longtext DEFAULT NULL,
  `reviewed_on` date NOT NULL,
  `next_review_date` date DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_progress_reviews_reviewed_by_foreign` (`reviewed_by`),
  KEY `pl_progress_reviews_plan_date_index` (`learning_plan_id`,`reviewed_on`),
  CONSTRAINT `pl_progress_reviews_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_progress_reviews_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_request_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_request_approvals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_request_id` bigint(20) unsigned NOT NULL,
  `stage` varchar(30) NOT NULL,
  `decision` varchar(20) NOT NULL,
  `decided_by` bigint(20) unsigned NOT NULL,
  `comments` text DEFAULT NULL,
  `decided_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_request_approvals_decided_by_foreign` (`decided_by`),
  KEY `pl_request_approval_stage_index` (`learning_request_id`,`stage`,`decided_at`),
  CONSTRAINT `pl_request_approvals_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  CONSTRAINT `pl_request_approvals_learning_request_id_foreign` FOREIGN KEY (`learning_request_id`) REFERENCES `pl_learning_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_request_notification_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_request_notification_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_request_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned NOT NULL,
  `event` varchar(60) NOT NULL,
  `channel` varchar(20) NOT NULL DEFAULT 'email',
  `deduplication_key` varchar(190) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `failure_message` text DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_request_notification_deliveries_deduplication_key_unique` (`deduplication_key`),
  KEY `pl_request_delivery_event_index` (`learning_request_id`,`event`),
  KEY `pl_request_delivery_recipient_index` (`recipient_id`,`status`),
  CONSTRAINT `pl_request_notification_deliveries_learning_request_id_foreign` FOREIGN KEY (`learning_request_id`) REFERENCES `pl_learning_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_request_notification_deliveries_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_request_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_request_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_request_id` bigint(20) unsigned NOT NULL,
  `reviewer_id` bigint(20) unsigned NOT NULL,
  `recommendation` varchar(40) NOT NULL,
  `comments` text DEFAULT NULL,
  `confidential_notes` text DEFAULT NULL,
  `proposed_plan_summary` text DEFAULT NULL,
  `next_action_on` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_request_reviews_reviewer_id_foreign` (`reviewer_id`),
  KEY `pl_request_reviews_learning_request_id_created_at_index` (`learning_request_id`,`created_at`),
  CONSTRAINT `pl_request_reviews_learning_request_id_foreign` FOREIGN KEY (`learning_request_id`) REFERENCES `pl_learning_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_request_reviews_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_request_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_request_status_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_request_id` bigint(20) unsigned NOT NULL,
  `from_status` varchar(40) DEFAULT NULL,
  `to_status` varchar(40) NOT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `is_parent_visible` tinyint(1) NOT NULL DEFAULT 1,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_request_status_histories_changed_by_foreign` (`changed_by`),
  KEY `pl_request_history_timeline_index` (`learning_request_id`,`occurred_at`),
  CONSTRAINT `pl_request_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_request_status_histories_learning_request_id_foreign` FOREIGN KEY (`learning_request_id`) REFERENCES `pl_learning_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_session_attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_session_attendance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_session_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL,
  `notes` text DEFAULT NULL,
  `recorded_by` bigint(20) unsigned DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_session_student_attendance_unique` (`learning_session_id`,`student_record_id`),
  KEY `pl_session_attendance_student_record_id_foreign` (`student_record_id`),
  KEY `pl_session_attendance_recorded_by_foreign` (`recorded_by`),
  CONSTRAINT `pl_session_attendance_learning_session_id_foreign` FOREIGN KEY (`learning_session_id`) REFERENCES `pl_learning_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_session_attendance_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_session_attendance_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_session_notification_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_session_notification_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `learning_session_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned NOT NULL,
  `event` varchar(40) NOT NULL,
  `deduplication_key` varchar(190) NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_session_notification_deliveries_deduplication_key_unique` (`deduplication_key`),
  KEY `pl_session_delivery_event_index` (`learning_session_id`,`event`),
  KEY `pl_session_delivery_recipient_index` (`recipient_id`,`sent_at`),
  CONSTRAINT `pl_session_notification_deliveries_learning_session_id_foreign` FOREIGN KEY (`learning_session_id`) REFERENCES `pl_learning_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_session_notification_deliveries_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_tutor_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_tutor_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `learning_plan_id` bigint(20) unsigned NOT NULL,
  `tutor_profile_id` bigint(20) unsigned NOT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'primary',
  `assignment_type` varchar(30) NOT NULL DEFAULT 'one_to_one',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `weekly_hours` decimal(5,2) DEFAULT NULL,
  `availability_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`availability_snapshot`)),
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `ended_by` bigint(20) unsigned DEFAULT NULL,
  `end_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pl_tutor_assignments_school_id_foreign` (`school_id`),
  KEY `pl_tutor_assignments_assigned_by_foreign` (`assigned_by`),
  KEY `pl_tutor_assignments_ended_by_foreign` (`ended_by`),
  KEY `pl_tutor_assignments_plan_index` (`learning_plan_id`,`status`,`role`),
  KEY `pl_tutor_assignments_tutor_index` (`tutor_profile_id`,`status`,`starts_on`),
  CONSTRAINT `pl_tutor_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_tutor_assignments_ended_by_foreign` FOREIGN KEY (`ended_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_tutor_assignments_learning_plan_id_foreign` FOREIGN KEY (`learning_plan_id`) REFERENCES `pl_learning_plans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_tutor_assignments_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_tutor_assignments_tutor_profile_id_foreign` FOREIGN KEY (`tutor_profile_id`) REFERENCES `pl_tutor_profiles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_tutor_pathway`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_tutor_pathway` (
  `tutor_profile_id` bigint(20) unsigned NOT NULL,
  `pathway_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`tutor_profile_id`,`pathway_id`),
  KEY `pl_tutor_pathway_pathway_id_foreign` (`pathway_id`),
  CONSTRAINT `pl_tutor_pathway_pathway_id_foreign` FOREIGN KEY (`pathway_id`) REFERENCES `pl_pathways` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_tutor_pathway_tutor_profile_id_foreign` FOREIGN KEY (`tutor_profile_id`) REFERENCES `pl_tutor_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_tutor_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_tutor_profiles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `tutor_type` varchar(20) NOT NULL DEFAULT 'internal',
  `qualifications` text DEFAULT NULL,
  `teaching_experience_years` smallint(5) unsigned NOT NULL DEFAULT 0,
  `specialisations` text DEFAULT NULL,
  `availability` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`availability`)),
  `student_capacity` smallint(5) unsigned NOT NULL DEFAULT 10,
  `verification_status` varchar(20) NOT NULL DEFAULT 'pending',
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verification_notes` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pl_tutor_profiles_user_id_unique` (`user_id`),
  KEY `pl_tutor_profiles_verified_by_foreign` (`verified_by`),
  KEY `pl_tutor_profiles_created_by_foreign` (`created_by`),
  KEY `pl_tutor_profiles_updated_by_foreign` (`updated_by`),
  KEY `pl_tutors_school_type_status_index` (`school_id`,`tutor_type`,`verification_status`),
  CONSTRAINT `pl_tutor_profiles_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_tutor_profiles_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_tutor_profiles_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pl_tutor_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_tutor_profiles_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_tutor_programme`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_tutor_programme` (
  `tutor_profile_id` bigint(20) unsigned NOT NULL,
  `programme_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`tutor_profile_id`,`programme_id`),
  KEY `pl_tutor_programme_programme_id_foreign` (`programme_id`),
  CONSTRAINT `pl_tutor_programme_programme_id_foreign` FOREIGN KEY (`programme_id`) REFERENCES `pl_programmes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_tutor_programme_tutor_profile_id_foreign` FOREIGN KEY (`tutor_profile_id`) REFERENCES `pl_tutor_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `pl_tutor_subject`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pl_tutor_subject` (
  `tutor_profile_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`tutor_profile_id`,`subject_id`),
  KEY `pl_tutor_subject_subject_id_foreign` (`subject_id`),
  CONSTRAINT `pl_tutor_subject_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pl_tutor_subject_tutor_profile_id_foreign` FOREIGN KEY (`tutor_profile_id`) REFERENCES `pl_tutor_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `promotions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `promotions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `old_class_id` bigint(20) unsigned NOT NULL,
  `new_class_id` bigint(20) unsigned NOT NULL,
  `old_section_id` bigint(20) unsigned DEFAULT NULL,
  `new_section_id` bigint(20) unsigned DEFAULT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `from_academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `movement_type` varchar(20) NOT NULL DEFAULT 'promotion',
  `students` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `student_snapshots` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`student_snapshots`)),
  `school_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `promotions_old_class_id_foreign` (`old_class_id`),
  KEY `promotions_new_class_id_foreign` (`new_class_id`),
  KEY `promotions_old_section_id_foreign` (`old_section_id`),
  KEY `promotions_new_section_id_foreign` (`new_section_id`),
  KEY `promotions_academic_year_id_foreign` (`academic_year_id`),
  KEY `promotions_school_id_foreign` (`school_id`),
  KEY `promotions_from_academic_year_id_foreign` (`from_academic_year_id`),
  CONSTRAINT `promotions_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `promotions_from_academic_year_id_foreign` FOREIGN KEY (`from_academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `promotions_new_class_id_foreign` FOREIGN KEY (`new_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `promotions_new_section_id_foreign` FOREIGN KEY (`new_section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `promotions_old_class_id_foreign` FOREIGN KEY (`old_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `promotions_old_section_id_foreign` FOREIGN KEY (`old_section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `promotions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `questions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_id` bigint(20) unsigned NOT NULL,
  `question_text` longtext NOT NULL,
  `question_type` varchar(100) NOT NULL DEFAULT 'multiple_choice',
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `correct_answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `points` decimal(8,2) NOT NULL DEFAULT 1.00,
  `explanation` longtext DEFAULT NULL,
  `question_media_disk` varchar(100) DEFAULT NULL,
  `question_media_path` varchar(100) DEFAULT NULL,
  `question_media_original_name` varchar(100) DEFAULT NULL,
  `question_media_mime_type` varchar(100) DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `time_limit` int(10) unsigned DEFAULT NULL,
  `order` int(10) unsigned NOT NULL DEFAULT 1,
  `difficulty_level` varchar(100) DEFAULT NULL,
  `tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questions_assessment_order_idx` (`assessment_id`,`order`),
  CONSTRAINT `questions_assessment_id_foreign` FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `result_publications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `result_publications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `period_key` varchar(40) NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `result_publications_period_unique` (`school_id`,`academic_year_id`,`period_key`),
  KEY `result_publications_academic_year_id_foreign` (`academic_year_id`),
  KEY `result_publications_semester_id_foreign` (`semester_id`),
  KEY `result_publications_published_by_foreign` (`published_by`),
  KEY `result_publications_school_id_published_at_index` (`school_id`,`published_at`),
  CONSTRAINT `result_publications_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `result_publications_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `result_publications_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `result_publications_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `results` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `ca1_score` decimal(5,2) DEFAULT 0.00,
  `ca2_score` decimal(5,2) DEFAULT 0.00,
  `ca3_score` decimal(5,2) DEFAULT 0.00,
  `ca4_score` decimal(5,2) DEFAULT 0.00,
  `subject_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `exam_score` decimal(5,2) DEFAULT 0.00,
  `total_score` decimal(5,2) NOT NULL DEFAULT 0.00,
  `grade` varchar(2) DEFAULT NULL,
  `class_position` int(11) DEFAULT NULL,
  `teacher_comment` varchar(100) DEFAULT NULL,
  `approved` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_result_entry` (`student_record_id`,`subject_id`,`academic_year_id`,`semester_id`),
  KEY `results_subject_id_foreign` (`subject_id`),
  KEY `results_academic_year_id_foreign` (`academic_year_id`),
  KEY `results_semester_id_foreign` (`semester_id`),
  CONSTRAINT `results_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `results_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `results_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `results_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `guard_name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `scheme_topics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scheme_topics` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `scheme_of_work_id` bigint(20) unsigned NOT NULL,
  `week_number` smallint(5) unsigned NOT NULL,
  `scheduled_for` date DEFAULT NULL,
  `topic` varchar(100) NOT NULL,
  `aim` text NOT NULL,
  `objectives` text NOT NULL,
  `content_outline` text DEFAULT NULL,
  `teacher_activities` text DEFAULT NULL,
  `learner_activities` text DEFAULT NULL,
  `resources` text DEFAULT NULL,
  `assessment` text DEFAULT NULL,
  `homework` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'planned',
  `completion_notes` text DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `completed_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scheme_topics_scheme_of_work_id_week_number_unique` (`scheme_of_work_id`,`week_number`),
  KEY `scheme_topics_completed_by_foreign` (`completed_by`),
  KEY `scheme_topics_status_scheduled_for_index` (`status`,`scheduled_for`),
  CONSTRAINT `scheme_topics_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `scheme_topics_scheme_of_work_id_foreign` FOREIGN KEY (`scheme_of_work_id`) REFERENCES `schemes_of_work` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `schemes_of_work`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schemes_of_work` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `type` varchar(20) NOT NULL,
  `scope_key` varchar(40) NOT NULL,
  `title` varchar(100) NOT NULL,
  `aim` text NOT NULL,
  `objectives` text NOT NULL,
  `teaching_approach` text DEFAULT NULL,
  `assessment_strategy` text DEFAULT NULL,
  `resources` text DEFAULT NULL,
  `learner_support` text DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scheme_assignment_period_unique` (`academic_year_id`,`semester_id`,`my_class_id`,`scope_key`,`teacher_id`),
  KEY `schemes_of_work_semester_id_foreign` (`semester_id`),
  KEY `schemes_of_work_my_class_id_foreign` (`my_class_id`),
  KEY `schemes_of_work_subject_id_foreign` (`subject_id`),
  KEY `schemes_of_work_teacher_id_foreign` (`teacher_id`),
  KEY `schemes_of_work_updated_by_foreign` (`updated_by`),
  KEY `scheme_visibility_index` (`school_id`,`academic_year_id`,`semester_id`,`published_at`),
  CONSTRAINT `schemes_of_work_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `schemes_of_work_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `schemes_of_work_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `schemes_of_work_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `schemes_of_work_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `schemes_of_work_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `schemes_of_work_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_event_classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_event_classes` (
  `school_event_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`school_event_id`,`my_class_id`),
  KEY `school_event_classes_my_class_id_foreign` (`my_class_id`),
  CONSTRAINT `school_event_classes_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`),
  CONSTRAINT `school_event_classes_school_event_id_foreign` FOREIGN KEY (`school_event_id`) REFERENCES `school_events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_event_response_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_event_response_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `school_event_response_id` bigint(20) unsigned NOT NULL,
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`snapshot`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `school_event_response_histories_school_event_response_id_foreign` (`school_event_response_id`),
  KEY `school_event_response_histories_actor_id_foreign` (`actor_id`),
  KEY `event_history_school_created_idx` (`school_id`,`created_at`),
  CONSTRAINT `school_event_response_histories_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_event_response_histories_school_event_response_id_foreign` FOREIGN KEY (`school_event_response_id`) REFERENCES `school_event_responses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_event_response_histories_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_event_responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_event_responses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_event_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `guardian_id` bigint(20) unsigned DEFAULT NULL,
  `participation_status` varchar(20) NOT NULL DEFAULT 'pending',
  `consent_status` varchar(20) NOT NULL DEFAULT 'not_required',
  `consented_by` bigint(20) unsigned DEFAULT NULL,
  `consented_at` timestamp NULL DEFAULT NULL,
  `emergency_contact_name` varchar(180) DEFAULT NULL,
  `emergency_contact_phone` varchar(50) DEFAULT NULL,
  `emergency_contact_relationship` varchar(80) DEFAULT NULL,
  `guardian_note` text DEFAULT NULL,
  `responded_at` timestamp NULL DEFAULT NULL,
  `attendance_status` varchar(20) DEFAULT NULL,
  `attendance_confirmed_by` bigint(20) unsigned DEFAULT NULL,
  `attendance_confirmed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_student_response_unique` (`school_event_id`,`student_record_id`),
  KEY `school_event_responses_student_record_id_foreign` (`student_record_id`),
  KEY `school_event_responses_guardian_id_foreign` (`guardian_id`),
  KEY `school_event_responses_consented_by_foreign` (`consented_by`),
  KEY `school_event_responses_attendance_confirmed_by_foreign` (`attendance_confirmed_by`),
  CONSTRAINT `school_event_responses_attendance_confirmed_by_foreign` FOREIGN KEY (`attendance_confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_event_responses_consented_by_foreign` FOREIGN KEY (`consented_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_event_responses_guardian_id_foreign` FOREIGN KEY (`guardian_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_event_responses_school_event_id_foreign` FOREIGN KEY (`school_event_id`) REFERENCES `school_events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_event_responses_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(40) NOT NULL DEFAULT 'school_event',
  `starts_at` datetime NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  `all_day` tinyint(1) NOT NULL DEFAULT 0,
  `location` varchar(180) DEFAULT NULL,
  `audiences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`audiences`)),
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `capacity` int(10) unsigned DEFAULT NULL,
  `requires_rsvp` tinyint(1) NOT NULL DEFAULT 1,
  `requires_consent` tinyint(1) NOT NULL DEFAULT 0,
  `requires_emergency_contact` tinyint(1) NOT NULL DEFAULT 0,
  `response_deadline` datetime DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `published_by` bigint(20) unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancelled_by` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `school_events_published_by_foreign` (`published_by`),
  KEY `school_events_cancelled_by_foreign` (`cancelled_by`),
  KEY `school_events_created_by_foreign` (`created_by`),
  KEY `events_school_status_start_idx` (`school_id`,`status`,`starts_at`),
  CONSTRAINT `school_events_cancelled_by_foreign` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `school_events_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_events_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_house_memberships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_house_memberships` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_house_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `joined_on` date NOT NULL,
  `left_on` date DEFAULT NULL,
  `assigned_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `house_membership_student_year_unique` (`student_id`,`academic_year_id`),
  KEY `school_house_memberships_school_house_id_foreign` (`school_house_id`),
  KEY `school_house_memberships_academic_year_id_foreign` (`academic_year_id`),
  KEY `school_house_memberships_assigned_by_foreign` (`assigned_by`),
  CONSTRAINT `school_house_memberships_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `school_house_memberships_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`),
  CONSTRAINT `school_house_memberships_school_house_id_foreign` FOREIGN KEY (`school_house_id`) REFERENCES `school_houses` (`id`),
  CONSTRAINT `school_house_memberships_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_houses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_houses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `colour` varchar(20) NOT NULL DEFAULT '#2563eb',
  `motto` varchar(180) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `school_houses_school_id_name_unique` (`school_id`,`name`),
  KEY `school_houses_created_by_foreign` (`created_by`),
  CONSTRAINT `school_houses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `school_houses_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_resource_loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_resource_loans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `school_resource_id` bigint(20) unsigned NOT NULL,
  `borrower_id` bigint(20) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `status` varchar(24) NOT NULL DEFAULT 'borrowed',
  `requested_at` datetime DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejected_by` bigint(20) unsigned DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `issued_at` datetime DEFAULT NULL,
  `due_at` datetime DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `condition_on_return` varchar(30) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `issued_by` bigint(20) unsigned DEFAULT NULL,
  `received_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `school_resource_loans_issued_by_foreign` (`issued_by`),
  KEY `school_resource_loans_received_by_foreign` (`received_by`),
  KEY `school_resource_loans_school_id_returned_at_due_at_index` (`school_id`,`returned_at`,`due_at`),
  KEY `school_resource_loans_school_resource_id_returned_at_index` (`school_resource_id`,`returned_at`),
  KEY `school_resource_loans_borrower_id_returned_at_index` (`borrower_id`,`returned_at`),
  KEY `school_resource_loans_approved_by_foreign` (`approved_by`),
  KEY `school_resource_loans_rejected_by_foreign` (`rejected_by`),
  KEY `resource_loans_status_due_index` (`status`,`due_at`),
  CONSTRAINT `school_resource_loans_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_resource_loans_borrower_id_foreign` FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`),
  CONSTRAINT `school_resource_loans_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_resource_loans_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_resource_loans_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_resource_loans_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_resource_loans_school_resource_id_foreign` FOREIGN KEY (`school_resource_id`) REFERENCES `school_resources` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `school_resources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_resources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `type` varchar(30) NOT NULL,
  `name` varchar(180) NOT NULL,
  `code` varchar(80) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `author_or_brand` varchar(180) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `cover_image_path` varchar(2048) DEFAULT NULL,
  `location` varchar(180) DEFAULT NULL,
  `condition` varchar(30) NOT NULL DEFAULT 'good',
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `available_quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `unit_cost` decimal(12,2) unsigned DEFAULT NULL,
  `acquired_on` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `archived_by` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `school_resources_school_id_code_unique` (`school_id`,`code`),
  KEY `school_resources_created_by_foreign` (`created_by`),
  KEY `school_resources_school_id_type_category_index` (`school_id`,`type`,`category`),
  KEY `school_resources_archived_by_foreign` (`archived_by`),
  KEY `resources_school_type_archive_index` (`school_id`,`type`,`archived_at`),
  CONSTRAINT `school_resources_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_resources_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `school_resources_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `schools`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schools` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `initials` varchar(100) DEFAULT NULL,
  `address` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(100) DEFAULT NULL,
  `code` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `logo_path` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `schools_academic_year_id_foreign` (`academic_year_id`),
  KEY `schools_semester_id_foreign` (`semester_id`),
  CONSTRAINT `schools_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL ON UPDATE SET NULL,
  CONSTRAINT `schools_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `section_subject`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `section_subject` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `section_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `section_subject_section_id_foreign` (`section_id`),
  KEY `section_subject_subject_id_foreign` (`subject_id`),
  CONSTRAINT `section_subject_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `section_subject_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `my_class_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sections_name_my_class_id_unique` (`name`,`my_class_id`),
  KEY `sections_my_class_id_foreign` (`my_class_id`),
  CONSTRAINT `sections_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `semesters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `semesters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `check_result` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `semesters_academic_year_id_foreign` (`academic_year_id`),
  KEY `semesters_school_id_foreign` (`school_id`),
  CONSTRAINT `semesters_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `semesters_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(100) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` text NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `site_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `scope_key` varchar(100) NOT NULL,
  `school_id` bigint(20) unsigned DEFAULT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `draft_settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `draft_updated_at` timestamp NULL DEFAULT NULL,
  `approval_requested_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `rejection_note` text DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `draft_updated_by` bigint(20) unsigned DEFAULT NULL,
  `workflow_status` varchar(40) NOT NULL DEFAULT 'draft',
  `published_by` bigint(20) unsigned DEFAULT NULL,
  `approval_requested_by` bigint(20) unsigned DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `rejected_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_settings_scope_key_unique` (`scope_key`),
  KEY `site_settings_school_id_index` (`school_id`),
  KEY `site_settings_draft_updated_by_foreign` (`draft_updated_by`),
  KEY `site_settings_published_by_foreign` (`published_by`),
  KEY `site_settings_workflow_status_index` (`workflow_status`),
  KEY `site_settings_approval_requested_by_foreign` (`approval_requested_by`),
  KEY `site_settings_approved_by_foreign` (`approved_by`),
  KEY `site_settings_rejected_by_foreign` (`rejected_by`),
  CONSTRAINT `site_settings_approval_requested_by_foreign` FOREIGN KEY (`approval_requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `site_settings_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `site_settings_draft_updated_by_foreign` FOREIGN KEY (`draft_updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `site_settings_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `site_settings_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `site_settings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `staff_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(40) NOT NULL DEFAULT 'other',
  `description` text DEFAULT NULL,
  `display_order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_departments_school_id_name_unique` (`school_id`,`name`),
  KEY `staff_departments_school_id_is_active_display_order_index` (`school_id`,`is_active`,`display_order`),
  CONSTRAINT `staff_departments_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `staff_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_profiles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `staff_department_id` bigint(20) unsigned DEFAULT NULL,
  `job_title` varchar(100) NOT NULL,
  `bio` text DEFAULT NULL,
  `qualifications` text DEFAULT NULL,
  `responsibilities` text DEFAULT NULL,
  `joined_on` date DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `display_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_profiles_user_id_unique` (`user_id`),
  KEY `staff_profiles_staff_department_id_foreign` (`staff_department_id`),
  KEY `staff_profiles_school_id_is_public_display_order_index` (`school_id`,`is_public`,`display_order`),
  CONSTRAINT `staff_profiles_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_profiles_staff_department_id_foreign` FOREIGN KEY (`staff_department_id`) REFERENCES `staff_departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `states`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `states` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `country_code` varchar(3) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `statuses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `statuses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `reason` text DEFAULT NULL,
  `model_type` varchar(100) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `statuses_model_type_model_id_index` (`model_type`,`model_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_activity_record_media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_activity_record_media` (
  `student_activity_record_id` bigint(20) unsigned NOT NULL,
  `media_asset_id` bigint(20) unsigned NOT NULL,
  `added_by` bigint(20) unsigned NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`student_activity_record_id`,`media_asset_id`),
  KEY `student_activity_record_media_added_by_foreign` (`added_by`),
  KEY `activity_media_asset_fk` (`media_asset_id`),
  CONSTRAINT `activity_media_asset_fk` FOREIGN KEY (`media_asset_id`) REFERENCES `media_assets` (`id`),
  CONSTRAINT `activity_media_record_fk` FOREIGN KEY (`student_activity_record_id`) REFERENCES `student_activity_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_activity_record_media_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_activity_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_activity_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `classification` varchar(24) NOT NULL,
  `category` varchar(60) NOT NULL,
  `title` varchar(180) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `occurred_on` date NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `club_id` bigint(20) unsigned DEFAULT NULL,
  `sport` varchar(120) DEFAULT NULL,
  `school_event_id` bigint(20) unsigned DEFAULT NULL,
  `student_recognition_id` bigint(20) unsigned DEFAULT NULL,
  `approval_status` varchar(20) NOT NULL DEFAULT 'pending',
  `review_note` text DEFAULT NULL,
  `submitted_by` bigint(20) unsigned NOT NULL,
  `observed_by` bigint(20) unsigned DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `eligible_timeline` tinyint(1) NOT NULL DEFAULT 1,
  `eligible_portfolio` tinyint(1) NOT NULL DEFAULT 0,
  `eligible_celebration` tinyint(1) NOT NULL DEFAULT 0,
  `eligible_digest` tinyint(1) NOT NULL DEFAULT 0,
  `eligible_display` tinyint(1) NOT NULL DEFAULT 0,
  `eligible_memory_book` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_activity_records_student_recognition_id_unique` (`student_recognition_id`),
  KEY `student_activity_records_student_id_foreign` (`student_id`),
  KEY `student_activity_records_semester_id_foreign` (`semester_id`),
  KEY `student_activity_records_subject_id_foreign` (`subject_id`),
  KEY `student_activity_records_submitted_by_foreign` (`submitted_by`),
  KEY `student_activity_records_observed_by_foreign` (`observed_by`),
  KEY `student_activity_records_approved_by_foreign` (`approved_by`),
  KEY `activity_school_student_date_idx` (`school_id`,`student_id`,`occurred_on`),
  KEY `activity_school_status_category_idx` (`school_id`,`approval_status`,`category`),
  KEY `activity_academic_period_idx` (`academic_year_id`,`semester_id`),
  CONSTRAINT `student_activity_records_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `student_activity_records_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_activity_records_observed_by_foreign` FOREIGN KEY (`observed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_activity_records_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_activity_records_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `student_activity_records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `student_activity_records_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_activity_records_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_answers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `assessment_id` bigint(20) unsigned NOT NULL,
  `question_id` bigint(20) unsigned NOT NULL,
  `attempt_number` int(10) unsigned NOT NULL DEFAULT 1,
  `answer` text DEFAULT NULL,
  `points_earned` decimal(8,2) NOT NULL DEFAULT 0.00,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `time_spent_seconds` int(10) unsigned NOT NULL DEFAULT 0,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `question_order` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `exam_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_answers_attempt_question_unique` (`user_id`,`assessment_id`,`question_id`,`attempt_number`),
  KEY `student_answers_question_id_foreign` (`question_id`),
  KEY `student_answers_assessment_attempt_idx` (`assessment_id`,`attempt_number`),
  CONSTRAINT `student_answers_assessment_id_foreign` FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_answers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_house_badges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_house_badges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `house_badge_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `awarded_by` bigint(20) unsigned NOT NULL,
  `reason` varchar(500) NOT NULL,
  `awarded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_badge_year_unique` (`house_badge_id`,`student_id`,`academic_year_id`),
  KEY `student_house_badges_student_id_foreign` (`student_id`),
  KEY `student_house_badges_academic_year_id_foreign` (`academic_year_id`),
  KEY `student_house_badges_awarded_by_foreign` (`awarded_by`),
  CONSTRAINT `student_house_badges_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `student_house_badges_awarded_by_foreign` FOREIGN KEY (`awarded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `student_house_badges_house_badge_id_foreign` FOREIGN KEY (`house_badge_id`) REFERENCES `house_badges` (`id`),
  CONSTRAINT `student_house_badges_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_intervention_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_intervention_alerts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `intervention_rule_id` bigint(20) unsigned NOT NULL,
  `severity` varchar(20) NOT NULL,
  `observed_value` decimal(10,2) NOT NULL,
  `data_complete` tinyint(1) NOT NULL DEFAULT 0,
  `evidence` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`evidence`)),
  `missing_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`missing_data`)),
  `status` varchar(20) NOT NULL DEFAULT 'new',
  `fingerprint` varchar(64) NOT NULL,
  `detected_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `dismissal_reason` text DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_intervention_alerts_fingerprint_unique` (`fingerprint`),
  KEY `student_intervention_alerts_intervention_rule_id_foreign` (`intervention_rule_id`),
  KEY `student_intervention_alerts_reviewed_by_foreign` (`reviewed_by`),
  KEY `intervention_alert_status_idx` (`school_id`,`status`,`severity`),
  KEY `intervention_alert_student_idx` (`student_id`,`detected_at`),
  CONSTRAINT `student_intervention_alerts_intervention_rule_id_foreign` FOREIGN KEY (`intervention_rule_id`) REFERENCES `intervention_rules` (`id`),
  CONSTRAINT `student_intervention_alerts_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_intervention_alerts_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_intervention_alerts_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_lifecycle_history_repairs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_lifecycle_history_repairs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `promotion_id` bigint(20) unsigned NOT NULL,
  `lifecycle_class_id` bigint(20) unsigned NOT NULL,
  `restored_class_id` bigint(20) unsigned NOT NULL,
  `lifecycle_section_id` bigint(20) unsigned DEFAULT NULL,
  `restored_section_id` bigint(20) unsigned DEFAULT NULL,
  `base_class_id_before` bigint(20) unsigned DEFAULT NULL,
  `base_section_id_before` bigint(20) unsigned DEFAULT NULL,
  `status_created` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_lifecycle_repair_student_year_unique` (`student_record_id`,`academic_year_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_period_statuses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_period_statuses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(32) NOT NULL,
  `reason` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_period_status_student_year_unique` (`student_record_id`,`academic_year_id`),
  KEY `student_period_statuses_academic_year_id_foreign` (`academic_year_id`),
  KEY `student_period_statuses_semester_id_foreign` (`semester_id`),
  KEY `student_period_statuses_recorded_by_foreign` (`recorded_by`),
  KEY `student_period_status_lookup_index` (`school_id`,`academic_year_id`,`semester_id`,`status`),
  CONSTRAINT `student_period_statuses_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_period_statuses_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_period_statuses_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_period_statuses_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_period_statuses_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_portfolio_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_portfolio_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `student_activity_record_id` bigint(20) unsigned DEFAULT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `pl_learning_plan_id` bigint(20) unsigned DEFAULT NULL,
  `pl_course_id` bigint(20) unsigned DEFAULT NULL,
  `pl_certificate_id` bigint(20) unsigned DEFAULT NULL,
  `category` varchar(60) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `submission_source` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `visibility` varchar(20) NOT NULL DEFAULT 'private',
  `teacher_comment` text DEFAULT NULL,
  `submitted_by` bigint(20) unsigned NOT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `archived_by` bigint(20) unsigned DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_portfolio_items_pl_certificate_id_unique` (`pl_certificate_id`),
  KEY `student_portfolio_items_student_id_foreign` (`student_id`),
  KEY `student_portfolio_items_student_activity_record_id_foreign` (`student_activity_record_id`),
  KEY `student_portfolio_items_semester_id_foreign` (`semester_id`),
  KEY `student_portfolio_items_subject_id_foreign` (`subject_id`),
  KEY `student_portfolio_items_submitted_by_foreign` (`submitted_by`),
  KEY `student_portfolio_items_reviewed_by_foreign` (`reviewed_by`),
  KEY `student_portfolio_items_archived_by_foreign` (`archived_by`),
  KEY `portfolio_school_student_status_idx` (`school_id`,`student_id`,`status`),
  KEY `portfolio_academic_period_idx` (`academic_year_id`,`semester_id`),
  KEY `student_portfolio_items_pl_learning_plan_id_foreign` (`pl_learning_plan_id`),
  KEY `student_portfolio_items_pl_course_id_foreign` (`pl_course_id`),
  CONSTRAINT `student_portfolio_items_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `student_portfolio_items_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_portfolio_items_pl_certificate_id_foreign` FOREIGN KEY (`pl_certificate_id`) REFERENCES `pl_certificates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_portfolio_items_pl_course_id_foreign` FOREIGN KEY (`pl_course_id`) REFERENCES `pl_courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_portfolio_items_pl_learning_plan_id_foreign` FOREIGN KEY (`pl_learning_plan_id`) REFERENCES `pl_learning_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_portfolio_items_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_portfolio_items_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_portfolio_items_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `student_portfolio_items_student_activity_record_id_foreign` FOREIGN KEY (`student_activity_record_id`) REFERENCES `student_activity_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_portfolio_items_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `student_portfolio_items_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_portfolio_items_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_portfolio_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_portfolio_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `per_student_quota_bytes` bigint(20) unsigned NOT NULL DEFAULT 262144000,
  `per_file_max_bytes` bigint(20) unsigned NOT NULL DEFAULT 26214400,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_portfolio_settings_school_id_unique` (`school_id`),
  KEY `student_portfolio_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `student_portfolio_settings_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_portfolio_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_portfolio_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_portfolio_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_portfolio_item_id` bigint(20) unsigned NOT NULL,
  `media_asset_id` bigint(20) unsigned NOT NULL,
  `version_number` int(10) unsigned NOT NULL,
  `change_summary` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `portfolio_item_version_unique` (`student_portfolio_item_id`,`version_number`),
  KEY `student_portfolio_versions_created_by_foreign` (`created_by`),
  KEY `portfolio_version_media_fk` (`media_asset_id`),
  CONSTRAINT `portfolio_version_item_fk` FOREIGN KEY (`student_portfolio_item_id`) REFERENCES `student_portfolio_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `portfolio_version_media_fk` FOREIGN KEY (`media_asset_id`) REFERENCES `media_assets` (`id`),
  CONSTRAINT `student_portfolio_versions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_recognitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_recognitions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `category` varchar(80) NOT NULL,
  `custom_category` varchar(100) DEFAULT NULL,
  `reason` text NOT NULL,
  `congratulatory_message` varchar(500) NOT NULL,
  `week_start_date` date NOT NULL,
  `week_end_date` date NOT NULL,
  `photo_path` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `public_display_approved` tinyint(1) NOT NULL DEFAULT 0,
  `published_slot` tinyint(3) unsigned DEFAULT NULL,
  `custom_category_approved_at` timestamp NULL DEFAULT NULL,
  `custom_category_approved_by` bigint(20) unsigned DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `published_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `recognitions_one_published_per_class_week` (`school_id`,`my_class_id`,`week_start_date`,`published_slot`),
  KEY `student_recognitions_my_class_id_foreign` (`my_class_id`),
  KEY `student_recognitions_academic_year_id_foreign` (`academic_year_id`),
  KEY `student_recognitions_custom_category_approved_by_foreign` (`custom_category_approved_by`),
  KEY `student_recognitions_created_by_foreign` (`created_by`),
  KEY `student_recognitions_published_by_foreign` (`published_by`),
  KEY `student_recognitions_school_id_status_week_start_date_index` (`school_id`,`status`,`week_start_date`),
  KEY `student_recognitions_student_id_status_published_at_index` (`student_id`,`status`,`published_at`),
  KEY `student_recognitions_semester_id_foreign` (`semester_id`),
  KEY `recognitions_academic_context_index` (`school_id`,`academic_year_id`,`semester_id`),
  CONSTRAINT `student_recognitions_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `student_recognitions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `student_recognitions_custom_category_approved_by_foreign` FOREIGN KEY (`custom_category_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_recognitions_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`),
  CONSTRAINT `student_recognitions_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_recognitions_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_recognitions_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `student_recognitions_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `admission_number` varchar(100) DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `my_class_id` bigint(20) unsigned DEFAULT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
  `is_graduated` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_records_admission_number_unique` (`admission_number`),
  KEY `student_records_user_id_foreign` (`user_id`),
  KEY `student_records_my_class_id_foreign` (`my_class_id`),
  KEY `student_records_section_id_foreign` (`section_id`),
  CONSTRAINT `student_records_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `student_records_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `student_records_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_subject`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_subject` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subject_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned DEFAULT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `student_record_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_subject_student_record_id_subject_id_unique` (`student_record_id`,`subject_id`),
  KEY `student_subject_subject_id_foreign` (`subject_id`),
  KEY `student_subject_my_class_id_foreign` (`my_class_id`),
  KEY `student_subject_section_id_foreign` (`section_id`),
  CONSTRAINT `student_subject_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_subject_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_subject_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_subject_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_support_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_support_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_support_case_id` bigint(20) unsigned NOT NULL,
  `owner_id` bigint(20) unsigned NOT NULL,
  `title` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `due_on` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_support_actions_student_support_case_id_foreign` (`student_support_case_id`),
  KEY `support_actions_owner_status_index` (`owner_id`,`status`,`due_on`),
  CONSTRAINT `student_support_actions_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_support_actions_student_support_case_id_foreign` FOREIGN KEY (`student_support_case_id`) REFERENCES `student_support_cases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_support_cases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_support_cases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `parent_id` bigint(20) unsigned NOT NULL,
  `lead_teacher_id` bigint(20) unsigned NOT NULL,
  `opened_by` bigint(20) unsigned NOT NULL,
  `source_type` varchar(40) NOT NULL DEFAULT 'manual',
  `source_id` bigint(20) unsigned DEFAULT NULL,
  `category` varchar(40) NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'medium',
  `title` varchar(100) NOT NULL,
  `concern` text NOT NULL,
  `goal` text NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'monitoring',
  `review_on` date NOT NULL,
  `parent_acknowledged_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_support_cases_opened_by_foreign` (`opened_by`),
  KEY `support_cases_school_status_review_index` (`school_id`,`status`,`review_on`),
  KEY `support_cases_student_index` (`student_id`,`created_at`),
  KEY `support_cases_parent_index` (`parent_id`,`status`),
  KEY `support_cases_teacher_index` (`lead_teacher_id`,`status`),
  CONSTRAINT `student_support_cases_lead_teacher_id_foreign` FOREIGN KEY (`lead_teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_support_cases_opened_by_foreign` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_support_cases_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_support_cases_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_support_cases_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_support_mail_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_support_mail_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_support_case_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned NOT NULL,
  `event` varchar(40) NOT NULL,
  `deduplication_key` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `error` text DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_support_mail_deliveries_deduplication_key_unique` (`deduplication_key`),
  KEY `student_support_mail_deliveries_recipient_id_foreign` (`recipient_id`),
  KEY `support_mail_case_event_index` (`student_support_case_id`,`event`),
  CONSTRAINT `student_support_mail_deliveries_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_support_mail_deliveries_student_support_case_id_foreign` FOREIGN KEY (`student_support_case_id`) REFERENCES `student_support_cases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_support_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_support_updates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_support_case_id` bigint(20) unsigned NOT NULL,
  `author_id` bigint(20) unsigned NOT NULL,
  `progress` varchar(20) NOT NULL DEFAULT 'note',
  `note` text NOT NULL,
  `parent_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_support_updates_author_id_foreign` (`author_id`),
  KEY `support_updates_case_index` (`student_support_case_id`,`created_at`),
  CONSTRAINT `student_support_updates_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_support_updates_student_support_case_id_foreign` FOREIGN KEY (`student_support_case_id`) REFERENCES `student_support_cases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_transport_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_transport_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `transport_route_id` bigint(20) unsigned NOT NULL,
  `transport_stop_id` bigint(20) unsigned NOT NULL,
  `direction` varchar(20) NOT NULL DEFAULT 'both',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_transport_assignments_student_id_foreign` (`student_id`),
  KEY `student_transport_assignments_transport_route_id_foreign` (`transport_route_id`),
  KEY `student_transport_assignments_transport_stop_id_foreign` (`transport_stop_id`),
  KEY `student_transport_assignments_assigned_by_foreign` (`assigned_by`),
  KEY `transport_assignments_student_status_index` (`school_id`,`student_id`,`status`),
  CONSTRAINT `student_transport_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_transport_assignments_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_transport_assignments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `student_transport_assignments_transport_route_id_foreign` FOREIGN KEY (`transport_route_id`) REFERENCES `transport_routes` (`id`),
  CONSTRAINT `student_transport_assignments_transport_stop_id_foreign` FOREIGN KEY (`transport_stop_id`) REFERENCES `transport_stops` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `subject_teacher`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subject_teacher` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subject_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned DEFAULT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `is_general` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subject_teacher_subject_id_user_id_my_class_id_unique` (`subject_id`,`user_id`,`my_class_id`),
  KEY `subject_teacher_user_id_foreign` (`user_id`),
  KEY `subject_teacher_my_class_id_foreign` (`my_class_id`),
  KEY `subject_teacher_school_id_foreign` (`school_id`),
  CONSTRAINT `subject_teacher_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subject_teacher_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subject_teacher_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subject_teacher_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `subject_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subject_user` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `subject_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subject_user_subject_id_foreign` (`subject_id`),
  KEY `subject_user_user_id_foreign` (`user_id`),
  CONSTRAINT `subject_user_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `subject_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subjects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `short_name` varchar(100) NOT NULL,
  `school_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned DEFAULT NULL,
  `is_legacy` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
  `is_general` tinyint(1) NOT NULL DEFAULT 0,
  `merged_into_subject_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subjects_name_my_class_id_unique` (`name`,`my_class_id`),
  KEY `subjects_school_id_foreign` (`school_id`),
  KEY `subjects_my_class_id_foreign` (`my_class_id`),
  KEY `subjects_section_id_foreign` (`section_id`),
  KEY `subjects_merged_into_subject_id_foreign` (`merged_into_subject_id`),
  CONSTRAINT `subjects_merged_into_subject_id_foreign` FOREIGN KEY (`merged_into_subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subjects_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `subjects_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `subjects_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `syllabi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `syllabi` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` longtext DEFAULT NULL,
  `file` varchar(100) NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `syllabi_subject_id_foreign` (`subject_id`),
  KEY `syllabi_semester_id_foreign` (`semester_id`),
  CONSTRAINT `syllabi_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `syllabi_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `teacher_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teacher_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teacher_records_user_id_foreign` (`user_id`),
  CONSTRAINT `teacher_records_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `teacher_timetable_availabilities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teacher_timetable_availabilities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `weekday_id` bigint(20) unsigned NOT NULL,
  `available_from` time DEFAULT NULL,
  `available_until` time DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tt_avail_unique` (`school_id`,`teacher_id`,`weekday_id`),
  KEY `tt_avail_teacher_fk` (`teacher_id`),
  KEY `tt_avail_day_fk` (`weekday_id`),
  CONSTRAINT `tt_avail_day_fk` FOREIGN KEY (`weekday_id`) REFERENCES `weekdays` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tt_avail_school_fk` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tt_avail_teacher_fk` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `term_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `term_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_record_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `principal_comment` text DEFAULT NULL,
  `present_days` int(11) DEFAULT NULL,
  `absent_days` int(11) DEFAULT NULL,
  `psychomotor_traits` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `affective_traits` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `co_curricular_activities` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `class_teacher_comment` text DEFAULT NULL,
  `general_announcement` text DEFAULT NULL,
  `resumption_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_term_report` (`student_record_id`,`academic_year_id`,`semester_id`),
  KEY `term_reports_academic_year_id_foreign` (`academic_year_id`),
  KEY `term_reports_semester_id_foreign` (`semester_id`),
  CONSTRAINT `term_reports_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `term_reports_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `term_reports_student_record_id_foreign` FOREIGN KEY (`student_record_id`) REFERENCES `student_records` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `term_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `term_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned DEFAULT NULL,
  `general_announcement` text DEFAULT NULL,
  `resumption_date` date DEFAULT NULL,
  `is_global` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_term_class_settings` (`academic_year_id`,`semester_id`,`my_class_id`),
  KEY `term_settings_semester_id_foreign` (`semester_id`),
  KEY `term_settings_my_class_id_foreign` (`my_class_id`),
  CONSTRAINT `term_settings_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `term_settings_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `term_settings_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timetable_generation_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetable_generation_runs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `timetable_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `mode` varchar(30) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'preview',
  `base_revision` int(10) unsigned NOT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `proposed_cells` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`proposed_cells`)),
  `validation_report` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`validation_report`)),
  `previous_cells` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`previous_cells`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tt_run_timetable_idx` (`timetable_id`,`created_at`),
  KEY `tt_run_school_fk` (`school_id`),
  KEY `tt_run_class_fk` (`my_class_id`),
  KEY `tt_run_sem_fk` (`semester_id`),
  KEY `tt_run_user_fk` (`created_by`),
  CONSTRAINT `tt_run_class_fk` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tt_run_school_fk` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tt_run_sem_fk` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tt_run_timetable_fk` FOREIGN KEY (`timetable_id`) REFERENCES `timetables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tt_run_user_fk` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timetable_subject_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetable_subject_preferences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `subject_id` bigint(20) unsigned NOT NULL,
  `weekly_periods` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_core` tinyint(1) NOT NULL DEFAULT 0,
  `morning_priority` tinyint(1) NOT NULL DEFAULT 0,
  `allow_double` tinyint(1) NOT NULL DEFAULT 0,
  `preferred_double_blocks` smallint(5) unsigned NOT NULL DEFAULT 0,
  `max_per_day` smallint(5) unsigned NOT NULL DEFAULT 2,
  `avoid_weekday_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`avoid_weekday_ids`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tt_pref_unique` (`semester_id`,`my_class_id`,`subject_id`),
  KEY `tt_pref_school_class_idx` (`school_id`,`my_class_id`),
  KEY `tt_pref_class_fk` (`my_class_id`),
  KEY `tt_pref_subject_fk` (`subject_id`),
  CONSTRAINT `tt_pref_class_fk` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tt_pref_school_fk` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tt_pref_sem_fk` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tt_pref_subject_fk` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timetable_time_slot_weekday`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetable_time_slot_weekday` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `timetable_time_slot_id` bigint(20) unsigned NOT NULL,
  `weekday_id` bigint(20) unsigned NOT NULL,
  `timetable_time_slot_weekdayable_id` bigint(20) unsigned NOT NULL,
  `timetable_time_slot_weekdayable_type` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `time_slot_weekday` (`weekday_id`,`timetable_time_slot_id`),
  KEY `timetable_time_slot_weekday_timetable_time_slot_id_foreign` (`timetable_time_slot_id`),
  KEY `timetable_time_slot_weekday_subject_id_foreign` (`timetable_time_slot_weekdayable_id`),
  CONSTRAINT `timetable_time_slot_weekday_timetable_time_slot_id_foreign` FOREIGN KEY (`timetable_time_slot_id`) REFERENCES `timetable_time_slots` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `timetable_time_slot_weekday_weekday_id_foreign` FOREIGN KEY (`weekday_id`) REFERENCES `weekdays` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timetable_time_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetable_time_slots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `timetable_id` bigint(20) unsigned NOT NULL,
  `start_time` time NOT NULL,
  `stop_time` time NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `timetable_time_slots_timetable_id_foreign` (`timetable_id`),
  CONSTRAINT `timetable_time_slots_timetable_id_foreign` FOREIGN KEY (`timetable_id`) REFERENCES `timetables` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timetables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetables` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` longtext DEFAULT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `my_class_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `timetables_semester_id_foreign` (`semester_id`),
  KEY `timetables_my_class_id_foreign` (`my_class_id`),
  CONSTRAINT `timetables_my_class_id_foreign` FOREIGN KEY (`my_class_id`) REFERENCES `my_classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `timetables_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `timezones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timezones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `country_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `transport_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transport_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `student_transport_assignment_id` bigint(20) unsigned DEFAULT NULL,
  `authorized_pickup_guardian_id` bigint(20) unsigned DEFAULT NULL,
  `transport_route_id` bigint(20) unsigned DEFAULT NULL,
  `transport_stop_id` bigint(20) unsigned DEFAULT NULL,
  `event_type` varchar(32) NOT NULL,
  `verification_method` varchar(24) DEFAULT NULL,
  `recorded_by` bigint(20) unsigned DEFAULT NULL,
  `recorder_name` varchar(100) NOT NULL,
  `notes` text DEFAULT NULL,
  `occurred_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `transport_events_student_id_foreign` (`student_id`),
  KEY `transport_events_assignment_foreign` (`student_transport_assignment_id`),
  KEY `transport_events_guardian_foreign` (`authorized_pickup_guardian_id`),
  KEY `transport_events_transport_route_id_foreign` (`transport_route_id`),
  KEY `transport_events_transport_stop_id_foreign` (`transport_stop_id`),
  KEY `transport_events_recorded_by_foreign` (`recorded_by`),
  KEY `transport_events_student_date_index` (`school_id`,`student_id`,`occurred_at`),
  KEY `transport_events_type_date_index` (`school_id`,`event_type`,`occurred_at`),
  CONSTRAINT `transport_events_assignment_foreign` FOREIGN KEY (`student_transport_assignment_id`) REFERENCES `student_transport_assignments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transport_events_guardian_foreign` FOREIGN KEY (`authorized_pickup_guardian_id`) REFERENCES `authorized_pickup_guardians` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transport_events_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transport_events_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transport_events_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  CONSTRAINT `transport_events_transport_route_id_foreign` FOREIGN KEY (`transport_route_id`) REFERENCES `transport_routes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transport_events_transport_stop_id_foreign` FOREIGN KEY (`transport_stop_id`) REFERENCES `transport_stops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `transport_notification_deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transport_notification_deliveries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transport_event_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned DEFAULT NULL,
  `deduplication_key` varchar(100) NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `error` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transport_notification_deliveries_deduplication_key_unique` (`deduplication_key`),
  KEY `transport_notification_deliveries_transport_event_id_foreign` (`transport_event_id`),
  KEY `transport_notification_deliveries_recipient_id_foreign` (`recipient_id`),
  CONSTRAINT `transport_notification_deliveries_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transport_notification_deliveries_transport_event_id_foreign` FOREIGN KEY (`transport_event_id`) REFERENCES `transport_events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `transport_routes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transport_routes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(40) NOT NULL,
  `vehicle_label` varchar(100) DEFAULT NULL,
  `driver_name` varchar(100) DEFAULT NULL,
  `driver_phone` varchar(40) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transport_routes_school_id_code_unique` (`school_id`,`code`),
  CONSTRAINT `transport_routes_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `transport_stops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transport_stops` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` bigint(20) unsigned NOT NULL,
  `transport_route_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `sequence` smallint(5) unsigned NOT NULL DEFAULT 1,
  `morning_time` time DEFAULT NULL,
  `afternoon_time` time DEFAULT NULL,
  `landmark` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transport_stops_school_id_foreign` (`school_id`),
  KEY `transport_stops_transport_route_id_sequence_index` (`transport_route_id`,`sequence`),
  CONSTRAINT `transport_stops_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transport_stops_transport_route_id_foreign` FOREIGN KEY (`transport_route_id`) REFERENCES `transport_routes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(100) DEFAULT NULL,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `current_team_id` bigint(20) unsigned DEFAULT NULL,
  `profile_photo_path` varchar(2048) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `school_id` bigint(20) unsigned DEFAULT NULL,
  `gender` varchar(100) DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `nationality` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `religion` varchar(100) DEFAULT NULL,
  `blood_group` varchar(100) DEFAULT NULL,
  `phone` varchar(100) DEFAULT NULL,
  `address` varchar(100) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `locked` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_school_id_foreign` (`school_id`),
  CONSTRAINT `users_school_id_foreign` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `weekdays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `weekdays` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (117,'2014_10_12_000000_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (118,'2014_10_12_100000_create_password_resets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (119,'2014_10_12_200000_add_two_factor_columns_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (120,'2019_08_19_000000_create_failed_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (121,'2019_12_14_000001_create_personal_access_tokens_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (122,'2020_07_07_055656_create_countries_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (123,'2020_07_07_055725_create_cities_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (124,'2020_07_07_055746_create_timezones_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (125,'2021_10_19_071730_create_states_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (126,'2021_10_23_082414_create_currencies_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (127,'2021_11_04_183411_create_sessions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (128,'2021_11_04_201030_create_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (129,'2021_11_04_210323_create_permission_tables',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (130,'2021_11_05_185142_add_fields_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (131,'2021_11_06_152551_create_class_groups_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (132,'2021_11_11_191639_create_my_classes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (133,'2021_12_03_143438_create_sections_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (134,'2021_12_27_093512_create_student_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (135,'2022_01_02_155324_create_academic_years_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (136,'2022_01_03_101855_create_teacher_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (137,'2022_01_11_194118_create_subjects_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (138,'2022_01_11_222345_add_academic_year_id_to_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (139,'2022_01_20_193649_create_subject_user_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (140,'2022_01_22_034939_create_languages_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (141,'2022_02_12_001925_create_promotions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (142,'2022_03_04_184650_create_semester_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (143,'2022_03_08_091612_add_semester_id_to_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (144,'2022_03_12_125021_create_syllabi_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (145,'2022_03_26_233935_create_timetable_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (146,'2022_03_30_122253_create_timetable_time_slots_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (147,'2022_03_31_213839_create_weekdays_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (148,'2022_03_31_225139_create_timetable_time_slot_weekday',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (149,'2022_04_26_033729_create_exams_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (150,'2022_04_30_020211_create_grade_systems_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (151,'2022_05_02_224958_create_exam_slots_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (152,'2022_05_13_133106_create_exam_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (153,'2022_05_28_205955_create_notices_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (154,'2022_06_22_191157_create_parent_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (155,'2022_07_08_131950_create_parent_record_user_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (156,'2022_09_02_141457_correct_unique_key_in_subjects_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (157,'2022_09_06_172335_add_unique_key_to_my_classes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (158,'2022_09_26_202726_create_academic_year_student_record_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (159,'2022_11_03_043455_create_account_applications_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (160,'2022_11_05_200953_create_statuses_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (161,'2022_12_22_171618_create_custom_timetable_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (162,'2022_12_22_205601_add_polymorphic_fields_to_timetable_time_slot_weekday_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (163,'2023_01_09_171340_make_description_nullable_on_sylabii_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (164,'2023_02_18_142106_create_fee_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (165,'2023_02_20_152803_create_fees_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (166,'2023_02_22_115139_create_fee_invoices_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (167,'2023_02_23_002107_create_fee_invoice_records_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (168,'2023_03_10_192432_add_soft_deletes_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (169,'2023_03_18_192014_add_soft_deleted_columns_to_subjects_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (170,'2023_03_19_160800_add_soft_deletes_to_my_classes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (171,'2023_03_31_184347_add_soft_deletes_to_fee_invoices_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (172,'2023_04_01_210647_add_locked_to_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (173,'2023_05_13_200250_add_logo_to_schools_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (174,'2023_08_25_235915_revert_using_custom_morph_names_on_timetable_time_slot_weekday_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (179,'2025_04_28_204437_results_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (183,'2025_04_28_204437_oresults_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (184,'2025_04_28_204507_ooverall_results_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (185,'2025_04_28_204529_oresult_passwords_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (189,'2025_04_28_205837_rename_semesters_to_terms_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (192,'2025_05_17_210553_create_results_table',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (193,'2025_05_24_014249_create_student_subject_table',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (194,'2025_05_24_015300_add_section_id_to_subjects_table',7);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (195,'2025_05_24_212043_create_term_reports_table',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (196,'2025_06_15_200028_update_results_table_for_ca_scores',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (197,'2025_06_18_052123_add_section_subject_relationships',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (198,'2025_06_18_160121_update_student_subject_table',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (200,'2025_07_08_153514_add_attendance_and_extra_curricular_to_term_reports_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (201,'2025_12_06_084228_make_section_ids_nullable_in_promotions_table',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (202,'2025_12_06_114231_make_section_id_nullable_in_academic_year_student_record_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (203,'2025_12_07_002234_make_section_id_nullable_in_academic_year_student_record_table',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (204,'2025_12_08_002545_add_unique_constraint_to_academic_year_student_record',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (205,'2025_12_12_135210_create_term_settings_table',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (206,'2025_12_18_212128_class_teacher_table',15);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (207,'2025_12_28_065952_create_graduations_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (208,'2025_12_29_101237_check_users_table_columns',17);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (225,'2025_12_31_081717_class_subject_table',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (226,'2025_12_31_082737_merge_subjects_for_school',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (227,'2026_01_04_082539_fix_parent_records_table_structure',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (228,'2026_02_16_000011_create_assessment_cbt_tables',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (229,'2026_02_18_000012_create_admission_registrations_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (230,'2026_02_18_000013_add_document_to_admission_registrations_table',21);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (231,'2026_02_18_000014_create_contact_messages_table',22);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (232,'2026_02_19_000015_add_reply_fields_to_contact_messages_table',23);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (233,'2026_01_05_000001_create_core_tables',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (234,'2026_01_05_000002_create_permission_tables',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (235,'2026_01_05_000003_create_academic_structure_tables',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (236,'2026_01_05_000004_create_user_record_tables',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (237,'2026_01_05_000005_create_subject_tables',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (238,'2026_01_05_000006_create_exam_tables',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (239,'2026_01_05_000007_create_results_tables',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (240,'2026_01_05_000008_create_timetable_tables',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (241,'2026_01_05_000009_create_fee_tables',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (242,'2026_01_05_000010_update_polymorphic_types',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (243,'2026_02_19_000016_create_gallery_tables',25);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (244,'2026_02_20_000017_add_admin_fields_to_admission_registrations_table',26);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (245,'2026_02_20_000018_create_admission_status_histories_table',27);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (246,'2026_02_20_000019_add_cbt_attempt_sessions_and_publish_fields',28);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (247,'2026_02_23_000020_create_site_settings_table',29);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (248,'2026_02_23_000021_add_workflow_columns_to_site_settings_table',29);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (249,'2026_02_23_000022_create_site_setting_versions_table',29);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (250,'2026_02_23_000023_add_approval_columns_to_site_settings_table',30);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (251,'2026_02_23_000024_create_attendance_and_discipline_tables',30);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (252,'2026_02_23_000025_create_broadcast_message_tables',30);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (253,'2026_02_23_000026_create_media_assets_table',31);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (254,'2026_03_11_000020_add_is_locked_to_assessments_table',32);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (255,'2026_03_11_000021_add_exam_publish_fields_to_assessments_table',32);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (256,'2026_03_11_000022_create_assessment_student_locks_table',33);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (257,'2026_03_16_000023_add_question_media_fields_to_questions_table',34);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (258,'2026_03_20_000024_create_exam_papers_table',35);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (259,'2026_04_07_000001_add_academic_period_to_assessments_table',35);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (260,'2026_04_07_000002_backfill_legacy_cbt_academic_periods',35);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (261,'2026_04_15_000001_add_delivery_and_read_tracking_to_notices',36);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (262,'2026_04_15_000002_drop_site_setting_versions_table',37);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (263,'2026_04_16_000000_create_current_schema',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (264,'2026_07_23_140500_create_result_publications_table',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (265,'2026_07_23_150000_add_reversal_context_to_promotions_table',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (266,'2026_07_23_160000_repair_secondary_subject_curriculum',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (267,'2026_07_23_170000_restore_final_year_general_subject_assignments',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (268,'2026_07_23_180000_create_student_period_statuses_table',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (269,'2026_07_23_190000_create_class_exam_participations_table',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (270,'2026_11_23_160000_create_house_points_and_intervention_alerts',39);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (271,'2026_12_16_122640_add_missing_guardian_authority_fields_to_parent_records',40);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (272,'2026_12_16_130000_repair_lifecycle_class_history',41);
