# SEO — Pojok Berkah

Dokumen ini berisi catatan optimisasi mesin pencari (SEO) dan contoh implementasi untuk aplikasi Pojok Berkah. Sebagian rekomendasi mungkin sudah diterapkan atau tidak lagi sesuai dengan kode saat ini. Verifikasi implementasi aktual dan cek [ROADMAP.md](ROADMAP.md) sebelum mengerjakan usulan.

---

## 1. Ringkasan Eksekutif

Fondasi SEO sudah baik (meta tag, schema.org, sitemap, robots.txt). Fokus optimisasi selanjutnya:

1. Tambah schema `Article` pada halaman detail artikel.
2. Tambah `BreadcrumbList` pada `artikel.php`.
3. Optimasi gambar (alt, dimensi, lazy loading, fetchpriority).
4. Enforcing HTTPS via `.htaccess`.
5. Internal linking antar artikel terkait.
6. Structured data tambahan (Author, Breadcrumb, Article).
7. Monitoring via Google Search Console & Bing Webmaster Tools.

---

## 2. Implementasi Prioritas Tinggi

### 2.1 Schema Article pada `artikel.php`

Tambahkan JSON-LD berikut di bagian bawah `<head>` (sesudah schema yang ada), hanya ketika `$current` tidak null:

```php
<?php if ($current): ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Article",
  "headline": "<?= $e($title) ?>",
  "description": "<?= $e($description) ?>",
  "url": "<?= $e($canonical) ?>",
  "image": "<?= $e($ogImage) ?>",
  "datePublished": "<?= $e($current['created_at'] ?? '') ?>",
  "dateModified": "<?= $e($current['updated_at'] ?? $current['created_at'] ?? '') ?>",
  "author": {
    "@type": "Person",
    "name": "Pojok Berkah"
  },
  "publisher": {
    "@type": "Organization",
    "name": "Pojok Berkah",
    "url": "https://pojokberkah.online/",
    "logo": {
      "@type": "ImageObject",
      "url": "https://pojokberkah.online/assets/img/og-image.jpg"
    }
  },
  "articleSection": "Artikel",
  "inLanguage": "id-ID",
  "isPartOf": {
    "@type": "WebSite",
    "name": "Pojok Berkah",
    "url": "https://pojokberkah.online/"
  }
}
</script>
<?php endif; ?>
```

### 2.2 BreadcrumbList pada `artikel.php`

Tambahkan sebelum penutup `</head>` atau di dalam `<body>`:

```php
<?php if ($current): ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "name": "Beranda",
      "item": "https://pojokberkah.online/"
    },
    {
      "@type": "ListItem",
      "position": 2,
      "name": "Artikel",
      "item": "https://pojokberkah.online/artikel/"
    },
    {
      "@type": "ListItem",
      "position": 3,
      "name": "<?= $e($title) ?>",
      "item": "<?= $e($canonical) ?>"
    }
  ]
}
</script>
<?php endif; ?>
```

### 2.3 Enforcing HTTPS di `.htaccess`

## 3. Implementasi Prioritas Menengah

### 3.1 Optimasi Gambar

Pastikan semua gambar memiliki:
- `alt` yang deskriptif
- `width` dan `height` untuk mencegah layout shift (CLS)
- `loading="lazy"` untuk gambar di bawah layar (except hero/cover)

Contoh baik:
```html
<img src="assets/img/og-image.jpg" alt="Logo Pojok Berkah" width="1200" height="630" loading="eager" fetchpriority="high">
<img src="assets/img/artikel/contoh.jpg" alt="Judul Artikel" width="800" height="450" loading="lazy">
```

### 3.2 Internal Linking Artikel Terkait

Tambahkan section "Artikel Terkait" di bawah konten artikel di `artikel.php`. Contoh logika sederhana:

```php
<?php if ($current): ?>
<section class="related-articles">
  <h2>Artikel Terkait</h2>
  <ul>
    <?php $related = array_slice(array_filter($published, fn($a) => $a['slug'] !== $current['slug']), 0, 3); ?>
    <?php foreach ($related as $rel): ?>
      <li><a href="artikel/<?= rawurlencode($rel['slug']) ?>.html"><?= $e($rel['title']) ?></a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
```

### 3.3 Preload Font dan Resource Kritis

Tambahkan di `<head>` halaman utama (`index.html`) dan halaman statis lainnya:

```html
<link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Sora:wght@600;700;800&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Sora:wght@600;700;800&display=swap" rel="stylesheet"></noscript>
```

### 3.4 Lastmod yang Akurat pada `artikel.php` List Page

