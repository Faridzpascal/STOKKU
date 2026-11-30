
<?php

// Memeriksa session pengguna
require_once __DIR__ . '/../../includes/cek_login.php';

// Menghubungkan database
require_once __DIR__ . '/../../config/koneksi.php';

$errors = array();

// Membuat token aman jika belum tersedia
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];

// Mengambil ID barang dari URL
$product_id = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

// Memastikan ID barang valid
if ($product_id === false || $product_id < 1) {
    header("Location: dashboard.php");
    exit();
}

// Mengambil data barang berdasarkan ID
$q = "SELECT id, kode_barang, nama_barang,
             category_id, stok, harga_satuan
      FROM products
      WHERE id = ?
      LIMIT 1";

$stmt = mysqli_prepare($koneksi, $q);

if (!$stmt) {
    die('Query gagal disiapkan.');
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $product_id
);

mysqli_stmt_execute($stmt);

mysqli_stmt_bind_result(
    $stmt,
    $db_id,
    $db_kode,
    $db_nama,
    $db_category,
    $db_stok,
    $db_harga
);

// Memeriksa apakah barang ditemukan
if (mysqli_stmt_fetch($stmt)) {

    $product = array(
        'id' => $db_id,
        'kode_barang' => $db_kode,
        'nama_barang' => $db_nama,
        'category_id' => $db_category,
        'stok' => $db_stok,
        'harga_satuan' => $db_harga
    );

} else {

    $product = null;

}

mysqli_stmt_close($stmt);

// Jika barang tidak ditemukan atau bukan milik pengguna
if ($product === null) {
    header("Location: dashboard.php");
    exit();
}

// Mengisi nilai awal form dari database
$kode_barang = $product['kode_barang'];
$nama_barang = $product['nama_barang'];
$category_id = $product['category_id'];
$stok = $product['stok'];
$harga_satuan = $product['harga_satuan'];

// Memproses form ketika tombol Simpan ditekan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Mengambil data dari form
    $kode_barang = trim($_POST['kode_barang'] ?? '');
    $nama_barang = trim($_POST['nama_barang'] ?? '');
    $category_id = $_POST['category_id'] ?? '';
    $stok = $_POST['stok'] ?? '';
    $harga_satuan = trim($_POST['harga_satuan'] ?? '');

    // Validasi kode barang
    if ($kode_barang == '') {
        $errors[] = 'Kode barang harus diisi.';
    } elseif (strlen($kode_barang) > 50) {
        $errors[] = 'Kode barang maksimal 50 karakter.';
    }

    // Validasi nama barang
    if ($nama_barang == '') {
        $errors[] = 'Nama barang harus diisi.';
    } elseif (strlen($nama_barang) > 150) {
        $errors[] = 'Nama barang maksimal 150 karakter.';
    }

    // Validasi kategori
    $category_id_value = filter_var(
        $category_id,
        FILTER_VALIDATE_INT
    );

    if ($category_id_value === false || $category_id_value < 1) {
        $errors[] = 'Silakan pilih kategori barang.';
    }

    // Validasi stok
    $stok_value = filter_var(
        $stok,
        FILTER_VALIDATE_INT
    );

    if ($stok_value === false || $stok_value < 0) {
        $errors[] = 'Stok harus berupa angka nol atau lebih.';
    }

    // Validasi harga
    if (!preg_match('/^\d{1,13}(\.\d{1,2})?$/', $harga_satuan)) {
        $errors[] = 'Harga harus berupa angka yang valid.';
    }

    // Memeriksa kategori di database
    if (empty($errors)) {

        $q = "SELECT id FROM categories WHERE id = ?";

        $stmt = mysqli_prepare($koneksi, $q);

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $category_id_value
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) == 0) {
            $errors[] = 'Kategori tidak ditemukan.';
        }

        mysqli_stmt_close($stmt);
    }

    // Memeriksa kode barang yang duplikat
    if (empty($errors)) {

        $q = "SELECT id FROM products
              WHERE kode_barang = ?
              AND id <> ?";

        $stmt = mysqli_prepare($koneksi, $q);

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $kode_barang,
            $product_id
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = 'Kode barang sudah digunakan.';
        }

        mysqli_stmt_close($stmt);
    }

    // Memperbarui data barang
    if (empty($errors)) {

        $q = "UPDATE products
              SET category_id = ?,
                  kode_barang = ?,
                  nama_barang = ?,
                  stok = ?,
                  harga_satuan = ?
              WHERE id = ?";

        $stmt = mysqli_prepare($koneksi, $q);

        mysqli_stmt_bind_param(
            $stmt,
            "issisi",
            $category_id_value,
            $kode_barang,
            $nama_barang,
            $stok_value,
            $harga_satuan,
            $product_id
        );

        $r = mysqli_stmt_execute($stmt);

        if ($r) {

            mysqli_stmt_close($stmt);

            // Kembali ke dashboard
            header("Location: dashboard.php?status=updated");
            exit();

        } else {

            if (mysqli_stmt_errno($stmt) == 1062) {
                $errors[] = 'Kode barang sudah digunakan.';
            } else {
                $errors[] = 'Data barang gagal diperbarui.';
            }

        }

        mysqli_stmt_close($stmt);
    }
}

