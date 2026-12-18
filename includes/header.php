<?php
require_login();
$current = basename($_SERVER['PHP_SELF']);
$flash = get_flash();
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? 'Inventaris Infrastruktur TI') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>

<body>
    <header class="lab-topbar mb-4">
        <div class="container d-flex flex-wrap align-items-center justify-content-between py-2 py-md-0">
            <div class="d-flex align-items-center gap-3">
                <a class="lab-brand py-2" href="index.php">TKITI // INV-TI</a>
                <nav class="d-flex flex-wrap">
                    <a class="lab-nav-link <?= $current === 'index.php' ? 'active' : '' ?>" href="index.php">Dashboard</a>
                    <a class="lab-nav-link <?= $current === 'barang_masuk.php' ? 'active' : '' ?>" href="barang_masuk.php">Barang Masuk</a>
                    <a class="lab-nav-link <?= $current === 'barang_keluar.php' ? 'active' : '' ?>" href="barang_keluar.php">Barang Keluar</a>
                    <a class="lab-nav-link <?= $current === 'pengadaan.php' ? 'active' : '' ?>" href="pengadaan.php">Pengadaan</a>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-2 py-2 py-md-0">
                <span class="small fw-semibold"><?= e($_SESSION['nama']) ?></span>
                <span class="badge bg-<?= is_admin() ? 'warning text-dark' : 'light text-dark' ?> text-uppercase">
                    <?= e($_SESSION['role']) ?>
                </span>
                <a href="logout.php" class="btn btn-outline-dark btn-sm ms-1">Logout</a>
            </div>
        </div>
    </header>

    <main class="container pb-5">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>