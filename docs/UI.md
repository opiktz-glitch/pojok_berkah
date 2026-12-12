# UI/UX — Pojok Berkah

Dokumen ini berisi catatan evaluasi dan usulan pengembangan antarmuka pengguna (UI) serta pengalaman pengguna (UX) untuk aplikasi Pojok Berkah, mencakup halaman publik, halaman artikel, dan panel admin CMS. Sebagian tahap atau usulan mungkin sudah berubah status; cek [ROADMAP.md](ROADMAP.md) dan verifikasi kode sebelum menerapkan perubahan.

---

## 1. Audit UI Saat Ini

### ✅ Poin Kekuatan
| Aspek | Keterangan |
|-------|------------|
| Desain bersih & modern | Menggunakan CSS variables, palet warna konsisten (teal, blue, amber) |
| Tipografi baik | Inter untuk body, Sora untuk judul, hierarki yang jelas |
| Responsive | Breakpoint mobile dipertimbangkan, grid fleksibel |
| Progressive enhancement | Animasi CSS-only, tidak bergantung JavaScript untuk kontes inti |
| Server-side rendering | CMS data di-render di server via `public_render.php`, cepat dan SEO-friendly |
| WhatsApp terintegrasi | Tombol WA melayang dan statis di berbagai zona |
| Header melayang | `position: sticky` dengan backdrop-filter dan shadow saat di-scroll |

### ⚠️ Area yang Perlu Ditingkatkan
| Aspek | Masalah |
|-------|---------|
| Konsistensi desain | Token warna dan tipografi kini dipusatkan; aturan komponen tetap berada di stylesheet per halaman |
| Admin UI | Tampilan fungional namun terkesan dasar, tab-panel bisa lebih dipersilang |
| Navigasi mobile | Checkbox hack bekerja namun UX bisa lebih halus |
| Halaman artikel | Belum ada estimated reading time, artikel terkait, atau indikasi progres pembacaan |
| Feedback interaksi | Admin tidak memiliki loading state, toast notification, atau konfirmasi visual saat simpan/hapus |
| Empty states | Artikel kosong hanya menampilkan teks biasa tanpa ilustrasi atau aksi yang jelas |
| Gambar | Beberapa gambar dari Unsplash (eksternal), beberapa base64 di `storage.php` (berat) |
| Dark mode | Hanya `theme-color` meta, tidak ada toggel dark mode sebenarnya |
| Fokus dan aksesibilitas | `:focus-visible` sudah ada namun bisa ditingkatkan skip link dan ARIA yang lebih lengkap |


---

## 2. Design Tokens (Tahap 1 Selesai)

`assets/css/design-tokens.css` menjadi sumber warna dan tipografi bersama. Halaman publik, artikel, dan CMS memuatnya sebelum aturan halaman masing-masing; CSS kritis beranda juga menggunakan token yang sama.

```css
:root{
  /* Warna merek */
  --color-background: #F4F8FC;
  --color-ink: #10203A;
  --color-muted: #51607A;
  --color-teal: #0B8277;
  --color-blue: #2F5BEA;
  --color-amber: #C97400;
  --color-whatsapp: #25D366;

  /* Tipografi */
  --font-display: "Sora","Trebuchet MS",system-ui,sans-serif;
  --font-body: "Inter",system-ui,-apple-system,"Segoe UI",sans-serif;
}
```

Token kompatibilitas seperti `--bg`, `--ink`, `--teal`, `--blue`, `--display`, dan `--body` menjaga stylesheet halaman tetap ringkas. Variasi mode gelap beranda tetap dipertahankan.

### Tahap 2 Selesai — Layout Responsif Beranda

Gutter hero kini selaras dengan bagian halaman lain. Di layar sempit, label dan dekorasi visual tetap berada di dalam viewport, dan CTA kontak dapat membungkus teks tanpa memperlebar halaman. Hero tetap dua kolom di desktop dan bertumpuk di ponsel.


---

## 3. Usulan Per Halaman

