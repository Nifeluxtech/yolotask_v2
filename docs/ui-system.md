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
| Reviewer | Home, Appeals, Stale, Account (+ Sign out on phones) | Desktop sidebar sections from `yolotask_staff_sections()`: Overview · Review queues (Appeals, Job appeals, Stale & YOLOTASK proofs, YOLOTASK jobs) · You (My decisions, My account) |
| Admin | Home, Users, Tasks, Money, Account (+ Sign out on phones) | Desktop sidebar sections: Overview · People (All users, Earners, Advertisers) · Work (Jobs, Campaigns, YOLOTASK tasks, Submissions, Appeals, Account activation) · Money (Wallets, Ledger, Withdrawals, Deposits & payments, Reports) · Growth (Referrals, Earner levels, Leaderboard, Marketplace, Broadcasts) · Settings (Task settings, Platforms & prices, Payment settings, Maintenance, My account) |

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

## Auth pages (step 3)

`shared/views/layouts/auth.php` serves login, register, forgot, reset, verify and done on every portal; routes, field names, action URLs, CSRF, the honeypot/form stamp, rate limiting and session logic are unchanged.

- **Sign in / Create account switch** (`.auth-tabs`) at the top of the earner and advertiser login and register cards (links to `login.php` / `register.php`). Staff (reviewer, admin) sign-in has no switch and keeps "Staff access".
- **Password strength guidance** on register and reset: `.pw-meter` under the password (bar, label Too short / Weak / Fair / Good / Strong, chips for 12+ characters, upper and lower case, a number, a symbol) and a "Passwords match" line under the confirmation, driven by `initPasswordStrength()` in `ui.js` from `data-pw-meter` / `data-pw-confirm` / `data-pw-min`. Guidance only: the server rule (12–72 characters) still decides; nothing is sent while typing. Hidden without JavaScript.
- **Friendly errors**: the route's message is shown unchanged in an `.auth-alert` card (`role="alert"`, `id="auth-error"`) under a plain heading ("We could not sign you in", "We could not create your account", …); the field the message is about gets `aria-invalid="true"` and `aria-describedby="auth-error"` (wrong email/password marks both).
- Show/hide password is the existing `ui.js` toggle.
- **Welcome / landing** (`shared/views/layouts/public.php`): on the main site, signed-out visitors get two role cards under the hero, "I want to earn" (earner register / sign in) and "I want to advertise" (advertiser register / sign in); feature cards use Lucide icons instead of 01/02/03.

## Advertiser screens (step 4)

- **Overview** (`shared/routes/advertiser-dashboard-view.php`, included by `dashboard.php` for advertisers): greeting, balance card (wallet available, in campaign escrow, spent on campaigns, on hold when non-zero) with Create campaign and Top up, a "proofs waiting" notice, campaign performance (live, open, completed actions, to review from `Campaigns::advertiserStats`), up to four open campaigns as cards, shortcuts (Campaigns, Create, Jobs, Top up, Marketplace, My products, Referrals, Approvals = `campaign-settings.php`) and wallet activity. No impressions/analytics widget: that data does not exist.
- **Campaign card** `yolotask_campaign_card()` (`shared/routes/tasks-helpers.php`): platform initial, title, platform · task · #id, status pill, progress (approved + pending), Done / To review / Spent / Budget, price per task, end date and one action (Fund and submit for drafts, Review N when proofs wait, else Open).
- **Campaigns** list: actions (Approval settings, New campaign), totals (live, to review, spent, in escrow, wallet), Open / Finished / All filter, cards in two columns on wide screens, same pager.
- **Campaign detail**: lifecycle track Draft → Funded (awaiting approval / not approved) → Live (paused) → Finished, and a Configuration card (platform, task, price per task, earner gets, people wanted, budget, auto-approve hours, end date, created / funded / approved dates). Funding, pause/resume/cancel, submissions (approve / reject), instructions, appeals and funding history are unchanged.
- **Create campaign** (`campaign-new.php`): the same single form, grouped into five fieldsets — Details (title, platform, custom app name, link) → Brief and requirements (instructions, proof) → Reward (task / custom task and price) → Budget (people, end date, cost preview) → Fund and review (summary, then "Save and review cost"; funding still happens on the campaign page). With JavaScript the form shows one step at a time with a stepper, Back / Continue, per-step browser validation and a jump to the first invalid step on submit; without JavaScript every step shows. Field names, validation attributes, the POST and the action URL are unchanged. There are no audience/country fields, so the spec's "target audience" step is the brief/requirements step.
- **Wallet** (advertiser): balance card shows in campaign escrow and spent on campaigns, with Top up wallet and Campaigns. **Top-up** keeps its form.

