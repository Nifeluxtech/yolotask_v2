<?php
declare(strict_types=1);

/**
 * YOLOTASK 2027 overview for the staff portals (admin, reviewer), presentation
 * only. Included by shared/routes/dashboard.php after it loaded the existing
 * numbers ($adminCounts, $cc, $adminMoney, $adminAppeals, $pendingSubs,
 * $revenue, $refFlagged, $platformActivity for admins; $openAppeals,
 * $staleCount, $rc and $activity for reviewers). Every figure comes from an
 * existing read-only query or library call; a widget without data is left out.
 */

use YoloTask\Core\Logger;

require_once __DIR__ . '/money-helpers.php';

$isAdminView = $role === 'admin';
$kpis = [];
$queues = [];
$walletTotals = null;
$maintenanceIsOn = false;
$extra = ['stale' => null, 'processing' => null, 'job_appeals' => null, 'job_reviews' => null, 'payments_review' => null];
try {
    if ($isAdminView) {
        $walletTotals = \YoloTask\Money\Wallet::totals($pdo);
        $extra['processing'] = \YoloTask\Payments\Withdrawals::counts($pdo)['processing'];
        $extra['stale'] = \YoloTask\Tasks\StaleQueue::count($pdo);
        $extra['job_appeals'] = \YoloTask\Jobs\JobAppeals::openCount($pdo);
        $maintenanceIsOn = \YoloTask\Core\Maintenance::enabled();
    } else {
        $extra['job_appeals'] = \YoloTask\Jobs\JobAppeals::openCount($pdo);
        $extra['job_reviews'] = \YoloTask\Jobs\SystemReviews::count($pdo);
    }
} catch (Throwable $e) {
    Logger::error('dashboard.staff_view_failed', ['exception' => get_class($e), 'message' => $e->getMessage()]);
}