Pastikan `artikel.php` (tanpa parameter slug) menyertakan `lastmod` dari artikel terbaru di sitemap. Ini sudah terimplementasi secara parsial di `sitemap.php`. Verifikasi bahwa `updated_at` di `data/storage.php` selalu diisi saat artikel diedit.


Tambahkan baris berikut di awal file `.htaccess` (yang ada di root):

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>
```

### 2.4 `rel="noopener"` pada semua tautan eksternal


## 4. Implementasi Prioritas Rendah

### 4.1 Image Sitemap

Buat `image-sitemap.xml` atau sertakan gambar dalam `sitemap.php` existing untuk membantu Google menemukan gambar artikel.

### 4.2 Hreflang (jika multi-bahasa di masa depan)

```html
<link rel="alternate" hreflang="id" href="https://pojokberkah.online/" />
<link rel="alternate" hreflang="x-default" href="https://pojokberkah.online/" />
```

### 4.3 Structured Data FAQ pada Halaman Artikel (opsional)

Jika artikel sering mengandung FAQ, tambahkan `FAQPage` schema.

### 4.4 Google Search Console & Bing Webmaster Tools

1. Daftarkan properti di [Google Search Console](https://search.google.com/search-console/)
2. Verifikasi milik situs (via HTML tag atau file)
3. Submit sitemap: `https://pojokberkah.online/sitemap.php`
4. Pantau Core Web Vitals, coverage, dan enhancement

### 4.5 Meta Robots untuk Halaman Admin

Pastikan halaman admin (`admin/index.php`, `admin/views/*`, `admin/actions/*`) tidak diindex. Tambahkan di `<head>` admin:

```html
<meta name="robots" content="noindex, nofollow">
```

Atau blokir via `robots.txt`:
```txt
Disallow: /admin/
```

Cari semua `<a href="http...">` yang mengarah ke domain luar (misalnya `tryout.pojokberkah.online`, `gadai.pojokberkah.online`, `kitchen.pojokberkah.online`, WhatsApp, email) dan tambahkan:

```html
rel="noopener" target="_blank"
```

Contoh:
```html
<a href="https://tryout.pojokberkah.online" target="_blank" rel="noopener">Kunjungi Tryout TKA</a>
```


## 5. Checklist Konten Artikel (Saat Membuat Artikel Baru)

- [ ] Slug berupa huruf kecil, angka, dan hubung (contoh: `panduan-belajar-tka`)
- [ ] Title tidak lebih dari 60 karakter
- [ ] Description/excerpt 120–160 karakter, mengandung kata kunci utama
- [ ] Gambar cover dengan `alt` dan dimensi minimal 1200×630 px
- [ ] Setidaknya satu internal link ke halaman lain di situs
- [ ] `updated_at` diisi saat publish dan setiap kali diedit
- [ ] `status` = `published` agar muncul di sitemap

---

## 6. Contoh Struktur Data `data/storage.php` (Artikel)

Pastikan setiap artikel memiliki field berikut:

```php
'articles' => [
    [
        'slug' => 'panduan-belajar-tka',
        'title' => 'Panduan Belajar TKA untuk Pemula',
        'excerpt' => 'Tips belajar Tes Kemampuan Umum (TKA) lengkap untuk peserta seleksi CPNS.',
        'content' => '...isi artikel lengkap...',
        'image' => 'path/to/gambar.jpg',
        'image_alt' => 'Buku dan catatan belajar tryout TKA',
        'status' => 'published',
        'created_at' => '2026-09-01',
        'updated_at' => '2026-09-15',
    ],
],
```

---

## 7. Monitoring & Maintenance

| Tindakan | Frekuensi | Alat |
|----------|-----------|------|
| Cek Google Search Console coverage | Mingguan | GSC |
| Cek kecepatan halaman (PageSpeed Insights) | Bulanan | PageSpeed Insights |
| Validasi schema.org | Saat ada perubahan | Schema Markup Validator |
| Perbarui sitemap saat artikel baru | Otomatis (via `sitemap.php`) | — |
| Cek broken link | Bulanan | Screaming Frog / Ahrefs |

---

## 8. Referensi

- [Google Search Central SEO Starter Guide](https://developers.google.com/search/docs/fundamentals/seo-starter-guide)
- [schema.org](https://schema.org/)
- [Open Graph Protocol](https://ogp.me/)
- [Bing Webmaster Guidelines](https://www.bing.com/webmasters/help/webmaster-guidelines-30fba23a)

---

*Dokumen ini dibuat untuk proyek Pojok Berkah. Disesuaikan kembali seiring perkembangan fitur aplikasi.*
