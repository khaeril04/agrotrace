# SIPAGU — Sistem Rekapitulasi Pengajuan & Anggaran

Aplikasi web **PHP + database SQL** untuk mencatat dan merekap pemakaian anggaran kegiatan melalui surat pengajuan yang mengacu pada **RAB awal**. Tema tampilan menggunakan latar putih bersih dengan garis/bingkai layout cokelat hangat, sidebar hijau lembut, **kuning keemasan lembut** sebagai aksen yang hampir seimbang dengan hijau, serta biru slate lembut untuk informasi.

**Lokasi proyek:** `C:\Users\Hi\sipagu`

---

## Fitur utama

- **Login aman dengan bcrypt** — sesi PHP, kata sandi di-hash memakai `password_hash(..., PASSWORD_BCRYPT)` (cost 12), verifikasi `password_verify`, perlindungan CSRF, dan pembatasan percobaan login.
- **Manajemen User multi-peran** — menu **Manajemen User** (khusus akun dengan peran *Administrator*) untuk menambah, mengedit, menonaktifkan, menghapus, dan mengganti kata sandi pengguna. Peran yang tersedia: **Bendahara, PUMK, Penanggung Jawab, Kepala Balai (Kabalai), PPK, Administrator**; satu akun dapat memiliki lebih dari satu peran sekaligus. Akun nonaktif tidak dapat masuk, dan sistem selalu menjaga minimal satu Administrator aktif. **Hak akses:** menu **Kelola Keuangan** untuk **Administrator, Bendahara, PUMK, Kepala Balai, dan PPK** — **PPK (Pejabat Pengambil Keputusan) hanya melihat data (tidak bisa edit)**; **PUMK** hanya melihat data kegiatan yang dipegang sebagai PUMK (`kegiatan.pumkid`), sedangkan Bendahara/Administrator/Kepala Balai/PPK melihat seluruh pagu; **Proses Pengajuan & Input Pengajuan** hanya untuk **Bendahara & Administrator**, sedangkan **Laporan** dapat diakses **Administrator & Bendahara** (seluruh data) serta **PUMK & PJ** (hanya data/ekspor dari kegiatan yang masing-masing pegang, dengan filter PJ/PUMK disembunyikan dan PDF mencantumkan cakupan); **Manajemen User** hanya terlihat & dapat diakses **Administrator**; **Penanggung Jawab** hanya melihat Kelola Pengajuan sesuai kegiatan yang dipegang (`kegiatan.pjid`); tambah/ubah/hapus kegiatan hanya untuk **Administrator**.
- **Dashboard anggaran** — total pagu, realisasi pengajuan, dana dicairkan, sisa anggaran, komposisi anggaran (donut), tren pengajuan bulanan, dan pengajuan terbaru.
- **Panel lipat (accordion)** — pada Dashboard, detail kegiatan, detail pengajuan, dan Rekap, hanya panel paling atas yang terbuka penuh; panel lain menampilkan judul & ringkasan dan baru membuka detail ke bawah saat diklik. Saat mencetak, semua panel otomatis ditampilkan.
- **Kegiatan & RAB** — tambah/edit/hapus kegiatan, kelola item RAB (tambah/edit/hapus), pagu, penanggung jawab, dan sumber dana. **RAB tidak wajib diisi saat membuat kegiatan**; item RAB dapat ditambahkan kapan saja dari halaman detail kegiatan. Halaman daftar kegiatan punya tombol **Kartu / Tabel** (pilihan diingat browser) untuk melihat data sebagai kartu berwarna atau tabel ringkas berisi pagu, RAB, realisasi, pencairan, sisa, dan serapan.
- **Realisasi per item RAB (otomatis dari pengajuan)** — realisasi anggaran tiap item RAB dideteksi dari item-item yang dicatat pada **surat pengajuan aktif** (status *Diajukan* dan *Dicairkan*; pengajuan *Ditolak* tidak dihitung). Jumlahkan volume item dari seluruh pengajuan aktif, lalu bandingkan dengan volume RAB: **Belum terealisasi** (0), **Terealisasi sebagian** (0 < volume diajukan < volume item), dan **Terealisasi / Anggaran sudah terealisasi** saat volume yang diajukan mencapai volume item (mis. 30/30 lembar). Tidak ada input realisasi manual; status dan ringkasan jumlah item terealisasi tampil di tabel RAB, rekap per item, dan tampilan tabel kegiatan.
- **Tampilan kode RAB seperti Excel** — kode item tetap tersimpan lengkap di database (mis. `521211.01`, `521211.02`, …), tetapi di tampilan web hanya item paling atas dari setiap kelompok kode yang menampilkan kodenya; item lain dalam kelompok yang sama dibiarkan kosong. Aturan ini berlaku pada tabel RAB di detail kegiatan, rekap pemakaian per item RAB, dan rincian item pengajuan; ekspor CSV tetap memuat kode lengkap.
- **Upload RAB dari Excel (.xlsx)** — di form *Tambah Kegiatan* maupun panel RAB pada detail kegiatan, cukup unggah berkas RAB; SIPAGU membaca kolom **Kode, Uraian, Volume, Satuan, Harga Satuan**, mengisi otomatis nama/kode/pagu kegiatan bila tersedia di berkas, menampilkan pratinjau, dan memeriksa agar total tidak melebihi pagu. Tersedia template siap pakai di `assets/templates/template-rab.xlsx`.
- **Pengajuan anggaran** — catat surat pengajuan dengan beberapa item RAB dan volume; nilai, persentase, dan sisa dihitung otomatis. Pengajuan selalu dibuat dari **detail kegiatan** (tombol *Catat Pengajuan*), sehingga field **Kegiatan terkunci** dan tidak ada lagi pemilihan kegiatan di dalam formulir. Tombol *Buat Pengajuan* di menu Pengajuan/Dashboard mengarahkan ke daftar Kegiatan & RAB untuk memilih kegiatan terlebih dahulu.
- **Upload surat pengajuan (opsional)** — pada form Catat/Edit Pengajuan tersedia unggah **PDF surat pengajuan** (maks. 8 MB). Data **nomor, tanggal, perihal/keperluan, rincian item (volume, satuan, harga, jumlah), dan nominal pengajuan ini** dibaca otomatis dari PDF; rincian item yang cocok langsung mengisi baris RAB beserta volume. Berkas tersimpan di `uploads/pengajuan/` dan ditautkan pada detail pengajuan; bila teks PDF tidak terbaca, formulir tetap dapat diisi manual. **Jenis pengajuan** (`Dinas`/`NDinas`/`Keduanya`) ikut ditentukan dari kolom **Akun** vs **Pengajuan ini** pada PDF: akun berkode **52411x** (diawali `52411`) yang memiliki pengajuan → Perjalanan Dinas; akun selain itu yang memiliki pengajuan → Belanja Barang; bila keduanya memiliki pengajuan → Keduanya; bila tidak ada pengajuan di akun 52411x → Belanja Barang. Nilai jenis disimpan di `pengajuan.jenis` dan menjadi pilihan awal pada form **Terima di Keuangan**.
- **Posisi anggaran tiap surat** — pengajuan sebelumnya, % sebelumnya, nilai pengajuan ini, realisasi s.d. pengajuan, % realisasi, dan sisa anggaran setelah pengajuan.
- **Alur status** — Diajukan → Dicairkan / Ditolak; batalkan pencairan; aktifkan kembali pengajuan ditolak (dengan validasi sisa RAB & pagu); hapus pengajuan.
- **Realisasi fisik & saldo kas** — catat penggunaan uang secara fisik dari dana yang sudah dicairkan melalui 2 opsi: (1) mengambil dari **amplop pengajuan** tertentu, atau (2) **langsung mengurangi total realisasi/dana dicairkan** kegiatan. Pantau saldo kas di tangan, sisa tiap amplop, dan riwayat penggunaan.
- **Rekap & laporan** — ringkasan per kegiatan, rekap realisasi fisik & saldo kas, buku rekap pengajuan berurutan, rekap pemakaian per item RAB, filter per kegiatan, **ekspor CSV**, dan **cetak**.
- **Validasi di server** — volume item tidak boleh melebihi sisa RAB, nilai tidak boleh melebihi pagu, total RAB tidak boleh melebihi pagu, dan item RAB yang sudah terpakai tidak dapat dihapus. Perhitungan memakai transaksi database (MySQL memakai row lock).
- **Pagination tabel** — daftar Pengguna, Pengajuan, Kegiatan (kartu/tabel), Rekap (ringkasan, fisik, per item RAB), dan RAB detail memiliki navigasi halaman serta pilihan jumlah baris per halaman; filter/pencarian pengajuan tetap bekerja per halaman. Saat mencetak, seluruh baris ditampilkan.
- **Responsif** — nyaman dipakai di desktop, tablet, dan ponsel.
- **Aset lokal** — font dan ikon dimuat lokal, tidak bergantung CDN.

