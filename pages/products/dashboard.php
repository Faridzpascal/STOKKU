<?php

require_once __DIR__ . '/../../includes/cek_login.php';

require_once __DIR__ . '/../../config/koneksi.php';

// Membuat token aman jika belum tersedia 
if(empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Mengambil parameter pencarian dan halaman (pagination)
$search = trim($_GET['search'] ?? '');
$limit = 20;
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
if ($page === false || $page < 1) {
    $page = 1;
}

// Kondisi pencarian jika ada kata kunci
$where_clause = "";
$search_param = "%" . $search . "%";

if ($search !== '') {
    $where_clause = "WHERE (p.kode_barang LIKE ? OR p.nama_barang LIKE ?)";
}

// Menghitung total data barang di database
$q_count = "SELECT COUNT(*) AS total
            FROM products AS p
            INNER JOIN categories AS c ON p.category_id = c.id
            $where_clause";

$stmt_count = mysqli_prepare($koneksi, $q_count);

if (!$stmt_count) {
    die('Query hitung gagal disiapkan: ' . mysqli_error($koneksi));
}

if ($search !== '') {
    mysqli_stmt_bind_param($stmt_count, "ss", $search_param, $search_param);
}

mysqli_stmt_execute($stmt_count);
$result_count = mysqli_stmt_get_result($stmt_count);
$row_count = mysqli_fetch_assoc($result_count);
$total_data = (int)($row_count['total'] ?? 0);
mysqli_stmt_close($stmt_count);

$total_pages = ($total_data > 0) ? (int)ceil($total_data / $limit) : 1;
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * $limit;

// Mengambil data barang (maksimal 20 per halaman) untuk semua akun yang login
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
      $where_clause
      ORDER BY p.id DESC
      LIMIT ? OFFSET ?";

// Menyiapkan Query
$stmt = mysqli_prepare($koneksi, $q);

if (!$stmt) {
    die('Query gagal disiapkan: ' . mysqli_error($koneksi));
}

// Mengisi parameter query
if ($search !== '') {
    mysqli_stmt_bind_param($stmt, "ssii", $search_param, $search_param, $limit, $offset);
} else {
    mysqli_stmt_bind_param($stmt, "ii", $limit, $offset);
}

// Menjalankan Query
mysqli_stmt_execute($stmt);

// Mengambil hasil query
$result = mysqli_stmt_get_result($stmt);

if ($result === false) {
    die('Gagal mengambil data produk.');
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
                        <?= htmlspecialchars($_SESSION['nama'], ENT_QUOTES, 'UTF-8') ?>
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
                            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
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
                                            <?= htmlspecialchars($row['kode_barang'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                                            /
                                            <?= htmlspecialchars($row['lokasi_rak'], ENT_QUOTES, 'UTF-8') ?>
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
                <?php if ($total_data > 0): ?>
                    <?php
                        $search_query = ($search !== '') ? '&search=' . urlencode($search) : '';
                    ?>
                    <div class="pagination-container">
                        <div class="pagination-info">
                            Halaman <?= $page ?> dari <?= $total_pages ?> (Total <?= $total_data ?> barang)
                        </div>

                        <div class="pagination-buttons">
                            <?php if ($page > 1): ?>
                                <a href="dashboard.php?page=<?= $page - 1 . $search_query ?>" class="page-btn">
                                    &laquo; Prev
                                </a>
                            <?php else: ?>
                                <span class="page-btn disabled">&laquo; Prev</span>
                            <?php endif; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="dashboard.php?page=<?= $page + 1 . $search_query ?>" class="page-btn">
                                    Next &raquo;
                                </a>
                            <?php else: ?>
                                <span class="page-btn disabled">Next &raquo;</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </section>

        </main>

    </div>

    <script src="../../assets/js/dashboard.js"></script>
</body>
</html>
    