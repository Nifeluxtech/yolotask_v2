<?php
declare(strict_types=1);

require_once __DIR__ . '/autoload.php';

// Site clock is Lagos time (WAT). The database keeps UTC (UTC_TIMESTAMP, gmdate,
// strtotime(... ' UTC')), so this only changes PHP's own local-time output.
date_default_timezone_set('Africa/Lagos');

if (!defined('YOLOTASK_APP_ROOT')) {
    throw new RuntimeException('YOLOTASK_APP_ROOT must be defined by the app front controller.');
}
$physicalRoot = realpath(YOLOTASK_APP_ROOT) ?: YOLOTASK_APP_ROOT;
$deploymentBase = dirname($physicalRoot, 2);
$privateConfigDir = getenv('YOLOTASK_CONFIG_DIR') ?: $deploymentBase . '/config-private';
$config = [];
$appConfigFile = rtrim($privateConfigDir, '/') . '/app.local.php';
if (is_file($appConfigFile)) {
    $loaded = require $appConfigFile;
    if (is_array($loaded)) {
        $config = $loaded;
    }
}
$mailConfigFile = rtrim($privateConfigDir, '/') . '/mail.local.php';
if (is_file($mailConfigFile)) {
    $mailLoaded = require $mailConfigFile;
    if (is_array($mailLoaded)) {
        $config['mail'] = array_merge(is_array($config['mail'] ?? null) ? $config['mail'] : [], $mailLoaded);
    }
}

// Payment provider settings: payments.local.php (which reads afrstar.key),
// or afrstar.key on its own. See config/payments.example.php.
$config['_config_dir'] = rtrim($privateConfigDir, '/');
$paymentsConfigFile = rtrim($privateConfigDir, '/') . '/payments.local.php';
if (is_file($paymentsConfigFile)) {
    $paymentsLoaded = require $paymentsConfigFile;
    if (is_array($paymentsLoaded)) {
        $config['payments'] = $paymentsLoaded;
    }
}

// Maintenance mode (Admin → Tasks → Maintenance): main, earner, advertiser and
// reviewer requests get the 503 maintenance page. The admin portal, hooks/, cron,
// CLI and YOLOTASK_MAINTENANCE_EXEMPT front controllers pass. Fails open.
\YoloTask\Core\Maintenance::gate(defined('YOLOTASK_APP_ROLE') ? (string) YOLOTASK_APP_ROLE : 'main', YOLOTASK_APP_ROOT);

// Provider callbacks (hooks/) and cron define YOLOTASK_NO_SESSION: no cookie, no session.
if (!defined('YOLOTASK_NO_SESSION') && session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
    $role = defined('YOLOTASK_APP_ROLE') ? (string) YOLOTASK_APP_ROLE : 'main';
    session_name('YT_' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $role)) . '_SESSION');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    $session = is_array($config['session'] ?? null) ? $config['session'] : [];
    // Stay signed in for 3 days (matches Session::LIFETIME). Session files live in
    // private runtime storage so cPanel's 24-minute system cleanup can't end them early.
    $sessionDir = \YoloTask\Support\Storage::dir('sessions');
    if ($sessionDir !== null && is_writable($sessionDir)) {
        session_save_path($sessionDir);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '1000');
    }
    ini_set('session.gc_maxlifetime', (string) \YoloTask\Security\Session::LIFETIME);
    session_set_cookie_params([
        'lifetime' => \YoloTask\Security\Session::LIFETIME,
        'path' => '/',
        'secure' => (bool) ($session['secure'] ?? (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')),
        'httponly' => (bool) ($session['httponly'] ?? true),
        'samesite' => (string) ($session['samesite'] ?? 'Lax'),
    ]);
    session_start();
}

function yolotask_config(): array { global $config; return $config; }
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/**
 * Absolute base URL for a portal. Uses config base_urls when set to a real
 * host; otherwise derives it from the current host so the same release runs
 * unchanged on yolotask.com.ng and on the staging subdomains.
 */
function yolotask_portal_url(string $portal): string
{
    $portal = in_array($portal, ['main', 'earner', 'advertiser', 'reviewer', 'admin'], true) ? $portal : 'main';
    $configured = yolotask_config()['base_urls'][$portal] ?? null;
    if (is_string($configured) && $configured !== '' && !str_contains($configured, 'example.')) {
        return rtrim($configured, '/');
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'yolotask.com.ng'));
    $host = (string) preg_replace('/:\d+$/', '', $host);
    $host = (string) preg_replace('/^www\./', '', $host);
    $isStaging = (bool) preg_match('/(^|-)staging\./', $host);
    $root = (string) preg_replace('/^(?:(?:earner|advertiser|reviewer|admin)(?:-staging)?|staging)\./', '', $host);
    if ($root === '' || !preg_match('/^[a-z0-9.-]+$/', $root)) {
        $root = 'yolotask.com.ng';
    }
    if ($portal === 'main') {
        $prefix = $isStaging ? 'staging.' : '';
    } else {
        $prefix = $portal . ($isStaging ? '-staging.' : '.');
    }
    return 'https://' . $prefix . $root;
}

