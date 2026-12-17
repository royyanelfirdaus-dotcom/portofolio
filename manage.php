<?php
declare(strict_types=1);

$manageConfig = require __DIR__ . '/config/manage.php';
require_once __DIR__ . '/config/db.php';

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Strict',
    'path' => '/',
]);
session_start();

function manageEscape(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function managePost(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function manageRedirect(string $query = '', string $notice = '', bool $isError = false): void
{
    if ($notice !== '') {
        $_SESSION['manage_notice'] = $notice;
        $_SESSION['manage_notice_type'] = $isError ? 'error' : 'success';
    }

    header('Location: manage.php' . $query, true, 303);
    exit;
}

function verifyManageCsrf(): void
{
    $submittedToken = managePost('csrf_token');
    $sessionToken = $_SESSION['manage_csrf'] ?? '';

    if (!is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        throw new RuntimeException('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function requireManageValue(string $value, string $label): string
{
    if ($value === '') {
        throw new InvalidArgumentException($label . ' wajib diisi.');
    }

    return $value;
}

function validManageDate(string $date, string $label, bool $optional = false): ?string
{
    if ($optional && $date === '') {
        return null;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
        throw new InvalidArgumentException($label . ' harus menggunakan format tanggal yang valid.');
    }

    return $date;
}

function validateManageCategory(string $category): string
{
    if (!in_array($category, ['lari', 'roadbike'], true)) {
        throw new InvalidArgumentException('Pilih kategori lari atau roadbike.');
    }

    return $category;
}

function validateManageId(string $value, string $label): ?int
{
    if ($value === '') {
        return null;
    }

    $id = filter_var($value, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        throw new InvalidArgumentException($label . ' tidak valid.');
    }

    return $id;
}

function validateManageSort(string $value): int
{
    if ($value === '') {
        return 0;
    }

    $sortOrder = filter_var($value, FILTER_VALIDATE_INT);
    if ($sortOrder === false) {
        throw new InvalidArgumentException('Urutan harus berupa angka bulat.');
    }

    return $sortOrder;
}

function validateManageUrl(string $url, string $label): string
{
    $url = requireManageValue($url, $label);

    if (str_starts_with($url, 'mailto:')) {
        $email = substr($url, 7);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            return $url;
        }
    }

    $scheme = parse_url($url, PHP_URL_SCHEME);
    if (
        filter_var($url, FILTER_VALIDATE_URL) === false
        || !in_array($scheme, ['http', 'https'], true)
    ) {
        throw new InvalidArgumentException($label . ' harus berupa URL http(s) atau mailto yang valid.');
    }

    return $url;
}

function validateManageMediaUrl(string $url, string $label): ?string
{
    if ($url === '') {
        return null;
    }

    if (
        !str_contains($url, '..')
        && preg_match('/\Aassets\/(?:[A-Za-z0-9_-]+\/)*[A-Za-z0-9_.-]+\z/D', $url) === 1
    ) {
        return $url;
    }

    $scheme = parse_url($url, PHP_URL_SCHEME);
    if (
        filter_var($url, FILTER_VALIDATE_URL) === false
        || !in_array($scheme, ['http', 'https'], true)
    ) {
        throw new InvalidArgumentException($label . ' harus berupa URL http(s) atau path assets yang valid.');
    }

    return $url;
}

function validateManageIcon(string $icon): string
{
    $allowedIcons = [
        'activity', 'timer', 'route', 'trophy', 'flame', 'bike', 'zap',
        'mountain', 'compass', 'strava', 'instagram', 'youtube', 'mail',
    ];

    return in_array($icon, $allowedIcons, true) ? $icon : 'activity';
}

function storeManageUpload(array $file, bool $optional = false): ?string
{
    if (!isset($file['error'])) {
        if ($optional) {
            return null;
        }
        throw new InvalidArgumentException('Pilih file gambar yang ingin diunggah.');
    }

    if (!is_int($file['error'])) {
        throw new InvalidArgumentException('Data upload gambar tidak valid.');
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE && $optional) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'Ukuran file melewati batas server.',
            UPLOAD_ERR_FORM_SIZE => 'Ukuran file melewati batas formulir.',
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Coba lagi.',
            UPLOAD_ERR_NO_FILE => 'Pilih file gambar terlebih dahulu.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara upload tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan file.',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh konfigurasi server.',
        ];

        throw new InvalidArgumentException($uploadErrors[$file['error']] ?? 'Upload gambar gagal.');
    }

    if (
        !isset($file['tmp_name'], $file['name'], $file['size'])
        || !is_string($file['tmp_name'])
        || !is_string($file['name'])
        || !is_numeric($file['size'])
    ) {
        throw new InvalidArgumentException('Data upload gambar tidak lengkap.');
    }

    if (!is_uploaded_file($file['tmp_name']) || (int) $file['size'] > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('File tidak valid atau ukurannya lebih dari 5 MB.');
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedTypes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    if (!isset($allowedTypes[$extension])) {
        throw new InvalidArgumentException('Format gambar harus JPG, PNG, atau WebP.');
    }

    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($fileInfo === false) {
        throw new RuntimeException('Server tidak dapat memeriksa tipe file gambar.');
    }

    $mimeType = finfo_file($fileInfo, $file['tmp_name']);
    finfo_close($fileInfo);

    if ($mimeType !== $allowedTypes[$extension] || @getimagesize($file['tmp_name']) === false) {
        throw new InvalidArgumentException('Isi file tidak cocok dengan format gambar yang diizinkan.');
    }

    $uploadDirectory = __DIR__ . '/assets/uploads';
    if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat. Periksa izin folder assets.');
    }

    $storedExtension = $extension === 'jpeg' ? 'jpg' : $extension;
    $fileName = bin2hex(random_bytes(16)) . '.' . $storedExtension;
    $destination = $uploadDirectory . '/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Gambar gagal disimpan ke folder upload.');
    }

    return 'assets/uploads/' . $fileName;
}

function isManagedUploadPath(string $path): bool
{
    return preg_match('/\Aassets\/uploads\/[A-Za-z0-9_-]+\.(?:jpg|png|webp)\z/D', $path) === 1;
}

function removeStoredUpload(string $path): void
{
    if (!isManagedUploadPath($path)) {
        return;
    }

    $file = __DIR__ . '/' . $path;
    if (is_file($file) && !unlink($file)) {
        error_log('[Royyan Manage] Gagal menghapus file upload: ' . $path);
    }
}

function managedUploadIsUsed(PDO $pdo, string $path): bool
{
    $queries = [
        'SELECT COUNT(*) FROM gallery WHERE image_url = :path',
        'SELECT COUNT(*) FROM family_members WHERE avatar_url = :path',
        "SELECT COUNT(*) FROM site_settings WHERE setting_key = 'profile_photo_url' AND setting_value = :path",
    ];

    foreach ($queries as $sql) {
        $statement = $pdo->prepare($sql);
        $statement->execute(['path' => $path]);
        if ((int) $statement->fetchColumn() > 0) {
            return true;
        }
    }

    return false;
}

function deleteManagedUploadIfUnused(PDO $pdo, string $path): void
{
    if (isManagedUploadPath($path) && !managedUploadIsUsed($pdo, $path)) {
        removeStoredUpload($path);
    }
}

function manageTabFromRequest(): string
{
    $tab = $_GET['tab'] ?? 'profile';
    $allowed = ['profile', 'education', 'stats', 'milestones', 'gallery', 'family', 'social'];
    return is_string($tab) && in_array($tab, $allowed, true) ? $tab : 'profile';
}

function manageSettingValue(array $settings, string $key, string $fallback): string
{
    if (!array_key_exists($key, $settings)) {
        return $fallback;
    }

    $value = (string) $settings[$key];
    return $value !== '' ? $value : $fallback;
}

