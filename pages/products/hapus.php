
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
$token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    header("Location: dashboard.php?status=invalid_request");
    exit();
}

// Mengambil ID barang dari form
$product_id = filter_var(
    $_POST['id'] ?? '',
    FILTER_VALIDATE_INT
);

// Memeriksa apakah ID barang valid
if ($product_id === false || $product_id === null || $product_id < 1) {
    header("Location: dashboard.php?status=invalid_request");
    exit();
}

// Mengambil ID pengguna yang sedang login
$user_id = $_SESSION['user_id'];

// Query untuk menghapus barang
$q = "DELETE FROM products
      WHERE id = ? AND user_id = ?";

// Menyiapkan query
$stmt = mysqli_prepare($koneksi, $q);

if (!$stmt) {
    die('Query gagal disiapkan: ' . mysqli_error($koneksi));
}

// Mengisi parameter query
mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $product_id,
    $user_id
);

// Menjalankan query DELETE
$r = mysqli_stmt_execute($stmt);

// Memeriksa hasil penghapusan
if ($r && mysqli_stmt_affected_rows($stmt) > 0) {

    mysqli_stmt_close($stmt);

    header("Location: dashboard.php?status=deleted");
    exit();

} elseif ($r) {

    mysqli_stmt_close($stmt);

    header("Location: dashboard.php?status=not_found");
    exit();

} else {

    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);

    die('Gagal menghapus barang: ' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8'));
}

?>
