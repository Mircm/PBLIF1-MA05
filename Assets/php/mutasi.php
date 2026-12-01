<?php
$namaPengguna = "demo123!";

$riwayatMutasi = [
    ['tanggal' => '19-10-2026', 'barang' => 'Beras', 'jenis' => 'Masuk', 'jumlah' => 10, 'keterangan' => 'Beli di pasar'],
    ['tanggal' => '19-10-2026', 'barang' => 'Sabun Mandi', 'jenis' => 'Keluar', 'jumlah' => 2, 'keterangan' => 'Dipakai'],
    ['tanggal' => '18-10-2026', 'barang' => 'Air Minum Galon', 'jenis' => 'Keluar', 'jumlah' => 1, 'keterangan' => 'Habis dipakai'],
    ['tanggal' => '17-10-2026', 'barang' => 'Minyak Goreng', 'jenis' => 'Keluar', 'jumlah' => 1, 'keterangan' => 'Memasak'],
    ['tanggal' => '16-10-2026', 'barang' => 'Telur', 'jenis' => 'Masuk', 'jumlah' => 30, 'keterangan' => 'Beli'],
    ['tanggal' => '15-10-2026', 'barang' => 'Shampo', 'jenis' => 'Keluar', 'jumlah' => 1, 'keterangan' => 'Dipakai'],
    ['tanggal' => '14-10-2026', 'barang' => 'Gula Pasir', 'jenis' => 'Masuk', 'jumlah' => 5, 'keterangan' => 'Belanja bulanan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mutasi Stok | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="icon" type="image/svg+xml" href="../icons/stok-belanja.svg">
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">
                <img src="../icons/stok-belanja.svg" alt="Logo Stok & Belanja">
            </div>
            <div class="brand-title">Stok & Belanja<br>Rumah Tangga</div>
        </div>

        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><img src="../icons/dashboard.svg" alt=""><span>Dashboard</span></a></li>
            <li class="nav-item"><a href="kategori.php" class="nav-link"><img src="../icons/kategori.svg" alt=""><span>Kategori</span></a></li>
            <li class="nav-item"><a href="barang.php" class="nav-link"><img src="../icons/barang.svg" alt=""><span>Barang</span></a></li>
            <li class="nav-item"><a href="mutasi.php" class="nav-link active"><img src="../icons/mutasi-stok.svg" alt=""><span>Mutasi Stok</span></a></li>
            <li class="nav-item"><a href="belanja.php" class="nav-link"><img src="../icons/daftar-belanja.svg" alt=""><span>Daftar Belanja</span></a></li>
            <li class="nav-item"><a href="laporan.php" class="nav-link"><img src="../icons/laporan.svg" alt=""><span>Laporan</span></a></li>
        </ul>

        <div class="nav-logout">
            <a href="login.php" class="nav-link"><img src="../icons/logout.svg" alt=""><span>Logout</span></a>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <form class="search-box" method="GET" action="mutasi.php">
                <input type="text" name="q" placeholder="Cari barang, kategori, atau lokasi...">
            </form>
            <div class="user-profile">
                <span><?= htmlspecialchars($namaPengguna) ?> &#9662;</span>
            </div>
        </header>

        <main class="content">
            <div class="page-header">
                <h1>Mutasi Stok</h1>
                <div class="breadcrumb">Beranda & <span>Mutasi Stok</span></div>
            </div>

            <section class="history-panel" aria-labelledby="history-title">
                <h2 id="history-title">Riwayat Mutasi</h2>
                <div class="table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col">NO</th>
                                <th scope="col">TANGGAL</th>
                                <th scope="col">BARANG</th>
                                <th scope="col">JENIS</th>
                                <th scope="col">JUMLAH</th>
                                <th scope="col">KETERANGAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayatMutasi as $index => $mutasi): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars($mutasi['tanggal']) ?></td>
                                    <td><?= htmlspecialchars($mutasi['barang']) ?></td>
                                    <td><?= htmlspecialchars($mutasi['jenis']) ?></td>
                                    <td><?= (int)$mutasi['jumlah'] ?></td>
                                    <td><?= htmlspecialchars($mutasi['keterangan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>