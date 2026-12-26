# Development Guide - Pojok Berkah

Panduan umum pengembangan, operasi, deployment, dan kontribusi untuk aplikasi Pojok Berkah.

## 1. Ringkasan Proyek

Pojok Berkah adalah website landing page dan CMS PHP tanpa database SQL.

- Frontend publik menggunakan HTML semantik, CSS, dan server-side rendering (SSR).
- Halaman publik berusaha mempertahankan arsitektur Zero-JavaScript.
- CMS berada di `admin/` dan beroperasi melalui request PHP server-side.
- Data aplikasi disimpan dalam `data/storage.php` sebagai array PHP.
- Deploy produksi ditujukan ke shared hosting InfinityFree atau Apache/FTPS dengan arsitektur serupa.
- Penyimpanan tidak memakai Composer atau framework PHP.

## 2. Persyaratan

- PHP 8.0 atau lebih baru.
- Apache dengan `mod_rewrite`.
- XAMPP atau environment PHP/Apache yang setara untuk pengembangan lokal.
- Direktori `data/` writable oleh proses web server.
- HTTPS untuk produksi.

Konfigurasi produksi saat ini menggunakan PHP 8.3. Hindari sintaks yang dapat berubah kompatibilitas atau API yang hanya tersedia pada versi PHP lebih baru.

## 3. Setup Lokal

1. Letakkan repository di direktori web server, misalnya `C:\xampp\htdocs\pojok_berkah`.
2. Siapkan penyimpanan lokal:

```powershell
Copy-Item data\storage.example.php data\storage.php
```

3. Jalankan Apache.
4. Buka:

```text
http://localhost/pojok_berkah/admin.php
```

5. Buat password admin awal. Setup hanya diizinkan untuk `127.0.0.1` atau `::1`.
6. Buka halaman publik dari root project untuk memverifikasi rendering.

Jangan membuka template HTML dengan `file://`; CMS dan SSR memerlukan server PHP serta aturan rewrite.

## 4. Struktur Relevan

```text
index.html                    Template beranda
tentang-kami.html             Halaman tentang
kebijakan-privasi.html        Kebijakan privasi
syarat-ketentuan.html         Syarat dan ketentuan
artikel.php                   Katalog dan detail artikel
render.php                    SSR untuk halaman template
sitemap.php                   Sitemap XML dinamis
robots.txt                    Instruksi crawler
404.html                      Halaman not found
tryout/                       Landing, bantuan, dan draf legal produk Tryout TKA
admin.php                     Wrapper CMS
admin/
  index.php                   Router, handler, dan render CMS
  actions/                    Handler login, upload, FAQ, artikel, layanan, dan backup/migrasi
  lib/                        Keamanan, normalisasi, storage, services, migrations, dan public rendering
  views/                      Tampilan tab CMS (termasuk tab-layanan dan tab-backup)
assets/
  css/                        CSS publik dan admin
  icons/                      Favicon SVG dan touch icon
  img/                        Gambar publik dan aset logo SVG
data/
  backups/                    Cadangan otomatis lokal (privat, diabaikan Git)
  storage.example.php         Template konfigurasi
  storage.php                 Konfigurasi aktif, privat, dan tidak boleh di-commit
docs/
  DEVELOPMENT.md              Panduan pengembangan ini
  ROADMAP.md                  Rencana pengembangan
  CHANGELOG.md                Riwayat perubahan
  SECURITY.md                 Catatan penguatan keamanan
  SEO.md                      Catatan optimisasi SEO
  UI.md                       Evaluasi dan usulan UI/UX
```

## 5. Arsitektur dan Rendering

Permintaan halaman publik diproses server-side:

1. Apache menerima permintaan.
2. Rewrite rule mengarahkan root dan halaman statis ke `render.php`.
3. `render.php` memilih template dan membaca konfigurasi aktif.
4. `admin/lib/public_render.php` menyuntikkan data WhatsApp, FAQ, artikel, logo, dan konfigurasi lain.
5. Browser menerima HTML final.

