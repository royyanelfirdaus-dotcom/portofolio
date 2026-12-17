-- ============================================================
-- Database: royyan_personal
-- Website Personal "About Me" - Royyan (21K Runner & Roadbiker)
-- ============================================================

-- ------------------------------------------------------------
-- 1. Tabel `stats`: Statistik Lari 21K, Target Podium & Roadbike
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `stats`;
CREATE TABLE `stats` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` ENUM('lari', 'roadbike') NOT NULL,
  `label` VARCHAR(100) NOT NULL,
  `value` VARCHAR(50) NOT NULL,
  `unit` VARCHAR(30) DEFAULT '',
  `description` VARCHAR(255) DEFAULT '',
  `icon` VARCHAR(50) DEFAULT 'activity',
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_stats_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stats` (`category`, `label`, `value`, `unit`, `description`, `icon`, `sort_order`) VALUES
('lari', 'Personal Best 21K', '01:26:45', 'Jam', 'Pace rata-rata 4:06 /km di rute flat pagi hari', 'timer', 1),
('lari', 'Jarak Terjauh', '21.1', 'KM', 'Fokus menguasai Half Marathon sebelum naik kelas', 'route', 2),
('lari', 'Target Podium 2027', 'Top 3', 'Age Group', 'Mengejar podium kategori di event Half Marathon mayor', 'trophy', 3),
('lari', 'Volume Lari Mingguan', '55 - 65', 'KM / mgg', 'Kombinasi easy run, interval track, dan long run', 'flame', 4),
('roadbike', 'Longest Single Ride', '168', 'KM', 'Rute endurance lintas kota dengan elevasi menantang', 'bike', 5),
('roadbike', 'Avg Speed Peloton', '33.5', 'KM/J', 'Cruising nyaman bareng grup roadbike akhir pekan', 'zap', 6),
('roadbike', 'Elevasi Terbesar', '2.150', 'Meter', 'Total tanjakan dalam satu sesi mountain climbing ride', 'mountain', 7),
('roadbike', 'Jarak Tahunan Bike', '4.800+', 'KM / thn', 'Konsisten gowes subuh sebelum aktivitas harian dimulai', 'compass', 8);