### 3.1 Halaman Beranda (`index.html`)
| Usulan | Detail |
|--------|--------|
| Hero section | Tambahkan CTA primer (WhatsApp) dan sekunder (Lihat Layanan) dengan hierarki yang jelas |
| Keunggulan | Gunakan ikon SVG inline (bukan gambar eksternal) untuk kecepatan dan konsistensi |
| Layanan | Card dengan hover state yang lebih jelas, gambar lokal atau placeholder SVG |
| Artikel terbaru | Tampilkan 3 artikel terakhir dengan thumbnail, tanggal, dan ringkasan 2 baris |
| Testimoni | Tambahkan avatar dengan inisial warna jika foto tidak tersedia |
| FAQ | Gunakan `<details>` yang sudah ada, tambahkan ikon panah yang berputar saat terbuka |
| Kontak | Form kontak sederhana (nama, email, pesan) yang terhubung ke email admin, selain tombol WA |

### 3.2 Halaman Tentang Kami (`tentang-kami.html`)
| Usulan | Detail |
|--------|--------|
| Tim / profil | Jika ada, tambahkan section kecil dengan foto dan singkatan peran |
| Layanan terstruktur | Gunakan grid 3 kolom dengan judul, deskripsi, dan tombol kunjungi |
| Statistik | Tampilkan angka (contoh: jumlah artikel, tahun berdiri, jumlah pelanggan) sebagai indikator kepercayaan |

### 3.3 Halaman Artikel (`artikel.php`)
| Usulan | Detail |
|--------|--------|
| Estimasi baca | Hitung berdasarkan jumlah kata (rata-rata 200 kata/menit) |
| Artikel terkait | Tampilkan 3 artikel lain di bawah konten utama |
| Progres baca | Indikator scroll di atas artikel (progress bar halus) |
| Tombol share | Share ke WhatsApp, salin tautan, dan bagikan ke media sosial |
| Tanggal terbarui | Tampilkan "Diperbarui pada [tanggal]" agar pembaca tahu konten masih segar |
| Breadcrumbs | Tampilkan Beranda > Artikel > Judul Artikel di atas judul |

### 3.4 Halaman Legal (Privasi & Syarat)
| Usulan | Detail |
|--------|--------|
| Tanggal terbarui | Sudah ada, pertahankan dan buat lebih menonjol |
| Ringkasan awal | Tambahkan "TL;DR" atau poin-poin penting di awal halaman |
| Navigasi internal | Anchor link ke masing-masing section (1. Ruang lingkup, 2. Informasi, dst.) |

### 3.5 Panel Admin CMS (`admin.php`)
| Usulan | Detail |
|--------|--------|
| Sidebar navigasi | Ganti tab horizontal dengan sidebar vertikal untuk lebih banyak tab |
| Kartu statistik | Tampilkan jumlah artikel, FAQ, gambar, dan kunjungan (jika tersedia) di atas tab |
| Form artikel | Tambahkan preview live (split view: editor kiri, preview kanan) |
| Loading state | Saat menyimpan artikel, tampilkan spinner dan nonaktifkan tombol sementara |
| Toast notification | Notifikasi sukses/gagal setelah simpan, hapus, atau upload gambar |
| Konfirmasi hapus | Modal konfirmasi sebelum menghapus artikel atau gambar |
| Filter artikel | Filter berdasarkan status (draft / published) dan pencarian judul |
| Unggah gambar | Pratinjau gambar sebelum upload, indikator ukuran file maksimal |


---

## 4. Usulan Komponen UI yang Dapat Digunakan Kembali

### 4.1 Tombol (Buttons)
Buat kelas `.btn` tunggal dengan varian:
- `.btn-primary` — gradien teal-blue untuk aksi utama
- `.btn-secondary` — outline atau putih untuk aksi sekunder
- `.btn-wa` — hijau WhatsApp dengan ikon WA
- `.btn-ghost` — tanpa latar, hanya teks untuk aksi halus

Contoh:
```html
<button class="btn btn-primary btn-wa">
  <svg>...</svg> Chat via WhatsApp
</button>
```

### 4.2 Kartu (Card)
Kartu konsisten untuk layanan, artikel, dan testimoni:
```html
<article class="card">
  <div class="card-media">...</div>
  <div class="card-body">
    <h3>Judul</h3>
    <p>Ringkasan...</p>
  </div>
  <a class="card-link" href="#">Selengkapnya →</a>
</article>
```

