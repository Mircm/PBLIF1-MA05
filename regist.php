<?php
session_start();
require __DIR__ . '/db.php';

$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = is_string($_POST['nama_lengkap'] ?? null) ? trim($_POST['nama_lengkap']) : '';
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmPassword = is_string($_POST['konfirmasi_password'] ?? null) ? $_POST['konfirmasi_password'] : '';

    if ($name === '' || $username === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $message = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Format email tidak valid. Contoh: nama@email.com.';
    } elseif (strlen($password) < 6) {
        $message = 'Password harus terdiri dari minimal 6 karakter.';
    } elseif ($password !== $confirmPassword) {
        $message = 'Konfirmasi password tidak sama dengan password.';
    } else {
        try {
            $pdo = getDatabaseConnection();
            $statement = $pdo->prepare(
                'SELECT username, email FROM users
                 WHERE username = :username OR email = :email
                 LIMIT 1'
            );
            $statement->execute([
                'username' => $username,
                'email' => $email,
            ]);
            $existingUser = $statement->fetch();

            if ($existingUser) {
                if (strcasecmp($username, $existingUser['username']) === 0) {
                    $message = 'Username sudah digunakan. Silakan pilih username lain.';
                } else {
                    $message = 'Email sudah terdaftar. Silakan gunakan email lain.';
                }
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO users (nama_lengkap, username, email, password_hash)
                     VALUES (:nama_lengkap, :username, :email, :password_hash)'
                );
                $statement->execute([
                    'nama_lengkap' => $name,
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $_SESSION['flash_message'] = 'Registrasi berhasil. Silakan masuk dengan akun baru Anda.';
                $_SESSION['flash_type'] = 'success';
                header('Location: login.php');
                exit;
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            if ($exception->getCode() === '23000') {
                $message = 'Username atau email sudah terdaftar.';
            } else {
                $message = 'Registrasi gagal. Pastikan MySQL Laragon aktif dan tabel users sudah tersedia.';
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
                        <p class="form-message <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>" role="alert">
                            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                        </p>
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