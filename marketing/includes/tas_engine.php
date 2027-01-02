<?php
/**
 * TeknoAnalyticSystem (TAS) v10.0 — Stage 3 Batch Rollup & Proprietary Algorithm Engine
 *
 * Implements 6 Deterministic White-Box Analytics Engines + 5 Zone-Adaptive North-Star KPIs:
 *  1) Cookieless Daily Reach & Passive AdBlocker Blind-Spot Recovery (R_shield)
 *  2) Human Authenticity Score (HAS 0-100) & 3-Bucket Traffic Purity (+ AI/Search Bot Radar)
 *  3) Active Attention Time (AAT), Consumption Class (Deep / Skimmer / Bounce), & QEI (0-100)
 *  4) Zero-Recording UX Friction Telemetry (Rage-Click & Dead-Click Rate + Element Target)
 *  5) Cross-Subfolder Ecosystem Halo Matrix & Attention-Weighted Multi-Touch Attribution
 *  6) Side-by-Side TeknoAnalyticSystem vs GA4 Variance Reconciliation Proof
 *
 * Security Controls (SECURITY.md Section 10 / TB-11 / SEC-V10-01..06):
 *  - Atomic file rotation (.jsonl -> .proc) before SQLite batch transaction (zero lost events).
 *  - Strict prepared statements (PDO::ATTR_EMULATE_PREPARES => false), zero PII stored/returned.
 *  - Strict 2D RBAC scope isolation (both live_5m and cross_zone_flows require allowed scopes).
 *  - Strictly compatible with PHP 7.2.34 - PHP 8.3.37 (zero PHP 8.0/8.4/8.5-only syntax).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_tas_buffer_dir()
{
    $dir = dirname(__DIR__) . '/data/tas_buffer';
    if (function_exists('tkt_mkt_ensure_deny_htaccess')) {
        tkt_mkt_ensure_deny_htaccess($dir);
    } elseif (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function tkt_tas_target_duration_for_zone($propertyId)
{
    $map = array(
        'company_profile' => 45,
        'teknotools'      => 60,
        'teknotaxai'      => 60,
        'teknoresearch'   => 90,
        'teknogame'       => 120,
    );
    return isset($map[$propertyId]) ? (int) $map[$propertyId] : 60;
}

function tkt_tas_compute_session_scores($row)
{
    $botFamily = isset($row['bot_family']) ? trim((string) $row['bot_family']) : '';
    $kinMoves = isset($row['kin_moves']) ? max(0, (int) $row['kin_moves']) : 0;
    $visSeen = !empty($row['vis_seen']) ? 1 : 0;
    $geomOk = !empty($row['geom_ok']) ? 1 : 0;
    $hdrOk = !empty($row['hdr_ok']) ? 1 : 0;
    $webdriver = !empty($row['webdriver']) ? 1 : 0;
    $burstFlag = !empty($row['burst_flag']) ? 1 : 0;
    $aatSec = isset($row['aat_sec']) ? max(0, (int) $row['aat_sec']) : 0;
    $pageviews = isset($row['pageviews']) ? max(1, (int) $row['pageviews']) : 1;
    $scrollMax = isset($row['scroll_max']) ? max(0, min(100, (int) $row['scroll_max'])) : 0;
    $scrollFast = !empty($row['scroll_fast']) ? 1 : 0;
    $utilityActions = isset($row['utility_actions']) ? max(0, (int) $row['utility_actions']) : 0;
    $utilityKeysStr = isset($row['utility_keys']) ? (string) $row['utility_keys'] : '';
    $propId = isset($row['property_id']) ? (string) $row['property_id'] : 'company_profile';
    $entryPath = isset($row['entry_path']) ? strtolower((string) $row['entry_path']) : '/';
    $lastPath = isset($row['last_path']) ? strtolower((string) $row['last_path']) : '/';
    $isWorkHours = !empty($row['is_work_hours']) ? 1 : 0;
    $svcPages = isset($row['service_pages']) ? max(0, (int) $row['service_pages']) : 0;

    // 1. Human Authenticity Score (HAS 0-100)
    $kinScore = ($kinMoves >= 3) ? 35 : (($kinMoves >= 1 || $utilityActions > 0) ? 24 : 0);
    $visScore = $visSeen ? 22 : 0;
    $geomScore = $geomOk ? 18 : 0;
    $dwellRatio = min(1.0, ($aatSec / 4.0) + ($pageviews > 1 ? 0.6 : 0.0));
    $dwellScore = (int) round($dwellRatio * 15.0);
    $hdrScore = $hdrOk ? 10 : 0;
    $penalty = ($webdriver ? 65 : 0) + ($burstFlag ? 45 : 0);
    $hasScore = max(0, min(100, $kinScore + $visScore + $geomScore + $dwellScore + $hdrScore - $penalty));

    if ($botFamily !== '') {
        $bucket = 'search_ai_bot';
    } elseif ($hasScore >= 55) {
        $bucket = 'verified_human';
    } else {
        $bucket = 'suspected_bot';
    }

    // 2. Consumption Class & Quality Engagement Index (QEI 0-100)
    $targetSec = tkt_tas_target_duration_for_zone($propId);
    if ($utilityActions > 0 || $pageviews >= 2 || $aatSec >= 35 || ($aatSec >= 15 && $scrollMax >= 45 && !($scrollFast && $aatSec < 8))) {
        $consClass = 'deep_engaged';
    } elseif ($aatSec < 5 && $scrollMax <= 30 && $utilityActions === 0) {
        $consClass = 'hard_bounce';
    } else {
        $consClass = 'skimmer';
    }

    $attPart = 0.45 * min(100.0, ($aatSec / max(1.0, (float) $targetSec)) * 100.0);
    $scrPart = 0.30 * (float) $scrollMax;
    $actPart = 0.25 * min(100.0, (float) (($utilityActions * 60) + ($pageviews > 1 ? 40 : 0)));
    $qeiScore = (int) round(max(0.0, min(100.0, $attPart + $scrPart + $actPart)));

    // 3. Zone-Adaptive North-Star Score per session
    $hasKey = function ($needle) use ($utilityKeysStr) {
        return $utilityKeysStr !== '' && strpos('|' . $utilityKeysStr . '|', '|' . $needle . '|') !== false;
    };

    $northStarVal = 0;
    if ($propId === 'company_profile') {
        // B2B Buying-Intent Score (BIS 0-100)
        $bis = 0;
        if ($isWorkHours) {
            $bis += 25;
        }
        if ($svcPages >= 2 || $pageviews >= 3) {
            $bis += 25;
        } elseif ($svcPages === 1 || $pageviews === 2) {
            $bis += 15;
        }
        if (strpos($entryPath, 'kalkulator-boq') !== false || strpos($lastPath, 'kalkulator-boq') !== false
            || strpos($entryPath, 'kontak') !== false || strpos($lastPath, 'kontak') !== false
            || $hasKey('boq_calculated')) {
            $bis += 30;
        }
        if ($hasKey('b2b_contact_cta') || $hasKey('survey_booking')) {
            $bis += 20;
        }
        $northStarVal = min(100, $bis);
    } elseif ($propId === 'teknotools') {
        $northStarVal = ($hasKey('tool_executed') || $utilityActions > 0) ? 1 : 0;
    } elseif ($propId === 'teknogame') {
        $inPlay = (strpos($entryPath, '/games/play/') === 0 || strpos($lastPath, '/games/play/') === 0);
        $northStarVal = ($hasKey('game_active_play') || ($inPlay && $aatSec >= 20)) ? 1 : 0;
    } elseif ($propId === 'teknoresearch') {
        $northStarVal = ($hasKey('paper_deep_read') || $hasKey('paper_pdf_download') || $hasKey('citation_copied') || ($aatSec >= 45 && $scrollMax >= 70)) ? 1 : 0;
    } elseif ($propId === 'teknotaxai') {
        $northStarVal = ($hasKey('tax_sim_completed') || $hasKey('tax_planner_query') || $utilityActions > 0) ? 1 : 0;
    }

    return array(
        'has_score'         => $hasScore,
        'traffic_bucket'    => $bucket,
        'consumption_class' => $consClass,
        'qei_score'         => $qeiScore,
        'north_star_val'    => $northStarVal,
    );
}

function tkt_tas_is_specialty_subpage($propId, $path)
{
    $p = strtolower((string) $path);
    if ($propId === 'company_profile') {
        return (strpos($p, '/jasa-') === 0 || strpos($p, 'kalkulator-boq') !== false);
    }
    if ($propId === 'teknogame') {
        return strpos($p, '/games/play/') === 0;
    }
    if ($propId === 'teknotools') {
        return (preg_match('#^/teknotools/(?:id|en)/[a-z0-9\-]+/?$#', $p) === 1
            && preg_match('#/(?:tentang|about|kebijakan-privasi|privacy-policy|syarat-ketentuan|terms|kontak|contact|harga|pricing|masuk|login|daftar|register|request-tool)/?$#', $p) !== 1);
    }
    if ($propId === 'teknoresearch') {
        return strpos($p, '/papers/') !== false;
    }
    if ($propId === 'teknotaxai') {
        return (strpos($p, '/simulators/') !== false || strpos($p, '/planner') !== false);
    }
    return false;
}

/**
 * Drain pending JSONL shards from marketing/data/tas_buffer/ into analytics_hub.sqlite3.
 * Safe for concurrent execution via tas_rollup.lock & atomic .proc file rotation.
 */
