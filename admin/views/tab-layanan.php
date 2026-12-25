<div>
    <h2>Konten layanan <span class="badge badge-archive">Arsip — tidak tampil di landing</span></h2>
    <p class="form-copy">Atur nama, URL, ringkasan, dan tag layanan dari satu bagian. Tampil di halaman beranda, Karya, Tentang Kami, dan subdomain.</p>
    <div class="service-content-grid">
        <div class="service-content-group">
            <h3>Nama layanan</h3>
            <p class="form-copy">Nama tampil di halaman beranda, Karya, dan Tentang Kami.</p>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
                <input type="hidden" name="action" value="save_service_names">
                <?php foreach ($defaultServiceNames as $slot => $fallbackName): ?>
                    <label for="service-name-<?= escapeHtml($slot) ?>"><?= escapeHtml($fallbackName) ?></label>
                    <input id="service-name-<?= escapeHtml($slot) ?>" name="service_names[<?= escapeHtml($slot) ?>]" type="text" maxlength="100" value="<?= escapeHtml($serviceNames[$slot]) ?>" required>
                <?php endforeach; ?>
                <div class="actions"><button type="submit" class="btn btn-primary btn-save" data-loading-text="Menyimpan...">Simpan nama</button></div>
            </form>
        </div>
        <div class="service-content-group">
            <h3>Alamat layanan</h3>
            <p class="form-copy">Masukkan URL lengkap dengan awalan https://.</p>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
                <input type="hidden" name="action" value="save_service_urls">
                <?php foreach ($defaultServiceUrls as $slot => $fallbackUrl): ?>
                    <label for="service-url-<?= escapeHtml($slot) ?>"><?= escapeHtml($serviceNames[$slot]) ?></label>
                    <input id="service-url-<?= escapeHtml($slot) ?>" name="service_urls[<?= escapeHtml($slot) ?>]" type="url" maxlength="2048" value="<?= escapeHtml($serviceUrls[$slot]) ?>" required>
                <?php endforeach; ?>
                <div class="actions"><button type="submit" class="btn btn-primary btn-save" data-loading-text="Menyimpan...">Simpan URL</button></div>
            </form>
        </div>
        <div class="service-content-group">
            <h3>Deskripsi</h3>
            <p class="form-copy">Ringkasan untuk halaman beranda, Karya, dan Tentang Kami.</p>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
                <input type="hidden" name="action" value="save_service_descriptions">
                <?php foreach ($defaultServiceDescriptions as $slot => $fallbackDesc): ?>
                    <label for="description-<?= escapeHtml($slot) ?>"><?= escapeHtml($serviceNames[$slot]) ?></label>
                    <textarea id="description-<?= escapeHtml($slot) ?>" name="service_descriptions[<?= escapeHtml($slot) ?>]" maxlength="500" rows="3" required><?= escapeHtml($serviceDescriptions[$slot]) ?></textarea>
                <?php endforeach; ?>
                <div class="actions"><button type="submit" class="btn btn-primary btn-save" data-loading-text="Menyimpan...">Simpan deskripsi</button></div>
            </form>
        </div>
        <div class="service-content-group">
            <h3>Tag</h3>
            <p class="form-copy">Satu tag per baris; maksimal 8 tag dan 60 karakter per tag. Kosongkan untuk menyembunyikan chip.</p>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
                <input type="hidden" name="action" value="save_service_tags">
                <?php foreach ($defaultServiceTags as $slot => $fallbackTags): ?>
                    <label for="tags-<?= escapeHtml($slot) ?>"><?= escapeHtml($serviceNames[$slot]) ?></label>
                    <textarea id="tags-<?= escapeHtml($slot) ?>" name="service_tags[<?= escapeHtml($slot) ?>]" maxlength="2000" rows="3"><?= escapeHtml(implode("\n", $serviceTags[$slot])) ?></textarea>
                <?php endforeach; ?>
                <div class="actions"><button type="submit" class="btn btn-primary btn-save" data-loading-text="Menyimpan...">Simpan tag</button></div>
            </form>
        </div>
    </div>
</div>