/** Public brand name: always "YOLOTASK", whatever internal version label config carries. */
function yolotask_brand_name(?string $name = null): string
{
    $name = trim((string) ($name ?? (yolotask_config()['app_name'] ?? 'YOLOTASK')));
    $name = trim((string) preg_replace('/\s*v\d+$/i', '', $name));
    return $name !== '' ? $name : 'YOLOTASK';
}

/** Portal asset URL with a file-modified stamp so phones never keep a stale stylesheet. */
function yolotask_asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . '/' . $path;
    $stamp = is_file($file) ? (string) filemtime($file) : '1';
    return $path . '?v=' . $stamp;
}

/**
 * Page-specific stylesheets (e.g. assets/css/market.css). A route registers one
 * before rendering; the layouts link every registered sheet after app.css.
 * @return list<string>
 */
function yolotask_page_css(?string $path = null): array
{
    static $sheets = [];
    if ($path !== null && preg_match('#^assets/css/[a-z0-9-]+\.css$#', $path) === 1 && !in_array($path, $sheets, true)) $sheets[] = $path;
    return $sheets;
}

/** Inline SVG icons shared by headers and the bottom dock. */
function yolotask_nav_icon(string $id): string
{
    static $paths = [
        'home'      => '<path d="m3 10.5 9-7.5 9 7.5V20a1.5 1.5 0 0 1-1.5 1.5h-4.5v-6h-6v6H4.5A1.5 1.5 0 0 1 3 20z"/>',
        'tasks'     => '<path d="M4 7l2 2 4-4M4 17l2 2 4-4M13 7h7M13 17h7"/>',
        'wallet'    => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM16 12h3M3 9h18"/>',
        'user'      => '<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM5 20.5a7.5 7.5 0 0 1 14 0"/>',
        'user-plus' => '<path d="M10 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM3 20.5a7.5 7.5 0 0 1 13 0M19 8v6M16 11h6"/>',
        'chart'     => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'megaphone' => '<path d="m3 11 14-6v14L3 13zM7 12v6a2 2 0 0 0 4 0M19 9a3 3 0 0 1 0 6"/>',
        'bell'      => '<path d="M6 9a6 6 0 0 1 12 0c0 5 2 6 2 6H4s2-1 2-6M10 20a2 2 0 0 0 4 0"/>',
        'inbox'     => '<path d="M3 13h5l1.5 2.5h5L16 13h5M4 6h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1z"/>',
        'shield'    => '<path d="M12 3 4.5 6v6c0 4.5 3 7.5 7.5 9 4.5-1.5 7.5-4.5 7.5-9V6zM9 12l2 2 4-4"/>',
        'sparkle'   => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/>',
        'doc'       => '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8zM14 3v5h5M9 13h6M9 17h6"/>',
        'refund'    => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v10M9.5 9.5c0-1 1.1-1.5 2.5-1.5s2.5.6 2.5 1.7c0 2.6-5 1.4-5 4 0 1.1 1.1 1.8 2.5 1.8s2.5-.5 2.5-1.5"/>',
        'login'     => '<path d="M15 3h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3"/>',
        'logout'    => '<path d="M9 21H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3M16 17l5-5-5-5M21 12H9"/>',
        'bag'       => '<path d="M5 8h14l-1.2 12.1a1 1 0 0 1-1 .9H7.2a1 1 0 0 1-1-.9zM9 8V6a3 3 0 0 1 6 0v2"/>',
        'briefcase' => '<path d="M4 8h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1zM9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
        'rocket'    => '<path d="M5 15c-1.5 1.3-2 5-2 5s3.7-.5 5-2M14 4c3.5-1 6-.5 6-.5s.5 2.5-.5 6L13 16l-5-5zM9 11H5l3-4h4M13 15v4l4-3v-4"/>',
        // YOLOTASK 2027 additions (Lucide-style, 24px grid, 2px stroke)
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'plus-circle' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
        'chevron-left' => '<path d="m15 6-6 6 6 6"/>',
        'arrow-up-right' => '<path d="M7 17 17 7M8 7h9v9"/>',
        'arrow-down-left' => '<path d="M17 7 7 17M16 17H7V8"/>',
        'bank'      => '<path d="M3 10 12 4l9 6M5 10v8M9 10v8M15 10v8M19 10v8M3 20h18"/>',
        'card'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
        'trophy'    => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0zM7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4"/>',
        'layers'    => '<path d="m12 3 9 5-9 5-9-5zM3 13l9 5 9-5"/>',
        'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'x-circle'  => '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6M9 9l6 6"/>',
        'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-5M12 8h.01"/>',
        'help'      => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .9-1 1.7M12 17h.01"/>',
        'lock'      => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'gift'      => '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v7h14v-7M12 8v12M12 8S10.5 4 8.5 4a2 2 0 0 0 0 4M12 8s1.5-4 3.5-4a2 2 0 0 1 0 4"/>',
        'upload'    => '<path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
        'file'      => '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8zM14 3v5h5"/>',
        'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'users'     => '<path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M22 21a7 7 0 0 0-4.5-6.5"/>',
        'link'      => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'zap'       => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
        'store'     => '<path d="M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9h16M9 20v-6h6v6"/>',
        'receipt'   => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/>',
        'eye'       => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'tool'      => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.5-.5-.5-2.5z"/>',
        'list'      => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'activity'  => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    ];

    $path = $paths[$id] ?? $paths['home'];

    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/** The portal this request belongs to (earner, advertiser, reviewer, admin or main). */
function yolotask_role(): string
{
    return defined('YOLOTASK_APP_ROLE') ? (string) YOLOTASK_APP_ROLE : 'main';
}

function yolotask_role_title(?string $role = null): string
{
    return ['earner' => 'Earner', 'advertiser' => 'Advertiser', 'reviewer' => 'Reviewer', 'admin' => 'Admin'][$role ?? yolotask_role()] ?? 'YOLOTASK';
}

/** Read and clear a one-time flash message: [message, type]. */
function yolotask_flash_take(): array
{
    $msg = is_string($_SESSION['_flash'] ?? null) ? $_SESSION['_flash'] : null;
    $type = in_array($_SESSION['_flash_type'] ?? null, ['success', 'error', 'warning'], true) ? $_SESSION['_flash_type'] : 'success';
    unset($_SESSION['_flash'], $_SESSION['_flash_type']);
    return [$msg, $type];
}

function yolotask_flash(string $message, string $type = 'success'): void
{
    $_SESSION['_flash'] = $message;
    $_SESSION['_flash_type'] = $type;
}

function yolotask_redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function yolotask_error_page(int $code): never
{
    http_response_code($code);
    require YOLOTASK_APP_ROOT . '/shared/views/errors/' . (in_array($code, [403, 404, 500], true) ? $code : 500) . '.php';
    exit;
}

/** Private, uncacheable response headers for signed-in pages. */
function yolotask_private_headers(): void
{
    header('Cache-Control: no-store, private');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('X-Content-Type-Options: nosniff');
}

/** Signed-in user for this portal, or redirect to sign in / 403. */
function yolotask_require_user(PDO $pdo): array
{
    $user = \YoloTask\Security\Auth::currentUser($pdo);
    if (!is_array($user)) {
        yolotask_flash('Please sign in to continue.', 'warning');
        yolotask_redirect('login.php');
    }
    if ((string) $user['role'] !== yolotask_role()) yolotask_error_page(403);
    if (yolotask_role() === 'earner') yolotask_activation_gate($pdo, $user);
    return $user;
}

/**
 * Earner portal pages an earner who has not activated may still open while
 * activation.required = 1 (script basenames). Login, register, password reset,
 * the public pages, proof.php/job-proof.php and the payment callbacks (main
 * portal hooks) never call yolotask_require_user, so they are not gated anyway.
 */
const YOLOTASK_ACTIVATION_GATE_ALLOWLIST = ['activate.php', 'logout.php', 'account.php', 'verify.php', 'notifications.php', 'error.php'];

/**
 * Activation gate (earner portal only): while activation.required = 1, an
 * earner who has not activated is sent (302) to activate.php from every page
 * except YOLOTASK_ACTIVATION_GATE_ALLOWLIST and the pages that finish work
 * they already started (Activation::startedWorkAllows). JSON/XHR requests get
 * a 403 JSON instead. With activation.required = 0 this returns at once.
 * The per-feature checks (Tasks::start, Attempts::start, canWithdraw, the
 * activation cards) stay in place behind it.
 */
function yolotask_activation_gate(PDO $pdo, array $user): void
{
    if (yolotask_role() !== 'earner' || (string) ($user['role'] ?? '') !== 'earner') return;
    $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? $_SERVER['SCRIPT_FILENAME'] ?? ''));
    if (in_array($page, YOLOTASK_ACTIVATION_GATE_ALLOWLIST, true)) return;
    if (\YoloTask\Account\Activation::canWork($pdo, (int) $user['id'])) return; // required = 0, or activated
    $id = (int) ($_GET['id'] ?? $_POST['campaign_id'] ?? $_POST['job_id'] ?? $_POST['submission_id'] ?? 0);
    if (\YoloTask\Account\Activation::startedWorkAllows($pdo, (int) $user['id'], $page, $id)) return;
    if (\YoloTask\Core\Maintenance::wantsJson()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        exit((string) json_encode(['error' => 'activation_required', 'message' => 'Activate your account to continue.', 'redirect' => 'activate.php']));
    }
    header('Location: activate.php', true, 302);
    exit;
}