function tkt_tas_drain_buffer($pdo, $maxShards = 12)
{
    if (!($pdo instanceof PDO)) {
        return array('ok' => false, 'drained_lines' => 0, 'reason' => 'no_pdo');
    }
    $bufDir = tkt_tas_buffer_dir();
    $lockPath = function_exists('tkt_mkt_lock_path')
        ? tkt_mkt_lock_path('tas_rollup')
        : (dirname(__DIR__) . '/data/tas_rollup.lock');

    $lockFp = @fopen($lockPath, 'c+');
    if (!$lockFp || !@flock($lockFp, LOCK_EX | LOCK_NB)) {
        if ($lockFp) {
            @fclose($lockFp);
        }
        return array('ok' => true, 'drained_lines' => 0, 'reason' => 'locked');
    }

    $drainedLines = 0;
    $touchedPropDates = array();
    $touchedDates = array();

    try {
        // 1. Rotate active events_*.jsonl -> draining_*.proc atomically
        $shards = glob($bufDir . '/events_*.jsonl');
        if (is_array($shards)) {
            sort($shards);
            $countRotated = 0;
            foreach ($shards as $sf) {
                if ($countRotated >= (int) $maxShards) {
                    break;
                }
                if (!is_file($sf)) {
                    continue;
                }
                $procName = $bufDir . '/draining_' . basename($sf, '.jsonl') . '_' . substr(md5(uniqid('', true)), 0, 8) . '.proc';
                if (@rename($sf, $procName)) {
                    $countRotated++;
                }
            }
        }

        $procFiles = glob($bufDir . '/draining_*.proc');
        if (!is_array($procFiles) || empty($procFiles)) {
            tkt_tas_prune_stale_ratelimits($bufDir);
            return array('ok' => true, 'drained_lines' => 0, 'reason' => 'empty');
        }
        sort($procFiles);

        // 2. Parse & pre-aggregate events in PHP memory before opening 1 SQLite transaction
        $sessBatches = array();
        $pageBatches = array();
        $botBatches = array();

        foreach ($procFiles as $pf) {
            $fh = @fopen($pf, 'r');
            if (!$fh) {
                continue;
            }
            while (($line = fgets($fh)) !== false) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $ev = json_decode($line, true);
                if (!is_array($ev) || empty($ev['dt']) || empty($ev['pr']) || empty($ev['vh']) || empty($ev['sh'])) {
                    continue;
                }
                $dt = preg_replace('/[^0-9\-]/', '', (string) $ev['dt']);
                $pr = (string) $ev['pr'];
                if (!in_array($pr, array('company_profile', 'teknogame', 'teknotools', 'teknoresearch', 'teknotaxai'), true)) {
                    continue;
                }
                if (strlen($dt) !== 10) {
                    continue;
                }
                $drainedLines++;
                $touchedPropDates[$dt . '|' . $pr] = array($dt, $pr);
                $touchedDates[$dt] = true;

                $vh = substr(preg_replace('/[^a-f0-9]/', '', (string) $ev['vh']), 0, 24);
                $sh = substr(preg_replace('/[^a-f0-9]/', '', (string) $ev['sh']), 0, 20);
                $path = isset($ev['p']) ? substr((string) $ev['p'], 0, 180) : '/';
                $ts = isset($ev['ts']) ? (int) $ev['ts'] : time();
                $evType = isset($ev['ev']) ? (string) $ev['ev'] : 'pulse';
                $bf = isset($ev['bf']) ? trim((string) $ev['bf']) : '';

                if ($bf !== '') {
                    $bk = $dt . '|' . $pr . '|' . $bf;
                    $botBatches[$bk] = isset($botBatches[$bk]) ? ($botBatches[$bk] + 1) : 1;
                }

                $sk = $dt . '|' . $pr . '|' . $sh;
                if (!isset($sessBatches[$sk])) {
                    $sessBatches[$sk] = array(
                        'metric_date'       => $dt,
                        'property_id'       => $pr,
                        'session_hash'      => $sh,
                        'visitor_hash'      => $vh,
                        'first_ts'          => $ts,
                        'last_ts'           => $ts,
                        'entry_path'        => $path,
                        'last_path'         => $path,
                        'pageviews_add'     => 0,
                        'aat_add'           => 0,
                        'scroll_max'        => 0,
                        'scroll_fast'       => 0,
                        'kin_add'           => 0,
                        'vis_seen'          => 0,
                        'geom_ok'           => 0,
                        'hdr_ok'            => 0,
                        'webdriver'         => 0,
                        'burst_flag'        => 0,
                        'bot_family'        => $bf,
                        'ga_blocked'        => -1,
                        'rage_add'          => 0,
                        'dead_add'          => 0,
                        'utility_add'       => 0,
                        'utility_keys'      => array(),
                        'service_pages_add' => 0,
                        'is_work_hours'     => !empty($ev['wh']) ? 1 : 0,
                        'channel'           => isset($ev['ch']) ? (string) $ev['ch'] : 'Direct',
                        'device_class'      => isset($ev['dv']) ? (string) $ev['dv'] : 'Desktop',
                        'os_family'         => isset($ev['os']) ? (string) $ev['os'] : 'Other',
                        'browser_family'    => isset($ev['br']) ? (string) $ev['br'] : 'Other',
                        'ref_internal_prop' => isset($ev['rp']) ? (string) $ev['rp'] : '',
                    );
                }

                $sb = &$sessBatches[$sk];
                if ($ts < $sb['first_ts']) {
                    $sb['first_ts'] = $ts;
                    $sb['entry_path'] = $path;
                }
                if ($ts >= $sb['last_ts']) {
                    $sb['last_ts'] = $ts;
                    $sb['last_path'] = $path;
                }
                if ($evType === 'init') {
                    $sb['pageviews_add']++;
                    if (tkt_tas_is_specialty_subpage($pr, $path)) {
                        $sb['service_pages_add']++;
                    }
                    if (!empty($ev['ch']) && $ev['ch'] !== 'Direct') {
                        $sb['channel'] = (string) $ev['ch'];
                    }
                    if (!empty($ev['rp'])) {
                        $sb['ref_internal_prop'] = (string) $ev['rp'];
                    }
                }
                $sb['aat_add'] += isset($ev['ad']) ? max(0, (int) $ev['ad']) : 0;
                $sm = isset($ev['sm']) ? max(0, min(100, (int) $ev['sm'])) : 0;
                if ($sm > $sb['scroll_max']) {
                    $sb['scroll_max'] = $sm;
                }
                if (!empty($ev['sf'])) {
                    $sb['scroll_fast'] = 1;
                }
                $km = isset($ev['km']) ? max(0, (int) $ev['km']) : 0;
                if ($km > $sb['kin_add']) {
                    $sb['kin_add'] = $km;
                }
                if (!empty($ev['vs'])) {
                    $sb['vis_seen'] = 1;
                }
                if (!empty($ev['go'])) {
                    $sb['geom_ok'] = 1;
                }
                if (!empty($ev['ho'])) {
                    $sb['hdr_ok'] = 1;
                }
                if (!empty($ev['wd'])) {
                    $sb['webdriver'] = 1;
                }
                if (!empty($ev['burst'])) {
                    $sb['burst_flag'] = 1;
                }
                if ($bf !== '' && $sb['bot_family'] === '') {
                    $sb['bot_family'] = $bf;
                }
                $gb = isset($ev['gb']) ? (int) $ev['gb'] : -1;
                if ($gb > $sb['ga_blocked']) {
                    $sb['ga_blocked'] = $gb;
                }
                $rc = isset($ev['rc']) ? max(0, (int) $ev['rc']) : 0;
                $dc = isset($ev['dc']) ? max(0, (int) $ev['dc']) : 0;
                $sb['rage_add'] += $rc;
                $sb['dead_add'] += $dc;

                $uk = isset($ev['uk']) ? trim((string) $ev['uk']) : '';
                if ($uk !== '') {
                    $sb['utility_add']++;
                    $sb['utility_keys'][$uk] = true;
                }
                unset($sb);

                // Page batch (exclude known search/AI crawlers & obvious webdriver bots)
                if ($bf === '' && empty($ev['wd'])) {
                    $pk = $dt . '|' . $pr . '|' . $path;
                    if (!isset($pageBatches[$pk])) {
                        $pageBatches[$pk] = array(
                            'metric_date'     => $dt,
                            'property_id'     => $pr,
                            'page_path'       => $path,
                            'visitors'        => array(),
                            'views_add'       => 0,
                            'aat_add'         => 0,
                            'scroll_max'      => 0,
                            'rage_add'        => 0,
                            'dead_add'        => 0,
                            'utility_add'     => 0,
                            'friction_target' => '',
                        );
                    }
                    $pb = &$pageBatches[$pk];
                    $pb['visitors'][$vh] = true;
                    if ($evType === 'init') {
                        $pb['views_add']++;
                    }
                    $pb['aat_add'] += isset($ev['ad']) ? max(0, (int) $ev['ad']) : 0;
                    if ($sm > $pb['scroll_max']) {
                        $pb['scroll_max'] = $sm;
                    }
                    $pb['rage_add'] += $rc;
                    $pb['dead_add'] += $dc;
                    if ($uk !== '') {
                        $pb['utility_add']++;
                    }
                    if (!empty($ev['ft']) && ($rc > 0 || $dc > 0)) {
                        $pb['friction_target'] = substr((string) $ev['ft'], 0, 64);
                    }
                    unset($pb);
                }
            }
            @fclose($fh);
        }

        // 3. Single Batched SQLite/MySQL Transaction
        if ($drainedLines > 0) {
            $isMysql = tkt_mkt_analytics_is_mysql($pdo);
            $pdo->beginTransaction();

            // 3A. Merge tas_sessions_daily
            $selSess = $pdo->prepare(
                'SELECT * FROM tas_sessions_daily WHERE metric_date = ? AND property_id = ? AND session_hash = ?'
            );
            $repSessSql = $isMysql
                ? 'REPLACE INTO tas_sessions_daily (
                    metric_date, property_id, session_hash, visitor_hash, first_ts, last_ts,
                    entry_path, last_path, pageviews, aat_sec, scroll_max, scroll_fast,
                    kin_moves, vis_seen, geom_ok, hdr_ok, webdriver, burst_flag, bot_family,
                    ga_blocked, rage_clicks, dead_clicks, utility_actions, utility_keys,
                    service_pages, is_work_hours, channel, device_class, os_family, browser_family,
                    ref_internal_prop, has_score, traffic_bucket, consumption_class, qei_score, north_star_val
                   ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                : 'INSERT OR REPLACE INTO tas_sessions_daily (
                    metric_date, property_id, session_hash, visitor_hash, first_ts, last_ts,
                    entry_path, last_path, pageviews, aat_sec, scroll_max, scroll_fast,
                    kin_moves, vis_seen, geom_ok, hdr_ok, webdriver, burst_flag, bot_family,
                    ga_blocked, rage_clicks, dead_clicks, utility_actions, utility_keys,
                    service_pages, is_work_hours, channel, device_class, os_family, browser_family,
                    ref_internal_prop, has_score, traffic_bucket, consumption_class, qei_score, north_star_val
                   ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
            $repSess = $pdo->prepare($repSessSql);

            foreach ($sessBatches as $sb) {
                $selSess->execute(array($sb['metric_date'], $sb['property_id'], $sb['session_hash']));
                $ex = $selSess->fetch();

                if (is_array($ex)) {
                    $firstTs = min((int) $ex['first_ts'], (int) $sb['first_ts']);
                    $entryPath = ((int) $sb['first_ts'] < (int) $ex['first_ts']) ? $sb['entry_path'] : (string) $ex['entry_path'];
                    $lastTs = max((int) $ex['last_ts'], (int) $sb['last_ts']);
                    $lastPath = ((int) $sb['last_ts'] >= (int) $ex['last_ts']) ? $sb['last_path'] : (string) $ex['last_path'];
                    $pvs = max(1, (int) $ex['pageviews'] + (int) $sb['pageviews_add']);
                    $aat = min(7200, (int) $ex['aat_sec'] + (int) $sb['aat_add']);
                    $sMax = max((int) $ex['scroll_max'], (int) $sb['scroll_max']);
                    $sFast = max((int) $ex['scroll_fast'], (int) $sb['scroll_fast']);
                    $kin = min(100, max((int) $ex['kin_moves'], (int) $sb['kin_add']) + ($sb['kin_add'] > 0 ? 1 : 0));
                    $vis = max((int) $ex['vis_seen'], (int) $sb['vis_seen']);
                    $geom = max((int) $ex['geom_ok'], (int) $sb['geom_ok']);
                    $hdr = max((int) $ex['hdr_ok'], (int) $sb['hdr_ok']);
                    $wd = max((int) $ex['webdriver'], (int) $sb['webdriver']);
                    $burst = max((int) $ex['burst_flag'], (int) $sb['burst_flag']);
                    $bf = ((string) $ex['bot_family'] !== '') ? (string) $ex['bot_family'] : $sb['bot_family'];
                    $gb = max((int) $ex['ga_blocked'], (int) $sb['ga_blocked']);
                    $rage = (int) $ex['rage_clicks'] + (int) $sb['rage_add'];
                    $dead = (int) $ex['dead_clicks'] + (int) $sb['dead_add'];
                    $uAct = (int) $ex['utility_actions'] + (int) $sb['utility_add'];

                    $uKeyMap = array();
                    if (!empty($ex['utility_keys'])) {
                        foreach (explode('|', (string) $ex['utility_keys']) as $oldK) {
                            if ($oldK !== '') {
                                $uKeyMap[$oldK] = true;
                            }
                        }
                    }
                    foreach ($sb['utility_keys'] as $newK => $_v) {
                        $uKeyMap[$newK] = true;
                    }
                    $uKeysStr = implode('|', array_keys($uKeyMap));
                    $svcPages = (int) $ex['service_pages'] + (int) $sb['service_pages_add'];
                    $wh = max((int) $ex['is_work_hours'], (int) $sb['is_work_hours']);
                    $ch = ((string) $ex['channel'] !== 'Direct' && (string) $ex['channel'] !== '') ? (string) $ex['channel'] : $sb['channel'];
                    $dv = (string) $ex['device_class'];
                    $os = (string) $ex['os_family'];
                    $br = (string) $ex['browser_family'];
                    $rp = ((string) $ex['ref_internal_prop'] !== '') ? (string) $ex['ref_internal_prop'] : $sb['ref_internal_prop'];
                } else {
                    $firstTs = (int) $sb['first_ts'];
                    $lastTs = (int) $sb['last_ts'];
                    $entryPath = $sb['entry_path'];
                    $lastPath = $sb['last_path'];
                    $pvs = max(1, (int) $sb['pageviews_add']);
                    $aat = min(7200, (int) $sb['aat_add']);
                    $sMax = (int) $sb['scroll_max'];
                    $sFast = (int) $sb['scroll_fast'];
                    $kin = min(100, (int) $sb['kin_add']);
                    $vis = (int) $sb['vis_seen'];
                    $geom = (int) $sb['geom_ok'];
                    $hdr = (int) $sb['hdr_ok'];
                    $wd = (int) $sb['webdriver'];
                    $burst = (int) $sb['burst_flag'];
                    $bf = $sb['bot_family'];
                    $gb = (int) $sb['ga_blocked'];
                    $rage = (int) $sb['rage_add'];
                    $dead = (int) $sb['dead_add'];
                    $uAct = (int) $sb['utility_add'];
                    $uKeysStr = implode('|', array_keys($sb['utility_keys']));
                    $svcPages = max((tkt_tas_is_specialty_subpage($sb['property_id'], $entryPath) ? 1 : 0), (int) $sb['service_pages_add']);
                    $wh = (int) $sb['is_work_hours'];
                    $ch = $sb['channel'];
                    $dv = $sb['device_class'];
                    $os = $sb['os_family'];
                    $br = $sb['browser_family'];
                    $rp = $sb['ref_internal_prop'];
                }

                $scores = tkt_tas_compute_session_scores(array(
                    'property_id'     => $sb['property_id'],
                    'bot_family'      => $bf,
                    'kin_moves'       => $kin,
                    'vis_seen'        => $vis,
                    'geom_ok'         => $geom,
                    'hdr_ok'          => $hdr,
                    'webdriver'       => $wd,
                    'burst_flag'      => $burst,
                    'aat_sec'         => $aat,
                    'pageviews'       => $pvs,
                    'scroll_max'      => $sMax,
                    'scroll_fast'     => $sFast,
                    'utility_actions' => $uAct,
                    'utility_keys'    => $uKeysStr,
                    'entry_path'      => $entryPath,
                    'last_path'       => $lastPath,
                    'is_work_hours'   => $wh,
                    'service_pages'   => $svcPages,
                ));

                $repSess->execute(array(
                    $sb['metric_date'], $sb['property_id'], $sb['session_hash'], $sb['visitor_hash'],
                    $firstTs, $lastTs, $entryPath, $lastPath, $pvs, $aat, $sMax, $sFast,
                    $kin, $vis, $geom, $hdr, $wd, $burst, $bf,
                    $gb, $rage, $dead, $uAct, substr($uKeysStr, 0, 240),
                    $svcPages, $wh, $ch, $dv, $os, $br,
                    $rp, $scores['has_score'], $scores['traffic_bucket'], $scores['consumption_class'],
                    $scores['qei_score'], $scores['north_star_val'],
                ));
            }

            // 3B. Merge tas_bot_crawlers_daily
            if (!empty($botBatches)) {
                $selBot = $pdo->prepare('SELECT hit_count FROM tas_bot_crawlers_daily WHERE property_id = ? AND metric_date = ? AND bot_family = ?');
                $repBotSql = $isMysql
                    ? 'REPLACE INTO tas_bot_crawlers_daily (property_id, metric_date, bot_family, hit_count) VALUES (?,?,?,?)'
                    : 'INSERT OR REPLACE INTO tas_bot_crawlers_daily (property_id, metric_date, bot_family, hit_count) VALUES (?,?,?,?)';
                $repBot = $pdo->prepare($repBotSql);
                foreach ($botBatches as $bk => $addCnt) {
                    list($bDt, $bPr, $bFam) = explode('|', $bk, 3);
                    $selBot->execute(array($bPr, $bDt, $bFam));
                    $bEx = $selBot->fetch();
                    $totB = (is_array($bEx) ? (int) $bEx['hit_count'] : 0) + (int) $addCnt;
                    $repBot->execute(array($bPr, $bDt, $bFam, $totB));
                }
            }

            // 3C. Merge tas_page_daily
            if (!empty($pageBatches)) {
                $selPg = $pdo->prepare('SELECT * FROM tas_page_daily WHERE property_id = ? AND metric_date = ? AND page_path = ?');
                $repPgSql = $isMysql
                    ? 'REPLACE INTO tas_page_daily (
                        property_id, metric_date, page_path, views, total_aat_sec, max_scroll_pct,
                        rage_clicks, dead_clicks, top_friction_target, utility_actions
                       ) VALUES (?,?,?,?,?,?,?,?,?,?)'
                    : 'INSERT OR REPLACE INTO tas_page_daily (
                        property_id, metric_date, page_path, views, total_aat_sec, max_scroll_pct,
                        rage_clicks, dead_clicks, top_friction_target, utility_actions
                       ) VALUES (?,?,?,?,?,?,?,?,?,?)';
                $repPg = $pdo->prepare($repPgSql);
                foreach ($pageBatches as $pb) {
                    $selPg->execute(array($pb['property_id'], $pb['metric_date'], $pb['page_path']));
                    $pEx = $selPg->fetch();
                    if (is_array($pEx)) {
                        $views = (int) $pEx['views'] + max(($pb['views_add'] > 0 ? $pb['views_add'] : 0), 0);
                        if ($views <= 0) {
                            $views = 1;
                        }
                        $tAat = (int) $pEx['total_aat_sec'] + (int) $pb['aat_add'];
                        $mScr = max((int) $pEx['max_scroll_pct'], (int) $pb['scroll_max']);
                        $rClk = (int) $pEx['rage_clicks'] + (int) $pb['rage_add'];
                        $dClk = (int) $pEx['dead_clicks'] + (int) $pb['dead_add'];
                        $ft = ($pb['friction_target'] !== '') ? $pb['friction_target'] : (string) $pEx['top_friction_target'];
                        $uAct = (int) $pEx['utility_actions'] + (int) $pb['utility_add'];
                    } else {
                        $views = max(1, (int) $pb['views_add']);
                        $tAat = (int) $pb['aat_add'];
                        $mScr = (int) $pb['scroll_max'];
                        $rClk = (int) $pb['rage_add'];
                        $dClk = (int) $pb['dead_add'];
                        $ft = $pb['friction_target'];
                        $uAct = (int) $pb['utility_add'];
                    }
                    $repPg->execute(array(
                        $pb['property_id'], $pb['metric_date'], $pb['page_path'],
                        $views, $tAat, $mScr, $rClk, $dClk, $ft, $uAct,
                    ));
                }
            }

            // 3D. Recompute exact tas_daily_rollup & tas_dimensions_daily for touched (metric_date, property_id)
            tkt_tas_recompute_rollups_for_pairs($pdo, array_values($touchedPropDates));

            // 3E. Recompute exact tas_cross_zone_flows for touched dates
            foreach (array_keys($touchedDates) as $tDate) {
                tkt_tas_recompute_cross_zone_for_date($pdo, $tDate);
            }

            // 3F. Prune old raw session rows (> 95 days) to keep SQLite compact
            $cutoffDate = date('Y-m-d', strtotime('-95 days'));
            $pruneStmt = $pdo->prepare('DELETE FROM tas_sessions_daily WHERE metric_date < ?');
            $pruneStmt->execute(array($cutoffDate));

            $pdo->commit();
        }

        // 4. Delete processed .proc files only after COMMIT succeeded
        foreach ($procFiles as $pf) {
            @unlink($pf);
        }
        tkt_tas_prune_stale_ratelimits($bufDir);

        return array('ok' => true, 'drained_lines' => $drainedLines, 'shards' => count($procFiles));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            @$pdo->rollBack();
        }
        return array('ok' => false, 'drained_lines' => 0, 'error' => $e->getMessage());
    } finally {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
}

