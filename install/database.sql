-- CineStream Database Schema

-- جدول الإعدادات
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `site_title` VARCHAR(255) NOT NULL DEFAULT 'CineStream',
  `site_logo` VARCHAR(255),
  `site_description` TEXT,
  `primary_color` VARCHAR(7) DEFAULT '#007bff',
  `default_language` VARCHAR(2) DEFAULT 'ar',
  `omdb_api_key` VARCHAR(255),
  `tmdb_api_key` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول المديرين
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(100) UNIQUE NOT NULL,
  `email` VARCHAR(255) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `last_login` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول التصنيفات
CREATE TABLE IF NOT EXISTS `genres` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `name_ar` VARCHAR(100) NOT NULL,
  `name_en` VARCHAR(100) NOT NULL,
  `slug_ar` VARCHAR(100) UNIQUE,
  `slug_en` VARCHAR(100) UNIQUE,
  `description_ar` TEXT,
  `description_en` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الأفلام
CREATE TABLE IF NOT EXISTS `movies` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `title_ar` VARCHAR(255) NOT NULL,
  `title_en` VARCHAR(255),
  `slug_ar` VARCHAR(255) UNIQUE,
  `slug_en` VARCHAR(255) UNIQUE,
  `description_ar` LONGTEXT,
  `description_en` LONGTEXT,
  `year` INT,
  `director_ar` VARCHAR(255),
  `director_en` VARCHAR(255),
  `actors_ar` TEXT,
  `actors_en` TEXT,
  `poster_url` VARCHAR(500),
  `poster_local` VARCHAR(255),
  `rating` DECIMAL(3, 1),
  `votes` INT DEFAULT 0,
  `imdb_id` VARCHAR(20),
  `imdb_url` VARCHAR(255),
  `source` ENUM('manual', 'OMDb', 'TMDb', 'Scraped') DEFAULT 'manual',
  `imported_at` TIMESTAMP NULL,
  `is_published` TINYINT(1) DEFAULT 1,
  `views` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_slug_ar` (`slug_ar`),
  INDEX `idx_slug_en` (`slug_en`),
  INDEX `idx_year` (`year`),
  INDEX `idx_rating` (`rating`),
  INDEX `idx_imdb_id` (`imdb_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول ربط الأفلام بالتصنيفات
CREATE TABLE IF NOT EXISTS `movie_genres` (
  `movie_id` INT NOT NULL,
  `genre_id` INT NOT NULL,
  PRIMARY KEY (`movie_id`, `genre_id`),
  FOREIGN KEY (`movie_id`) REFERENCES `movies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`genre_id`) REFERENCES `genres`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول المسلسلات
CREATE TABLE IF NOT EXISTS `series` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `title_ar` VARCHAR(255) NOT NULL,
  `title_en` VARCHAR(255),
  `slug_ar` VARCHAR(255) UNIQUE,
  `slug_en` VARCHAR(255) UNIQUE,
  `description_ar` LONGTEXT,
  `description_en` LONGTEXT,
  `year_start` INT,
  `year_end` INT,
  `director_ar` VARCHAR(255),
  `director_en` VARCHAR(255),
  `actors_ar` TEXT,
  `actors_en` TEXT,
  `poster_url` VARCHAR(500),
  `poster_local` VARCHAR(255),
  `rating` DECIMAL(3, 1),
  `votes` INT DEFAULT 0,
  `imdb_id` VARCHAR(20),
  `imdb_url` VARCHAR(255),
  `source` ENUM('manual', 'OMDb', 'TMDb', 'Scraped') DEFAULT 'manual',
  `imported_at` TIMESTAMP NULL,
  `is_published` TINYINT(1) DEFAULT 1,
  `views` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_slug_ar` (`slug_ar`),
  INDEX `idx_slug_en` (`slug_en`),
  INDEX `idx_rating` (`rating`),
  INDEX `idx_imdb_id` (`imdb_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول ربط المسلسلات بالتصنيفات
CREATE TABLE IF NOT EXISTS `series_genres` (
  `series_id` INT NOT NULL,
  `genre_id` INT NOT NULL,
  PRIMARY KEY (`series_id`, `genre_id`),
  FOREIGN KEY (`series_id`) REFERENCES `series`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`genre_id`) REFERENCES `genres`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول المواسم
CREATE TABLE IF NOT EXISTS `seasons` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `series_id` INT NOT NULL,
  `season_number` INT NOT NULL,
  `title_ar` VARCHAR(255),
  `title_en` VARCHAR(255),
  `description_ar` TEXT,
  `description_en` TEXT,
  `year` INT,
  `poster_url` VARCHAR(500),
  `poster_local` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`series_id`) REFERENCES `series`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_season` (`series_id`, `season_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الحلقات
CREATE TABLE IF NOT EXISTS `episodes` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `season_id` INT NOT NULL,
  `series_id` INT NOT NULL,
  `episode_number` INT NOT NULL,
  `title_ar` VARCHAR(255) NOT NULL,
  `title_en` VARCHAR(255),
  `slug_ar` VARCHAR(255),
  `slug_en` VARCHAR(255),
  `description_ar` LONGTEXT,
  `description_en` LONGTEXT,
  `air_date` DATE,
  `duration` INT,
  `rating` DECIMAL(3, 1),
  `votes` INT DEFAULT 0,
  `views` INT DEFAULT 0,
  `is_published` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`season_id`) REFERENCES `seasons`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`series_id`) REFERENCES `series`(`id`) ON DELETE CASCADE,
  INDEX `idx_series_id` (`series_id`),
  INDEX `idx_season_id` (`season_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول مصادر الفيديو
CREATE TABLE IF NOT EXISTS `video_sources` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `movie_id` INT,
  `episode_id` INT,
  `type` ENUM('iframe', 'google_drive', 'html5') NOT NULL,
  `url` TEXT NOT NULL,
  `embed_code` LONGTEXT,
  `quality` ENUM('480p', '720p', '1080p', '4K') DEFAULT '720p',
  `language` VARCHAR(50),
  `is_primary` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`movie_id`) REFERENCES `movies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`episode_id`) REFERENCES `episodes`(`id`) ON DELETE CASCADE,
  INDEX `idx_movie_id` (`movie_id`),
  INDEX `idx_episode_id` (`episode_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول سجلات الاستيراد
CREATE TABLE IF NOT EXISTS `import_logs` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `content_type` ENUM('movie', 'series') NOT NULL,
  `content_id` INT,
  `imdb_id` VARCHAR(20),
  `source` VARCHAR(50),
  `status` ENUM('success', 'failed', 'pending') DEFAULT 'pending',
  `message` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE CASCADE,
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول سجلات النشاط
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `admin_id` INT NOT NULL,
  `action` VARCHAR(255) NOT NULL,
  `details` TEXT,
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE CASCADE,
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- إدراج التصنيفات الافتراضية
INSERT INTO `genres` (`name_ar`, `name_en`, `slug_ar`, `slug_en`) VALUES
('أكشن', 'Action', 'akshan', 'action'),
('دراما', 'Drama', 'drama', 'drama'),
('كوميديا', 'Comedy', 'komedia', 'comedy'),
('رعب', 'Horror', 'rub', 'horror'),
('خيال علمي', 'Science Fiction', 'khyal-elmi', 'science-fiction'),
('رومانسي', 'Romance', 'romantiki', 'romance'),
('مغامرة', 'Adventure', 'mughamra', 'adventure'),
('جريمة', 'Crime', 'jerama', 'crime'),
('إثارة', 'Thriller', 'ethara', 'thriller'),
('عائلي', 'Family', 'aaily', 'family');

