<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/dashboard_widgets.php';

require_role('pelapor');
$user = current_user();
$pdo = db();

$statStmt = $pdo->prepare(
    'SELECT
        COUNT(*) AS total,
        SUM(status IN ("Dikirim", "Menunggu Verifikasi")) AS menunggu,
        SUM(status = "Diproses") AS diproses,
        SUM(status = "Selesai") AS selesai,
        SUM(status = "Ditolak") AS ditolak
     FROM pengaduan
     WHERE id_pengguna = ?'
);
$statStmt->execute([$user['id_pengguna']]);
$stats = $statStmt->fetch() ?: ['total' => 0, 'menunggu' => 0, 'diproses' => 0, 'selesai' => 0, 'ditolak' => 0];

$total = (int) $stats['total'];
$menunggu = (int) $stats['menunggu'];
$diproses = (int) $stats['diproses'];
$selesai = (int) $stats['selesai'];
$ditolak = (int) $stats['ditolak'];
$completionRate = $total > 0 ? (int) round(($selesai / $total) * 100) : 0;

$katStmt = $pdo->prepare(
    'SELECT kategori, COUNT(*) AS jumlah
     FROM pengaduan
     WHERE id_pengguna = ?
     GROUP BY kategori
     ORDER BY jumlah DESC
     LIMIT 5'
);
$katStmt->execute([$user['id_pengguna']]);
$kategoriStats = $katStmt->fetchAll();

$barStmt = $pdo->prepare(
    'SELECT DATE_FORMAT(tanggal, "%b") AS bln, YEAR(tanggal) AS thn, MONTH(tanggal) AS bln_num, COUNT(*) AS jumlah
     FROM pengaduan
     WHERE id_pengguna = ?
     GROUP BY thn, bln_num, bln
     ORDER BY thn ASC, bln_num ASC
     LIMIT 8'
);
$barStmt->execute([$user['id_pengguna']]);
$monthlyRows = $barStmt->fetchAll();
$barData = [];
if (empty($monthlyRows)) {
    $barData[] = ['label' => date('M'), 'value' => 0];
} else {
    foreach ($monthlyRows as $mr) {
        $barData[] = ['label' => $mr['bln'], 'value' => (int) $mr['jumlah']];
    }
}

$listStmt = $pdo->prepare(
    'SELECT p.*, pt.nama AS nama_petugas
     FROM pengaduan p
     LEFT JOIN petugas pt ON p.id_petugas = pt.id_petugas
     WHERE p.id_pengguna = ?
     ORDER BY p.tanggal DESC
     LIMIT 6'
);
$listStmt->execute([$user['id_pengguna']]);
$recentReports = $listStmt->fetchAll();

$actionableStmt = $pdo->prepare(
    'SELECT * FROM pengaduan
     WHERE id_pengguna = ? AND status IN ("Ditolak", "Menunggu Verifikasi", "Diproses")
     ORDER BY (status = "Ditolak") DESC, tanggal DESC
     LIMIT 4'
);
$actionableStmt->execute([$user['id_pengguna']]);
$actionableList = $actionableStmt->fetchAll();

if (empty($actionableList)) {
    $actionableList = array_slice($recentReports, 0, 4);
}

render_header('Dashboard', 'dashboard', false);
?>