function tkt_tas_prune_stale_ratelimits($bufDir)
{
    $rlFiles = glob($bufDir . '/rl/*.dat');
    if (!is_array($rlFiles) || count($rlFiles) < 30) {
        return;
    }
    $cut = time() - 900;
    foreach ($rlFiles as $rf) {
        if (@filemtime($rf) < $cut) {
            @unlink($rf);
        }
    }
}

function tkt_tas_recompute_rollups_for_pairs($pdo, $pairs)
{
    if (empty($pairs)) {
        return;
    }
    $isMysql = tkt_mkt_analytics_is_mysql($pdo);
    $selAll = $pdo->prepare('SELECT * FROM tas_sessions_daily WHERE metric_date = ? AND property_id = ?');
    $selBots = $pdo->prepare('SELECT COALESCE(SUM(hit_count), 0) AS c FROM tas_bot_crawlers_daily WHERE property_id = ? AND metric_date = ?');

    $repRollSql = $isMysql
        ? 'REPLACE INTO tas_daily_rollup (
            property_id, metric_date, unique_visitors, sessions, pageviews,
            ga_blocked_visitors, ga_probed_visitors, suspected_bots, search_ai_bots,
            total_aat_sec, has_sum, qei_sum, deep_engaged_sessions, skimmer_sessions,
            hard_bounce_sessions, rage_sessions, dead_click_sessions, utility_actions,
            work_hours_sessions, north_star_num, north_star_den, updated_at
           ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        : 'INSERT OR REPLACE INTO tas_daily_rollup (
            property_id, metric_date, unique_visitors, sessions, pageviews,
            ga_blocked_visitors, ga_probed_visitors, suspected_bots, search_ai_bots,
            total_aat_sec, has_sum, qei_sum, deep_engaged_sessions, skimmer_sessions,
            hard_bounce_sessions, rage_sessions, dead_click_sessions, utility_actions,
            work_hours_sessions, north_star_num, north_star_den, updated_at
           ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
    $repRoll = $pdo->prepare($repRollSql);

    $delDim = $pdo->prepare('DELETE FROM tas_dimensions_daily WHERE property_id = ? AND metric_date = ?');
    $insDimSql = $isMysql
        ? 'REPLACE INTO tas_dimensions_daily (property_id, metric_date, dim_type, dim_key, visitors, sessions, total_aat_sec, utility_actions) VALUES (?,?,?,?,?,?,?,?)'
        : 'INSERT OR REPLACE INTO tas_dimensions_daily (property_id, metric_date, dim_type, dim_key, visitors, sessions, total_aat_sec, utility_actions) VALUES (?,?,?,?,?,?,?,?)';
    $insDim = $pdo->prepare($insDimSql);

    $nowStr = date('Y-m-d H:i:s');

    foreach ($pairs as $pair) {
        $dt = $pair[0];
        $pr = $pair[1];

        $selAll->execute(array($dt, $pr));
        $rows = $selAll->fetchAll();

        $selBots->execute(array($pr, $dt));
        $botRow = $selBots->fetch();
        $searchAiBotHits = is_array($botRow) ? (int) $botRow['c'] : 0;

        $humanVisitors = array();
        $blockedVisitors = array();
        $probedVisitors = array();
        $humanSessions = 0;
        $humanPvs = 0;
        $suspectedBots = 0;
        $totalAat = 0;
        $hasSum = 0;
        $qeiSum = 0;
        $deepCnt = 0;
        $skimCnt = 0;
        $bounceCnt = 0;
        $rageSess = 0;
        $deadSess = 0;
        $utilActs = 0;
        $workSess = 0;
        $nsNum = 0;
        $nsDen = 0;

        $dims = array(
            'channel' => array(),
            'device'  => array(),
            'browser' => array(),
            'os'      => array(),
        );

        foreach ($rows as $r) {
            $bucket = (string) $r['traffic_bucket'];
            if ($bucket === 'search_ai_bot') {
                continue;
            }
            if ($bucket !== 'verified_human') {
                $suspectedBots++;
                continue;
            }

            $vh = (string) $r['visitor_hash'];
            $humanVisitors[$vh] = true;
            $humanSessions++;
            $humanPvs += max(1, (int) $r['pageviews']);

            $gb = (int) $r['ga_blocked'];
            if ($gb === 1) {
                $blockedVisitors[$vh] = true;
                $probedVisitors[$vh] = true;
            } elseif ($gb === 0) {
                $probedVisitors[$vh] = true;
            }

            $aat = max(0, (int) $r['aat_sec']);
            $totalAat += $aat;
            $hasSum += (int) $r['has_score'];
            $qeiSum += (int) $r['qei_score'];

            $cc = (string) $r['consumption_class'];
            if ($cc === 'deep_engaged') {
                $deepCnt++;
            } elseif ($cc === 'hard_bounce') {
                $bounceCnt++;
            } else {
                $skimCnt++;
            }

            if ((int) $r['rage_clicks'] > 0) {
                $rageSess++;
            }
            if ((int) $r['dead_clicks'] >= 2) {
                $deadSess++;
            }
            $uAct = max(0, (int) $r['utility_actions']);
            $utilActs += $uAct;
            if (!empty($r['is_work_hours'])) {
                $workSess++;
            }

            $nsNum += (int) $r['north_star_val'];
            $nsDen++;

            $dimMap = array(
                'channel' => $r['channel'] !== '' ? (string) $r['channel'] : 'Direct',
                'device'  => $r['device_class'] !== '' ? (string) $r['device_class'] : 'Desktop',
                'browser' => $r['browser_family'] !== '' ? (string) $r['browser_family'] : 'Other',
                'os'      => $r['os_family'] !== '' ? (string) $r['os_family'] : 'Other',
            );
            foreach ($dimMap as $dType => $dKey) {
                if (!isset($dims[$dType][$dKey])) {
                    $dims[$dType][$dKey] = array('v' => array(), 's' => 0, 'aat' => 0, 'u' => 0);
                }
                $dims[$dType][$dKey]['v'][$vh] = true;
                $dims[$dType][$dKey]['s']++;
                $dims[$dType][$dKey]['aat'] += $aat;
                $dims[$dType][$dKey]['u'] += $uAct;
            }
        }

        $repRoll->execute(array(
            $pr, $dt,
            count($humanVisitors), $humanSessions, $humanPvs,
            count($blockedVisitors), count($probedVisitors), $suspectedBots, $searchAiBotHits,
            $totalAat, $hasSum, $qeiSum, $deepCnt, $skimCnt,
            $bounceCnt, $rageSess, $deadSess, $utilActs,
            $workSess, $nsNum, $nsDen, $nowStr,
        ));

        $delDim->execute(array($pr, $dt));
        foreach ($dims as $dType => $dEntries) {
            foreach ($dEntries as $dKey => $agg) {
                $insDim->execute(array(
                    $pr, $dt, $dType, substr((string) $dKey, 0, 120),
                    count($agg['v']), $agg['s'], $agg['aat'], $agg['u'],
                ));
            }
        }
    }
}

