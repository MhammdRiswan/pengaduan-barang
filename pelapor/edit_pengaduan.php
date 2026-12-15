<?php
require_once __DIR__ . '/../includes/layout.php';

require_role('pelapor');
$user = current_user();
$pdo = db();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM pengaduan WHERE id_pengaduan = ? AND id_pengguna = ? LIMIT 1');
$stmt->execute([$id, $user['id_pengguna']]);
$laporan = $stmt->fetch();

if (!$laporan) {
    set_flash('danger', 'Laporan tidak ditemukan.');
    redirect(url('/pelapor/riwayat.php'));
}

if ($laporan['status'] !== 'Ditolak') {
    set_flash('warning', 'Hanya laporan berstatus Ditolak yang dapat diperbaiki dan dikirim ulang.');
    redirect(url('/pelapor/detail.php?id=' . $id));
}

$fotos = get_pengaduan_fotos($pdo, $id);
$form = [
    'kategori'  => $laporan['kategori'],
    'lokasi'    => $laporan['lokasi'],
    'deskripsi' => $laporan['deskripsi'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['kategori']  = trim($_POST['kategori'] ?? '');
    $form['lokasi']    = trim($_POST['lokasi'] ?? '');
    $form['deskripsi'] = trim($_POST['deskripsi'] ?? '');
    $hapusFotoIds      = array_map('intval', $_POST['hapus_foto'] ?? []);

    $errors = [];
    if (!in_array($form['kategori'], KATEGORI_FASILITAS, true)) {
        $errors[] = 'Pilih kategori fasilitas yang valid.';
    }
    if (mb_strlen($form['lokasi']) < 3) {
        $errors[] = 'Lokasi wajib diisi minimal 3 karakter.';
    }
    if (mb_strlen($form['deskripsi']) < 10) {
        $errors[] = 'Deskripsi kerusakan minimal 10 karakter.';
    }

    if (!empty($errors)) {
        set_flash('danger', implode(' ', $errors));
    } else {
        $pdo->beginTransaction();
        try {
            if (!empty($hapusFotoIds)) {
                $placeholders = implode(',', array_fill(0, count($hapusFotoIds), '?'));
                $selFoto = $pdo->prepare("SELECT id_foto, lokasi_file FROM foto_pengaduan WHERE id_pengaduan = ? AND id_foto IN ($placeholders)");
                $selFoto->execute(array_merge([$id], $hapusFotoIds));
                foreach ($selFoto->fetchAll() as $fRow) {
                    $absFile = ROOT_PATH . '/' . ltrim($fRow['lokasi_file'], '/');
                    if (is_file($absFile)) {
                        @unlink($absFile);
                    }
                }
                $delFoto = $pdo->prepare("DELETE FROM foto_pengaduan WHERE id_pengaduan = ? AND id_foto IN ($placeholders)");
                $delFoto->execute(array_merge([$id], $hapusFotoIds));
            }

            $upd = $pdo->prepare(
                'UPDATE pengaduan
                 SET kategori = ?, lokasi = ?, deskripsi = ?, status = ?, alasan_tolak = NULL, id_petugas = NULL
                 WHERE id_pengaduan = ?'
            );
            $upd->execute([
                $form['kategori'],
                $form['lokasi'],
                $form['deskripsi'],
                'Menunggu Verifikasi',
                $id,
            ]);

            tambah_riwayat_status($pdo, $id, $user['id_pengguna'], 'Dikirim', 'Laporan diperbaiki dan dikirim ulang oleh pelapor.');
            tambah_riwayat_status($pdo, $id, $user['id_pengguna'], 'Menunggu Verifikasi', 'Menunggu pemeriksaan ulang dari admin.');

            $uploadInfo = ['uploaded' => 0, 'errors' => []];
            if (!empty($_FILES['foto'])) {
                $uploadInfo = proses_upload_foto($pdo, $id, $_FILES['foto']);
            }

            $pdo->commit();

            set_flash('success', 'Laporan ' . $laporan['nomor_laporan'] . ' berhasil diperbaiki dan dikirim ulang untuk diverifikasi.');
            if (!empty($uploadInfo['errors'])) {
                set_flash('warning', implode(' ', $uploadInfo['errors']));
            }
            redirect(url('/pelapor/detail.php?id=' . $id));
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('danger', 'Gagal memperbarui laporan: ' . $e->getMessage());
        }
    }
}

render_header('Perbaiki Laporan ' . $laporan['nomor_laporan'], 'riwayat');
?>
<div class="mb-5 rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-xs sm:text-sm text-amber-900">
    <strong>Catatan Penolakan Sebelumnya:</strong><br>
    <?= e($laporan['alasan_tolak'] ?: 'Data laporan belum lengkap.') ?>
</div>

<section class="fk-card max-w-4xl">
    <div class="fk-card-header">
        <h2 class="fk-card-title">Perbaiki &amp; Lengkapi Data Pengaduan</h2>
        <a href="<?= e(url('/pelapor/detail.php?id=' . $id)) ?>" class="fk-btn-secondary fk-btn-sm">Batal</a>
    </div>
    <div class="p-5 sm:p-6">
        <form method="POST" enctype="multipart/form-data" class="space-y-5">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kategori" class="fk-label">Kategori Fasilitas *</label>
                    <select id="kategori" name="kategori" class="fk-select" required>
                        <?php foreach (KATEGORI_FASILITAS as $kat): ?>
                            <option value="<?= e($kat) ?>" <?= $form['kategori'] === $kat ? 'selected' : '' ?>>
                                <?= e($kat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="lokasi" class="fk-label">Lokasi Detail *</label>
                    <input type="text" id="lokasi" name="lokasi" class="fk-input" value="<?= e($form['lokasi']) ?>" required>
                </div>
            </div>

            <div>
                <label for="deskripsi" class="fk-label">Deskripsi Kerusakan *</label>
                <textarea id="deskripsi" name="deskripsi" class="fk-textarea" required><?= e($form['deskripsi']) ?></textarea>
            </div>

            <?php if (!empty($fotos)): ?>
                <div>
                    <label class="fk-label">Foto Saat Ini (Centang jika ingin menghapus)</label>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                        <?php foreach ($fotos as $foto): ?>
                            <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white">
                                <img src="<?= e(url('/' . $foto['lokasi_file'])) ?>" alt="<?= e($foto['nama_file']) ?>" data-lightbox class="h-28 w-full cursor-pointer object-cover">
                                <label class="flex items-center gap-2 border-t border-zinc-100 px-2.5 py-2 text-[11px] font-medium text-rose-600 cursor-pointer">
                                    <input type="checkbox" name="hapus_foto[]" value="<?= (int) $foto['id_foto'] ?>" class="h-3.5 w-3.5 rounded border-zinc-300">
                                    Hapus foto
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div>
                <label for="fotoInput" class="fk-label">Tambah Foto Baru (Maksimal total <?= MAX_UPLOAD_FILES ?> foto)</label>
                <input type="file" id="fotoInput" name="foto[]"
                       class="block w-full rounded-lg border border-dashed border-zinc-300 bg-zinc-50/70 p-3 text-xs text-zinc-600 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-900 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white hover:file:bg-zinc-800 cursor-pointer"
                       accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                <div id="photoPreviewGrid" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4"></div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 border-t border-zinc-100 pt-3">
                <button type="submit" class="fk-btn-primary px-5 py-2.5">Simpan &amp; Kirim Ulang Laporan</button>
                <a href="<?= e(url('/pelapor/detail.php?id=' . $id)) ?>" class="fk-btn-secondary py-2.5">Kembali</a>
            </div>
        </form>
    </div>
</section>
<?php
render_footer();
