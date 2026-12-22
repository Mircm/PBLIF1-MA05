<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$namaPengguna = $_SESSION['current_user'] ?? 'Pengguna';
$activePage = 'kategori';
$headerSearchAction = 'kategori.php';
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
        .kategori-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
            margin-bottom: 14px;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .filter-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #1e293b;
        }
        .filter-group input[type="text"] {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.9rem;
            background: #fff;
            min-width: 200px;
        }
        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-left: auto;
        }
        .field-hint {
            display: block;
            margin-top: 4px;
            font-size: 0.78rem;
            color: #64748b;
        }
        .table-footer-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
            font-size: 0.85rem;
            color: #475569;
        }
        .pagination-links {
            display: flex;
            gap: 4px;
        }
        .pagination-links a {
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
                    <div class="breadcrumb">Beranda &gt; Kategori &gt; <span></span></div>
                </div>

                                    <p class="form-message " role="status"></p>
                
                <div class="form-layout-grid">
                    <div class="form-card">
                        <form method="post" action="kategori.php">
                            <input type="hidden" name="csrf_token" value="">
                            <input type="hidden" name="action" value="">
                            <input type="hidden" name="id_kategori" value="">

                            <label class="content-field">Nama Kategori *
                                <input type="text" name="nama_kategori" maxlength="50"
                                       value=""
                                       placeholder="Contoh: Bahan Pokok" required>
                                <small class="field-hint">Maksimal 50 karakter</small>
                            </label>

                            <div class="form-actions-bar">
                                <button class="mutation-save-button" type="submit">Simpan</button>
                                <a class="secondary-button" href="kategori.php" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Batal</a>
                            </div>
                        </form>
                    </div>

                    <div class="info-card">
                        <h3>Ketentuan Pengisian</h3>
                        <ul>
                            <li>Tanda * wajib diisi.</li>
                            <li>Kategori yang masih dipakai barang tidak dapat dihapus.</li>
                            <li>Nama kategori bersifat unik dan tidak boleh sama persis.</li>
                            <li>Setelah Simpan, data akan langsung diperbarui dalam tabel utama.</li>
                        </ul>
                    </div>
                </div>

            
                <div class="page-header">
                    <h1>Kategori Barang</h1>
                    <div class="breadcrumb">Beranda &gt; <span>Kategori</span></div>
                </div>

                                    <p class="form-message error" role="alert"></p>
                                                    <p class="form-message " role="status"></p>
                
                <section class="history-panel" aria-labelledby="kategori-list-title">
                    <form class="kategori-toolbar" method="get" action="kategori.php">
                        <div class="filter-group">
                            <label for="filter-kategori-cari">Cari Kategori</label>
                            <input type="text" id="filter-kategori-cari" name="q" value="" placeholder="Cari nama kategori...">
                        </div>
                        <div class="filter-actions">
                            <button class="secondary-button" type="submit">Cari</button>
                            <a class="mutation-save-button btn-tambah" href="kategori.php?action=create" style="text-decoration:none; display:inline-flex; align-items:center;">+ Tambah</a>
                        </div>
                    </form>

                    <div class="table-wrap">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">Nama Kategori</th>
                                    <th scope="col">Jumlah Barang</th>
                                    <th scope="col">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                                                    <tr>
                                        <td></td>
                                        <td></td>
                                        <td style="text-align:center;"></td>
                                        <td>
                                            <div class="history-actions">
                                                <a class="table-button" href="kategori.php?edit=" style="text-decoration:none; display:inline-flex; align-items:center;">Edit</a>
                                                <button class="table-button" type="button"
                                                    data-delete-kategori
                                                    data-id=""
                                                    data-nama=""
                                                    data-jumlah="">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                                                                                    <tr>
                                        <td class="empty-history" colspan="4">
                                                                                    </td>
                                    </tr>
                                                            </tbody>
                        </table>
                    </div>

                    <div class="table-footer-meta">
                        <span>Menampilkan - dari  kategori</span>
                                                    <nav class="pagination-links" aria-label="Navigasi halaman kategori">
                                <a class="" href="">&lt;</a>
                                                                    <a class="" href=""></a>
                                                                <a class="" href="">&gt;</a>
                            </nav>
                                            </div>
                </section>

                <!-- Dialog Konfirmasi Hapus Kategori -->
                <dialog class="mutation-dialog delete-dialog" id="delete-kategori-dialog" aria-labelledby="delete-kat-title">
                    <div class="dialog-heading">
                        <h2 id="delete-kat-title">Hapus Kategori</h2>
                        <button class="dialog-close" type="button" data-close-del-kat aria-label="Tutup popup">&times;</button>
                    </div>
                    <p id="delete-kat-message">Yakin ingin menghapus kategori ini?</p>
                    <form method="post" action="kategori.php" class="dialog-actions">
                        <input type="hidden" name="csrf_token" value="">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_kategori" id="delete-kat-id" value="">
                        <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                        <button class="secondary-button" type="button" data-close-del-kat>Batal</button>
                    </form>
                </dialog>
                    </main>
    </div>

    <script>
        const deleteKatDialog = document.getElementById('delete-kategori-dialog');

        if (deleteKatDialog) {
            document.querySelectorAll('[data-delete-kategori]').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.getElementById('delete-kat-id').value = button.dataset.id;
                    document.getElementById('delete-kat-message').textContent =
                        'Hapus kategori "' + button.dataset.nama + '"?';
                    deleteKatDialog.showModal();
                });
            });

            document.querySelectorAll('[data-close-del-kat]').forEach(function (button) {
                button.addEventListener('click', function () {
                    deleteKatDialog.close();
                });
            });

            deleteKatDialog.addEventListener('click', function (event) {
                if (event.target === deleteKatDialog) {
                    deleteKatDialog.close();
                }
            });
        }
    </script>
</body>
</html>