<?php
/**
 * Tekno AI Marketing v9.0 - Unified Analytics & SEO Registry PDO Storage
 * Supports SQLite3 (zero-cPanel default via FTPS) and drop-in MySQL/MariaDB.
 * Strictly compatible with PHP 7.2+ (ea-php72) and PHP 8.3.37 (ea-php83).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_mkt_analytics_db_path()
{
    $dir = dirname(__DIR__) . '/data';
    if (function_exists('tkt_mkt_ensure_deny_htaccess')) {
        tkt_mkt_ensure_deny_htaccess($dir);
    } elseif (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir . '/analytics_hub.sqlite3';
}

function tkt_mkt_analytics_is_mysql($pdo)
{
    if (!($pdo instanceof PDO)) {
        return false;
    }
    try {
        return strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'mysql';
    } catch (Exception $e) {
        return false;
    }
}

function tkt_mkt_analytics_pdo($config = null)
{
    static $cachedPdo = null;
    static $cachedDsn = '';

    if (!class_exists('PDO')) {
        return null;
    }

    $mysqlDsn = (is_array($config) && !empty($config['analytics_mysql_dsn'])) ? trim((string) $config['analytics_mysql_dsn']) : '';
    $isMysql = ($mysqlDsn !== '' && strpos($mysqlDsn, 'mysql:') === 0 && extension_loaded('pdo_mysql'));

    if ($isMysql) {
        $dsnKey = $mysqlDsn;
    } else {
        if (!extension_loaded('pdo_sqlite')) {
            return null;
        }
        $dsnKey = 'sqlite:' . tkt_mkt_analytics_db_path();
    }

    if ($cachedPdo instanceof PDO && $cachedDsn === $dsnKey) {
        return $cachedPdo;
    }

    try {
        if ($isMysql) {
            $user = isset($config['analytics_mysql_user']) ? (string) $config['analytics_mysql_user'] : '';
            $pass = isset($config['analytics_mysql_pass']) ? (string) $config['analytics_mysql_pass'] : '';
            $pdo = new PDO($mysqlDsn, $user, $pass, array(
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ));
        } else {
            $pdo = new PDO($dsnKey, null, null, array(
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ));
            $pdo->exec('PRAGMA busy_timeout = 5000');
            $pdo->exec('PRAGMA journal_mode = DELETE');
            $pdo->exec('PRAGMA foreign_keys = ON');
            @chmod(tkt_mkt_analytics_db_path(), 0640);
        }

        tkt_mkt_analytics_ensure_schema($pdo);
        $cachedPdo = $pdo;
        $cachedDsn = $dsnKey;
        return $pdo;
    } catch (Exception $e) {
        return null;
    }
}

function tkt_mkt_analytics_ensure_schema($pdo)
{
    $isMysql = tkt_mkt_analytics_is_mysql($pdo);
    $autoInc = $isMysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $strKey = $isMysql ? 'VARCHAR(191)' : 'TEXT';
    $strShort = $isMysql ? 'VARCHAR(64)' : 'TEXT';
    $strDate = $isMysql ? 'VARCHAR(16)' : 'TEXT';
    $strLong = 'TEXT';
    $numInt = $isMysql ? 'INT' : 'INTEGER';
    $numReal = $isMysql ? 'DOUBLE' : 'REAL';
    $tail = $isMysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';

    $statements = array(
        "CREATE TABLE IF NOT EXISTS analytics_daily_overview (
            property_id {$strShort} NOT NULL,
            metric_date {$strDate} NOT NULL,
            gsc_impressions {$numInt} NOT NULL DEFAULT 0,
            gsc_clicks {$numInt} NOT NULL DEFAULT 0,
            gsc_ctr {$numReal} NOT NULL DEFAULT 0,
            gsc_avg_position {$numReal} NOT NULL DEFAULT 0,
            ga4_active_users {$numInt} NOT NULL DEFAULT 0,
            ga4_new_users {$numInt} NOT NULL DEFAULT 0,
            ga4_sessions {$numInt} NOT NULL DEFAULT 0,
            ga4_engaged_sessions {$numInt} NOT NULL DEFAULT 0,
            ga4_engagement_rate {$numReal} NOT NULL DEFAULT 0,
            ga4_avg_duration_sec {$numReal} NOT NULL DEFAULT 0,
            ga4_pageviews {$numInt} NOT NULL DEFAULT 0,
            fp_conversions {$numInt} NOT NULL DEFAULT 0,
            synced_at {$strShort} NOT NULL DEFAULT '',
            PRIMARY KEY (property_id, metric_date)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS analytics_gsc_page_queries (
            property_id {$strShort} NOT NULL,
            metric_date {$strDate} NOT NULL,
            page_path {$strKey} NOT NULL,
            query_text {$strKey} NOT NULL,
            impressions {$numInt} NOT NULL DEFAULT 0,
            clicks {$numInt} NOT NULL DEFAULT 0,
            ctr {$numReal} NOT NULL DEFAULT 0,
            avg_position {$numReal} NOT NULL DEFAULT 0,
            PRIMARY KEY (property_id, metric_date, page_path, query_text)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS analytics_ga4_dimensions (
            property_id {$strShort} NOT NULL,
            metric_date {$strDate} NOT NULL,
            dim_type {$strShort} NOT NULL,
            dim_key {$strKey} NOT NULL,
            active_users {$numInt} NOT NULL DEFAULT 0,
            sessions {$numInt} NOT NULL DEFAULT 0,
            engaged_sessions {$numInt} NOT NULL DEFAULT 0,
            pageviews {$numInt} NOT NULL DEFAULT 0,
            event_count {$numInt} NOT NULL DEFAULT 0,
            PRIMARY KEY (property_id, metric_date, dim_type, dim_key)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS analytics_fp_events_daily (
            property_id {$strShort} NOT NULL,
            metric_date {$strDate} NOT NULL,
            event_key {$strShort} NOT NULL,
            target_slug {$strKey} NOT NULL DEFAULT '',
            hit_count {$numInt} NOT NULL DEFAULT 0,
            PRIMARY KEY (property_id, metric_date, event_key, target_slug)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS analytics_sync_runs (
            id {$autoInc},
            source_type {$strShort} NOT NULL,
            property_id {$strShort} NOT NULL,
            window_start {$strDate} NOT NULL,
            window_end {$strDate} NOT NULL,
            rows_upserted {$numInt} NOT NULL DEFAULT 0,
            status {$strShort} NOT NULL,
            message {$strLong} NOT NULL DEFAULT '',
            duration_ms {$numInt} NOT NULL DEFAULT 0,
            executed_at {$strShort} NOT NULL
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS seo_pages_registry (
            property_id {$strShort} NOT NULL,
            page_key {$strKey} NOT NULL,
            url_path {$strKey} NOT NULL,
            lang {$strShort} NOT NULL DEFAULT 'id',
            delivery_mode {$strShort} NOT NULL DEFAULT 'php_hook',
            source_file {$strKey} NOT NULL DEFAULT '',
            detected_h1 {$strLong} NOT NULL DEFAULT '',
            baseline_title {$strLong} NOT NULL DEFAULT '',
            baseline_title_en {$strLong} NOT NULL DEFAULT '',
            baseline_description {$strLong} NOT NULL DEFAULT '',
            override_title {$strLong} NOT NULL DEFAULT '',
            override_title_en {$strLong} NOT NULL DEFAULT '',
            override_description {$strLong} NOT NULL DEFAULT '',
            override_og_image {$strLong} NOT NULL DEFAULT '',
            override_robots {$strShort} NOT NULL DEFAULT '',
            faq_schema_json {$strLong} NOT NULL DEFAULT '',
            focus_query {$strKey} NOT NULL DEFAULT '',
            is_money_page {$numInt} NOT NULL DEFAULT 0,
            status {$strShort} NOT NULL DEFAULT 'baseline',
            updated_by {$strShort} NOT NULL DEFAULT '',
            updated_at {$strShort} NOT NULL DEFAULT '',
            PRIMARY KEY (property_id, page_key)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS seo_revisions (
            id {$autoInc},
            property_id {$strShort} NOT NULL,
            page_key {$strKey} NOT NULL,
            revision_no {$numInt} NOT NULL DEFAULT 1,
            action_type {$strShort} NOT NULL,
            before_json {$strLong} NOT NULL DEFAULT '{}',
            after_json {$strLong} NOT NULL DEFAULT '{}',
            note {$strLong} NOT NULL DEFAULT '',
            actor_username {$strShort} NOT NULL DEFAULT '',
            actor_ip {$strShort} NOT NULL DEFAULT '',
            created_at {$strShort} NOT NULL
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS seo_experiments (
            id {$autoInc},
            property_id {$strShort} NOT NULL,
            page_key {$strKey} NOT NULL,
            revision_id {$numInt} NOT NULL DEFAULT 0,
            target_query {$strKey} NOT NULL DEFAULT '',
            change_date {$strDate} NOT NULL,
            eval_end_date {$strDate} NOT NULL,
            pre_14d_impressions {$numInt} NOT NULL DEFAULT 0,
            pre_14d_clicks {$numInt} NOT NULL DEFAULT 0,
            pre_14d_ctr {$numReal} NOT NULL DEFAULT 0,
            pre_14d_pos {$numReal} NOT NULL DEFAULT 0,
            post_14d_impressions {$numInt} NOT NULL DEFAULT 0,
            post_14d_clicks {$numInt} NOT NULL DEFAULT 0,
            post_14d_ctr {$numReal} NOT NULL DEFAULT 0,
            post_14d_pos {$numReal} NOT NULL DEFAULT 0,
            verdict {$strShort} NOT NULL DEFAULT 'running',
            created_by {$strShort} NOT NULL DEFAULT '',
            created_at {$strShort} NOT NULL
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS tas_sessions_daily (
            metric_date {$strDate} NOT NULL,
            property_id {$strShort} NOT NULL,
            session_hash {$strShort} NOT NULL,
            visitor_hash {$strShort} NOT NULL,
            first_ts {$numInt} NOT NULL DEFAULT 0,
            last_ts {$numInt} NOT NULL DEFAULT 0,
            entry_path {$strKey} NOT NULL DEFAULT '/',
            last_path {$strKey} NOT NULL DEFAULT '/',
            pageviews {$numInt} NOT NULL DEFAULT 1,
            aat_sec {$numInt} NOT NULL DEFAULT 0,
            scroll_max {$numInt} NOT NULL DEFAULT 0,
            scroll_fast {$numInt} NOT NULL DEFAULT 0,
            kin_moves {$numInt} NOT NULL DEFAULT 0,
            vis_seen {$numInt} NOT NULL DEFAULT 0,
            geom_ok {$numInt} NOT NULL DEFAULT 0,
            hdr_ok {$numInt} NOT NULL DEFAULT 0,
            webdriver {$numInt} NOT NULL DEFAULT 0,
            burst_flag {$numInt} NOT NULL DEFAULT 0,
            bot_family {$strShort} NOT NULL DEFAULT '',
            ga_blocked {$numInt} NOT NULL DEFAULT -1,
            rage_clicks {$numInt} NOT NULL DEFAULT 0,
            dead_clicks {$numInt} NOT NULL DEFAULT 0,
            utility_actions {$numInt} NOT NULL DEFAULT 0,
            utility_keys {$strKey} NOT NULL DEFAULT '',
            service_pages {$numInt} NOT NULL DEFAULT 0,
            is_work_hours {$numInt} NOT NULL DEFAULT 0,
            channel {$strShort} NOT NULL DEFAULT 'Direct',
            device_class {$strShort} NOT NULL DEFAULT 'Desktop',
            os_family {$strShort} NOT NULL DEFAULT 'Other',
            browser_family {$strShort} NOT NULL DEFAULT 'Other',
            ref_internal_prop {$strShort} NOT NULL DEFAULT '',
            has_score {$numInt} NOT NULL DEFAULT 0,
            traffic_bucket {$strShort} NOT NULL DEFAULT 'verified_human',
            consumption_class {$strShort} NOT NULL DEFAULT 'skimmer',
            qei_score {$numInt} NOT NULL DEFAULT 0,
            north_star_val {$numInt} NOT NULL DEFAULT 0,
            PRIMARY KEY (metric_date, property_id, session_hash)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS tas_daily_rollup (
            property_id {$strShort} NOT NULL,
            metric_date {$strDate} NOT NULL,
            unique_visitors {$numInt} NOT NULL DEFAULT 0,
            sessions {$numInt} NOT NULL DEFAULT 0,
            pageviews {$numInt} NOT NULL DEFAULT 0,
            ga_blocked_visitors {$numInt} NOT NULL DEFAULT 0,
            ga_probed_visitors {$numInt} NOT NULL DEFAULT 0,
            suspected_bots {$numInt} NOT NULL DEFAULT 0,
            search_ai_bots {$numInt} NOT NULL DEFAULT 0,
            total_aat_sec {$numInt} NOT NULL DEFAULT 0,
            has_sum {$numInt} NOT NULL DEFAULT 0,
            qei_sum {$numInt} NOT NULL DEFAULT 0,
            deep_engaged_sessions {$numInt} NOT NULL DEFAULT 0,
            skimmer_sessions {$numInt} NOT NULL DEFAULT 0,
            hard_bounce_sessions {$numInt} NOT NULL DEFAULT 0,
            rage_sessions {$numInt} NOT NULL DEFAULT 0,
            dead_click_sessions {$numInt} NOT NULL DEFAULT 0,
            utility_actions {$numInt} NOT NULL DEFAULT 0,
            work_hours_sessions {$numInt} NOT NULL DEFAULT 0,
            north_star_num {$numInt} NOT NULL DEFAULT 0,
            north_star_den {$numInt} NOT NULL DEFAULT 0,
            updated_at {$strShort} NOT NULL DEFAULT '',
            PRIMARY KEY (property_id, metric_date)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS tas_page_daily (
            property_id {$strShort} NOT NULL,
            metric_date {$strDate} NOT NULL,
            page_path {$strKey} NOT NULL,
            views {$numInt} NOT NULL DEFAULT 1,
            total_aat_sec {$numInt} NOT NULL DEFAULT 0,
            max_scroll_pct {$numInt} NOT NULL DEFAULT 0,
            rage_clicks {$numInt} NOT NULL DEFAULT 0,
            dead_clicks {$numInt} NOT NULL DEFAULT 0,
            top_friction_target {$strShort} NOT NULL DEFAULT '',
            utility_actions {$numInt} NOT NULL DEFAULT 0,
            PRIMARY KEY (property_id, metric_date, page_path)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS tas_dimensions_daily (
            property_id {$strShort} NOT NULL,
            metric_date {$strDate} NOT NULL,
            dim_type {$strShort} NOT NULL,
            dim_key {$strKey} NOT NULL,
            visitors {$numInt} NOT NULL DEFAULT 0,
            sessions {$numInt} NOT NULL DEFAULT 0,
            total_aat_sec {$numInt} NOT NULL DEFAULT 0,
            utility_actions {$numInt} NOT NULL DEFAULT 0,
            PRIMARY KEY (property_id, metric_date, dim_type, dim_key)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS tas_cross_zone_flows (
            metric_date {$strDate} NOT NULL,
            from_property {$strShort} NOT NULL,
            to_property {$strShort} NOT NULL,
            transition_count {$numInt} NOT NULL DEFAULT 0,
            unique_visitors {$numInt} NOT NULL DEFAULT 0,
            assisted_conversions {$numInt} NOT NULL DEFAULT 0,
            attention_credit_sum {$numReal} NOT NULL DEFAULT 0,
            PRIMARY KEY (metric_date, from_property, to_property)
        ){$tail}",

        "CREATE TABLE IF NOT EXISTS tas_bot_crawlers_daily (
            property_id {$strShort} NOT NULL,
            metric_date {$strDate} NOT NULL,
            bot_family {$strShort} NOT NULL,
            hit_count {$numInt} NOT NULL DEFAULT 0,
            PRIMARY KEY (property_id, metric_date, bot_family)
        ){$tail}",
    );

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }

    // Safe index creation for both SQLite and MySQL
    $indexes = array(
        array('idx_gsc_pq_prop_date', 'analytics_gsc_page_queries', '(property_id, metric_date)'),
        array('idx_gsc_pq_prop_path', 'analytics_gsc_page_queries', '(property_id, page_path)'),
        array('idx_ga4_dim_prop_date', 'analytics_ga4_dimensions', '(property_id, metric_date, dim_type)'),
        array('idx_seo_rev_prop_page', 'seo_revisions', '(property_id, page_key)'),
        array('idx_seo_exp_prop_verdict', 'seo_experiments', '(property_id, verdict)'),
        array('idx_tas_sess_date_vis', 'tas_sessions_daily', '(metric_date, visitor_hash)'),
        array('idx_tas_dim_prop_date', 'tas_dimensions_daily', '(property_id, metric_date, dim_type)'),
    );
    foreach ($indexes as $ix) {
        try {
            if ($isMysql) {
                $pdo->exec("CREATE INDEX {$ix[0]} ON {$ix[1]} {$ix[2]}");
            } else {
                $pdo->exec("CREATE INDEX IF NOT EXISTS {$ix[0]} ON {$ix[1]} {$ix[2]}");
            }
        } catch (Exception $e) {
            // Index already exists on MySQL
        }
    }
}

function tkt_mkt_analytics_sanitize_date($dateStr, $fallback = '')
{
    $d = trim((string) $dateStr);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        $parts = explode('-', $d);
        if (checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
            return $d;
        }
    }
    return $fallback;
}

function tkt_mkt_analytics_log_sync($pdo, $sourceType, $propertyId, $windowStart, $windowEnd, $rowsUpserted, $status, $message, $durationMs)
{
    if (!($pdo instanceof PDO)) {
        return;
    }
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO analytics_sync_runs (source_type, property_id, window_start, window_end, rows_upserted, status, message, duration_ms, executed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute(array(
            substr((string) $sourceType, 0, 20),
            substr((string) $propertyId, 0, 40),
            substr((string) $windowStart, 0, 10),
            substr((string) $windowEnd, 0, 10),
            max(0, (int) $rowsUpserted),
            substr((string) $status, 0, 20),
            substr((string) $message, 0, 500),
            max(0, (int) $durationMs),
            date('Y-m-d H:i:s'),
        ));
        // Keep last 200 sync logs
        $pdo->exec('DELETE FROM analytics_sync_runs WHERE id NOT IN (SELECT id FROM (SELECT id FROM analytics_sync_runs ORDER BY id DESC LIMIT 200) AS keep_rows)');
    } catch (Exception $e) {
        // Non-fatal
    }
}

function tkt_mkt_fp_allowed_events()
{
    return array(
        'boq_calculated',
        'survey_booking',
        'wa_click',
        'crm_deal_won',
        'tool_used',
        'game_played',
        'paper_pdf_download',
        'tax_simulated',
    );
}

function tkt_mkt_fp_record_event($pdo, $propertyId, $eventKey, $targetSlug = '', $delta = 1, $date = '')
{
    if (!($pdo instanceof PDO)) {
        return false;
    }
    $pub = tkt_mkt_public_property_ids();
    $pid = strtolower(trim((string) $propertyId));
    $ev = strtolower(trim((string) $eventKey));
    if (!in_array($pid, $pub, true) || !in_array($ev, tkt_mkt_fp_allowed_events(), true)) {
        return false;
    }
    $slug = substr(preg_replace('/[^a-zA-Z0-9._\-\/]/', '', trim((string) $targetSlug)), 0, 140);
    $d = tkt_mkt_analytics_sanitize_date($date, date('Y-m-d'));
    $inc = max(1, min(10000, (int) $delta));
    $isMysql = tkt_mkt_analytics_is_mysql($pdo);

    try {
        if ($isMysql) {
            $stmt = $pdo->prepare(
                'INSERT INTO analytics_fp_events_daily (property_id, metric_date, event_key, target_slug, hit_count)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE hit_count = hit_count + VALUES(hit_count)'
            );
            $stmt->execute(array($pid, $d, $ev, $slug, $inc));

            $ov = $pdo->prepare(
                'INSERT INTO analytics_daily_overview (property_id, metric_date, fp_conversions, synced_at)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE fp_conversions = fp_conversions + VALUES(fp_conversions)'
            );
            $ov->execute(array($pid, $d, $inc, date('Y-m-d H:i:s')));
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO analytics_fp_events_daily (property_id, metric_date, event_key, target_slug, hit_count)
                 VALUES (?, ?, ?, ?, ?)
                 ON CONFLICT(property_id, metric_date, event_key, target_slug)
                 DO UPDATE SET hit_count = hit_count + excluded.hit_count'
            );
            $stmt->execute(array($pid, $d, $ev, $slug, $inc));

            $ov = $pdo->prepare(
                'INSERT INTO analytics_daily_overview (property_id, metric_date, fp_conversions, synced_at)
                 VALUES (?, ?, ?, ?)
                 ON CONFLICT(property_id, metric_date)
                 DO UPDATE SET fp_conversions = fp_conversions + excluded.fp_conversions'
            );
            $ov->execute(array($pid, $d, $inc, date('Y-m-d H:i:s')));
        }
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Drains queued root PHP 7.2 first-party events (data/fp_root_events.json) into SQLite/MySQL atomically.
 */
