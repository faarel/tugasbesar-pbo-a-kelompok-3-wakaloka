# Wakaloka API

## Penjelasan Project
*Explore Wakatobi, Support Local.* **Wakaloka API** adalah backend REST API (JSON murni, tanpa UI) untuk pemesanan tiket wisata
Kabupaten Wakatobi yang digabung dengan produk UMKM lokal. Dibuat dengan **Laravel 12** dan **MySQL** untuk Tugas Besar Praktikum PBO.
Pengguna utamanya adalah **wisatawan** (memesan tiket dan produk UMKM) dan **petugas loket** (memvalidasi tiket), sehingga pemesanan,
pembuktian tiket, dan promosi produk lokal berjalan dalam satu alur.

### Studi kasus
Wisatawan memesan tiket destinasi secara online, boleh menambahkan produk UMKM di destinasi yang sama (misalnya Tenun Gelo),
lalu menunjukkan **ID e-tiket** kepada petugas loket. Petugas mencari dan memvalidasi tiket; setiap tiket hanya bisa dipakai satu kali
dan berlaku 7 hari sejak tanggal kunjungan (inklusif). Pembayaran bersifat simulasi. Data dummy (6 destinasi dan 1 produk UMKM) dibuat sendiri
oleh kelompok di `database/seeders/DatabaseSeeder.php`.

### Arsitektur
```
app/Domain/          inti bisnis murni PHP (tanpa Laravel)
  Contracts/         DapatDihitung, JamInterface
  Enums/             StatusTiket, PeranPengguna (berperilaku)
  ValueObjects/      MasaBerlaku
  Tagihan/           ItemTagihan (abstract) -> ItemTiket, ItemProdukUmkm; Tagihan
  Entities/          Pengguna, Wisata, ProdukUmkm, Pemesanan, Tiket
  Repositories/      4 interface repository
  Exceptions/        WakalokaException (induk) + 11 turunan
app/Application/Services/   AuthService, PemesananService, ValidasiTiketService
app/Infrastructure/         Db*Repository (query builder MySQL), JamSistem, JamTetap
app/Http/                   controller tipis, middleware token dan peran
app/Providers/RepositoryServiceProvider   satu-satunya tempat yang memetakan interface ke implementasi
```
Alur: **Controller → Service → Repository (interface) → database**.

### Pemenuhan 8 syarat teknis
| No | Syarat | Pemenuhan |
| :-- | :-- | :-- |
| 1 | Minimal 8 class, tanggung jawab jelas | ±48 class: 3 service, 4 repository, 5 entity, 4 kelas tagihan, 12 exception, 4 controller, 2 middleware, dst. Satu class satu tugas (SRP) |
| 2 | Pewarisan dan komposisi | **Pewarisan:** `ItemTagihan` → `ItemTiket` dan `ItemProdukUmkm`; `WakalokaException` → 11 exception. **Komposisi:** `Tagihan` membuat dan memiliki `ItemTagihan`; `Pemesanan` memiliki `Tagihan`; `Tiket` memiliki `MasaBerlaku` |
| 3 | Interface dengan ≥2 implementasi | `DapatDihitung` (ItemTagihan dan Tagihan), `JamInterface` (JamSistem dan JamTetap) |
| 4 | Enum berperilaku | `StatusTiket` (`label()`, `bisaDivalidasi()`, `hitung()`), `PeranPengguna` (`bolehMemesan()`, `bolehMemvalidasi()`) |
| 5 | ≥3 custom exception yang membawa data | 11 turunan `WakalokaException`, mis. `TiketKedaluwarsaException(idTiket, berlakuSampai)`, `ProdukBukanMilikWisataException(idProduk, idWisata)`. Data ikut dikirim di JSON |
| 6 | Repository Pattern + DI konstruktor | Interface di `Domain/Repositories`, implementasi `Infrastructure/Repositories`; service menerima interface lewat konstruktor; pemetaan di `RepositoryServiceProvider` |
| 7 | ≥8 unit test lulus | `tests/Unit`: 52 tes (service diuji dengan repository palsu di memori), ditambah 2 tes feature |
| 8 | Class Diagram PlantUML | `docs/diagram/class-diagram.puml` beserta gambar PNG |