- **Terintegrasi dengan AgroTrace (aplikasi utama)** — **satu database `dbtrace`** untuk seluruh ekosistem (pengguna, kegiatan, RAB, pengajuan, surat) dan satu login di **`http://localhost/agrotrace/`** dengan pilihan **Periode Anggaran**; setiap login menampilkan data tahun terpilih. Beranda utama terpadu (hero, KPI berikon, grafik realisasi bulanan & status pengajuan, informasi penting, akses cepat); sub-aplikasi **Kelola Keuangan** di `/agrotrace/sipagu/` dan **Kelola Pengajuan** di `/agrotrace/pengajuan` (SSO, peran dipetakan otomatis, logout terpusat). Halaman **Pengajuan Anggaran** memuat penerimaan surat di keuangan (pilih PJ/PUMK) sekaligus status pelacakannya; saat surat mencapai *Selesai* di AgroTrace, pengajuan SIPAGU otomatis ditandai *Dicairkan*. Lihat bagian **Integrasi dengan AgroTrace** di bawah.

---

## Integrasi dengan AgroTrace (aplikasi utama & modul)

Struktur URL:

| Alamat | Isi |
|---|---|
| `http://localhost/agrotrace/` | **Aplikasi utama**: login utama (dengan **Periode Anggaran**) dan **Beranda terpadu** (Ringkasan Keuangan + Pengajuan, grafik realisasi bulanan & status, informasi penting, akses cepat). |
| `http://localhost/agrotrace/sipagu/` | Sub-aplikasi **Kelola Keuangan** (SIPAGU: Kegiatan & RAB, Pengajuan, Rekap & Laporan). |
| `http://localhost/agrotrace/pengajuan` | Sub-aplikasi **Kelola Pengajuan** (AgroTrace: Proses Pengajuan, Perjalanan Dinas, Belanja Barang, Tracking, Laporan). |

