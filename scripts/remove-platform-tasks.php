<?php
declare(strict_types=1);

/**
 * Remove every YOLOTASK platform task (campaigns.is_platform = 1, status live
 * or paused), one by one through PlatformTasks::removeTask: the task ends,
 * held slots are released, and its history (proofs, payouts) stays. Proofs
 * already submitted can still be reviewed. Recorded in the audit log as the
 * first active admin. Adding the same link and task type again restores one.
 *
 * Usage: php scripts/remove-platform-tasks.php [--dry-run] [--config-dir=...]
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$opts = getopt('', ['config-dir:', 'dry-run']);
if (isset($opts['config-dir'])) putenv('YOLOTASK_CONFIG_DIR=' . $opts['config-dir']);
define('YOLOTASK_APP_ROLE', 'cron');
define('YOLOTASK_APP_ROOT', dirname(__DIR__));
define('YOLOTASK_NO_SESSION', true);
require YOLOTASK_APP_ROOT . '/shared/bootstrap.php';

use YoloTask\PlatformTasks\PlatformTasks;

$dry = isset($opts['dry-run']);
$pdo = \YoloTask\Core\Database::connection();
$adminId = (int) $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active' ORDER BY id LIMIT 1")->fetchColumn();
if ($adminId <= 0) { fwrite(STDERR, "remove-platform-tasks: no active admin found.\n"); exit(1); }

$rows = $pdo->query("SELECT id, status FROM campaigns WHERE is_platform = 1 AND status IN ('live', 'paused') ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$done = 0; $failed = 0;
foreach ($rows as $r) {
    $id = (int) $r['id'];
    if ($dry) { echo "would remove #$id ({$r['status']})\n"; continue; }
    try {
        PlatformTasks::removeTask($pdo, $adminId, $id);
        $done++;
    } catch (Throwable $e) {
        $failed++;
        fwrite(STDERR, "failed #$id: " . $e->getMessage() . "\n");
    }
}
$left = (int) $pdo->query("SELECT COUNT(*) FROM campaigns WHERE is_platform = 1 AND status IN ('live', 'paused')")->fetchColumn();
echo 'remove-platform-tasks: ' . ($dry ? count($rows) . ' live or paused (dry run)' : "$done removed, $failed failed") . ", $left still live or paused\n";
exit($failed > 0 ? 2 : 0);
