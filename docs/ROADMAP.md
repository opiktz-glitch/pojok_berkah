# 04 — Roadmap Pengembangan — Pojok Berkah

> Dokumen rencana pengembangan aplikasi Pojok Berkah.
> Memuat evaluasi Fase 2, rencana fitur berikutnya, dan status pekerjaan desain serta keamanan.

---

## 1. Status Evaluasi Fase 2 (Oktober 2026) — 100% SELESAI ✅

Seluruh perbaikan arsitektur dan modernisasi CMS pada Fase 2 telah selesai diimplementasikan ke dalam kode aktif:

| Paket / Fitur | Status | Realisasi Kode & Hasil |
|---|---|---|
| **R0 — Sinkronisasi Default FAQ** | ✅ SELESAI | `$defaultFaq` di CMS diselaraskan dengan 4 FAQ korporat beranda. |
| **R1 — Urutan Panel CMS** | ✅ SELESAI | Urutan tab admin ditata: WhatsApp → Logo → FAQ → Artikel → Password → Arsip. |
| **R2 & R3 — Pemisahan Tab Arsip** | ✅ SELESAI | Tab `layanan`, `statistik`, dan `gambar` dilabeli badge arsip abu-abu. |
| **R4 — Pembersihan Copy Basi** | ✅ SELESAI | Seluruh copy lama mengacu ke landing korporat dan arsitektur Zero-JS. |
| **R5 — Badge Status Visual** | ✅ SELESAI | Implementasi `.badge-live` hijau dan `.badge-archive` abu di panel admin. |
| **R6 — Navigasi Mobile Zero-JS** | ✅ SELESAI | Drawer navigasi mobile berbasis CSS checkbox hack murni tanpa JS. |
| **R7 — Audit & Optimasi SEO** | ✅ SELESAI | Skema Schema.org (Article, BreadcrumbList, FAQPage, Organization), dynamic sitemap, dan Open Graph. |
| **R8 — Modular CMS Artikel** | ✅ SELESAI | Penambahan tab CMS artikel, upload cover, draf/terbit, dan parser impor server. |

---

## 2. Rencana Pengembangan Fase 3 (Mendatang)

Daftar pertimbangan fitur untuk iterasi berikutnya:

### 3.1 Manajemen Konten Artikel Lanjutan
- **Kategori / Tag Artikel:** Menambahkan filter kategori (Edukasi, Berita, Pengumuman) pada halaman katalog `/artikel/`.
- **Pagination Katalog:** Jika jumlah artikel mencapai >20 artikel terbit, tambahkan paginasi server-side (`/artikel/?p=2`).
- **Estimasi Waktu Baca:** Menghitung perkiraan waktu baca artikel secara otomatis di server (misal: "3 menit membaca").

### 3.2 Analitik Sederhana & Privacy-Friendly
- **Zero-Cookie Analytics:** Menghitung jumlah tayangan halaman publik tanpa menggunakan cookie pelacak pihak ketiga atau JavaScript klien (misal: pencatatan hit sederhana di server dengan hashing IP).

### 3.3 Pencadangan & Pemulihan Otomatis — ✅ SELESAI
- **Tab Backup & Migrasi (`admin.php?tab=backup`):** Ekspor arsip `.zip` (`storage.json` + `data/uploads/`, dengan fallback `.json`), restore aman dengan auto-backup lokal ke `data/backups/`, serta migrasi skema berversi (`v1`–`v2`) langsung dari Admin.

---

## 3. Roadmap Desain Frontend

| Tahap | Status | Cakupan |
|---|---|---|
| **1 — Fondasi desain** | ✅ Selesai | Token warna dan tipografi bersama di `assets/css/design-tokens.css`, diterapkan pada halaman publik, artikel, CMS, dan CSS kritis beranda. |
| **2 — Layout responsif** | ✅ Selesai | Gutter hero diselaraskan, dekorasi dan label tidak keluar viewport, CTA kontak dapat membungkus. Diuji pada lebar 320–1440px tanpa overflow horizontal. |
| **3 — Komponen dan umpan balik interaksi** | ✅ Selesai | Samakan tombol (`.btn`, `.btn-primary`, `.btn-secondary`, `.btn-danger`, `.btn-wa`, `.btn-ghost`), kartu (`.card`), navigasi (`.tabs`, `.tab-link`), badge (`.badge`, `.badge-live`, `.badge-archive`), dan form (`.field`, `.field-hint`, `.field-error`). State: fokus (`:focus-visible`), loading (`.btn-loading` + spinner), sukses (`.flash--success`, `.toast--success`), gagal (`.flash--error`, `.toast--error`, `.btn-danger`). Umpan balik simpan/hapus di CMS via toast + flash. Konfirmasi aksi destruktif (dialog konfirmasi hapus artikel). Pratinjau gambar + validasi jenis/ukuran file saat unggah. Pemeriksaan keyboard, ARIA label, target sentuh 44×44px+, kontras, dan reduced motion. |
| **4 — Penyempurnaan UX per halaman** | 🗓️ Direncanakan | **Beranda:** CTA layanan yang jelas, ikon konsisten, hingga 3 artikel terbaru, avatar inisial, penanda FAQ, dan formulir kontak opsional. **Tentang Kami:** layanan terstruktur; profil/tim dan statistik hanya bila datanya tersedia. **Artikel:** artikel terkait, breadcrumb, tanggal pembaruan, berbagi, dan progress baca. **Legal:** tanggal pembaruan, ringkasan, dan navigasi internal. **CMS:** sidebar bila tab bertambah, statistik yang tersedia, preview artikel, dan filter/cari artikel. Estimasi waktu baca sudah tercantum pada rencana Fase 3 di atas. |
| **5 — Performa visual dan personalisasi** | 🗓️ Direncanakan | Optimasi gambar: lazy loading, prioritas untuk aset utama, dimensi eksplisit, format WebP, alt yang bermakna, serta pengurangan aset eksternal/base64; kaji toggle dark mode yang dapat dipilih pengguna. |

