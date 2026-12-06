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

$activePage = 'kategori';
$headerSearchAction = 'barang.php';
$headerSearchQuery = '';

$searchKategori = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$perPage = 6;
$page = max(1, (int)(filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1));
$totalRows = 0;
$totalPages = 1;

$formAction = 'create';
$formId = null;
$namaKategoriInput = '';
$dataKategori = [];
$error = '';

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== null && $editId !== false && $editId > 0) {
    $formAction = 'update';
    $formId = $editId;
}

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
                throw new RuntimeException('Data kategori tidak valid.');
            }

            // Cek apakah kategori masih dipakai barang
            $stmtCek = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE id_kategori = :id_kategori');
            $stmtCek->execute(['id_kategori' => $id]);
            if ((int)$stmtCek->fetchColumn() > 0) {
                throw new RuntimeException('Kategori yang masih dipakai barang tidak dapat dihapus.');
            }

            $stmtDel = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = :id_kategori');
            $stmtDel->execute(['id_kategori' => $id]);
            if ($stmtDel->rowCount() === 0) {
                throw new RuntimeException('Kategori tidak ditemukan atau sudah dihapus.');
            }

            $_SESSION['flash_message'] = 'Kategori berhasil dihapus.';
            $_SESSION['flash_type'] = 'success';
            header('Location: kategori.php');
            exit;
        }

        if ($action !== 'create' && $action !== 'update') {
            throw new RuntimeException('Aksi kategori tidak dikenal.');
        }

        $formAction = $action;
        $formId = ($action === 'update' && $id) ? $id : null;
        $namaKategoriInput = is_string($_POST['nama_kategori'] ?? null) ? trim($_POST['nama_kategori']) : '';

        // Validasi sesuai basis data VARCHAR(50)
        if ($namaKategoriInput === '' || mb_strlen($namaKategoriInput) > 50) {
            throw new RuntimeException('Nama kategori wajib diisi dan maksimal 50 karakter.');
        }

        // Cek duplikasi nama kategori
        if ($action === 'create') {
            $stmtDup = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE LOWER(nama_kategori) = LOWER(:nama)');
            $stmtDup->execute(['nama' => $namaKategoriInput]);
            if ((int)$stmtDup->fetchColumn() > 0) {
                throw new RuntimeException('Nama kategori sudah ada.');
            }

            $stmtIns = $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (:nama_kategori)');
            $stmtIns->execute(['nama_kategori' => $namaKategoriInput]);
            $_SESSION['flash_message'] = 'Kategori berhasil ditambahkan.';
        } else {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('ID kategori tidak valid.');
            }

            $stmtDup = $pdo->prepare(
                'SELECT COUNT(*) FROM kategori WHERE LOWER(nama_kategori) = LOWER(:nama) AND id_kategori <> :id'
            );
            $stmtDup->execute(['nama' => $namaKategoriInput, 'id' => $id]);
            if ((int)$stmtDup->fetchColumn() > 0) {
                throw new RuntimeException('Nama kategori sudah digunakan kategori lain.');
            }

            $stmtUpd = $pdo->prepare('UPDATE kategori SET nama_kategori = :nama_kategori WHERE id_kategori = :id');
            $stmtUpd->execute(['nama_kategori' => $namaKategoriInput, 'id' => $id]);
            $_SESSION['flash_message'] = 'Kategori berhasil diperbarui.';
        }

        $_SESSION['flash_type'] = 'success';
        header('Location: kategori.php');
        exit;
    }

    if ($formAction === 'update' && $formId !== null) {
        $stmtEdit = $pdo->prepare('SELECT id_kategori, nama_kategori FROM kategori WHERE id_kategori = :id');
        $stmtEdit->execute(['id' => $formId]);
        $rowEdit = $stmtEdit->fetch();
        if ($rowEdit) {
            $namaKategoriInput = $rowEdit['nama_kategori'];
        } else {
            $formAction = 'create';
            $formId = null;
            $pesan = 'Kategori yang dipilih tidak ditemukan.';
            $tipePesan = 'error';
        }
    }

    // Filter pencarian kategori
    $whereSql = '';
    $params = [];
    if ($searchKategori !== '') {
        $whereSql = ' WHERE k.nama_kategori LIKE :q';
        $params['q'] = '%' . $searchKategori . '%';
    }

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM kategori k' . $whereSql);
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $sql = 'SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_barang) AS jumlah_barang
            FROM kategori k
            LEFT JOIN barang b ON b.id_kategori = k.id_kategori'
        . $whereSql
        . ' GROUP BY k.id_kategori, k.nama_kategori
            ORDER BY k.id_kategori ASC
            LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $dataKategori = $stmt->fetchAll();
} catch (PDOException $exception) {
    $error = 'Tidak dapat mengakses database kategori.';
    error_log($exception->getMessage());
} catch (RuntimeException $exception) {
    $pesan = $exception->getMessage();
    $tipePesan = 'error';
}

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function buildKategoriPageUrl(int $targetPage, string $q): string
{
    $params = ['page' => $targetPage];
    if ($q !== '') {
        $params['q'] = $q;
    }
    return 'kategori.php?' . http_build_query($params);
}