if ($isAdminView) {
    if ($walletTotals !== null) {
        $kpis[] = ['User balances', yolotask_money($walletTotals['available']), yolotask_money($walletTotals['held']) . ' on hold · ' . number_format($walletTotals['wallets']) . ' wallets', 'wallet', '', 'wallets.php'];
    }
    if (isset($revenue)) $kpis[] = ['Task revenue', yolotask_money((int) $revenue), 'Margins on approved tasks', 'chart', 'is-success', 'reports.php'];
    $kpis[] = ['Withdrawals to review', number_format((int) $adminMoney['withdrawals']), $extra['processing'] !== null ? number_format((int) $extra['processing']) . ' processing' : 'Waiting for a decision', 'arrow-up-right', (int) $adminMoney['withdrawals'] > 0 ? 'is-warning' : '', 'withdrawals.php'];
    $kpis[] = ['Payments to review', number_format((int) $adminMoney['reviews']), 'Deposits needing a check', 'arrow-down-left', (int) $adminMoney['reviews'] > 0 ? 'is-warning' : '', 'payments.php'];
    if ($adminCounts !== null) {
        $kpis[] = ['Earners', number_format($adminCounts['earner']), number_format($adminCounts['new_7d']) . ' new accounts this week', 'users', '', 'users.php?role=earner'];
        $kpis[] = ['Advertisers', number_format($adminCounts['advertiser']), 'Excluding closed accounts', 'megaphone', '', 'users.php?role=advertiser'];
    }
    if (isset($cc)) $kpis[] = ['Live campaigns', number_format((int) $cc['live']), number_format((int) $cc['paused']) . ' paused · ' . number_format($campaignQueue) . ' awaiting approval', 'megaphone', 'is-success', 'campaigns.php'];
    if (isset($pendingSubs)) $kpis[] = ['Pending proofs', number_format((int) $pendingSubs), $extra['stale'] !== null ? number_format((int) $extra['stale']) . ' stale' : 'Waiting for review', 'inbox', '', 'submissions.php'];

    $queues = [
        ['Withdrawals', 'Approve and pay, or reject with a reason', 'withdrawals.php', 'arrow-up-right', (int) $adminMoney['withdrawals']],
        ['Campaign approvals', 'Funded campaigns waiting to go live', 'campaigns.php', 'megaphone', $campaignQueue],
        ['Payment review', 'Top-ups and orders that need a check', 'payments.php', 'arrow-down-left', (int) $adminMoney['reviews']],
        ['Task appeals', 'Earners asking for a second look', 'appeals.php', 'shield', (int) ($adminAppeals ?? 0)],
    ];
    if ($extra['job_appeals'] !== null) $queues[] = ['Job appeals', 'Rejected job attempts under appeal', 'jobs.php?tab=appeals', 'briefcase', (int) $extra['job_appeals']];
    $queues[] = ['Flagged referrals', 'Referrals held for a check', 'referrals.php', 'gift', (int) $refFlagged];
    if ($adminCounts !== null) {
        $queues[] = ['Suspended accounts', 'Blocked from signing in', 'users.php?status=suspended', 'lock', (int) $adminCounts['suspended']];
    }
} else {
    $kpis[] = ['Open appeals', number_format((int) ($openAppeals ?? 0)), 'Oldest first in your queue', 'shield', (int) ($openAppeals ?? 0) > 0 ? 'is-warning' : '', 'appeals.php'];
    if ($extra['job_appeals'] !== null) $kpis[] = ['Job appeals', number_format((int) $extra['job_appeals']), 'Rejected job attempts', 'briefcase', (int) $extra['job_appeals'] > 0 ? 'is-warning' : '', 'job-appeals.php'];
    $kpis[] = ['Stale proofs', number_format((int) ($staleCount ?? 0)), 'Late advertisers and YOLOTASK tasks', 'inbox', (int) ($staleCount ?? 0) > 0 ? 'is-warning' : '', 'stale.php'];
    if ($extra['job_reviews'] !== null) $kpis[] = ['YOLOTASK jobs', number_format((int) $extra['job_reviews']), 'Submissions waiting', 'tasks', (int) $extra['job_reviews'] > 0 ? 'is-warning' : '', 'job-reviews.php'];
    if (isset($rc)) {
        $kpis[] = ['Decided today', number_format((int) $rc['today']), 'By you', 'check-circle', 'is-success', 'history.php'];
        $kpis[] = ['Last 30 days', number_format((int) $rc['last30']), 'Your decisions', 'list', '', 'history.php'];
    }
    $queues = [
        ['Appeals', 'Uphold or overturn a rejected proof', 'appeals.php', 'shield', (int) ($openAppeals ?? 0)],
        ['Job appeals', 'Uphold or overturn a rejected job', 'job-appeals.php', 'briefcase', (int) ($extra['job_appeals'] ?? 0)],
        ['Stale & YOLOTASK proofs', 'Proofs nobody decided in time', 'stale.php', 'inbox', (int) ($staleCount ?? 0)],
        ['YOLOTASK jobs', 'Submissions for jobs posted by YOLOTASK', 'job-reviews.php', 'tasks', (int) ($extra['job_reviews'] ?? 0)],
    ];
}
$feed = $isAdminView ? $platformActivity : $activity;
$adminLinks = $isAdminView ? yolotask_staff_sections() : [];
ob_start();
?>
<div class="ov-head">
  <div>
    <h2><?= h($greeting . ($firstName !== '' ? ', ' . $firstName : '')) ?></h2>
    <p><?= $isAdminView ? 'Platform overview: money, people and the queues that need you.' : 'Your review queues and recent decisions.' ?></p>
  </div>
  <?php if ($isAdminView): ?>
    <a class="badge <?= $maintenanceIsOn ? 'badge-warning' : 'badge-success' ?>" href="maintenance.php">Maintenance <?= $maintenanceIsOn ? 'ON' : 'off' ?></a>
  <?php endif; ?>
</div>

