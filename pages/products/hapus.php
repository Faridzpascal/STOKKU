
<?php

// Memeriksa session pengguna
require_once __DIR__ . '/../../includes/cek_login.php';

// Menghubungkan database
require_once __DIR__ . '/../../config/koneksi.php';

// Memastikan penghapusan menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: dashboard.php");
    exit();
}

// Memeriksa token keamanan
$token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($token) ||
    $_SESSION['csrf_token'] !== $token
) {
    header("Location: dashboard.php?status=invalid_request");
    exit();
}

// Mengambil ID barang dari form
$product_id = filter_var(
    isset($_POST['id']) ? $_POST['id'] : '',
    FILTER_VALIDATE_INT
);

// Memeriksa apakah ID barang valid
if ($product_id === false || $product_id === null || $product_id < 1) {
    header("Location: dashboard.php?status=invalid_request");
    exit();
}

// Mengambil ID pengguna yang sedang login
$user_id = (int) $_SESSION['user_id'];

// Query untuk menghapus barang milik pengguna
$q = "DELETE FROM products
      WHERE id = $product_id
      AND user_id = $user_id";

// Menjalankan query DELETE
$result = mysqli_query($koneksi, $q);

// Memeriksa hasil penghapusan
if ($result) {

    if (mysqli_affected_rows($koneksi) > 0) {

        header("Location: dashboard.php?status=deleted");
        exit();

    } else {

        header("Location: dashboard.php?status=not_found");
        exit();

    }

} else {

    die('Gagal menghapus barang: ' . mysqli_error($koneksi));

}

?>
