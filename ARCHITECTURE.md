# WanaAsili (`SCENTED KE`) — Full System Architecture & AI Engineering Playbook

> **Purpose:** Single source of truth for building, securing, and maintaining the **WanaAsili** fragrance e-commerce platform. Any AI coding agent or human engineer reading this document has the exact reverse-engineered design system, brand tokens, frontend/backend architecture, cybersecurity controls, and skill-orchestration rules needed to execute without guesswork.

---

## 1. Product Scope & Route Architecture

### 1.1 Client Requirements
- **Brand:** `WanaAsili` — `SCENTED KE` (fragrance sprays, perfumes, body mists, body creams, atomizers, discovery sets).
- **Primary Landing Behavior:** Opening the site directs visitors straight to the **Shop** experience (`/` renders Shop, or `/` redirects cleanly to `/shop` — **Shop is the primary page**).
- **Core Public Pages (Strictly Scoped):**
  - `/shop` (and `/` primary entry): Full catalog, category strip, floating bottom filter bar, product grid.
  - `/home`: Editorial brand landing page (Hero, New Arrival, Scents Formula, Collection '26, Official Store, Behind The Scents, Social strip, Newsletter).
  - `/product/[slug]`: 50/50 split product detail view (gallery + size variants + scent profile/ingredients/shipping accordions + notes + reviews).
- **Required Utility, Commerce, Portal & Compliance Pages:**
  - `/auth/login`, `/auth/register`, `/auth/forgot-password`: Customer authentication. **Signing in is required to complete a purchase**; post-login redirects to `/cart` (if items exist) or `/shop`.
  - `/cart` & `/checkout`: Cart drawer/page + authenticated checkout flow.
  - `/account`: Customer portal (profile, saved addresses, order history, order status).
  - `/wasiliadmin`: Admin portal (RBAC-protected, obscured path: product/variant CRUD, inventory, order fulfillment, customer/audit overview).
  - `/contact`: Contact & CTA page.
  - `/legal/privacy`, `/legal/terms`, `/legal/security`, `/legal/returns`: Legal, privacy, security disclosure, and return policy pages.

---

## 2. Brand Identity & Design System (Reverse-Engineered + PDF Tokens)

### 2.1 Brand Tokens Extracted from `wanaasili  pdf.pdf`
| Token Role | Hex | Usage |
| :--- | :--- | :--- |
| `--wa-plum` (Primary Brand) | `#55145F` | Primary CTAs, wordmark, active states, dark editorial headings |
| `--wa-plum-deep` | `#3B0C42` | Hover states for primary buttons, high-contrast ink |
| `--wa-gold` (Luxury Accent) | `#BC7E02` | Fine hairlines, emblem borders, active variant rings |
| `--wa-gold-bright` | `#C89828` | Subtle metallic highlights, star ratings, badge accents |
| `--wa-blush` (Soft Surface) | `#FEE2EF` | Soft brand tint sections, secondary surface accents |
| `--wa-rose` (Secondary Blush) | `#FDCAE0` | Subtle dot/pattern accents, soft hover tints |

### 2.2 Reverse-Engineered Layout & Color Mapping (`arum.framer.wiki` → `WanaAsili`)
To preserve **100% of the editorial luxury feel** of the reference site while applying WanaAsili's palette:

| CSS Variable (`:root`) | Reference (`ARUM`) | WanaAsili Adaptation | Role |
| :--- | :--- | :--- | :--- |
| `--bg-canvas` | `#F4EEE6` | `#FDF8FA` (warm blush-ivory) | Main page background |
| `--bg-surface` | `#FAF8F5` | `#FFFFFF` / `#FFF9FB` | Elevated mini-cards, popovers |
| `--bg-media` | `#ECE5DA` | `#FEE2EF` (or `#F7E8EF` soft blush) | 4:5 product card & gallery backdrop |
| `--ink-primary` | `#141414` | `#1C0A20` (deep plum-black) | Body copy & headings |
| `--ink-brand` | `#141414` | `#55145F` | Brand accents, active links, primary buttons |
| `--ink-muted` | `#05050599` | `rgba(28, 10, 32, 0.60)` | Strikethrough prices, captions, footer labels |
| `--border-hairline` | `#05050526` | `rgba(85, 20, 95, 0.16)` | 1px dividers, accordion rules, footer lines |
| `--accent-gold` | `#FFBB5D` | `#BC7E02` | Borders, luxury highlights |
| `--accent-sage` | `#404731` / `#61890A` | `#55145F` / `#C89828` | Badges & active indicators |

### 2.3 Typography Scale (Exact Match)
- **Display / Serif:** `Hedvig Letters Serif` (Google Fonts)
  - Hero H1: `3rem` (`48px`), `line-height: 1.1`, `letter-spacing: -0.01em`
  - Editorial Manifesto / Section H2: `2.25rem` (`36px`), `line-height: 1.1`–`1.3`, `letter-spacing: -0.01em`
  - Category Strip / Product Title (PDP): `1.75rem`–`2rem` (`28px`–`32px`), `line-height: 1.3`, `letter-spacing: -0.01em`
  - Subheadings: `1.125rem`–`1.375rem`, `line-height: 1.3`
- **UI / Sans:** `Inter` / `Inter Variable`
  - Body: `0.9375rem`–`1rem` (`15px`–`16px`), `line-height: 1.3`, `letter-spacing: -0.02em`
  - Nav / Card Title / Price: `0.875rem` (`14px`), `letter-spacing: -0.02em`
  - Labels / Badges / Footer Links: `0.75rem`–`0.8125rem` (`12px`–`13px`), `letter-spacing: -0.02em`

### 2.4 Component & Motion Specs (Exact Match)
1. **Product Card:** `aspect-[4/5]`, `rounded-none` (`0px`), flat `--bg-media` background, top-left plain `12px` uppercase discount text (`10% OFF`), no box shadow, single bottom flex row (`title` left, `price` + muted `compareAt` right). Subtle image scale `1.03` on hover (`duration: 0.4s`, `cubic-bezier(0.44, 0, 0.56, 1)`).
2. **Buttons:**
   - Hero CTA: `1px solid rgba(254, 226, 239, 0.45)`, dark translucent fill, `rounded-[2px]`.
   - Primary CTA (Add to Cart / Filter / Shop Now): Solid `#55145F` (hover `#3B0C42`), `#FFFFFF` text, `rounded-[2px]`, tactile press `active:scale-[0.98]`.
   - Variant Selector Pills (`15 ml`, `25 ml`, `50 ml`): `1px solid var(--border-hairline)`, `rounded-[2px]`; active state uses `1px solid #55145F` + `#55145F` text.
   - Footer Social Buttons: `40px × 40px` `rounded-full` `1px solid var(--border-hairline)`.
3. **Floating Filter Bar & Luxury Perfume Facets (Shop):**
   - Fixed bottom-center bar (`rounded-[2px]`, `--bg-surface`, subtle shadow `0 2px 4px rgba(0,0,0,0.1)`), displaying `Filters {count} | CLEAR ALL | [Filter/Close]`.
   - Expands upward into a spacious, clean multi-facet drawer + live **Name / Note Search** input:
     - **Name / Key Note Search:** Live filter by fragrance name or raw note (`Oud`, `Rose`, `Bergamot`, `Vanilla`, `Musk`).
     - **Gender:** `Women` · `Men` · `Unisex`
     - **Design / Product Type:** `Perfume` · `Fragrance Spray` · `Body Mist` · `Body Cream` · `Atomizer` · `Discovery Set`
     - **Volume (`ml`):** `15 ml` · `25 ml` · `50 ml` · `100 ml` · `Travel / Discovery`
     - **Scent Family (Olfactory):** `Floral` · `Woody` · `Amber / Oud` · `Fresh / Citrus` · `Gourmand` · `Musk`
     - **Concentration:** `Extrait de Parfum` · `Eau de Parfum` · `Eau de Toilette` · `Body Mist / Spray`
     - **Occasion / Mood:** `Signature / Daily` · `Evening / Date Night` · `Travel & Gift`
     - **Price Range:** Dynamically adapts to active currency (`KES` or `USD`).
4. **Dual-Currency Toggle (`KES` / `USD`):**
   - Header & Footer selector (`KE (KES)` / `US (USD)`) persisted in cookie + `localStorage`.
   - `KES` is primary; `USD` converts cleanly using server-configured rate (or per-variant USD price), with server-authoritative totals at checkout.
5. **Motion Physics:**
   - **Smooth Scroll:** `Lenis` (`lenis@1.3.23`, `smoothWheel: true`).
   - **Text Reveal (`LineMaskSplit`):** `overflow: hidden` line wrapper sliding up (`0.4s easeOut`).
   - **Editorial Appear:** Overdamped spring feel (`stiffness: 200, damping: 64` / `stiffness: 300, damping: 40` with `0.1s`–`0.5s` stagger).
   - **Interactive Hover/Press:** `0.4s cubic-bezier(0.44, 0, 0.56, 1)` image zoom (`scale(1.03)`), `active:scale-[0.98]` button press, `0.15s` link transitions.
6. **Scroll, Cursor & Responsive Breakpoints (Exact Observed Mobile & Desktop Specs):**
   - **Desktop (`>= 1440px`):** 4-column product grid (`gap: 16px`), full horizontal nav (`Logo | Shop · Home · Contact · Account | KE/US · Cart (0)`), 50/50 split PDP, floating bottom-center filter bar.
   - **Tablet (`810px`–`1439px`):** 3–4 column adaptive product grid, condensed nav spacing.
   - **Mobile (`<= 809.98px`):** Solid `--bg-canvas` top bar (`Menu` left · centered `Logo` · `Cart (0)` right), **2-column product grid** (`repeat(2, minmax(0, 1fr))`), full-width bottom floating filter bar (`inset-inline: 16px`), full-width hero featured mini-card stacked at bottom, 1-column PDP & footer.
   - **Scroll Behavior:** `Lenis` smooth wheel + sticky header transitioning from transparent (over Home hero) to solid `--bg-canvas` with a `1px` bottom hairline on scroll + `IntersectionObserver` scroll reveals.
   - **Cursor & Drag States:** `pointer` on interactive controls, `grab` / `grabbing` on horizontal drag carousels (reviews/social strip), and `prefers-reduced-motion: reduce` fallbacks on all motion.

---

## 3. Design & UI Skills Stack (How Skills Work Together)

### 3.1 Installed Skills Inventory
- **21st.dev Suite** (`C:\Users\lewis\.agents\skills\21st-*`): `21st-ui-build`, `21st-ui-explore`, `21st-ui-review`, `21st-design-sync`, `21st-registry`, `21st-cli-use`, `21st-ai`, `21st-ui-reference`, `21st-video`.
- **Hallmark** (`C:\Users\lewis\.agents\skills\hallmark`): Hard anti-slop Floor rules, token discipline, `sloplint --render` verification.
- **Emil Design Eng** (`C:\Users\lewis\.codex\skills\emil-design-eng`): Animation frequency framework, GPU-only transforms, `:active` press physics, popover origins.
- **High-End Visual Design & Frontend Design** (`C:\Users\lewis\.agents\skills\high-end-visual-design`, `frontend-design`): Editorial spacing, typographic hierarchy, responsive collapse.
- **Anti-Slop Suite** (`C:\Users\lewis\.agents\skills\antislop*`): `antislop-ui`, `antislop-human` (WCAG contrast, keyboard focus), `antislop-layoutmobile` (mobile reflow, tap targets >= 44px), `antislop-copywriting`.
- **Astryx Pattern** (`@astryxdesign/core` / CSS custom-property cascade): Cascade-driven theming via `:root` and scoped `[data-theme]` variables with zero runtime JS overhead.

### 3.2 Conflict Resolution Rule for AI Agents
1. **Tier 1 (Highest Authority):** Reverse-engineered `arum.framer.wiki` layout/typography/card/button specs + `WanaAsili` PDF brand tokens (`#55145F`, `#BC7E02`, `#FEE2EF`, `#FDCAE0`).
2. **Tier 2 (Engineering Guardrails):** `hallmark` Floor (no `transition: all`, no `width`/`height` animation, `overflow-x: clip`, `:focus-visible`, `prefers-reduced-motion`, `minmax(0, 1fr)` grids), `emil-design-eng` press/easing rules, `antislop-human` accessibility.
3. **Tier 3 (Component Acceleration):** Use `21st-ui-build` (`21st search` / `21st review`) for complex interactive primitives (cart drawer, auth forms, admin data tables), styled strictly with Tier 1 tokens.

---

## 4. Frontend & Presentation Architecture (cPanel-Native)

- **Rendering & Routing:** Clean **PHP 8.1+ Templates** (`public_html/` + `.htaccess` clean URLs) — zero Node.js server required on cPanel; upload-and-run anywhere.
- **Styling:** `assets/css/tokens.css` (all `:root` WanaAsili variables) + `assets/css/main.css` (exact ARUM layout, 4:5 sharp cards, floating filter bar, 50/50 split PDP, responsive mobile drawer).
- **Motion & Smooth Scroll:** `Lenis` (`smoothWheel: true`) + `Motion` (`motion.dev` / IntersectionObserver `LineMaskSplit` text reveals + `cubic-bezier(0.44, 0, 0.56, 1)` & spring-curve transitions + `prefers-reduced-motion: reduce` support).
- **Interactive State:** Lightweight Vanilla ES Modules (`assets/js/cart.js`, `assets/js/filter.js`, `assets/js/pdp.js`) communicating with `/api/*.php` JSON endpoints (plus `localStorage` guest cart that merges into MySQL on login).
- **Directory Structure (`public_html/`):**
  ```text
  public_html/
    .htaccess                   # Clean URLs, HTTPS redirect, security headers, block /app & .env
    index.php                   # Front controller -> routes / & /shop to Shop, /home to Home, etc.
    app/
      config/                   # env.php, database.php (PDO), security.php
      middleware/               # auth.php, csrf.php, rate_limit.php
      models/                   # Product.php, Cart.php, Order.php, User.php
      views/
        layouts/                # header.php, footer.php
        pages/                  # shop.php, home.php, product.php, cart.php, checkout.php,
                                # login.php, register.php, account.php, admin.php, contact.php, legal.php
    api/
      auth/                     # login.php, register.php, logout.php
      cart/                     # index.php, add.php, update.php, remove.php
      orders/                   # create.php, webhook.php
      admin/                    # products.php, orders.php, upload.php
    assets/
      css/                      # tokens.css, main.css
      js/                       # motion.js, cart.js, filter.js, pdp.js
      images/                   # brand/ (logo from PDF), products/
    sql/
      schema.sql                # MySQL 8 / MariaDB schema (importable via phpMyAdmin)
      seed.sql                  # Initial WanaAsili products & admin bootstrap
  ```

---

## 5. Backend & Database Architecture (PHP 8.x + MySQL / MariaDB)

> **Hosting Target: Standard cPanel (Apache + PHP 8.1+ + MySQL/MariaDB)**
> Simple, fast, and 100% compatible with any cPanel shared or VPS hosting. Uses **PHP PDO** with `ATTR_EMULATE_PREPARES => false` (native prepared statements) and InnoDB transactions.

### 5.1 Core Data Model (`sql/schema.sql`)
- **`users`**: `id` (INT AI / CHAR(36) UUID), `email` (unique), `password_hash` (`password_hash(..., PASSWORD_DEFAULT)`), `full_name`, `phone`, `role` (`'CUSTOMER' | 'ADMIN'`), `created_at`.
- **`products`**: `id`, `slug` (unique), `name`, `subtitle`, `description`, `category` (`'PERFUME' | 'FRAGRANCE_SPRAY' | 'BODY_MIST' | 'BODY_CREAM' | 'ATOMIZER' | 'DISCOVERY_SET'`), `gender` (`'WOMEN' | 'MEN' | 'UNISEX'`), `scent_family` (`'FLORAL' | 'WOODY' | 'AMBER_OUD' | 'FRESH_CITRUS' | 'GOURMAND' | 'MUSK'`), `concentration` (`'EXTRAIT' | 'EDP' | 'EDT' | 'MIST_SPRAY'`), `occasion` (`'SIGNATURE' | 'EVENING' | 'TRAVEL_GIFT'`), `collection_tag` (`'Best Seller' | 'New Arrival' | 'On Sale' | 'Travel Kit'`), `scent_profile_json`, `ingredients`, `shipping_info`, `is_active`.
- **`product_variants`**: `id`, `product_id` (FK), `label` (`15 ml` | `25 ml` | `50 ml` | `100 ml` | `Standard`), `volume_ml` (INT NULL), `sku` (unique), `price_kes` (INT), `compare_at_kes` (INT NULL), `price_usd_cents` (INT), `compare_at_usd_cents` (INT NULL), `stock_qty` (INT).
- **`product_images`**: `id`, `product_id` (FK), `url`, `alt`, `sort_order`.
- **`cart_items`**: `id`, `user_id` (FK), `variant_id` (FK), `quantity` (INT > 0), UNIQUE(`user_id`, `variant_id`).
- **`orders` & `order_items`**: `id`, `order_number`, `user_id` (FK), `status` (`PENDING` | `PAID` | `PROCESSING` | `SHIPPED` | `DELIVERED` | `CANCELLED`), `subtotal_cents`, `shipping_cents`, `total_cents`, `shipping_address_json`, `payment_ref`, `created_at`. Snapshots `unit_price_cents` at purchase time.
- **`audit_logs`**: `id`, `actor_id`, `action`, `target_type`, `target_id`, `ip_address`, `created_at`.

### 5.2 Authenticated Purchase Flow
1. Guest browses `/shop`, `/home`, `/product/{slug}`, and adds items to local cart state (`localStorage`).
2. Clicking **Checkout** (or **Proceed to Buy**) checks PHP `$_SESSION['user_id']`:
   - If unauthenticated -> redirects to `/login?next=/cart` (or `/shop`).
   - On login/register -> PHP merges guest items into MySQL `cart_items` and redirects to `/cart` (if items exist) or `/shop`.
3. `/api/orders/create.php` verifies CSRF token, validates inputs, computes totals **strictly from MySQL `product_variants` (`price_kes` / `price_usd_cents`)** inside a `PDO::beginTransaction()`, atomically decrements `stock_qty` (`WHERE stock_qty >= ?`), creates the `PENDING` order, and routes to the **Paystack-ready adapter** (`PaystackService::initialize()` when `PAYSTACK_SECRET_KEY` is configured in `.env`, or sandbox pending-order confirmation until live keys are added). Webhook `/api/orders/paystack-webhook.php` verifies `x-paystack-signature` (HMAC-SHA512) before marking orders `PAID`.

---

## 6. Cybersecurity Architecture, Tools & Verification

### 6.1 Defense-in-Depth Controls
| Layer | Threat | Control Implemented |
| :--- | :--- | :--- |
| **Auth & Sessions** | Credential stuffing, session hijacking | `password_hash()` (Argon2id/Bcrypt) + `password_verify()`; `session_regenerate_id(true)` on login; `HttpOnly`, `Secure`, `SameSite=Lax` session cookies; CSRF token (`hash_equals`) on all POST forms & APIs; MySQL/file-backed rate limiting on `/api/auth/*`. |
| **Authorization (Anti-IDOR)** | Horizontal/vertical privilege escalation | Every `/account` and `/api/orders` query scopes by `WHERE id = ? AND user_id = ?`. Every `/admin` and `/api/admin/*` endpoint enforces `requireAdmin()` (`$_SESSION['role'] === 'ADMIN'`). |
| **Input & Injection** | SQLi, XSS, path traversal | PHP **PDO** with `PDO::ATTR_EMULATE_PREPARES => false` (real parameterized queries); `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')` on all HTML output; `.htaccess` blocks direct web access to `app/`, `sql/`, and `.env`. |
| **Payment Integrity** | Price tampering, replay, race conditions | Server-side price lookup from `product_variants`; atomic stock decrement (`UPDATE product_variants SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty >= ?`) inside PDO transaction; HMAC webhook signature verification. |
| **HTTP Security Headers** | Clickjacking, MIME sniffing, XSS | `.htaccess` sets `Content-Security-Policy`, `Strict-Transport-Security`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`. |
| **Secrets & Storage** | Credential leaks, unsafe uploads | `.env` stored outside `public_html` (or blocked via `.htaccess`); admin image uploads validated via `finfo_file()` MIME check, size cap, and random UUID filenames. |

### 6.2 `claude-red-audit` Security Checklists & Verification Workflow
All implementation and pre-release security reviews MUST apply the local `claude-red-audit` skill (`C:\Users\lewis\.agents\skills\claude-red-audit\SKILL.md`) and its reference checklists:
- **`claude-red-api-security.md`:** Enforce auth, rate limiting, strict Content-Type checks, and safe error responses (no stack traces/SQL errors) on `/api/*`.
- **`claude-red-idor.md`:** Verify object-level ownership (`WHERE id = ? AND user_id = ?`) on every `/account`, `/cart`, and `/api/orders/*` endpoint, and strict `ADMIN` role checks on `/admin` & `/api/admin/*`.
- **`claude-red-business-logic.md`:** Prevent negative quantities, currency-switch price manipulation, race conditions on stock/checkout (PDO row locks / atomic `UPDATE ... WHERE stock_qty >= ?`), and replay on Paystack webhooks.
- **`claude-red-sqli.md`:** Enforce `PDO::ATTR_EMULATE_PREPARES => false` and parameterized queries across 100% of MySQL queries (including dynamic Shop filters & `ORDER BY` allowlists).
- **`claude-red-xss.md`:** Escape all output via `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')`, validate URLs/slugs, and enforce strict CSP headers in `.htaccess`.
- **`claude-red-file-upload.md`:** Validate admin product image uploads via `finfo_file()` magic bytes, strict extension allowlist (`jpg`, `png`, `webp`), size limit, and non-executable upload directory.
- **`claude-red-jwt.md` / Session & `claude-red-ssrf.md`:** Hardened `HttpOnly`/`Secure`/`SameSite=Lax` PHP sessions (`session_regenerate_id(true)`), and strict Paystack outbound domain allowlist (`api.paystack.co` only, no user-controlled URLs).
- **`claude-red-reporting.md` + Static/Dynamic Gates:** Run `php -l` syntax checks, `semgrep --config p/php --config p/owasp-top-ten`, `gitleaks detect`, and Playwright auth/IDOR negative tests.

---

## 7. AI Agent Operating Manual (How Any AI Should Use This Repo)

When any AI agent works on this project, execute in this exact order:
1. **Read Context First:** Load `ARCHITECTURE.md` (this file) and `src/styles/tokens.css` before writing any code.
2. **Enforce Brand & Clone Fidelity:**
   - Never use `ARUM` text or `#ECE5DA` if `--bg-media` / WanaAsili tokens apply; use `WanaAsili` (`SCENTED KE`) and `#55145F` / `#BC7E02` / `#FEE2EF` / `#FDCAE0`.
   - Never replace the sharp `0px`/`2px` editorial card/button aesthetic with generic rounded-2xl SaaS cards or purple-blue gradients.
3. **Run Design & Code Quality Gates:**
   - Check `hallmark` Floor rules (no `transition: all`, no `100vw`, `minmax(0, 1fr)` grids, `:focus-visible`, `prefers-reduced-motion`).
   - Run `npx -y @21st-dev/cli review <changed-files>` or `node <hallmark>/scripts/sloplint.mjs <file>` on UI edits.
4. **Run Security & Build Gates:**
   - Verify every PHP endpoint validates CSRF, authenticates session, uses PDO prepared statements, and escapes HTML with `htmlspecialchars()`.
   - Run `php -l` across all PHP files, `node <hallmark>/scripts/sloplint.mjs` on CSS/HTML views, and Playwright/browser visual & auth/IDOR checks before reporting completion.