### Aturan bisnis
Total = harga tiket × jumlah orang + Σ(harga produk × jumlah), dihitung di server dari harga database. Produk harus dari destinasi yang sama.
Tiket berlaku 7 hari inklusif, ID unik (UUID), hanya bisa divalidasi satu kali (satu `UPDATE` bersyarat, atomik).
Pengguna hanya melihat tiket sendiri; hanya petugas yang memvalidasi; sandi di-hash; petugas mendaftar dengan kode.

### Persyaratan
PHP 8.4 (kode kompatibel mulai 8.2), Composer, MySQL 8 atau MariaDB (XAMPP / Laragon), ekstensi `pdo_mysql` dan `mbstring`.

## Instalasi
1. Clone repository dan masuk ke foldernya:
   ```bash
   git clone <url-repository> wakaloka-api
   cd wakaloka-api
   ```
2. Pasang dependensi:
   ```bash
   composer install
   ```
3. Salin konfigurasi lalu buat app key:
   ```bash
   cp .env.example .env          # Windows: copy .env.example .env
   php artisan key:generate
   ```
4. Buat database kosong bernama `wakaloka` di MySQL.
5. Ubah `.env`:
   ```env
   DB_DATABASE=wakaloka
   DB_USERNAME=root
   DB_PASSWORD=
   PETUGAS_CODE=PETUGAS-WAKALOKA
   ```
6. Jalankan migrasi dan seeder (6 destinasi + 1 produk UMKM):
   ```bash
   php artisan migrate --seed
   ```
7. Jalankan server (`http://localhost:8000`):
   ```bash
   php artisan serve
   ```
8. Jalankan tes (54 tes, unit test tidak memakai database):
   ```bash
   php artisan test
   ```

Dokumentasi Thunder Client: impor `docs/thunder-collection.json` dan `docs/thunder-environment.json` ke ekstensi Thunder Client di VS Code.

## Alur Penggunaan
1. **Daftar** akun wisatawan (`POST /daftar`, `peran: wisatawan`) lalu **login** (`POST /login`); simpan `data.token` sebagai Bearer token.
2. **Lihat daftar dan detail wisata** (`GET /wisata`, `GET /wisata?q=Tomia`, `GET /wisata/1`) untuk mengetahui `id_wisata` dan produk UMKM.
3. **Buat pemesanan** (`POST /pemesanan` dengan token wisatawan). Respons memuat `data.tiket.id_tiket`; simpan sebagai `id_tiket`. Riwayat dan e-tiket dapat dilihat lewat `GET /pemesanan` dan `GET /tiket/{id_tiket}`.
4. **Daftar** akun petugas (`POST /daftar`, `peran: petugas`, `kode_petugas` sama dengan `PETUGAS_CODE`) lalu **login** untuk mendapat token petugas.
5. **Cari tiket** (`GET /petugas/tiket/{id_tiket}`) lalu **validasi** (`POST /petugas/tiket/{id_tiket}/validasi`). Tiket hanya dapat divalidasi satu kali; percobaan kedua ditolak.

Semua request memakai header `Accept: application/json` (dan `Content-Type: application/json` untuk POST). Endpoint bertoken memakai `Authorization: Bearer <token>`.

## Endpoint
Contoh body request: `/daftar` `{"nama":"Aca Wisatawan","email":"aca@mail.test","no_telp":"08123456789","password":"rahasia123","peran":"wisatawan"}`;
`/login` `{"identitas":"aca@mail.test","password":"rahasia123"}`;
`/pemesanan` `{"id_wisata":1,"tgl_kunjungan":"2026-12-25","jumlah_orang":2,"produk":[{"id_produk":1,"jumlah":1}]}`.

