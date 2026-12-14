<?php
session_start();

// Halaman hanya bisa diakses setelah login.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/db.php';

$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'laporan';

// Pencarian header dan filter laporan.
$searchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filterKategori = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT);
$filterKategori = $filterKategori !== false && $filterKategori !== null && $filterKategori > 0 ? $filterKategori : 0;
$tanggalMulai = is_string($_GET['tanggal_mulai'] ?? null) ? $_GET['tanggal_mulai'] : '';
$tanggalSelesai = is_string($_GET['tanggal_selesai'] ?? null) ? $_GET['tanggal_selesai'] : '';

$headerSearchAction = 'laporan.php';
$headerSearchQuery = $searchQuery;
// Kirim ulang filter yang aktif saat memakai pencarian header.
$headerSearchParams = [
    'kategori' => $filterKategori > 0 ? $filterKategori : '',
    'tanggal_mulai' => $tanggalMulai,
    'tanggal_selesai' => $tanggalSelesai,
];

$isValidDate = static function (string $date): bool {
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsedDate !== false && $parsedDate->format('Y-m-d') === $date;
};

$filterError = '';
foreach (['tanggalMulai', 'tanggalSelesai'] as $dateFilter) {
    if ($$dateFilter !== '' && !$isValidDate($$dateFilter)) {
        $filterError = 'Format tanggal filter tidak valid.';
        $$dateFilter = '';
    }
}
if ($tanggalMulai !== '' && $tanggalSelesai !== '' && $tanggalMulai > $tanggalSelesai) {
    $filterError = 'Tanggal mulai tidak boleh melewati tanggal selesai.';
    $tanggalMulai = '';
    $tanggalSelesai = '';
}

$kategoriOptions = [];
$laporan = [];
$total = [
    'stok_awal' => 0,
    'masuk' => 0,
    'keluar' => 0,
    'stok_akhir' => 0,
];
$error = '';

