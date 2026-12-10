<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/db.php';

$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;
$pesan = $_SESSION['flash_message'] ?? '';
$tipePesan = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$form = [
    'nama_barang' => '',
    'id_kategori' => '',
    'satuan' => '',
    'stok' => '0',
    'stok_minimum' => '0',
    'lokasi' => '',
];
$kategoriOptions = [];
$lokasiOptions = [];
$dataBarang = [];

// Parameter Pencarian & Filter (Header & Filter Bar)
$headerSearch = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filterNama = is_string($_GET['nama'] ?? null) ? trim($_GET['nama']) : '';
$filterKategori = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT) ?: 0;
$filterLokasi = is_string($_GET['lokasi'] ?? null) ? trim($_GET['lokasi']) : '';
$filterStatus = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';

// Pagination
$perPage = 8;
$page = max(1, (int)(filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1));
$totalRows = 0;
$totalPages = 1;

$activePage = 'barang';
$headerSearchAction = 'barang.php';
$headerSearchQuery = $headerSearch;

// Mode Tampilan: apakah sedang membuka form tambah/ubah atau tabel data
$actionParam = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editMode = $editId !== null && $editId !== false && $editId > 0;
$isFormView = ($actionParam === 'create' || $editMode);

$formAction = $editMode ? 'update' : 'create';
$formId = $editMode ? $editId : null;
$error = '';

$whereClauses = [];
$filterParams = [];

if ($headerSearch !== '') {
    $whereClauses[] = '(b.nama_barang LIKE :q_nama OR k.nama_kategori LIKE :q_kat OR b.lokasi LIKE :q_lok)';
    $pattern = '%' . $headerSearch . '%';
    $filterParams['q_nama'] = $pattern;
    $filterParams['q_kat'] = $pattern;
    $filterParams['q_lok'] = $pattern;
}

if ($filterNama !== '') {
    $whereClauses[] = 'b.nama_barang LIKE :filter_nama';
    $filterParams['filter_nama'] = '%' . $filterNama . '%';
}

if ($filterKategori > 0) {
    $whereClauses[] = 'b.id_kategori = :filter_kategori';
    $filterParams['filter_kategori'] = $filterKategori;
}

if ($filterLokasi !== '') {
    $whereClauses[] = 'b.lokasi = :filter_lokasi';
    $filterParams['filter_lokasi'] = $filterLokasi;
}

if ($filterStatus === 'aman') {
    $whereClauses[] = 'b.stok > b.stok_minimum';
} elseif ($filterStatus === 'rendah') {
    $whereClauses[] = 'b.stok > 0 AND b.stok <= b.stok_minimum';
} elseif ($filterStatus === 'habis') {
    $whereClauses[] = 'b.stok <= 0';
}

$filterSql = count($whereClauses) > 0 ? ' WHERE ' . implode(' AND ', $whereClauses) : '';