| Aspek | Keterangan |
|---|---|
| Login tunggal & periode | Login hanya di `/agrotrace/`. Form login meminta username, kata sandi, dan **Periode Anggaran** (daftar dari `config.php` → `tahun_anggaran`, default 2026, rentang 2024–2030). Tahun dikirim ke `auth.login` (`tahun`), disimpan di sesi (`tahun_anggaran`), dan berlaku untuk semua data: `bootstrap` hanya mengembalikan kegiatan/pengajuan tahun tersebut; Beranda, portal, laporan, serta sesi AgroTrace (`dashboard_tahun`) mengikuti tahun yang sama. |
| Database tunggal | Semua tabel ada di database **`dbtrace`** (tidak ada koneksi database kedua). Dump lengkap: `D:\laragon\www\agrotrace\dbtrace.sql`; migrasi dari dua database lama: `D:\laragon\www\agrotrace\db_merge_sipagu_ke_dbtrace.sql`. |
| Pengguna tunggal | Tabel `user` + `user_roles` dipakai bersama. 28 pengguna lama AgroTrace dipertahankan (username, kata sandi bcrypt, `idRole`), akun SIPAGU `khaeril04` menjadi baris `user` yang sama. Peran SIPAGU (`bendahara`, `pumk`, `penanggung_jawab`, `kabalai`, `administrator`) disimpan di `user_roles` dan diselaraskan dengan `idRole` AgroTrace (idRole 2 = PJ → `penanggung_jawab`, migrasi `database/migration_role_pj.sql`). Semua pengguna aktif dapat dipilih sebagai PJ/PUMK (termasuk pada form Tambah/Edit Kegiatan). |
| Hak akses | **Kelola Keuangan** (`/agrotrace/sipagu/`): menu & SPA untuk **Administrator, Bendahara, PUMK, Kepala Balai, dan PPK** (gerbang `index.php` + API menolak peran lain dengan 403). **PPK** hanya-baca (semua aksi ubah ditolak 403 & tombol edit disembunyikan). **PUMK** hanya menerima data kegiatan yang dipegang (`kegiatan.pumkid` = user): Kegiatan & RAB, Pengajuan, Rekap, dan Beranda hanya memuat kegiatan tersebut; aksi ubah untuk kegiatan lain ditolak server. **Kelola Pengajuan**: semua peran; menu **Input Pengajuan** & **Proses Pengajuan** hanya **Bendahara & Administrator**; menu **Laporan** untuk **Administrator, Bendahara, PUMK, dan PJ** — PUMK/PJ hanya dapat melihat/mengekstrak data berdasarkan kegiatan yang dipegang (filter PJ/PUMK disembunyikan, PDF mencantumkan cakupan). **Penanggung Jawab** hanya melihat menu Kelola Pengajuan dan data Perjalanan Dinas/Belanja Barang berdasarkan kegiatan yang dipegang sebagai PJ (`kegiatan.pjid`). **PUMK** dapat **Edit / upload SPJ** pada Perjalanan Dinas & Belanja Barang untuk kegiatan yang dipegang. **Kepala Balai & PPK** melihat seluruh data (PPK tanpa edit). **Tambah/ubah/hapus kegiatan hanya Administrator**; **Manajemen User** hanya untuk Administrator (menu, halaman, API, dan rute lama). **Beranda utama** (`/agrotrace/`) memadukan Ringkasan Keuangan + Ringkasan Pengajuan; panel *Kegiatan yang Anda pegang* tampil untuk PUMK/PJ (menampilkan **nama PJ**, tanpa kode kegiatan). |
| SSO | Sesi SIPAGU (`sipagu_session`, path `/`) dibaca AgroTrace lewat hook `pre_system` (`Sso_sipagu.php`), divalidasi ke tabel `user` + `user_roles` di `dbtrace`, lalu disinkronkan ke sesi CodeIgniter. Tanpa sesi valid, halaman AgroTrace/SPA diarahkan ke login utama (`?next=`). Peran dipetakan otomatis (Administrator/Kepala Balai→1, Bendahara→4, Penanggung Jawab→2, PUMK→3); hak akses dihitung dari daftar peran (`agro_access()`), bukan hanya `idRole`. |
| Beranda utama | `Beranda` (PHP, layout AgroTrace) menampilkan hero Tahun Anggaran + nama/peran, 6 KPI berikon & progress bar (Pagu, Realisasi, Sisa, Surat, Proses, Selesai; 3 KPI untuk PJ), grafik **Realisasi per Bulan** (SIPAGU) dan donat **Status Pengajuan** (AgroTrace), panel **Informasi Penting** (surat proses, LPJ, pengajuan keuangan, kegiatan) dan **Akses Cepat** berupa tile ikon. |
| Kegiatan tunggal | Satu tabel `kegiatan` di `dbtrace` dengan kolom `tahun`, `pjid`, `pumkid`, `asal`, dan indeks unik `(tahun, kode)`: 5 kegiatan SIPAGU (`asal='sipagu'`, ber-pagu & RAB) + 52 data `pj` AgroTrace yang dipulihkan (`asal='agrotrace'`, `kode='PJ-<idPJ>'`, pagu 0). Sub-aplikasi Kelola Keuangan memfilter kegiatan & pengajuannya per periode. AgroTrace tidak lagi menyimpan tabel `pj` maupun modul Jadwal Dinas. |
| Pengajuan ↔ surat | Halaman **Pengajuan Anggaran** SIPAGU memuat status keuangan dan tombol **Terima** (pilih PJ/PUMK/jenis) → membuat `surat` + `logsurat` berstatus *Diterima Dikeuangan* tertaut `surat.sipagu_pengajuan_id` (satu database, satu transaksi). Saat surat *Selesai*, pengajuan SIPAGU otomatis *Dicairkan*. |
| Tampilan | Tema tunggal (putih, sidebar hijau, garis cokelat, font Plus Jakarta Sans lokal) dan popup terpadu; laporan PDF memakai kop resmi sesuai contoh (Helvetica/Arial #0070c0, logo Kementerian Pertanian 110 pt, garis ganda tiga lapis, tanpa baris tagline anti-gratifikasi) dan **logo resmi Kementerian Pertanian**. |

**Berkas & endpoint pendukung di SIPAGU**

- `config.php` → `mysql.database = 'dbtrace'` (satu database), `tahun_anggaran` (default/min/max).
- `src/auth.php` → login/CSRF/ubah sandi pada tabel `user` + `user_roles`; `sipagu_roles_from_idrole()`; `sipagu_tahun_options()`, `sipagu_tahun_default()`, `sipagu_tahun_anggaran()`; `auth.login` menerima `tahun`.
- `src/actions-users.php` → CRUD pengguna pada `user` + `user_roles` (selaras dengan `idRole` AgroTrace; pengguna yang masih menjadi PJ/PUMK dinonaktifkan, tidak dihapus).
- `src/data.php` → `sipagu_fetch_all($pdo, $tahun)` memfilter kegiatan/pengajuan/realisasi per periode; menyertakan `pjid`, `pumkid`, `asal` dan daftar `users` aktif (pilihan PJ/PUMK).
- `src/actions-kegiatan.php` → kegiatan baru disimpan dengan `tahun` periode aktif, `pjid`, `pumkid`, `penanggung_jawab`, `asal='sipagu'`; kode unik per tahun.
- `src/portal.php` → `sipagu_agrotrace_access()`, `sipagu_portal_summary()` (tahun aktif + status pelacakan + pilihan PJ/PUMK dari semua pengguna aktif), `sipagu_agrotrace_terima()` pada PDO yang sama.
- `api/index.php` → GET `portal.summary`, POST `pengajuan.terima` (khusus Administrator/Bendahara), POST `pengajuan.parse` (baca PDF surat pengajuan → ekstrak data).
- `src/surat-pdf.php` → `SuratPengajuanPdf` (ekstraksi nomor, tanggal, kegiatan, keperluan, nominal, rincian volume/satuan/harga/jumlah dari PDF). Skema `pengajuan.file_pengajuan` ada di `db_migrasi_input_pengajuan.sql` (root AgroTrace).
- `logout.php` → logout terpusat (kembali ke login utama `/agrotrace/`).

> Ikuti `D:\laragon\www\agrotrace\README_INTEGRASI.md` untuk skema satu database, migrasi, dan pengujian.

---

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Antarmuka | HTML, CSS, JavaScript (SPA ringan tanpa build tool) |
| Server | PHP 7.4+ (diuji pada PHP 8.4), PDO |
| Database utama | MySQL / MariaDB (diuji pada MariaDB 11.4) |
| Database alternatif | SQLite (tanpa server, cocok untuk demo/instalasi cepat) |
| Font | Plus Jakarta Sans (satu jenis huruf untuk seluruh antarmuka, dimuat lokal) |

---

## Struktur folder

```text
sipagu/
├─ index.php                      # Gerbang akses Kelola Keuangan (khusus Administrator & PUMK)
├─ app.html                       # Halaman utama aplikasi (SPA, dilayani index.php)
├─ config.php                     # Konfigurasi database (MySQL / SQLite) & zona waktu
├─ jalankan-demo-sqlite.bat       # Jalankan demo cepat (PHP built-in server + SQLite)
├─ api/
│  └─ index.php                   # Endpoint API JSON (satu pintu)
├─ src/
│  ├─ db.php                      # Koneksi PDO, helper tanggal & ID
│  ├─ auth.php                    # Login, sesi, bcrypt, CSRF, ubah kata sandi
│  ├─ data.php                    # Query data, pemakaian RAB, total aktif, saldo fisik
│  ├─ actions-kegiatan.php        # Aksi kegiatan & RAB
│  ├─ xlsx.php                    # Pembaca berkas Excel (.xlsx) murni PHP + zlib
│  ├─ rab-import.php              # Analisis & impor RAB dari Excel, validasi ruang RAB
│  ├─ actions-pengajuan.php       # Aksi pengajuan & perubahan status
│  ├─ actions-realisasi.php       # Aksi realisasi fisik (amplop / langsung)
│  └─ actions-users.php           # Manajemen pengguna & peran (multi-role, khusus Administrator)
├─ assets/
│  ├─ css/styles.css
│  ├─ templates/template-rab.xlsx # Template unggah RAB (petunjuk + tabel siap isi)
│  ├─ fonts/
│  └─ js/                         # core, views, api, ui, forms, forms-users, app
├─ database/
│  ├─ sipagu.sql                  # Penunjuk ke dump tunggal dbtrace.sql (satu database)
│  ├─ sipagu.sqlite.sql           # Skema + data contoh untuk SQLite (tabel user, kegiatan pjid/pumkid)
│  ├─ migration_role_pj.sql       # Migrasi peran Penanggung Jawab (idRole 2 → penanggung_jawab)
│  ├─ migration_*.sql             # Arsip migrasi database sipagu lama (tidak diperlukan di mode dbtrace)
│  ├─ sipagu.sqlite               # Database SQLite siap pakai (mode SQLite)
│  └─ .htaccess                   # Melindungi berkas SQL dari akses web
└─ README.md
```

---

## Cara menjalankan

### Instalasi yang sudah dilakukan di Laragon (`D:\laragon`)

- **Laragon:** `D:\laragon` — Apache aktif di port 80/443 dan MySQL 8.4 aktif di port 3306.
- **Aplikasi:** `D:\laragon\www\agrotrace\sipagu` (salinan dari proyek ini).
- **Database:** MySQL **`dbtrace`** (satu database untuk SIPAGU + AgroTrace) pada data Laragon (`D:\laragon\data\mysql-8.4`), user `root` tanpa password (default Laragon).
- **Alamat aplikasi:** `http://localhost/agrotrace/sipagu` (login utama di `http://localhost/agrotrace/`).
- **Dump / impor ulang** (skema + seluruh data, siap ke database kosong `dbtrace`):
  ```bat
  D:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -e "CREATE DATABASE dbtrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  D:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 dbtrace < D:\laragon\www\agrotrace\dbtrace.sql
  ```
- Jika komputer di-restart, buka **Laragon** lalu klik **Start All** agar Apache dan MySQL kembali berjalan.

### Akun bawaan (login)

Login hanya melalui halaman utama **`http://localhost/agrotrace/`** dengan pilihan **Periode Anggaran**:

| Username | Kata sandi awal | Keterangan |
|---|---|---|
| `khaeril04` | `agrotrace123` | Akun Administrator + Bendahara (baris `user` id 31). |
| 28 akun lama AgroTrace | `agrotrace123` | Tetap dipertahankan pada tabel `user` yang sama; seluruh akun diseragamkan memakai kata sandi default `agrotrace123`; peran SIPAGU diisi otomatis dari `idRole`. |

Kata sandi disimpan sebagai **hash bcrypt** (cost 12), bukan teks biasa. Segera ubah kata sandi melalui tombol **Ubah sandi** di bagian bawah sidebar setelah berhasil masuk. Bila memakai SQLite (mode demo), akun bawaan adalah `admin` / `sipagu2026`.

### Opsi A — XAMPP + MySQL (disarankan untuk pemakaian kantor)

1. Salin folder `C:\Users\Hi\sipagu` ke `C:\xampp\htdocs\sipagu` (dan AgroTrace ke `C:\xampp\htdocs\agrotrace` untuk satu pintu login).
2. Buka **XAMPP Control Panel**, lalu nyalakan **Apache** dan **MySQL**.
3. Buat database `dbtrace`, lalu impor dump tunggal `D:\laragon\www\agrotrace\dbtrace.sql` (atau `agrotrace\dbtrace.sql`):
   - Buka `http://localhost/phpmyadmin`, buat database `dbtrace` (utf8mb4), pilih tab **Import**, pilih `dbtrace.sql`, lalu **Import/Go**.
   - Alternatif lewat terminal:
     ```bat
     C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE dbtrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
     C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 dbtrace < C:\xampp\htdocs\agrotrace\dbtrace.sql
     ```
4. Periksa `config.php`:
   ```php
   'driver' => 'mysql',
   'mysql' => [
       'host' => '127.0.0.1',
       'port' => '3306',
       'database' => 'dbtrace',
       'username' => 'root',
       'password' => '',        // kosong secara default di XAMPP
       'charset' => 'utf8mb4',
   ],
   ```
   Jika MySQL XAMPP Anda memakai password, isikan field `password`.
5. Buka `http://localhost/agrotrace/` (login utama) lalu masuk ke `/agrotrace/sipagu/`.

> **Peringatan:** impor ulang `dbtrace.sql` mengganti seluruh tabel ekosistem (`user`, `user_roles`, `kegiatan`, `rab_item`, `pengajuan*`, `realisasi_fisik`, `surat`, `logsurat`). Cadangkan data lama sebelum mengimpor ulang.

### Opsi B — Demo cepat tanpa MySQL (SQLite)

Gunakan ini jika ingin mencoba aplikasi tanpa mengatur MySQL.

**Cara otomatis:** klik dua kali `jalankan-demo-sqlite.bat`. Skrip akan menjalankan PHP built-in server di `http://localhost:8080` dengan database SQLite, lalu membuka browser. Syarat: PHP ada di `PATH` atau terpasang di `C:\xampp\php\php.exe`.

**Cara manual:**

1. Aktifkan ekstensi `pdo_sqlite` di `php.ini` (biasanya sudah aktif di XAMPP).
2. Ubah `config.php` menjadi `'driver' => 'sqlite'`, atau jalankan server dengan environment variable:
   ```bash
   set SIPAGU_DRIVER=sqlite
   php -S localhost:8080
   ```
3. Buka `http://localhost:8080`.
4. Database dibuat otomatis di `database/sipagu.sqlite` dari `database/sipagu.sqlite.sql` bila berkas belum ada.
5. Untuk mereset data contoh: hentikan server, hapus `database/sipagu.sqlite`, lalu jalankan lagi.

### Opsi C — Hosting / cPanel

1. Upload folder proyek ke `public_html/sipagu` (atau subdomain).
2. Buat database MySQL `dbtrace` dan user melalui cPanel, lalu impor `agrotrace/dbtrace.sql` melalui phpMyAdmin.
   - Jika Anda tidak memiliki izin `CREATE DATABASE`, impor ke database yang sudah dibuat setelah menghapus baris `CREATE DATABASE ...` dan `USE ...` pada bagian atas berkas SQL, atau minta admin mengimpornya.
3. Isi `host`, `database`, `username`, dan `password` di `config.php`.
4. Di Nginx (bila bukan Apache), blokir akses publik ke folder `database/` dan `src/` karena `.htaccess` hanya berlaku di Apache.

---

## Skema database

```text
kegiatan (1) ──< rab_item (1) ──< pengajuan_item >── (1) pengajuan
    │                                                        │
    └────────────────────< pengajuan >───────────────────────┘
                                 │
                                 └──< pengajuan_riwayat
```

| Tabel | Isi |
|---|---|
| `user` | Akun bersama AgroTrace × SIPAGU: `id`, `nama`, `username` (unik), `password` (bcrypt), `idRole` (1 Admin, 2 PJ, 3 PUMK, 4 Bendahara), `is_active`, `additional_roles`, waktu |
| `user_roles` | Peran SIPAGU per pengguna: `user_id` → `user.id`, `role` (`bendahara`/`pumk`/`penanggung_jawab`/`kabalai`/`administrator`) |
| `kegiatan` | `id`, `tahun`, `kode` (unik per tahun), `nama`, `pjid`, `pumkid`, `penanggung_jawab`, `sumber_dana`, `pagu`, `asal` (`sipagu`/`agrotrace`), waktu |
| `rab_item` | `id`, `kegiatan_id`, `kode`, `uraian`, `volume`, `satuan`, `harga_satuan`, `urutan` |
| `pengajuan` | `id`, `kegiatan_id`, `nomor_surat`, `tanggal`, `perihal`, `status` (`diajukan`/`dicairkan`/`ditolak`), `catatan`, waktu |
| `pengajuan_item` | Snapshot item saat pengajuan dicatat: `rab_item_id` (nullable), `kode`, `uraian`, `satuan`, `harga_satuan`, `volume`, `subtotal`, `urutan` |
| `pengajuan_riwayat` | Jejak status: `pengajuan_id`, `status`, `catatan`, `waktu` |
| `realisasi_fisik` | Penggunaan anggaran fisik: `id`, `kegiatan_id`, `pengajuan_id` (NULL = opsi langsung), `tanggal`, `uraian`, `jumlah`, `catatan`, waktu |

- Menghapus **pengajuan** otomatis menghapus item dan riwayatnya.
- Menghapus **kegiatan** otomatis menghapus RAB-nya, tetapi kegiatan yang sudah memiliki pengajuan diblokir.
- Menghapus **item RAB** hanya boleh jika belum terpakai pengajuan aktif; referensi pada pengajuan ditolak menjadi `NULL` (snapshot teks tetap tersimpan).
- Nilai uang disimpan sebagai `BIGINT` rupiah bulat; volume `DECIMAL(18,4)` (MySQL) / `REAL` (SQLite).
- Waktu disimpan dalam zona `Asia/Jakarta` dan ditampilkan sebagai WIB.

---

## Aturan & rumus perhitungan

Status pengajuan:

| Status | Mengurangi sisa anggaran? | Masuk realisasi pengajuan? |
|---|---|---|
| Diajukan | Ya | Ya |
| Dicairkan | Ya | Ya |
| Ditolak | Tidak | Tidak |

Rumus untuk setiap surat pengajuan, dihitung berurutan menurut **tanggal surat**, lalu **waktu pencatatan**:

1. **Nilai Pengajuan** = Σ (`volume item × harga satuan RAB`). Harga satuan disimpan sebagai snapshot di item pengajuan.
2. **Pengajuan Sebelumnya** = total nilai pengajuan aktif sebelum surat ini.
3. **% Pengajuan Sebelumnya** = Pengajuan Sebelumnya ÷ Pagu Kegiatan × 100%.
4. **Realisasi s.d. Pengajuan** = Pengajuan Sebelumnya + Nilai Pengajuan Ini (jika surat berstatus aktif). Untuk surat ditolak, realisasi tidak bertambah.
5. **% Realisasi** = Realisasi s.d. Pengajuan ÷ Pagu Kegiatan × 100%.
6. **Sisa Anggaran** = Pagu Kegiatan − Realisasi s.d. Pengajuan.

**Dana Dicairkan** adalah bagian dari realisasi pengajuan yang berstatus `dicairkan`. **Dalam proses** adalah yang berstatus `diajukan`.

Validasi server:

- Volume suatu item RAB pada pengajuan aktif tidak boleh melebihi sisa volume item RAB tersebut.
- Total nilai pengajuan tidak boleh melebihi sisa pagu kegiatan.
- Total RAB tidak boleh melebihi pagu; pagu tidak bisa diturunkan di bawah total RAB.
- Item RAB yang sudah dipakai pengajuan aktif: volume, satuan, dan harga satuan dikunci; item tidak dapat dihapus.
- Pengajuan yang ditolak dapat diaktifkan kembali hanya jika sisa RAB dan sisa pagu masih mencukupi.
- Pengajuan yang ditolak tidak dapat diedit sebelum diaktifkan kembali.

Data contoh: **3 kegiatan**, **19 item RAB**, **17 surat pengajuan** (10 dicairkan, 6 diajukan, 1 ditolak), total pagu **Rp 2.590.000.000**, realisasi **Rp 1.688.150.000**, dana dicairkan **Rp 1.195.600.000**, sisa **Rp 901.850.000**.

---

## Realisasi fisik (uang di tangan)

Setiap pengajuan yang berstatus **Dicairkan** dianggap sebagai satu **amplop** uang tunai. Penggunaan uang secara fisik dicatat pada bagian **Realisasi Fisik & Saldo Kas** di halaman detail kegiatan, kartu **Amplop Pengajuan** di detail pengajuan, ringkasan dashboard, dan **Rekap Realisasi Fisik & Saldo Kas** di halaman Rekap.

Dua opsi sumber pengambilan:

1. **Dari Amplop Pengajuan (`pengajuan_id` terisi)** — uang diambil dari amplop surat pengajuan tertentu. Saldo amplop surat tersebut berkurang. Hanya pengajuan berstatus `dicairkan` yang dapat dipilih.
2. **Langsung dari Total Realisasi (`pengajuan_id = NULL`)** — uang diambil tanpa menunjuk amplop. Saldo kas total kegiatan berkurang, sedangkan saldo masing-masing amplop tidak berubah. Penggunaan jenis ini dapat diedit kemudian dan dipindahkan ke amplop tertentu bila sudah diketahui sumbernya.

Rumus:

- **Dana Dicairkan** = total nilai pengajuan berstatus `dicairkan`.
- **Realisasi Fisik** = total seluruh `realisasi_fisik` (amplop + langsung).
- **Saldo Kas di Tangan** = Dana Dicairkan − Realisasi Fisik.
- **Terpakai Fisik Amplop** = total realisasi fisik dengan `pengajuan_id` = surat tersebut.
- **Sisa Amplop** = Nilai Pengajuan − Terpakai Fisik Amplop.

Aturan validasi (server):

- Jumlah realisasi fisik tidak boleh melebihi **saldo kas di tangan** kegiatan.
- Untuk opsi amplop, jumlah juga tidak boleh melebihi **sisa amplop** pengajuan yang dipilih.
- Hanya pengajuan berstatus `dicairkan` yang dapat menjadi sumber amplop.
- Pengajuan yang amplopnya sudah terpakai **tidak dapat dibatalkan pencairannya, ditolak, atau dihapus** sebelum realisasi fisiknya dihapus atau dipindahkan ke sumber lain.
- Total dana dicairkan kegiatan tidak boleh turun di bawah total realisasi fisik yang sudah tercatat (termasuk penggunaan langsung).
- Nilai pengajuan yang sudah dicairkan tidak boleh diedit menjadi lebih kecil dari realisasi fisik yang diambil dari amplopnya.
- Menghapus realisasi fisik akan mengembalikan saldo amplop dan/atau saldo kas sesuai sumbernya.

Tabel `realisasi_fisik` sudah tersedia di dump tunggal `D:\laragon\www\agrotrace\dbtrace.sql`. Berkas `database/migration_*.sql` hanya arsip migrasi database `sipagu` lama dan **tidak diperlukan lagi** pada mode satu database.

Realisasi per item RAB tidak memerlukan kolom tambahan di database: nilainya dihitung langsung dari volume item pada tabel `pengajuan_item` untuk pengajuan berstatus selain `ditolak`.

Peran pengguna kini tersimpan di tabel `user_roles` (database `dbtrace`) dan sudah terisi di `dbtrace.sql`; atur melalui menu **Manajemen User** di SIPAGU. Pengguna yang masih tercatat sebagai PJ/PUMK pada `surat`/`kegiatan` tidak dihapus, melainkan dinonaktifkan.

---

## API singkat

Semua permintaan melalui `api/index.php?action=...` dan mengembalikan JSON:

```json
{ "ok": true, "data": { "kegiatan": [], "pengajuan": [] } }
```

atau saat gagal:

```json
{ "ok": false, "message": "Pesan kesalahan", "errors": ["Detail validasi"] }
```

| Aksi | Metode | Keterangan |
|---|---|---|
| `auth.status` | GET | Memeriksa sesi aktif, data pengguna, token CSRF, serta daftar & periode anggaran (publik) |
| `auth.login` | POST | Masuk dengan `username`, `password`, dan opsional `tahun` (Periode Anggaran); verifikasi bcrypt, membuat sesi, mengembalikan `tahunAnggaran` |
| `auth.logout` | POST | Keluar dan menghapus sesi |
| `auth.changePassword` | POST | Mengubah kata sandi (verifikasi kata sandi lama, hash bcrypt baru) |
| `bootstrap` | GET | Mengambil seluruh kegiatan, RAB, pengajuan, item, dan riwayat (wajib login) |
| `portal.summary` | GET | Ringkasan modul Kelola Pengajuan (AgroTrace) untuk periode aktif: akses peran, jumlah surat, status, surat terbaru, status pelacakan pengajuan SIPAGU, serta pilihan PJ/PUMK |
| `pengajuan.terima` | POST | Terima pengajuan di keuangan: membuat surat AgroTrace berstatus *Diterima Dikeuangan* yang tertaut (`pengajuanId`, `pjid`, `pumkid`, `jenis`); khusus Administrator/Bendahara |
| `kegiatan.create` | POST | Membuat kegiatan beserta RAB awal |
| `kegiatan.update` | POST | Mengubah identitas dan pagu kegiatan |
| `kegiatan.delete` | POST | Menghapus kegiatan yang belum memiliki pengajuan |
| `rab.save` | POST | Menambah atau mengubah item RAB (realisasi item dihitung otomatis dari pengajuan, bukan dari form RAB) |
| `rab.delete` | POST | Menghapus item RAB yang belum terpakai |
| `rab.parse` | POST | Menganalisis berkas `.xlsx` (dikirim base64) dan mengembalikan identitas, pagu, item RAB, serta peringatan |
| `rab.import` | POST | Menambahkan item RAB hasil analisis ke kegiatan yang sudah ada (validasi pagu & kode unik) |
| `pengajuan.create` | POST | Mencatat surat pengajuan baru |
| `pengajuan.update` | POST | Mengubah surat pengajuan aktif |
| `pengajuan.status` | POST | Mengubah status (dicairkan/ditolak/diajukan) |
| `pengajuan.delete` | POST | Menghapus surat pengajuan |
| `realisasi.save` | POST | Menambah/mengubah realisasi fisik (amplop bila `pengajuanId` diisi, langsung bila `null`) |
| `realisasi.delete` | POST | Menghapus realisasi fisik |
| `users.list` | GET | Daftar pengguna beserta peran/level dan status aktif (khusus Administrator) |
| `users.create` | POST | Menambah pengguna baru dengan satu atau beberapa peran (`roles[]`) |
| `users.update` | POST | Mengubah data, peran, status aktif, dan/atau kata sandi pengguna (khusus Administrator) |
| `users.delete` | POST | Menghapus pengguna (bukan akun sendiri & bukan Administrator aktif terakhir) |

Selain `auth.status` dan `auth.login`, semua aksi membutuhkan **sesi login** (cookie `sipagu_session`, HttpOnly, SameSite=Lax). Semua permintaan POST setelah login juga wajib menyertakan header `X-CSRF-Token` yang diperoleh dari `auth.status`/`auth.login`. Tanpa sesi, API mengembalikan HTTP `401`; tanpa token CSRF yang cocok, HTTP `403`.

Contoh alur singkat dengan `curl`:

```bash
# 1. Ambil token CSRF & simpan cookie sesi
curl -c cookie.txt "http://localhost/agrotrace/sipagu/api/index.php?action=auth.status"

# 2. Login (sertakan token CSRF dari langkah 1)
curl -b cookie.txt -c cookie.txt -X POST "http://localhost/agrotrace/sipagu/api/index.php?action=auth.login" \
  -H "Content-Type: application/json" -H "X-CSRF-Token: TOKEN_CSRF" \
  -d "{\"username\":\"admin\",\"password\":\"sipagu2026\"}"

# 3. Ambil data setelah login
curl -b cookie.txt "http://localhost/agrotrace/sipagu/api/index.php?action=bootstrap"
```

Setiap aksi yang mengubah data mengembalikan data terbaru sehingga antarmuka selalu sinkron dengan database.

---

## Alur pemakaian untuk bendahara

1. Buka `http://localhost/agrotrace/sipagu` → masuk dengan akun Anda → gunakan tombol **Ubah sandi** di sidebar bila perlu mengganti kata sandi.
2. **Kegiatan & RAB** → *Tambah Kegiatan* → isi identitas dan pagu. Untuk mengisi RAB otomatis, klik **Pilih File RAB** (atau tarik-lepas berkas `.xlsx`) di bagian *Rincian RAB Awal*: nama, kode, pagu, dan baris RAB langsung terisi; periksa lalu simpan. RAB juga **boleh dikosongkan** dan dilengkapi nanti.
3. Buka detail kegiatan lalu klik panel **Rencana Anggaran Biaya (RAB)**. Gunakan **Upload File RAB** untuk menambah item dari berkas Excel (ada pratinjau dan validasi ruang RAB), **Tambah Item RAB** untuk input manual, atau tombol **edit (pensil)** untuk mengubah rincian item. Kolom **Realisasi Item** terisi otomatis dari volume item yang tercatat pada pengajuan aktif — tidak perlu ditandai manual. Misalnya item `30 lembar` yang diajukan `30 lembar` (bisa dari satu atau beberapa surat pengajuan) berstatus **Terealisasi / Anggaran sudah terealisasi**. Di halaman daftar kegiatan, gunakan tombol **Kartu / Tabel** di kanan atas untuk berganti tampilan.
4. Buka **detail kegiatan** lalu klik *Catat Pengajuan* (dari halaman detail atau panel RAB). Kegiatan sudah terkunci sesuai kegiatan yang sedang dibuka — tidak perlu memilih kegiatan lagi. Isi nomor & tanggal surat, perihal, lalu pilih item RAB dan volume. Panel **Posisi Pengajuan** menampilkan perhitungan otomatis sebelum disimpan. Tombol *Buat Pengajuan* di menu Pengajuan/Dashboard akan mengarahkan ke daftar **Kegiatan & RAB** untuk memilih kegiatan terlebih dahulu.
5. Simpan → halaman detail pengajuan menampilkan posisi anggaran, rincian item, tindakan status, dan riwayat proses. Gunakan tombol **Tandai Dicairkan**, **Tolak Pengajuan**, **Batalkan Pencairan**, atau **Aktifkan Kembali** sesuai kondisi sebenarnya.
6. Buka **Realisasi Fisik & Saldo Kas** di detail kegiatan (atau kartu **Amplop Pengajuan** di detail pengajuan) untuk mencatat penggunaan uang fisik: pilih tanggal, uraian, jumlah, lalu pilih sumber **Dari Amplop Pengajuan** atau **Langsung dari Total Realisasi**.
7. Gunakan **Rekap & Laporan** → pilih kegiatan → **Cetak** PDF (melalui dialog cetak browser) atau **Ekspor CSV** (dapat dibuka di Excel; pemisah `;`, sudah memakai BOM UTF-8).
8. **Administrator** → menu **Manajemen User** di bagian *Administrasi* sidebar → *Tambah User* → isi nama, username, kata sandi, centang satu atau lebih peran (**Bendahara, PUMK, Penanggung Jawab, Kepala Balai, Administrator**), atur status aktif → simpan. Tombol pensil untuk mengedit peran/status/mengganti kata sandi; tombol tempat sampah untuk menghapus (akun sendiri dan Administrator aktif terakhir dilindungi).

---

## Format berkas RAB yang dapat diunggah

- Format **`.xlsx`** (atau `.xlsm`), ukuran maksimal **5 MB**, tanpa kata sandi. Berkas `.xls` lama perlu disimpan ulang menjadi `.xlsx`.
- **Format tabel sederhana** — baris header berisi minimal `Uraian`, `Volume`, `Satuan`, `Harga Satuan` (kolom `Kode` dan `Jumlah Biaya` opsional). Di atas tabel boleh ditambahkan pasangan label–nilai: `Nama Kegiatan`, `Kode Kegiatan`, `Penanggung Jawab`, `Sumber Dana`, dan `Alokasi Dana`. Gunakan `assets/templates/template-rab.xlsx` sebagai contoh siap isi.
- **Format RAB bertingkat** (seperti *Rincian Anggaran Belanja* Kementerian/Lembaga) — judul dan `Alokasi Dana` di bagian atas, header dua tingkat (`Kode`, `Uraian`, `Vol`, `Jenis Komponen`, `Rincian Perhitungan` → `Satuan`/`Jumlah`, `Harga Satuan`, `Jumlah Biaya`), baris kelompok akun (mis. `521211`), sub-judul, lalu baris item. Baris item dikenali dari adanya **Uraian + Satuan + Volume > 0 + Harga Satuan > 0**.
- **Kolom yang disimpan hanya yang dipakai SIPAGU:** `kode`, `uraian`, `volume`, `satuan`, `harga satuan`. Kolom lain (jenis komponen, rincian perhitungan, tahap pengajuan, catatan) diabaikan. Bila kode item kosong, sistem membuat kode otomatis dari kode kelompok akun (`521211.01`, `521211.02`, …) atau nomor urut. Tanda bullet (`*`, `-`, `>`) dan penomoran di depan uraian dirapikan. Nilai jumlah selalu dihitung ulang `volume × harga satuan`.
- **Identitas kegiatan:** nama diambil dari label `Nama Kegiatan`/`Kegiatan` (lalu `Rincian Output`/`Output` bila tidak ada); kode dari `Kode Kegiatan` atau kode hierarki paling spesifik di bagian atas tabel (mis. `6915.CAG.101`); pagu dari `Alokasi Dana`/`Pagu Anggaran`/`Total`; penanggung jawab dan sumber dana bila tercantum. Kolom formulir yang sudah diisi manual tidak ditimpa saat upload.
- **Tampilan kode di web:** kode di database tidak diubah. Pada tabel (detail kegiatan, rekap per item RAB, rincian pengajuan), hanya item **paling atas** dari tiap kelompok kode yang menampilkan kode — kelompok ditentukan dari bagian sebelum nomor urut terakhir, mis. `521211.01`, `521211.02`, … dikelompokkan sebagai `521211`, sehingga hanya `521211.01` yang tampak dan baris berikutnya kosong di kolom Kode.
- **Pemeriksaan:** bila alokasi dana di berkas berbeda dengan total item, sistem menampilkan peringatan selisih dan tetap memakai angka dari berkas. Saat menambah RAB ke kegiatan yang sudah ada, total yang melebihi **ruang RAB** (pagu − total RAB) ditolak; kode yang bentrok otomatis diberi akhiran (`-2`, `-3`, …).

### Contoh analisis berkas `RAB VERSI 9 MARET 2026`

Berkas contoh memiliki satu sheet (`Sesui RKKL mrt`) dengan format RAB bertingkat. Hasil pembacaan SIPAGU:

| Kolom web | Hasil dari berkas |
|---|---|
| Nama Kegiatan | `Perakitan dan Modernisasi Pertanian` (label *Kegiatan*) |
| Kode Kegiatan | `6915.CAG.101` (kode RO paling spesifik) |
| Pagu Anggaran | `Rp 280.054.700` (label *Alokasi Dana*) |
| Item RAB | **43 item valid** dari 5 kelompok akun: `521211` (11), `521219` (15), `521821` (7), `522141` (1), `524111` (9) |
| Total item RAB | `Rp 247.744.850` = jumlah seluruh `volume × harga satuan` item valid |

> **Catatan:** pada berkas contoh, sel `J47` (`Jumlah Biaya` kelompok `521219`) memakai rumus `SUM(J49:J66)` yang ikut menjumlahkan baris subtotal `J61` (`Rp 32.309.850`), sehingga total di berkas tertulis `Rp 280.054.700`. SIPAGU tidak menyalin selisih tersebut secara diam-diam: pagu tetap mengikuti *Alokasi Dana* (`Rp 280.054.700`), item yang masuk hanya baris item yang valid (`Rp 247.744.850`), dan pengguna mendapat peringatan selisih `Rp 32.309.850` untuk diperiksa. Data contoh berkas ini **tidak** dimasukkan ke database aplikasi; fitur impor membacanya saat berkas diunggah.

---

## Menyesuaikan tahun anggaran berikutnya

Label dan grafik Tahun Anggaran aktif diatur pada konstanta `TAHUN_ANGGARAN = 2026` di `assets/js/core.js` (dipakai untuk judul, grafik bulanan, dan nama berkas CSV). Data contoh berada di `database/sipagu.sql` / `database/sipagu.sqlite.sql`. Untuk tahun baru, perbarui konstanta tersebut dan tambahkan data kegiatan/pengajuan tahun baru melalui aplikasi atau SQL.

---

## Cadangan & reset data

- **MySQL/MariaDB**
  - Backup: `mysqldump -u root sipagu > backup_sipagu.sql` (jalankan dari XAMPP Shell/CMD).
  - Restore: impor berkas backup melalui phpMyAdmin.
  - Reset ke data contoh: impor ulang `database/sipagu.sql` (**menimpa seluruh data**).
- **SQLite**
  - Backup: salin berkas `database/sipagu.sqlite`.
  - Reset: hapus berkas tersebut saat server berhenti; berkas akan dibuat ulang dari `database/sipagu.sqlite.sql` saat aplikasi pertama kali dibuka.

---

## Keamanan & catatan produksi

- **Login & kata sandi:** autentikasi memakai sesi PHP (`sipagu_session`, HttpOnly, SameSite=Lax, `Secure` otomatis bila diakses lewat HTTPS). Kata sandi di-hash dengan **bcrypt** (`PASSWORD_BCRYPT`, cost 12) dan diverifikasi dengan `password_verify()`; hash diperbarui otomatis bila perlu rehash. Tidak ada kata sandi yang disimpan sebagai teks biasa.
- **Akun bawaan:** `khaeril04` / `agrotrace123` dengan peran **Administrator + Bendahara** (login utama `/agrotrace/`; seluruh 29 akun live memakai kata sandi default `agrotrace123`; mode SQLite demo memakai `admin` / `sipagu2026`). Wajib ganti kata sandi setelah login pertama melalui tombol **Ubah sandi** di sidebar (minimal 8 karakter, berbeda dari kata sandi lama).
- **Manajemen pengguna:** endpoint `users.*` dan menu Manajemen User hanya untuk peran `administrator`. Pengguna tidak dapat menonaktifkan/menghapus akun sendiri atau mencabut Administrator dari akunnya sendiri; sistem menolak perubahan yang menghilangkan Administrator aktif terakhir. Kata sandi pengguna baru di-hash bcrypt; reset kata sandi bersifat opsional saat mengedit.
- **Perlindungan tambahan:** token CSRF pada setiap POST, regenerasi ID sesi saat login/ubah kata sandi, pesan login gagal yang generik, serta pembatasan 5 percobaan gagal per 30 detik. Semua endpoint data menolak akses tanpa sesi (HTTP 401); aksi khusus Administrator mengembalikan HTTP 403 untuk peran lain.
- Untuk pemakaian nyata, jalankan di jaringan internal kantor dan aktifkan **HTTPS** bila tersedia. Jangan buka aplikasi langsung ke internet tanpa HTTPS.
- Ganti password default MySQL (khususnya `root` tanpa password) di lingkungan produksi dan gunakan user database dengan hak terbatas.
- Berkas `database/` dan `src/` dilindungi `.htaccess` untuk Apache. Jika memakai Nginx, tambahkan aturan `deny`/`internal` sendiri.
- Semua validasi anggaran penting dijalankan di server di dalam transaksi database. Untuk MySQL digunakan `SELECT ... FOR UPDATE` pada baris kegiatan agar dua pengajuan bersamaan tidak melampaui pagu.
- Pengguna dapat dinonaktifkan melalui **Manajemen User** (atau `is_active = 0` pada tabel `user`); sesi pengguna tersebut otomatis tidak berlaku pada permintaan berikutnya. Pengguna yang masih dirujuk sebagai PJ/PUMK pada `surat`/`kegiatan` hanya dinonaktifkan, tidak dihapus.

---

## Pemecahan masalah

| Gejala | Pemeriksaan |
|---|---|
| Layar "Aplikasi belum dapat dimuat" | Pastikan aplikasi dibuka lewat `http://localhost/agrotrace/sipagu` (Apache) atau `http://localhost:8080` (PHP built-in), **bukan** klik dua kali `app.html`; halaman ini hanya untuk Administrator & PUMK. |
| Login gagal / lupa kata sandi | Pastikan tabel `user` + `user_roles` ada (impor `dbtrace.sql`). Untuk mereset kata sandi, buat hash bcrypt baru dengan `php -r "echo password_hash('sandiBaru', PASSWORD_BCRYPT, ['cost'=>12]);"` lalu perbarui kolom `password` pada tabel `user` melalui phpMyAdmin. |
| "Koneksi database MySQL gagal..." | Pastikan MySQL berjalan, database `dbtrace` sudah diimpor dari `dbtrace.sql`, dan `host`/`port`/`database`/`username`/`password` di `config.php` benar. |
| "could not find driver" | Aktifkan `extension=pdo_mysql` (MySQL) atau `extension=pdo_sqlite` (SQLite) di `php.ini`, lalu restart Apache/PHP. |
| Tampilan tanpa CSS atau API 404 | Pastikan folder proyek berada utuh di `htdocs/sipagu` dan dimuat melalui URL folder tersebut, bukan subfolder lain. |
| Port 8080 sudah dipakai | Ubah `8080` pada `jalankan-demo-sqlite.bat` atau hentikan aplikasi lain yang memakai port itu. |
| Berkas CSV berantakan di Excel | Buka Excel → Data → From Text/CSV, pilih pemisah titik koma (`;`) atau gunakan regional Indonesia. Berkas sudah memakai `sep=;` dan BOM UTF-8. |
| Menu Manajemen User tidak muncul / Akses ditolak | Akun Anda belum memiliki peran `administrator` di `user_roles`. Minta Administrator lain menambahkannya lewat menu Manajemen User; pengguna lama AgroTrace ber-`idRole` 1 otomatis memiliki peran Administrator. |
| Upload RAB ditolak / "Tabel RAB tidak ditemukan" | Pastikan berkas berformat `.xlsx` (simpan ulang jika `.xls`), ukuran ≤ 5 MB, ada baris header `Uraian`, `Volume`, `Satuan`, `Harga Satuan`, dan setiap item memiliki volume serta harga lebih dari 0. Gunakan `assets/templates/template-rab.xlsx` sebagai acuan. |
| Total impor RAB melebihi ruang RAB | Perbesar pagu melalui *Edit Info* kegiatan atau kurangi item RAB. Ruang RAB = pagu − total RAB saat ini. |
| Peringatan selisih alokasi dana | Angka `Alokasi Dana` di berkas berbeda dengan jumlah `volume × harga satuan` item. Periksa rumus jumlah/subtotal di Excel; SIPAGU tetap mengisi pagu dari berkas dan item dari baris valid.

---

## Catatan pengujian

- **Satu database `dbtrace` (AgroTrace × SIPAGU):** login `/agrotrace/` dengan `khaeril04` / `agrotrace123`, bootstrap 57 kegiatan (5 SIPAGU + 52 data `pj` AgroTrace), 63 item RAB, 18 pengajuan, 29 pengguna aktif; Manajemen User menampilkan seluruh pengguna; form Tambah/Edit Kegiatan memilih PJ dari pengguna; penerimaan pengajuan membuat `surat` + `logsurat` tertaut; impor segar `dbtrace.sql` ke database kosong berhasil (12 tabel, 8 foreign key).

Backend PHP diuji pada MariaDB 11.4, MySQL 8.4 (Laragon), dan SQLite: pembuatan kegiatan/RAB/pengajuan, validasi volume & pagu, seluruh transisi status, aktivasi ulang pengajuan ditolak, penghapusan, impor SQL, login bcrypt, CSRF, ubah kata sandi, logout, serta realisasi fisik (amplop & langsung, validasi saldo, edit/hapus, dan proteksi pembatalan/penghapusan pengajuan). Antarmuka diuji otomatis pada Chrome untuk alur login, catat pengajuan, edit, status, kegiatan & RAB, filter, rekap, ekspor CSV, realisasi fisik, boot error, dan tampilan mobile. Fitur upload RAB diuji dengan berkas contoh `RAB VERSI 9 MARET 2026` (43 item, format bertingkat) dan `template-rab.xlsx`: pengisian otomatis identitas/pagu/baris pada form Tambah Kegiatan, impor ke kegiatan yang sudah ada, pratinjau, penolakan saat melebihi ruang RAB, kode unik otomatis, serta pesan kesalahan untuk berkas non-Excel/template kosong. Tampilan kartu kegiatan beraksen empat warna dan aturan tampilan kode RAB (kode hanya di item paling atas tiap kelompok, kode database tetap lengkap) juga diuji otomatis pada desktop dan mobile. Tampilan **tabel kegiatan** (tombol Kartu/Tabel, preferensi tersimpan di browser, baris dapat diklik, versi mobile bergulir di dalam wadah) dan **realisasi per item RAB otomatis dari pengajuan** diuji otomatis: item tanpa pengajuan berstatus *Belum terealisasi*, pengajuan sebagian membuat *Terealisasi sebagian* (mis. 10/30), pengajuan yang melengkapi volume membuat *Terealisasi* penuh (30/30), penolakan/pengaktifan kembali pengajuan langsung mengubah status item, `realisasiVolume` manual dari API diabaikan, serta tampilan tabel kegiatan dan rekap per item menampilkan ringkasan yang sama (22 pemeriksaan lulus). Formulir pengajuan dengan **kegiatan terkunci** (tombol global mengarah ke daftar kegiatan, simpan & edit tetap pada kegiatan yang dikunci, tampilan mobile) dan **latar putih dengan garis layout cokelat** juga diuji otomatis (15 pemeriksaan lulus). **Manajemen User multi-peran** diuji otomatis (32 pemeriksaan lulus): tambah user dengan beberapa peran (Bendahara + PUMK + Kepala Balai + Administrator), akun nonaktif tidak dapat masuk, menu & halaman/API Manajemen User tersembunyi/ditolak (403) untuk non-Administrator, proteksi akun sendiri & Administrator aktif terakhir, ganti kata sandi opsional, hapus pengguna, serta tampilan mobile tanpa overflow.

- **Peran & pembatasan akses (2026-12-28):** role **Penanggung Jawab** ditambahkan (pengguna lama idRole 2 dimigrasikan dari `pumk` ke `penanggung_jawab`). Diuji dengan akun sementara untuk 4 peran: Administrator & PUMK dapat membuka `/agrotrace/sipagu/` (gate `index.php` + API); Bendahara & PJ mendapat 403/redirect; menu sidebar & Beranda berbeda per peran (PJ hanya Kelola Pengajuan, Bendahara tanpa Kelola Keuangan, PUMK tanpa Proses Pengajuan/Laporan/Manajemen User); PUMK hanya melihat Perjalanan Dinas/Belanja Barang untuk kegiatan `pumkid`-nya dan PJ untuk kegiatan `pjid`-nya (termasuk KPI Dashboard, Trace, dan daftar surat); tombol Edit/aksi proses hanya untuk Bendahara/Administrator; tambah/hapus kegiatan hanya Administrator; halaman Ubah Kata Sandi (`/agrotrace/beranda/ubah_sandi`) berfungsi untuk semua peran. Data uji sudah dibersihkan.

- **Upload surat pengajuan (2026-12-28):** diuji dengan PDF contoh BRMP Gorontalo (48 halaman): `pengajuan.parse` mengekstrak nomor `18`, tanggal `2026-12-16`, keperluan, nominal `9.800.000`, 24 item rincian (satuan `kali`, `OH`), dan berkas tersimpan dapat diunduh. Pembuatan pengajuan dengan lampiran PDF berhasil, URL berkas tampil di detail, penghapusan pengajuan ikut menghapus berkas. Uji pencocokan otomatis rincian ke item RAB (kegiatan uji sementara) mengisi 3 baris item RAB (volume 1 kali, 4 OH, 1 kali) dan dihapus kembali. Seluruh data uji sudah dibersihkan.

- **Penyempurnaan peran & tampilan (2026-12-28):** ditambahkan role **PPK** (hanya baca, `migration_role_ppk.sql`). Hak akses Kelola Keuangan diperluas ke **Bendahara, Kepala Balai, PPK**; PUMK dibatasi hanya pada kegiatan yang dipegang (uji: PUMK dengan 1 kegiatan hanya menerima 1 kegiatan/7 RAB/6 pengajuan, pagu Rp 1,25 M; PUMK lain ditolak 403 saat mengubah RAB/pengajuan kegiatan lain). PPK: bootstrap penuh, semua tombol edit tersembunyi (`body.is-readonly-keuangan`), aksi ubah API ditolak 403. Bendahara/Admin/Kepala Balai/PPK melihat semua pagu. Popup tracking status (7 langkah + More) di Pengajuan; kartu kegiatan yang dipegang menampilkan nama PJ; teks sekunder pada detail kegiatan dihapus; PUMK dapat Edit/upload SPJ di Perjalanan Dinas & Belanja Barang.

- **Beranda terpadu (2026-12-28):** halaman **Ringkasan Keuangan** dan **Ringkasan Pengajuan** digabung ke **Beranda** (`/agrotrace/`): 6 metrik ringkas (Pagu, Realisasi, Sisa, Surat, Proses, Selesai) untuk peran keuangan, atau 3 metrik (Surat, Proses, Selesai) untuk PJ; satu grafik Status di Keuangan; tautan akses cepat; panel Kegiatan yang Anda pegang. Menu Ringkasan Keuangan di SPA & Ringkasan Pengajuan di AgroTrace dihapus; `#/keuangan` dan `/dashboard` dialihkan ke Beranda; `/agrotrace/sipagu/` tanpa hash membuka Kegiatan & RAB.

- **Penyempurnaan 2026-12-28 (lanjutan):** (1) **Input Pengajuan**: sinkronisasi Select2 pada field Jenis & Kegiatan sehingga hasil deteksi PDF (mis. *Perjalanan Dinas*) langsung tampil di dropdown; (2) **Laporan**: PUMK (`sulastri`) & PJ (`yusufantu`) kini dapat membuka Laporan dan hanya menerima data/ekspor PDF dari kegiatan yang dipegang (Des 2025: Admin 38, PUMK 12, PJ 16; filter PJ/PUMK disembunyikan; PDF memuat cakupan); (3) **Kop laporan** disamakan dengan contoh resmi (Helvetica/Arial #0070c0, ukuran 15,6/12,85/11,45 pt, logo 110 pt, garis ganda tiga lapis); (4) **Beranda** diberi hero, KPI berikon + progress bar, grafik realisasi bulanan & donat status, Informasi Penting, dan Akses Cepat; (5) **Manajemen User** diverifikasi hanya terlihat & dapat diakses Administrator (sidebar, topbar, akses cepat, `#/users`, API `users.*` 403, rute lama dialihkan). Pengujian 47 pemeriksaan lintas peran + PDF/Select2 lulus tanpa error; data live tetap (29 pengguna, 31 user_roles, 57 kegiatan, 63 RAB, 18 pengajuan, 42 surat, 161 log, 3 realisasi fisik).

- **Tanda tangan, kolom laporan & tabel compact (2026-12-28):** kolom `user.ttd_scan` + field **Scan Tanda Tangan** di Manajemen User (PNG/JPG maks. 1,5 MB, preview & hapus; migrasi `database/migration_user_ttd.sql`); PDF laporan memakai tanda tangan akun bendahara (`bendahara` — Non Botutihe, SP) dengan blok tanggal/jabatan/ttd/nama rata kanan. Ringkasan jumlah/proses/selesai/LPJ/tanggal cetak dihapus dari PDF; kolom Jenis, Tgl Cair, dan PJ dihapus dari PDF; tabel index Laporan dibuat compact dengan kolom Kegiatan/Rincian lebar; tabel proses Dinas/Ndinas/Pengajuan dipadatkan dengan aksi 2 susun dan teks kegiatan/rincian/keterangan tetap tampil lengkap.

- **Update status langsung + interval acak (2026-12-28):** lompat tahap di modal Update (mulai dari Diproses Keuangan) dengan syarat interval minimum 5/2/3 menit (kumulatif; Pencairan & Selesai tanpa interval). Khusus **Administrator**, lompatan tidak dibatasi interval dan tanggal & jam tiap tahap yang dilewati diisi manual (tanpa timestamp otomatis; harus berurutan & tidak lebih awal dari log terakhir). Saat lompat sukses, tahap yang dilewati dibuatkan log sintetis dengan waktu acak berurutan (Terbit 5–15 mnt, Validasi 2–8 mnt, Kwitansi 3–12 mnt) sehingga tracking menampilkan waktu tiap tahap. Riwayat Perubahan Status dihapus dari halaman Tracking; keterangan Proses Pencairan menjadi "Dana dalam proses pencairan di bank/menunggu GU". Diuji 28 pemeriksaan backend + 5 UI.

- **Tahap Dana Sudah Ada & warna tahap (2026-12-28):** alur status menjadi 8 tahap dengan **Dana Sudah Ada** sebelum **Selesai** (notifikasi "Dana siap untuk diambil di bendahara."); modal Update Status & Tracking memakai warna berbeda untuk tahap selesai (hijau), saat ini (biru), belum selesai (kuning/amber), dan terkunci (abu-abu); popup tracking SIPAGU di Sesi Pengajuan ikut menampilkan 8 tahap dengan warna serupa. Migrasi: `db_migrasi_status_dana_sudah_ada.sql`; dump `dbtrace.sql` sudah diperbarui.

- **Update Kolektif (2026-12-28):** tombol **Update Kolektif** di bagian atas halaman Proses Pengajuan (Administrator & Bendahara); popup 2 langkah memilih beberapa pengajuan (dengan pencarian & pilih semua) lalu memilih status tujuan yang berlaku untuk semua pilihan; validasi all-or-nothing, aturan interval/lompat dan input waktu manual Administrator sama dengan update satuan; tabel langsung terupdate, `tglcair`/Dicairkan SIPAGU hanya saat Selesai. File: `application/views/pengajuan/index.php`, `application/controllers/Pengajuan.php` (`collective_info`, `update_status_collective`), `application/models/Surat_Mod.php` (`update_status_kolektif`), `assets/css/app-theme.css` (`.ukol*`).

- **Teks Selesai & mode peran (2026-12-28):** teks tahap Selesai menjadi "Dana sudah dicairkan oleh PUMK." (modal Update Status, Tracking, catatan sinkronisasi). Akun dengan peran **Administrator + peran lain** kini login dengan mode awal peran non-admin (prioritas PUMK) dan dapat beralih ke Administrator lewat widget **Mode Peran** di sidebar SIPAGU maupun AgroTrace (`auth.switchRole`, sesi `view_role` bersama; selalu reset ke mode non-admin saat login); akun Administrator murni langsung mode Administrator tanpa switch; data & menu mengikuti peran efektif (PUMK dibatasi kegiatan sendiri). Diuji 19 pemeriksaan API + 14 UI.

- **Opsi PUMK di Tambah/Edit Kegiatan (2026-12-28):** form **Tambah Kegiatan** dan **Edit Info Kegiatan** kini memiliki pilihan **PUMK** (opsional, semua pengguna aktif) yang disimpan ke `kegiatan.pumkid`; detail kegiatan menampilkan PUMK bila dipilih dan pencarian kegiatan mencocokkan nama PUMK. Diuji UI: tambah dengan PUMK, edit prefilled, ubah PUMK, dan kosongkan PUMK.

- **List PJ & PUMK sesuai peran (2026-12-28):** `bootstrap` kini mengirim `roles` tiap pengguna aktif (`user_roles`); dropdown PJ di Tambah/Edit Kegiatan hanya berisi pengguna ber-role `penanggung_jawab` dan dropdown PUMK hanya ber-role `pumk` (penetapan lama non-role tetap dipertahankan saat edit), autofill PJ dari PDF mengikuti filter role; form Terima Pengajuan memakai `portal.summary` yang options PJ/PUMK-nya disaring peran; filter Laporan AgroTrace juga disaring peran. Diuji API (29 users ber-roles; PJ 15, PUMK 12) + UI (Tambah/Edit Kegiatan, Terima Pengajuan, Laporan).

- **Sumber Dana: opsi DIPA Lainnya (2026-12-28):** field Sumber Dana di Tambah/Edit Kegiatan menjadi pilihan berisi **APBN — DIPA <tahun>** (default) dan **DIPA Lainnya** (plus placeholder; nilai lama/custom tetap ditampilkan dan dipertahankan saat edit). Diuji UI: tambah dengan DIPA Lainnya tersimpan, edit terisi DIPA Lainnya, ubah ke APBN — DIPA 2026 tersimpan.

- **SKP Fungsional — menu khusus Administrator (2026-12-29):** menu **SKP Fungsional** di AgroTrace (grup Administrasi, hanya Administrator) untuk generate laporan bulanan dari template `SKP.docx`; form memuat bulan/tahun/tanggal laporan, kegiatan harian **3.1 Layanan IT** dan **3.2 Pelaksanaan Pengelolaan Anggaran (Nilai Kelola Anggaran)** dengan 3 kolom **Judul, Isi, Foto** (foto opsional JPG/PNG), rekap otomatis SIPAGU & AgroTrace ke Layanan IT, unggah laporan PDF/DOCX/TXT, serta olah AI (API OpenAI-compatible via `SKP_AI_API_KEY` atau penyusun lokal). Hasil DOCX diunduh dari riwayat (`skp_laporan`, migrasi `db_migrasi_skp.sql`). Judul standar dan bab lain template dipertahankan; hanya tanggal/bulan/tahun serta isi Bab 3 yang berubah. Diuji akses admin-only, form, generate, isi DOCX, dan riwayat (data uji dibersihkan).

- **Autosave draft SKP Fungsional (2026-12-29):** isian form SKP (judul, isi, tanggal, rekap, target upload, foto & laporan sumber) disimpan otomatis sebagai draft sementara per pengguna + periode Bulan/Tahun di tabel `skp_draft`; reload memuat draft, pindah periode memuat draft periode masing-masing, tersedia tombol Hapus Draft; draft dihapus otomatis setelah Generate berhasil. Foto/laporan sumber draft ditangani via token di `uploads/skp/draft/`.

- **SKP Fungsional multi-model + layout baru (2026-12-29):** halaman SKP memiliki tab **Bulanan / Triwulan / Tahunan** dalam satu halaman (field periode menyesuaikan; template menyesuaikan judul & istilah periode; draft & riwayat terpisah per model), dan form kegiatan disusun vertikal **Judul → Foto (opsional) → Isi teks panjang**. Diuji 18 pemeriksaan UI (tab, draft terpisah, generate ketiga model + DOCX, riwayat) lulus.

- **Menu SKP Fungsional di sidebar SIPAGU (2026-12-29):** tautan eksternal **SKP Fungsional** ke `/agrotrace/skp` ditambahkan di grup **Administrasi** sidebar SIPAGU (khusus peran efektif Administrator; akun admin+PUMK melihatnya setelah switch ke Administrator; non-admin tidak). Diuji pada `khaeril04`, `eril1` (PUMK → Administrator), dan `non` (Bendahara).
- **SKP Fungsional — derivasi & multi-upload & layout ringkas (2026-12-29):** Tab Triwulan & Tahunan kini tanpa input kegiatan; laporan Triwulan disusun dari laporan bulanan bulan 1–3 / 4–6 / 7–9 / 10–12 dan Tahunan dari bulan 1–12 (foto dokumentasi laporan bulanan ikut terbawa). Bila data belum ada, Laporan Sumber dapat diunggah banyak file sekaligus (maks. 20 file; PDF/DOCX/TXT 10 MB) dan tersimpan di draft; validasi menolak Generate bila tidak ada sumber. Form Bulanan dirapikan: Judul + Foto dalam satu baris, Isi di bawah (tinggi baris ±134px). Diuji 16 pemeriksaan UI.
- **SKP Fungsional — laporan HTML→PDF, multi-foto, sub A/B/C, rekap, realisasi & Upload Format Laporan (2026-12-29):** generate kini menyusun dokumen HTML rapi lalu PDF (Chrome headless); banyak kegiatan menjadi sub A., B., C.; beberapa foto per kegiatan ditata berdampingan 2 kolom; rekap SIPAGU & AgroTrace tampil sebagai bagian tersendiri; bagian 3.2 mempertahankan contoh struktur template realisasi anggaran dan mengisinya dengan data pengguna (tabel ringkasan + uraian); tersedia kartu **Upload Format Laporan** di atas halaman (berkas contoh + textarea penjelasan, dianalisis AI/lokal, tersimpan di skp_format, aktif dipakai saat generate). Diuji 13/13 pemeriksaan UI.

- **SKP Fungsional — format template asli dipertahankan + multi-foto + format kustom (2026-12-30):** format standar kini diisi langsung pada **template resmi SKP BRMP (DOCX asli)** lalu dikonversi ke **PDF via Microsoft Word** (cover+logo, Kata Pengantar+ttd, Daftar Isi dengan nomor halaman ter-update, font/tabel/penomoran template tetap); banyak kegiatan menjadi sub A., B., C.; Markdown dirapikan; beberapa foto per kegiatan ditata berdampingan 2 kolom; rekap SIPAGU & AgroTrace menjadi bagian tersendiri; 3.2 mempertahankan contoh struktur template realisasi anggaran dan mengisinya dengan data pengguna (tabel ringkasan + uraian). Kartu **Upload Format Laporan** tetap tersedia untuk format berbeda (HTML→PDF). Halaman hasil menampilkan pratinjau PDF/HTML + unduh PDF & DOCX. Diuji 10/10 pemeriksaan UI.
