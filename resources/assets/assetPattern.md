# Static assets

## Rules

- Files here are copied as-is. Reference them with `asset('build/assets/...')`. Do not import them from JS or CSS.
- A tenant asset path goes through `config('app.*')` or `tenantVideos()`. Never hardcode `img/fateh/...`.
- Streamed audio does not live under `public/build`. A locked file there breaks the build.
- Do not hand-copy a web manifest into `public/`.
- Open the heading below for images, fonts, or the build copy.
- A sibling-app logo file name equals that sibling's `name` in the tenant's `app.siblings`.
- Letterhead `.ttf` files under `resources/assets/fonts/` are deployed too: mPDF reads them from there.
- Keep the service-worker precache to `build/assets` js/css without `filament-*`; do not widen it.
- `VitePWA` keeps `manifest: false`, or every service-worker install fails.

## Story

2027-01-02 (moved from Rules): Login music stays in `public/audio/music/login/`, so the menu player does not pick it up.

Conventions for `resources/assets/` — static, non-hashed files copied verbatim to `public/build/assets/` by Vite, referenced by literal `asset('build/assets/...')` paths (not the Vite manifest).

### Directory structure

```
resources/assets/
├── audio/
├── fonts/
├── img/
│   └── <tenant>/     — per-tenant role-named files + bg/ backdrops, see Tenant-scoped assets below
├── js/
│   └── lib/
├── docs/             — downloadable guides (Launchpad artifact guide + data update guide), copied as-is by the one `resources/assets/docs` glob target
└── video/
    └── <tenant>/     — per-tenant sequentially-numbered files, see below
```

**Flat vs. nested:** single-use utility images (document icons, lock) live at `img/` root; thematic groups get a subfolder (`img/bg/`). The per-tenant role-file fallback strings in `config/tenants/` also target `img/` root (`build/assets/img/logo.svg`, etc.) as the generic/platform-default fallback. Tenant subfolders (`img/<tenant>/`, `video/<tenant>/`) are the one exception to "max 2 levels" — they're a separate categorization axis (per-company branding), not a thematic group. Reserve subfolders for 5+ related assets otherwise.

### Tenant-scoped assets

