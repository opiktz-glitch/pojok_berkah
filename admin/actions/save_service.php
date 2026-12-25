<?php
declare(strict_types=1);

if (!defined('POJOK_BERKAH_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../lib/security.php';
require_once __DIR__ . '/../lib/storage.php';
require_once __DIR__ . '/../lib/services.php';

function handleSaveServices(array $settings, string $storagePath, string $csrf, bool $isAuthenticated, string &$flash): array
{
    if (!$isAuthenticated || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $settings;
    }

    $submittedCsrf = $_POST['csrf'] ?? '';
    if (!verifyCsrf($submittedCsrf, $csrf)) {
        http_response_code(403);
        exit;
    }

    $action = (string)($_POST['action'] ?? '');
    if (!in_array($action, ['add_service', 'save_services_list', 'move_service_up', 'move_service_down', 'delete_service'], true)) {
        return $settings;
    }

    $services = pbLoadServices($settings);

    if ($action === 'add_service') {
        $name = trim((string)($_POST['new_service_name'] ?? ''));
        $role = pbNormalizeServiceRole((string)($_POST['new_service_role'] ?? 'unit'));
        $urlRaw = trim((string)($_POST['new_service_url'] ?? ''));
        $desc = trim((string)($_POST['new_service_description'] ?? ''));
        $label = trim((string)($_POST['new_service_link_label'] ?? '')) ?: 'Kunjungi situs';
        $newTab = !empty($_POST['new_service_new_tab']);
        $showHero = !empty($_POST['new_service_show_in_hero']);

        if ($name === '' || mb_strlen($name) > 100) {
            $flash = 'Nama layanan wajib diisi (maksimal 100 karakter).';
            return $settings;
        }
        $url = pbNormalizeServiceLink($urlRaw);
        if ($url === null) {
            $flash = 'Masukkan URL valid (https://...) atau path internal (mis. tryout/).';
            return $settings;
        }
        if ($desc === '' || mb_strlen($desc) > 500) {
            $flash = 'Deskripsi layanan wajib diisi (maksimal 500 karakter).';
            return $settings;
        }

        $usedIds = array_column($services, 'id');
        $newId = pbSlugServiceId($name, $usedIds);
        $services[] = [
            'id' => $newId,
            'name' => $name,
            'role' => $role,
            'url' => $url,
            'description' => $desc,
            'link_label' => mb_substr($label, 0, 60),
            'new_tab' => $newTab,
            'show_in_hero' => $showHero,
            'active' => true,
            'image' => '',
        ];

        $updatedSettings = $settings;
        $updatedSettings['services'] = $services;
        if (!saveSettings($storagePath, $updatedSettings)) {
            $flash = 'Layanan baru tidak dapat disimpan. Pastikan folder data bisa ditulis oleh PHP.';
            return $settings;
        }
        $flash = 'Layanan "' . $name . '" berhasil ditambahkan.';
        return $updatedSettings;
    }

    if ($action === 'move_service_up' || $action === 'move_service_down') {
        $targetId = (string)($_POST['service_id'] ?? '');
        $idx = null;
        foreach ($services as $i => $svc) {
            if ($svc['id'] === $targetId) {
                $idx = $i;
                break;
            }
        }
        if ($idx !== null) {
            $swap = $action === 'move_service_up' ? $idx - 1 : $idx + 1;
            if (isset($services[$swap])) {
                $tmp = $services[$idx];
                $services[$idx] = $services[$swap];
                $services[$swap] = $tmp;
                $updatedSettings = $settings;
                $updatedSettings['services'] = array_values($services);
                if (saveSettings($storagePath, $updatedSettings)) {
                    $flash = 'Urutan layanan diperbarui.';
                    return $updatedSettings;
                }
            }
        }
        return $settings;
    }

    if ($action === 'delete_service') {
        $targetId = (string)($_POST['service_id'] ?? '');
        if (count($services) <= 1) {
            $flash = 'Minimal satu layanan harus tetap ada.';
            return $settings;
        }
        $filtered = array_values(array_filter($services, static fn(array $s): bool => $s['id'] !== $targetId));
        if (count($filtered) === count($services)) {
            return $settings;
        }
        $updatedSettings = $settings;
        $updatedSettings['services'] = $filtered;
        if (!saveSettings($storagePath, $updatedSettings)) {
            $flash = 'Layanan gagal dihapus.';
            return $settings;
        }
        $flash = 'Layanan berhasil dihapus.';
        return $updatedSettings;
    }

    // save_services_list
    $posted = $_POST['services'] ?? [];
    if (!is_array($posted)) {
        return $settings;
    }

    $updatedList = [];
    foreach ($services as $svc) {
        $id = $svc['id'];
        if (!isset($posted[$id]) || !is_array($posted[$id])) {
            $updatedList[] = $svc;
            continue;
        }
        $row = $posted[$id];
        $name = trim((string)($row['name'] ?? ''));
        $url = pbNormalizeServiceLink((string)($row['url'] ?? ''));
        $desc = trim((string)($row['description'] ?? ''));
        $label = trim((string)($row['link_label'] ?? '')) ?: 'Kunjungi situs';

        if ($name === '' || mb_strlen($name) > 100 || $url === null || $desc === '' || mb_strlen($desc) > 500) {
            $flash = 'Periksa kembali nama, URL, dan deskripsi pada "' . ($name !== '' ? $name : $svc['name']) . '".';
            return $settings;
        }

        $svc['name'] = $name;
        $svc['role'] = pbNormalizeServiceRole((string)($row['role'] ?? ($svc['role'] ?? 'unit')), $id);
        $svc['url'] = $url;
        $svc['description'] = $desc;
        $svc['link_label'] = mb_substr($label, 0, 60);
        $svc['new_tab'] = !empty($row['new_tab']);
        $svc['show_in_hero'] = !empty($row['show_in_hero']);
        $svc['active'] = !empty($row['active']);
        $updatedList[] = $svc;
    }

    $updatedSettings = $settings;
    $updatedSettings['services'] = $updatedList;
    if (!saveSettings($storagePath, $updatedSettings)) {
        $flash = 'Daftar layanan tidak dapat disimpan. Pastikan folder data bisa ditulis oleh PHP.';
        return $settings;
    }

    $flash = 'Daftar layanan & akses langsung berhasil disimpan.';
    return $updatedSettings;
}
