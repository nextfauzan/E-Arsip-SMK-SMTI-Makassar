================================================================================
E-ARSIP DOKUMEN - SMK SMTI MAKASSAR
Aplikasi Web E-Arsip Dokumen menggunakan PHP Native + MySQL
================================================================================

REQUIREMENT SISTEM:
-------------------
- PHP 8.0 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- XAMPP (Apache + MySQL) atau server sejenis
- Extension PHP yang diperlukan: mysqli, fileinfo

CARA INSTALASI:
---------------
1. Install XAMPP dari https://www.apachefriends.org/

2. Copy seluruh folder aplikasi ini ke folder htdocs XAMPP
   Contoh: C:\xampp\htdocs\smti-e-arsip\
   
3. Pastikan struktur folder seperti ini:
   C:\xampp\htdocs\smti-e-arsip\
   ├── index.php
   ├── uploads\
   ├── assets\
   │   ├── css\
   │   │   └── style.css
   │   └── js\
   │       └── script.js
   └── README.txt

4. Jalankan XAMPP Control Panel

5. Start Apache dan MySQL dari XAMPP Control Panel

6. Buka browser (Chrome, Firefox, Edge, dll)

7. Akses aplikasi melalui URL:
   http://localhost/smti-e-arsip/
   
   atau jika folder berbeda:
   http://localhost/nama-folder-anda/

8. Aplikasi akan OTOMATIS membuat:
   - Database: smti_e_arsip
   - Tabel: users, kategori, dokumen
   - Data default: 1 user admin dan 5 kategori
   
9. Login menggunakan:
   Username: admin
   Password: admin123

KONFIGURASI DATABASE:
---------------------
Jika menggunakan konfigurasi database yang berbeda, edit file index.php
pada bagian atas (baris 4-7):

define('DB_HOST', 'localhost');     // Hostname database
define('DB_USER', 'root');          // Username database
define('DB_PASS', '');              // Password database (kosong untuk default XAMPP)
define('DB_NAME', 'smti_e_arsip');  // Nama database

FITUR APLIKASI:
---------------
1. DASHBOARD
   - Ringkasan total dokumen, kategori, dan user
   - Tampilan dokumen terbaru yang diupload

2. ARSIP DOKUMEN
   - Lihat semua dokumen yang tersimpan
   - Pencarian dokumen berdasarkan nama, nomor surat, atau asal dokumen
   - Filter berdasarkan kategori dan rentang tanggal
   - Download dokumen
   - Hapus dokumen (hanya admin atau user yang upload)

3. UPLOAD DOKUMEN
   - Upload file dokumen (PDF, DOC, DOCX, JPG, PNG, XLS, XLSX)
   - Input metadata dokumen:
     * Nama dokumen
     * Nomor surat
     * Asal dokumen
     * Tanggal dokumen
     * Jenis dokumen
     * Kategori
     * Deskripsi

4. MANAJEMEN KATEGORI (Khusus Admin)
   - Tambah kategori baru
   - Lihat daftar kategori dan jumlah dokumen per kategori

5. MANAJEMEN USER (Khusus Admin)
   - Tambah user baru (Admin atau User biasa)
   - Lihat daftar user
   - Hapus user

6. PROFIL & UBAH PASSWORD
   - Lihat informasi profil
   - Ubah password akun

HAK AKSES:
----------
ADMIN:
- Akses semua fitur
- Dapat menghapus dokumen siapa saja
- Dapat mengelola kategori
- Dapat mengelola user

USER:
- Upload dokumen
- Lihat dan download semua dokumen
- Hapus dokumen yang diupload sendiri
- Ubah password sendiri

TROUBLESHOOTING:
----------------
1. ERROR: "Koneksi gagal"
   - Pastikan MySQL di XAMPP sudah running
   - Periksa konfigurasi database di index.php

2. ERROR: "Upload gagal"
   - Pastikan folder uploads\ memiliki permission write
   - Periksa ukuran maksimal upload di php.ini
   - Edit php.ini: upload_max_filesize dan post_max_size

3. Halaman kosong / error 500
   - Aktifkan display_errors di php.ini
   - Periksa error log di XAMPP
   
4. File tidak bisa diupload / ukuran terbatas
   - Edit php.ini di XAMPP:
     upload_max_filesize = 50M
     post_max_size = 50M
     max_execution_time = 300
   - Restart Apache setelah edit php.ini

5. Database tidak terbuat otomatis
   - Buat manual database melalui phpMyAdmin
   - Akses: http://localhost/phpmyadmin
   - Buat database dengan nama: smti_e_arsip
   - Refresh aplikasi, tabel akan terbuat otomatis

KEAMANAN:
---------
1. WAJIB ganti password admin default setelah instalasi
2. Folder uploads\ sudah dilindungi dengan .htaccess
3. Password disimpan dengan hashing (bcrypt)
4. Lindungi folder uploads dari akses langsung
5. Untuk production, gunakan HTTPS

CATATAN PENTING:
----------------
1. Aplikasi ini untuk penggunaan lokal di XAMPP
2. Backup database secara berkala melalui phpMyAdmin
3. Backup folder uploads\ secara berkala
4. Ukuran maksimal file upload tergantung setting php.ini

FILE YANG BOLEH DIUPLOAD:
-------------------------
- PDF (.pdf)
- Word (.doc, .docx)
- Excel (.xls, .xlsx)
- Gambar (.jpg, .jpeg, .png)

BACKUP DATABASE:
----------------
1. Buka phpMyAdmin: http://localhost/phpmyadmin
2. Pilih database: smti_e_arsip
3. Klik tab "Export"
4. Pilih "Quick" atau "Custom"
5. Klik "Go" untuk download file SQL

RESTORE DATABASE:
-----------------
1. Buka phpMyAdmin: http://localhost/phpmyadmin
2. Pilih database: smti_e_arsip
3. Klik tab "Import"
4. Pilih file SQL backup
5. Klik "Go"

STRUKTUR DATABASE:
------------------
1. Tabel: users
   - Menyimpan data pengguna (username, password, role)
   
2. Tabel: kategori
   - Menyimpan kategori dokumen
   
3. Tabel: dokumen
   - Menyimpan metadata dan referensi file dokumen

KONTAK & DUKUNGAN:
------------------
Untuk pertanyaan atau masalah teknis, hubungi:
Administrator SMK SMTI Makassar

VERSI:
------
Versi 1.0 - Oktober 2025

================================================================================
Terima kasih telah menggunakan E-Arsip Dokumen SMK SMTI Makassar!
================================================================================
