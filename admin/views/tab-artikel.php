<?php
if (!defined('POJOK_BERKAH_BOOTSTRAPPED')) {
    http_response_code(404);
    exit;
}
$allArticles = isset($settings['articles']) && is_array($settings['articles']) ? $settings['articles'] : [];
$editSlug = isset($_GET['edit_artikel']) && is_string($_GET['edit_artikel']) ? trim($_GET['edit_artikel']) : '';
$viewSlug = isset($_GET['view_artikel']) && is_string($_GET['view_artikel']) ? trim($_GET['view_artikel']) : '';
$editing = null;
$viewing = null;
foreach ($allArticles as $article) {
    if (!is_array($article)) { continue; }
    if (($article['slug'] ?? '') === $editSlug) { $editing = $article; }
    if (($article['slug'] ?? '') === $viewSlug) { $viewing = $article; }
}
$editingSlugVal = $editing['slug'] ?? '';
$editingImage = (string)($editing['image'] ?? '');
if (!preg_match('~^data:image/(?:jpeg|png|webp);base64,[A-Za-z0-9+/=]+$~', $editingImage)) { $editingImage = ''; }
$draft = null;
if ($editing === null && isset($_SESSION['artikel_draft']) && is_array($_SESSION['artikel_draft'])) {
  $draft = $_SESSION['artikel_draft'];
}
unset($_SESSION['artikel_draft']);
$viewingImage = (string)($viewing['image'] ?? '');
if (!preg_match('~^data:image/(?:jpeg|png|webp);base64,[A-Za-z0-9+/=]+$~', $viewingImage)) { $viewingImage = ''; }
?>
<div class="panel-head">
  <h2>Artikel</h2>
  <p class="form-copy">Tulis artikel langsung atau ambil isi dari file HTML, Markdown, atau teks. File dibaca di server lalu dimasukkan ke formulir agar bisa ditinjau sebelum disimpan.</p>
</div>

<?php if ($viewing !== null): ?>
  <section class="article-preview-card card" aria-labelledby="article-preview-title">
    <div class="article-preview-head"><div><span class="hint">Pratinjau artikel (<?= escapeHtml(($viewing['status'] ?? 'draft') === 'published' ? 'Published' : 'Draft') ?>)</span><h3 id="article-preview-title"><?= escapeHtml($viewing['title'] ?? '') ?></h3></div><a class="btn btn-secondary" href="<?= $adminUrlPrefix ?>admin.php?tab=artikel">Tutup pratinjau</a></div>
    <p class="article-preview-excerpt"><?= escapeHtml($viewing['excerpt'] ?? '') ?></p>
    <?php if ($viewingImage !== ''): ?><img class="article-preview-cover" src="<?= escapeHtml($viewingImage) ?>" alt="<?= escapeHtml($viewing['image_alt'] ?? '') ?>"><?php endif; ?>
    <div class="article-preview-content"><?= escapeHtml($viewing['content'] ?? '') ?></div>
  </section>
<?php endif; ?>

