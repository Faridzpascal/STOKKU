# STOKKU — Sistem Pencatatan Inventori UMKM Sederhana Berbasis Web

**StokKu** adalah aplikasi web sederhana untuk membantu pemilik atau pengelola Usaha Mikro, Kecil, dan Menengah (UMKM) mencatat data barang, kategori/lokasi rak, jumlah stok, dan harga satuan secara terpusat. Aplikasi berfokus pada satu modul CRUD utama, yaitu pengelolaan data barang, serta dilengkapi autentikasi pengguna dan pencarian barang instan (*live search*).

> **Akses Aplikasi Online (Live Demo):** [https://stokku.freedev.app/pages/login.php](https://stokku.freedev.app/pages/login.php)

---

## Informasi Proyek & Anggota Kelompok

Proyek ini disusun sebagai **Tugas Akhir Mata Kuliah IF220603 Pemrograman Web**, Program Studi Informatika, **Pradita University (2026)**.

- **Dosen Pengampu:** Master Edison ST, MKOM

| Nama | NIM | Peran |
| :--- | :--- | :--- |
| Sanata Rijalul Falah Kadarisman | 2510101011 | Front-End Developer — HTML5, CSS responsif, JavaScript |
| Faridz Arya Pascal | 2510101029 | Back-End Developer — PHP Native, autentikasi, keamanan, CRUD |
| Firman Felix Nduru | 2510101006 | Database Designer & QA/Dokumentasi — MySQL, ERD, pengujian, laporan |

---

## Latar Belakang & Tujuan

Pelaku UMKM sering kali masih mengandalkan buku tulis atau catatan terpisah untuk mencatat barang di gudang maupun toko, yang berisiko menimbulkan catatan rusak/terselip, pencarian yang memakan waktu, serta ketidakakuratan stok dan harga satuan.

StokKu hadir sebagai solusi digital yang ringan, mudah digunakan, dan dibangun menggunakan teknologi *native* (tanpa PHP framework maupun CSS framework) dengan tujuan:
- Menyediakan pencatatan data barang, jumlah stok, harga satuan, kategori, dan lokasi rak dalam satu aplikasi web.
- Memudahkan pengguna menambah, melihat, memperbarui, dan menghapus data barang melalui satu modul CRUD utama.
- Menyediakan registrasi, login, dan logout dengan pengelolaan *session* serta *hashing* kata sandi.
- Mempercepat pencarian barang melalui *live search* berbasis JavaScript dan manipulasi DOM tanpa memuat ulang halaman.
- Menerapkan desain responsif serta praktik keamanan dasar (validasi input, *prepared statement*, dan *escaping output*).

---

## Ruang Lingkup Fitur

| Aspek | Deskripsi |
| :--- | :--- |
| **Autentikasi** | Registrasi pengguna, login, pengelolaan *session*, dan logout. |
| **Dashboard Inventori** | Menampilkan daftar barang, kategori/lokasi rak, stok, dan harga satuan milik pengguna yang sedang login. |
| **CRUD Barang** | Tambah, lihat, ubah, dan hapus data pada tabel `products`. |
| **Live Search** | Menyaring baris tabel secara langsung di sisi klien berdasarkan kode atau nama barang. |
| **Kategori & Lokasi Rak** | Data kategori awal disediakan melalui database; tidak dibuat modul CRUD kategori terpisah. |
| **Batasan Proyek** | Tidak mencakup fitur kasir, keranjang belanja, transaksi penjualan, unggah foto produk, atau integrasi API eksternal. |

---

## Teknologi & Keamanan

- **HTML5:** Struktur halaman semantik (`header`, `nav`, `main`, `footer`).
- **CSS3:** CSS murni dengan *media query* untuk tampilan desktop dan perangkat *mobile*.
- **JavaScript:** Validasi *form* di sisi klien dan manipulasi DOM untuk *live search* pada tabel barang.
- **PHP Native:** Pemrosesan *server* tanpa *framework*, pengelolaan *session*, validasi ulang di *server*, dan operasi CRUD.
- **MySQL:** Tiga tabel yang saling berelasi dengan *primary key* dan *foreign key*.

**Praktik Keamanan:**
- Kata sandi di-*hash* menggunakan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Query database menggunakan *prepared statement* (`mysqli_prepare`) untuk mencegah SQL Injection.
- *Escaping output* (seperti `htmlspecialchars()`) untuk mencegah XSS.
- Proteksi halaman *dashboard* dan proses CRUD menggunakan pengecekan *session* aktif (`includes/cek_login.php`) serta token CSRF pada *dashboard*.

---

## Rancangan Database

Database menggunakan nama `stokku` dengan tiga tabel utama yang saling berelasi:

| Tabel | Kolom Utama | Fungsi |
| :--- | :--- | :--- |
| `users` | `id` (PK), `nama`, `username`, `password_hash` | Menyimpan akun pengelola aplikasi. |
| `categories` | `id` (PK), `nama_kategori`, `lokasi_rak` | Master kategori dan lokasi rak (diisi melalui data awal SQL). |
| `products` | `id` (PK), `category_id` (FK), `user_id` (FK), `kode_barang`, `nama_barang`, `stok`, `harga_satuan` | Menyimpan data barang sebagai modul CRUD utama. |

> **Relasi:** `products.category_id` mengacu ke `categories.id`, dan `products.user_id` mengacu ke `users.id`.

---

## Struktur Folder Proyek

```text
STOKKU/
├── assets/
│   ├── css/                  # Stylesheet per halaman (login, register, dashboard, tambah, edit)
│   ├── fonts/                # Font lokal (Etna.ttf)
│   ├── images/               # Aset gambar
│   └── js/                   # Script validasi & live search (login, register, dashboard)
├── config/
│   └── koneksi.php           # Konfigurasi koneksi database MySQL (stokku)
├── includes/
│   └── cek_login.php         # Middleware pengecekan session pengguna
├── pages/
│   ├── products/
│   │   ├── dashboard.php     # Halaman utama daftar inventori & live search
│   │   ├── tambah.php        # Halaman tambah data barang
│   │   ├── edit.php          # Halaman ubah data barang
│   │   └── hapus.php         # Proses hapus data barang
│   ├── login.php             # Halaman masuk pengguna
│   └── register.php          # Halaman pendaftaran akun baru
├── index.php                 # Entry point (mengarahkan ke pages/login.php)
├── logout.php                # Proses mengakhiri session dan kembali ke login
├── test_koneksi.php          # Pengujian koneksi database
└── README.md
```

---

## Cara Menjalankan Secara Lokal

1. Pastikan **XAMPP** (Apache dan MySQL) sudah terpasang dan berjalan.
2. Letakkan folder proyek ini di dalam direktori `htdocs` (misalnya `c:\xampp\htdocs\STOKKU`).
3. Buat database MySQL bernama **`stokku`** melalui phpMyAdmin, lalu buat tabel `users`, `categories`, dan `products` (beserta data awal pada `categories`).
4. Sesuaikan konfigurasi koneksi pada [`config/koneksi.php`](config/koneksi.php) jika diperlukan (default: `host = "localhost"`, `user = "root"`, `password = ""`, `database = "stokku"`).
5. Buka browser dan akses:
   ```text
   http://localhost/STOKKU/
   ```
   Aplikasi akan otomatis mengarahkan ke halaman login (`pages/login.php`). Silakan daftar akun terlebih dahulu melalui halaman registrasi untuk mulai menggunakan *dashboard* inventori.

---

## Sitemap (Peta Situs)

```text
STOKKU /
├── Publik
│   ├── Login (pages/login.php)
│   └── Registrasi (pages/register.php)
├── Dashboard / Utama (Wajib Login)
│   ├── Daftar Barang & Live Search (pages/products/dashboard.php)
│   └── Logout (logout.php)
└── Kelola Barang (Wajib Login)
    ├── Tambah Barang (pages/products/tambah.php)
    ├── Edit Barang (pages/products/edit.php)
    └── Hapus Barang (pages/products/hapus.php)
```