| Method | URL | Deskripsi | Hasil |
| :-- | :-- | :-- | :-- |
| POST | `http://localhost:8000/api/daftar` | Daftar akun wisatawan (publik) | <pre>{<br>  "data": {<br>    "id_pengguna": 2,<br>    "nama": "Aca Wisatawan",<br>    "email": "aca@mail.test",<br>    "no_telp": "08123456789",<br>    "peran": "wisatawan"<br>  }<br>}</pre> |
| POST | `http://localhost:8000/api/daftar` | Daftar akun petugas; wajib `kode_petugas` yang benar (publik) | <pre>{<br>  "data": {<br>    "id_pengguna": 3,<br>    "nama": "Petugas Loket",<br>    "email": "petugas@mail.test",<br>    "no_telp": "08111111111",<br>    "peran": "petugas"<br>  }<br>}</pre> |
| POST | `http://localhost:8000/api/login` | Login dengan `identitas` (email/no_telp) + `password`; mengembalikan token Bearer | <pre>{<br>  "data": {<br>    "token": "8f3a...contoh-token...c21d",<br>    "tipe": "Bearer",<br>    "pengguna": {<br>      "id_pengguna": 2,<br>      "nama": "Aca Wisatawan",<br>      "email": "aca@mail.test",<br>      "no_telp": "08123456789",<br>      "peran": "wisatawan"<br>    }<br>  }<br>}</pre> |
| GET | `http://localhost:8000/api/wisata` | Daftar destinasi (opsional `?q=` cari nama) | <pre>{<br>  "data": [<br>    {<br>      "id_wisata": 1,<br>      "nama_wisata": "Tomia Puncak Khayangan",<br>      "kategori": "Sabana &amp; laut",<br>      "deskripsi": "Sabana hijau dan laut lepas di Pulau Tomia. Nikmati panorama saat matahari terbit atau terbenam.",<br>      "harga_tiket": 25000,<br>      "rating": 5,<br>      "foto": "assets/img/tomia.jpg",<br>      "produk_umkm": [<br>        {<br>          "id_produk": 1,<br>          "nama_produk": "Tenun Gelo",<br>          "harga": 190000<br>        }<br>      ]<br>    }<br>  ],<br>  "jumlah": 1<br>}</pre> |
| GET | `http://localhost:8000/api/wisata/1` | Detail destinasi beserta produk UMKM | <pre>{<br>  "data": {<br>    "id_wisata": 1,<br>    "nama_wisata": "Tomia Puncak Khayangan",<br>    "kategori": "Sabana &amp; laut",<br>    "deskripsi": "Sabana hijau dan laut lepas di Pulau Tomia. Nikmati panorama saat matahari terbit atau terbenam.",<br>    "harga_tiket": 25000,<br>    "rating": 5,<br>    "foto": "assets/img/tomia.jpg",<br>    "produk_umkm": [<br>      {<br>        "id_produk": 1,<br>        "nama_produk": "Tenun Gelo",<br>        "harga": 190000<br>      }<br>    ]<br>  }<br>}</pre> |
| GET | `http://localhost:8000/api/saya` | Profil pengguna yang sedang login (token) | <pre>{<br>  "data": {<br>    "id_pengguna": 2,<br>    "nama": "Aca Wisatawan",<br>    "email": "aca@mail.test",<br>    "no_telp": "08123456789",<br>    "peran": "wisatawan"<br>  }<br>}</pre> |
| POST | `http://localhost:8000/api/pemesanan` | Buat pesanan + tiket (wisatawan); total dihitung server | <pre>{<br>  "data": {<br>    "id_pemesanan": 1,<br>    "pemesan": "Aca Wisatawan",<br>    "wisata": {<br>      "id_wisata": 1,<br>      "nama_wisata": "Tomia Puncak Khayangan"<br>    },<br>    "tgl_kunjungan": "2026-12-25",<br>    "jumlah_orang": 2,<br>    "rincian": [<br>      {<br>        "jenis": "tiket",<br>        "nama": "Tomia Puncak Khayangan",<br>        "harga_satuan": 25000,<br>        "jumlah": 2,<br>        "subtotal": 50000<br>      },<br>      {<br>        "jenis": "produk_umkm",<br>        "nama": "Tenun Gelo",<br>        "harga_satuan": 190000,<br>        "jumlah": 1,<br>        "subtotal": 190000<br>      }<br>    ],<br>    "total": 240000,<br>    "tiket": {<br>      "id_tiket": "9b1c7e52-4d3a-4f6e-8a21-5c0f2e7d1a90",<br>      "status": "aktif",<br>      "status_label": "Belum digunakan",<br>      "berlaku_sampai": "2027-01-01"<br>    }<br>  }<br>}</pre> |
| GET | `http://localhost:8000/api/pemesanan` | Riwayat pesanan milik sendiri (wisatawan) | <pre>{<br>  "data": [<br>    {<br>      "id_pemesanan": 1,<br>      "pemesan": "Aca Wisatawan",<br>      "wisata": {<br>        "id_wisata": 1,<br>        "nama_wisata": "Tomia Puncak Khayangan"<br>      },<br>      "tgl_kunjungan": "2026-12-25",<br>      "jumlah_orang": 2,<br>      "rincian": [<br>        {<br>          "jenis": "tiket",<br>          "nama": "Tomia Puncak Khayangan",<br>          "harga_satuan": 25000,<br>          "jumlah": 2,<br>          "subtotal": 50000<br>        },<br>        {<br>          "jenis": "produk_umkm",<br>          "nama": "Tenun Gelo",<br>          "harga_satuan": 190000,<br>          "jumlah": 1,<br>          "subtotal": 190000<br>        }<br>      ],<br>      "total": 240000,<br>      "tiket": {<br>        "id_tiket": "9b1c7e52-4d3a-4f6e-8a21-5c0f2e7d1a90",<br>        "status": "aktif",<br>        "status_label": "Belum digunakan",<br>        "berlaku_sampai": "2027-01-01"<br>      }<br>    }<br>  ],<br>  "jumlah": 1<br>}</pre> |
| GET | `http://localhost:8000/api/tiket/{id_tiket}` | E-tiket milik sendiri (wisatawan); 404 jika milik orang lain | <pre>{<br>  "data": {<br>    "id_pemesanan": 1,<br>    "pemesan": "Aca Wisatawan",<br>    "wisata": {<br>      "id_wisata": 1,<br>      "nama_wisata": "Tomia Puncak Khayangan"<br>    },<br>    "tgl_kunjungan": "2026-12-25",<br>    "jumlah_orang": 2,<br>    "rincian": [<br>      {<br>        "jenis": "tiket",<br>        "nama": "Tomia Puncak Khayangan",<br>        "harga_satuan": 25000,<br>        "jumlah": 2,<br>        "subtotal": 50000<br>      },<br>      {<br>        "jenis": "produk_umkm",<br>        "nama": "Tenun Gelo",<br>        "harga_satuan": 190000,<br>        "jumlah": 1,<br>        "subtotal": 190000<br>      }<br>    ],<br>    "total": 240000,<br>    "tiket": {<br>      "id_tiket": "9b1c7e52-4d3a-4f6e-8a21-5c0f2e7d1a90",<br>      "status": "aktif",<br>      "status_label": "Belum digunakan",<br>      "berlaku_sampai": "2027-01-01"<br>    }<br>  }<br>}</pre> |
| GET | `http://localhost:8000/api/petugas/tiket/{id_tiket}` | Petugas mencari tiket (hanya membaca) | <pre>{<br>  "data": {<br>    "id_pemesanan": 1,<br>    "pemesan": "Aca Wisatawan",<br>    "wisata": {<br>      "id_wisata": 1,<br>      "nama_wisata": "Tomia Puncak Khayangan"<br>    },<br>    "tgl_kunjungan": "2026-12-25",<br>    "jumlah_orang": 2,<br>    "rincian": [<br>      {<br>        "jenis": "tiket",<br>        "nama": "Tomia Puncak Khayangan",<br>        "harga_satuan": 25000,<br>        "jumlah": 2,<br>        "subtotal": 50000<br>      },<br>      {<br>        "jenis": "produk_umkm",<br>        "nama": "Tenun Gelo",<br>        "harga_satuan": 190000,<br>        "jumlah": 1,<br>        "subtotal": 190000<br>      }<br>    ],<br>    "total": 240000,<br>    "tiket": {<br>      "id_tiket": "9b1c7e52-4d3a-4f6e-8a21-5c0f2e7d1a90",<br>      "status": "aktif",<br>      "status_label": "Belum digunakan",<br>      "berlaku_sampai": "2027-01-01"<br>    }<br>  }<br>}</pre> |
| POST | `http://localhost:8000/api/petugas/tiket/{id_tiket}/validasi` | Petugas memvalidasi tiket satu kali | <pre>{<br>  "pesan": "Tiket berhasil divalidasi dan sekarang ditandai digunakan.",<br>  "data": {<br>    "id_pemesanan": 1,<br>    "pemesan": "Aca Wisatawan",<br>    "wisata": {<br>      "id_wisata": 1,<br>      "nama_wisata": "Tomia Puncak Khayangan"<br>    },<br>    "tgl_kunjungan": "2026-12-25",<br>    "jumlah_orang": 2,<br>    "rincian": [<br>      {<br>        "jenis": "tiket",<br>        "nama": "Tomia Puncak Khayangan",<br>        "harga_satuan": 25000,<br>        "jumlah": 2,<br>        "subtotal": 50000<br>      },<br>      {<br>        "jenis": "produk_umkm",<br>        "nama": "Tenun Gelo",<br>        "harga_satuan": 190000,<br>        "jumlah": 1,<br>        "subtotal": 190000<br>      }<br>    ],<br>    "total": 240000,<br>    "tiket": {<br>      "id_tiket": "9b1c7e52-4d3a-4f6e-8a21-5c0f2e7d1a90",<br>      "status": "terpakai",<br>      "status_label": "Sudah digunakan",<br>      "berlaku_sampai": "2027-01-01"<br>    }<br>  }<br>}</pre> |

