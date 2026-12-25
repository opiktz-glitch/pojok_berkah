<div style="margin-top:30px;">
    <h2>Gambar layanan</h2>
    <p class="form-copy">Gambar-gambar ini tampil di bagian Karya pada beranda serta halaman Tentang Kami. Format JPEG, PNG, atau WebP, maksimal 5 MB.</p>
    <div class="image-grid">
        <?php foreach ($imageSlots as $slot => $label): ?>
            <?php if ($slot === 'logo') continue; ?>
            <article class="image-card">
                <img class="upload-preview"<?php if ($imageSources[$slot] !== ''): ?> src="<?= escapeHtml($imageSources[$slot]) ?>"<?php endif; ?> alt="Pratinjau <?= escapeHtml($label) ?>"<?= $imageSources[$slot] === '' ? ' hidden' : '' ?>>
                <div class="image-placeholder" role="img" aria-label="Gambar bawaan"<?= $imageSources[$slot] !== '' ? ' hidden' : '' ?>><span class="mark">P</span></div>
                <?php
                    $isCustomImg = strpos($imageSources[$slot], 'data/uploads/') !== false || strpos($imageSources[$slot], 'admin.php?image=') === 0;
                    $statusLabel = $isCustomImg ? 'Gambar kustom aktif' : ($imageSources[$slot] !== '' ? 'Gambar bawaan aktif' : 'Belum ada gambar (pakai inisial)');
                ?>
                <p class="image-status"><?= escapeHtml($statusLabel) ?></p>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
                    <input type="hidden" name="image_slot" value="<?= escapeHtml($slot) ?>">
                    <label for="image-<?= escapeHtml($slot) ?>"><?= escapeHtml($label) ?></label>
                    <div class="file-picker">
                        <input id="image-<?= escapeHtml($slot) ?>" class="sr-only" type="file" name="service_image" accept="image/jpeg,image/png,image/webp" data-max-size="5">
                        <label for="image-<?= escapeHtml($slot) ?>" class="file-picker-btn">Pilih gambar</label>
                        <span class="file-picker-name" data-empty="Belum ada gambar dipilih">Belum ada gambar dipilih</span>
                    </div>
                    <div class="image-actions">
                        <button type="submit" name="action" value="upload_image" class="btn btn-primary btn-save" data-loading-text="Mengunggah...">Unggah gambar</button>
                        <button type="submit" name="action" value="remove_image" class="btn btn-secondary image-reset">Gambar bawaan</button>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</div>