$siteSettingsDefaults = [
    'profile_photo_url' => 'assets/img/profile-royyan.svg',
    'hero_badge' => '21K Podium Chaser • Roadbike Endurance',
    'hero_title' => 'Gaspol di 21K, Menjelajah di Atas Roadbike.',
    'hero_subtitle' => 'Halo! Aku Royyan.',
    'pb_chip_label' => 'PB 21K',
    'pb_chip_value' => '01:26:45',
    'aero_peloton_label' => 'AERO PELOTON',
    'aero_peloton_value' => '33.5 KM/J',
    'about_greeting' => 'Halo! Aku Royyan.',
    'about_intro' => 'Pelari 21K pengejar podium dan pesepeda roadbike jarak jauh.',
    'about_lari_title' => 'Fokus Lari 21K',
    'about_lari_p1' => 'Latihan lari terstruktur untuk mengejar podium Half Marathon.',
    'about_lari_p2' => 'Interval, tempo run, dan long run menjadi rutinitas mingguan.',
    'about_roadbike_title' => 'Roadbike Jarak Jauh',
    'about_roadbike_p1' => 'Roadbike membangun daya tahan dan manajemen tenaga.',
    'about_roadbike_p2' => 'Rute akhir pekan menjadi cross-training untuk lari 21K.',
    'about_offscreen_title' => 'Di Luar Jam Latihan',
    'about_offscreen_desc' => 'Pemulihan, nutrisi, dan dokumentasi rute melengkapi rutinitas latihan.',
];

