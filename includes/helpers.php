<?php
/**
 * Fungsi Helper Umum, Upload Foto, Nomor Laporan, dan Riwayat Status
 */

require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_tanggal(?string $datetime, bool $withTime = true): string
{
    if (empty($datetime)) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return e($datetime);
    }
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    $d = (int) date('j', $ts);
    $m = $bulan[(int) date('n', $ts)] ?? date('m', $ts);
    $y = date('Y', $ts);
    if ($withTime) {
        return sprintf('%d %s %s, %s WITA', $d, $m, $y, date('H:i', $ts));
    }
    return sprintf('%d %s %s', $d, $m, $y);
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'Dikirim'             => 'bg-sky-50 text-sky-700 border-sky-200/80',
        'Menunggu Verifikasi' => 'bg-amber-50 text-amber-700 border-amber-200/80',
        'Diproses'            => 'bg-blue-50 text-blue-700 border-blue-200/80',
        'Selesai'             => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'Ditolak'             => 'bg-rose-50 text-rose-700 border-rose-200/80',
        default               => 'bg-zinc-100 text-zinc-700 border-zinc-200',
    };
}

function status_dot_color(string $status): string
{
    return match ($status) {
        'Dikirim'             => 'bg-sky-500',
        'Menunggu Verifikasi' => 'bg-amber-500',
        'Diproses'            => 'bg-blue-500',
        'Selesai'             => 'bg-emerald-500',
        'Ditolak'             => 'bg-rose-500',
        default               => 'bg-zinc-400',
    };
}

function role_label(string $role, ?string $subRole = null): string
{
    return match ($role) {
        'admin'   => 'Admin Sarpras',
        'petugas' => 'Petugas Fasilitas',
        'pelapor' => 'Pelapor' . ($subRole ? ' (' . ucfirst($subRole) . ')' : ''),
        default   => ucfirst($role),
    };
}

/**
 * Membuat nomor laporan unik, contoh: FK-20261213-0005
 */
function generate_nomor_laporan(PDO $pdo): string
{
    $prefix = 'FK-' . date('Ymd') . '-';
    $stmt = $pdo->prepare('SELECT nomor_laporan FROM pengaduan WHERE nomor_laporan LIKE ? ORDER BY id_pengaduan DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();

    $nextSeq = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $matches)) {
        $nextSeq = (int) $matches[1] + 1;
    }

    return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
}

/**
 * Mencatat perubahan status ke tabel riwayat_status
 */
function tambah_riwayat_status(PDO $pdo, int $idPengaduan, ?int $idAktor, string $status, string $catatan = ''): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO riwayat_status (id_pengaduan, id_aktor, status, tanggal, catatan) VALUES (?, ?, ?, NOW(), ?)'
    );
    $stmt->execute([$idPengaduan, $idAktor, $status, $catatan !== '' ? $catatan : null]);
}

/**
 * Mengunggah satu atau beberapa foto bukti pengaduan ke folder uploads/
 * Mengembalikan ['uploaded' => [...], 'errors' => [...]]
 */
function proses_upload_foto(PDO $pdo, int $idPengaduan, array $filesInput): array
{
    $result = ['uploaded' => 0, 'errors' => []];

    if (empty($filesInput['name'])) {
        return $result;
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // Normalisasi struktur $_FILES untuk single maupun multiple upload
    $names     = is_array($filesInput['name']) ? $filesInput['name'] : [$filesInput['name']];
    $tmpNames  = is_array($filesInput['tmp_name']) ? $filesInput['tmp_name'] : [$filesInput['tmp_name']];
    $errors    = is_array($filesInput['error']) ? $filesInput['error'] : [$filesInput['error']];
    $sizes     = is_array($filesInput['size']) ? $filesInput['size'] : [$filesInput['size']];

    // Hitung foto eksisting agar total tidak melebihi batas
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM foto_pengaduan WHERE id_pengaduan = ?');
    $countStmt->execute([$idPengaduan]);
    $existingCount = (int) $countStmt->fetchColumn();

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $insertStmt = $pdo->prepare(
        'INSERT INTO foto_pengaduan (id_pengaduan, nama_file, lokasi_file) VALUES (?, ?, ?)'
    );

    foreach ($names as $idx => $origName) {
        $err = $errors[$idx] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($err !== UPLOAD_ERR_OK) {
            $result['errors'][] = "File \"$origName\" gagal diunggah (kode error: $err).";
            continue;
        }
        if ($existingCount + $result['uploaded'] >= MAX_UPLOAD_FILES) {
            $result['errors'][] = 'Maksimal ' . MAX_UPLOAD_FILES . ' foto per pengaduan.';
            break;
        }

        $size = (int) ($sizes[$idx] ?? 0);
        if ($size <= 0 || $size > MAX_UPLOAD_SIZE) {
            $result['errors'][] = "File \"$origName\" melebihi batas ukuran 5 MB.";
            continue;
        }

        $tmpPath = $tmpNames[$idx] ?? '';
        if (!is_uploaded_file($tmpPath)) {
            $result['errors'][] = "File \"$origName\" tidak valid.";
            continue;
        }

        $mime = $finfo->file($tmpPath);
        if (!isset(ALLOWED_MIME_TYPES[$mime])) {
            $result['errors'][] = "Format file \"$origName\" tidak didukung (gunakan JPG, PNG, WEBP, atau GIF).";
            continue;
        }

        $ext = ALLOWED_MIME_TYPES[$mime];
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($origName, PATHINFO_FILENAME));
        $safeBase = substr($safeBase ?: 'foto', 0, 40);
        $storedName = sprintf('laporan_%d_%s_%s.%s', $idPengaduan, date('YmdHis'), bin2hex(random_bytes(4)), $ext);
        $targetPath = UPLOAD_DIR . '/' . $storedName;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            $result['errors'][] = "Gagal menyimpan file \"$origName\" ke server.";
            continue;
        }

        $relativePath = 'uploads/' . $storedName;
        $insertStmt->execute([$idPengaduan, $origName, $relativePath]);
        $result['uploaded']++;
    }

    return $result;
}

