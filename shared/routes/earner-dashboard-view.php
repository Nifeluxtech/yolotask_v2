<?php
declare(strict_types=1);

/**
 * YOLOTASK 2027 earner dashboard (presentation only), included by
 * shared/routes/dashboard.php for the earner portal. Uses the values that
 * route already loaded ($user, $walletRow, $market/$ts, $levelInfo, $checkin,
 * $activationOffer, $verified, $greeting, $firstName) plus read-only lookups
 * through existing library calls. A widget whose data is missing is left out.
 */

use YoloTask\Account\Activation;
use YoloTask\Core\Logger;
use YoloTask\Growth\Referrals;
use YoloTask\Jobs\Jobs;
use YoloTask\Messaging\Notifications;
use YoloTask\Money\Wallet;
use YoloTask\Tasks\Tasks;

require_once __DIR__ . '/money-helpers.php';
require_once __DIR__ . '/jobs-helpers.php';

$recentTx = [];
$recJobs = [];
$recTasks = [];
$refData = null;
$refActivated = null;
$unread = 0;
$activationRow = null;
$activationRequired = false;
$taskStats = null;
$canWorkNow = false;
try {
    $canWorkNow = Activation::canWork($pdo, $userId);
    $activationRequired = Activation::required($pdo);
    $activationRow = Activation::activation($pdo, $userId);
    $taskStats = Tasks::earnerStats($pdo, $userId);
    $unread = Notifications::unreadCount($pdo, $userId);
    if ($walletRow !== null) $recentTx = Wallet::history($pdo, (int) $walletRow['id'], 1, 5)['rows'];
    if ($canWorkNow && Jobs::enabled($pdo)) $recJobs = array_slice(Jobs::listOpen($pdo, $userId, 1)['rows'], 0, 2);
    if ($canWorkNow) $recTasks = array_slice(Tasks::feed($pdo, $userId, 1)['rows'], 0, 3);
    $refData = Referrals::forReferrer($pdo, $userId);
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM referral_payouts WHERE referrer_user_id = :u AND kind = 'activation' AND status = 'paid'");
    $cnt->execute(['u' => $userId]);
    $refActivated = (int) $cnt->fetchColumn();
} catch (Throwable $e) {
    Logger::error('dashboard.earner_view_failed', ['exception' => get_class($e), 'message' => $e->getMessage()]);
}
$initial = strtoupper(mb_substr(trim((string) ($user['display_name'] ?? '')) !== '' ? trim((string) $user['display_name']) : 'Y', 0, 1));
$shortcuts = [
    ['Jobs', 'jobs.php', 'briefcase', ''],
    ['Tasks', 'tasks.php', 'tasks', ''],
    ['Market', 'marketplace.php', 'bag', ''],
    ['My work', 'submissions.php', 'inbox', ''],
    ['Referrals', 'referrals.php', 'gift', 'tone-success'],
    ['Leaderboard', 'leaderboard.php', 'trophy', 'tone-warning'],
    ['Levels', 'levels.php', 'sparkle', ''],
    ['Bank', 'bank-account.php', 'bank', ''],
];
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
  <div><strong>Confirm your email</strong><p class="text-sm text-faint">Enter the code we sent to <?= h((string) $user['email']) ?> to unlock earning and withdrawals.</p></div>
  <a class="btn btn-primary btn-sm" href="verify.php">Confirm now</a>
</section>
<?php endif; ?>

