<?php
/**
 * Konfigurasi koneksi database MySQL menggunakan PDO.
 * Didesain untuk environment lokal (XAMPP/Laragon) dengan error handling yang aman.
 */

declare(strict_types=1);

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'royyan_personal');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

$pdo = null;
$dbConnectionError = null;

try {
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Catat detail error di server log tanpa mengekspos kredensial ke pengunjung
    error_log('[Royyan Web] Koneksi database gagal: ' . $e->getMessage());
    $dbConnectionError = 'Koneksi ke database belum siap. Pastikan layanan MySQL aktif dan file database.sql sudah diimpor.';
}