function get_pengaduan_fotos(PDO $pdo, int $idPengaduan): array
{
    $stmt = $pdo->prepare('SELECT * FROM foto_pengaduan WHERE id_pengaduan = ? ORDER BY id_foto ASC');
    $stmt->execute([$idPengaduan]);
    return $stmt->fetchAll();
}

function get_pengaduan_riwayat(PDO $pdo, int $idPengaduan): array
{
    $stmt = $pdo->prepare(
        'SELECT r.*, u.nama AS nama_aktor, u.role AS role_aktor
         FROM riwayat_status r
         LEFT JOIN pengguna u ON r.id_aktor = u.id_pengguna
         WHERE r.id_pengaduan = ?
         ORDER BY r.tanggal ASC, r.id_riwayat ASC'
    );
    $stmt->execute([$idPengaduan]);
    return $stmt->fetchAll();
}

function salam_waktu(): string
{
    $hour = (int) date('G');
    if ($hour >= 4 && $hour < 11) {
        return 'Selamat Pagi';
    }
    if ($hour >= 11 && $hour < 15) {
        return 'Selamat Siang';
    }
    if ($hour >= 15 && $hour < 18) {
        return 'Selamat Sore';
    }
    return 'Selamat Malam';
}

function nama_depan(string $nama): string
{
    $parts = preg_split('/\s+/', trim($nama));
    return $parts[0] ?: $nama;
}

/**
 * Warna & SVG ikon per kategori fasilitas (mengikuti palet aksen Finora)
 */
function kategori_meta(string $kategori): array
{
    return match ($kategori) {
        'Kelistrikan' => [
            'color' => '#d97706',
            'bg'    => '#fef3c7',
            'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
        ],
        'Pendingin Ruangan (AC)' => [
            'color' => '#0284c7',
            'bg'    => '#e0f2fe',
            'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M2 12h20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07"/></svg>',
        ],
        'Meja & Kursi' => [
            'color' => '#0f7653',
            'bg'    => '#e6f4ee',
            'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 10h16v4H4zM6 14v6M18 14v6M7 10V5h10v5"/></svg>',
        ],
        'Komputer & Proyektor' => [
            'color' => '#7c3aed',
            'bg'    => '#ede9fe',
            'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>',
        ],
        'Toilet & Sanitasi' => [
            'color' => '#0d9488',
            'bg'    => '#ccfbf1',
            'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>',
        ],
        'Jaringan & Wi-Fi' => [
            'color' => '#2563eb',
            'bg'    => '#dbeafe',
            'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0M1.42 9a16 16 0 0 1 21.16 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>',
        ],
        'Bangunan & Pintu/Jendela' => [
            'color' => '#e11d48',
            'bg'    => '#ffe4e6',
            'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>',
        ],
        default => [
            'color' => '#475569',
            'bg'    => '#f1f5f9',
            'svg'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>',
        ],
    };
}

/**
 * Mengambil item singkat untuk daftar "Laporan/Tugas Terbaru" di sidebar
 */
