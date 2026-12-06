<?php
session_start();

// Halaman hanya bisa diakses setelah login.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/db.php';

// Data pengguna, token CSRF, dan pesan flash dari session.
$namaPengguna = $_SESSION['current_user'];
$csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;
$pesan = $_SESSION['flash_message'] ?? '';
$tipePesan = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

// Nilai awal form pencatatan mutasi.
$form = [
    'id_barang' => '',
    'jenis' => 'Masuk',
    'jumlah' => '',
    'tanggal' => date('Y-m-d'),
    'keterangan' => '',
];
$barangOptions = [];
$riwayatMutasi = [];
// Pencarian header (q) dan filter daftar mutasi.
$searchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filterNama = is_string($_GET['nama'] ?? null) ? trim($_GET['nama']) : '';
$activePage = 'mutasi';
$headerSearchAction = 'mutasi.php';
$filterJenis = is_string($_GET['jenis'] ?? null) ? $_GET['jenis'] : '';
$tanggalMulai = is_string($_GET['tanggal_mulai'] ?? null) ? $_GET['tanggal_mulai'] : '';
$tanggalSelesai = is_string($_GET['tanggal_selesai'] ?? null) ? $_GET['tanggal_selesai'] : '';
$headerSearchQuery = $searchQuery;
// Kirim ulang filter yang aktif saat memakai pencarian header.
$headerSearchParams = [
    'nama' => $filterNama,
    'jenis' => $filterJenis,
    'tanggal_mulai' => $tanggalMulai,
    'tanggal_selesai' => $tanggalSelesai,
];
$filterError = '';
// Validasi filter agar nilai yang dipakai query sesuai format.
$isValidDate = static function (string $date): bool {
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsedDate !== false && $parsedDate->format('Y-m-d') === $date;
};

// Ubah stok barang sesuai mutasi. $selisih positif menambah, negatif mengurangi.
// Stok dikunci (FOR UPDATE) agar dua mutasi bersamaan tidak saling menimpa.
$ubahStok = static function (PDO $pdo, int $idBarang, int $selisih): void {
    $statement = $pdo->prepare(
        'SELECT nama_barang, stok FROM barang WHERE id_barang = :id_barang FOR UPDATE'
    );
    $statement->execute(['id_barang' => $idBarang]);
    $barang = $statement->fetch();
    if (!$barang) {
        throw new RuntimeException('Barang yang dipilih tidak ditemukan.');
    }

    $stokBaru = (int)$barang['stok'] + $selisih;
    if ($stokBaru < 0) {
        throw new RuntimeException(
            'Stok "' . $barang['nama_barang'] . '" tidak mencukupi. Sisa stok saat ini ' . (int)$barang['stok'] . '.'
        );
    }

    $statement = $pdo->prepare(
        'UPDATE barang SET stok = :stok WHERE id_barang = :id_barang'
    );
    $statement->execute(['stok' => $stokBaru, 'id_barang' => $idBarang]);
};

// Selisih stok dari sebuah mutasi: Masuk menambah, Keluar mengurangi.
$selisihMutasi = static function (string $jenis, int $jumlah): int {
    return $jenis === 'Masuk' ? $jumlah : -$jumlah;
};

if ($filterJenis !== '' && !in_array($filterJenis, ['Masuk', 'Keluar'], true)) {
    $filterError = 'Filter jenis mutasi tidak valid.';
    $filterJenis = '';
}
foreach (['tanggalMulai', 'tanggalSelesai'] as $dateFilter) {
    if ($$dateFilter !== '' && !$isValidDate($$dateFilter)) {
        $filterError = 'Format tanggal filter tidak valid.';
        $$dateFilter = '';
    }
}
if ($tanggalMulai !== '' && $tanggalSelesai !== '' && $tanggalMulai > $tanggalSelesai) {
    $filterError = 'Tanggal mulai tidak boleh melewati tanggal selesai.';
    $tanggalMulai = '';
    $tanggalSelesai = '';
}

