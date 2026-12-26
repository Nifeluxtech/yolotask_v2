<?php

declare(strict_types=1);

/**
 * YOLOTASK V2 — Authenticated app shell.
 * The route has ALREADY authenticated the user before including this layout.
 *
 * Expected variables:
 *   $appName, $roleTitle, $pageTitle, $userDisplayName, $navItems,
 *   $contentHtml (trusted server HTML, echoed raw), $logoutCsrfToken,
 *   $flash (?string), $flashType ('success'|'error'|'warning'),
 *   Phase 6: $showBell, $unreadCount, $bellActive, $announcementBanners
 *   Maintenance: $maintenanceOn (admin portal banner)
 *   Marketplace (0022): $marketplaceDock (earner/advertiser: no Sign out in the
 *   dock; it lives on Profile and in the desktop header/sidebar), $marketplaceActive
 *   YOLOTASK 2027: $navItems carry 'group' ('primary' = bottom bar + top of the
 *   sidebar, 'more' = sidebar "More" list). Phones (<768px) get the fixed bottom
 *   bar, tablets an icon rail, desktop (>=1024px) a full left sidebar + top header.
 *   Light only: no theme toggle.
 *   Staff portals: $staffSections (yolotask_staff_sections()) replaces the
 *   primary list in the desktop sidebar with grouped sections; the tablet rail
 *   and phone bottom bar keep the primary items.
 * Uses global helper h(string): string for escaping.
 */

$appName         = yolotask_brand_name(is_string($appName ?? null) ? $appName : null);
$roleTitle       = is_string($roleTitle ?? null) && $roleTitle !== '' ? $roleTitle : '';
$pageTitle       = is_string($pageTitle ?? null) && $pageTitle !== '' ? $pageTitle : 'Dashboard';
$userDisplayName = is_string($userDisplayName ?? null) && $userDisplayName !== '' ? $userDisplayName : 'Account';
$navItems        = array_values(array_filter(
    is_array($navItems ?? null) ? $navItems : [],
    static function ($item): bool {
        return is_array($item)
            && isset($item['label'], $item['url'], $item['icon'])
            && is_string($item['label']) && $item['label'] !== ''
            && is_string($item['url']) && $item['url'] !== ''
            && is_string($item['icon']) && $item['icon'] !== '';
    }
));
$primaryNav      = array_values(array_filter($navItems, static fn (array $i): bool => ($i['group'] ?? 'primary') === 'primary'));
$staffSections   = is_array($staffSections ?? null) ? $staffSections : [];
$moreNav         = array_values(array_filter($navItems, static fn (array $i): bool => ($i['group'] ?? 'primary') === 'more'));
$appRole         = function_exists('yolotask_role') ? yolotask_role() : 'main';
$userInitial     = strtoupper(mb_substr(trim($userDisplayName) !== '' ? trim($userDisplayName) : 'A', 0, 1));
$contentHtml     = is_string($contentHtml ?? null) ? $contentHtml : '';
$logoutCsrf      = is_string($logoutCsrfToken ?? null) ? $logoutCsrfToken : '';
$flash           = is_string($flash ?? null) && $flash !== '' ? $flash : null;
$marketplaceDock = !empty($marketplaceDock);
$marketplaceActive = !empty($marketplaceActive);
$flashType       = in_array($flashType ?? null, ['success', 'error', 'warning'], true) ? $flashType : 'success';

$flashIcon = [
    'success' => '<path d="M20 6 9 17l-5-5"/>',
    'error'   => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>',
    'warning' => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
][$flashType];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title><?= h($pageTitle) ?> &middot; <?= h($appName) ?><?= $roleTitle !== '' ? ' ' . h($roleTitle) : '' ?></title>
<meta name="theme-color" content="#FFFFFF">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= h(yolotask_asset('assets/css/app.css')) ?>">
<?php foreach (yolotask_page_css() as $pageCss): ?><link rel="stylesheet" href="<?= h(yolotask_asset($pageCss)) ?>"><?php endforeach; ?>
<script src="<?= h(yolotask_asset('assets/js/ui.js')) ?>" defer></script>
</head>
<body class="app-shell role-<?= h($appRole) ?><?= $staffSections !== [] ? ' has-staff-nav' : '' ?>">
<?= \YoloTask\Core\Maintenance::testerBanner() ?>

