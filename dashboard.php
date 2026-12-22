<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'dashboard';
$headerSearchAction = 'barang.php';
$headerSearchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

include 'koneksi.php';
$ringkasan = [
    'jumlah_barang' => 0,
    'barang_stok_rendah' => 0,
    'mutasi_hari_ini' => 0,
];

$queryBarang = mysqli_query($koneksi, "SELECT COUNT(*) AS jumlah_barang,
    COALESCE(SUM(CASE WHEN stok <= stok_minimum THEN 1 ELSE 0 END), 0) AS barang_stok_rendah
    FROM barang");
$dataBarang = mysqli_fetch_assoc($queryBarang);
$ringkasan['jumlah_barang'] = (int)$dataBarang['jumlah_barang'];
$ringkasan['barang_stok_rendah'] = (int)$dataBarang['barang_stok_rendah'];

$hariIni = date('Y-m-d');
$queryMutasi = mysqli_query($koneksi, "SELECT COUNT(*) AS mutasi_hari_ini
    FROM mutasi_stok WHERE tanggal = '$hariIni'");
$dataMutasi = mysqli_fetch_assoc($queryMutasi);
$ringkasan['mutasi_hari_ini'] = (int)$dataMutasi['mutasi_hari_ini'];


?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Stok &amp; Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>
    <!-- Content -->
    <?php require __DIR__ . '/includes/app-header.php'; ?>
        <main class="content">
            <div class="page-header">
                <h1>Dashboard</h1>
                <div class="breadcrumb">Beranda &gt; <span>Dashboard</span></div>
            </div>

            <!-- 3 Stat Cards -->
            <section class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-label">Jumlah Barang</div>
                    <div class="stat-value"><?= (int)$ringkasan['jumlah_barang'] ?></div>
                </div>

                <div class="stat-card amber">
                    <div class="stat-label">Barang Stok Rendah</div>
                    <div class="stat-value"><?= (int)$ringkasan['barang_stok_rendah'] ?></div>
                </div>

                <div class="stat-card emerald">
                    <div class="stat-label">Mutasi Hari Ini</div>
                    <div class="stat-value"><?= (int)$ringkasan['mutasi_hari_ini'] ?></div>
                </div>
            </section>

            <?php if ((int)$ringkasan['jumlah_barang'] === 0): ?>
                <p class="form-message">Belum ada data barang. Tambahkan kategori dan barang terlebih dahulu.</p>
            <?php endif; ?>

            <!-- Action Buttons -->
            <section class="action-bar">
                <a href="barang.php?action=create" class="btn btn-primary">+ Tambah Barang</a>
                <a href="mutasi.php" class="btn btn-primary">+ Catat Mutasi</a>
                <a href="belanja.php" class="btn btn-outline">Daftar Belanja</a>
                <a href="laporan.php" class="btn btn-outline">Laporan</a>
            </section>
        </main>
    </div>
</body>
</html>
