<?php
require_once __DIR__ . '/../includes/layout.php';

require_role('admin');
$pdo = db();

$editId = (int) ($_GET['edit'] ?? 0);
$editPetugas = null;
if ($editId > 0) {
    $st = $pdo->prepare(
        'SELECT pt.*, u.email, u.identitas
         FROM petugas pt
         JOIN pengguna u ON pt.id_pengguna = u.id_pengguna
         WHERE pt.id_petugas = ? LIMIT 1'
    );
    $st->execute([$editId]);
    $editPetugas = $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nama         = trim($_POST['nama'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $kontak       = trim($_POST['kontak'] ?? '');
        $spesialisasi = trim($_POST['spesialisasi'] ?? '');
        $identitas    = trim($_POST['identitas'] ?? '');
        $password     = $_POST['password'] ?? '';

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $kontak === '' || strlen($password) < 6) {
            set_flash('danger', 'Nama, email valid, kontak, dan password (min. 6 karakter) wajib diisi.');
        } else {
            $dup = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? LIMIT 1');
            $dup->execute([$email]);
            if ($dup->fetch()) {
                set_flash('danger', 'Email sudah terdaftar di sistem.');
            } else {
                $pdo->beginTransaction();
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insU = $pdo->prepare(
                    'INSERT INTO pengguna (nama, email, password, role, identitas) VALUES (?, ?, ?, ?, ?)'
                );
                $insU->execute([$nama, $email, $hash, 'petugas', $identitas !== '' ? $identitas : null]);
                $newUserId = (int) $pdo->lastInsertId();

                $insP = $pdo->prepare(
                    'INSERT INTO petugas (id_pengguna, nama, kontak, spesialisasi, status_aktif) VALUES (?, ?, ?, ?, 1)'
                );
                $insP->execute([$newUserId, $nama, $kontak, $spesialisasi !== '' ? $spesialisasi : null]);
                $pdo->commit();

                set_flash('success', "Petugas \"$nama\" berhasil ditambahkan.");
                redirect(url('/admin/petugas.php'));
            }
        }
    } elseif ($action === 'ubah') {
        $idPetugas    = (int) ($_POST['id_petugas'] ?? 0);
        $nama         = trim($_POST['nama'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $kontak       = trim($_POST['kontak'] ?? '');
        $spesialisasi = trim($_POST['spesialisasi'] ?? '');
        $identitas    = trim($_POST['identitas'] ?? '');
        $statusAktif  = isset($_POST['status_aktif']) ? 1 : 0;
        $passwordBaru = $_POST['password_baru'] ?? '';

        $curStmt = $pdo->prepare('SELECT * FROM petugas WHERE id_petugas = ? LIMIT 1');
        $curStmt->execute([$idPetugas]);
        $cur = $curStmt->fetch();

        if (!$cur || $nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $kontak === '') {
            set_flash('danger', 'Data petugas tidak valid.');
        } else {
            $dup = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? AND id_pengguna != ? LIMIT 1');
            $dup->execute([$email, $cur['id_pengguna']]);
            if ($dup->fetch()) {
                set_flash('danger', 'Email sudah dipakai akun lain.');
            } elseif ($passwordBaru !== '' && strlen($passwordBaru) < 6) {
                set_flash('danger', 'Password baru minimal 6 karakter.');
            } else {
                $pdo->beginTransaction();
                if ($passwordBaru !== '') {
                    $updU = $pdo->prepare('UPDATE pengguna SET nama = ?, email = ?, identitas = ?, password = ? WHERE id_pengguna = ?');
                    $updU->execute([$nama, $email, $identitas !== '' ? $identitas : null, password_hash($passwordBaru, PASSWORD_DEFAULT), $cur['id_pengguna']]);
                } else {
                    $updU = $pdo->prepare('UPDATE pengguna SET nama = ?, email = ?, identitas = ? WHERE id_pengguna = ?');
                    $updU->execute([$nama, $email, $identitas !== '' ? $identitas : null, $cur['id_pengguna']]);
                }
                $updP = $pdo->prepare('UPDATE petugas SET nama = ?, kontak = ?, spesialisasi = ?, status_aktif = ? WHERE id_petugas = ?');
                $updP->execute([$nama, $kontak, $spesialisasi !== '' ? $spesialisasi : null, $statusAktif, $idPetugas]);
                $pdo->commit();

                set_flash('success', 'Data petugas berhasil diperbarui.');
                redirect(url('/admin/petugas.php'));
            }
        }
    } elseif ($action === 'hapus') {
        $idPetugas = (int) ($_POST['id_petugas'] ?? 0);
        $st = $pdo->prepare('SELECT id_pengguna FROM petugas WHERE id_petugas = ? LIMIT 1');
        $st->execute([$idPetugas]);
        $row = $st->fetch();
        if ($row) {
            $del = $pdo->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
            $del->execute([$row['id_pengguna']]);
            set_flash('success', 'Data petugas beserta akun loginnya telah dihapus.');
        }
        redirect(url('/admin/petugas.php'));
    }
}

$petugasList = $pdo->query(
    'SELECT pt.*, u.email, u.identitas,
            (SELECT COUNT(*) FROM pengaduan p WHERE p.id_petugas = pt.id_petugas AND p.status = "Diproses") AS tugas_aktif,
            (SELECT COUNT(*) FROM pengaduan p WHERE p.id_petugas = pt.id_petugas AND p.status = "Selesai") AS tugas_selesai
     FROM petugas pt
     JOIN pengguna u ON pt.id_pengguna = u.id_pengguna
     ORDER BY pt.id_petugas DESC'
)->fetchAll();

render_header('Kelola Data Petugas', 'petugas');
?>
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <section class="fk-card lg:col-span-2">
        <div class="fk-card-header">
            <h2 class="fk-card-title">Daftar Petugas Fasilitas (<?= count($petugasList) ?>)</h2>
        </div>
        <?php if (empty($petugasList)): ?>
            <div class="p-10 text-center text-xs text-zinc-400">Belum ada petugas terdaftar.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-100 bg-zinc-50/70 text-[11.5px] font-medium text-zinc-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nama &amp; Email</th>
                            <th class="px-4 py-3 font-medium">Kontak</th>
                            <th class="px-4 py-3 font-medium">Spesialisasi</th>
                            <th class="px-4 py-3 font-medium">Beban Tugas</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <?php foreach ($petugasList as $pt): ?>
                            <tr class="transition-colors hover:bg-zinc-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-zinc-900"><?= e($pt['nama']) ?></div>
                                    <div class="text-[11px] text-zinc-400"><?= e($pt['email']) ?></div>
                                </td>
                                <td class="px-4 py-3.5 text-zinc-600"><?= e($pt['kontak']) ?></td>
                                <td class="px-4 py-3.5 text-zinc-600"><?= e($pt['spesialisasi'] ?: '-') ?></td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span class="fk-badge border-blue-200/80 bg-blue-50 text-blue-700"><?= (int) $pt['tugas_aktif'] ?> aktif</span>
                                        <span class="fk-badge border-emerald-200/80 bg-emerald-50 text-emerald-700"><?= (int) $pt['tugas_selesai'] ?> selesai</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <?php if ((int) $pt['status_aktif'] === 1): ?>
                                        <span class="fk-badge border-emerald-200/80 bg-emerald-50 text-emerald-700">Aktif</span>
                                    <?php else: ?>
                                        <span class="fk-badge border-zinc-200 bg-zinc-100 text-zinc-600">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="<?= e(url('/admin/petugas.php?edit=' . $pt['id_petugas'])) ?>" class="fk-btn-secondary fk-btn-sm">Edit</a>
                                        <form method="POST" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="hapus">
                                            <input type="hidden" name="id_petugas" value="<?= (int) $pt['id_petugas'] ?>">
                                            <button type="submit" class="fk-btn-secondary fk-btn-sm text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                                    data-confirm="Hapus petugas <?= e($pt['nama']) ?>?">Hapus</button>
                                        </form>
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

    <section class="fk-card self-start">
        <div class="fk-card-header">
            <h2 class="fk-card-title"><?= $editPetugas ? 'Edit Petugas' : 'Tambah Petugas Baru' ?></h2>
            <?php if ($editPetugas): ?>
                <a href="<?= e(url('/admin/petugas.php')) ?>" class="fk-btn-secondary fk-btn-sm">Batal</a>
            <?php endif; ?>
        </div>
        <div class="p-5">
            <form method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <?php if ($editPetugas): ?>
                    <input type="hidden" name="action" value="ubah">
                    <input type="hidden" name="id_petugas" value="<?= (int) $editPetugas['id_petugas'] ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="tambah">
                <?php endif; ?>

                <div>
                    <label for="nama" class="fk-label">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" class="fk-input"
                           value="<?= e($editPetugas['nama'] ?? '') ?>" required>
                </div>

                <div>
                    <label for="email" class="fk-label">Email Login *</label>
                    <input type="email" id="email" name="email" class="fk-input"
                           value="<?= e($editPetugas['email'] ?? '') ?>" required>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="kontak" class="fk-label">Kontak / No. HP *</label>
                        <input type="text" id="kontak" name="kontak" class="fk-input"
                               value="<?= e($editPetugas['kontak'] ?? '') ?>" placeholder="0812-xxxx-xxxx" required>
                    </div>
                    <div>
                        <label for="identitas" class="fk-label">ID Pegawai</label>
                        <input type="text" id="identitas" name="identitas" class="fk-input"
                               value="<?= e($editPetugas['identitas'] ?? '') ?>" placeholder="Opsional (mis. PTG-003)">
                    </div>
                </div>

                <div>
                    <label for="spesialisasi" class="fk-label">Spesialisasi / Bidang</label>
                    <input type="text" id="spesialisasi" name="spesialisasi" class="fk-input"
                           value="<?= e($editPetugas['spesialisasi'] ?? '') ?>" placeholder="Misal: Kelistrikan, AC, Komputer">
                </div>

                <?php if ($editPetugas): ?>
                    <div>
                        <label for="password_baru" class="fk-label">Password Baru (Kosongkan jika tidak diubah)</label>
                        <input type="password" id="password_baru" name="password_baru" class="fk-input" placeholder="Min. 6 karakter">
                    </div>

                    <div>
                        <label class="flex items-center gap-2.5 text-xs font-medium text-zinc-700 cursor-pointer">
                            <input type="checkbox" name="status_aktif" value="1"
                                   class="h-4 w-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900"
                                <?= (int) $editPetugas['status_aktif'] === 1 ? 'checked' : '' ?>>
                            <span>Petugas Aktif (dapat menerima penugasan &amp; login)</span>
                        </label>
                    </div>
                <?php else: ?>
                    <div>
                        <label for="password" class="fk-label">Password Akun *</label>
                        <input type="password" id="password" name="password" class="fk-input" placeholder="Min. 6 karakter" required>
                    </div>
                <?php endif; ?>

                <button type="submit" class="fk-btn-primary w-full py-2.5">
                    <?= $editPetugas ? 'Simpan Perubahan' : 'Tambah Petugas' ?>
                </button>
            </form>
        </div>
    </section>
</div>
<?php
render_footer();