try {
    $pdo = getDatabaseConnection();

    $kategoriOptions = $pdo->query(
        'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
    )->fetchAll();

    // Mutasi dibatasi periode lewat kondisi join agar barang tanpa mutasi tetap tampil.
    $joinConditions = ['m.id_barang = b.id_barang'];
    $params = [];
    if ($tanggalMulai !== '') {
        $joinConditions[] = 'm.tanggal >= :tanggal_mulai';
        $params['tanggal_mulai'] = $tanggalMulai;
    }
    if ($tanggalSelesai !== '') {
        $joinConditions[] = 'm.tanggal <= :tanggal_selesai';
        $params['tanggal_selesai'] = $tanggalSelesai;
    }

    $whereClauses = [];
    if ($searchQuery !== '') {
        $whereClauses[] = 'b.nama_barang LIKE :search_barang';
        $params['search_barang'] = '%' . $searchQuery . '%';
    }
    if ($filterKategori > 0) {
        $whereClauses[] = 'b.id_kategori = :id_kategori';
        $params['id_kategori'] = $filterKategori;
    }
    $whereSql = $whereClauses === [] ? '' : ' WHERE ' . implode(' AND ', $whereClauses);

    // Stok akhir memakai stok terkini; stok awal dihitung mundur dari mutasi periode ini.
    $reportSql = 'SELECT b.id_barang, b.nama_barang, b.satuan, b.stok, b.stok_minimum, k.nama_kategori,
                         COALESCE(SUM(CASE WHEN m.jenis = \'Masuk\' THEN m.jumlah END), 0) AS total_masuk,
                         COALESCE(SUM(CASE WHEN m.jenis = \'Keluar\' THEN m.jumlah END), 0) AS total_keluar
                  FROM barang b
                  INNER JOIN kategori k ON k.id_kategori = b.id_kategori
                  LEFT JOIN mutasi_stok m ON ' . implode(' AND ', $joinConditions)
        . $whereSql
        . ' GROUP BY b.id_barang, b.nama_barang, b.satuan, b.stok, b.stok_minimum, k.nama_kategori'
        . ' ORDER BY k.nama_kategori, b.nama_barang';

    $statement = $pdo->prepare($reportSql);
    $statement->execute($params);
    $laporan = $statement->fetchAll();

    // Hitung stok awal dan total keseluruhan untuk baris ringkasan.
    foreach ($laporan as $index => $baris) {
        $masuk = (int)$baris['total_masuk'];
        $keluar = (int)$baris['total_keluar'];
        $stokAkhir = (int)$baris['stok'];
        $laporan[$index]['stok_awal'] = $stokAkhir - $masuk + $keluar;

        $total['stok_awal'] += $laporan[$index]['stok_awal'];
        $total['masuk'] += $masuk;
        $total['keluar'] += $keluar;
        $total['stok_akhir'] += $stokAkhir;
    }
} catch (PDOException $exception) {
    $error = 'Tidak dapat memuat laporan. Pastikan MySQL Laragon aktif dan database pblif1-ma05 tersedia.';
    error_log($exception->getMessage());
    $laporan = [];
}

// Helper untuk mengamankan teks sebelum ditampilkan ke HTML.
function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime(__DIR__ . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
    <style>
        .status-aman {
            color: #15803d;
        }

        .report-total td {
            font-weight: bold;
            background: #f8fafb;
        }
    </style>
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>Laporan</h1>
            <div class="breadcrumb">Beranda &gt; <span>Laporan</span></div>
        </div>

        <?php if ($error !== ''): ?>
            <p class="form-message error" role="alert"><?= h($error) ?></p>
        <?php endif; ?>
        <?php if ($filterError !== ''): ?>
            <p class="form-message error" role="alert"><?= h($filterError) ?></p>
        <?php endif; ?>

        <section class="stats-grid" aria-label="Ringkasan laporan">
            <div class="stat-card blue">
                <div class="stat-label">Barang Tampil</div>
                <div class="stat-value"><?= count($laporan) ?></div>
            </div>
            <div class="stat-card emerald">
                <div class="stat-label">Total Stok Masuk</div>
                <div class="stat-value"><?= (int)$total['masuk'] ?></div>
            </div>
            <div class="stat-card amber">
                <div class="stat-label">Total Stok Keluar</div>
                <div class="stat-value"><?= (int)$total['keluar'] ?></div>
            </div>
        </section>

        <section class="history-panel" aria-labelledby="report-title">
            <div class="history-heading">
                <h2 id="report-title">Rekap Stok Barang</h2>
            </div>

            <form class="filter-toolbar" method="get" action="laporan.php">
                <input type="text" name="q" value="<?= h($searchQuery) ?>"
                    placeholder="Cari nama barang..." aria-label="Cari nama barang">
                <select name="kategori" aria-label="Filter kategori">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategoriOptions as $kategori): ?>
                        <option value="<?= (int)$kategori['id_kategori'] ?>"
                            <?= (int)$kategori['id_kategori'] === $filterKategori ? 'selected' : '' ?>>
                            <?= h($kategori['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="date-field<?= $tanggalMulai === '' ? ' is-empty' : '' ?>" data-date-field>
                    <input type="date" name="tanggal_mulai" class="mutation-date-input"
                        value="<?= h($tanggalMulai) ?>" aria-label="Tanggal mulai" title="Tanggal mulai">
                    <span class="date-field-placeholder" aria-hidden="true">Dari tanggal</span>
                </span>
                <span class="date-field<?= $tanggalSelesai === '' ? ' is-empty' : '' ?>" data-date-field>
                    <input type="date" name="tanggal_selesai" class="mutation-date-input"
                        value="<?= h($tanggalSelesai) ?>" aria-label="Tanggal selesai" title="Tanggal selesai">
                    <span class="date-field-placeholder" aria-hidden="true">Sampai tanggal</span>
                </span>
                <button class="secondary-button" type="submit">Filter</button>
                <a class="secondary-button" href="laporan.php">Hapus Filter</a>
            </form>

            <div class="table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Nama Barang</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Satuan</th>
                            <th scope="col">Stok Awal</th>
                            <th scope="col">Masuk</th>
                            <th scope="col">Keluar</th>
                            <th scope="col">Stok Akhir</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($laporan as $index => $baris): ?>
                            <?php
                            $stokAkhir = (int)$baris['stok'];
                            $stokMinimum = (int)$baris['stok_minimum'];
                            if ($stokAkhir <= 0) {
                                $statusText = 'Habis';
                                $statusClass = 'status-habis';
                            } elseif ($stokAkhir <= $stokMinimum) {
                                $statusText = 'Rendah';
                                $statusClass = 'status-rendah';
                            } else {
                                $statusText = 'Aman';
                                $statusClass = 'status-aman';
                            }
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= h($baris['nama_barang']) ?></td>
                                <td><?= h($baris['nama_kategori']) ?></td>
                                <td><?= h($baris['satuan']) ?></td>
                                <td><?= (int)$baris['stok_awal'] ?></td>
                                <td><?= (int)$baris['total_masuk'] ?></td>
                                <td><?= (int)$baris['total_keluar'] ?></td>
                                <td><?= $stokAkhir ?></td>
                                <td><span class="status-badge <?= $statusClass ?>"><?= $statusText ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($error === '' && count($laporan) === 0): ?>
                            <tr><td class="empty-history" colspan="9">
                                <?= $searchQuery !== '' || $filterKategori > 0 || $tanggalMulai !== '' || $tanggalSelesai !== ''
                                    ? 'Tidak ada data laporan yang sesuai dengan pencarian atau filter.'
                                    : 'Belum ada data barang untuk dilaporkan.' ?>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if ($error === '' && count($laporan) > 0): ?>
                        <tfoot>
                            <tr class="report-total">
                                <td colspan="4">Total</td>
                                <td><?= (int)$total['stok_awal'] ?></td>
                                <td><?= (int)$total['masuk'] ?></td>
                                <td><?= (int)$total['keluar'] ?></td>
                                <td><?= (int)$total['stok_akhir'] ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </section>
    </main>
    </div>
    <script>
        // Filter tanggal: tampilkan overlay hanya saat kolom kosong dan tidak sedang difokuskan.
        document.querySelectorAll('[data-date-field]').forEach(function (field) {
            const input = field.querySelector('input');
            function syncDateField() {
                field.classList.toggle('is-empty', input.value === '');
            }
            input.addEventListener('input', syncDateField);
            input.addEventListener('change', syncDateField);
            input.addEventListener('focus', function () {
                field.classList.add('is-focused');
            });
            input.addEventListener('blur', function () {
                field.classList.remove('is-focused');
                syncDateField();
            });
            syncDateField();
        });
    </script>
</body>
</html>