<a class="skip-link" href="#main">Skip to content</a>

<aside class="app-sidebar" aria-label="<?= h($roleTitle !== '' ? $roleTitle . ' menu' : 'Menu') ?>">
  <a class="brand" href="dashboard.php" aria-label="<?= h($appName) ?> dashboard">
    <span class="brand-mark" aria-hidden="true">Y</span>
    <span class="brand-text"><?= h($appName) ?><?php if ($roleTitle !== ''): ?><small><?= h($roleTitle) ?></small><?php endif; ?></span>
  </a>
  <nav class="side-nav<?= $staffSections !== [] ? ' side-nav-rail' : '' ?>" aria-label="Main">
    <?php foreach ($primaryNav as $item): ?>
      <a href="<?= h($item['url']) ?>"<?= !empty($item['active']) ? ' class="active" aria-current="page"' : '' ?>><?= yolotask_nav_icon($item['icon']) ?><span><?= h($item['label']) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <?php foreach ($staffSections as $sectionTitle => $sectionLinks): $sid = 'side-' . preg_replace('/[^a-z]+/', '-', strtolower((string) $sectionTitle)); ?>
    <p class="side-heading side-heading-staff" id="<?= h($sid) ?>"><?= h((string) $sectionTitle) ?></p>
    <nav class="side-nav side-nav-section" aria-labelledby="<?= h($sid) ?>">
      <?php foreach ($sectionLinks as $link): ?>
        <a href="<?= h($link['url']) ?>"<?= $link['active'] ? ' class="active" aria-current="page"' : '' ?>><?= yolotask_nav_icon($link['icon']) ?><span><?= h($link['label']) ?></span><?php if ($link['count'] > 0): ?><span class="side-count side-count-warn" aria-label="<?= (int) $link['count'] ?> waiting"><?= $link['count'] > 99 ? '99+' : (int) $link['count'] ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endforeach; ?>
  <?php if ($moreNav !== []): ?>
    <p class="side-heading" id="side-more">More</p>
    <nav class="side-nav side-nav-more" aria-labelledby="side-more">
      <?php foreach ($moreNav as $item): ?>
        <a href="<?= h($item['url']) ?>"<?= !empty($item['active']) ? ' class="active" aria-current="page"' : '' ?>><?= yolotask_nav_icon($item['icon']) ?><span><?= h($item['label']) ?></span><?php if ($item['key'] === 'notifications' && (int) ($unreadCount ?? 0) > 0): ?><span class="side-count"><?= (int) $unreadCount > 99 ? '99+' : (int) $unreadCount ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
  <form method="post" action="logout.php" class="side-signout">
    <input type="hidden" name="_csrf" value="<?= h($logoutCsrf) ?>">
    <button type="submit" class="side-signout-btn"><?= yolotask_nav_icon('logout') ?><span>Sign out</span></button>
  </form>
</aside>

<header class="site-header app-header">
  <div class="header-inner">
    <a class="brand header-brand" href="dashboard.php" aria-label="<?= h($appName) ?> dashboard">
      <span class="brand-mark" aria-hidden="true">Y</span>
      <span><?= h($appName) ?></span>
    </a>
    <p class="header-title" aria-hidden="true"><?= h($pageTitle) ?></p>

    <div class="header-actions">
      <?php if (!empty($showBell)): $unread = (int) ($unreadCount ?? 0); ?>
        <a class="bell-link<?= !empty($bellActive) ? ' active' : '' ?>" href="notifications.php" aria-label="Notifications<?= $unread > 0 ? ' (' . $unread . ' unread)' : '' ?>" data-unread="<?= $unread ?>"<?= !empty($bellActive) ? ' aria-current="page"' : '' ?>>
          <?= yolotask_nav_icon('bell') ?>
          <?php if ($unread > 0): ?><span class="bell-count" aria-hidden="true"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?>
        </a>
      <?php endif; ?>

      <a class="user-chip" href="account.php" title="<?= h($userDisplayName) ?>" aria-label="Your profile: <?= h($userDisplayName) ?>">
        <span class="avatar" aria-hidden="true"><?= h($userInitial) ?></span>
        <span class="user-chip-name"><?= h($userDisplayName) ?></span>
      </a>

      <form method="post" action="logout.php" class="header-signout<?= $marketplaceDock ? ' header-signout-keep' : '' ?>">
        <input type="hidden" name="_csrf" value="<?= h($logoutCsrf) ?>">
        <button type="submit" class="btn btn-ghost btn-sm">Sign out</button>
      </form>
    </div>
  </div>