function tkt_mkt_fp_drain_root_queue($pdo)
{
    if (!($pdo instanceof PDO)) {
        return 0;
    }
    $queueFile = dirname(__DIR__) . '/data/fp_root_events.json';
    if (!is_file($queueFile) || !is_readable($queueFile)) {
        return 0;
    }
    $lockFile = tkt_mkt_lock_path('fp_root_events');
    $lockFp = @fopen($lockFile, 'c+');
    if (!$lockFp || !@flock($lockFp, LOCK_EX)) {
        if ($lockFp) {
            @fclose($lockFp);
        }
        return 0;
    }

    $drained = 0;
    try {
        $raw = @file_get_contents($queueFile);
        $items = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($items) && !empty($items)) {
            $pdo->beginTransaction();
            foreach ($items as $k => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $pid = isset($row['property_id']) ? (string) $row['property_id'] : 'company_profile';
                $ev = isset($row['event_key']) ? (string) $row['event_key'] : '';
                $slug = isset($row['target_slug']) ? (string) $row['target_slug'] : '';
                $date = isset($row['date']) ? (string) $row['date'] : date('Y-m-d');
                $cnt = isset($row['count']) ? (int) $row['count'] : 1;
                if (tkt_mkt_fp_record_event($pdo, $pid, $ev, $slug, $cnt, $date)) {
                    $drained += max(1, $cnt);
                }
            }
            $pdo->commit();
            tkt_mkt_atomic_write_file($queueFile, '{}');
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    } finally {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
    return $drained;
}

function tkt_mkt_analytics_upsert_gsc_overview($pdo, $rows)
{
    if (!($pdo instanceof PDO) || !is_array($rows) || empty($rows)) {
        return 0;
    }
    $isMysql = tkt_mkt_analytics_is_mysql($pdo);
    $sql = $isMysql
        ? 'INSERT INTO analytics_daily_overview (property_id, metric_date, gsc_impressions, gsc_clicks, gsc_ctr, gsc_avg_position, synced_at)
           VALUES (?, ?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE gsc_impressions = VALUES(gsc_impressions), gsc_clicks = VALUES(gsc_clicks), gsc_ctr = VALUES(gsc_ctr), gsc_avg_position = VALUES(gsc_avg_position), synced_at = VALUES(synced_at)'
        : 'INSERT INTO analytics_daily_overview (property_id, metric_date, gsc_impressions, gsc_clicks, gsc_ctr, gsc_avg_position, synced_at)
           VALUES (?, ?, ?, ?, ?, ?, ?)
           ON CONFLICT(property_id, metric_date) DO UPDATE SET
           gsc_impressions = excluded.gsc_impressions, gsc_clicks = excluded.gsc_clicks,
           gsc_ctr = excluded.gsc_ctr, gsc_avg_position = excluded.gsc_avg_position, synced_at = excluded.synced_at';
    $now = date('Y-m-d H:i:s');
    $count = 0;
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare($sql);
        foreach ($rows as $r) {
            $imp = max(0, (int) (isset($r['impressions']) ? $r['impressions'] : 0));
            $clk = max(0, (int) (isset($r['clicks']) ? $r['clicks'] : 0));
            $ctr = $imp > 0 ? round(($clk / $imp) * 100, 4) : 0.0;
            $pos = round((float) (isset($r['avg_position']) ? $r['avg_position'] : 0), 2);
            $stmt->execute(array((string) $r['property_id'], (string) $r['metric_date'], $imp, $clk, $ctr, $pos, $now));
            $count++;
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    return $count;
}

function tkt_mkt_analytics_upsert_gsc_queries($pdo, $rows)
{
    if (!($pdo instanceof PDO) || !is_array($rows) || empty($rows)) {
        return 0;
    }
    $isMysql = tkt_mkt_analytics_is_mysql($pdo);
    $sql = $isMysql
        ? 'INSERT INTO analytics_gsc_page_queries (property_id, metric_date, page_path, query_text, impressions, clicks, ctr, avg_position)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE impressions = VALUES(impressions), clicks = VALUES(clicks), ctr = VALUES(ctr), avg_position = VALUES(avg_position)'
        : 'INSERT INTO analytics_gsc_page_queries (property_id, metric_date, page_path, query_text, impressions, clicks, ctr, avg_position)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)
           ON CONFLICT(property_id, metric_date, page_path, query_text) DO UPDATE SET
           impressions = excluded.impressions, clicks = excluded.clicks, ctr = excluded.ctr, avg_position = excluded.avg_position';
    $count = 0;
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare($sql);
        foreach ($rows as $r) {
            $imp = max(0, (int) (isset($r['impressions']) ? $r['impressions'] : 0));
            $clk = max(0, (int) (isset($r['clicks']) ? $r['clicks'] : 0));
            $ctr = $imp > 0 ? round(($clk / $imp) * 100, 4) : 0.0;
            $pos = round((float) (isset($r['avg_position']) ? $r['avg_position'] : 0), 2);
            $stmt->execute(array(
                (string) $r['property_id'],
                (string) $r['metric_date'],
                substr((string) $r['page_path'], 0, 190),
                substr((string) $r['query_text'], 0, 190),
                $imp,
                $clk,
                $ctr,
                $pos,
            ));
            $count++;
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    return $count;
}

function tkt_mkt_analytics_upsert_ga4($pdo, $overviewRows, $dimRows)
{
    if (!($pdo instanceof PDO)) {
        return 0;
    }
    $isMysql = tkt_mkt_analytics_is_mysql($pdo);
    $sqlOv = $isMysql
        ? 'INSERT INTO analytics_daily_overview (property_id, metric_date, ga4_active_users, ga4_new_users, ga4_sessions, ga4_engaged_sessions, ga4_engagement_rate, ga4_avg_duration_sec, ga4_pageviews, synced_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE ga4_active_users = VALUES(ga4_active_users), ga4_new_users = VALUES(ga4_new_users), ga4_sessions = VALUES(ga4_sessions), ga4_engaged_sessions = VALUES(ga4_engaged_sessions), ga4_engagement_rate = VALUES(ga4_engagement_rate), ga4_avg_duration_sec = VALUES(ga4_avg_duration_sec), ga4_pageviews = VALUES(ga4_pageviews), synced_at = VALUES(synced_at)'
        : 'INSERT INTO analytics_daily_overview (property_id, metric_date, ga4_active_users, ga4_new_users, ga4_sessions, ga4_engaged_sessions, ga4_engagement_rate, ga4_avg_duration_sec, ga4_pageviews, synced_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
           ON CONFLICT(property_id, metric_date) DO UPDATE SET
           ga4_active_users = excluded.ga4_active_users, ga4_new_users = excluded.ga4_new_users,
           ga4_sessions = excluded.ga4_sessions, ga4_engaged_sessions = excluded.ga4_engaged_sessions,
           ga4_engagement_rate = excluded.ga4_engagement_rate, ga4_avg_duration_sec = excluded.ga4_avg_duration_sec,
           ga4_pageviews = excluded.ga4_pageviews, synced_at = excluded.synced_at';
    $sqlDim = $isMysql
        ? 'INSERT INTO analytics_ga4_dimensions (property_id, metric_date, dim_type, dim_key, active_users, sessions, engaged_sessions, pageviews, event_count)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE active_users = VALUES(active_users), sessions = VALUES(sessions), engaged_sessions = VALUES(engaged_sessions), pageviews = VALUES(pageviews), event_count = VALUES(event_count)'
        : 'INSERT INTO analytics_ga4_dimensions (property_id, metric_date, dim_type, dim_key, active_users, sessions, engaged_sessions, pageviews, event_count)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
           ON CONFLICT(property_id, metric_date, dim_type, dim_key) DO UPDATE SET
           active_users = excluded.active_users, sessions = excluded.sessions, engaged_sessions = excluded.engaged_sessions,
           pageviews = excluded.pageviews, event_count = excluded.event_count';

    $now = date('Y-m-d H:i:s');
    $count = 0;
    $pdo->beginTransaction();
    try {
        if (!empty($overviewRows)) {
            $stmtOv = $pdo->prepare($sqlOv);
            foreach ($overviewRows as $r) {
                $sess = max(0, (int) $r['sessions']);
                $eng = max(0, (int) $r['engaged_sessions']);
                $engRate = $sess > 0 ? round(($eng / $sess) * 100, 2) : 0.0;
                $avgDur = isset($r['avg_duration_sec']) ? round((float) $r['avg_duration_sec'], 2) : 0.0;
                $stmtOv->execute(array(
                    (string) $r['property_id'],
                    (string) $r['metric_date'],
                    max(0, (int) $r['active_users']),
                    max(0, (int) $r['new_users']),
                    $sess,
                    $eng,
                    $engRate,
                    $avgDur,
                    max(0, (int) $r['pageviews']),
                    $now,
                ));
                $count++;
            }
        }
        if (!empty($dimRows)) {
            $stmtDim = $pdo->prepare($sqlDim);
            foreach ($dimRows as $d) {
                $stmtDim->execute(array(
                    (string) $d['property_id'],
                    (string) $d['metric_date'],
                    substr((string) $d['dim_type'], 0, 32),
                    substr((string) $d['dim_key'], 0, 190),
                    max(0, (int) (isset($d['active_users']) ? $d['active_users'] : 0)),
                    max(0, (int) (isset($d['sessions']) ? $d['sessions'] : 0)),
                    max(0, (int) (isset($d['engaged_sessions']) ? $d['engaged_sessions'] : 0)),
                    max(0, (int) (isset($d['pageviews']) ? $d['pageviews'] : 0)),
                    max(0, (int) (isset($d['event_count']) ? $d['event_count'] : 0)),
                ));
                $count++;
            }
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    return $count;
}

function tkt_mkt_analytics_pct_delta($cur, $prev)
{
    $c = (float) $cur;
    $p = (float) $prev;
    if ($p <= 0.0) {
        return $c > 0.0 ? 100.0 : 0.0;
    }
    return round((($c - $p) / $p) * 100, 1);
}

function tkt_mkt_analytics_in_placeholders($arr)
{
    return implode(',', array_fill(0, count($arr), '?'));
}

function tkt_mkt_analytics_period_totals($pdo, $targetProps, $startDate, $endDate)
{
    $ph = tkt_mkt_analytics_in_placeholders($targetProps);
    $sql = "SELECT
                COALESCE(SUM(gsc_impressions), 0) AS gsc_impressions,
                COALESCE(SUM(gsc_clicks), 0) AS gsc_clicks,
                COALESCE(SUM(gsc_avg_position * gsc_impressions), 0) AS gsc_pos_weighted,
                COALESCE(SUM(ga4_active_users), 0) AS ga4_active_users,
                COALESCE(SUM(ga4_new_users), 0) AS ga4_new_users,
                COALESCE(SUM(ga4_sessions), 0) AS ga4_sessions,
                COALESCE(SUM(ga4_engaged_sessions), 0) AS ga4_engaged_sessions,
                COALESCE(SUM(ga4_avg_duration_sec * ga4_sessions), 0) AS ga4_dur_weighted,
                COALESCE(SUM(ga4_pageviews), 0) AS ga4_pageviews,
                COALESCE(SUM(fp_conversions), 0) AS fp_conversions
            FROM analytics_daily_overview
            WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?";
    $params = array_merge($targetProps, array($startDate, $endDate));
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        $row = array();
    }
    $imp = (int) (isset($row['gsc_impressions']) ? $row['gsc_impressions'] : 0);
    $clk = (int) (isset($row['gsc_clicks']) ? $row['gsc_clicks'] : 0);
    $sess = (int) (isset($row['ga4_sessions']) ? $row['ga4_sessions'] : 0);
    $eng = (int) (isset($row['ga4_engaged_sessions']) ? $row['ga4_engaged_sessions'] : 0);
    return array(
        'gsc_impressions'      => $imp,
        'gsc_clicks'           => $clk,
        'gsc_ctr'              => $imp > 0 ? round(($clk / $imp) * 100, 2) : 0.0,
        'gsc_avg_position'     => $imp > 0 ? round(((float) $row['gsc_pos_weighted']) / $imp, 1) : 0.0,
        'ga4_active_users'     => (int) (isset($row['ga4_active_users']) ? $row['ga4_active_users'] : 0),
        'ga4_new_users'        => (int) (isset($row['ga4_new_users']) ? $row['ga4_new_users'] : 0),
        'ga4_sessions'         => $sess,
        'ga4_engaged_sessions' => $eng,
        'ga4_engagement_rate'  => $sess > 0 ? round(($eng / $sess) * 100, 1) : 0.0,
        'ga4_avg_duration_sec' => $sess > 0 ? round(((float) $row['ga4_dur_weighted']) / $sess, 1) : 0.0,
        'ga4_pageviews'        => (int) (isset($row['ga4_pageviews']) ? $row['ga4_pageviews'] : 0),
        'fp_conversions'       => (int) (isset($row['fp_conversions']) ? $row['fp_conversions'] : 0),
    );
}

function tkt_mkt_analytics_query_dashboard($pdo, $targetProps, $startDate, $endDate, $comparePrev = true, $options = array())
{
    if (!($pdo instanceof PDO) || empty($targetProps)) {
        return array('ok' => false, 'error' => 'Database analitik belum tersedia.');
    }

    tkt_mkt_fp_drain_root_queue($pdo);

    $today = date('Y-m-d');
    $end = tkt_mkt_analytics_sanitize_date($endDate, $today);
    $start = tkt_mkt_analytics_sanitize_date($startDate, date('Y-m-d', strtotime($end . ' -27 days')));
    if ($start > $end) {
        $tmp = $start;
        $start = $end;
        $end = $tmp;
    }

    $daysSpan = max(1, (int) round((strtotime($end) - strtotime($start)) / 86400) + 1);
    if ($daysSpan > 366) {
        $start = date('Y-m-d', strtotime($end . ' -365 days'));
        $daysSpan = 366;
    }

    $prevEnd = date('Y-m-d', strtotime($start . ' -1 day'));
    $prevStart = date('Y-m-d', strtotime($prevEnd . ' -' . ($daysSpan - 1) . ' days'));

    $cur = tkt_mkt_analytics_period_totals($pdo, $targetProps, $start, $end);
    $prev = $comparePrev ? tkt_mkt_analytics_period_totals($pdo, $targetProps, $prevStart, $prevEnd) : $cur;

    $deltas = array(
        'gsc_impressions'     => tkt_mkt_analytics_pct_delta($cur['gsc_impressions'], $prev['gsc_impressions']),
        'gsc_clicks'          => tkt_mkt_analytics_pct_delta($cur['gsc_clicks'], $prev['gsc_clicks']),
        'gsc_ctr'             => round($cur['gsc_ctr'] - $prev['gsc_ctr'], 2),
        'gsc_avg_position'    => round($prev['gsc_avg_position'] - $cur['gsc_avg_position'], 1), // positive = rank improved
        'ga4_active_users'    => tkt_mkt_analytics_pct_delta($cur['ga4_active_users'], $prev['ga4_active_users']),
        'ga4_sessions'        => tkt_mkt_analytics_pct_delta($cur['ga4_sessions'], $prev['ga4_sessions']),
        'ga4_engagement_rate' => round($cur['ga4_engagement_rate'] - $prev['ga4_engagement_rate'], 1),
        'ga4_pageviews'       => tkt_mkt_analytics_pct_delta($cur['ga4_pageviews'], $prev['ga4_pageviews']),
        'fp_conversions'      => tkt_mkt_analytics_pct_delta($cur['fp_conversions'], $prev['fp_conversions']),
    );

    $ph = tkt_mkt_analytics_in_placeholders($targetProps);
    $paramsRange = array_merge($targetProps, array($start, $end));

    // Daily series
    $stmtSeries = $pdo->prepare(
        "SELECT metric_date,
                COALESCE(SUM(gsc_impressions), 0) AS gsc_impressions,
                COALESCE(SUM(gsc_clicks), 0) AS gsc_clicks,
                COALESCE(SUM(ga4_active_users), 0) AS ga4_active_users,
                COALESCE(SUM(ga4_sessions), 0) AS ga4_sessions,
                COALESCE(SUM(ga4_pageviews), 0) AS ga4_pageviews,
                COALESCE(SUM(fp_conversions), 0) AS fp_conversions
         FROM analytics_daily_overview
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY metric_date
         ORDER BY metric_date ASC"
    );
    $stmtSeries->execute($paramsRange);
    $seriesRows = $stmtSeries->fetchAll();
    $seriesMap = array();
    foreach ($seriesRows as $sr) {
        $seriesMap[$sr['metric_date']] = $sr;
    }
    $series = array();
    for ($i = 0; $i < $daysSpan; $i++) {
        $dKey = date('Y-m-d', strtotime($start . ' +' . $i . ' days'));
        if (isset($seriesMap[$dKey])) {
            $r = $seriesMap[$dKey];
            $series[] = array(
                'date'             => $dKey,
                'gsc_impressions'  => (int) $r['gsc_impressions'],
                'gsc_clicks'       => (int) $r['gsc_clicks'],
                'ga4_active_users' => (int) $r['ga4_active_users'],
                'ga4_sessions'     => (int) $r['ga4_sessions'],
                'ga4_pageviews'    => (int) $r['ga4_pageviews'],
                'fp_conversions'   => (int) $r['fp_conversions'],
            );
        } else {
            $series[] = array(
                'date'             => $dKey,
                'gsc_impressions'  => 0,
                'gsc_clicks'       => 0,
                'ga4_active_users' => 0,
                'ga4_sessions'     => 0,
                'ga4_pageviews'    => 0,
                'fp_conversions'   => 0,
            );
        }
    }

    // SEO Revision Pin Annotations inside date range
    $stmtAnn = $pdo->prepare(
        "SELECT id, property_id, page_key, action_type, note, actor_username, SUBSTR(created_at, 1, 10) AS change_date, created_at
         FROM seo_revisions
         WHERE property_id IN ({$ph}) AND action_type IN ('publish', 'rollback', 'experiment_start')
           AND SUBSTR(created_at, 1, 10) >= ? AND SUBSTR(created_at, 1, 10) <= ?
         ORDER BY created_at DESC LIMIT 40"
    );
    $stmtAnn->execute($paramsRange);
    $annotations = $stmtAnn->fetchAll();

    // Breakdown per subfolder
    $stmtProp = $pdo->prepare(
        "SELECT property_id,
                COALESCE(SUM(gsc_impressions), 0) AS gsc_impressions,
                COALESCE(SUM(gsc_clicks), 0) AS gsc_clicks,
                COALESCE(SUM(gsc_avg_position * gsc_impressions), 0) AS gsc_pos_weighted,
                COALESCE(SUM(ga4_active_users), 0) AS ga4_active_users,
                COALESCE(SUM(ga4_sessions), 0) AS ga4_sessions,
                COALESCE(SUM(ga4_engaged_sessions), 0) AS ga4_engaged_sessions,
                COALESCE(SUM(ga4_pageviews), 0) AS ga4_pageviews,
                COALESCE(SUM(fp_conversions), 0) AS fp_conversions
         FROM analytics_daily_overview
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY property_id"
    );
    $stmtProp->execute($paramsRange);
    $propMap = array();
    foreach ($stmtProp->fetchAll() as $pr) {
        $propMap[$pr['property_id']] = $pr;
    }
    $catalog = tkt_mkt_scope_catalog();
    $propertyBreakdown = array();
    foreach ($targetProps as $pid) {
        $pr = isset($propMap[$pid]) ? $propMap[$pid] : array();
        $imp = (int) (isset($pr['gsc_impressions']) ? $pr['gsc_impressions'] : 0);
        $clk = (int) (isset($pr['gsc_clicks']) ? $pr['gsc_clicks'] : 0);
        $sess = (int) (isset($pr['ga4_sessions']) ? $pr['ga4_sessions'] : 0);
        $eng = (int) (isset($pr['ga4_engaged_sessions']) ? $pr['ga4_engaged_sessions'] : 0);
        $propertyBreakdown[] = array(
            'property_id'      => $pid,
            'label'            => isset($catalog[$pid]) ? $catalog[$pid]['short_label'] : $pid,
            'path_prefix'      => isset($catalog[$pid]) ? $catalog[$pid]['path_prefix'] : '/',
            'gsc_impressions'  => $imp,
            'gsc_clicks'       => $clk,
            'gsc_ctr'          => $imp > 0 ? round(($clk / $imp) * 100, 2) : 0.0,
            'gsc_avg_position' => $imp > 0 ? round(((float) $pr['gsc_pos_weighted']) / $imp, 1) : 0.0,
            'ga4_active_users' => (int) (isset($pr['ga4_active_users']) ? $pr['ga4_active_users'] : 0),
            'ga4_sessions'     => $sess,
            'ga4_eng_rate'     => $sess > 0 ? round(($eng / $sess) * 100, 1) : 0.0,
            'ga4_pageviews'    => (int) (isset($pr['ga4_pageviews']) ? $pr['ga4_pageviews'] : 0),
            'fp_conversions'   => (int) (isset($pr['fp_conversions']) ? $pr['fp_conversions'] : 0),
        );
    }

    // Top GSC keywords + flags (striking_distance, low_ctr, rising, cannibalized)
    $stmtKw = $pdo->prepare(
        "SELECT property_id, query_text, page_path,
                COALESCE(SUM(impressions), 0) AS impressions,
                COALESCE(SUM(clicks), 0) AS clicks,
                COALESCE(SUM(avg_position * impressions), 0) AS pos_weighted
         FROM analytics_gsc_page_queries
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY property_id, query_text, page_path
         ORDER BY impressions DESC
         LIMIT 250"
    );
    $stmtKw->execute($paramsRange);
    $kwRaw = $stmtKw->fetchAll();

    // Detect cannibalization (same query ranking on >1 distinct page_path)
    $queryPages = array();
    foreach ($kwRaw as $kr) {
        $qk = strtolower(trim((string) $kr['query_text']));
        if (!isset($queryPages[$qk])) {
            $queryPages[$qk] = array();
        }
        $queryPages[$qk][$kr['page_path']] = true;
    }

    // Rising check: last 7d vs previous 7d inside range
    $r7Start = date('Y-m-d', strtotime($end . ' -6 days'));
    $p7End = date('Y-m-d', strtotime($r7Start . ' -1 day'));
    $p7Start = date('Y-m-d', strtotime($p7End . ' -6 days'));
    $stmtRise = $pdo->prepare(
        "SELECT query_text,
                COALESCE(SUM(CASE WHEN metric_date >= ? AND metric_date <= ? THEN impressions ELSE 0 END), 0) AS imp_r7,
                COALESCE(SUM(CASE WHEN metric_date >= ? AND metric_date <= ? THEN impressions ELSE 0 END), 0) AS imp_p7
         FROM analytics_gsc_page_queries
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY query_text"
    );
    $stmtRise->execute(array_merge(array($r7Start, $end, $p7Start, $p7End), $targetProps, array($p7Start, $end)));
    $riseMap = array();
    foreach ($stmtRise->fetchAll() as $rr) {
        $r7 = (int) $rr['imp_r7'];
        $p7 = (int) $rr['imp_p7'];
        if ($r7 >= 10 && (($p7 === 0 && $r7 >= 20) || ($p7 > 0 && $r7 >= ($p7 * 1.5)))) {
            $riseMap[strtolower(trim((string) $rr['query_text']))] = true;
        }
    }

    $topKeywords = array();
    foreach ($kwRaw as $kr) {
        $imp = (int) $kr['impressions'];
        $clk = (int) $kr['clicks'];
        $ctr = $imp > 0 ? round(($clk / $imp) * 100, 2) : 0.0;
        $pos = $imp > 0 ? round(((float) $kr['pos_weighted']) / $imp, 1) : 0.0;
        $qk = strtolower(trim((string) $kr['query_text']));
        $expectedCtr = tkt_mkt_analytics_expected_ctr($pos);
        $flags = array();
        if ($pos >= 4.0 && $pos <= 20.0 && $imp >= 20) {
            $flags[] = 'striking_distance';
        }
        if ($imp >= 30 && $ctr < $expectedCtr) {
            $flags[] = 'low_ctr';
        }
        if (!empty($riseMap[$qk])) {
            $flags[] = 'rising';
        }
        if (isset($queryPages[$qk]) && count($queryPages[$qk]) > 1) {
            $flags[] = 'cannibalized';
        }
        $topKeywords[] = array(
            'property_id'  => $kr['property_id'],
            'query_text'   => $kr['query_text'],
            'page_path'    => $kr['page_path'],
            'impressions'  => $imp,
            'clicks'       => $clk,
            'ctr'          => $ctr,
            'avg_position' => $pos,
            'expected_ctr' => $expectedCtr,
            'flags'        => $flags,
        );
    }

    // Top pages (merged GSC + GA4 page_path)
    $stmtPagesGsc = $pdo->prepare(
        "SELECT property_id, page_path,
                COALESCE(SUM(impressions), 0) AS gsc_impressions,
                COALESCE(SUM(clicks), 0) AS gsc_clicks,
                COALESCE(SUM(avg_position * impressions), 0) AS pos_weighted
         FROM analytics_gsc_page_queries
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY property_id, page_path"
    );
    $stmtPagesGsc->execute($paramsRange);
    $pagesMerged = array();
    foreach ($stmtPagesGsc->fetchAll() as $pg) {
        $mk = $pg['property_id'] . '|' . $pg['page_path'];
        $imp = (int) $pg['gsc_impressions'];
        $clk = (int) $pg['gsc_clicks'];
        $pagesMerged[$mk] = array(
            'property_id'      => $pg['property_id'],
            'page_path'        => $pg['page_path'],
            'gsc_impressions'  => $imp,
            'gsc_clicks'       => $clk,
            'gsc_ctr'          => $imp > 0 ? round(($clk / $imp) * 100, 2) : 0.0,
            'gsc_avg_position' => $imp > 0 ? round(((float) $pg['pos_weighted']) / $imp, 1) : 0.0,
            'ga4_active_users' => 0,
            'ga4_pageviews'    => 0,
        );
    }

    $stmtPagesGa4 = $pdo->prepare(
        "SELECT property_id, dim_key AS page_path,
                COALESCE(SUM(active_users), 0) AS active_users,
                COALESCE(SUM(sessions), 0) AS sessions,
                COALESCE(SUM(engaged_sessions), 0) AS engaged_sessions,
                COALESCE(SUM(pageviews), 0) AS pageviews
         FROM analytics_ga4_dimensions
         WHERE property_id IN ({$ph}) AND dim_type = 'page_path' AND metric_date >= ? AND metric_date <= ?
         GROUP BY property_id, dim_key"
    );
    $stmtPagesGa4->execute($paramsRange);
    foreach ($stmtPagesGa4->fetchAll() as $pg4) {
        $mk = $pg4['property_id'] . '|' . $pg4['page_path'];
        if (!isset($pagesMerged[$mk])) {
            $pagesMerged[$mk] = array(
                'property_id'          => $pg4['property_id'],
                'page_path'            => $pg4['page_path'],
                'gsc_impressions'      => 0,
                'gsc_clicks'           => 0,
                'gsc_ctr'              => 0.0,
                'gsc_avg_position'     => 0.0,
                'ga4_active_users'     => 0,
                'ga4_sessions'         => 0,
                'ga4_engaged_sessions' => 0,
                'ga4_pageviews'        => 0,
            );
        }
        $pagesMerged[$mk]['ga4_active_users'] = (int) $pg4['active_users'];
        $pagesMerged[$mk]['ga4_sessions'] = (int) $pg4['sessions'];
        $pagesMerged[$mk]['ga4_engaged_sessions'] = (int) $pg4['engaged_sessions'];
        $pagesMerged[$mk]['ga4_pageviews'] = (int) $pg4['pageviews'];
    }
    $topPages = array_values($pagesMerged);
    usort($topPages, function ($a, $b) {
        $scoreA = ($a['gsc_clicks'] * 10) + $a['ga4_pageviews'] + ($a['gsc_impressions'] * 0.1);
        $scoreB = ($b['gsc_clicks'] * 10) + $b['ga4_pageviews'] + ($b['gsc_impressions'] * 0.1);
        if ($scoreA === $scoreB) {
            return 0;
        }
        return ($scoreA > $scoreB) ? -1 : 1;
    });
    if (count($topPages) > 100) {
        $topPages = array_slice($topPages, 0, 100);
    }

    $fetchDim = function ($dimType, $limit) use ($pdo, $ph, $targetProps, $start, $end) {
        $stmt = $pdo->prepare(
            "SELECT dim_key,
                    COALESCE(SUM(active_users), 0) AS active_users,
                    COALESCE(SUM(sessions), 0) AS sessions,
                    COALESCE(SUM(engaged_sessions), 0) AS engaged_sessions,
                    COALESCE(SUM(pageviews), 0) AS pageviews
             FROM analytics_ga4_dimensions
             WHERE property_id IN ({$ph}) AND dim_type = ? AND metric_date >= ? AND metric_date <= ?
             GROUP BY dim_key
             ORDER BY sessions DESC, active_users DESC
             LIMIT " . (int) $limit
        );
        $stmt->execute(array_merge($targetProps, array($dimType, $start, $end)));
        return $stmt->fetchAll();
    };

    // First-party conversion breakdown
    $stmtFp = $pdo->prepare(
        "SELECT property_id, event_key, COALESCE(SUM(hit_count), 0) AS total_hits
         FROM analytics_fp_events_daily
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY property_id, event_key
         ORDER BY total_hits DESC"
    );
    $stmtFp->execute($paramsRange);
    $conversions = $stmtFp->fetchAll();

    // Sync runs status
    $stmtSync = $pdo->query('SELECT source_type, property_id, status, rows_upserted, message, duration_ms, executed_at FROM analytics_sync_runs ORDER BY id DESC LIMIT 12');
    $syncRuns = $stmtSync ? $stmtSync->fetchAll() : array();

    $result = array(
        'ok'                 => true,
        'period'             => array(
            'start'      => $start,
            'end'        => $end,
            'prev_start' => $prevStart,
            'prev_end'   => $prevEnd,
            'days'       => $daysSpan,
        ),
        'properties'         => $targetProps,
        'kpis'               => $cur,
        'prev_kpis'          => $prev,
        'deltas'             => $deltas,
        'series'             => $series,
        'seo_annotations'    => $annotations,
        'property_breakdown' => $propertyBreakdown,
        'top_keywords'       => $topKeywords,
        'top_pages'          => $topPages,
        'channels'           => $fetchDim('channel', 10),
        'sources'            => $fetchDim('source_medium', 12),
        'devices'            => $fetchDim('device', 6),
        'cities'             => $fetchDim('city', 12),
        'conversions'        => $conversions,
        'sync_runs'          => $syncRuns,
        'driver'             => tkt_mkt_analytics_is_mysql($pdo) ? 'mysql' : 'sqlite3',
    );

    $opts = is_array($options) ? $options : array();
    if (function_exists('tkt_tas_build_dashboard_payload')) {
        $tasPayload = tkt_tas_build_dashboard_payload($pdo, $targetProps, $start, $end, $prevStart, $prevEnd, $cur, $prev, $result['series']);
        $result['tas'] = $tasPayload;
        if (!empty($tasPayload['by_property']) && is_array($result['property_breakdown'])) {
            foreach ($result['property_breakdown'] as $pIdx => $pbRow) {
                $pKey = $pbRow['property_id'];
                if (isset($tasPayload['by_property'][$pKey])) {
                    $tp = $tasPayload['by_property'][$pKey];
                    $result['property_breakdown'][$pIdx]['tas_unique_visitors'] = (int) $tp['unique_visitors'];
                    $result['property_breakdown'][$pIdx]['tas_sessions'] = (int) $tp['sessions'];
                    $result['property_breakdown'][$pIdx]['tas_adblock_recovery_pct'] = (float) $tp['adblock_recovery_pct'];
                    $result['property_breakdown'][$pIdx]['tas_avg_aat_sec'] = (float) $tp['avg_aat_sec'];
                    $result['property_breakdown'][$pIdx]['tas_avg_qei'] = (float) $tp['avg_qei'];
                    $result['property_breakdown'][$pIdx]['tas_north_star'] = $tp['north_star'];
                } else {
                    $result['property_breakdown'][$pIdx]['tas_unique_visitors'] = 0;
                    $result['property_breakdown'][$pIdx]['tas_sessions'] = 0;
                    $result['property_breakdown'][$pIdx]['tas_adblock_recovery_pct'] = 0.0;
                    $result['property_breakdown'][$pIdx]['tas_avg_aat_sec'] = 0.0;
                    $result['property_breakdown'][$pIdx]['tas_avg_qei'] = 0.0;
                    $result['property_breakdown'][$pIdx]['tas_north_star'] = null;
                }
            }
        }
    }
    if (empty($opts['skip_di']) && function_exists('tkt_mkt_decision_intelligence_build')) {
        $result['decision_intelligence'] = tkt_mkt_decision_intelligence_build($pdo, $result, $targetProps, $opts);
    }

    return $result;
}

function tkt_mkt_analytics_expected_ctr($avgPosition)
{
    $pos = (float) $avgPosition;
    if ($pos <= 1.5) return 28.0;
    if ($pos <= 2.5) return 15.0;
    if ($pos <= 3.5) return 10.0;
    if ($pos <= 5.0) return 6.5;
    if ($pos <= 8.0) return 4.0;
    if ($pos <= 12.0) return 2.5;
    if ($pos <= 20.0) return 1.5;
    return 0.8;
}
