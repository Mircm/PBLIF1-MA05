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
$activePage = 'mutasi';
$headerSearchAction = 'mutasi.php';
$searchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$headerSearchQuery = $searchQuery;

$filterNama = is_string($_GET['nama'] ?? null) ? trim($_GET['nama']) : '';
$filterJenis = $_GET['jenis'] ?? '';
$tanggalMulai = $_GET['tanggal_mulai'] ?? '';
$tanggalSelesai = $_GET['tanggal_selesai'] ?? '';
$filterError = '';

$isValidDate = static function (string $date): bool {
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsedDate !== false && $parsedDate->format('Y-m-d') === $date;
};

if ($filterJenis !== '' && !in_array($filterJenis, ['Masuk', 'Keluar'], true)) {
    $filterError = 'Filter jenis mutasi tidak valid.';
    $filterJenis = '';
}
if ($tanggalMulai !== '' && !$isValidDate($tanggalMulai)) {
    $filterError = 'Format tanggal filter tidak valid.';
    $tanggalMulai = '';
}
if ($tanggalSelesai !== '' && !$isValidDate($tanggalSelesai)) {
    $filterError = 'Format tanggal filter tidak valid.';
    $tanggalSelesai = '';
}
if ($tanggalMulai !== '' && $tanggalSelesai !== '' && $tanggalMulai > $tanggalSelesai) {
    $filterError = 'Tanggal mulai tidak boleh melewati tanggal selesai.';
    $tanggalMulai = '';
    $tanggalSelesai = '';
}

$headerSearchParams = [];
if ($filterNama !== '') {
    $headerSearchParams['nama'] = $filterNama;
}
if ($filterJenis !== '') {
    $headerSearchParams['jenis'] = $filterJenis;
}
if ($tanggalMulai !== '') {
    $headerSearchParams['tanggal_mulai'] = $tanggalMulai;
}
if ($tanggalSelesai !== '') {
    $headerSearchParams['tanggal_selesai'] = $tanggalSelesai;
}

$pesan = '';
$tipePesan = 'success';
if (isset($_SESSION['flash_message'])) {
    $pesan = (string)$_SESSION['flash_message'];
    $tipePesan = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
}

