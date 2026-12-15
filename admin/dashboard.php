<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/dashboard_widgets.php';

require_role('admin');
$user = current_user();
$pdo = db();

// Ringkasan status pengaduan
$stats = $pdo->query(
    'SELECT
        COUNT(*) AS total,
        SUM(status IN ("Dikirim", "Menunggu Verifikasi")) AS menunggu,
        SUM(status = "Diproses") AS diproses,
        SUM(status = "Selesai") AS selesai,
        SUM(status = "Ditolak") AS ditolak
     FROM pengaduan'
)->fetch() ?: ['total' => 0, 'menunggu' => 0, 'diproses' => 0, 'selesai' => 0, 'ditolak' => 0];

$total = (int) $stats['total'];
$menunggu = (int) $stats['menunggu'];
$diproses = (int) $stats['diproses'];
$selesai = (int) $stats['selesai'];
$ditolak = (int) $stats['ditolak'];
$completionRate = $total > 0 ? (int) round(($selesai / $total) * 100) : 0;

$petugasAktif = (int) $pdo->query('SELECT COUNT(*) FROM petugas WHERE status_aktif = 1')->fetchColumn();

// Kategori terbanyak
$kategoriStats = $pdo->query(
    'SELECT kategori, COUNT(*) AS jumlah
     FROM pengaduan
     GROUP BY kategori
     ORDER BY jumlah DESC
     LIMIT 5'
)->fetchAll();

// Tren bulanan
$monthlyRows = $pdo->query(
    'SELECT DATE_FORMAT(tanggal, "%b") AS bln, YEAR(tanggal) AS thn, MONTH(tanggal) AS bln_num, COUNT(*) AS jumlah
     FROM pengaduan
     GROUP BY thn, bln_num, bln
     ORDER BY thn ASC, bln_num ASC
     LIMIT 8'
)->fetchAll();
$barData = [];
if (empty($monthlyRows)) {
    $barData[] = ['label' => date('M'), 'value' => 0];
} else {
    foreach ($monthlyRows as $mr) {
        $barData[] = ['label' => $mr['bln'], 'value' => (int) $mr['jumlah']];
    }
}

// Pengaduan terbaru (Main Table)
$recentReports = $pdo->query(
    'SELECT p.*, u.nama AS nama_pelapor, pt.nama AS nama_petugas,
            (SELECT COUNT(*) FROM foto_pengaduan f WHERE f.id_pengaduan = p.id_pengaduan) AS jumlah_foto
     FROM pengaduan p
     JOIN pengguna u ON p.id_pengguna = u.id_pengguna
     LEFT JOIN petugas pt ON p.id_petugas = pt.id_petugas
     ORDER BY p.tanggal DESC
     LIMIT 6'
)->fetchAll();

// Antrean menunggu verifikasi (4-card showcase)
$pendingList = $pdo->query(
    'SELECT p.*, u.nama AS nama_pelapor
     FROM pengaduan p
     JOIN pengguna u ON p.id_pengguna = u.id_pengguna
     WHERE p.status IN ("Dikirim", "Menunggu Verifikasi")
     ORDER BY p.tanggal ASC
     LIMIT 4'
)->fetchAll();

if (empty($pendingList)) {
    $pendingList = array_slice($recentReports, 0, 4);
    $showcaseTitle = 'Pengaduan Sorotan';
} else {
    $showcaseTitle = 'Antrean Perlu Verifikasi';
}

render_header('Dashboard', 'dashboard', false);
?>

