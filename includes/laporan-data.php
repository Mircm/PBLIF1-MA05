<?php
// Filter dan query laporan dipakai bersama oleh laporan.php dan laporan-export.php.

function filterLaporan(array $input): array
{
    $q = is_string($input['q'] ?? null) ? trim($input['q']) : '';
    $kategori = filter_var($input['kategori'] ?? null, FILTER_VALIDATE_INT);
    $kategori = is_int($kategori) && $kategori > 0 ? $kategori : 0;
    $mulai = is_string($input['tanggal_mulai'] ?? null) ? $input['tanggal_mulai'] : '';
    $selesai = is_string($input['tanggal_selesai'] ?? null) ? $input['tanggal_selesai'] : '';

    $isValidDate = static function (string $tanggal): bool {
        $parsed = DateTime::createFromFormat('!Y-m-d', $tanggal);
        return $parsed !== false && $parsed->format('Y-m-d') === $tanggal;
    };

    $error = '';
    if ($mulai !== '' && !$isValidDate($mulai)) {
        $error = 'Format tanggal filter tidak valid.';
        $mulai = '';
    }
    if ($selesai !== '' && !$isValidDate($selesai)) {
        $error = 'Format tanggal filter tidak valid.';
        $selesai = '';
    }
    if ($mulai !== '' && $selesai !== '' && $mulai > $selesai) {
        $error = 'Tanggal mulai tidak boleh melewati tanggal selesai.';
        $mulai = '';
        $selesai = '';
    }

    return [
        'q' => $q,
        'kategori' => $kategori,
        'mulai' => $mulai,
        'selesai' => $selesai,
        'error' => $error,
    ];
}

function statusStok(int $stok, int $minimum): array
{
    if ($stok <= 0) {
        return ['Habis', 'status-habis'];
    }
    if ($stok <= $minimum) {
        return ['Rendah', 'status-rendah'];
    }
    return ['Aman', 'status-aman'];
}