function tkt_tas_recompute_cross_zone_for_date($pdo, $metricDate)
{
    $isMysql = tkt_mkt_analytics_is_mysql($pdo);
    $stmt = $pdo->prepare(
        "SELECT visitor_hash, property_id, first_ts, aat_sec, utility_actions, ref_internal_prop
         FROM tas_sessions_daily
         WHERE metric_date = ? AND traffic_bucket = 'verified_human'
         ORDER BY visitor_hash ASC, first_ts ASC"
    );
    $stmt->execute(array($metricDate));
    $rows = $stmt->fetchAll();

    $byVisitor = array();
    foreach ($rows as $r) {
        $vh = (string) $r['visitor_hash'];
        if (!isset($byVisitor[$vh])) {
            $byVisitor[$vh] = array();
        }
        $byVisitor[$vh][] = $r;
    }

    $flows = array();
    foreach ($byVisitor as $vh => $visits) {
        $prevProp = '';
        $zoneAat = array();
        $convertedInCorp = false;

        foreach ($visits as $v) {
            $curProp = (string) $v['property_id'];
            $aat = max(1, (int) $v['aat_sec']);
            $zoneAat[$curProp] = isset($zoneAat[$curProp]) ? ($zoneAat[$curProp] + $aat) : $aat;

            if ($curProp === 'company_profile' && (int) $v['utility_actions'] > 0) {
                $convertedInCorp = true;
            }

            $refProp = isset($v['ref_internal_prop']) ? trim((string) $v['ref_internal_prop']) : '';
            $fromCand = ($refProp !== '' && $refProp !== $curProp) ? $refProp : (($prevProp !== '' && $prevProp !== $curProp) ? $prevProp : '');
            if ($fromCand !== '') {
                $fk = $fromCand . '|' . $curProp;
                if (!isset($flows[$fk])) {
                    $flows[$fk] = array('cnt' => 0, 'vis' => array(), 'assist' => 0, 'credit' => 0.0);
                }
                $flows[$fk]['cnt']++;
                $flows[$fk]['vis'][$vh] = true;
            }
            $prevProp = $curProp;
        }

        // Attention-Weighted Multi-Touch Attribution when visitor visits >= 2 zones & converts
        if ($convertedInCorp && count($zoneAat) >= 2) {
            $totalVisitorAat = array_sum($zoneAat);
            if ($totalVisitorAat > 0) {
                foreach ($zoneAat as $zProp => $zSec) {
                    if ($zProp === 'company_profile') {
                        continue;
                    }
                    $fk = $zProp . '|company_profile';
                    if (!isset($flows[$fk])) {
                        $flows[$fk] = array('cnt' => 1, 'vis' => array($vh => true), 'assist' => 0, 'credit' => 0.0);
                    }
                    $flows[$fk]['assist']++;
                    $flows[$fk]['credit'] += round($zSec / $totalVisitorAat, 4);
                }
            }
        }
    }

    $del = $pdo->prepare('DELETE FROM tas_cross_zone_flows WHERE metric_date = ?');
    $del->execute(array($metricDate));

    if (!empty($flows)) {
        $insSql = $isMysql
            ? 'REPLACE INTO tas_cross_zone_flows (metric_date, from_property, to_property, transition_count, unique_visitors, assisted_conversions, attention_credit_sum) VALUES (?,?,?,?,?,?,?)'
            : 'INSERT OR REPLACE INTO tas_cross_zone_flows (metric_date, from_property, to_property, transition_count, unique_visitors, assisted_conversions, attention_credit_sum) VALUES (?,?,?,?,?,?,?)';
        $ins = $pdo->prepare($insSql);
        foreach ($flows as $fk => $fData) {
            list($fromP, $toP) = explode('|', $fk, 2);
            $ins->execute(array(
                $metricDate, $fromP, $toP,
                (int) $fData['cnt'], count($fData['vis']),
                (int) $fData['assist'], (float) $fData['credit'],
            ));
        }
    }
}

