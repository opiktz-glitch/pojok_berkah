<div>
    <h2>Logo situs</h2>
    <p class="form-copy">Logo tampil di header dan favicon beranda. Format JPEG, PNG, atau WebP, maksimal 5 MB. PNG transparan disarankan.</p>
    <div class="logo-card">
        <div>
            <img class="image-logo-preview"<?php if ($imageSources['logo'] !== ''): ?> src="<?= escapeHtml($imageSources['logo']) ?>"<?php endif; ?> alt="Pratinjau logo situs"<?= $imageSources['logo'] === '' ? ' hidden' : '' ?>>
            <div class="image-placeholder" role="img" aria-label="Monogram logo bawaan"<?= $imageSources['logo'] !== '' ? ' hidden' : '' ?>><span class="mark">P</span></div>
            <?php $isCustomLogo = strpos($imageSources['logo'], 'data/uploads/') !== false || strpos($imageSources['logo'], 'admin.php?image=') === 0; ?>
            <p class="image-status"><?= $isCustomLogo ? 'Gambar kustom aktif' : 'Monogram bawaan aktif' ?></p>
        </div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
            <input type="hidden" name="image_slot" value="logo">
            <label for="image-logo">Logo situs</label>
            <div class="file-picker">
                <input id="image-logo" class="sr-only" type="file" name="service_image" accept="image/jpeg,image/png,image/webp" data-max-size="5">
                <label for="image-logo" class="file-picker-btn">Pilih gambar</label>
                <span class="file-picker-name" data-empty="Belum ada gambar dipilih">Belum ada gambar dipilih</span>
            </div>
            <div class="image-actions">
                <button type="submit" name="action" value="upload_image" class="btn btn-primary btn-save" data-loading-text="Mengunggah...">Unggah gambar</button>
                <button type="submit" name="action" value="remove_image" class="btn btn-secondary image-reset">Gambar bawaan</button>
            </div>
        </form>
    </div>
</div>