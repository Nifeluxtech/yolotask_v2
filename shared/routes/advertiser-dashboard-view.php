<?php
declare(strict_types=1);

/**
 * YOLOTASK 2027 advertiser overview (presentation only), included by
 * shared/routes/dashboard.php for the advertiser portal. Uses the values that
 * route already loaded ($user, $walletRow, $cs = Campaigns::advertiserStats,
 * $verified, $greeting, $firstName) plus read-only library calls
 * (Campaigns::listForAdvertiser, Wallet::history, Notifications::unreadCount).
 * A widget whose data is missing is left out; no number is invented.
 */

use YoloTask\Campaigns\Campaigns;
use YoloTask\Core\Logger;
use YoloTask\Messaging\Notifications;
use YoloTask\Money\Wallet;

require_once __DIR__ . '/money-helpers.php';
require_once __DIR__ . '/tasks-helpers.php';

$advStats = isset($cs) && is_array($cs) ? $cs : null;
$openCampaigns = [];
$openTotal = 0;
$recentTx = [];
$unread = 0;
try {
    if ($advStats === null) $advStats = Campaigns::advertiserStats($pdo, $userId);
    $list = Campaigns::listForAdvertiser($pdo, $userId, 'open', 1);
    $openCampaigns = array_slice($list['rows'], 0, 4);
    $openTotal = (int) $list['total'];
    if ($walletRow !== null) $recentTx = Wallet::history($pdo, (int) $walletRow['id'], 1, 5)['rows'];
    $unread = Notifications::unreadCount($pdo, $userId);
} catch (Throwable $e) {
    Logger::error('dashboard.advertiser_view_failed', ['exception' => get_class($e), 'message' => $e->getMessage()]);
}
$initial = strtoupper(mb_substr(trim((string) ($user['display_name'] ?? '')) !== '' ? trim((string) $user['display_name']) : 'Y', 0, 1));
$toReview = (int) ($advStats['to_review'] ?? 0);
$shortcuts = [
    ['Campaigns', 'campaigns.php', 'megaphone', ''],
    ['Create', 'campaign-new.php', 'plus-circle', 'tone-success'],
    ['Jobs', 'jobs.php', 'briefcase', ''],
    ['Top up', 'topup.php', 'plus', ''],
    ['Marketplace', 'marketplace.php', 'bag', ''],
    ['My products', 'my-products.php', 'store', ''],
    ['Referrals', 'referrals.php', 'gift', 'tone-warning'],
    ['Approvals', 'campaign-settings.php', 'settings', ''],
];
// The same shortcuts sit under the balance card on phones/tablets and in the side column on desktop.
$shortcutNav = static function (string $where) use ($shortcuts): string {
    $out = '<nav class="shortcut-grid ' . $where . '" aria-label="Shortcuts">';
    foreach ($shortcuts as [$label, $url, $icon, $tone]) {
        $out .= '<a class="shortcut ' . h($tone) . '" href="' . h($url) . '"><span class="shortcut-icon">' . yolotask_nav_icon($icon) . '</span><span>' . h($label) . '</span></a>';
    }
    return $out . '</nav>';
};
ob_start();
?>
<div class="dash-top">
  <span class="avatar" aria-hidden="true"><?= h($initial) ?></span>
  <div class="dash-greet">
    <p><?= h($greeting) ?></p>
    <h2><?= h($firstName !== '' ? 'Welcome, ' . $firstName : 'Welcome back') ?></h2>
  </div>
  <?php if ($unread > 0): ?><a class="badge badge-info" href="notifications.php"><?= number_format($unread) ?> new</a><?php endif; ?>
</div>

<?php if (!$verified): ?>
<section class="card verify-banner" role="status" style="margin-bottom:16px">
  <span class="verify-icon"><?= yolotask_nav_icon('mail') ?></span>
  <div><strong>Confirm your email</strong><p class="text-sm text-faint">Enter the code we sent to <?= h((string) $user['email']) ?> to create and fund campaigns.</p></div>
  <a class="btn btn-primary btn-sm" href="verify.php">Confirm now</a>
</section>
<?php endif; ?>