Rute artikel dikelola oleh `artikel.php`:

- `/artikel/` menampilkan katalog.
- `/artikel/{slug}.html` menampilkan detail artikel.
- Artikel draft tidak ditampilkan publik.

Sitemap dihasilkan secara dinamis oleh `sitemap.php` dan dipetakan sebagai `/sitemap.xml` melalui `.htaccess`.

## 6. Penyimpanan Data

`data/storage.php` berisi array PHP seperti:

```php
<?php
defined('POJOK_BERKAH_BOOTSTRAPPED') || exit;

return [
    'wa_number' => '6287724039666',
    'password_hash' => '$2y$10$...',
    'schema_version' => 'v2',
    'migration_log' => [],
    'services' => [], // daftar unit usaha, aplikasi, dan website mitra (dengan field role)
    'faq' => [],
    'articles' => [],
    'images' => [],
];
```

Aturan penting:

- Jangan menambahkan kredensial atau password ke repository.
- Jangan commit `data/storage.php`.
- Jaga bahwa `data/storage.php` tidak dapat diakses melalui HTTP.
- Simpan perubahan storage melalui helper yang menyediakan locking dan mekanisme pengamanan yang ada.
- Buat migrasi backward-compatible untuk data lama yang kuncinya tidak lengkap.

## 7. Operasi CMS

CMS dapat diakses melalui `admin.php`. Tab dipilih dengan query string `?tab=...`, sehingga tetap dapat digunakan tanpa JavaScript.

### Konten Aktif

- **WhatsApp:** nomor tujuan WhatsApp; angka awalan `0` dinormalisasi menjadi `62`.
- **Logo:** upload JPG, PNG, atau WEBP maksimal 5 MB (menimpa logo SVG bawaan bila diisi).
- **FAQ:** maksimal 20 pertanyaan dengan batas panjang pertanyaan dan jawaban.
- **Artikel:** judul, slug, ringkasan, konten, cover, alt text, dan status `draft` atau `published`.
- **Layanan:** kelola unit usaha (`unit`), aplikasi (`aplikasi`), website mitra (`mitra`), urutan, dan tampilan kotak *Akses langsung* di hero.
- **Gambar:** unggah gambar kustom per layanan yang aktif.
- **Backup & Migrasi:** ekspor backup `.zip`/`.json`, restore dengan auto-backup ke `data/backups/`, dan jalankan migrasi skema berversi (`v1`–`v2`).
- **Password:** mengganti password administrator.

### Impor dan Artikel

Impor artikel mendukung file HTML, Markdown, atau teks dari server.

- Ekstraksi hanya dilakukan untuk ditinjau sebelum disimpan.
- Artikel `draft` harus tetap privat.
- Artikel `published` tampil di katalog, detail, beranda, dan sitemap bila kode rendering mendukungnya.
- Perubahan slug harus memeriksa konflik dan URL lama bila berlaku.

## 8. API Internal Admin

`admin.php` menyediakan endpoint dan aksi berikut.

### Pembacaan Publik

`GET admin.php?public=1`

Mengembalikan konfigurasi publik dalam JSON. Respon harus menggunakan `Content-Type: application/json` dan tidak boleh menyertakan kredensial atau password.

`GET admin.php?article_image={slug}`

Mengembalikan cover artikel yang berstatus `published`. Gunakan parameter `v` sebagai cache buster jika diperlukan.

### Mutasi POST

Seluruh mutasi wajib POST, menggunakan session, dan memverifikasi `csrf_token`.

