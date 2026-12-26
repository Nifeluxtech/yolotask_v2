<?php
declare(strict_types=1);

use YoloTask\Campaigns\Campaigns;
use YoloTask\Core\Database;
use YoloTask\Core\Logger;
use YoloTask\Money\Wallet;

require_once __DIR__ . '/tasks-helpers.php';

if (yolotask_role() !== 'advertiser') yolotask_error_page(404);
yolotask_private_headers();
try {
    $pdo = Database::connection();
    $user = yolotask_require_user($pdo);
    $uid = (int) $user['id'];
    $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : 'open';
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $list = Campaigns::listForAdvertiser($pdo, $uid, $status, $page);
    $stats = Campaigns::advertiserStats($pdo, $uid);
    $wallet = Wallet::forUser($pdo, $uid);
} catch (Throwable $e) {
    Logger::error('campaigns.list_failed', ['exception' => get_class($e), 'message' => $e->getMessage()]);
    yolotask_error_page(500);
}
$filters = ['open' => 'Open', 'closed' => 'Finished', 'all' => 'All'];
ob_start();
?>
<div class="page-actions">
  <p class="text-sm text-faint" style="margin:0">Fund a campaign, approve real actions, and unused money comes back to your wallet.</p>
  <div class="btn-group">
    <a class="btn btn-secondary btn-sm" href="campaign-settings.php"><?= yolotask_nav_icon('settings') ?>Approval settings</a>
    <a class="btn btn-primary btn-sm" href="campaign-new.php"><?= yolotask_nav_icon('plus-circle') ?>New campaign</a>
  </div>
</div>

<dl class="camp-summary" aria-label="Campaign totals">
  <div><dt>Live</dt><dd><?= number_format((int) ($stats['live'] ?? 0)) ?></dd></div>
  <div><dt>To review</dt><dd><?= number_format((int) ($stats['to_review'] ?? 0)) ?></dd></div>
  <div><dt>Spent</dt><dd><?= h(yolotask_money($stats['spent'] ?? 0)) ?></dd></div>
  <div><dt>In escrow</dt><dd><?= h(yolotask_money($stats['escrow'] ?? 0)) ?></dd></div>
  <div><dt>Wallet</dt><dd><?= h(yolotask_money($wallet['available_kobo'])) ?></dd></div>
</dl>

<section aria-labelledby="list-title">
  <div class="section-head"><h2 id="list-title">Campaigns <span class="badge badge-info"><?= number_format($list['total']) ?></span></h2></div>
  <nav class="money-tabs" aria-label="Filter">
    <?php foreach ($filters as $k => $label): ?><a href="campaigns.php?status=<?= h($k) ?>"<?= $k === $status ? ' class="active" aria-current="page"' : '' ?>><?= h($label) ?></a><?php endforeach; ?>
  </nav>
  <?php if ($list['rows'] === []): ?>
    <div class="card empty-state"><span class="empty-icon"><?= yolotask_nav_icon('megaphone') ?></span><p>No campaigns here yet. Create one and real people will follow, like, comment and more.</p><a class="btn btn-primary" href="campaign-new.php">Create a campaign</a></div>
  <?php else: ?>
    <ul class="camp-list is-wide">
      <?php foreach ($list['rows'] as $c): ?><?= yolotask_campaign_card($c) ?><?php endforeach; ?>
    </ul>
    <?= yolotask_pager($list, static fn (int $p): string => 'campaigns.php?' . http_build_query(['status' => $status, 'page' => $p])) ?>
  <?php endif; ?>
</section>
<?php
yolotask_render_app($user, 'Campaigns', (string) ob_get_clean(), 'campaigns');
