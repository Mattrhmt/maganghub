-- ============================================================================
-- Portal Seleksi MagangHub — BPS Kabupaten Barru
-- Khusus Formasi: Asistensi Publisitas dan Kehumasan
-- Database Schema (MySQL 8+)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `maganghub_bps_barru`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `maganghub_bps_barru`;

-- ----------------------------------------------------------------------------
-- 1. page_settings (Pengaturan Tampilan, Jadwal, Draf PDF, & Toggle Tombol)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `page_settings` (
  `id` INT PRIMARY KEY DEFAULT 1,
  `header_title` VARCHAR(160) NOT NULL DEFAULT 'MagangHub BPS Kabupaten Barru',
  `header_subtitle` VARCHAR(255) NOT NULL DEFAULT 'Seleksi Formasi Asistensi Publisitas dan Kehumasan — Tahun 2026',
  `stage1_label` VARCHAR(160) NOT NULL DEFAULT 'Seleksi Portofolio & Berkas: Coming Soon',
  `stage1_rules_content` TEXT NOT NULL,
  `stage1_rules_pdf` VARCHAR(255) DEFAULT NULL,
  `template_doc` VARCHAR(255) DEFAULT NULL,
  `form_url` TEXT DEFAULT NULL,
  `is_form_open` TINYINT(1) NOT NULL DEFAULT 1,
  `stage2_label` VARCHAR(160) NOT NULL DEFAULT 'Seleksi Wawancara: Coming Soon',
  `stage2_info_content` TEXT NOT NULL,
  `stage2_info_pdf` VARCHAR(255) DEFAULT NULL,
  `zoom_url` TEXT NOT NULL,
  `is_zoom_active` TINYINT(1) NOT NULL DEFAULT 0,
  `contact_info` VARCHAR(255) NOT NULL DEFAULT 'Narahubung Panitia: WA 0812-3456-7890 | bps7311@bps.go.id',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. positions (Formasi Khusus: Asistensi Publisitas dan Kehumasan)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `positions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `quota` INT NOT NULL DEFAULT 1,
  `notes` VARCHAR(150) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. submissions (Data & File PDF Pelamar)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `submissions` (
  `id` CHAR(36) PRIMARY KEY,
  `receipt_code` VARCHAR(32) NOT NULL UNIQUE,
  `position_id` INT NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `nik_or_reg_no` VARCHAR(64) DEFAULT NULL,
  `whatsapp` VARCHAR(32) NOT NULL,
  `university_major` VARCHAR(200) DEFAULT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_filename` VARCHAR(255) DEFAULT NULL,
  `portfolio_link` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_submissions_position`
    FOREIGN KEY (`position_id`) REFERENCES `positions`(`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX `idx_submissions_position_id` (`position_id`),
  INDEX `idx_submissions_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Seed Default Data
-- ----------------------------------------------------------------------------
INSERT INTO `page_settings` (
  `id`,
  `header_title`,
  `header_subtitle`,
  `stage1_label`,
  `stage1_rules_content`,
  `stage1_rules_pdf`,
  `is_form_open`,
  `stage2_label`,
  `stage2_info_content`,
  `stage2_info_pdf`,
  `zoom_url`,
  `is_zoom_active`,
  `contact_info`
)
VALUES (
  1,
  'MagangHub BPS Kabupaten Barru',
  'Seleksi Formasi Asistensi Publisitas dan Kehumasan — BPS Kabupaten Barru',
  'Seleksi Portofolio & Berkas: Coming Soon',
  'Dokumen PDF ketentuan seleksi belum diunggah oleh panitia. Silakan unggah file PDF draf melalui Dashboard Panitia (/admin).',
  NULL,
  1,
  'Seleksi Wawancara: Coming Soon',
  'Dokumen PDF informasi seleksi wawancara belum diunggah oleh panitia. Silakan unggah file PDF draf melalui Dashboard Panitia (/admin).',
  NULL,
  'https://zoom.us',
  0,
  'Narahubung Panitia: WA 0812-3456-7890 | bps7311@bps.go.id'
)
ON DUPLICATE KEY UPDATE `id` = `id`;

INSERT INTO `positions` (`id`, `name`, `quota`, `notes`, `sort_order`)
VALUES
  (1, 'Asistensi Publisitas dan Kehumasan', 1, NULL, 1)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `quota` = VALUES(`quota`),
  `notes` = VALUES(`notes`),
  `sort_order` = VALUES(`sort_order`);
