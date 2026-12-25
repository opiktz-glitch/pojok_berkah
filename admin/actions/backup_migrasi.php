<?php
declare(strict_types=1);

if (!defined('POJOK_BERKAH_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../lib/security.php';
require_once __DIR__ . '/../lib/normalize.php';
require_once __DIR__ . '/../lib/storage.php';
require_once __DIR__ . '/../lib/services.php';
require_once __DIR__ . '/../lib/migrations.php';

function pbSanitizeRestoredSettings(array $incoming, array $currentSettings, bool $restorePassword): ?array
{
    $wa = normalizeWhatsAppNumber((string)($incoming['wa_number'] ?? ($currentSettings['wa_number'] ?? '6287724039666')));
    if ($wa === null) {
        $wa = (string)($currentSettings['wa_number'] ?? '6287724039666');
    }

    $passwordHash = (string)($currentSettings['password_hash'] ?? '');
    if ($restorePassword && !empty($incoming['password_hash']) && is_string($incoming['password_hash'])) {
        $passwordHash = $incoming['password_hash'];
    }

    $clean = [
        'wa_number' => $wa,
        'password_hash' => $passwordHash,
        'schema_version' => pbCurrentSchemaVersion($incoming),
    ];

    if ($clean['schema_version'] === 'v0') {
        $clean['schema_version'] = pbCurrentSchemaVersion($currentSettings);
    }

    if (isset($incoming['services']) && is_array($incoming['services'])) {
        $clean['services'] = pbLoadServices(['services' => $incoming['services'], 'images' => $incoming['images'] ?? []]);
    } else {
        $clean['services'] = pbLoadServices($incoming);
    }

    if (isset($incoming['images']) && is_array($incoming['images'])) {
        $images = [];
        foreach ($incoming['images'] as $slot => $val) {
            if (!is_string($slot) || !is_string($val)) {
                continue;
            }
            $slotKey = preg_replace('/[^a-z0-9_-]/i', '', $slot);
            if ($slotKey !== '' && ($val === '' || pbIsSafeImage($val))) {
                $images[$slotKey] = $val;
            }
        }
        $clean['images'] = $images;
    }

    if (isset($incoming['faq']) && is_array($incoming['faq'])) {
        $faq = [];
        foreach (array_slice($incoming['faq'], 0, 30) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $q = trim((string)($row['question'] ?? ''));
            $a = trim((string)($row['answer'] ?? ''));
            if ($q !== '' && $a !== '') {
                $faq[] = [
                    'question' => mb_substr($q, 0, 300),
                    'answer' => mb_substr($a, 0, 2000),
                ];
            }
        }
        $clean['faq'] = $faq;
    }

    if (isset($incoming['articles']) && is_array($incoming['articles'])) {
        $articles = [];
        foreach ($incoming['articles'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $title = trim((string)($row['title'] ?? ''));
            $slug = trim((string)($row['slug'] ?? ''));
            if ($title === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                continue;
            }
            $img = (string)($row['image'] ?? '');
            if ($img !== '' && !pbIsSafeImage($img)) {
                $img = '';
            }
            $articles[] = [
                'id' => (string)($row['id'] ?? $slug),
                'title' => mb_substr($title, 0, 200),
                'slug' => $slug,
                'summary' => mb_substr(trim((string)($row['summary'] ?? '')), 0, 400),
                'content' => (string)($row['content'] ?? ''),
                'status' => ($row['status'] ?? '') === 'published' ? 'published' : 'draft',
                'image' => $img,
                'image_alt' => mb_substr(trim((string)($row['image_alt'] ?? '')), 0, 200),
                'created_at' => (string)($row['created_at'] ?? date('c')),
                'updated_at' => (string)($row['updated_at'] ?? date('c')),
            ];
        }
        $clean['articles'] = $articles;
    }

    if (isset($incoming['migration_log']) && is_array($incoming['migration_log'])) {
        $clean['migration_log'] = array_slice($incoming['migration_log'], -30);
    }

    return $clean;
}

function handleBackupMigrasi(array $settings, string $storagePath, string $csrf, bool $isAuthenticated, string &$flash): array
{
    if (!$isAuthenticated || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $settings;
    }

    $action = (string)($_POST['action'] ?? '');
    if (!in_array($action, ['download_backup', 'restore_backup', 'run_migrations'], true)) {
        return $settings;
    }

    $submittedCsrf = $_POST['csrf'] ?? '';
    if (!verifyCsrf($submittedCsrf, $csrf)) {
        http_response_code(403);
        exit;
    }

    $dataDir = dirname($storagePath);
    $uploadsDir = $dataDir . DIRECTORY_SEPARATOR . 'uploads';
    $backupDir = $dataDir . DIRECTORY_SEPARATOR . 'backups';

    if ($action === 'run_migrations') {
        $pending = pbPendingMigrations($settings);
        if ($pending === []) {
            $flash = 'Skema data sudah berada di versi terbaru (' . pbCurrentSchemaVersion($settings) . ').';
            return $settings;
        }
        $err = '';
        $migrated = pbRunPendingMigrations($settings, $storagePath, $backupDir, $err);
        if ($migrated === null) {
            $flash = $err !== '' ? $err : 'Migrasi gagal dijalankan.';
            return $settings;
        }
        $flash = 'Migrasi berhasil dijalankan ke versi ' . pbCurrentSchemaVersion($migrated) . ' (cadangan otomatis tersimpan).';
        return $migrated;
    }

    if ($action === 'download_backup') {
        $payload = [
            'app' => 'pojok-berkah',
            'exported_at' => date('c'),
            'schema_version' => pbCurrentSchemaVersion($settings),
            'settings' => $settings,
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            $flash = 'Gagal membuat file backup JSON.';
            return $settings;
        }

        $dateStamp = date('Ymd-His');
        if (class_exists('ZipArchive')) {
            $tmpZip = tempnam(sys_get_temp_dir(), 'pb_bak_');
            if ($tmpZip !== false) {
                $zip = new ZipArchive();
                if ($zip->open($tmpZip, ZipArchive::OVERWRITE) === true) {
                    $zip->addFromString('storage.json', $json);
                    if (is_dir($uploadsDir)) {
                        $files = scandir($uploadsDir);
                        if (is_array($files)) {
                            foreach ($files as $fname) {
                                if ($fname === '.' || $fname === '..' || $fname === 'index.php') {
                                    continue;
                                }
                                $full = $uploadsDir . DIRECTORY_SEPARATOR . $fname;
                                if (is_file($full) && preg_match('/^[a-z0-9._-]+\.(?:jpe?g|png|webp)$/i', $fname) === 1) {
                                    $zip->addFile($full, 'uploads/' . $fname);
                                }
                            }
                        }
                    }
                    $zip->close();
                    header('Content-Type: application/zip');
                    header('Content-Disposition: attachment; filename="pojokberkah-backup-' . $dateStamp . '.zip"');
                    header('Content-Length: ' . (string)filesize($tmpZip));
                    header('X-Content-Type-Options: nosniff');
                    readfile($tmpZip);
                    @unlink($tmpZip);
                    exit;
                }
                @unlink($tmpZip);
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="pojokberkah-backup-' . $dateStamp . '.json"');
        header('Content-Length: ' . (string)strlen($json));
        header('X-Content-Type-Options: nosniff');
        echo $json;
        exit;
    }

    // restore_backup
    $file = $_FILES['backup_file'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $flash = 'Pilih file backup (.zip atau .json) terlebih dahulu.';
        return $settings;
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 15 * 1024 * 1024) {
        $flash = 'Ukuran file backup tidak valid (maksimal 15 MB).';
        return $settings;
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    $origName = strtolower((string)($file['name'] ?? ''));
    $ext = pathinfo($origName, PATHINFO_EXTENSION);
    $restorePassword = !empty($_POST['restore_password']);
    $jsonRaw = null;
    $restoredUploadsCount = 0;

    if ($ext === 'zip') {
        if (!class_exists('ZipArchive')) {
            $flash = 'Server tidak mendukung ekstraksi .zip. Gunakan file backup .json.';
            return $settings;
        }
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) !== true) {
            $flash = 'File .zip backup tidak dapat dibuka atau rusak.';
            return $settings;
        }
        $jsonRaw = $zip->getFromName('storage.json');
        if (!is_string($jsonRaw) || $jsonRaw === '') {
            $zip->close();
            $flash = 'File .zip tidak berisi storage.json yang valid.';
            return $settings;
        }

        if (!is_dir($uploadsDir)) {
            @mkdir($uploadsDir, 0755, true);
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = (string)$zip->getNameIndex($i);
            if (strpos($entryName, 'uploads/') !== 0) {
                continue;
            }
            $base = basename($entryName);
            if ($entryName !== 'uploads/' . $base || preg_match('/^[a-z0-9._-]+\.(?:jpe?g|png|webp)$/i', $base) !== 1) {
                continue;
            }
            $bin = $zip->getFromIndex($i);
            if (is_string($bin) && $bin !== '' && strlen($bin) <= 6 * 1024 * 1024) {
                if (@file_put_contents($uploadsDir . DIRECTORY_SEPARATOR . $base, $bin, LOCK_EX) !== false) {
                    $restoredUploadsCount++;
                }
            }
        }
        $zip->close();
    } elseif ($ext === 'json') {
        $jsonRaw = @file_get_contents($tmpPath);
    } else {
        $flash = 'Format file harus .zip atau .json.';
        return $settings;
    }

    if (!is_string($jsonRaw) || $jsonRaw === '') {
        $flash = 'Isi file backup kosong atau tidak terbaca.';
        return $settings;
    }

    $decoded = json_decode($jsonRaw, true);
    if (!is_array($decoded)) {
        $flash = 'Format JSON di dalam backup tidak valid.';
        return $settings;
    }

    $incomingSettings = isset($decoded['settings']) && is_array($decoded['settings']) ? $decoded['settings'] : $decoded;
    if (!is_array($incomingSettings) || (!isset($incomingSettings['wa_number']) && !isset($incomingSettings['services']))) {
        $flash = 'Struktur data backup tidak dikenali.';
        return $settings;
    }

    if (pbCreateLocalAutoBackup($settings, $backupDir, 'pre-restore') === null) {
        $flash = 'Gagal membuat cadangan otomatis sebelum restore.';
        return $settings;
    }

    $sanitized = pbSanitizeRestoredSettings($incomingSettings, $settings, $restorePassword);
    if ($sanitized === null || !saveSettings($storagePath, $sanitized)) {
        $flash = 'Restore gagal disimpan ke storage.';
        return $settings;
    }

    $extra = $restoredUploadsCount > 0 ? (' dan ' . $restoredUploadsCount . ' file gambar') : '';
    $flash = 'Restore data' . $extra . ' berhasil diterapkan (cadangan sebelum restore tersimpan).';
    return $sanitized;
}
