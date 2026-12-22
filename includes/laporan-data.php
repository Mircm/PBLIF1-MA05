<?php
// Fungsi filter dan query laporan memakai mysqli, sesuai tutorial FR-07.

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

function ambilRekapStok($koneksi, array $filter): array
{
    $q = mysqli_real_escape_string($koneksi, $filter['q']);
    $mulai = mysqli_real_escape_string($koneksi, $filter['mulai']);
    $selesai = mysqli_real_escape_string($koneksi, $filter['selesai']);

    $joinConditions = ["m.id_barang = b.id_barang"];
    if ($mulai !== '') {
        $joinConditions[] = "m.tanggal >= '$mulai'";
    }
    if ($selesai !== '') {
        $joinConditions[] = "m.tanggal <= '$selesai'";
    }

    $where = [];
    if ($q !== '') {
        $where[] = "b.nama_barang LIKE '%$q%'";
    }
    if ((int)$filter['kategori'] > 0) {
        $where[] = "b.id_kategori = " . (int)$filter['kategori'];
    }
    $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT b.nama_barang, k.nama_kategori, b.satuan, b.stok, b.stok_minimum,
            COALESCE(SUM(CASE WHEN m.jenis = 'Masuk' THEN m.jumlah END), 0) AS total_masuk,
            COALESCE(SUM(CASE WHEN m.jenis = 'Keluar' THEN m.jumlah END), 0) AS total_keluar
        FROM barang b
        INNER JOIN kategori k ON k.id_kategori = b.id_kategori
        LEFT JOIN mutasi_stok m ON " . implode(' AND ', $joinConditions) . $whereSql . "
        GROUP BY b.id_barang, b.nama_barang, k.nama_kategori, b.satuan, b.stok, b.stok_minimum
        ORDER BY k.nama_kategori, b.nama_barang";
    $query = mysqli_query($koneksi, $sql);

    $baris = [];
    $total = ['stok_awal' => 0, 'masuk' => 0, 'keluar' => 0, 'stok_akhir' => 0];
    while ($data = mysqli_fetch_assoc($query)) {
        $masuk = (int)$data['total_masuk'];
        $keluar = (int)$data['total_keluar'];
        $stokAkhir = (int)$data['stok'];

        $data['stok_awal'] = $stokAkhir - $masuk + $keluar;
        [$data['status'], $data['kelas_status']] = statusStok($stokAkhir, (int)$data['stok_minimum']);
        $baris[] = $data;

        $total['stok_awal'] += $data['stok_awal'];
        $total['masuk'] += $masuk;
        $total['keluar'] += $keluar;
        $total['stok_akhir'] += $stokAkhir;
    }

    return ['baris' => $baris, 'total' => $total];
}

function ambilBarangHampirHabis($koneksi, array $filter): array
{
    $q = mysqli_real_escape_string($koneksi, $filter['q']);
    $where = ["b.stok <= b.stok_minimum"];
    if ($q !== '') {
        $where[] = "b.nama_barang LIKE '%$q%'";
    }
    if ((int)$filter['kategori'] > 0) {
        $where[] = "b.id_kategori = " . (int)$filter['kategori'];
    }

    $sql = "SELECT b.id_barang, b.nama_barang, k.nama_kategori, b.satuan,
            b.stok, b.stok_minimum, GREATEST(b.stok_minimum - b.stok, 0) AS kekurangan
        FROM barang b
        INNER JOIN kategori k ON k.id_kategori = b.id_kategori
        WHERE " . implode(' AND ', $where) . "
        ORDER BY kekurangan DESC, b.nama_barang";
    $query = mysqli_query($koneksi, $sql);

    $baris = [];
    $totalKekurangan = 0;
    while ($data = mysqli_fetch_assoc($query)) {
        $totalKekurangan += (int)$data['kekurangan'];
        [$data['status'], $data['kelas_status']] = statusStok((int)$data['stok'], (int)$data['stok_minimum']);
        $baris[] = $data;
    }

    return ['baris' => $baris, 'jumlah' => count($baris), 'total_kekurangan' => $totalKekurangan];
}

function ambilRiwayatLaporan($koneksi, array $filter): array
{
    $q = mysqli_real_escape_string($koneksi, $filter['q']);
    $mulai = mysqli_real_escape_string($koneksi, $filter['mulai']);
    $selesai = mysqli_real_escape_string($koneksi, $filter['selesai']);

    $where = [];
    if ($q !== '') {
        $where[] = "(b.nama_barang LIKE '%$q%' OR m.keterangan LIKE '%$q%')";
    }
    if ((int)$filter['kategori'] > 0) {
        $where[] = "b.id_kategori = " . (int)$filter['kategori'];
    }
    if ($mulai !== '') {
        $where[] = "m.tanggal >= '$mulai'";
    }
    if ($selesai !== '') {
        $where[] = "m.tanggal <= '$selesai'";
    }
    $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT m.id_mutasi, m.tanggal, b.nama_barang, k.nama_kategori, m.jenis, m.jumlah, m.keterangan
        FROM mutasi_stok m
        INNER JOIN barang b ON b.id_barang = m.id_barang
        INNER JOIN kategori k ON k.id_kategori = b.id_kategori
        $whereSql
        ORDER BY m.tanggal DESC, m.id_mutasi DESC";
    $query = mysqli_query($koneksi, $sql);

    $baris = [];
    $total = ['jumlah' => 0, 'masuk' => 0, 'keluar' => 0];
    while ($data = mysqli_fetch_assoc($query)) {
        $total['jumlah']++;
        if ($data['jenis'] === 'Masuk') {
            $total['masuk'] += (int)$data['jumlah'];
        } else {
            $total['keluar'] += (int)$data['jumlah'];
        }
        $baris[] = $data;
    }

    return ['baris' => $baris, 'total' => $total];
}
?>