if (!isset($_SESSION['manage_csrf'])) {
    $_SESSION['manage_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];
$notice = '';
$isAuthenticated = ($_SESSION['manage_authenticated'] ?? false) === true;
$passwordConfigured = $manageConfig['password'] !== '' && $manageConfig['password'] !== 'GANTI_PASSWORD_ADMIN';
$activeTab = manageTabFromRequest();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = managePost('action');
    $postedTab = managePost('tab');
    $allowedTabs = ['profile', 'education', 'stats', 'milestones', 'gallery', 'family', 'social'];
    $postedTab = in_array($postedTab, $allowedTabs, true) ? $postedTab : 'profile';

    try {
        verifyManageCsrf();

        if ($action === 'login') {
            $submittedPassword = managePost('password');
            if ($passwordConfigured && hash_equals($manageConfig['password'], $submittedPassword)) {
                session_regenerate_id(true);
                $_SESSION['manage_authenticated'] = true;
                $_SESSION['manage_csrf'] = bin2hex(random_bytes(32));
                manageRedirect('?tab=profile#profile-admin', 'Berhasil masuk ke dashboard.');
            }

            manageRedirect(
                '',
                $passwordConfigured
                    ? 'Password belum cocok.'
                    : 'Atur password terlebih dahulu di config/manage.php atau environment ROYYAN_MANAGE_PASSWORD.',
                true
            );
        } elseif (!$isAuthenticated) {
            http_response_code(403);
            throw new RuntimeException('Silakan masuk terlebih dahulu.');
        } elseif ($action === 'logout') {
            $_SESSION = [];
            session_destroy();
            manageRedirect();
        } elseif (!$pdo instanceof PDO) {
            throw new RuntimeException($dbConnectionError ?? 'Koneksi database belum tersedia.');
        } else {
            switch ($action) {
                case 'save_profile':
                    $settingLabels = [
                        'hero_badge' => 'Badge Hero',
                        'hero_title' => 'Judul Hero',
                        'hero_subtitle' => 'Subjudul Hero',
                        'pb_chip_label' => 'Label PB 21K',
                        'pb_chip_value' => 'Nilai PB 21K',
                        'aero_peloton_label' => 'Label Aero Peloton',
                        'aero_peloton_value' => 'Nilai Aero Peloton',
                        'about_greeting' => 'Sapaan About Me',
                        'about_intro' => 'Cerita singkat About Me',
                        'about_lari_title' => 'Judul panel lari',
                        'about_lari_p1' => 'Paragraf lari pertama',
                        'about_lari_p2' => 'Paragraf lari kedua',
                        'about_roadbike_title' => 'Judul panel roadbike',
                        'about_roadbike_p1' => 'Paragraf roadbike pertama',
                        'about_roadbike_p2' => 'Paragraf roadbike kedua',
                        'about_offscreen_title' => 'Judul di luar jam latihan',
                        'about_offscreen_desc' => 'Deskripsi di luar jam latihan',
                    ];
                    $settingsValues = [];
                    foreach ($settingLabels as $key => $label) {
                        $settingsValues[$key] = requireManageValue(managePost($key), $label);
                    }

                    $oldPhotoStatement = $pdo->prepare(
                        "SELECT setting_value FROM site_settings
                         WHERE setting_key = 'profile_photo_url'"
                    );
                    $oldPhotoStatement->execute();
                    $oldPhotoPath = $oldPhotoStatement->fetchColumn();
                    $oldPhotoPath = is_string($oldPhotoPath) && $oldPhotoPath !== ''
                        ? $oldPhotoPath
                        : $siteSettingsDefaults['profile_photo_url'];

                    $newPhotoPath = storeManageUpload($_FILES['profile_photo'] ?? [], true);
                    $settingsValues['profile_photo_url'] = $newPhotoPath ?? $oldPhotoPath;

                    try {
                        $pdo->beginTransaction();
                        $statement = $pdo->prepare(
                            'INSERT INTO site_settings (setting_key, setting_value)
                             VALUES (:setting_key, :setting_value)
                             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
                        );
                        foreach ($settingsValues as $key => $value) {
                            $statement->execute([
                                'setting_key' => $key,
                                'setting_value' => $value,
                            ]);
                        }
                        $pdo->commit();
                    } catch (PDOException $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        if ($newPhotoPath !== null) {
                            removeStoredUpload($newPhotoPath);
                        }
                        throw $e;
                    }

                    if ($newPhotoPath !== null && $newPhotoPath !== $oldPhotoPath) {
                        deleteManagedUploadIfUnused($pdo, $oldPhotoPath);
                    }

                    manageRedirect(
                        '?tab=profile#profile-admin',
                        'Profil, Hero, dan About Me berhasil diperbarui.'
                    );
                    break;

                case 'save_education':
                    $id = validateManageId(managePost('id'), 'ID pendidikan');
                    $institution = requireManageValue(managePost('institution'), 'Institusi');
                    $majorOrLevel = requireManageValue(managePost('major_or_level'), 'Jurusan atau jenjang');
                    $period = requireManageValue(managePost('period'), 'Periode');
                    $location = managePost('location');
                    $description = managePost('description');
                    $sortOrder = validateManageSort(managePost('sort_order'));

                    if ($id === null) {
                        $statement = $pdo->prepare(
                            'INSERT INTO educations
                             (institution, major_or_level, period, location, description, sort_order)
                             VALUES (:institution, :major_or_level, :period, :location, :description, :sort_order)'
                        );
                    } else {
                        $statement = $pdo->prepare(
                            'UPDATE educations
                             SET institution = :institution, major_or_level = :major_or_level,
                                 period = :period, location = :location, description = :description,
                                 sort_order = :sort_order
                             WHERE id = :id'
                        );
                    }

                    $parameters = [
                        'institution' => $institution,
                        'major_or_level' => $majorOrLevel,
                        'period' => $period,
                        'location' => $location,
                        'description' => $description !== '' ? $description : null,
                        'sort_order' => $sortOrder,
                    ];
                    if ($id !== null) {
                        $parameters['id'] = $id;
                    }
                    $statement->execute($parameters);
                    manageRedirect(
                        '?tab=education#pendidikan-admin',
                        $id === null ? 'Riwayat pendidikan berhasil ditambahkan.' : 'Riwayat pendidikan berhasil diperbarui.'
                    );
                    break;

                case 'delete_education':
                    $id = validateManageId(managePost('id'), 'ID pendidikan');
                    if ($id === null) {
                        throw new InvalidArgumentException('Data pendidikan yang dipilih tidak valid.');
                    }
                    $statement = $pdo->prepare('DELETE FROM educations WHERE id = :id');
                    $statement->execute(['id' => $id]);
                    manageRedirect('?tab=education#pendidikan-admin', 'Riwayat pendidikan berhasil dihapus.');
                    break;

                case 'save_stat':
                    $id = validateManageId(managePost('id'), 'ID statistik');
                    $category = validateManageCategory(managePost('category'));
                    $label = requireManageValue(managePost('label'), 'Nama statistik');
                    $value = requireManageValue(managePost('value'), 'Nilai statistik');
                    $unit = managePost('unit');
                    $description = managePost('description');
                    $icon = validateManageIcon(managePost('icon'));
                    $sortOrder = validateManageSort(managePost('sort_order'));

                    if ($id === null) {
                        $statement = $pdo->prepare(
                            'INSERT INTO stats (category, label, value, unit, description, icon, sort_order)
                             VALUES (:category, :label, :value, :unit, :description, :icon, :sort_order)'
                        );
                    } else {
                        $statement = $pdo->prepare(
                            'UPDATE stats
                             SET category = :category, label = :label, value = :value, unit = :unit,
                                 description = :description, icon = :icon, sort_order = :sort_order
                             WHERE id = :id'
                        );
                    }

                    $parameters = [
                        'category' => $category,
                        'label' => $label,
                        'value' => $value,
                        'unit' => $unit,
                        'description' => $description,
                        'icon' => $icon,
                        'sort_order' => $sortOrder,
                    ];
                    if ($id !== null) {
                        $parameters['id'] = $id;
                    }
                    $statement->execute($parameters);
                    manageRedirect(
                        '?tab=stats#statistik-admin',
                        $id === null ? 'Statistik berhasil ditambahkan.' : 'Statistik berhasil diperbarui.'
                    );
                    break;

                case 'delete_stat':
                    $id = validateManageId(managePost('id'), 'ID statistik');
                    if ($id === null) {
                        throw new InvalidArgumentException('Data statistik yang dipilih tidak valid.');
                    }
                    $statement = $pdo->prepare('DELETE FROM stats WHERE id = :id');
                    $statement->execute(['id' => $id]);
                    manageRedirect('?tab=stats#statistik-admin', 'Statistik berhasil dihapus.');
                    break;

                case 'save_milestone':
                    $id = validateManageId(managePost('id'), 'ID milestone');
                    $eventName = requireManageValue(managePost('event_name'), 'Nama event');
                    $eventDate = validManageDate(managePost('event_date'), 'Tanggal event');
                    $category = validateManageCategory(managePost('category'));
                    $location = requireManageValue(managePost('location'), 'Lokasi');
                    $distance = requireManageValue(managePost('distance'), 'Jarak');
                    $achievement = requireManageValue(managePost('achievement'), 'Pencapaian');
                    $notes = managePost('notes');
                    $isPodium = managePost('is_podium') === '1' ? 1 : 0;

                    if ($id === null) {
                        $statement = $pdo->prepare(
                            'INSERT INTO milestones
                             (category, event_name, event_date, location, distance, achievement, notes, is_podium)
                             VALUES (:category, :event_name, :event_date, :location, :distance, :achievement, :notes, :is_podium)'
                        );
                    } else {
                        $statement = $pdo->prepare(
                            'UPDATE milestones
                             SET category = :category, event_name = :event_name, event_date = :event_date,
                                 location = :location, distance = :distance, achievement = :achievement,
                                 notes = :notes, is_podium = :is_podium
                             WHERE id = :id'
                        );
                    }

                    $parameters = [
                        'category' => $category,
                        'event_name' => $eventName,
                        'event_date' => $eventDate,
                        'location' => $location,
                        'distance' => $distance,
                        'achievement' => $achievement,
                        'notes' => $notes !== '' ? $notes : null,
                        'is_podium' => $isPodium,
                    ];
                    if ($id !== null) {
                        $parameters['id'] = $id;
                    }
                    $statement->execute($parameters);
                    manageRedirect(
                        '?tab=milestones#milestone-admin',
                        $id === null ? 'Milestone berhasil ditambahkan.' : 'Milestone berhasil diperbarui.'
                    );
                    break;

                case 'delete_milestone':
                    $id = validateManageId(managePost('id'), 'ID milestone');
                    if ($id === null) {
                        throw new InvalidArgumentException('Milestone yang dipilih tidak valid.');
                    }
                    $statement = $pdo->prepare('DELETE FROM milestones WHERE id = :id');
                    $statement->execute(['id' => $id]);
                    manageRedirect('?tab=milestones#milestone-admin', 'Milestone berhasil dihapus.');
                    break;

                case 'save_gallery':
                    $id = validateManageId(managePost('id'), 'ID galeri');
                    $title = requireManageValue(managePost('title'), 'Judul foto');
                    $category = validateManageCategory(managePost('category'));
                    $caption = requireManageValue(managePost('caption'), 'Caption foto');
                    $eventDate = validManageDate(managePost('event_date'), 'Tanggal foto', true);
                    $newImagePath = storeManageUpload($_FILES['image'] ?? [], $id !== null);

                    if ($id === null) {
                        $imagePath = $newImagePath;
                        if ($imagePath === null) {
                            throw new InvalidArgumentException('Pilih file gambar untuk galeri.');
                        }

                        try {
                            $statement = $pdo->prepare(
                                'INSERT INTO gallery (title, category, image_url, caption, event_date)
                                 VALUES (:title, :category, :image_url, :caption, :event_date)'
                            );
                            $statement->execute([
                                'title' => $title,
                                'category' => $category,
                                'image_url' => $imagePath,
                                'caption' => $caption,
                                'event_date' => $eventDate,
                            ]);
                        } catch (PDOException $e) {
                            removeStoredUpload($imagePath);
                            throw $e;
                        }
                    } else {
                        $oldStatement = $pdo->prepare('SELECT image_url FROM gallery WHERE id = :id');
                        $oldStatement->execute(['id' => $id]);
                        $oldImagePath = $oldStatement->fetchColumn();
                        if (!is_string($oldImagePath) || $oldImagePath === '') {
                            if ($newImagePath !== null) {
                                removeStoredUpload($newImagePath);
                            }
                            throw new InvalidArgumentException('Foto galeri yang dipilih tidak ditemukan.');
                        }

                        $imagePath = $newImagePath ?? $oldImagePath;
                        try {
                            $statement = $pdo->prepare(
                                'UPDATE gallery
                                 SET title = :title, category = :category, image_url = :image_url,
                                     caption = :caption, event_date = :event_date
                                 WHERE id = :id'
                            );
                            $statement->execute([
                                'title' => $title,
                                'category' => $category,
                                'image_url' => $imagePath,
                                'caption' => $caption,
                                'event_date' => $eventDate,
                                'id' => $id,
                            ]);
                        } catch (PDOException $e) {
                            if ($newImagePath !== null) {
                                removeStoredUpload($newImagePath);
                            }
                            throw $e;
                        }

                        if ($newImagePath !== null && $newImagePath !== $oldImagePath) {
                            deleteManagedUploadIfUnused($pdo, $oldImagePath);
                        }
                    }

                    manageRedirect(
                        '?tab=gallery#galeri-admin',
                        $id === null ? 'Foto berhasil ditambahkan ke galeri.' : 'Foto galeri berhasil diperbarui.'
                    );
                    break;

                case 'delete_gallery':
                    $id = validateManageId(managePost('id'), 'ID galeri');
                    if ($id === null) {
                        throw new InvalidArgumentException('Foto galeri yang dipilih tidak valid.');
                    }
                    $statement = $pdo->prepare('SELECT image_url FROM gallery WHERE id = :id');
                    $statement->execute(['id' => $id]);
                    $imagePath = $statement->fetchColumn();
                    if (!is_string($imagePath) || $imagePath === '') {
                        throw new InvalidArgumentException('Foto galeri yang dipilih tidak ditemukan.');
                    }
                    $statement = $pdo->prepare('DELETE FROM gallery WHERE id = :id');
                    $statement->execute(['id' => $id]);
                    deleteManagedUploadIfUnused($pdo, $imagePath);
                    manageRedirect('?tab=gallery#galeri-admin', 'Foto galeri berhasil dihapus.');
                    break;

                case 'save_family':
                    $id = validateManageId(managePost('id'), 'ID anggota keluarga');
                    $name = requireManageValue(managePost('name'), 'Nama anggota keluarga');
                    $role = requireManageValue(managePost('role'), 'Hubungan/peran');
                    $supportQuote = requireManageValue(managePost('support_quote'), 'Deskripsi dukungan');
                    $manualAvatarUrl = validateManageMediaUrl(managePost('avatar_url'), 'URL foto');
                    $newAvatarPath = storeManageUpload($_FILES['avatar_file'] ?? [], true);
                    $avatarUrl = $newAvatarPath ?? $manualAvatarUrl;
                    $sortOrder = validateManageSort(managePost('sort_order'));

                    $oldAvatarPath = null;
                    if ($id !== null) {
                        $oldStatement = $pdo->prepare('SELECT avatar_url FROM family_members WHERE id = :id');
                        $oldStatement->execute(['id' => $id]);
                        $oldAvatarValue = $oldStatement->fetchColumn();
                        if ($oldAvatarValue === false) {
                            if ($newAvatarPath !== null) {
                                removeStoredUpload($newAvatarPath);
                            }
                            throw new InvalidArgumentException('Anggota keluarga yang dipilih tidak ditemukan.');
                        }
                        $oldAvatarPath = is_string($oldAvatarValue) ? $oldAvatarValue : null;
                    }

                    if ($id === null) {
                        $statement = $pdo->prepare(
                            'INSERT INTO family_members (name, role, support_quote, avatar_url, sort_order)
                             VALUES (:name, :role, :support_quote, :avatar_url, :sort_order)'
                        );
                    } else {
                        $statement = $pdo->prepare(
                            'UPDATE family_members
                             SET name = :name, role = :role, support_quote = :support_quote,
                                 avatar_url = :avatar_url, sort_order = :sort_order
                             WHERE id = :id'
                        );
                    }

                    $parameters = [
                        'name' => $name,
                        'role' => $role,
                        'support_quote' => $supportQuote,
                        'avatar_url' => $avatarUrl,
                        'sort_order' => $sortOrder,
                    ];
                    if ($id !== null) {
                        $parameters['id'] = $id;
                    }

                    try {
                        $statement->execute($parameters);
                    } catch (PDOException $e) {
                        if ($newAvatarPath !== null) {
                            removeStoredUpload($newAvatarPath);
                        }
                        throw $e;
                    }

                    if (
                        $newAvatarPath !== null
                        && $oldAvatarPath !== null
                        && $newAvatarPath !== $oldAvatarPath
                    ) {
                        deleteManagedUploadIfUnused($pdo, $oldAvatarPath);
                    }

                    manageRedirect(
                        '?tab=family#keluarga-admin',
                        $id === null ? 'Anggota keluarga berhasil ditambahkan.' : 'Anggota keluarga berhasil diperbarui.'
                    );
                    break;

                case 'delete_family':
                    $id = validateManageId(managePost('id'), 'ID anggota keluarga');
                    if ($id === null) {
                        throw new InvalidArgumentException('Anggota keluarga yang dipilih tidak valid.');
                    }
                    $statement = $pdo->prepare('SELECT avatar_url FROM family_members WHERE id = :id');
                    $statement->execute(['id' => $id]);
                    $avatarUrl = $statement->fetchColumn();
                    if ($avatarUrl === false) {
                        throw new InvalidArgumentException('Anggota keluarga yang dipilih tidak ditemukan.');
                    }
                    $statement = $pdo->prepare('DELETE FROM family_members WHERE id = :id');
                    $statement->execute(['id' => $id]);
                    if (is_string($avatarUrl) && $avatarUrl !== '') {
                        deleteManagedUploadIfUnused($pdo, $avatarUrl);
                    }
                    manageRedirect('?tab=family#keluarga-admin', 'Anggota keluarga berhasil dihapus.');
                    break;

                case 'save_social':
                    $id = validateManageId(managePost('id'), 'ID sosial media');
                    $platform = requireManageValue(managePost('platform'), 'Nama platform');
                    $username = requireManageValue(managePost('username'), 'Username');
                    $url = validateManageUrl(managePost('url'), 'URL sosial media');
                    $iconKey = validateManageIcon(managePost('icon_key'));
                    $sortOrder = validateManageSort(managePost('sort_order'));

                    if ($id === null) {
                        $statement = $pdo->prepare(
                            'INSERT INTO social_links (platform, username, url, icon_key, sort_order)
                             VALUES (:platform, :username, :url, :icon_key, :sort_order)'
                        );
                    } else {
                        $statement = $pdo->prepare(
                            'UPDATE social_links
                             SET platform = :platform, username = :username, url = :url,
                                 icon_key = :icon_key, sort_order = :sort_order
                             WHERE id = :id'
                        );
                    }

                    $parameters = [
                        'platform' => $platform,
                        'username' => $username,
                        'url' => $url,
                        'icon_key' => $iconKey,
                        'sort_order' => $sortOrder,
                    ];
                    if ($id !== null) {
                        $parameters['id'] = $id;
                    }
                    $statement->execute($parameters);
                    manageRedirect(
                        '?tab=social#sosial-admin',
                        $id === null ? 'Link sosial media berhasil ditambahkan.' : 'Link sosial media berhasil diperbarui.'
                    );
                    break;

                case 'delete_social':
                    $id = validateManageId(managePost('id'), 'ID sosial media');
                    if ($id === null) {
                        throw new InvalidArgumentException('Link sosial media yang dipilih tidak valid.');
                    }
                    $statement = $pdo->prepare('DELETE FROM social_links WHERE id = :id');
                    $statement->execute(['id' => $id]);
                    manageRedirect('?tab=social#sosial-admin', 'Link sosial media berhasil dihapus.');
                    break;

                default:
                    throw new InvalidArgumentException('Aksi yang diminta tidak dikenal.');
            }
        }
    } catch (InvalidArgumentException | RuntimeException $e) {
        if ($action !== 'login') {
            manageRedirect(
                '?tab=' . $postedTab . '#' . $postedTab . '-admin',
                $e->getMessage(),
                true
            );
        }
        manageRedirect('', $e->getMessage(), true);
    } catch (PDOException $e) {
        error_log('[Royyan Manage] Query gagal: ' . $e->getMessage());
        if ($action !== 'login') {
            manageRedirect(
                '?tab=' . $postedTab . '#' . $postedTab . '-admin',
                'Perubahan gagal disimpan. Pastikan tabel database sudah tersedia dan coba lagi.',
                true
            );
        }
        manageRedirect(
            '',
            'Perubahan gagal disimpan. Pastikan tabel database sudah tersedia dan coba lagi.',
            true
        );
    }
}

$notice = (string) ($_SESSION['manage_notice'] ?? '');
$noticeType = (string) ($_SESSION['manage_notice_type'] ?? 'success');
unset($_SESSION['manage_notice'], $_SESSION['manage_notice_type']);

$siteSettings = [];
$stats = [];
$educations = [];
$milestones = [];
$galleryItems = [];
$familyMembers = [];
$socialLinks = [];
$editProfile = null;
$editEducation = null;
$editStat = null;
$editMilestone = null;
$editGallery = null;
$editFamily = null;
$editSocial = null;

if ($isAuthenticated && $pdo instanceof PDO) {
    try {
        $statement = $pdo->prepare('SELECT setting_key, setting_value FROM site_settings');
        $statement->execute();
        foreach ($statement->fetchAll() as $setting) {
            $siteSettings[(string) $setting['setting_key']] = (string) $setting['setting_value'];
        }
    } catch (PDOException $e) {
        error_log('[Royyan Manage] Gagal memuat site_settings: ' . $e->getMessage());
        $errors[] = 'Pengaturan profil belum tersedia. Impor migration_v2.sql.';
    }

    try {
        $statement = $pdo->prepare(
            'SELECT id, category, label, value, unit, description, icon, sort_order
             FROM stats ORDER BY sort_order, id'
        );
        $statement->execute();
        $stats = $statement->fetchAll();
    } catch (PDOException $e) {
        error_log('[Royyan Manage] Gagal memuat stats: ' . $e->getMessage());
        $errors[] = 'Data statistik gagal dimuat.';
    }

    try {
        $statement = $pdo->prepare(
            'SELECT id, institution, major_or_level, period, location, description, sort_order
             FROM educations ORDER BY sort_order, id'
        );
        $statement->execute();
        $educations = $statement->fetchAll();
    } catch (PDOException $e) {
        error_log('[Royyan Manage] Gagal memuat educations: ' . $e->getMessage());
        $errors[] = 'Riwayat pendidikan belum tersedia. Impor migration_v2.sql.';
    }

    try {
        $statement = $pdo->prepare(
            'SELECT id, event_name, category, event_date, location, distance, achievement, notes, is_podium
             FROM milestones ORDER BY event_date DESC, id DESC'
        );
        $statement->execute();
        $milestones = $statement->fetchAll();
    } catch (PDOException $e) {
        error_log('[Royyan Manage] Gagal memuat milestones: ' . $e->getMessage());
        $errors[] = 'Data milestones gagal dimuat.';
    }

    try {
        $statement = $pdo->prepare(
            'SELECT id, title, category, image_url, caption, event_date
             FROM gallery ORDER BY id DESC'
        );
        $statement->execute();
        $galleryItems = $statement->fetchAll();
    } catch (PDOException $e) {
        error_log('[Royyan Manage] Gagal memuat gallery: ' . $e->getMessage());
        $errors[] = 'Data galeri gagal dimuat.';
    }

    try {
        $statement = $pdo->prepare(
            'SELECT id, name, role, support_quote, avatar_url, sort_order
             FROM family_members ORDER BY sort_order, id'
        );
        $statement->execute();
        $familyMembers = $statement->fetchAll();
    } catch (PDOException $e) {
        error_log('[Royyan Manage] Gagal memuat family_members: ' . $e->getMessage());
        $errors[] = 'Data keluarga gagal dimuat.';
    }

    try {
        $statement = $pdo->prepare(
            'SELECT id, platform, username, url, icon_key, sort_order
             FROM social_links ORDER BY sort_order, id'
        );
        $statement->execute();
        $socialLinks = $statement->fetchAll();
    } catch (PDOException $e) {
        error_log('[Royyan Manage] Gagal memuat social_links: ' . $e->getMessage());
        $errors[] = 'Data sosial media gagal dimuat.';
    }

    try {
        $editEducationId = filter_input(INPUT_GET, 'edit_education', FILTER_VALIDATE_INT);
        if ($editEducationId !== false && $editEducationId !== null) {
            $statement = $pdo->prepare(
                'SELECT id, institution, major_or_level, period, location, description, sort_order
                 FROM educations WHERE id = :id'
            );
            $statement->execute(['id' => $editEducationId]);
            $editEducation = $statement->fetch() ?: null;
        }

        $editStatId = filter_input(INPUT_GET, 'edit_stat', FILTER_VALIDATE_INT);
        if ($editStatId !== false && $editStatId !== null) {
            $statement = $pdo->prepare(
                'SELECT id, category, label, value, unit, description, icon, sort_order
                 FROM stats WHERE id = :id'
            );
            $statement->execute(['id' => $editStatId]);
            $editStat = $statement->fetch() ?: null;
        }

        $editMilestoneId = filter_input(INPUT_GET, 'edit_milestone', FILTER_VALIDATE_INT);
        if ($editMilestoneId !== false && $editMilestoneId !== null) {
            $statement = $pdo->prepare(
                'SELECT id, category, event_name, event_date, location, distance, achievement, notes, is_podium
                 FROM milestones WHERE id = :id'
            );
            $statement->execute(['id' => $editMilestoneId]);
            $editMilestone = $statement->fetch() ?: null;
        }

        $editGalleryId = filter_input(INPUT_GET, 'edit_gallery', FILTER_VALIDATE_INT);
        if ($editGalleryId !== false && $editGalleryId !== null) {
            $statement = $pdo->prepare(
                'SELECT id, title, category, image_url, caption, event_date
                 FROM gallery WHERE id = :id'
            );
            $statement->execute(['id' => $editGalleryId]);
            $editGallery = $statement->fetch() ?: null;
        }

        $editFamilyId = filter_input(INPUT_GET, 'edit_family', FILTER_VALIDATE_INT);
        if ($editFamilyId !== false && $editFamilyId !== null) {
            $statement = $pdo->prepare(
                'SELECT id, name, role, support_quote, avatar_url, sort_order
                 FROM family_members WHERE id = :id'
            );
            $statement->execute(['id' => $editFamilyId]);
            $editFamily = $statement->fetch() ?: null;
        }

        $editSocialId = filter_input(INPUT_GET, 'edit_social', FILTER_VALIDATE_INT);
        if ($editSocialId !== false && $editSocialId !== null) {
            $statement = $pdo->prepare(
                'SELECT id, platform, username, url, icon_key, sort_order
                 FROM social_links WHERE id = :id'
            );
            $statement->execute(['id' => $editSocialId]);
            $editSocial = $statement->fetch() ?: null;
        }
    } catch (PDOException $e) {
        error_log('[Royyan Manage] Gagal memuat data edit: ' . $e->getMessage());
        $errors[] = 'Data yang akan diedit gagal dimuat. Pastikan tabel database tersedia.';
    }
}

$csrfToken = manageEscape((string) $_SESSION['manage_csrf']);
$settingForm = $siteSettingsDefaults;
foreach ($siteSettings as $key => $value) {
    $settingForm[$key] = $value;
}

$defaultEducation = [
    'id' => '', 'institution' => '', 'major_or_level' => '', 'period' => '',
    'location' => '', 'description' => '', 'sort_order' => 0,
];
$defaultStat = [
    'id' => '', 'category' => 'lari', 'label' => '', 'value' => '', 'unit' => '',
    'description' => '', 'icon' => 'activity', 'sort_order' => 0,
];
$defaultMilestone = [
    'id' => '', 'category' => 'lari', 'event_name' => '', 'event_date' => '',
    'location' => '', 'distance' => '', 'achievement' => '', 'notes' => '',
    'is_podium' => 0,
];
$defaultGallery = [
    'id' => '', 'title' => '', 'category' => 'lari', 'image_url' => '',
    'caption' => '', 'event_date' => '',
];
$defaultFamily = [
    'id' => '', 'name' => '', 'role' => '', 'support_quote' => '',
    'avatar_url' => '', 'sort_order' => 0,
];
$defaultSocial = [
    'id' => '', 'platform' => '', 'username' => '', 'url' => '',
    'icon_key' => 'activity', 'sort_order' => 0,
];

$educationForm = $editEducation ?: $defaultEducation;
$statForm = $editStat ?: $defaultStat;
$milestoneForm = $editMilestone ?: $defaultMilestone;
$galleryForm = $editGallery ?: $defaultGallery;
$familyForm = $editFamily ?: $defaultFamily;
$socialForm = $editSocial ?: $defaultSocial;
$tabLabels = [
    'profile' => 'Profil & Aero',
    'education' => 'Pendidikan',
    'stats' => 'Statistik',
    'milestones' => 'Milestones',
    'gallery' => 'Galeri',
    'family' => 'Keluarga',
    'social' => 'Sosial Media',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Konten — Royyan</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="manage-page">
  <header class="manage-header">
    <div class="container manage-header-inner">
      <a class="brand" href="index.php">
        <span class="brand-dot" aria-hidden="true"></span>
        <span class="brand-text">ROYYAN<span class="gradient-text">.</span></span>
      </a>
      <?php if ($isAuthenticated): ?>
        <form method="post" class="manage-logout">
          <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
          <input type="hidden" name="action" value="logout">
          <button type="submit" class="btn btn-outline">Keluar</button>
        </form>
      <?php endif; ?>
    </div>
  </header>

  <main class="container manage-main">
    <?php if (!$isAuthenticated): ?>
      <section class="manage-login panel">
        <span class="section-eyebrow">Area Admin</span>
        <h1 class="section-title">Kelola konten Royyan</h1>
        <p>Masuk untuk memperbarui seluruh konten website.</p>
        <?php if (!$passwordConfigured): ?>
          <div class="manage-message is-error" role="alert">
            Password belum dikonfigurasi. Atur <code>ROYYAN_MANAGE_PASSWORD</code> atau nilai di <code>config/manage.php</code>.
          </div>
        <?php endif; ?>
        <?php foreach ($errors as $error): ?>
          <div class="manage-message is-error" role="alert"><?= manageEscape($error) ?></div>
        <?php endforeach; ?>
        <?php if ($notice !== ''): ?>
          <div class="manage-message <?= $noticeType === 'error' ? 'is-error' : 'is-success' ?>" role="<?= $noticeType === 'error' ? 'alert' : 'status' ?>">
            <?= manageEscape($notice) ?>
          </div>
        <?php endif; ?>
        <form method="post" class="manage-form">
          <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
          <input type="hidden" name="action" value="login">
          <label>Password admin
            <input type="password" name="password" autocomplete="current-password" required>
          </label>
          <button type="submit" class="btn btn-gradient">Masuk</button>
        </form>
      </section>
    <?php else: ?>
      <div class="manage-intro">
        <span class="section-eyebrow">Dashboard sederhana</span>
        <h1 class="section-title">Hai, Royyan! <span class="gradient-text">Atur kontenmu.</span></h1>
        <p>Pilih bagian yang ingin dikelola. Perubahan akan langsung tampil di halaman utama.</p>
      </div>

      <?php foreach ($errors as $error): ?>
        <div class="manage-message is-error" role="alert"><?= manageEscape($error) ?></div>
      <?php endforeach; ?>
      <?php if ($notice !== ''): ?>
        <div class="manage-message <?= $noticeType === 'error' ? 'is-error' : 'is-success' ?>" role="<?= $noticeType === 'error' ? 'alert' : 'status' ?>">
          <?= manageEscape($notice) ?>
        </div>
      <?php endif; ?>
      <?php if ($dbConnectionError !== null): ?>
        <div class="manage-message is-error" role="alert"><?= manageEscape($dbConnectionError) ?></div>
      <?php endif; ?>

      <?php if ($pdo instanceof PDO): ?>
        <nav class="manage-tabs" aria-label="Bagian pengelolaan konten">
          <?php foreach ($tabLabels as $tabKey => $tabLabel): ?>
            <a
              class="manage-tab <?= $activeTab === $tabKey ? 'is-active' : '' ?>"
              href="manage.php?tab=<?= manageEscape($tabKey) ?>#<?= manageEscape($tabKey) ?>-admin"
              <?= $activeTab === $tabKey ? 'aria-current="page"' : '' ?>
            ><?= manageEscape($tabLabel) ?></a>
          <?php endforeach; ?>
        </nav>

        <?php if ($activeTab === 'profile'): ?>
          <section class="manage-section panel" id="profile-admin">
            <div class="manage-section-heading">
              <div><span class="section-eyebrow">Profil &amp; Aero</span><h2>Pengaturan Hero &amp; About Me</h2></div>
            </div>
            <form method="post" enctype="multipart/form-data" class="manage-form">
              <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
              <input type="hidden" name="action" value="save_profile">
              <input type="hidden" name="tab" value="profile">

              <div class="manage-profile-preview">
                <img src="<?= manageEscape(manageSettingValue($settingForm, 'profile_photo_url', $siteSettingsDefaults['profile_photo_url'])) ?>" alt="Foto profil Royyan">
                <label>Ganti foto profil (JPG, PNG, WebP; maks. 5 MB)
                  <input type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                </label>
              </div>

              <div class="manage-form-grid">
                <label>Badge Hero<input name="hero_badge" maxlength="150" required value="<?= manageEscape(manageSettingValue($settingForm, 'hero_badge', $siteSettingsDefaults['hero_badge'])) ?>"></label>
                <label>Label PB 21K<input name="pb_chip_label" maxlength="100" required value="<?= manageEscape(manageSettingValue($settingForm, 'pb_chip_label', $siteSettingsDefaults['pb_chip_label'])) ?>"></label>
                <label>Nilai PB 21K<input name="pb_chip_value" maxlength="100" required value="<?= manageEscape(manageSettingValue($settingForm, 'pb_chip_value', $siteSettingsDefaults['pb_chip_value'])) ?>"></label>
                <label>Label Aero Peloton<input name="aero_peloton_label" maxlength="100" required value="<?= manageEscape(manageSettingValue($settingForm, 'aero_peloton_label', $siteSettingsDefaults['aero_peloton_label'])) ?>"></label>
                <label>Nilai Aero Peloton<input name="aero_peloton_value" maxlength="100" required value="<?= manageEscape(manageSettingValue($settingForm, 'aero_peloton_value', $siteSettingsDefaults['aero_peloton_value'])) ?>"></label>
                <label class="manage-full">Judul Hero<textarea name="hero_title" rows="2" required><?= manageEscape(manageSettingValue($settingForm, 'hero_title', $siteSettingsDefaults['hero_title'])) ?></textarea></label>
                <label class="manage-full">Subjudul Hero<textarea name="hero_subtitle" rows="3" required><?= manageEscape(manageSettingValue($settingForm, 'hero_subtitle', $siteSettingsDefaults['hero_subtitle'])) ?></textarea></label>
                <label>Sapaan About Me<input name="about_greeting" maxlength="150" required value="<?= manageEscape(manageSettingValue($settingForm, 'about_greeting', $siteSettingsDefaults['about_greeting'])) ?>"></label>
                <label class="manage-full">Cerita singkat About Me<textarea name="about_intro" rows="3" required><?= manageEscape(manageSettingValue($settingForm, 'about_intro', $siteSettingsDefaults['about_intro'])) ?></textarea></label>
                <label class="manage-full">Judul panel Lari<textarea name="about_lari_title" rows="2" required><?= manageEscape(manageSettingValue($settingForm, 'about_lari_title', $siteSettingsDefaults['about_lari_title'])) ?></textarea></label>
                <label class="manage-full">Paragraf Lari 1<textarea name="about_lari_p1" rows="3" required><?= manageEscape(manageSettingValue($settingForm, 'about_lari_p1', $siteSettingsDefaults['about_lari_p1'])) ?></textarea></label>
                <label class="manage-full">Paragraf Lari 2<textarea name="about_lari_p2" rows="3" required><?= manageEscape(manageSettingValue($settingForm, 'about_lari_p2', $siteSettingsDefaults['about_lari_p2'])) ?></textarea></label>
                <label class="manage-full">Judul panel Roadbike<textarea name="about_roadbike_title" rows="2" required><?= manageEscape(manageSettingValue($settingForm, 'about_roadbike_title', $siteSettingsDefaults['about_roadbike_title'])) ?></textarea></label>
                <label class="manage-full">Paragraf Roadbike 1<textarea name="about_roadbike_p1" rows="3" required><?= manageEscape(manageSettingValue($settingForm, 'about_roadbike_p1', $siteSettingsDefaults['about_roadbike_p1'])) ?></textarea></label>
                <label class="manage-full">Paragraf Roadbike 2<textarea name="about_roadbike_p2" rows="3" required><?= manageEscape(manageSettingValue($settingForm, 'about_roadbike_p2', $siteSettingsDefaults['about_roadbike_p2'])) ?></textarea></label>
                <label>Judul di luar jam latihan<input name="about_offscreen_title" maxlength="150" required value="<?= manageEscape(manageSettingValue($settingForm, 'about_offscreen_title', $siteSettingsDefaults['about_offscreen_title'])) ?>"></label>
                <label class="manage-full">Deskripsi di luar jam latihan<textarea name="about_offscreen_desc" rows="3" required><?= manageEscape(manageSettingValue($settingForm, 'about_offscreen_desc', $siteSettingsDefaults['about_offscreen_desc'])) ?></textarea></label>
              </div>
              <button type="submit" class="btn btn-gradient">Simpan Profil &amp; Aero</button>
            </form>
          </section>
        <?php endif; ?>

        <?php if ($activeTab === 'education'): ?>
          <section class="manage-section panel" id="pendidikan-admin">
            <div class="manage-section-heading">
              <div><span class="section-eyebrow">Riwayat Pendidikan</span><h2><?= $editEducation ? 'Edit pendidikan' : 'Tambah pendidikan' ?></h2></div>
              <?php if ($editEducation): ?><a href="manage.php?tab=education#pendidikan-admin" class="btn btn-outline">Batal edit</a><?php endif; ?>
            </div>
            <form method="post" class="manage-form">
              <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
              <input type="hidden" name="action" value="save_education">
              <input type="hidden" name="tab" value="education">
              <input type="hidden" name="id" value="<?= manageEscape((string) $educationForm['id']) ?>">
              <div class="manage-form-grid">
                <label>Institusi<input name="institution" maxlength="150" required value="<?= manageEscape((string) $educationForm['institution']) ?>"></label>
                <label>Jurusan / jenjang<input name="major_or_level" maxlength="150" required value="<?= manageEscape((string) $educationForm['major_or_level']) ?>"></label>
                <label>Periode<input name="period" maxlength="60" required value="<?= manageEscape((string) $educationForm['period']) ?>"></label>
                <label>Lokasi<input name="location" maxlength="120" value="<?= manageEscape((string) $educationForm['location']) ?>"></label>
                <label>Urutan<input type="number" name="sort_order" value="<?= manageEscape((string) $educationForm['sort_order']) ?>"></label>
                <label class="manage-full">Deskripsi<textarea name="description" rows="3"><?= manageEscape((string) $educationForm['description']) ?></textarea></label>
              </div>
              <button type="submit" class="btn btn-gradient"><?= $editEducation ? 'Simpan pendidikan' : 'Tambah pendidikan' ?></button>
            </form>
            <div class="manage-table-wrap">
              <table class="manage-table"><thead><tr><th>Institusi</th><th>Jenjang</th><th>Periode</th><th>Aksi</th></tr></thead><tbody>
                <?php foreach ($educations as $education): ?>
                  <tr><td><?= manageEscape($education['institution']) ?></td><td><?= manageEscape($education['major_or_level']) ?></td><td><?= manageEscape($education['period']) ?></td><td class="manage-actions">
                    <a class="btn btn-outline btn-sm" href="manage.php?tab=education&amp;edit_education=<?= (int) $education['id'] ?>#pendidikan-admin">Edit</a>
                    <form method="post" onsubmit="return confirm('Hapus riwayat pendidikan ini?')">
                      <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="tab" value="education"><input type="hidden" name="action" value="delete_education"><input type="hidden" name="id" value="<?= (int) $education['id'] ?>">
                      <button class="btn btn-outline btn-sm" type="submit">Hapus</button>
                    </form>
                  </td></tr>
                <?php endforeach; ?>
              </tbody></table>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($activeTab === 'stats'): ?>
          <section class="manage-section panel" id="statistik-admin">
            <div class="manage-section-heading">
              <div><span class="section-eyebrow">Data &amp; Progress</span><h2><?= $editStat ? 'Edit statistik' : 'Tambah statistik' ?></h2></div>
              <?php if ($editStat): ?><a href="manage.php?tab=stats#statistik-admin" class="btn btn-outline">Batal edit</a><?php endif; ?>
            </div>
            <form method="post" class="manage-form">
              <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="action" value="save_stat"><input type="hidden" name="tab" value="stats"><input type="hidden" name="id" value="<?= manageEscape((string) $statForm['id']) ?>">
              <div class="manage-form-grid">
                <label>Kategori<select name="category"><option value="lari" <?= $statForm['category'] === 'lari' ? 'selected' : '' ?>>Lari</option><option value="roadbike" <?= $statForm['category'] === 'roadbike' ? 'selected' : '' ?>>Roadbike</option></select></label>
                <label>Nama statistik<input name="label" maxlength="100" required value="<?= manageEscape((string) $statForm['label']) ?>"></label>
                <label>Nilai<input name="value" maxlength="50" required value="<?= manageEscape((string) $statForm['value']) ?>"></label>
                <label>Satuan<input name="unit" maxlength="30" value="<?= manageEscape((string) $statForm['unit']) ?>"></label>
                <label>Ikon<select name="icon"><?php foreach (['activity', 'timer', 'route', 'trophy', 'flame', 'bike', 'zap', 'mountain', 'compass'] as $icon): ?><option value="<?= manageEscape($icon) ?>" <?= $statForm['icon'] === $icon ? 'selected' : '' ?>><?= manageEscape(ucfirst($icon)) ?></option><?php endforeach; ?></select></label>
                <label>Urutan<input type="number" name="sort_order" value="<?= manageEscape((string) $statForm['sort_order']) ?>"></label>
                <label class="manage-full">Deskripsi<textarea name="description" rows="2" maxlength="255"><?= manageEscape((string) $statForm['description']) ?></textarea></label>
              </div>
              <button type="submit" class="btn btn-gradient"><?= $editStat ? 'Simpan perubahan' : 'Tambah statistik' ?></button>
            </form>
            <div class="manage-table-wrap"><table class="manage-table"><thead><tr><th>Statistik</th><th>Nilai</th><th>Kategori</th><th>Aksi</th></tr></thead><tbody>
              <?php foreach ($stats as $stat): ?>
                <tr><td><?= manageEscape($stat['label']) ?></td><td><?= manageEscape($stat['value'] . ($stat['unit'] !== '' ? ' ' . $stat['unit'] : '')) ?></td><td><?= manageEscape($stat['category']) ?></td><td class="manage-actions">
                  <a class="btn btn-outline btn-sm" href="manage.php?tab=stats&amp;edit_stat=<?= (int) $stat['id'] ?>#statistik-admin">Edit</a>
                  <form method="post" onsubmit="return confirm('Hapus statistik ini?')"><input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="tab" value="stats"><input type="hidden" name="action" value="delete_stat"><input type="hidden" name="id" value="<?= (int) $stat['id'] ?>"><button class="btn btn-outline btn-sm" type="submit">Hapus</button></form>
                </td></tr>
              <?php endforeach; ?>
            </tbody></table></div>
          </section>
        <?php endif; ?>

        <?php if ($activeTab === 'milestones'): ?>
          <section class="manage-section panel" id="milestone-admin">
            <div class="manage-section-heading">
              <div><span class="section-eyebrow">Race &amp; Ride</span><h2><?= $editMilestone ? 'Edit milestone' : 'Tambah milestone' ?></h2></div>
              <?php if ($editMilestone): ?><a href="manage.php?tab=milestones#milestone-admin" class="btn btn-outline">Batal edit</a><?php endif; ?>
            </div>
            <form method="post" class="manage-form">
              <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="action" value="save_milestone"><input type="hidden" name="tab" value="milestones"><input type="hidden" name="id" value="<?= manageEscape((string) $milestoneForm['id']) ?>">
              <div class="manage-form-grid">
                <label>Nama event<input name="event_name" maxlength="150" required value="<?= manageEscape((string) $milestoneForm['event_name']) ?>"></label>
                <label>Kategori<select name="category"><option value="lari" <?= $milestoneForm['category'] === 'lari' ? 'selected' : '' ?>>Lari</option><option value="roadbike" <?= $milestoneForm['category'] === 'roadbike' ? 'selected' : '' ?>>Roadbike</option></select></label>
                <label>Tanggal<input type="date" name="event_date" required value="<?= manageEscape((string) $milestoneForm['event_date']) ?>"></label>
                <label>Lokasi<input name="location" maxlength="120" required value="<?= manageEscape((string) $milestoneForm['location']) ?>"></label>
                <label>Jarak<input name="distance" maxlength="50" placeholder="21.1 KM" required value="<?= manageEscape((string) $milestoneForm['distance']) ?>"></label>
                <label>Pencapaian<input name="achievement" maxlength="150" required value="<?= manageEscape((string) $milestoneForm['achievement']) ?>"></label>
                <label class="manage-full">Catatan<textarea name="notes" rows="3"><?= manageEscape((string) $milestoneForm['notes']) ?></textarea></label>
                <label class="manage-checkbox"><input type="checkbox" name="is_podium" value="1" <?= (int) $milestoneForm['is_podium'] === 1 ? 'checked' : '' ?>> Tandai sebagai podium</label>
              </div>
              <button type="submit" class="btn btn-gradient"><?= $editMilestone ? 'Simpan milestone' : 'Tambah milestone' ?></button>
            </form>
            <ul class="manage-compact-list">
              <?php foreach ($milestones as $item): ?>
                <li>
                  <strong><?= manageEscape($item['event_name']) ?></strong>
                  <span><?= manageEscape($item['category']) ?> · <?= manageEscape($item['event_date']) ?> · <?= manageEscape($item['achievement']) ?></span>
                  <div class="manage-actions">
                    <a class="btn btn-outline btn-sm" href="manage.php?tab=milestones&amp;edit_milestone=<?= (int) $item['id'] ?>#milestone-admin">Edit</a>
                    <form method="post" onsubmit="return confirm('Hapus milestone ini?')"><input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="tab" value="milestones"><input type="hidden" name="action" value="delete_milestone"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button class="btn btn-outline btn-sm" type="submit">Hapus</button></form>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          </section>
        <?php endif; ?>

        <?php if ($activeTab === 'gallery'): ?>
          <section class="manage-section panel" id="galeri-admin">
            <div class="manage-section-heading">
              <div><span class="section-eyebrow">Foto Aktivitas</span><h2><?= $editGallery ? 'Edit foto galeri' : 'Tambah ke galeri' ?></h2></div>
              <?php if ($editGallery): ?><a href="manage.php?tab=gallery#galeri-admin" class="btn btn-outline">Batal edit</a><?php endif; ?>
            </div>
            <form method="post" enctype="multipart/form-data" class="manage-form">
              <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="action" value="save_gallery"><input type="hidden" name="tab" value="gallery"><input type="hidden" name="id" value="<?= manageEscape((string) $galleryForm['id']) ?>">
              <?php if ($editGallery): ?><div class="manage-profile-preview compact"><img src="<?= manageEscape((string) $galleryForm['image_url']) ?>" alt=""></div><?php endif; ?>
              <div class="manage-form-grid">
                <label>Judul foto<input name="title" maxlength="120" required value="<?= manageEscape((string) $galleryForm['title']) ?>"></label>
                <label>Kategori<select name="category"><option value="lari" <?= $galleryForm['category'] === 'lari' ? 'selected' : '' ?>>Lari</option><option value="roadbike" <?= $galleryForm['category'] === 'roadbike' ? 'selected' : '' ?>>Roadbike</option></select></label>
                <label>Tanggal kegiatan<input type="date" name="event_date" value="<?= manageEscape((string) $galleryForm['event_date']) ?>"></label>
                <label>File gambar (JPG, PNG, WebP; maks. 5 MB)<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?= $editGallery ? '' : 'required' ?>></label>
                <label class="manage-full">Caption<textarea name="caption" rows="2" maxlength="255" required><?= manageEscape((string) $galleryForm['caption']) ?></textarea></label>
              </div>
              <button type="submit" class="btn btn-gradient"><?= $editGallery ? 'Simpan foto' : 'Unggah foto' ?></button>
            </form>
            <div class="manage-gallery-list">
              <?php foreach ($galleryItems as $photo): ?>
                <article>
                  <img src="<?= manageEscape($photo['image_url']) ?>" alt="">
                  <div><strong><?= manageEscape($photo['title']) ?></strong><span><?= manageEscape($photo['category']) ?> · <?= manageEscape($photo['event_date'] ?? '-') ?></span></div>
                  <div class="manage-actions">
                    <a class="btn btn-outline btn-sm" href="manage.php?tab=gallery&amp;edit_gallery=<?= (int) $photo['id'] ?>#galeri-admin">Edit</a>
                    <form method="post" onsubmit="return confirm('Hapus foto galeri ini?')"><input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="tab" value="gallery"><input type="hidden" name="action" value="delete_gallery"><input type="hidden" name="id" value="<?= (int) $photo['id'] ?>"><button class="btn btn-outline btn-sm" type="submit">Hapus</button></form>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($activeTab === 'family'): ?>
          <section class="manage-section panel" id="keluarga-admin">
            <div class="manage-section-heading">
              <div><span class="section-eyebrow">Support System</span><h2><?= $editFamily ? 'Edit anggota keluarga' : 'Tambah anggota keluarga' ?></h2></div>
              <?php if ($editFamily): ?><a href="manage.php?tab=family#keluarga-admin" class="btn btn-outline">Batal edit</a><?php endif; ?>
            </div>
            <form method="post" enctype="multipart/form-data" class="manage-form">
              <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="action" value="save_family"><input type="hidden" name="tab" value="family"><input type="hidden" name="id" value="<?= manageEscape((string) $familyForm['id']) ?>">
              <div class="manage-form-grid">
                <label>Nama<input name="name" maxlength="100" required value="<?= manageEscape((string) $familyForm['name']) ?>"></label>
                <label>Hubungan / peran<input name="role" maxlength="100" required value="<?= manageEscape((string) $familyForm['role']) ?>"></label>
                <label>URL foto (opsional)<input name="avatar_url" maxlength="255" value="<?= manageEscape((string) $familyForm['avatar_url']) ?>"></label>
                <label>Upload avatar (JPG, PNG, WebP; maks. 5 MB)<input type="file" name="avatar_file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
                <label>Urutan<input type="number" name="sort_order" value="<?= manageEscape((string) $familyForm['sort_order']) ?>"></label>
                <label class="manage-full">Deskripsi dukungan<textarea name="support_quote" rows="3" required><?= manageEscape((string) $familyForm['support_quote']) ?></textarea></label>
              </div>
              <button type="submit" class="btn btn-gradient"><?= $editFamily ? 'Simpan anggota' : 'Tambah anggota keluarga' ?></button>
            </form>
            <div class="manage-table-wrap"><table class="manage-table"><thead><tr><th>Nama</th><th>Peran</th><th>Dukungan</th><th>Aksi</th></tr></thead><tbody>
              <?php foreach ($familyMembers as $member): ?>
                <tr><td><?= manageEscape($member['name']) ?></td><td><?= manageEscape($member['role']) ?></td><td><?= manageEscape($member['support_quote']) ?></td><td class="manage-actions">
                  <a class="btn btn-outline btn-sm" href="manage.php?tab=family&amp;edit_family=<?= (int) $member['id'] ?>#keluarga-admin">Edit</a>
                  <form method="post" onsubmit="return confirm('Hapus anggota keluarga ini?')"><input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="tab" value="family"><input type="hidden" name="action" value="delete_family"><input type="hidden" name="id" value="<?= (int) $member['id'] ?>"><button class="btn btn-outline btn-sm" type="submit">Hapus</button></form>
                </td></tr>
              <?php endforeach; ?>
            </tbody></table></div>
          </section>
        <?php endif; ?>

        <?php if ($activeTab === 'social'): ?>
          <section class="manage-section panel" id="sosial-admin">
            <div class="manage-section-heading">
              <div><span class="section-eyebrow">Sosial Media</span><h2><?= $editSocial ? 'Edit link sosial' : 'Tambah link sosial' ?></h2></div>
              <?php if ($editSocial): ?><a href="manage.php?tab=social#sosial-admin" class="btn btn-outline">Batal edit</a><?php endif; ?>
            </div>
            <form method="post" class="manage-form">
              <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="action" value="save_social"><input type="hidden" name="tab" value="social"><input type="hidden" name="id" value="<?= manageEscape((string) $socialForm['id']) ?>">
              <div class="manage-form-grid">
                <label>Platform<input name="platform" maxlength="50" required value="<?= manageEscape((string) $socialForm['platform']) ?>"></label>
                <label>Username<input name="username" maxlength="100" required value="<?= manageEscape((string) $socialForm['username']) ?>"></label>
                <label>URL<input name="url" maxlength="255" required value="<?= manageEscape((string) $socialForm['url']) ?>"></label>
                <label>Ikon<select name="icon_key"><?php foreach (['activity', 'strava', 'instagram', 'youtube', 'mail'] as $icon): ?><option value="<?= manageEscape($icon) ?>" <?= $socialForm['icon_key'] === $icon ? 'selected' : '' ?>><?= manageEscape(ucfirst($icon)) ?></option><?php endforeach; ?></select></label>
                <label>Urutan<input type="number" name="sort_order" value="<?= manageEscape((string) $socialForm['sort_order']) ?>"></label>
              </div>
              <button type="submit" class="btn btn-gradient"><?= $editSocial ? 'Simpan link sosial' : 'Tambah link sosial' ?></button>
            </form>
            <div class="manage-table-wrap"><table class="manage-table"><thead><tr><th>Platform</th><th>Username</th><th>URL</th><th>Aksi</th></tr></thead><tbody>
              <?php foreach ($socialLinks as $social): ?>
                <tr><td><?= manageEscape($social['platform']) ?></td><td><?= manageEscape($social['username']) ?></td><td><?= manageEscape($social['url']) ?></td><td class="manage-actions">
                  <a class="btn btn-outline btn-sm" href="manage.php?tab=social&amp;edit_social=<?= (int) $social['id'] ?>#sosial-admin">Edit</a>
                  <form method="post" onsubmit="return confirm('Hapus link sosial ini?')"><input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="tab" value="social"><input type="hidden" name="action" value="delete_social"><input type="hidden" name="id" value="<?= (int) $social['id'] ?>"><button class="btn btn-outline btn-sm" type="submit">Hapus</button></form>
                </td></tr>
              <?php endforeach; ?>
            </tbody></table></div>
          </section>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</body>
</html>
