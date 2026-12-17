-- ============================================================
-- Migration v2: Site Settings & Education History
-- Aman dijalankan berulang pada database yang sudah ada.
-- Tabel lama tidak di-drop atau diubah.
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. Pengaturan teks dan foto profil situs
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- INSERT IGNORE mempertahankan nilai yang sudah diubah admin.
INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('profile_photo_url', 'assets/img/profile-royyan.svg'),
('hero_badge', '21K Podium Chaser • Roadbike Endurance'),
('hero_title', 'Gaspol di 21K, Menjelajah di Atas Roadbike.'),
('hero_subtitle', 'Halo! Aku Royyan. Di aspal lari, aku fokus memburu podium Half Marathon (jarak terjauhku 21,1 KM—tajam, cepat, dan penuh strategi). Di akhir pekan, aku pindah ke dropbar roadbike buat melahap ratusan kilometer rute endurance.'),
('pb_chip_label', 'PB 21K'),
('pb_chip_value', '01:26:45'),
('aero_peloton_label', 'AERO PELOTON'),
('aero_peloton_value', '33.5 KM/J'),
('about_greeting', 'Halo! Aku Royyan.'),
('about_intro', 'Di aspal lari, aku mengejar podium Half Marathon. Di akhir pekan, aku pindah ke roadbike untuk melahap rute endurance jarak jauh.'),
('about_lari_title', 'Kenapa Berhenti di 21K? Karena Podium Butuh Kecepatan!'),
('about_lari_p1', 'Banyak yang tanya kapan naik ke Full Marathon, tapi bagiku Half Marathon (21K) adalah jarak paling pas: cukup jauh untuk menguji ketahanan mental, tapi tetap cukup pendek untuk lari hampir all-out dari kilometer pertama sampai garis finish.'),
('about_lari_p2', 'Setiap minggu aku disiplin menjalani kombinasi track interval, tempo run, dan Sunday long run 18–21 KM. Tujuannya jelas: memangkas detik demi detik untuk mengamankan posisi podium di kategori umur maupun open.'),
('about_roadbike_title', 'Dari Rute Flat 100+ KM Sampai Tanjakan Gradien Ekstrem'),
('about_roadbike_p1', 'Kalau sepatu lari lagi istirahat, gilirannya roadbike yang keluar garasi sebelum matahari terbit. Bersepeda jarak jauh mengajarkanku manajemen tenaga, hidrasi, dan kerja sama tim di dalam peloton.'),
('about_roadbike_p2', 'Sekali gowes akhir pekan biasanya tembus 100 hingga 168 KM lintas kota. Roadbike juga menjadi cross-training terbaik untuk membangun mesin aerobik tanpa membebani sendi lutut sebelum blok latihan 21K dimulai lagi.'),
('about_offscreen_title', 'Di Luar Jam Latihan'),
('about_offscreen_desc', 'Pemulihan, nutrisi, dan dokumentasi rute menjadi bagian pelengkap yang sama pentingnya. Tidur cukup, makan seimbang, serta mencatat kondisi tubuh membantu aku kembali kuat untuk sesi berikutnya.');

-- ------------------------------------------------------------
-- 2. Riwayat pendidikan awal (contoh data realistis)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `educations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `institution` VARCHAR(150) NOT NULL,
  `major_or_level` VARCHAR(150) NOT NULL,
  `period` VARCHAR(60) NOT NULL,
  `location` VARCHAR(120) NOT NULL DEFAULT '',
  `description` TEXT,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ID eksplisit membuat INSERT IGNORE aman saat migration dijalankan ulang.
INSERT IGNORE INTO `educations`
  (`id`, `institution`, `major_or_level`, `period`, `location`, `description`, `sort_order`)
VALUES
  (1, 'SMA Negeri 1 Magelang', 'Ilmu Pengetahuan Alam', '2018 - 2021', 'Magelang, Jawa Tengah', 'Aktif di klub atletik sekolah dan mulai rutin mengikuti latihan lari jarak menengah.', 1),
  (2, 'SMP Negeri 1 Magelang', 'Sekolah Menengah Pertama', '2015 - 2018', 'Magelang, Jawa Tengah', 'Mulai mengenal olahraga endurance melalui kegiatan ekstrakurikuler dan lomba antar sekolah.', 2),
  (3, 'SD Negeri 1 Magelang', 'Sekolah Dasar', '2007 - 2015', 'Magelang, Jawa Tengah', 'Dasar pembentukan kebiasaan aktif bergerak, bermain olahraga, dan berpartisipasi dalam kegiatan tim.', 3);
