<?php
declare(strict_types=1);

if (!defined('POJOK_BERKAH_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/services.php';
require_once __DIR__ . '/storage.php';

/**
 * Daftar migrasi skema berversi (v1, v2, dst.) yang dijalankan dari Admin.
 * Setiap migrasi bersifat idempotent dan berurutan.
 */
function pbMigrationRegistry(): array
{
    return [
        [
            'version' => 'v1',
            'number' => 1,
            'title' => 'Struktur layanan dinamis (services[])',
            'description' => 'Mengonversi slot layanan lama (service_names, service_urls, service_descriptions) menjadi daftar services[] terstruktur.',
            'apply' => static function (array $settings): array {
                $settings['services'] = pbLoadServices($settings);
                return $settings;
            },
        ],
        [
            'version' => 'v2',
            'number' => 2,
            'title' => 'Kategori peran unit & website mitra',
            'description' => 'Menambahkan kategori peran (Unit Usaha, Aplikasi Kami, Website Mitra) pada setiap layanan dan menata tampilan Akses langsung.',
            'apply' => static function (array $settings): array {
                $services = pbLoadServices($settings);
                foreach ($services as &$svc) {
                    $id = (string)($svc['id'] ?? '');
                    $role = pbNormalizeServiceRole((string)($svc['role'] ?? ''), $id);
                    $svc['role'] = $role;
                    if ($role === 'mitra') {
                        $svc['show_in_hero'] = false;
                    } elseif (in_array($id, ['tryout', 'kitchen', 'parkir'], true)) {
                        $svc['show_in_hero'] = true;
                    }
                }
                unset($svc);
                $settings['services'] = $services;
                return $settings;
            },
        ],
    ];
}

function pbParseSchemaVersionNumber(string $version): int
{
    if (preg_match('/^v(\d+)$/i', trim($version), $m) === 1) {
        return (int)$m[1];
    }
    return 0;
}

function pbCurrentSchemaVersion(array $settings): string
{
    $raw = (string)($settings['schema_version'] ?? '');
    $num = pbParseSchemaVersionNumber($raw);
    return $num > 0 ? ('v' . $num) : 'v0';
}

function pbLatestSchemaVersion(): string
{
    $registry = pbMigrationRegistry();
    $last = end($registry);
    return is_array($last) ? (string)$last['version'] : 'v0';
}

function pbPendingMigrations(array $settings): array
{
    $currentNum = pbParseSchemaVersionNumber(pbCurrentSchemaVersion($settings));
    $pending = [];
    foreach (pbMigrationRegistry() as $mig) {
        if ((int)$mig['number'] > $currentNum) {
            $pending[] = $mig;
        }
    }
    return $pending;
}

function pbEnsureBackupDir(string $backupDir): bool
{
    if (!is_dir($backupDir)) {
        if (!mkdir($backupDir, 0755, true) && !is_dir($backupDir)) {
            return false;
        }
    }
    $indexFile = rtrim($backupDir, '/\\') . DIRECTORY_SEPARATOR . 'index.php';
    if (!is_file($indexFile)) {
        @file_put_contents($indexFile, "<?php\nhttp_response_code(404);\nexit;\n");
    }
    $htaccessFile = rtrim($backupDir, '/\\') . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccessFile)) {
        @file_put_contents($htaccessFile, "Require all denied\n");
    }
    return true;
}

function pbCreateLocalAutoBackup(array $settings, string $backupDir, string $reason = 'auto'): ?string
{
    if (!pbEnsureBackupDir($backupDir)) {
        return null;
    }
    $safeReason = preg_replace('/[^a-z0-9_-]/i', '', $reason) ?: 'auto';
    $filename = 'storage-' . $safeReason . '-' . date('Ymd-His') . '.php';
    $target = rtrim($backupDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (!saveSettings($target, $settings)) {
        return null;
    }
    return $filename;
}

function pbListLocalBackups(string $backupDir): array
{
    if (!is_dir($backupDir)) {
        return [];
    }
    $files = glob(rtrim($backupDir, '/\\') . DIRECTORY_SEPARATOR . 'storage-*.php');
    if (!is_array($files)) {
        return [];
    }
    rsort($files);
    $list = [];
    foreach (array_slice($files, 0, 10) as $path) {
        $list[] = [
            'name' => basename($path),
            'size' => (int)@filesize($path),
            'mtime' => (int)@filemtime($path),
        ];
    }
    return $list;
}

function pbRunPendingMigrations(array $settings, string $storagePath, string $backupDir, string &$error = ''): ?array
{
    $pending = pbPendingMigrations($settings);
    if ($pending === []) {
        return $settings;
    }

    if (pbCreateLocalAutoBackup($settings, $backupDir, 'pre-migrasi') === null) {
        $error = 'Gagal membuat cadangan otomatis sebelum migrasi.';
        return null;
    }

    $updated = $settings;
    $log = isset($updated['migration_log']) && is_array($updated['migration_log']) ? $updated['migration_log'] : [];

    foreach ($pending as $mig) {
        $fn = $mig['apply'];
        $updated = $fn($updated);
        $updated['schema_version'] = $mig['version'];
        $log[] = [
            'version' => $mig['version'],
            'title' => $mig['title'],
            'applied_at' => date('c'),
        ];
    }

    // Simpan maksimal 30 riwayat migrasi terbaru
    if (count($log) > 30) {
        $log = array_slice($log, -30);
    }
    $updated['migration_log'] = $log;

    if (!saveSettings($storagePath, $updated)) {
        $error = 'Migrasi gagal disimpan ke storage. Pastikan folder data bisa ditulis PHP.';
        return null;
    }

    return $updated;
}
