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
            $jumlah = (int)($_POST['jumlah'] ?? 0);
            if ($jumlah <= 0) {
                throw new Exception('Jumlah barang masuk harus lebih dari 0.');
            }

            if (($_POST['barang_id'] ?? '') === 'NEW') {
                $kode     = trim($_POST['kode_baru'] ?? '');
                $nama     = trim($_POST['nama_baru'] ?? '');
                $kategori = $_POST['kategori_baru'] ?? 'Jaringan';
                $satuan   = trim($_POST['satuan_baru'] ?? '') ?: 'Unit';
                if ($kode === '' || $nama === '') {
                    throw new Exception('Kode dan Nama Barang baru wajib diisi.');
                }
                $stmtNew = $pdo->prepare("INSERT INTO barang (kode_barang, nama_barang, kategori, satuan, stok) VALUES (?, ?, ?, ?, ?)");
                $stmtNew->execute([$kode, $nama, $kategori, $satuan, $jumlah]);
                $barang_id = (int)$pdo->lastInsertId();
            } else {
                $barang_id = (int)($_POST['barang_id'] ?? 0);
                $stmtLock = $pdo->prepare("SELECT id FROM barang WHERE id = ? FOR UPDATE");
                $stmtLock->execute([$barang_id]);
                if (!$stmtLock->fetch()) {
                    throw new Exception('Barang tidak ditemukan.');
                }
                $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id = ?")->execute([$jumlah, $barang_id]);
            }

            $stmt = $pdo->prepare("
                INSERT INTO barang_masuk (barang_id, admin_id, jumlah, sumber_barang, tanggal_masuk, keterangan)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $barang_id,
                $_SESSION['user_id'],
                $jumlah,
                trim($_POST['sumber_barang'] ?? ''),
                $_POST['tanggal_masuk'] ?? date('Y-m-d'),
                trim($_POST['keterangan'] ?? ''),
            ]);
            set_flash('success', 'Transaksi barang masuk dicatat dan stok berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $id         = (int)($_POST['id'] ?? 0);
            $new_barang = (int)($_POST['barang_id'] ?? 0);
            $new_jumlah = (int)($_POST['jumlah'] ?? 0);
            if ($new_jumlah <= 0) {
                throw new Exception('Jumlah barang masuk harus lebih dari 0.');
            }

            $stmtOld = $pdo->prepare("SELECT * FROM barang_masuk WHERE id = ? FOR UPDATE");
            $stmtOld->execute([$id]);
            $old = $stmtOld->fetch();
            if (!$old) {
                throw new Exception('Data transaksi tidak ditemukan.');
            }

            $stmtStok = $pdo->prepare("SELECT stok FROM barang WHERE id = ? FOR UPDATE");
            $stmtStok->execute([$old['barang_id']]);
            $stok_lama = (int)$stmtStok->fetchColumn();

            if ((int)$old['barang_id'] === $new_barang) {
                $selisih = $new_jumlah - (int)$old['jumlah'];
                if ($stok_lama + $selisih < 0) {
                    throw new Exception('Gagal ubah: sebagian stok dari transaksi ini sudah dipakai di Barang Keluar.');
                }
                $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id = ?")->execute([$selisih, $new_barang]);
            } else {
                if ($stok_lama < (int)$old['jumlah']) {
                    throw new Exception('Gagal pindah barang: stok barang sebelumnya sudah terpakai keluar.');
                }
                $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?")->execute([(int)$old['jumlah'], $old['barang_id']]);
                $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id = ?")->execute([$new_jumlah, $new_barang]);
            }

            $stmt = $pdo->prepare("
                UPDATE barang_masuk
                SET barang_id = ?, jumlah = ?, sumber_barang = ?, tanggal_masuk = ?, keterangan = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $new_barang,
                $new_jumlah,
                trim($_POST['sumber_barang'] ?? ''),
                $_POST['tanggal_masuk'] ?? date('Y-m-d'),
                trim($_POST['keterangan'] ?? ''),
                $id,
            ]);
            set_flash('success', 'Transaksi barang masuk diperbarui dan stok disesuaikan.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmtOld = $pdo->prepare("SELECT * FROM barang_masuk WHERE id = ? FOR UPDATE");
            $stmtOld->execute([$id]);
            $old = $stmtOld->fetch();
            if (!$old) {
                throw new Exception('Transaksi tidak ditemukan.');
            }

            $stmtStok = $pdo->prepare("SELECT stok FROM barang WHERE id = ? FOR UPDATE");
            $stmtStok->execute([$old['barang_id']]);
            if ((int)$stmtStok->fetchColumn() < (int)$old['jumlah']) {
                throw new Exception('Gagal hapus: sebagian barang dari transaksi ini sudah dikeluarkan.');
            }

            $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?")->execute([(int)$old['jumlah'], $old['barang_id']]);
            $pdo->prepare("DELETE FROM barang_masuk WHERE id = ?")->execute([$id]);
            set_flash('success', 'Transaksi dihapus dan stok dikurangi kembali.');
        }

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', $e->getMessage());
    }

    redirect('barang_masuk.php');
}

