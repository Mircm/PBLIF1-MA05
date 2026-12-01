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

$namaKategori = '';
$kategoriList = [];
$activePage = 'kategori';
$headerSearchAction = 'barang.php';
$headerSearchQuery = '';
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
        $id = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);

        if ($action === 'delete') {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('Kategori yang akan dihapus tidak valid.');
            }

            $statement = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE id_kategori = :id_kategori');
            $statement->execute(['id_kategori' => $id]);
            if ((int)$statement->fetchColumn() > 0) {
                throw new RuntimeException('Kategori masih dipakai barang. Pindahkan barang ke kategori lain sebelum menghapusnya.');
            }

            $statement = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = :id_kategori');
            $statement->execute(['id_kategori' => $id]);
            if ($statement->rowCount() === 0) {
                throw new RuntimeException('Kategori tidak ditemukan atau sudah dihapus.');
            }

            $_SESSION['flash_message'] = 'Kategori berhasil dihapus.';
            $_SESSION['flash_type'] = 'success';
            header('Location: kategori.PHP');
            exit;
        }

        if ($action !== 'create' && $action !== 'update') {
            throw new RuntimeException('Aksi kategori tidak dikenal.');
        }

        $namaKategori = is_string($_POST['nama_kategori'] ?? null)
            ? trim($_POST['nama_kategori'])
            : '';
        $formAction = $action;
        $formOpen = true;
        $formId = $action === 'update' && $id !== false && $id !== null && $id > 0 ? $id : null;
        if (preg_match('/^.{1,50}$/us', $namaKategori) !== 1) {
            throw new RuntimeException('Nama kategori wajib diisi dan maksimal 50 karakter.');
        }

        $statement = $pdo->prepare(
            'SELECT id_kategori FROM kategori
             WHERE nama_kategori = :nama_kategori
               AND id_kategori <> :id_kategori'
        );
        $statement->execute([
            'nama_kategori' => $namaKategori,
            'id_kategori' => $formId ?? 0,
        ]);
        if ($statement->fetchColumn()) {
            throw new RuntimeException('Nama kategori tersebut sudah digunakan.');
        }

        if ($action === 'create') {
            $statement = $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (:nama_kategori)');
            $statement->execute(['nama_kategori' => $namaKategori]);
            $_SESSION['flash_message'] = 'Kategori berhasil ditambahkan.';
        } else {
            if ($formId === null) {
                throw new RuntimeException('Kategori yang akan diubah tidak valid.');
            }

            $statement = $pdo->prepare(
                'UPDATE kategori SET nama_kategori = :nama_kategori
                 WHERE id_kategori = :id_kategori'
            );
            $statement->execute([
                'nama_kategori' => $namaKategori,
                'id_kategori' => $formId,
            ]);
            $_SESSION['flash_message'] = 'Kategori berhasil diperbarui.';
        }

        $_SESSION['flash_type'] = 'success';
        header('Location: kategori.PHP');
        exit;
    }

    if ($editMode) {
        $statement = $pdo->prepare(
            'SELECT nama_kategori FROM kategori WHERE id_kategori = :id_kategori'
        );
        $statement->execute(['id_kategori' => $editId]);
        $dataEdit = $statement->fetchColumn();
        if ($dataEdit === false) {
            $editMode = false;
            $formOpen = false;
            $pesan = 'Kategori yang dipilih tidak ditemukan.';
            $tipePesan = 'error';
        } else {
            $namaKategori = $dataEdit;
        }
    }

    $kategoriList = $pdo->query(
        'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
    )->fetchAll();
} catch (PDOException $exception) {
    $error = 'Tidak dapat mengakses data kategori. Pastikan tabel kategori sudah dibuat.';
    error_log($exception->getMessage());
} catch (RuntimeException $exception) {
    $pesan = $exception->getMessage();
    $tipePesan = 'error';
    if (isset($pdo)) {
        try {
            $kategoriList = $pdo->query(
                'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
            )->fetchAll();
        } catch (PDOException $databaseException) {
            $error = 'Tidak dapat memuat kategori dari database.';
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
    <title>Kategori | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime(__DIR__ . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>

        <main class="content">
            <div class="page-header">
                <h1>Kategori</h1>
                <div class="breadcrumb">Beranda &gt; <span>Kategori</span></div>
            </div>

            <?php if ($error !== ''): ?>
                <p class="form-message error" role="alert"><?= h($error) ?></p>
            <?php endif; ?>
            <?php if ($pesan !== ''): ?>
                <p class="form-message <?= h($tipePesan) ?>" role="status"><?= h($pesan) ?></p>
            <?php endif; ?>

            <dialog class="mutation-dialog" id="category-dialog" aria-labelledby="category-dialog-title">
                <div class="dialog-heading">
                    <h2 id="category-dialog-title"><?= $formAction === 'update' ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
                    <button class="dialog-close" type="button" data-close-category aria-label="Tutup popup">&times;</button>
                </div>
                <form class="mutation-form" method="post" action="kategori.PHP">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="<?= h($formAction) ?>">
                    <input type="hidden" name="id_kategori" value="<?= $formId ? (int)$formId : '' ?>">
                    <label class="content-field">Nama Kategori *
                        <input type="text" name="nama_kategori" maxlength="50" value="<?= h($namaKategori) ?>" required>
                    </label>
                    <div class="mutation-actions">
                        <button class="mutation-save-button" type="submit"><?= $formAction === 'update' ? 'Simpan Perubahan' : 'Simpan Kategori' ?></button>
                        <button class="secondary-button" type="button" data-close-category>Batal</button>
                    </div>
                </form>
            </dialog>

            <dialog class="mutation-dialog delete-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
                <div class="dialog-heading">
                    <h2 id="delete-dialog-title">Hapus Kategori</h2>
                    <button class="dialog-close" type="button" data-close-delete aria-label="Tutup popup">&times;</button>
                </div>
                <p id="delete-category-message">Yakin ingin menghapus kategori ini?</p>
                <form method="post" action="kategori.PHP" class="dialog-actions">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_kategori" id="delete-category-id" value="">
                    <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                    <button class="secondary-button" type="button" data-close-delete>Batal</button>
                </form>
            </dialog>

            <section class="history-panel" aria-labelledby="category-list-title">
                <div class="history-heading">
                    <h2 id="category-list-title">Daftar Kategori</h2>
                    <button class="mutation-save-button" type="button" id="open-create-dialog">+ Tambah Kategori</button>
                </div>
                <div class="table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col">NO</th>
                                <th scope="col">NAMA KATEGORI</th>
                                <th scope="col">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kategoriList as $index => $kategori): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= h($kategori['nama_kategori']) ?></td>
                                    <td>
                                        <div class="history-actions">
                                            <button class="table-button" type="button"
                                                data-edit-category
                                                data-id="<?= (int)$kategori['id_kategori'] ?>"
                                                data-name="<?= h($kategori['nama_kategori']) ?>">Edit</button>
                                            <button class="table-button" type="button"
                                                data-delete-category
                                                data-id="<?= (int)$kategori['id_kategori'] ?>"
                                                data-name="<?= h($kategori['nama_kategori']) ?>">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($error === '' && count($kategoriList) === 0): ?>
                                <tr><td class="empty-history" colspan="3">Belum ada kategori. Tambahkan kategori sebelum mencatat barang.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
    <script>
        const categoryDialog = document.getElementById('category-dialog');
        const deleteDialog = document.getElementById('delete-dialog');
        const categoryForm = categoryDialog.querySelector('form');

        function openCategoryDialog(mode, data) {
            const fields = categoryForm.elements;
            categoryForm.reset();
            fields.namedItem('action').value = mode;
            fields.namedItem('id_kategori').value = data ? data.id : '';
            fields.namedItem('nama_kategori').value = data ? data.name : '';
            document.getElementById('category-dialog-title').textContent =
                mode === 'update' ? 'Edit Kategori' : 'Tambah Kategori';
            categoryForm.querySelector('[type="submit"]').textContent =
                mode === 'update' ? 'Simpan Perubahan' : 'Simpan Kategori';
            categoryDialog.showModal();
        }

        document.getElementById('open-create-dialog').addEventListener('click', function () {
            openCategoryDialog('create', null);
        });

        document.querySelectorAll('[data-edit-category]').forEach(function (button) {
            button.addEventListener('click', function () {
                openCategoryDialog('update', {
                    id: button.dataset.id,
                    name: button.dataset.name
                });
            });
        });

        document.querySelectorAll('[data-delete-category]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('delete-category-id').value = button.dataset.id;
                document.getElementById('delete-category-message').textContent =
                    'Hapus kategori "' + button.dataset.name + '"?';
                deleteDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-category]').forEach(function (button) {
            button.addEventListener('click', function () {
                categoryDialog.close();
            });
        });

        document.querySelectorAll('[data-close-delete]').forEach(function (button) {
            button.addEventListener('click', function () {
                deleteDialog.close();
            });
        });

        [categoryDialog, deleteDialog].forEach(function (dialog) {
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        });

        <?php if ($formOpen): ?>
            categoryDialog.showModal();
        <?php endif; ?>
    </script>
</body>
</html>
