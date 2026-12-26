<?php
declare(strict_types=1);

/**
 * Long-form document layout (Terms, Privacy, Refunds).
 * Expects $docTitle, $docUpdated and trusted $docBody HTML from the page;
 * optional $docEyebrow (default "YOLOTASK POLICY"). Also used by the public levels page.
 */
$appName = yolotask_brand_name();
$docTitle = is_string($docTitle ?? null) ? $docTitle : 'YOLOTASK';
$docUpdated = is_string($docUpdated ?? null) ? $docUpdated : '';
$docBody = is_string($docBody ?? null) ? $docBody : '';
$docEyebrow = is_string($docEyebrow ?? null) && $docEyebrow !== '' ? $docEyebrow : 'YOLOTASK POLICY';
$earnerUrl = yolotask_portal_url('earner');
$legalLinks = ['terms.php' => 'Terms', 'privacy.php' => 'Privacy', 'refunds.php' => 'Refunds'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#FFFFFF">
  <meta name="description" content="<?= h($docTitle) ?> for YOLOTASK, the verified digital task marketplace.">
  <title><?= h($docTitle) ?> · <?= h($appName) ?></title>
  <link rel="stylesheet" href="<?= h(yolotask_asset('assets/css/app.css')) ?>">
  <script src="<?= h(yolotask_asset('assets/js/ui.js')) ?>" defer></script>
</head>
<body>
<?= \YoloTask\Core\Maintenance::testerBanner() ?>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="<?= h(yolotask_portal_url('main')) ?>/"><span class="brand-mark" aria-hidden="true">Y</span><span><?= h($appName) ?></span></a>
      <nav class="header-nav" aria-label="Legal">
        <?php foreach ($legalLinks as $url => $label): ?><a href="<?= h($url) ?>"><?= h($label) ?></a><?php endforeach; ?>
      </nav>
      <div class="header-actions">
        <a class="btn btn-primary btn-sm" href="<?= h($earnerUrl) ?>/login.php">Sign in</a>
      </div>
    </div>
  </header>

  <main id="main" class="container page">
    <article class="card legal-doc">
      <p class="eyebrow text-xs fw-bold text-primary"><?= h($docEyebrow) ?></p>
      <h1><?= h($docTitle) ?></h1>
      <?php if ($docUpdated !== ''): ?><p class="text-sm text-faint"><?= h($docUpdated) ?></p><?php endif; ?>
      <?= $docBody ?>
    </article>
  </main>

  <footer class="site-footer">
    <div class="container flex-between flex-wrap">
      <p class="text-sm">&copy; <?= date('Y') ?> YOLOTASK by Nifelux. All rights reserved.</p>
      <nav class="footer-links flex" aria-label="Legal links">
        <?php foreach ($legalLinks as $url => $label): ?><a href="<?= h($url) ?>"><?= h($label) ?></a><?php endforeach; ?>
      </nav>
    </div>
  </footer>

  <nav class="bottom-nav" aria-label="Legal mobile">
    <a href="index.php"><?= yolotask_nav_icon('home') ?><span>Home</span></a>
    <?php $docIcons = ['doc', 'shield', 'refund']; $di = 0; $currentDoc = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')); ?>
    <?php foreach ($legalLinks as $url => $label): ?><a href="<?= h($url) ?>"<?= basename((string) parse_url($url, PHP_URL_PATH)) === $currentDoc ? ' class="active" aria-current="page"' : '' ?>><?= yolotask_nav_icon($docIcons[$di++] ?? 'doc') ?><span><?= h($label) ?></span></a><?php endforeach; ?>
  </nav>
</body>
</html>