## Staff portals (step 5)

- **Grouped sidebar**: on desktop (≥1024px) admin and reviewer get `yolotask_staff_sections()` sections in place of the short primary list (`body.has-staff-nav`, `.side-nav-section`); counts for withdrawals, campaign approvals, payment reviews and appeals (admin) or each queue (reviewer) reuse the in-page tab queries. Tablets keep the icon rail and phones the bottom bar; every page also stays reachable through the existing in-page section tabs, and the admin overview lists every page ("All admin pages", hidden on desktop where the sidebar shows them). The active link follows the current script (and the `users.php` role filter).
- **Overview** (`shared/routes/staff-dashboard-view.php`): KPI cards (`.kpi`, link to their page) and a "Needs attention" queue list (`.queue-list`), plus the audit activity feed. Admin KPIs: user balances (`Wallet::totals`), task revenue (`system:revenue`), withdrawals to review / processing, payments to review, earners (new this week), advertisers, live campaigns (paused, awaiting approval), pending proofs (stale). Queues: withdrawals, campaign approvals, payment review, task appeals, job appeals, flagged referrals, suspended accounts; a Maintenance ON/off pill links to the maintenance page. Reviewer KPIs: open appeals, job appeals, stale proofs, YOLOTASK jobs, decided today, last 30 days. Platform revenue totals, reserved campaign funds across all advertisers, referral liabilities and risk signals from the spec are not shown: there is no existing query for them.
- **Dense data**: on admin/reviewer pages tables use 9px/12px cells, tabular numbers, sticky headers and zebra rows; `.user-list` rows join into one bordered, zebra-striped list from 720px; approve/reject rows align at 42px.
- There is no audit-log page and no support/tickets page, so the sidebar has no link for them (the overview's activity feed reads `audit_log`).

## Accessibility and responsive behaviour

Skip link, semantic headings (the page `<h1>` stays in the DOM; on tablet/desktop it is visually hidden because the header shows the title), visible focus rings, 44px touch targets, `aria-current` on active nav items and steps, live regions for toasts, native `<dialog>` handling, reduced-motion and forced-colors styles, no horizontal overflow at 320px. Verify at 320, 375, 768, 1024 and 1280px.

## Verification

Run `bash scripts/build-assets.sh`, `bash tests/smoke/premium-ui.sh`, every `php tests/smoke/*.php`, `git diff --check` and `php -l` on changed PHP before deployment. After deploying, check the earner and advertiser sign-in, dashboard, wallet and withdraw pages, the advertiser campaigns and create flow, and the admin and reviewer overviews on a phone and a desktop, confirm all linked CSS/JS return 200, and that the maintenance page and tester banner still show.

## Marketplace layer

Marketplace pages (Browse, My Products, My Sales, the product editor, the public product and order pages, and the admin review) also link `assets/css/market.css`, built from `shared/assets/css/market.css` into the main, earner, advertiser and admin portals. A route registers it with `yolotask_page_css('assets/css/market.css')` (done once in `shared/routes/market-helpers.php`); the authenticated and market layouts link every registered sheet after `app.css`. All marketplace classes use the `.mk-` prefix and the shared tokens: product cards with a fixed 4:3 cover frame (`.mk-media`, tinted initial placeholder when there is no cover, sale ribbon when a bonus price applies), chips derived from existing product columns, a search bar, a two-column product page with a sticky buy panel on desktop and a fixed buy bar on phones (`.mk-buybar`), and trust badges. Targets stay at 44px or more; hover effects only apply to fine pointers and are removed under reduced motion; forced-colors gets solid borders.