$form = [
    'id_barang' => '',
    'jenis' => 'Masuk',
    'jumlah' => '',
    'tanggal' => date('Y-m-d'),
    'keterangan' => '',
];
$formAction = 'create';
$formId = null;
$formOpen = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $idMutasi = (int)($_POST['id_mutasi'] ?? 0);

    if ($action === 'delete') {
        $queryMutasi = mysqli_query($koneksi, "SELECT * FROM mutasi_stok WHERE id_mutasi = $idMutasi");
        $mutasiHapus = mysqli_fetch_assoc($queryMutasi);
        if (!$mutasiHapus) {
            $pesan = 'Data mutasi tidak ditemukan atau sudah dihapus.';
            $tipePesan = 'error';
        } else {
            $idBarang = (int)$mutasiHapus['id_barang'];
            $queryBarang = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = $idBarang");
            $barang = mysqli_fetch_assoc($queryBarang);
            $efekAwal = $mutasiHapus['jenis'] === 'Masuk' ? (int)$mutasiHapus['jumlah'] : -(int)$mutasiHapus['jumlah'];
            $stokBaru = (int)$barang['stok'] - $efekAwal;
            if ($stokBaru < 0) {
                $pesan = 'Mutasi tidak dapat dihapus karena stok akan menjadi negatif.';
                $tipePesan = 'error';
            } else {
                mysqli_query($koneksi, "UPDATE barang SET stok = $stokBaru WHERE id_barang = $idBarang");
                mysqli_query($koneksi, "DELETE FROM mutasi_stok WHERE id_mutasi = $idMutasi");
                $_SESSION['flash_message'] = 'Riwayat mutasi berhasil dihapus.';
                $_SESSION['flash_type'] = 'success';
                header('Location: mutasi.php');
                exit;
            }
        }
    } elseif ($action === 'create' || $action === 'update') {
        $formAction = $action;
        $formId = ($action === 'update' && $idMutasi > 0) ? $idMutasi : null;
        $form['id_barang'] = (string)($_POST['id_barang'] ?? '');
        $form['jenis'] = is_string($_POST['jenis'] ?? null) ? $_POST['jenis'] : '';
        $form['jumlah'] = trim((string)($_POST['jumlah'] ?? ''));
        $form['tanggal'] = (string)($_POST['tanggal'] ?? '');
        $form['keterangan'] = trim((string)($_POST['keterangan'] ?? ''));
        $formOpen = true;

        $idBarang = (int)$form['id_barang'];
        $jumlah = (int)$form['jumlah'];
        if (
            $idBarang < 1
            || !in_array($form['jenis'], ['Masuk', 'Keluar'], true)
            || $jumlah < 1
            || !$isValidDate($form['tanggal'])
            || strlen($form['keterangan']) > 150
        ) {
            $pesan = 'Pilih barang, isi jenis, jumlah lebih dari 0, tanggal, dan keterangan maksimal 150 karakter.';
            $tipePesan = 'error';
        } else {
            $idKategori = 0;
            $queryBarang = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = $idBarang");
            $barang = mysqli_fetch_assoc($queryBarang);
            if (!$barang) {
                $pesan = 'Barang yang dipilih tidak ditemukan.';
                $tipePesan = 'error';
            } elseif ($action === 'create') {
                $selisih = $form['jenis'] === 'Masuk' ? $jumlah : -$jumlah;
                $stokBaru = (int)$barang['stok'] + $selisih;
                if ($stokBaru < 0) {
                    $pesan = 'Stok tidak mencukupi. Sisa stok saat ini ' . (int)$barang['stok'] . '.';
                    $tipePesan = 'error';
                } else {
                    $tanggalDb = mysqli_real_escape_string($koneksi, $form['tanggal']);
                    $keteranganDb = mysqli_real_escape_string($koneksi, $form['keterangan']);
                    $jenisDb = mysqli_real_escape_string($koneksi, $form['jenis']);
                    mysqli_query($koneksi, "INSERT INTO mutasi_stok (id_barang, jenis, jumlah, tanggal, keterangan)
                        VALUES ($idBarang, '$jenisDb', $jumlah, '$tanggalDb', '$keteranganDb')");
                    mysqli_query($koneksi, "UPDATE barang SET stok = $stokBaru WHERE id_barang = $idBarang");
                    $_SESSION['flash_message'] = 'Mutasi stok berhasil dicatat.';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: mutasi.php');
                    exit;
                }
            } else {
                $queryLama = mysqli_query($koneksi, "SELECT * FROM mutasi_stok WHERE id_mutasi = $formId");
                $mutasiLama = mysqli_fetch_assoc($queryLama);
                if (!$mutasiLama) {
                    $pesan = 'Data mutasi yang akan diubah tidak ditemukan.';
                    $tipePesan = 'error';
                } else {
                    $idBarangLama = (int)$mutasiLama['id_barang'];
                    $queryBarangLama = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = $idBarangLama");
                    $barangLama = mysqli_fetch_assoc($queryBarangLama);
                    $efekLama = $mutasiLama['jenis'] === 'Masuk' ? (int)$mutasiLama['jumlah'] : -(int)$mutasiLama['jumlah'];
                    $stokRevert = (int)$barangLama['stok'] - $efekLama;

                    if ($stokRevert < 0) {
                        $pesan = 'Mutasi tidak dapat diubah karena stok lama tidak mencukupi.';
                        $tipePesan = 'error';
                    } else {
                        $efekBaru = $form['jenis'] === 'Masuk' ? $jumlah : -$jumlah;
                        if ($idBarang === $idBarangLama) {
                            $stokBaru = $stokRevert + $efekBaru;
                            if ($stokBaru < 0) {
                                $pesan = 'Stok tidak mencukupi. Sisa stok saat ini ' . (int)$barang['stok'] . '.';
                                $tipePesan = 'error';
                            } else {
                                $tanggalDb = mysqli_real_escape_string($koneksi, $form['tanggal']);
                                $keteranganDb = mysqli_real_escape_string($koneksi, $form['keterangan']);
                                $jenisDb = mysqli_real_escape_string($koneksi, $form['jenis']);
                                mysqli_query($koneksi, "UPDATE barang SET stok = $stokBaru WHERE id_barang = $idBarang");
                                mysqli_query($koneksi, "UPDATE mutasi_stok SET
                                    id_barang = $idBarang,
                                    jenis = '$jenisDb',
                                    jumlah = $jumlah,
                                    tanggal = '$tanggalDb',
                                    keterangan = '$keteranganDb'
                                    WHERE id_mutasi = $formId");
                                $_SESSION['flash_message'] = 'Mutasi stok berhasil diperbarui.';
                                $_SESSION['flash_type'] = 'success';
                                header('Location: mutasi.php');
                                exit;
                            }
                        } else {
                            $queryBarangBaru = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = $idBarang");
                            $barangBaru = mysqli_fetch_assoc($queryBarangBaru);
                            $stokBaruBarang = (int)$barangBaru['stok'] + $efekBaru;
                            if ($stokBaruBarang < 0) {
                                $pesan = 'Stok barang baru tidak mencukupi.';
                                $tipePesan = 'error';
                            } else {
                                $tanggalDb = mysqli_real_escape_string($koneksi, $form['tanggal']);
                                $keteranganDb = mysqli_real_escape_string($koneksi, $form['keterangan']);
                                $jenisDb = mysqli_real_escape_string($koneksi, $form['jenis']);
                                mysqli_query($koneksi, "UPDATE barang SET stok = $stokRevert WHERE id_barang = $idBarangLama");
                                mysqli_query($koneksi, "UPDATE barang SET stok = $stokBaruBarang WHERE id_barang = $idBarang");
                                mysqli_query($koneksi, "UPDATE mutasi_stok SET
                                    id_barang = $idBarang,
                                    jenis = '$jenisDb',
                                    jumlah = $jumlah,
                                    tanggal = '$tanggalDb',
                                    keterangan = '$keteranganDb'
                                    WHERE id_mutasi = $formId");
                                $_SESSION['flash_message'] = 'Mutasi stok berhasil diperbarui.';
                                $_SESSION['flash_type'] = 'success';
                                header('Location: mutasi.php');
                                exit;
                            }
                        }
                    }
                }
            }
        }
    }
}

$barangOptions = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori
    FROM barang b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    ORDER BY b.nama_barang");
$adaBarang = mysqli_num_rows($barangOptions) > 0;

$where = [];
if ($searchQuery !== '') {
    $qDb = mysqli_real_escape_string($koneksi, $searchQuery);
    $where[] = "(b.nama_barang LIKE '%$qDb%' OR m.keterangan LIKE '%$qDb%')";
}
if ($filterNama !== '') {
    $namaDb = mysqli_real_escape_string($koneksi, $filterNama);
    $where[] = "b.nama_barang LIKE '%$namaDb%'";
}
if ($filterJenis !== '') {
    $jenisFilterDb = mysqli_real_escape_string($koneksi, $filterJenis);
    $where[] = "m.jenis = '$jenisFilterDb'";
}
if ($tanggalMulai !== '') {
    $mulaiDb = mysqli_real_escape_string($koneksi, $tanggalMulai);
    $where[] = "m.tanggal >= '$mulaiDb'";
}
if ($tanggalSelesai !== '') {
    $selesaiDb = mysqli_real_escape_string($koneksi, $tanggalSelesai);
    $where[] = "m.tanggal <= '$selesaiDb'";
}
$whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';
$queryRiwayat = mysqli_query($koneksi, "SELECT m.*, b.nama_barang
    FROM mutasi_stok m
    INNER JOIN barang b ON b.id_barang = m.id_barang
    $whereSql
    ORDER BY m.tanggal DESC, m.id_mutasi DESC");
$riwayatMutasi = [];
while ($data = mysqli_fetch_assoc($queryRiwayat)) {
    $riwayatMutasi[] = $data;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mutasi Stok | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>
        <main class="content">
            <div class="page-header">
                <h1>Mutasi Stok</h1>
                <div class="breadcrumb">Beranda &gt; <span>Mutasi Stok</span></div>
            </div>

            <?php if ($filterError !== ''): ?>
                <p class="form-message error" role="alert"><?= h($filterError); ?></p>
            <?php endif; ?>
            <?php if (!$adaBarang): ?>
                <p class="form-message success" role="status">Tambahkan <a href="barang.php">barang</a> terlebih dahulu sebelum mencatat mutasi.</p>
            <?php endif; ?>
            <?php if ($pesan !== ''): ?>
                <p class="form-message <?= h($tipePesan); ?>" role="status"><?= h($pesan); ?></p>
            <?php endif; ?>

            <dialog class="mutation-dialog" id="mutation-dialog" aria-labelledby="mutation-dialog-title">
                <div class="dialog-heading">
                    <h2 id="mutation-dialog-title"><?= $formAction === 'update' ? 'Edit Mutasi Stok' : 'Catat Mutasi Stok'; ?></h2>
                    <button class="dialog-close" type="button" data-close-mutation aria-label="Tutup popup">&times;</button>
                </div>
                <form class="mutation-form" method="post" action="mutasi.php">
                    <input type="hidden" name="action" value="<?= h($formAction); ?>">
                    <input type="hidden" name="id_mutasi" value="<?= $formId ? (int)$formId : ''; ?>">

                    <label class="content-field">Nama Barang *
                        <select name="id_barang" required>
                            <option value="">Pilih barang</option>
                            <?php while ($barangOption = mysqli_fetch_assoc($barangOptions)): ?>
                                <option value="<?= (int)$barangOption['id_barang']; ?>" <?= (string)$barangOption['id_barang'] === $form['id_barang'] ? 'selected' : ''; ?>>
                                    <?= h($barangOption['nama_barang']); ?> (<?= h($barangOption['nama_kategori']); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </label>
                    <fieldset class="content-field mutation-type-field">
                        <legend>Jenis *</legend>
                        <div class="mutation-type-options">
                            <label><input type="radio" name="jenis" value="Masuk" <?= $form['jenis'] === 'Masuk' ? 'checked' : ''; ?> required> Masuk</label>
                            <label><input type="radio" name="jenis" value="Keluar" <?= $form['jenis'] === 'Keluar' ? 'checked' : ''; ?>> Keluar</label>
                        </div>
                    </fieldset>
                    <label class="content-field">Jumlah *
                        <input type="number" name="jumlah" min="1" max="2147483647" value="<?= h($form['jumlah']); ?>" required>
                    </label>
                    <label class="content-field">Tanggal *
                        <input type="date" name="tanggal" value="<?= h($form['tanggal']); ?>" required>
                    </label>
                    <label class="content-field mutation-description">Keterangan
                        <input type="text" name="keterangan" maxlength="150" value="<?= h($form['keterangan']); ?>" placeholder="Contoh: Beli di pasar">
                    </label>
                    <div class="mutation-actions">
                        <button class="mutation-save-button" type="submit"><?= $formAction === 'update' ? 'Simpan Perubahan' : 'Simpan Mutasi'; ?></button>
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
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_mutasi" id="delete-mutation-id" value="">
                    <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                    <button class="secondary-button" type="button" data-close-delete>Batal</button>
                </form>
            </dialog>

            <section class="history-panel" aria-labelledby="history-title">
                <div class="history-heading">
                    <h2 id="history-title">Riwayat Stok</h2>
                </div>
                <form class="filter-toolbar" method="get" action="mutasi.php">
                    <input type="hidden" name="q" value="<?= h($searchQuery); ?>">
                    <input type="text" name="nama" value="<?= h($filterNama); ?>"
                        placeholder="Cari nama barang..." aria-label="Cari nama barang">
                    <select name="jenis" aria-label="Filter jenis mutasi">
                        <option value="">Semua Jenis</option>
                        <option value="Masuk" <?= $filterJenis === 'Masuk' ? 'selected' : ''; ?>>Masuk</option>
                        <option value="Keluar" <?= $filterJenis === 'Keluar' ? 'selected' : ''; ?>>Keluar</option>
                    </select>
                    <span class="date-field<?= $tanggalMulai === '' ? ' is-empty' : ''; ?>" data-date-field>
                        <input type="date" name="tanggal_mulai" class="mutation-date-input"
                            value="<?= h($tanggalMulai); ?>" aria-label="Tanggal mulai" title="Tanggal mulai">
                        <span class="date-field-placeholder" aria-hidden="true">Tanggal mulai</span>
                    </span>
                    <span class="date-field<?= $tanggalSelesai === '' ? ' is-empty' : ''; ?>" data-date-field>
                        <input type="date" name="tanggal_selesai" class="mutation-date-input"
                            value="<?= h($tanggalSelesai); ?>" aria-label="Tanggal selesai" title="Tanggal selesai">
                        <span class="date-field-placeholder" aria-hidden="true">Tanggal selesai</span>
                    </span>
                    <button class="secondary-button" type="submit">Filter</button>
                    <a class="secondary-button" href="mutasi.php">Hapus Filter</a>
                    <button class="mutation-save-button toolbar-spacer" type="button" id="open-create-dialog">+ Catat Mutasi Stok</button>
                </form>
                <div class="table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Nama Barang</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Jumlah</th>
                                <th scope="col">Keterangan</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayatMutasi as $index => $mutasi): ?>
                                <tr>
                                    <td><?= $index + 1; ?></td>
                                    <td><?= h(date('d-m-Y', strtotime($mutasi['tanggal']))); ?></td>
                                    <td><?= h($mutasi['nama_barang']); ?></td>
                                    <td><?= h($mutasi['jenis']); ?></td>
                                    <td><?= (int)$mutasi['jumlah']; ?></td>
                                    <td><?= h($mutasi['keterangan']); ?></td>
                                    <td>
                                        <div class="history-actions">
                                            <button class="table-button" type="button"
                                                data-edit-mutation
                                                data-id="<?= (int)$mutasi['id_mutasi']; ?>"
                                                data-id-barang="<?= (int)$mutasi['id_barang']; ?>"
                                                data-barang="<?= h($mutasi['nama_barang']); ?>"
                                                data-jenis="<?= h($mutasi['jenis']); ?>"
                                                data-jumlah="<?= (int)$mutasi['jumlah']; ?>"
                                                data-tanggal="<?= h($mutasi['tanggal']); ?>"
                                                data-keterangan="<?= h($mutasi['keterangan']); ?>">Edit</button>
                                            <button class="table-button" type="button"
                                                data-delete-mutation
                                                data-id="<?= (int)$mutasi['id_mutasi']; ?>"
                                                data-barang="<?= h($mutasi['nama_barang']); ?>">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (count($riwayatMutasi) === 0): ?>
                                <tr><td class="empty-history" colspan="7">
                                    <?= $searchQuery !== '' || $filterNama !== '' || $filterJenis !== '' || $tanggalMulai !== '' || $tanggalSelesai !== ''
                                        ? 'Tidak ada riwayat stok yang sesuai dengan pencarian atau filter.'
                                        : 'Belum ada riwayat mutasi.' ?>
                                </td></tr>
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

        function openMutationDialog(mode, data) {
            const fields = mutationForm.elements;
            mutationForm.reset();
            fields.namedItem('action').value = mode;
            fields.namedItem('id_mutasi').value = data ? data.id : '';
            fields.namedItem('id_barang').value = data ? data.idBarang : '';
            fields.namedItem('jenis').value = data ? data.jenis : 'Masuk';
            fields.namedItem('jumlah').value = data ? data.jumlah : '';
            fields.namedItem('tanggal').value = data ? data.tanggal : '<?= h(date('Y-m-d')); ?>';
            fields.namedItem('keterangan').value = data ? data.keterangan : '';
            document.getElementById('mutation-dialog-title').textContent =
                mode === 'update' ? 'Edit Mutasi Stok' : 'Catat Mutasi Stok';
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
                    idBarang: button.dataset.idBarang,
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
