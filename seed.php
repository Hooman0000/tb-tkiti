<?php
$db_host = getenv('DB_HOST') ?: 'db';
$db_port = getenv('DB_PORT') ?: '3306';
$db_name = getenv('DB_NAME') ?: 'db_inventaris_tkiti';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';

$pdo = null;
for ($i = 1; $i <= 15; $i++) {
    try {
        $pdo = new PDO(
            "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4",
            $db_user,
            $db_pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        break;
    } catch (PDOException $e) {
        echo "Menunggu MySQL siap (percobaan {$i}/15)...\n";
        sleep(2);
    }
}

if (!$pdo) {
    fwrite(STDERR, "Gagal terhubung ke MySQL setelah 15 percobaan.\n");
    exit(1);
}

$seed_users = [
    ['Administrator Lab TKITI', 'admin', 'admin123', 'admin'],
    ['Mahasiswa / Staf Lab', 'user', 'user123', 'user'],
];

$cekUser = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$insUser = $pdo->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)");

foreach ($seed_users as [$nama, $username, $plain, $role]) {
    $cekUser->execute([$username]);
    if (!$cekUser->fetch()) {
        $hash = password_hash($plain, PASSWORD_DEFAULT);
        $insUser->execute([$nama, $username, $hash, $role]);
        echo "Akun {$username} (role: {$role}) berhasil dibuat.\n";
    } else {
        echo "Akun {$username} sudah tersedia.\n";
    }
}

if ((int)$pdo->query("SELECT COUNT(*) FROM barang")->fetchColumn() === 0) {
    $pdo->exec("
        INSERT INTO barang (kode_barang, nama_barang, kategori, satuan, stok) VALUES
        ('TI-RTR-01', 'MikroTik RB4011iGS+RM', 'Jaringan', 'Unit', 4),
        ('TI-SWC-01', 'Cisco Catalyst 2960-X 24 Port', 'Jaringan', 'Unit', 3),
        ('TI-SRV-01', 'RAM Server DDR4 ECC 16GB', 'Server', 'Keping', 8),
        ('TI-KBL-01', 'Kabel UTP Cat6 Belden 305m', 'Kabel & Konektor', 'Box', 5)
    ");
    echo "Data awal inventaris berhasil dimasukkan.\n";
}

echo "Inisialisasi selesai.\n";
