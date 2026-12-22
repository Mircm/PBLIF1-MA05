<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'belanja';
$headerSearchAction = 'belanja.php';
$headerSearchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <base href="">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Belanja | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>
    
    <?php require __DIR__ . '/includes/app-header.php'; ?>
    <main class="content">
        <div class="page-header">
            <h1>Daftar Belanja</h1>
            <div class="breadcrumb">Beranda &gt; <span>Daftar Belanja</span></div>
        </div>

                    <p class="form-message error" role="alert"></p>
        
        <section class="history-panel" aria-labelledby="belanja-title">
            <h2 id="belanja-title">Barang yang Perlu Dibeli</h2>
            <p class="belanja-summary">
                Total <strong></strong> barang perlu dibeli,
                <strong></strong> di antaranya sudah habis.
            </p>

            <form class="filter-toolbar" method="get">
                                    <input type="hidden" name="q" value="">
                
                <input type="text" name="nama" value="" placeholder="Cari nama barang...">

                <select name="kategori" aria-label="Filter Kategori">
                    <option value="0">Semua Kategori</option>
                                            <option value="" >
                                                    </option>
                                    </select>

                <select name="lokasi" aria-label="Filter Lokasi">
                    <option value="">Semua Lokasi</option>
                                            <option value="" >
                                                    </option>
                                    </select>

                <button class="secondary-button" type="submit">Filter</button>
                <a class="secondary-button" href="belanja.php">Hapus Filter</a>
            </form>

            <div class="table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Nama Barang</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Satuan</th>
                            <th scope="col">Stok</th>
                            <th scope="col">Stok Min</th>
                            <th scope="col">Kekurangan</th>
                            <th scope="col">Lokasi</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                                                                                <tr>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td><span class="status-badge "></span></td>
                            </tr>
                                                                                                        <tr>
                                <td class="empty-history" colspan="9">
                                                                    </td>
                            </tr>
                                            </tbody>
                </table>
            </div>

            <p class="belanja-summary" style="margin-top:14px;">
                Daftar dibuat otomatis dari barang dengan stok &le; stok minimum.
                Kolom Kekurangan = stok minimum - stok.
            </p>
        </section>
    </main>
    </div>
</body>
</html>
