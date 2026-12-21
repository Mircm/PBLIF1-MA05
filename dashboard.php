
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard  Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>

    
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
                    <div class="stat-value"></div>
                </div>

                <div class="stat-card amber">
                    <div class="stat-label">Barang Stok Rendah</div>
                    <div class="stat-value"></div>
                </div>

                <div class="stat-card emerald">
                    <div class="stat-label">Mutasi Hari Ini</div>
                    <div class="stat-value"></div>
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