/**
 * Navigation for signed-in portals (YOLOTASK 2027).
 * 'group' => 'primary' items form the phone bottom bar and the top of the
 * desktop sidebar; 'more' items are listed under "More" in the desktop
 * sidebar and stay reachable on phones from Profile and dashboard shortcuts.
 * Earner bottom bar: Home, Jobs, Market, Wallet, Profile.
 * Advertiser bottom bar: Overview, Campaigns, Create, Wallet, Profile.
 */
function yolotask_portal_nav(string $active): array
{
    $role = yolotask_role();
    $items = [['key' => 'home', 'label' => $role === 'advertiser' ? 'Overview' : 'Home', 'url' => 'dashboard.php', 'icon' => 'home', 'group' => 'primary']];
    if ($role === 'admin') $items[] = ['key' => 'users', 'label' => 'Users', 'url' => 'users.php', 'icon' => 'user-plus', 'group' => 'primary'];
    if ($role === 'admin') $items[] = ['key' => 'market', 'label' => 'Tasks', 'url' => 'campaigns.php', 'icon' => 'megaphone', 'group' => 'primary'];
    if ($role === 'admin') $items[] = ['key' => 'money', 'label' => 'Money', 'url' => 'wallets.php', 'icon' => 'wallet', 'group' => 'primary'];
    if ($role === 'earner') $items[] = ['key' => 'jobs', 'label' => 'Jobs', 'url' => 'jobs.php', 'icon' => 'briefcase', 'group' => 'primary']; // migration 0023
    if ($role === 'earner') $items[] = ['key' => 'marketplace', 'label' => 'Market', 'url' => 'marketplace.php', 'icon' => 'bag', 'group' => 'primary']; // migration 0022
    if ($role === 'earner') $items[] = ['key' => 'tasks', 'label' => 'Tasks', 'url' => 'tasks.php', 'icon' => 'tasks', 'group' => 'more'];
    if ($role === 'earner') $items[] = ['key' => 'submissions', 'label' => 'My work', 'url' => 'submissions.php', 'icon' => 'inbox', 'group' => 'more'];
    if ($role === 'advertiser') $items[] = ['key' => 'campaigns', 'label' => 'Campaigns', 'url' => 'campaigns.php', 'icon' => 'megaphone', 'group' => 'primary'];
    if ($role === 'advertiser') $items[] = ['key' => 'create', 'label' => 'Create', 'url' => 'campaign-new.php', 'icon' => 'plus-circle', 'group' => 'primary'];
    if ($role === 'advertiser') $items[] = ['key' => 'jobs', 'label' => 'Jobs', 'url' => 'jobs.php', 'icon' => 'briefcase', 'group' => 'more']; // migration 0023
    if (in_array($role, ['earner', 'advertiser'], true)) $items[] = ['key' => 'wallet', 'label' => 'Wallet', 'url' => 'wallet.php', 'icon' => 'wallet', 'group' => 'primary'];
    if ($role === 'reviewer') $items[] = ['key' => 'appeals', 'label' => 'Appeals', 'url' => 'appeals.php', 'icon' => 'shield', 'group' => 'primary'];
    if ($role === 'reviewer') $items[] = ['key' => 'stale', 'label' => 'Stale', 'url' => 'stale.php', 'icon' => 'inbox', 'group' => 'primary'];
    $items[] = ['key' => 'account', 'label' => in_array($role, ['earner', 'advertiser'], true) ? 'Profile' : 'Account', 'url' => 'account.php', 'icon' => 'user', 'group' => 'primary'];
    if ($role === 'advertiser') $items[] = ['key' => 'marketplace', 'label' => 'Marketplace', 'url' => 'marketplace.php', 'icon' => 'bag', 'group' => 'more'];
    if (in_array($role, ['earner', 'advertiser'], true)) {
        $items[] = ['key' => 'referrals', 'label' => 'Referrals', 'url' => 'referrals.php', 'icon' => 'gift', 'group' => 'more'];
        $items[] = ['key' => 'notifications', 'label' => 'Notifications', 'url' => 'notifications.php', 'icon' => 'bell', 'group' => 'more'];
    }
    if ($role === 'earner') {
        $items[] = ['key' => 'leaderboard', 'label' => 'Leaderboard', 'url' => 'leaderboard.php', 'icon' => 'trophy', 'group' => 'more'];
        $items[] = ['key' => 'levels', 'label' => 'Levels', 'url' => 'levels.php', 'icon' => 'sparkle', 'group' => 'more'];
    }
    if (in_array($role, ['earner', 'advertiser'], true)) {
        $items[] = ['key' => 'my-products', 'label' => 'My products', 'url' => 'my-products.php', 'icon' => 'store', 'group' => 'more'];
        $items[] = ['key' => 'my-sales', 'label' => 'My sales', 'url' => 'my-sales.php', 'icon' => 'receipt', 'group' => 'more'];
        $items[] = ['key' => 'bank', 'label' => 'Bank account', 'url' => 'bank-account.php', 'icon' => 'bank', 'group' => 'more'];
    }
    if ($role === 'advertiser') $items[] = ['key' => 'topup', 'label' => 'Top up', 'url' => 'topup.php', 'icon' => 'plus', 'group' => 'more'];
    // Pages without their own primary tab light up the closest one in the bottom bar.
    $primaryFor = [
        'earner' => ['tasks' => 'jobs', 'submissions' => 'jobs', 'my-products' => 'marketplace', 'my-sales' => 'marketplace', 'bank' => 'wallet',
            'referrals' => 'account', 'leaderboard' => 'home', 'levels' => 'home', 'activate' => 'home'],
        'advertiser' => ['jobs' => 'campaigns', 'topup' => 'wallet', 'bank' => 'wallet', 'referrals' => 'account', 'marketplace' => 'account', 'my-products' => 'account', 'my-sales' => 'account'],
    ][$role] ?? [];
    $primaryActive = $primaryFor[$active] ?? $active;
    foreach ($items as &$item) {
        $item['active'] = $item['key'] === $active || ($item['group'] === 'primary' && $item['key'] === $primaryActive);
    }
    unset($item);
    return $items;
}