// Susun kondisi WHERE dari pencarian dan filter yang aktif.
$filterClauses = [];
$filterParams = [];
// Pencarian header mencakup nama barang dan keterangan.
if ($searchQuery !== '') {
    $filterClauses[] = '(b.nama_barang LIKE :search_barang OR m.keterangan LIKE :search_keterangan)';
    $filterParams['search_barang'] = '%' . $searchQuery . '%';
    $filterParams['search_keterangan'] = '%' . $searchQuery . '%';
}
// Kotak nama di toolbar hanya mencari nama barang.
if ($filterNama !== '') {
    $filterClauses[] = 'b.nama_barang LIKE :filter_nama';
    $filterParams['filter_nama'] = '%' . $filterNama . '%';
}
// Filter jenis mutasi: Masuk atau Keluar.
if ($filterJenis !== '') {
    $filterClauses[] = 'm.jenis = :jenis';
    $filterParams['jenis'] = $filterJenis;
}
// Batas tanggal awal.
if ($tanggalMulai !== '') {
    $filterClauses[] = 'm.tanggal >= :tanggal_mulai';
    $filterParams['tanggal_mulai'] = $tanggalMulai;
}
// Batas tanggal akhir.
if ($tanggalSelesai !== '') {
    $filterClauses[] = 'm.tanggal <= :tanggal_selesai';
    $filterParams['tanggal_selesai'] = $tanggalSelesai;
}
// Gabungkan semua kondisi menjadi query riwayat mutasi.
$filterSql = $filterClauses === [] ? '' : ' WHERE ' . implode(' AND ', $filterClauses);
$historySql = 'SELECT m.id_mutasi, m.id_barang, b.nama_barang, m.jenis, m.jumlah, m.tanggal, m.keterangan
               FROM mutasi_stok m
               INNER JOIN barang b ON b.id_barang = m.id_barang'
    . $filterSql
    . ' ORDER BY m.tanggal DESC, m.id_mutasi DESC';

// Mode edit aktif jika parameter edit berisi id yang valid.
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editMode = $editId !== null && $editId !== false && $editId > 0;
$formAction = $editMode ? 'update' : 'create';
$formId = $editMode ? $editId : null;
$formOpen = $editMode;
$error = '';

