<?php
declare(strict_types=1);

if (!defined('POJOK_BERKAH_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/services.php';

/**
 * Menerapkan data CMS (WhatsApp, gambar, logo, layanan, FAQ, artikel terbaru)
 * ke HTML halaman publik di SERVER, sehingga halaman tidak butuh JavaScript.
 *
 * Template HTML tetap berisi isi bawaan; fungsi ini hanya menimpa bagian
 * yang punya penanda data-* (data-image-slot, data-service-*, dst.).
 * Setiap langkah aman gagal: bila regex error, HTML bawaan dipertahankan.
 */

function pbEsc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** preg_replace_callback yang tidak pernah mengembalikan null. */
function pbReplace(string $pattern, callable $callback, string $subject, int $limit = -1): string
{
    $result = preg_replace_callback($pattern, $callback, $subject, $limit);
    return $result === null ? $subject : $result;
}

/** Set / tambah atribut pada satu tag HTML. */
function pbSetAttr(string $tag, string $name, string $value): string
{
    $quoted = pbEsc($value);
    $existing = '/(\s' . preg_quote($name, '/') . ')\s*=\s*("[^"]*"|\'[^\']*\')/i';
    if (preg_match($existing, $tag) === 1) {
        return pbReplace($existing, static function (array $m) use ($quoted): string {
            return $m[1] . '="' . $quoted . '"';
        }, $tag, 1);
    }
    return pbReplace('/\s*(\/?>)$/', static function (array $m) use ($name, $quoted): string {
        return ' ' . $name . '="' . $quoted . '"' . $m[1];
    }, $tag, 1);
}

function pbRemoveHidden(string $tag): string
{
    $result = preg_replace('/\shidden(?=[\s>\/])/i', '', $tag, 1);
    return $result === null ? $tag : $result;
}

function pbAddHidden(string $tag): string
{
    if (preg_match('/\shidden(?=[\s>\/])/i', $tag) === 1) {
        return $tag;
    }
    return pbReplace('/\s*(\/?>)$/', static function (array $m): string {
        return ' hidden' . $m[1];
    }, $tag, 1);
}

function pbIsSafeUrl(string $url): bool
{
    return preg_match('~^https?://[^\s"\'<>]+$~i', $url) === 1;
}

function pbIsSafeImage(string $src): bool
{
    return preg_match('~^(?:https?://[^\s"\'<>]+|data:image/(?:jpeg|png|webp|gif);base64,[A-Za-z0-9+/=]+|data/uploads/service_[a-z]+\.(?:jpg|png|webp)\?v=[a-f0-9]+)$~i', $src) === 1;
}

/** Gabungkan default dengan isi CMS (sama seperti endpoint ?public=1). */
function pbPublicData(array $settings): array
{
    $services = pbLoadServices($settings);
    $names = [];
    $urls = [];
    $descriptions = [];
    $images = ['logo' => ''];
    foreach ($services as $svc) {
        $id = $svc['id'];
        $names[$id] = $svc['name'];
        $urls[$id] = $svc['url'];
        $descriptions[$id] = $svc['description'];
        $images[$id] = $svc['image'] ?? '';
    }

    $storedImages = isset($settings['images']) && is_array($settings['images']) ? $settings['images'] : [];
    foreach ($images as $slot => $default) {
        $stored = $storedImages[$slot] ?? '';
        if (is_string($stored) && $stored !== '' && pbIsSafeImage($stored)) {
            $images[$slot] = $stored;
        } elseif ($default !== '' && !pbIsSafeImage($default)) {
            $images[$slot] = '';
        }
    }

    $faq = [];
    if (isset($settings['faq']) && is_array($settings['faq'])) {
        foreach ($settings['faq'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $question = trim((string)($item['question'] ?? ''));
            $answer = trim((string)($item['answer'] ?? ''));
            if ($question !== '' && $answer !== '') {
                $faq[] = ['question' => $question, 'answer' => $answer];
            }
        }
    }

    $articles = [];
    $stored = isset($settings['articles']) && is_array($settings['articles']) ? $settings['articles'] : [];
    foreach ($stored as $article) {
        if (!is_array($article) || ($article['status'] ?? '') !== 'published') {
            continue;
        }
        $slug = (string)($article['slug'] ?? '');
        $title = trim((string)($article['title'] ?? ''));
        $excerpt = trim((string)($article['excerpt'] ?? ''));
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1 || $title === '' || $excerpt === '') {
            continue;
        }
        $articles[] = [
            'slug' => $slug,
            'title' => $title,
            'excerpt' => $excerpt,
            'updated_at' => (string)($article['updated_at'] ?? $article['created_at'] ?? ''),
            'image_url' => !empty($article['image'])
                ? 'admin.php?article_image=' . rawurlencode($slug) . '&v=' . substr(sha1((string)$article['image']), 0, 12)
                : '',
            'image_alt' => (string)($article['image_alt'] ?? ''),
        ];
    }
    usort($articles, static function (array $a, array $b): int {
        return strcmp($b['updated_at'], $a['updated_at']);
    });

    $waNumber = (string)($settings['wa_number'] ?? '');

    return [
        'wa_number' => preg_match('/^\d{8,15}$/', $waNumber) === 1 ? $waNumber : '',
        'services' => $services,
        'names' => $names,
        'urls' => $urls,
        'descriptions' => $descriptions,
        'images' => $images,
        'faq' => $faq,
        'articles' => array_slice($articles, 0, 3),
    ];
}

function pbApplyYear(string $html): string
{
    return pbReplace('~(<span id="yr">)\d{4}(</span>)~', static function (array $m): string {
        return $m[1] . date('Y') . $m[2];
    }, $html);
}

function pbApplyWhatsApp(string $html, array $data): string
{
    if ($data['wa_number'] === '') {
        return $html;
    }
    return pbReplace('~(href="https://wa\.me/)\d*~i', static function (array $m) use ($data): string {
        return $m[1] . $data['wa_number'];
    }, $html);
}

function pbApplyImages(string $html, array $data): string
{
    $images = $data['images'];

    $html = pbReplace('~<img\b[^>]*\bdata-image-slot="([a-z]+)"[^>]*>~i', static function (array $m) use ($images): string {
        $source = $images[$m[1]] ?? '';
        if ($source === '') {
            return $m[0];
        }
        return pbRemoveHidden(pbSetAttr($m[0], 'src', $source));
    }, $html);

    if ($images['logo'] === '') {
        return $html;
    }

    $html = pbReplace('~<[a-z0-9]+\b[^>]*\bdata-logo-fallback\b[^>]*>~i', static function (array $m): string {
        return pbAddHidden($m[0]);
    }, $html);

    return pbReplace('~<link\b[^>]*\brel="icon"[^>]*>~i', static function (array $m) use ($images): string {
        return pbSetAttr($m[0], 'href', $images['logo']);
    }, $html, 1);
}

function pbApplyServices(string $html, array $data): string
{
    $services = isset($data['services']) && is_array($data['services']) ? $data['services'] : [];
    $activeServices = array_values(array_filter($services, static fn(array $s): bool => !empty($s['active'])));

    // 1. Render daftar Akses Langsung (hero-ledger-list) secara dinamis
    if ($activeServices !== [] && strpos($html, '<ul class="hero-ledger-list">') !== false) {
        $heroServices = array_values(array_filter($activeServices, static fn(array $s): bool => !empty($s['show_in_hero'])));
        if ($heroServices === []) {
            $heroServices = array_slice($activeServices, 0, 3);
        }
        $heroItemsHtml = '';
        foreach ($heroServices as $svc) {
            $targetAttr = !empty($svc['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
            $heroItemsHtml .= '<li><a href="' . pbEsc($svc['url']) . '"' . $targetAttr . '>'
                . '<span><strong>' . pbEsc($svc['name']) . '</strong><small>' . pbEsc($svc['description']) . '</small></span>'
                . '<span class="hero-ledger-go">Buka</span></a></li>';
        }
        if (count($activeServices) > count($heroServices)) {
            $heroItemsHtml .= '<li><a href="#karya"><span><strong>Lihat unit &amp; portofolio (' . count($activeServices) . ')</strong>'
                . '<small>Jelajahi unit usaha dan website mitra</small></span><span class="hero-ledger-go">Lihat</span></a></li>';
        }
        $html = pbReplace('~(<ul class="hero-ledger-list">).*?(</ul>)~s', static function (array $m) use ($heroItemsHtml): string {
            return $m[1] . $heroItemsHtml . $m[2];
        }, $html, 1);
    }

    // 2. Render grid #karya (.works) secara dinamis (dipisah antara unit/aplikasi sendiri vs website mitra)
    $renderWorkCard = static function (array $svc) use ($data): string {
        $id = $svc['id'];
        $role = pbNormalizeServiceRole((string)($svc['role'] ?? 'unit'), $id);
        $roleLabel = pbServiceRoleLabel($role);
        $initial = strtoupper(substr($svc['name'], 0, 1)) ?: 'P';
        $img = (string)($data['images'][$id] ?? $svc['image'] ?? '');
        $hasImg = $img !== '' && pbIsSafeImage($img);
        $previewId = 'preview-' . $id;
        if ($hasImg) {
            $imgTag = '<button type="button" class="work-zoom" popovertarget="' . pbEsc($previewId) . '" aria-label="Perbesar gambar ' . pbEsc($svc['name']) . '">'
                . '<img src="' . pbEsc($img) . '" alt="' . pbEsc($svc['name']) . '" width="640" height="400" decoding="async" loading="lazy">'
                . '<span class="work-zoom-hint" aria-hidden="true">Perbesar</span>'
                . '</button>'
                . '<div id="' . pbEsc($previewId) . '" class="img-lightbox" popover="auto">'
                . '<div class="img-lightbox-head">'
                . '<strong>' . pbEsc($svc['name']) . '</strong>'
                . '<button type="button" class="img-lightbox-close" popovertarget="' . pbEsc($previewId) . '" popovertargetaction="hide" aria-label="Tutup preview">&times;</button>'
                . '</div>'
                . '<img src="' . pbEsc($img) . '" alt="' . pbEsc($svc['name']) . '" loading="lazy" decoding="async">'
                . '</div>';
        } else {
            $imgTag = '<img data-image-slot="' . pbEsc($id) . '" alt="' . pbEsc($svc['name']) . '" width="640" height="400" decoding="async" hidden loading="lazy">';
        }
        $targetAttr = !empty($svc['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
        return '<article class="work reveal">'
            . '<div class="work-img"><span aria-hidden="true">' . pbEsc($initial) . '</span>' . $imgTag . '</div>'
            . '<div class="work-body">'
            . '<span class="work-role work-role--' . pbEsc($role) . '">' . pbEsc($roleLabel) . '</span>'
            . '<h3>' . pbEsc($svc['name']) . '</h3>'
            . '<p>' . pbEsc($svc['description']) . '</p>'
            . '<a class="card-link" href="' . pbEsc($svc['url']) . '"' . $targetAttr . '>' . pbEsc($svc['link_label']) . '</a>'
            . '</div></article>';
    };

    if ($activeServices !== [] && strpos($html, 'data-works-own') !== false) {
        $ownServices = array_values(array_filter($activeServices, static fn(array $s): bool => pbNormalizeServiceRole((string)($s['role'] ?? 'unit'), (string)$s['id']) !== 'mitra'));
        $mitraServices = array_values(array_filter($activeServices, static fn(array $s): bool => pbNormalizeServiceRole((string)($s['role'] ?? 'unit'), (string)$s['id']) === 'mitra'));

        $ownHtml = implode('', array_map($renderWorkCard, $ownServices));
        $mitraHtml = implode('', array_map($renderWorkCard, $mitraServices));

        $html = pbReplace('~(<div class="works" data-works-own>).*?(</div><!-- /works-own -->)~s', static function (array $m) use ($ownHtml): string {
            return $m[1] . $ownHtml . $m[2];
        }, $html, 1);

        $html = pbReplace('~(<div class="works" data-works-mitra>).*?(</div><!-- /works-mitra -->)~s', static function (array $m) use ($mitraHtml): string {
            return $m[1] . $mitraHtml . $m[2];
        }, $html, 1);

        if ($mitraServices === []) {
            $html = pbReplace('~<div class="works-mitra-wrap" id="karya-mitra">~', static function (): string {
                return '<div class="works-mitra-wrap" id="karya-mitra" hidden>';
            }, $html, 1);
        }
    } elseif ($activeServices !== [] && strpos($html, '<div class="works">') !== false) {
        $worksHtml = implode('', array_map($renderWorkCard, $activeServices));
        $html = pbReplace('~(<div class="works">).*?(</div>\s*</section>)~s', static function (array $m) use ($worksHtml): string {
            return $m[1] . $worksHtml . $m[2];
        }, $html, 1);
    }

    // 3. Render daftar layanan di tentang-kami.html (.service-list) secara dinamis
    if ($activeServices !== [] && strpos($html, '<div class="service-list">') !== false) {
        $listHtml = '';
        foreach ($activeServices as $svc) {
            $id = $svc['id'];
            $role = pbNormalizeServiceRole((string)($svc['role'] ?? 'unit'), $id);
            $roleLabel = pbServiceRoleLabel($role);
            $img = (string)($data['images'][$id] ?? $svc['image'] ?? '');
            $initial = strtoupper(substr($svc['name'], 0, 1)) ?: 'P';
            $mediaHtml = ($img !== '' && pbIsSafeImage($img))
                ? '<img src="' . pbEsc($img) . '" width="600" height="400" alt="' . pbEsc($svc['name']) . '" loading="lazy" decoding="async">'
                : '<div style="width:220px;height:140px;border-radius:5px;display:grid;place-items:center;background:var(--teal);color:#fff;font-family:var(--display);font-weight:800;font-size:2rem;" aria-hidden="true">' . pbEsc($initial) . '</div>';
            $targetAttr = !empty($svc['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
            $listHtml .= '<article class="service">'
                . $mediaHtml
                . '<div><span class="service-role">' . pbEsc($roleLabel) . '</span><h3>' . pbEsc($svc['name']) . '</h3><p>' . pbEsc($svc['description']) . '</p></div>'
                . '<a href="' . pbEsc($svc['url']) . '"' . $targetAttr . '>' . pbEsc($svc['link_label']) . '</a>'
                . '</article>';
        }
        if ($listHtml !== '') {
            $html = pbReplace('~(<div class="service-list">).*?(</div>\s*</section>)~s', static function (array $m) use ($listHtml): string {
                return $m[1] . $listHtml . $m[2];
            }, $html, 1);
        }
    }

    // Tautan layanan yang tersisa (mis. di photo-grid tentang-kami.html)
    $html = pbReplace('~<a\b[^>]*\bdata-service-link="([a-z0-9]+)"[^>]*>~i', static function (array $m) use ($data): string {
        $url = $data['urls'][$m[1]] ?? '';
        return pbIsSafeUrl($url) ? pbSetAttr($m[0], 'href', $url) : $m[0];
    }, $html);

    // Nama dan deskripsi layanan yang tersisa
    $textFields = ['data-service-name' => 'names', 'data-service-description' => 'descriptions'];
    foreach ($textFields as $attribute => $key) {
        $pattern = '~(<([a-z0-9]+)\b[^>]*\b' . preg_quote($attribute, '~') . '="([a-z0-9]+)"[^>]*>)([^<]*)(</\2>)~i';
        $html = pbReplace($pattern, static function (array $m) use ($data, $key): string {
            $value = $data[$key][$m[3]] ?? '';
            return $value === '' ? $m[0] : $m[1] . pbEsc($value) . $m[5];
        }, $html);
    }

    // Sinkronkan JSON-LD Organization.sameAs & ItemList karya di index.html
    if ($activeServices !== []) {
        $sameAs = [];
        $itemList = [];
        $pos = 1;
        foreach ($activeServices as $svc) {
            $rawUrl = (string)($svc['url'] ?? '');
            $role = pbNormalizeServiceRole((string)($svc['role'] ?? 'unit'), (string)($svc['id'] ?? ''));
            if (preg_match('~^https?://~i', $rawUrl) === 1) {
                $absUrl = $rawUrl;
                if ($role !== 'mitra') {
                    $sameAs[] = $rawUrl;
                }
            } elseif (strpos($rawUrl, '#') === 0) {
                $absUrl = 'https://pojokberkah.online/#karya';
            } else {
                $absUrl = 'https://pojokberkah.online/' . ltrim($rawUrl, '/');
            }
            $itemList[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'item' => [
                    '@type' => 'CreativeWork',
                    'name' => $svc['name'],
                    'description' => $svc['description'],
                    'url' => $absUrl,
                    'creator' => [
                        '@type' => 'Organization',
                        'name' => 'Pojok Berkah',
                        'url' => 'https://pojokberkah.online/',
                    ],
                ],
            ];
        }
        $sameAsJson = json_encode(array_values(array_unique($sameAs)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if (is_string($sameAsJson)) {
            $html = pbReplace('~(<script type="application/ld\+json">\{"@context":"https://schema\.org","@type":"Organization",.*?"sameAs":)\[[^\]]*\](.*?</script>)~s', static function (array $m) use ($sameAsJson): string {
                return $m[1] . $sameAsJson . $m[2];
            }, $html, 1);
        }
        $worksSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Karya dan produk Pojok Berkah',
            'itemListElement' => $itemList,
        ];
        $worksJson = json_encode($worksSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if (is_string($worksJson)) {
            $html = pbReplace('~<script type="application/ld\+json">\{"@context":"https://schema\.org","@type":"ItemList","name":"Karya dan produk Pojok Berkah",.*?</script>~s', static function () use ($worksJson): string {
                return '<script type="application/ld+json">' . $worksJson . '</script>';
            }, $html, 1);
        }
    }

    return $html;
}

function pbApplyArticles(string $html, array $data): string
{
    if ($data['articles'] === []) {
        return $html;
    }

    $cards = '';
    foreach ($data['articles'] as $article) {
        $url = 'artikel/' . rawurlencode($article['slug']) . '.html';
        $cards .= '<article class="latest-article-card reveal">';
        if ($article['image_url'] !== '') {
            $cards .= '<img class="latest-article-cover" src="' . pbEsc($article['image_url']) . '" alt="'
                . pbEsc($article['image_alt']) . '" loading="lazy" decoding="async">';
        }
        $cards .= '<h3><a href="' . pbEsc($url) . '">' . pbEsc($article['title']) . '</a></h3>'
            . '<p>' . pbEsc($article['excerpt']) . '</p>'
            . '<a class="card-link" href="' . pbEsc($url) . '">Baca artikel</a></article>';
    }

    $filled = pbReplace('~(<div class="latest-article-grid" id="latest-article-list">)</div>~', static function (array $m) use ($cards): string {
        return $m[1] . $cards . '</div>';
    }, $html, 1);
    if ($filled === $html) {
        return $html;
    }

    return pbReplace('~<section\b[^>]*\bid="artikel"[^>]*>~i', static function (array $m): string {
        return pbRemoveHidden($m[0]);
    }, $filled, 1);
}

function pbApplyFaq(string $html, array $data): string
{
    // Tanpa item valid dari CMS, FAQ bawaan HTML dipertahankan.
    if ($data['faq'] === []) {
        return $html;
    }

    $items = '';
    $faqEntities = [];
    foreach ($data['faq'] as $item) {
        $items .= '<details><summary>' . pbEsc($item['question']) . '</summary><p>' . pbEsc($item['answer']) . '</p></details>';
        $faqEntities[] = [
            '@type' => 'Question',
            'name' => $item['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $item['answer'],
            ],
        ];
    }

    $html = pbReplace('~(<div class="faq[^"]*">)(?:(?!</div>).)*(</div>)~s', static function (array $m) use ($items): string {
        return $m[1] . $items . $m[2];
    }, $html, 1);

    // Sinkronkan juga schema FAQPage JSON-LD di <head> agar data terstruktur tetap cocok dengan konten
    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faqEntities,
    ];
    $jsonLd = json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if (is_string($jsonLd)) {
        $html = pbReplace('~<script type="application/ld\+json">\{"@context":"https://schema\.org","@type":"FAQPage",.*?</script>~s', static function () use ($jsonLd): string {
            return '<script type="application/ld+json">' . $jsonLd . '</script>';
        }, $html, 1);
    }

    return $html;
}

/** Titik masuk: terima HTML template + settings, kembalikan HTML final. */
function pbRenderPublicPage(string $html, array $settings, ?string &$renderStatus = null): string
{
    $originalHtml = $html;
    try {
        $data = pbPublicData($settings);
        $html = pbApplyYear($html);
        $html = pbApplyWhatsApp($html, $data);
        $html = pbApplyImages($html, $data);
        $html = pbApplyServices($html, $data);
        $html = pbApplyArticles($html, $data);
        $html = pbApplyFaq($html, $data);
        $renderStatus = 'ok';
    } catch (Throwable $error) {
        $renderStatus = 'err:' . get_class($error) . '@' . $error->getLine();
        error_log(sprintf(
            '[Pojok Berkah] Public page rendering failed (%s at line %d): %s',
            get_class($error),
            $error->getLine(),
            $error->getMessage()
        ));
        return $originalHtml;
    }
    return $html;
}