`img/<tenant>/` and `video/<tenant>/` (`<tenant>` = a slug matching a `config/tenants/<slug>.php` file, e.g. `fateh`, `persol`) are auto-discovered at config-resolution time via `tenantAsset()`/`tenantVideos()` (`app/Helpers/index.php`) — no filename is ever hardcoded in PHP or Blade. Two different naming conventions apply inside a tenant folder:
- **Images**: role-named, extension-agnostic — `logo.*`, `light.*`, `dark.*`, `favicon.*`, `user-background.*`, `admin-background.*`. Matched by basename only (`glob("{$dir}/{$role}.*")`), so `.jpg`/`.png`/`.svg`/`.webp` all work interchangeably per tenant.
- **Install icons** (2026-11-17): `icon-192.*`, `icon-512.*` (square, listed in the `/site.webmanifest` route's `components/manifest.blade.php`) and `apple-touch-icon.*` (180×180, linked in `components/dashboard/meta-tags.blade.php`), same role-name lookup; a tenant without them gets no extra manifest entries and the apple link falls back to the favicon. Missing ones are generated from `logo.*` by every `npm run build` and never overwritten, so a hand-made icon wins (`resources/icons/iconsPattern.md`, "Tenant install icons"). Since 2026-11-23 the same step also writes `icon-maskable-192.png` and `icon-maskable-512.png` (logo at about 56% (a 289px square inside the 80% safe circle) on a solid header-colour square), which the manifest lists with `purpose: "maskable"`.
- **Videos**: sequentially numbered, no fixed count — `1.<ext>`, `2.<ext>`, ... as many as that tenant has.
- **Backdrops** (`img/<tenant>/bg/`): a third shape — arbitrary count, any filename, matched by `glob("{$dir}/*.*")` (not a fixed role, not sequential numbering). The build only COPIES them (byte-identical; sharp touches nothing here — it only converts `sibling/` logos). Windows gotcha (2026-11-07): while the dev server or a browser tab still holds a backdrop open (e.g. `noon.webp`), `npm run build`'s output-folder wipe fails with `EPERM … lstat` and leaves `public/build` half-deleted; restart the server and rebuild, or run `npm run icons` + `npx vite build --emptyOutDir false` and re-copy `resources/assets/img` into `public/build/assets/img` without overwriting. Powers the user-panel quick-settings dynamic background; see `config/tenants/tenantPattern.md`'s "Dynamic user-panel backdrops" section for the full mechanism (`tenantBackdrops()`, the `backdrop_mode` flag, and why a `'time'`-mode tenant's filenames are semantically load-bearing — `morning`/`noon`/`evening`/`night` — while a `'tabs'`-mode tenant's aren't).
- **Sibling-app logos** (`img/<tenant>/sibling/`, 2026-11-03): matched by NAME, not role — `<name>.<ext>` must equal the sibling's `name` in the tenant's `app.siblings` list (case-insensitive), resolved by `tenantSiblings()`; the build converts each one to an identical 160×160 WebP (`resources/icons/logos.mjs`, output `img/<tenant>/sibling/optimized/`; in `public/build/assets/img/<tenant>/sibling/` only the flat `.webp` files remain, the originals are not shipped); a missing file shows the generic app icon. See `config/tenants/tenantPattern.md` («Login-card sibling apps»).
- A tenant may keep an `extra/` subfolder for unused/reference assets — the glob only checks the tenant's immediate folder, so `extra/` is correctly ignored by the mechanism.

Onboarding a new tenant is purely additive: add the folder + files, add one `config/tenants/<slug>.php` file, set `APP_TENANT`. Never hardcode a tenant's asset path outside `config/tenants.php`.

### Build pipeline

`vite-plugin-static-copy` copies each `resources/assets/{audio,video,img,fonts,js,docs}` tree to `public/build/assets/`, preserving structure, non-hashed. `resources/js/` and `resources/css/` are Vite-processed/hashed separately — never mix. **Exception — streamed media must NOT live under `public/build`:** a playing/streamed file there holds a Windows handle that makes Vite's `emptyOutDir` wipe fail mid-build (EPERM/ENOTEMPTY), half-deleting the served bundle — every asset 404s until the handle releases (even a stuck `php artisan serve` response holds one). The menu-player music therefore lives in **`public/audio/music/`** (hand-copied, gitignored, globbed by the blade), as does the login-card music toggle's `auth.mp3` (`public/audio/music/login/` + source copy at `resources/assets/audio/music/login/` — the `login/` subfolder keeps it out of the menu player's non-recursive library glob; see viewPattern.md §4's login-card music toggle for the full mechanism), and the audio copy target is narrowed to the root alarm files only:

```javascript
viteStaticCopy({
    targets: [
        {src: 'resources/assets/audio/*.mp3', dest: 'assets/audio'},
        {src: 'resources/assets/video', dest: 'assets'},
        {src: 'resources/assets/img', dest: 'assets'},
        {src: 'resources/assets/fonts', dest: 'assets'},
        {src: 'resources/assets/js', dest: 'assets'},
    ]
})
```

**Icon font pipeline (2026-11-03) — now lives in ONE folder: `resources/icons/` (build script, guard, safelist, tests and `generated/`). Full documentation: `resources/icons/iconsPattern.md`.** In short: `npm run build` first runs `resources/icons/build.mjs`, which scans the repo, cuts the 5 MB `material-symbols-rounded.woff2` down to ≈225 KB of the icons actually used, and writes it with a full-font backup, `rounded.css` into the gitignored `resources/icons/generated/` (no static copy: both `app.css` and `filament.css` `@import` the generated `rounded.css`, so Vite content-hashes the fonts — safe under the one-year `immutable` cache). Never hand-edit or upload `generated/`.

### Offline fallback copy — `resources/fallback/`

Sibling of `resources/assets/` (not inside it): a dormant committed copy of the font/icon files (`fonts/`, `material-symbols/`), most importantly the real 5 MB `material-symbols-rounded.woff2` that otherwise exists only in gitignored `node_modules` (the three empty `material-symbols-*.woff2` decoys that used to sit in `resources/assets/fonts/` were deleted on 2026-11-10; text fonts only live there now). Its `viteStaticCopy` target (`{src: 'resources/fallback', dest: '.'}` → `public/build/fallback/`) is deliberately commented out in `vite.config.mjs`; uncomment + `npm run build` only for a rainy day. Details in `resources/fallback/README.md`. No other runtime asset is CDN-loaded — the only internet-dependent features are Google Translate and the radio streams, which degrade gracefully.

### Reference patterns

```blade
<img src="{{ asset('build/assets/img/logo.svg') }}" alt="Logo">

<style>
    @font-face {
        font-family: 'CustomFont';
        src: url('{{ asset('build/assets/fonts/custom.woff2') }}') format('woff2');
    }
</style>

<audio x-ref="notification" src="{{ asset('build/assets/audio/alarm.mp3') }}"></audio>
<video src="{{ asset('build/assets/video/hero-bg.mp4') }}" autoplay muted loop></video>
<script src="{{ asset('build/assets/js/lib/confetti.browser.min.js') }}"></script>
```

Tenant-scoped brand assets are never hand-written as literal paths like the above — always go through `config('app.*')` (resolved per-tenant from `config/tenants/<slug>.php`) or `tenantVideos()`, e.g. `asset(config('app.company_logo'))`, not `asset('build/assets/img/fateh/logo.png')`.

```css
.hero {
    background-image: url('/build/assets/img/hero-bg.jpg');
}
```

### Categorization

| Asset Type | Location | Processing |
|------------|----------|------------|
| UI sound effects (alarm, outgoing, incoming) | `audio/` (flat) | Copied as-is |
| Custom web fonts | `fonts/` | Copied as-is |
| Downloadable guides (`launchpad-artifact-guide.md`) | `docs/` | Copied as-is to `public/build/assets/docs/`; link with `asset('build/assets/docs/…')` and the `download` attribute (the browser would show `.md` inline otherwise) |
| Vendored browser-global JS | `js/lib/` | Copied as-is (assigned to `window`, loaded via literal `<script src=asset(...)>`) |
| Per-tenant brand logos/backgrounds/favicon | `img/<tenant>/` | Copied as-is; role-named, see Tenant-scoped assets above |
| Per-tenant dynamic backdrop set | `img/<tenant>/bg/` | Copied as-is; arbitrary count/filename, see Tenant-scoped assets above |
| Generic/platform-default logos | `img/` root | Copied as-is; fallback when a tenant lacks a role file |
| Hero/background images (non-tenant) | `img/` root or `img/bg/` | Copied as-is |
| Header occasion/weather decoration figures and strips (pomegranate, watermelon, xmas-tree, flowers, teddy, bunny, snowman, umbrella, cloudbank) | `img/occasions/` | Copied as-is; referenced as `asset('build/assets/img/occasions/…')` from `components/dashboard/navbars/top.blade.php`; see `resources/css/userStylesPattern.md` §5.3 `.weather-fx` |
| Icon system (SVG) | `img/icons/` | Potential future: sprite generation |
| Per-tenant auth-page video playlist | `video/<tenant>/` | Copied as-is; sequentially numbered, see Tenant-scoped assets above |

### Letterhead font families

`fonts/<slug>/` holds the correspondence letterhead families (`vazirmatn`, `parastoo`, `noto-naskh-arabic`, `tinos`, `inter`; manifest + licences in `fonts/FONTS.md`). The build copies them to `public/build/assets/fonts/<slug>/`; the browser loads them through `@font-face` emitted by `paper.blade.php`, mPDF reads the `.ttf` straight from `resources/assets/fonts` (so those files must be deployed too). The registry is `config/ai/correspondence.php` `fonts`. `fonts/b-nazanin/` is optional, gitignored and licence-dependent.

### Anti-patterns

| Violation | Correction |
|-----------|-----------|
| Importing assets from `resources/assets/` in JS/CSS | Use `resources/` sibling folders for Vite-processed assets; `assets/` is static copy only |
| Hashing filenames manually | Vite hashes JS/CSS; `assets/` contents stay literal for direct reference |
| Deep nesting (`img/dashboard/widgets/icons/`) | Max 2 levels: `img/{category}/file` |
| Mixing processed and static assets | Keep `resources/js/img/` (processed) separate from `resources/assets/img/` (static) |

### Service worker

`resources/js/sw.js` (custom `injectManifest`, via `vite-plugin-pwa`) precaches only `build/assets/*.{js,css}` without `filament-*` (set in `vite.config.mjs` `VitePWA.injectManifest`; scriptPattern §4.2) via `precacheAndRoute(self.__WB_MANIFEST)`. Fonts and images load on demand; do not widen the list.

`VitePWA` carries `manifest: false` (2026-11-17). Without it the plugin wrote a placeholder `manifest.webmanifest` into `public/build/` while `public/sw.js` precached it from the site root: a permanent 404 made every service-worker install fail with `bad-precaching-response`. The app's real manifest is the dynamic `/site.webmanifest` route (`routes/web.php`), not a file; never hand-copy a manifest into `public/`.

### Notes

Three empty `material-symbols-*.woff2` decoys used to sit in `resources/assets/fonts/`. They were deleted. Text fonts only live there now. The real 5 MB icon font lives in `resources/fallback/` and in the icon build, not here.