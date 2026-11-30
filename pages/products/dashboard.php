<?php

require_once __DIR__ . '/../../includes/cek_login.php';

require_once __DIR__ . '/../../config/koneksi.php';

// Membuat token aman jika belum tersedia 
if(empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

//Mengambil ID pengguna yang sedang login
$user_id = $_SESSION['user_id'];

$q = "SELECT
p.id,
p.kode_barang,
p.nama_barang,
p.stok,
p.harga_satuan,
c.nama_kategori,
c.lokasi_rak

FROM products AS p INNER JOIN categories AS C
ON p.category_id = c.id
WHERE p.user_id = ?
ORDER BY p.id DESC";

//Menyiapkan Query
$stmt = mysqli_prepare($koneksi, $q);

if(!$stmt) {
    die('Query gagal disiapkan: '. mysqli_error($koneksi));

}

//Mengisi tanda tanya dengan ID pengguna 
mysqli_stmt_bind_param($stmt, "i", $user_id);

// Menjalankan Query 
mysqli_stmt_execute($stmt);

//Mengambil hasil query
$result = mysqli_stmt_get_result($stmt);

if($result === false){
    die('Gagal Mengambil data produk.');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - StokKu</title>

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

                    <div class="search-container">

                        <input
                            type="search"
                            placeholder="Cari barang (kode atau nama)..."
                        >

                        <button type="button" class="search-button">
                            <span>⌕</span>
                        </button>

                    </div>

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

                                            |

                                            <form
                                                action="hapus.php"
                                                method="POST"
                                                style="display: inline;"
                                                onsubmit="return confirm('Yakin ingin menghapus barang ini?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int)$row['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                                                >

                                                <button type="submit">
                                                    Hapus
                                                </button>

                                            </form>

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

            </section>

        </main>

    </div>

</body>
</html>
    