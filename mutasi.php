<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mutasi Stok | Stok & Belanja Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css?v=">
    <link rel="icon" type="image/svg+xml" href="Assets/icons/stok-belanja.svg">
</head>
<body>
    
        <main class="content">
            <div class="page-header">
                <h1>Mutasi Stok</h1>
                <div class="breadcrumb">Beranda &gt; <span>Mutasi Stok</span></div>
            </div>

                            <p class="form-message error" role="alert"></p>
                                        <p class="form-message error" role="alert"></p>
                                        <p class="form-message success" role="status">Tambahkan <a href="barang.php">barang</a> terlebih dahulu sebelum mencatat mutasi.</p>
                                        <p class="form-message " role="status"></p>
            
            <dialog class="mutation-dialog" id="mutation-dialog" aria-labelledby="mutation-dialog-title">
                <div class="dialog-heading">
                    <h2 id="mutation-dialog-title"></h2>
                    <button class="dialog-close" type="button" data-close-mutation aria-label="Tutup popup">&times;</button>
                </div>
                <form class="mutation-form" method="post" action="mutasi.php">
                    <input type="hidden" name="csrf_token" value="">
                    <input type="hidden" name="action" value="">
                    <input type="hidden" name="id_mutasi" value="">

                    <label class="content-field">Nama Barang *
                        <select name="id_barang" required>
                            <option value="">Pilih barang</option>
                                                            <option value="" >
                                     ()
                                </option>
                                                    </select>
                    </label>
                    <fieldset class="content-field mutation-type-field">
                        <legend>Jenis *</legend>
                        <div class="mutation-type-options">
                            <label><input type="radio" name="jenis" value="Masuk"  required> Masuk</label>
                            <label><input type="radio" name="jenis" value="Keluar" > Keluar</label>
                        </div>
                    </fieldset>
                    <label class="content-field">Jumlah *
                        <input type="number" name="jumlah" min="1" max="2147483647" value="" required>
                    </label>
                    <label class="content-field">Tanggal *
                        <input type="date" name="tanggal" value="" required>
                    </label>
                    <label class="content-field mutation-description">Keterangan
                        <input type="text" name="keterangan" maxlength="150" value="" placeholder="Contoh: Beli di pasar">
                    </label>
                    <div class="mutation-actions">
                        <button class="mutation-save-button" type="submit"></button>
                        <button class="secondary-button" type="button" data-close-mutation>Batal</button>
                    </div>
                </form>
            </dialog>

            <dialog class="mutation-dialog delete-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
                <div class="dialog-heading">
                    <h2 id="delete-dialog-title">Hapus Riwayat Mutasi</h2>
                    <button class="dialog-close" type="button" data-close-delete aria-label="Tutup popup">&times;</button>
                </div>
                <p id="delete-dialog-message">Yakin ingin menghapus riwayat mutasi ini?</p>
                <form method="post" action="mutasi.php" class="dialog-actions">
                    <input type="hidden" name="csrf_token" value="">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_mutasi" id="delete-mutation-id" value="">
                    <button class="delete-confirm-button" type="submit">Ya, Hapus</button>
                    <button class="secondary-button" type="button" data-close-delete>Batal</button>
                </form>
            </dialog>

            <section class="history-panel" aria-labelledby="history-title">
                <div class="history-heading">
                    <h2 id="history-title">Riwayat Stok</h2>
                </div>
                                <form class="filter-toolbar" method="get" action="mutasi.php">
                    <input type="hidden" name="q" value="">
                    <input type="text" name="nama" value=""
                        placeholder="Cari nama barang..." aria-label="Cari nama barang">
                    <select name="jenis" aria-label="Filter jenis mutasi">
                        <option value="">Semua Jenis</option>
                        <option value="Masuk" >Masuk</option>
                        <option value="Keluar" >Keluar</option>
                    </select>
                                        <span class="date-field" data-date-field>
                        <input type="date" name="tanggal_mulai" class="mutation-date-input"
                            value="" aria-label="Tanggal mulai" title="Tanggal mulai">
                        <span class="date-field-placeholder" aria-hidden="true">Tanggal mulai</span>
                    </span>
                    <span class="date-field" data-date-field>
                        <input type="date" name="tanggal_selesai" class="mutation-date-input"
                            value="" aria-label="Tanggal selesai" title="Tanggal selesai">
                        <span class="date-field-placeholder" aria-hidden="true">Tanggal selesai</span>
                    </span>
                    <button class="secondary-button" type="submit">Filter</button>
                    <a class="secondary-button" href="mutasi.php">Hapus Filter</a>
                    <button class="mutation-save-button toolbar-spacer" type="button" id="open-create-dialog">+ Catat Mutasi Stok</button>
                </form>
                <div class="table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Nama Barang</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Jumlah</th>
                                <th scope="col">Keterangan</th>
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
                                    <td>
                                        <div class="history-actions">
                                            <button class="table-button" type="button"
                                                data-edit-mutation
                                                data-id=""
                                                data-id-barang=""
                                                data-barang=""
                                                data-jenis=""
                                                data-jumlah=""
                                                data-tanggal=""
                                                data-keterangan="">Edit</button>
                                            <button class="table-button" type="button"
                                                data-delete-mutation
                                                data-id=""
                                                data-barang="">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                                                                                                                    <tr><td class="empty-history" colspan="7">
                                                                    </td></tr>
                                                    </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
    <script>
        const mutationDialog = document.getElementById('mutation-dialog');
        const deleteDialog = document.getElementById('delete-dialog');
        const mutationForm = mutationDialog.querySelector('form');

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

        function openMutationDialog(mode, data) {
            const fields = mutationForm.elements;
            mutationForm.reset();
            fields.namedItem('action').value = mode;
            fields.namedItem('id_mutasi').value = data ? data.id : '';
            fields.namedItem('id_barang').value = data ? data.idBarang : '';
            fields.namedItem('jenis').value = data ? data.jenis : 'Masuk';
            fields.namedItem('jumlah').value = data ? data.jumlah : '';
            fields.namedItem('tanggal').value = data ? data.tanggal : '';
            fields.namedItem('keterangan').value = data ? data.keterangan : '';
            document.getElementById('mutation-dialog-title').textContent =
                mode === 'update' ? 'Edit Mutasi Stok' : 'Catat Mutasi Stok';
            mutationForm.querySelector('[type="submit"]').textContent =
                mode === 'update' ? 'Simpan Perubahan' : 'Simpan Mutasi';
            mutationDialog.showModal();
        }

        document.getElementById('open-create-dialog').addEventListener('click', function () {
            openMutationDialog('create', null);
        });

        document.querySelectorAll('[data-edit-mutation]').forEach(function (button) {
            button.addEventListener('click', function () {
                openMutationDialog('update', {
                    id: button.dataset.id,
                    idBarang: button.dataset.idBarang,
                    barang: button.dataset.barang,
                    jenis: button.dataset.jenis,
                    jumlah: button.dataset.jumlah,
                    tanggal: button.dataset.tanggal,
                    keterangan: button.dataset.keterangan
                });
            });
        });

        document.querySelectorAll('[data-delete-mutation]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('delete-mutation-id').value = button.dataset.id;
                document.getElementById('delete-dialog-message').textContent =
                    'Hapus riwayat mutasi "' + button.dataset.barang + '"?';
                deleteDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-mutation]').forEach(function (button) {
            button.addEventListener('click', function () {
                mutationDialog.close();
            });
        });

        document.querySelectorAll('[data-close-delete]').forEach(function (button) {
            button.addEventListener('click', function () {
                deleteDialog.close();
            });
        });

        [mutationDialog, deleteDialog].forEach(function (dialog) {
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        });

                    mutationDialog.showModal();
            </script>
</body>
</html>