| Action | Fungsi |
|---|---|
| `login` | Login administrator |
| `logout` | Mengakhiri session |
| `save_whatsapp` | Memperbarui nomor WhatsApp |
| `upload_logo` | Mengunggah logo |
| `remove_logo` | Menghapus logo |
| `save_faq` | Menambah, mengubah, atau menghapus FAQ |
| `save_artikel` | Menyimpan atau memperbarui artikel |
| `delete_artikel` | Menghapus artikel |
| `import_artikel` | Mengekstrak artikel dari file server |
| `change_password` | Mengubah password administrator |
| `save_stats` | Memperbarui statistik arsip |
| `save_service_names` | Memperbarui nama layanan |
| `save_service_urls` | Memperbarui URL layanan |
| `save_service_descriptions` | Memperbarui deskripsi layanan |
| `save_service_tags` | Memperbarui tag layanan |
| `upload_image` | Mengunggah gambar slot |
| `remove_image` | Menghapus gambar slot |

## 9. Frontend dan SEO

### Zero-JavaScript

- Tidak boleh menambah JavaScript eksekusi publik demi interaksi yang dapat diselesaikan dengan server atau CSS.
- Menu mobile menggunakan checkbox/CSS atau solusi server-side.
- Admin harus tetap berfungsi tanpa JavaScript. JavaScript hanya dapat digunakan sebagai enhancement tambahan.
- Tag `<script>` pada halaman publik hanya boleh dipakai untuk JSON-LD bila benar-benar diperlukan.

### HTML dan Aksesibilitas

- Gunakan satu `<h1>` deskriptif per halaman.
- Sertakan `viewport`, `description`, canonical jika relevan, dan metadata sosial.
- Setiap gambar wajib memiliki `alt` yang bermakna.
- Gunakan `loading="lazy"` untuk gambar yang berada di bawah fold.
- Navigasi, form, tombol, dan status interaksi harus dapat digunakan dengan keyboard.

### SEO

- Pertahankan robots directive dan sitemap yang konsisten.
- Tambahkan atau perbarui Open Graph, Twitter Card, dan Schema.org JSON-LD.
- Sinkronkan FAQPage dengan FAQ yang dirender publik.
- Tambahkan breadcrumb untuk halaman detail.
- Pastikan halaman artikel 404 tidak diindeks.
- Bila rute publik baru ditambahkan, perbarui `.htaccess`, sitemap, navigasi, dan dokumentasi.

## 10. Standar Keamanan

- Selalu escape data dinamis menggunakan helper escape HTML yang tersedia.
- Verifikasi CSRF pada semua request mutasi.
- Gunakan `hash_equals()` untuk pembanding token rahasia.
- Gunakan session yang aman:
  - `use_strict_mode`
  - `use_only_cookies`
  - `cookie_httponly`
  - `cookie_samesite=Strict`
  - cookie Secure bila koneksi memakai HTTPS
- Regenerasi session saat setup password, login, ganti password, dan logout.
- Terapkan rate limiting untuk login.
- Validasi upload melalui MIME nyata dan ekstensi; hanya izinkan JPEG, PNG, dan WEBP.
- Tolak SVG untuk menghindari XSS XML.
- Lindungi direktori `data/` dan blokir akses HTTP langsung.
- Jangan menampilkan stack trace, password, hash password, atau secret melalui respons atau log.
- Header admin harus `noindex, nofollow, noarchive`.

## 11. Standar PHP

### Deklarasi dan Struktur

File PHP fungsional sebaiknya dimulai dengan:

```php
<?php
declare(strict_types=1);
```

- Hindari tag penutup `?>` pada file yang hanya berisi logika atau fungsi.
- Gunakan indentasi 2 spasi.
- Gunakan nama `camelCase` untuk fungsi dan variabel.
- Gunakan `UPPER_SNAKE_CASE` untuk konstanta.

### Tipe dan Kompatibilitas

Tambahkan tipe parameter dan return type bila kompatibel dengan PHP yang didukung.

Untuk kompatibilitas PHP lama dalam shared hosting:

- Hindari operator nullsafe `?->`.
- Gunakan pengecekan eksplisit terhadap objek yang mungkin null.
- Hindari penggunaan langsung `str_contains()`, `str_starts_with()`, atau `str_ends_with()` jika versi minimum belum menjaminnya.

Contoh:

```php
if (strpos($haystack, $needle) === 0) {
    // Awalan cocok.
}

if (strpos($haystack, $needle) !== false) {
    // Substring ditemukan.
}
```