/**
 * YOLOTASK 2027: grouped desktop sidebar for the staff portals (admin, reviewer).
 * Links only pages that exist in apps/<portal>/public. The active link is the
 * current script (plus the users.php role filter). Counts reuse the same
 * read-only queries as the in-page section tabs; any failure just drops them.
 * Returns [section title => [[label, url, icon, active, count], ...]].
 */
function yolotask_staff_sections(): array
{
    $role = yolotask_role();
    if (!in_array($role, ['admin', 'reviewer'], true)) return [];
    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $userRole = is_string($_GET['role'] ?? null) ? (string) $_GET['role'] : '';
    $counts = [];
    try {
        $pdo = \YoloTask\Core\Database::connection();
        if ($role === 'admin') {
            $counts['withdrawals.php'] = (int) $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'pending_review'")->fetchColumn();
            $counts['campaigns.php'] = (int) $pdo->query("SELECT COUNT(*) FROM campaigns WHERE status = 'pending_approval'")->fetchColumn();
            $counts['payments.php'] = \YoloTask\Payments\PaymentReview::openCount($pdo);
            $counts['appeals.php'] = \YoloTask\Tasks\Appeals::openCount($pdo);
        } else {
            $counts['appeals.php'] = \YoloTask\Tasks\Appeals::openCount($pdo);
            $counts['job-appeals.php'] = \YoloTask\Jobs\JobAppeals::openCount($pdo);
            $counts['stale.php'] = \YoloTask\Tasks\StaleQueue::count($pdo);
            $counts['job-reviews.php'] = \YoloTask\Jobs\SystemReviews::count($pdo);
        }
    } catch (Throwable) {
    }
    // [label, url, icon, scripts that light it up]
    $map = $role === 'admin' ? [
        'Overview' => [['Overview', 'dashboard.php', 'home', ['dashboard.php']]],
        'People' => [
            ['All users', 'users.php', 'users', ['users.php']],
            ['Earners', 'users.php?role=earner', 'user', []],
            ['Advertisers', 'users.php?role=advertiser', 'megaphone', []],
        ],
        'Work' => [
            ['Jobs', 'jobs.php', 'briefcase', ['jobs.php']],
            ['Campaigns', 'campaigns.php', 'megaphone', ['campaigns.php', 'campaign.php']],
            ['YOLOTASK tasks', 'platform-tasks.php', 'tasks', ['platform-tasks.php']],
            ['Submissions', 'submissions.php', 'inbox', ['submissions.php']],
            ['Appeals', 'appeals.php', 'shield', ['appeals.php']],
            ['Account activation', 'activation.php', 'check-circle', ['activation.php']],
        ],
        'Money' => [
            ['Wallets', 'wallets.php', 'wallet', ['wallets.php']],
            ['Ledger', 'transactions.php', 'receipt', ['transactions.php']],
            ['Withdrawals', 'withdrawals.php', 'arrow-up-right', ['withdrawals.php']],
            ['Deposits & payments', 'payments.php', 'arrow-down-left', ['payments.php']],
            ['Reports', 'reports.php', 'chart', ['reports.php']],
        ],
        'Growth' => [
            ['Referrals', 'referrals.php', 'gift', ['referrals.php']],
            ['Earner levels', 'levels.php', 'sparkle', ['levels.php']],
            ['Leaderboard', 'leaders.php', 'trophy', ['leaders.php']],
            ['Marketplace', 'marketplace.php', 'store', ['marketplace.php']],
            ['Broadcasts', 'announcements.php', 'bell', ['announcements.php']],
        ],
        'Settings' => [
            ['Task settings', 'task-settings.php', 'settings', ['task-settings.php']],
            ['Platforms & prices', 'catalog.php', 'layers', ['catalog.php']],
            ['Payment settings', 'payment-settings.php', 'card', ['payment-settings.php']],
            ['Maintenance', 'maintenance.php', 'tool', ['maintenance.php']],
            ['My account', 'account.php', 'user', ['account.php']],
        ],
    ] : [
        'Overview' => [['Overview', 'dashboard.php', 'home', ['dashboard.php']]],
        'Review queues' => [
            ['Appeals', 'appeals.php', 'shield', ['appeals.php', 'appeal.php']],
            ['Job appeals', 'job-appeals.php', 'briefcase', ['job-appeals.php', 'job-appeal.php']],
            ['Stale & YOLOTASK proofs', 'stale.php', 'inbox', ['stale.php']],
            ['YOLOTASK jobs', 'job-reviews.php', 'tasks', ['job-reviews.php', 'job-review.php']],
        ],
        'You' => [
            ['My decisions', 'history.php', 'list', ['history.php']],
            ['My account', 'account.php', 'user', ['account.php']],
        ],
    ];
    $out = [];
    foreach ($map as $section => $links) {
        foreach ($links as [$label, $url, $icon, $scripts]) {
            $active = in_array($script, $scripts, true) && !($script === 'users.php' && $userRole !== '');
            if ($script === 'users.php' && str_contains($url, 'role=')) $active = $url === 'users.php?role=' . $userRole;
            $out[$section][] = ['label' => $label, 'url' => $url, 'icon' => $icon, 'active' => $active, 'count' => (int) ($counts[$url] ?? 0)];
        }
    }
    return $out;
}

