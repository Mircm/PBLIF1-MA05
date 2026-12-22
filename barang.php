<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'barang';
$headerSearchAction = 'barang.php';
$headerSearchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> | Stok &amp; Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
    <style>
        .filter-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 16px;
        }
        .filter-toolbar input[type="text"],
        .filter-toolbar select {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.9rem;
            background: #fff;
        }
        .filter-toolbar input[type="text"] {
            flex: 1 1 200px;
        }
        .filter-toolbar .toolbar-spacer {
            margin-left: auto;
        }
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-weight: 600;
            font-size: 0.85rem;
            white-space: nowrap;
        }
        .status-aman { color: #15803d; }
        .status-rendah { color: #b45309; }
        .status-habis { color: #b91c1c; }
        .table-footer-meta {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 14px;
            font-size: 0.85rem;
            color: #475569;
        }
        .pagination-links {
            display: flex;
            gap: 4px;
            align-items: center;
        }
        .pagination-links a,
        .pagination-links span {
            padding: 5px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            text-decoration: none;
            color: #1e293b;
            background: #fff;
        }
        .pagination-links .active {
            background: #1e293b;
            color: #fff;
            border-color: #1e293b;
        }
        .pagination-links .disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        /* Wireframe Form Layout Styling */
        .form-layout-grid {
            display: grid;
            grid-template-columns: 1fr 280px;
            gap: 24px;
            align-items: start;
        }
        @media (max-width: 900px) {
            .form-layout-grid {
                grid-template-columns: 1fr;
            }
        }
        .form-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 24px;
        }
        .form-card-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .form-card-grid .full-width {
            grid-column: span 2;
        }
        @media (max-width: 600px) {
            .form-card-grid {
                grid-template-columns: 1fr;
            }
            .form-card-grid .full-width {
                grid-column: span 1;
            }
        }
        .info-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 20px;
        }
        .info-card h3 {
            margin-top: 0;
            font-size: 1rem;
            color: #1e293b;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .info-card ul {
            margin: 0;
            padding-left: 18px;
            font-size: 0.85rem;
            color: #475569;
            line-height: 1.5;
        }
        .info-card li {
            margin-bottom: 8px;
        }
        .form-actions-bar {
            display: flex;
            gap: 12px;
            margin-top: 24px;
            border-top: 1px solid #e2e8f0;
            padding-top: 16px;
        }
    </style>
</head>
<body>
    
    <?php require __DIR__ . '/includes/app-header.php'; ?>
        <main class="content">
                            <div class="page-header">
                    <h1></h1>
                    <div class="breadcrumb">Beranda &gt; Data Barang &gt; <span> (halaman yang sama dipakai untuk Ubah Barang)</span></div>
                </div>

                                    <p class="form-message " role="status"></p>
                
                <div class="form-layout-grid">
                    <div class="form-card">
                        <form method="post" action="barang.php">
                            <input type="hidden" name="csrf_token" value="">
                            <input type="hidden" name="action" value="">
                            <input type="hidden" name="id_barang" value="">

                            <div class="form-card-grid">
                                <label class="content-field full-width">Kategori *
                                    <select name="id_kategori" required>
                                        <option value="">Pilih kategori</option>
                                                                                    <option value="" >
                                                                                            </option>
                                                                            </select>
                                </label>

                                <label class="content-field full-width">Nama Barang *
                                    <input type="text" name="nama_barang" maxlength="100" value="" placeholder="Contoh: Beras" required>
                                    <span class="field-hint">Nama barang wajib diisi</span>
                                </label>

                                <label class="content-field">Satuan *
                                    <input type="text" name="satuan" maxlength="20" value="" placeholder="kg / liter / pcs / botol" required>
                                </label>

                                <label class="content-field">Stok Saat Ini *
                                    <input type="number" id="barang-stok" value="" readonly aria-describedby="stok-hint">
                                    <span class="field-hint" id="stok-hint">Stok hanya berubah lewat halaman Mutasi Stok.</span>
                                </label>

                                <label class="content-field">Stok Minimum *
                                    <input type="number" name="stok_minimum" min="0" value="" required>
                                    <span class="field-hint">Stok minimum harus berupa angka &ge; 0</span>
                                </label>

                                <label class="content-field">Lokasi Penyimpanan *
                                    <input type="text" name="lokasi" maxlength="100" value="" placeholder="Contoh: Dapur - Rak 1" required>
                                </label>
                            </div>

                            <div class="form-actions-bar">
                                <button class="mutation-save-button" type="submit">Simpan</button>
                                <a class="secondary-button" href="barang.php" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Batal</a>
                            </div>
                        </form>
                    </div>

                    <div class="info-card">
                        <h3>Ketentuan Pengisian</h3>
                        <ul>
                            <li>Tanda * wajib diisi.</li>
                            <li>Stok minimum menjadi acuan status barang aman atau rendah.</li>
                            <li>Perubahan stok barang dilakukan melalui menu Mutasi Stok.</li>
                            <li>Setelah Simpan, tanda atau data akan langsung diperbarui dalam tabel utama.</li>
                        </ul>
                    </div>
                </div>

            
                <div class="page-header">
                    <h1>Data Barang</h1>
                    <div class="breadcrumb">Beranda &gt; <span>Data Barang</span></div>
                </div>

                                    <p class="form-message success" role="status">Tambahkan <a href="kategori.php">kategori</a> terlebih dahulu sebelum membuat barang.</p>
                                                    <p class="form-message error" role="alert"></p>
                                                    <p class="form-message " role="status"></p>
                
                <dialog class="mutation-dialog delete-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
                    <div class="dialog-heading">
                        <h2 id="delete-dialog-title">Hapus Data Barang</h2>
                        <button class="dialog-close" type="button" data-close-delete aria-label="Tutup popup">&times;</button>
                    </div>
                    <p id="delete-dialog-message">Yakin ingin menghapus data barang ini?</p>
                    <form method="post" action="barang.php" class="dialog-actions">
                        <input type="hidden" name="csrf_token" value="">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_barang" id="delete-barang-id" value="">
                        <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                        <button class="secondary-button" type="button" data-close-delete>Batal</button>
                    </form>
                </dialog>

                <section class="history-panel" aria-labelledby="history-title">
                    <form class="filter-toolbar" method="get" action="barang.php">
                        <input type="text" name="nama" value="" placeholder="Cari nama barang...">

                        <select name="kategori" aria-label="Filter Kategori">
                            <option value="0">Semua Kategori</option>
                                                            <option value="" >
                                                                    </option>
                                                    </select>

                        <select name="lokasi" aria-label="Filter Lokasi">
                            <option value="">Semua Lokasi</option>
                                                            <option value="" >
                                                                    </option>
                                                    </select>

                        <select name="status" aria-label="Filter Status">
                            <option value="">Semua Status</option>
                            <option value="aman" >+ Aman</option>
                            <option value="rendah" >&#9650; Rendah</option>
                            <option value="habis" >&#10005; Habis</option>
                        </select>

                        <button class="secondary-button" type="submit">Filter</button>

                        <a class="mutation-save-button toolbar-spacer" href="barang.php?action=create" style="text-decoration:none; display:inline-flex; align-items:center;">+ Tambah Barang</a>
                    </form>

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
                                    <th scope="col">Lokasi</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Perlu Dibeli</th>
                                    <th scope="col">Aksi</th>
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
                                        <td style="text-align:center;">
                                            <input type="checkbox"  disabled aria-label="Perlu dibeli">
                                        </td>
                                        <td>
                                            <div class="history-actions">
                                                <a class="table-button" href="barang.php?edit=" style="text-decoration:none; display:inline-flex; align-items:center;">Edit</a>
                                                <button class="table-button" type="button"
                                                    data-delete-barang
                                                    data-id=""
                                                    data-nama-barang="">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                                                                                    <tr><td class="empty-history" colspan="10">
                                                                            </td></tr>
                                                            </tbody>
                        </table>
                    </div>

                    <div class="table-footer-meta">
                        <div>
                            <p style="margin:0 0 4px;">Indikator: <strong>+ Aman</strong> (stok &gt; minimum) &nbsp; <strong>&#9650; Rendah</strong> (stok &le; minimum) &nbsp; <strong>&#10005; Habis</strong> (stok = 0)</p>
                            <p style="margin:0;">Menampilkan - dari  barang</p>
                        </div>

                                                    <nav class="pagination-links" aria-label="Navigasi halaman">
                                <a class="" href="">&lt;</a>
                                                                    <a class="" href=""></a>
                                                                <a class="" href="">&gt;</a>
                            </nav>
                                            </div>
                </section>
                    </main>
    </div>
    <script>
        const deleteDialog = document.getElementById('delete-dialog');

        if (deleteDialog) {
            document.querySelectorAll('[data-delete-barang]').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.getElementById('delete-barang-id').value = button.dataset.id;
                    document.getElementById('delete-dialog-message').textContent =
                        'Hapus data barang "' + button.dataset.namaBarang + '"?';
                    deleteDialog.showModal();
                });
            });

            document.querySelectorAll('[data-close-delete]').forEach(function (button) {
                button.addEventListener('click', function () {
                    deleteDialog.close();
                });
            });

            deleteDialog.addEventListener('click', function (event) {
                if (event.target === deleteDialog) {
                    deleteDialog.close();
                }
            });
        }
    </script>
</body>
</html>