<div class="space-y-6">
    <?php
    render_dashboard_header(
        salam_waktu() . ', ' . nama_depan($user['nama']) . '!',
        'Kelola verifikasi laporan kerusakan fasilitas dan pantau progres teknisi kampus.',
        format_tanggal(date('Y-m-d'), false),
        $menunggu > 0 ? "Verifikasi ($menunggu)" : '+ Lihat Pengaduan',
        $menunggu > 0 ? url('/admin/pengaduan.php?status=Menunggu+Verifikasi') : url('/admin/pengaduan.php')
    );

    render_kpi_grid([
        [
            'label' => 'Total Pengaduan',
            'value' => number_format($total),
            'trend' => $selesai . ' laporan telah selesai',
            'tone'  => 'emerald',
            'icon'  => 'grid',
        ],
        [
            'label' => 'Tingkat Selesai',
            'value' => $completionRate . '%',
            'trend' => $total > 0 ? "$selesai dari $total laporan" : 'Belum ada data',
            'tone'  => $completionRate >= 50 ? 'emerald' : 'amber',
            'icon'  => 'sparkle',
        ],
        [
            'label' => 'Sedang Diproses',
            'value' => number_format($diproses),
            'trend' => $petugasAktif . ' petugas aktif siap tugas',
            'tone'  => 'blue',
            'icon'  => 'wrench',
        ],
        [
            'label' => 'Menunggu Verifikasi',
            'value' => number_format($menunggu),
            'trend' => $ditolak > 0 ? "$ditolak laporan berstatus ditolak" : 'Antrean terkendali',
            'tone'  => $menunggu > 0 ? 'rose' : 'emerald',
            'icon'  => 'list',
        ],
    ]);
    ?>

    <!-- Tabel Pengaduan Terbaru (FlowAI Active Workflows Style) -->
    <section class="fk-card">
        <div class="fk-card-header">
            <h2 class="fk-card-title">Pengaduan Terbaru</h2>
            <a href="<?= e(url('/admin/pengaduan.php')) ?>" class="text-xs font-medium text-zinc-500 underline decoration-zinc-300 underline-offset-4 transition hover:text-zinc-900">
                Lihat Semua
            </a>
        </div>
        <?php if (empty($recentReports)): ?>
            <div class="p-10 text-center text-xs text-zinc-400">Belum ada laporan masuk.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-100 bg-zinc-50/70 text-[11.5px] font-medium text-zinc-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Lokasi &amp; Nomor</th>
                            <th class="px-4 py-3 font-medium">Kategori</th>
                            <th class="px-4 py-3 font-medium">Pelapor</th>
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
                                <td class="px-4 py-3.5 text-zinc-700"><?= e($row['nama_pelapor']) ?></td>
                                <td class="px-4 py-3.5 text-zinc-600"><?= e($row['nama_petugas'] ?: '-') ?></td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-zinc-500"><?= e(format_tanggal($row['tanggal'], false)) ?></td>
                                <td class="px-4 py-3.5">
                                    <span class="fk-badge <?= e(status_badge_class($row['status'])) ?>"><?= e($row['status']) ?></span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="<?= e(url('/admin/detail_pengaduan.php?id=' . $row['id_pengaduan'])) ?>"
                                       class="text-xs font-medium text-zinc-600 transition hover:text-zinc-900">
                                        Kelola &rarr;
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div class="h-3.5 border-t border-zinc-100 bg-hatch-strip opacity-75"></div>
    </section>

    <!-- 4-Card Visual Showcase -->
    <?php
    render_showcase_cards_section(
        $showcaseTitle,
        url('/admin/pengaduan.php?status=Menunggu+Verifikasi'),
        $pendingList,
        '/admin/detail_pengaduan.php?id=',
        'Tidak ada antrean laporan saat ini.'
    );
    ?>

    <!-- Analytics Bento Row -->
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <?php
        render_donut_card(
            'Ringkasan Status',
            'Semua Waktu',
            'Total Laporan',
            $total,
            [
                ['label' => 'Selesai', 'count' => $selesai, 'color' => '#10b981'],
                ['label' => 'Diproses', 'count' => $diproses, 'color' => '#3b82f6'],
                ['label' => 'Menunggu', 'count' => $menunggu, 'color' => '#f59e0b'],
                ['label' => 'Ditolak', 'count' => $ditolak, 'color' => '#f43f5e'],
            ]
        );

        render_bar_chart_card(
            'Volume Pengaduan Bulanan',
            date('Y'),
            $barData
        );

        render_top_categories_card(
            'Kategori Terbanyak',
            url('/admin/pengaduan.php'),
            $kategoriStats,
            $total
        );
        ?>
    </section>
</div>
<?php
render_footer();
