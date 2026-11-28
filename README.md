# 📚 Sistem Informasi Perpustakaan Digital (`perpustakaan.v1`)

Sistem Informasi Perpustakaan Digital adalah aplikasi berbasis web yang dirancang untuk mengelola operasional perpustakaan secara modern, mulai dari manajemen katalog buku fisik maupun e-book, manajemen inventaris berbasis barcode per eksemplar, hingga sirkulasi peminjaman, pengembalian, dan pengelolaan denda.

---

## ✨ Fitur Utama Sistem

Berdasarkan struktur database `perpustakaan.v1`, sistem ini mendukung fitur-fitur utama berikut:

1. **Manajemen Pengguna & Hak Akses (RBAC)**
   - Mendukung 3 peran utama: `admin`, `petugas`, dan `anggota`.
   - Manajemen profil anggota lengkap dengan nomor kartu member dan batas maksimal peminjaman buku (`limit_pinjam_buku`).
   - Fitur *soft delete* (`deleted_at`) pada data pengguna, penulis, penerbit, dan buku.

2. **Manajemen Katalog Buku & E-Book**
   - Informasi bibliografi lengkap (ISBN, tahun terbit, sinopsis, cover, edisi, jumlah halaman, bahasa).
   - Relasi *Many-to-Many* untuk **Penulis** (`authors`) dan **Kategori** (`categories`).
   - Dukungan buku digital (**E-Books**) dengan format `pdf`, `epub`, dan `mobi`.

3. **Manajemen Inventaris & Rak Buku (Item-Level Tracking)**
   - Pelacakan buku fisik hingga ke tingkat eksemplar (`eksemplar_buku`) menggunakan kode barcode unik.
   - Manajemen lokasi penyimpanan menggunakan data **Rak Buku** (`rak_buku`).
   - Pemantauan kondisi fisik (`Bagus`, `Rusak`, `Hilang`) dan status ketersediaan (`Tersedia`, `Dipinjam`, `Perawatan`).

4. **Sirkulasi Peminjaman & Pengembalian**
   - Transaksi peminjaman multi-eksemplar dalam satu kode transaksi (`kode_transaksi`).
   - Pencatatan tanggal pinjam, tanggal jatuh tempo, dan status transaksi.
   - Proses pengembalian yang mendukung pengembalian parsial maupun keseluruhan, lengkap dengan pengecekan kondisi buku saat dikembalikan (`Dikembalikan Bagus`, `Dikembalikan Rusak`, `Dinyatakan Hilang`).

5. **Sistem Denda Otomatis/Manual**
   - Pencatatan denda berdasarkan detail pengembalian untuk kasus `Terlambat`, `Rusak`, maupun `Hilang`.
   - Mendukung pembayaran bertahap dengan status `Belum Bayar`, `Sebagian`, dan `Lunas`.

---

## 🗄️ Struktur Database (`perpustakaan.v1`)

Database menggunakan engine **InnoDB** dengan collation `utf8mb4_0900_ai_ci` dan terdiri dari **17 tabel** yang terbagi dalam 4 modul utama:

### 1. Modul Autentikasi & Keanggotaan
| Nama Tabel | Deskripsi |
| :--- | :--- |
| `roles` | Menyimpan daftar peran sistem (`admin`, `petugas`, `anggota`). |
| `users` | Menyimpan kredensial login, status akun (`active`/`inactive`), dan relasi ke `roles`. |
| `members` | Menyimpan detail spesifik anggota perpustakaan (nomor kartu, limit pinjam, kontak). |

### 2. Modul Katalog & Master Data
| Nama Tabel | Deskripsi |
| :--- | :--- |
| `books` | Data induk buku (judul, ISBN, stok total, stok tersedia, dll). |
| `authors` | Master data penulis buku. |
| `publishers` | Master data penerbit buku. |
| `categories` | Master data kategori/genre buku. |
| `buku_penulis` | Tabel pivot relasi *Many-to-Many* antara `books` dan `authors`. |
| `buku_kategori` | Tabel pivot relasi *Many-to-Many* antara `books` dan `categories`. |
| `ebooks` | Menyimpan metadata dan path file digital untuk buku yang memiliki versi e-book. |

### 3. Modul Inventaris Fisik
| Nama Tabel | Deskripsi |
| :--- | :--- |
| `rak_buku` | Master data lokasi rak penyimpanan buku fisik. |
| `eksemplar_buku` | Data unit fisik setiap buku yang dilengkapi `kode_barcode`, kondisi, dan lokasi rak. |

