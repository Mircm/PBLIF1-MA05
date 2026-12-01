<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'belanja';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Belanja | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=<?= filemtime(__DIR__ . '/Assets/css/styles.css') ?>">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>

    <main class="content">
        <div class="page-header">
            <h1>Daftar Belanja</h1>
            <div class="breadcrumb">Beranda &gt; <span>Daftar Belanja</span></div>
        </div>
    </main>
    </div>
</body>
</html>
