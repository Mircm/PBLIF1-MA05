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

function statusStok(int $stok, int $minimum): array
{
    if ($stok <= 0) {
        return ['Habis', 'status-habis'];
    }
    if ($stok <= $minimum) {
        return ['Rendah', 'status-rendah'];
    }
    return ['Aman', 'status-aman'];
}

$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'barang';
$headerSearchAction = 'barang.php';
$headerSearchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

$pesan = '';
$tipePesan = 'success';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$formTerbuka = $editId > 0 || (($_GET['action'] ?? '') === 'create');
$form = [
    'id_kategori' => '',
    'nama_barang' => '',
    'satuan' => '',
    'stok' => '0',
    'stok_minimum' => '',
    'lokasi' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $id = (int)($_POST['id_barang'] ?? 0);

    if ($action === 'delete') {
        $formTerbuka = false;
        $cek = mysqli_query($koneksi, "SELECT * FROM mutasi_stok WHERE id_barang = $id");
        if (mysqli_num_rows($cek) > 0) {
            $pesan = 'Barang memiliki riwayat mutasi dan tidak dapat dihapus.';
            $tipePesan = 'error';
        } else {
            mysqli_query($koneksi, "DELETE FROM barang WHERE id_barang = $id");
            $pesan = 'Data barang berhasil dihapus.';
            $tipePesan = 'success';
        }
    } elseif ($action === 'create' || $action === 'update') {
        $formTerbuka = true;
        $editId = $action === 'update' ? $id : 0;
        $form['id_kategori'] = (string)($_POST['id_kategori'] ?? '');
        $form['nama_barang'] = trim((string)($_POST['nama_barang'] ?? ''));
        $form['satuan'] = trim((string)($_POST['satuan'] ?? ''));
        $form['stok_minimum'] = trim((string)($_POST['stok_minimum'] ?? ''));
        $form['lokasi'] = trim((string)($_POST['lokasi'] ?? ''));

        $idKategori = (int)$form['id_kategori'];
        $stokMinimum = (int)$form['stok_minimum'];
        if (
            $form['nama_barang'] === '' || strlen($form['nama_barang']) > 100
            || $idKategori < 1
            || $form['satuan'] === '' || strlen($form['satuan']) > 20
            || $form['stok_minimum'] === '' || $stokMinimum < 0
            || $form['lokasi'] === '' || strlen($form['lokasi']) > 100
        ) {
            $pesan = 'Lengkapi nama, kategori, satuan, stok minimum, dan lokasi dengan benar.';
            $tipePesan = 'error';
        } else {
            $namaDb = mysqli_real_escape_string($koneksi, $form['nama_barang']);
            $satuanDb = mysqli_real_escape_string($koneksi, $form['satuan']);
            $lokasiDb = mysqli_real_escape_string($koneksi, $form['lokasi']);

            $cekKategori = mysqli_query($koneksi, "SELECT * FROM kategori WHERE id_kategori = $idKategori");
            if (mysqli_num_rows($cekKategori) === 0) {
                $pesan = 'Kategori yang dipilih tidak ditemukan.';
                $tipePesan = 'error';
            } elseif ($action === 'create') {
                mysqli_query($koneksi, "INSERT INTO barang (id_kategori, nama_barang, satuan, stok, stok_minimum, lokasi)
                    VALUES ($idKategori, '$namaDb', '$satuanDb', 0, $stokMinimum, '$lokasiDb')");
                $pesan = 'Data barang berhasil ditambahkan.';
                $tipePesan = 'success';
                $editId = 0;
                $formTerbuka = false;
                $form = ['id_kategori' => '', 'nama_barang' => '', 'satuan' => '', 'stok' => '0', 'stok_minimum' => '', 'lokasi' => ''];
            } else {
                if ($id < 1) {
                    $pesan = 'Data barang yang akan diubah tidak valid.';
                    $tipePesan = 'error';
                } else {
                    mysqli_query($koneksi, "UPDATE barang SET
                        id_kategori = $idKategori,
                        nama_barang = '$namaDb',
                        satuan = '$satuanDb',
                        stok_minimum = $stokMinimum,
                        lokasi = '$lokasiDb'
                        WHERE id_barang = $id");
                    $pesan = 'Data barang berhasil diperbarui.';
                    $tipePesan = 'success';
                    $editId = 0;
                    $formTerbuka = false;
                    $form = ['id_kategori' => '', 'nama_barang' => '', 'satuan' => '', 'stok' => '0', 'stok_minimum' => '', 'lokasi' => ''];
                }
            }
        }
    }
}

if ($editId > 0) {
    $queryEdit = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = $editId");
    $dataEdit = mysqli_fetch_assoc($queryEdit);
    if ($dataEdit) {
        $form = [
            'id_kategori' => (string)$dataEdit['id_kategori'],
            'nama_barang' => $dataEdit['nama_barang'],
            'satuan' => $dataEdit['satuan'],
            'stok' => (string)$dataEdit['stok'],
            'stok_minimum' => (string)$dataEdit['stok_minimum'],
            'lokasi' => $dataEdit['lokasi'],
        ];
        $formTerbuka = true;
    } else {
        $editId = 0;
        $formTerbuka = false;
        if ($pesan === '') {
            $pesan = 'Data barang yang dipilih tidak ditemukan.';
            $tipePesan = 'error';
        }
    }
}

$kategoriOptions = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");
$adaKategori = mysqli_num_rows($kategoriOptions) > 0;

$lokasiOptions = mysqli_query($koneksi, "SELECT DISTINCT lokasi FROM barang WHERE lokasi <> '' ORDER BY lokasi");

$filterNama = is_string($_GET['nama'] ?? null) ? trim($_GET['nama']) : '';
$filterKategori = (int)($_GET['kategori'] ?? 0);
$filterLokasi = is_string($_GET['lokasi'] ?? null) ? trim($_GET['lokasi']) : '';
$filterStatus = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';

$where = [];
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
    $lokasiFilterDb = mysqli_real_escape_string($koneksi, $filterLokasi);
    $where[] = "b.lokasi = '$lokasiFilterDb'";
}
if ($filterStatus === 'aman') {
    $where[] = "b.stok > b.stok_minimum";
} elseif ($filterStatus === 'rendah') {
    $where[] = "b.stok > 0 AND b.stok <= b.stok_minimum";
} elseif ($filterStatus === 'habis') {
    $where[] = "b.stok <= 0";
} elseif ($filterStatus === 'perlu') {
    $where[] = "b.stok <= b.stok_minimum";
}
$whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

$queryTotal = mysqli_query($koneksi, "SELECT COUNT(*) AS total
    FROM barang b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    $whereSql");
$totalRows = (int)mysqli_fetch_assoc($queryTotal)['total'];
$perPage = 8;
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;

$queryBarang = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori
    FROM barang b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    $whereSql
    ORDER BY b.nama_barang
    LIMIT $perPage OFFSET $offset");
$dataBarang = [];
while ($data = mysqli_fetch_assoc($queryBarang)) {
    $dataBarang[] = $data;
}

$filterParams = [];
if ($headerSearchQuery !== '') {
    $filterParams['q'] = $headerSearchQuery;
}
if ($filterNama !== '') {
    $filterParams['nama'] = $filterNama;
}
if ($filterKategori > 0) {
    $filterParams['kategori'] = $filterKategori;
}
if ($filterLokasi !== '') {
    $filterParams['lokasi'] = $filterLokasi;
}
if ($filterStatus !== '') {
    $filterParams['status'] = $filterStatus;
}
function barangPageUrl(int $pageNumber, array $params): string
{
    $params['page'] = $pageNumber;
    return 'barang.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang | Stok &amp; Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
    <style>
        [hidden] { display: none !important; }
        .filter-toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 16px; }
        .filter-toolbar input[type="text"], .filter-toolbar select { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff; }
        .filter-toolbar input[type="text"] { flex: 1 1 200px; }
        .filter-toolbar .toolbar-spacer { margin-left: auto; }
        .status-badge { display: inline-flex; align-items: center; gap: 4px; font-weight: 600; font-size: 0.85rem; white-space: nowrap; }
        .status-aman { color: #15803d; }
        .status-rendah { color: #b45309; }
        .status-habis { color: #b91c1c; }
        .table-footer-meta { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-top: 14px; font-size: 0.85rem; color: #475569; }
        .pagination-links { display: flex; gap: 4px; align-items: center; }
        .pagination-links a, .pagination-links span { padding: 5px 10px; border: 1px solid #cbd5e1; border-radius: 4px; text-decoration: none; color: #1e293b; background: #fff; }
        .pagination-links .active { background: #1e293b; color: #fff; border-color: #1e293b; }
        .pagination-links .disabled { opacity: 0.45; pointer-events: none; }
        .form-layout-grid { display: grid; grid-template-columns: 1fr 280px; gap: 24px; align-items: start; }
        @media (max-width: 900px) { .form-layout-grid { grid-template-columns: 1fr; } }
        .form-card, .info-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 24px; }
        .form-card-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-card-grid .full-width { grid-column: span 2; }
        @media (max-width: 600px) { .form-card-grid { grid-template-columns: 1fr; } .form-card-grid .full-width { grid-column: span 1; } }
        .info-card h3 { margin-top: 0; font-size: 1rem; color: #1e293b; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 12px; }
        .info-card ul { margin: 0; padding-left: 18px; font-size: 0.85rem; color: #475569; line-height: 1.5; }
        .info-card li { margin-bottom: 8px; }
        .form-actions-bar { display: flex; gap: 12px; margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 16px; }
        .history-actions { display: flex; gap: 8px; }
    </style>
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>
    <main class="content">
        <div class="page-header">
            <h1>Data Barang</h1>
            <div class="breadcrumb">Beranda &gt; <span>Data Barang</span></div>
        </div>

        <?php if ($pesan !== ''): ?>
            <p class="form-message <?= h($tipePesan); ?>" role="status"><?= h($pesan); ?></p>
        <?php endif; ?>
        <?php if (!$adaKategori): ?>
            <p class="form-message success" role="status">Tambahkan <a href="kategori.php">kategori</a> terlebih dahulu sebelum membuat barang.</p>
        <?php endif; ?>

        <dialog class="mutation-dialog" id="barang-dialog" aria-labelledby="barang-dialog-title">
            <div class="dialog-heading">
                <h2 id="barang-dialog-title"><?= $editId > 0 ? 'Ubah Barang' : 'Tambah Barang'; ?></h2>
                <button class="dialog-close" type="button" data-close-barang-dialog aria-label="Tutup popup">&times;</button>
            </div>
            <form method="post" action="barang.php" id="barang-form">
                <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create'; ?>">
                <input type="hidden" name="id_barang" value="<?= $editId > 0 ? $editId : ''; ?>">

                <div class="form-card-grid">
                    <label class="content-field full-width">Kategori *
                        <select name="id_kategori" required>
                            <option value="">Pilih kategori</option>
                            <?php while ($kat = mysqli_fetch_assoc($kategoriOptions)): ?>
                                <option value="<?= (int)$kat['id_kategori']; ?>" <?= $form['id_kategori'] === (string)$kat['id_kategori'] ? 'selected' : ''; ?>>
                                    <?= h($kat['nama_kategori']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </label>

                    <label class="content-field full-width">Nama Barang *
                        <input type="text" name="nama_barang" maxlength="100" value="<?= h($form['nama_barang']); ?>" placeholder="Contoh: Beras" required>
                        <span class="field-hint">Nama barang wajib diisi</span>
                    </label>

                    <label class="content-field">Satuan *
                        <input type="text" name="satuan" maxlength="20" value="<?= h($form['satuan']); ?>" placeholder="kg / liter / pcs / botol" required>
                    </label>

                    <label class="content-field">Stok Saat Ini *
                        <input type="number" id="barang-stok" value="<?= h($form['stok']); ?>" readonly aria-describedby="stok-hint">
                        <span class="field-hint" id="stok-hint">Stok hanya berubah lewat halaman Mutasi Stok.</span>
                    </label>

                    <label class="content-field">Stok Minimum *
                        <input type="number" name="stok_minimum" min="0" value="<?= h($form['stok_minimum']); ?>" required>
                        <span class="field-hint">Stok minimum harus berupa angka &ge; 0</span>
                    </label>

                    <label class="content-field">Lokasi Penyimpanan *
                        <input type="text" name="lokasi" maxlength="100" value="<?= h($form['lokasi']); ?>" placeholder="Contoh: Dapur - Rak 1" required>
                    </label>
                </div>

                <div class="form-actions-bar">
                    <button class="mutation-save-button" type="submit"><?= $editId > 0 ? 'Simpan Perubahan' : 'Simpan'; ?></button>
                    <button class="secondary-button" type="button" data-close-barang-dialog>Batal</button>
                </div>
            </form>
        </dialog>

        <section class="history-panel" aria-labelledby="history-title">
            <div class="history-heading">
                <h2 id="history-title">Data Barang</h2>
            </div>

            <form class="filter-toolbar" method="get" action="barang.php">
                <input type="text" name="nama" value="<?= h($filterNama); ?>" placeholder="Cari nama barang...">
                <select name="kategori" aria-label="Filter Kategori">
                    <option value="0">Semua Kategori</option>
                    <?php mysqli_data_seek($kategoriOptions, 0); while ($kat = mysqli_fetch_assoc($kategoriOptions)): ?>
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
                <select name="status" aria-label="Filter Status">
                    <option value="">Semua Status</option>
                    <option value="aman" <?= $filterStatus === 'aman' ? 'selected' : ''; ?>>+ Aman</option>
                    <option value="rendah" <?= $filterStatus === 'rendah' ? 'selected' : ''; ?>>&#9650; Rendah</option>
                    <option value="habis" <?= $filterStatus === 'habis' ? 'selected' : ''; ?>>&#10005; Habis</option>
                </select>
                <button class="secondary-button" type="submit">Filter</button>
                <a class="secondary-button" href="barang.php">Hapus Filter</a>
                <button class="mutation-save-button toolbar-spacer" type="button" id="open-barang-dialog">+ Tambah Barang</button>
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
                            <th scope="col">Lokasi</th>
                            <th scope="col">Status</th>
                            <th scope="col">Perlu Dibeli</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dataBarang as $index => $baris): ?>
                            <?php [$status, $kelas] = statusStok((int)$baris['stok'], (int)$baris['stok_minimum']); ?>
                            <tr>
                                <td><?= $offset + $index + 1; ?></td>
                                <td><?= h($baris['nama_barang']); ?></td>
                                <td><?= h($baris['nama_kategori']); ?></td>
                                <td><?= h($baris['satuan']); ?></td>
                                <td><?= (int)$baris['stok']; ?></td>
                                <td><?= (int)$baris['stok_minimum']; ?></td>
                                <td><?= h($baris['lokasi']); ?></td>
                                <td><span class="status-badge <?= h($kelas); ?>"><?= h($status); ?></span></td>
                                <td style="text-align:center;">
                                    <input type="checkbox" <?= $status !== 'Aman' ? 'checked' : ''; ?> disabled aria-label="Perlu dibeli">
                                </td>
                                <td>
                                    <div class="history-actions">
                                        <button class="table-button" type="button"
                                            data-edit-barang
                                            data-id="<?= (int)$baris['id_barang']; ?>"
                                            data-id-kategori="<?= (int)$baris['id_kategori']; ?>"
                                            data-nama-barang="<?= h($baris['nama_barang']); ?>"
                                            data-satuan="<?= h($baris['satuan']); ?>"
                                            data-stok="<?= (int)$baris['stok']; ?>"
                                            data-stok-minimum="<?= (int)$baris['stok_minimum']; ?>"
                                            data-lokasi="<?= h($baris['lokasi']); ?>">Edit</button>
                                        <button class="table-button" type="button"
                                            data-delete-barang
                                            data-id="<?= (int)$baris['id_barang']; ?>"
                                            data-nama-barang="<?= h($baris['nama_barang']); ?>">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($dataBarang) === 0): ?>
                            <tr><td class="empty-history" colspan="10">
                                <?= $totalRows === 0 && ($headerSearchQuery === '' && $filterNama === '' && $filterKategori === 0 && $filterLokasi === '' && $filterStatus === '')
                                    ? 'Belum ada data barang.'
                                    : 'Data tidak ditemukan. Coba ubah pencarian atau filter.'; ?>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-footer-meta">
                <div>
                    <p style="margin:0 0 4px;">Indikator: <strong>+ Aman</strong> (stok &gt; minimum) &nbsp; <strong>&#9650; Rendah</strong> (stok &le; minimum) &nbsp; <strong>&#10005; Habis</strong> (stok = 0)</p>
                    <p style="margin:0;">Menampilkan <?= count($dataBarang); ?> dari <?= $totalRows; ?> barang</p>
                </div>
                <nav class="pagination-links" aria-label="Navigasi halaman">
                    <a class="<?= $page <= 1 ? 'disabled' : ''; ?>" href="<?= h(barangPageUrl(max(1, $page - 1), $filterParams)); ?>">&lt;</a>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a class="<?= $i === $page ? 'active' : ''; ?>" href="<?= h(barangPageUrl($i, $filterParams)); ?>"><?= $i; ?></a>
                    <?php endfor; ?>
                    <a class="<?= $page >= $totalPages ? 'disabled' : ''; ?>" href="<?= h(barangPageUrl(min($totalPages, $page + 1), $filterParams)); ?>">&gt;</a>
                </nav>
            </div>
        </section>

        <dialog class="mutation-dialog delete-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
            <div class="dialog-heading">
                <h2 id="delete-dialog-title">Hapus Data Barang</h2>
                <button class="dialog-close" type="button" data-close-delete aria-label="Tutup popup">&times;</button>
            </div>
            <p id="delete-dialog-message">Yakin ingin menghapus data barang ini?</p>
            <form method="post" action="barang.php" class="dialog-actions">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id_barang" id="delete-barang-id" value="">
                <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                <button class="secondary-button" type="button" data-close-delete>Batal</button>
            </form>
        </dialog>
    </main>
    </div>
    <script>
        const barangDialog = document.getElementById('barang-dialog');
        const barangForm = document.getElementById('barang-form');

        function openBarangDialog(mode, data) {
            const fields = barangForm.elements;
            barangForm.reset();
            fields.namedItem('action').value = mode;
            fields.namedItem('id_barang').value = data ? data.id : '';
            fields.namedItem('id_kategori').value = data ? data.idKategori : '';
            fields.namedItem('nama_barang').value = data ? data.namaBarang : '';
            fields.namedItem('satuan').value = data ? data.satuan : '';
            document.getElementById('barang-stok').value = data ? data.stok : '0';
            fields.namedItem('stok_minimum').value = data ? data.stokMinimum : '';
            fields.namedItem('lokasi').value = data ? data.lokasi : '';
            document.getElementById('barang-dialog-title').textContent =
                mode === 'update' ? 'Ubah Barang' : 'Tambah Barang';
            barangForm.querySelector('[type="submit"]').textContent =
                mode === 'update' ? 'Simpan Perubahan' : 'Simpan';
            barangDialog.showModal();
        }

        document.getElementById('open-barang-dialog').addEventListener('click', function () {
            openBarangDialog('create', null);
        });

        document.querySelectorAll('[data-edit-barang]').forEach(function (button) {
            button.addEventListener('click', function () {
                openBarangDialog('update', {
                    id: button.dataset.id,
                    idKategori: button.dataset.idKategori,
                    namaBarang: button.dataset.namaBarang,
                    satuan: button.dataset.satuan,
                    stok: button.dataset.stok,
                    stokMinimum: button.dataset.stokMinimum,
                    lokasi: button.dataset.lokasi
                });
            });
        });

        document.querySelectorAll('[data-close-barang-dialog]').forEach(function (button) {
            button.addEventListener('click', function () {
                barangDialog.close();
            });
        });

        barangDialog.addEventListener('click', function (event) {
            if (event.target === barangDialog) {
                barangDialog.close();
            }
        });

        const deleteDialog = document.getElementById('delete-dialog');

        if (deleteDialog) {
            document.querySelectorAll('[data-delete-barang]').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.getElementById('delete-barang-id').value = button.dataset.id;
                    document.getElementById('delete-dialog-message').textContent =
                        'Hapus data barang "' + button.dataset.namaBarang + '"?';
                    deleteDialog.showModal();
                });
            });

            document.querySelectorAll('[data-close-delete]').forEach(function (button) {
                button.addEventListener('click', function () {
                    deleteDialog.close();
                });
            });

            deleteDialog.addEventListener('click', function (event) {
                if (event.target === deleteDialog) {
                    deleteDialog.close();
                }
            });
        }

        <?php if ($formTerbuka): ?>
            barangDialog.showModal();
        <?php endif; ?>
    </script>
</body>
</html>
