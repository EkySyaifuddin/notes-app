# 📝 Simple Notes App

Aplikasi web CRUD catatan sederhana dengan fitur upload attachment ke **MiniStack S3** (AWS S3 emulator lokal). Dibangun dengan **PHP vanilla** (tanpa framework) dan **MySQL** untuk pembelajaran dasar web development.

> Dokumen ringkas untuk user baru tersedia di `LAPORAN.md`.

---

## 📋 Daftar Isi

1. [Ringkasan Project](#ringkasan-project)
2. [Arsitektur & Teknologi](#arsitektur--teknologi)
3. [Prasyarat](#prasyarat)
4. [Panduan Setup Step-by-Step](#panduan-setup-step-by-step)
5. [Struktur Folder & File](#struktur-folder--file)
6. [Penjelasan Setiap File](#penjelasan-setiap-file)
7. [Cara Menggunakan Aplikasi](#cara-menggunakan-aplikasi)
8. [Troubleshooting](#troubleshooting)
9. [Fitur Keamanan & Improvement](#fitur-keamanan--improvement)
10. [Kontribusi & Lisensi](#kontribusi--lisensi)

---

## 🎯 Ringkasan Project

**Simple Notes App** adalah aplikasi web sederhana untuk:
- ✅ **Membuat** catatan baru dengan judul, konten, dan file attachment
- ✅ **Melihat** daftar semua catatan dalam satu halaman
- ✅ **Mengubah** judul dan konten catatan yang sudah ada
- ✅ **Menghapus** catatan yang tidak perlu
- ✅ **Upload file** ke cloud storage lokal (MiniStack S3) dengan nama file timestamp

**Target pengguna**: Developer pemula yang ingin belajar:
- Koneksi database MySQL
- CRUD operations
- Upload file ke S3
- Pemrograman PHP procedural

---

## 🏗️ Arsitektur & Teknologi

```
┌─────────────────────────────────────────────────────────────┐
│                    Web Browser                              │
└────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────┐
│              PHP Application (localhost:8000)               │
├─────────────────────────────────────────────────────────────┤
│  index.php (List) → create.php (Add) → edit.php (Update)   │
│  delete.php (Remove)                                       │
└─────────────────────────────────────────────────────────────┘
                    ↓                      ↓
          ┌──────────────────┐   ┌──────────────────┐
          │   MySQL/MariaDB  │   │   MiniStack S3   │
          │  (localhost)     │   │ (localhost:4566) │
          │  notes_db.notes  │   │  notes-bucket/   │
          └──────────────────┘   └──────────────────┘
```

### Tech Stack & Fungsi Detail

| Layer | Teknologi | Versi | Fungsi |
|-------|-----------|-------|--------|
| **Frontend** | HTML5 | - | Tampilan & form |
| **Backend** | PHP | 8.x | Business logic & database queries |
| **Database** | MySQL/MariaDB | 5.7+ | Menyimpan metadata catatan |
| **Storage** | MiniStack (S3 emulator) | latest | Menyimpan file attachment |
| **Package Manager** | Composer | 2.x | Manage AWS SDK PHP |
| **Dependency** | aws/aws-sdk-php | ^3.380 | Upload ke S3 |

---

### 📊 Penjelasan Detail Setiap Komponen Arsitektur

#### 1️⃣ **Web Browser (Frontend Client)**

**Fungsi:**
- Interface untuk user berinteraksi dengan aplikasi
- Menampilkan halaman HTML yang dihasilkan server
- Mengirim request (POST/GET) ke backend

**Cara Kerja:**
```
User action:
1. Buka http://localhost:8000
   ↓
2. Browser mengirim GET request ke server
   ↓
3. Server memproses & mengirim response (HTML)
   ↓
4. Browser render HTML & tampilkan halaman
   ↓
5. User isi form & klik "Save"
   ↓
6. Browser mengirim POST request dengan data
   ↓
7. Server proses & redirect
   ↓
8. Browser load halaman baru
```

**Request-Response Cycle:**
```
CLIENT (Browser)          SERVER (PHP)
      ↓                        ↑
   GET /create.php  ────→  Load create.php
                           Generate HTML
      ↑                        ↓
   HTML Response  ←──────  Return HTML
      ↓                        ↑
   User isi form
   POST /create.php  ───→  Proses form
   (title, content, file)  Validate input
                           Upload file
      ↑                        ↓
   Redirect  ←─────────  INSERT query
   /index.php            Redirect
```

**Teknologi:**
- **HTML5**: Markup untuk form & tabel
- **HTTP**: Protocol untuk komunikasi browser ↔ server

---

#### 2️⃣ **PHP Backend (Aplikasi Business Logic)**

**Fungsi:**
- Menjalankan business logic aplikasi
- Mengelola request dari browser
- Memanipulasi data dari database
- Mengkoordinasikan interaksi dengan S3

**Komponen PHP:**
```
┌─────────────────────────────────────┐
│      PHP Application Logic          │
├─────────────────────────────────────┤
│ index.php                           │
│ ├─ Query database                   │
│ └─ Generate HTML table              │
├─────────────────────────────────────┤
│ create.php                          │
│ ├─ Validate input                   │
│ ├─ Upload file ke S3                │
│ └─ INSERT data ke database          │
├─────────────────────────────────────┤
│ edit.php                            │
│ ├─ Load data from database          │
│ ├─ Update database                  │
│ └─ Redirect                         │
├─────────────────────────────────────┤
│ delete.php                          │
│ ├─ Delete record dari database      │
│ └─ Redirect                         │
├─────────────────────────────────────┤
│ db.php                              │
│ └─ Koneksi MySQL                    │
└─────────────────────────────────────┘
```

**Alur Data di PHP:**
```
Request masuk
    ↓
Parse $_GET / $_POST / $_FILES
    ↓
Validasi input
    ↓
Koneksi database (db.php)
    ↓
Eksekusi query (SELECT/INSERT/UPDATE/DELETE)
    ↓
Jika ada file: Upload ke S3 via AWS SDK
    ↓
Generate response HTML atau redirect
    ↓
Response dikirim ke browser
```

**Teknologi:**
- **PHP 8.x**: Language untuk backend
  - `$_GET`, `$_POST`, `$_FILES` - super globals untuk input
  - `mysqli` - database driver
  - `require` - include file
  - Control flow (if/else, while, foreach)

**Contoh: Alur create.php**
```
POST /create.php
├─ $_POST['title'] = "Beli susu"
├─ $_POST['content'] = "Jangan lupa..."
└─ $_FILES['attachment'] = file.pdf
    ↓
1. Ambil data dari superglobals
2. Validasi: title & content tidak kosong
3. Jika ada file:
   a. Generate nama: 1620000000_file.pdf
   b. Koneksi S3 (AWS SDK)
   c. putObject() → upload ke bucket
   d. $attachment = "1620000000_file.pdf"
4. Koneksi database
5. prepare() → Prepared statement aman
6. execute() → INSERT
7. header('Location: index.php')
```

---

#### 3️⃣ **MySQL/MariaDB (Relational Database)**

**Fungsi:**
- Menyimpan metadata catatan (title, content, nama file)
- Mendukung query untuk CRUD operations
- Menjamin integritas data dengan PRIMARY KEY & constraints
- Timestamp untuk tracking kapan catatan dibuat/diubah

**Struktur Tabel `notes`:**
```sql
┌──────────────────────────────────────────┐
│           TABLE: notes                   │
├──────────────────────────────────────────┤
│ Column       │ Type         │ Constraint │
├──────────────┼──────────────┼────────────┤
│ id           │ INT          │ PRIMARY KEY│
│              │              │ AUTO_INCR  │
├──────────────┼──────────────┼────────────┤
│ title        │ VARCHAR(255) │ NOT NULL   │
├──────────────┼──────────────┼────────────┤
│ content      │ LONGTEXT     │ NOT NULL   │
├──────────────┼──────────────┼────────────┤
│ attachment   │ VARCHAR(255) │ DEFAULT '' │
├──────────────┼──────────────┼────────────┤
│ created_at   │ TIMESTAMP    │ AUTO SET   │
├──────────────┼──────────────┼────────────┤
│ updated_at   │ TIMESTAMP    │ AUTO SET   │
└──────────────────────────────────────────┘
```

**Query Operations:**

| Operasi | Query | Fungsi |
|---------|-------|--------|
| **CREATE** | `INSERT INTO notes(title, content, attachment)` | Tambah catatan baru |
| **READ** | `SELECT * FROM notes ORDER BY id DESC` | Tampilkan semua catatan |
| **UPDATE** | `UPDATE notes SET title=?, content=? WHERE id=?` | Ubah catatan |
| **DELETE** | `DELETE FROM notes WHERE id=?` | Hapus catatan |

**Contoh data dalam database:**
```sql
mysql> SELECT * FROM notes;
+----+----------+-----------+--------------------+
| id | title    | content   | attachment         |
+----+----------+-----------+--------------------+
| 3  | Meeting  | Diskusi.. | 1620000000_doc.pdf |
| 2  | Todo     | Beli..    | (kosong)           |
| 1  | Reminder | Call mom..| (kosong)           |
+----+----------+-----------+--------------------+
```

**Teknologi:**
- **MySQL 5.7+** / **MariaDB**: RDBMS (Relational Database Management System)
  - SQL queries untuk manipulasi data
  - ACID compliance untuk data consistency
  - Support AUTO_INCREMENT untuk unique IDs

**Koneksi dari PHP ke MySQL:**
```php
$conn = new mysqli("localhost", "root", "", "notes_db");
    ↓
Ini membuat connection pool
    ↓
Setiap query melalui connection ini:
$conn->query("SELECT ...")
$conn->prepare("INSERT ...")
```

---

#### 4️⃣ **MiniStack S3 (Object Storage)**

**Fungsi:**
- Menyimpan file attachment (PDF, images, docs, dst)
- Emulator AWS S3 untuk development lokal
- Menghindari penyimpanan file besar di database
- Scalable storage solution

**Cara Kerja S3:**

```
Application Flow dengan S3:
┌─────────────────────────────────────┐
│ 1. User upload file di form         │
│    $_FILES['attachment'] = file.pdf │
└─────────────────────────────────────┘
              ↓
┌─────────────────────────────────────┐
│ 2. PHP generate unique filename     │
│    $fileName = time() . '_' . name  │
│    = "1620000000_file.pdf"          │
└─────────────────────────────────────┘
              ↓
┌─────────────────────────────────────┐
│ 3. AWS SDK putObject()              │
│    - Bucket: notes-bucket           │
│    - Key: 1620000000_file.pdf       │
│    - SourceFile: tmp_path           │
└─────────────────────────────────────┘
              ↓
┌─────────────────────────────────────┐
│ 4. MiniStack S3 menerima & simpan   │
│    Di: /var/lib/ministack/s3/...    │
└─────────────────────────────────────┘
              ↓
┌─────────────────────────────────────┐
│ 5. PHP simpan nama file ke database │
│    attachment = "1620000000_file"   │
└─────────────────────────────────────┘
```

**Struktur S3 di MiniStack:**
```
S3 Storage (localhost:4566)
├── Bucket: notes-bucket
│   ├── 1620000000_proposal.pdf
│   ├── 1620000001_meeting.docx
│   ├── 1620000002_screenshot.png
│   └── ...
└── Bucket: (lain-lain jika ada)
```

**Keuntungan menggunakan S3 vs database:**

| Aspek | Database | S3 Storage |
|-------|----------|-----------|
| Data besar | ❌ Lambat | ✅ Optimal |
| Multiple files | ❌ Complex | ✅ Mudah |
| Scalability | ❌ Limited | ✅ Unlimited |
| Cost | ❌ Expensive | ✅ Cheap |
| Performance | ❌ Slow | ✅ Fast |

**Teknologi:**
- **MiniStack**: AWS S3 emulator untuk development
- **AWS SDK for PHP**: Library untuk komunikasi S3
  - `S3Client` - client untuk API S3
  - `putObject()` - upload file
  - `getObject()` - download file
  - `deleteObject()` - delete file

**Konfigurasi S3 di create.php:**
```php
$s3 = new S3Client([
    'version' => 'latest',           // API version
    'region'  => 'us-east-1',        // AWS region
    'endpoint' => 'http://localhost:4566',  // MiniStack endpoint
    'use_path_style_endpoint' => true,      // S3 path style
    'credentials' => [
        'key'    => 'test',          // Access key
        'secret' => 'test',          // Secret key
    ],
]);
```

---

### 🔄 Alur Interaksi Antar Komponen

#### Scenario: User Membuat Catatan Baru dengan File

```
BROWSER                  PHP SERVER           MYSQL            S3 (MiniStack)
   │                         │                  │                    │
   │─ GET /create.php ──────>│                  │                    │
   │                         │ Load create.php  │                    │
   │<── HTML form ───────────│                  │                    │
   │                         │                  │                    │
   │ User isi form & select  │                  │                    │
   │ Click "Save Note"       │                  │                    │
   │                         │                  │                    │
   │─ POST /create.php ────>│                  │                    │
   │  (title, content, file)│                  │                    │
   │                         │                  │                    │
   │                         │ 1. Parse $_POST  │                    │
   │                         │ 2. Validate data │                    │
   │                         │                  │                    │
   │                         │ 3. Upload ke S3 ─────────────────────>│
   │                         │                  │       putObject()   │
   │                         │                  │    (Save file)      │
   │                         │                  │                    │
   │                         │<─────────────────────── Success ────────│
   │                         │   $attachment = "timestamp_file.pdf"    │
   │                         │                  │                    │
   │                         │ 4. INSERT query ──────────────────────>│
   │                         │   (title, content, attachment)         │
   │                         │                  │                    │
   │                         │<──────── OK (id=5) ─────────────────────│
   │                         │                  │                    │
   │<── Redirect /index.php ─│                  │                    │
   │                         │                  │                    │
   │─ GET /index.php ──────>│                  │                    │
   │                         │ SELECT * query ─────────────────────>│
   │                         │                  │ Return 5 rows      │
   │                         │<──────────────────────────────────────│
   │                         │ Generate table   │                    │
   │<── HTML table ──────────│                  │                    │
   │  (include catatan baru) │                  │                    │
```

**Flow Explanation:**
1. Browser request create form
2. Server render HTML form
3. User submit form dengan data + file
4. Server upload file ke S3 & dapatkan nama file
5. Server INSERT ke database
6. Server redirect ke halaman list
7. Browser show list dengan catatan baru

---

### 🎯 Peran Setiap Teknologi dalam Ekosistem

**HTML5 (Frontend)**
- ✅ Membuat interface user-friendly
- ✅ Form untuk input data
- ✅ Tabel untuk tampil data
- ✅ Link navigasi antar halaman

**PHP (Backend)**
- ✅ Processing request dari browser
- ✅ Validasi input
- ✅ Koordinasi dengan database & S3
- ✅ Generate response HTML dinamis

**MySQL (Database)**
- ✅ Persistent storage untuk metadata
- ✅ Query untuk CRUD operations
- ✅ Data consistency & integrity

**MiniStack S3 (Object Storage)**
- ✅ Storage untuk file attachment
- ✅ Emulasi AWS S3 untuk development
- ✅ Scalable & reliable file management

**Composer (Package Manager)**
- ✅ Management dependency PHP
- ✅ Auto-loading classes
- ✅ Version control untuk library

**AWS SDK PHP (S3 Client)**
- ✅ Interface untuk komunikasi S3
- ✅ Handle upload/download/delete files
- ✅ Error handling & retry logic

---

## 📦 Prasyarat

Sebelum memulai, pastikan sudah terpasang:

### 1. PHP (minimal 7.4, direkomendasikan 8.x)

**Windows:**
```bash
# Download dari https://windows.php.net/download/
# Atau gunakan Chocolatey
choco install php
```

**Verifikasi:**
```bash
php --version
```

### 2. Composer (PHP Package Manager)

**Windows:**
```bash
# Download installer dari https://getcomposer.org/download/
# Atau gunakan Chocolatey
choco install composer
```

**Verifikasi:**
```bash
composer --version
```

### 3. MySQL/MariaDB

**Windows:**
```bash
# Menggunakan Chocolatey
choco install mariadb

# Atau download dari https://dev.mysql.com/downloads/mysql/
```

**Verifikasi (setelah MySQL running):**
```bash
mysql --version
```

**Jalankan MySQL service:**
```bash
# Windows PowerShell (as Administrator)
Start-Service MySQL80  # atau sesuai versi MySQL
# Atau bisa lewat Services app
```

### 4. Docker (untuk MiniStack)

**Windows:**
```bash
# Download Docker Desktop dari https://www.docker.com/products/docker-desktop
# Atau gunakan Chocolatey
choco install docker-desktop
```

**Verifikasi:**
```bash
docker --version
```

> Docker Compose tidak diperlukan untuk menjalankan MiniStack dari Docker Hub. Jika ingin menggunakan docker-compose, Anda dapat menjalankan image `ministackorg/ministack` tanpa folder `ministack` lokal.

---

## 🚀 Panduan Setup Step-by-Step

### Step 0️⃣: Clone Repository

Jika Anda belum punya project di komputer, clone dulu dari GitHub:

```bash
git clone https://github.com/USERNAME/notes-app.git
cd notes-app
```

Ganti `USERNAME` dengan username GitHub Anda atau alamat repository yang benar.

### Step 1️⃣: Setup Database MySQL

**1.1. Buka MySQL Command Line atau gunakan tools seperti MySQL Workbench/DBeaver**

Jika menggunakan command line:
```bash
mysql -u root -p
# Masukkan password (default kosong pada instalasi lokal)
```

**1.2. Buat database dan tabel**

Copy & paste ke MySQL console:

```sql
-- Membuat database baru
CREATE DATABASE IF NOT EXISTS notes_db;

-- Pilih database yang baru dibuat
USE notes_db;

-- Membuat tabel notes dengan struktur yang sesuai
CREATE TABLE IF NOT EXISTS notes (
  id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Unique identifier',
  title VARCHAR(255) NOT NULL COMMENT 'Judul catatan',
  content LONGTEXT NOT NULL COMMENT 'Isi/konten catatan',
  attachment VARCHAR(255) DEFAULT '' COMMENT 'Nama file yang tersimpan di S3',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu catatan dibuat',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Waktu catatan diubah terakhir'
);

-- Lihat struktur tabel
DESCRIBE notes;

-- Lihat data (sekarang masih kosong)
SELECT * FROM notes;
```

**Output yang diharapkan:**
```
mysql> USE notes_db;
Database changed

mysql> DESCRIBE notes;
+------------+--------------+------+-----+-------------------+-------------------+
| Field      | Type         | Null | Key | Default           | Extra             |
+------------+--------------+------+-----+-------------------+-------------------+
| id         | int          | NO   | PRI | NULL              | auto_increment    |
| title      | varchar(255) | NO   |     | NULL              |                   |
| content    | longtext     | NO   |     | NULL              |                   |
| attachment | varchar(255) | YES  |     |                   |                   |
| created_at | timestamp    | NO   |     | CURRENT_TIMESTAMP | DEFAULT_GENERATED |
| updated_at | timestamp    | NO   |     | CURRENT_TIMESTAMP | DEFAULT_GENERATED |
+------------+--------------+------+-----+-------------------+-------------------+
```

### Step 2️⃣: Jalankan MiniStack (S3 Emulator)

**2.1. Jalankan MiniStack dari Docker Hub**

```bash
docker pull ministackorg/ministack

docker run -d --name ministack -p 4566:4566 ministackorg/ministack
```

Jika ingin menggunakan image full yang mendukung lebih banyak layanan (Athena dan native driver MySQL/Postgres):

```bash
docker run -d --name ministack -p 4566:4566 ministackorg/ministack:full
```

**2.2. Verifikasi MiniStack berjalan**

```bash
curl http://localhost:4566/_ministack/health

# Atau gunakan browser:
# http://localhost:4566/_ministack/health
```

**Respons yang diharapkan (JSON):**
```json
{
  "status": "running",
  "services": {
    "s3": "available",
    "dynamodb": "available",
    ...
  }
}
```

**Catatan:** Jika sudah ada container `ministack` sebelumnya:
```bash
docker start ministack
```

Jika container ingin dihentikan:
```bash
docker stop ministack
```

### Step 3️⃣: Setup Project `notes-app`

**3.1. Navigasi ke folder `notes-app`**

```bash
cd ../notes-app
# atau
cd D:\path\ke\notes-app
```

**3.2. Install PHP dependencies dengan Composer**

```bash
composer install
```

**Output yang diharapkan:**
```
Installing dependencies from lock file
Verifying lock file contents can be installed on current platform.
Installing aws/aws-sdk-php (3.380.0)
...
✓ All dependencies installed successfully
```

**Jika terjadi error `composer.lock`:**
```bash
# Hapus lock file dan update
rm composer.lock
composer update
```

**3.3. Verifikasi struktur folder**

Pastikan struktur folder sudah benar:
```
notes-app/
├── vendor/               (folder library yang diinstall)
│   ├── autoload.php
│   └── aws/
├── composer.json
├── composer.lock
├── create.php           (form buat catatan)
├── index.php            (halaman utama - list catatan)
├── edit.php             (form edit catatan)
├── delete.php           (action hapus)
├── db.php               (koneksi database)
└── README.md            (file ini)
```

### Step 4️⃣: Jalankan PHP Development Server

**4.1. Pastikan sudah di folder `notes-app`**

```bash
pwd
# Output: D:\tugas-cloud\notes-app (Windows)
# atau: /home/user/tugas-cloud/notes-app (Linux/Mac)
```

**4.2. Jalankan PHP built-in web server**

```bash
php -S localhost:8000
```

**Output yang diharapkan:**
```
[Sat May 10 14:30:00 2026] PHP 8.2.0 Development Server (http://localhost:8000) started
```

**Port alternative (jika 8000 sudah dipakai):**
```bash
php -S localhost:8080
php -S localhost:9000
# dst
```

**Catatan:** Jangan tutup terminal ini! Server perlu terus berjalan.

### Step 5️⃣: Akses Aplikasi di Browser

**5.1. Buka browser dan akses:**

```
http://localhost:8000
```

**Output yang diharapkan:**
- Halaman "Simple Notes App" dengan tabel kosong
- Tombol "Create Note"
- Pesan "No notes yet" atau tabel dengan header (ID, Title, Content, Attachment, Action)

**Jika error:**
- Lihat section [Troubleshooting](#troubleshooting)

---

## 📁 Struktur Folder & File

```
notes-app/
├── index.php            ← Halaman utama (list semua catatan)
├── create.php           ← Form buat & proses simpan catatan baru
├── edit.php             ← Form edit & proses update catatan
├── delete.php           ← Action untuk hapus catatan
├── db.php               ← Koneksi database MySQL
├── README.md            ← File dokumentasi (ini)
├── composer.json        ← Daftar dependency PHP
├── composer.lock        ← Lock file dependency
└── vendor/              ← Folder library yang diinstall oleh Composer
    ├── autoload.php     ← Auto-loader untuk class
    ├── aws/             ← AWS SDK untuk S3
    │   └── aws-sdk-php/
    ├── guzzlehttp/      ← HTTP client library
    ├── symfony/         ← Utility library
    └── ... (library lainnya)
```

---

## 📄 Penjelasan Setiap File

### 1. `index.php` - Halaman Utama (List Catatan)

**Fungsi:**
- Menampilkan daftar semua catatan dalam bentuk tabel
- Menyediakan tombol "Create Note" untuk tambah catatan
- Menyediakan link "Edit" dan "Delete" untuk setiap catatan

**Alur:**
```
1. Load database connection (db.php)
2. Query: SELECT * FROM notes ORDER BY id DESC
3. Loop setiap baris & tampilkan di tabel HTML
4. Sediakan link edit & delete
```

**Contoh output:**
```
┌────┬──────────┬──────────────┬────────────┬─────────────┐
│ ID │  Title   │   Content    │ Attachment │   Action    │
├────┼──────────┼──────────────┼────────────┼─────────────┤
│ 3  │ Todo     │ Beli milk... │ bill.pdf   │ Edit|Delete │
│ 2  │ Meeting  │ 10 AM JAM... │            │ Edit|Delete │
│ 1  │ Reminder │ Call mom ... │            │ Edit|Delete │
└────┴──────────┴──────────────┴────────────┴─────────────┘
```

### 2. `create.php` - Form Buat Catatan

**Fungsi:**
- Tampilkan form untuk input: Title, Content, File Attachment
- Proses form POST untuk:
  - Validasi input
  - Upload file ke MiniStack S3
  - Simpan data ke MySQL
  - Redirect ke index.php

**Alur ketika user submit form:**
```
1. Ambil data POST: title, content, file
2. Validasi title & content tidak kosong
3. Jika ada file:
   - Generate nama file: timestamp_original_name
   - Upload ke S3 bucket "notes-bucket"
   - Simpan nama file ke variabel $attachment
4. INSERT INTO notes(title, content, attachment)
5. Redirect ke index.php
```

**Konfigurasi S3:**
```php
$s3 = new S3Client([
    'version' => 'latest',
    'region'  => 'us-east-1',
    'endpoint' => 'http://localhost:4566',  // MiniStack endpoint
    'use_path_style_endpoint' => true,
    'credentials' => [
        'key'    => 'test',                  // Access key
        'secret' => 'test',                  // Secret key
    ],
]);
```

### 3. `edit.php` - Form Edit Catatan

**Fungsi:**
- Load data catatan berdasarkan `id` dari URL (?id=X)
- Tampilkan form dengan data yang sudah ada
- Proses form POST untuk update title & content

**Alur:**
```
1. Ambil id dari $_GET['id']
2. Query: SELECT * FROM notes WHERE id=?
3. Tampilkan form dengan data lama
4. User edit title/content & submit
5. Query: UPDATE notes SET title=?, content=? WHERE id=?
6. Redirect ke index.php
```

**⚠️ Catatan:** File upload tidak bisa diubah di halaman edit (fitur future).

### 4. `delete.php` - Action Hapus Catatan

**Fungsi:**
- Hapus catatan berdasarkan `id` dari URL (?id=X)
- Redirect kembali ke index.php

**Alur:**
```
1. Ambil id dari $_GET['id']
2. Query: DELETE FROM notes WHERE id=?
3. Redirect ke index.php
```

**Catatan:** Tidak ada konfirmasi di sini (tapi form biasanya ada confirm dialog).

### 5. `db.php` - Koneksi Database

**Fungsi:**
- Setup koneksi ke MySQL database
- Digunakan oleh semua file PHP lainnya

**Konfigurasi:**
```php
$conn = new mysqli(
    "localhost",    // Host MySQL
    "root",         // Username
    "",             // Password (kosong)
    "notes_db"      // Database name
);
```

**⚠️ Jika password berbeda, ubah di sini.**

---

## 💡 Cara Menggunakan Aplikasi

### Scenario 1: Membuat Catatan Baru

**Step-by-step:**

1. Buka `http://localhost:8000`
2. Klik tombol **"Create Note"**
3. Isi form:
   - **Title:** "Meeting dengan Client"
   - **Content:** "Diskusi tentang fitur baru aplikasi"
   - **Attachment:** (opsional) Pilih file dokumen
4. Klik **"Save Note"**
5. Halaman kembali ke daftar, catatan baru muncul di atas

**Contoh dengan file:**
- Attachment: `proposal.pdf` → disimpan ke S3 sebagai `1620000000_proposal.pdf`

### Scenario 2: Mengubah Catatan

**Step-by-step:**

1. Di halaman daftar catatan, cari catatan yang mau diubah
2. Klik **"Edit"** di kolom Action
3. Form terbuka dengan data lama terisi
4. Ubah **Title** atau **Content**
5. Klik **"Update"**
6. Halaman kembali ke daftar

**Catatan:** Attachment tidak bisa diubah di halaman edit.

### Scenario 3: Menghapus Catatan

**Step-by-step:**

1. Di halaman daftar catatan, cari catatan yang mau dihapus
2. Klik **"Delete"** di kolom Action
3. Konfirmasi dialog tampil: "Delete note?"
4. Klik **"OK"** untuk confirm
5. Catatan dihapus dari database
6. Halaman refresh otomatis

---

## 🔧 Troubleshooting

### ❌ Error: "Koneksi database gagal"

**Penyebab:**
- MySQL tidak berjalan
- Konfigurasi di `db.php` salah
- Password MySQL tidak sesuai

**Solusi:**

1. **Verifikasi MySQL berjalan:**
```bash
# Windows - cek service
Get-Service MySQL80  # atau sesuai versi

# Atau start manual
net start MySQL80
```

2. **Test koneksi manual:**
```bash
mysql -u root -p
# Masukkan password atau tekan Enter jika kosong
```

3. **Update `db.php` jika password berbeda:**
```php
$conn = new mysqli(
    "localhost",
    "root",
    "YOUR_PASSWORD_HERE",  // Ubah di sini
    "notes_db"
);
```

---

### ❌ Error: "Upload gagal"

**Penyebab:**
- MiniStack tidak berjalan
- Endpoint S3 tidak bisa diakses
- Bucket permission error

**Solusi:**

1. **Verifikasi MiniStack berjalan:**
```bash
curl http://localhost:4566/_ministack/health
```

2. **Jika tidak ada output atau error, buat dan jalankan container MiniStack:**
```bash
docker run -d --name ministack -p 4566:4566 ministackorg/ministack
```

# Jika container sudah pernah dibuat, jalankan:
# docker start ministack

3. **Lihat log MiniStack:**
```bash
docker logs ministack
```

---

### ❌ Error: "Port 8000 already in use"

**Penyebab:**
- Port 8000 sudah dipakai aplikasi lain

**Solusi:**

Gunakan port berbeda:
```bash
php -S localhost:8080
# atau
php -S localhost:9000
```

Kemudian akses `http://localhost:8080` (sesuaikan port)

---

### ❌ Error: "Class 'Aws\S3\S3Client' not found"

**Penyebab:**
- Dependency belum diinstall dengan Composer
- `vendor/autoload.php` tidak di-include

**Solusi:**

```bash
# Pastikan di folder notes-app
cd notes-app

# Install ulang dependency
composer install

# Jika masih error, cek include di create.php:
# require 'vendor/autoload.php';  ← pastikan ada
```

---

### ❌ Error: "database 'notes_db' doesn't exist"

**Penyebab:**
- Database belum dibuat

**Solusi:**

```sql
-- Di MySQL console
CREATE DATABASE notes_db;
USE notes_db;

CREATE TABLE notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  content LONGTEXT NOT NULL,
  attachment VARCHAR(255) DEFAULT ''
);
```

---

### ❌ Halaman form tidak tampil / blank page

**Penyebab:**
- PHP error output disabled
- Syntax error di file PHP

**Solusi:**

1. **Enable error display** (di awal setiap file):
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

2. **Lihat error di terminal** di mana PHP server berjalan
3. **Test file dengan CLI:**
```bash
php -l create.php  # syntax check
php -r "require 'create.php';"  # run file
```

---

### ❌ File attachment tidak tersimpan di S3

**Penyebab:**
- MiniStack S3 tidak berjalan
- Bucket permission denied
- File terlalu besar

**Solusi:**

1. **Verifikasi S3 berjalan:**
```bash
curl http://localhost:4566/_ministack/health
# Pastikan "s3": "available" di response
```

2. **Check bucket di S3:**
```bash
# Install AWS CLI
aws configure  # setup credentials

# List buckets
aws s3 ls --endpoint-url http://localhost:4566

# List files di bucket
aws s3 ls s3://notes-bucket --endpoint-url http://localhost:4566
```

3. **Cek ukuran file** - pastikan < 10MB untuk development

---

## 🔒 Fitur Keamanan & Improvement

### ⚠️ Masalah Keamanan Current

File ini adalah **pembelajaran saja**. Jangan gunakan di production tanpa improvement berikut:

1. **SQL Injection** (High Risk)
   - `edit.php` & `delete.php` menggunakan query langsung
   - Gunakan **Prepared Statement** untuk semua query

   **Contoh perbaikan:**
   ```php
   // ❌ Sebelum (tidak aman)
   $sql = "DELETE FROM notes WHERE id=$id";
   $conn->query($sql);

   // ✅ Sesudah (aman)
   $stmt = $conn->prepare("DELETE FROM notes WHERE id=?");
   $stmt->bind_param("i", $id);
   $stmt->execute();
   ```

2. **XSS (Cross-Site Scripting)** (Medium Risk)
   - Data ditampilkan tanpa escape HTML
   - Gunakan `htmlspecialchars()` pada output

   **Contoh perbaikan:**
   ```php
   // ❌ Sebelum (tidak aman)
   <?= $row['title'] ?>

   // ✅ Sesudah (aman)
   <?= htmlspecialchars($row['title'], ENT_QUOTES) ?>
   ```

3. **Missing CSRF Protection** (Medium Risk)
   - Form tidak punya token CSRF
   - Tambahkan session token check

4. **File Upload Validation** (Medium Risk)
   - Tidak ada validasi mime type
   - Tidak ada batasan ukuran file
   - Gunakan `mime_content_type()` atau library `finfo`

5. **Hardcoded Credentials** (High Risk)
   - AWS credentials di kode `create.php`
   - Gunakan environment variables atau `.env` file

### 🚀 Recommendation untuk Production

```php
// Gunakan library atau framework:
// - Laravel (Full-stack framework)
// - Slim Framework (Micro-framework)
// - Symfony (Component-based)

// Atau minimal tambah:
// - Input validation library
// - CSRF protection
// - ORM/Query builder
// - Dependency injection
// - Logging system
```

---

## 📚 Resource & Learning

### Dokumentasi Official

- [PHP Official Documentation](https://www.php.net/docs.php)
- [MySQL Documentation](https://dev.mysql.com/doc/)
- [AWS SDK for PHP](https://docs.aws.amazon.com/sdk-for-php/)
- [MiniStack Documentation](https://github.com/ministackorg/ministack)

### Tutorial Rekomendasi

- [PHP: The Right Way](https://phptherightway.com/) - Best practices
- [OWASP Top 10](https://owasp.org/www-project-top-ten/) - Web security
- [SQL Injection Prevention](https://owasp.org/www-community/attacks/SQL_Injection)

---

## 🤝 Kontribusi & Lisensi

### Kontribusi

Jika ingin berkontribusi atau melaporkan bug:
1. Fork repository ini
2. Buat branch baru untuk fitur
3. Commit perubahan
4. Push ke repository
5. Buat Pull Request

### Lisensi

Project ini bebas digunakan untuk tujuan pembelajaran & personal project.

---

## ✅ Checklist Setup

Gunakan checklist ini untuk memastikan semua sudah setup:

- [ ] PHP terpasang (verifikasi: `php --version`)
- [ ] Composer terpasang (verifikasi: `composer --version`)
- [ ] MySQL running (verifikasi: `mysql -u root -p`)
- [ ] Database `notes_db` dibuat
- [ ] Tabel `notes` dibuat dengan struktur yang benar
- [ ] Docker Desktop terpasang (verifikasi: `docker --version`)
- [ ] MiniStack running (verifikasi: `curl http://localhost:4566/_ministack/health`)
- [ ] Composer dependencies installed (`vendor/` ada)
- [ ] PHP development server running (`php -S localhost:8000`)
- [ ] Aplikasi bisa diakses di `http://localhost:8000`
- [ ] Bisa membuat catatan baru
- [ ] File attachment bisa di-upload ke S3
- [ ] Bisa edit dan hapus catatan

---

## 📞 Quick Reference

### Perintah Penting

```bash
# Start MiniStack
docker pull ministackorg/ministack
docker run -d --name ministack -p 4566:4566 ministackorg/ministack

# Start PHP server
cd notes-app && php -S localhost:8000

# Stop services
docker stop ministack          # MiniStack
# Ctrl+C di terminal PHP     # PHP server

# Check database
mysql -u root -p
  USE notes_db;
  SELECT * FROM notes;

# Check S3 bucket
aws s3 ls s3://notes-bucket --endpoint-url http://localhost:4566
```

### File Penting Untuk Edit

| File | Ubah Jika |
|------|-----------|
| `db.php` | Password MySQL berbeda |
| `create.php` | Endpoint S3 / Kredensial berbeda |
| `index.php` | Tampilan / kolom tabel |
| `composer.json` | Versi AWS SDK berbeda |

---

**Happy coding! 🎉**

*Last updated: May 10, 2026*