/**
 * Live 5-Minute Active Human Pulse strictly filtered to user's allowed property scopes (SEC-V10-04).
 */
function tkt_tas_read_live_pulse($targetProps)
{
    $allowed = is_array($targetProps) ? array_values($targetProps) : array();
    $liveFile = tkt_tas_buffer_dir() . '/live_5m.json';
    $out = array(
        'window_seconds' => 300,
        'active_humans'  => 0,
        'shielded_live'  => 0,
        'by_property'    => array(),
        'active_pages'   => array(),
        'checked_at'     => date('H:i:s'),
    );
    foreach ($allowed as $pid) {
        $out['by_property'][$pid] = 0;
    }
    if (empty($allowed) || !is_file($liveFile) || !is_readable($liveFile)) {
        return $out;
    }

    $raw = @file_get_contents($liveFile);
    $map = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
    if (!is_array($map)) {
        return $out;
    }

    $cutoff = time() - 300;
    $pageCounts = array();
    foreach ($map as $entry) {
        if (!is_array($entry) || !isset($entry['ts'], $entry['pr'])) {
            continue;
        }
        if ((int) $entry['ts'] < $cutoff) {
            continue;
        }
        $pr = (string) $entry['pr'];
        if (!in_array($pr, $allowed, true)) {
            continue;
        }
        $out['active_humans']++;
        if (isset($entry['gb']) && (int) $entry['gb'] === 1) {
            $out['shielded_live']++;
        }
        $out['by_property'][$pr] = isset($out['by_property'][$pr]) ? ($out['by_property'][$pr] + 1) : 1;
        $p = isset($entry['p']) ? (string) $entry['p'] : '/';
        $pk = $pr . '|' . $p;
        $pageCounts[$pk] = isset($pageCounts[$pk]) ? ($pageCounts[$pk] + 1) : 1;
    }

    arsort($pageCounts);
    $idx = 0;
    foreach ($pageCounts as $pk => $cnt) {
        if ($idx >= 8) {
            break;
        }
        list($pProp, $pPath) = explode('|', $pk, 2);
        $out['active_pages'][] = array(
            'property_id'   => $pProp,
            'page_path'     => $pPath,
            'active_humans' => (int) $cnt,
        );
        $idx++;
    }

    return $out;
}

/**
 * Query full TeknoAnalyticSystem (TAS) rollup + GA4 side-by-side reconciliation for dashboard.
 */
