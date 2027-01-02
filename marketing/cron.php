<?php
/**
 * Tekno AI Marketing - Cron Worker (Scheduled Outbox Dispatch + 08:30 WIB Follow-Up Reminders)
 * Penggunaan cPanel Cron Job (CLI):
 *   php -q /home/USER/public_html/marketing/cron.php --task=all
 * Penggunaan HTTP Opsional (hanya bila cron_secret diisi):
 *   https://teknotama.com/marketing/cron.php?key=CRON_SECRET&task=all
 */
define('TEKNOTAMA_MARKETING_INTERNAL', true);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer_notifier.php';
require_once __DIR__ . '/includes/ai_proxy.php';
require_once __DIR__ . '/includes/researcher.php';
require_once __DIR__ . '/includes/projects.php';
require_once __DIR__ . '/includes/rbac_scopes.php';
require_once __DIR__ . '/includes/analytics_store.php';
require_once __DIR__ . '/includes/tas_engine.php';

$config = tkt_mkt_load_config();
$business = tkt_mkt_get_business_profile();
$isCli = (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg');

$task = 'all';
$forceReminder = false;

if ($isCli) {
    global $argv;
    if (is_array($argv)) {
        foreach ($argv as $arg) {
            if (strpos($arg, '--task=') === 0) {
                $task = trim(substr($arg, 7));
            } elseif ($arg === '--force') {
                $forceReminder = true;
            }
        }
    }
} else {
    tkt_mkt_send_security_headers(true);
    if (!tkt_mkt_rate_limit_allowed('cron_fail', 10, 900)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Too Many Requests'), 429);
    }
    $expected = isset($config['cron_secret']) ? trim((string) $config['cron_secret']) : '';
    $provided = isset($_GET['key']) ? trim((string) $_GET['key']) : (isset($_SERVER['HTTP_X_CRON_SECRET']) ? trim((string) $_SERVER['HTTP_X_CRON_SECRET']) : '');
    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        tkt_mkt_record_rate_limit_hit('cron_fail', 900);
        tkt_mkt_log('cron', 'SECURITY', 'Akses HTTP cron.php ditolak (secret tidak valid) dari IP ' . tkt_mkt_get_client_ip(), 'security', $config);
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Forbidden'), 403);
    }
    if (!tkt_mkt_check_rate_limit('cron_exec', 10, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Rate limit eksekusi cron tercapai.'), 429);
    }
    $task = isset($_GET['task']) ? trim((string) $_GET['task']) : 'all';
    $forceReminder = !empty($_GET['force']);
}

$out = array('ok' => true, 'task' => $task, 'ran_at' => date('Y-m-d H:i:s'));

if ($task === 'all' || $task === 'queue') {
    $out['queue'] = tkt_mkt_process_outbound_queue($config, $business, 'cron', 8);
}

if ($task === 'all' || $task === 'reminders') {
    // Jika mode 'all' via Cron yang jalan berkala, kirim reminder setelah jam 07:30 WIB (1x/hari)
    $hourMin = (int) date('Hi');
    if ($task === 'reminders' || $forceReminder || $hourMin >= 730) {
        $out['reminders'] = tkt_mkt_dispatch_daily_reminders($config, $business, 'cron', $forceReminder);
    } else {
        $out['reminders'] = array('ok' => true, 'skipped' => true, 'reason' => 'Menunggu jendela pagi (>= 07:30 WIB).');
    }
}

if ($task === 'all' || $task === 'tas') {
    $cronPdo = tkt_mkt_analytics_pdo($config);
    $out['tas_rollup'] = ($cronPdo instanceof PDO)
        ? tkt_tas_drain_buffer($cronPdo, 48)
        : array('ok' => false, 'reason' => 'no_pdo');
}

$json = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($isCli) {
    echo $json . "\n";
} else {
    http_response_code(200);
    echo $json;
}
