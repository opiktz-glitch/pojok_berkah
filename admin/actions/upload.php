<?php
declare(strict_types=1);

if (!defined('POJOK_BERKAH_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../lib/security.php';
require_once __DIR__ . '/../lib/storage.php';
require_once __DIR__ . '/../lib/services.php';

function pbAllowedImageSlots(array $settings): array
{
    $slots = ['logo' => 'Logo situs'];
    foreach (pbLoadServices($settings) as $svc) {
        $slots[$svc['id']] = $svc['name'];
    }
    return $slots;
}

function handleUploadImage(array $settings, string $storagePath, string $csrf, bool $isAuthenticated, string &$flash): array
{
    $imageSlots = pbAllowedImageSlots($settings);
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

    if ($action !== 'upload_image') {
        return $settings;
    }

    $imageSlot = $_POST['image_slot'] ?? '';
    if (!array_key_exists($imageSlot, $imageSlots)) {
        $flash = 'Slot gambar tidak valid.';
        return $settings;
    }

    if (!isset($_FILES['service_image']) || $_FILES['service_image']['error'] !== UPLOAD_ERR_OK) {
        $flash = 'Gagal mengunggah gambar.';
        return $settings;
    }

    $file = $_FILES['service_image'];
    if (!is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
        $flash = 'Gagal mengunggah gambar.';
        return $settings;
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $flash = 'Ukuran gambar maksimal 5 MB.';
        return $settings;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string)$file['tmp_name']);
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowedTypes, true) || @getimagesize((string)$file['tmp_name']) === false) {
        $flash = 'Format gambar tidak didukung. Gunakan JPEG, PNG, atau WebP yang valid.';
        return $settings;
    }

    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $ext = $extMap[$mime] ?? 'jpg';
    $uploadDir = dirname($storagePath) . '/uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        $flash = 'Folder upload tidak bisa dibuat.';
        return $settings;
    }
    $destFile = $uploadDir . '/service_' . $imageSlot . '.' . $ext;
    $destinationExisted = is_file($destFile);
    $previousData = $destinationExisted ? file_get_contents($destFile) : null;
    if ($destinationExisted && $previousData === false) {
        $flash = 'Gambar lama tidak dapat dicadangkan.';
        return $settings;
    }
    $restoreDestination = static function () use ($destinationExisted, $destFile, $previousData): bool {
        if ($destinationExisted) {
            return file_put_contents($destFile, $previousData, LOCK_EX) !== false;
        }
        return !is_file($destFile) || unlink($destFile);
    };

    $imageData = file_get_contents((string)$file['tmp_name']);
    if ($imageData === false) {
        $flash = 'Gagal membaca file gambar.';
        return $settings;
    }
    if (file_put_contents($destFile, $imageData, LOCK_EX) === false) {
        $flash = 'Gagal menyimpan file gambar.';
        if (!$restoreDestination()) {
            $flash .= ' File gambar sebelumnya gagal dipulihkan.';
        }
        return $settings;
    }

    $updatedSettings = $settings;
    if (!isset($updatedSettings['images'])) {
        $updatedSettings['images'] = [];
    }
    $newImagePath = 'data/uploads/service_' . $imageSlot . '.' . $ext . '?v=' . substr(sha1($imageData), 0, 8);
    $updatedSettings['images'][$imageSlot] = $newImagePath;
    if ($imageSlot !== 'logo' && isset($updatedSettings['services']) && is_array($updatedSettings['services'])) {
        foreach ($updatedSettings['services'] as &$svc) {
            if (is_array($svc) && ($svc['id'] ?? '') === $imageSlot) {
                $svc['image'] = $newImagePath;
            }
        }
        unset($svc);
    }

    if (!saveSettings($storagePath, $updatedSettings)) {
        $flash = 'Gambar tidak dapat disimpan. Pastikan folder data bisa ditulis oleh PHP.';
        if (!$restoreDestination()) {
            $flash .= ' File gambar sebelumnya gagal dipulihkan.';
        }
        return $settings;
    }

    $cleanupFailed = false;
    foreach (['jpg', 'png', 'webp'] as $oldExt) {
        $oldFile = $uploadDir . '/service_' . $imageSlot . '.' . $oldExt;
        if (is_file($oldFile) && $oldExt !== $ext && !unlink($oldFile)) {
            $cleanupFailed = true;
        }
    }
    $flash = $cleanupFailed
        ? 'Peringatan: gambar berhasil diunggah, tetapi file gambar lama tidak dapat dibersihkan.'
        : 'Gambar berhasil diunggah.';
    return $updatedSettings;
}

function handleRemoveImage(array $settings, string $storagePath, string $csrf, bool $isAuthenticated, string &$flash): array
{
    $imageSlots = pbAllowedImageSlots($settings);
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

    if ($action !== 'remove_image') {
        return $settings;
    }

    $imageSlot = $_POST['image_slot'] ?? '';
    if (!array_key_exists($imageSlot, $imageSlots)) {
        $flash = 'Slot gambar tidak valid.';
        return $settings;
    }

    $updatedSettings = $settings;
    if (!isset($updatedSettings['images'])) {
        $updatedSettings['images'] = [];
    }
    unset($updatedSettings['images'][$imageSlot]);
    if ($imageSlot !== 'logo' && isset($updatedSettings['services']) && is_array($updatedSettings['services'])) {
        foreach ($updatedSettings['services'] as &$svc) {
            if (is_array($svc) && ($svc['id'] ?? '') === $imageSlot) {
                $svc['image'] = '';
            }
        }
        unset($svc);
    }

    if (!saveSettings($storagePath, $updatedSettings)) {
        $flash = 'Gagal mengembalikan gambar bawaan. Pastikan folder data bisa ditulis oleh PHP.';
        return $settings;
    }

    $uploadDir = dirname($storagePath) . '/uploads';
    $cleanupFailed = false;
    foreach (['jpg', 'png', 'webp'] as $ext) {
        $oldFile = $uploadDir . '/service_' . $imageSlot . '.' . $ext;
        if (is_file($oldFile) && !unlink($oldFile)) {
            $cleanupFailed = true;
        }
    }

    $flash = $cleanupFailed
        ? 'Peringatan: gambar kembali ke bawaan, tetapi file gambar lama tidak dapat dihapus.'
        : 'Gambar kembali ke bawaan.';
    return $updatedSettings;
}