<div class="dash-layout">
  <div class="dash-main">
    <?php if ($walletRow !== null): ?>
    <section class="balance-card" aria-labelledby="bal-title">
      <p class="balance-label" id="bal-title">Wallet balance · available to spend</p>
      <p class="balance-amount" data-balance><?= h(yolotask_money($walletRow['available_kobo'])) ?></p>
      <dl class="balance-split">
        <?php if ($advStats !== null): ?><div><dt>In campaign escrow</dt><dd><?= h(yolotask_money($advStats['escrow'] ?? 0)) ?></dd></div>
        <div><dt>Spent on campaigns</dt><dd><?= h(yolotask_money($advStats['spent'] ?? 0)) ?></dd></div><?php endif; ?>
        <?php if ((int) $walletRow['held_kobo'] > 0): ?><div><dt>On hold</dt><dd><?= h(yolotask_money($walletRow['held_kobo'])) ?></dd></div><?php endif; ?>
      </dl>
      <div class="balance-actions">
        <a class="btn btn-primary" href="campaign-new.php"><?= yolotask_nav_icon('plus-circle') ?>Create campaign</a>
        <a class="btn btn-secondary" href="topup.php"><?= yolotask_nav_icon('plus') ?>Top up</a>
      </div>
    </section>
    <?php endif; ?>

    <?= $shortcutNav('is-narrow-only') ?>

    <?php if ($toReview > 0): ?>
    <section class="card notice-card notice-warning" role="status">
      <span class="verify-icon"><?= yolotask_nav_icon('inbox') ?></span>
      <div><strong><?= number_format($toReview) ?> proof<?= $toReview === 1 ? '' : 's' ?> waiting for your review</strong><p class="text-sm text-faint">Proofs you do not decide are approved automatically after your review window.</p></div>
      <a class="btn btn-primary btn-sm" href="campaigns.php">Review</a>
    </section>
    <?php endif; ?>

    <?php if ($advStats !== null): ?>
    <section class="card" aria-labelledby="perf-title">
      <div class="card-header"><h2 id="perf-title">Campaign performance</h2><a class="text-sm" href="campaigns.php">All campaigns</a></div>
      <dl class="mini-stats mini-stats-4">
        <div><dt>Live</dt><dd><?= number_format((int) ($advStats['live'] ?? 0)) ?></dd></div>
        <div><dt>Open</dt><dd><?= number_format((int) ($advStats['open'] ?? 0)) ?></dd></div>
        <div><dt>Completed actions</dt><dd><?= number_format((int) ($advStats['approved'] ?? 0)) ?></dd></div>
        <div><dt>To review</dt><dd><?= number_format($toReview) ?></dd></div>
      </dl>
    </section>
    <?php endif; ?>

    <section aria-labelledby="camps-title">
      <div class="section-head"><h2 id="camps-title">Your open campaigns</h2><?php if ($openTotal > count($openCampaigns)): ?><a href="campaigns.php">See all <?= number_format($openTotal) ?></a><?php endif; ?></div>
      <?php if ($openCampaigns === []): ?>
        <div class="card empty-state"><span class="empty-icon"><?= yolotask_nav_icon('megaphone') ?></span><p>No open campaigns. Create one and real people will follow, like, comment and more for your brand.</p><a class="btn btn-primary" href="campaign-new.php">Create a campaign</a></div>
      <?php else: ?>
        <ul class="camp-list"><?php foreach ($openCampaigns as $c): ?><?= yolotask_campaign_card($c) ?><?php endforeach; ?></ul>
      <?php endif; ?>
    </section>
  </div>

  <div class="dash-side">
    <?= $shortcutNav('is-wide-only') ?>

    <section class="card" id="activity" aria-labelledby="activity-title">
      <div class="card-header"><h2 id="activity-title">Wallet activity</h2><a class="text-sm" href="wallet.php#history">View all</a></div>
      <?php if ($recentTx === []): ?>
        <div class="empty-state"><span class="empty-icon"><?= yolotask_nav_icon('receipt') ?></span><p>Top-ups, campaign funding and refunds will show up here.</p></div>
      <?php else: ?>
        <ul class="tx-list">
          <?php foreach ($recentTx as $e): $in = (string) $e['direction'] === 'credit'; ?>
            <li class="tx-row">
              <span class="tx-icon <?= $in ? 'is-in' : 'is-out' ?>"><?= yolotask_nav_icon($in ? 'arrow-down-left' : 'arrow-up-right') ?></span>
              <div class="tx-meta"><strong><a href="receipt.php?id=<?= (int) $e['id'] ?>"><?= h(Wallet::entryLabel($e)) ?></a></strong><span class="text-xs text-faint"><?= h(yolotask_wat((string) $e['created_at'])) ?> · <span class="tx-ref">#<?= (int) $e['id'] ?></span></span></div>
              <div class="tx-amount"><span class="<?= $in ? 'tx-in' : 'tx-out' ?>"><?= $in ? '+' : '−' ?><?= h(yolotask_money($e['amount_kobo'])) ?></span></div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php
yolotask_render_app($user, 'Dashboard', (string) ob_get_clean(), 'home');
