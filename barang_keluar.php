<?php
require_once __DIR__ . '/config/app.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_admin();
    $action = $_POST['action'] ?? '';

    try {
        $pdo->beginTransaction();

        if ($action === 'create') {
            $barang_id = (int)($_POST['barang_id'] ?? 0);
            $jumlah    = (int)($_POST['jumlah'] ?? 0);
            if ($jumlah <= 0) {
                throw new Exception('Jumlah barang keluar harus lebih dari 0.');
            }

            $stmtStok = $pdo->prepare("SELECT stok, nama_barang FROM barang WHERE id = ? FOR UPDATE");
            $stmtStok->execute([$barang_id]);
            $brg = $stmtStok->fetch();
            if (!$brg) {
                throw new Exception('Barang tidak ditemukan.');
            }
            if ((int)$brg['stok'] < $jumlah) {
                throw new Exception("Stok {$brg['nama_barang']} tidak mencukupi (tersedia: {$brg['stok']}).");
            }

            $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?")->execute([$jumlah, $barang_id]);
            $stmt = $pdo->prepare("
                INSERT INTO barang_keluar (barang_id, admin_id, jumlah, tujuan_lab, penerima, tanggal_keluar, keterangan)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $barang_id,
                $_SESSION['user_id'],
                $jumlah,
                trim($_POST['tujuan_lab'] ?? ''),
                trim($_POST['penerima'] ?? ''),
                $_POST['tanggal_keluar'] ?? date('Y-m-d'),
                trim($_POST['keterangan'] ?? ''),
            ]);
            set_flash('success', 'Barang keluar berhasil dicatat dan stok dikurangi.');
        } elseif ($action === 'update') {
            $id         = (int)($_POST['id'] ?? 0);
            $new_barang = (int)($_POST['barang_id'] ?? 0);
            $new_jumlah = (int)($_POST['jumlah'] ?? 0);
            if ($new_jumlah <= 0) {
                throw new Exception('Jumlah barang keluar harus lebih dari 0.');
            }

            $stmtOld = $pdo->prepare("SELECT * FROM barang_keluar WHERE id = ? FOR UPDATE");
            $stmtOld->execute([$id]);
            $old = $stmtOld->fetch();
            if (!$old) {
                throw new Exception('Transaksi tidak ditemukan.');
            }

            // Kembalikan stok lama terlebih dahulu di dalam transaksi
            $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id = ?")->execute([(int)$old['jumlah'], $old['barang_id']]);

            // Validasi kecukupan stok untuk barang/jumlah baru
            $stmtStok = $pdo->prepare("SELECT stok FROM barang WHERE id = ? FOR UPDATE");
            $stmtStok->execute([$new_barang]);
            $tersedia = $stmtStok->fetchColumn();
            if ($tersedia === false) {
                throw new Exception('Barang tujuan tidak ditemukan.');
            }
            if ((int)$tersedia < $new_jumlah) {
                throw new Exception("Stok tidak mencukupi untuk perubahan ini (maksimal tersedia: {$tersedia}).");
            }

            $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?")->execute([$new_jumlah, $new_barang]);
            $stmt = $pdo->prepare("
                UPDATE barang_keluar
                SET barang_id = ?, jumlah = ?, tujuan_lab = ?, penerima = ?, tanggal_keluar = ?, keterangan = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $new_barang,
                $new_jumlah,
                trim($_POST['tujuan_lab'] ?? ''),
                trim($_POST['penerima'] ?? ''),
                $_POST['tanggal_keluar'] ?? date('Y-m-d'),
                trim($_POST['keterangan'] ?? ''),
                $id,
            ]);
            set_flash('success', 'Transaksi barang keluar diperbarui dan stok disesuaikan.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmtOld = $pdo->prepare("SELECT * FROM barang_keluar WHERE id = ? FOR UPDATE");
            $stmtOld->execute([$id]);
            $old = $stmtOld->fetch();
            if (!$old) {
                throw new Exception('Transaksi tidak ditemukan.');
            }

            $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id = ?")->execute([(int)$old['jumlah'], $old['barang_id']]);
            $pdo->prepare("DELETE FROM barang_keluar WHERE id = ?")->execute([$id]);
            set_flash('success', 'Transaksi barang keluar dihapus dan stok dikembalikan.');
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', $e->getMessage());
    }

    redirect('barang_keluar.php');
}