### 4.3 Form Input
Input admin dengan fokus state yang jelas, label di atas input, dan pesan error di bawah:
```html
<div class="field">
  <label for="title">Judul Artikel</label>
  <input type="text" id="title" name="title" required>
  <p class="field-hint">Maksimal 60 karakter</p>
</div>
```

### 4.4 Badge & Status
Untuk status artikel (published/draft) dan tag layanan:
```html
<span class="badge badge--published">Diterbitkan</span>
<span class="badge badge--draft">Draft</span>
```


---

## 5. Usulan Aksesibilitas (A11y)

1. **Skip link** — Tambahkan link "Langsung ke konten" di paling atas halaman untuk pengguna keyboard.
2. **ARIA label** — Tambahkan `aria-label` pada navigasi, tombol WhatsApp, dan menu mobile.
3. **Kontras warna** — Pastikan teks muted (`#51607A`) masih cukup kontras terhadap latar (`#F4F8FC`) untuk teks kecil.
4. **Ukuran sentuh** — Tombol minimal 44×44 px untuk jari pada layar sentuh.
5. **Reduced motion** — Sudah ada di `effects.css` dan `legal.css`, pastikan semua animasi menghormati `prefers-reduced-motion: reduce`.
6. **Gambar alternatif** — Setiap `` harus memiliki `alt` yang bermakna, gunakan `alt=""` hanya untuk gambar dekoratif.

---

## 6. Usulan Performa Visual

| Usulan | Alasan |
|--------|--------|
| Ganti gambar base64 besar di `storage.php` dengan file gambar terpisah | Mengurangi ukuran PHP dan parsing memori |
| Gunakan `loading="lazy"` pada semua gambar di bawah layar | Mempercepat First Contentful Paint |
| `fetchpriority="high"` pada gambar hero / logo utama | Gambar penting dimuat lebih awal |
| Kompresi gambar (WebP) | Ukuran file lebih kecil tanpa kehilangan kualitas |
| Hindari layout shift | Tetapkan `width` dan `height` pada semua `` |


---

## 7. Usulan Dark Mode (Opsional)

Tambahkan toggle di header dan simpan preferensi di `localStorage`:

```css
[data-theme="dark"]{
  --color-bg: #0B1526;
  --color-ink: #F4F8FC;
  --color-muted: #9FB3CF;
  --color-surface: rgba(255,255,255,.08);
}
```

Tombol toggle bisa berupa ikon bulan/matahari di pojok kanan atas.

---

## 8. Prioritas Implementasi

### 🔴 Prioritas Tinggi
1. ✅ Token warna dan tipografi bersama di `assets/css/design-tokens.css`
2. Tombol WhatsApp yang konsisten di semua halaman
3. Loading state dan toast notification pada admin
4. Konfirmasi hapus artikel/gambar di admin

### 🟡 Prioritas Menengah
1. Estimasi waktu baca dan artikel terkait pada `artikel.php`
2. Kartu layanan dan artikel yang lebih menarik
3. Sidebar navigasi admin
4. Skip link dan ARIA label yang lebih lengkap

### 🟢 Prioritas Rendah
1. Dark mode toggle
2. Progress bar pembacaan artikel
3. Statistik dashboard admin
4. Preview live editor artikel

---

## 9. Contoh Implementasi Cepat: Kartu Artikel

```html
<article class="card reveal">
  <div class="card-media">
    <img src="assets/img/artikel/contoh.jpg" alt="Judul Artikel" loading="lazy" width="400" height="250">
  </div>
  <div class="card-body">
    <time class="card-date">17 Okt 2026</time>
    <h3 class="card-title"><a href="artikel/contoh.html">Judul Artikel</a></h3>
    <p class="card-excerpt">Ringkasan singkat artikel...</p>
    <a class="card-link" href="artikel/contoh.html">Baca artikel →</a>
  </div>
</article>
```

---

*Dokumen ini adalah usulan awal. Sesuaikan dengan kebutuhan tim dan umpan balik pengguna seiring berkembangnya aplikasi Pojok Berkah.*
