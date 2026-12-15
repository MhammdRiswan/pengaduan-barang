<?php
require_once __DIR__ . '/../includes/layout.php';

require_role('admin');
$user = current_user();
$pdo = db();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT p.*, u.nama AS nama_pelapor, u.email AS email_pelapor, u.sub_role, u.identitas,
            pt.nama AS nama_petugas, pt.kontak AS kontak_petugas
     FROM pengaduan p
     JOIN pengguna u ON p.id_pengguna = u.id_pengguna
     LEFT JOIN petugas pt ON p.id_petugas = pt.id_petugas
     WHERE p.id_pengaduan = ?
     LIMIT 1'
);
$stmt->execute([$id]);
$laporan = $stmt->fetch();

if (!$laporan) {
    set_flash('danger', 'Data pengaduan tidak ditemukan.');
    redirect(url('/admin/pengaduan.php'));
}

// Daftar petugas aktif untuk penugasan
$petugasList = $pdo->query('SELECT * FROM petugas WHERE status_aktif = 1 ORDER BY nama ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'tugaskan') {
        $idPetugas = (int) ($_POST['id_petugas'] ?? 0);
        $catatan = trim($_POST['catatan_tugas'] ?? '');

        $pCheck = $pdo->prepare('SELECT * FROM petugas WHERE id_petugas = ? AND status_aktif = 1 LIMIT 1');
        $pCheck->execute([$idPetugas]);
        $petugasRow = $pCheck->fetch();

        if (!$petugasRow) {
            set_flash('danger', 'Pilih petugas aktif yang valid untuk ditugaskan.');
        } else {
            $pdo->beginTransaction();
            $upd = $pdo->prepare(
                'UPDATE pengaduan SET id_petugas = ?, status = ?, alasan_tolak = NULL WHERE id_pengaduan = ?'
            );
            $upd->execute([$idPetugas, 'Diproses', $id]);

            $logNote = 'Laporan valid. Ditugaskan kepada petugas ' . $petugasRow['nama'] . '.';
            if ($catatan !== '') {
                $logNote .= ' Catatan: ' . $catatan;
            }
            tambah_riwayat_status($pdo, $id, $user['id_pengguna'], 'Diproses', $logNote);
            $pdo->commit();

            set_flash('success', 'Laporan diverifikasi dan ditugaskan kepada ' . $petugasRow['nama'] . '.');
            redirect(url('/admin/detail_pengaduan.php?id=' . $id));
        }
    } elseif ($action === 'tolak') {
        $alasan = trim($_POST['alasan_tolak'] ?? '');
        if (mb_strlen($alasan) < 5) {
            set_flash('danger', 'Alasan penolakan wajib diisi (minimal 5 karakter) agar pelapor dapat memperbaiki laporan.');
        } else {
            $pdo->beginTransaction();
            $upd = $pdo->prepare(
                'UPDATE pengaduan SET status = ?, alasan_tolak = ?, id_petugas = NULL WHERE id_pengaduan = ?'
            );
            $upd->execute(['Ditolak', $alasan, $id]);

            tambah_riwayat_status($pdo, $id, $user['id_pengguna'], 'Ditolak', $alasan);
            $pdo->commit();

            set_flash('info', 'Laporan ditolak dengan alasan yang telah dicatat untuk pelapor.');
            redirect(url('/admin/detail_pengaduan.php?id=' . $id));
        }
    }
}

$fotos = get_pengaduan_fotos($pdo, $id);
$riwayat = get_pengaduan_riwayat($pdo, $id);

