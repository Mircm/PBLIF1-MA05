<?php
$namaPengguna = "demo123!";

$ringkasan = [
    'jumlah_barang'     => 0,
    'barang_stok_rendah'=> 0,
    'mutasi_hari_ini'   => 0,
];
session_start();

//belum masuk database
if (!isset($_SESSION['kategori'])) {
    $_SESSION['kategori'] = [
        ['id' => 1, 'nama' => 'Bahan Pokok'],
        ['id' => 2, 'nama' => 'Perlengkapan Mandi'],
        ['id' => 3, 'nama' => 'Perlengkapan Utama'],
        ['id' => 4, 'nama' => 'Minuman'],
    ];
}
if (!isset($_SESSION['barang'])) {
    $_SESSION['barang'] = [];
}

$pesan = '';
$tipePesan = '';

// Tambah kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah') {
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($nama === '') {
        $pesan = 'Nama kategori wajib diisi.';
        $tipePesan = 'error';
    } else {
        $sudahAda = false;
        foreach ($_SESSION['kategori'] as $kat) {
            if (mb_strtolower($kat['nama']) === mb_strtolower($nama)) {
                $sudahAda = true;
                break;
            }
        }

        if ($sudahAda) {
            $pesan = 'Kategori tersebut sudah ada.';
            $tipePesan = 'error';
        } else {
            $nextId = empty($_SESSION['kategori'])
                ? 1
                : max(array_column($_SESSION['kategori'], 'id')) + 1;

            $_SESSION['kategori'][] = [
                'id' => $nextId,
                'nama' => $nama
            ];
            $pesan = 'Kategori "' . htmlspecialchars($nama) . '" berhasil ditambahkan.';
            $tipePesan = 'success';
        }
    }
}

// Hapus kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $idHapus = (int)($_POST['id'] ?? 0);

    $dipakaiBarang = false;
    foreach ($_SESSION['barang'] as $brg) {
        if ((int)$brg['kategori_id'] === $idHapus) {
            $dipakaiBarang = true;
            break;
        }
    }

    if ($dipakaiBarang) {
        $pesan = 'Kategori tidak bisa dihapus karena masih dipakai barang.';
        $tipePesan = 'error';
    } else {
        $_SESSION['kategori'] = array_values(array_filter(
            $_SESSION['kategori'],
            fn($kat) => (int)$kat['id'] !== $idHapus
        ));
        $pesan = 'Kategori berhasil dihapus.';
        $tipePesan = 'success';
    }
}

// Hitung jumlah barang per kategori
$jumlahPerKategori = [];
foreach ($_SESSION['barang'] as $brg) {
    $kId = (int)$brg['kategori_id'];
    $jumlahPerKategori[$kId] = ($jumlahPerKategori[$kId] ?? 0) + 1;
}

// Filter pencarian
$cari = trim($_GET['cari'] ?? '');
$daftarKategori = $_SESSION['kategori'];
if ($cari !== '') {
    $daftarKategori = array_filter(
        $daftarKategori,
        fn($kat) => mb_stripos($kat['nama'], $cari) !== false
    );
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
