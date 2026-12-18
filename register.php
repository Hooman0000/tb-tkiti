<?php
require_once __DIR__ . '/config/app.php';
if (is_logged_in()) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama    = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirmasi_password'] ?? '';

    if ($nama === '' || $username === '') {
        $error = 'Nama dan username wajib diisi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $cek->execute([$username]);
        if ($cek->fetch()) {
            $error = 'Username sudah digunakan.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, 'user')");
            $stmt->execute([$nama, $username, $hash]);
            set_flash('success', 'Registrasi berhasil. Silakan login dengan akun baru Anda.');
            redirect('login.php');
        }
    }
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi — Inventaris TI Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>

<body>
    <div class="auth-wrapper">
        <section class="auth-hero">
            <div style="font-family: var(--font-mono); color: #5eead4;">LAB TKITI // REGISTRASI USER</div>
            <div>
                <h1 class="display-6 fw-bold mb-3">Buat Akun Pengguna Baru</h1>
                <p class="text-secondary mb-0">Akun baru otomatis terdaftar dengan peran User untuk memantau stok dan mengajukan pengadaan perangkat TI.</p>
            </div>
            <div class="small text-secondary" style="font-family: var(--font-mono);">KEAMANAN: BCRYPT PASSWORD HASH + CSRF</div>
        </section>

        <section class="auth-panel">
            <div class="card w-100" style="max-width: 400px;">
                <div class="card-header">Formulir Registrasi</div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" required value="<?= e($_POST['nama'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control" required value="<?= e($_POST['username'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password (min. 6 karakter)</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Konfirmasi Password</label>
                            <input type="password" name="konfirmasi_password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">Daftar Akun</button>
                    </form>

                    <div class="text-center small">
                        Sudah punya akun? <a href="login.php" class="text-dark fw-semibold">Kembali ke Login</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</body>

</html>