$edit_data = null;
if (is_admin() && isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM barang_masuk WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_data = $stmt->fetch();
}

$barang_list = $pdo->query("SELECT * FROM barang ORDER BY nama_barang ASC")->fetchAll();
$riwayat     = $pdo->query("
    SELECT bm.*, b.kode_barang, b.nama_barang, b.satuan, u.nama AS pencatat
    FROM barang_masuk bm
    JOIN barang b ON bm.barang_id = b.id
    JOIN users u ON bm.admin_id = u.id
    ORDER BY bm.tanggal_masuk DESC, bm.id DESC
")->fetchAll();

$kategori_opsi = ['Jaringan', 'Server', 'Komputer Lab', 'Kabel & Konektor', 'Lainnya'];

$page_title = 'Modul Barang Masuk';
require_once __DIR__ . '/includes/header.php';
?>

<h3 class="fw-bold mb-1">Modul 1: Barang Masuk</h3>
<p class="text-muted small mb-4">Pencatatan penerimaan perangkat/komponen infrastruktur TI dan riwayat stok masuk.</p>

<?php if (is_admin()): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <?= $edit_data ? 'Ubah Transaksi Barang Masuk #' . (int)$edit_data['id'] : 'Catat Barang Masuk Baru' ?>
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
                    <select name="barang_id" class="form-select" required onchange="toggleBaru(this.value)">
                        <option value="">-- Pilih Perangkat / Komponen --</option>
                        <?php if (!$edit_data): ?>
                            <option value="NEW">+ Daftarkan Jenis Barang Baru</option>
                        <?php endif; ?>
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
                    <label class="form-label small fw-semibold">Sumber / Vendor</label>
                    <input type="text" name="sumber_barang" class="form-control" required value="<?= e($edit_data['sumber_barang'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Tanggal Masuk</label>
                    <input type="date" name="tanggal_masuk" class="form-control" required value="<?= e($edit_data['tanggal_masuk'] ?? date('Y-m-d')) ?>">
                </div>

                <div id="boxBarangBaru" class="row g-3 mt-0 d-none">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-primary">Kode Barang Baru</label>
                        <input type="text" name="kode_baru" class="form-control border-primary">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-primary">Nama Barang Baru</label>
                        <input type="text" name="nama_baru" class="form-control border-primary">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold text-primary">Kategori</label>
                        <select name="kategori_baru" class="form-select border-primary">
                            <?php foreach ($kategori_opsi as $k): ?>
                                <option value="<?= e($k) ?>"><?= e($k) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold text-primary">Satuan</label>
                        <input type="text" name="satuan_baru" class="form-control border-primary" value="Unit">
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control"
                        <div class="col-12">
                    <button type="submit" class="btn btn-success"><?= $edit_data ? 'Simpan Perubahan' : 'Catat Barang Masuk' ?></button>
                    <?php if ($edit_data): ?>
                        <a href="barang_masuk.php" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <script>
        function toggleBaru(val) {
            document.getElementById('boxBarangBaru').classList.toggle('d-none', val !== 'NEW');
        }
    </script>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Riwayat Transaksi Barang Masuk</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Sumber</th>
                    <th>Keterangan</th>
                    <th>Admin</th>
                    <?php if (is_admin()): ?><th width="145">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!$riwayat): ?>
                    <tr>
                        <td colspan="<?= is_admin() ? 7 : 6 ?>" class="text-center text-muted py-3">Belum ada riwayat barang masuk.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($riwayat as $m): ?>
                    <tr>
                        <td><?= e($m['tanggal_masuk']) ?></td>
                        <td><strong><?= e($m['kode_barang']) ?></strong> — <?= e($m['nama_barang']) ?></td>
                        <td><span class="badge bg-success">+<?= (int)$m['jumlah'] ?> <?= e($m['satuan']) ?></span></td>
                        <td><?= e($m['sumber_barang']) ?></td>
                        <td class="small text-muted"><?= e($m['keterangan'] ?: '-') ?></td>
                        <td class="small"><?= e($m['pencatat']) ?></td>
                        <?php if (is_admin()): ?>
                            <td>
                                <a href="barang_masuk.php?edit=<?= (int)$m['id'] ?>" class="btn btn-sm btn-warning">Ubah</a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus transaksi masuk ini? Stok akan dikurangi kembali.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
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