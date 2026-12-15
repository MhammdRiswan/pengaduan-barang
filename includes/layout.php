<?php
/**
 * Komponen Layout HTML Bersama — Desain Modern FlowAI-Inspired dengan Tailwind CSS
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

function render_flash_messages(): void
{
    $flashes = get_flashes();
    if (empty($flashes)) {
        return;
    }
    foreach ($flashes as $flash) {
        $type = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true) ? $flash['type'] : 'info';
        $styles = match ($type) {
            'success' => 'border-emerald-200 bg-emerald-50/90 text-emerald-900',
            'danger'  => 'border-rose-200 bg-rose-50/90 text-rose-900',
            'warning' => 'border-amber-200 bg-amber-50/90 text-amber-900',
            default   => 'border-sky-200 bg-sky-50/90 text-sky-900',
        };
        echo '<div class="mb-4 flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-xs sm:text-sm font-medium shadow-2xs ' . $styles . '" role="alert">';
        echo '<span>' . e($flash['message']) . '</span>';
        echo '<button type="button" onclick="this.parentElement.remove()" aria-label="Tutup" class="shrink-0 rounded-md px-1.5 py-0.5 text-base leading-none opacity-60 hover:opacity-100 cursor-pointer">&times;</button>';
        echo '</div>';
    }
}

function get_nav_items(string $role, array $notif = []): array
{
    $badgeCount = (int) ($notif['count'] ?? 0);
    return match ($role) {
        'admin' => [
            ['label' => 'Dashboard', 'href' => url('/admin/dashboard.php'), 'key' => 'dashboard', 'icon' => 'grid', 'section' => 'main'],
            ['label' => 'Semua Pengaduan', 'href' => url('/admin/pengaduan.php'), 'key' => 'pengaduan', 'icon' => 'list', 'section' => 'main', 'badge' => $badgeCount > 0 ? (string) $badgeCount : null, 'badgeClass' => 'bg-sky-50 text-sky-700 border-sky-200/80'],
            ['label' => 'Data Petugas', 'href' => url('/admin/petugas.php'), 'key' => 'petugas', 'icon' => 'wrench', 'section' => 'main'],
            ['label' => 'Data Pengguna', 'href' => url('/admin/pengguna.php'), 'key' => 'pengguna', 'icon' => 'users', 'section' => 'main'],
            ['label' => 'Profil & Pengaturan', 'href' => url('/profil.php'), 'key' => 'profil', 'icon' => 'settings', 'section' => 'manage'],
        ],
        'petugas' => [
            ['label' => 'Dashboard', 'href' => url('/petugas/dashboard.php'), 'key' => 'dashboard', 'icon' => 'grid', 'section' => 'main'],
            ['label' => 'Daftar Tugas', 'href' => url('/petugas/tugas.php'), 'key' => 'tugas', 'icon' => 'wrench', 'section' => 'main', 'badge' => $badgeCount > 0 ? (string) $badgeCount : null, 'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80'],
            ['label' => 'Profil & Pengaturan', 'href' => url('/profil.php'), 'key' => 'profil', 'icon' => 'settings', 'section' => 'manage'],
        ],
        default => [
            ['label' => 'Dashboard', 'href' => url('/pelapor/dashboard.php'), 'key' => 'dashboard', 'icon' => 'grid', 'section' => 'main'],
            ['label' => 'Buat Pengaduan', 'href' => url('/pelapor/buat_pengaduan.php'), 'key' => 'buat', 'icon' => 'plus', 'section' => 'main'],
            ['label' => 'Riwayat Laporan', 'href' => url('/pelapor/riwayat.php'), 'key' => 'riwayat', 'icon' => 'list', 'section' => 'main', 'badge' => $badgeCount > 0 ? $badgeCount . ' revisi' : null, 'badgeClass' => 'bg-amber-50 text-amber-700 border-amber-200/80'],
            ['label' => 'Profil & Pengaturan', 'href' => url('/profil.php'), 'key' => 'profil', 'icon' => 'settings', 'section' => 'manage'],
        ],
    };
}

function get_search_action(string $role): string
{
    return match ($role) {
        'admin'   => url('/admin/pengaduan.php'),
        'petugas' => url('/petugas/tugas.php'),
        default   => url('/pelapor/riwayat.php'),
    };
}

function get_topbar_quick_action(string $role): array
{
    return match ($role) {
        'admin'   => ['label' => 'Antrean Verifikasi', 'href' => url('/admin/pengaduan.php?status=Menunggu+Verifikasi')],
        'petugas' => ['label' => 'Tugas Aktif', 'href' => url('/petugas/tugas.php?status=Diproses')],
        default   => ['label' => 'Lapor Cepat', 'href' => url('/pelapor/buat_pengaduan.php')],
    };
}

function svg_icon(string $name, string $class = 'w-4 h-4'): string
{
    return match ($name) {
        'grid' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
        'plus' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>',
        'list' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 6h11M9 12h11M9 18h11M5 6h.01M5 12h.01M5 18h.01"/></svg>',
        'wrench' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
        'users' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'user' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'settings' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        'search' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
        'bell' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
        'logout' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
        'sparkle' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/><path d="M19 16l.8 1.8L21.5 18.5l-1.7.7L19 21l-.8-1.8-1.7-.7 1.7-.7L19 16z"/></svg>',
        'check-circle' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9 12.2l2 2 4-4.2"/></svg>',
        'calendar' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
        'panel' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>',
        'dotted-circle' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="2.5 3"><circle cx="12" cy="12" r="8"/></svg>',
        'brand' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
        'leaf' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="currentColor"><path d="M17 8C8 10 5.9 16.17 3.82 21.34L5.71 22l1-2.3A4.49 4.49 0 0 0 8 20C19 20 22 3 22 3c-1 2-8 2.25-13 3.25S2 11.5 2 13.5s1.75 3.75 1.75 3.75C7 8 17 8 17 8z"/></svg>',
        'arrow-right' => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>',
        default => '',
    };
}

function render_header(string $pageTitle, string $activeNav = '', bool $showHeadingBar = true): void
{
    $user = current_user();
    $role = $user['role'] ?? 'pelapor';
    $notif = $user ? get_topbar_notification(db(), $user) : ['count' => 0, 'label' => '', 'href' => '#'];
    $navItems = $user ? get_nav_items($role, $notif) : [];
    $mainNavs = array_filter($navItems, fn($i) => ($i['section'] ?? 'main') === 'main');
    $manageNavs = array_filter($navItems, fn($i) => ($i['section'] ?? 'main') === 'manage');
    $recentItems = $user ? get_sidebar_recent_items(db(), $user) : [];
    $summary = $user ? get_sidebar_summary(db(), $user) : ['numerator' => 0, 'denominator' => 0, 'label' => '', 'cta' => 'Dashboard', 'href' => '#'];
    $quickAct = get_topbar_quick_action($role);
    $searchQuery = trim($_GET['q'] ?? '');
    $pctSummary = $summary['denominator'] > 0 ? min(100, (int) round(($summary['numerator'] / $summary['denominator']) * 100)) : 0;
    ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('/assets/css/tailwind.css')) ?>">
</head>

<body class="min-h-screen bg-[#f7f8fa] text-zinc-900 antialiased">
    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebarBackdrop" class="fixed inset-0 z-40 hidden bg-zinc-900/30 backdrop-blur-[1px] lg:hidden"></div>

    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-zinc-200/80 bg-white transition-transform duration-200 ease-out lg:static lg:translate-x-0">
            <!-- Brand Header -->
            <div class="flex h-14 shrink-0 items-center justify-between border-b border-zinc-100 px-4">
                <a href="<?= e(dashboard_url_for_role($role)) ?>" class="flex items-center gap-2.5">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-zinc-900 text-white shadow-2xs">
                        <?= svg_icon('brand', 'w-3.5 h-3.5') ?>
                    </span>
                    <span class="text-sm font-bold tracking-tight text-zinc-900"><?= e(APP_NAME) ?></span>
                </a>
                <button type="button" id="sidebarCloseBtn"
                    class="rounded-md p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-600 lg:hidden"
                    aria-label="Tutup Menu">
                    <?= svg_icon('panel', 'w-4 h-4') ?>
                </button>
                <span class="hidden rounded-md p-1 text-zinc-400 lg:inline-flex" title="<?= e(APP_CAMPUS) ?>">
                    <?= svg_icon('panel', 'w-4 h-4') ?>
                </span>
            </div>

            <!-- Scrollable Nav Area -->
            <div class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                <!-- Menu Utama -->
                <div>
                    <div class="mb-2 flex items-center gap-1.5 px-2.5 text-[11px] font-medium text-zinc-400">
                        <?= svg_icon('dotted-circle', 'w-3.5 h-3.5 text-zinc-400') ?>
                        <span>Menu Utama</span>
                    </div>
                    <nav class="space-y-0.5" aria-label="Menu Utama">
                        <?php foreach ($mainNavs as $item):
                            $isActive = $activeNav === $item['key'];
                        ?>
                        <a href="<?= e($item['href']) ?>"
                            class="flex items-center justify-between rounded-lg px-2.5 py-2 text-[13px] transition-colors <?= $isActive ? 'bg-zinc-100/90 font-semibold text-zinc-900' : 'font-medium text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900' ?>">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span
                                    class="<?= $isActive ? 'text-zinc-900' : 'text-zinc-400' ?>"><?= svg_icon($item['icon'], 'w-4 h-4') ?></span>
                                <span class="truncate"><?= e($item['label']) ?></span>
                            </span>
                            <?php if (!empty($item['badge'])): ?>
                            <span
                                class="ml-2 rounded-md border px-1.5 py-0.5 text-[10.5px] font-semibold <?= e($item['badgeClass'] ?? 'bg-zinc-100 text-zinc-700 border-zinc-200') ?>">
                                <?= e($item['badge']) ?>
                            </span>
                            <?php endif; ?>
                        </a>
                        <?php endforeach; ?>
                    </nav>
                </div>

                <!-- Manajemen / Pengaturan -->
                <div>
                    <div class="mb-2 flex items-center gap-1.5 px-2.5 text-[11px] font-medium text-zinc-400">
                        <?= svg_icon('dotted-circle', 'w-3.5 h-3.5 text-zinc-400') ?>
                        <span>Pengaturan</span>
                    </div>
                    <nav class="space-y-0.5" aria-label="Pengaturan">
                        <?php foreach ($manageNavs as $item):
                            $isActive = $activeNav === $item['key'];
                        ?>
                        <a href="<?= e($item['href']) ?>"
                            class="flex items-center justify-between rounded-lg px-2.5 py-2 text-[13px] transition-colors <?= $isActive ? 'bg-zinc-100/90 font-semibold text-zinc-900' : 'font-medium text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900' ?>">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span
                                    class="<?= $isActive ? 'text-zinc-900' : 'text-zinc-400' ?>"><?= svg_icon($item['icon'], 'w-4 h-4') ?></span>
                                <span class="truncate"><?= e($item['label']) ?></span>
                            </span>
                        </a>
                        <?php endforeach; ?>
                        <!-- <div class="flex items-center justify-between rounded-lg px-2.5 py-2 text-[13px] font-medium text-zinc-500">
                            <span class="flex items-center gap-2.5">
                                <span class="h-4 w-4 rounded-full border border-zinc-300 bg-zinc-50 flex items-center justify-center text-[9px]">☀</span>
                                <span>Mode Kampus</span>
                            </span>
                            <span class="rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-600">Aktif</span>
                        </div> -->
                    </nav>
                </div>

                <!-- Aktivitas / Laporan Terbaru di Sidebar -->
                <?php if (!empty($recentItems)): ?>
                <div class="border-t border-zinc-100 pt-4">
                    <div class="mb-2 flex items-center justify-between px-2.5 text-[11px] font-medium text-zinc-400">
                        <span class="flex items-center gap-1.5">
                            <?= svg_icon('dotted-circle', 'w-3.5 h-3.5 text-zinc-400') ?>
                            <span><?= $role === 'petugas' ? 'Tugas Terkini' : 'Laporan Terkini' ?></span>
                        </span>
                        <a href="<?= e(get_search_action($role)) ?>" class="text-zinc-400 hover:text-zinc-700"
                            title="Lihat Semua">+</a>
                    </div>
                    <div class="space-y-0.5">
                        <?php foreach ($recentItems as $ri):
                                $meta = kategori_meta($ri['kategori']);
                            ?>
                        <a href="<?= e($ri['href']) ?>"
                            class="group flex items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-[12.5px] text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900">
                            <span class="flex items-center gap-2 min-w-0">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md"
                                    style="background: <?= e($meta['bg']) ?>; color: <?= e($meta['color']) ?>;">
                                    <span class="w-3 h-3 block [&>svg]:w-full [&>svg]:h-full"><?= $meta['svg'] ?></span>
                                </span>
                                <span class="truncate"><?= e($ri['lokasi']) ?></span>
                            </span>
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full <?= e(status_dot_color($ri['status'])) ?>"
                                title="<?= e($ri['status']) ?>"></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar Bottom Summary & User Profile -->
            <div class="shrink-0 space-y-2.5 border-t border-zinc-100 p-3">
                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3">
                    <div class="flex items-center justify-between text-xs font-semibold text-zinc-900">
                        <span class="flex items-center gap-1.5 tabular-nums">
                            <span class="text-amber-500">⚡</span>
                            <?= (int) $summary['numerator'] ?>/<?= (int) $summary['denominator'] ?>
                            <span class="font-normal text-zinc-500">Selesai</span>
                        </span>
                        <span class="text-[11px] font-medium text-zinc-500 tabular-nums"><?= $pctSummary ?>%</span>
                    </div>
                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200/80">
                        <div class="h-full rounded-full bg-zinc-900 transition-all" style="width: <?= $pctSummary ?>%;">
                        </div>
                    </div>
                    <p class="mt-1.5 text-[11px] leading-snug text-zinc-500"><?= e($summary['label']) ?></p>
                    <a href="<?= e($summary['href']) ?>"
                        class="mt-2.5 flex w-full items-center justify-center rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-[11.5px] font-medium text-zinc-800 shadow-2xs transition hover:bg-zinc-100">
                        <?= e($summary['cta']) ?>
                    </a>
                </div>

                <?php if ($user): ?>
                <div
                    class="flex items-center justify-between gap-2 rounded-xl border border-zinc-200/70 bg-white px-2.5 py-2">
                    <a href="<?= e(url('/profil.php')) ?>" class="flex min-w-0 items-center gap-2.5">
                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-semibold text-white">
                            <?= e(strtoupper(mb_substr($user['nama'], 0, 1))) ?>
                        </div>
                        <div class="min-w-0">
                            <div class="truncate text-xs font-semibold text-zinc-900"><?= e($user['nama']) ?></div>
                            <div class="truncate text-[11px] text-zinc-400"><?= e($user['email']) ?></div>
                        </div>
                    </a>
                    <a href="<?= e(url('/logout.php')) ?>"
                        class="shrink-0 rounded-lg p-1.5 text-zinc-400 transition hover:bg-rose-50 hover:text-rose-600"
                        title="Keluar Akun" data-confirm="Yakin ingin keluar dari akun?">
                        <?= svg_icon('logout', 'w-4 h-4') ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Sticky Topbar -->
            <header
                class="sticky top-0 z-30 flex h-14 shrink-0 items-center justify-between gap-4 border-b border-zinc-200/80 bg-white/95 px-4 backdrop-blur lg:px-7">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" id="menuToggle"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 lg:hidden"
                        aria-label="Buka Menu">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="3" y1="6" x2="21" y2="6" />
                            <line x1="3" y1="12" x2="21" y2="12" />
                            <line x1="3" y1="18" x2="21" y2="18" />
                        </svg>
                    </button>
                    <div class="flex items-center gap-2 text-sm font-medium text-zinc-800 truncate">
                        <span class="text-zinc-400"><?= svg_icon('grid', 'w-4 h-4') ?></span>
                        <span class="truncate"><?= e($pageTitle) ?></span>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <form method="GET" action="<?= e(get_search_action($role)) ?>" class="relative hidden sm:block">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-zinc-400">
                            <?= svg_icon('search', 'w-3.5 h-3.5') ?>
                        </span>
                        <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="Cari laporan, lokasi..."
                            aria-label="Pencarian"
                            class="h-9 w-56 md:w-64 rounded-lg border border-zinc-200/90 bg-zinc-50/70 pl-8 pr-3 text-xs text-zinc-800 placeholder:text-zinc-400 transition focus:border-zinc-900 focus:bg-white focus:outline-none">
                    </form>

                    <a href="<?= e($quickAct['href']) ?>"
                        class="hidden md:inline-flex h-9 items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 text-xs font-medium text-zinc-700 shadow-2xs transition hover:bg-zinc-50 hover:text-zinc-900">
                        <span class="text-zinc-500"><?= svg_icon('sparkle', 'w-3.5 h-3.5') ?></span>
                        <span><?= e($quickAct['label']) ?></span>
                    </a>

                    <a href="<?= e($notif['href']) ?>"
                        class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-600 shadow-2xs transition hover:bg-zinc-50 hover:text-zinc-900"
                        title="<?= e($notif['label']) ?>">
                        <?= svg_icon('bell', 'w-4 h-4') ?>
                        <?php if ($notif['count'] > 0): ?>
                        <span
                            class="absolute -right-1 -top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ring-2 ring-white">
                            <?= (int) $notif['count'] ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </div>
            </header>

            <!-- Page Content -->
            <main class="mx-auto w-full max-w-[1440px] flex-1 p-4 sm:p-6 lg:p-7">
                <?php if ($showHeadingBar): ?>
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-zinc-900"><?= e($pageTitle) ?>
                        </h1>
                    </div>
                </div>
                <?php endif; ?>
                <?php render_flash_messages(); ?>
                <?php
}

function render_footer(): void
{
    ?>
            </main>
            <footer class="border-t border-zinc-200/70 bg-white/60 px-6 py-3.5 text-center text-xs text-zinc-400">
                &copy; <?= date('Y') ?> <strong class="font-medium text-zinc-600"><?= e(APP_NAME) ?></strong> — Sistem
                Pengaduan Fasilitas Kampus (<?= e(APP_CAMPUS) ?>)
            </footer>
        </div>
    </div>

    <!-- Photo Lightbox Modal -->
    <div id="photoLightbox"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-zinc-950/85 p-4 backdrop-blur-xs"
        aria-hidden="true">
        <button type="button" id="lightboxClose" aria-label="Tutup Foto"
            class="absolute right-5 top-5 flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-xl text-white transition hover:bg-white/20 cursor-pointer">&times;</button>
        <div class="flex max-h-[90vh] max-w-4xl flex-col items-center gap-3">
            <img src="" alt="Preview Foto Pengaduan" id="lightboxImg"
                class="max-h-[80vh] max-w-full rounded-xl border border-white/15 object-contain shadow-2xl">
            <div id="lightboxCaption" class="text-xs font-medium text-zinc-200"></div>
        </div>
    </div>

    <script src="<?= e(url('/assets/js/app.js')) ?>"></script>
</body>

</html>
<?php
}

function render_auth_header(string $pageTitle): void
{
    ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('/assets/css/tailwind.css')) ?>">
</head>

<body
    class="min-h-screen bg-[#f7f8fa] bg-dot-grid text-zinc-900 antialiased flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-md">
        <?php
}

function render_auth_footer(): void
{
    ?>
    </div>
    <script src="<?= e(url('/assets/js/app.js')) ?>"></script>
</body>

</html>
<?php
}