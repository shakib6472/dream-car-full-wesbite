# Crescent Line Motors — WordPress Migration Plan

Source: `crimson-drive-deal-main/` (TanStack Start / React 19 / Tailwind v4)
Target: WordPress 7.0 @ `http://localhost/dreamcar` (XAMPP, PHP 8.2.12, MySQL)
Constraint: **pure PHP only** — no React, no Node at runtime or build time.

---

## 1. Architecture

Two deliverables, with a strict split:

### Plugin — `clm-core` (`wp-content/plugins/clm-core/`)
Owns everything that must survive a theme change.

- `clm_vehicle` custom post type + 6 taxonomies + all vehicle meta
- Custom admin metaboxes for vehicle data (no ACF dependency)
- Business info settings page (NAP, hours, license, socials, lender badges)
- Lead capture: contact / trade-in / financing application -> `wp_clm_leads` table + admin list + email
- Query helpers for inventory filtering & sorting
- One-time seeder: imports the 4 existing vehicles + their images
- Shortcodes for the interactive tools

### Theme — `crescent-line` (`wp-content/themes/crescent-line/`)
Classic PHP theme (not block/FSE). Presentation only.

- All templates + template-parts
- The compiled Tailwind CSS (static file, no build step)
- Vanilla JS: mobile nav, dropdown, save-vehicle, payment calculator, trade-in widget

---

## 2. Asset & CSS strategy

| Asset | Source | Destination |
|---|---|---|
| Tailwind CSS | `https://crimson-drive-deal.lovable.app/assets/styles-gSr-KrVs.css` (96 KB, 642 classes, all `oklch` tokens, `bg-gradient-hero`, `bg-gradient-metal`, `shadow-elevated`, `shadow-red`, `font-price`) | `theme/assets/css/app.css` |
| Fonts | Google Fonts CDN (Outfit, Open Sans, Bebas Neue) | same remote link in `header.php` |
| Logo | Lovable CDN `/__l5e/assets-v1/b5971873-.../crescent-line-motors-logo.png` (webp, 25 KB) — **not in the zip** | `theme/assets/img/logo.webp` |
| 9 JPEGs | `src/assets/*.jpg` (~921 KB) | site images -> `theme/assets/img/`; 4 car photos -> Media Library as featured images |
| favicon | `public/favicon.png` | `theme/assets/img/favicon.png` |

Any class the compiled CSS lacks goes into a small hand-written `theme/assets/css/custom.css`. Template classes are copied verbatim from the JSX, so coverage should be near-total.

---

## 3. Data model

**Post type:** `clm_vehicle` — `has_archive => 'inventory'`, `rewrite => ['slug' => 'inventory']`, supports title/editor/thumbnail/excerpt.

**Taxonomies** (all hierarchical=false, admin-filterable):
`clm_make`, `clm_model`, `clm_body`, `clm_fuel`, `clm_drivetrain`, `clm_transmission`

**Post meta** (all `_clm_` prefixed, registered with `register_post_meta` + sanitize callbacks):

| Key | Type | From |
|---|---|---|
| `_clm_year` | int | `year` |
| `_clm_trim` | string | `trim` |
| `_clm_price` | int | `price` |
| `_clm_monthly` | int | `monthly` (auto-calculated, manually overridable) |
| `_clm_mileage` | int | `mileage` |
| `_clm_engine` | string | `engine` |
| `_clm_exterior` | string | `exterior` |
| `_clm_interior` | string | `interior` |
| `_clm_vin` | string | `vin` |
| `_clm_stock` | string | `stock` |
| `_clm_popularity` | int | `popularity` (Popular Vehicles sort) |
| `_clm_features` | array | `features[]` (repeatable rows) |

`added` (arrival order) -> native `post_date`. `description` -> post content. `image` -> featured image.
Vehicle title format: `2021 Ford F-150` with trim in meta — matches the card layout exactly.

**Leads table** `wp_clm_leads`: `id`, `type` (contact|tradein|finance), `name`, `email`, `phone`, `payload` (JSON), `status`, `ip`, `created_at`.

---

## 4. URL map

