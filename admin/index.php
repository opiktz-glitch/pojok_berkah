<?php
declare(strict_types=1);

define('POJOK_BERKAH_BOOTSTRAPPED', true);

session_start();

$requestPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
$adminUrlPrefix = is_string($requestPath) && preg_match('~(?:^|/)admin(?:/index\.php|/?)$~', $requestPath) === 1 ? '../' : '';

$storagePath = __DIR__ . '/../data/storage.php';
$settings = is_file($storagePath) ? require $storagePath : require __DIR__ . '/../data/storage.example.php';
if (!is_array($settings)) {
    $settings = ['wa_number' => '6287724039666', 'password_hash' => ''];
}

require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/normalize.php';
require_once __DIR__ . '/lib/storage.php';
require_once __DIR__ . '/lib/services.php';
require_once __DIR__ . '/lib/migrations.php';
require_once __DIR__ . '/actions/login.php';
require_once __DIR__ . '/actions/save.php';
require_once __DIR__ . '/actions/save_service.php';
require_once __DIR__ . '/actions/upload.php';
require_once __DIR__ . '/actions/save_faq.php';
require_once __DIR__ . '/actions/save_artikel.php';
require_once __DIR__ . '/actions/import_artikel.php';
require_once __DIR__ . '/actions/backup_migrasi.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_token'];
$flash = '';

