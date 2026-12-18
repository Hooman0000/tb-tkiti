<?php
require_once __DIR__ . '/config/app.php';
if (is_logged_in()) redirect('index.php');

$error = '';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = (int)$user['id'];
        $_SESSION['nama']     = $user['nama'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        redirect('index.php');
    }
    $error = 'Username atau password salah.';
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Inventaris TI Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>

<body>
    <div class="auth-wrapper">
        <section class="auth-hero">
            <div style="font-family: var(--font-mono); color: #5eead4;">LAB TKITI // SISTEM INFORMASI UNAND</div>
            <div>
                <h1 class="display-6 fw-bold mb-3">Inventaris Infrastruktur TI Kampus</h1>
                <p class="text-secondary mb-0">Pencatatan terpusat arus barang masuk, distribusi barang keluar, dan pengadaan perangkat laboratorium.</p>
            </div>
            <div class="small text-secondary" style="font-family: var(--font-mono);">MODUL: BARANG MASUK · BARANG KELUAR · PENGADAAN</div>
        </section>

        <section class="auth-panel">
            <div class="card w-100" style="max-width: 400px;">
                <div class="card-header">Autentikasi Pengguna</div>
                <div class="card-body p-4">
                    <?php if ($flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?> py-2 small"><?= e($flash['message']) ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control" required autofocus>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">Masuk Sistem</button>
                    </form>

                    <div class="text-center small">
                        Belum punya akun user? <a href="register.php" class="text-dark fw-semibold">Registrasi di sini</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</body>

</html>