/** Render a signed-in page through the authenticated layout. */
function yolotask_render_app(array $user, string $pageTitle, string $contentHtml, string $activeNav): never
{
    [$flash, $flashType] = yolotask_flash_take();
    $appName = yolotask_brand_name();
    $roleTitle = yolotask_role_title();
    $userDisplayName = (string) ($user['display_name'] ?? '');
    $logoutCsrfToken = \YoloTask\Security\Csrf::token();
    $navItems = yolotask_portal_nav($activeNav);
    $staffSections = yolotask_staff_sections();
    // Phase 6: notification bell and live announcements (earner and advertiser portals).
    $showBell = in_array(yolotask_role(), ['earner', 'advertiser'], true);
    $unreadCount = 0;
    $announcementBanners = [];
    if ($showBell && isset($user['id'])) {
        try {
            $bellPdo = \YoloTask\Core\Database::connection();
            $unreadCount = \YoloTask\Messaging\Notifications::unreadCount($bellPdo, (int) $user['id']);
            $announcementBanners = \YoloTask\Messaging\Announcements::live($bellPdo, yolotask_role());
        } catch (Throwable $e) {
            \YoloTask\Core\Logger::error('layout.notifications_failed', ['exception' => get_class($e)]);
        }
    }
    $bellActive = $activeNav === 'notifications';
    // Admin portal: a banner on every page while maintenance mode is ON.
    $maintenanceOn = yolotask_role() === 'admin' && \YoloTask\Core\Maintenance::enabled();
    // Marketplace (migration 0022): earner and advertiser docks link to the marketplace; Sign out stays in the header.
    $marketplaceDock = in_array(yolotask_role(), ['earner', 'advertiser'], true);
    $marketplaceActive = $activeNav === 'marketplace';
    require YOLOTASK_APP_ROOT . '/shared/views/layouts/authenticated.php';
    exit;
}

/** Render the shared auth card. */
function yolotask_render_auth(string $authMode, array $vars = []): never
{
    [$flash] = yolotask_flash_take();
    $roleTitle = yolotask_role_title();
    $csrfToken = \YoloTask\Security\Csrf::token();
    extract($vars, EXTR_SKIP);
    require YOLOTASK_APP_ROOT . '/shared/views/layouts/auth.php';
    exit;
}

/** Format a UTC database time in Lagos time. */
function yolotask_wat(?string $utc, string $pattern = 'j M Y, g:i A'): string
{
    if ($utc === null || $utc === '') return '—';
    try {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Africa/Lagos'))->format($pattern);
    } catch (Throwable) {
        return '—';
    }
}