Tahap 3 telah selesai diimplementasikan. Tahap 4–5 menunggu prioritas produk dan ketersediaan konten/data yang valid.

---

## 4. Kandidat Penguatan Keamanan

Item berikut adalah usulan penguatan, bukan klaim bahwa sistem telah dieksploitasi. Belum dijadwalkan; validasi kebutuhan dan dampak sebelum diprioritaskan.

| Item | Status | Catatan |
|---|---|---|
| Menaikkan minimum panjang password admin | Belum dijadwalkan | Selaraskan validasi setup, ganti password, dan petunjuk form. |
| Rate limit login lintas sesi | Belum dijadwalkan | Tentukan penyimpanan bersama dan penanganan proxy tepercaya. |
| Tinjau konfigurasi cookie sesi | Belum dijadwalkan | Uji HTTPS produksi dan kompatibilitas setup lokal. |
| Batasi dimensi gambar dan normalisasi hasil upload | Belum dijadwalkan | Uji batas ukuran/piksel dan format raster yang diizinkan. |
| Validasi host untuk redirect HTTPS | Belum dijadwalkan | Pastikan domain kanonis dan alias yang sah tetap berfungsi. |
| Terapkan header keamanan pada halaman publik | Belum dijadwalkan | CSP perlu diuji bertahap; HSTS setelah HTTPS produksi stabil. |

Rincian, lokasi kode, dan langkah verifikasi ada di [SECURITY.md](SECURITY.md). Catatan SEO dan UI/UX terpisah: [SEO.md](SEO.md) dan [UI.md](UI.md). Item yang sudah disetujui atau diprioritaskan harus diperbarui statusnya di roadmap ini.

---

## 5. Usulan Integrasi TKA pada Hub Pojok Berkah

> **Status: Sebagian sudah diterapkan; usulan lainnya belum disetujui atau dijadwalkan.** Homepage saat ini tetap berperan sebagai hub dan TKA sudah ditampilkan sebagai produk/layanan. Bagian ini juga memuat usulan lanjutan yang belum menjadi implementasi.

Rencana produk TKA menempatkan website Pojok Berkah sebagai hub beberapa layanan, sementara TKA memiliki landing khusus. Rekomendasi berikut menjaga homepage dan CMS Pojok Berkah tetap terpisah dari aplikasi ujian.

