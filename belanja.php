<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'belanja';
$headerSearchAction = 'belanja.php';
$headerSearchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

$filterNama = is_string($_GET['nama'] ?? null) ? trim($_GET['nama']) : '';
$filterKategori = (int)($_GET['kategori'] ?? 0);
$filterLokasi = is_string($_GET['lokasi'] ?? null) ? trim($_GET['lokasi']) : '';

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

$where = ["b.stok <= b.stok_minimum"];
if ($headerSearchQuery !== '') {
    $qDb = mysqli_real_escape_string($koneksi, $headerSearchQuery);
    $where[] = "(b.nama_barang LIKE '%$qDb%' OR k.nama_kategori LIKE '%$qDb%' OR b.lokasi LIKE '%$qDb%')";
}
if ($filterNama !== '') {
    $namaDb = mysqli_real_escape_string($koneksi, $filterNama);
    $where[] = "b.nama_barang LIKE '%$namaDb%'";
}
if ($filterKategori > 0) {
    $where[] = "b.id_kategori = $filterKategori";
}
if ($filterLokasi !== '') {
    $lokasiDb = mysqli_real_escape_string($koneksi, $filterLokasi);
    $where[] = "b.lokasi = '$lokasiDb'";
}

$queryBelanja = mysqli_query($koneksi, "SELECT b.id_barang, b.nama_barang, k.nama_kategori, b.satuan,
        b.stok, b.stok_minimum, b.lokasi, (b.stok_minimum - b.stok) AS kekurangan
    FROM barang b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE " . implode(' AND ', $where) . "
    ORDER BY kekurangan DESC, b.nama_barang");
$daftarBelanja = [];
$jumlahHabis = 0;
while ($data = mysqli_fetch_assoc($queryBelanja)) {
    if ((int)$data['stok'] <= 0) {
        $jumlahHabis++;
    }
    $daftarBelanja[] = $data;
}
$jumlahPerlu = count($daftarBelanja);

$kategoriOptions = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");
$lokasiOptions = mysqli_query($koneksi, "SELECT DISTINCT lokasi FROM barang WHERE lokasi <> '' ORDER BY lokasi");

$exportParams = [];
if ($headerSearchQuery !== '') {
    $exportParams['q'] = $headerSearchQuery;
}
if ($filterNama !== '') {
    $exportParams['nama'] = $filterNama;
}
if ($filterKategori > 0) {
    $exportParams['kategori'] = $filterKategori;
}
if ($filterLokasi !== '') {
    $exportParams['lokasi'] = $filterLokasi;
}
$exportUrl = 'export_pdf_belanja.php' . (count($exportParams) > 0 ? '?' . http_build_query($exportParams) : '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Belanja | Stok &amp; Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
    <style>
        .filter-toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 16px; }
        .filter-toolbar input[type="text"], .filter-toolbar select { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff; }
        .filter-toolbar input[type="text"] { flex: 1 1 200px; }
        .status-badge { display: inline-flex; align-items: center; gap: 4px; font-weight: 600; font-size: 0.85rem; white-space: nowrap; }
        .status-aman { color: #15803d; }
        .status-rendah { color: #b45309; }
        .status-habis { color: #b91c1c; }
        .belanja-summary { margin: 0 0 14px; color: #475569; font-size: 0.92rem; }
    </style>
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>
    <main class="content">
        <div class="page-header">
            <h1>Daftar Belanja</h1>
            <div class="breadcrumb">Beranda &gt; <span>Daftar Belanja</span></div>
        </div>

        <section class="history-panel" aria-labelledby="belanja-title">
            <div class="history-heading">
                <h2 id="belanja-title">Barang yang Perlu Dibeli</h2>
                <a class="mutation-save-button" href="<?= h($exportUrl); ?>">Cetak Daftar Belanja (PDF)</a>
            </div>
            <p class="belanja-summary">
                Total <strong><?= $jumlahPerlu; ?></strong> barang perlu dibeli,
                <strong><?= $jumlahHabis; ?></strong> di antaranya sudah habis.
            </p>

            <form class="filter-toolbar" method="get" action="belanja.php">
                <input type="text" name="nama" value="<?= h($filterNama); ?>" placeholder="Cari nama barang...">
                <select name="kategori" aria-label="Filter Kategori">
                    <option value="0">Semua Kategori</option>
                    <?php while ($kat = mysqli_fetch_assoc($kategoriOptions)): ?>
                        <option value="<?= (int)$kat['id_kategori']; ?>" <?= $filterKategori === (int)$kat['id_kategori'] ? 'selected' : ''; ?>>
                            <?= h($kat['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <select name="lokasi" aria-label="Filter Lokasi">
                    <option value="">Semua Lokasi</option>
                    <?php while ($lok = mysqli_fetch_assoc($lokasiOptions)): ?>
                        <option value="<?= h($lok['lokasi']); ?>" <?= $filterLokasi === $lok['lokasi'] ? 'selected' : ''; ?>>
                            <?= h($lok['lokasi']); ?>
                        </option>
                    <?php endwhile; ?>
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
                            $habis = (int)$barang['stok'] <= 0;
                            $status = $habis ? 'Habis, segera beli' : 'Perlu dibeli';
                            $kelas = $habis ? 'status-habis' : 'status-rendah';
                            ?>
                            <tr>
                                <td><?= $index + 1; ?></td>
                                <td><?= h($barang['nama_barang']); ?></td>
                                <td><?= h($barang['nama_kategori']); ?></td>
                                <td><?= h($barang['satuan']); ?></td>
                                <td><?= (int)$barang['stok']; ?></td>
                                <td><?= (int)$barang['stok_minimum']; ?></td>
                                <td><?= (int)$barang['kekurangan']; ?></td>
                                <td><?= h($barang['lokasi']); ?></td>
                                <td><span class="status-badge <?= $kelas; ?>"><?= $status; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($jumlahPerlu === 0): ?>
                            <tr>
                                <td class="empty-history" colspan="9">
                                    <?= ($headerSearchQuery !== '' || $filterNama !== '' || $filterKategori > 0 || $filterLokasi !== '')
                                        ? 'Data tidak ditemukan. Tidak ada barang yang sesuai pencarian atau filter.'
                                        : 'Tidak ada barang yang perlu dibeli saat ini.' ?>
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
