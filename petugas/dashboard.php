<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/dashboard_widgets.php';

require_role('petugas');
$user = current_user();
$petugas = current_petugas();
$pdo = db();

if (!$petugas) {
    set_flash('danger', 'Data profil petugas tidak ditemukan. Hubungi Admin.');
    redirect(url('/logout.php'));
}

$statStmt = $pdo->prepare(
    'SELECT
        COUNT(*) AS total,
        SUM(status = "Diproses") AS diproses,
        SUM(status = "Selesai") AS selesai
     FROM pengaduan
     WHERE id_petugas = ?'
);
$statStmt->execute([$petugas['id_petugas']]);
$stats = $statStmt->fetch() ?: ['total' => 0, 'diproses' => 0, 'selesai' => 0];

$total = (int) $stats['total'];
$diproses = (int) $stats['diproses'];
$selesai = (int) $stats['selesai'];
$completionRate = $total > 0 ? (int) round(($selesai / $total) * 100) : 0;

$katStmt = $pdo->prepare(
    'SELECT kategori, COUNT(*) AS jumlah
     FROM pengaduan
     WHERE id_petugas = ?
     GROUP BY kategori
     ORDER BY jumlah DESC
     LIMIT 5'
);
$katStmt->execute([$petugas['id_petugas']]);
$kategoriStats = $katStmt->fetchAll();

$barStmt = $pdo->prepare(
    'SELECT DATE_FORMAT(tanggal, "%b") AS bln, YEAR(tanggal) AS thn, MONTH(tanggal) AS bln_num, COUNT(*) AS jumlah
     FROM pengaduan
     WHERE id_petugas = ?
     GROUP BY thn, bln_num, bln
     ORDER BY thn ASC, bln_num ASC
     LIMIT 8'
);
$barStmt->execute([$petugas['id_petugas']]);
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
    'SELECT p.*, u.nama AS nama_pelapor
     FROM pengaduan p
     JOIN pengguna u ON p.id_pengguna = u.id_pengguna
     WHERE p.id_petugas = ?
     ORDER BY (p.status = "Diproses") DESC, p.tanggal DESC
     LIMIT 6'
);
$listStmt->execute([$petugas['id_petugas']]);
$tasks = $listStmt->fetchAll();

$activeStmt = $pdo->prepare(
    'SELECT * FROM pengaduan WHERE id_petugas = ? AND status = "Diproses" ORDER BY tanggal ASC LIMIT 4'
);
$activeStmt->execute([$petugas['id_petugas']]);
$activeQueue = $activeStmt->fetchAll();
if (empty($activeQueue)) {
    $activeQueue = array_slice($tasks, 0, 4);
}

render_header('Dashboard', 'dashboard', false);
?>

<div class="space-y-6">
    <?php
    render_dashboard_header(
        salam_waktu() . ', ' . nama_depan($user['nama']) . '!',
        'Daftar tugas penanganan kerusakan fasilitas yang ditugaskan kepada Anda.',
        format_tanggal(date('Y-m-d'), false),
        $diproses > 0 ? "Tangani Tugas ($diproses)" : 'Semua Tugas',
        $diproses > 0 ? url('/petugas/tugas.php?status=Diproses') : url('/petugas/tugas.php')
    );

    render_kpi_grid([
        [
            'label' => 'Total Tugas',
            'value' => number_format($total),
            'trend' => 'Bidang: ' . ($petugas['spesialisasi'] ?: 'Umum'),
            'tone'  => 'zinc',
            'icon'  => 'grid',
        ],
        [
            'label' => 'Tingkat Selesai',
            'value' => $completionRate . '%',
            'trend' => $total > 0 ? "$selesai dari $total tugas" : 'Belum ada tugas',
            'tone'  => $completionRate >= 50 ? 'emerald' : 'amber',
            'icon'  => 'check-circle',
        ],
        [
            'label' => 'Sedang Diproses',
            'value' => number_format($diproses),
            'trend' => $diproses > 0 ? 'Perlu pembaruan status' : 'Tidak ada antrean aktif',
            'tone'  => $diproses > 0 ? 'blue' : 'emerald',
            'icon'  => 'wrench',
        ],
        [
            'label' => 'Tugas Selesai',
            'value' => number_format($selesai),
            'trend' => 'Rampung ditangani',
            'tone'  => 'emerald',
            'icon'  => 'list',
        ],
    ]);
    ?>

    <!-- Tabel Tugas Terbaru -->
    <section class="fk-card">
        <div class="fk-card-header">
            <h2 class="fk-card-title">Tugas Penanganan Terbaru</h2>
            <a href="<?= e(url('/petugas/tugas.php')) ?>" class="text-xs font-medium text-zinc-500 underline decoration-zinc-300 underline-offset-4 transition hover:text-zinc-900">
                Lihat Semua
            </a>
        </div>
        <?php if (empty($tasks)): ?>
            <div class="p-10 text-center text-xs text-zinc-400">Belum ada tugas yang diberikan oleh Admin kepada Anda.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-100 bg-zinc-50/70 text-[11.5px] font-medium text-zinc-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Lokasi &amp; Nomor</th>
                            <th class="px-4 py-3 font-medium">Kategori</th>
                            <th class="px-4 py-3 font-medium">Pelapor</th>
                            <th class="px-4 py-3 font-medium">Tanggal</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <?php foreach ($tasks as $row):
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
                                <td class="px-4 py-3.5 whitespace-nowrap text-zinc-500"><?= e(format_tanggal($row['tanggal'], false)) ?></td>
                                <td class="px-4 py-3.5">
                                    <span class="fk-badge <?= e(status_badge_class($row['status'])) ?>"><?= e($row['status']) ?></span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="<?= e(url('/petugas/detail_tugas.php?id=' . $row['id_pengaduan'])) ?>"
                                       class="text-xs font-medium text-zinc-600 transition hover:text-zinc-900">
                                        <?= $row['status'] === 'Diproses' ? 'Update' : 'Detail' ?> &rarr;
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

    <!-- 4-Card Tugas Showcase -->
    <?php
    render_showcase_cards_section(
        'Tugas Aktif & Terkini',
        url('/petugas/tugas.php'),
        $activeQueue,
        '/petugas/detail_tugas.php?id=',
        'Semua tugas sudah diselesaikan.'
    );
    ?>

    <!-- Analytics Row -->
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <?php
        render_donut_card(
            'Ringkasan Tugas Saya',
            'Semua Waktu',
            'Total Tugas',
            $total,
            [
                ['label' => 'Selesai', 'count' => $selesai, 'color' => '#10b981'],
                ['label' => 'Sedang Diproses', 'count' => $diproses, 'color' => '#3b82f6'],
            ]
        );

        render_bar_chart_card(
            'Tugas Per Bulan',
            date('Y'),
            $barData
        );

        render_top_categories_card(
            'Kategori Ditangani',
            url('/petugas/tugas.php'),
            $kategoriStats,
            $total
        );
        ?>
    </section>
</div>
<?php
render_footer();