$startItem = $totalRows > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endItem = min($totalRows, $page * $perPage);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Barang | Stok &amp; Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime(__DIR__ . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
    <style>
        .kategori-layout {
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 20px;
            align-items: start;
        }
        @media (max-width: 900px) {
            .kategori-layout {
                grid-template-columns: 1fr;
            }
        }
        .kategori-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
            margin-bottom: 14px;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .filter-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #1e293b;
        }
        .filter-group input[type="text"] {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.9rem;
            background: #fff;
            min-width: 200px;
        }
        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-left: auto;
        }
        .kategori-form-card {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 18px;
        }
        .kategori-form-card h2 {
            margin-top: 0;
            font-size: 1.05rem;
        }
        .field-hint {
            display: block;
            margin-top: 4px;
            font-size: 0.78rem;
            color: #64748b;
        }
        .kategori-note-box {
            margin: 16px 0;
            padding: 14px;
            border: 1px dashed #94a3b8;
            border-radius: 8px;
            background: #f8fafc;
            text-align: center;
            font-size: 0.85rem;
            color: #475569;
        }
        .kategori-form-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .table-footer-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
            font-size: 0.85rem;
            color: #475569;
        }
        .pagination-links {
            display: flex;
            gap: 4px;
        }
        .pagination-links a {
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
    </style>
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>

        <main class="content">
            <div class="page-header">
                <h1>Kategori Barang</h1>
                <div class="breadcrumb">Beranda &gt; <span>Kategori</span></div>
            </div>

            <?php if ($error !== ''): ?>
                <p class="form-message error" role="alert"><?= h($error) ?></p>
            <?php endif; ?>
            <?php if ($pesan !== ''): ?>
                <p class="form-message <?= h($tipePesan) ?>" role="status"><?= h($pesan) ?></p>
            <?php endif; ?>

            <div class="kategori-layout">
                <!-- Kolom Kiri: Tabel Kategori -->
                <section class="history-panel" aria-labelledby="kategori-list-title">
                    <form class="kategori-toolbar" method="get" action="kategori.php">
                        <div class="filter-group">
                            <label for="filter-kategori-cari">Cari Kategori</label>
                            <input type="text" id="filter-kategori-cari" name="q" value="<?= h($searchKategori) ?>" placeholder="Cari nama kategori...">
                        </div>
                        <div class="filter-actions">
                            <button class="secondary-button" type="submit">Cari</button>
                            <button class="mutation-save-button btn-tambah" type="button" id="reset-kategori-form">+ Tambah</button>
                        </div>
                    </form>

                    <div class="table-wrap">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">Nama Kategori</th>
                                    <th scope="col">Jumlah Barang</th>
                                    <th scope="col">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dataKategori as $index => $kat): ?>
                                    <tr>
                                        <td><?= $startItem + $index ?></td>
                                        <td><?= h($kat['nama_kategori']) ?></td>
                                        <td style="text-align:center;"><?= (int)$kat['jumlah_barang'] ?></td>
                                        <td>
                                            <div class="history-actions">
                                                <button class="table-button" type="button"
                                                    data-edit-kategori
                                                    data-id="<?= (int)$kat['id_kategori'] ?>"
                                                    data-nama="<?= h($kat['nama_kategori']) ?>">Edit</button>
                                                <button class="table-button" type="button"
                                                    data-delete-kategori
                                                    data-id="<?= (int)$kat['id_kategori'] ?>"
                                                    data-nama="<?= h($kat['nama_kategori']) ?>"
                                                    data-jumlah="<?= (int)$kat['jumlah_barang'] ?>">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$error && count($dataKategori) === 0): ?>
                                    <tr>
                                        <td class="empty-history" colspan="4">
                                            <?= $searchKategori !== '' ? 'Kategori tidak ditemukan.' : 'Belum ada data kategori.' ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="table-footer-meta">
                        <span>Menampilkan <?= $startItem ?>-<?= $endItem ?> dari <?= $totalRows ?> kategori</span>
                        <?php if ($totalPages > 1): ?>
                            <nav class="pagination-links" aria-label="Navigasi halaman kategori">
                                <a class="<?= $page <= 1 ? 'disabled' : '' ?>" href="<?= h(buildKategoriPageUrl(max(1, $page - 1), $searchKategori)) ?>">&lt;</a>
                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <a class="<?= $p === $page ? 'active' : '' ?>" href="<?= h(buildKategoriPageUrl($p, $searchKategori)) ?>"><?= $p ?></a>
                                <?php endfor; ?>
                                <a class="<?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= h(buildKategoriPageUrl(min($totalPages, $page + 1), $searchKategori)) ?>">&gt;</a>
                            </nav>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Kolom Kanan: Form Tambah / Ubah Kategori -->
                <aside class="kategori-form-card" aria-labelledby="kategori-form-title">
                    <h2 id="kategori-form-title">Form Tambah / Ubah Kategori</h2>
                    <form method="post" action="kategori.php" id="kategori-form">
                        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                        <input type="hidden" name="action" id="kategori-action" value="<?= h($formAction) ?>">
                        <input type="hidden" name="id_kategori" id="kategori-id" value="<?= $formId ? (int)$formId : '' ?>">

                        <label class="content-field">Nama Kategori *
                            <input type="text" name="nama_kategori" id="kategori-nama" maxlength="50"
                                   value="<?= h($namaKategoriInput) ?>"
                                   placeholder="Contoh: Bahan Pokok" required>
                            <small class="field-hint">Maksimal 50 karakter</small>
                        </label>

                        <div class="kategori-note-box">
                            Kategori yang masih dipakai barang tidak dapat dihapus.
                        </div>

                        <div class="kategori-form-actions">
                            <button class="mutation-save-button" type="submit">Simpan</button>
                            <button class="secondary-button" type="button" id="cancel-kategori-form">Batal</button>
                        </div>
                    </form>
                </aside>
            </div>

            <!-- Dialog Konfirmasi Hapus Kategori -->
            <dialog class="mutation-dialog delete-dialog" id="delete-kategori-dialog" aria-labelledby="delete-kat-title">
                <div class="dialog-heading">
                    <h2 id="delete-kat-title">Hapus Kategori</h2>
                    <button class="dialog-close" type="button" data-close-del-kat aria-label="Tutup popup">&times;</button>
                </div>
                <p id="delete-kat-message">Yakin ingin menghapus kategori ini?</p>
                <form method="post" action="kategori.php" class="dialog-actions">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_kategori" id="delete-kat-id" value="">
                    <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                    <button class="secondary-button" type="button" data-close-del-kat>Batal</button>
                </form>
            </dialog>
        </main>
    </div>

    <script>
        const actionInput = document.getElementById('kategori-action');
        const idInput = document.getElementById('kategori-id');
        const namaInput = document.getElementById('kategori-nama');
        const deleteKatDialog = document.getElementById('delete-kategori-dialog');

        function resetFormToCreate() {
            actionInput.value = 'create';
            idInput.value = '';
            namaInput.value = '';
            namaInput.focus();
        }

        document.getElementById('reset-kategori-form').addEventListener('click', resetFormToCreate);
        document.getElementById('cancel-kategori-form').addEventListener('click', resetFormToCreate);

        document.querySelectorAll('[data-edit-kategori]').forEach(function (button) {
            button.addEventListener('click', function () {
                actionInput.value = 'update';
                idInput.value = button.dataset.id;
                namaInput.value = button.dataset.nama;
                namaInput.focus();
            });
        });

        document.querySelectorAll('[data-delete-kategori]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('delete-kat-id').value = button.dataset.id;
                document.getElementById('delete-kat-message').textContent =
                    'Hapus kategori "' + button.dataset.nama + '"?';
                deleteKatDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-del-kat]').forEach(function (button) {
            button.addEventListener('click', function () {
                deleteKatDialog.close();
            });
        });

        deleteKatDialog.addEventListener('click', function (event) {
            if (event.target === deleteKatDialog) {
                deleteKatDialog.close();
            }
        });
    </script>
</body>
</html>
