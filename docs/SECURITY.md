# Keamanan — Pojok Berkah

Dokumen ini mencatat usulan penguatan keamanan berdasarkan tinjauan statis terarah pada CMS PHP, unggahan gambar, sesi admin, dan konfigurasi Apache. Usulan di bawah bukan pernyataan bahwa kerentanan telah dieksploitasi atau seluruhnya telah disetujui untuk dikerjakan. Periksa implementasi terkini dan statusnya di [ROADMAP.md](ROADMAP.md) sebelum memulai perubahan. Pemindaian otomatis dan pengujian konfigurasi produksi belum dilakukan.

## Prioritas Tinggi

### 1. Perkuat password admin

Validasi password saat ini menerima panjang minimal enam karakter. Naikkan batas minimum, misalnya menjadi 12 karakter, dan selaraskan validasi server serta petunjuk di formulir setup dan ganti password. Tetap batasi panjang maksimum agar kompatibel dengan algoritme `password_hash()` yang digunakan.

**Lokasi:** `admin/lib/security.php`, `admin/actions/login.php`, `admin/views/setup.php`, `admin/views/tab-password.php`.

**Verifikasi:** password di bawah batas baru harus ditolak pada setup dan saat mengganti password; password panjang yang valid harus dapat digunakan untuk login.

### 2. Terapkan rate limit login lintas sesi

Penghitung percobaan login sekarang disimpan di `$_SESSION`, sehingga batas lima percobaan tidak berlaku lintas browser atau sesi. Simpan penghitung dan masa lockout pada penyimpanan bersama dengan masa kedaluwarsa. Jika memakai alamat IP, perhitungkan proxy tepercaya dan hindari lockout permanen yang dapat dimanfaatkan untuk mengganggu admin.

**Lokasi:** `admin/lib/security.php` (`checkLoginRateLimit()`, `recordLoginAttempt()`).

**Verifikasi:** percobaan dari sesi baru tetap terkena batas; percobaan yang kedaluwarsa dapat mencoba kembali.

## Prioritas Menengah

### 3. Atur keamanan cookie sesi

Sebelum `session_start()`, aktifkan strict mode dan atur cookie sesi dengan `HttpOnly`, `SameSite=Lax` (atau kebijakan lebih ketat bila cocok), serta `Secure` pada HTTPS produksi. Pertahankan `session_regenerate_id(true)` setelah login, yang sudah diterapkan.

**Lokasi:** `admin/index.php`, sebelum `session_start()`; tinjau alur login/logout di `admin/actions/login.php`.

**Verifikasi:** periksa atribut cookie pada lingkungan produksi HTTPS dan pastikan alur lokal XAMPP tetap berfungsi.

### 4. Normalisasi gambar unggahan

Validasi tipe MIME, ukuran, dan gambar yang dapat dibaca sudah dilakukan. Sebagai penguatan, batasi dimensi serta jumlah piksel, lalu decode dan encode ulang gambar ke format raster yang diizinkan. Ini membantu menolak file polyglot dan gambar dengan konsumsi sumber daya berlebihan, sekaligus menghapus metadata seperti EXIF. Pertahankan nama berkas yang dibuat server dan jangan menerima ekstensi atau path dari pengguna.

**Lokasi:** `admin/actions/upload.php`, `admin/actions/save_artikel.php`.

**Verifikasi:** uji gambar valid pada batas ukuran/dimensi dan pastikan format tidak didukung atau dimensi berlebihan ditolak.

### 5. Batasi host pada redirect HTTPS

Aturan redirect menggunakan host dari request untuk membentuk tujuan HTTPS. Batasi host yang diterima ke domain kanonis aplikasi dan alias yang memang dikelola, alih-alih membangun tujuan redirect dari nilai `Host` yang tidak tervalidasi.

**Lokasi:** `.htaccess`, aturan redirect `www` dan HTTPS.

**Verifikasi:** host yang dikenal diarahkan ke domain kanonis; host tak dikenal ditolak atau tidak dijadikan tujuan redirect.

### 6. Lengkapi header keamanan halaman publik

Header `X-Content-Type-Options`, `X-Frame-Options`, dan `Referrer-Policy` saat ini dipasang pada respons HTML admin. Terapkan kebijakan yang sesuai juga untuk halaman publik. Pertimbangkan CSP secara bertahap dengan mode `Report-Only` terlebih dahulu, karena halaman menggunakan CSS inline dan Google Fonts. Tambahkan HSTS setelah HTTPS produksi stabil; aktifkan `includeSubDomains` hanya jika seluruh subdomain siap menggunakan HTTPS.

**Lokasi:** `admin/index.php`, `render.php`, `artikel.php`, konfigurasi Apache atau reverse proxy produksi.

**Verifikasi:** periksa header respons publik dan admin di staging/produksi; pastikan CSP tidak memblokir aset yang dibutuhkan.

## Pemeriksaan Sebelum Rilis

- Pastikan HTTPS aktif dan redirect bekerja pada domain produksi serta sesuai konfigurasi proxy.
- Pastikan direktori `data/` dan berkas `data/storage.php` tidak dapat diunduh langsung; dokumentasi deploy sudah menyarankan pemeriksaan ini.
- Jalankan pemindai keamanan dan secret scanner pada repository serta tinjau konfigurasi hosting. Hasil pemindaian belum termasuk dalam tinjauan ini.
- Jangan menaruh password, hash produksi, kredensial hosting, atau data pribadi di Git maupun log publik.
