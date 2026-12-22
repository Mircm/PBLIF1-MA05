<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';
require __DIR__ . '/includes/laporan-data.php';

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'laporan';
$headerSearchAction = 'laporan.php';
$headerSearchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

$filter = filterLaporan($_GET);
$searchQuery = $filter['q'];
$filterKategori = $filter['kategori'];
$tanggalMulai = $filter['mulai'];
$tanggalSelesai = $filter['selesai'];
$error = $filter['error'];

$headerSearchQuery = $searchQuery;
$headerSearchParams = [];
if ($filterKategori > 0) {
    $headerSearchParams['kategori'] = $filterKategori;
}
if ($tanggalMulai !== '') {
    $headerSearchParams['tanggal_mulai'] = $tanggalMulai;
}
if ($tanggalSelesai !== '') {
    $headerSearchParams['tanggal_selesai'] = $tanggalSelesai;
}

$kategoriOptions = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");

$rekap = ambilRekapStok($koneksi, $filter);
$laporan = $rekap['baris'];
$total = $rekap['total'];

$hampirHabis = ambilBarangHampirHabis($koneksi, $filter);
$riwayat = ambilRiwayatLaporan($koneksi, $filter);

$exportQuery = http_build_query([
    'q' => $searchQuery,
    'kategori' => $filterKategori,
    'tanggal_mulai' => $tanggalMulai,
    'tanggal_selesai' => $tanggalSelesai,
], '', '&', PHP_QUERY_RFC3986);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css">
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
            <p class="form-message error" role="alert"><?= h($error); ?></p>
        <?php endif; ?>

        <section class="stats-grid" aria-label="Ringkasan laporan">
            <div class="stat-card blue">
                <div class="stat-label">Barang Tampil</div>
                <div class="stat-value"><?= count($laporan); ?></div>
            </div>
            <div class="stat-card emerald">
                <div class="stat-label">Total Stok Masuk</div>
                <div class="stat-value"><?= (int)$total['masuk']; ?></div>
            </div>
            <div class="stat-card amber">
                <div class="stat-label">Total Stok Keluar</div>
                <div class="stat-value"><?= (int)$total['keluar']; ?></div>
            </div>
        </section>

        <section class="history-panel" aria-labelledby="report-title">
            <div class="history-heading">
                <h2 id="report-title">Rekap Stok Barang</h2>
            </div>

            <form class="filter-toolbar" method="get" action="laporan.php">
                <input type="text" name="q" value="<?= h($searchQuery); ?>"
                    placeholder="Cari nama barang..." aria-label="Cari nama barang">
                <select name="kategori" aria-label="Filter kategori">
                    <option value="0">Semua Kategori</option>
                    <?php while ($kat = mysqli_fetch_assoc($kategoriOptions)): ?>
                        <option value="<?= (int)$kat['id_kategori']; ?>" <?= $filterKategori === (int)$kat['id_kategori'] ? 'selected' : ''; ?>>
                            <?= h($kat['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <span class="date-field<?= $tanggalMulai === '' ? ' is-empty' : ''; ?>" data-date-field>
                    <input type="date" name="tanggal_mulai" class="mutation-date-input"
                        value="<?= h($tanggalMulai); ?>" aria-label="Tanggal mulai" title="Tanggal mulai">
                    <span class="date-field-placeholder" aria-hidden="true">Dari tanggal</span>
                </span>
                <span class="date-field<?= $tanggalSelesai === '' ? ' is-empty' : ''; ?>" data-date-field>
                    <input type="date" name="tanggal_selesai" class="mutation-date-input"
                        value="<?= h($tanggalSelesai); ?>" aria-label="Tanggal selesai" title="Tanggal selesai">
                    <span class="date-field-placeholder" aria-hidden="true">Sampai tanggal</span>
                </span>
                <button class="secondary-button" type="submit">Filter</button>
                <a class="secondary-button" href="laporan.php">Hapus Filter</a>
                <a class="mutation-save-button toolbar-spacer" href="export_pdf.php?<?= h($exportQuery); ?>">Cetak Laporan (PDF)</a>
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
                                <td><?= $index + 1; ?></td>
                                <td><?= h($baris['nama_barang']); ?></td>
                                <td><?= h($baris['nama_kategori']); ?></td>
                                <td><?= h($baris['satuan']); ?></td>
                                <td><?= (int)$baris['stok_awal']; ?></td>
                                <td><?= (int)$baris['total_masuk']; ?></td>
                                <td><?= (int)$baris['total_keluar']; ?></td>
                                <td><?= (int)$baris['stok']; ?></td>
                                <td><span class="status-badge <?= h($baris['kelas_status']); ?>"><?= h($baris['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($laporan) === 0): ?>
                            <tr><td class="empty-history" colspan="9">
                                <?= $searchQuery !== '' || $filterKategori > 0 || $tanggalMulai !== '' || $tanggalSelesai !== ''
                                    ? 'Tidak ada data laporan yang sesuai dengan filter.'
                                    : 'Belum ada data barang.' ?>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="report-total">
                            <td colspan="4">Total</td>
                            <td><?= (int)$total['stok_awal']; ?></td>
                            <td><?= (int)$total['masuk']; ?></td>
                            <td><?= (int)$total['keluar']; ?></td>
                            <td><?= (int)$total['stok_akhir']; ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <section class="history-panel" aria-labelledby="hampir-habis-title">
            <div class="history-heading">
                <h2 id="hampir-habis-title">Barang Hampir Habis</h2>
            </div>
            <p class="belanja-summary">
                Barang dengan stok saat ini sama dengan atau di bawah stok minimum.
                <strong><?= (int)$hampirHabis['jumlah']; ?></strong> barang perlu dibeli.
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
                                <td><?= $index + 1; ?></td>
                                <td><?= h($baris['nama_barang']); ?></td>
                                <td><?= h($baris['nama_kategori']); ?></td>
                                <td><?= h($baris['satuan']); ?></td>
                                <td><?= (int)$baris['stok']; ?></td>
                                <td><?= (int)$baris['stok_minimum']; ?></td>
                                <td><?= (int)$baris['kekurangan']; ?></td>
                                <td><span class="status-badge <?= h($baris['kelas_status']); ?>"><?= h($baris['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($hampirHabis['baris']) === 0): ?>
                            <tr><td class="empty-history" colspan="8">Tidak ada barang yang hampir habis.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="report-total">
                            <td colspan="5">Jumlah barang: <?= (int)$hampirHabis['jumlah']; ?></td>
                            <td colspan="2">Kekurangan</td>
                            <td><?= (int)$hampirHabis['total_kekurangan']; ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <section class="history-panel" aria-labelledby="riwayat-laporan-title">
            <div class="history-heading">
                <h2 id="riwayat-laporan-title">Riwayat Perubahan Stok</h2>
            </div>
            <p class="belanja-summary">
                Mutasi Masuk/Keluar sesuai periode dan filter di atas. Total:
                <strong><?= (int)$riwayat['total']['jumlah']; ?></strong> mutasi,
                masuk <strong><?= (int)$riwayat['total']['masuk']; ?></strong>,
                keluar <strong><?= (int)$riwayat['total']['keluar']; ?></strong>.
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
                                <td><?= $index + 1; ?></td>
                                <td><?= h(date('d-m-Y', strtotime($baris['tanggal']))); ?></td>
                                <td><?= h($baris['nama_barang']); ?></td>
                                <td><?= h($baris['nama_kategori']); ?></td>
                                <td><?= h($baris['jenis']); ?></td>
                                <td><?= (int)$baris['jumlah']; ?></td>
                                <td><?= h($baris['keterangan']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($riwayat['baris']) === 0): ?>
                            <tr><td class="empty-history" colspan="7">Tidak ada riwayat mutasi yang sesuai filter.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="report-total">
                            <td colspan="5">Total mutasi: <?= (int)$riwayat['total']['jumlah']; ?></td>
                            <td colspan="2">
                                Masuk <?= (int)$riwayat['total']['masuk']; ?> /
                                Keluar <?= (int)$riwayat['total']['keluar']; ?>
                            </td>
                        </tr>
                    </tfoot>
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
