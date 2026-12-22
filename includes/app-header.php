<?php
$currentPage = $activePage ?? '';
$searchAction = $headerSearchAction ?? 'barang.php';
$searchValue = is_string($headerSearchQuery ?? null) ? $headerSearchQuery : '';
$searchParams = is_array($headerSearchParams ?? null) ? $headerSearchParams : [];
$displayName = is_string($namaPengguna ?? null) ? $namaPengguna : 'Pengguna';
$navigationItems = [
    ['key' => 'dashboard', 'href' => 'dashboard.php', 'icon' => 'dashboard.svg', 'label' => 'Dashboard'],
    ['key' => 'kategori', 'href' => 'kategori.PHP', 'icon' => 'kategori.svg', 'label' => 'Kategori'],
    ['key' => 'barang', 'href' => 'barang.php', 'icon' => 'barang.svg', 'label' => 'Barang'],
    ['key' => 'mutasi', 'href' => 'mutasi.php', 'icon' => 'mutasi-stok.svg', 'label' => 'Mutasi Stok'],
    ['key' => 'belanja', 'href' => 'belanja.php', 'icon' => 'daftar-belanja.svg', 'label' => 'Daftar Belanja'],
    ['key' => 'laporan', 'href' => 'laporan.php', 'icon' => 'laporan.svg', 'label' => 'Laporan'],
];
?>
<aside class="sidebar">
    <div class="brand">
        <div class="brand-logo">
            <img src="Assets/icons/stok-belanja.svg" alt="Logo Stok & Belanja">
        </div>
        <div class="brand-title">Stok & Belanja<br>Rumah Tangga</div>
    </div>

    <ul class="nav-menu">
        <?php foreach ($navigationItems as $item): ?>
            <li class="nav-item">
                <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
                    class="nav-link <?= $currentPage === $item['key'] ? 'active' : '' ?>"
                    <?= $currentPage === $item['key'] ? 'aria-current="page"' : '' ?>>
                    <img src="Assets/icons/<?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                    <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="nav-logout">
        <a href="logout.php" class="nav-link">
            <img src="Assets/icons/logout.svg" alt="">
            <span>Logout</span>
        </a>
    </div>
</aside>

<div class="main-wrapper">
    <header class="topbar">
        <form class="search-box mutation-search-box" method="get" action="<?= htmlspecialchars($searchAction, ENT_QUOTES, 'UTF-8') ?>">
            <input type="search" name="q" value="<?= htmlspecialchars($searchValue, ENT_QUOTES, 'UTF-8') ?>"
                aria-label="Cari nama barang, kategori, atau lokasi"
                placeholder="Cari barang, kategori, atau lokasi...">
            <?php foreach ($searchParams as $name => $value): ?>
                <?php if (is_string($name) && is_scalar($value)): ?>
                    <input type="hidden" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
            <?php endforeach; ?>
            <button type="submit">Cari</button>
        </form>

        <div class="user-profile">
            <span><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?> &#9662;</span>
        </div>
    </header>
