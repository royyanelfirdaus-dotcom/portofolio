<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

/**
 * Escape string untuk output HTML yang aman dari XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format tanggal YYYY-MM-DD menjadi format ringkas Bahasa Indonesia.
 */
function formatTanggalIndo(?string $dateString): string
{
    if (empty($dateString)) {
        return '-';
    }

    $timestamp = strtotime($dateString);
    if ($timestamp === false) {
        return e($dateString);
    }

    $bulan = [
        1  => 'Jan', 2  => 'Feb', 3  => 'Mar', 4  => 'Apr',
        5  => 'Mei', 6  => 'Jun', 7  => 'Jul', 8  => 'Agu',
        9  => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $hari  = (int) date('d', $timestamp);
    $bln   = $bulan[(int) date('n', $timestamp)] ?? date('M', $timestamp);
    $tahun = date('Y', $timestamp);

    return sprintf('%02d %s %s', $hari, $bln, $tahun);
}

/**
 * Mengembalikan ikon SVG inline yang ringan sesuai key.
 */
function renderIcon(string $key): string
{
    $icons = [
        'timer' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M9 2h6"/></svg>',
        'route' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/></svg>',
        'trophy' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>',
        'flame' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>',
        'bike' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18.5" cy="17.5" r="3.5"/><circle cx="5.5" cy="17.5" r="3.5"/><circle cx="15" cy="5" r="1"/><path d="M12 17.5V14l-3-3 4-3 2 3h2"/></svg>',
        'zap' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
        'mountain' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m8 3 4 8 5-5 5 15H2L8 3z"/></svg>',
        'compass' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>',
        'strava' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M15.387 17.944l-2.089-4.116h-3.065L15.387 24l5.15-10.172h-3.066m-7.008-5.599l2.836 5.598h4.172L10.463 0l-7 13.828h4.169"/></svg>',
        'instagram' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>',
        'youtube' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3v6Z"/></svg>',
        'mail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
        'activity' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>',
    ];

    return $icons[$key] ?? $icons['activity'];
}

function getStatDisplay(
    array $stats,
    string $category,
    string $label,
    string $fallback,
    bool $includeUnit = true
): string {
    foreach ($stats as $stat) {
        if ($stat['category'] !== $category || $stat['label'] !== $label) {
            continue;
        }

        $value = (string) $stat['value'];
        $unit = trim((string) ($stat['unit'] ?? ''));

        return $includeUnit && $unit !== '' ? $value . ' ' . $unit : $value;
    }

    return $fallback;
}

function fetchRows(PDO $pdo, string $sql): array
{
    $statement = $pdo->prepare($sql);
    $statement->execute();

    return $statement->fetchAll();
}

$siteSettingsDefaults = [
    'profile_photo_url' => 'assets/img/profile-royyan.svg',
    'hero_badge' => '21K Podium Chaser • Roadbike Endurance',
    'hero_title' => 'Gaspol di 21K, Menjelajah di Atas Roadbike.',
    'hero_subtitle' => 'Halo! Aku Royyan. Di aspal lari, aku fokus memburu podium Half Marathon (jarak terjauhku 21,1 KM—tajam, cepat, dan penuh strategi). Di akhir pekan, aku pindah ke dropbar roadbike buat melahap ratusan kilometer rute endurance.',
    'pb_chip_label' => 'PB 21K',
    'pb_chip_value' => '01:26:45',
    'aero_peloton_label' => 'AERO PELOTON',
    'aero_peloton_value' => '33.5 KM/J',
    'about_greeting' => 'Halo! Aku Royyan.',
    'about_intro' => 'Di aspal lari, aku mengejar podium Half Marathon. Di akhir pekan, aku pindah ke roadbike untuk melahap rute endurance jarak jauh.',
    'about_lari_title' => 'Kenapa Berhenti di 21K? Karena Podium Butuh Kecepatan!',
    'about_lari_p1' => 'Banyak yang tanya kapan naik ke Full Marathon, tapi bagiku Half Marathon (21K) adalah jarak paling pas: cukup jauh untuk menguji ketahanan mental, tapi tetap cukup pendek untuk lari hampir all-out dari kilometer pertama sampai garis finish.',
    'about_lari_p2' => 'Setiap minggu aku disiplin menjalani kombinasi track interval, tempo run, dan Sunday long run 18–21 KM. Tujuannya jelas: memangkas detik demi detik untuk mengamankan posisi podium di kategori umur maupun open.',
    'about_roadbike_title' => 'Dari Rute Flat 100+ KM Sampai Tanjakan Gradien Ekstrem',
    'about_roadbike_p1' => 'Kalau sepatu lari lagi istirahat, gilirannya roadbike yang keluar garasi sebelum matahari terbit. Bersepeda jarak jauh mengajarkanku manajemen tenaga, hidrasi, dan kerja sama tim di dalam peloton.',
    'about_roadbike_p2' => 'Sekali gowes akhir pekan biasanya tembus 100 hingga 168 KM lintas kota. Roadbike juga menjadi cross-training terbaik untuk membangun mesin aerobik tanpa membebani sendi lutut sebelum blok latihan 21K dimulai lagi.',
    'about_offscreen_title' => 'Di Luar Jam Latihan',
    'about_offscreen_desc' => 'Pemulihan, nutrisi, dan dokumentasi rute menjadi bagian pelengkap yang sama pentingnya. Tidur cukup, makan seimbang, serta mencatat kondisi tubuh membantu aku kembali kuat untuk sesi berikutnya.',
];

function getSetting(array $settings, string $key, string $fallback): string
{
    if (!array_key_exists($key, $settings)) {
        return $fallback;
    }

    $value = (string) $settings[$key];
    return $value !== '' ? $value : $fallback;
}

$siteSettings = $siteSettingsDefaults;
$stats = [];
$milestones = [];
$galleryItems = [];
$familyMembers = [];
$socialLinks = [];
$educations = [];
$queryError = null;

if ($pdo instanceof PDO) {
    try {
        $settingsRows = fetchRows(
            $pdo,
            'SELECT setting_key, setting_value
             FROM site_settings'
        );

        foreach ($settingsRows as $setting) {
            $siteSettings[(string) $setting['setting_key']] = (string) $setting['setting_value'];
        }
    } catch (PDOException $e) {
        error_log('[Royyan Web] Query site_settings gagal: ' . $e->getMessage());
        $queryError = 'Tabel database belum lengkap. Silakan impor migration_v2.sql.';
    }

    try {
        $educations = fetchRows(
            $pdo,
            'SELECT id, institution, major_or_level, period, location, description, sort_order
             FROM educations
             ORDER BY sort_order ASC, id ASC'
        );
    } catch (PDOException $e) {
        error_log('[Royyan Web] Query educations gagal: ' . $e->getMessage());
        $queryError = 'Tabel database belum lengkap. Silakan impor migration_v2.sql.';
    }

    try {
        $stats = fetchRows(
            $pdo,
            'SELECT id, category, label, value, unit, description, icon, sort_order
             FROM stats
             ORDER BY sort_order ASC, id ASC'
        );

        $milestones = fetchRows(
            $pdo,
            'SELECT id, category, event_name, event_date, location, distance, achievement, notes, is_podium
             FROM milestones
             ORDER BY event_date DESC, id DESC'
        );

        $galleryItems = fetchRows(
            $pdo,
            'SELECT id, title, category, image_url, caption, event_date
             FROM gallery
             ORDER BY event_date DESC, id DESC'
        );

        $familyMembers = fetchRows(
            $pdo,
            'SELECT id, name, role, support_quote, avatar_url, sort_order
             FROM family_members
             ORDER BY sort_order ASC, id ASC'
        );

        $socialLinks = fetchRows(
            $pdo,
            'SELECT id, platform, username, url, icon_key, sort_order
             FROM social_links
             ORDER BY sort_order ASC, id ASC'
        );
    } catch (PDOException $e) {
        error_log('[Royyan Web] Query gagal: ' . $e->getMessage());
        $queryError = 'Tabel database belum lengkap. Silakan impor ulang file database.sql.';
    }
}

$alertMessage = $dbConnectionError ?? $queryError;
$heroRunDistance = getStatDisplay($stats, 'lari', 'Jarak Terjauh', '21.1 KM');
$heroBikeDistance = getStatDisplay($stats, 'roadbike', 'Longest Single Ride', '168 KM');
$heroPodiumTarget = getStatDisplay($stats, 'lari', 'Target Podium 2027', 'Top 3', false);
$heroRunPersonalBest = getSetting($siteSettings, 'pb_chip_value', '01:26:45');
$heroBikeSpeed = getSetting($siteSettings, 'aero_peloton_value', '33.5 KM/J');
$pbChipLabel = getSetting($siteSettings, 'pb_chip_label', 'PB 21K');
$aeroPelotonLabel = getSetting($siteSettings, 'aero_peloton_label', 'AERO PELOTON');
$heroBadge = getSetting($siteSettings, 'hero_badge', '21K Podium Chaser • Roadbike Endurance');
$heroTitle = getSetting($siteSettings, 'hero_title', 'Gaspol di 21K, Menjelajah di Atas Roadbike.');
$heroSubtitle = getSetting($siteSettings, 'hero_subtitle', 'Halo! Aku Royyan.');
$profilePhotoUrl = getSetting($siteSettings, 'profile_photo_url', 'assets/img/profile-royyan.svg');
$aboutGreeting = getSetting($siteSettings, 'about_greeting', 'Halo! Aku Royyan.');
$aboutIntro = getSetting($siteSettings, 'about_intro', 'Pelari 21K pengejar podium dan pesepeda roadbike jarak jauh.');
$aboutLariTitle = getSetting($siteSettings, 'about_lari_title', 'Fokus Lari 21K');
$aboutLariP1 = getSetting($siteSettings, 'about_lari_p1', 'Latihan lari terstruktur untuk mengejar podium Half Marathon.');
$aboutLariP2 = getSetting($siteSettings, 'about_lari_p2', 'Interval, tempo run, dan long run menjadi rutinitas mingguan.');
$aboutRoadbikeTitle = getSetting($siteSettings, 'about_roadbike_title', 'Roadbike Jarak Jauh');
$aboutRoadbikeP1 = getSetting($siteSettings, 'about_roadbike_p1', 'Roadbike membangun daya tahan dan manajemen tenaga.');
$aboutRoadbikeP2 = getSetting($siteSettings, 'about_roadbike_p2', 'Rute akhir pekan menjadi cross-training untuk lari 21K.');
$aboutOffscreenTitle = getSetting($siteSettings, 'about_offscreen_title', 'Di Luar Jam Latihan');
$aboutOffscreenDesc = getSetting($siteSettings, 'about_offscreen_desc', 'Pemulihan, nutrisi, dan dokumentasi rute melengkapi rutinitas latihan.');

// Cari link Strava untuk tombol CTA utama bila tersedia
$stravaUrl = '#footer';
foreach ($socialLinks as $link) {
    if (strtolower($link['icon_key']) === 'strava') {
        $stravaUrl = $link['url'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Royyan — 21K Podium Chaser &amp; Roadbike Endurance</title>
  <meta name="description" content="Website personal Royyan: pelari pengejar podium jarak maksimal 21K Half Marathon dan pesepeda roadbike jarak jauh.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/main.js" defer></script>
  <script type="module" src="assets/js/three-scene.js"></script>
</head>
<body>

  <!-- Navbar Minimalis -->
  <header class="navbar" id="top">
    <div class="container navbar-inner">
      <a href="#top" class="brand" aria-label="Beranda Royyan">
        <span class="brand-dot" aria-hidden="true"></span>
        <span class="brand-text">ROYYAN<span class="gradient-text">.</span></span>
      </a>

      <button
        class="nav-toggle"
        id="navToggle"
        type="button"
        aria-label="Buka menu navigasi"
        aria-expanded="false"
        aria-controls="navMenu"
      >
        <span></span>
        <span></span>
        <span></span>
      </button>

      <nav class="nav-menu" id="navMenu" aria-label="Navigasi utama">
        <a href="#tentang" class="nav-link">Tentang</a>
        <a href="#statistik" class="nav-link">Statistik &amp; Milestones</a>
        <a href="#pendidikan" class="nav-link">Pendidikan</a>
        <a href="#galeri" class="nav-link">Galeri</a>
        <a href="#keluarga" class="nav-link">Keluarga</a>
        <a href="<?= e($stravaUrl) ?>" class="btn btn-sm btn-gradient nav-cta" target="_blank" rel="noopener noreferrer">
          Strava Log
        </a>
      </nav>
    </div>
  </header>

  <?php if ($alertMessage !== null): ?>
    <div class="container">
      <div class="db-alert" role="alert">
        <strong>Info Setup Database:</strong> <?= e($alertMessage) ?>
      </div>
    </div>
  <?php endif; ?>

  <main>
    <!-- Hero Section + Container Three.js -->
    <section class="hero" aria-label="Perkenalan Royyan">
      <div class="container hero-grid">
        <div class="hero-content">
          <div class="hero-badge">
            <span class="pulse-dot" aria-hidden="true"></span>
            <?= e($heroBadge) ?>
          </div>

          <h1 class="hero-title">
            <?= e($heroTitle) ?>
          </h1>

          <p class="hero-subtitle">
            <?= e($heroSubtitle) ?>
          </p>

          <div class="hero-actions">
            <a href="#tentang" class="btn btn-gradient">Kenali Perjalananku</a>
            <a href="#statistik" class="btn btn-outline">Lihat Statistik &amp; Race</a>
          </div>

          <div class="hero-mini-metrics" aria-label="Ringkasan pencapaian">
            <div class="mini-metric">
              <span class="mini-value"><?= e($heroRunDistance) ?></span>
              <span class="mini-label">Max Jarak Lari</span>
            </div>
            <div class="mini-divider" aria-hidden="true"></div>
            <div class="mini-metric">
              <span class="mini-value"><?= e($heroBikeDistance) ?></span>
              <span class="mini-label">Longest Roadbike</span>
            </div>
            <div class="mini-divider" aria-hidden="true"></div>
            <div class="mini-metric">
              <span class="mini-value"><?= e($heroPodiumTarget) ?></span>
              <span class="mini-label">Target Podium 21K</span>
            </div>
          </div>
        </div>

        <!-- Container Khusus Canvas Three.js -->
        <div class="hero-visual">
          <div id="hero-canvas-container" class="three-container" aria-label="Visualisasi 3D interaktif ritme lari dan roadbike">
            <canvas id="hero-three-canvas"></canvas>
            <div class="canvas-chip canvas-chip-top">
              <span class="chip-dot"></span>
              <?= e($pbChipLabel) ?> • <?= e($heroRunPersonalBest) ?>
            </div>
            <div class="canvas-chip canvas-chip-bottom">
              <span class="chip-label"><?= e($aeroPelotonLabel) ?></span>
              <strong><?= e($heroBikeSpeed) ?></strong>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- About Me dengan Interactive Mode Switch -->
    <section id="tentang" class="section section-alt">
      <div class="container">
        <div class="section-header centered">
          <span class="section-eyebrow">About Me</span>
          <h2 class="section-title">Dua Dunia, Satu <span class="gradient-text">Ritme Juara</span></h2>
          <p class="section-desc">
            Pilih mode di bawah ini buat ngintip bagaimana aku membagi fokus antara kecepatan di lintasan 21K dan daya tahan di rute roadbike jarak jauh.
          </p>
        </div>

        <div class="about-profile-layout">
          <figure class="profile-photo-card">
            <div class="profile-photo-frame">
              <img
                src="<?= e($profilePhotoUrl) ?>"
                alt="Foto profil Royyan"
                width="520"
                height="620"
              >
            </div>
            <figcaption>Royyan • Lari 21K &amp; Roadbike</figcaption>
          </figure>

          <div class="profile-story">
            <span class="section-eyebrow">Perkenalan</span>
            <h3><?= e($aboutGreeting) ?></h3>
            <p><?= e($aboutIntro) ?></p>

            <div class="offscreen-card">
              <span class="offscreen-icon" aria-hidden="true">↗</span>
              <div>
                <h4><?= e($aboutOffscreenTitle) ?></h4>
                <p><?= e($aboutOffscreenDesc) ?></p>
              </div>
            </div>
          </div>
        </div>

        <div class="mode-switch-wrapper">
          <div class="mode-switch" role="tablist" aria-label="Pilih mode profil Royyan">
            <button
              type="button"
              class="mode-btn is-active"
              role="tab"
              aria-selected="true"
              aria-controls="panel-lari"
              id="tab-lari"
              data-mode="lari"
            >
              <span class="mode-icon"><?= renderIcon('trophy') ?></span>
              Lari (21K &amp; Podium)
            </button>
            <button
              type="button"
              class="mode-btn"
              role="tab"
              aria-selected="false"
              aria-controls="panel-roadbike"
              id="tab-roadbike"
              data-mode="roadbike"
            >
              <span class="mode-icon"><?= renderIcon('bike') ?></span>
              Sepeda (Roadbike)
            </button>
          </div>
        </div>

        <div class="about-panels">
          <!-- Panel Lari -->
          <article
            id="panel-lari"
            class="about-card is-active"
            role="tabpanel"
            aria-labelledby="tab-lari"
            data-panel="lari"
          >
            <div class="about-card-main">
              <span class="category-pill pill-warm">Fokus Lari • Maksimal 21.1 KM</span>
              <h3><?= e($aboutLariTitle) ?></h3>
              <p><?= e($aboutLariP1) ?></p>
              <p><?= e($aboutLariP2) ?></p>
            </div>
            <div class="about-card-pillars">
              <div class="pillar-item">
                <h4>Target Terdekat</h4>
                <p>Konsisten tembus sub-1:25 untuk 21.1 KM dan naik podium di 3 race besar tahun depan.</p>
              </div>
              <div class="pillar-item">
                <h4>Menu Favorit</h4>
                <p>6×1000m interval subuh &amp; negative split di 5 KM terakhir saat race day.</p>
              </div>
              <div class="pillar-item">
                <h4>Filosofi Aspal</h4>
                <p>Pace boleh kencang, tapi form lari dan kontrol napas harus tetap tenang.</p>
              </div>
            </div>
          </article>

          <!-- Panel Roadbike -->
          <article
            id="panel-roadbike"
            class="about-card"
            role="tabpanel"
            aria-labelledby="tab-roadbike"
            data-panel="roadbike"
            hidden
          >
            <div class="about-card-main">
              <span class="category-pill pill-warm">Fokus Sepeda • Long Distance Roadbike</span>
              <h3><?= e($aboutRoadbikeTitle) ?></h3>
              <p><?= e($aboutRoadbikeP1) ?></p>
              <p><?= e($aboutRoadbikeP2) ?></p>
            </div>
            <div class="about-card-pillars">
              <div class="pillar-item">
                <h4>Zona Nyaman</h4>
                <p>Cruising peloton di kecepatan 32–35 KM/jam dan menjaga cadence tetap halus di tanjakan.</p>
              </div>
              <div class="pillar-item">
                <h4>Rute Impian</h4>
                <p>Menyelesaikan Gran Fondo 200 KM dengan total elevasi di atas 2.500 meter.</p>
              </div>
              <div class="pillar-item">
                <h4>Aturan Wajib</h4>
                <p>Safety first di jalan raya, lampu belakang nyala, dan wajib mampir ngopi bareng tim.</p>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- Statistik & Milestones -->
    <section id="statistik" class="section">
      <div class="container">
        <div class="section-header split">
          <div>
            <span class="section-eyebrow">Data &amp; Progress</span>
            <h2 class="section-title">Statistik &amp; <span class="gradient-text">Milestones</span></h2>
          </div>
          <div class="filter-group" id="statsFilterGroup" role="group" aria-label="Filter statistik dan milestones">
            <button type="button" class="filter-btn is-active" data-stats-filter="all">Semua</button>
            <button type="button" class="filter-btn" data-stats-filter="lari">Lari 21K</button>
            <button type="button" class="filter-btn" data-stats-filter="roadbike">Roadbike</button>
            <button type="button" class="filter-btn" data-stats-filter="podium">Khusus Podium</button>
          </div>
        </div>

        <!-- Grid Kartu Statistik -->
        <?php if (!empty($stats)): ?>
          <div class="stats-grid" id="statsGrid">
            <?php foreach ($stats as $stat): ?>
              <article
                class="stat-card"
                data-category="<?= e($stat['category']) ?>"
              >
                <div class="stat-top">
                  <span class="stat-icon"><?= renderIcon($stat['icon']) ?></span>
                  <span class="badge-cat badge-<?= e($stat['category']) ?>">
                    <?= $stat['category'] === 'lari' ? 'Lari 21K' : 'Roadbike' ?>
                  </span>
                </div>
                <div class="stat-number">
                  <?php
                    $counterValue = (string) $stat['value'];
                    $groupedCounter = preg_match('/^(\d{1,3})\.(\d{3})(\+?)$/D', $counterValue, $groupedMatch) === 1;
                    $isCounterValue = $groupedCounter || preg_match('/^\d+(?:\.\d)?$/D', $counterValue) === 1;
                    $counterTarget = $groupedCounter
                        ? $groupedMatch[1] . $groupedMatch[2]
                        : $counterValue;
                    $counterSuffix = $groupedCounter ? $groupedMatch[3] : '';
                    $counterDecimals = !$groupedCounter && strpos($counterValue, '.') !== false
                        ? strlen(substr($counterValue, strpos($counterValue, '.') + 1))
                        : 0;
                  ?>
                  <span
                    class="stat-value"
                    <?php if ($isCounterValue): ?>
                      data-counter="<?= e($counterTarget) ?>"
                      data-decimals="<?= (int) $counterDecimals ?>"
                      data-grouped="<?= $groupedCounter ? 'true' : 'false' ?>"
                      data-suffix="<?= e($counterSuffix) ?>"
                      aria-label="<?= e($counterValue) ?>"
                    <?php endif; ?>
                  ><?= e($stat['value']) ?></span>
                  <?php if (!empty($stat['unit'])): ?>
                    <span class="stat-unit"><?= e($stat['unit']) ?></span>
                  <?php endif; ?>
                </div>
                <h3 class="stat-label"><?= e($stat['label']) ?></h3>
                <p class="stat-desc"><?= e($stat['description']) ?></p>
                <button
                  type="button"
                  class="detail-btn"
                  data-detail-type="stat"
                  data-detail-title="<?= e($stat['label']) ?>"
                  data-detail-category="<?= $stat['category'] === 'lari' ? 'Lari 21K' : 'Roadbike' ?>"
                  data-detail-value="<?= e($stat['value']) ?>"
                  data-detail-unit="<?= e($stat['unit']) ?>"
                  data-detail-description="<?= e($stat['description']) ?>"
                  aria-haspopup="dialog"
                >
                  Detail
                </button>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="empty-state">Belum ada data statistik yang tersedia.</p>
        <?php endif; ?>

        <!-- Riwayat Milestones -->
        <div class="subsection-header">
          <h3>Jejak Event &amp; Pencapaian</h3>
          <p>Catatan race 21K dan rute roadbike yang paling membekas sejauh ini.</p>
        </div>

        <?php if (!empty($milestones)): ?>
          <div class="milestones-grid" id="milestonesGrid">
            <?php foreach ($milestones as $item): ?>
              <article
                class="milestone-card <?= (int) $item['is_podium'] === 1 ? 'is-podium' : '' ?>"
                data-category="<?= e($item['category']) ?>"
                data-podium="<?= (int) $item['is_podium'] === 1 ? 'true' : 'false' ?>"
              >
                <div class="milestone-meta">
                  <span class="badge-cat badge-<?= e($item['category']) ?>">
                    <?= $item['category'] === 'lari' ? 'Lari' : 'Roadbike' ?>
                  </span>
                  <?php if ((int) $item['is_podium'] === 1): ?>
                    <span class="podium-badge">Podium Finish</span>
                  <?php endif; ?>
                  <span class="milestone-date"><?= e(formatTanggalIndo($item['event_date'])) ?></span>
                </div>

                <h4 class="milestone-title"><?= e($item['event_name']) ?></h4>

                <div class="milestone-specs">
                  <span><strong>Jarak:</strong> <?= e($item['distance']) ?></span>
                  <span><strong>Lokasi:</strong> <?= e($item['location']) ?></span>
                </div>

                <div class="milestone-achievement">
                  <?= e($item['achievement']) ?>
                </div>

                <?php if (!empty($item['notes'])): ?>
                  <p class="milestone-notes"><?= e($item['notes']) ?></p>
                <?php endif; ?>

                <button
                  type="button"
                  class="detail-btn"
                  data-detail-type="milestone"
                  data-detail-title="<?= e($item['event_name']) ?>"
                  data-detail-category="<?= $item['category'] === 'lari' ? 'Lari 21K' : 'Roadbike' ?>"
                  data-detail-date="<?= e(formatTanggalIndo($item['event_date'])) ?>"
                  data-detail-location="<?= e($item['location']) ?>"
                  data-detail-distance="<?= e($item['distance']) ?>"
                  data-detail-achievement="<?= e($item['achievement']) ?>"
                  data-detail-notes="<?= e($item['notes']) ?>"
                  data-detail-podium="<?= (int) $item['is_podium'] === 1 ? 'Ya' : 'Tidak' ?>"
                  aria-haspopup="dialog"
                >
                  Detail
                </button>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="empty-state">Belum ada catatan milestones yang tersimpan.</p>
        <?php endif; ?>
      </div>
    </section>

    <!-- Riwayat Pendidikan -->
    <section id="pendidikan" class="section section-alt">
      <div class="container">
        <div class="section-header centered">
          <span class="section-eyebrow">Riwayat Pendidikan</span>
          <h2 class="section-title">Fondasi Belajar, <span class="gradient-text">Disiplin &amp; Perkembangan</span></h2>
          <p class="section-desc">
            Jejak pendidikan yang membentuk kebiasaan belajar, disiplin, dan semangat untuk terus berkembang.
          </p>
        </div>

        <?php if (!empty($educations)): ?>
          <div class="education-timeline">
            <?php foreach ($educations as $education): ?>
              <article class="education-card">
                <span class="education-dot" aria-hidden="true"></span>
                <div class="education-content">
                  <div class="education-meta">
                    <span class="education-period"><?= e($education['period']) ?></span>
                    <?php if (!empty($education['location'])): ?>
                      <span class="education-location"><?= e($education['location']) ?></span>
                    <?php endif; ?>
                  </div>
                  <h3><?= e($education['institution']) ?></h3>
                  <p class="education-major"><?= e($education['major_or_level']) ?></p>
                  <?php if (!empty($education['description'])): ?>
                    <p class="education-description"><?= e($education['description']) ?></p>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="empty-state">Riwayat pendidikan belum tersedia.</p>
        <?php endif; ?>
      </div>
    </section>

    <!-- Galeri Foto dengan Filter Kategori -->
    <section id="galeri" class="section section-alt">
      <div class="container">
        <div class="section-header split">
          <div>
            <span class="section-eyebrow">Galeri Aktivitas</span>
            <h2 class="section-title">Momen di <span class="gradient-text">Lintasan &amp; Jalanan</span></h2>
          </div>

          <div class="filter-group" id="galleryFilterGroup" role="group" aria-label="Filter galeri foto">
            <button type="button" class="filter-btn is-active" data-gallery-filter="all">Semua</button>
            <button type="button" class="filter-btn" data-gallery-filter="lari">Lari</button>
            <button type="button" class="filter-btn" data-gallery-filter="roadbike">Roadbike</button>
          </div>
        </div>

        <?php if (!empty($galleryItems)): ?>
          <div class="gallery-grid" id="galleryGrid">
            <?php foreach ($galleryItems as $photo): ?>
              <figure class="gallery-card" data-category="<?= e($photo['category']) ?>">
                <div class="gallery-media">
                  <img
                    src="<?= e($photo['image_url']) ?>"
                    alt="<?= e($photo['title']) ?>"
                    loading="lazy"
                  >
                  <span class="gallery-tag">
                    <?= $photo['category'] === 'lari' ? 'Lari' : 'Roadbike' ?>
                  </span>
                </div>
                <figcaption class="gallery-body">
                  <div class="gallery-date"><?= e(formatTanggalIndo($photo['event_date'])) ?></div>
                  <h3 class="gallery-title"><?= e($photo['title']) ?></h3>
                  <p class="gallery-caption"><?= e($photo['caption']) ?></p>
                </figcaption>
              </figure>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="empty-state">Belum ada foto kegiatan di galeri.</p>
        <?php endif; ?>
      </div>
    </section>

    <dialog class="gallery-lightbox" id="galleryLightbox" aria-label="Pratinjau foto galeri">
      <button class="lightbox-close" type="button" aria-label="Tutup foto">&times;</button>
      <img class="lightbox-image" src="" alt="">
      <p class="lightbox-caption"></p>
    </dialog>

    <dialog class="detail-dialog" id="detailDialog" aria-labelledby="detailDialogTitle">
      <div class="detail-dialog-shell">
        <button class="detail-dialog-close" type="button" aria-label="Tutup detail">&times;</button>
        <span class="section-eyebrow">Informasi Lengkap</span>
        <h2 id="detailDialogTitle" class="detail-dialog-title"></h2>
        <div class="detail-dialog-grid"></div>
        <p class="detail-dialog-note"></p>
      </div>
    </dialog>

    <!-- Anggota Keluarga -->
    <section id="keluarga" class="section">
      <div class="container">
        <div class="section-header centered">
          <span class="section-eyebrow">Support System #1</span>
          <h2 class="section-title">Di Balik Setiap <span class="gradient-text">Garis Finish</span></h2>
          <p class="section-desc">
            Latihan sekeras apa pun nggak akan terasa lengkap tanpa doa, sorakan di pinggir jalan, dan dukungan keluarga di rumah.
          </p>
        </div>

        <?php if (!empty($familyMembers)): ?>
          <div class="family-grid">
            <?php foreach ($familyMembers as $member): ?>
              <article class="family-card">
                <div class="family-header">
                  <div class="family-avatar">
                    <?php if (!empty($member['avatar_url'])): ?>
                      <img
                        src="<?= e($member['avatar_url']) ?>"
                        alt="Foto <?= e($member['name']) ?>"
                        loading="lazy"
                      >
                    <?php else: ?>
                      <span><?= e(mb_substr($member['name'], 0, 1)) ?></span>
                    <?php endif; ?>
                  </div>
                  <div>
                    <h3 class="family-name"><?= e($member['name']) ?></h3>
                    <span class="family-role"><?= e($member['role']) ?></span>
                  </div>
                </div>
                <blockquote class="family-quote">
                  “<?= e($member['support_quote']) ?>”
                </blockquote>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="empty-state">Data anggota keluarga belum diisi.</p>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <!-- Footer & Link Sosial Media -->
  <footer id="footer" class="footer">
    <div class="container">
      <div class="footer-top">
        <div class="footer-brand">
          <a href="#top" class="brand">
            <span class="brand-dot" aria-hidden="true"></span>
            <span class="brand-text">ROYYAN<span class="gradient-text">.</span></span>
          </a>
          <p class="footer-tagline">
            Berlari kencang mengejar podium 21K, mengayuh jauh menikmati setiap kilometer jalanan. Yuk terhubung dan tukar jadwal latihan!
          </p>
        </div>

        <div class="footer-socials">
          <h3 class="footer-heading">Temukan Aku di</h3>
          <?php if (!empty($socialLinks)): ?>
            <div class="social-list">
              <?php foreach ($socialLinks as $social): ?>
                <a
                  href="<?= e($social['url']) ?>"
                  class="social-pill"
                  target="_blank"
                  rel="noopener noreferrer"
                >
                  <span class="social-icon"><?= renderIcon($social['icon_key']) ?></span>
                  <span class="social-meta">
                    <strong><?= e($social['platform']) ?></strong>
                    <small><?= e($social['username']) ?></small>
                  </span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="empty-state">Belum ada link sosial media.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> Royyan Personal Page. Dibuat dengan semangat 21K &amp; Long Ride.</p>
        <a href="#top" class="back-to-top">Kembali ke atas &uarr;</a>
      </div>
    </div>
  </footer>

</body>
</html>