<section class="article-editor card" aria-labelledby="article-form-title">
  <div class="article-editor-head">
    <div><h3 id="article-form-title"><?= $editing !== null ? 'Edit artikel' : 'Tambah artikel' ?></h3><p class="form-copy"><?= $editing !== null ? 'Perbarui informasi artikel lalu simpan perubahan.' : 'Pilih cara menyiapkan artikel. Kamu bisa menyunting hasil impor sebelum menyimpannya.' ?></p></div>
    <?php if ($editing !== null): ?><a class="btn btn-secondary" href="<?= $adminUrlPrefix ?>admin.php?tab=artikel">Batal mengedit</a><?php endif; ?>
  </div>

  <?php if ($editing === null): ?>
    <form method="post" enctype="multipart/form-data" class="article-file-box">
      <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
      <input type="hidden" name="action" value="import_artikel">
      <label for="article-file">Ambil isi dari file <span class="hint-inline">(opsional)</span></label>
      <div class="article-file-row">
        <div class="file-picker">
          <input id="article-file" class="sr-only" name="artikel_file" type="file" accept=".html,.htm,.md,.markdown,.txt,text/html,text/plain,text/markdown" required>
          <label for="article-file" class="file-picker-btn">Pilih file</label>
          <span class="file-picker-name" data-empty="Belum ada file dipilih">Belum ada file dipilih</span>
        </div>
        <button type="submit" class="btn btn-secondary">Isi formulir dari file</button>
      </div>
      <p class="field-hint">Format HTML, MD, atau TXT, maksimal 2 MB. Isi file dibaca di server lalu dimasukkan ke formulir di bawah sebelum disimpan.</p>
    </form>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="stack article-form" id="article-form">
    <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>">
    <input type="hidden" name="action" value="save_artikel">
    <input type="hidden" name="artikel_editing_slug" value="<?= escapeHtml($editingSlugVal) ?>">
    <div class="field">
      <label for="artikel-title">Judul artikel</label>
      <input type="text" id="artikel-title" name="artikel_title" value="<?= escapeHtml($editing['title'] ?? ($draft['title'] ?? '')) ?>" minlength="5" maxlength="120" required placeholder="Contoh: Mengenal Sistem Parkir Kamera Otomatis">
    </div>
    <div class="field">
      <label for="artikel-slug">Slug URL <span class="hint-inline">(boleh dikosongkan, dibuat otomatis dari judul)</span></label>
      <input type="text" id="artikel-slug" name="artikel_slug" value="<?= escapeHtml($editingSlugVal) ?>" maxlength="60" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="parkir-kamera-otomatis">
      <span class="field-hint">Huruf kecil, angka, dan tanda hubung.</span>
    </div>
    <div class="field">
      <label for="artikel-excerpt">Ringkasan</label>
      <textarea id="artikel-excerpt" name="artikel_excerpt" minlength="20" maxlength="320" required rows="3" placeholder="Ringkasan singkat untuk daftar artikel dan hasil pencarian."><?= escapeHtml($editing['excerpt'] ?? ($draft['excerpt'] ?? '')) ?></textarea>
      <span class="field-hint">20–320 karakter.</span>
    </div>
    <div class="field">
      <label for="artikel-content">Isi artikel</label>
      <textarea id="artikel-content" name="artikel_content" minlength="100" maxlength="30000" required rows="14" placeholder="Tulis artikel di sini. Pisahkan paragraf dengan baris kosong."><?= escapeHtml($editing['content'] ?? ($draft['content'] ?? '')) ?></textarea>
      <span class="field-hint">Teks biasa, 100–30.000 karakter. Baris baru akan dipertahankan di halaman artikel.</span>
    </div>
    <div class="article-image-field field">
      <label for="artikel-image">Gambar utama <span class="hint-inline">(opsional)</span></label>
      <div class="file-picker">
        <input type="file" class="sr-only" id="artikel-image" name="artikel_image" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-max-size="2" aria-describedby="artikel-image-hint">
        <label for="artikel-image" class="file-picker-btn">Pilih gambar</label>
        <span class="file-picker-name" data-empty="Belum ada gambar dipilih">Belum ada gambar dipilih</span>
      </div>
      <span class="field-hint" id="artikel-image-hint">JPG, PNG, atau WebP, maksimal 2 MB. Rasio lanskap sekitar 1200 × 630 px disarankan.</span>
      <label for="artikel-image-alt">Teks alternatif gambar</label>
      <input type="text" id="artikel-image-alt" name="artikel_image_alt" maxlength="180" value="<?= escapeHtml($editing['image_alt'] ?? '') ?>" placeholder="Contoh: Kamera di gerbang masuk area parkir">
      <span class="field-hint">Jelaskan isi gambar secara singkat untuk pembaca dan teknologi bantu.</span>
      <?php if ($editingImage !== ''): ?>
        <label class="article-remove-image"><input type="checkbox" name="artikel_remove_image" value="1"> Hapus gambar utama saat menyimpan</label>
      <?php endif; ?>
      <div class="card-preview article-image-preview has-image" id="artikel-image-preview"<?= $editingImage === '' ? ' hidden' : '' ?>>
        <img<?php if ($editingImage !== ''): ?> src="<?= escapeHtml($editingImage) ?>"<?php endif; ?> alt="Gambar utama artikel">
      </div>
    </div>
    <div class="field">
      <label for="artikel-status">Status publikasi</label>
      <select id="artikel-status" name="artikel_status">
        <option value="draft"<?= ($editing['status'] ?? 'draft') === 'draft' ? ' selected' : '' ?>>Draft — hanya terlihat di admin</option>
        <option value="published"<?= ($editing['status'] ?? '') === 'published' ? ' selected' : '' ?>>Terbitkan — tampil di situs dan sitemap</option>
      </select>
    </div>
    <div class="actions"><button type="submit" class="btn btn-primary btn-save" data-loading-text="Menyimpan..."><?= $editing !== null ? 'Simpan perubahan' : 'Simpan artikel' ?></button><?php if ($editing !== null): ?><a class="btn btn-secondary" href="<?= $adminUrlPrefix ?>admin.php?tab=artikel">Batal</a><?php endif; ?></div>
  </form>
