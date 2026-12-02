
<?php

require_once __DIR__ . '/../../includes/cek_login.php';

require_once __DIR__ . '/../../config/koneksi.php';

// Mengambil parameter pencarian dan halaman
$search = '';
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

// Jumlah data yang ditampilkan dalam satu halaman
$display = 20;

// Mengambil ID pengguna yang sedang login
$user_id = (int) $_SESSION['user_id'];

// Mengamankan kata kunci pencarian
$search_db = mysqli_real_escape_string($koneksi, $search);


// Menghitung jumlah seluruh data barang milik pengguna
$q_count = "SELECT COUNT(*) AS total
            FROM products AS p
            INNER JOIN categories AS c ON p.category_id = c.id
            WHERE p.user_id = '$user_id'";


if ($search != '') {
    $q_count .= " AND (p.kode_barang LIKE '%$search_db%'
                      OR p.nama_barang LIKE '%$search_db%')";
}



$result_count = mysqli_query($koneksi, $q_count);

if (!$result_count) {
    die('Query hitung gagal: ' . mysqli_error($koneksi));
}

// Mengambil jumlah data
$row_count = mysqli_fetch_assoc($result_count);
$record = (int) $row_count['total'];

mysqli_free_result($result_count);

// Menghitung jumlah halaman
if ($record > $display) {
    $pages = ceil($record / $display);
} else {
    $pages = 1;
}

// Menentukan posisi awal data
if (isset($_GET['s']) && is_numeric($_GET['s'])) {
    $start = (int) $_GET['s'];
} else {
    $start = 0;
}

// Memastikan posisi awal tidak kurang dari nol
if ($start < 0) {
    $start = 0;
}

// Menghitung posisi awal halaman terakhir
$last_start = ($pages - 1) * $display;

// Jika posisi awal melebihi halaman terakhir
if ($start > $last_start) {
    $start = $last_start;
}

// Menentukan halaman yang sedang dibuka
$current_page = ($start / $display) + 1;

// Mengambil data barang milik pengguna
$q = "SELECT
        p.id,
        p.kode_barang,
        p.nama_barang,
        p.stok,
        p.harga_satuan,
        c.nama_kategori,
        c.lokasi_rak
      FROM products AS p
      INNER JOIN categories AS c ON p.category_id = c.id
      WHERE p.user_id = '$user_id'
      ORDER BY p.id DESC
      LIMIT $start, $display";

if ($search != '') {
    $q .= " AND (
        p.kode_barang LIKE '%$search_db%'
        OR p.nama_barang LIKE '%$search_db%'
    )";

$q .= " ORDER BY p.id DESC
    LIMIT $start, $display";

        
}


// Menjalankan query
$result = mysqli_query($koneksi, $q);

if (!$result) {
    die('Gagal mengambil data produk: ' . mysqli_error($koneksi));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - StokKu</title>

    <link rel="preload" href="../../assets/fonts/Etna.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
</head>
<body>
    <div class="dashboard-container">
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

            <!-- TOPBAR -->
            <header class="topbar">

                <div class="user-info">
                    <span>
                        Halo,
                        <?= $_SESSION['nama'] ?>
                    </span>
                </div>

            </header>

            <!-- CONTENT -->
            <section class="content">

                <h2 class="page-title">Dashboard Inventori</h2>
                
                <!-- Notifikasi Menambah Barang -->
                <?php if (isset($_GET['status']) && $_GET['status'] == 'added'): ?>

                    <p style="color: green; margin-bottom: 15px;">
                        Barang berhasil ditambahkan!
                    </p>

                <?php endif; ?>
                
                <!-- Notifikasi Mengedit Barang -->
                <?php if (isset($_GET['status']) && $_GET['status'] == 'updated'): ?>

                    <p style="color: green; margin-bottom: 15px;">
                        Data barang berhasil diperbarui!
                    </p>

                <?php endif; ?>

                <!-- Notifikasi Menghapus Barang -->
                <?php if (isset($_GET['status']) && $_GET['status'] == 'deleted'): ?>

                    <p style="color: green; margin-bottom: 15px;">
                        Barang berhasil dihapus!
                    </p>

                <?php endif; ?>

                <!-- Notifikasi Pencarian -->
                <?php if (isset($_GET['status']) && $_GET['status'] == 'not_found'): ?>

                    <p style="color: red; margin-bottom: 15px;">
                        Barang tidak ditemukan atau sudah dihapus.
                    </p>

                <?php endif; ?>

                <div class="toolbar">

                    <form method="GET" action="dashboard.php" class="search-container" id="searchForm">

                        <input
                            type="search"
                            name="search"
                            id="searchInput"
                            value="<?= $search ?>"
                            placeholder="Cari barang (kode atau nama)..."
                        >

                        <button type="submit" class="search-button" title="Cari">
                            <span>⌕</span>
                        </button>

                    </form>

                    <a href="tambah.php" class="add-button">
                        <span>＋</span>
                        Tambah Barang
                    </a>

                </div>

                <!-- INVENTORY TABLE -->
                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Barang</th>
                                <th>Kategori/Rak</th>
                                <th>Stok</th>
                                <th>Harga Satuan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($result) > 0): ?>

                                <?php while ($row = mysqli_fetch_assoc($result)): ?>

                                    <tr>
                                        <td>
                                            <?= $row['kode_barang'] ?>
                                        </td>

                                        <td>
                                            <?= $row['nama_barang'] ?>
                                        </td>

                                        <td>
                                            <?= $row['nama_kategori'] ?>
                                            /
                                            <?= $row['lokasi_rak'] ?>
                                        </td>

                                        <td>
                                            <?= number_format((int)$row['stok'], 0, ',', '.') ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format((float)$row['harga_satuan'], 0, ',', '.') ?>
                                        </td>

                                        <td>

                                            <a href="edit.php?id=<?= (int)$row['id'] ?>">
                                                Edit
                                            </a>

                                        </td>
                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6">Belum ada data barang.</td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- PAGINATION -->
                <?php if ($pages > 1): ?>

                    <?php
                    if ($search != '') {
                        $search_query = '&search=' . urlencode($search);
                    } else {
                        $search_query = '';
                    }
                    ?>

                    <div class="pagination-container">
                        <div class="pagination-info">
                            Halaman <?= $current_page ?> dari <?= $pages ?> (Total <?= $record ?> barang)
                        </div>

                        <div class="pagination-buttons">

                            <?php
                            if ($current_page != 1) {
                                echo '<a href="dashboard.php?s=' . ($start - $display) . '&search=' . urlencode($search) . '" class="page-btn">';
                                echo '&laquo; Prev';
                                echo '</a>';
                            } else {
                                echo '<span class="page-btn disabled">&laquo; Prev</span>';
                            }

                            if ($current_page != $pages) {
                                echo '<a href="dashboard.php?s=' . ($start + $display) . '&search=' . urlencode($search) . '" class="page-btn">';
                                echo 'Next &raquo;';
                                echo '</a>';
                            } else {
                                echo '<span class="page-btn disabled">Next &raquo;</span>';
                            }
                            ?>

                        </div>
                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

    <script src="../../assets/js/dashboard.js"></script>
</body>
</html>
