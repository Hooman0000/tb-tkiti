<?php
require_once __DIR__ . '/config/app.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $jumlah = (int)($_POST['jumlah_diajukan'] ?? 0);
        if ($jumlah <= 0) {
            set_flash('danger', 'Jumlah diajukan harus lebih dari 0.');
            redirect('pengadaan.php');
        }

        $stmt = $pdo->prepare("
            INSERT INTO pengadaan_barang (pengaju_id, nama_barang_diajukan, spesifikasi, jumlah_diajukan, estimasi_harga, alasan_kebutuhan, tanggal_pengajuan)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            trim($_POST['nama_barang_diajukan'] ?? ''),
            trim($_POST['spesifikasi'] ?? ''),
            $jumlah,
            max(0, (float)($_POST['estimasi_harga'] ?? 0)),
            trim($_POST['alasan_kebutuhan'] ?? ''),
            date('Y-m-d'),
        ]);
        set_flash('success', 'Pengajuan pengadaan barang berhasil dikirim.');
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $stmtOld = $pdo->prepare("SELECT * FROM pengadaan_barang WHERE id = ?");
        $stmtOld->execute([$id]);
        $existing = $stmtOld->fetch();

        if (!$existing) {
            set_flash('danger', 'Data pengajuan tidak ditemukan.');
        } elseif (is_admin()) {
            $stmt = $pdo->prepare("
                UPDATE pengadaan_barang
                SET nama_barang_diajukan = ?, spesifikasi = ?, jumlah_diajukan = ?, estimasi_harga = ?, alasan_kebutuhan = ?, status_pengajuan = ?, catatan_admin = ?
                WHERE id = ?
            ");
            $stmt->execute([
                trim($_POST['nama_barang_diajukan'] ?? ''),
                trim($_POST['spesifikasi'] ?? ''),
                max(1, (int)($_POST['jumlah_diajukan'] ?? 1)),
                max(0, (float)($_POST['estimasi_harga'] ?? 0)),
                trim($_POST['alasan_kebutuhan'] ?? ''),
                $_POST['status_pengajuan'] ?? 'Pending',
                trim($_POST['catatan_admin'] ?? '') ?: null,
                $id,
            ]);
            set_flash('success', 'Data dan status pengajuan berhasil diperbarui.');
        } elseif ((int)$existing['pengaju_id'] === $_SESSION['user_id'] && $existing['status_pengajuan'] === 'Pending') {
            $stmt = $pdo->prepare("
                UPDATE pengadaan_barang
                SET nama_barang_diajukan = ?, spesifikasi = ?, jumlah_diajukan = ?, estimasi_harga = ?, alasan_kebutuhan = ?
                WHERE id = ?
            ");
            $stmt->execute([
                trim($_POST['nama_barang_diajukan'] ?? ''),
                trim($_POST['spesifikasi'] ?? ''),
                max(1, (int)($_POST['jumlah_diajukan'] ?? 1)),
                max(0, (float)($_POST['estimasi_harga'] ?? 0)),
                trim($_POST['alasan_kebutuhan'] ?? ''),
                $id,
            ]);
            set_flash('success', 'Pengajuan Anda berhasil diubah.');
        } else {
            set_flash('danger', 'Anda tidak berhak mengubah pengajuan ini.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmtOld = $pdo->prepare("SELECT * FROM pengadaan_barang WHERE id = ?");
        $stmtOld->execute([$id]);
        $existing = $stmtOld->fetch();

        if ($existing && (is_admin() || ((int)$existing['pengaju_id'] === $_SESSION['user_id'] && $existing['status_pengajuan'] === 'Pending'))) {
            $pdo->prepare("DELETE FROM pengadaan_barang WHERE id = ?")->execute([$id]);
            set_flash('success', 'Pengajuan pengadaan berhasil dihapus.');
        } else {
            set_flash('danger', 'Pengajuan tidak dapat dihapus karena bukan milik Anda atau sudah diproses.');
        }
    }

    redirect('pengadaan.php');
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM pengadaan_barang WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row && (is_admin() || ((int)$row['pengaju_id'] === $_SESSION['user_id'] && $row['status_pengajuan'] === 'Pending'))) {
        $edit_data = $row;
    }
}

if (is_admin()) {
    $daftar_pengadaan = $pdo->query("
        SELECT p.*, u.nama AS pengaju
        FROM pengadaan_barang p
        JOIN users u ON p.pengaju_id = u.id
        ORDER BY p.id DESC
    ")->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT p.*, u.nama AS pengaju
        FROM pengadaan_barang p
        JOIN users u ON p.pengaju_id = u.id
        WHERE p.pengaju_id = ?
        ORDER BY p.id DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $daftar_pengadaan = $stmt->fetchAll();
}

$page_title = 'Modul Pengadaan Barang';
require_once __DIR__ . '/includes/header.php';
?>

<h3 class="fw-bold mb-1">Modul 3: Pengadaan Barang</h3>
<p class="text-muted small mb-4">Pengajuan pengadaan perangkat baru atau penambahan stok infrastruktur TI kampus.</p>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <?= $edit_data ? 'Ubah Pengajuan #' . (int)$edit_data['id'] : 'Buat Pengajuan Pengadaan Baru' ?>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $edit_data ? 'update' : 'create' ?>">
            <?php if ($edit_data): ?>
                <input type="hidden" name="id" value="<?= (int)$edit_data['id'] ?>">
            <?php endif; ?>

            <div class="col-md-5">
                <label class="form-label small fw-semibold">Nama Barang Diajukan</label>
                <input type="text" name="nama_barang_diajukan" class="form-control" required value="<?= e($edit_data['nama_barang_diajukan'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Jumlah</label>
                <input type="number" name="jumlah_diajukan" min="1" class="form-control" required value="<?= e($edit_data['jumlah_diajukan'] ?? 1) ?>">
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Estimasi Biaya Total (Rp)</label>
                <input type="number" name="estimasi_harga" min="0" step="1000" class="form-control" required value="<?= e($edit_data['estimasi_harga'] ?? 0) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Spesifikasi Teknis</label>
                <input type="text" name="spesifikasi" class="form-control" required value="<?= e($edit_data['spesifikasi'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Alasan Kebutuhan</label>
                <input type="text" name="alasan_kebutuhan" class="form-control" required value="<?= e($edit_data['alasan_kebutuhan'] ?? '') ?>">
            </div>

            <?php if ($edit_data && is_admin()): ?>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-primary">Status Persetujuan (Admin)</label>
                    <select name="status_pengajuan" class="form-select border-primary">
                        <?php foreach (['Pending', 'Disetujui', 'Ditolak'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $edit_data['status_pengajuan'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-9">
                    <label class="form-label small fw-semibold text-primary">Catatan Admin</label>
                    <input type="text" name="catatan_admin" class="form-control border-primary" value="<?= e($edit_data['catatan_admin'] ?? '') ?>">
                </div>
            <?php endif; ?>

            <div class="col-12">
                <button type="submit" class="btn btn-primary"><?= $edit_data ? 'Simpan Perubahan' : 'Kirim Pengajuan' ?></button>
                <?php if ($edit_data): ?>
                    <a href="pengadaan.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Daftar Pengajuan Pengadaan</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Barang & Spesifikasi</th>
                    <th>Qty</th>
                    <th>Estimasi Biaya</th>
                    <th>Alasan & Pengaju</th>
                    <th>Status</th>
                    <th width="145">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$daftar_pengadaan): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-3">Belum ada pengajuan pengadaan.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($daftar_pengadaan as $p): ?>
                    <?php
                    $can_modify = is_admin() || ((int)$p['pengaju_id'] === $_SESSION['user_id'] && $p['status_pengajuan'] === 'Pending');
                    $bg = ['Pending' => 'warning text-dark', 'Disetujui' => 'success', 'Ditolak' => 'danger'][$p['status_pengajuan']];
                    ?>
                    <tr>
                        <td><?= e($p['tanggal_pengajuan']) ?></td>
                        <td>
                            <strong><?= e($p['nama_barang_diajukan']) ?></strong><br>
                            <small class="text-muted"><?= e($p['spesifikasi']) ?></small>
                        </td>
                        <td><?= (int)$p['jumlah_diajukan'] ?></td>
                        <td>Rp <?= number_format((float)$p['estimasi_harga'], 0, ',', '.') ?></td>
                        <td class="small">
                            <?= e($p['alasan_kebutuhan']) ?><br>
                            <span class="text-muted">Pengaju: <?= e($p['pengaju']) ?></span>
                            <?php if (!empty($p['catatan_admin'])): ?>
                                <div class="text-primary mt-1">Catatan Admin: <?= e($p['catatan_admin']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-<?= $bg ?>"><?= e($p['status_pengajuan']) ?></span></td>
                        <td>
                            <?php if ($can_modify): ?>
                                <a href="pengadaan.php?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-warning">Ubah</a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengajuan pengadaan ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">Terkunci</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>