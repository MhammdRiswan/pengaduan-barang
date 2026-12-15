<?php
require_once __DIR__ . '/includes/layout.php';

require_login();
$user = current_user();
$pdo = db();

$stmt = $pdo->prepare('SELECT * FROM pengguna WHERE id_pengguna = ? LIMIT 1');
$stmt->execute([$user['id_pengguna']]);
$akun = $stmt->fetch();

$petugasData = ($user['role'] === 'petugas') ? current_petugas() : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profil') {
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $identitas = trim($_POST['identitas'] ?? '');
        $kontak = trim($_POST['kontak'] ?? '');

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Nama dan format email wajib diisi dengan benar.');
        } else {
            $dup = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? AND id_pengguna != ? LIMIT 1');
            $dup->execute([$email, $user['id_pengguna']]);
            if ($dup->fetch()) {
                set_flash('danger', 'Email sudah digunakan oleh pengguna lain.');
            } else {
                $pdo->beginTransaction();
                $upd = $pdo->prepare('UPDATE pengguna SET nama = ?, email = ?, identitas = ? WHERE id_pengguna = ?');
                $upd->execute([$nama, $email, $identitas !== '' ? $identitas : null, $user['id_pengguna']]);

                if ($user['role'] === 'petugas' && $petugasData) {
                    $updP = $pdo->prepare('UPDATE petugas SET nama = ?, kontak = ? WHERE id_pengguna = ?');
                    $updP->execute([$nama, $kontak !== '' ? $kontak : $petugasData['kontak'], $user['id_pengguna']]);
                }
                $pdo->commit();
                refresh_session_user($user['id_pengguna']);
                set_flash('success', 'Profil berhasil diperbarui.');
                redirect(url('/profil.php'));
            }
        }
    } elseif ($action === 'ubah_password') {
        $passLama = $_POST['password_lama'] ?? '';
        $passBaru = $_POST['password_baru'] ?? '';
        $passKonf = $_POST['password_konfirmasi'] ?? '';

        if (!password_verify($passLama, $akun['password'])) {
            set_flash('danger', 'Password lama tidak sesuai.');
        } elseif (strlen($passBaru) < 6) {
            set_flash('danger', 'Password baru minimal 6 karakter.');
        } elseif ($passBaru !== $passKonf) {
            set_flash('danger', 'Konfirmasi password baru tidak cocok.');
        } else {
            $hash = password_hash($passBaru, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE pengguna SET password = ? WHERE id_pengguna = ?');
            $upd->execute([$hash, $user['id_pengguna']]);
            set_flash('success', 'Password berhasil diubah.');
            redirect(url('/profil.php'));
        }
    }
}

render_header('Profil & Pengaturan', 'profil');
?>
<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <section class="fk-card">
        <div class="fk-card-header">
            <h2 class="fk-card-title">Informasi Akun</h2>
            <span class="fk-badge border-zinc-200 bg-zinc-50 text-zinc-700"><?= e(role_label($akun['role'], $akun['sub_role'])) ?></span>
        </div>
        <div class="p-5">
            <form method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profil">

                <div>
                    <label for="nama" class="fk-label">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="fk-input" value="<?= e($akun['nama']) ?>" required>
                </div>

                <div>
                    <label for="email" class="fk-label">Email</label>
                    <input type="email" id="email" name="email" class="fk-input" value="<?= e($akun['email']) ?>" required>
                </div>

                <div>
                    <label for="identitas" class="fk-label">NIM / NIDN / ID Pegawai</label>
                    <input type="text" id="identitas" name="identitas" class="fk-input" value="<?= e($akun['identitas'] ?? '') ?>">
                </div>

                <?php if ($petugasData): ?>
                    <div>
                        <label for="kontak" class="fk-label">Kontak / No. HP Petugas</label>
                        <input type="text" id="kontak" name="kontak" class="fk-input" value="<?= e($petugasData['kontak']) ?>" required>
                    </div>
                <?php endif; ?>

                <button type="submit" class="fk-btn-primary">Simpan Perubahan</button>
            </form>
        </div>
    </section>

    <section class="fk-card">
        <div class="fk-card-header">
            <h2 class="fk-card-title">Keamanan &amp; Ganti Password</h2>
        </div>
        <div class="p-5">
            <form method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="ubah_password">

                <div>
                    <label for="password_lama" class="fk-label">Password Saat Ini</label>
                    <input type="password" id="password_lama" name="password_lama" class="fk-input" required>
                </div>

                <div>
                    <label for="password_baru" class="fk-label">Password Baru</label>
                    <input type="password" id="password_baru" name="password_baru" class="fk-input" placeholder="Min. 6 karakter" required>
                </div>

                <div>
                    <label for="password_konfirmasi" class="fk-label">Ulangi Password Baru</label>
                    <input type="password" id="password_konfirmasi" name="password_konfirmasi" class="fk-input" required>
                </div>

                <button type="submit" class="fk-btn-secondary">Ubah Password</button>
            </form>
        </div>
    </section>
</div>
<?php
render_footer();
