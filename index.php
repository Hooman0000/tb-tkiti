<?php
require_once __DIR__ . '/config/app.php';
require_login();

$total_jenis       = (int)$pdo->query("SELECT COUNT(*) FROM barang")->fetchColumn();
$total_stok        = (int)$pdo->query("SELECT COALESCE(SUM(stok), 0) FROM barang")->fetchColumn();
$total_masuk       = (int)$pdo->query("SELECT COUNT(*) FROM barang_masuk")->fetchColumn();
$total_keluar      = (int)$pdo->query("SELECT COUNT(*) FROM barang_keluar")->fetchColumn();
$pengadaan_pending = (int)$pdo->query("SELECT COUNT(*) FROM pengadaan_barang WHERE status_pengajuan = 'Pending'")->fetchColumn();

$stok_barang = $pdo->query("SELECT * FROM barang ORDER BY stok ASC, nama_barang ASC")->fetchAll();

if (is_admin()) {
    $pengadaan_terbaru = $pdo->query("
        SELECT p.*, u.nama AS pengaju
        FROM pengadaan_barang p
        JOIN users u ON p.pengaju_id = u.id
        ORDER BY p.id DESC LIMIT 5
    ")->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT p.*, u.nama AS pengaju
        FROM pengadaan_barang p
        JOIN users u ON p.pengaju_id = u.id
        WHERE p.pengaju_id = ?
        ORDER BY p.id DESC LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $pengadaan_terbaru = $stmt->fetchAll();
}

$page_title = 'Dashboard — Inventaris TI';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Dashboard</h3>
        <small class="text-muted">Ringkasan inventaris infrastruktur TI kampus</small>
    </div>
    <div>
        <?php if (is_admin()): ?>
            <a href="barang_masuk.php" class="btn btn-success btn-sm">+ Barang Masuk</a>
            <a href="barang_keluar.php" class="btn btn-danger btn-sm">- Barang Keluar</a>
        <?php else: ?>
            <a href="pengadaan.php" class="btn btn-primary btn-sm">+ Ajukan Pengadaan</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Stok Tersedia</div>
                <h2 class="fw-bold text-primary mb-0"><?= $total_stok ?></h2>
                <small class="text-muted">dari <?= $total_jenis ?> jenis perangkat</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Transaksi Barang Masuk</div>
                <h2 class="fw-bold text-success mb-0"><?= $total_masuk ?></h2>
                <small class="text-muted">riwayat tercatat</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Transaksi Barang Keluar</div>
                <h2 class="fw-bold text-danger mb-0"><?= $total_keluar ?></h2>
                <small class="text-muted">distribusi ke ruangan/lab</small>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Pengadaan Pending</div>
                <h2 class="fw-bold text-warning mb-0"><?= $pengadaan_pending ?></h2>
                <small class="text-muted">menunggu persetujuan</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Posisi Stok Inventaris Terkini</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Nama Perangkat / Komponen</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$stok_barang): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">Belum ada stok barang.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($stok_barang as $b): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($b['kode_barang']) ?></td>
                                <td><?= e($b['nama_barang']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($b['kategori']) ?></span></td>
                                <td>
                                    <span class="badge bg-<?= $b['stok'] <= 2 ? 'danger' : 'primary' ?>">
                                        <?= (int)$b['stok'] ?> <?= e($b['satuan']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><?= is_admin() ? 'Pengadaan Terbaru' : 'Pengajuan Terakhir Anda' ?></span>
                <a href="pengadaan.php" class="small text-decoration-none">Lihat semua</a>
            </div>
            <div class="list-group list-group-flush">
                <?php if (!$pengadaan_terbaru): ?>
                    <div class="list-group-item text-center text-muted py-3">Belum ada pengajuan pengadaan.</div>
                <?php endif; ?>
                <?php foreach ($pengadaan_terbaru as $p): ?>
                    <?php $bg = ['Pending' => 'warning text-dark', 'Disetujui' => 'success', 'Ditolak' => 'danger'][$p['status_pengajuan']]; ?>
                    <div class="list-group-item d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold"><?= e($p['nama_barang_diajukan']) ?> (<?= (int)$p['jumlah_diajukan'] ?>)</div>
                            <small class="text-muted"><?= e($p['pengaju']) ?> • <?= e($p['tanggal_pengajuan']) ?></small>
                        </div>
                        <span class="badge bg-<?= $bg ?>"><?= e($p['status_pengajuan']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>