Respons galat selalu berbentuk `{"kode":"...","pesan":"...","data":{...}}`, misalnya:

| Kondisi | Status | Contoh respons |
| :-- | :-- | :-- |
| Kode petugas salah | 422 | `{"kode":"kode_petugas_salah","pesan":"Kode petugas tidak benar atau pendaftaran petugas belum diaktifkan.","data":{}}` |
| Password salah | 401 | `{"kode":"kredensial_tidak_valid","pesan":"Email atau nomor telepon dan kata sandi tidak sesuai.","data":{}}` |
| Produk bukan milik wisata | 422 | `{"kode":"produk_bukan_milik_wisata","pesan":"Produk UMKM 1 tidak dijual di destinasi 2.","data":{"id_produk":1,"id_wisata":2}}` |
| Tiket sudah digunakan | 409 | `{"kode":"tiket_sudah_digunakan","pesan":"Tiket <id> sudah digunakan dan tidak dapat divalidasi lagi.","data":{"id_tiket":"<id>"}}` |

## ERD
Format **dbdiagram.io** (DBML); database memakai **MySQL**. Sumber: `docs/diagram/erd.dbml`.

![ERD](codingan%3Afile%20penting/docs/diagram/erd.png)

Keterangan: `>` = banyak ke satu (many-to-one), `-` = satu ke satu. Relasi M:N antara `pemesanan` dan `produk_umkm`
dipecah menjadi tabel `detail_produk_pesanan` dengan PK gabungan (`id_pemesanan`, `id_produk`).

