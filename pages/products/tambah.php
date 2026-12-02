
<?php

require_once __DIR__ . '/../../includes/cek_login.php';
require_once __DIR__ . '/../../config/koneksi.php';

$errors = array();

// Menyiapkan nilai awal form
$kode_barang = '';
$nama_barang = '';
$category_id = '';
$stok = '';
$harga_satuan = '';

// Memproses data ketika form dikirim
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Mengambil data kode barang
    if (isset($_POST['kode_barang'])) {
        $kode_barang = trim($_POST['kode_barang']);
    } else {
        $kode_barang = '';
    }

    // Mengambil data nama barang
    if (isset($_POST['nama_barang'])) {
        $nama_barang = trim($_POST['nama_barang']);
    } else {
        $nama_barang = '';
    }

    // Mengambil data kategori
    if (isset($_POST['category_id'])) {
        $category_id = $_POST['category_id'];
    } else {
        $category_id = '';
    }

    // Mengambil data stok
    if (isset($_POST['stok'])) {
        $stok = $_POST['stok'];
    } else {
        $stok = '';
    }

    // Mengambil data harga satuan
    if (isset($_POST['harga_satuan'])) {
        $harga_satuan = trim($_POST['harga_satuan']);
    } else {
        $harga_satuan = '';
    }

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
    $category_id_value = filter_var($category_id, FILTER_VALIDATE_INT);

    if ($category_id_value === false || $category_id_value < 1) {
        $errors[] = 'Silakan pilih kategori barang.';
    }

    // Validasi stok
    $stok_value = filter_var($stok, FILTER_VALIDATE_INT);

    if ($stok_value === false || $stok_value < 0) {
        $errors[] = 'Stok harus berupa angka nol atau lebih.';
    }

    // Validasi harga satuan
    if (!is_numeric($harga_satuan) || $harga_satuan < 0) {
        $errors[] = 'Harga harus berupa angka yang valid.';
    }

    // Melanjutkan proses jika tidak ada kesalahan
    if (empty($errors)) {

        // Mengamankan kode barang
        $kode_barang_db = mysqli_real_escape_string($koneksi, $kode_barang);

        // Memeriksa apakah kategori tersedia di database
        $q = "SELECT id FROM categories WHERE id = $category_id_value";
        $result = mysqli_query($koneksi, $q);

        if (!$result) {
            $errors[] = 'Gagal memeriksa kategori.';
        } else {

            if (mysqli_num_rows($result) == 0) {
                $errors[] = 'Kategori tidak ditemukan.';
            }

            mysqli_free_result($result);
        }
    }

    // Memeriksa kode barang agar tidak duplikat
    if (empty($errors)) {

        $user_id = (int) $_SESSION['user_id'];

        $q = "SELECT id FROM products
              WHERE user_id = $user_id
              AND kode_barang = '$kode_barang_db'";

        $result = mysqli_query($koneksi, $q);

        if (!$result) {
            $errors[] = 'Gagal memeriksa kode barang.';
        } else {

            if (mysqli_num_rows($result) > 0) {
                $errors[] = 'Kode barang sudah digunakan.';
            }

            mysqli_free_result($result);
        }
    }

    // Menyimpan barang jika semua validasi berhasil
    if (empty($errors)) {

        $user_id = (int) $_SESSION['user_id'];

        // Mengamankan data teks
        $nama_barang_db = mysqli_real_escape_string($koneksi, $nama_barang);

        $stok_value = (int) $stok_value;
        $harga_value = (float) $harga_satuan;

        $q = "INSERT INTO products
              (category_id, user_id, kode_barang, nama_barang, stok, harga_satuan)
              VALUES (
                  $category_id_value,
                  $user_id,
                  '$kode_barang_db',
                  '$nama_barang_db',
                  $stok_value,
                  $harga_value
              )";

        $result = mysqli_query($koneksi, $q);

        if ($result) {

            // Kembali ke dashboard setelah berhasil
            header("Location: dashboard.php?status=added");
            exit();

        } else {

            if (mysqli_errno($koneksi) == 1062) {
                $errors[] = 'Kode barang sudah digunakan.';
            } else {
                $errors[] = 'Barang gagal disimpan. Silakan coba lagi.';
            }
        }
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

    <title>Tambah Barang - StokKu</title>

    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/tambah.css">
</head>

<body>

    <div class="dashboard-container">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="sidebar-logo">
                <h1>STOKKU</h1>
            </div>

            <nav class="sidebar-menu">

                <a href="dashboard.php" class="menu-item">
                    <span class="menu-icon">⌂</span>
                    Dashboard
                </a>

                <a href="tambah.php" class="menu-item active">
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

            <!-- TOPBAR -->
            <header class="topbar">

                <div class="user-info">
                    <span>
                        Halo,
                        <?php echo $_SESSION['nama']; ?>
                    </span>
                </div>

            </header>

            <!-- CONTENT -->
            <section class="content">

                <h2 class="page-title">Tambah Barang</h2>

                <div class="form-container">

                    <?php
                    if (!empty($errors)) {
                    ?>

                        <div style="color: red; margin-bottom: 20px;">

                            <?php
                            foreach ($errors as $msg) {
                            ?>

                                <p>
                                    <?php echo $msg; ?>
                                </p>

                            <?php
                            }
                            ?>

                        </div>

                    <?php
                    }
                    ?>

                    <form action="tambah.php" method="POST">

                        <div class="input-group">

                            <label for="kode">Kode Barang</label>

                            <input
                                type="text"
                                id="kode"
                                name="kode_barang"
                                placeholder="Masukkan kode barang"
                                maxlength="50"
                                value="<?php echo $kode_barang; ?>"
                                required
                            >

                        </div>

                        <div class="input-group">

                            <label for="nama">Nama Barang</label>

                            <input
                                type="text"
                                id="nama"
                                name="nama_barang"
                                placeholder="Masukkan nama barang"
                                maxlength="150"
                                value="<?php echo $nama_barang; ?>"
                                required
                            >

                        </div>

                        <div class="input-group">

                            <label for="kategori">Kategori / Lokasi Rak</label>

                            <select
                                id="kategori"
                                name="category_id"
                                required
                            >

                                <option value="">
                                    Pilih kategori / rak
                                </option>

                                <?php
                                while ($kategori = mysqli_fetch_assoc($result_kategori)) {
                                ?>

                                    <option value="<?php echo $kategori['id']; ?>"
                                        <?php
                                        if ((string) $category_id === (string) $kategori['id']) {
                                            echo 'selected';
                                        } else {
                                            echo '';
                                        }
                                        ?>
                                    >
                                        <?php
                                        echo $kategori['nama_kategori'] . ' - ' . $kategori['lokasi_rak'];
                                        ?>
                                    </option>

                                <?php
                                }
                                ?>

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
                                placeholder="Masukkan jumlah stok"
                                value="<?php echo $stok; ?>"
                                required
                            >

                        </div>

                        <div class="input-group">

                            <label for="harga">Harga Satuan (Rp)</label>

                            <input
                                type="number"
                                id="harga"
                                name="harga_satuan"
                                min="0"
                                step="0.01"
                                placeholder="Masukkan harga satuan"
                                value="<?php echo $harga_satuan; ?>"
                                required
                            >

                        </div>

                        <div class="form-actions">

                            <a href="dashboard.php" class="cancel-button">
                                Batal
                            </a>

                            <button type="submit" class="save-button">
                                Simpan Barang
                            </button>

                        </div>

                    </form>

                </div>

            </section>

        </main>

    </div>

</body>
</html>