<div class="dash-layout">
  <div class="dash-main">
    <?php if ($walletRow !== null): ?>
    <section class="balance-card" aria-labelledby="bal-title">
      <p class="balance-label" id="bal-title">Available balance</p>
      <p class="balance-amount" data-balance><?= h(yolotask_money($walletRow['available_kobo'])) ?></p>
      <dl class="balance-split">
        <div><dt>On hold</dt><dd><?= h(yolotask_money($walletRow['held_kobo'])) ?></dd></div>
        <?php if ($taskStats !== null): ?><div><dt>Task rewards pending</dt><dd><?= h(yolotask_money($taskStats['on_hold'] ?? 0)) ?></dd></div><?php endif; ?>
      </dl>
      <div class="balance-actions">
        <a class="btn btn-primary" href="withdraw.php"><?= yolotask_nav_icon('arrow-up-right') ?>Withdraw</a>
        <a class="btn btn-secondary" href="wallet.php"><?= yolotask_nav_icon('wallet') ?>Wallet</a>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($activationOffer !== null): ?>
      <?= yolotask_activation_card($activationOffer) ?>
    <?php endif; ?>

    <nav class="shortcut-grid" aria-label="Shortcuts">
      <?php foreach ($shortcuts as [$label, $url, $icon, $tone]): ?>
        <a class="shortcut <?= h($tone) ?>" href="<?= h($url) ?>"><span class="shortcut-icon"><?= yolotask_nav_icon($icon) ?></span><span><?= h($label) ?></span></a>
      <?php endforeach; ?>
    </nav>

    <?php if ($taskStats !== null): ?>
    <section class="card" aria-labelledby="perf-title">
      <div class="card-header"><h2 id="perf-title">Your work</h2><a class="text-sm" href="submissions.php">My work</a></div>
      <dl class="mini-stats">
        <div><dt>Earned</dt><dd><?= h(yolotask_money($taskStats['earned'] ?? 0)) ?></dd></div>
        <div><dt>In review</dt><dd><?= number_format((int) ($taskStats['pending'] ?? 0)) ?></dd></div>
        <div><dt>Approved</dt><dd><?= number_format((int) ($taskStats['approved'] ?? 0)) ?></dd></div>
      </dl>
    </section>
    <?php endif; ?>

    <?php if ($recJobs !== [] || $recTasks !== []): ?>
    <section aria-labelledby="rec-title">
      <div class="section-head"><h2 id="rec-title">Recommended for you</h2><a href="jobs.php">See all jobs</a></div>
      <?php if ($recJobs !== []): ?>
        <ul class="job-list" style="margin-bottom:12px"><?php foreach ($recJobs as $j): ?><?= yolotask_job_card($j) ?><?php endforeach; ?></ul>
      <?php endif; ?>
      <?php if ($recTasks !== []): ?>
        <div class="card">
          <div class="card-header"><h3>Quick tasks</h3><a class="text-sm" href="tasks.php">All tasks</a></div>
          <ul class="tx-list"><?php foreach ($recTasks as $c): ?><?= yolotask_feed_task_row($c) ?><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="card" id="activity" aria-labelledby="activity-title">
      <div class="card-header"><h2 id="activity-title">Recent activity</h2><a class="text-sm" href="wallet.php#history">View all</a></div>
      <?php if ($recentTx === []): ?>
        <div class="empty-state"><span class="empty-icon"><?= yolotask_nav_icon('receipt') ?></span><p>Rewards, bonuses and withdrawals will show up here.</p></div>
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

  <div class="dash-side">
    <?php if ($activationRow !== null || $activationRequired): ?>
    <section class="card status-card <?= $activationRow !== null ? 'is-ok' : 'is-warn' ?>" aria-labelledby="act-status-title">
      <span class="stat-icon"><?= yolotask_nav_icon($activationRow !== null ? 'check-circle' : 'lock') ?></span>
      <div>
        <h3 id="act-status-title" class="text-md" style="margin:0;font-size:var(--text-md)">Account <?= $activationRow !== null ? 'activated' : 'not activated' ?></h3>
        <p class="text-xs text-faint"><?= $activationRow !== null ? 'Since ' . h(yolotask_wat((string) $activationRow['activated_at'], 'j M Y')) . '. All jobs and tasks are open to you.' : 'One-time ' . h(yolotask_money(Activation::fee($pdo))) . ' activation opens jobs, tasks and withdrawals.' ?></p>
      </div>
      <?php if ($activationRow === null): ?><a class="btn btn-primary btn-sm" href="activate.php">Activate</a><?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($checkin !== null && $checkin['show']): $ck = $checkin; ?>
    <section class="card checkin-card" id="checkin" aria-labelledby="checkin-title" data-checkin="<?= h($ck['checked_today'] ? 'done' : ($ck['available'] ? 'open' : (string) $ck['reason'])) ?>">
      <span class="stat-icon"><?= yolotask_nav_icon('calendar') ?></span>
      <div class="checkin-text">
        <h3 id="checkin-title">Daily check-in</h3>
        <p class="text-sm"><span class="checkin-streak" data-streak="<?= (int) $ck['streak'] ?>"><?= (int) $ck['streak'] ?>-day streak</span>
          <?php if ($ck['checked_today']): ?><span class="text-faint"> · Checked in today (+<?= h(\YoloTask\Money\Money::format($ck['today_amount'])) ?>). Come back tomorrow after midnight (WAT).</span>
          <?php elseif ($ck['reason'] === 'unverified'): ?><span class="text-faint"> · Confirm your email to check in and earn <?= h(\YoloTask\Money\Money::format($ck['amount'])) ?> a day.</span>
          <?php else: ?><span class="text-faint"> · Check in today for <?= h(\YoloTask\Money\Money::format($ck['amount'])) ?><?= $ck['level_name'] !== null ? ' (' . h((string) $ck['level_name']) . ' level)' : '' ?>. Miss a day and the streak starts again.</span><?php endif; ?></p>
      </div>
      <?php if ($ck['available']): ?>
        <form method="post" action="checkin.php"><input type="hidden" name="_csrf" value="<?= h(\YoloTask\Security\Csrf::token()) ?>"><button class="btn btn-primary btn-sm" type="submit" data-checkin-button>Check in</button></form>
      <?php elseif ($ck['reason'] === 'unverified'): ?>
        <a class="btn btn-secondary btn-sm" href="verify.php">Confirm email</a>
      <?php else: ?>
        <span class="badge badge-success">Done today</span>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($refData !== null): $refCount = count($refData['referees']); $bonus = (int) $refData['activation_bonus']; ?>
    <section class="card ref-progress" aria-labelledby="ref-title">
      <div class="card-header" style="margin:0"><h2 id="ref-title">Referrals</h2><a class="text-sm" href="referrals.php">Invite</a></div>
      <?php if ($bonus > 0): ?><span class="ref-reward"><?= yolotask_nav_icon('gift') ?><?= h(yolotask_money($bonus)) ?> for each friend who activates</span><?php endif; ?>
      <div class="ref-figures">
        <span>Invited <strong><?= number_format($refCount) ?></strong></span>
        <?php if ($refActivated !== null): ?><span>Activated <strong><?= number_format($refActivated) ?></strong></span><?php endif; ?>
        <span>Earned <strong><?= h(yolotask_money($refData['activation_total'] + $refData['milestone_total'] + $refData['commission_total'])) ?></strong></span>
      </div>
      <?php if ($refActivated !== null && $refCount > 0): ?>
        <div class="progress is-success" role="progressbar" aria-valuemin="0" aria-valuemax="<?= $refCount ?>" aria-valuenow="<?= $refActivated ?>" aria-label="<?= $refActivated ?> of <?= $refCount ?> invited friends activated"><span class="progress-bar" style="width:<?= min(100, (int) round($refActivated * 100 / max(1, $refCount))) ?>%"></span></div>
        <p class="text-xs text-faint" style="margin:0"><?= number_format($refActivated) ?> of <?= number_format($refCount) ?> invited friends activated</p>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($levelInfo !== null && $levelInfo['enabled'] && $levelInfo['level'] !== null): $lv = $levelInfo; ?>
    <section class="card level-card" aria-labelledby="level-title">
      <div class="level-head">
        <a class="level-badge level-link level-<?= h(strtolower(preg_replace('/[^a-z]/i', '', (string) $lv['level']['name']))) ?>" href="levels.php" title="See all levels and benefits"><?= yolotask_nav_icon('sparkle') ?><span id="level-title"><?= h((string) $lv['level']['name']) ?></span></a>
        <span class="text-xs text-faint"><?= number_format($lv['approved']) ?> approved · <?= h(rtrim(rtrim(number_format($lv['rate'], 1), '0'), '.')) ?>% approval rate</span>
      </div>
      <?php if ($lv['next'] !== null): $need = max(0, (int) $lv['next']['min_approved'] - $lv['approved']); ?>
        <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $lv['progress'] ?>" aria-label="Progress to <?= h((string) $lv['next']['name']) ?>"><span class="progress-bar" style="width:<?= (int) $lv['progress'] ?>%"></span></div>
        <p class="text-xs text-faint" style="margin:0"><?= $need > 0 ? number_format($need) . ' more approved task' . ($need === 1 ? '' : 's') : 'Task count reached' ?> to reach <strong><?= h((string) $lv['next']['name']) ?></strong>.</p>
      <?php else: ?>
        <p class="text-xs text-faint" style="margin:0">Top level reached.</p>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>
</div>
<?php
yolotask_render_app($user, 'Dashboard', (string) ob_get_clean(), 'home');