try {
    $pdo = getDatabaseConnection();
    $kategoriOptions = $pdo->query(
        'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
    )->fetchAll();

    $lokasiOptions = $pdo->query(
        "SELECT DISTINCT lokasi FROM barang WHERE lokasi <> '' ORDER BY lokasi"
    )->fetchAll(PDO::FETCH_COLUMN);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
        if (!hash_equals($csrfToken, $token)) {
            http_response_code(400);
            throw new RuntimeException('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $id = filter_input(INPUT_POST, 'id_barang', FILTER_VALIDATE_INT);

        if ($action === 'delete') {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('Data barang yang akan dihapus tidak valid.');
            }

            $statement = $pdo->prepare('SELECT COUNT(*) FROM mutasi_stok WHERE id_barang = :id_barang');
            $statement->execute(['id_barang' => $id]);
            if ((int)$statement->fetchColumn() > 0) {
                throw new RuntimeException('Barang memiliki riwayat mutasi dan tidak dapat dihapus.');
            }

            $statement = $pdo->prepare('DELETE FROM barang WHERE id_barang = :id_barang');
            $statement->execute(['id_barang' => $id]);
            if ($statement->rowCount() === 0) {
                throw new RuntimeException('Data barang tidak ditemukan atau sudah dihapus.');
            }

            $_SESSION['flash_message'] = 'Data barang berhasil dihapus.';
            $_SESSION['flash_type'] = 'success';
            header('Location: barang.php');
            exit;
        }

        if ($action !== 'create' && $action !== 'update') {
            throw new RuntimeException('Aksi barang tidak dikenal.');
        }

        $formAction = $action;
        $formId = ($action === 'update' && $id !== false && $id !== null && $id > 0) ? $id : null;
        $isFormView = true;

        if ($formId !== null) {
            $statement = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = :id_barang');
            $statement->execute(['id_barang' => $formId]);
            $stokTampil = $statement->fetchColumn();
            $form['stok'] = $stokTampil !== false ? (string)$stokTampil : '0';
        }

        $form['nama_barang'] = is_string($_POST['nama_barang'] ?? null) ? trim($_POST['nama_barang']) : '';
        $form['id_kategori'] = is_string($_POST['id_kategori'] ?? null) ? $_POST['id_kategori'] : '';
        $form['satuan'] = is_string($_POST['satuan'] ?? null) ? trim($_POST['satuan']) : '';
        $form['stok_minimum'] = is_string($_POST['stok_minimum'] ?? null) ? trim($_POST['stok_minimum']) : '';
        $form['lokasi'] = is_string($_POST['lokasi'] ?? null) ? trim($_POST['lokasi']) : '';

        $idKategori = filter_var($form['id_kategori'], FILTER_VALIDATE_INT);
        $stokMinimum = filter_var($form['stok_minimum'], FILTER_VALIDATE_INT);

        if (
            $form['nama_barang'] === ''
            || preg_match('/^.{1,100}$/us', $form['nama_barang']) !== 1
            || $idKategori === false || $idKategori === null || $idKategori < 1
            || $form['satuan'] === ''
            || preg_match('/^.{1,20}$/us', $form['satuan']) !== 1
            || $form['lokasi'] === ''
            || preg_match('/^.{1,100}$/us', $form['lokasi']) !== 1
            || $stokMinimum === false || $stokMinimum === null || $stokMinimum < 0
        ) {
            throw new RuntimeException('Lengkapi nama, kategori, satuan, stok minimum, dan lokasi dengan benar.');
        }

        $statement = $pdo->prepare('SELECT id_kategori FROM kategori WHERE id_kategori = :id_kategori');
        $statement->execute(['id_kategori' => $idKategori]);
        if (!$statement->fetchColumn()) {
            throw new RuntimeException('Kategori yang dipilih tidak ditemukan.');
        }

        if ($action === 'create') {
            $statement = $pdo->prepare(
                'INSERT INTO barang (id_kategori, nama_barang, satuan, stok, stok_minimum, lokasi)
                 VALUES (:id_kategori, :nama_barang, :satuan, 0, :stok_minimum, :lokasi)'
            );
            $statement->execute([
                'id_kategori' => $idKategori,
                'nama_barang' => $form['nama_barang'],
                'satuan' => $form['satuan'],
                'stok_minimum' => $stokMinimum,
                'lokasi' => $form['lokasi'],
            ]);
            $_SESSION['flash_message'] = 'Data barang berhasil ditambahkan.';
        } else {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('Data barang yang akan diubah tidak valid.');
            }

            $statement = $pdo->prepare(
                'UPDATE barang
                 SET id_kategori = :id_kategori, nama_barang = :nama_barang,
                     satuan = :satuan, stok_minimum = :stok_minimum,
                     lokasi = :lokasi
                 WHERE id_barang = :id_barang'
            );
            $statement->execute([
                'id_kategori' => $idKategori,
                'nama_barang' => $form['nama_barang'],
                'satuan' => $form['satuan'],
                'stok_minimum' => $stokMinimum,
                'lokasi' => $form['lokasi'],
                'id_barang' => $id,
            ]);
            $_SESSION['flash_message'] = 'Data barang berhasil diperbarui.';
        }

        $_SESSION['flash_type'] = 'success';
        header('Location: barang.php');
        exit;
    }

    if ($editMode) {
        $statement = $pdo->prepare(
            'SELECT id_barang, id_kategori, nama_barang, satuan, stok, stok_minimum, lokasi
             FROM barang WHERE id_barang = :id_barang'
        );
        $statement->execute(['id_barang' => $editId]);
        $dataEdit = $statement->fetch();
        if (!$dataEdit) {
            $editMode = false;
            $isFormView = false;
            $pesan = 'Data barang yang dipilih tidak ditemukan.';
            $tipePesan = 'error';
        } else {
            $form = [
                'nama_barang' => $dataEdit['nama_barang'],
                'id_kategori' => (string)$dataEdit['id_kategori'],
                'satuan' => $dataEdit['satuan'],
                'stok' => (string)$dataEdit['stok'],
                'stok_minimum' => (string)$dataEdit['stok_minimum'],
                'lokasi' => $dataEdit['lokasi'],
            ];
        }
    }

    if (!$isFormView) {
        $countSql = 'SELECT COUNT(*) FROM barang b INNER JOIN kategori k ON k.id_kategori = b.id_kategori' . $filterSql;
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($filterParams);
        $totalRows = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($totalRows / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $dataSql = 'SELECT b.id_barang, b.id_kategori, b.nama_barang, k.nama_kategori,
                           b.satuan, b.stok, b.stok_minimum, b.lokasi
                    FROM barang b
                    INNER JOIN kategori k ON k.id_kategori = b.id_kategori'
            . $filterSql
            . ' ORDER BY b.id_barang DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

        $statement = $pdo->prepare($dataSql);
        $statement->execute($filterParams);
        $dataBarang = $statement->fetchAll();
    }
} catch (PDOException $exception) {
    $error = 'Tidak dapat mengakses database barang. Pastikan MySQL aktif dan tabel barang tersedia.';
    error_log($exception->getMessage());
    $dataBarang = [];
} catch (RuntimeException $exception) {
    $pesan = $exception->getMessage();
    $tipePesan = 'error';
    $postAction = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $isFormView = $isFormView || ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($postAction, ['create', 'update'], true));
}

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function buildBarangPageUrl(int $targetPage, array $query): string
{
    $query['page'] = $targetPage;
    return 'barang.php?' . http_build_query(array_filter($query, static fn($v) => $v !== '' && $v !== 0));
}

