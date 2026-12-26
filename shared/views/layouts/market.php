<?php
declare(strict_types=1);

/**
 * Public marketplace layout (main site: product page, order / delivery page).
 * Expects $mktTitle, trusted $mktBody HTML, optional $mktDescription,
 * $mktImage (absolute URL for link previews), $mktFlash/$mktFlashType, $mktNoIndex.
 */
$appName = yolotask_brand_name();
$mktTitle = is_string($mktTitle ?? null) ? $mktTitle : 'YOLOTASK Marketplace';
$mktBody = is_string($mktBody ?? null) ? $mktBody : '';
$mktDescription = is_string($mktDescription ?? null) ? $mktDescription : 'Digital products on the YOLOTASK marketplace.';
$mktImage = is_string($mktImage ?? null) ? $mktImage : '';
$mktFlash = is_string($mktFlash ?? null) && $mktFlash !== '' ? $mktFlash : null;
$mktFlashType = in_array($mktFlashType ?? null, ['success', 'error', 'warning'], true) ? $mktFlashType : 'success';
$earnerUrl = yolotask_portal_url('earner');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#FFFFFF">
  <?php if (!empty($mktNoIndex)): ?><meta name="robots" content="noindex"><?php endif; ?>
  <title><?= h($mktTitle) ?> · <?= h($appName) ?></title>
  <meta name="description" content="<?= h(mb_strimwidth($mktDescription, 0, 160, '…')) ?>">
  <meta property="og:title" content="<?= h($mktTitle) ?>">
  <meta property="og:description" content="<?= h(mb_strimwidth($mktDescription, 0, 200, '…')) ?>">
  <?php if ($mktImage !== ''): ?><meta property="og:image" content="<?= h($mktImage) ?>"><?php endif; ?>
  <link rel="stylesheet" href="<?= h(yolotask_asset('assets/css/app.css')) ?>">
  <?php foreach (yolotask_page_css() as $pageCss): ?><link rel="stylesheet" href="<?= h(yolotask_asset($pageCss)) ?>"><?php endforeach; ?>
  <script src="<?= h(yolotask_asset('assets/js/ui.js')) ?>" defer></script>
</head>
<body>
<?= \YoloTask\Core\Maintenance::testerBanner() ?>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="<?= h(yolotask_portal_url('main')) ?>/"><span class="brand-mark" aria-hidden="true">Y</span><span><?= h($appName) ?></span></a>
      <div class="header-actions">
        <a class="btn btn-ghost btn-sm" href="<?= h($earnerUrl) ?>/register.php">Earn with YOLOTASK</a>
      </div>
    </div>
  </header>
  <?php if ($mktFlash !== null): ?>
    <div class="toast-container" aria-live="polite"><div class="toast toast-<?= h($mktFlashType) ?>" data-auto="6000" role="<?= $mktFlashType === 'error' ? 'alert' : 'status' ?>"><div class="toast-body"><div class="toast-msg"><?= h($mktFlash) ?></div></div>
      <button type="button" class="toast-close" data-toast-dismiss aria-label="Dismiss notification">×</button></div></div>
  <?php endif; ?>
  <main id="main" class="container page">
    <?= $mktBody ?>
  </main>
  <footer class="site-footer">
    <div class="container flex-between flex-wrap">
      <p class="text-sm">&copy; <?= date('Y') ?> YOLOTASK by Nifelux. Secure checkout.</p>
      <nav class="footer-links flex" aria-label="Legal links"><a href="terms.php">Terms</a><a href="privacy.php">Privacy</a><a href="refunds.php">Refunds</a></nav>
    </div>
  </footer>
</body>
</html>
