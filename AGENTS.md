# AGENTS.md — Pojok Berkah

Guidance for AI coding agents and contributors working on **Pojok Berkah** (`pojokberkah.online`).

---

## 1. Architecture Overview

- **Stack:** PHP 8.x (no Composer/framework dependencies), flat-file storage (`data/storage.php`), Apache `mod_rewrite` (`.htaccess`), and static HTML/CSS templates.
- **Zero-JS Public Site:** Public pages (`index.html`, `tentang-kami.html`, `kebijakan-privasi.html`, `syarat-ketentuan.html`, `404.html`, `artikel.php`, `tryout/*`) MUST NOT require client-side JavaScript. All CMS data is injected server-side by `pbRenderPublicPage()` in `admin/lib/public_render.php` via `render.php`.
- **Hosting & CDN:** Hosted on InfinityFree (FTPS auto-deploy from `main` via `.github/workflows/deploy.yml`) behind **Cloudflare** proxy.
- **Sibling App (`Tryout TKA`):** `tryout/` is the static landing, role-based guide (`tryout/bantuan/`), and legal pages (`tryout/syarat/`, `tryout/privasi/`). The interactive SPA + backend lives separately at `https://tryout.pojokberkah.online/`. See `docs/TRYOUT_INTEGRATION.md` before changing any `/tryout/` links or anchors.

---

## 2. Key Files & Responsibilities

- **Public entrypoints:** `render.php` (SSR wrapper for static HTML), `artikel.php` (article list & `/artikel/<slug>.html`), `sitemap.php` (`/sitemap.xml`).
- **Admin CMS:**
  - `admin.php` → `admin/index.php` (auth, CSRF, routing, `?public=1` JSON, and inline admin JS).
  - `admin/lib/services.php` (`pbLoadServices`, `pbDefaultServices`, `pbNormalizeServiceLink`, `pbSlugServiceId`).
  - `admin/lib/public_render.php` (`pbPublicData`, `pbRenderPublicPage`, `pbApplyServices`, `pbApplyArticles`, `pbApplyFaq`, `pbApplyImages`, `pbApplyWhatsApp`).
  - `admin/lib/security.php` (CSRF, password verification, login rate limiting, `escapeHtml`).
  - `admin/lib/normalize.php` (URL, WhatsApp, slug normalizers).
  - `admin/lib/storage.php` (`saveSettings` atomic write to `data/storage.php`).
  - `admin/actions/` (`login.php`, `save.php`, `save_service.php`, `upload.php`, `save_faq.php`, `save_artikel.php`, `import_artikel.php`).
  - `admin/views/` (`tab-whatsapp.php`, `tab-logo.php`, `tab-faq.php`, `tab-artikel.php`, `tab-password.php`, `tab-layanan.php`, `tab-gambar.php`).
- **Stylesheets:** `assets/css/design-tokens.css`, `assets/css/components.css`, `assets/css/landing.css`, `assets/css/effects.css`, `assets/css/legal.css`, `assets/css/admin.css`, `tryout/tryout.css`.

---

## 3. Non-Negotiable Engineering Rules

1. **Bootstrap & Security Guards:**
   - Every PHP include under `admin/` MUST keep the `POJOK_BERKAH_BOOTSTRAPPED` guard (`http_response_code(404); exit;`).
   - All admin `POST` handlers MUST verify CSRF (`verifyCsrf`) and `$isAuthenticated` before mutating state.
   - Escape all rendered text with `pbEsc()` (public) or `escapeHtml()` (admin). Validate URLs/images with `pbIsSafeUrl()`, `pbIsSafeImage()`, or `pbNormalizeServiceLink()`.
   - Never commit `data/storage.php`, `data/uploads/*` (except `index.php`), `.agents/`, `graphify-out/`, or secrets.