function tkt_tas_build_dashboard_payload($pdo, $targetProps, $start, $end, $prevStart, $prevEnd, $ga4Cur, $ga4Prev, &$series)
{
    // Lazy micro-drain so dashboard always shows up-to-the-second telemetry
    tkt_tas_drain_buffer($pdo, 16);

    $ph = implode(',', array_fill(0, count($targetProps), '?'));

    $sumWindow = function ($wStart, $wEnd) use ($pdo, $ph, $targetProps) {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(unique_visitors), 0) AS uv,
                    COALESCE(SUM(sessions), 0) AS sess,
                    COALESCE(SUM(pageviews), 0) AS pvs,
                    COALESCE(SUM(ga_blocked_visitors), 0) AS ga_blocked,
                    COALESCE(SUM(ga_probed_visitors), 0) AS ga_probed,
                    COALESCE(SUM(suspected_bots), 0) AS susp_bots,
                    COALESCE(SUM(search_ai_bots), 0) AS ai_bots,
                    COALESCE(SUM(total_aat_sec), 0) AS aat_sec,
                    COALESCE(SUM(has_sum), 0) AS has_sum,
                    COALESCE(SUM(qei_sum), 0) AS qei_sum,
                    COALESCE(SUM(deep_engaged_sessions), 0) AS deep_sess,
                    COALESCE(SUM(skimmer_sessions), 0) AS skim_sess,
                    COALESCE(SUM(hard_bounce_sessions), 0) AS bounce_sess,
                    COALESCE(SUM(rage_sessions), 0) AS rage_sess,
                    COALESCE(SUM(dead_click_sessions), 0) AS dead_sess,
                    COALESCE(SUM(utility_actions), 0) AS util_acts,
                    COALESCE(SUM(work_hours_sessions), 0) AS work_sess,
                    COALESCE(SUM(north_star_num), 0) AS ns_num,
                    COALESCE(SUM(north_star_den), 0) AS ns_den
             FROM tas_daily_rollup
             WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?"
        );
        $stmt->execute(array_merge($targetProps, array($wStart, $wEnd)));
        $r = $stmt->fetch();
        if (!is_array($r)) {
            $r = array();
        }
        $uv = (int) (isset($r['uv']) ? $r['uv'] : 0);
        $sess = (int) (isset($r['sess']) ? $r['sess'] : 0);
        $pvs = (int) (isset($r['pvs']) ? $r['pvs'] : 0);
        $gaBlocked = (int) (isset($r['ga_blocked']) ? $r['ga_blocked'] : 0);
        $gaProbed = (int) (isset($r['ga_probed']) ? $r['ga_probed'] : 0);
        $suspBots = (int) (isset($r['susp_bots']) ? $r['susp_bots'] : 0);
        $aiBots = (int) (isset($r['ai_bots']) ? $r['ai_bots'] : 0);
        $aatSec = (int) (isset($r['aat_sec']) ? $r['aat_sec'] : 0);
        $hasSum = (int) (isset($r['has_sum']) ? $r['has_sum'] : 0);
        $qeiSum = (int) (isset($r['qei_sum']) ? $r['qei_sum'] : 0);
        $deep = (int) (isset($r['deep_sess']) ? $r['deep_sess'] : 0);
        $skim = (int) (isset($r['skim_sess']) ? $r['skim_sess'] : 0);
        $bounce = (int) (isset($r['bounce_sess']) ? $r['bounce_sess'] : 0);
        $rage = (int) (isset($r['rage_sess']) ? $r['rage_sess'] : 0);
        $dead = (int) (isset($r['dead_sess']) ? $r['dead_sess'] : 0);
        $util = (int) (isset($r['util_acts']) ? $r['util_acts'] : 0);
        $work = (int) (isset($r['work_sess']) ? $r['work_sess'] : 0);
        $nsNum = (int) (isset($r['ns_num']) ? $r['ns_num'] : 0);
        $nsDen = (int) (isset($r['ns_den']) ? $r['ns_den'] : 0);

        $probeDen = $gaProbed > 0 ? $gaProbed : max(1, $uv);
        $shieldPct = $uv > 0 ? round(min(100.0, ($gaBlocked / $probeDen) * 100.0), 1) : 0.0;
        $avgAat = $sess > 0 ? round($aatSec / $sess, 1) : 0.0;
        $avgHas = $sess > 0 ? round($hasSum / $sess, 1) : 0.0;
        $avgQei = $sess > 0 ? round($qeiSum / $sess, 1) : 0.0;
        $deepPct = $sess > 0 ? round(($deep / $sess) * 100.0, 1) : 0.0;
        $skimPct = $sess > 0 ? round(($skim / $sess) * 100.0, 1) : 0.0;
        $bouncePct = $sess > 0 ? round(($bounce / $sess) * 100.0, 1) : 0.0;

        $totalRawTraffic = $sess + $suspBots + $aiBots;
        $purityPct = $totalRawTraffic > 0 ? round(($sess / $totalRawTraffic) * 100.0, 1) : 100.0;

        $fricSessions = min($sess, $rage + $dead);
        $fricPct = $sess > 0 ? round(($fricSessions / $sess) * 100.0, 1) : 0.0;
        $fricFreePct = round(max(0.0, 100.0 - $fricPct), 1);

        return array(
            'unique_visitors'        => $uv,
            'sessions'               => $sess,
            'pageviews'              => $pvs,
            'ga_blocked_visitors'    => $gaBlocked,
            'ga_probed_visitors'     => $gaProbed,
            'adblock_recovery_pct'   => $shieldPct,
            'suspected_bots'         => $suspBots,
            'search_ai_bots'         => $aiBots,
            'human_purity_pct'       => $purityPct,
            'total_aat_sec'          => $aatSec,
            'avg_aat_sec'            => $avgAat,
            'avg_has'                => $avgHas,
            'avg_qei'                => $avgQei,
            'deep_engaged_sessions'  => $deep,
            'skimmer_sessions'       => $skim,
            'hard_bounce_sessions'   => $bounce,
            'deep_engaged_rate_pct'  => $deepPct,
            'skimmer_rate_pct'       => $skimPct,
            'hard_bounce_rate_pct'   => $bouncePct,
            'rage_sessions'          => $rage,
            'dead_click_sessions'    => $dead,
            'friction_sessions'      => $fricSessions,
            'friction_rate_pct'      => $fricPct,
            'friction_free_pct'      => $fricFreePct,
            'utility_actions'        => $util,
            'work_hours_sessions'    => $work,
            'work_hours_share_pct'   => $sess > 0 ? round(($work / $sess) * 100.0, 1) : 0.0,
            'north_star_num'         => $nsNum,
            'north_star_den'         => $nsDen,
        );
    };

    $cur = $sumWindow($start, $end);
    $prev = $sumWindow($prevStart, $prevEnd);

    $pctDelta = function ($c, $p) {
        if ($p <= 0) {
            return $c > 0 ? 100.0 : 0.0;
        }
        return round((($c - $p) / $p) * 100.0, 1);
    };

    $deltas = array(
        'unique_visitors'       => $pctDelta($cur['unique_visitors'], $prev['unique_visitors']),
        'sessions'              => $pctDelta($cur['sessions'], $prev['sessions']),
        'avg_aat_sec'           => $pctDelta($cur['avg_aat_sec'], $prev['avg_aat_sec']),
        'avg_qei'               => round($cur['avg_qei'] - $prev['avg_qei'], 1),
        'deep_engaged_rate_pct' => round($cur['deep_engaged_rate_pct'] - $prev['deep_engaged_rate_pct'], 1),
        'utility_actions'       => $pctDelta($cur['utility_actions'], $prev['utility_actions']),
    );

    // Zone-Adaptive North-Star KPI formatter
    $singleProp = (count($targetProps) === 1) ? $targetProps[0] : 'all';
    $northStar = tkt_tas_format_north_star_kpi($singleProp, $cur);

    // Daily TAS series merged directly into $series
    $paramsRange = array_merge($targetProps, array($start, $end));
    $stmtSer = $pdo->prepare(
        "SELECT metric_date,
                COALESCE(SUM(unique_visitors), 0) AS uv,
                COALESCE(SUM(sessions), 0) AS sess,
                COALESCE(SUM(pageviews), 0) AS pvs,
                COALESCE(SUM(ga_blocked_visitors), 0) AS ga_blocked,
                COALESCE(SUM(deep_engaged_sessions), 0) AS deep_sess,
                COALESCE(SUM(total_aat_sec), 0) AS aat_sec,
                COALESCE(SUM(qei_sum), 0) AS qei_sum,
                COALESCE(SUM(utility_actions), 0) AS util_acts
         FROM tas_daily_rollup
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY metric_date"
    );
    $stmtSer->execute($paramsRange);
    $tasSerMap = array();
    foreach ($stmtSer->fetchAll() as $sr) {
        $tasSerMap[$sr['metric_date']] = $sr;
    }

    $tasDaysWithData = 0;
    foreach ($series as $idx => $sRow) {
        $dKey = $sRow['date'];
        if (isset($tasSerMap[$dKey])) {
            $tr = $tasSerMap[$dKey];
            $tSess = (int) $tr['sess'];
            if ((int) $tr['uv'] > 0 || $tSess > 0) {
                $tasDaysWithData++;
            }
            $series[$idx]['tas_unique_visitors'] = (int) $tr['uv'];
            $series[$idx]['tas_sessions'] = $tSess;
            $series[$idx]['tas_pageviews'] = (int) $tr['pvs'];
            $series[$idx]['tas_ga_blocked'] = (int) $tr['ga_blocked'];
            $series[$idx]['tas_deep_engaged'] = (int) $tr['deep_sess'];
            $series[$idx]['tas_avg_aat_sec'] = $tSess > 0 ? round(((int) $tr['aat_sec']) / $tSess, 1) : 0.0;
            $series[$idx]['tas_avg_qei'] = $tSess > 0 ? round(((int) $tr['qei_sum']) / $tSess, 1) : 0.0;
            $series[$idx]['tas_utility_actions'] = (int) $tr['util_acts'];
        } else {
            $series[$idx]['tas_unique_visitors'] = 0;
            $series[$idx]['tas_sessions'] = 0;
            $series[$idx]['tas_pageviews'] = 0;
            $series[$idx]['tas_ga_blocked'] = 0;
            $series[$idx]['tas_deep_engaged'] = 0;
            $series[$idx]['tas_avg_aat_sec'] = 0.0;
            $series[$idx]['tas_avg_qei'] = 0.0;
            $series[$idx]['tas_utility_actions'] = 0;
        }
    }

    // Per-subfolder TAS breakdown
    $stmtProp = $pdo->prepare(
        "SELECT property_id,
                COALESCE(SUM(unique_visitors), 0) AS uv,
                COALESCE(SUM(sessions), 0) AS sess,
                COALESCE(SUM(ga_blocked_visitors), 0) AS ga_blocked,
                COALESCE(SUM(suspected_bots), 0) AS susp_bots,
                COALESCE(SUM(search_ai_bots), 0) AS ai_bots,
                COALESCE(SUM(total_aat_sec), 0) AS aat_sec,
                COALESCE(SUM(qei_sum), 0) AS qei_sum,
                COALESCE(SUM(deep_engaged_sessions), 0) AS deep_sess,
                COALESCE(SUM(rage_sessions + dead_click_sessions), 0) AS fric_sess,
                COALESCE(SUM(utility_actions), 0) AS util_acts,
                COALESCE(SUM(north_star_num), 0) AS ns_num,
                COALESCE(SUM(north_star_den), 0) AS ns_den
         FROM tas_daily_rollup
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY property_id"
    );
    $stmtProp->execute($paramsRange);
    $byPropOut = array();
    foreach ($stmtProp->fetchAll() as $pr) {
        $pId = $pr['property_id'];
        $pSess = (int) $pr['sess'];
        $pUv = (int) $pr['uv'];
        $nsInfo = tkt_tas_format_north_star_kpi($pId, array(
            'sessions'        => $pSess,
            'avg_aat_sec'     => $pSess > 0 ? round(((int) $pr['aat_sec']) / $pSess, 1) : 0.0,
            'utility_actions' => (int) $pr['util_acts'],
            'north_star_num'  => (int) $pr['ns_num'],
            'north_star_den'  => (int) $pr['ns_den'],
        ));
        $byPropOut[$pId] = array(
            'property_id'          => $pId,
            'unique_visitors'      => $pUv,
            'sessions'             => $pSess,
            'ga_blocked_visitors'  => (int) $pr['ga_blocked'],
            'adblock_recovery_pct' => $pUv > 0 ? round(min(100.0, ((int) $pr['ga_blocked'] / $pUv) * 100.0), 1) : 0.0,
            'suspected_bots'       => (int) $pr['susp_bots'],
            'search_ai_bots'       => (int) $pr['ai_bots'],
            'avg_aat_sec'          => $pSess > 0 ? round(((int) $pr['aat_sec']) / $pSess, 1) : 0.0,
            'avg_qei'              => $pSess > 0 ? round(((int) $pr['qei_sum']) / $pSess, 1) : 0.0,
            'deep_engaged_pct'     => $pSess > 0 ? round(((int) $pr['deep_sess'] / $pSess) * 100.0, 1) : 0.0,
            'friction_rate_pct'    => $pSess > 0 ? round((min($pSess, (int) $pr['fric_sess']) / $pSess) * 100.0, 1) : 0.0,
            'utility_actions'      => (int) $pr['util_acts'],
            'north_star'           => $nsInfo,
        );
    }

    // Top pages with UX friction & attention depth
    $stmtPages = $pdo->prepare(
        "SELECT property_id, page_path,
                COALESCE(SUM(views), 0) AS views,
                COALESCE(SUM(total_aat_sec), 0) AS aat_sec,
                COALESCE(MAX(max_scroll_pct), 0) AS max_scroll,
                COALESCE(SUM(rage_clicks), 0) AS rage_clicks,
                COALESCE(SUM(dead_clicks), 0) AS dead_clicks,
                MAX(top_friction_target) AS friction_target,
                COALESCE(SUM(utility_actions), 0) AS util_acts
         FROM tas_page_daily
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY property_id, page_path
         ORDER BY views DESC, aat_sec DESC
         LIMIT 50"
    );
    $stmtPages->execute($paramsRange);
    $tasPages = array();
    foreach ($stmtPages->fetchAll() as $pg) {
        $vw = max(1, (int) $pg['views']);
        $rClk = (int) $pg['rage_clicks'];
        $dClk = (int) $pg['dead_clicks'];
        $tasPages[] = array(
            'property_id'         => $pg['property_id'],
            'page_path'           => $pg['page_path'],
            'views'               => (int) $pg['views'],
            'avg_aat_sec'         => round(((int) $pg['aat_sec']) / $vw, 1),
            'max_scroll_pct'      => (int) $pg['max_scroll'],
            'rage_clicks'         => $rClk,
            'dead_clicks'         => $dClk,
            'friction_events'     => $rClk + $dClk,
            'top_friction_target' => (string) $pg['friction_target'],
            'utility_actions'     => (int) $pg['util_acts'],
        );
    }

    // Dimensions (channels, devices, browsers) & Bot Crawlers
    $fetchTasDim = function ($dType, $lim) use ($pdo, $ph, $targetProps, $start, $end) {
        $stmt = $pdo->prepare(
            "SELECT dim_key,
                    COALESCE(SUM(visitors), 0) AS visitors,
                    COALESCE(SUM(sessions), 0) AS sessions,
                    COALESCE(SUM(total_aat_sec), 0) AS total_aat_sec,
                    COALESCE(SUM(utility_actions), 0) AS utility_actions
             FROM tas_dimensions_daily
             WHERE property_id IN ({$ph}) AND dim_type = ? AND metric_date >= ? AND metric_date <= ?
             GROUP BY dim_key
             ORDER BY sessions DESC, visitors DESC
             LIMIT " . (int) $lim
        );
        $stmt->execute(array_merge($targetProps, array($dType, $start, $end)));
        return $stmt->fetchAll();
    };

    $stmtBots = $pdo->prepare(
        "SELECT bot_family, COALESCE(SUM(hit_count), 0) AS total_hits
         FROM tas_bot_crawlers_daily
         WHERE property_id IN ({$ph}) AND metric_date >= ? AND metric_date <= ?
         GROUP BY bot_family
         ORDER BY total_hits DESC"
    );
    $stmtBots->execute($paramsRange);
    $botCrawlers = $stmtBots->fetchAll();

    // Cross-Subfolder Ecosystem Halo (SEC-V10-04: BOTH from_property & to_property MUST be in $targetProps!)
    $ecosystemHalo = array();
    if (count($targetProps) >= 2) {
        $stmtHalo = $pdo->prepare(
            "SELECT from_property, to_property,
                    COALESCE(SUM(transition_count), 0) AS transitions,
                    COALESCE(SUM(unique_visitors), 0) AS visitors,
                    COALESCE(SUM(assisted_conversions), 0) AS assisted_conversions,
                    COALESCE(SUM(attention_credit_sum), 0) AS attention_credit
             FROM tas_cross_zone_flows
             WHERE metric_date >= ? AND metric_date <= ?
               AND from_property IN ({$ph}) AND to_property IN ({$ph})
             GROUP BY from_property, to_property
             ORDER BY transitions DESC, attention_credit DESC"
        );
        $stmtHalo->execute(array_merge(array($start, $end), $targetProps, $targetProps));
        foreach ($stmtHalo->fetchAll() as $hf) {
            $ecosystemHalo[] = array(
                'from_property'        => $hf['from_property'],
                'to_property'          => $hf['to_property'],
                'transitions'          => (int) $hf['transitions'],
                'visitors'             => (int) $hf['visitors'],
                'assisted_conversions' => (int) $hf['assisted_conversions'],
                'attention_credit'     => round((float) $hf['attention_credit'], 2),
            );
        }
    }

    // Side-by-Side Reconciliation Proof: TeknoAnalyticSystem vs GA4
    $reconciliation = tkt_tas_build_ga4_reconciliation($cur, $ga4Cur);

    return array(
        'engine_name'      => 'TeknoAnalyticSystem',
        'engine_version'   => 'v10.0',
        'has_data'         => ($cur['unique_visitors'] > 0 || $cur['sessions'] > 0 || $cur['search_ai_bots'] > 0 || $cur['suspected_bots'] > 0),
        'days_with_data'   => $tasDaysWithData,
        'live_5m'          => tkt_tas_read_live_pulse($targetProps),
        'kpis'             => $cur,
        'prev_kpis'        => $prev,
        'deltas'           => $deltas,
        'north_star'       => $northStar,
        'by_property'      => $byPropOut,
        'top_pages'        => $tasPages,
        'channels'         => $fetchTasDim('channel', 10),
        'devices'          => $fetchTasDim('device', 6),
        'browsers'         => $fetchTasDim('browser', 6),
        'bot_crawlers'     => $botCrawlers,
        'ecosystem_halo'   => $ecosystemHalo,
        'reconciliation'   => $reconciliation,
        'formulas_catalog' => array(
            array(
                'metric'  => 'Cookieless Visitor Hash (v_d)',
                'formula' => 'trunc_96(HMAC_SHA256(K_day, IP_subnet(/24|/48) || BrowserFam || OSFam || Lang || ScreenBucket))',
                'note'    => 'Patuh UU PDP RI (0 IP mentah, 0 cookie pihak ketiga, salt berputar tiap 00:00 WIB).',
            ),
            array(
                'metric'  => 'Human Authenticity Score (HAS 0-100)',
                'formula' => 'clamp(30*I_kin + 25*I_vis + 20*I_geom + 15*I_dwell + 10*I_hdr - 65*I_webdriver - 45*I_burst, 0, 100)',
                'note'    => 'Ambang Manusia Terverifikasi: HAS >= 55; HAS < 55 dipisahkan ke Tersangka Scraper.',
            ),
            array(
                'metric'  => 'Active Attention Time (AAT) & QEI (0-100)',
                'formula' => 'QEI = round(0.45*min(100, AAT/T_zone*100) + 0.30*ScrollMax + 0.25*min(100, 60*Actions + 40*MultiPage))',
                'note'    => 'Arloji AAT hanya berdetak saat tab visible & aktivitas <= 30d (90d di kanvas game).',
            ),
            array(
                'metric'  => 'AdBlock Blind-Spot Recovery (R_shield)',
                'formula' => 'R_shield = (UV_TAS_ga_blocked / max(1, UV_TAS_probed)) * 100%',
                'note'    => 'Mengukur persentase manusia asli yang gagal tercatat GA4 karena pemblokir iklan browser.',
            ),
        ),
    );
}

