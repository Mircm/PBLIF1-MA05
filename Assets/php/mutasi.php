<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/db.php';

$namaPengguna = $_SESSION['current_user'];
$csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;
$pesan = $_SESSION['flash_message'] ?? '';
$tipePesan = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$form = [
    'barang' => '',
    'jenis' => 'Masuk',
    'jumlah' => '',
    'tanggal' => date('Y-m-d'),
    'keterangan' => '',
];
$riwayatMutasi = [];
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
        if (!is_string($token) || !hash_equals($csrfToken, $token)) {
            http_response_code(400);
            throw new RuntimeException('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($action === 'delete') {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('Data mutasi yang akan dihapus tidak valid.');
            }

            $statement = $pdo->prepare('DELETE FROM mutasi_stok WHERE id = :id');
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() === 0) {
                throw new RuntimeException('Data mutasi tidak ditemukan atau sudah dihapus.');
            }

            $_SESSION['flash_message'] = 'Riwayat mutasi berhasil dihapus.';
            $_SESSION['flash_type'] = 'success';
            header('Location: mutasi.php');
            exit;
        }

        if ($action !== 'create' && $action !== 'update') {
            throw new RuntimeException('Aksi mutasi tidak dikenal.');
        }

        $formAction = $action;
        $formId = $action === 'update' && $id !== false && $id !== null && $id > 0 ? $id : null;
        $formOpen = true;
        $form['barang'] = is_string($_POST['barang'] ?? null) ? trim($_POST['barang']) : '';
        $form['jenis'] = is_string($_POST['jenis'] ?? null) ? $_POST['jenis'] : '';
        $form['jumlah'] = is_string($_POST['jumlah'] ?? null) ? trim($_POST['jumlah']) : '';
        $form['tanggal'] = is_string($_POST['tanggal'] ?? null) ? $_POST['tanggal'] : '';
        $form['keterangan'] = is_string($_POST['keterangan'] ?? null) ? trim($_POST['keterangan']) : '';

        $parsedDate = DateTime::createFromFormat('!Y-m-d', $form['tanggal']);
        $tanggalValid = $parsedDate !== false && $parsedDate->format('Y-m-d') === $form['tanggal'];
        $jumlahValid = filter_var($form['jumlah'], FILTER_VALIDATE_INT) !== false
            && (int)$form['jumlah'] > 0;

        if (
            $form['barang'] === ''
            || !in_array($form['jenis'], ['Masuk', 'Keluar'], true)
            || !$jumlahValid
            || !$tanggalValid
        ) {
            throw new RuntimeException('Isi barang, jenis, jumlah lebih dari 0, dan tanggal dengan benar.');
        }

        if ($action === 'create') {
            $statement = $pdo->prepare(
                'INSERT INTO mutasi_stok (barang, jenis, jumlah, tanggal, keterangan)
                 VALUES (:barang, :jenis, :jumlah, :tanggal, :keterangan)'
            );
            $statement->execute([
                'barang' => $form['barang'],
                'jenis' => $form['jenis'],
                'jumlah' => (int)$form['jumlah'],
                'tanggal' => $form['tanggal'],
                'keterangan' => $form['keterangan'],
            ]);
            $_SESSION['flash_message'] = 'Mutasi stok berhasil dicatat.';
        } else {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('Data mutasi yang akan diubah tidak valid.');
            }

            $statement = $pdo->prepare(
                'UPDATE mutasi_stok
                 SET barang = :barang, jenis = :jenis, jumlah = :jumlah,
                     tanggal = :tanggal, keterangan = :keterangan
                 WHERE id = :id'
            );
            $statement->execute([
                'barang' => $form['barang'],
                'jenis' => $form['jenis'],
                'jumlah' => (int)$form['jumlah'],
                'tanggal' => $form['tanggal'],
                'keterangan' => $form['keterangan'],
                'id' => $id,
            ]);
            $_SESSION['flash_message'] = 'Mutasi stok berhasil diperbarui.';
        }

        $_SESSION['flash_type'] = 'success';
        header('Location: mutasi.php');
        exit;
    }

    if ($editMode) {
        $statement = $pdo->prepare(
            'SELECT id, barang, jenis, jumlah, tanggal, keterangan
             FROM mutasi_stok WHERE id = :id'
        );
        $statement->execute(['id' => $editId]);
        $dataEdit = $statement->fetch();
        if (!$dataEdit) {
            $editMode = false;
            $formOpen = false;
            $pesan = 'Data mutasi yang dipilih tidak ditemukan.';
            $tipePesan = 'error';
        } else {
            $form = [
                'barang' => $dataEdit['barang'],
                'jenis' => $dataEdit['jenis'],
                'jumlah' => (string)$dataEdit['jumlah'],
                'tanggal' => $dataEdit['tanggal'],
                'keterangan' => $dataEdit['keterangan'],
            ];
        }
    }

    $statement = $pdo->query(
        'SELECT id, barang, jenis, jumlah, tanggal, keterangan
         FROM mutasi_stok ORDER BY tanggal DESC, id DESC'
    );
    $riwayatMutasi = $statement->fetchAll();
} catch (PDOException $exception) {
    $error = 'Tidak dapat mengakses database mutasi. Pastikan MySQL Laragon aktif, database pblif1-ma05 tersedia, dan tabel mutasi_stok sudah dibuat.';
    error_log($exception->getMessage());
    $riwayatMutasi = [];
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
                'SELECT id, barang, jenis, jumlah, tanggal, keterangan
                 FROM mutasi_stok ORDER BY tanggal DESC, id DESC'
            );
            $riwayatMutasi = $statement->fetchAll();
        } catch (PDOException $databaseException) {
            $error = 'Tidak dapat memuat riwayat mutasi dari database.';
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
    <title>Mutasi Stok | Stok &amp; Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="../css/styles.css?v=<?= filemtime(__DIR__ . '/../css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="../icons/stok-belanja.svg">
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">
                <img src="../icons/stok-belanja.svg" alt="Logo Stok & Belanja">
            </div>
            <div class="brand-title">Stok &amp; Belanja<br>Rumah Tangga</div>
        </div>

        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><img src="../icons/dashboard.svg" alt=""><span>Dashboard</span></a></li>
            <li class="nav-item"><a href="kategori.php" class="nav-link"><img src="../icons/kategori.svg" alt=""><span>Kategori</span></a></li>
            <li class="nav-item"><a href="barang.php" class="nav-link"><img src="../icons/barang.svg" alt=""><span>Barang</span></a></li>
            <li class="nav-item"><a href="mutasi.php" class="nav-link active"><img src="../icons/mutasi-stok.svg" alt=""><span>Mutasi Stok</span></a></li>
            <li class="nav-item"><a href="belanja.php" class="nav-link"><img src="../icons/daftar-belanja.svg" alt=""><span>Daftar Belanja</span></a></li>
            <li class="nav-item"><a href="laporan.php" class="nav-link"><img src="../icons/laporan.svg" alt=""><span>Laporan</span></a></li>
        </ul>

        <div class="nav-logout">
            <a href="logout.php" class="nav-link"><img src="../icons/logout.svg" alt=""><span>Logout</span></a>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <form class="search-box" method="GET" action="mutasi.php">
                <input type="text" name="q" placeholder="Cari barang, kategori, atau lokasi...">
            </form>
            <div class="user-profile">
                <span><?= h($namaPengguna) ?> &#9662;</span>
            </div>
        </header>

        <main class="content">
            <div class="page-header">
                <h1>Mutasi Stok</h1>
                <div class="breadcrumb">Beranda &gt; <span>Mutasi Stok</span></div>
            </div>

            <?php if ($error !== ''): ?>
                <p class="form-message error" role="alert"><?= h($error) ?></p>
            <?php endif; ?>
            <?php if ($pesan !== ''): ?>
                <p class="form-message <?= h($tipePesan) ?>" role="status"><?= h($pesan) ?></p>
            <?php endif; ?>

            <dialog class="mutation-dialog" id="mutation-dialog" aria-labelledby="mutation-dialog-title">
                <div class="dialog-heading">
                    <h2 id="mutation-dialog-title"><?= $formAction === 'update' ? 'Edit Mutasi Stok' : 'Tambah Catat Mutasi Stok' ?></h2>
                    <button class="dialog-close" type="button" data-close-mutation aria-label="Tutup popup">&times;</button>
                </div>
                <form class="mutation-form" method="post" action="mutasi.php">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="<?= h($formAction) ?>">
                    <input type="hidden" name="id" value="<?= $formId ? (int)$formId : '' ?>">

                    <label class="content-field">Barang *
                        <input type="text" name="barang" maxlength="150" value="<?= h($form['barang']) ?>" placeholder="Nama barang" required>
                    </label>
                    <fieldset class="content-field mutation-type-field">
                        <legend>Jenis *</legend>
                        <div class="mutation-type-options">
                            <label><input type="radio" name="jenis" value="Masuk" <?= $form['jenis'] === 'Masuk' ? 'checked' : '' ?> required> Masuk</label>
                            <label><input type="radio" name="jenis" value="Keluar" <?= $form['jenis'] === 'Keluar' ? 'checked' : '' ?>> Keluar</label>
                        </div>
                    </fieldset>
                    <label class="content-field">Jumlah *
                        <input type="number" name="jumlah" min="1" value="<?= h($form['jumlah']) ?>" required>
                    </label>
                    <label class="content-field">Tanggal *
                        <input type="date" name="tanggal" value="<?= h($form['tanggal']) ?>" required>
                    </label>
                    <label class="content-field mutation-description">Keterangan
                        <input type="text" name="keterangan" maxlength="255" value="<?= h($form['keterangan']) ?>" placeholder="Contoh: Beli di pasar">
                    </label>
                    <div class="mutation-actions">
                        <button class="mutation-save-button" type="submit"><?= $formAction === 'update' ? 'Simpan Perubahan' : 'Simpan Mutasi' ?></button>
                        <button class="secondary-button" type="button" data-close-mutation>Batal</button>
                    </div>
                </form>
            </dialog>

            <dialog class="mutation-dialog delete-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
                <div class="dialog-heading">
                    <h2 id="delete-dialog-title">Hapus Riwayat Mutasi</h2>
                    <button class="dialog-close" type="button" data-close-delete aria-label="Tutup popup">&times;</button>
                </div>
                <p id="delete-dialog-message">Yakin ingin menghapus riwayat mutasi ini?</p>
                <form method="post" action="mutasi.php" class="dialog-actions">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete-mutation-id" value="">
                    <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                    <button class="secondary-button" type="button" data-close-delete>Batal</button>
                </form>
            </dialog>

            <section class="history-panel" aria-labelledby="history-title">
                <div class="history-heading">
                    <h2 id="history-title">Riwayat Mutasi</h2>
                    <button class="mutation-save-button" type="button" id="open-create-dialog">+ Tambah Catat Mutasi Stok</button>
                </div>
                <div class="table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col">NO</th>
                                <th scope="col">TANGGAL</th>
                                <th scope="col">BARANG</th>
                                <th scope="col">JENIS</th>
                                <th scope="col">JUMLAH</th>
                                <th scope="col">KETERANGAN</th>
                                <th scope="col">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayatMutasi as $index => $mutasi): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= h(date('d-m-Y', strtotime($mutasi['tanggal']))) ?></td>
                                    <td><?= h($mutasi['barang']) ?></td>
                                    <td><?= h($mutasi['jenis']) ?></td>
                                    <td><?= (int)$mutasi['jumlah'] ?></td>
                                    <td><?= h($mutasi['keterangan']) ?></td>
                                    <td>
                                        <div class="history-actions">
                                            <button class="table-button" type="button"
                                                data-edit-mutation
                                                data-id="<?= (int)$mutasi['id'] ?>"
                                                data-barang="<?= h($mutasi['barang']) ?>"
                                                data-jenis="<?= h($mutasi['jenis']) ?>"
                                                data-jumlah="<?= (int)$mutasi['jumlah'] ?>"
                                                data-tanggal="<?= h($mutasi['tanggal']) ?>"
                                                data-keterangan="<?= h($mutasi['keterangan']) ?>">Edit</button>
                                            <button class="table-button" type="button"
                                                data-delete-mutation
                                                data-id="<?= (int)$mutasi['id'] ?>"
                                                data-barang="<?= h($mutasi['barang']) ?>">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$error && count($riwayatMutasi) === 0): ?>
                                <tr><td class="empty-history" colspan="7">Belum ada riwayat mutasi.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
    <script>
        const mutationDialog = document.getElementById('mutation-dialog');
        const deleteDialog = document.getElementById('delete-dialog');
        const mutationForm = mutationDialog.querySelector('form');

        function openMutationDialog(mode, data) {
            const fields = mutationForm.elements;
            mutationForm.reset();
            fields.namedItem('action').value = mode;
            fields.namedItem('id').value = data ? data.id : '';
            fields.namedItem('barang').value = data ? data.barang : '';
            fields.namedItem('jenis').value = data ? data.jenis : 'Masuk';
            fields.namedItem('jumlah').value = data ? data.jumlah : '';
            fields.namedItem('tanggal').value = data ? data.tanggal : '<?= h(date('Y-m-d')) ?>';
            fields.namedItem('keterangan').value = data ? data.keterangan : '';
            document.getElementById('mutation-dialog-title').textContent =
                mode === 'update' ? 'Edit Mutasi Stok' : 'Tambah Catat Mutasi Stok';
            mutationForm.querySelector('[type="submit"]').textContent =
                mode === 'update' ? 'Simpan Perubahan' : 'Simpan Mutasi';
            mutationDialog.showModal();
        }

        document.getElementById('open-create-dialog').addEventListener('click', function () {
            openMutationDialog('create', null);
        });

        document.querySelectorAll('[data-edit-mutation]').forEach(function (button) {
            button.addEventListener('click', function () {
                openMutationDialog('update', {
                    id: button.dataset.id,
                    barang: button.dataset.barang,
                    jenis: button.dataset.jenis,
                    jumlah: button.dataset.jumlah,
                    tanggal: button.dataset.tanggal,
                    keterangan: button.dataset.keterangan
                });
            });
        });

        document.querySelectorAll('[data-delete-mutation]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('delete-mutation-id').value = button.dataset.id;
                document.getElementById('delete-dialog-message').textContent =
                    'Hapus riwayat mutasi "' + button.dataset.barang + '"?';
                deleteDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-mutation]').forEach(function (button) {
            button.addEventListener('click', function () {
                mutationDialog.close();
            });
        });

        document.querySelectorAll('[data-close-delete]').forEach(function (button) {
            button.addEventListener('click', function () {
                deleteDialog.close();
            });
        });

        [mutationDialog, deleteDialog].forEach(function (dialog) {
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        });

        <?php if ($formOpen): ?>
            mutationDialog.showModal();
        <?php endif; ?>
    </script>
</body>
</html>