2. **Dynamic Services (`services[]`):**
   - Websites/units and the hero `Akses langsung` list (`hero-ledger-list`) are data-driven via `pbLoadServices($settings)` in `admin/lib/services.php`.
   - Do NOT hardcode service slots (`service_names`, `service_urls`, etc.) in views or renderers. Keep `pbLoadServices()` backward-compatible with legacy keys in `data/storage.php`.
   - `admin/actions/upload.php` (`pbAllowedImageSlots`) and `admin/views/tab-gambar.php` derive upload slots dynamically from `pbLoadServices()`.
   - In `admin/lib/public_render.php` (`declare(strict_types=1)`), every call to `pbReplace()` MUST pass a `callable` as its second argument (never a plain `string`), so `TypeError` cannot trigger a silent fallback to raw HTML.

3. **Admin Form & Submit-Button Behavior:**
   - Forms using `<button type="submit" name="action" value="...">` rely on `admin/index.php`'s submit listener copying `btn.name`/`btn.value` to a hidden input and deferring `disabled` via `setTimeout(..., 0)`. Never disable a submitter button synchronously inside a `submit` handler, or `$_POST['action']` will be dropped.

4. **CSS Cascade & 30-Day Cache:**
   - In `admin/index.php`, `components.css` is loaded **before** `admin.css` so `admin.css` has final precedence for admin styles — still check both files when styling shared classes (`.tabs`, `.tab-panel`, `.btn`, `.flash`).
   - `components.css` styles `.field input:not([type="file"]):not([type="checkbox"]):not([type="radio"])` (high specificity `0,4,1`). When styling admin file/checkbox/radio inputs in `admin.css`, always include `.field input[type="file"]` and preserve the bordered white box style around file inputs across all tabs.
   - All admin UI buttons and controls MUST be in Indonesian (never expose browser-native `"Choose File"` / `"No file chosen"` text). Wrap every `<input type="file" class="sr-only">` inside `.file-picker` with `<label class="file-picker-btn">` (`Pilih file` / `Pilih gambar`) and `<span class="file-picker-name"></span>` (empty until a file is selected).
   - Do NOT put `placeholder="..."` attributes on admin `<input>` or `<textarea>` fields; keep empty inputs clean and use `<label>` + `.field-hint`/`.hint` below the input when format guidance is needed.
   - `.htaccess` sets `Cache-Control: public, max-age=2592000` on static assets, and Cloudflare caches CSS/images (`cf-cache-status: HIT`). **Always bump `?v=YYYYMMDD-N`** in HTML/PHP `<link>` tags whenever modifying any `.css` file.

5. **Frontend Design Standards:**
   - Follow `.agents/skills/frontend-design/SKILL.md`: solid high-contrast headlines (no partial `.grad` spans), purposeful content over abstract SaaS mockups, no ALL-CAPS kickers/eyebrows, no middle-dot brand separators, and plain active-voice Indonesian copy.

---

## 4. Verification Before Commit

- **PHP syntax check (XAMPP):**
  ```powershell
  C:\xampp\php\php.exe -l <modified-file.php>
  ```
- **SSR render smoke test** (whenever changing `index.html`, `tentang-kami.html`, `admin/lib/public_render.php`, or `admin/lib/services.php`):
  ```powershell
  @'
  <?php
  define('POJOK_BERKAH_BOOTSTRAPPED', true);
  require 'admin/lib/public_render.php';
  $status = null;
  $out = pbRenderPublicPage(file_get_contents('index.html'), [], $status);
  echo 'status=' . $status . ' bytes=' . strlen($out) . ' works=' . substr_count($out, '<article class="work reveal">') . PHP_EOL;
  '@ | C:\xampp\php\php.exe
  ```
  Always verify `$status === 'ok'` (no silent fallback) and test edge cases (e.g., empty optional groups and legacy `data/storage.php` items with custom IDs lacking new fields).
- **Deployment check:** Verify `.github/workflows/deploy.yml` `exclude` list still excludes dev/local-only files if adding new tooling directories.
- **Graphify updates:** Whenever the user asks to update Graphify ("update graphify" / "perbarui graphify"), execute the `/graphify --update` incremental update workflow (following `.agents/skills/graphify/references/update.md` and preserving `graphify-out/.graphify_build.json` excludes) instead of a full rebuild.