</section>

<section class="article-list-section card" aria-labelledby="article-list-title">
  <div class="article-list-head"><div><h3 id="article-list-title">Artikel tersimpan</h3><p class="form-copy"><?= count($allArticles) ?> artikel</p></div></div>
  <?php if (empty($allArticles)): ?>
    <div class="article-empty"><strong>Belum ada artikel.</strong><span>Mulai dengan menulis manual atau mengambil isi dari file.</span></div>
  <?php else: ?>
    <div class="article-table-wrap"><table class="article-table"><thead><tr><th scope="col">Judul</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody>
      <?php foreach ($allArticles as $a): if (!is_array($a)) { continue; } $slug = (string)($a['slug'] ?? ''); $title = (string)($a['title'] ?? 'Tanpa judul'); $status = (string)($a['status'] ?? 'draft'); $publicUrl = $adminUrlPrefix . 'artikel/' . rawurlencode($slug) . '.html'; ?>
        <tr>
          <td class="article-table-title"><?= escapeHtml($title) ?></td>
          <td><span class="article-status<?= $status === 'published' ? ' is-published' : '' ?>"><?= $status === 'published' ? 'Terbit' : 'Draft' ?></span></td>
          <td><div class="article-row-actions">
            <?php if ($status === 'published'): ?><a class="btn btn-secondary article-action" href="<?= escapeHtml($publicUrl) ?>" target="_blank" rel="noopener">Lihat</a><?php else: ?><a class="btn btn-secondary article-action" href="<?= $adminUrlPrefix ?>admin.php?tab=artikel&amp;view_artikel=<?= rawurlencode($slug) ?>">Lihat</a><?php endif; ?>
            <a class="btn btn-secondary article-action" href="<?= $adminUrlPrefix ?>admin.php?tab=artikel&amp;edit_artikel=<?= rawurlencode($slug) ?>">Edit</a>
            <form method="post" class="article-delete-form" data-confirm="Hapus artikel ini?">
              <input type="hidden" name="csrf" value="<?= escapeHtml($csrf) ?>"><input type="hidden" name="action" value="delete_artikel"><input type="hidden" name="artikel_slug" value="<?= escapeHtml($slug) ?>">
              <button type="button" class="btn btn-danger article-delete" data-confirm-target="delete-dialog-<?= htmlspecialchars($slug, ENT_QUOTES) ?>" aria-haspopup="dialog" aria-controls="delete-dialog-<?= htmlspecialchars($slug, ENT_QUOTES) ?>">Hapus</button>
              <dialog class="confirm-dialog" id="delete-dialog-<?= htmlspecialchars($slug, ENT_QUOTES) ?>" aria-labelledby="delete-title-<?= htmlspecialchars($slug, ENT_QUOTES) ?>">
                <div class="confirm-dialog__content">
                  <h4 id="delete-title-<?= htmlspecialchars($slug, ENT_QUOTES) ?>">Hapus artikel?</h4>
                  <p>Artikel “<?= escapeHtml($title) ?>” akan dihapus permanen.</p>
                  <label class="confirm-delete" for="confirm-delete-<?= htmlspecialchars($slug, ENT_QUOTES) ?>">
                    <input type="checkbox" name="confirm_delete" value="1" required id="confirm-delete-<?= htmlspecialchars($slug, ENT_QUOTES) ?>">
                    Saya mengerti, hapus artikel ini
                  </label>
                  <div class="confirm-dialog__actions">
                    <button type="button" class="btn btn-secondary" data-dialog-close>Batal</button>
                    <button type="submit" class="btn btn-danger btn-save" data-loading-text="Menghapus...">Hapus permanen</button>
                  </div>
                </div>
              </dialog>
            </form>
          </div></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</section>