$baseQuery = [
    'q' => $headerSearch,
    'nama' => $filterNama,
    'kategori' => $filterKategori,
    'lokasi' => $filterLokasi,
    'status' => $filterStatus,
];
$startItem = $totalRows > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endItem = min($totalRows, $page * $perPage);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isFormView ? ($editMode ? 'Ubah Barang' : 'Tambah Barang') : 'Data Barang' ?> | Stok &amp; Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime(__DIR__ . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
    <style>
        .filter-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 16px;
        }
        .filter-toolbar input[type="text"],
        .filter-toolbar select {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.9rem;
            background: #fff;
        }
        .filter-toolbar input[type="text"] {
            flex: 1 1 200px;
        }
        .filter-toolbar .toolbar-spacer {
            margin-left: auto;
        }
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-weight: 600;
            font-size: 0.85rem;
            white-space: nowrap;
        }
        .status-aman { color: #15803d; }
        .status-rendah { color: #b45309; }
        .status-habis { color: #b91c1c; }
        .table-footer-meta {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 14px;
            font-size: 0.85rem;
            color: #475569;
        }
        .pagination-links {
            display: flex;
            gap: 4px;
            align-items: center;
        }
        .pagination-links a,
        .pagination-links span {
            padding: 5px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            text-decoration: none;
            color: #1e293b;
            background: #fff;
        }
        .pagination-links .active {
            background: #1e293b;
            color: #fff;
            border-color: #1e293b;
        }
        .pagination-links .disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        /* Wireframe Form Layout Styling */
        .form-layout-grid {
            display: grid;
            grid-template-columns: 1fr 280px;
            gap: 24px;
            align-items: start;
        }
        @media (max-width: 900px) {
            .form-layout-grid {
                grid-template-columns: 1fr;
            }
        }
        .form-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 24px;
        }
        .form-card-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .form-card-grid .full-width {
            grid-column: span 2;
        }
        @media (max-width: 600px) {
            .form-card-grid {
                grid-template-columns: 1fr;
            }
            .form-card-grid .full-width {
                grid-column: span 1;
            }
        }
        .info-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 20px;
        }
        .info-card h3 {
            margin-top: 0;
            font-size: 1rem;
            color: #1e293b;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .info-card ul {
            margin: 0;
            padding-left: 18px;
            font-size: 0.85rem;
            color: #475569;
            line-height: 1.5;
        }
        .info-card li {
            margin-bottom: 8px;
        }
        .form-actions-bar {
            display: flex;
            gap: 12px;
            margin-top: 24px;
            border-top: 1px solid #e2e8f0;
            padding-top: 16px;
        }
    </style>
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>

        <main class="content">
            <?php if ($isFormView): ?>
                <div class="page-header">
                    <h1><?= $editMode ? 'Ubah Barang' : 'Tambah Barang' ?></h1>
                    <div class="breadcrumb">Beranda &gt; Data Barang &gt; <span><?= $editMode ? 'Ubah Barang' : 'Tambah Barang' ?> (halaman yang sama dipakai untuk Ubah Barang)</span></div>
                </div>

                <?php if ($pesan !== ''): ?>
                    <p class="form-message <?= h($tipePesan) ?>" role="status"><?= h($pesan) ?></p>
                <?php endif; ?>

                <div class="form-layout-grid">
                    <div class="form-card">
                        <form method="post" action="barang.php<?= $editMode ? '?edit=' . $editId : '' ?>">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="action" value="<?= h($formAction) ?>">
                            <input type="hidden" name="id_barang" value="<?= $formId ? (int)$formId : '' ?>">

                            <div class="form-card-grid">
                                <label class="content-field full-width">Kategori *
                                    <select name="id_kategori" required>
                                        <option value="">Pilih kategori</option>
                                        <?php foreach ($kategoriOptions as $kategoriOption): ?>
                                            <option value="<?= (int)$kategoriOption['id_kategori'] ?>" <?= (string)$kategoriOption['id_kategori'] === $form['id_kategori'] ? 'selected' : '' ?>>
                                                <?= h($kategoriOption['nama_kategori']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>

                                <label class="content-field full-width">Nama Barang *
                                    <input type="text" name="nama_barang" maxlength="100" value="<?= h($form['nama_barang']) ?>" placeholder="Contoh: Beras" required>
                                    <span class="field-hint">Nama barang wajib diisi</span>
                                </label>

                                <label class="content-field">Satuan *
                                    <input type="text" name="satuan" maxlength="20" value="<?= h($form['satuan']) ?>" placeholder="kg / liter / pcs / botol" required>
                                </label>

                                <label class="content-field">Stok Saat Ini *
                                    <input type="number" id="barang-stok" value="<?= h($form['stok']) ?>" readonly aria-describedby="stok-hint">
                                    <span class="field-hint" id="stok-hint">Stok hanya berubah lewat halaman Mutasi Stok.</span>
                                </label>

                                <label class="content-field">Stok Minimum *
                                    <input type="number" name="stok_minimum" min="0" value="<?= h($form['stok_minimum']) ?>" required>
                                    <span class="field-hint">Stok minimum harus berupa angka &ge; 0</span>
                                </label>

                                <label class="content-field">Lokasi Penyimpanan *
                                    <input type="text" name="lokasi" maxlength="100" value="<?= h($form['lokasi']) ?>" placeholder="Contoh: Dapur - Rak 1" required>
                                </label>
                            </div>

                            <div class="form-actions-bar">
                                <button class="mutation-save-button" type="submit">Simpan</button>
                                <a class="secondary-button" href="barang.php" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Batal</a>
                            </div>
                        </form>
                    </div>

                    <div class="info-card">
                        <h3>Ketentuan Pengisian</h3>
                        <ul>
                            <li>Tanda * wajib diisi.</li>
                            <li>Stok minimum menjadi acuan status barang aman atau rendah.</li>
                            <li>Perubahan stok barang dilakukan melalui menu Mutasi Stok.</li>
                            <li>Setelah Simpan, tanda atau data akan langsung diperbarui dalam tabel utama.</li>
                        </ul>
                    </div>
                </div>

            <?php else: ?>

                <div class="page-header">
                    <h1>Data Barang</h1>
                    <div class="breadcrumb">Beranda &gt; <span>Data Barang</span></div>
                </div>

                <?php if ($error === '' && count($kategoriOptions) === 0): ?>
                    <p class="form-message success" role="status">Tambahkan <a href="kategori.php">kategori</a> terlebih dahulu sebelum membuat barang.</p>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <p class="form-message error" role="alert"><?= h($error) ?></p>
                <?php endif; ?>
                <?php if ($pesan !== ''): ?>
                    <p class="form-message <?= h($tipePesan) ?>" role="status"><?= h($pesan) ?></p>
                <?php endif; ?>

                <dialog class="mutation-dialog delete-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
                    <div class="dialog-heading">
                        <h2 id="delete-dialog-title">Hapus Data Barang</h2>
                        <button class="dialog-close" type="button" data-close-delete aria-label="Tutup popup">&times;</button>
                    </div>
                    <p id="delete-dialog-message">Yakin ingin menghapus data barang ini?</p>
                    <form method="post" action="barang.php" class="dialog-actions">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_barang" id="delete-barang-id" value="">
                        <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                        <button class="secondary-button" type="button" data-close-delete>Batal</button>
                    </form>
                </dialog>

                <section class="history-panel" aria-labelledby="history-title">
                    <form class="filter-toolbar" method="get" action="barang.php">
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

                        <select name="status" aria-label="Filter Status">
                            <option value="">Semua Status</option>
                            <option value="aman" <?= $filterStatus === 'aman' ? 'selected' : '' ?>>+ Aman</option>
                            <option value="rendah" <?= $filterStatus === 'rendah' ? 'selected' : '' ?>>&#9650; Rendah</option>
                            <option value="habis" <?= $filterStatus === 'habis' ? 'selected' : '' ?>>&#10005; Habis</option>
                        </select>

                        <button class="secondary-button" type="submit">Filter</button>

                        <a class="mutation-save-button toolbar-spacer" href="barang.php?action=create" style="text-decoration:none; display:inline-flex; align-items:center;">+ Tambah Barang</a>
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
                                <?php foreach ($dataBarang as $index => $barang): ?>
                                    <?php
                                    $stokVal = (int)$barang['stok'];
                                    $minVal = (int)$barang['stok_minimum'];
                                    $perluDibeli = $stokVal <= $minVal;

                                    if ($stokVal <= 0) {
                                        $statusText = '&#10005; Habis';
                                        $statusClass = 'status-habis';
                                    } elseif ($stokVal <= $minVal) {
                                        $statusText = '&#9650; Rendah';
                                        $statusClass = 'status-rendah';
                                    } else {
                                        $statusText = '+ Aman';
                                        $statusClass = 'status-aman';
                                    }
                                    ?>
                                    <tr>
                                        <td><?= $startItem + $index ?></td>
                                        <td><?= h($barang['nama_barang']) ?></td>
                                        <td><?= h($barang['nama_kategori']) ?></td>
                                        <td><?= h($barang['satuan']) ?></td>
                                        <td><?= $stokVal ?></td>
                                        <td><?= $minVal ?></td>
                                        <td><?= h($barang['lokasi']) ?></td>
                                        <td><span class="status-badge <?= $statusClass ?>"><?= $statusText ?></span></td>
                                        <td style="text-align:center;">
                                            <input type="checkbox" <?= $perluDibeli ? 'checked' : '' ?> disabled aria-label="Perlu dibeli">
                                        </td>
                                        <td>
                                            <div class="history-actions">
                                                <a class="table-button" href="barang.php?edit=<?= (int)$barang['id_barang'] ?>" style="text-decoration:none; display:inline-flex; align-items:center;">Edit</a>
                                                <button class="table-button" type="button"
                                                    data-delete-barang
                                                    data-id="<?= (int)$barang['id_barang'] ?>"
                                                    data-nama-barang="<?= h($barang['nama_barang']) ?>">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$error && count($dataBarang) === 0): ?>
                                    <tr><td class="empty-history" colspan="10">
                                        <?= count($whereClauses) > 0 ? 'Tidak ada barang yang sesuai dengan filter/pencarian.' : 'Belum ada data barang.' ?>
                                    </td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="table-footer-meta">
                        <div>
                            <p style="margin:0 0 4px;">Indikator: <strong>+ Aman</strong> (stok &gt; minimum) &nbsp; <strong>&#9650; Rendah</strong> (stok &le; minimum) &nbsp; <strong>&#10005; Habis</strong> (stok = 0)</p>
                            <p style="margin:0;">Menampilkan <?= $startItem ?>-<?= $endItem ?> dari <?= $totalRows ?> barang</p>
                        </div>

                        <?php if ($totalPages > 1): ?>
                            <nav class="pagination-links" aria-label="Navigasi halaman">
                                <a class="<?= $page <= 1 ? 'disabled' : '' ?>" href="<?= h(buildBarangPageUrl(max(1, $page - 1), $baseQuery)) ?>">&lt;</a>
                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <a class="<?= $p === $page ? 'active' : '' ?>" href="<?= h(buildBarangPageUrl($p, $baseQuery)) ?>"><?= $p ?></a>
                                <?php endfor; ?>
                                <a class="<?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= h(buildBarangPageUrl(min($totalPages, $page + 1), $baseQuery)) ?>">&gt;</a>
                            </nav>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
    <script>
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
    </script>
</body>
</html>