## 12. Standar HTML dan CSS

- Gunakan elemen semantik: `header`, `nav`, `main`, `section`, `article`, dan `footer`.
- Gunakan CSS responsif mobile-first.
- Pusatkan variabel warna pada `:root`.
- Hindari framework CSS berat kecuali ada kebutuhan yang jelas.
- Pertahankan pemisahan `design-tokens`, `components`, `landing`, `effects`, dan `legal`.
- Jangan menambah style inline bila dapat dipusatkan dalam stylesheet.
- Hindari perubahan visual besar tanpa membandingkan dampaknya pada SEO, aksesibilitas, dan tata letak mobile.

## 13. Pengujian

Jalankan pemeriksaan paling sedikit ini sebelum commit atau PR.

### PHP

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Pastikan tidak ada syntax warning atau fatal error.

### CMS

- Login benar dan salah.
- Verifikasi lockout brute-force.
- Simpan dan tampilkan nomor WhatsApp.
- Tambah, edit, dan hapus FAQ.
- Buat artikel draft; pastikan tidak tampil publik.
- Terbitkan artikel; pastikan tampil di katalog, detail, beranda, dan sitemap.
- Ganti password.
- Verifikasi semua tab dapat dibuka lewat `?tab=`.
- Verifikasi alur upload dan penghapusan logo/gambar.

### Frontend

- Periksa desktop dan mobile.
- Periksa menu tanpa JavaScript.
- Periksa semua tautan internal.
- Pastikan JSON-LD valid.
- Pastikan tidak ada JavaScript eksekusi baru pada halaman publik.
- Periksa sitemap dan robots.txt.
- Periksa konsol browser, respons HTTP, dan tampilan HTML final.

## 14. Deployment

### Shared Hosting

1. Aktifkan sertifikat HTTPS.
2. Upload tracked project ke folder `htdocs/`.
3. Upload `data/storage.php` secara manual jika belum tersedia.
4. Jaga permission folder `data/` tetap dapat ditulis oleh web server.
5. Verifikasi:
   - halaman publik dapat dibuka,
   - `/artikel/` berfungsi,
   - `/sitemap.xml` berfungsi,
   - `/data/storage.php` mengembalikan 404,
   - folder `/docs/` dan `/_arsip/` tidak dapat diakses publik.

### GitHub Actions

Workflow deploy berada di `.github/workflows/deploy.yml`.

- Deploy aktif saat branch `main` dan variabel `POJOK_BERKAH_DEPLOY_ENABLED=true`.
- Secrets yang digunakan: `FTP_HOST`, `FTP_USER`, dan `FTP_PASS`, atau nama alternatif yang sudah didefinisikan workflow.
- Deployment harus menggunakan FTPS.
- `data/storage.php`, `data/storage.example.php`, `_arsip/`, dan file editor tidak boleh ikut sinkronisasi yang tidak diinginkan.

## 15. Alur Kontribusi

1. Sinkronkan branch `main`.
2. Buat branch:
   - `fitur/nama-fitur`
   - `fix/nama-perbaikan`
3. Buat perubahan kecil dan terukur.
4. Jalankan lint PHP dan pengujian manual yang relevan.
5. Perbarui [CHANGELOG.md](CHANGELOG.md) untuk perubahan yang signifikan.
6. Buat Pull Request ke `main`.

## 16. Checklist Pull Request

- Tidak ada password, credential, atau `data/storage.php` yang ikut commit.
- Seluruh file PHP lulus `php -l`.
- Zero-JavaScript publik tetap terjaga.
- CMS tetap berfungsi tanpa JavaScript.
- Input pengguna disanitasi dan output selalu di-escape.
- Route, sitemap, navigasi, dan schema diperbarui jika diperlukan.
- Pengujian mobile dan desktop telah dilakukan.
- Changelog diperbarui jika perubahan memengaruhi perilaku atau rilis.
- Dokumentasi teknis tidak bertentangan dengan implementasi aktual.
