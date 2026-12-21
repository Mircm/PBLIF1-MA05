<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
    <style>
        .status-aman {
            color: #15803d;
        }

        .report-total td {
            font-weight: bold;
            background: #f8fafb;
        }
    </style>
</head>
<body>
    
    <main class="content">
        <div class="page-header">
            <h1>Laporan</h1>
            <div class="breadcrumb">Beranda &gt; <span>Laporan</span></div>
        </div>

                    <p class="form-message error" role="alert"></p>
                            <p class="form-message error" role="alert"></p>
        
        <section class="stats-grid" aria-label="Ringkasan laporan">
            <div class="stat-card blue">
                <div class="stat-label">Barang Tampil</div>
                <div class="stat-value"></div>
            </div>
            <div class="stat-card emerald">
                <div class="stat-label">Total Stok Masuk</div>
                <div class="stat-value"></div>
            </div>
            <div class="stat-card amber">
                <div class="stat-label">Total Stok Keluar</div>
                <div class="stat-value"></div>
            </div>
        </section>

        <section class="history-panel" aria-labelledby="report-title">
            <div class="history-heading">
                <h2 id="report-title">Rekap Stok Barang</h2>
            </div>

            <form class="filter-toolbar" method="get" action="laporan.php">
                <input type="text" name="q" value=""
                    placeholder="Cari nama barang..." aria-label="Cari nama barang">
                <select name="kategori" aria-label="Filter kategori">
                    <option value="">Semua Kategori</option>
                                            <option value=""
                            >
                                                    </option>
                                    </select>
                <span class="date-field" data-date-field>
                    <input type="date" name="tanggal_mulai" class="mutation-date-input"
                        value="" aria-label="Tanggal mulai" title="Tanggal mulai">
                    <span class="date-field-placeholder" aria-hidden="true">Dari tanggal</span>
                </span>
                <span class="date-field" data-date-field>
                    <input type="date" name="tanggal_selesai" class="mutation-date-input"
                        value="" aria-label="Tanggal selesai" title="Tanggal selesai">
                    <span class="date-field-placeholder" aria-hidden="true">Sampai tanggal</span>
                </span>
                <button class="secondary-button" type="submit">Filter</button>
                <a class="secondary-button" href="laporan.php">Hapus Filter</a>
                <a class="mutation-save-button toolbar-spacer" href="laporan-export.php?">Cetak Laporan (Excel)</a>
            </form>

            <div class="table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Nama Barang</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Satuan</th>
                            <th scope="col">Stok Awal</th>
                            <th scope="col">Masuk</th>
                            <th scope="col">Keluar</th>
                            <th scope="col">Stok Akhir</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                                                    <tr>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td><span class="status-badge "></span></td>
                            </tr>
                                                                            <tr><td class="empty-history" colspan="9">
                                                            </td></tr>
                                            </tbody>
                                            <tfoot>
                            <tr class="report-total">
                                <td colspan="4">Total</td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tfoot>
                                    </table>
            </div>
        </section>

        <section class="history-panel" aria-labelledby="hampir-habis-title">
            <div class="history-heading">
                <h2 id="hampir-habis-title">Barang Hampir Habis</h2>
            </div>
            <p class="belanja-summary">
                Barang dengan stok saat ini sama dengan atau di bawah stok minimum.
                 barang perlu dibeli.
            </p>
            <div class="table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Nama Barang</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Satuan</th>
                            <th scope="col">Stok</th>
                            <th scope="col">Stok Min</th>
                            <th scope="col">Kekurangan</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                                                    <tr>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td><span class="status-badge "></span></td>
                            </tr>
                                                                            <tr><td class="empty-history" colspan="8">
                                                            </td></tr>
                                            </tbody>
                                            <tfoot>
                            <tr class="report-total">
                                <td colspan="5">Jumlah barang: </td>
                                <td colspan="2">Kekurangan</td>
                                <td></td>
                            </tr>
                        </tfoot>
                                    </table>
            </div>
        </section>

        <section class="history-panel" aria-labelledby="riwayat-laporan-title">
            <div class="history-heading">
                <h2 id="riwayat-laporan-title">Riwayat Perubahan Stok</h2>
            </div>
            <p class="belanja-summary">
                Mutasi Masuk/Keluar sesuai periode dan filter di atas. Total:
                 mutasi,
                masuk ,
                keluar .
            </p>
            <div class="table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th scope="col">No</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Nama Barang</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Jenis</th>
                            <th scope="col">Jumlah</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                                                    <tr>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                                                                            <tr><td class="empty-history" colspan="7">
                                                            </td></tr>
                                            </tbody>
                                            <tfoot>
                            <tr class="report-total">
                                <td colspan="5">Total mutasi: </td>
                                <td colspan="2">
                                    Masuk  /
                                    Keluar                                 </td>
                            </tr>
                        </tfoot>
                                    </table>
            </div>
        </section>
    </main>
    </div>
    <script>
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
    </script>
</body>
</html>