<div class="space-y-6">
    <?php if ($ditolak > 0): ?>
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-xs sm:text-sm text-amber-900">
            <span>Anda memiliki <strong><?= $ditolak ?></strong> laporan berstatus <strong>Ditolak</strong> yang perlu diperbaiki/dilengkapi.</span>
            <a href="<?= e(url('/pelapor/riwayat.php?status=Ditolak')) ?>" class="fk-btn-warning fk-btn-sm">Lihat &amp; Perbaiki</a>
        </div>
    <?php endif; ?>

    <?php
    render_dashboard_header(
        salam_waktu() . ', ' . nama_depan($user['nama']) . '!',
        'Pantau status laporan kerusakan fasilitas kampus yang Anda kirimkan.',
        format_tanggal(date('Y-m-d'), false),
        '+ Buat Pengaduan',
        url('/pelapor/buat_pengaduan.php')
    );

    render_kpi_grid([
        [
            'label' => 'Total Laporan',
            'value' => number_format($total),
            'trend' => $selesai . ' laporan telah selesai',
            'tone'  => 'emerald',
            'icon'  => 'grid',
        ],
        [
            'label' => 'Tingkat Selesai',
            'value' => $completionRate . '%',
            'trend' => $total > 0 ? "$selesai dari $total laporan" : 'Belum ada laporan',
            'tone'  => $completionRate >= 50 ? 'emerald' : 'blue',
            'icon'  => 'sparkle',
        ],
        [
            'label' => 'Sedang Diproses',
            'value' => number_format($diproses),
            'trend' => $menunggu . ' menunggu verifikasi',
            'tone'  => 'blue',
            'icon'  => 'wrench',
        ],
        [
            'label' => 'Perlu Revisi',
            'value' => number_format($ditolak),
            'trend' => $ditolak > 0 ? 'Perlu dilengkapi segera' : 'Semua laporan valid',
            'tone'  => $ditolak > 0 ? 'rose' : 'emerald',
            'icon'  => 'list',
        ],
    ]);
    ?>

    <!-- Tabel Pengaduan Terbaru -->
    <section class="fk-card">
        <div class="fk-card-header">
            <h2 class="fk-card-title">Pengaduan Terbaru Anda</h2>
            <a href="<?= e(url('/pelapor/riwayat.php')) ?>" class="text-xs font-medium text-zinc-500 underline decoration-zinc-300 underline-offset-4 transition hover:text-zinc-900">
                Lihat Semua
            </a>
        </div>
        <?php if (empty($recentReports)): ?>
            <div class="p-10 text-center">
                <p class="text-xs text-zinc-400">Anda belum pernah mengirimkan pengaduan kerusakan fasilitas.</p>
                <a href="<?= e(url('/pelapor/buat_pengaduan.php')) ?>" class="fk-btn-primary mt-3">+ Buat Pengaduan Pertama</a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-100 bg-zinc-50/70 text-[11.5px] font-medium text-zinc-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Lokasi &amp; Nomor</th>
                            <th class="px-4 py-3 font-medium">Kategori</th>
                            <th class="px-4 py-3 font-medium">Petugas</th>
                            <th class="px-4 py-3 font-medium">Tanggal</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <?php foreach ($recentReports as $row):
                            $meta = kategori_meta($row['kategori']);
                        ?>
                            <tr class="transition-colors hover:bg-zinc-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg"
                                              style="background: <?= e($meta['bg']) ?>; color: <?= e($meta['color']) ?>;">
                                            <span class="h-3.5 w-3.5 block [&>svg]:h-full [&>svg]:w-full"><?= $meta['svg'] ?></span>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="truncate font-semibold text-zinc-900"><?= e($row['lokasi']) ?></div>
                                            <div class="font-mono text-[11px] text-zinc-400"><?= e($row['nomor_laporan']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-zinc-600"><?= e($row['kategori']) ?></td>
                                <td class="px-4 py-3.5 text-zinc-600"><?= e($row['nama_petugas'] ?: '-') ?></td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-zinc-500"><?= e(format_tanggal($row['tanggal'], false)) ?></td>
                                <td class="px-4 py-3.5">
                                    <span class="fk-badge <?= e(status_badge_class($row['status'])) ?>"><?= e($row['status']) ?></span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="<?= e(url('/pelapor/detail.php?id=' . $row['id_pengaduan'])) ?>"
                                           class="text-xs font-medium text-zinc-600 transition hover:text-zinc-900">Detail</a>
                                        <?php if ($row['status'] === 'Ditolak'): ?>
                                            <a href="<?= e(url('/pelapor/edit_pengaduan.php?id=' . $row['id_pengaduan'])) ?>"
                                               class="text-xs font-semibold text-amber-600 transition hover:text-amber-700">Perbaiki</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div class="h-3.5 border-t border-zinc-100 bg-hatch-strip opacity-75"></div>
    </section>

    <!-- 4-Card Showcase -->
    <?php
    render_showcase_cards_section(
        'Laporan Berjalan & Terbaru',
        url('/pelapor/riwayat.php'),
        $actionableList,
        '/pelapor/detail.php?id=',
        'Belum ada laporan berjalan saat ini.'
    );
    ?>

    <!-- Analytics Row -->
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <?php
        render_donut_card(
            'Status Pengaduan Saya',
            'Semua Waktu',
            'Laporan',
            $total,
            [
                ['label' => 'Selesai', 'count' => $selesai, 'color' => '#10b981'],
                ['label' => 'Diproses', 'count' => $diproses, 'color' => '#3b82f6'],
                ['label' => 'Menunggu', 'count' => $menunggu, 'color' => '#f59e0b'],
                ['label' => 'Ditolak', 'count' => $ditolak, 'color' => '#f43f5e'],
            ]
        );

        render_bar_chart_card(
            'Aktivitas Laporan Bulanan',
            date('Y'),
            $barData
        );

        render_top_categories_card(
            'Kategori Dilaporkan',
            url('/pelapor/riwayat.php'),
            $kategoriStats,
            $total
        );
        ?>
    </section>
</div>
<?php
render_footer();