// Mengambil daftar kategori dari database
$q_kategori = "SELECT id, nama_kategori, lokasi_rak
               FROM categories
               ORDER BY nama_kategori ASC, lokasi_rak ASC";

$result_kategori = mysqli_query($koneksi, $q_kategori);

if (!$result_kategori) {
    die('Gagal mengambil data kategori.');
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Barang - StokKu</title>

    <link rel="preload" href="../../assets/fonts/Etna.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/edit.css">
</head>

<body>

    <div class="dashboard-container">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="sidebar-logo">
                <h1>STOKKU</h1>
            </div>

            <nav class="sidebar-menu">

                <a href="dashboard.php" class="menu-item active">
                    <span class="menu-icon">⌂</span>
                    Dashboard
                </a>

                <a href="tambah.php" class="menu-item">
                    <span class="menu-icon">＋</span>
                    Tambah Barang
                </a>

                <a href="../../logout.php" class="menu-item">
                    <span class="menu-icon">⇥</span>
                    Logout
                </a>

            </nav>

        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <header class="topbar">

                <div class="user-info">
                    <span>
                        Halo,
                        <?= htmlspecialchars($_SESSION['nama'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

            </header>

            <section class="content">

                <h2 class="page-title">Edit Barang</h2>

                <div class="edit-container">

                    <!-- MENAMPILKAN ERROR -->
                    <?php if (!empty($errors)): ?>

                        <div style="color: red; margin-bottom: 20px;">

                            <?php foreach ($errors as $msg): ?>

                                <p>
                                    <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
                                </p>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <form action="edit.php?id=<?= (int)$product_id ?>" method="POST">

                        <div class="edit-grid">

                            <div class="input-group full-width">

                                <label for="kode">Kode Barang</label>

                                <input
                                    type="text"
                                    id="kode"
                                    name="kode_barang"
                                    maxlength="50"
                                    value="<?= htmlspecialchars($kode_barang, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >

                            </div>

                            <div class="input-group full-width">

                                <label for="nama">Nama Barang</label>

                                <input
                                    type="text"
                                    id="nama"
                                    name="nama_barang"
                                    maxlength="150"
                                    value="<?= htmlspecialchars($nama_barang, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >

                            </div>

                            <div class="input-group">

                                <label for="kategori">Kategori/Rak</label>

                                <select
                                    id="kategori"
                                    name="category_id"
                                    required
                                >

                                    <option value="" disabled>
                                        Pilih kategori/rak
                                    </option>

                                    <?php while ($kategori = mysqli_fetch_assoc($result_kategori)): ?>

                                        <option
                                            value="<?= $kategori['id'] ?>"
                                            <?= ((string)$category_id === (string)$kategori['id']) ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars(
                                                $kategori['nama_kategori'] . ' - ' . $kategori['lokasi_rak'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </option>

                                    <?php endwhile; ?>

                                </select>

                            </div>

                            <div class="input-group">

                                <label for="stok">Jumlah Stok</label>

                                <input
                                    type="number"
                                    id="stok"
                                    name="stok"
                                    min="0"
                                    step="1"
                                    value="<?= htmlspecialchars((string)$stok, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >

                            </div>

                            <div class="input-group full-width">

                                <label for="harga">Harga Satuan (Rp)</label>

                                <input
                                    type="number"
                                    id="harga"
                                    name="harga_satuan"
                                    min="0"
                                    step="0.01"
                                    value="<?= htmlspecialchars((string)$harga_satuan, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >

                            </div>

                        </div>

                        <div class="edit-actions">

                            <a href="dashboard.php" class="cancel-button">
                                Batal
                            </a>

                            <a href="#confirm-delete" class="delete-button">
                                Hapus
                            </a>

                            <button type="submit" class="save-button">
                                Simpan
                            </button>

                        </div>

                    </form>

                </div>

            </section>

        </main>

    </div>

    <!-- MODAL KONFIRMASI HAPUS -->
    <div id="confirm-delete" class="modal-overlay">
        <a href="#" class="modal-backdrop"></a>

        <div class="modal-box">
            <div class="warning-icon">!</div>
            <h3>Hapus Barang</h3>
            <p>Apakah anda yakin ingin menghapus barang ini?</p>

            <div class="modal-actions">
                <a href="#" class="modal-cancel">Batal</a>

                <form action="hapus.php" method="POST" style="margin: 0;">
                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$product_id ?>"
                    >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <button type="submit" class="modal-delete" style="width: 100%;">
                        Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>

</body>
</html>
