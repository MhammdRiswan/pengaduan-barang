<?php
require_once __DIR__ . '/../includes/layout.php';

require_role('pelapor');
$user = current_user();
$pdo = db();

$form = [
    'kategori'  => '',
    'lokasi'    => '',
    'deskripsi' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['kategori']  = trim($_POST['kategori'] ?? '');
    $form['lokasi']    = trim($_POST['lokasi'] ?? '');
    $form['deskripsi'] = trim($_POST['deskripsi'] ?? '');

    $errors = [];
    if ($form['kategori'] === '' || !in_array($form['kategori'], KATEGORI_FASILITAS, true)) {
        $errors[] = 'Pilih kategori kerusakan yang valid.';
    }
    if (mb_strlen($form['lokasi']) < 3) {
        $errors[] = 'Lokasi fasilitas wajib diisi (minimal 3 karakter).';
    }
    if (mb_strlen($form['deskripsi']) < 10) {
        $errors[] = 'Deskripsi kerusakan minimal 10 karakter agar petugas mudah memahami masalah.';
    }

    if (!empty($errors)) {
        set_flash('danger', implode(' ', $errors));
    } else {
        $pdo->beginTransaction();
        try {
            $nomorLaporan = generate_nomor_laporan($pdo);

            $stmt = $pdo->prepare(
                'INSERT INTO pengaduan (nomor_laporan, id_pengguna, tanggal, kategori, lokasi, deskripsi, status)
                 VALUES (?, ?, NOW(), ?, ?, ?, ?)'
            );
            $stmt->execute([
                $nomorLaporan,
                $user['id_pengguna'],
                $form['kategori'],
                $form['lokasi'],
                $form['deskripsi'],
                'Menunggu Verifikasi',
            ]);
            $idPengaduan = (int) $pdo->lastInsertId();

            tambah_riwayat_status($pdo, $idPengaduan, $user['id_pengguna'], 'Dikirim', 'Laporan berhasil dikirim oleh pelapor.');
            tambah_riwayat_status($pdo, $idPengaduan, $user['id_pengguna'], 'Menunggu Verifikasi', 'Menunggu pemeriksaan dan verifikasi admin.');

            $uploadInfo = ['uploaded' => 0, 'errors' => []];
            if (!empty($_FILES['foto'])) {
                $uploadInfo = proses_upload_foto($pdo, $idPengaduan, $_FILES['foto']);
            }

            $pdo->commit();

            $msg = "Laporan berhasil dikirim dengan nomor {$nomorLaporan}.";
            if ($uploadInfo['uploaded'] > 0) {
                $msg .= " ({$uploadInfo['uploaded']} foto terlampir)";
            }
            set_flash('success', $msg);

            if (!empty($uploadInfo['errors'])) {
                set_flash('warning', implode(' ', $uploadInfo['errors']));
            }

            redirect(url('/pelapor/detail.php?id=' . $idPengaduan));
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('danger', 'Terjadi kesalahan saat menyimpan laporan: ' . $e->getMessage());
        }
    }
}

render_header('Buat Pengaduan Baru', 'buat');
?>
<section class="fk-card max-w-4xl">
    <div class="fk-card-header">
        <h2 class="fk-card-title">Formulir Pengaduan Kerusakan Fasilitas Kampus</h2>
        <a href="<?= e(url('/pelapor/dashboard.php')) ?>" class="fk-btn-secondary fk-btn-sm">&larr; Kembali</a>
    </div>
    <div class="p-5 sm:p-6">
        <form method="POST" enctype="multipart/form-data" class="space-y-5">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="kategori" class="fk-label">Kategori Fasilitas *</label>
                    <select id="kategori" name="kategori" class="fk-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach (KATEGORI_FASILITAS as $kat): ?>
                            <option value="<?= e($kat) ?>" <?= $form['kategori'] === $kat ? 'selected' : '' ?>>
                                <?= e($kat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="lokasi" class="fk-label">Lokasi Detail *</label>
                    <input type="text" id="lokasi" name="lokasi" class="fk-input"
                           value="<?= e($form['lokasi']) ?>"
                           placeholder="Contoh: Gedung A - Ruang Kelas A.203" required>
                </div>
            </div>

            <div>
                <label for="deskripsi" class="fk-label">Deskripsi Kerusakan *</label>
                <textarea id="deskripsi" name="deskripsi" class="fk-textarea"
                          placeholder="Jelaskan kondisi kerusakan secara spesifik (misal: lampu depan tidak menyala, jumlah unit rusak, sejak kapan terjadi)..."
                          required><?= e($form['deskripsi']) ?></textarea>
            </div>

            <div>
                <label for="fotoInput" class="fk-label">Unggah Foto Bukti (Opsional, Maksimal <?= MAX_UPLOAD_FILES ?> Foto)</label>
                <input type="file" id="fotoInput" name="foto[]"
                       class="block w-full rounded-lg border border-dashed border-zinc-300 bg-zinc-50/70 p-3 text-xs text-zinc-600 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-900 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white hover:file:bg-zinc-800 cursor-pointer"
                       accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                <p class="mt-1.5 text-[11.5px] text-zinc-400">Format didukung: JPG, PNG, WEBP, GIF. Maksimal 5 MB per foto. Anda dapat memilih beberapa foto sekaligus.</p>
                <div id="photoPreviewGrid" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4"></div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-zinc-100">
                <button type="submit" class="fk-btn-primary px-5 py-2.5">Kirim Pengaduan</button>
                <a href="<?= e(url('/pelapor/dashboard.php')) ?>" class="fk-btn-secondary py-2.5">Batal</a>
            </div>
        </form>
    </div>
</section>
<?php
render_footer();
