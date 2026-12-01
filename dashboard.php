
<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$namaPengguna = $_SESSION['current_user'];
$searchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$activePage = 'dashboard';
$headerSearchAction = 'barang.php';
$headerSearchQuery = $searchQuery;

$ringkasan = [
    'jumlah_barang'     => 0,
    'barang_stok_rendah'=> 0,
    'mutasi_hari_ini'   => 0,
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard  Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime(__DIR__ . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>

    <?php require __DIR__ . '/includes/app-header.php'; ?>

        <!-- Content -->
        <main class="content">
            <div class="page-header">
                <h1>Dashboard</h1>
                <div class="breadcrumb">Beranda & <span>Dashboard</span></div>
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

            <!-- Action Buttons -->
            <section class="action-bar">
                <a href="barang.php" class="btn btn-primary">+ Tambah Barang</a>
                <a href="mutasi.php" class="btn btn-primary">+ Catat Mutasi</a>
                <a href="belanja.php" class="btn btn-outline">Daftar Belanja</a>
                <a href="laporan.php" class="btn btn-outline">Laporan</a>
            </section>
        </main>
    </div>
</body>
</html>
