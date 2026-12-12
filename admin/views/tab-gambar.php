<div style="margin-top:30px;">
    <h2>Gambar layanan <span class="badge badge-archive">Arsip — tidak tampil di landing</span></h2>
    <p class="form-copy">Gambar-gambar ini tampil di halaman Karya, Tentang Kami, dan sebagai gambar hias 404 — termasuk Aplikasi Parkir. Format JPEG, PNG, atau WebP, maksimal 5 MB.</p>
    <div class="image-grid">
        <?php foreach ($imageSlots as $slot => $label): ?>
            <?php if ($slot === 'logo') continue; ?>
            <article class="image-card">
                <img class="upload-preview"<?php if ($imageSources[$slot] !== ''): ?> src="<?= escapeHtml($imageSources[$slot]) ?>"<?php endif; ?> alt="Pratinjau <?= escapeHtml($label) ?>"<?= $imageSources[$slot] === '' ? ' hidden' : '' ?>>
                <div class="image-placeholder" role="img" aria-label="Gambar bawaan"<?= $imageSources[$slot] !== '' ? ' hidden' : '' ?>><span class="mark">P</span></div>
                <p class="image-status"><?= strpos($imageSources[$slot], 'admin.php?image=') === 0 ? 'Gambar kustom aktif' : 'Gambar bawaan aktif' ?></p>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
                    <input type="hidden" name="image_slot" value="<?= escapeHtml($slot) ?>">
                    <label for="image-<?= escapeHtml($slot) ?>"><?= escapeHtml($label) ?></label>
                    <input id="image-<?= escapeHtml($slot) ?>" type="file" name="service_image" accept="image/jpeg,image/png,image/webp" data-max-size="5">
                    <div class="image-actions">
                        <button type="submit" name="action" value="upload_image" class="btn btn-primary btn-save" data-loading-text="Mengunggah...">Unggah gambar</button>
                        <button type="submit" name="action" value="remove_image" class="btn btn-secondary image-reset">Gambar bawaan</button>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</div>