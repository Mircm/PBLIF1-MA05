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
$dataBarang = [];
$searchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$activePage = 'barang';
$headerSearchAction = 'barang.php';
$headerSearchQuery = $searchQuery;
$filterParams = [];
$filterSql = '';
if ($searchQuery !== '') {
    $filterSql = ' WHERE b.nama_barang LIKE :nama_barang
                   OR k.nama_kategori LIKE :nama_kategori
                   OR b.lokasi LIKE :lokasi';
    $searchPattern = '%' . $searchQuery . '%';
    $filterParams = [
        'nama_barang' => $searchPattern,
        'nama_kategori' => $searchPattern,
        'lokasi' => $searchPattern,
    ];
}
$historySql = 'SELECT b.id_barang, b.id_kategori, b.nama_barang, k.nama_kategori,
                      b.satuan, b.stok, b.stok_minimum, b.lokasi
               FROM barang b
               INNER JOIN kategori k ON k.id_kategori = b.id_kategori'
    . $filterSql
    . ' ORDER BY b.id_barang DESC';
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editMode = $editId !== null && $editId !== false && $editId > 0;
$formAction = $editMode ? 'update' : 'create';
$formId = $editMode ? $editId : null;
$formOpen = $editMode;
$error = '';

try {
    $pdo = getDatabaseConnection();
    $kategoriOptions = $pdo->query(
        'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
    )->fetchAll();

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
        $formOpen = true;
        $form['nama_barang'] = is_string($_POST['nama_barang'] ?? null) ? trim($_POST['nama_barang']) : '';
        $form['id_kategori'] = is_string($_POST['id_kategori'] ?? null) ? $_POST['id_kategori'] : '';
        $form['satuan'] = is_string($_POST['satuan'] ?? null) ? trim($_POST['satuan']) : '';
        $form['stok'] = is_string($_POST['stok'] ?? null) ? trim($_POST['stok']) : '';
        $form['stok_minimum'] = is_string($_POST['stok_minimum'] ?? null) ? trim($_POST['stok_minimum']) : '';
        $form['lokasi'] = is_string($_POST['lokasi'] ?? null) ? trim($_POST['lokasi']) : '';
        $idKategori = filter_var($form['id_kategori'], FILTER_VALIDATE_INT);
        $stok = filter_var($form['stok'], FILTER_VALIDATE_INT);
        $stokMinimum = filter_var($form['stok_minimum'], FILTER_VALIDATE_INT);

        if (
            $form['nama_barang'] === ''
            || preg_match('/^.{1,100}$/us', $form['nama_barang']) !== 1
            || $idKategori === false
            || $idKategori === null
            || $idKategori < 1
            || $form['satuan'] === ''
            || preg_match('/^.{1,20}$/us', $form['satuan']) !== 1
            || $form['lokasi'] === ''
            || preg_match('/^.{1,100}$/us', $form['lokasi']) !== 1
            || $stok === false
            || $stok === null
            || $stok < 0
            || $stokMinimum === false
            || $stokMinimum === null
            || $stokMinimum < 0
        ) {
            throw new RuntimeException('Lengkapi nama, kategori, satuan, stok, stok minimum, dan lokasi dengan benar. Periksa juga batas panjang setiap kolom.');
        }

        $statement = $pdo->prepare('SELECT id_kategori FROM kategori WHERE id_kategori = :id_kategori');
        $statement->execute(['id_kategori' => $idKategori]);
        if (!$statement->fetchColumn()) {
            throw new RuntimeException('Kategori yang dipilih tidak ditemukan. Muat ulang halaman lalu pilih kategori yang tersedia.');
        }

        if ($action === 'create') {
            $statement = $pdo->prepare(
                'INSERT INTO barang (id_kategori, nama_barang, satuan, stok, stok_minimum, lokasi)
                 VALUES (:id_kategori, :nama_barang, :satuan, :stok, :stok_minimum, :lokasi)'
            );
            $statement->execute([
                'id_kategori' => $idKategori,
                'nama_barang' => $form['nama_barang'],
                'satuan' => $form['satuan'],
                'stok' => $stok,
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
                     satuan = :satuan, stok = :stok, stok_minimum = :stok_minimum,
                     lokasi = :lokasi
                 WHERE id_barang = :id_barang'
            );
            $statement->execute([
                'id_kategori' => $idKategori,
                'nama_barang' => $form['nama_barang'],
                'satuan' => $form['satuan'],
                'stok' => $stok,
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
            $formOpen = false;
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

    $statement = $pdo->prepare($historySql);
    $statement->execute($filterParams);
    $dataBarang = $statement->fetchAll();
} catch (PDOException $exception) {
    $error = 'Tidak dapat mengakses database barang. Pastikan MySQL Laragon aktif, database pblif1-ma05 tersedia, dan tabel barang sudah dibuat.';
    error_log($exception->getMessage());
    $dataBarang = [];
} catch (RuntimeException $exception) {
    $pesan = $exception->getMessage();
    $tipePesan = 'error';
    $postAction = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $formOpen = $formOpen || (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && in_array($postAction, ['create', 'update'], true)
    );
    if (isset($pdo)) {
        try {
            $statement = $pdo->prepare($historySql);
            $statement->execute($filterParams);
            $dataBarang = $statement->fetchAll();
        } catch (PDOException $databaseException) {
            $error = 'Tidak dapat memuat data barang dari database.';
            error_log($databaseException->getMessage());
        }
    }
}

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
    <title>Data Barang | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime(__DIR__ . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>

        <main class="content">
            <div class="page-header">
                <h1>Data Barang</h1>
                <div class="breadcrumb">Beranda & <span>Data Barang</span></div>
            </div>

            <?php if ($error === '' && count($kategoriOptions) === 0): ?>
                <p class="form-message success" role="status">Tambahkan <a href="kategori.PHP">kategori</a> terlebih dahulu sebelum membuat barang.</p>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <p class="form-message error" role="alert"><?= h($error) ?></p>
            <?php endif; ?>
            <?php if ($pesan !== ''): ?>
                <p class="form-message <?= h($tipePesan) ?>" role="status"><?= h($pesan) ?></p>
            <?php endif; ?>

            <dialog class="mutation-dialog" id="barang-dialog" aria-labelledby="barang-dialog-title">
                <div class="dialog-heading">
                    <h2 id="barang-dialog-title"><?= $formAction === 'update' ? 'Edit Data Barang' : 'Tambah Data Barang' ?></h2>
                    <button class="dialog-close" type="button" data-close-barang aria-label="Tutup popup">&times;</button>
                </div>
                <form class="mutation-form" method="post" action="barang.php">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="<?= h($formAction) ?>">
                    <input type="hidden" name="id_barang" value="<?= $formId ? (int)$formId : '' ?>">

                    <label class="content-field">Nama Barang *
                        <input type="text" name="nama_barang" maxlength="100" value="<?= h($form['nama_barang']) ?>" placeholder="Contoh: Beras Pandan Wangi" required>
                    </label>
                    <label class="content-field">Kategori Barang *
                        <select name="id_kategori" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($kategoriOptions as $kategoriOption): ?>
                                <option value="<?= (int)$kategoriOption['id_kategori'] ?>" <?= (string)$kategoriOption['id_kategori'] === $form['id_kategori'] ? 'selected' : '' ?>>
                                    <?= h($kategoriOption['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="content-field">Satuan *
                        <input type="text" name="satuan" maxlength="20" value="<?= h($form['satuan']) ?>" placeholder="Contoh: kg, pcs" required>
                    </label>
                    <label class="content-field">Stok *
                        <input type="number" name="stok" min="0" value="<?= h($form['stok']) ?>" required>
                    </label>
                    <label class="content-field">Stok Minimum *
                        <input type="number" name="stok_minimum" min="0" value="<?= h($form['stok_minimum']) ?>" required>
                    </label>
                    <label class="content-field">Lokasi *
                        <input type="text" name="lokasi" maxlength="100" value="<?= h($form['lokasi']) ?>" placeholder="Contoh: Rak Dapur" required>
                    </label>
                    <div class="mutation-actions">
                        <button class="mutation-save-button" type="submit"><?= $formAction === 'update' ? 'Simpan Perubahan' : 'Simpan Data Barang' ?></button>
                        <button class="secondary-button" type="button" data-close-barang>Batal</button>
                    </div>
                </form>
            </dialog>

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
                <div class="history-heading">
                    <h2 id="history-title">Data Barang</h2>
                    <button class="mutation-save-button" type="button" id="open-create-dialog">+ Tambah Data Barang</button>
                </div>
                <div class="table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col">NO</th>
                                <th scope="col">NAMA BARANG</th>
                                <th scope="col">KATEGORI</th>
                                <th scope="col">SATUAN</th>
                                <th scope="col">STOK</th>
                                <th scope="col">STOK MINIMUM</th>
                                <th scope="col">LOKASI</th>
                                <th scope="col">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dataBarang as $index => $barang): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= h($barang['nama_barang']) ?></td>
                                    <td><?= h($barang['nama_kategori']) ?></td>
                                    <td><?= h($barang['satuan']) ?></td>
                                    <td><?= (int)$barang['stok'] ?></td>
                                    <td><?= (int)$barang['stok_minimum'] ?></td>
                                    <td><?= h($barang['lokasi']) ?></td>
                                    <td>
                                        <div class="history-actions">
                                            <button class="table-button" type="button"
                                                data-edit-barang
                                                data-id="<?= (int)$barang['id_barang'] ?>"
                                                data-id-kategori="<?= (int)$barang['id_kategori'] ?>"
                                                data-nama-barang="<?= h($barang['nama_barang']) ?>"
                                                data-satuan="<?= h($barang['satuan']) ?>"
                                                data-stok="<?= (int)$barang['stok'] ?>"
                                                data-stok-minimum="<?= (int)$barang['stok_minimum'] ?>"
                                                data-lokasi="<?= h($barang['lokasi']) ?>"
                                                >Edit</button>
                                            <button class="table-button" type="button"
                                                data-delete-barang
                                                data-id="<?= (int)$barang['id_barang'] ?>"
                                                data-nama-barang="<?= h($barang['nama_barang']) ?>">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$error && count($dataBarang) === 0): ?>
                                <tr><td class="empty-history" colspan="8">
                                    <?= $searchQuery !== '' ? 'Tidak ada barang yang sesuai dengan pencarian.' : 'Belum ada data barang.' ?>
                                </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
    <script>
        const barangDialog = document.getElementById('barang-dialog');
        const deleteDialog = document.getElementById('delete-dialog');
        const barangForm = barangDialog.querySelector('form');

        function openBarangDialog(mode, data) {
            const fields = barangForm.elements;
            barangForm.reset();
            fields.namedItem('action').value = mode;
            fields.namedItem('id_barang').value = data ? data.id : '';
            fields.namedItem('nama_barang').value = data ? data.namaBarang : '';
            fields.namedItem('id_kategori').value = data ? data.idKategori : '';
            fields.namedItem('satuan').value = data ? data.satuan : '';
            fields.namedItem('stok').value = data ? data.stok : '0';
            fields.namedItem('stok_minimum').value = data ? data.stokMinimum : '0';
            fields.namedItem('lokasi').value = data ? data.lokasi : '';
            document.getElementById('barang-dialog-title').textContent =
                mode === 'update' ? 'Edit Data Barang' : 'Tambah Data Barang';
            barangForm.querySelector('[type="submit"]').textContent =
                mode === 'update' ? 'Simpan Perubahan' : 'Simpan Data Barang';
            barangDialog.showModal();
        }

        document.getElementById('open-create-dialog').addEventListener('click', function () {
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
                    lokasi: button.dataset.lokasi,
                });
            });
        });

        document.querySelectorAll('[data-delete-barang]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('delete-barang-id').value = button.dataset.id;
                document.getElementById('delete-dialog-message').textContent =
                    'Hapus data barang "' + button.dataset.namaBarang + '"?';
                deleteDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-barang]').forEach(function (button) {
            button.addEventListener('click', function () {
                barangDialog.close();
            });
        });

        document.querySelectorAll('[data-close-delete]').forEach(function (button) {
            button.addEventListener('click', function () {
                deleteDialog.close();
            });
        });

        [barangDialog, deleteDialog].forEach(function (dialog) {
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        });

        <?php if ($formOpen): ?>
            barangDialog.showModal();
        <?php endif; ?>
    </script>
</body>
</html>