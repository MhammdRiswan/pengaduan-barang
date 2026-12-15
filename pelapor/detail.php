<?php
require_once __DIR__ . '/../includes/layout.php';

require_role('pelapor');
$user = current_user();
$pdo = db();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT p.*, pt.nama AS nama_petugas, pt.kontak AS kontak_petugas, pt.spesialisasi
     FROM pengaduan p
     LEFT JOIN petugas pt ON p.id_petugas = pt.id_petugas
     WHERE p.id_pengaduan = ? AND p.id_pengguna = ?
     LIMIT 1'
);
$stmt->execute([$id, $user['id_pengguna']]);
$laporan = $stmt->fetch();

if (!$laporan) {
    set_flash('danger', 'Laporan tidak ditemukan atau bukan milik Anda.');
    redirect(url('/pelapor/riwayat.php'));
}

$fotos = get_pengaduan_fotos($pdo, $id);
$riwayat = get_pengaduan_riwayat($pdo, $id);

render_header('Detail Pengaduan ' . $laporan['nomor_laporan'], 'riwayat');
?>

<?php if ($laporan['status'] === 'Ditolak'): ?>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-xs sm:text-sm text-rose-900">
        <div>
            <strong>Laporan Ditolak oleh Admin:</strong> <?= e($laporan['alasan_tolak'] ?: 'Data laporan belum lengkap.') ?>
        </div>
        <a href="<?= e(url('/pelapor/edit_pengaduan.php?id=' . $laporan['id_pengaduan'])) ?>" class="fk-btn-warning fk-btn-sm">
            Perbaiki &amp; Kirim Ulang
        </a>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="fk-card">
            <div class="fk-card-header">
                <h2 class="fk-card-title">Informasi Pengaduan</h2>
                <span class="fk-badge <?= e(status_badge_class($laporan['status'])) ?>"><?= e($laporan['status']) ?></span>
            </div>
            <div class="p-5">
                <dl class="divide-y divide-zinc-100 text-xs sm:text-sm">
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Nomor Laporan</dt>
                        <dd class="font-mono font-semibold text-zinc-900 sm:col-span-2"><?= e($laporan['nomor_laporan']) ?></dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Tanggal Lapor</dt>
                        <dd class="text-zinc-700 sm:col-span-2"><?= e(format_tanggal($laporan['tanggal'])) ?></dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Kategori</dt>
                        <dd class="text-zinc-800 sm:col-span-2"><?= e($laporan['kategori']) ?></dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Lokasi</dt>
                        <dd class="font-medium text-zinc-900 sm:col-span-2"><?= e($laporan['lokasi']) ?></dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Deskripsi</dt>
                        <dd class="leading-relaxed text-zinc-700 sm:col-span-2"><?= nl2br(e($laporan['deskripsi'])) ?></dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Petugas Ditugaskan</dt>
                        <dd class="sm:col-span-2">
                            <?php if ($laporan['nama_petugas']): ?>
                                <strong class="font-semibold text-zinc-900"><?= e($laporan['nama_petugas']) ?></strong>
                                <?php if ($laporan['kontak_petugas']): ?>
                                    <span class="text-zinc-500">(<?= e($laporan['kontak_petugas']) ?>)</span>
                                <?php endif; ?>
                                <?php if ($laporan['spesialisasi']): ?>
                                    <div class="text-xs text-zinc-400"><?= e($laporan['spesialisasi']) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-zinc-400">Belum ditugaskan</span>
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-zinc-100 pt-3">
                    <a href="<?= e(url('/pelapor/riwayat.php')) ?>" class="fk-btn-secondary fk-btn-sm">&larr; Kembali ke Riwayat</a>
                    <?php if ($laporan['status'] === 'Ditolak'): ?>
                        <a href="<?= e(url('/pelapor/edit_pengaduan.php?id=' . $laporan['id_pengaduan'])) ?>" class="fk-btn-warning fk-btn-sm">
                            Perbaiki &amp; Kirim Ulang
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="fk-card">
            <div class="fk-card-header">
                <h2 class="fk-card-title">Foto Bukti Kerusakan (<?= count($fotos) ?>)</h2>
            </div>
            <div class="p-5">
                <?php if (empty($fotos)): ?>
                    <p class="text-xs text-zinc-400">Tidak ada foto bukti yang dilampirkan.</p>
                <?php else: ?>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                        <?php foreach ($fotos as $foto): ?>
                            <div class="group overflow-hidden rounded-xl border border-zinc-200 bg-white">
                                <img src="<?= e(url('/' . $foto['lokasi_file'])) ?>"
                                     alt="<?= e($foto['nama_file']) ?>"
                                     data-lightbox
                                     data-caption="<?= e($foto['nama_file']) ?>"
                                     class="h-28 w-full cursor-pointer object-cover transition group-hover:scale-105">
                                <div class="truncate border-t border-zinc-100 px-2.5 py-1.5 text-[11px] text-zinc-500" title="<?= e($foto['nama_file']) ?>"><?= e($foto['nama_file']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <section class="fk-card self-start">
        <div class="fk-card-header">
            <h2 class="fk-card-title">Riwayat Status Penanganan</h2>
        </div>
        <div class="p-5">
            <?php if (empty($riwayat)): ?>
                <p class="text-xs text-zinc-400">Belum ada catatan riwayat.</p>
            <?php else: ?>
                <ul class="relative space-y-5 border-l border-zinc-200 pl-5">
                    <?php foreach ($riwayat as $item): ?>
                        <li class="relative">
                            <span class="absolute -left-[25px] top-1.5 h-2.5 w-2.5 rounded-full border-2 border-white bg-zinc-900 ring-1 ring-zinc-300"></span>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="fk-badge <?= e(status_badge_class($item['status'])) ?>"><?= e($item['status']) ?></span>
                                <span class="text-[11px] text-zinc-400"><?= e(format_tanggal($item['tanggal'])) ?></span>
                            </div>
                            <?php if (!empty($item['catatan'])): ?>
                                <div class="mt-2 rounded-lg border border-zinc-100 bg-zinc-50/70 px-3 py-2 text-xs leading-relaxed text-zinc-700"><?= nl2br(e($item['catatan'])) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($item['nama_aktor'])): ?>
                                <div class="mt-1 text-[11px] text-zinc-400">Oleh: <?= e($item['nama_aktor']) ?> (<?= e(ucfirst($item['role_aktor'] ?? '')) ?>)</div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php
render_footer();
