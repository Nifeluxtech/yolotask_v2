# YOLOTASK 2027 shared UI system

## Scope

One design system serves the main, earner, advertiser, reviewer and admin subdomains. Styling is plain CSS and JavaScript with no build-time front-end dependency. The shared sources live in `shared/assets/css/` (`yolotask.css` tokens and base components, `components.css` app shell and page components, `signature.css` feature screens, `market.css` marketplace layer) and `shared/assets/js/yolotask.js`. `scripts/build-assets.sh` copies them into each portal's `assets/css/app.css`, `assets/css/market.css` and `assets/js/ui.js`; never edit the generated copies. `tests/smoke/premium-ui.sh` fails when a committed copy is stale.

## Light only

YOLOTASK 2027 renders light on every portal. There is no dark theme, no theme toggle, no `data-theme` attribute and no `yolo_theme` localStorage key; `premium-ui.sh` fails if any of them comes back. Dark mode is on the roadmap as "later".

## Tokens (`shared/assets/css/yolotask.css`)

| Token | Value | Use |
| --- | --- | --- |
| `--primary` | `#1749D2` royal blue | buttons, links, active nav, balance card |
| `--primary-strong` | `#1239A8` | hover / pressed |
| `--primary-soft`, `--primary-tint` | `#EAF0FE`, `#F3F6FF` | icon wells, selected rows, info notices |
| `--text` / `--brand-navy` | `#0D1730` deep navy | body text, headings, auth side panel |
| `--text-muted`, `--text-faint` | `#4A5675`, `#5B6782` | secondary text (AA on white and on the app background) |
| `--bg` | `#F5F7FC` | app background |
| `--surface`, `--surface-2` | `#FFFFFF`, `#F8FAFD` | cards, inset panels |
| `--border`, `--border-strong` | `#E3E8F1`, `#C6D1E6` | card borders, input borders |
| `--success-500` / `--success` | `#16A36A` fill / `#0E7D50` text | approved, credits |
| `--warning-500` / `--warning` | `#E69B25` fill / `#8A5A00` text | pending, waiting |
| `--danger` | `#D3263A` | errors, rejected, sign out |

Status colours are used as soft pills (`--*-soft` background + the AA text shade + a dot in the fill shade), never as small text in the raw brand fill colour. Font: Inter 400–800 from Google Fonts (`@import` added by the build script, `preconnect` in the signed-in layout) with a system-UI fallback. Radius: cards 16px (`--radius-card`), buttons 12px (`--radius-btn`), inputs 12px, pills 999px. Shadows are subtle (`--shadow-xs` … `--shadow-lg`). Motion: 150 ms ease (`--transition`), page fade 200 ms, all disabled under `prefers-reduced-motion`.

## Components

Buttons (`.btn` + `-primary`, `-secondary`, `-outline`, `-ghost`, `-danger`, `-danger-outline`, `-success`, `-warning`, `-link`; sizes `-sm`, `-lg`, `-block`, `-icon`), inputs (`.field`, `.label`, `.input`, `.input-hint`, `.input-error`, `aria-invalid`/`.is-invalid`, disabled, file inputs, `select`), a show/hide password button that `ui.js` adds to every `.field input[type=password]` (the input keeps its name and is switched back to `password` on submit), cards (`.card`, `.card-header`, `.stat-card`, `.card-danger`), badges / status pills (`.badge-success|warning|danger|info|neutral`), tables (`.table-wrap .table`), toasts (`.toast-*`) and notice cards (`.notice-card`, `.notice-warning`, `.notice-success`, `.verify-banner`), chips (`.chip`, `.check-chip`), segmented tabs (`.money-tabs`), native `<dialog>`, empty states (`.empty-state` + `.empty-icon`), progress bars, steppers (`.stepper`, `--steps`), job cards (`.job-card`, `yolotask_job_card()` in `shared/routes/jobs-helpers.php`), the balance card (`.balance-card`, `.balance-split`, `.balance-actions`; `.dash-hero` uses the same look) and the Profile menu (`.menu-group`, `.menu-list`).

Icons are inline Lucide-style SVGs (24px grid, 2px stroke) from `yolotask_nav_icon()` in `shared/bootstrap.php`; no icon font or CDN script.

## Navigation

`yolotask_portal_nav()` returns the signed-in navigation with `group => 'primary'` or `'more'`.

