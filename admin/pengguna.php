<?php
require_once __DIR__ . '/../includes/layout.php';

require_role('admin');
$currentUser = current_user();
$pdo = db();

$editId = (int) ($_GET['edit'] ?? 0);
$editUser = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM pengguna WHERE id_pengguna = ? LIMIT 1');
    $st->execute([$editId]);
    $editUser = $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nama      = trim($_POST['nama'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $role      = in_array($_POST['role'] ?? '', ['pelapor', 'admin', 'petugas'], true) ? $_POST['role'] : 'pelapor';
        $subRole   = ($role === 'pelapor' && in_array($_POST['sub_role'] ?? '', ['mahasiswa', 'dosen'], true)) ? $_POST['sub_role'] : null;
        $identitas = trim($_POST['identitas'] ?? '');
        $password  = $_POST['password'] ?? '';

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            set_flash('danger', 'Nama, email valid, dan password (min. 6 karakter) wajib diisi.');
        } else {
            $dup = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? LIMIT 1');
            $dup->execute([$email]);
            if ($dup->fetch()) {
                set_flash('danger', 'Email sudah terdaftar.');
            } else {
                $pdo->beginTransaction();
                $ins = $pdo->prepare(
                    'INSERT INTO pengguna (nama, email, password, role, sub_role, identitas) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $nama,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role,
                    $subRole,
                    $identitas !== '' ? $identitas : null,
                ]);
                $newId = (int) $pdo->lastInsertId();

                if ($role === 'petugas') {
                    $insP = $pdo->prepare('INSERT INTO petugas (id_pengguna, nama, kontak, status_aktif) VALUES (?, ?, ?, 1)');
                    $insP->execute([$newId, $nama, '-']);
                }
                $pdo->commit();
                set_flash('success', "Pengguna \"$nama\" berhasil ditambahkan.");
                redirect(url('/admin/pengguna.php'));
            }
        }
    } elseif ($action === 'ubah') {
        $idPengguna = (int) ($_POST['id_pengguna'] ?? 0);
        $nama       = trim($_POST['nama'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $role       = in_array($_POST['role'] ?? '', ['pelapor', 'admin', 'petugas'], true) ? $_POST['role'] : 'pelapor';
        $subRole    = ($role === 'pelapor' && in_array($_POST['sub_role'] ?? '', ['mahasiswa', 'dosen'], true)) ? $_POST['sub_role'] : null;
        $identitas  = trim($_POST['identitas'] ?? '');
        $passBaru   = $_POST['password_baru'] ?? '';

        if ($idPengguna <= 0 || $nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Data pengguna tidak valid.');
        } elseif ($idPengguna === $currentUser['id_pengguna'] && $role !== 'admin') {
            set_flash('danger', 'Anda tidak dapat menurunkan peran akun Admin yang sedang digunakan.');
        } elseif ($passBaru !== '' && strlen($passBaru) < 6) {
            set_flash('danger', 'Password baru minimal 6 karakter.');
        } else {
            $dup = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? AND id_pengguna != ? LIMIT 1');
            $dup->execute([$email, $idPengguna]);
            if ($dup->fetch()) {
                set_flash('danger', 'Email sudah digunakan oleh akun lain.');
            } else {
                $pdo->beginTransaction();
                if ($passBaru !== '') {
                    $upd = $pdo->prepare('UPDATE pengguna SET nama = ?, email = ?, role = ?, sub_role = ?, identitas = ?, password = ? WHERE id_pengguna = ?');
                    $upd->execute([$nama, $email, $role, $subRole, $identitas !== '' ? $identitas : null, password_hash($passBaru, PASSWORD_DEFAULT), $idPengguna]);
                } else {
                    $upd = $pdo->prepare('UPDATE pengguna SET nama = ?, email = ?, role = ?, sub_role = ?, identitas = ? WHERE id_pengguna = ?');
                    $upd->execute([$nama, $email, $role, $subRole, $identitas !== '' ? $identitas : null, $idPengguna]);
                }

                if ($role === 'petugas') {
                    $chkP = $pdo->prepare('SELECT id_petugas FROM petugas WHERE id_pengguna = ? LIMIT 1');
                    $chkP->execute([$idPengguna]);
                    if ($chkP->fetch()) {
                        $pdo->prepare('UPDATE petugas SET nama = ? WHERE id_pengguna = ?')->execute([$nama, $idPengguna]);
                    } else {
                        $pdo->prepare('INSERT INTO petugas (id_pengguna, nama, kontak, status_aktif) VALUES (?, ?, ?, 1)')->execute([$idPengguna, $nama, '-']);
                    }
                }
                $pdo->commit();
                set_flash('success', 'Data pengguna berhasil diperbarui.');
                redirect(url('/admin/pengguna.php'));
            }
        }
    } elseif ($action === 'hapus') {
        $idPengguna = (int) ($_POST['id_pengguna'] ?? 0);
        if ($idPengguna === $currentUser['id_pengguna']) {
            set_flash('danger', 'Anda tidak dapat menghapus akun Anda sendiri.');
        } else {
            $del = $pdo->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
            $del->execute([$idPengguna]);
            set_flash('success', 'Akun pengguna berhasil dihapus.');
        }
        redirect(url('/admin/pengguna.php'));
    }
}

$roleFilter = trim($_GET['role'] ?? '');
$q = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM pengguna WHERE 1=1';
$params = [];
if ($roleFilter !== '' && in_array($roleFilter, ['pelapor', 'admin', 'petugas'], true)) {
    $sql .= ' AND role = ?';
    $params[] = $roleFilter;
}
if ($q !== '') {
    $sql .= ' AND (nama LIKE ? OR email LIKE ? OR identitas LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY id_pengguna DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

render_header('Kelola Data Pengguna', 'pengguna');
?>
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <section class="fk-card lg:col-span-2">
        <div class="fk-card-header">
            <h2 class="fk-card-title">Daftar Pengguna Sistem (<?= count($users) ?>)</h2>
        </div>
        <div class="border-b border-zinc-100 bg-zinc-50/50 px-5 py-4">
            <form method="GET" class="flex flex-wrap items-center gap-2.5">
                <input type="text" name="q" class="fk-input flex-1 min-w-[180px]"
                       value="<?= e($q) ?>" placeholder="Cari nama, email, atau NIM/NIDN...">
                <select name="role" class="fk-select w-full sm:w-auto sm:min-w-[140px]">
                    <option value="">Semua Peran</option>
                    <option value="pelapor" <?= $roleFilter === 'pelapor' ? 'selected' : '' ?>>Pelapor</option>
                    <option value="petugas" <?= $roleFilter === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
                <button type="submit" class="fk-btn-primary">Filter</button>
                <?php if ($q !== '' || $roleFilter !== ''): ?>
                    <a href="<?= e(url('/admin/pengguna.php')) ?>" class="fk-btn-secondary">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-zinc-100 bg-zinc-50/70 text-[11.5px] font-medium text-zinc-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nama</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Peran</th>
                        <th class="px-4 py-3 font-medium">NIM / ID</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <?php foreach ($users as $u): ?>
                        <tr class="transition-colors hover:bg-zinc-50/70">
                            <td class="px-5 py-3.5 font-semibold text-zinc-900"><?= e($u['nama']) ?></td>
                            <td class="px-4 py-3.5 text-zinc-600"><?= e($u['email']) ?></td>
                            <td class="px-4 py-3.5">
                                <span class="fk-badge border-zinc-200 bg-zinc-50 text-zinc-700"><?= e(role_label($u['role'], $u['sub_role'])) ?></span>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-zinc-500"><?= e($u['identitas'] ?: '-') ?></td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="<?= e(url('/admin/pengguna.php?edit=' . $u['id_pengguna'])) ?>" class="fk-btn-secondary fk-btn-sm">Edit</a>
                                    <?php if ((int) $u['id_pengguna'] !== $currentUser['id_pengguna']): ?>
                                        <form method="POST" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="hapus">
                                            <input type="hidden" name="id_pengguna" value="<?= (int) $u['id_pengguna'] ?>">
                                            <button type="submit" class="fk-btn-secondary fk-btn-sm text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                                    data-confirm="Yakin menghapus pengguna <?= e($u['nama']) ?>?">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="h-3.5 border-t border-zinc-100 bg-hatch-strip opacity-75"></div>
    </section>

    <section class="fk-card self-start">
        <div class="fk-card-header">
            <h2 class="fk-card-title"><?= $editUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></h2>
            <?php if ($editUser): ?>
                <a href="<?= e(url('/admin/pengguna.php')) ?>" class="fk-btn-secondary fk-btn-sm">Batal</a>
            <?php endif; ?>
        </div>
        <div class="p-5">
            <form method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <?php if ($editUser): ?>
                    <input type="hidden" name="action" value="ubah">
                    <input type="hidden" name="id_pengguna" value="<?= (int) $editUser['id_pengguna'] ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="tambah">
                <?php endif; ?>

                <div>
                    <label for="nama" class="fk-label">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" class="fk-input" value="<?= e($editUser['nama'] ?? '') ?>" required>
                </div>

                <div>
                    <label for="email" class="fk-label">Email *</label>
                    <input type="email" id="email" name="email" class="fk-input" value="<?= e($editUser['email'] ?? '') ?>" required>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="role" class="fk-label">Peran Sistem *</label>
                        <select id="role" name="role" class="fk-select">
                            <?php $selRole = $editUser['role'] ?? 'pelapor'; ?>
                            <option value="pelapor" <?= $selRole === 'pelapor' ? 'selected' : '' ?>>Pelapor</option>
                            <option value="petugas" <?= $selRole === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                            <option value="admin" <?= $selRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>
                    <div>
                        <label for="sub_role" class="fk-label">Sub-Peran (Pelapor)</label>
                        <?php $selSub = $editUser['sub_role'] ?? 'mahasiswa'; ?>
                        <select id="sub_role" name="sub_role" class="fk-select">
                            <option value="mahasiswa" <?= $selSub === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                            <option value="dosen" <?= $selSub === 'dosen' ? 'selected' : '' ?>>Dosen</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="identitas" class="fk-label">NIM / NIDN / ID Pegawai</label>
                    <input type="text" id="identitas" name="identitas" class="fk-input" value="<?= e($editUser['identitas'] ?? '') ?>">
                </div>

                <?php if ($editUser): ?>
                    <div>
                        <label for="password_baru" class="fk-label">Password Baru (Opsional)</label>
                        <input type="password" id="password_baru" name="password_baru" class="fk-input" placeholder="Kosongkan jika tidak diubah">
                    </div>
                <?php else: ?>
                    <div>
                        <label for="password" class="fk-label">Password *</label>
                        <input type="password" id="password" name="password" class="fk-input" placeholder="Min. 6 karakter" required>
                    </div>
                <?php endif; ?>

                <button type="submit" class="fk-btn-primary w-full py-2.5">
                    <?= $editUser ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
                </button>
            </form>
        </div>
    </section>
</div>
<?php
render_footer();
