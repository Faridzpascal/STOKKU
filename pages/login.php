
<?php

$page_title = 'Login';

session_start();

require_once __DIR__ . '/../config/koneksi.php';

$errors = array();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Mengambil data dari form
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi username
    if (empty($username)) {
        $errors[] = 'Username harus diisi.';
    }

    // Validasi password
    if (empty($password)) {
        $errors[] = 'Password harus diisi.';
    }

    // Jika tidak ada error validasi
    if (empty($errors)) {

        // Mencari akun berdasarkan username
        $q = "SELECT id, nama, username, password_hash
              FROM users
              WHERE username = ?
              LIMIT 1";

        $stmt = mysqli_prepare($koneksi, $q);

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);

            mysqli_stmt_bind_result(
                $stmt,
                $id,
                $nama,
                $username_db,
                $password_hash
            );

            // Memeriksa apakah username ditemukan
            if (mysqli_stmt_fetch($stmt)) {

                // Memeriksa kecocokan password
                if (password_verify($password, $password_hash)) {

                    // Membuat session pengguna
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $id;
                    $_SESSION['nama'] = $nama;
                    $_SESSION['username'] = $username_db;

                    mysqli_stmt_close($stmt);

                    // Mengarahkan pengguna ke dashboard
                    header("Location: products/dashboard.php");
                    exit();

                } else {
                    $errors[] = 'Username atau password salah.';
                }

            } else {
                $errors[] = 'Username atau password salah.';
            }

            mysqli_stmt_close($stmt);

        } else {
            $errors[] = 'Terjadi kesalahan saat memproses login.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - StokKu</title>

    <link rel="preload" href="../assets/fonts/Etna.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="../assets/css/login.css">
</head>

<body>

    <main class="login-container">
        <section class="login-card">

            <h1 class="login-title">STOKKU</h1>

            <?php

            // Menampilkan pesan error
            if (!empty($errors)) {

                echo '<div class="error-message">';

                foreach ($errors as $msg) {
                    echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '<br>';
                }

                echo '</div>';
            }

            ?>

            <form class="login-form" action="login.php" method="POST">

                <div class="form-group">
                    <input
                        type="text"
                        name="username"
                        placeholder="Username"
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

                <p class="register-text">
                    Belum punya akun?
                    <a href="register.php">Daftar</a>
                </p>

                <button type="submit" class="login-button">
                    Login
                </button>

            </form>

        </section>
    </main>

</body>
</html>
