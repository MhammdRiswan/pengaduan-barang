<?php
require_once __DIR__ . '/../includes/layout.php';

require_role('petugas');
$petugas = current_petugas();
$pdo = db();

if (!$petugas) {
    set_flash('danger', 'Data petugas tidak ditemukan.');
    redirect(url('/logout.php'));
}

$statusFilter = trim($_GET['status'] ?? '');
$q = trim($_GET['q'] ?? '');

$sql = 'SELECT p.*, u.nama AS nama_pelapor,
               (SELECT COUNT(*) FROM foto_pengaduan f WHERE f.id_pengaduan = p.id_pengaduan) AS jumlah_foto
        FROM pengaduan p
        JOIN pengguna u ON p.id_pengguna = u.id_pengguna
        WHERE p.id_petugas = ?';
$params = [$petugas['id_petugas']];

if ($statusFilter !== '' && in_array($statusFilter, ['Diproses', 'Selesai'], true)) {
    $sql .= ' AND p.status = ?';
    $params[] = $statusFilter;
}
if ($q !== '') {
    $sql .= ' AND (p.nomor_laporan LIKE ? OR p.lokasi LIKE ? OR p.kategori LIKE ? OR p.deskripsi LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql .= ' ORDER BY (p.status = "Diproses") DESC, p.tanggal DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

render_header('Daftar Tugas Petugas', 'tugas');
?>
<section class="fk-card">
    <div class="fk-card-header">
        <h2 class="fk-card-title">Semua Tugas Penanganan (<?= count($tasks) ?>)</h2>
    </div>
    <div class="border-b border-zinc-100 bg-zinc-50/50 px-5 py-4">
        <form method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" class="fk-input flex-1 min-w-[200px]"
                   value="<?= e($q) ?>" placeholder="Cari nomor laporan, kategori, atau lokasi...">

            <select name="status" class="fk-select w-full sm:w-auto sm:min-w-[160px]">
                <option value="">Semua Status</option>
                <option value="Diproses" <?= $statusFilter === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                <option value="Selesai" <?= $statusFilter === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>

            <button type="submit" class="fk-btn-primary">Filter</button>
            <?php if ($q !== '' || $statusFilter !== ''): ?>
                <a href="<?= e(url('/petugas/tugas.php')) ?>" class="fk-btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($tasks)): ?>
        <div class="p-12 text-center text-xs text-zinc-400">Tidak ada tugas yang sesuai filter.</div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-zinc-100 bg-zinc-50/70 text-[11.5px] font-medium text-zinc-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">No. Laporan</th>
                        <th class="px-4 py-3 font-medium">Tanggal</th>
                        <th class="px-4 py-3 font-medium">Pelapor</th>
                        <th class="px-4 py-3 font-medium">Kategori</th>
                        <th class="px-4 py-3 font-medium">Lokasi</th>
                        <th class="px-4 py-3 font-medium">Foto</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <?php foreach ($tasks as $row):
                        $meta = kategori_meta($row['kategori']);
                    ?>
                        <tr class="transition-colors hover:bg-zinc-50/70">
                            <td class="px-5 py-3.5 font-mono font-semibold text-zinc-900 whitespace-nowrap"><?= e($row['nomor_laporan']) ?></td>
                            <td class="px-4 py-3.5 text-zinc-500 whitespace-nowrap"><?= e(format_tanggal($row['tanggal'])) ?></td>
                            <td class="px-4 py-3.5 font-medium text-zinc-800"><?= e($row['nama_pelapor']) ?></td>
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
                            <td class="px-4 py-3.5"><span class="fk-badge <?= e(status_badge_class($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="<?= e(url('/petugas/detail_tugas.php?id=' . $row['id_pengaduan'])) ?>"
                                   class="fk-btn-primary fk-btn-sm">Detail &amp; Update</a>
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
