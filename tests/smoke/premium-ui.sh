#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT"
roles=(main earner advertiser reviewer admin)

# Committed portal assets must match a fresh build from shared/assets.
tmp="$(mktemp -d)"; trap 'rm -rf "$tmp"' EXIT
mkt_roles=(main earner advertiser admin)
for role in "${roles[@]}"; do cp "apps/${role}/public/assets/css/app.css" "$tmp/${role}.css"; cp "apps/${role}/public/assets/js/ui.js" "$tmp/${role}.js"; done
for role in "${mkt_roles[@]}"; do cp "apps/${role}/public/assets/css/market.css" "$tmp/${role}-market.css" 2>/dev/null || : > "$tmp/${role}-market.css"; done
bash scripts/build-assets.sh >/dev/null
for role in "${mkt_roles[@]}"; do
  cmp -s "$tmp/${role}-market.css" "apps/${role}/public/assets/css/market.css" || { echo "FAIL: $role market.css is stale; run scripts/build-assets.sh" >&2; exit 1; }
done
for selector in '.mk-grid' '.mk-card' '.mk-media' '.mk-search' '.mk-detail' '.mk-buybar' 'prefers-reduced-motion'; do
  grep -Fq "$selector" apps/main/public/assets/css/market.css || { echo "FAIL: missing marketplace selector $selector" >&2; exit 1; }
done
grep -Fq "yolotask_page_css('assets/css/market.css')" shared/routes/market-helpers.php || { echo "FAIL: marketplace pages do not load market.css" >&2; exit 1; }
for role in "${roles[@]}"; do
  cmp -s "$tmp/${role}.css" "apps/${role}/public/assets/css/app.css" || { echo "FAIL: $role app.css is stale; run scripts/build-assets.sh" >&2; exit 1; }
  cmp -s "$tmp/${role}.js" "apps/${role}/public/assets/js/ui.js" || { echo "FAIL: $role ui.js is stale; run scripts/build-assets.sh" >&2; exit 1; }
  grep -q "shared/views/layouts/public.php" "apps/${role}/public/index.php" || { echo "FAIL: $role portal does not use the shared public layout" >&2; exit 1; }
  test -f "apps/${role}/public/error.php" || { echo "FAIL: $role has no branded error page" >&2; exit 1; }
done

for selector in '.site-header' '.bottom-nav' '.app-sidebar' '.side-nav' '.toast' '.stat-card' '.card-glow' '.hero' '.auth-card' '.legal-doc' 'forced-colors' 'prefers-reduced-motion'; do
  grep -Fq "$selector" apps/main/public/assets/css/app.css || { echo "FAIL: missing UI selector $selector" >&2; exit 1; }
done
# YOLOTASK 2027 is light only: no theme toggle, no stored theme, no dark default anywhere.
if grep -rIl -E 'data-theme|theme-toggle|yolo_theme' shared/views shared/assets apps/*/public/assets/js apps/*/public/assets/css; then
  echo "FAIL: dark theme / theme toggle markup is back (light only)" >&2; exit 1
fi
grep -Fq 'class="bottom-nav"' shared/views/layouts/authenticated.php && grep -Fq 'class="app-sidebar"' shared/views/layouts/authenticated.php || { echo "FAIL: signed-in shell needs the bottom bar and the sidebar" >&2; exit 1; }

for role in earner advertiser; do
  grep -Fq "shared/routes/dashboard.php" "apps/${role}/public/dashboard.php" || { echo "FAIL: $role dashboard route missing" >&2; exit 1; }
  for page in login register; do
    grep -Fq "shared/views/layouts/auth.php" "apps/${role}/pages/${page}.php" || { echo "FAIL: $role $page does not use the shared auth layout" >&2; exit 1; }
  done
done

# User-facing views must not carry internal build language.
if grep -rIl -i -E 'staging|coming soon|lorem ipsum|design preview|in this build' apps/*/public/index.php apps/*/pages/login.php apps/*/pages/register.php apps/main/pages/legal shared/views shared/routes; then
  echo "FAIL: internal build language found in user-facing views" >&2; exit 1
fi

echo "PASS: portal assets are built from shared/assets and in sync"
echo "PASS: marketplace stylesheet is built, in sync and loaded by the marketplace pages"
echo "PASS: header, bottom bar, sidebar, toasts, cards and page components exist (light only, no theme toggle)"
echo "PASS: auth pages, dashboards and error pages use the shared layouts"
echo "PASS: no internal build language in user-facing views"