$setupRequired = empty($settings['password_hash']);
$canSetup = ($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1' || ($_SERVER['REMOTE_ADDR'] ?? '') === '::1';
$isAuthenticated = !empty($_SESSION['pojok_berkah_admin'] ?? false);

$settings = handleSetup($settings, $storagePath, $csrf, $setupRequired, $canSetup, $flash);
$settings = handleLogin($settings, $csrf, $isAuthenticated, $flash);
$settings = handleChangePassword($settings, $storagePath, $csrf, $isAuthenticated, $flash);
$settings = handleSaveWhatsApp($settings, $storagePath, $csrf, $isAuthenticated, $flash);
$settings = handleSaveStats($settings, $storagePath, $csrf, $isAuthenticated, $flash);
$settings = handleSaveServices($settings, $storagePath, $csrf, $isAuthenticated, $flash);
$settings = handleUploadImage($settings, $storagePath, $csrf, $isAuthenticated, $flash);
$settings = handleRemoveImage($settings, $storagePath, $csrf, $isAuthenticated, $flash);
$settings = handleSaveFaq($settings, $storagePath, $csrf, $isAuthenticated, $flash);
$settings = handleImportArtikel($settings, $csrf, $isAuthenticated, $flash);
$settings = handleSaveArtikel($settings, $storagePath, $csrf, $isAuthenticated, $flash);
$settings = handleDeleteArtikel($settings, $storagePath, $csrf, $isAuthenticated, $flash);
$settings = handleBackupMigrasi($settings, $storagePath, $csrf, $isAuthenticated, $flash);

$logout = handleLogout($isAuthenticated, $csrf);
if ($logout) {
    header('Location: ' . $adminUrlPrefix . 'admin.php');
    exit;
}

$isAuthenticated = !empty($_SESSION['pojok_berkah_admin'] ?? false);

$waNumber = $settings['wa_number'] ?? '6287724039666';
$defaultServiceNames = [
    'tryout' => 'Tryout TKA',
    'gadai' => 'Gadai BPKB',
    'kitchen' => 'Alfi Kitchen',
    'momabread' => 'Moma Bread',
    'tigafarm' => 'Tiga Farm',
    'parkir' => 'Aplikasi Parkir',
];
$serviceNames = array_merge($defaultServiceNames, isset($settings['service_names']) && is_array($settings['service_names']) ? $settings['service_names'] : []);
$defaultServiceUrls = [
    'tryout' => 'https://tryout.pojokberkah.online',
    'gadai' => 'https://gadai.pojokberkah.online',
    'kitchen' => 'https://kitchen.pojokberkah.online',
    'momabread' => 'https://momabread.web.id',
    'tigafarm' => 'https://www.tigafarm.web.id',
    'parkir' => 'https://parkir.pojokberkah.online',
];
$serviceUrls = array_merge($defaultServiceUrls, isset($settings['service_urls']) && is_array($settings['service_urls']) ? $settings['service_urls'] : []);
$defaultServiceDescriptions = [
    'tryout' => 'Latihan soal dan simulasi ujian TKA untuk persiapan seleksi cpns.',
    'gadai' => 'Informasi simulasi gadai BPKB dengan estimasi nilai jaminan.',
    'kitchen' => 'Puding berlapis buah, dessert dalam kemasan praktis, dan salad buah bersaus creamy.',
    'momabread' => 'Roti lembut rasa rumahan, dipanggang setiap hari untuk sarapan hingga hantaran.',
    'tigafarm' => 'Telur segar berkualitas langsung dari kandang, mudah dipesan lewat WhatsApp.',
    'parkir' => 'Sistem manajemen parkir digital untuk lingkungan perkantoran dan perumahan.',
];
$serviceDescriptions = array_merge($defaultServiceDescriptions, isset($settings['service_descriptions']) && is_array($settings['service_descriptions']) ? $settings['service_descriptions'] : []);
$defaultServiceTags = [
    'tryout' => ['TKA', 'CPNS', 'Seleksi'],
    'gadai' => ['BPKB', 'Gadai', 'Simulasi'],
    'kitchen' => ['Dessert', 'Buatan Rumahan', 'Alfi Kitchen'],
    'momabread' => ['Roti', 'Bakery', 'Moma Bread'],
    'tigafarm' => ['Telur Segar', 'Peternakan', 'Tiga Farm'],
    'parkir' => ['Parkir', 'Digital', 'Sistem'],
];
$rawServiceTags = isset($settings['service_tags']) && is_array($settings['service_tags']) ? $settings['service_tags'] : [];
$serviceTags = $defaultServiceTags;
foreach ($rawServiceTags as $slot => $tags) {
    $serviceTags[$slot] = is_array($tags) ? $tags : [];
}
$defaultStats = [
    'services' => ['value' => '3', 'label' => 'layanan'],
    'gadai' => ['value' => '29', 'label' => 'cabang gadai aktif'],
    'kitchen' => ['value' => 'Always Fresh', 'label' => 'komitmen Alfi Kitchen'],
];
$rawStats = isset($settings['stats']) && is_array($settings['stats']) ? $settings['stats'] : [];
$stats = $defaultStats;
foreach ($rawStats as $slot => $row) {
    if (is_array($row)) {
        $stats[$slot] = [
            'value' => $row['value'] ?? ($defaultStats[$slot]['value'] ?? ''),
            'label' => $row['label'] ?? ($defaultStats[$slot]['label'] ?? ''),
        ];
    }
}
$faqItems = $settings['faq'] ?? [
    ['question' => 'Apa itu Pojok Berkah dan unit usaha apa saja yang dikelola?', 'answer' => 'Pojok Berkah adalah ruang tumbuh untuk belajar dan usaha. Kami mengelola langsung Tryout TKA dan Alfi Kitchen, mengembangkan Aplikasi Parkir, serta membantu membangun website dan sistem digital untuk mitra usaha.'],
    ['question' => 'Apakah website mitra seperti Gadai BPKB, Moma Bread, dan Tiga Farm dikelola Pojok Berkah?', 'answer' => 'Tidak. Operasional usaha tersebut dikelola sepenuhnya oleh masing-masing pemiliknya; Pojok Berkah berperan membangun website dan sistem onlinenya.'],
    ['question' => 'Bisakah saya memesan pembuatan website atau aplikasi untuk usaha saya?', 'answer' => 'Bisa. Kami mengerjakan website profil usaha atau katalog, sistem web, aplikasi desktop atau kasir offline, hingga integrasi order WhatsApp dan pembayaran online. Konsultasi awal gratis lewat WhatsApp admin.'],
    ['question' => 'Bagaimana alur pengerjaan dan estimasi waktunya?', 'answer' => 'Dimulai dari diskusi kebutuhan dan estimasi biaya, rancangan tampilan, pengerjaan bertahap dengan tautan uji coba, hingga rilis dan pendampingan. Waktu pengerjaan menyesuaikan skala sistem, dari hitungan hari untuk web profil hingga beberapa minggu untuk aplikasi khusus.'],
    ['question' => 'Bagaimana cara menghubungi admin Pojok Berkah?', 'answer' => 'Anda bisa langsung menghubungi admin lewat tombol WhatsApp di halaman ini atau email ke admin@pojokberkah.online.'],
];
if (!is_array($faqItems)) {
    $faqItems = [];
} else {
    $cleanFaq = [];
    foreach ($faqItems as $item) {
        if (!is_array($item)) {
            continue;
        }
        $cleanFaq[] = [
            'question' => isset($item['question']) ? (string)$item['question'] : '',
            'answer' => isset($item['answer']) ? (string)$item['answer'] : '',
        ];
    }
    $faqItems = $cleanFaq;
}
$servicesList = pbLoadServices($settings);
$imageSlots = ['logo' => 'Logo situs'];
$defaultImageUrls = ['logo' => ''];
foreach ($servicesList as $svc) {
    $imageSlots[$svc['id']] = $svc['name'];
    $defaultImageUrls[$svc['id']] = $svc['image'] ?? '';
}
$imageSources = [];
foreach ($imageSlots as $slot => $label) {
    $stored = $settings['images'][$slot] ?? '';
    if ($stored !== '' && is_string($stored)) {
        if ($adminUrlPrefix !== '' && !preg_match('~^(?:[a-z][a-z0-9+.-]*:|/)~i', $stored)) {
            $stored = $adminUrlPrefix . $stored;
        }
        $imageSources[$slot] = $stored;
    } else {
        $imageSources[$slot] = $defaultImageUrls[$slot] ?? '';
    }
}

// Tab aktif ditentukan server lewat ?tab= (tanpa JavaScript).
$validTabs = ['whatsapp', 'logo', 'faq', 'artikel', 'password', 'layanan', 'gambar', 'backup'];
$activeTab = 'whatsapp';
if (isset($_GET['tab']) && is_string($_GET['tab']) && in_array($_GET['tab'], $validTabs, true)) {
    $activeTab = $_GET['tab'];
}
// Setelah simpan (POST), tetap di tab yang relevan tanpa perlu input hidden.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $postAction = $_POST['action'] ?? '';
    if ($postAction === 'save' || $postAction === 'logout') {
        $activeTab = 'whatsapp';
    } elseif ($postAction === 'save_faq') {
        $activeTab = 'faq';
    } elseif ($postAction === 'save_artikel' || $postAction === 'delete_artikel' || $postAction === 'import_artikel') {
        $activeTab = 'artikel';
    } elseif ($postAction === 'change_password') {
        $activeTab = 'password';
    } elseif ($postAction === 'save_stats') {
        $activeTab = 'statistik';
    } elseif (in_array($postAction, ['add_service', 'save_services_list', 'move_service_up', 'move_service_down', 'delete_service'], true)) {
        $activeTab = 'layanan';
    } elseif (in_array($postAction, ['download_backup', 'restore_backup', 'run_migrations'], true)) {
        $activeTab = 'backup';
    } elseif ($postAction === 'upload_image' || $postAction === 'remove_image') {
        $slot = $_POST['image_slot'] ?? '';
        $activeTab = ($slot === 'logo') ? 'logo' : 'gambar';
    }
}
// Baris kosong tambahan untuk FAQ: 1 baris selalu tersedia, tambah lagi via ?faq_extra=N (hanya saat GET).
$faqExtra = (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') ? 1 : 0;
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' && isset($_GET['faq_extra'])) {
    $faqExtra = max(0, (int)$_GET['faq_extra']);
}
$faqExtra = min($faqExtra, max(0, 20 - count($faqItems)));
if ($faqExtra > 0) {
    if ($activeTab === 'whatsapp' && isset($_GET['faq_extra'])) {
        $activeTab = 'faq';
    }
    for ($i = 0; $i < $faqExtra; $i++) {
        $faqItems[] = ['question' => '', 'answer' => ''];
    }
}




