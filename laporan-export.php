<?php
session_start();

// Hanya pengguna yang sudah login boleh mengunduh laporan.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/db.php';
require __DIR__ . '/includes/laporan-data.php';
require __DIR__ . '/includes/xlsx.php';

$filter = filterLaporan($_GET);

if ($filter['error'] !== '') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($filter['error']);
}

$formatTanggal = static function (string $tanggal): string {
    $parsed = DateTime::createFromFormat('!Y-m-d', $tanggal);
    return $parsed !== false ? $parsed->format('d-m-Y') : $tanggal;
};

if ($filter['mulai'] !== '' && $filter['selesai'] !== '') {
    $periode = $formatTanggal($filter['mulai']) . ' s.d. ' . $formatTanggal($filter['selesai']);
} elseif ($filter['mulai'] !== '') {
    $periode = 'Sejak ' . $formatTanggal($filter['mulai']);
} elseif ($filter['selesai'] !== '') {
    $periode = 'Sampai ' . $formatTanggal($filter['selesai']);
} else {
    $periode = 'Semua periode';
}

try {
    $pdo = getDatabaseConnection();
    $rekapan = ambilLaporan($pdo, $filter);
    $hampirHabis = ambilBarangHampirHabis($pdo, $filter);
    $riwayat = ambilRiwayatLaporan($pdo, $filter);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Tidak dapat memuat data laporan. Pastikan MySQL Laragon aktif dan database pblif1-ma05 tersedia.');
}

$barisRekap = [];
foreach ($rekapan['baris'] as $index => $baris) {
    $barisRekap[] = [
        $index + 1,
        $baris['nama_barang'],
        $baris['nama_kategori'],
        $baris['satuan'],
        (int)$baris['stok_awal'],
        (int)$baris['total_masuk'],
        (int)$baris['total_keluar'],
        (int)$baris['stok'],
        $baris['status'],
    ];
}

$barisHampirHabis = [];
foreach ($hampirHabis['baris'] as $index => $baris) {
    $barisHampirHabis[] = [
        $index + 1,
        $baris['nama_barang'],
        $baris['nama_kategori'],
        $baris['satuan'],
        (int)$baris['stok'],
        (int)$baris['stok_minimum'],
        (int)$baris['kekurangan'],
        $baris['status'],
    ];
}

$barisRiwayat = [];
foreach ($riwayat['baris'] as $index => $baris) {
    $barisRiwayat[] = [
        $index + 1,
        $formatTanggal($baris['tanggal']),
        $baris['nama_barang'],
        $baris['nama_kategori'],
        $baris['jenis'],
        (int)$baris['jumlah'],
        $baris['keterangan'],
    ];
}

$lembar = [
    [
        'nama' => 'Rekap Stok',
        'judul' => 'Laporan Rekap Stok Barang',
        'kolom' => ['No', 'Nama Barang', 'Kategori', 'Satuan', 'Stok Awal', 'Masuk', 'Keluar', 'Stok Akhir', 'Status'],
        'lebar' => [6, 34, 22, 12, 12, 10, 10, 12, 12],
        'baris' => $barisRekap,
        'total' => [[
            'label' => 'Total',
            'nilai' => [
                4 => (int)$rekapan['total']['stok_awal'],
                5 => (int)$rekapan['total']['masuk'],
                6 => (int)$rekapan['total']['keluar'],
                7 => (int)$rekapan['total']['stok_akhir'],
            ],
        ]],
    ],
    [
        'nama' => 'Hampir Habis',
        'judul' => 'Barang Hampir Habis (stok <= stok minimum)',
        'kolom' => ['No', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Stok Min', 'Kekurangan', 'Status'],
        'lebar' => [6, 34, 22, 12, 10, 10, 12, 12],
        'baris' => $barisHampirHabis,
        'total' => [[
            'label' => 'Jumlah barang: ' . (int)$hampirHabis['jumlah'],
            'nilai' => [6 => (int)$hampirHabis['kekurangan']],
        ]],
    ],
    [
        'nama' => 'Riwayat Stok',
        'judul' => 'Riwayat Perubahan Stok',
        'kolom' => ['No', 'Tanggal', 'Nama Barang', 'Kategori', 'Jenis', 'Jumlah', 'Keterangan'],
        'lebar' => [6, 12, 34, 22, 10, 10, 42],
        'baris' => $barisRiwayat,
        'total' => [
            ['label' => 'Total mutasi: ' . (int)$riwayat['total']['jumlah'], 'nilai' => []],
            ['label' => 'Total Masuk', 'nilai' => [5 => (int)$riwayat['total']['masuk']]],
            ['label' => 'Total Keluar', 'nilai' => [5 => (int)$riwayat['total']['keluar']]],
        ],
    ],
];

$berkas = xlsxLaporan($lembar, $periode);
$namaBerkas = 'laporan-stok-' . date('Y-m-d') . '.xlsx';

// Bersihkan buffer agar tidak ada teks lain yang ikut terkirim sebelum file.
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $namaBerkas . '"');
header('Content-Length: ' . strlen($berkas));
header('Cache-Control: max-age=0, must-revalidate');
header('X-Content-Type-Options: nosniff');

echo $berkas;
exit;