| Current | WordPress | Implementation |
|---|---|---|
| `/` | `/` | `front-page.php` |
| `/inventory` | `/inventory/` | `archive-clm_vehicle.php` |
| `/inventory/$vehicleId` | `/inventory/{slug}/` | `single-clm_vehicle.php` |
| `/about` | `/about/` | Page + `page-about.php` |
| `/contact` | `/contact/` | Page + `page-contact.php` |
| `/services` | `/services/` | Page + `page-services.php` |
| `/financing` | `/financing/` | Page + `page-financing.php` |
| `/financing-application` | `/financing-application/` | Page + `page-financing-application.php` |
| `/second-chance-financing` | `/second-chance-financing/` | Page + `page-second-chance.php` |
| `/payment-calculator` | `/payment-calculator/` | Page + `page-payment-calculator.php` |
| 7 policy pages | same slugs | Pages + shared `page-policy.php` (CSS-counter numbering, Gutenberg-editable) |
| 404 | — | `404.php` |

Inventory filters keep the same 8 query params (`make`, `model`, `year`, `price`, `body`, `mileage`, `drivetrain`, `fuel`) — now server-side via `WP_Query` `tax_query` + `meta_query`, so results are crawlable.

---

## 5. Work phases

**Phase 0 — Prep**
Move `crimson-drive-deal-main*` out of the web root (currently publicly downloadable). Enable pretty permalinks (currently the `/index.php/...` PATHINFO fallback). Pull the CSS, logo and images.

**Phase 1 — Plugin core**
CPT, taxonomies, meta registration, admin metaboxes, settings page, activation seeder for the 4 vehicles + image sideload.

**Phase 2 — Theme shell**
`style.css`, `functions.php`, enqueues, `header.php` (both overlay + solid variants), `footer.php`, nav menus registered with the exact NAV/footer structure, mobile menu + dropdown JS.

**Phase 3 — Homepage**
`front-page.php` + parts: hero (with 8-field search), why-buy, inventory grid (5 sort modes), financing band, trade-in, about.

**Phase 4 — Inventory**
Archive with server-side filtering/sorting, vehicle card part, single vehicle page (spec grid, features, sticky sidebar, similar vehicles), save-vehicle via `localStorage` (`clm-saved-vehicles`).

**Phase 5 — Interior pages**
about, services (anchor nav + 5 sections + steps + extras), financing, second-chance, and the 7 policy pages.

**Phase 6 — Tools & forms**
Payment calculator (vanilla JS, same amortization math), trade-in widget, contact form, 550-line financing application — all wired to `admin-post.php` handlers with nonce + honeypot + email notification.

**Phase 7 — SEO & QA**
Per-page `<title>`/meta/OG (replacing the leftover "Lovable App" defaults), `Vehicle` JSON-LD, canonical tags, XML sitemap hook, then side-by-side pixel QA against the live site at desktop/tablet/mobile.

---

## 6. Decisions needed

1. **Vehicle URL slugs** — original ids were `f150`, `jeep`, `accord`, `camry`. Recommend SEO slugs (`2021-ford-f-150-xlt-4x4`). Exact-match is also possible.
2. **SSN on the financing application** — the form collects SSN, DL number and DOB. Recommend the online submit *omits* SSN (keep it print/download-only, as the app already supports) rather than storing it in MySQL. Storing it creates real legal exposure.
3. **Content editability depth** — Phase 1 replicates exactly with structured content in template parts. Making every services/steps/FAQ/stats block editable from wp-admin is a meaningful extra build. Policy pages and vehicles are editable from the start either way.

## 7. Flags

- Site title is currently "Dream Car"; all app copy says "Crescent Line Motors LLC". Will standardise on the latter.
- Footer social links are placeholder root URLs (facebook.com, instagram.com, google.com/maps) — need real ones.
- About-page stats (20+ years, 9,400 vehicles, 4.9/5) are invented placeholder numbers.
- Content uses British spellings on a US Alabama dealership site.
- `imagick` DLL is missing in this XAMPP; WordPress will fall back to GD. Fine for JPEG/PNG.
