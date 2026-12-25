<?php
declare(strict_types=1);

if (!defined('POJOK_BERKAH_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../lib/security.php';
require_once __DIR__ . '/../lib/storage.php';

$defaultServiceNames = [
    'tryout' => 'Tryout TKA',
    'gadai' => 'Gadai BPKB',
    'kitchen' => 'Alfi Kitchen',
    'momabread' => 'Moma Bread',
    'tigafarm' => 'Tiga Farm',
    'parkir' => 'Aplikasi Parkir',
];

$defaultServiceUrls = [
    'tryout' => 'https://tryout.pojokberkah.online',
    'gadai' => 'https://gadai.pojokberkah.online',
    'kitchen' => 'https://kitchen.pojokberkah.online',
    'momabread' => 'https://momabread.web.id',
    'tigafarm' => 'https://www.tigafarm.web.id',
    'parkir' => 'https://parkir.pojokberkah.online',
];

$defaultServiceDescriptions = [
    'tryout' => 'Latihan soal dan simulasi ujian TKA untuk persiapan seleksi cpns.',
    'gadai' => 'Informasi simulasi gadai BPKB dengan estimasi nilai jaminan.',
    'kitchen' => 'Puding berlapis buah, dessert dalam kemasan praktis, dan salad buah bersaus creamy.',
    'momabread' => 'Roti lembut rasa rumahan, dipanggang setiap hari untuk sarapan hingga hantaran.',
    'tigafarm' => 'Telur segar berkualitas langsung dari kandang, mudah dipesan lewat WhatsApp.',
    'parkir' => 'Sistem manajemen parkir digital untuk lingkungan perkantoran dan perumahan.',
];

$defaultServiceTags = [
    'tryout' => ['TKA', 'CPNS', 'Seleksi'],
    'gadai' => ['BPKB', 'Gadai', 'Simulasi'],
    'kitchen' => ['Dessert', 'Buatan Rumahan', 'Alfi Kitchen'],
    'momabread' => ['Roti', 'Bakery', 'Moma Bread'],
    'tigafarm' => ['Telur Segar', 'Peternakan', 'Tiga Farm'],
    'parkir' => ['Parkir', 'Digital', 'Sistem'],
];

function handleSaveServiceNames(array $settings, string $storagePath, string $csrf, bool $isAuthenticated, string &$flash): array
{
    global $defaultServiceNames;
    if (!$isAuthenticated) {
        return $settings;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $settings;
    }

    $submittedCsrf = $_POST['csrf'] ?? '';
    if (!verifyCsrf($submittedCsrf, $csrf)) {
        http_response_code(403);
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action !== 'save_service_names') {
        return $settings;
    }

    $names = [];
    foreach ($defaultServiceNames as $slot => $defaultName) {
        $name = trim($_POST['service_names'][$slot] ?? '');
        if ($name === '' || strlen($name) > 400) {
            $flash = 'Nama layanan wajib diisi dan maksimal 400 karakter.';
            return $settings;
        }
        $names[$slot] = $name;
    }

    $updatedSettings = $settings;
    $updatedSettings['service_names'] = $names;
    if (!saveSettings($storagePath, $updatedSettings)) {
        $flash = 'Nama layanan tidak dapat disimpan. Pastikan folder data bisa ditulis oleh PHP.';
        return $settings;
    }

    $flash = 'Nama layanan berhasil diperbarui.';
    return $updatedSettings;
}

function handleSaveServiceDescriptions(array $settings, string $storagePath, string $csrf, bool $isAuthenticated, string &$flash): array
{
    global $defaultServiceDescriptions;
    if (!$isAuthenticated) {
        return $settings;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $settings;
    }

    $submittedCsrf = $_POST['csrf'] ?? '';
    if (!verifyCsrf($submittedCsrf, $csrf)) {
        http_response_code(403);
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action !== 'save_service_descriptions') {
        return $settings;
    }

    $descriptions = [];
    foreach ($defaultServiceDescriptions as $slot => $defaultDescription) {
        $description = trim($_POST['service_descriptions'][$slot] ?? '');
        if ($description === '' || strlen($description) > 500) {
            $flash = 'Deskripsi wajib diisi dan maksimal 500 karakter.';
            return $settings;
        }
        $descriptions[$slot] = $description;
    }

    $updatedSettings = $settings;
    $updatedSettings['service_descriptions'] = $descriptions;
    if (!saveSettings($storagePath, $updatedSettings)) {
        $flash = 'Deskripsi layanan tidak dapat disimpan. Pastikan folder data bisa ditulis oleh PHP.';
        return $settings;
    }

    $flash = 'Deskripsi layanan berhasil diperbarui.';
    return $updatedSettings;
}
function handleSaveServiceUrls(array $settings, string $storagePath, string $csrf, bool $isAuthenticated, string &$flash): array
{
    global $defaultServiceUrls;
    if (!$isAuthenticated) {
        return $settings;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $settings;
    }

    $submittedCsrf = $_POST['csrf'] ?? '';
    if (!verifyCsrf($submittedCsrf, $csrf)) {
        http_response_code(403);
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action !== 'save_service_urls') {
        return $settings;
    }

    $urls = [];
    foreach ($defaultServiceUrls as $slot => $defaultUrl) {
        $url = trim($_POST['service_urls'][$slot] ?? '');
        if ($url === '') {
            $flash = 'Masukkan URL penuh yang valid dengan awalan http:// atau https:// untuk setiap layanan.';
            return $settings;
        }
        $normalized = normalizeServiceUrl($url);
        if ($normalized === null) {
            $flash = 'Masukkan URL penuh yang valid dengan awalan http:// atau https:// untuk setiap layanan.';
            return $settings;
        }
        $urls[$slot] = $normalized;
    }

    $updatedSettings = $settings;
    $updatedSettings['service_urls'] = $urls;
    if (!saveSettings($storagePath, $updatedSettings)) {
        $flash = 'Alamat layanan tidak dapat disimpan. Pastikan folder data bisa ditulis oleh PHP.';
        return $settings;
    }

    $flash = 'Alamat layanan berhasil diperbarui.';
    return $updatedSettings;
}

function handleSaveServiceTags(array $settings, string $storagePath, string $csrf, bool $isAuthenticated, string &$flash): array
{
    global $defaultServiceTags;
    if (!$isAuthenticated) {
        return $settings;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $settings;
    }

    $submittedCsrf = $_POST['csrf'] ?? '';
    if (!verifyCsrf($submittedCsrf, $csrf)) {
        http_response_code(403);
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action !== 'save_service_tags') {
        return $settings;
    }

    $tags = [];
    foreach ($defaultServiceTags as $slot => $defaultTags) {
        $raw = trim($_POST['service_tags'][$slot] ?? '');
        $tagList = [];
        if ($raw !== '') {
            $lines = explode("\n", $raw);
            foreach ($lines as $line) {
                $tag = trim($line);
                if ($tag !== '' && count($tagList) < 8 && strlen($tag) <= 60) {
                    $tagList[] = $tag;
                }
            }
        }
        $tags[$slot] = $tagList;
    }

    $updatedSettings = $settings;
    $updatedSettings['service_tags'] = $tags;
    if (!saveSettings($storagePath, $updatedSettings)) {
        $flash = 'Tag layanan tidak dapat disimpan. Pastikan folder data bisa ditulis oleh PHP.';
        return $settings;
    }

    $flash = 'Tag layanan berhasil diperbarui.';
    return $updatedSettings;
}
