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

$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'kategori';
$headerSearchAction = 'kategori.php';
$headerSearchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

$pesan = '';
$tipePesan = 'success';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$formNama = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $id = (int)($_POST['id_kategori'] ?? 0);
    $nama = trim((string)($_POST['nama_kategori'] ?? ''));

    if ($action === 'delete') {
        $cek = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_kategori = $id");
        if (mysqli_num_rows($cek) > 0) {
            $pesan = 'Kategori masih digunakan oleh barang dan tidak dapat dihapus.';
            $tipePesan = 'error';
        } else {
            mysqli_query($koneksi, "DELETE FROM kategori WHERE id_kategori = $id");
            $pesan = 'Kategori berhasil dihapus.';
            $tipePesan = 'success';
        }
    } elseif ($action === 'create' || $action === 'update') {
        $formNama = $nama;
        $namaDb = mysqli_real_escape_string($koneksi, $nama);
        if ($nama === '') {
            $pesan = 'Nama kategori wajib diisi.';
            $tipePesan = 'error';
            $editId = $action === 'update' ? $id : 0;
        } elseif (strlen($nama) > 50) {
            $pesan = 'Nama kategori maksimal 50 karakter.';
            $tipePesan = 'error';
            $editId = $action === 'update' ? $id : 0;
        } else {
            $queryCek = "SELECT * FROM kategori WHERE LOWER(nama_kategori) = LOWER('$namaDb')";
            if ($action === 'update') {
                $queryCek .= " AND id_kategori != $id";
            }
            $cek = mysqli_query($koneksi, $queryCek);
            if (mysqli_num_rows($cek) > 0) {
                $pesan = 'Nama kategori sudah ada. Gunakan nama lain.';
                $tipePesan = 'error';
                $editId = $action === 'update' ? $id : 0;
            } elseif ($action === 'create') {
                mysqli_query($koneksi, "INSERT INTO kategori (nama_kategori) VALUES ('$namaDb')");
                $pesan = 'Kategori berhasil ditambahkan.';
                $tipePesan = 'success';
                $formNama = '';
            } else {
                mysqli_query($koneksi, "UPDATE kategori SET nama_kategori = '$namaDb' WHERE id_kategori = $id");
                $pesan = 'Kategori berhasil diperbarui.';
                $tipePesan = 'success';
                $formNama = '';
                $editId = 0;
            }
        }
    }
}

if ($editId > 0) {
    $queryEdit = mysqli_query($koneksi, "SELECT nama_kategori FROM kategori WHERE id_kategori = $editId");
    $dataEdit = mysqli_fetch_assoc($queryEdit);
    if ($dataEdit) {
        $formNama = $dataEdit['nama_kategori'];
    } else {
        $editId = 0;
    }
}