| Portal | Bottom bar (phones) / top of the sidebar | "More" (sidebar, Profile hub, dashboard shortcuts) |
| --- | --- | --- |
| Earner | Home (`dashboard.php`), Jobs (`jobs.php`), Market (`marketplace.php`), Wallet (`wallet.php`), Profile (`account.php`) | Tasks, My work, Referrals, Notifications, Leaderboard, Levels, My products, My sales, Bank account |
| Advertiser | Overview (`dashboard.php`), Campaigns (`campaigns.php`), Create (`campaign-new.php`), Wallet (`wallet.php`), Profile (`account.php`) | Jobs, Marketplace, Referrals, Notifications, My products, My sales, Bank account, Top up |
| Reviewer | Home, Appeals, Stale, Account (+ Sign out on phones) | — |
| Admin | Home, Users, Tasks, Money, Account (+ Sign out on phones) | — |

Pages without their own tab light up the closest one (e.g. Tasks and My work → Jobs, Bank account → Wallet, Referrals → Profile). Layout by width:

- **Phones (<768px)**: fixed header (brand, bell with unread count, avatar → Profile) and a fixed bottom bar with exactly the five primary items, safe-area aware. Earners and advertisers sign out from Profile.
- **Tablets (768–1023px)**: an 88px icon rail on the left with the primary items and Sign out; the header shows the page title; no bottom bar.
- **Desktop (≥1024px)**: a 248px left sidebar (brand, primary items, "More" list with the unread count on Notifications, Sign out) and a top header (page title, bell, profile chip). Content is capped at 1200px.

The public, auth, document and market layouts keep a simple header with links on wide screens and a small bottom bar on phones.

## Earner screens

- **Dashboard** (`shared/routes/earner-dashboard-view.php`, earners only; other roles keep the shared dashboard markup with the new styles): greeting + avatar initial, unread count, balance card (available, on hold, task rewards pending) with Withdraw and Wallet, shortcuts to every secondary page, work stats, recommended jobs (`Jobs::listOpen`) and quick tasks (`Tasks::feed`), recent wallet activity with reference numbers, activation status, daily check-in, referral progress (bonus per activation from `Referrals::activationBonus`, invited / activated counts) and level progress. Widgets with no data are left out. Earners have no deposit page, so there is no Deposit shortcut.
- **Jobs**: job cards with reward, type (online/offline, YOLOTASK badge), time limit, steps, slots left and the proof requirement. **Job page**: status track Available → Accepted → Submitted → Under review → Approved / Rejected, steps with the existing upload limits.
- **Wallet**: balance card, withdrawals with `#W<id>` references and status pills, history with ledger entry references (`#<id>`, links to the receipt). **Withdraw**: stepper Amount → Bank → Review → Confirm on the existing two-step preview / confirm flow.
- **Referrals**: earnings summary with invited and activated counts, copy links, share links (WhatsApp, Telegram, X), referral leaderboard link.
- **Profile** (`account.php`): profile header, menu groups (account, earning, help and legal) and Sign out, then the existing profile, password, devices and close-account forms.
- **Activation**: price block for the one-time fee; activated users see their activation date.

## Accessibility and responsive behaviour

Skip link, semantic headings (the page `<h1>` stays in the DOM; on tablet/desktop it is visually hidden because the header shows the title), visible focus rings, 44px touch targets, `aria-current` on active nav items and steps, live regions for toasts, native `<dialog>` handling, reduced-motion and forced-colors styles, no horizontal overflow at 320px. Verify at 320, 375, 768, 1024 and 1280px.

## Verification

Run `bash scripts/build-assets.sh`, `bash tests/smoke/premium-ui.sh`, every `php tests/smoke/*.php`, `git diff --check` and `php -l` on changed PHP before deployment. After deploying, check the earner and advertiser sign-in, dashboard, wallet and withdraw pages on a phone and a desktop, confirm all linked CSS/JS return 200, and that the maintenance page and tester banner still show.

## Marketplace layer

Marketplace pages (Browse, My Products, My Sales, the product editor, the public product and order pages, and the admin review) also link `assets/css/market.css`, built from `shared/assets/css/market.css` into the main, earner, advertiser and admin portals. A route registers it with `yolotask_page_css('assets/css/market.css')` (done once in `shared/routes/market-helpers.php`); the authenticated and market layouts link every registered sheet after `app.css`. All marketplace classes use the `.mk-` prefix and the shared tokens: product cards with a fixed 4:3 cover frame (`.mk-media`, tinted initial placeholder when there is no cover, sale ribbon when a bonus price applies), chips derived from existing product columns, a search bar, a two-column product page with a sticky buy panel on desktop and a fixed buy bar on phones (`.mk-buybar`), and trust badges. Targets stay at 44px or more; hover effects only apply to fine pointers and are removed under reduced motion; forced-colors gets solid borders.
