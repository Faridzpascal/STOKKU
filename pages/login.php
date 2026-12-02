
<?php

$page_title = 'Login';

session_start();

require('../config/koneksi.php');

$errors = array();

// Memeriksa apakah form sudah dikirim
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Mengambil data dari form
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Validasi username
    if (empty($username)) {
        $errors[] = 'Username harus diisi.';
    }

    // Validasi password
    if (empty($password)) {
        $errors[] = 'Password harus diisi.';
    }

    // Jika tidak ada error
    if (empty($errors)) {

        // Mengamankan username untuk query SQL
        $username = mysqli_real_escape_string($koneksi, $username);

        // Mencari username di database
        $q = "SELECT * FROM users WHERE username = '$username'";

        $r = mysqli_query($koneksi, $q);

        // Memeriksa hasil query
        if ($r) {

            // Menghitung jumlah data
            $num = mysqli_num_rows($r);

            if ($num > 0) {

                // Mengambil data pengguna
                $row = mysqli_fetch_array($r, MYSQLI_ASSOC);

                // Memeriksa password
                if (password_verify($password, $row['password_hash'])) {

                    // Membuat session pengguna
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['nama'] = $row['nama'];
                    $_SESSION['username'] = $row['username'];

                    // Mengarahkan ke dashboard
                    header('Location: products/dashboard.php');
                    exit();

                } else {

                    $errors[] = 'Username atau password salah.';

                }

            } else {

                $errors[] = 'Username atau password salah.';

            }

            mysqli_free_result($r);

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
                    echo $msg . '<br>';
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