// Serve featured images only for published articles; the original data stays in protected storage.
if (isset($_GET['article_image']) && is_string($_GET['article_image']) && $_GET['article_image'] !== '') {
    header('X-Content-Type-Options: nosniff');
    $requestedArticleSlug = $_GET['article_image'];
    if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $requestedArticleSlug)) {
        foreach (($settings['articles'] ?? []) as $articleImageRow) {
            if (!is_array($articleImageRow) || ($articleImageRow['slug'] ?? '') !== $requestedArticleSlug || ($articleImageRow['status'] ?? '') !== 'published') {
                continue;
            }
            $dataUri = (string)($articleImageRow['image'] ?? '');
            if (preg_match('~^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=]+)$~', $dataUri, $imageMatch)) {
                $binaryImage = base64_decode($imageMatch[2], true);
                if ($binaryImage !== false) {
                    header('Content-Type: ' . $imageMatch[1]);
                    header('Cache-Control: public, max-age=86400');
                    echo $binaryImage;
                    exit;
                }
            }
            break;
        }
    }
    http_response_code(404);
    exit;
}

// Public JSON endpoint untuk semua halaman publik (index.html, tentang-kami.html, 404.html)
// Opsi B robots.txt: endpoint publik diizinkan crawl tapi tetap noindex via header
if ((isset($_GET['public']) && $_GET['public'] === '1')
    || (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] === 'public=1')) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    $publicFaq = [];
    foreach ($faqItems as $item) {
        if (!is_array($item)) {
            continue;
        }
        $q = trim((string)($item['question'] ?? ''));
        $a = trim((string)($item['answer'] ?? ''));
        if ($q !== '' && $a !== '') {
            $publicFaq[] = ['question' => (string)($item['question'] ?? ''), 'answer' => (string)($item['answer'] ?? '')];
        }
    }
    $publicArticles = [];
    $articleItems = isset($settings['articles']) && is_array($settings['articles']) ? $settings['articles'] : [];
    foreach ($articleItems as $article) {
        if (!is_array($article) || ($article['status'] ?? '') !== 'published') {
            continue;
        }
        $articleSlug = (string)($article['slug'] ?? '');
        $articleTitle = trim((string)($article['title'] ?? ''));
        $articleExcerpt = trim((string)($article['excerpt'] ?? ''));
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $articleSlug) || $articleTitle === '' || $articleExcerpt === '') {
            continue;
        }
        $publicArticles[] = [
            'slug' => $articleSlug,
            'title' => $articleTitle,
            'excerpt' => $articleExcerpt,
            'updated_at' => (string)($article['updated_at'] ?? $article['created_at'] ?? ''),
            'image_url' => !empty($article['image']) ? $adminUrlPrefix . 'admin.php?article_image=' . rawurlencode($articleSlug) . '&v=' . substr(sha1((string)$article['image']), 0, 12) : '',
            'image_alt' => (string)($article['image_alt'] ?? ''),
        ];
    }
    usort($publicArticles, static function ($a, $b): int {
        return strcmp((string)($b['updated_at'] ?? ''), (string)($a['updated_at'] ?? ''));
    });
    $publicArticles = array_slice($publicArticles, 0, 3);
    echo json_encode([
        'wa_number' => $waNumber,
        'faq' => $publicFaq,
        'articles' => $publicArticles,
        'services' => $servicesList,
        'service_names' => $serviceNames,
        'service_urls' => $serviceUrls,
        'service_descriptions' => $serviceDescriptions,
        'service_tags' => $serviceTags,
        'images' => $imageSources,
        'stats' => $stats,
    ]);
    exit;
}