### Skema database MySQL
| Tabel | Kolom (tipe MySQL) |
| :-- | :-- |
| `pengguna` | `id_pengguna` BIGINT UNSIGNED **PK**, `nama` VARCHAR(100), `email` VARCHAR(150) UNIQUE, `no_telp` VARCHAR(20) UNIQUE, `password_hash` VARCHAR(255), `peran` ENUM('wisatawan','petugas'), `token_hash` CHAR(64) NULL (indeks) |
| `wisata` | `id_wisata` BIGINT UNSIGNED **PK**, `nama_wisata` VARCHAR(100), `kategori` VARCHAR(50), `deskripsi` TEXT, `harga_tiket` INT UNSIGNED, `rating` DECIMAL(2,1), `foto` VARCHAR(255) |
| `produk_umkm` | `id_produk` BIGINT UNSIGNED **PK**, `id_wisata` **FK** → wisata (ON DELETE CASCADE), `nama_produk` VARCHAR(100), `harga` INT UNSIGNED |
| `pemesanan` | `id_pemesanan` BIGINT UNSIGNED **PK**, `id_pengguna` **FK** → pengguna, `id_wisata` **FK** → wisata, `tgl_pesan` DATETIME, `tgl_kunjungan` DATE, `jumlah_orang` SMALLINT UNSIGNED, `harga_tiket` INT UNSIGNED, `total` INT UNSIGNED |
| `tiket` | `id_tiket` CHAR(36) **PK** (UUID), `id_pemesanan` **FK** → pemesanan (UNIQUE, relasi 1:1), `status_tiket` ENUM('aktif','terpakai'), `tgl_berlaku` DATE |
| `detail_produk_pesanan` | `id_pemesanan` **PK, FK** → pemesanan (ON DELETE CASCADE), `id_produk` **PK, FK** → produk_umkm, `jumlah` SMALLINT UNSIGNED, `harga_satuan` INT UNSIGNED |

