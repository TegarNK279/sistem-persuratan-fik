# Sistem Persuratan Fakultas Ilmu Komputer

### Universitas Amikom Purwokerto

Aplikasi berbasis web untuk mengelola pengajuan, persetujuan, penomoran, dan pembuatan surat di lingkungan Fakultas Ilmu Komputer Universitas Amikom Purwokerto.

Aplikasi dikembangkan menggunakan CodeIgniter 4, PHP, MySQL, dan PHPWord.

## Fitur Aplikasi

### Pengguna

- Registrasi dan login akun.
- Verifikasi email.
- Lupa dan reset password.
- Pengajuan Surat Tugas untuk individu maupun kelompok.
- Pengajuan Surat Pengantar untuk keperluan magang fakultas maupun magang mandiri.
- Melihat status dan riwayat pengajuan.
- Mengunduh dokumen surat dalam format DOCX dan PDF apabila proses konversi tersedia.

### Administrator

- Melihat dan mengelola pengajuan surat.
- Menyetujui atau menolak pengajuan disertai catatan.
- Mengelola data mitra magang.
- Mengelola periode dan timeline magang.
- Memilih penandatangan Surat Tugas, yaitu Dekan atau Wakil Dekan.
- Mengelola template surat.
- Melihat dan mengelola arsip surat.

### Pengelolaan Surat

- Surat Tugas menggunakan kode surat 06.
- Surat Pengantar menggunakan kode surat 03.
- Penomoran surat dilakukan secara otomatis berdasarkan aturan penomoran aplikasi.
- Dokumen dibuat menggunakan template DOCX.

## Teknologi yang Digunakan

| Teknologi             | Keterangan             |
| --------------------- | ---------------------- |
| PHP                   | ^8.2                   |
| CodeIgniter           | ^4.7                   |
| MySQL / MariaDB       | Database               |
| PHPWord               | Pembuatan dokumen DOCX |
| LibreOffice           | Konversi DOCX ke PDF   |
| HTML, CSS, JavaScript | Antarmuka aplikasi     |
| Composer              | Dependency management  |

## Persyaratan Sistem

Sebelum menjalankan aplikasi, pastikan komputer sudah memiliki:

1. PHP versi 8.2 atau lebih baru yang sesuai dengan kebutuhan Composer.
2. Composer.
3. MySQL atau MariaDB.
4. Ekstensi PHP yang dibutuhkan aplikasi, termasuk `intl`, `mbstring`, `mysqli`, `json`, `xml`, dan `zip`.
5. LibreOffice yang dapat dijalankan melalui command line untuk proses konversi DOCX ke PDF.

## Instalasi pada Komputer Lokal

### 1. Clone Repository

Jalankan perintah berikut pada terminal:

```bash
git clone <URL_REPOSITORY>
```

Masuk ke direktori proyek:

```bash
cd sistem-persuratan
```

Sesuaikan nama direktori dengan nama repository yang digunakan.

### 2. Instal Dependency

Jalankan:

```bash
composer install
```

Composer akan mengunduh seluruh dependency aplikasi berdasarkan `composer.lock`.

### 3. Konfigurasi Environment

Salin file konfigurasi contoh `env` menjadi `.env`.

PowerShell:

```powershell
Copy-Item env .env
```

Linux / macOS:

```bash
cp env .env
```

Buka file `.env`, kemudian sesuaikan pengaturan aplikasi dan database.

Contoh konfigurasi:

```ini
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost:8080/'

database.default.hostname = localhost
database.default.database = sistem_persuratan
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Sesuaikan hostname, nama database, username, dan password dengan konfigurasi MySQL pada komputer masing-masing.

**Penting:** File `.env` berisi konfigurasi lokal dan informasi rahasia. Jangan mengunggah file tersebut ke GitHub. Repository menyediakan file `env` sebagai contoh konfigurasi.

### 4. Membuat Database

Buat database baru melalui phpMyAdmin atau MySQL.

Contoh nama database:

```sql
CREATE DATABASE sistem_persuratan;
```

Pastikan nama database pada file `.env` sesuai dengan database yang dibuat.

### 5. Menjalankan Migrasi

Jalankan:

```bash
php spark migrate
```

Perintah tersebut akan membuat tabel-tabel yang dibutuhkan aplikasi, termasuk tabel pengguna, jenis surat, pengajuan, template surat, arsip surat, dan penomoran.

Migrasi juga membuat dua jenis surat awal:

- Kode 03: Surat Pengantar.
- Kode 06: Surat Tugas.

### 6. Membuat Akun Administrator

Aplikasi tidak menyediakan akun administrator bawaan.

Langkah pembuatan akun administrator:

1. Jalankan aplikasi.
2. Buka halaman registrasi.
3. Daftarkan akun menggunakan alamat email yang akan dijadikan akun administrator.
4. Selesaikan verifikasi email apabila fitur SMTP sudah dikonfigurasi.
5. Buka database melalui phpMyAdmin atau MySQL.
6. Jalankan query berikut dengan mengganti alamat email sesuai akun yang didaftarkan.

```sql
UPDATE users
SET role = 'ADMIN'
WHERE email = 'admin@example.com';
```

Pastikan akun memiliki status aktif.

### 7. Menjalankan Seeder Template Surat

Setelah akun administrator dibuat dan memiliki role `ADMIN`, jalankan:

```bash
php spark db:seed TemplateSuratSeeder
```

### 8. Konfigurasi Email

Untuk menggunakan fitur verifikasi email dan reset password, konfigurasi SMTP pada file `.env` harus disesuaikan dengan penyedia layanan email.

Pastikan pengaturan berikut sudah benar:

- Protocol SMTP.
- SMTP Host.
- SMTP Username.
- SMTP Password atau App Password.
- SMTP Port dan enkripsi.
- Alamat email pengirim.

Jangan menyimpan kredensial email secara langsung di kode aplikasi.

### 9. Konfigurasi LibreOffice

Aplikasi menggunakan LibreOffice untuk mengubah dokumen DOCX menjadi PDF.

Pada Windows, lokasi standar executable:

```text
C:/Program Files/LibreOffice/program/soffice.exe
```

Pada Linux, lokasi yang umum digunakan:

```text
/usr/bin/soffice
```

Aplikasi dapat mendeteksi lokasi standar secara otomatis. Apabila lokasi LibreOffice berbeda, tambahkan konfigurasi berikut di `.env`:

```ini
LIBREOFFICE_PATH = "C:/Program Files/LibreOffice/program/soffice.exe"
```

Sesuaikan path dengan lokasi LibreOffice pada komputer yang digunakan.

Pastikan PHP mengizinkan fungsi `proc_open()` karena fungsi tersebut digunakan untuk menjalankan LibreOffice.

Selain itu, direktori `writable/` harus memiliki izin tulis agar aplikasi dapat menyimpan dokumen hasil pengajuan.

### 10. Menjalankan Aplikasi

Jalankan server pengembangan CodeIgniter:

```bash
php spark serve
```

Buka aplikasi melalui browser:

```text
http://localhost:8080
```

## Pengujian

Untuk menjalankan pengujian PHPUnit yang tersedia, gunakan:

```bash
composer test
```

## Struktur Direktori

```text
sistem-persuratan/
│
├── app/
│   ├── Commands/
│   ├── Config/
│   ├── Controllers/
│   ├── Database/
│   │   ├── Migrations/
│   │   └── Seeds/
│   ├── Filters/
│   ├── Models/
│   ├── Services/
│   └── Views/
│
├── public/
│   └── assets/
│       ├── css/
│       ├── images/
│       └── js/
│
├── tests/
│
├── writable/
│   └── templates/
│       └── test/
│
├── .gitignore
├── composer.json
├── composer.lock
├── env
├── phpunit.dist.xml
└── spark
```

## Catatan Deployment

Untuk menjalankan aplikasi pada hosting atau server produksi:

1. Atur `CI_ENVIRONMENT` menjadi `production`.
2. Gunakan database dan kredensial yang sesuai dengan server.
3. Atur `app.baseURL` sesuai domain aplikasi.
4. Pastikan document root web server diarahkan ke direktori `public/`, bukan root proyek.
5. Pastikan direktori `writable/` memiliki izin tulis.
6. Pastikan server menyediakan LibreOffice dan mengizinkan `proc_open()` untuk fitur konversi PDF.

**Perhatian:** Hosting yang membatasi `proc_open()` atau tidak menyediakan executable LibreOffice tidak dapat menjalankan mekanisme konversi PDF yang digunakan oleh implementasi ini tanpa penyesuaian.

## Keamanan

- Jangan mengunggah file `.env` ke repository publik.
- Jangan menyimpan password, token, atau kredensial SMTP di dalam source code.
- Jangan mengunggah backup database yang berisi data pengguna.
- Gunakan konfigurasi environment yang berbeda untuk development dan production.

## Framework

Aplikasi ini dibangun menggunakan [CodeIgniter 4](https://codeigniter.com/).

Dokumentasi resmi CodeIgniter 4 dapat diakses melalui:

https://codeigniter.com/user_guide/
