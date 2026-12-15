<?php
/**
 * Koneksi Database PDO MySQL (Singleton)
 */

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        exit(
            '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Kesalahan Koneksi Database</title></head>'
            . '<body style="font-family:sans-serif;padding:2rem;background:#f8fafc;color:#1e293b;">'
            . '<h2>Koneksi Database Gagal</h2>'
            . '<p>Pastikan layanan MySQL/MariaDB berjalan dan database <strong>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</strong> sudah di-import dari file <code>database/fixkampus.sql</code>.</p>'
            . '<p style="color:#64748b;font-size:0.9rem;">Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
            . '</body></html>'
        );
    }

    return $pdo;
}