// Opsi B: admin HTML boleh di-crawl (robots.txt tidak blok) tapi wajib noindex via header + meta
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// Deteksi otomatis tipe flash dari isi pesan (aksi CMS tetap mengirim string)
if (is_string($flash) && $flash !== '') {
    $msg = strtolower($flash);
    $type = 'info';
    if (preg_match('/peringatan|hati-hati/', $msg)) {
        $type = 'warning';
    } elseif (preg_match('/gagal|error|tidak|invalid|wajib|minimal|maksimal|harus|centang|salah|valid|kurang|cocok|belum|ditolak|karakter/', $msg)) {
        $type = 'error';
    } elseif (preg_match('/disimpan|ditambahkan|diperbarui|dihapus|berhasil|dibuat|masuk|keluar|terverifikasi/', $msg)) {
        $type = 'success';
    }
    $flash = ['type' => $type, 'message' => $flash];
} elseif (!is_array($flash)) {
    $flash = ['type' => 'info', 'message' => ''];
}

?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#F4F8FC">
<title>CMS | Pojok Berkah</title>
<meta name="robots" content="noindex,nofollow,noarchive">
<link rel="icon" type="image/svg+xml" href="<?= $adminUrlPrefix ?>assets/icons/favicon.svg?v=20261226-1">
<link rel="icon" type="image/png" sizes="32x32" href="<?= $adminUrlPrefix ?>assets/icons/favicon-32x32.png">
<link rel="icon" href="<?= $adminUrlPrefix ?>assets/icons/favicon.ico" sizes="any">
<link rel="apple-touch-icon" sizes="180x180" href="<?= $adminUrlPrefix ?>assets/icons/apple-touch-icon.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $adminUrlPrefix ?>assets/css/design-tokens.css?v=20261212-5">
<link rel="stylesheet" href="<?= $adminUrlPrefix ?>assets/css/components.css?v=20261225-2">
<link rel="stylesheet" href="<?= $adminUrlPrefix ?>assets/css/admin.css?v=20261226-1">
<style>
@media(max-width:420px){.wrap{width:min(100% - 28px,1040px)}.top nav{font-size:.84rem}.panel{padding:18px}}
</style>
</head>
<body>
<header>
  <div class="wrap top">
    <a class="brand" href="<?= $adminUrlPrefix ?>index.html" aria-label="Beranda Pojok Berkah"><?php if ($imageSources['logo'] !== ''): ?><img class="brand-image" src="<?= escapeHtml($imageSources['logo']) ?>" alt="">Pojok Berkah <?php else: ?><img class="brand-lockup-admin" src="<?= $adminUrlPrefix ?>assets/img/logo-pojok-berkah.svg" alt="Pojok Berkah" width="154" height="34"><?php endif; ?><span style="font-family:var(--body);font-size:.78rem;font-weight:500;color:var(--muted)">/ CMS</span></a>
    <nav aria-label="Navigasi">
      <a href="<?= $adminUrlPrefix ?>index.html">Lihat situs</a>
      <a href="<?= $adminUrlPrefix ?>tentang-kami.html">Tentang kami</a>
      <?php if ($isAuthenticated): ?>
        <form method="post" class="header-logout-form">
          <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
          <input type="hidden" name="action" value="logout">
          <button type="submit" class="btn btn-secondary header-logout-btn">Keluar</button>
        </form>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap">
  <h1>Pengaturan situs</h1>
  <p class="lead">Kelola nomor WhatsApp, logo, FAQ, dan artikel situs. Pengaturan layanan serta gambar juga tersedia untuk halaman Karya, Tentang Kami, dan subdomain.</p>

  <?php if ($flash['message'] !== ''): ?>
    <p class="flash flash--<?= escapeHtml($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>" aria-atomic="true"><?= escapeHtml($flash['message']) ?></p>
  <?php endif; ?>

  <?php if ($setupRequired && $canSetup): ?>
    <section class="panel">
      <div>
        <?php include __DIR__ . '/views/setup.php'; ?>
      </div>
    </section>
  <?php elseif ($setupRequired): ?>
    <section class="panel">
      <div>
        <h2>Setup awal perlu dilakukan di server</h2>
        <p class="form-copy">Buka halaman ini dari komputer yang menjalankan PHP untuk membuat akun admin. Akses setup dari jaringan luar ditolak.</p>
      </div>
    </section>
  <?php elseif (!$isAuthenticated): ?>
    <section class="panel">
      <div>
        <?php include __DIR__ . '/views/login-form.php'; ?>
      </div>
    </section>
  <?php else: ?>
    <nav class="tabs" aria-label="Menu pengaturan">
      <a id="tab-link-whatsapp" href="<?= $adminUrlPrefix ?>admin.php?tab=whatsapp" data-tab="whatsapp" aria-controls="tab-whatsapp"<?= $activeTab === 'whatsapp' ? ' aria-current="page"' : '' ?> class="tab-link<?= $activeTab === 'whatsapp' ? ' tab-active' : '' ?>">WhatsApp</a>
      <a id="tab-link-logo" href="<?= $adminUrlPrefix ?>admin.php?tab=logo" data-tab="logo" aria-controls="tab-logo"<?= $activeTab === 'logo' ? ' aria-current="page"' : '' ?> class="tab-link<?= $activeTab === 'logo' ? ' tab-active' : '' ?>">Logo</a>
      <a id="tab-link-faq" href="<?= $adminUrlPrefix ?>admin.php?tab=faq" data-tab="faq" aria-controls="tab-faq"<?= $activeTab === 'faq' ? ' aria-current="page"' : '' ?> class="tab-link<?= $activeTab === 'faq' ? ' tab-active' : '' ?>">FAQ</a>
      <a id="tab-link-artikel" href="<?= $adminUrlPrefix ?>admin.php?tab=artikel" data-tab="artikel" aria-controls="tab-artikel"<?= $activeTab === 'artikel' ? ' aria-current="page"' : '' ?> class="tab-link<?= $activeTab === 'artikel' ? ' tab-active' : '' ?>">Artikel</a>
      <a id="tab-link-password" href="<?= $adminUrlPrefix ?>admin.php?tab=password" data-tab="password" aria-controls="tab-password"<?= $activeTab === 'password' ? ' aria-current="page"' : '' ?> class="tab-link<?= $activeTab === 'password' ? ' tab-active' : '' ?>">Password</a>
      <a id="tab-link-layanan" href="<?= $adminUrlPrefix ?>admin.php?tab=layanan" data-tab="layanan" aria-controls="tab-layanan"<?= $activeTab === 'layanan' ? ' aria-current="page"' : '' ?> class="tab-link<?= $activeTab === 'layanan' ? ' tab-active' : '' ?>">Layanan</a>
      <a id="tab-link-gambar" href="<?= $adminUrlPrefix ?>admin.php?tab=gambar" data-tab="gambar" aria-controls="tab-gambar"<?= $activeTab === 'gambar' ? ' aria-current="page"' : '' ?> class="tab-link<?= $activeTab === 'gambar' ? ' tab-active' : '' ?>">Gambar</a>
      <a id="tab-link-backup" href="<?= $adminUrlPrefix ?>admin.php?tab=backup" data-tab="backup" aria-controls="tab-backup"<?= $activeTab === 'backup' ? ' aria-current="page"' : '' ?> class="tab-link<?= $activeTab === 'backup' ? ' tab-active' : '' ?>">Backup &amp; Migrasi</a>
    </nav>

    <div class="tab-panels">
      <section id="tab-whatsapp" class="tab-panel<?= $activeTab === 'whatsapp' ? ' tab-active' : '' ?>" aria-labelledby="tab-link-whatsapp">
        <div><?php include __DIR__ . '/views/tab-whatsapp.php'; ?></div>
      </section>

      <section id="tab-logo" class="tab-panel<?= $activeTab === 'logo' ? ' tab-active' : '' ?>" aria-labelledby="tab-link-logo">
        <div><?php include __DIR__ . '/views/tab-logo.php'; ?></div>
      </section>

      <section id="tab-faq" class="tab-panel<?= $activeTab === 'faq' ? ' tab-active' : '' ?>" aria-labelledby="tab-link-faq">
        <div><?php include __DIR__ . '/views/tab-faq.php'; ?></div>
      </section>

      <section id="tab-artikel" class="tab-panel<?= $activeTab === 'artikel' ? ' tab-active' : '' ?>" aria-labelledby="tab-link-artikel">
        <div><?php include __DIR__ . '/views/tab-artikel.php'; ?></div>
      </section>

      <section id="tab-password" class="tab-panel<?= $activeTab === 'password' ? ' tab-active' : '' ?>" aria-labelledby="tab-link-password">
        <div><?php include __DIR__ . '/views/tab-password.php'; ?></div>
      </section>

      <section id="tab-layanan" class="tab-panel<?= $activeTab === 'layanan' ? ' tab-active' : '' ?>" aria-labelledby="tab-link-layanan">
        <div><?php include __DIR__ . '/views/tab-layanan.php'; ?></div>
      </section>

      <section id="tab-gambar" class="tab-panel<?= $activeTab === 'gambar' ? ' tab-active' : '' ?>" aria-labelledby="tab-link-gambar">
        <div><?php include __DIR__ . '/views/tab-gambar.php'; ?></div>
      </section>

      <section id="tab-backup" class="tab-panel<?= $activeTab === 'backup' ? ' tab-active' : '' ?>" aria-labelledby="tab-link-backup">
        <div><?php include __DIR__ . '/views/tab-backup.php'; ?></div>
      </section>
    </div>

  <?php endif; ?>