function get_sidebar_recent_items(PDO $pdo, array $user): array
{
    try {
        if ($user['role'] === 'admin') {
            $rows = $pdo->query(
                'SELECT id_pengaduan, nomor_laporan, kategori, lokasi, status FROM pengaduan ORDER BY tanggal DESC LIMIT 4'
            )->fetchAll();
            $base = '/admin/detail_pengaduan.php?id=';
        } elseif ($user['role'] === 'petugas') {
            $pt = current_petugas();
            if (!$pt) {
                return [];
            }
            $st = $pdo->prepare(
                'SELECT id_pengaduan, nomor_laporan, kategori, lokasi, status FROM pengaduan WHERE id_petugas = ? ORDER BY (status = "Diproses") DESC, tanggal DESC LIMIT 4'
            );
            $st->execute([$pt['id_petugas']]);
            $rows = $st->fetchAll();
            $base = '/petugas/detail_tugas.php?id=';
        } else {
            $st = $pdo->prepare(
                'SELECT id_pengaduan, nomor_laporan, kategori, lokasi, status FROM pengaduan WHERE id_pengguna = ? ORDER BY tanggal DESC LIMIT 4'
            );
            $st->execute([$user['id_pengguna']]);
            $rows = $st->fetchAll();
            $base = '/pelapor/detail.php?id=';
        }

        foreach ($rows as &$r) {
            $r['href'] = url($base . (int) $r['id_pengaduan']);
        }
        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Ringkasan metrik untuk kartu bawah sidebar (mirip quota card pada referensi UI)
 */
function get_sidebar_summary(PDO $pdo, array $user): array
{
    try {
        if ($user['role'] === 'admin') {
            $row = $pdo->query(
                'SELECT COUNT(*) AS total, SUM(status = "Selesai") AS selesai, SUM(status IN ("Dikirim", "Menunggu Verifikasi")) AS pending FROM pengaduan'
            )->fetch();
            $total = (int) ($row['total'] ?? 0);
            $done = (int) ($row['selesai'] ?? 0);
            $pending = (int) ($row['pending'] ?? 0);
            return [
                'numerator' => $done,
                'denominator' => $total,
                'label' => $pending > 0 ? "$pending laporan menunggu verifikasi" : 'Semua laporan telah diverifikasi',
                'cta' => 'Verifikasi Antrean',
                'href' => url('/admin/pengaduan.php?status=Menunggu+Verifikasi'),
            ];
        }
        if ($user['role'] === 'petugas') {
            $pt = current_petugas();
            $total = 0;
            $done = 0;
            $active = 0;
            if ($pt) {
                $st = $pdo->prepare('SELECT COUNT(*) AS total, SUM(status = "Selesai") AS selesai, SUM(status = "Diproses") AS aktif FROM pengaduan WHERE id_petugas = ?');
                $st->execute([$pt['id_petugas']]);
                $row = $st->fetch();
                $total = (int) ($row['total'] ?? 0);
                $done = (int) ($row['selesai'] ?? 0);
                $active = (int) ($row['aktif'] ?? 0);
            }
            return [
                'numerator' => $done,
                'denominator' => $total,
                'label' => $active > 0 ? "$active tugas aktif sedang ditangani" : 'Seluruh tugas telah selesai',
                'cta' => 'Buka Daftar Tugas',
                'href' => url('/petugas/tugas.php?status=Diproses'),
            ];
        }

        $st = $pdo->prepare('SELECT COUNT(*) AS total, SUM(status = "Selesai") AS selesai FROM pengaduan WHERE id_pengguna = ?');
        $st->execute([$user['id_pengguna']]);
        $row = $st->fetch();
        $total = (int) ($row['total'] ?? 0);
        $done = (int) ($row['selesai'] ?? 0);
        return [
            'numerator' => $done,
            'denominator' => $total,
            'label' => 'Laporan selesai dari total pengaduan Anda',
            'cta' => '+ Buat Pengaduan',
            'href' => url('/pelapor/buat_pengaduan.php'),
        ];
    } catch (Throwable $e) {
        return [
            'numerator' => 0,
            'denominator' => 0,
            'label' => 'Sistem pengaduan fasilitas kampus',
            'cta' => 'Dashboard',
            'href' => url('/index.php'),
        ];
    }
}

/**
 * Menghitung notifikasi aksi yang perlu perhatian pada topbar bell
 */
function get_topbar_notification(PDO $pdo, array $user): array
{
    if ($user['role'] === 'admin') {
        $cnt = (int) $pdo->query('SELECT COUNT(*) FROM pengaduan WHERE status IN ("Dikirim", "Menunggu Verifikasi")')->fetchColumn();
        return [
            'count' => $cnt,
            'label' => $cnt > 0 ? "$cnt laporan menunggu verifikasi" : 'Tidak ada antrean verifikasi',
            'href'  => url('/admin/pengaduan.php?status=Menunggu+Verifikasi'),
        ];
    }
    if ($user['role'] === 'petugas') {
        $pt = current_petugas();
        $cnt = 0;
        if ($pt) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM pengaduan WHERE id_petugas = ? AND status = "Diproses"');
            $st->execute([$pt['id_petugas']]);
            $cnt = (int) $st->fetchColumn();
        }
        return [
            'count' => $cnt,
            'label' => $cnt > 0 ? "$cnt tugas aktif perlu ditangani" : 'Semua tugas selesai',
            'href'  => url('/petugas/tugas.php?status=Diproses'),
        ];
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM pengaduan WHERE id_pengguna = ? AND status = "Ditolak"');
    $st->execute([$user['id_pengguna']]);
    $cnt = (int) $st->fetchColumn();
    return [
        'count' => $cnt,
        'label' => $cnt > 0 ? "$cnt laporan perlu diperbaiki" : 'Semua laporan terpantau',
        'href'  => url('/pelapor/riwayat.php?status=Ditolak'),
    ];
}