$q = mysqli_real_escape_string($koneksi, $headerSearchQuery);
$whereSql = $q !== '' ? " WHERE k.nama_kategori LIKE '%$q%'" : '';
$queryKategori = mysqli_query($koneksi, "SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_barang) AS jumlah_barang
    FROM kategori k
    LEFT JOIN barang b ON b.id_kategori = k.id_kategori
    $whereSql
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY k.nama_kategori");
$daftarKategori = [];
while ($data = mysqli_fetch_assoc($queryKategori)) {
    $daftarKategori[] = $data;
}
$totalKategori = count($daftarKategori);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori | Stok &amp; Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
    <style>
        .kategori-toolbar { display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; margin-bottom: 14px; }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group label { font-size: 0.85rem; font-weight: 600; color: #1e293b; }
        .filter-group input[type="text"] { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: #fff; min-width: 200px; }
        .filter-actions { display: flex; gap: 10px; align-items: center; margin-left: auto; }
        .field-hint { display: block; margin-top: 4px; font-size: 0.78rem; color: #64748b; }
        .form-layout-grid { display: grid; grid-template-columns: 1fr 280px; gap: 24px; align-items: start; }
        @media (max-width: 900px) { .form-layout-grid { grid-template-columns: 1fr; } }
        .form-card, .info-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 24px; }
        .info-card h3 { margin-top: 0; font-size: 1rem; color: #1e293b; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 12px; }
        .info-card ul { margin: 0; padding-left: 18px; font-size: 0.85rem; color: #475569; line-height: 1.5; }
        .info-card li { margin-bottom: 8px; }
        .form-actions-bar { display: flex; gap: 12px; margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 16px; }
        .history-actions { display: flex; gap: 8px; }
        .table-footer-meta { margin-top: 12px; font-size: 0.85rem; color: #475569; }
    </style>
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>
    <main class="content">
        <div class="page-header">
            <h1>Kategori Barang</h1>
            <div class="breadcrumb">Beranda &gt; <span>Kategori</span></div>
        </div>

        <?php if ($pesan !== ''): ?>
            <p class="form-message <?= h($tipePesan); ?>" role="status"><?= h($pesan); ?></p>
        <?php endif; ?>

        <div class="form-layout-grid">
            <div class="form-card">
                <form method="post" action="kategori.php">
                    <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create'; ?>">
                    <input type="hidden" name="id_kategori" value="<?= $editId > 0 ? $editId : ''; ?>">

                    <label class="content-field">Nama Kategori *
                        <input type="text" name="nama_kategori" maxlength="50"
                            value="<?= h($formNama); ?>" placeholder="Contoh: Bahan Pokok" required>
                        <small class="field-hint">Maksimal 50 karakter</small>
                    </label>

                    <div class="form-actions-bar">
                        <button class="mutation-save-button" type="submit"><?= $editId > 0 ? 'Simpan Perubahan' : 'Simpan'; ?></button>
                        <a class="secondary-button" href="kategori.php" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Batal</a>
                    </div>
                </form>
            </div>

            <div class="info-card">
                <h3>Ketentuan Pengisian</h3>
                <ul>
                    <li>Tanda * wajib diisi.</li>
                    <li>Kategori yang masih dipakai barang tidak dapat dihapus.</li>
                    <li>Nama kategori bersifat unik dan tidak boleh sama persis.</li>
                    <li>Klik Edit pada tabel untuk mengubah nama kategori.</li>
                </ul>
            </div>
        </div>

        <section class="history-panel" aria-labelledby="kategori-list-title">
            <div class="history-heading">
                <h2 id="kategori-list-title">Daftar Kategori</h2>
            </div>
            <form class="kategori-toolbar" method="get" action="kategori.php">
                <div class="filter-group">
                    <label for="filter-kategori-cari">Cari Kategori</label>
                    <input type="text" id="filter-kategori-cari" name="q" value="<?= h($headerSearchQuery); ?>" placeholder="Cari nama kategori...">
                </div>
                <div class="filter-actions">
                    <button class="secondary-button" type="submit">Cari</button>
                    <a class="mutation-save-button btn-tambah" href="kategori.php?action=create" style="text-decoration:none; display:inline-flex; align-items:center;">+ Tambah</a>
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
                        <?php foreach ($daftarKategori as $index => $kategori): ?>
                            <tr>
                                <td><?= $index + 1; ?></td>
                                <td><?= h($kategori['nama_kategori']); ?></td>
                                <td style="text-align:center;"><?= (int)$kategori['jumlah_barang']; ?></td>
                                <td>
                                    <div class="history-actions">
                                        <a class="table-button" href="kategori.php?edit=<?= (int)$kategori['id_kategori']; ?>" style="text-decoration:none; display:inline-flex; align-items:center;">Edit</a>
                                        <button class="table-button" type="button"
                                            data-delete-kategori
                                            data-id="<?= (int)$kategori['id_kategori']; ?>"
                                            data-nama="<?= h($kategori['nama_kategori']); ?>"
                                            data-jumlah="<?= (int)$kategori['jumlah_barang']; ?>">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($totalKategori === 0): ?>
                            <tr>
                                <td class="empty-history" colspan="4">
                                    <?= $headerSearchQuery !== '' ? 'Kategori tidak ditemukan.' : 'Belum ada data kategori.'; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-footer-meta">
                <span>Menampilkan <?= $totalKategori; ?> kategori</span>
            </div>
        </section>

        <dialog class="mutation-dialog delete-dialog" id="delete-kategori-dialog" aria-labelledby="delete-kat-title">
            <div class="dialog-heading">
                <h2 id="delete-kat-title">Hapus Kategori</h2>
                <button class="dialog-close" type="button" data-close-del-kat aria-label="Tutup popup">&times;</button>
            </div>
            <p id="delete-kat-message">Yakin ingin menghapus kategori ini?</p>
            <form method="post" action="kategori.php" class="dialog-actions">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id_kategori" id="delete-kat-id" value="">
                <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                <button class="secondary-button" type="button" data-close-del-kat>Batal</button>
            </form>
        </dialog>
    </main>
    </div>

    <script>
        const deleteKatDialog = document.getElementById('delete-kategori-dialog');

        if (deleteKatDialog) {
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
        }
    </script>
</body>
</html>
