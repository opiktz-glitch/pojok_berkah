<?php
declare(strict_types=1);

if (!defined('POJOK_BERKAH_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}

$currentVersion = pbCurrentSchemaVersion($settings);
$latestVersion = pbLatestSchemaVersion();
$pendingMigrations = pbPendingMigrations($settings);
$migrationLog = isset($settings['migration_log']) && is_array($settings['migration_log']) ? array_reverse($settings['migration_log']) : [];
$localBackups = pbListLocalBackups(__DIR__ . '/../../data/backups');
$zipSupported = class_exists('ZipArchive');
?>
<div>
    <h2>Backup, restore &amp; migrasi data</h2>
    <p class="form-copy">Kelola cadangan pengaturan serta gambar situs, dan jalankan pembaruan struktur data (<code>v1</code>, <code>v2</code>, dst.) langsung dari Admin.</p>

    <div class="service-box">
        <h3>Migrasi skema data</h3>
        <p class="form-copy">
            Versi data saat ini: <strong><?= escapeHtml($currentVersion) ?></strong>
            &middot; Versi aplikasi terbaru: <strong><?= escapeHtml($latestVersion) ?></strong>
        </p>

        <?php if ($pendingMigrations !== []): ?>
            <div class="migration-pending-list">
                <?php foreach ($pendingMigrations as $mig): ?>
                    <div class="migration-row">
                        <span class="service-pill service-pill--hero"><?= escapeHtml($mig['version']) ?></span>
                        <div>
                            <strong><?= escapeHtml($mig['title']) ?></strong>
                            <p class="field-hint"><?= escapeHtml($mig['description']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
                <div class="actions">
                    <button type="submit" name="action" value="run_migrations" class="btn btn-primary btn-save" data-loading-text="Memigrasi...">Jalankan migrasi ke <?= escapeHtml($latestVersion) ?></button>
                </div>
            </form>
        <?php else: ?>
            <p class="field-hint">Semua migrasi skema sudah diterapkan. Tidak ada pembaruan struktur yang tertunda.</p>
        <?php endif; ?>

        <?php if ($migrationLog !== []): ?>
            <details class="service-item migration-history">
                <summary class="service-item-summary">
                    <span class="service-item-main"><strong>Riwayat migrasi (<?= count($migrationLog) ?>)</strong></span>
                    <span class="service-item-badges"><span class="service-pill">Log</span></span>
                </summary>
                <div class="service-item-body">
                    <ul class="migration-log-list">
                        <?php foreach (array_slice($migrationLog, 0, 10) as $entry): ?>
                            <li>
                                <strong><?= escapeHtml((string)($entry['version'] ?? '-')) ?></strong> —
                                <?= escapeHtml((string)($entry['title'] ?? '')) ?>
                                <span class="field-hint">(<?= escapeHtml((string)($entry['applied_at'] ?? '')) ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </details>
        <?php endif; ?>
    </div>

    <div class="service-box">
        <h3>Backup data<?= $zipSupported ? ' &amp; gambar' : '' ?></h3>
        <p class="form-copy">
            <?php if ($zipSupported): ?>
                Unduh arsip <code>.zip</code> berisi seluruh pengaturan CMS (<code>storage.json</code>) dan gambar unggahan (<code>uploads/</code>).
            <?php else: ?>
                Unduh file <code>.json</code> berisi seluruh pengaturan CMS (ekstensi ZIP tidak aktif di server ini).
            <?php endif; ?>
        </p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
            <div class="actions">
                <button type="submit" name="action" value="download_backup" class="btn btn-primary">
                    <?= $zipSupported ? 'Unduh backup (.zip)' : 'Unduh backup (.json)' ?>
                </button>
            </div>
        </form>
    </div>

    <div class="service-box">
        <h3>Restore dari file backup</h3>
        <p class="form-copy">Sebelum memulihkan data, sistem otomatis menyimpan cadangan kondisi saat ini ke folder <code>data/backups/</code>.</p>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
            <div class="field">
                <label for="backup-file-input">File backup (.zip atau .json)</label>
                <div class="file-picker">
                    <input id="backup-file-input" class="sr-only" type="file" name="backup_file" accept=".zip,.json" required>
                    <label for="backup-file-input" class="file-picker-btn">Pilih file</label>
                    <span class="file-picker-name"></span>
                </div>
                <span class="field-hint">Maksimal 15 MB. Password admin saat ini tetap dipertahankan secara default.</span>
            </div>
            <div class="service-checks">
                <label class="service-check"><input type="checkbox" name="restore_password" value="1"> Ikut pulihkan password admin dari file backup</label>
            </div>
            <div class="actions">
                <button type="submit" name="action" value="restore_backup" class="btn btn-secondary btn-save" data-loading-text="Memulihkan...">Pulihkan backup</button>
            </div>
        </form>

        <?php if ($localBackups !== []): ?>
            <details class="service-item migration-history">
                <summary class="service-item-summary">
                    <span class="service-item-main"><strong>Cadangan otomatis lokal (<?= count($localBackups) ?>)</strong></span>
                    <span class="service-item-badges"><span class="service-pill">Server</span></span>
                </summary>
                <div class="service-item-body">
                    <ul class="migration-log-list">
                        <?php foreach ($localBackups as $bak): ?>
                            <li>
                                <code><?= escapeHtml($bak['name']) ?></code>
                                <span class="field-hint">(<?= number_format($bak['size'] / 1024, 1) ?> KB &middot; <?= date('d M Y H:i', $bak['mtime']) ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </details>
        <?php endif; ?>
    </div>
</div>
