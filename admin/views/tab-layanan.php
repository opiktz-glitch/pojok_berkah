<div>
    <h2>Unit, website &amp; akses langsung</h2>
    <p class="form-copy">Tambah website atau unit baru, lalu klik baris di daftar untuk mengedit atau mengatur tampilannya di kotak <strong>Akses langsung</strong>.</p>

    <div class="service-box">
        <h3>Tambah website / unit baru</h3>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
            <input type="hidden" name="action" value="add_service">
            <div class="service-grid-2">
                <div>
                    <label for="new-service-name">Nama unit / website</label>
                    <input id="new-service-name" name="new_service_name" type="text" maxlength="100" required>
                </div>
                <div>
                    <label for="new-service-url">URL atau path internal</label>
                    <input id="new-service-url" name="new_service_url" type="text" maxlength="2048" required>
                    <span class="field-hint">Awali dengan https:// atau path internal seperti tryout/.</span>
                </div>
                <div>
                    <label for="new-service-description">Deskripsi singkat</label>
                    <textarea id="new-service-description" name="new_service_description" maxlength="500" rows="2" required></textarea>
                </div>
                <div>
                    <label for="new-service-link-label">Teks tombol tautan</label>
                    <input id="new-service-link-label" name="new_service_link_label" type="text" maxlength="60" value="Kunjungi situs">
                </div>
                <div>
                    <label for="new-service-role">Kategori peran</label>
                    <select id="new-service-role" name="new_service_role">
                        <option value="unit">Unit Usaha (milik Pojok Berkah)</option>
                        <option value="aplikasi">Aplikasi Kami (buatan Pojok Berkah)</option>
                        <option value="mitra">Website Mitra (usaha teman/klien)</option>
                    </select>
                </div>
            </div>
            <div class="service-checks">
                <label class="service-check"><input type="checkbox" name="new_service_new_tab" value="1" checked> Buka di tab baru</label>
                <label class="service-check"><input type="checkbox" name="new_service_show_in_hero" value="1"> Tampilkan di Akses langsung</label>
            </div>
            <div class="actions"><button type="submit" class="btn btn-primary btn-save" data-loading-text="Menambahkan...">Tambah website</button></div>
        </form>
    </div>

    <div class="service-box">
        <h3>Daftar website &amp; Akses langsung</h3>
        <p class="form-copy">Disarankan mencentang <strong>Akses langsung</strong> pada 3–4 layanan utama. Untuk mengganti gambar, buka tab <strong>Gambar</strong>.</p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
            <?php $totalServices = count($servicesList); ?>
            <div class="service-list-stack">
                <?php foreach ($servicesList as $idx => $svc): ?>
                    <?php $sid = $svc['id']; ?>
                    <details class="service-item">
                        <summary class="service-item-summary">
                            <span class="service-item-main">
                                <strong><?= escapeHtml($svc['name']) ?></strong>
                                <span class="service-item-url"><?= escapeHtml($svc['url']) ?></span>
                            </span>
                            <span class="service-item-badges">
                                <span class="service-pill"><?= escapeHtml(pbServiceRoleLabel($svc['role'] ?? 'unit')) ?></span>
                                <?php if (!$svc['active']): ?>
                                    <span class="service-pill service-pill--off">Nonaktif</span>
                                <?php elseif ($svc['show_in_hero']): ?>
                                    <span class="service-pill service-pill--hero">Akses langsung</span>
                                <?php endif; ?>
                            </span>
                        </summary>
                        <div class="service-item-body">
                            <div class="service-grid-2">
                                <div>
                                    <label for="svc-name-<?= escapeHtml($sid) ?>">Nama</label>
                                    <input id="svc-name-<?= escapeHtml($sid) ?>" name="services[<?= escapeHtml($sid) ?>][name]" type="text" maxlength="100" value="<?= escapeHtml($svc['name']) ?>" required>
                                </div>
                                <div>
                                    <label for="svc-url-<?= escapeHtml($sid) ?>">URL / Path</label>
                                    <input id="svc-url-<?= escapeHtml($sid) ?>" name="services[<?= escapeHtml($sid) ?>][url]" type="text" maxlength="2048" value="<?= escapeHtml($svc['url']) ?>" required>
                                </div>
                                <div>
                                    <label for="svc-desc-<?= escapeHtml($sid) ?>">Deskripsi</label>
                                    <textarea id="svc-desc-<?= escapeHtml($sid) ?>" name="services[<?= escapeHtml($sid) ?>][description]" maxlength="500" rows="2" required><?= escapeHtml($svc['description']) ?></textarea>
                                </div>
                                <div>
                                    <label for="svc-label-<?= escapeHtml($sid) ?>">Teks tombol</label>
                                    <input id="svc-label-<?= escapeHtml($sid) ?>" name="services[<?= escapeHtml($sid) ?>][link_label]" type="text" maxlength="60" value="<?= escapeHtml($svc['link_label']) ?>">
                                </div>
                                <div>
                                    <label for="svc-role-<?= escapeHtml($sid) ?>">Kategori peran</label>
                                    <?php $svcRole = $svc['role'] ?? 'unit'; ?>
                                    <select id="svc-role-<?= escapeHtml($sid) ?>" name="services[<?= escapeHtml($sid) ?>][role]">
                                        <option value="unit"<?= $svcRole === 'unit' ? ' selected' : '' ?>>Unit Usaha (milik Pojok Berkah)</option>
                                        <option value="aplikasi"<?= $svcRole === 'aplikasi' ? ' selected' : '' ?>>Aplikasi Kami (buatan Pojok Berkah)</option>
                                        <option value="mitra"<?= $svcRole === 'mitra' ? ' selected' : '' ?>>Website Mitra (usaha teman/klien)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="service-checks">
                                <label class="service-check"><input type="checkbox" name="services[<?= escapeHtml($sid) ?>][active]" value="1"<?= $svc['active'] ? ' checked' : '' ?>> Aktif tampil</label>
                                <label class="service-check"><input type="checkbox" name="services[<?= escapeHtml($sid) ?>][show_in_hero]" value="1"<?= $svc['show_in_hero'] ? ' checked' : '' ?>> Tampilkan di Akses langsung</label>
                                <label class="service-check"><input type="checkbox" name="services[<?= escapeHtml($sid) ?>][new_tab]" value="1"<?= $svc['new_tab'] ? ' checked' : '' ?>> Buka tab baru</label>
                            </div>
                            <div class="service-item-actions">
                                <?php if ($idx > 0): ?>
                                    <button type="submit" name="action" value="move_service_up" formnovalidate onclick="this.form.elements['service_id'].value='<?= escapeHtml($sid) ?>'" class="btn btn-secondary">Naik</button>
                                <?php endif; ?>
                                <?php if ($idx < $totalServices - 1): ?>
                                    <button type="submit" name="action" value="move_service_down" formnovalidate onclick="this.form.elements['service_id'].value='<?= escapeHtml($sid) ?>'" class="btn btn-secondary">Turun</button>
                                <?php endif; ?>
                                <?php if ($totalServices > 1): ?>
                                    <button type="submit" name="action" value="delete_service" formnovalidate onclick="this.form.elements['service_id'].value='<?= escapeHtml($sid) ?>'" class="btn btn-danger">Hapus</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="service_id" value="">
            <div class="actions"><button type="submit" name="action" value="save_services_list" class="btn btn-primary btn-save" data-loading-text="Menyimpan...">Simpan semua perubahan</button></div>
        </form>
    </div>
</div>
