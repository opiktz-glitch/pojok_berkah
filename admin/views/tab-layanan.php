<div>
    <h2>Unit, website &amp; akses langsung</h2>
    <p class="form-copy">Tambah website atau unit baru kapan saja, atur mana yang tampil di kotak <strong>Akses langsung</strong> (hero), dan ubah urutan tampilnya.</p>

    <div class="service-content-group" style="margin-bottom:24px;">
        <h3>Tambah website / unit baru</h3>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
            <input type="hidden" name="action" value="add_service">
            <label for="new-service-name">Nama unit / website</label>
            <input id="new-service-name" name="new_service_name" type="text" maxlength="100" placeholder="Contoh: Moma Bread" required>
            <label for="new-service-url">Alamat URL atau path internal</label>
            <input id="new-service-url" name="new_service_url" type="text" maxlength="2048" placeholder="https://contoh.web.id atau tryout/" required>
            <label for="new-service-description">Deskripsi singkat</label>
            <textarea id="new-service-description" name="new_service_description" maxlength="500" rows="2" placeholder="Ringkasan singkat layanan atau produk" required></textarea>
            <label for="new-service-link-label">Teks tombol tautan</label>
            <input id="new-service-link-label" name="new_service_link_label" type="text" maxlength="60" value="Kunjungi situs">
            <div style="display:flex;flex-wrap:wrap;gap:16px;margin-top:12px;">
                <label style="display:inline-flex;align-items:center;gap:8px;margin:0;font-weight:500;">
                    <input type="checkbox" name="new_service_new_tab" value="1" checked style="width:auto;"> Buka di tab baru
                </label>
                <label style="display:inline-flex;align-items:center;gap:8px;margin:0;font-weight:500;">
                    <input type="checkbox" name="new_service_show_in_hero" value="1" style="width:auto;"> Tampilkan di Akses langsung (Hero)
                </label>
            </div>
            <div class="actions"><button type="submit" class="btn btn-primary btn-save" data-loading-text="Menambahkan...">Tambah website</button></div>
        </form>
    </div>

    <div class="service-content-group">
        <h3>Daftar website &amp; pengaturan Akses langsung</h3>
        <p class="form-copy">Disarankan mencentang <strong>Tampilkan di Akses langsung</strong> pada 3–4 layanan utama agar tinggi hero tetap seimbang. Untuk mengatur gambar masing-masing, buka tab <strong>Gambar</strong>.</p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
            <?php $totalServices = count($servicesList); ?>
            <?php foreach ($servicesList as $idx => $svc): ?>
                <?php $sid = $svc['id']; ?>
                <fieldset style="margin-top:18px;padding:16px;border:1px solid var(--line, rgba(16,32,58,.12));border-radius:10px;">
                    <legend style="padding:0 8px;font-weight:700;"><?= escapeHtml($svc['name']) ?> (<?= escapeHtml($sid) ?>)</legend>
                    <label for="svc-name-<?= escapeHtml($sid) ?>">Nama</label>
                    <input id="svc-name-<?= escapeHtml($sid) ?>" name="services[<?= escapeHtml($sid) ?>][name]" type="text" maxlength="100" value="<?= escapeHtml($svc['name']) ?>" required>
                    <label for="svc-url-<?= escapeHtml($sid) ?>">URL / Path</label>
                    <input id="svc-url-<?= escapeHtml($sid) ?>" name="services[<?= escapeHtml($sid) ?>][url]" type="text" maxlength="2048" value="<?= escapeHtml($svc['url']) ?>" required>
                    <label for="svc-desc-<?= escapeHtml($sid) ?>">Deskripsi</label>
                    <textarea id="svc-desc-<?= escapeHtml($sid) ?>" name="services[<?= escapeHtml($sid) ?>][description]" maxlength="500" rows="2" required><?= escapeHtml($svc['description']) ?></textarea>
                    <label for="svc-label-<?= escapeHtml($sid) ?>">Teks tombol</label>
                    <input id="svc-label-<?= escapeHtml($sid) ?>" name="services[<?= escapeHtml($sid) ?>][link_label]" type="text" maxlength="60" value="<?= escapeHtml($svc['link_label']) ?>">
                    <div style="display:flex;flex-wrap:wrap;gap:16px;margin-top:12px;">
                        <label style="display:inline-flex;align-items:center;gap:8px;margin:0;font-weight:500;">
                            <input type="checkbox" name="services[<?= escapeHtml($sid) ?>][active]" value="1"<?= $svc['active'] ? ' checked' : '' ?> style="width:auto;"> Aktif tampil
                        </label>
                        <label style="display:inline-flex;align-items:center;gap:8px;margin:0;font-weight:500;">
                            <input type="checkbox" name="services[<?= escapeHtml($sid) ?>][show_in_hero]" value="1"<?= $svc['show_in_hero'] ? ' checked' : '' ?> style="width:auto;"> Tampilkan di Akses langsung (Hero)
                        </label>
                        <label style="display:inline-flex;align-items:center;gap:8px;margin:0;font-weight:500;">
                            <input type="checkbox" name="services[<?= escapeHtml($sid) ?>][new_tab]" value="1"<?= $svc['new_tab'] ? ' checked' : '' ?> style="width:auto;"> Buka tab baru
                        </label>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
                        <?php if ($idx > 0): ?>
                            <button type="submit" name="action" value="move_service_up" formnovalidate onclick="this.form.elements['service_id'].value='<?= escapeHtml($sid) ?>'" class="btn btn-secondary">Naik</button>
                        <?php endif; ?>
                        <?php if ($idx < $totalServices - 1): ?>
                            <button type="submit" name="action" value="move_service_down" formnovalidate onclick="this.form.elements['service_id'].value='<?= escapeHtml($sid) ?>'" class="btn btn-secondary">Turun</button>
                        <?php endif; ?>
                        <?php if ($totalServices > 1): ?>
                            <button type="submit" name="action" value="delete_service" formnovalidate onclick="this.form.elements['service_id'].value='<?= escapeHtml($sid) ?>'" class="btn btn-secondary">Hapus</button>
                        <?php endif; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
            <input type="hidden" name="service_id" value="">
            <div class="actions" style="margin-top:20px;"><button type="submit" name="action" value="save_services_list" class="btn btn-primary btn-save" data-loading-text="Menyimpan...">Simpan semua perubahan</button></div>
        </form>
    </div>
</div>