</main>
<footer class="wrap">CMS Pojok Berkah</footer>

<script>
(function () {
  'use strict';

  // ── Toast notifikasi dari flash server ──
  var flashEl = document.querySelector('.flash');
  if (flashEl && flashEl.textContent.trim() !== '') {
    var type = 'info';
    if (flashEl.classList.contains('flash--success')) type = 'success';
    if (flashEl.classList.contains('flash--error')) type = 'error';
    if (flashEl.classList.contains('flash--warning')) type = 'warning';
    showToast(flashEl.textContent, type, false);
  }

  function showToast(message, type, announce) {
    var toast = document.createElement('div');
    toast.className = 'toast toast--' + type;
    toast.textContent = message;
    if (announce) {
      toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
      toast.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');
      toast.setAttribute('aria-atomic', 'true');
    } else {
      toast.setAttribute('aria-hidden', 'true');
    }
    document.body.appendChild(toast);
    // Reflow untuk memicu transisi
    toast.offsetHeight;
    toast.classList.add('toast--show');
    setTimeout(function () {
      toast.classList.remove('toast--show');
      setTimeout(function () { toast.remove(); }, 250);
    }, 4000);
  }

  // ── State loading pada tombol saat formulir disubmit ──
  var forms = document.querySelectorAll('form');
  forms.forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var btn = event.submitter || form.querySelector('.btn-save, button[type="submit"].btn-primary, button[type="submit"].primary');
      if (btn) {
        if (btn.name) {
          var hiddenSubmit = document.createElement('input');
          hiddenSubmit.type = 'hidden';
          hiddenSubmit.name = btn.name;
          hiddenSubmit.value = btn.value;
          form.appendChild(hiddenSubmit);
        }
        btn.classList.add('btn-loading');
        btn.setAttribute('aria-busy', 'true');
        var orig = btn.textContent;
        var loadingText = btn.getAttribute('data-loading-text') || 'Memproses...';
        btn.setAttribute('data-orig-text', orig);
        btn.textContent = loadingText;
        setTimeout(function () { btn.setAttribute('disabled', 'disabled'); }, 0);
      }
    });
  });

  // ── Pratinjau gambar saat file dipilih ──
  // ── Pemilih file Bahasa Indonesia & pratinjau gambar ──
  var allFileInputs = document.querySelectorAll('input[type="file"]');
  allFileInputs.forEach(function (input) {
    var picker = input.closest('.file-picker');
    var nameEl = picker ? picker.querySelector('.file-picker-name') : null;
    if (!nameEl) return;
    input.addEventListener('change', function () {
      var f = this.files && this.files[0];
      nameEl.textContent = f ? f.name : '';
    });
  });

  var fileInputs = document.querySelectorAll('input[type="file"][accept*="image/"]');
  var generatedErrorId = 0;

  function getImagePreview(input) {
    var field = input.closest('.field');
    var preview = field ? field.querySelector('.image-preview') : null;
    if (!preview) {
      var card = input.closest('.image-card') || input.closest('.logo-card') || input.closest('.article-image-field');
      if (card) preview = card.querySelector('img');
    }
    return preview;
  }

  fileInputs.forEach(function (input) {
    var errorId = input.id ? input.id + '-error' : '';
    var errorEl = errorId ? document.getElementById(errorId) : null;
    var preview = getImagePreview(input);
    var originalSrc = preview ? (preview.getAttribute('src') || '') : '';
    if (!errorEl) {
      errorEl = document.createElement('span');
      errorEl.className = 'field-error file-error';
      errorEl.setAttribute('role', 'alert');
      errorEl.hidden = true;
      var anchorEl = input.closest('.file-picker') || input;
      anchorEl.insertAdjacentElement('afterend', errorEl);
      if (!errorId) errorId = 'file-error-' + (++generatedErrorId);
      errorEl.id = errorId;
    }

    function setFileError(message) {
      errorEl.textContent = message;
      errorEl.hidden = !message;
      input.setAttribute('aria-invalid', message ? 'true' : 'false');
      if (message) {
        var picker = input.closest('.file-picker');
        var nameEl = picker ? picker.querySelector('.file-picker-name') : null;
        if (nameEl) nameEl.textContent = '';
      }
      if (message && preview) {
        var previewBox = preview.closest('.article-image-preview');
        var imageCard = input.closest('.image-card') || input.closest('.logo-card');
        var placeholder = imageCard ? imageCard.querySelector('.image-placeholder') : null;
        if (originalSrc) preview.setAttribute('src', originalSrc);
        else preview.removeAttribute('src');
        preview.hidden = !originalSrc;
        if (previewBox) previewBox.hidden = !originalSrc;
        if (placeholder) placeholder.hidden = !!originalSrc;
      }
      var describedBy = (input.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
      var errorIndex = describedBy.indexOf(errorId);
      if (message && errorIndex === -1) describedBy.push(errorId);
      if (!message && errorIndex !== -1) describedBy.splice(errorIndex, 1);
      if (describedBy.length) input.setAttribute('aria-describedby', describedBy.join(' '));
      else input.removeAttribute('aria-describedby');
    }

    input.addEventListener('change', function () {
      var file = this.files && this.files[0];
      setFileError('');
      if (!file) return;
      var allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
      var extension = file.name.split('.').pop().toLowerCase();
      var allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
      if ((file.type && allowedMimeTypes.indexOf(file.type.toLowerCase()) === -1)
          || (!file.type && allowedExtensions.indexOf(extension) === -1)) {
        setFileError('Format gambar harus JPG, PNG, atau WebP.');
        this.value = '';
        return;
      }
      var maxSizeMb = parseInt(this.getAttribute('data-max-size') || '5', 10);
      if (file.size > maxSizeMb * 1024 * 1024) {
        setFileError('Ukuran gambar maksimal ' + maxSizeMb + ' MB.');
        this.value = '';
        return;
      }
      if (preview) {
        var reader = new FileReader();
        reader.onload = function (e) {
          preview.src = e.target.result;
          preview.hidden = false;
          var previewBox = preview.closest('.article-image-preview');
          if (previewBox) previewBox.hidden = false;
          var imageCard = input.closest('.image-card') || input.closest('.logo-card');
          var placeholder = imageCard ? imageCard.querySelector('.image-placeholder') : null;
          if (placeholder) placeholder.hidden = true;
        };
        reader.onerror = function () {
          setFileError('Gambar tidak dapat ditampilkan. Pilih file lain.');
          input.value = '';
        };
        reader.readAsDataURL(file);
      }
    });
  });

  // ── Dialog konfirmasi hapus artikel ──
  var deleteBtns = document.querySelectorAll('.article-delete[data-confirm-target]');
  deleteBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-confirm-target');
      var target = document.getElementById(targetId);
      if (target && typeof target.showModal === 'function') {
        target.showModal();
      }
    });
  });

  document.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var dialog = btn.closest('dialog');
      if (dialog) dialog.close();
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    var dialog = document.querySelector('dialog.confirm-dialog[open]');
    if (dialog) {
      event.preventDefault();
      dialog.close();
    }
  });
})();
</script>

</body>
</html>