| No. | Rekomendasi | Status dan alasan |
|---|---|---|
| 1 | Pertahankan `pojokberkah.online/` sebagai landing/hub Pojok Berkah. Tempatkan TKA sebagai salah satu layanan, bukan pengganti homepage. | **Sudah terpenuhi:** homepage tetap menjadi hub; TKA tercantum di bagian Karya & Produk pada `index.html` dan di layanan pada `tentang-kami.html`, dengan CTA ke `https://tryout.pojokberkah.online/`. Tidak perlu menambah kartu duplikat atau mengganti homepage. |
| 2 | Tempatkan landing produk di `pojokberkah.online/tryout/`, dengan bantuan di `/tryout/bantuan/` serta legal produk di `/tryout/syarat/` dan `/tryout/privasi/`. | **Rute dibuat:** landing, bantuan, dan draf legal tersedia sebagai halaman statis. Draf legal diberi `noindex` dan perlu ditinjau sebelum diberlakukan; tegaskan pola URL di dokumen sumber. |
| 3 | Tetapkan satu URL kanonis untuk aplikasi sebelum peluncuran. Rencana produk menyebut `tryout.rumahzafira.online`; perubahan ke domain Pojok Berkah perlu keputusan terpisah. | **Dipilih dan digunakan:** `https://tryout.pojokberkah.online/` menjadi URL aplikasi yang dituju CTA Pojok Berkah dan sudah menyajikan aplikasi lewat HTTPS. Pastikan dokumen rencana produk serta referensi domain lama diselaraskan. |
| 4 | Buat landing khusus TKA yang menjelaskan manfaat untuk perseorangan serta sekolah/les/komunitas, alur penggunaan, FAQ, dan ajakan mendaftar yang sesuai untuk masing-masing audiens. | Usulan konten minimum untuk pengunjung baru. |
| 5 | Jangan wajibkan pengguna rutin melewati landing. Sediakan tautan Daftar/Masuk langsung ke aplikasi; bookmark dan URL aplikasi tetap berfungsi. | Prinsip alur; mengurangi langkah untuk pengguna yang sudah mengenal produk. |
| 6 | Pisahkan autentikasi dari landing. Landing cukup menautkan ke aplikasi; jangan menaruh form login, token sesi, atau proses kredensial di situs hub. | Batas keamanan dan ketersediaan; landing tetap dapat dibuka saat backend aplikasi bermasalah. |
| 7 | Pertahankan CMS Pojok Berkah untuk konten hub. Mulai landing TKA sebagai halaman statis terpisah; jangan perluas CMS sebelum kebutuhan pengelolaan kontennya jelas. | Usulan implementasi minimal dengan batas tanggung jawab yang mudah dipahami. |
| 8 | Selaraskan Syarat, Privasi, FAQ, dan klaim tentang siswa dengan kebijakan serta perilaku aplikasi yang benar-benar diterapkan. Tinjau khusus keputusan terkait pengguna usia sekolah sebelum pendaftaran publik. | **Draf teknis diperbarui:** dicocokkan dengan skema dan kode TKA yang tersedia pada 12 Desember 2026; tetap `noindex` dan belum resmi. Pengelola harus memverifikasi konfigurasi produksi, penyedia/pengendali data, retensi, proses permintaan data, hak materi, dan kebijakan usia sebelum menyetujui publikasi. |
| 9 | Siapkan metadata, canonical, dan sitemap untuk halaman publik TKA. Jangan mengindeks login, dashboard, ujian, atau data pengguna. Katalog paket publik menyusul setelah moderasi konten siap. | **Sebagian diterapkan:** landing dan bantuan memiliki metadata serta sitemap. `noindex, nofollow` sudah tersaji pada domain aplikasi live; HTML untuk `/`, `/login`, dan `/dashboard` telah diverifikasi. Domain tersebut dilayani Vercel. Repository TKA sudah dibersihkan dari workflow dan dokumentasi deployment tzserver karena server tersebut tidak lagi digunakan; kegagalan smoke test lama bukan blocker untuk produksi saat ini. Katalog paket publik belum dibuat. |
| 10 | Saat implementasi, uji rute `/tryout/` dan halaman turunannya terhadap rewrite, 404, artikel, CMS, deployment, HTTPS, dan tampilan mobile. | **Pemeriksaan lokal selesai; produksi sebagian diverifikasi:** seluruh rute, aset, tautan, sitemap dan tampilan mobile Pojok Berkah diuji lokal. Pengelola mengonfirmasi landing live tampil benar di browser setelah stylesheet bersama dipublikasikan. Halaman bantuan dan draf Syarat/Privasi juga terbuka di browser; dokumen legal tetap berstatus draf dan `noindex`. `robots.txt` live menunjuk `/sitemap.xml`; sitemap tersebut menyertakan landing dan bantuan Tryout tanpa memasukkan draf legal TKA. Di TKA live, halaman login terbuka dan akses tanpa login ke `/dashboard` kembali ke `/login`. Frontend memakai backend terpisah yang dikonfirmasi pengelola untuk tetap dipertahankan; endpoint profil backend merespons `401` JSON untuk permintaan tanpa token, sehingga konektivitas dan rute autentikasi dasar terverifikasi. Login, respons API setelah autentikasi, dan pengerjaan tryout belum diuji karena tidak tersedia akun uji; jangan kirim kata sandi melalui chat. Endpoint `/api/auth/me` pada domain frontend mengembalikan SPA HTML, tetapi bukan endpoint yang dipakai frontend saat ini. Challenge hosting membatasi fetch otomatis, bukan verifikasi browser. |

### Urutan Pelaksanaan yang Disarankan

1. Konfirmasi peran hub, pola URL, dan domain kanonis aplikasi.
2. Setujui konten minimum dan pastikan halaman legal konsisten dengan kebijakan aplikasi.
3. Bangun serta deploy landing statis TKA dan halaman bantuan/legal.
4. Verifikasi CTA, akses langsung pengguna rutin, rute, SEO dasar, HTTPS, dan perilaku saat aplikasi tidak tersedia.
5. Buka pendaftaran publik setelah checklist keamanan serta isolasi tenant pada rencana produk terpenuhi.
6. Tambahkan katalog paket yang dapat diindeks hanya setelah moderasi konten publik siap.

---

## 6. Catatan Arsitektur Jangka Panjang

1. **Mempertahankan Zero-JS di Sisi Klien:** Website publik tetap mengutamakan kecepatan muat instan tanpa JavaScript klien.
2. **Tanpa Ketergantungan Database Eksternal:** Selama volume konten dalam skala portofolio/portal UMKM, arsitektur flat-file PHP native tetap dipertahankan karena keandalan tinggi dan biaya hosting minimal.
