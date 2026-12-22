<?php
include 'koneksi.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['konfirmasi_password'] ?? '';

    if ($name === '' || $username === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $message = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Format email tidak valid. Contoh: nama@email.com.';
    } elseif (strlen($password) < 6) {
        $message = 'Password harus terdiri dari minimal 6 karakter.';
    } elseif ($password !== $confirmPassword) {
        $message = 'Konfirmasi password tidak sama dengan password.';
    } else {
        $nameDb = mysqli_real_escape_string($koneksi, $name);
        $usernameDb = mysqli_real_escape_string($koneksi, $username);
        $emailDb = mysqli_real_escape_string($koneksi, $email);

        $cek = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$usernameDb' OR email = '$emailDb'");
        if (mysqli_num_rows($cek) > 0) {
            $message = 'Username atau email sudah terdaftar.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $simpan = mysqli_query($koneksi, "INSERT INTO users (nama_lengkap, username, email, password_hash)
                VALUES ('$nameDb', '$usernameDb', '$emailDb', '$hashed_password')");
            if ($simpan) {
                echo "<script>alert('Registrasi berhasil!'); window.location='login.php';</script>";
                exit;
            } else {
                $message = 'Registrasi gagal: ' . mysqli_error($koneksi);
            }
        }
    }
}
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi | Stok & Belanja Kebutuhan Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css">
</head>
<body>
    <main class="auth-page register-page">
        <section class="auth-card">
            <header class="brand-header">
                <span class="brand-icon">
                    <img src="Assets/icons/stok-belanja.svg" alt="">
                </span>
                <div class="brand-text">
                    <h1>Stok & Belanja</h1>
                    <p>Kebutuhan Rumah Tangga</p>
                </div>
            </header>

            <div class="auth-content">
                <h2>Registrasi</h2>
                <p class="subtitle">Buat akun Pengguna Rumah/Kos</p>

                <form class="auth-form" action="regist.php" method="post">
                    <label for="nama-lengkap">Nama Lengkap *</label>
                    <input
                        id="nama-lengkap"
                        name="nama_lengkap"
                        type="text"
                        maxlength="100"
                        autocomplete="name"
                        placeholder="Masukkan nama lengkap"
                        required
                    >

                    <label for="username">Username *</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        maxlength="50"
                        autocomplete="username"
                        placeholder="Masukkan username"
                        required
                    >

                    <label for="email">Email *</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        maxlength="190"
                        autocomplete="email"
                        placeholder="Masukkan email"
                        required
                    >

                    <div class="password-label">
                        <label for="password">Password *</label>
                        <button
                            class="password-toggle"
                            type="button"
                            aria-controls="password"
                            aria-label="Tampilkan password"
                        >Lihat</button>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Minimal 6 karakter"
                        minlength="6"
                        required
                    >

                    <div class="password-label">
                        <label for="konfirmasi-password">Konfirmasi Password *</label>
                        <button
                            class="password-toggle"
                            type="button"
                            aria-controls="konfirmasi-password"
                            aria-label="Tampilkan password"
                        >Lihat</button>
                    </div>
                    <input
                        id="konfirmasi-password"
                        name="konfirmasi_password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Ulangi password"
                        minlength="6"
                        required
                    >

                    <?php if ($message !== ''): ?>
                    <p class="form-message error" role="alert"><?= htmlspecialchars($message) ?></p>
                    <?php endif; ?>
                    
                    <button class="submit-button" type="submit">Daftar</button>
                </form>

                <hr>
                <p class="switch-prompt">Sudah punya akun? <a href="login.php">Login</a></p>
            </div>
        </section>
    </main>
    <script>
        document.querySelectorAll(".password-toggle").forEach(function (toggle) {
            const passwordInput = document.getElementById(toggle.getAttribute("aria-controls"));

            toggle.addEventListener("click", function () {
                const isPasswordHidden = passwordInput.type === "password";
                passwordInput.type = isPasswordHidden ? "text" : "password";
                toggle.textContent = isPasswordHidden ? "Sembunyikan" : "Lihat";
                toggle.setAttribute(
                    "aria-label",
                    isPasswordHidden ? "Sembunyikan password" : "Tampilkan password"
                );
            });
        });
    </script>
</body>
</html>