// Proses simpan/hapus mutasi, lalu ambil data untuk form dan tabel.
try {
    $pdo = getDatabaseConnection();

    // Opsi barang untuk dropdown form mutasi.
    $barangOptions = $pdo->query(
        'SELECT b.id_barang, b.nama_barang, k.nama_kategori
         FROM barang b
         INNER JOIN kategori k ON k.id_kategori = b.id_kategori
         ORDER BY b.nama_barang, k.nama_kategori'
    )->fetchAll();

    // Proses kiriman form mutasi.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
        if (!is_string($token) || !hash_equals($csrfToken, $token)) {
            http_response_code(400);
            throw new RuntimeException('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
        }

        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $id = filter_input(INPUT_POST, 'id_mutasi', FILTER_VALIDATE_INT);

        // Hapus mutasi sekaligus kembalikan efeknya pada stok barang.
        if ($action === 'delete') {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('Data mutasi yang akan dihapus tidak valid.');
            }

            $pdo->beginTransaction();
            try {
                $statement = $pdo->prepare(
                    'SELECT id_barang, jenis, jumlah FROM mutasi_stok
                     WHERE id_mutasi = :id_mutasi FOR UPDATE'
                );
                $statement->execute(['id_mutasi' => $id]);
                $mutasiHapus = $statement->fetch();
                if (!$mutasiHapus) {
                    throw new RuntimeException('Data mutasi tidak ditemukan atau sudah dihapus.');
                }

                // Kebalikan mutasi: Masuk dikurangi lagi, Keluar dikembalikan ke stok.
                $ubahStok(
                    $pdo,
                    (int)$mutasiHapus['id_barang'],
                    -$selisihMutasi($mutasiHapus['jenis'], (int)$mutasiHapus['jumlah'])
                );

                $statement = $pdo->prepare('DELETE FROM mutasi_stok WHERE id_mutasi = :id_mutasi');
                $statement->execute(['id_mutasi' => $id]);

                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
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
        $form['id_barang'] = is_string($_POST['id_barang'] ?? null) ? $_POST['id_barang'] : '';
        $form['jenis'] = is_string($_POST['jenis'] ?? null) ? $_POST['jenis'] : '';
        $form['jumlah'] = is_string($_POST['jumlah'] ?? null) ? trim($_POST['jumlah']) : '';
        $form['tanggal'] = is_string($_POST['tanggal'] ?? null) ? $_POST['tanggal'] : '';
        $form['keterangan'] = is_string($_POST['keterangan'] ?? null) ? trim($_POST['keterangan']) : '';

        $idBarang = filter_var($form['id_barang'], FILTER_VALIDATE_INT);
        $tanggalValid = $isValidDate($form['tanggal']);
        $jumlah = filter_var($form['jumlah'], FILTER_VALIDATE_INT);
        $jumlahValid = $jumlah !== false && $jumlah > 0 && $jumlah <= 2147483647;
        $keteranganValid = preg_match('/^.{0,150}$/us', $form['keterangan']) === 1;

        if (
            $idBarang === false
            || $idBarang === null
            || $idBarang < 1
            || !in_array($form['jenis'], ['Masuk', 'Keluar'], true)
            || !$jumlahValid
            || !$tanggalValid
            || !$keteranganValid
        ) {
            throw new RuntimeException('Pilih barang, isi jenis dan jumlah lebih dari 0, tanggal dengan benar, serta batasi keterangan hingga 150 karakter.');
        }

        $statement = $pdo->prepare('SELECT id_barang FROM barang WHERE id_barang = :id_barang');
        $statement->execute(['id_barang' => $idBarang]);
        if (!$statement->fetchColumn()) {
            throw new RuntimeException('Barang yang dipilih tidak ditemukan. Muat ulang halaman lalu pilih barang yang tersedia.');
        }

        // Catat mutasi dan ubah stok barang dalam satu transaksi.
        if ($action === 'create') {
            $pdo->beginTransaction();
            try {
                $statement = $pdo->prepare(
                    'INSERT INTO mutasi_stok (id_barang, jenis, jumlah, tanggal, keterangan)
                     VALUES (:id_barang, :jenis, :jumlah, :tanggal, :keterangan)'
                );
                $statement->execute([
                    'id_barang' => $idBarang,
                    'jenis' => $form['jenis'],
                    'jumlah' => (int)$form['jumlah'],
                    'tanggal' => $form['tanggal'],
                    'keterangan' => $form['keterangan'],
                ]);

                // Mutasi Masuk menambah stok, Keluar mengurangi stok.
                $ubahStok($pdo, $idBarang, $selisihMutasi($form['jenis'], (int)$form['jumlah']));

                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            $_SESSION['flash_message'] = 'Mutasi stok berhasil dicatat.';
        } else {
            if ($id === false || $id === null || $id < 1) {
                throw new RuntimeException('Data mutasi yang akan diubah tidak valid.');
            }

            $pdo->beginTransaction();
            try {
                // Ambil data lama untuk membatalkan efek stok sebelumnya.
                $statement = $pdo->prepare(
                    'SELECT id_barang, jenis, jumlah FROM mutasi_stok
                     WHERE id_mutasi = :id_mutasi FOR UPDATE'
                );
                $statement->execute(['id_mutasi' => $id]);
                $mutasiLama = $statement->fetch();
                if (!$mutasiLama) {
                    throw new RuntimeException('Data mutasi yang akan diubah tidak ditemukan.');
                }

                $statement = $pdo->prepare(
                    'UPDATE mutasi_stok
                     SET id_barang = :id_barang, jenis = :jenis, jumlah = :jumlah,
                         tanggal = :tanggal, keterangan = :keterangan
                     WHERE id_mutasi = :id_mutasi'
                );
                $statement->execute([
                    'id_barang' => $idBarang,
                    'jenis' => $form['jenis'],
                    'jumlah' => (int)$form['jumlah'],
                    'tanggal' => $form['tanggal'],
                    'keterangan' => $form['keterangan'],
                    'id_mutasi' => $id,
                ]);

                // Batalkan efek mutasi lama, lalu terapkan efek mutasi baru.
                $ubahStok(
                    $pdo,
                    (int)$mutasiLama['id_barang'],
                    -$selisihMutasi($mutasiLama['jenis'], (int)$mutasiLama['jumlah'])
                );
                $ubahStok($pdo, $idBarang, $selisihMutasi($form['jenis'], (int)$form['jumlah']));

                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            $_SESSION['flash_message'] = 'Mutasi stok berhasil diperbarui.';
        }

        $_SESSION['flash_type'] = 'success';
        header('Location: mutasi.php');
        exit;
    }

    if ($editMode) {
        $statement = $pdo->prepare(
            'SELECT id_mutasi, id_barang, jenis, jumlah, tanggal, keterangan
             FROM mutasi_stok WHERE id_mutasi = :id_mutasi'
        );
        $statement->execute(['id_mutasi' => $editId]);
        $dataEdit = $statement->fetch();
        if (!$dataEdit) {
            $editMode = false;
            $formOpen = false;
            $pesan = 'Data mutasi yang dipilih tidak ditemukan.';
            $tipePesan = 'error';
        } else {
            $form = [
                'id_barang' => (string)$dataEdit['id_barang'],
                'jenis' => $dataEdit['jenis'],
                'jumlah' => (string)$dataEdit['jumlah'],
                'tanggal' => $dataEdit['tanggal'],
                'keterangan' => $dataEdit['keterangan'],
            ];
        }
    }

    // Ambil riwayat mutasi sesuai pencarian dan filter.
    $statement = $pdo->prepare($historySql);
    $statement->execute($filterParams);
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
            $statement = $pdo->prepare($historySql);
            $statement->execute($filterParams);
            $riwayatMutasi = $statement->fetchAll();
        } catch (PDOException $databaseException) {
            $error = 'Tidak dapat memuat riwayat mutasi dari database.';
            error_log($databaseException->getMessage());
        }
    }
}

// Helper untuk mengamankan teks sebelum ditampilkan ke HTML.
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
    <title>Mutasi Stok | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime(__DIR__ . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>

        <main class="content">
            <div class="page-header">
                <h1>Mutasi Stok</h1>
                <div class="breadcrumb">Beranda &gt; <span>Mutasi Stok</span></div>
            </div>

            <?php if ($error !== ''): ?>
                <p class="form-message error" role="alert"><?= h($error) ?></p>
            <?php endif; ?>
            <?php if ($filterError !== ''): ?>
                <p class="form-message error" role="alert"><?= h($filterError) ?></p>
            <?php endif; ?>
            <?php if ($error === '' && count($barangOptions) === 0): ?>
                <p class="form-message success" role="status">Tambahkan <a href="barang.php">barang</a> terlebih dahulu sebelum mencatat mutasi.</p>
            <?php endif; ?>
            <?php if ($pesan !== ''): ?>
                <p class="form-message <?= h($tipePesan) ?>" role="status"><?= h($pesan) ?></p>
            <?php endif; ?>

            <dialog class="mutation-dialog" id="mutation-dialog" aria-labelledby="mutation-dialog-title">
                <div class="dialog-heading">
                    <h2 id="mutation-dialog-title"><?= $formAction === 'update' ? 'Edit Mutasi Stok' : 'Catat Mutasi Stok' ?></h2>
                    <button class="dialog-close" type="button" data-close-mutation aria-label="Tutup popup">&times;</button>
                </div>
                <form class="mutation-form" method="post" action="mutasi.php">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="<?= h($formAction) ?>">
                    <input type="hidden" name="id_mutasi" value="<?= $formId ? (int)$formId : '' ?>">

                    <label class="content-field">Nama Barang *
                        <select name="id_barang" required>
                            <option value="">Pilih barang</option>
                            <?php foreach ($barangOptions as $barangOption): ?>
                                <option value="<?= (int)$barangOption['id_barang'] ?>" <?= (string)$barangOption['id_barang'] === $form['id_barang'] ? 'selected' : '' ?>>
                                    <?= h($barangOption['nama_barang']) ?> (<?= h($barangOption['nama_kategori']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <fieldset class="content-field mutation-type-field">
                        <legend>Jenis *</legend>
                        <div class="mutation-type-options">
                            <label><input type="radio" name="jenis" value="Masuk" <?= $form['jenis'] === 'Masuk' ? 'checked' : '' ?> required> Masuk</label>
                            <label><input type="radio" name="jenis" value="Keluar" <?= $form['jenis'] === 'Keluar' ? 'checked' : '' ?>> Keluar</label>
                        </div>
                    </fieldset>
                    <label class="content-field">Jumlah *
                        <input type="number" name="jumlah" min="1" max="2147483647" value="<?= h($form['jumlah']) ?>" required>
                    </label>
                    <label class="content-field">Tanggal *
                        <input type="date" name="tanggal" value="<?= h($form['tanggal']) ?>" required>
                    </label>
                    <label class="content-field mutation-description">Keterangan
                        <input type="text" name="keterangan" maxlength="150" value="<?= h($form['keterangan']) ?>" placeholder="Contoh: Beli di pasar">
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
                    <input type="hidden" name="id_mutasi" id="delete-mutation-id" value="">
                    <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                    <button class="secondary-button" type="button" data-close-delete>Batal</button>
                </form>
            </dialog>

            <section class="history-panel" aria-labelledby="history-title">
                <div class="history-heading">
                    <h2 id="history-title">Riwayat Stok</h2>
                </div>
                <?php // Toolbar filter riwayat mutasi. ?>
                <form class="filter-toolbar" method="get" action="mutasi.php">
                    <input type="hidden" name="q" value="<?= h($searchQuery) ?>">
                    <input type="text" name="nama" value="<?= h($filterNama) ?>"
                        placeholder="Cari nama barang..." aria-label="Cari nama barang">
                    <select name="jenis" aria-label="Filter jenis mutasi">
                        <option value="">Semua Jenis</option>
                        <option value="Masuk" <?= $filterJenis === 'Masuk' ? 'selected' : '' ?>>Masuk</option>
                        <option value="Keluar" <?= $filterJenis === 'Keluar' ? 'selected' : '' ?>>Keluar</option>
                    </select>
                    <?php // Input tanggal selalu type="date"; placeholder ditutup lapisan overlay agar ikon kalender tetap tampil. ?>
                    <span class="date-field<?= $tanggalMulai === '' ? ' is-empty' : '' ?>" data-date-field>
                        <input type="date" name="tanggal_mulai" class="mutation-date-input"
                            value="<?= h($tanggalMulai) ?>" aria-label="Tanggal mulai" title="Tanggal mulai">
                        <span class="date-field-placeholder" aria-hidden="true">Tanggal mulai</span>
                    </span>
                    <span class="date-field<?= $tanggalSelesai === '' ? ' is-empty' : '' ?>" data-date-field>
                        <input type="date" name="tanggal_selesai" class="mutation-date-input"
                            value="<?= h($tanggalSelesai) ?>" aria-label="Tanggal selesai" title="Tanggal selesai">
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
                                    <td><?= $index + 1 ?></td>
                                    <td><?= h(date('d-m-Y', strtotime($mutasi['tanggal']))) ?></td>
                                    <td><?= h($mutasi['nama_barang']) ?></td>
                                    <td><?= h($mutasi['jenis']) ?></td>
                                    <td><?= (int)$mutasi['jumlah'] ?></td>
                                    <td><?= h($mutasi['keterangan']) ?></td>
                                    <td>
                                        <div class="history-actions">
                                            <button class="table-button" type="button"
                                                data-edit-mutation
                                                data-id="<?= (int)$mutasi['id_mutasi'] ?>"
                                                data-id-barang="<?= (int)$mutasi['id_barang'] ?>"
                                                data-barang="<?= h($mutasi['nama_barang']) ?>"
                                                data-jenis="<?= h($mutasi['jenis']) ?>"
                                                data-jumlah="<?= (int)$mutasi['jumlah'] ?>"
                                                data-tanggal="<?= h($mutasi['tanggal']) ?>"
                                                data-keterangan="<?= h($mutasi['keterangan']) ?>">Edit</button>
                                            <button class="table-button" type="button"
                                                data-delete-mutation
                                                data-id="<?= (int)$mutasi['id_mutasi'] ?>"
                                                data-barang="<?= h($mutasi['nama_barang']) ?>">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php // Pesan saat riwayat kosong, dibedakan antara belum ada data dan hasil filter kosong. ?>
                            <?php if (!$error && count($riwayatMutasi) === 0): ?>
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

        function openMutationDialog(mode, data) {
            const fields = mutationForm.elements;
            mutationForm.reset();
            fields.namedItem('action').value = mode;
            fields.namedItem('id_mutasi').value = data ? data.id : '';
            fields.namedItem('id_barang').value = data ? data.idBarang : '';
            fields.namedItem('jenis').value = data ? data.jenis : 'Masuk';
            fields.namedItem('jumlah').value = data ? data.jumlah : '';
            fields.namedItem('tanggal').value = data ? data.tanggal : '<?= h(date('Y-m-d')) ?>';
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