render_header('Verifikasi & Detail ' . $laporan['nomor_laporan'], 'pengaduan');
?>
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="fk-card">
            <div class="fk-card-header">
                <h2 class="fk-card-title">Detail Laporan Kerusakan</h2>
                <span class="fk-badge <?= e(status_badge_class($laporan['status'])) ?>"><?= e($laporan['status']) ?></span>
            </div>
            <div class="p-5">
                <dl class="divide-y divide-zinc-100 text-xs sm:text-sm">
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Nomor Laporan</dt>
                        <dd class="font-mono font-semibold text-zinc-900 sm:col-span-2"><?= e($laporan['nomor_laporan']) ?></dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Pelapor</dt>
                        <dd class="text-zinc-800 sm:col-span-2">
                            <strong class="font-semibold text-zinc-900"><?= e($laporan['nama_pelapor']) ?></strong>
                            <span class="text-zinc-500">(<?= e(ucfirst($laporan['sub_role'] ?? 'Pelapor')) ?><?= $laporan['identitas'] ? ' — ' . e($laporan['identitas']) : '' ?>)</span>
                            <div class="text-xs text-zinc-400"><?= e($laporan['email_pelapor']) ?></div>
                        </dd>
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
                        <dt class="font-medium text-zinc-500">Petugas Saat Ini</dt>
                        <dd class="sm:col-span-2">
                            <?php if ($laporan['nama_petugas']): ?>
                                <strong class="font-semibold text-zinc-900"><?= e($laporan['nama_petugas']) ?></strong>
                                <span class="text-zinc-500">(<?= e($laporan['kontak_petugas']) ?>)</span>
                            <?php else: ?>
                                <span class="text-zinc-400">Belum ditugaskan</span>
                            <?php endif; ?>
                        </dd>
                    </div>
                    <?php if ($laporan['status'] === 'Ditolak' && $laporan['alasan_tolak']): ?>
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                            <dt class="font-medium text-rose-600">Alasan Penolakan</dt>
                            <dd class="text-rose-700 sm:col-span-2"><?= nl2br(e($laporan['alasan_tolak'])) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>

                <div class="mt-4 pt-3 border-t border-zinc-100">
                    <a href="<?= e(url('/admin/pengaduan.php')) ?>" class="fk-btn-secondary fk-btn-sm">&larr; Kembali ke Daftar</a>
                </div>
            </div>
        </section>

        <section class="fk-card">
            <div class="fk-card-header">
                <h2 class="fk-card-title">Foto Bukti (<?= count($fotos) ?>)</h2>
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
                                <div class="truncate border-t border-zinc-100 px-2.5 py-1.5 text-[11px] text-zinc-500"><?= e($foto['nama_file']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="fk-card">
            <div class="fk-card-header">
                <h2 class="fk-card-title">Riwayat Perubahan Status</h2>
            </div>
            <div class="p-5">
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
            </div>
        </section>
    </div>

    <div class="space-y-6">
        <?php if ($laporan['status'] !== 'Selesai'): ?>
            <section class="fk-card">
                <div class="fk-card-header">
                    <h2 class="fk-card-title">Verifikasi &amp; Tugaskan Petugas</h2>
                </div>
                <div class="p-5">
                    <?php if (empty($petugasList)): ?>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900">
                            Belum ada petugas aktif. <a href="<?= e(url('/admin/petugas.php')) ?>" class="font-semibold underline">Tambah petugas terlebih dahulu</a>.
                        </div>
                    <?php else: ?>
                        <form method="POST" class="space-y-4">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="tugaskan">

                            <div>
                                <label for="id_petugas" class="fk-label">Pilih Petugas Fasilitas *</label>
                                <select id="id_petugas" name="id_petugas" class="fk-select" required>
                                    <option value="">-- Pilih Petugas --</option>
                                    <?php foreach ($petugasList as $pt): ?>
                                        <option value="<?= (int) $pt['id_petugas'] ?>"
                                            <?= (int) $laporan['id_petugas'] === (int) $pt['id_petugas'] ? 'selected' : '' ?>>
                                            <?= e($pt['nama']) ?> (<?= e($pt['spesialisasi'] ?: $pt['kontak']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="catatan_tugas" class="fk-label">Catatan Penugasan (Opsional)</label>
                                <textarea id="catatan_tugas" name="catatan_tugas" class="fk-textarea"
                                          placeholder="Instruksi tambahan untuk petugas..."></textarea>
                            </div>

                            <button type="submit" class="fk-btn-success w-full py-2.5">
                                <?= $laporan['status'] === 'Diproses' ? 'Perbarui Penugasan Petugas' : 'Validasi &amp; Tugaskan Petugas' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>

            <section class="fk-card">
                <div class="fk-card-header">
                    <h2 class="fk-card-title">Tolak / Minta Perbaikan Data</h2>
                </div>
                <div class="p-5">
                    <form method="POST" class="space-y-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="tolak">

                        <div>
                            <label for="alasan_tolak" class="fk-label">Alasan Penolakan / Kekurangan Data *</label>
                            <textarea id="alasan_tolak" name="alasan_tolak" class="fk-textarea"
                                      placeholder="Jelaskan kekurangan laporan agar pelapor dapat melengkapi/memperbaiki data..." required><?= e($laporan['alasan_tolak'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="fk-btn-danger w-full py-2.5"
                                data-confirm="Yakin menolak laporan ini? Pelapor akan diminta memperbaiki laporan.">
                            Tolak Laporan
                        </button>
                    </form>
                </div>
            </section>
        <?php else: ?>
            <section class="fk-card">
                <div class="fk-card-header">
                    <h2 class="fk-card-title">Status Penanganan</h2>
                </div>
                <div class="p-5">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900">
                        Laporan ini telah <strong>Selesai</strong> ditangani oleh petugas.
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>
<?php
render_footer();
