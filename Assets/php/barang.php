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

$allowedStatus = ['Aman', 'Menipis', 'Habis'];

$form = [
    'nama_barang' => '',
    'kategori' => '',
    'satuan' => '',
    'lokasi' => '',
    'status' => 'Aman',
];
$dataBarang = [];
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editMode = $editId !== null && $editId !== false && $editId > 0;
$formAction = $editMode ? 'update' : 'create';
$formId = $editMode ? $editId : null;
$formOpen = $editMode;
$error = '';

try {
    $pdo = getDatabaseConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
        if (!hash_equals($csrfToken, $token)) {
            http_response_code(400);
            throw new RuntimeException('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($action === 'delete') {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('Data barang yang akan dihapus tidak valid.');
            }

            $statement = $pdo->prepare('DELETE FROM barang WHERE id = :id');
            $statement->execute(['id' => $id]);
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
        $form['kategori'] = is_string($_POST['kategori'] ?? null) ? trim($_POST['kategori']) : '';
        $form['satuan'] = is_string($_POST['satuan'] ?? null) ? trim($_POST['satuan']) : '';
        $form['lokasi'] = is_string($_POST['lokasi'] ?? null) ? trim($_POST['lokasi']) : '';
        $form['status'] = is_string($_POST['status'] ?? null) ? trim($_POST['status']) : 'Aman';

        if (
            $form['nama_barang'] === ''
            || $form['kategori'] === ''
            || $form['satuan'] === ''
            || $form['lokasi'] === ''
            || !in_array($form['status'], $allowedStatus, true)
        ) {
            throw new RuntimeException('Lengkapi nama barang, kategori, satuan, lokasi, dan status dengan benar.');
        }

        if ($action === 'create') {
            $statement = $pdo->prepare(
                'INSERT INTO barang (nama_barang, kategori, satuan, lokasi, status)
                 VALUES (:nama_barang, :kategori, :satuan, :lokasi, :status)'
            );
            $statement->execute([
                'nama_barang' => $form['nama_barang'],
                'kategori' => $form['kategori'],
                'satuan' => $form['satuan'],
                'lokasi' => $form['lokasi'],
                'status' => $form['status'],
            ]);
            $_SESSION['flash_message'] = 'Data barang berhasil ditambahkan.';
        } else {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('Data barang yang akan diubah tidak valid.');
            }

            $statement = $pdo->prepare(
                'UPDATE barang
                 SET nama_barang = :nama_barang, kategori = :kategori, satuan = :satuan,
                     lokasi = :lokasi, status = :status
                 WHERE id = :id'
            );
            $statement->execute([
                'nama_barang' => $form['nama_barang'],
                'kategori' => $form['kategori'],
                'satuan' => $form['satuan'],
                'lokasi' => $form['lokasi'],
                'status' => $form['status'],
                'id' => $id,
            ]);
            $_SESSION['flash_message'] = 'Data barang berhasil diperbarui.';
        }

        $_SESSION['flash_type'] = 'success';
        header('Location: barang.php');
        exit;
    }

    if ($editMode) {
        $statement = $pdo->prepare(
            'SELECT id, nama_barang, kategori, satuan, lokasi, status
             FROM barang WHERE id = :id'
        );
        $statement->execute(['id' => $editId]);
        $dataEdit = $statement->fetch();
        if (!$dataEdit) {
            $editMode = false;
            $formOpen = false;
            $pesan = 'Data barang yang dipilih tidak ditemukan.';
            $tipePesan = 'error';
        } else {
            $form = [
                'nama_barang' => $dataEdit['nama_barang'],
                'kategori' => $dataEdit['kategori'],
                'satuan' => $dataEdit['satuan'],
                'lokasi' => $dataEdit['lokasi'],
                'status' => $dataEdit['status'],
            ];
        }
    }

    $statement = $pdo->query(
        'SELECT id, nama_barang, kategori, satuan, lokasi, status
         FROM barang ORDER BY id DESC'
    );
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
            $statement = $pdo->query(
                'SELECT id, nama_barang, kategori, satuan, lokasi, status
                 FROM barang ORDER BY id DESC'
            );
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
    <link rel="stylesheet" href="../css/styles.css?v=<?= filemtime(__DIR__ . '/../css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="../icons/stok-belanja.svg">
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">
                <img src="../icons/stok-belanja.svg" alt="Logo Stok & Belanja">
            </div>
            <div class="brand-title">Stok & Belanja<br>Rumah Tangga</div>
        </div>

        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><img src="../icons/dashboard.svg" alt=""><span>Dashboard</span></a></li>
            <li class="nav-item"><a href="kategori.php" class="nav-link"><img src="../icons/kategori.svg" alt=""><span>Kategori</span></a></li>
            <li class="nav-item"><a href="barang.php" class="nav-link active"><img src="../icons/barang.svg" alt=""><span>Barang</span></a></li>
            <li class="nav-item"><a href="mutasi.php" class="nav-link"><img src="../icons/mutasi-stok.svg" alt=""><span>Mutasi Stok</span></a></li>
            <li class="nav-item"><a href="belanja.php" class="nav-link"><img src="../icons/daftar-belanja.svg" alt=""><span>Daftar Belanja</span></a></li>
            <li class="nav-item"><a href="laporan.php" class="nav-link"><img src="../icons/laporan.svg" alt=""><span>Laporan</span></a></li>
        </ul>

        <div class="nav-logout">
            <a href="logout.php" class="nav-link"><img src="../icons/logout.svg" alt=""><span>Logout</span></a>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <form class="search-box" method="GET" action="barang.php">
                <input type="text" name="q" placeholder="Cari barang, kategori, atau lokasi...">
            </form>
            <div class="user-profile">
                <span><?= h($namaPengguna) ?> &#9662;</span>
            </div>
        </header>

        <main class="content">
            <div class="page-header">
                <h1>Data Barang</h1>
                <div class="breadcrumb">Beranda & <span>Data Barang</span></div>
            </div>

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
                    <input type="hidden" name="id" value="<?= $formId ? (int)$formId : '' ?>">

                    <label class="content-field">Nama Barang *
                        <input type="text" name="nama_barang" maxlength="150" value="<?= h($form['nama_barang']) ?>" placeholder="Contoh: Beras Pandan Wangi" required>
                    </label>
                    <label class="content-field">Kategori Barang *
                        <input type="text" name="kategori" maxlength="100" value="<?= h($form['kategori']) ?>" placeholder="Contoh: Bahan Pokok" required>
                    </label>
                    <label class="content-field">Satuan *
                        <input type="text" name="satuan" maxlength="50" value="<?= h($form['satuan']) ?>" placeholder="Contoh: kg, pcs, liter" required>
                    </label>
                    <label class="content-field">Lokasi *
                        <input type="text" name="lokasi" maxlength="100" value="<?= h($form['lokasi']) ?>" placeholder="Contoh: Rak Dapur" required>
                    </label>
                    <label class="content-field">Status *
                        <select name="status" required>
                            <?php foreach ($allowedStatus as $statusOption): ?>
                                <option value="<?= h($statusOption) ?>" <?= $form['status'] === $statusOption ? 'selected' : '' ?>>
                                    <?= h($statusOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                    <input type="hidden" name="id" id="delete-barang-id" value="">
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
                                <th scope="col">LOKASI</th>
                                <th scope="col">STATUS</th>
                                <th scope="col">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dataBarang as $index => $barang): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= h($barang['nama_barang']) ?></td>
                                    <td><?= h($barang['kategori']) ?></td>
                                    <td><?= h($barang['satuan']) ?></td>
                                    <td><?= h($barang['lokasi']) ?></td>
                                    <td><?= h($barang['status']) ?></td>
                                    <td>
                                        <div class="history-actions">
                                            <button class="table-button" type="button"
                                                data-edit-barang
                                                data-id="<?= (int)$barang['id'] ?>"
                                                data-nama-barang="<?= h($barang['nama_barang']) ?>"
                                                data-kategori="<?= h($barang['kategori']) ?>"
                                                data-satuan="<?= h($barang['satuan']) ?>"
                                                data-lokasi="<?= h($barang['lokasi']) ?>"
                                                data-status="<?= h($barang['status']) ?>">Edit</button>
                                            <button class="table-button" type="button"
                                                data-delete-barang
                                                data-id="<?= (int)$barang['id'] ?>"
                                                data-nama-barang="<?= h($barang['nama_barang']) ?>">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$error && count($dataBarang) === 0): ?>
                                <tr><td class="empty-history" colspan="7">Belum ada data barang.</td></tr>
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
            fields.namedItem('id').value = data ? data.id : '';
            fields.namedItem('nama_barang').value = data ? data.namaBarang : '';
            fields.namedItem('kategori').value = data ? data.kategori : '';
            fields.namedItem('satuan').value = data ? data.satuan : '';
            fields.namedItem('lokasi').value = data ? data.lokasi : '';
            fields.namedItem('status').value = data ? data.status : 'Aman';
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
                    namaBarang: button.dataset.namaBarang,
                    kategori: button.dataset.kategori,
                    satuan: button.dataset.satuan,
                    lokasi: button.dataset.lokasi,
                    status: button.dataset.status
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