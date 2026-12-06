<?php
session_start();

$isProjectRoot = is_file(__DIR__ . '/db.php');
$projectRoot = $isProjectRoot ? __DIR__ : dirname(__DIR__);
$baseUrl = $isProjectRoot ? './' : '../';
$loginUrl = $baseUrl . 'login.php';
$projectUrl = $isProjectRoot ? '' : 'progres/';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . $loginUrl);
    exit;
}

require $projectRoot . '/db.php';

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'belanja';

$daftarBelanja = [];
$error = '';

// Tahap 2: kolom dilengkapi, termasuk kekurangan dan status Habis/Rendah.
try {
    $pdo = getDatabaseConnection();
    $daftarBelanja = $pdo->query(
        'SELECT b.id_barang, b.nama_barang, k.nama_kategori, b.satuan,
                b.stok, b.stok_minimum, b.lokasi,
                (b.stok_minimum - b.stok) AS kekurangan
         FROM barang b
         INNER JOIN kategori k ON k.id_kategori = b.id_kategori
         WHERE b.stok <= b.stok_minimum
         ORDER BY b.stok ASC, b.nama_barang ASC'
    )->fetchAll();
} catch (PDOException $exception) {
    $error = 'Tidak dapat mengakses database barang. Pastikan MySQL aktif dan tabel barang tersedia.';
    error_log($exception->getMessage());
    $daftarBelanja = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <base href="<?= h($baseUrl) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Belanja | Stok &amp; Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime($projectRoot . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
    <style>
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-weight: 600;
            font-size: 0.85rem;
            white-space: nowrap;
        }
        .status-rendah { color: #b45309; }
        .status-habis { color: #b91c1c; }
        .belanja-summary {
            margin: 0 0 14px;
            font-size: 0.9rem;
            color: #475569;
        }
    </style>
</head>
<body>
    <?php require $projectRoot . '/includes/app-header.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>Daftar Belanja</h1>
            <div class="breadcrumb">Beranda &gt; <span>Daftar Belanja</span></div>
        </div>

        <?php if ($error !== ''): ?>
            <p class="form-message error" role="alert"><?= h($error) ?></p>
        <?php endif; ?>

        <section class="history-panel" aria-labelledby="belanja-title">
            <h2 id="belanja-title">Barang yang Perlu Dibeli</h2>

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
                        <?php foreach ($daftarBelanja as $index => $barang): ?>
                            <?php
                            $stokVal = (int)$barang['stok'];
                            $kurang = max(0, (int)$barang['kekurangan']);
                            if ($stokVal <= 0) {
                                $statusText = '&#10005; Habis';
                                $statusClass = 'status-habis';
                            } else {
                                $statusText = '&#9650; Rendah';
                                $statusClass = 'status-rendah';
                            }
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= h($barang['nama_barang']) ?></td>
                                <td><?= h($barang['nama_kategori']) ?></td>
                                <td><?= h($barang['satuan']) ?></td>
                                <td><?= $stokVal ?></td>
                                <td><?= (int)$barang['stok_minimum'] ?></td>
                                <td><?= $kurang ?></td>
                                <td><?= h($barang['lokasi']) ?></td>
                                <td><span class="status-badge <?= $statusClass ?>"><?= $statusText ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="belanja-summary" style="margin-top:14px;">
                Daftar dibuat otomatis dari barang dengan stok &le; stok minimum.
                Kolom Kekurangan = stok minimum &minus; stok.
            </p>
        </section>
    </main>
    </div>
</body>
</html>
