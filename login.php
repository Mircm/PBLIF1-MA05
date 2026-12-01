<?php
session_start();
require __DIR__ . '/db.php';

$message = $_SESSION['flash_message'] ?? '';
$messageType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginName = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $messageType = 'error';

    if ($loginName === '' || $password === '') {
        $message = 'Username/email dan password wajib diisi.';
    } else {
        try {
            $pdo = getDatabaseConnection();
            $statement = $pdo->prepare(
                'SELECT id, nama_lengkap, username, email, password_hash
                 FROM users
                 WHERE username = :username OR email = :email
                 LIMIT 1'
            );
            $statement->execute([
                'username' => $loginName,
                'email' => $loginName,
            ]);
            $matchedUser = $statement->fetch();

            if ($matchedUser && password_verify($password, $matchedUser['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$matchedUser['id'];
                $_SESSION['current_user'] = $matchedUser['nama_lengkap'];
                header('Location: dashboard.php');
                exit;
            }

            $message = 'Username/email atau password salah. Periksa kembali data akun Anda.';
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $message = 'Tidak dapat memeriksa akun. Pastikan MySQL Laragon aktif dan tabel users sudah tersedia.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Stok & Belanja Kebutuhan Rumah Tangga</title>
    <link rel="stylesheet" href="Assets/css/styles.css">
</head>
<body>
    <main class="auth-page login-page">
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
                <h2>Login</h2>
                <p class="subtitle">Masuk untuk mengakses akun Anda</p>

                <form class="auth-form" action="login.php" method="post">
                    <label for="username">Username / Email</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        autocomplete="username"
                        placeholder="Masukkan username atau email Anda"
                        required
                    >

                    <div class="password-label">
                        <label for="password">Password</label>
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
                        autocomplete="current-password"
                        placeholder="Masukkan password Anda"
                        required
                    >

                    <?php if ($message !== ''): ?>
                        <p class="form-message <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>" role="alert">
                            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>

                    <button class="submit-button" type="submit">Masuk</button>
                </form>

                <hr>
                <p class="switch-prompt">Belum punya akun? <a href="regist.php">Registrasi</a></p>
            </div>
        </section>
    </main>
    <script>
        const passwordInput = document.getElementById("password");
        const passwordToggle = document.querySelector(".password-toggle");

        passwordToggle.addEventListener("click", function () {
            const isPasswordHidden = passwordInput.type === "password";
            passwordInput.type = isPasswordHidden ? "text" : "password";
            passwordToggle.textContent = isPasswordHidden ? "Sembunyikan" : "Lihat";
            passwordToggle.setAttribute(
                "aria-label",
                isPasswordHidden ? "Sembunyikan password" : "Tampilkan password"
            );
        });
    </script>
</body>
</html>