### 4. Modul Sirkulasi & Denda
| Nama Tabel | Deskripsi |
| :--- | :--- |
| `peminjaman` | Header transaksi peminjaman buku oleh member yang dilayani oleh petugas. |
| `detail_peminjaman` | Daftar eksemplar buku yang dipinjam dalam satu transaksi peminjaman. |
| `pengembalian` | Header transaksi pengembalian buku. |
| `detail_pengembalian` | Detail kondisi penyelesaian setiap eksemplar yang dikembalikan. |
| `denda` | Mencatat tagihan dan status pembayaran denda terkait detail pengembalian. |

---

## 🔗 Ringkasan Relasi Penting (ERD Logic)

- **User & Member:** `users (1) ── (1) members` (Khusus user dengan role `anggota`).
- **Buku & Eksemplar:** `books (1) ── (N) eksemplar_buku` (Satu judul buku dapat memiliki banyak fisik eksemplar dengan barcode berbeda).
- **Buku & E-Book:** `books (1) ── (N) ebooks` (Satu judul buku dapat memiliki beberapa format file digital).
- **Sirkulasi:** `peminjaman (1) ── (N) detail_peminjaman (N) ── (1) eksemplar_buku`.
- **Pengembalian & Denda:** `detail_peminjaman (1) ── (1) detail_pengembalian (1) ── (N) denda`.

---

## 🚀 Panduan Instalasi Database

1. **Persyaratan Sistem:**
   - MySQL Server `8.0+` atau MariaDB yang kompatibel.
   - PHP `8.1+` (Disarankan PHP `8.3` sesuai lingkungan pengembangan).
   - Web Server (Apache/Nginx) atau *local environment* seperti Laragon / XAMPP.

2. **Langkah Import Database:**
   - Buat database baru di MySQL/phpMyAdmin dengan nama `perpustakaan.v1` (atau `perpustakaan_v1`).
   - Import file `perpustakaan_v1.sql` ke dalam database tersebut.
   - Pastikan data awal pada tabel `roles` (`admin`, `petugas`, `anggota`) sudah terisi.

3. **Konfigurasi Koneksi (Contoh `.env`):**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=perpustakaan.v1
   DB_USERNAME=root
   DB_PASSWORD=
   ```

---

## 🛠️ Catatan Pengembangan (Business Logic)

Saat membangun aplikasi di atas skema database ini, perhatikan aturan bisnis berikut:

- **Sinkronisasi Stok & Eksemplar:** Setiap penambahan data pada `eksemplar_buku` dengan status `Tersedia` harus menambah `total_stok` dan `stok_tersedia` pada tabel `books`. Saat dipinjam, `stok_tersedia` berkurang dan status eksemplar berubah menjadi `Dipinjam`.
- **Validasi Limit Pinjam:** Sebelum membuat record di `peminjaman`, sistem wajib memeriksa jumlah buku yang sedang berstatus `dipinjam` oleh member terkait agar tidak melebihi `limit_pinjam_buku` pada tabel `members`.
- **Soft Deletes:** Query untuk menampilkan daftar buku, penulis, penerbit, dan user aktif harus selalu menyertakan kondisi `WHERE deleted_at IS NULL`.
- **Perhatian Skema (`members`):** Pada struktur SQL saat ini, kolom `deleted_at` di tabel `members` memiliki nilai default `CURRENT_TIMESTAMP`. Disarankan untuk mengubahnya menjadi `DEFAULT NULL` agar member baru tidak langsung dianggap terhapus oleh sistem *soft delete*.

---

## 📋 Roadmap Pengerjaan Proyek

- [ ] **Fase 1: Setup & Autentikasi**
  - Setup kerangka proyek & koneksi database.
  - Implementasi Login, Logout, dan Middleware Role (`admin`, `petugas`, `anggota`).
- [ ] **Fase 2: Master Data & Katalog**
  - CRUD Penulis, Penerbit, Kategori, dan Rak Buku.
  - CRUD Katalog Buku, Manajemen Eksemplar (Generate Barcode), & Upload E-Book.
- [ ] **Fase 3: Manajemen Anggota**
  - Registrasi anggota baru & cetak kartu member (`no_kartu_member`).
- [ ] **Fase 4: Transaksi Sirkulasi**
  - Fitur Peminjaman (Scan barcode eksemplar & validasi limit).
  - Fitur Pengembalian & kalkulasi denda otomatis.
- [ ] **Fase 5: Portal Anggota & Laporan**
  - Halaman katalog publik, baca/unduh E-Book untuk anggota.
  - Laporan sirkulasi, buku terpopuler, dan rekapitulasi denda.