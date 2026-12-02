
<?php

$page_title = 'Register';

require('../config/koneksi.php');

$errors = array();
$success = '';

$nama = '';
$username = '';
$password = '';

// Memeriksa apakah form sudah dikirim
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Mengambil data dari form
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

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

        // Mengamankan data untuk query SQL
        $nama_db = mysqli_real_escape_string($koneksi, $nama);
        $username_db = mysqli_real_escape_string($koneksi, $username);

       
        // Memeriksa apakah username sudah digunakan
        $q = "SELECT id FROM users WHERE username = '$username_db'";

        $result = mysqli_query($koneksi, $q);

        if ($result) {

            // Menghitung jumlah username
            $num = mysqli_num_rows($result);

            // Melepaskan hasil query SELECT
            mysqli_free_result($result);

            if ($num > 0) {

                $errors[] = 'Username sudah digunakan.';

            } else {

                // Mengamankan password menggunakan hash
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $password_hash = mysqli_real_escape_string($koneksi, $password_hash);

                // Menyimpan data pengguna
                $q = "INSERT INTO users (nama, username, password_hash)
                    VALUES ('$nama_db', '$username_db', '$password_hash')";

                $result_insert = mysqli_query($koneksi, $q);

                if ($result_insert) {

                    $success = 'Registrasi berhasil! Silakan login.';

                } else {

                    $errors[] = 'Kamu belum berhasil mendaftar. Silakan coba lagi.';

                }
            }

        } else {

    $errors[] = 'Terjadi kesalahan saat memeriksa username.';

        }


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
                    echo $msg . '<br>';
                }

                echo '</div>';
            }

            // Menampilkan pesan berhasil
            if (!empty($success)) {
                echo '<div class="success-message">';
                echo $success;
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
                        value="<?= $nama ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <input
                        type="text"
                        name="username"
                        placeholder="Username"
                        maxlength="50"
                        value="<?= $username ?>"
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
