<?php
require_once __DIR__ . '/../includes/layout.php';

require_role('pelapor');
$user = current_user();
$pdo = db();

$statusFilter = trim($_GET['status'] ?? '');
$kategoriFilter = trim($_GET['kategori'] ?? '');
$q = trim($_GET['q'] ?? '');

$sql = 'SELECT p.*, pt.nama AS nama_petugas,
               (SELECT COUNT(*) FROM foto_pengaduan f WHERE f.id_pengaduan = p.id_pengaduan) AS jumlah_foto
        FROM pengaduan p
        LEFT JOIN petugas pt ON p.id_petugas = pt.id_petugas
        WHERE p.id_pengguna = ?';
$params = [$user['id_pengguna']];

if ($statusFilter !== '' && in_array($statusFilter, STATUS_PENGADUAN, true)) {
    $sql .= ' AND p.status = ?';
    $params[] = $statusFilter;
}
if ($kategoriFilter !== '' && in_array($kategoriFilter, KATEGORI_FASILITAS, true)) {
    $sql .= ' AND p.kategori = ?';
    $params[] = $kategoriFilter;
}
if ($q !== '') {
    $sql .= ' AND (p.nomor_laporan LIKE ? OR p.lokasi LIKE ? OR p.deskripsi LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY p.tanggal DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

render_header('Riwayat Laporan', 'riwayat');
?>
<section class="fk-card">
    <div class="fk-card-header">
        <h2 class="fk-card-title">Daftar &amp; Riwayat Pengaduan Anda (<?= count($reports) ?>)</h2>
        <a href="<?= e(url('/pelapor/buat_pengaduan.php')) ?>" class="fk-btn-primary fk-btn-sm">+ Buat Pengaduan</a>
    </div>
    <div class="border-b border-zinc-100 bg-zinc-50/50 px-5 py-4">
        <form method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" class="fk-input flex-1 min-w-[200px]"
                   value="<?= e($q) ?>" placeholder="Cari nomor laporan, lokasi, atau deskripsi...">

            <select name="kategori" class="fk-select w-full sm:w-auto sm:min-w-[180px]">
                <option value="">Semua Kategori</option>
                <?php foreach (KATEGORI_FASILITAS as $kat): ?>
                    <option value="<?= e($kat) ?>" <?= $kategoriFilter === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="status" class="fk-select w-full sm:w-auto sm:min-w-[160px]">
                <option value="">Semua Status</option>
                <?php foreach (STATUS_PENGADUAN as $st): ?>
                    <?php if ($st === 'Dikirim') continue; ?>
                    <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="fk-btn-primary">Filter</button>
            <?php if ($q !== '' || $statusFilter !== '' || $kategoriFilter !== ''): ?>
                <a href="<?= e(url('/pelapor/riwayat.php')) ?>" class="fk-btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($reports)): ?>
        <div class="p-12 text-center text-xs text-zinc-400">Tidak ada laporan yang cocok dengan kriteria pencarian.</div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-zinc-100 bg-zinc-50/70 text-[11.5px] font-medium text-zinc-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">No. Laporan</th>
                        <th class="px-4 py-3 font-medium">Tanggal</th>
                        <th class="px-4 py-3 font-medium">Kategori</th>
                        <th class="px-4 py-3 font-medium">Lokasi</th>
                        <th class="px-4 py-3 font-medium">Foto</th>
                        <th class="px-4 py-3 font-medium">Petugas</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <?php foreach ($reports as $row):
                        $meta = kategori_meta($row['kategori']);
                    ?>
                        <tr class="transition-colors hover:bg-zinc-50/70">
                            <td class="px-5 py-3.5 font-mono font-semibold text-zinc-900 whitespace-nowrap"><?= e($row['nomor_laporan']) ?></td>
                            <td class="px-4 py-3.5 text-zinc-500 whitespace-nowrap"><?= e(format_tanggal($row['tanggal'])) ?></td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-zinc-700">
                                    <span class="flex h-5 w-5 items-center justify-center rounded" style="background: <?= e($meta['bg']) ?>; color: <?= e($meta['color']) ?>;">
                                        <span class="h-3 w-3 block [&>svg]:h-full [&>svg]:w-full"><?= $meta['svg'] ?></span>
                                    </span>
                                    <?= e($row['kategori']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-zinc-700"><?= e($row['lokasi']) ?></td>
                            <td class="px-4 py-3.5 text-zinc-500 whitespace-nowrap"><?= (int) $row['jumlah_foto'] ?> foto</td>
                            <td class="px-4 py-3.5 text-zinc-600"><?= e($row['nama_petugas'] ?: '-') ?></td>
                            <td class="px-4 py-3.5"><span class="fk-badge <?= e(status_badge_class($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="<?= e(url('/pelapor/detail.php?id=' . $row['id_pengaduan'])) ?>" class="fk-btn-secondary fk-btn-sm">Detail</a>
                                    <?php if ($row['status'] === 'Ditolak'): ?>
                                        <a href="<?= e(url('/pelapor/edit_pengaduan.php?id=' . $row['id_pengaduan'])) ?>" class="fk-btn-warning fk-btn-sm">Perbaiki</a>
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
<?php
render_footer();