function tkt_tas_format_north_star_kpi($propId, $cur)
{
    $den = max(0, (int) (isset($cur['north_star_den']) ? $cur['north_star_den'] : 0));
    $num = max(0, (int) (isset($cur['north_star_num']) ? $cur['north_star_num'] : 0));
    $sess = max(0, (int) (isset($cur['sessions']) ? $cur['sessions'] : 0));
    $avgAat = isset($cur['avg_aat_sec']) ? (float) $cur['avg_aat_sec'] : 0.0;

    if ($propId === 'company_profile') {
        $avgBis = $den > 0 ? round($num / $den, 1) : 0.0;
        return array(
            'property_id' => 'company_profile',
            'label'       => 'Skor Niat Beli B2B (BIS)',
            'value'       => $avgBis . '/100',
            'numeric'     => $avgBis,
            'subtitle'    => 'Jam kerja B2B + multi-jasa + BOQ/Kontak',
        );
    }
    if ($propId === 'teknotools') {
        $rate = $den > 0 ? round(($num / $den) * 100.0, 1) : 0.0;
        return array(
            'property_id' => 'teknotools',
            'label'       => 'Rasio Eksekusi Tool (TUER)',
            'value'       => $rate . '%',
            'numeric'     => $rate,
            'subtitle'    => $num . ' dari ' . $den . ' sesi memproses tool',
        );
    }
    if ($propId === 'teknogame') {
        $rate = $den > 0 ? round(($num / $den) * 100.0, 1) : 0.0;
        $mins = round($avgAat / 60.0, 1);
        return array(
            'property_id' => 'teknogame',
            'label'       => 'Rasio Main Aktif',
            'value'       => $rate . '%',
            'numeric'     => $rate,
            'subtitle'    => 'Rata-rata perhatian ' . $mins . ' mnt/sesi',
        );
    }
    if ($propId === 'teknoresearch') {
        $rate = $den > 0 ? round(($num / $den) * 100.0, 1) : 0.0;
        return array(
            'property_id' => 'teknoresearch',
            'label'       => 'Baca Mendalam & Sitasi',
            'value'       => $rate . '%',
            'numeric'     => $rate,
            'subtitle'    => 'AAT >= 45d & Scroll >= 70% / Unduh PDF',
        );
    }
    if ($propId === 'teknotaxai') {
        $rate = $den > 0 ? round(($num / $den) * 100.0, 1) : 0.0;
        return array(
            'property_id' => 'teknotaxai',
            'label'       => 'Selesai Simulasi Pajak',
            'value'       => $rate . '%',
            'numeric'     => $rate,
            'subtitle'    => $num . ' sesi menuntaskan hitung/konsultasi',
        );
    }

    $util = isset($cur['utility_actions']) ? (int) $cur['utility_actions'] : 0;
    $actRate = $sess > 0 ? round((min($sess, $util) / $sess) * 100.0, 1) : 0.0;
    return array(
        'property_id' => 'all',
        'label'       => 'Aksi Utilitas Ekosistem',
        'value'       => (string) $util,
        'numeric'     => (float) $util,
        'subtitle'    => 'Rasio aksi produk ' . $actRate . '% lintas zona',
    );
}

