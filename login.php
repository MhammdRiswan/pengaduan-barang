<?php
require_once __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role(current_user()['role']));
}

$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $emailInput = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($emailInput === '' || $password === '') {
        set_flash('danger', 'Email dan password wajib diisi.');
    } else {
        $stmt = db()->prepare('SELECT * FROM pengguna WHERE email = ? LIMIT 1');
        $stmt->execute([$emailInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Jika petugas, pastikan status_aktif = 1
            if ($user['role'] === 'petugas') {
                $pStmt = db()->prepare('SELECT status_aktif FROM petugas WHERE id_pengguna = ? LIMIT 1');
                $pStmt->execute([$user['id_pengguna']]);
                $petugasRow = $pStmt->fetch();
                if ($petugasRow && (int) $petugasRow['status_aktif'] === 0) {
                    set_flash('danger', 'Akun petugas Anda sedang dinonaktifkan oleh Admin.');
                    redirect(url('/login.php'));
                }
            }

            login_user($user);
            set_flash('success', 'Selamat datang, ' . $user['nama'] . '!');
            redirect(dashboard_url_for_role($user['role']));
        } else {
            set_flash('danger', 'Email atau password salah.');
        }
    }
}

render_auth_header('Login');
?>
<div class="fk-card p-6 sm:p-8 shadow-sm">
    <div class="mb-6 text-center">
        <div
            class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-zinc-900 text-white shadow-xs">
            <?= svg_icon('brand', 'w-5 h-5') ?>
        </div>
        <h1 class="text-xl font-bold tracking-tight text-zinc-900"><?= e(APP_NAME) ?></h1>
        <p class="mt-1 text-xs leading-relaxed text-zinc-500">
            Sistem Pengaduan Kerusakan Fasilitas Kampus<br><?= e(APP_CAMPUS) ?>
        </p>
    </div>

    <?php render_flash_messages(); ?>

    <form method="POST" action="<?= e(url('/login.php')) ?>" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label for="email" class="fk-label">Email</label>
            <input type="email" id="email" name="email" class="fk-input" value="<?= e($emailInput) ?>"
                placeholder="nama@undipa.ac.id" required autofocus>
        </div>

        <div>
            <label for="password" class="fk-label">Password</label>
            <input type="password" id="password" name="password" class="fk-input" placeholder="Masukkan password"
                required>
        </div>

        <button type="submit" class="fk-btn-primary w-full py-2.5 text-xs">Masuk ke Sistem</button>
    </form>

    <!-- <div class="mt-5 rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3.5">
        <div class="mb-2 text-[11px] font-medium text-zinc-500">Akun Demo Cepat (Klik untuk isi otomatis):</div>
        <div class="grid grid-cols-2 gap-2">
            <button type="button" class="fk-btn-secondary fk-btn-sm justify-center"
                    data-demo-email="reinhard@student.undipa.ac.id" data-demo-pass="pelapor123">
                Pelapor (Mahasiswa)
            </button>
            <button type="button" class="fk-btn-secondary fk-btn-sm justify-center"
                    data-demo-email="hendra.dosen@undipa.ac.id" data-demo-pass="pelapor123">
                Pelapor (Dosen)
            </button>
            <button type="button" class="fk-btn-secondary fk-btn-sm justify-center"
                    data-demo-email="admin@fixkampus.ac.id" data-demo-pass="admin123">
                Admin
            </button>
            <button type="button" class="fk-btn-secondary fk-btn-sm justify-center"
                    data-demo-email="budi.petugas@fixkampus.ac.id" data-demo-pass="petugas123">
                Petugas
            </button>
        </div>
    </div> -->

    <div class="mt-5 text-center text-xs text-zinc-500">
        Belum punya akun Pelapor?
        <a href="<?= e(url('/register.php')) ?>"
            class="font-semibold text-zinc-900 underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-900">
            Daftar di sini
        </a>
    </div>
</div>
<?php
render_auth_footer();