<section class="kpi-grid<?= $isAdminView ? "" : " kpi-3" ?>" aria-label="<?= $isAdminView ? 'Platform numbers' : 'Queue numbers' ?>">
  <?php foreach ($kpis as [$label, $value, $note, $icon, $tone, $url]): ?>
    <a class="kpi <?= h($tone) ?>" href="<?= h($url) ?>">
      <span class="kpi-top"><span class="kpi-label"><?= h($label) ?></span><span class="kpi-icon" aria-hidden="true"><?= yolotask_nav_icon($icon) ?></span></span>
      <span class="kpi-value"><?= h($value) ?></span>
      <span class="kpi-note"><?= h($note) ?></span>
    </a>
  <?php endforeach; ?>
</section>

<div class="ov-grid">
  <section class="card" aria-labelledby="queues-title">
    <div class="card-header"><h2 id="queues-title">Needs attention</h2><?php $due = array_sum(array_map(static fn ($q) => $q[4] > 0 ? 1 : 0, $queues)); ?><span class="badge <?= $due > 0 ? 'badge-warning' : 'badge-success' ?>"><?= $due > 0 ? $due . ' queue' . ($due === 1 ? '' : 's') . ' waiting' : 'All clear' ?></span></div>
    <ul class="queue-list">
      <?php foreach ($queues as [$label, $hint, $url, $icon, $count]): ?>
        <li<?= $count > 0 ? ' class="is-due"' : '' ?>><a href="<?= h($url) ?>">
          <span class="q-icon" aria-hidden="true"><?= yolotask_nav_icon($icon) ?></span>
          <span class="q-text"><?= h($label) ?><small><?= h($hint) ?></small></span>
          <span class="q-count<?= $count > 0 ? ' is-due' : '' ?>"><?= number_format($count) ?></span>
          <span class="q-chev" aria-hidden="true"><?= yolotask_nav_icon('chevron-right') ?></span>
        </a></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="card" id="activity" aria-labelledby="activity-title">
    <div class="card-header"><h2 id="activity-title"><?= $isAdminView ? 'Platform activity' : 'Your recent activity' ?></h2><span class="badge badge-info">Audit</span></div>
    <?php if ($feed === []): ?>
      <div class="empty-state"><span class="empty-icon"><?= yolotask_nav_icon('activity') ?></span><p>No activity recorded yet.</p></div>
    <?php else: ?>
      <ul class="activity-list">
        <?php foreach ($feed as $event): ?>
          <li><span class="a-what"><?= h($eventLabels[(string) $event['event_key']] ?? 'Account update') ?><?php if ($isAdminView && !empty($event['display_name'])): ?><span class="a-who"><?= h((string) $event['display_name']) ?></span><?php endif; ?></span>
            <time datetime="<?= h((string) $event['created_at']) ?>Z"><?= h($fmt((string) $event['created_at'], 'j M, g:i A')) ?></time></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<?php if ($adminLinks !== []): ?>
<section class="card ov-allpages" aria-labelledby="all-pages-title" style="margin-top:16px">
  <div class="card-header"><h2 id="all-pages-title">All admin pages</h2></div>
  <?php foreach ($adminLinks as $sectionTitle => $links): if ($sectionTitle === 'Overview') continue; ?>
    <p class="text-xs fw-bold text-faint" style="margin:12px 0 6px;letter-spacing:.06em;text-transform:uppercase"><?= h((string) $sectionTitle) ?></p>
    <nav class="ov-links" aria-label="<?= h((string) $sectionTitle) ?>">
      <?php foreach ($links as $link): ?><a href="<?= h($link['url']) ?>"><?= yolotask_nav_icon($link['icon']) ?><span><?= h($link['label']) ?></span></a><?php endforeach; ?>
    </nav>
  <?php endforeach; ?>
</section>
<?php endif; ?>
<?php
yolotask_render_app($user, 'Overview', (string) ob_get_clean(), 'home');
