# PBLIF1-MA05
PBL Semester 1: Aplikasi Stok dan Belanja Kebutuhan Rumah Tangga

# Menyiapkan Database

1. Jalankan MySQL dari Laragon.
2. Buka phpMyAdmin, pilih **Import**, lalu impor file `database.sql` dari folder proyek ini.
3. Jika database lama sudah memiliki tabel `mutasi_stok` dengan kolom `barang`, impor `database.sql` terlebih dahulu, tambahkan kategori dan barang yang namanya cocok dengan data lama, lalu jalankan `migrate-mutasi-stok.sql` satu kali. Migrasi menautkan nama barang yang unik ke tabel `barang`; riwayat yang tidak cocok, memiliki nama barang ganda, atau memiliki keterangan lebih dari 150 karakter tetap tersimpan di `mutasi_stok_lama` dan ditampilkan sebagai hasil yang perlu ditinjau.
4. Buat akun melalui `regist.php`, lalu masuk melalui `login.php`. Akun disimpan di database `pblif1-ma05`, tabel `users`; password disimpan dalam bentuk hash. Buat kategori di `kategori.PHP` sebelum menambahkan barang melalui `barang.php`.
5. Data master memakai relasi `barang.id_kategori` ke `kategori.id_kategori`; riwayat `mutasi_stok` mengacu ke `barang.id_barang`. Mutasi hanya mencatat riwayat dan tidak mengubah nilai stok. Halaman Mutasi Stok menyediakan pencarian nama barang/keterangan serta filter jenis dan rentang tanggal.
6. Pengaturan koneksi default Laragon (`127.0.0.1`, pengguna `root`, tanpa password) ada di `db.php`. Sesuaikan file tersebut jika kredensial MySQL berbeda.

# Team

- Ahmad Yasin (Ketua Team)
- Muhamad Ircham Maulana (Anggota)

# POLIBATAM
