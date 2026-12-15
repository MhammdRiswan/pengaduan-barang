<?php
require_once __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role(current_user()['role']));
}

$form = [
    'nama'      => '',
    'email'     => '',
    'sub_role'  => 'mahasiswa',
    'identitas' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['nama']      = trim($_POST['nama'] ?? '');
    $form['email']     = trim($_POST['email'] ?? '');
    $form['sub_role']  = in_array($_POST['sub_role'] ?? '', ['mahasiswa', 'dosen'], true) ? $_POST['sub_role'] : 'mahasiswa';
    $form['identitas'] = trim($_POST['identitas'] ?? '');
    $password          = $_POST['password'] ?? '';
    $passwordConfirm   = $_POST['password_confirm'] ?? '';

    $errors = [];
    if ($form['nama'] === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        $check = db()->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? LIMIT 1');
        $check->execute([$form['email']]);
        if ($check->fetch()) {
            $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
        }
    }

    if (!empty($errors)) {
        set_flash('danger', implode(' ', $errors));
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = db()->prepare(
            'INSERT INTO pengguna (nama, email, password, role, sub_role, identitas) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $form['nama'],
            $form['email'],
            $hash,
            'pelapor',
            $form['sub_role'],
            $form['identitas'] !== '' ? $form['identitas'] : null,
        ]);

        set_flash('success', 'Registrasi berhasil! Silakan login dengan akun Anda.');
        redirect(url('/login.php'));
    }
}

render_auth_header('Daftar Akun Pelapor');
?>
<div class="fk-card p-6 sm:p-8 shadow-sm">
    <div class="mb-6 text-center">
        <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-zinc-900 text-white shadow-xs">
            <?= svg_icon('brand', 'w-5 h-5') ?>
        </div>
        <h1 class="text-xl font-bold tracking-tight text-zinc-900">Daftar Akun Pelapor</h1>
        <p class="mt-1 text-xs text-zinc-500">Khusus Mahasiswa &amp; Dosen <?= e(APP_CAMPUS) ?></p>
    </div>

    <?php render_flash_messages(); ?>

    <form method="POST" action="<?= e(url('/register.php')) ?>" class="space-y-4">
        <?= csrf_field() ?>

        <div>
            <label for="nama" class="fk-label">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" class="fk-input"
                   value="<?= e($form['nama']) ?>" placeholder="Contoh: Siti Rahmawati" required>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="sub_role" class="fk-label">Status Pelapor</label>
                <select id="sub_role" name="sub_role" class="fk-select">
                    <option value="mahasiswa" <?= $form['sub_role'] === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                    <option value="dosen" <?= $form['sub_role'] === 'dosen' ? 'selected' : '' ?>>Dosen</option>
                </select>
            </div>
            <div>
                <label for="identitas" class="fk-label">NIM / NIDN</label>
                <input type="text" id="identitas" name="identitas" class="fk-input"
                       value="<?= e($form['identitas']) ?>" placeholder="Opsional (mis. 252190)">
            </div>
        </div>

        <div>
            <label for="email" class="fk-label">Email Kampus / Aktif</label>
            <input type="email" id="email" name="email" class="fk-input"
                   value="<?= e($form['email']) ?>" placeholder="nama@undipa.ac.id" required>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="password" class="fk-label">Password</label>
                <input type="password" id="password" name="password" class="fk-input"
                       placeholder="Min. 6 karakter" required>
            </div>
            <div>
                <label for="password_confirm" class="fk-label">Ulangi Password</label>
                <input type="password" id="password_confirm" name="password_confirm" class="fk-input"
                       placeholder="Ulangi password" required>
            </div>
        </div>

        <button type="submit" class="fk-btn-primary w-full py-2.5 text-xs">Daftar Sekarang</button>
    </form>

    <div class="mt-5 text-center text-xs text-zinc-500">
        Sudah memiliki akun?
        <a href="<?= e(url('/login.php')) ?>" class="font-semibold text-zinc-900 underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-900">
            Login di sini
        </a>
    </div>
</div>
<?php
render_auth_footer();
