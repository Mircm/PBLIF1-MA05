<?php
session_start();

// Deteksi lokasi file agar include tetap benar saat dijalankan dari root atau subfolder.
$isProjectRoot = is_file(__DIR__ . '/db.php');
$projectRoot = $isProjectRoot ? __DIR__ : dirname(__DIR__);
$baseUrl = $isProjectRoot ? './' : '../';
$loginUrl = $baseUrl . 'login.php';
$projectUrl = $isProjectRoot ? '' : 'progres/';

// Halaman hanya bisa dibuka setelah login.
if (empty($_SESSION['user_id'])) {
    header('Location: ' . $loginUrl);
    exit;
}

require $projectRoot . '/db.php';

// Helper untuk mengamankan teks sebelum ditampilkan ke HTML.
function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Nama pengguna dan menu aktif untuk header/sidebar.
$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'belanja';

// Ambil kata kunci pencarian header (q) dan filter dari URL.
$headerSearch = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filterNama = is_string($_GET['nama'] ?? null) ? trim($_GET['nama']) : '';
$filterKategori = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT) ?: 0;
$filterLokasi = is_string($_GET['lokasi'] ?? null) ? trim($_GET['lokasi']) : '';

// Kirim ulang filter yang aktif saat pengguna memakai pencarian header.
$headerSearchAction = $projectUrl . basename(__FILE__);
$headerSearchQuery = $headerSearch;
$headerSearchParams = [];
if ($filterNama !== '') {
    $headerSearchParams['nama'] = $filterNama;
}
if ($filterKategori > 0) {
    $headerSearchParams['kategori'] = $filterKategori;
}
if ($filterLokasi !== '') {
    $headerSearchParams['lokasi'] = $filterLokasi;
}

$kategoriOptions = [];
$lokasiOptions = [];
$daftarBelanja = [];
$error = '';

// Syarat utama: hanya barang dengan stok <= stok minimum.
$whereClauses = ['b.stok <= b.stok_minimum'];
$params = [];

// Pencarian header berlaku untuk nama barang, kategori, dan lokasi.
if ($headerSearch !== '') {
    $whereClauses[] = '(b.nama_barang LIKE :q_nama OR k.nama_kategori LIKE :q_kat OR b.lokasi LIKE :q_lok)';
    $pattern = '%' . $headerSearch . '%';
    $params['q_nama'] = $pattern;
    $params['q_kat'] = $pattern;
    $params['q_lok'] = $pattern;
}

// Filter nama barang (pencocokan sebagian).
if ($filterNama !== '') {
    $whereClauses[] = 'b.nama_barang LIKE :filter_nama';
    $params['filter_nama'] = '%' . $filterNama . '%';
}

// Filter kategori berdasarkan id_kategori.
if ($filterKategori > 0) {
    $whereClauses[] = 'b.id_kategori = :filter_kategori';
    $params['filter_kategori'] = $filterKategori;
}

// Filter lokasi harus sama persis dengan pilihan dropdown.
if ($filterLokasi !== '') {
    $whereClauses[] = 'b.lokasi = :filter_lokasi';
    $params['filter_lokasi'] = $filterLokasi;
}

// Penanda apakah pengguna sedang memakai filter atau pencarian.
$adaFilter = count($whereClauses) > 1;

try {
    $pdo = getDatabaseConnection();

    // Opsi dropdown kategori.
    $kategoriOptions = $pdo->query(
        'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
    )->fetchAll();

    // Opsi dropdown lokasi yang benar-benar dipakai barang.
    $lokasiOptions = $pdo->query(
        "SELECT DISTINCT lokasi FROM barang WHERE lokasi <> '' ORDER BY lokasi"
    )->fetchAll(PDO::FETCH_COLUMN);

    // Query utama: ambil barang yang perlu dibeli beserta kekurangannya.
    $sql = 'SELECT b.id_barang, b.nama_barang, k.nama_kategori, b.satuan,
                   b.stok, b.stok_minimum, b.lokasi,
                   (b.stok_minimum - b.stok) AS kekurangan
            FROM barang b
            INNER JOIN kategori k ON k.id_kategori = b.id_kategori
            WHERE ' . implode(' AND ', $whereClauses) . '
            ORDER BY b.stok ASC, b.nama_barang ASC';

    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $daftarBelanja = $statement->fetchAll();
} catch (PDOException $exception) {
    $error = 'Tidak dapat mengakses database barang. Pastikan MySQL aktif dan tabel barang tersedia.';
    error_log($exception->getMessage());
    $daftarBelanja = [];
}

// Ringkasan untuk ditampilkan di atas tabel.
$totalItem = count($daftarBelanja);
$totalHabis = 0;
foreach ($daftarBelanja as $row) {
    if ((int)$row['stok'] <= 0) {
        $totalHabis++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <base href="<?= h($baseUrl) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Belanja | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime($projectRoot . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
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
            <p class="belanja-summary">
                Total <strong><?= $totalItem ?></strong> barang perlu dibeli,
                <strong><?= $totalHabis ?></strong> di antaranya sudah habis.
            </p>

            <form class="filter-toolbar" method="get">
                <?php if ($headerSearch !== ''): ?>
                    <input type="hidden" name="q" value="<?= h($headerSearch) ?>">
                <?php endif; ?>

                <input type="text" name="nama" value="<?= h($filterNama) ?>" placeholder="Cari nama barang...">

                <select name="kategori" aria-label="Filter Kategori">
                    <option value="0">Semua Kategori</option>
                    <?php foreach ($kategoriOptions as $kat): ?>
                        <option value="<?= (int)$kat['id_kategori'] ?>" <?= $filterKategori === (int)$kat['id_kategori'] ? 'selected' : '' ?>>
                            <?= h($kat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="lokasi" aria-label="Filter Lokasi">
                    <option value="">Semua Lokasi</option>
                    <?php foreach ($lokasiOptions as $lok): ?>
                        <option value="<?= h($lok) ?>" <?= $filterLokasi === $lok ? 'selected' : '' ?>>
                            <?= h($lok) ?>
                        </option>
                    <?php endforeach; ?>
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
                        <?php foreach ($daftarBelanja as $index => $barang): ?>
                            <?php
                            // Status Habis jika stok 0, selain itu Rendah.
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
                        <?php if ($error === '' && $totalItem === 0): ?>
                            <?php // Tidak ada data: bedakan pesan filter kosong dan stok aman. ?>
                            <tr>
                                <td class="empty-history" colspan="9">
                                    <?= ($adaFilter || $headerSearch !== '')
                                        ? 'Data tidak ditemukan.'
                                        : 'Semua stok aman, belum ada barang yang perlu dibeli.' ?>
                                </td>
                            </tr>
                        <?php endif; ?>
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
