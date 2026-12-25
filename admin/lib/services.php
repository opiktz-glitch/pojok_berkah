<?php
declare(strict_types=1);

if (!defined('POJOK_BERKAH_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/normalize.php';

function pbDefaultServices(): array
{
    return [
        [
            'id' => 'tryout',
            'name' => 'Tryout TKA',
            'role' => 'unit',
            'url' => 'tryout/',
            'description' => 'Latihan soal TKA online lengkap dengan pembahasan untuk siswa dan guru.',
            'link_label' => 'Lihat Tryout TKA',
            'new_tab' => true,
            'show_in_hero' => true,
            'active' => true,
            'image' => 'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?auto=format&fit=crop&w=960&q=80',
        ],
        [
            'id' => 'kitchen',
            'name' => 'Alfi Kitchen',
            'role' => 'unit',
            'url' => 'https://kitchen.pojokberkah.online',
            'description' => 'Dessert dan salad buah buatan rumahan, selalu segar.',
            'link_label' => 'Kunjungi situs',
            'new_tab' => true,
            'show_in_hero' => true,
            'active' => true,
            'image' => 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=960&q=80',
        ],
        [
            'id' => 'parkir',
            'name' => 'Aplikasi Parkir',
            'role' => 'aplikasi',
            'url' => '#kontak',
            'description' => 'Pencatatan kendaraan, pengelolaan slot, dan laporan harian.',
            'link_label' => 'Tanya via WhatsApp',
            'new_tab' => false,
            'show_in_hero' => true,
            'active' => true,
            'image' => 'https://images.unsplash.com/photo-1449824903919-6a436d8f2099?auto=format&fit=crop&w=960&q=80',
        ],
        [
            'id' => 'gadai',
            'name' => 'Gadai BPKB',
            'role' => 'mitra',
            'url' => 'https://gadai.pojokberkah.online',
            'description' => 'Simulasi pencairan dana dengan jaminan BPKB di tiga kota.',
            'link_label' => 'Kunjungi situs',
            'new_tab' => true,
            'show_in_hero' => false,
            'active' => true,
            'image' => 'https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?auto=format&fit=crop&w=960&q=80',
        ],
        [
            'id' => 'momabread',
            'name' => 'Moma Bread',
            'role' => 'mitra',
            'url' => 'https://momabread.web.id',
            'description' => 'Roti lembut rasa rumahan, dipanggang setiap hari untuk sarapan hingga hantaran.',
            'link_label' => 'Kunjungi situs',
            'new_tab' => true,
            'show_in_hero' => false,
            'active' => true,
            'image' => '',
        ],
        [
            'id' => 'tigafarm',
            'name' => 'Tiga Farm',
            'role' => 'mitra',
            'url' => 'https://www.tigafarm.web.id',
            'description' => 'Telur segar berkualitas langsung dari kandang, mudah dipesan lewat WhatsApp.',
            'link_label' => 'Kunjungi situs',
            'new_tab' => true,
            'show_in_hero' => false,
            'active' => true,
            'image' => '',
        ],
    ];
}

function pbNormalizeServiceRole(string $role, string $fallbackId = '', string $fallbackUrl = ''): string
{
    $role = strtolower(trim($role));
    if (in_array($role, ['unit', 'aplikasi', 'mitra'], true)) {
        return $role;
    }
    $idLower = strtolower($fallbackId);
    $urlLower = strtolower($fallbackUrl);
    if (
        in_array($idLower, ['gadai', 'gadaibpkb', 'momabread', 'tigafarm'], true)
        || strpos($urlLower, 'gadai.') !== false
        || strpos($urlLower, 'momabread.web.id') !== false
        || strpos($urlLower, 'tigafarm.web.id') !== false
    ) {
        return 'mitra';
    }
    if ($idLower === 'parkir' || strpos($idLower, 'parkir') !== false) {
        return 'aplikasi';
    }
    return 'unit';
}

function pbServiceRoleLabel(string $role): string
{
    return match (pbNormalizeServiceRole($role)) {
        'aplikasi' => 'Aplikasi Kami',
        'mitra' => 'Website Mitra',
        default => 'Unit Usaha',
    };
}

function pbNormalizeServiceLink(string $value): ?string
{
    $value = trim($value);
    if ($value === '' || strlen($value) > 2048) {
        return null;
    }
    if (preg_match('~^(?:[a-z0-9_-]+(?:/[a-z0-9_.-]*)*|#[a-z0-9_-]+)$~i', $value) === 1) {
        return $value;
    }
    return normalizeServiceUrl($value);
}

function pbSlugServiceId(string $name, array $usedIds = []): string
{
    $base = preg_replace('/[^a-z0-9]+/', '', strtolower(trim($name)));
    if ($base === null || $base === '') {
        $base = 'layanan';
    }
    $base = substr($base, 0, 24);
    $candidate = $base;
    $n = 2;
    while (in_array($candidate, $usedIds, true)) {
        $candidate = substr($base, 0, 20) . $n;
        $n++;
    }
    return $candidate;
}

function pbLoadServices(array $settings): array
{
    $storedImages = isset($settings['images']) && is_array($settings['images']) ? $settings['images'] : [];

    if (isset($settings['services']) && is_array($settings['services']) && count($settings['services']) > 0) {
        $clean = [];
        $usedIds = [];
        foreach ($settings['services'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string)($row['name'] ?? ''));
            $url = pbNormalizeServiceLink((string)($row['url'] ?? ''));
            if ($name === '' || $url === null) {
                continue;
            }
            $id = preg_replace('/[^a-z0-9]+/', '', strtolower((string)($row['id'] ?? '')));
            if ($id === null || $id === '' || in_array($id, $usedIds, true)) {
                $id = pbSlugServiceId($name, $usedIds);
            }
            $usedIds[] = $id;
            $image = trim((string)($row['image'] ?? ''));
            if ($image === '' && isset($storedImages[$id]) && is_string($storedImages[$id])) {
                $image = $storedImages[$id];
            }
            $clean[] = [
                'id' => $id,
                'name' => $name,
                'role' => pbNormalizeServiceRole((string)($row['role'] ?? ''), $id, $url),
                'url' => $url,
                'description' => trim((string)($row['description'] ?? '')),
                'link_label' => trim((string)($row['link_label'] ?? '')) ?: 'Kunjungi situs',
                'new_tab' => !empty($row['new_tab']),
                'show_in_hero' => !empty($row['show_in_hero']),
                'active' => array_key_exists('active', $row) ? (bool)$row['active'] : true,
                'image' => $image,
            ];
        }
        if (count($clean) > 0) {
            return $clean;
        }
    }

    // Auto-migrasi dari format slot lama (service_names, service_urls, service_descriptions, images)
    $legacyNames = isset($settings['service_names']) && is_array($settings['service_names']) ? $settings['service_names'] : [];
    $legacyUrls = isset($settings['service_urls']) && is_array($settings['service_urls']) ? $settings['service_urls'] : [];
    $legacyDescs = isset($settings['service_descriptions']) && is_array($settings['service_descriptions']) ? $settings['service_descriptions'] : [];

    $services = pbDefaultServices();
    foreach ($services as &$svc) {
        $id = $svc['id'];
        if (isset($legacyNames[$id]) && is_string($legacyNames[$id]) && trim($legacyNames[$id]) !== '') {
            $svc['name'] = trim($legacyNames[$id]);
        }
        // Pertahankan tryout/ dan #kontak kecuali admin pernah mengubah URL-nya secara eksplisit
        if ($id !== 'tryout' && $id !== 'parkir' && isset($legacyUrls[$id]) && is_string($legacyUrls[$id])) {
            $norm = pbNormalizeServiceLink($legacyUrls[$id]);
            if ($norm !== null) {
                $svc['url'] = $norm;
            }
        }
        if (isset($legacyDescs[$id]) && is_string($legacyDescs[$id]) && trim($legacyDescs[$id]) !== '') {
            $svc['description'] = trim($legacyDescs[$id]);
        }
        if (isset($storedImages[$id]) && is_string($storedImages[$id]) && trim($storedImages[$id]) !== '') {
            $svc['image'] = trim($storedImages[$id]);
        }
    }
    unset($svc);

    return $services;
}
