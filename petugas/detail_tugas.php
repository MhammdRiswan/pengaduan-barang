<?php
require_once __DIR__ . '/../includes/layout.php';

require_role('petugas');
$user = current_user();
$petugas = current_petugas();
$pdo = db();

if (!$petugas) {
    set_flash('danger', 'Data petugas tidak ditemukan.');
    redirect(url('/logout.php'));
}

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT p.*, u.nama AS nama_pelapor, u.email AS email_pelapor, u.sub_role, u.identitas
     FROM pengaduan p
     JOIN pengguna u ON p.id_pengguna = u.id_pengguna
     WHERE p.id_pengaduan = ? AND p.id_petugas = ?
     LIMIT 1'
);
$stmt->execute([$id, $petugas['id_petugas']]);
$laporan = $stmt->fetch();

if (!$laporan) {
    set_flash('danger', 'Tugas tidak ditemukan atau bukan ditugaskan kepada Anda.');
    redirect(url('/petugas/tugas.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $statusBaru = $_POST['status'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    if (!in_array($statusBaru, ['Diproses', 'Selesai'], true)) {
        set_flash('danger', 'Pilihan status tidak valid.');
    } elseif (mb_strlen($catatan) < 5) {
        set_flash('danger', 'Catatan pekerjaan wajib diisi (minimal 5 karakter).');
    } else {
        $pdo->beginTransaction();
        $upd = $pdo->prepare('UPDATE pengaduan SET status = ? WHERE id_pengaduan = ?');
        $upd->execute([$statusBaru, $id]);

        tambah_riwayat_status($pdo, $id, $user['id_pengguna'], $statusBaru, $catatan);
        $pdo->commit();

        set_flash('success', 'Status pekerjaan dan catatan berhasil diperbarui menjadi "' . $statusBaru . '".');
        redirect(url('/petugas/detail_tugas.php?id=' . $id));
    }
}

$fotos = get_pengaduan_fotos($pdo, $id);
$riwayat = get_pengaduan_riwayat($pdo, $id);

render_header('Detail Tugas ' . $laporan['nomor_laporan'], 'tugas');
?>
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="fk-card">
            <div class="fk-card-header">
                <h2 class="fk-card-title">Informasi Kerusakan &amp; Lokasi</h2>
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
                            <?= e($laporan['nama_pelapor']) ?>
                            <span class="text-zinc-500">(<?= e(ucfirst($laporan['sub_role'] ?? 'Pelapor')) ?>)</span>
                        </dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Tanggal Lapor</dt>
                        <dd class="text-zinc-700 sm:col-span-2"><?= e(format_tanggal($laporan['tanggal'])) ?></dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Kategori</dt>
                        <dd class="font-semibold text-zinc-900 sm:col-span-2"><?= e($laporan['kategori']) ?></dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Lokasi</dt>
                        <dd class="font-semibold text-zinc-900 sm:col-span-2"><?= e($laporan['lokasi']) ?></dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-zinc-500">Deskripsi</dt>
                        <dd class="leading-relaxed text-zinc-700 sm:col-span-2"><?= nl2br(e($laporan['deskripsi'])) ?></dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-zinc-100 pt-3">
                    <a href="<?= e(url('/petugas/tugas.php')) ?>" class="fk-btn-secondary fk-btn-sm">&larr; Kembali ke Daftar Tugas</a>
                </div>
            </div>
        </section>

        <section class="fk-card">
            <div class="fk-card-header">
                <h2 class="fk-card-title">Foto Bukti dari Pelapor (<?= count($fotos) ?>)</h2>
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
                <h2 class="fk-card-title">Riwayat Status &amp; Catatan Pekerjaan</h2>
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

    <section class="fk-card self-start">
        <div class="fk-card-header">
            <h2 class="fk-card-title">Perbarui Status &amp; Catatan Pekerjaan</h2>
        </div>
        <div class="p-5">
            <?php if ($laporan['status'] === 'Selesai'): ?>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900">
                    Tugas ini sudah berstatus <strong>Selesai</strong>. Anda tetap dapat melihat riwayat penanganan di sebelah kiri.
                </div>
            <?php else: ?>
                <form method="POST" class="space-y-4">
                    <?= csrf_field() ?>

                    <div>
                        <label for="status" class="fk-label">Status Penanganan *</label>
                        <select id="status" name="status" class="fk-select" required>
                            <option value="Diproses" <?= $laporan['status'] === 'Diproses' ? 'selected' : '' ?>>
                                Diproses (Masih dalam pengerjaan / tunggu komponen)
                            </option>
                            <option value="Selesai">
                                Selesai (Perbaikan telah rampung)
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="catatan" class="fk-label">Catatan Pekerjaan *</label>
                        <textarea id="catatan" name="catatan" class="fk-textarea"
                                  placeholder="Tuliskan progres perbaikan atau tindakan yang telah dilakukan..." required></textarea>
                    </div>

                    <button type="submit" class="fk-btn-primary w-full py-2.5">Simpan Pembaruan Status</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php
render_footer();
