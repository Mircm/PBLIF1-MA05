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
    <title>Dashboard  Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="icon" type="image/svg+xml" href="../icons/stok-belanja.svg">
</head>
<body>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">
                <img src="../icons/stok-belanja.svg" alt="Logo Stok & Belanja">
            </div>
            <div class="brand-title">Stok &amp; Belanja<br>Rumah Tangga</div>
        </div>

        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link active"><img src="../icons/dashboard.svg" alt=""><span>Dashboard</span></a></li>
            <li class="nav-item"><a href="kategori.php" class="nav-link"><img src="../icons/kategori.svg" alt=""><span>Kategori</span></a></li>
            <li class="nav-item"><a href="barang.php" class="nav-link"><img src="../icons/barang.svg" alt=""><span>Barang</span></a></li>
            <li class="nav-item"><a href="mutasi.php" class="nav-link"><img src="../icons/mutasi-stok.svg" alt=""><span>Mutasi Stok</span></a></li>
            <li class="nav-item"><a href="belanja.php" class="nav-link"><img src="../icons/daftar-belanja.svg" alt=""><span>Daftar Belanja</span></a></li>
            <li class="nav-item"><a href="laporan.php" class="nav-link"><img src="../icons/laporan.svg" alt=""><span>Laporan</span></a></li>
        </ul>

        <div class="nav-logout">
            <a href="login.php" class="nav-link"><img src="../icons/logout.svg" alt=""><span>Logout</span></a>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Topbar -->
        <header class="topbar">
            <form class="search-box" method="GET" action="kategori.php">
                <input
                    type="text"
                    name="q"
                    value=""
                    placeholder="Cari barang, kategori, atau lokasi..."
                >
            </form>

            <div class="user-profile">
                
                <span><?= htmlspecialchars($namaPengguna) ?> &#9662;</span>
            </div>
        </header>

        <!-- Content -->
        <main class="content">
            <div class="page-header">
                <h1>Kategori</h1>
                <div class="breadcrumb">Beranda &gt; <span>Kategori</span></div>
            </div>


            <!-- Action Buttons -->
            <section class="action-bar">
                <a href="tambah_barang.php" class="btn btn-primary">+ Tambah Barang</a>
                <a href="#catat-mutasi" class="btn btn-primary">+ Catat Mutasi</a>
                <a href="#daftar-belanja" class="btn btn-outline">Lihat Daftar Belanja</a>
            </section>
        </main>
    </div>
</body>
</html>
