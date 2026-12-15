<?php
/**
 * Konfigurasi Utama Aplikasi FixKampus
 */

date_default_timezone_set('Asia/Makassar');

define('APP_NAME', 'FixKampus');
define('APP_TITLE', 'FixKampus — Pengaduan Fasilitas Kampus');
define('APP_CAMPUS', 'Universitas DIPA Makassar');

// Konfigurasi Database MySQL
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'fixkampus');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Konfigurasi Upload Foto
define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
define('UPLOAD_DIR', ROOT_PATH . '/uploads');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB per file
define('MAX_UPLOAD_FILES', 5);
define('ALLOWED_MIME_TYPES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
]);

// Kategori Fasilitas Kampus (sesuai makalah Bab 1.1 & 4.2)
define('KATEGORI_FASILITAS', [
    'Kelistrikan',
    'Pendingin Ruangan (AC)',
    'Meja & Kursi',
    'Komputer & Proyektor',
    'Toilet & Sanitasi',
    'Jaringan & Wi-Fi',
    'Bangunan & Pintu/Jendela',
    'Lainnya',
]);

// Daftar Status Pengaduan (Bab 3.10)
define('STATUS_PENGADUAN', [
    'Dikirim',
    'Menunggu Verifikasi',
    'Diproses',
    'Selesai',
    'Ditolak',
]);

/**
 * Menghitung base URL path secara otomatis (mendukung Laragon, XAMPP, dan php -S)
 */
function base_path(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
    $rootPath = str_replace('\\', '/', realpath(ROOT_PATH) ?: ROOT_PATH);

    if ($docRoot !== '' && strpos($rootPath, $docRoot) === 0) {
        $relative = substr($rootPath, strlen($docRoot));
        $cached = rtrim($relative, '/');
        return $cached;
    }

    // Fallback berdasarkan selisih folder script terhadap ROOT_PATH
    $scriptFile = isset($_SERVER['SCRIPT_FILENAME']) ? str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME']) ?: '') : '';
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
    if ($scriptFile !== '' && strpos($scriptFile, $rootPath) === 0) {
        $relScript = substr($scriptFile, strlen($rootPath));
        if ($relScript !== '' && substr($scriptName, -strlen($relScript)) === $relScript) {
            $cached = rtrim(substr($scriptName, 0, -strlen($relScript)), '/');
            return $cached;
        }
    }

    $cached = '';
    return $cached;
}

function url(string $path = ''): string
{
    $base = base_path();
    $clean = '/' . ltrim($path, '/');
    return ($base === '' ? '' : $base) . ($path === '' ? '/' : $clean);
}