-- ------------------------------------------------------------
-- 2. Tabel `milestones`: Riwayat Pencapaian & Event Lari/Sepeda
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `milestones`;
CREATE TABLE `milestones` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` ENUM('lari', 'roadbike') NOT NULL,
  `event_name` VARCHAR(150) NOT NULL,
  `event_date` DATE NOT NULL,
  `location` VARCHAR(120) NOT NULL,
  `distance` VARCHAR(50) NOT NULL,
  `achievement` VARCHAR(150) NOT NULL,
  `notes` TEXT,
  `is_podium` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_milestones_category` (`category`),
  KEY `idx_milestones_date` (`event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `milestones` (`category`, `event_name`, `event_date`, `location`, `distance`, `achievement`, `notes`, `is_podium`) VALUES
('lari', 'Nusantara Half Marathon', '2026-10-18', 'Jakarta', '21.1 KM', 'Juara 3 Kategori Male Open', 'Akhirnya pecah telur podium! Negative split di 5K terakhir jadi kunci.', 1),
('roadbike', 'Gran Fondo Pesisir Selatan', '2026-08-09', 'Yogyakarta - Pacitan', '168 KM', 'Finisher Gold Time (05:12:30)', 'Angin headwind di KM 120 cukup menguras mental, tapi peloton tetap solid.', 0),
('lari', 'Borobudur 21K Challenge', '2026-05-24', 'Magelang', '21.1 KM', 'Finisher #8 Overall (01:28:12)', 'Rute rolling hills bikin paha kerja ekstra. Modal berharga buat target podium berikutnya.', 0),
('roadbike', 'KOM Tanjakan Kahyangan', '2026-03-14', 'Batu, Malang', '96 KM', 'Posisi 5 Kategori Roadbike', 'Tanjakan gradien 14% di akhir rute, sukses jaga cadence di zona tempo.', 0),
('lari', 'City Night Run 10K Tune-Up', '2025-11-29', 'Surabaya', '10 KM', 'Juara 2 Kategori Komunitas', 'Lomba pemanasan buat uji kecepatan VO2max sebelum blok latihan 21K.', 1),
('roadbike', 'Century Ride Dawn Patrol', '2025-09-07', 'Bandung - Subang', '132 KM', 'Sub-4 Jam Moving Time', 'Start jam 05.00 WIB bareng tim, pulang langsung sarapan bubur ayam.', 0);

-- ------------------------------------------------------------
-- 3. Tabel `gallery`: Foto Kegiatan Lari & Roadbike
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `gallery`;
CREATE TABLE `gallery` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(120) NOT NULL,
  `category` ENUM('lari', 'roadbike') NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(255) NOT NULL,
  `event_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `gallery` (`title`, `category`, `image_url`, `caption`, `event_date`) VALUES
('Sprint Menuju Garis Finish 21K', 'lari', 'assets/img/gallery-run-1.svg', 'Detik-detik all out di 200 meter terakhir demi mengamankan podium.', '2026-10-18'),
('Peloton Pagi di Jalur Pantura', 'roadbike', 'assets/img/gallery-bike-1.svg', 'Formasi rapi bareng teman-teman roadbike sebelum matahari terik.', '2026-08-09'),
('Track Session: 6x1000m Interval', 'lari', 'assets/img/gallery-run-2.svg', 'Latihan kecepatan rutin setiap Rabu subuh untuk tajamkan pace 21K.', '2026-09-23'),
('Menaklukkan Puncak Tanjakan', 'roadbike', 'assets/img/gallery-bike-2.svg', 'Kopi hangat di check point puncak setelah nanjak hampir 2.000m elevasi.', '2026-03-14'),
('Long Run Minggu Pagi 21KM', 'lari', 'assets/img/gallery-run-3.svg', 'Sweat & smiles! Menutup minggu latihan dengan half marathon santai.', '2026-07-12'),
('Coffee Ride & Cek Setup Aero', 'roadbike', 'assets/img/gallery-bike-3.svg', 'Recovery ride 60 KM santai sekaligus diskusi strategi rute minggu depan.', '2026-06-21');

-- ------------------------------------------------------------
-- 4. Tabel `family_members`: Keluarga & Dukungan Mereka
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `family_members`;
CREATE TABLE `family_members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `role` VARCHAR(100) NOT NULL,
  `support_quote` TEXT NOT NULL,
  `avatar_url` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `family_members` (`name`, `role`, `support_quote`, `avatar_url`, `sort_order`) VALUES
('Hendra Wijaya', 'Ayah • Chief Pit Crew', 'Selalu siap antar ke titik start jam 4 subuh dan paling semangat nyatet split time di tiap kilometer.', 'assets/img/family-ayah.svg', 1),
('Siti Aminah', 'Ibu • Ahli Gizi Pribadi', 'Racikan karbo loading malam sebelum race dan doa Ibu yang bikin kaki selalu ringan sampai garis finish.', 'assets/img/family-ibu.svg', 2),
('Nadia Putri', 'Adik • Fotografer Resmi', 'Nggak pernah absen berdiri di KM 19 sambil teriak paling kenceng dan motret ekspresi pas lagi ngos-ngosan.', 'assets/img/family-adik.svg', 3),
('Raka Pratama', 'Kakak • Partner Gowes', 'Teman sparing jarak jauh yang ngajarin pentingnya manajemen tenaga dan nutrisi pas gowes di atas 100 KM.', 'assets/img/family-kakak.svg', 4);

-- ------------------------------------------------------------
-- 5. Tabel `social_links`: Link Sosial Media & Komunitas
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `social_links`;
CREATE TABLE `social_links` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform` VARCHAR(50) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `icon_key` VARCHAR(50) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `social_links` (`platform`, `username`, `url`, `icon_key`, `sort_order`) VALUES
('Strava', 'Royyan Pace & Pedals', 'https://www.strava.com/', 'strava', 1),
('Instagram', '@royyan.miles', 'https://www.instagram.com/', 'instagram', 2),
('Garmin Connect', 'Royyan 21K', 'https://connect.garmin.com/', 'activity', 3),
('YouTube', 'Royyan Ride Vlog', 'https://www.youtube.com/', 'youtube', 4),
('Email', 'halo@royyan.id', 'mailto:halo@royyan.id', 'mail', 5);
