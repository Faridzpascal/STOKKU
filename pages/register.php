
<?php

$page_title = 'Register';

require_once __DIR__ . '/../config/koneksi.php';

$errors = array();
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Mengambil data dari form
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi nama
    if (empty($nama)) {
        $errors[] = 'Nama lengkap harus diisi.';
    }

    // Validasi username
    if (empty($username)) {
        $errors[] = 'Username harus diisi.';
    } elseif (strlen($username) > 50) {
        $errors[] = 'Username maksimal 50 karakter.';
    }

    // Validasi password
    if (empty($password)) {
        $errors[] = 'Password harus diisi.';
    }

    // Jika tidak ada error
    if (empty($errors)) {

        // Memeriksa apakah username sudah digunakan
        $q = "SELECT id FROM users WHERE username = ?";

        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {

            $errors[] = 'Username sudah digunakan.';

        } else {

            // Mengamankan password menggunakan hash
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Menyimpan data pengguna
            $q = "INSERT INTO users (nama, username, password_hash)
                  VALUES (?, ?, ?)";

            $stmt_insert = mysqli_prepare($koneksi, $q);

            mysqli_stmt_bind_param(
                $stmt_insert,
                "sss",
                $nama,
                $username,
                $password_hash
            );

            $r = mysqli_stmt_execute($stmt_insert);

            if ($r) {
                $success = 'Registrasi berhasil! Silakan login.';
            } else {
                $errors[] = 'Kamu belum berhasil mendaftar. Silakan coba lagi.';
            }

            mysqli_stmt_close($stmt_insert);
        }

        mysqli_stmt_close($stmt);
    }
}

?>

<!-- Tampilan HTML -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - StokKu</title>

    <link rel="preload" href="../assets/fonts/Etna.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="../assets/css/register.css">
</head>

<body>

    <main class="register-container">
        <section class="register-card">

            <h1 class="register-title">STOKKU</h1>

            <?php
            // Menampilkan pesan error
            if (!empty($errors)) {
                echo '<div class="error-message">';

                foreach ($errors as $msg) {
                    echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '<br>';
                }

                echo '</div>';
            }

            // Menampilkan pesan berhasil
            if (!empty($success)) {
                echo '<div class="success-message">';
                echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8');
                echo '<br><a href="login.php">Login sekarang</a>';
                echo '</div>';
            }
            ?>

            <form class="register-form" action="register.php" method="POST">

                <div class="form-group">
                    <input
                        type="text"
                        name="nama"
                        placeholder="Nama Lengkap"
                        maxlength="100"
                        value="<?= htmlspecialchars($nama ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <input
                        type="text"
                        name="username"
                        placeholder="Username"
                        maxlength="50"
                        value="<?= htmlspecialchars($username ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <input
                        type="password"
                        name="password"
                        placeholder="Password"
                        required
                    >
                </div>

                <p class="login-text">
                    Sudah punya akun?
                    <a href="login.php">Login</a>
                </p>

                <button type="submit" class="register-button">
                    Daftar
                </button>

            </form>

        </section>
    </main>

</body>
</html>