</header>

<div class="app-body">
<?php if ($flash !== null): ?>
  <div class="toast-container" aria-live="polite">
    <div class="toast toast-<?= h($flashType) ?>" data-auto="4500" role="<?= $flashType === 'error' ? 'alert' : 'status' ?>">
      <span class="toast-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $flashIcon ?></svg>
      </span>
      <div class="toast-body">
        <div class="toast-msg"><?= h($flash) ?></div>
      </div>
      <button type="button" class="toast-close" data-toast-dismiss aria-label="Dismiss notification">
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
    </div>
  </div>
<?php endif; ?>

<main id="main" class="container page">
  <?php if (!empty($maintenanceOn)): ?>
    <section class="announcement-banner maintenance-banner" role="alert" data-maintenance-banner>
      <span class="announcement-icon" aria-hidden="true"><?= yolotask_nav_icon('shield') ?></span>
      <div class="announcement-body"><strong>Maintenance mode is ON</strong><p>The main site and the earner, advertiser and reviewer portals are showing the maintenance page. <a href="maintenance.php">Manage maintenance</a></p></div>
    </section>
  <?php endif; ?>
  <?php foreach ((is_array($announcementBanners ?? null) ? $announcementBanners : []) as $ann): ?>
    <section class="announcement-banner" role="status" data-announcement="<?= (int) $ann['id'] ?>">
      <span class="announcement-icon" aria-hidden="true"><?= yolotask_nav_icon('megaphone') ?></span>
      <div class="announcement-body"><strong><?= h((string) $ann['title']) ?></strong><p><?= h((string) $ann['body']) ?></p></div>
      <button type="button" class="announcement-close" data-announcement-dismiss aria-label="Hide this announcement">
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
    </section>
  <?php endforeach; ?>
  <div class="page-header<?= $pageTitle === 'Dashboard' && $marketplaceDock ? ' sr-only' : '' ?>">
    <h1><?= h($pageTitle) ?></h1>
  </div>

  <?= $contentHtml ?>
</main>

<footer class="site-footer">
  <div class="container flex-between flex-wrap">
    <p class="text-sm text-faint">&copy; <?= date('Y') ?> YOLOTASK by Nifelux.</p>
    <p class="text-sm text-faint"><?= h($appName) ?><?= $roleTitle !== '' ? ' &middot; ' . h($roleTitle) : '' ?></p>
  </div>
</footer>
</div>

<nav class="bottom-nav" aria-label="Main (mobile)">
  <?php foreach ($primaryNav as $item): ?>
    <a href="<?= h($item['url']) ?>"<?= !empty($item['active']) ? ' class="active" aria-current="page"' : '' ?>>
      <?= yolotask_nav_icon($item['icon'] ?? 'home') ?>
      <span><?= h($item['label']) ?></span>
    </a>
  <?php endforeach; ?>
  <?php if (!$marketplaceDock): ?>
  <form method="post" action="logout.php" class="dock-form">
    <input type="hidden" name="_csrf" value="<?= h($logoutCsrf) ?>">
    <button type="submit" class="dock-logout"><?= yolotask_nav_icon('logout') ?><span>Sign out</span></button>
  </form>
  <?php endif; ?>
</nav>

</body>
</html>