$edit_data = null;
if (is_admin() && isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM barang_keluar WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_data = $stmt->fetch();
}

$barang_list = $pdo->query("SELECT * FROM barang ORDER BY nama_barang ASC")->fetchAll();
$riwayat     = $pdo->query("
    SELECT bk.*, b.kode_barang, b.nama_barang, b.satuan, u.nama AS pencatat
    FROM barang_keluar bk
    JOIN barang b ON bk.barang_id = b.id
    JOIN users u ON bk.admin_id = u.id
    ORDER BY bk.tanggal_keluar DESC, bk.id DESC
")->fetchAll();

$page_title = 'Modul Barang Keluar';
require_once __DIR__ . '/includes/header.php';
?>

<h3 class="fw-bold mb-1">Modul 2: Barang Keluar</h3>
<p class="text-muted small mb-4">Pencatatan distribusi atau pemakaian perangkat TI ke laboratorium dan ruangan kampus.</p>

<?php if (is_admin()): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <?= $edit_data ? 'Ubah Transaksi Barang Keluar #' . (int)$edit_data['id'] : 'Catat Barang Keluar Baru' ?>
        </div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $edit_data ? 'update' : 'create' ?>">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id" value="<?= (int)$edit_data['id'] ?>">
                <?php endif; ?>

                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Barang</label>
                    <select name="barang_id" class="form-select" required>
                        <option value="">-- Pilih Perangkat / Komponen --</option>
                        <?php foreach ($barang_list as $b): ?>
                            <option value="<?= (int)$b['id'] ?>" <?= ($edit_data['barang_id'] ?? '') == $b['id'] ? 'selected' : '' ?>>
                                <?= e($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (Stok: ' . $b['stok'] . ' ' . $b['satuan'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Jumlah</label>
                    <input type="number" name="jumlah" min="1" class="form-control" required value="<?= e($edit_data['jumlah'] ?? 1) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Tujuan Ruangan / Lab</label>
                    <input type="text" name="tujuan_lab" class="form-control" required value="<?= e($edit_data['tujuan_lab'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Tanggal Keluar</label>
                    <input type="date" name="tanggal_keluar" class="form-control" required value="<?= e($edit_data['tanggal_keluar'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Nama Penerima</label>
                    <input type="text" name="penerima" class="form-control" required value="<?= e($edit_data['penerima'] ?? '') ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" value="<?= e($edit_data['keterangan'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-danger"><?= $edit_data ? 'Simpan Perubahan' : 'Catat Barang Keluar' ?></button>
                    <?php if ($edit_data): ?>
                        <a href="barang_keluar.php" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Riwayat Transaksi Barang Keluar</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Tujuan & Penerima</th>
                    <th>Keterangan</th>
                    <th>Admin</th>
                    <?php if (is_admin()): ?><th width="145">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!$riwayat): ?>
                    <tr>
                        <td colspan="<?= is_admin() ? 7 : 6 ?>" class="text-center text-muted py-3">Belum ada riwayat barang keluar.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($riwayat as $k): ?>
                    <tr>
                        <td><?= e($k['tanggal_keluar']) ?></td>
                        <td><strong><?= e($k['kode_barang']) ?></strong> — <?= e($k['nama_barang']) ?></td>
                        <td><span class="badge bg-danger">-<?= (int)$k['jumlah'] ?> <?= e($k['satuan']) ?></span></td>
                        <td>
                            <?= e($k['tujuan_lab']) ?><br>
                            <small class="text-muted">Penerima: <?= e($k['penerima']) ?></small>
                        </td>
                        <td class="small text-muted"><?= e($k['keterangan'] ?: '-') ?></td>
                        <td class="small"><?= e($k['pencatat']) ?></td>
                        <?php if (is_admin()): ?>
                            <td>
                                <a href="barang_keluar.php?edit=<?= (int)$k['id'] ?>" class="btn btn-sm btn-warning">Ubah</a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus transaksi keluar ini? Stok akan dikembalikan.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>