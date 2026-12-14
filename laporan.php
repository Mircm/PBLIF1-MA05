<?php
session_start();

// Halaman hanya bisa diakses setelah login.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/db.php';
require __DIR__ . '/includes/laporan-data.php';

$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'laporan';

// Pencarian header dan filter laporan.
$filter = filterLaporan($_GET);
$searchQuery = $filter['q'];
$filterKategori = $filter['kategori'];
$tanggalMulai = $filter['mulai'];
$tanggalSelesai = $filter['selesai'];
$filterError = $filter['error'];

$headerSearchAction = 'laporan.php';
$headerSearchQuery = $searchQuery;
// Kirim ulang filter yang aktif saat memakai pencarian header.
$headerSearchParams = [
    'kategori' => $filterKategori > 0 ? $filterKategori : '',
    'tanggal_mulai' => $tanggalMulai,
    'tanggal_selesai' => $tanggalSelesai,
];
// Tautan export membawa filter yang sedang aktif.
$exportQuery = http_build_query([
    'q' => $searchQuery,
    'kategori' => $filterKategori,
    'tanggal_mulai' => $tanggalMulai,
    'tanggal_selesai' => $tanggalSelesai,
], '', '&', PHP_QUERY_RFC3986);

$kategoriOptions = [];
$laporan = [];
$total = [
    'stok_awal' => 0,
    'masuk' => 0,
    'keluar' => 0,
    'stok_akhir' => 0,
];
$hampirHabis = ['baris' => [], 'jumlah' => 0, 'kekurangan' => 0];
$riwayat = ['baris' => [], 'total' => ['jumlah' => 0, 'masuk' => 0, 'keluar' => 0]];
$error = '';

try {
    $pdo = getDatabaseConnection();

    $kategoriOptions = $pdo->query(
        'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
    )->fetchAll();

    $ringkasan = ambilLaporan($pdo, $filter);
    $laporan = $ringkasan['baris'];
    $total = $ringkasan['total'];
    $hampirHabis = ambilBarangHampirHabis($pdo, $filter);
    $riwayat = ambilRiwayatLaporan($pdo, $filter);
} catch (PDOException $exception) {
    $error = 'Tidak dapat memuat laporan. Pastikan MySQL Laragon aktif dan database pblif1-ma05 tersedia.';
    error_log($exception->getMessage());
    $laporan = [];
    $hampirHabis = ['baris' => [], 'jumlah' => 0, 'kekurangan' => 0];
    $riwayat = ['baris' => [], 'total' => ['jumlah' => 0, 'masuk' => 0, 'keluar' => 0]];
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
                <a class="mutation-save-button toolbar-spacer" href="laporan-export.php?<?= h($exportQuery) ?>">Cetak Laporan (Excel)</a>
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
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= h($baris['nama_barang']) ?></td>
                                <td><?= h($baris['nama_kategori']) ?></td>
                                <td><?= h($baris['satuan']) ?></td>
                                <td><?= (int)$baris['stok_awal'] ?></td>
                                <td><?= (int)$baris['total_masuk'] ?></td>
                                <td><?= (int)$baris['total_keluar'] ?></td>
                                <td><?= (int)$baris['stok'] ?></td>
                                <td><span class="status-badge <?= h($baris['kelas_status']) ?>"><?= h($baris['status']) ?></span></td>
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

        <section class="history-panel" aria-labelledby="hampir-habis-title">
            <div class="history-heading">
                <h2 id="hampir-habis-title">Barang Hampir Habis</h2>
            </div>
            <p class="belanja-summary">
                Barang dengan stok saat ini sama dengan atau di bawah stok minimum.
                <?= $hampirHabis['jumlah'] ?> barang perlu dibeli.
            </p>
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
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hampirHabis['baris'] as $index => $baris): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= h($baris['nama_barang']) ?></td>
                                <td><?= h($baris['nama_kategori']) ?></td>
                                <td><?= h($baris['satuan']) ?></td>
                                <td><?= (int)$baris['stok'] ?></td>
                                <td><?= (int)$baris['stok_minimum'] ?></td>
                                <td><?= (int)$baris['kekurangan'] ?></td>
                                <td><span class="status-badge <?= h($baris['kelas_status']) ?>"><?= h($baris['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($error === '' && $hampirHabis['jumlah'] === 0): ?>
                            <tr><td class="empty-history" colspan="8">
                                <?= $searchQuery !== '' || $filterKategori > 0
                                    ? 'Tidak ada barang hampir habis yang sesuai dengan pencarian atau filter.'
                                    : 'Semua stok barang masih di atas batas minimum.' ?>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if ($error === '' && $hampirHabis['jumlah'] > 0): ?>
                        <tfoot>
                            <tr class="report-total">
                                <td colspan="5">Jumlah barang: <?= (int)$hampirHabis['jumlah'] ?></td>
                                <td colspan="2">Kekurangan</td>
                                <td><?= (int)$hampirHabis['kekurangan'] ?></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </section>

        <section class="history-panel" aria-labelledby="riwayat-laporan-title">
            <div class="history-heading">
                <h2 id="riwayat-laporan-title">Riwayat Perubahan Stok</h2>
            </div>
            <p class="belanja-summary">
                Mutasi Masuk/Keluar sesuai periode dan filter di atas. Total:
                <?= (int)$riwayat['total']['jumlah'] ?> mutasi,
                masuk <?= (int)$riwayat['total']['masuk'] ?>,
                keluar <?= (int)$riwayat['total']['keluar'] ?>.
            </p>
            <div class="table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Nama Barang</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Jenis</th>
                            <th scope="col">Jumlah</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat['baris'] as $index => $baris): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= h(date('d-m-Y', strtotime($baris['tanggal']))) ?></td>
                                <td><?= h($baris['nama_barang']) ?></td>
                                <td><?= h($baris['nama_kategori']) ?></td>
                                <td><?= h($baris['jenis']) ?></td>
                                <td><?= (int)$baris['jumlah'] ?></td>
                                <td><?= h($baris['keterangan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($error === '' && $riwayat['total']['jumlah'] === 0): ?>
                            <tr><td class="empty-history" colspan="7">
                                <?= $searchQuery !== '' || $filterKategori > 0 || $tanggalMulai !== '' || $tanggalSelesai !== ''
                                    ? 'Tidak ada mutasi yang sesuai dengan pencarian atau filter.'
                                    : 'Belum ada riwayat perubahan stok.' ?>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if ($error === '' && $riwayat['total']['jumlah'] > 0): ?>
                        <tfoot>
                            <tr class="report-total">
                                <td colspan="5">Total mutasi: <?= (int)$riwayat['total']['jumlah'] ?></td>
                                <td colspan="2">
                                    Masuk <?= (int)$riwayat['total']['masuk'] ?> /
                                    Keluar <?= (int)$riwayat['total']['keluar'] ?>
                                </td>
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