// Rekap stok per barang: stok awal dihitung mundur dari mutasi periode, stok akhir memakai stok terkini.
function ambilLaporan(PDO $pdo, array $filter): array
{
    // Mutasi dibatasi periode lewat kondisi join agar barang tanpa mutasi tetap tampil.
    $joinConditions = ['m.id_barang = b.id_barang'];
    $params = [];
    if ($filter['mulai'] !== '') {
        $joinConditions[] = 'm.tanggal >= :tanggal_mulai';
        $params['tanggal_mulai'] = $filter['mulai'];
    }
    if ($filter['selesai'] !== '') {
        $joinConditions[] = 'm.tanggal <= :tanggal_selesai';
        $params['tanggal_selesai'] = $filter['selesai'];
    }

    $whereClauses = [];
    if ($filter['q'] !== '') {
        $whereClauses[] = 'b.nama_barang LIKE :search_barang';
        $params['search_barang'] = '%' . $filter['q'] . '%';
    }
    if ($filter['kategori'] > 0) {
        $whereClauses[] = 'b.id_kategori = :id_kategori';
        $params['id_kategori'] = $filter['kategori'];
    }
    $whereSql = $whereClauses === [] ? '' : ' WHERE ' . implode(' AND ', $whereClauses);

    $reportSql = 'SELECT b.id_barang, b.nama_barang, b.satuan, b.stok, b.stok_minimum, k.nama_kategori,
                         COALESCE(SUM(CASE WHEN m.jenis = \'Masuk\' THEN m.jumlah END), 0) AS total_masuk,
                         COALESCE(SUM(CASE WHEN m.jenis = \'Keluar\' THEN m.jumlah END), 0) AS total_keluar
                  FROM barang b
                  INNER JOIN kategori k ON k.id_kategori = b.id_kategori
                  LEFT JOIN mutasi_stok m ON ' . implode(' AND ', $joinConditions)
        . $whereSql
        . ' GROUP BY b.id_barang, b.nama_barang, b.satuan, b.stok, b.stok_minimum, k.nama_kategori'
        . ' ORDER BY k.nama_kategori, b.nama_barang';

    $statement = $pdo->prepare($reportSql);
    $statement->execute($params);
    $baris = $statement->fetchAll();

    // Hitung stok awal, status, dan total keseluruhan untuk baris ringkasan.
    $total = [
        'stok_awal' => 0,
        'masuk' => 0,
        'keluar' => 0,
        'stok_akhir' => 0,
    ];
    foreach ($baris as $index => $data) {
        $masuk = (int)$data['total_masuk'];
        $keluar = (int)$data['total_keluar'];
        $stokAkhir = (int)$data['stok'];
        $baris[$index]['stok_awal'] = $stokAkhir - $masuk + $keluar;
        [$baris[$index]['status'], $baris[$index]['kelas_status']] = statusStok($stokAkhir, (int)$data['stok_minimum']);

        $total['stok_awal'] += $baris[$index]['stok_awal'];
        $total['masuk'] += $masuk;
        $total['keluar'] += $keluar;
        $total['stok_akhir'] += $stokAkhir;
    }

    return ['baris' => $baris, 'total' => $total];
}

// Daftar barang dengan stok saat ini di bawah atau sama dengan stok minimum (termasuk habis).
function ambilBarangHampirHabis(PDO $pdo, array $filter): array
{
    $whereClauses = ['b.stok <= b.stok_minimum'];
    $params = [];
    if ($filter['q'] !== '') {
        $whereClauses[] = 'b.nama_barang LIKE :search_barang';
        $params['search_barang'] = '%' . $filter['q'] . '%';
    }
    if ($filter['kategori'] > 0) {
        $whereClauses[] = 'b.id_kategori = :id_kategori';
        $params['id_kategori'] = $filter['kategori'];
    }

    $statement = $pdo->prepare(
        'SELECT b.nama_barang, b.satuan, b.stok, b.stok_minimum, k.nama_kategori,
                (b.stok_minimum - b.stok) AS kekurangan
         FROM barang b
         INNER JOIN kategori k ON k.id_kategori = b.id_kategori
         WHERE ' . implode(' AND ', $whereClauses) . '
         ORDER BY kekurangan DESC, b.nama_barang'
    );
    $statement->execute($params);
    $baris = $statement->fetchAll();

    $totalKekurangan = 0;
    foreach ($baris as $index => $data) {
        $kekurangan = max(0, (int)$data['kekurangan']);
        $baris[$index]['kekurangan'] = $kekurangan;
        [$baris[$index]['status'], $baris[$index]['kelas_status']] = statusStok((int)$data['stok'], (int)$data['stok_minimum']);
        $totalKekurangan += $kekurangan;
    }

    return ['baris' => $baris, 'jumlah' => count($baris), 'kekurangan' => $totalKekurangan];
}

// Riwayat perubahan stok pada periode dan filter yang aktif.
function ambilRiwayatLaporan(PDO $pdo, array $filter): array
{
    $whereClauses = [];
    $params = [];
    if ($filter['q'] !== '') {
        $whereClauses[] = '(b.nama_barang LIKE :search_barang OR m.keterangan LIKE :search_keterangan)';
        $params['search_barang'] = '%' . $filter['q'] . '%';
        $params['search_keterangan'] = '%' . $filter['q'] . '%';
    }
    if ($filter['kategori'] > 0) {
        $whereClauses[] = 'b.id_kategori = :id_kategori';
        $params['id_kategori'] = $filter['kategori'];
    }
    if ($filter['mulai'] !== '') {
        $whereClauses[] = 'm.tanggal >= :tanggal_mulai';
        $params['tanggal_mulai'] = $filter['mulai'];
    }
    if ($filter['selesai'] !== '') {
        $whereClauses[] = 'm.tanggal <= :tanggal_selesai';
        $params['tanggal_selesai'] = $filter['selesai'];
    }
    $whereSql = $whereClauses === [] ? '' : ' WHERE ' . implode(' AND ', $whereClauses);

    $statement = $pdo->prepare(
        'SELECT m.tanggal, b.nama_barang, k.nama_kategori, m.jenis, m.jumlah, m.keterangan
         FROM mutasi_stok m
         INNER JOIN barang b ON b.id_barang = m.id_barang
         INNER JOIN kategori k ON k.id_kategori = b.id_kategori'
        . $whereSql
        . ' ORDER BY m.tanggal DESC, m.id_mutasi DESC'
    );
    $statement->execute($params);
    $baris = $statement->fetchAll();

    $total = ['jumlah' => 0, 'masuk' => 0, 'keluar' => 0];
    foreach ($baris as $data) {
        $total['jumlah']++;
        if ($data['jenis'] === 'Masuk') {
            $total['masuk'] += (int)$data['jumlah'];
        } else {
            $total['keluar'] += (int)$data['jumlah'];
        }
    }

    return ['baris' => $baris, 'total' => $total];
}
