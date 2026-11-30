# Catatan Perubahan Proyek STOKKU

Dokumen ini berisi ringkasan perubahan yang dilakukan menggunakan **PHP Native** (tanpa framework tambahan), **JavaScript**, dan **CSS murni** sesuai permintaan:

---

## 1. Perbaikan Fitur Pencarian (Search) di Dashboard
**Masalah sebelumnya:**
- Input pencarian pada `pages/products/dashboard.php` belum dibungkus `<form>` dan tombol cari bertipe `button`.
- File `assets/js/dashboard.js` masih kosong dan belum dimuat di `pages/products/dashboard.php`.

**Perubahan yang dilakukan:**
- **`pages/products/dashboard.php`:**
  - Mengubah `.search-container` menjadi `<form method="GET" action="dashboard.php">` dengan input `name="search"` (`id="searchInput"`) dan tombol `type="submit"`.
  - Menambahkan filter pencarian di query SQL menggunakan `WHERE (p.kode_barang LIKE ? OR p.nama_barang LIKE ?)` dengan *prepared statement* agar pencarian dapat mencari seluruh data barang di database (tidak terbatas pada 20 baris yang sedang tampil).
  - Memuat `<script src="../../assets/js/dashboard.js"></script>` di bagian bawah halaman.
- **`assets/js/dashboard.js`:**
  - Menambahkan fitur *live search* di sisi klien saat pengguna mengetik pada kolom pencarian (menyaring baris tabel berdasarkan kode atau nama barang secara langsung).
  - Menangani tombol hapus (`x`) pada input `type="search"` agar otomatis memuat ulang daftar jika sebelumnya sedang berada di mode pencarian `?search=...`.

---

## 2. Menampilkan Semua Data Produk untuk Akun Baru (dan Semua Pengguna Login)
**Masalah sebelumnya:**
- Query pada `pages/products/dashboard.php` memfilter `WHERE p.user_id = ?`, sehingga pengguna yang baru mendaftar akun selalu melihat tabel barang kosong.

**Perubahan yang dilakukan:**
- **`pages/products/dashboard.php`:**
  - Menghapus filter `WHERE p.user_id = ?` pada query hitung total (`COUNT(*)`) dan query ambil data produk (`SELECT ... FROM products ...`), sehingga seluruh akun yang login (termasuk akun baru) langsung dapat melihat data barang yang ada di tabel `products`.
- **`pages/products/edit.php` & `pages/products/hapus.php`:**
  - Menyesuaikan query `SELECT`, cek duplikat `kode_barang`, `UPDATE`, dan `DELETE` dengan menghapus syarat `AND user_id = ?`, sehingga tombol **Edit** dan **Hapus** pada barang yang tampil di dashboard tetap berfungsi konsisten untuk akun yang sedang login.

---

## 3. Pembatasan 20 Data per Halaman & Tombol Next / Prev (Pagination)
**Masalah sebelumnya:**
- Dashboard menampilkan seluruh data produk sekaligus tanpa batas jumlah per halaman.

**Perubahan yang dilakukan:**
- **`pages/products/dashboard.php`:**
  - Menambahkan pagination berbasis **PHP Native** dengan batas `$limit = 20` data per halaman menggunakan `LIMIT ? OFFSET ?`.
  - Membaca parameter `?page=...` (default halaman `1`) dan menghitung total data serta total halaman.
  - Menambahkan navigasi **Prev** dan **Next** (serta informasi `Halaman X dari Y (Total Z barang)`) di bawah tabel yang tetap mempertahankan kata kunci `?search=...` saat berpindah halaman.
- **`assets/css/dashboard.css`:**
  - Menambahkan styling untuk `.pagination-container`, `.pagination-info`, `.pagination-buttons`, dan `.page-btn` (termasuk status `.disabled`) agar selaras dengan tampilan dashboard.

---

## Daftar File yang Diubah
1. `pages/products/dashboard.php`
2. `pages/products/edit.php`
3. `pages/products/hapus.php`
4. `assets/js/dashboard.js`
5. `assets/css/dashboard.css`
6. `PERUBAHAN.md` (file informasi ini)