Relasi pada ERD menjadi kunci asing: `pemesanan.id_pengguna` → pengguna; `pemesanan.id_wisata` → wisata;
`tiket.id_pemesanan` → pemesanan (UNIQUE, 1:1); `produk_umkm.id_wisata` → wisata; `detail_produk_pesanan` → pemesanan dan produk_umkm (M:N).
Status `kedaluwarsa` tidak disimpan, tetapi dihitung dari `tiket.tgl_berlaku`. `harga_tiket` dan `harga_satuan` adalah salinan harga saat
pemesanan agar riwayat tidak berubah jika harga diubah. Skema dibuat oleh migrasi `database/migrations/2026_11_01_000001_create_tabel_wakaloka.php`.

## Class Diagram
Satu class diagram yang sesuai dengan ERD: `Pengguna`, `Wisata`, `ProdukUmkm`, `Pemesanan`, `Tiket`, dan `DetailProdukPesanan`.

![Class Diagram](codingan%3Afile%20penting/docs/diagram/class-diagram.png)

Sumber: `docs/diagram/class-diagram.puml`. Angka di ujung garis = multiplicity (`1` = satu, `many` = banyak).
Gambar dibuat ulang dengan `java -jar plantuml.jar docs/diagram/class-diagram.puml`.

## Tim Pengembang
| Nama | NPM | Kontribusi |
| :-- | :-- | :-- |
| Muhammad Alfarel Prihadi | 4525210083 | Controller, middleware, routing dan penanganan galat JSON, unit test dan feature test, README, PlantUML |
| Muhamad Rasha Zein | 4525210042 | Domain (enum, tagihan, entity, exception), repository dan database (migrasi, seeder), service, penyebaran |