function tkt_tas_build_ga4_reconciliation($tasCur, $ga4Cur)
{
    $uvTas = (int) (isset($tasCur['unique_visitors']) ? $tasCur['unique_visitors'] : 0);
    $uvGa4 = (int) (isset($ga4Cur['ga4_active_users']) ? $ga4Cur['ga4_active_users'] : 0);
    $sessTas = (int) (isset($tasCur['sessions']) ? $tasCur['sessions'] : 0);
    $sessGa4 = (int) (isset($ga4Cur['ga4_sessions']) ? $ga4Cur['ga4_sessions'] : 0);
    $blockedUv = (int) (isset($tasCur['ga_blocked_visitors']) ? $tasCur['ga_blocked_visitors'] : 0);
    $shieldPct = (float) (isset($tasCur['adblock_recovery_pct']) ? $tasCur['adblock_recovery_pct'] : 0.0);
    $suspBots = (int) (isset($tasCur['suspected_bots']) ? $tasCur['suspected_bots'] : 0);
    $aiBots = (int) (isset($tasCur['search_ai_bots']) ? $tasCur['search_ai_bots'] : 0);
    $aatTas = (float) (isset($tasCur['avg_aat_sec']) ? $tasCur['avg_aat_sec'] : 0.0);
    $durGa4 = (float) (isset($ga4Cur['ga4_avg_duration_sec']) ? $ga4Cur['ga4_avg_duration_sec'] : 0.0);
    $deepTas = (float) (isset($tasCur['deep_engaged_rate_pct']) ? $tasCur['deep_engaged_rate_pct'] : 0.0);
    $engGa4 = (float) (isset($ga4Cur['ga4_engagement_rate']) ? $ga4Cur['ga4_engagement_rate'] : 0.0);

    $uvDelta = $uvTas - $uvGa4;
    $uvDeltaPct = $uvGa4 > 0 ? round(($uvDelta / $uvGa4) * 100.0, 1) : ($uvTas > 0 ? 100.0 : 0.0);

    if ($uvTas === 0 && $uvGa4 > 0) {
        $headline = 'TeknoAnalyticSystem baru saja diaktifkan dan sedang mengumpulkan sinyal first-party hari pertama; data historis GA4 (' . $uvGa4 . ' user) tetap tampil sebagai pembanding baseline.';
    } elseif ($uvDelta > 0 && $blockedUv > 0) {
        $headline = 'TeknoAnalyticSystem mencatat +' . $uvDelta . ' pengunjung manusia lebih banyak (+' . $uvDeltaPct . '%) dibanding GA4 — terbukti ' . $blockedUv . ' pengunjung (' . $shieldPct . '%) memakai AdBlocker/Brave yang memblokir skrip GA4, sementara ' . ($suspBots + $aiBots) . ' hit bot/crawler telah disaring.';
    } elseif ($uvDelta < 0) {
        $headline = 'Angka Manusia Terverifikasi TAS (' . $uvTas . ') lebih ketat dibanding GA4 (' . $uvGa4 . ') karena TAS menyaring ' . $suspBots . ' sesi scraper otomatis (HAS < 55) & ' . $aiBots . ' hit bot pencari/AI, serta menggunakan identitas harian tanpa cookie lintas-hari.';
    } else {
        $headline = 'TeknoAnalyticSystem (' . $uvTas . ' manusia asli, QEI ' . $tasCur['avg_qei'] . '/100) dan GA4 (' . $uvGa4 . ' active users) berjalan berdampingan; TAS menangkap ' . $blockedUv . ' pemakai AdBlocker (' . $shieldPct . '%) dan menyaring ' . ($suspBots + $aiBots) . ' aktivitas bot.';
    }

    return array(
        'uv_tas'               => $uvTas,
        'uv_ga4'               => $uvGa4,
        'uv_delta'             => $uvDelta,
        'uv_delta_pct'         => $uvDeltaPct,
        'adblock_recovered_uv' => $blockedUv,
        'adblock_recovery_pct' => $shieldPct,
        'bots_filtered_total'  => $suspBots + $aiBots,
        'suspected_bots'       => $suspBots,
        'search_ai_bots'       => $aiBots,
        'aat_tas_sec'          => $aatTas,
        'dur_ga4_sec'          => $durGa4,
        'deep_tas_pct'         => $deepTas,
        'eng_ga4_pct'          => $engGa4,
        'headline'             => $headline,
        'rows'                 => array(
            array(
                'metric' => 'Pengunjung Manusia Unik',
                'tas'    => (string) $uvTas,
                'ga4'    => (string) $uvGa4,
                'delta'  => ($uvDelta >= 0 ? '+' : '') . $uvDelta . ' (' . ($uvDeltaPct >= 0 ? '+' : '') . $uvDeltaPct . '%)',
                'reason' => 'TAS bebas blokir AdBlocker (first-party) + menyaring bot HAS < 55; GA4 berbasis cookie _ga.',
            ),
            array(
                'metric' => 'Pengunjung Pemakai AdBlocker',
                'tas'    => $blockedUv . ' (' . $shieldPct . '%)',
                'ga4'    => '0 (Buta / Terblokir)',
                'delta'  => '+' . $blockedUv . ' terselamatkan',
                'reason' => 'Probe pasif tas-client.js mendeteksi kegagalan muat google_tag_manager di browser pengunjung.',
            ),
            array(
                'metric' => 'Sesi Kunjungan',
                'tas'    => (string) $sessTas,
                'ga4'    => (string) $sessGa4,
                'delta'  => (($sessTas - $sessGa4) >= 0 ? '+' : '') . ($sessTas - $sessGa4),
                'reason' => 'TAS menghitung sesi manusia HAS >= 55; ' . $suspBots . ' sesi scraper & ' . $aiBots . ' hit bot AI/Search dipisahkan.',
            ),
            array(
                'metric' => 'Waktu Perhatian Aktif vs Durasi GA4',
                'tas'    => $aatTas . ' dtk (AAT)',
                'ga4'    => round($durGa4, 1) . ' dtk',
                'delta'  => (($aatTas - $durGa4) >= 0 ? '+' : '') . round($aatTas - $durGa4, 1) . ' dtk',
                'reason' => 'AAT hanya berdetak saat tab visible & aktif (idle <= 30d / game 90d), tidak terdistorsi tab menganggur.',
            ),
            array(
                'metric' => 'Kualitas Keterlibatan (Deep vs Engaged)',
                'tas'    => $deepTas . '% (Deep Engaged)',
                'ga4'    => round($engGa4, 1) . '% (Engaged >10d)',
                'delta'  => (($deepTas - $engGa4) >= 0 ? '+' : '') . round($deepTas - $engGa4, 1) . ' pp',
                'reason' => 'GA4 menghitung tab terbuka >10 detik sebagai Engaged; TAS mewajibkan baca progresif / aksi nyata.',
            ),
        ),
    );
}
