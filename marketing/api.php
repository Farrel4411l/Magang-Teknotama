<?php
/**
 * Tekno AI Marketing - Authenticated API Endpoint (PHP 7.2+ / PHP 8.3+ Compatible)
 */
define('TEKNOTAMA_MARKETING_INTERNAL', true);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/rbac_scopes.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer_notifier.php';
require_once __DIR__ . '/includes/ai_proxy.php';
require_once __DIR__ . '/includes/researcher.php';
require_once __DIR__ . '/includes/projects.php';
require_once __DIR__ . '/includes/analytics_store.php';
require_once __DIR__ . '/includes/tas_engine.php';
require_once __DIR__ . '/includes/decision_intelligence.php';
require_once __DIR__ . '/includes/google_api_client.php';
require_once __DIR__ . '/includes/seo_registry.php';
require_once __DIR__ . '/includes/seo_copilot.php';
require_once __DIR__ . '/includes/product_radar.php';
require_once __DIR__ . '/includes/banner_cms.php';

$config = tkt_mkt_load_config();
$action = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

if ($action === 'export_csv' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = tkt_mkt_require_auth(true);
    tkt_mkt_handle_export_csv($user);
    exit;
}

if ($action === 'analytics_export_workbench' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = tkt_mkt_require_auth(true);
    $_GET['module'] = 'analytics_workbench';
    tkt_mkt_handle_export_csv($user);
    exit;
}

if ($action === 'doc_view' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = tkt_mkt_require_auth(true);
    tkt_mkt_require_scope($user, 'b2b_crm', $config);
    tkt_mkt_handle_doc_view($user);
    exit;
}

// v9.0.1 Pre-auth Google OAuth2 Callback (Two-Hop SameSite=Strict & Zero Inline JS / Strict CSP)
if ($action === 'google_oauth_callback' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    tkt_mkt_send_security_headers(false);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $emitOauthBounce = function ($targetHref, $msgText) {
        $safeHref = htmlspecialchars($targetHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeMsg = htmlspecialchars($msgText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="robots" content="noindex, nofollow, noarchive">'
            . '<meta http-equiv="refresh" content="0;url=' . $safeHref . '">'
            . '<title>Menghubungkan Google OAuth2...</title></head>'
            . '<body><p>' . $safeMsg . ' <a href="' . $safeHref . '">Lanjutkan ke Pengaturan</a></p></body></html>';
        exit;
    };

    $oauthErr = isset($_GET['error']) ? trim((string) $_GET['error']) : '';
    if ($oauthErr !== '') {
        $emitOauthBounce('./index.php?oauth_err=denied#settings', 'Otorisasi Google dibatalkan.');
    }
    $state = isset($_GET['state']) ? trim((string) $_GET['state']) : '';
    $code = isset($_GET['code']) ? trim((string) $_GET['code']) : '';
    if (!preg_match('/^[a-f0-9]{64}$/', $state) || $code === '' || strlen($code) > 2048) {
        $emitOauthBounce('./index.php?oauth_err=invalid_state#settings', 'State atau kode OAuth2 tidak valid.');
    }

    $stateFile = __DIR__ . '/data/google_oauth_state.json';
    $savedRaw = is_file($stateFile) && is_readable($stateFile) ? @file_get_contents($stateFile) : false;
    $saved = is_string($savedRaw) ? json_decode($savedRaw, true) : null;
    if (!is_array($saved)
        || !isset($saved['state_hash'], $saved['exp'], $saved['stage'])
        || $saved['stage'] !== 'pending'
        || (int) $saved['exp'] < time()
        || !hash_equals((string) $saved['state_hash'], hash('sha256', $state))) {
        @unlink($stateFile);
        $emitOauthBounce('./index.php?oauth_err=expired#settings', 'Sesi otorisasi OAuth2 kedaluwarsa.');
    }

    $saved['stage'] = 'code_received';
    $saved['code_enc'] = tkt_mkt_encrypt_secret($code, $config);
    $saved['code_exp'] = time() + 90;
    tkt_mkt_atomic_write_file($stateFile, json_encode($saved));
    $emitOauthBounce('./index.php?oauth_finish=' . $state . '#settings', 'Menyelesaikan koneksi Google OAuth2...');
}

tkt_mkt_send_security_headers(true);

if ($action === 'health' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $curUser = tkt_mkt_current_user();
    $isAdmHealth = ($curUser !== null && tkt_mkt_is_admin_only(isset($curUser['role']) ? $curUser['role'] : 'staff'));
    if ($isAdmHealth) {
        tkt_mkt_send_json(array(
            'ok'                => true,
            'portal'            => 'Tekno AI Marketing',
            'status'            => 'ok',
            'php_version'       => PHP_VERSION,
            'setup_status'      => tkt_mkt_setup_status($config),
            'data_dir_writable' => is_writable(dirname(__FILE__) . '/data') || is_writable(__DIR__),
        ), 200);
    }
    tkt_mkt_send_json(array(
        'ok'     => true,
        'portal' => 'Tekno AI Marketing',
        'status' => 'ok',
    ), 200);
}

$user = tkt_mkt_require_auth(true);
$business = tkt_mkt_get_business_profile();

if ($action === 'bootstrap' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $userRole = tkt_mkt_normalize_role(isset($user['role']) ? $user['role'] : 'staff');
    $userScopes = tkt_mkt_normalize_user_scopes($user);
    $canCrm = tkt_mkt_user_can_access_crm($user);
    $allowedProps = tkt_mkt_user_allowed_properties($user);
    $canHub = count($allowedProps) > 0;
    $isAdminOnly = tkt_mkt_is_admin_only($userRole);
    $canManageUsers = tkt_mkt_is_privileged_role($userRole);
    $canSupervisor = tkt_mkt_is_supervisor_role($userRole);
    $canEditor = tkt_mkt_is_editor_role($userRole);

    $userOut = $user;
    $userOut['role'] = $userRole;
    $userOut['role_label'] = tkt_mkt_role_label($userRole);
    $userOut['scopes'] = $userScopes;
    $userOut['allowed_properties'] = $allowedProps;
    $userOut['can_access_crm'] = $canCrm;
    $userOut['can_access_hub'] = $canHub;
    $userOut['default_workspace'] = tkt_mkt_user_default_workspace($user);

    $allUsers = tkt_mkt_load_users();
    $teamMembers = array();
    $safeUsers = array();
    foreach ($allUsers as $u) {
        $uRole = tkt_mkt_normalize_role(isset($u['role']) ? $u['role'] : 'staff');
        $uScopes = tkt_mkt_normalize_user_scopes($u);
        if ($canCrm && !empty($u['active']) && tkt_mkt_user_can_access_crm(array('role' => $uRole, 'scopes' => $uScopes))) {
            $teamMembers[] = array(
                'username'   => isset($u['username']) ? $u['username'] : '',
                'full_name'  => isset($u['full_name']) ? $u['full_name'] : '',
                'role'       => $uRole,
                'role_label' => tkt_mkt_role_label($uRole),
            );
        }
        if ($canManageUsers) {
            $safeUsers[] = array(
                'user_id'       => isset($u['user_id']) ? $u['user_id'] : '',
                'username'      => isset($u['username']) ? $u['username'] : '',
                'full_name'     => isset($u['full_name']) ? $u['full_name'] : '',
                'email'         => isset($u['email']) ? (string) $u['email'] : '',
                'role'          => $uRole,
                'role_label'    => tkt_mkt_role_label($uRole),
                'scopes'        => $uScopes,
                'scope_labels'  => tkt_mkt_scope_labels_summary($uScopes),
                'active'        => !empty($u['active']),
                'last_login_at' => isset($u['last_login_at']) ? $u['last_login_at'] : '',
            );
        }
    }

    // SEC-V9-01: Partisi ketat payload CRM — user non-CRM (mis. teknogame) menerima 0 byte data klien/harga/BAST B2B!
    $leads = array();
    $recentUpdates = array();
    $trashSummary = array();
    $pricingOut = array();
    $outbound = array();
    $caseStudiesOut = array();
    $researchAccounts = array();
    $ignoredCompanies = array();
    $rssFeeds = array();
    $rssMeta = null;
    $marketSignals = array();
    $searchQuotaOut = array('total_used' => 0, 'monthly_limit' => 1000, 'remaining' => 1000);
    $prospectorCatalog = null;
    $funnelStats = null;
    $funnelCoach = null;
    $quotaOut = array('sent_count' => 0, 'daily_limit' => (int) $config['outbound_daily_limit'], 'remaining' => (int) $config['outbound_daily_limit']);

    if ($canCrm) {
        $rawLeads = tkt_mkt_read_json('leads', array());
        foreach ($rawLeads as $ld) {
            $norm = tkt_mkt_normalize_lead($ld);
            $waText = $norm['last_wa_draft'] !== ''
                ? $norm['last_wa_draft']
                : ('Halo Bapak/Ibu ' . $norm['pic_name'] . ' (' . $norm['company_name'] . '), saya dari tim ' . $business['company_name'] . ' menindaklanjuti kebutuhan ' . $norm['service_category'] . '.');
            $norm['wa_url'] = tkt_mkt_build_wa_url($norm['whatsapp'], $waText);
            $mapQuery = trim($norm['site_address'] !== '' ? $norm['site_address'] : ($norm['site_name'] !== '' ? $norm['site_name'] . ' ' . $norm['location'] : $norm['company_name'] . ' ' . $norm['location']));
            $norm['maps_url'] = $mapQuery !== '' ? ('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapQuery)) : '';
            $leads[] = $norm;

            if (!empty($norm['timeline']) && is_array($norm['timeline'])) {
                foreach (array_slice($norm['timeline'], 0, 3) as $tl) {
                    if (!is_array($tl) || empty($tl['reason'])) {
                        continue;
                    }
                    $recentUpdates[] = array(
                        'lead_id'      => $norm['lead_id'],
                        'company_name' => $norm['company_name'],
                        'site_name'    => $norm['site_name'],
                        'assigned_to'  => $norm['assigned_to'],
                        'status'       => $norm['status'],
                        'created_at'   => isset($tl['created_at']) ? (string) $tl['created_at'] : '',
                        'actor'        => isset($tl['actor']) ? (string) $tl['actor'] : '',
                        'type'         => isset($tl['type']) ? (string) $tl['type'] : 'followup',
                        'reason'       => (string) $tl['reason'],
                    );
                }
            }
        }
        usort($recentUpdates, function ($a, $b) {
            return strcmp((string) $b['created_at'], (string) $a['created_at']);
        });
        if (count($recentUpdates) > 8) {
            $recentUpdates = array_slice($recentUpdates, 0, 8);
        }

        $rawTrash = tkt_mkt_read_json('trash', array());
        if (is_array($rawTrash)) {
            foreach ($rawTrash as $tr) {
                if (!is_array($tr) || empty($tr['trash_id'])) {
                    continue;
                }
                $trashSummary[] = array(
                    'trash_id'   => (string) $tr['trash_id'],
                    'item_type'  => isset($tr['item_type']) ? (string) $tr['item_type'] : 'lead',
                    'lead_id'    => isset($tr['lead_id']) ? (string) $tr['lead_id'] : '',
                    'lead_name'  => isset($tr['lead_name']) ? (string) $tr['lead_name'] : '',
                    'doc_id'     => isset($tr['doc_id']) ? (string) $tr['doc_id'] : '',
                    'label'      => isset($tr['label']) ? (string) $tr['label'] : '',
                    'detail'     => isset($tr['detail']) ? (string) $tr['detail'] : '',
                    'deleted_at' => isset($tr['deleted_at']) ? (string) $tr['deleted_at'] : '',
                    'deleted_by' => isset($tr['deleted_by']) ? (string) $tr['deleted_by'] : '',
                );
            }
        }

        $pricingOut = tkt_mkt_read_json('pricing', array());
        $outbound = tkt_mkt_read_json('outbound', array());
        $caseStudiesOut = tkt_mkt_read_json('case_studies', array());
        $rawResearchAccounts = tkt_mkt_read_json('research_accounts', array());
        if (is_array($rawResearchAccounts)) {
            foreach ($rawResearchAccounts as $ra) {
                $researchAccounts[] = tkt_mkt_enrich_research_account($ra, $rawResearchAccounts);
            }
        }
        $rssFeeds = tkt_mkt_read_json('rss_feeds', array());
        $rawMarketSignals = tkt_mkt_read_json('market_signals', array());
        $ignoredCompanies = tkt_mkt_load_ignored_companies();
        if (is_array($rawMarketSignals)) {
            foreach ($rawMarketSignals as $ms) {
                if (!is_array($ms)) {
                    continue;
                }
                $detComp = isset($ms['detected_company']) ? trim((string) $ms['detected_company']) : '';
                if (empty($ms['signal_kind'])) {
                    $ms['signal_kind'] = $detComp !== '' ? 'company_opportunity' : 'market_trend';
                }
                if ($detComp !== '') {
                    $ms['collision'] = tkt_mkt_check_prospect_collision($detComp, '', $leads, $outbound, $researchAccounts, $ignoredCompanies);
                } else {
                    $ms['collision'] = array('status' => 'trend', 'label' => 'Info Tren', 'detail' => '');
                }
                $marketSignals[] = $ms;
            }
        }
        $rssMeta = tkt_mkt_get_rss_meta($rssFeeds, $marketSignals);
        $funnelTraffic = tkt_mkt_read_json('funnel_traffic', array('web_visits' => 0, 'boq_calculator_uses' => 0, 'period_label' => 'Bulan Berjalan'));
        $funnelStats = tkt_mkt_compute_funnel_stats($leads, $outbound, $researchAccounts, $marketSignals, $funnelTraffic);
        $funnelCoach = isset($funnelTraffic['last_coach']) && is_array($funnelTraffic['last_coach']) ? $funnelTraffic['last_coach'] : null;
        $searchQuotaOut = tkt_mkt_get_search_quota();
        $prospectorCatalog = tkt_mkt_prospector_catalog();
        $quotaOut = tkt_mkt_get_outbound_quota($config);
    }

    $saEmail = '';
    if (!empty($config['google_sa_json'])) {
        $parsedSa = tkt_mkt_google_parse_service_account($config['google_sa_json']);
        if (!empty($parsedSa['ok'])) {
            $saEmail = (string) $parsedSa['client_email'];
        }
    }

    $analyticsSyncState = array();
    $syncStateFile = __DIR__ . '/data/analytics_sync_state.json';
    if (is_file($syncStateFile) && is_readable($syncStateFile)) {
        $decSync = json_decode((string) @file_get_contents($syncStateFile), true);
        if (is_array($decSync)) {
            $analyticsSyncState = $decSync;
        }
    }

    $bootstrapPayload = array(
        'ok'                => true,
        'user'              => $userOut,
        'permissions'       => array(
            'can_manage_users'            => $canManageUsers,
            'can_manage_system'           => $isAdminOnly,
            'can_manage_pricing'          => $canCrm && $canSupervisor,
            'can_purge_trash'             => $canCrm && $canSupervisor,
            'can_manage_workspace_config' => $canCrm && $canSupervisor,
            'can_access_crm'              => $canCrm,
            'can_access_hub'              => $canHub,
            'can_edit_seo_draft'          => $canHub && $canEditor,
            'can_publish_seo'             => $canHub && $canSupervisor,
            'can_sync_analytics'          => $canHub && $canSupervisor,
            'can_manage_analytics_config' => $isAdminOnly,
        ),
        'workspace'         => array(
            'default_workspace'  => $userOut['default_workspace'],
            'can_access_crm'     => $canCrm,
            'can_access_hub'     => $canHub,
            'scopes'             => $userScopes,
            'allowed_properties' => $allowedProps,
            'scope_catalog'      => tkt_mkt_scope_catalog(),
            'analytics_ready'    => tkt_mkt_google_has_credentials($config),
            'analytics_last_at'  => isset($analyticsSyncState['last_run_at']) ? (string) $analyticsSyncState['last_run_at'] : '',
        ),
        'csrf_token'        => tkt_mkt_get_csrf_token(),
        'business'          => $business,
        'leads'             => $leads,
        'recent_updates'    => $recentUpdates,
        'trash'             => $trashSummary,
        'trash_count'       => count($trashSummary),
        'pricing'           => $pricingOut,
        'outbound'          => $outbound,
        'case_studies'      => $caseStudiesOut,
        'research_accounts' => $researchAccounts,
        'ignored_companies' => $ignoredCompanies,
        'ignored_count'     => count($ignoredCompanies),
        'rss_feeds'         => $rssFeeds,
        'rss_meta'          => $rssMeta,
        'market_signals'    => $marketSignals,
        'search_quota'      => $searchQuotaOut,
        'prospector_catalog'=> $prospectorCatalog,
        'funnel_stats'      => $funnelStats,
        'funnel_coach'      => $funnelCoach,
        'logs'              => $isAdminOnly ? array_slice(tkt_mkt_read_json('logs', array()), 0, 80) : array(),
        'quota'             => $quotaOut,
        'team_members'      => $teamMembers,
        'users'             => $safeUsers,
        'integrations'      => array(
            'parent_secrets_found'       => $isAdminOnly ? !empty($config['parent_secrets_found']) : false,
            'ai_groq_ready'              => !empty($config['groq_api_key']),
            'ai_gemini_ready'            => !empty($config['gemini_api_key']),
            'ai_openrouter_ready'        => !empty($config['openrouter_api_key']),
            'search_tavily_ready'        => !empty($config['tavily_api_key']),
            'search_serper_ready'        => !empty($config['serper_api_key']),
            'cron_configured'            => !empty($config['cron_secret']),
            'telegram_configured'        => !empty($config['telegram_bot_token']) && !empty($config['telegram_chat_id']),
            'telegram_chat_id'           => $isAdminOnly && isset($config['telegram_chat_id']) ? (string) $config['telegram_chat_id'] : '',
            'gas_configured'             => !empty($config['gas_webhook_url']),
            'gas_webhook_url'            => $isAdminOnly && isset($config['gas_webhook_url']) ? (string) $config['gas_webhook_url'] : '',
            'gdrive_folder_url'          => $canCrm && isset($config['gdrive_folder_url']) ? (string) $config['gdrive_folder_url'] : '',
            'gsheet_url'                 => $canCrm && isset($config['gsheet_url']) ? (string) $config['gsheet_url'] : '',
            'outbound_daily_limit'       => (int) $config['outbound_daily_limit'],
            'email_reply_to'             => $isAdminOnly ? (string) $config['email_reply_to'] : '',
            'alert_email_to'             => $isAdminOnly ? (string) $config['alert_email_to'] : '',
            'google_sa_configured'       => !empty($config['google_sa_json']),
            'google_sa_email'            => $isAdminOnly ? $saEmail : '',
            'google_auth_mode'           => tkt_mkt_google_active_auth_mode($config),
            'google_oauth_client_id'     => $isAdminOnly ? (string) $config['google_oauth_client_id'] : '',
            'google_oauth_secret_set'    => $isAdminOnly ? !empty($config['google_oauth_client_secret']) : false,
            'google_oauth_connected'     => (!empty($config['google_oauth_client_id']) && !empty($config['google_oauth_client_secret']) && !empty($config['google_oauth_refresh_token'])),
            'google_oauth_email'         => $isAdminOnly ? (string) $config['google_oauth_account_email'] : '',
            'google_oauth_published'     => $isAdminOnly ? !empty($config['google_oauth_published']) : false,
            'google_oauth_redirect_uri'  => $isAdminOnly ? tkt_mkt_google_oauth_redirect_uri() : '',
            'gsc_site_url'               => $isAdminOnly ? (string) $config['gsc_site_url'] : '',
            'ga4_main_property_id'       => $isAdminOnly ? (string) $config['ga4_main_property_id'] : '',
            'ga4_override_teknogame'     => $isAdminOnly ? (string) $config['ga4_override_teknogame'] : '',
            'ga4_override_teknotools'    => $isAdminOnly ? (string) $config['ga4_override_teknotools'] : '',
            'ga4_override_teknoresearch' => $isAdminOnly ? (string) $config['ga4_override_teknoresearch'] : '',
            'ga4_override_teknotaxai'    => $isAdminOnly ? (string) $config['ga4_override_teknotaxai'] : '',
        ),
        'auto_scheduler'    => $canCrm ? tkt_mkt_read_auto_scheduler_status($config) : null,
    );
    $bootstrapJson = json_encode($bootstrapPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    http_response_code(200);
    echo $bootstrapJson !== false ? $bootstrapJson : '{"ok":true}';
    if (tkt_mkt_finish_http_request()) {
        @ignore_user_abort(true);
        @set_time_limit(25);
        if ($canCrm) {
            tkt_mkt_maybe_run_auto_tasks($config, $business, 'auto_bootstrap', 180);
        }
        if ($canHub) {
            $bgPdo = tkt_mkt_analytics_pdo($config);
            if ($bgPdo instanceof PDO) {
                tkt_tas_drain_buffer($bgPdo, 12);
            }
            if (tkt_mkt_google_has_credentials($config)) {
                tkt_mkt_maybe_run_analytics_sync($config, 'auto_bootstrap', 14400);
            }
        }
    }
    exit;
}

// v9.0 / v10.0 / v10.1 Read-only GET endpoints (Analytics Hub, TeknoAnalyticSystem, SEO CMS, Copilot, Product Radar & Banners)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($action, array('analytics_dashboard', 'tas_live_pulse', 'seo_pages_list', 'seo_page_detail', 'seo_export_git_patch', 'copilot_opportunities', 'product_radar_overview', 'banner_list'), true)) {
    $pdo = tkt_mkt_analytics_pdo($config);
    if (!($pdo instanceof PDO)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Database PDO SQLite3 tidak aktif di server.'), 500);
    }

    if ($action === 'tas_live_pulse') {
        $reqProp = isset($_GET['property_id']) ? (string) $_GET['property_id'] : 'all';
        $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
        tkt_tas_drain_buffer($pdo, 6);
        tkt_mkt_send_json(array(
            'ok'      => true,
            'live_5m' => tkt_tas_read_live_pulse($targetProps),
        ), 200);
    }

    if ($action === 'analytics_dashboard') {
        $reqProp = isset($_GET['property_id']) ? (string) $_GET['property_id'] : 'all';
        $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
        $startDate = isset($_GET['start_date']) ? (string) $_GET['start_date'] : '';
        $endDate = isset($_GET['end_date']) ? (string) $_GET['end_date'] : '';
        $comparePrev = !isset($_GET['compare']) || $_GET['compare'] !== '0';
        $data = tkt_mkt_analytics_query_dashboard($pdo, $targetProps, $startDate, $endDate, $comparePrev, array(
            'include_crm_stages' => tkt_mkt_user_can_access_crm($user),
        ));
        tkt_mkt_send_json($data, !empty($data['ok']) ? 200 : 500);
    }

    if ($action === 'seo_pages_list') {
        $reqProp = isset($_GET['property_id']) ? (string) $_GET['property_id'] : '';
        $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
        $pid = $targetProps[0];

        $cntStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM seo_pages_registry WHERE property_id = ?');
        $cntStmt->execute(array($pid));
        $cntRow = $cntStmt->fetch();
        if (!is_array($cntRow) || (int) $cntRow['c'] === 0) {
            tkt_seo_scan_property_inventory($pdo, $pid);
        }

        $stmt = $pdo->prepare('SELECT * FROM seo_pages_registry WHERE property_id = ? ORDER BY is_money_page DESC, url_path ASC');
        $stmt->execute(array($pid));
        $rows = $stmt->fetchAll();

        // Attach 28d GSC summary per page_path
        $gStart = date('Y-m-d', strtotime('-27 days'));
        $gEnd = date('Y-m-d');
        $gStmt = $pdo->prepare('SELECT page_path, COALESCE(SUM(impressions),0) AS imp, COALESCE(SUM(clicks),0) AS clk, COALESCE(SUM(avg_position*impressions),0) AS pos_w FROM analytics_gsc_page_queries WHERE property_id = ? AND metric_date >= ? AND metric_date <= ? GROUP BY page_path');
        $gStmt->execute(array($pid, $gStart, $gEnd));
        $gMap = array();
        foreach ($gStmt->fetchAll() as $gr) {
            $imp = (int) $gr['imp'];
            $clk = (int) $gr['clk'];
            $gMap[$gr['page_path']] = array(
                'impressions'  => $imp,
                'clicks'       => $clk,
                'ctr'          => $imp > 0 ? round(($clk / $imp) * 100, 2) : 0.0,
                'avg_position' => $imp > 0 ? round(((float) $gr['pos_w']) / $imp, 1) : 0.0,
            );
        }
        foreach ($rows as $idx => $r) {
            $effTitle = $r['override_title'] !== '' ? (string) $r['override_title'] : (string) $r['baseline_title'];
            $rows[$idx]['h1_score'] = tkt_seo_compute_h1_alignment($effTitle, (string) $r['detected_h1']);
            $rows[$idx]['gsc_28d'] = isset($gMap[$r['url_path']]) ? $gMap[$r['url_path']] : array('impressions' => 0, 'clicks' => 0, 'ctr' => 0.0, 'avg_position' => 0.0);
        }
        tkt_mkt_send_json(array('ok' => true, 'property_id' => $pid, 'pages' => $rows), 200);
    }

    if ($action === 'seo_page_detail') {
        $reqProp = isset($_GET['property_id']) ? (string) $_GET['property_id'] : '';
        $pageKey = isset($_GET['page_key']) ? preg_replace('/[^a-f0-9]/i', '', (string) $_GET['page_key']) : '';
        $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
        $pid = $targetProps[0];
        $page = tkt_seo_get_page_row($pdo, $pid, $pageKey);
        if ($page === null) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Halaman tidak ditemukan.'), 404);
        }
        $revStmt = $pdo->prepare('SELECT id, revision_no, action_type, before_json, after_json, note, actor_username, created_at FROM seo_revisions WHERE property_id = ? AND page_key = ? ORDER BY id DESC LIMIT 30');
        $revStmt->execute(array($pid, $pageKey));
        $revs = $revStmt->fetchAll();

        $effTitle = $page['override_title'] !== '' ? (string) $page['override_title'] : (string) $page['baseline_title'];
        $effDesc = $page['override_description'] !== '' ? (string) $page['override_description'] : (string) $page['baseline_description'];
        $page['metrics'] = array(
            'title_len' => tkt_seo_utf8_len($effTitle),
            'title_px'  => tkt_seo_estimate_serp_px($effTitle, true),
            'desc_len'  => tkt_seo_utf8_len($effDesc),
            'desc_px'   => tkt_seo_estimate_serp_px($effDesc, false),
            'h1_score'  => tkt_seo_compute_h1_alignment($effTitle, (string) $page['detected_h1']),
        );
        tkt_mkt_send_json(array('ok' => true, 'page' => $page, 'revisions' => $revs), 200);
    }

    if ($action === 'seo_export_git_patch') {
        if (!tkt_mkt_is_supervisor_role(isset($user['role']) ? $user['role'] : 'staff')) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Hanya Ketua Divisi, CEO, atau Admin IT yang dapat mengunduh patch Git.'), 403);
        }
        $reqProp = isset($_GET['property_id']) ? (string) $_GET['property_id'] : '';
        $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
        $bundle = tkt_seo_export_patch_bundle($pdo, $targetProps[0]);
        tkt_mkt_send_json(array('ok' => true, 'bundle' => $bundle), 200);
    }

    if ($action === 'banner_list') {
        if (!tkt_mkt_user_can_access_hub($user)) {
            tkt_mkt_require_property_scope($user, 'all', $config);
        }
        $banners = tkt_banner_list_for_user($user);
        tkt_mkt_send_json(array(
            'ok'                 => true,
            'banners'            => $banners,
            'themes'             => tkt_banner_allowed_themes(),
            'allowed_properties' => tkt_mkt_user_allowed_properties($user),
            'can_manage'         => tkt_mkt_is_supervisor_role(isset($user['role']) ? $user['role'] : 'staff'),
        ), 200);
    }

    if ($action === 'copilot_opportunities') {
        $reqProp = isset($_GET['property_id']) ? (string) $_GET['property_id'] : 'all';
        $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
        $sd = tkt_copilot_find_striking_distance($pdo, $targetProps, 28);
        $trends = tkt_copilot_fetch_trends($pdo, $targetProps, $config);
        $exps = tkt_copilot_evaluate_experiments($pdo, $targetProps);
        tkt_mkt_send_json(array(
            'ok'                => true,
            'properties'        => $targetProps,
            'striking_distance' => $sd,
            'trends'            => $trends,
            'experiments'       => $exps,
        ), 200);
    }

    if ($action === 'product_radar_overview') {
        $reqProp = isset($_GET['property_id']) ? trim((string) $_GET['property_id']) : '';
        if ($reqProp !== 'teknogame' && $reqProp !== 'teknotools') {
            $allowed = tkt_mkt_user_allowed_properties($user);
            if (in_array('teknogame', $allowed, true)) {
                $reqProp = 'teknogame';
            } elseif (in_array('teknotools', $allowed, true)) {
                $reqProp = 'teknotools';
            } else {
                tkt_mkt_log('radar', 'SECURITY', 'Akses product_radar_overview ditolak (403) untuk @' . $user['username'], $user['username'], $config);
                tkt_mkt_send_json(array('ok' => false, 'error' => 'Akses ditolak. Radar Ide Produk khusus pemegang label TeknoGame atau TeknoTools.'), 403);
            }
        }
        $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
        if ($pdo instanceof PDO) {
            tkt_tas_drain_buffer($pdo, 6);
        }
        $res = tkt_radar_build_opportunities($pdo, $targetProps[0], $config, false);
        tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    tkt_mkt_send_json(array('ok' => false, 'error' => 'Method not allowed.'), 405);
}

// Multipart upload untuk Dokumentasi Lapangan (Foto / PDF BAST / Video pendek <= 10MB)
if ($action === 'doc_upload') {
    tkt_mkt_require_scope($user, 'b2b_crm', $config);
    $csrfHeader = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? (string) $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    $csrfPost = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if (!tkt_mkt_verify_csrf($csrfHeader !== '' ? $csrfHeader : $csrfPost)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Token keamanan CSRF tidak valid. Muat ulang halaman.'), 403);
    }

    $leadId = tkt_mkt_clean_text(isset($_POST['lead_id']) ? $_POST['lead_id'] : '', 40);
    $rawLead = $leadId !== '' ? tkt_mkt_find_item('leads', 'lead_id', $leadId) : null;
    if ($rawLead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Data site / proyek tidak ditemukan.'), 404);
    }
    if (empty($_FILES['file'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Pilih file foto, PDF BAST, atau video pendek terlebih dahulu (atau file melebihi batas upload server).'), 422);
    }

    $lead = tkt_mkt_normalize_lead($rawLead);
    $title = isset($_POST['title']) ? (string) $_POST['title'] : '';
    $caption = isset($_POST['caption']) ? (string) $_POST['caption'] : '';
    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];

    $stored = tkt_mkt_validate_and_store_upload($lead['lead_id'], $_FILES['file'], $title, $caption, $actor);
    if (empty($stored['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => $stored['error']), 422);
    }

    $att = $stored['attachment'];
    array_unshift($lead['attachments'], $att);
    tkt_mkt_append_timeline($lead, tkt_mkt_make_timeline_entry(
        $actor,
        'doc_upload',
        '',
        'Mengunggah dokumentasi (' . strtoupper($att['kind']) . '): ' . $att['title'] . ($att['caption'] !== '' ? ' — ' . $att['caption'] : ''),
        ''
    ));

    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_log('documents', 'INFO', 'Dokumentasi diunggah ke ' . $lead['lead_id'] . ': ' . $att['title'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'attachment' => $att, 'item' => $lead), 200);
}

// Multipart upload untuk Poster Banner Hari Raya & Promo (JPG/PNG/WebP <= 2MB, GD re-encode)
if ($action === 'banner_upload_image') {
    $csrfHeader = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? (string) $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    $csrfPost = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if (!tkt_mkt_verify_csrf($csrfHeader !== '' ? $csrfHeader : $csrfPost)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Token keamanan CSRF tidak valid. Muat ulang halaman.'), 403);
    }
    if (!tkt_mkt_check_rate_limit('banner_upload_' . $user['username'], 10, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas upload poster banner sementara tercapai.'), 429);
    }
    if (empty($_FILES['image'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Pilih file gambar JPG, PNG, atau WebP terlebih dahulu.'), 422);
    }
    $upRes = tkt_banner_upload_image($_FILES['image'], $user, $config);
    tkt_mkt_send_json($upRes, !empty($upRes['ok']) ? 200 : (isset($upRes['status']) ? $upRes['status'] : 422));
}

$raw = file_get_contents('php://input', false, null, 0, 524289);
if (!is_string($raw)) {
    $raw = '';
}
if (strlen($raw) > 524288) {
    tkt_mkt_send_json(array('ok' => false, 'error' => 'Ukuran payload JSON melebihi batas maksimum (512 KB).'), 413);
}
$input = json_decode($raw, true);
if (!is_array($input)) {
    tkt_mkt_send_json(array('ok' => false, 'error' => 'Payload JSON tidak valid.'), 400);
}

$csrfHeader = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? (string) $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
$csrfBody = isset($input['csrf_token']) ? (string) $input['csrf_token'] : '';
if (!tkt_mkt_verify_csrf($csrfHeader !== '' ? $csrfHeader : $csrfBody)) {
    tkt_mkt_log('auth', 'SECURITY', 'CSRF verification failed on action ' . $action . ' by @' . $user['username'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => false, 'error' => 'Token keamanan CSRF tidak valid. Muat ulang halaman.'), 403);
}

/* ============================================================================
 * HELPER PENYIMPANAN ATOMIK UMUM
 * ============================================================================ */

function tkt_mkt_upsert_item($storeKey, $idField, $record, $prepend)
{
    $res = tkt_mkt_mutate_json($storeKey, array(), function ($items) use ($idField, $record, $prepend) {
        if (!is_array($items)) {
            $items = array();
        }
        $found = -1;
        foreach ($items as $idx => $existing) {
            if (isset($existing[$idField]) && $existing[$idField] === $record[$idField]) {
                $found = $idx;
                break;
            }
        }
        if ($found >= 0) {
            $items[$found] = $record;
        } elseif ($prepend) {
            array_unshift($items, $record);
        } else {
            $items[] = $record;
        }
        $norm = array_values($items);
        return array(
            'data'   => $norm,
            'write'  => true,
            'result' => array('items' => $norm, 'mode' => ($found >= 0 ? 'updated' : 'created')),
        );
    });
    return is_array($res) ? $res : array('items' => array(), 'mode' => 'created');
}

function tkt_mkt_find_item($storeKey, $idField, $idValue)
{
    $items = tkt_mkt_read_json($storeKey, array());
    foreach ($items as $item) {
        if (isset($item[$idField]) && $item[$idField] === $idValue) {
            return $item;
        }
    }
    return null;
}

function tkt_mkt_delete_item($storeKey, $idField, $idValue)
{
    $res = tkt_mkt_mutate_json($storeKey, array(), function ($items) use ($idField, $idValue) {
        if (!is_array($items)) {
            $items = array();
        }
        $filtered = array();
        $deleted = false;
        foreach ($items as $item) {
            if (isset($item[$idField]) && $item[$idField] === $idValue) {
                $deleted = true;
                continue;
            }
            $filtered[] = $item;
        }
        return array(
            'data'   => $filtered,
            'write'  => $deleted,
            'result' => array('items' => $filtered, 'deleted' => $deleted),
        );
    });
    return is_array($res) ? $res : array('items' => array(), 'deleted' => false);
}

function tkt_mkt_require_admin_role($user)
{
    $role = isset($user['role']) ? $user['role'] : 'staff';
    if (!tkt_mkt_is_privileged_role($role)) {
        tkt_mkt_log('auth', 'SECURITY', 'Akses admin/CEO ditolak (403) untuk @' . (isset($user['username']) ? $user['username'] : '?'), isset($user['username']) ? $user['username'] : 'system', null);
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akses ditolak. Fitur manajemen tim ini khusus CEO / Direksi atau Admin IT.'), 403);
    }
}

function tkt_mkt_require_admin_only($user)
{
    $role = isset($user['role']) ? $user['role'] : 'staff';
    if (!tkt_mkt_is_admin_only($role)) {
        tkt_mkt_log('auth', 'SECURITY', 'Akses Admin IT ditolak (403) untuk @' . (isset($user['username']) ? $user['username'] : '?'), isset($user['username']) ? $user['username'] : 'system', null);
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akses ditolak. Pengaturan teknis ini khusus Admin IT.'), 403);
    }
}

function tkt_mkt_require_supervisor_role($user)
{
    $role = isset($user['role']) ? $user['role'] : 'staff';
    if (!tkt_mkt_is_supervisor_role($role)) {
        tkt_mkt_log('auth', 'SECURITY', 'Akses supervisor ditolak (403) untuk @' . (isset($user['username']) ? $user['username'] : '?'), isset($user['username']) ? $user['username'] : 'system', null);
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akses ditolak. Tindakan ini khusus Ketua Marketing, CEO / Direksi, atau Admin IT.'), 403);
    }
}

function tkt_mkt_trash_push($entry)
{
    tkt_mkt_mutate_json('trash', array(), function ($items) use ($entry) {
        if (!is_array($items)) {
            $items = array();
        }
        array_unshift($items, $entry);
        return array('data' => $items, 'write' => true, 'result' => true);
    });
}

function tkt_mkt_is_upload_referenced($leadId, $filename, $leads, $trashItems)
{
    $safeLead = (string) $leadId;
    $safeFile = basename((string) $filename);
    if ($safeLead === '' || $safeFile === '') {
        return false;
    }
    foreach ($leads as $ld) {
        if (!is_array($ld) || !isset($ld['lead_id']) || (string) $ld['lead_id'] !== $safeLead) {
            continue;
        }
        if (!empty($ld['attachments']) && is_array($ld['attachments'])) {
            foreach ($ld['attachments'] as $att) {
                if (!empty($att['filename']) && basename((string) $att['filename']) === $safeFile) {
                    return true;
                }
            }
        }
    }
    foreach ($trashItems as $tr) {
        if (!is_array($tr) || !isset($tr['lead_id']) || (string) $tr['lead_id'] !== $safeLead) {
            continue;
        }
        $tType = isset($tr['item_type']) ? (string) $tr['item_type'] : '';
        $payload = isset($tr['payload']) && is_array($tr['payload']) ? $tr['payload'] : array();
        if ($tType === 'document' && !empty($payload['filename']) && basename((string) $payload['filename']) === $safeFile) {
            return true;
        }
        if ($tType === 'lead' && !empty($payload['attachments']) && is_array($payload['attachments'])) {
            foreach ($payload['attachments'] as $att) {
                if (!empty($att['filename']) && basename((string) $att['filename']) === $safeFile) {
                    return true;
                }
            }
        }
    }
    return false;
}

function tkt_mkt_count_active_privileged($users, $excludeUserId)
{
    $count = 0;
    foreach ($users as $u) {
        if ($excludeUserId !== '' && isset($u['user_id']) && $u['user_id'] === $excludeUserId) {
            continue;
        }
        $r = tkt_mkt_normalize_role(isset($u['role']) ? $u['role'] : 'staff');
        if (!empty($u['active']) && tkt_mkt_is_privileged_role($r)) {
            $count++;
        }
    }
    return $count;
}

function tkt_mkt_run_rss_scan($config, $business, $user, $autoQueueProspects)
{
    $actor = is_array($user) && !empty($user['username']) ? (string) $user['username'] : 'system';
    return tkt_mkt_execute_rss_scan($config, $business, $actor, (bool) $autoQueueProspects);
}

/* ============================================================================
 * ROUTER ACTIONS (v9.0: SEC-V9-01 Server-Side Scope Gate)
 * ============================================================================ */

$tktCrmScopedPrefixes = array('lead_', 'trash_', 'doc_', 'pricing_', 'estimate_', 'outbound_', 'casestudy_', 'research_', 'rss_', 'funnel_');
$tktCrmScopedExact = array('signal_delete', 'sync_gas', 'reminders_test_dispatch');
$isCrmAction = in_array($action, $tktCrmScopedExact, true);
if (!$isCrmAction) {
    foreach ($tktCrmScopedPrefixes as $pref) {
        if (strpos($action, $pref) === 0) {
            $isCrmAction = true;
            break;
        }
    }
}
if ($isCrmAction) {
    tkt_mkt_require_scope($user, 'b2b_crm', $config);
}

// ============================================================================
// v9.0 POST ACTIONS: ANALYTICS HUB, SEO CMS (9B/9C) & SMART COPILOT (9D)
// ============================================================================
if ($action === 'analytics_config_save') {
    tkt_mkt_require_admin_only($user);
    $current = tkt_mkt_read_json('integrations', array());
    if (!is_array($current)) {
        $current = array();
    }
    // Quick flag-only update (never overwrites existing OAuth/GSC/GA4 fields)
    if (!empty($input['only_oauth_published_flag'])) {
        $current['google_oauth_published'] = !empty($input['google_oauth_published']) ? '1' : '';
        tkt_mkt_write_json('integrations', $current);
        tkt_mkt_log('analytics', 'INFO', 'Status publish OAuth2 Google diperbarui: ' . ($current['google_oauth_published'] === '1' ? 'Published' : 'Testing'), $user['username'], $config);
        tkt_mkt_send_json(array('ok' => true, 'google_oauth_published' => ($current['google_oauth_published'] === '1')), 200);
    }
    $gscRaw = trim((string) (isset($input['gsc_site_url']) ? $input['gsc_site_url'] : 'https://teknotama.com/'));
    $gscValid = tkt_mkt_google_validate_gsc_site_url($gscRaw);
    if ($gscValid === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'GSC Site URL hanya mengizinkan domain teknotama.com (contoh: https://teknotama.com/).'), 422);
    }

    $validatePropNum = function ($val) {
        $d = trim((string) $val);
        if ($d === '') {
            return '';
        }
        return preg_match('/^\d{5,15}$/', $d) ? $d : false;
    };
    $ga4Main = $validatePropNum(isset($input['ga4_main_property_id']) ? $input['ga4_main_property_id'] : '');
    $ovGame = $validatePropNum(isset($input['ga4_override_teknogame']) ? $input['ga4_override_teknogame'] : '');
    $ovTools = $validatePropNum(isset($input['ga4_override_teknotools']) ? $input['ga4_override_teknotools'] : '');
    $ovRes = $validatePropNum(isset($input['ga4_override_teknoresearch']) ? $input['ga4_override_teknoresearch'] : '');
    $ovTax = $validatePropNum(isset($input['ga4_override_teknotaxai']) ? $input['ga4_override_teknotaxai'] : '');
    if ($ga4Main === false || $ovGame === false || $ovTools === false || $ovRes === false || $ovTax === false) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'GA4 Property ID harus berupa angka 5–15 digit (atau kosongkan bila belum ada).'), 422);
    }

    $saInput = isset($input['google_sa_json']) ? trim((string) $input['google_sa_json']) : '';
    if (!empty($input['clear_google_sa_json'])) {
        $current['google_sa_json_enc'] = '';
    } elseif ($saInput !== '') {
        $parsedSa = tkt_mkt_google_parse_service_account($saInput);
        if (empty($parsedSa['ok'])) {
            tkt_mkt_send_json(array('ok' => false, 'error' => $parsedSa['error']), 422);
        }
        $current['google_sa_json_enc'] = tkt_mkt_encrypt_secret($saInput, $config);
    }
    unset($current['google_sa_json']);

    // v9.0.1 OAuth2 Read-Only Credentials (AES-256-GCM v2:)
    if (array_key_exists('google_oauth_client_id', $input)) {
        $oauthCid = trim((string) $input['google_oauth_client_id']);
        if (strlen($oauthCid) > 200) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'OAuth 2.0 Client ID terlalu panjang.'), 422);
        }
        $current['google_oauth_client_id'] = $oauthCid;
    }
    $oauthSec = isset($input['google_oauth_client_secret']) ? trim((string) $input['google_oauth_client_secret']) : '';
    if ($oauthSec !== '') {
        if (strlen($oauthSec) > 300) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'OAuth 2.0 Client Secret terlalu panjang.'), 422);
        }
        $current['google_oauth_client_secret_enc'] = tkt_mkt_encrypt_secret($oauthSec, $config);
    }
    $oauthRef = isset($input['google_oauth_refresh_token']) ? trim((string) $input['google_oauth_refresh_token']) : '';
    if ($oauthRef !== '') {
        if (strlen($oauthRef) > 1024) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Refresh Token terlalu panjang.'), 422);
        }
        $current['google_oauth_refresh_token_enc'] = tkt_mkt_encrypt_secret($oauthRef, $config);
    }
    if (!empty($input['clear_google_oauth'])) {
        $current['google_oauth_refresh_token_enc'] = '';
        $current['google_oauth_account_email'] = '';
        $current['google_oauth_published'] = '';
    }
    if (array_key_exists('google_oauth_published', $input)) {
        $current['google_oauth_published'] = !empty($input['google_oauth_published']) ? '1' : '';
    }
    unset($current['google_oauth_client_secret'], $current['google_oauth_refresh_token']);

    $current['gsc_site_url'] = $gscValid;
    $current['ga4_main_property_id'] = (string) $ga4Main;
    $current['ga4_override_teknogame'] = (string) $ovGame;
    $current['ga4_override_teknotools'] = (string) $ovTools;
    $current['ga4_override_teknoresearch'] = (string) $ovRes;
    $current['ga4_override_teknotaxai'] = (string) $ovTax;
    tkt_mkt_write_json('integrations', $current);
    $tokCache = __DIR__ . '/data/google_oauth_cache.json';
    if (is_file($tokCache)) {
        @unlink($tokCache);
    }
    tkt_mkt_log('analytics', 'INFO', 'Konfigurasi integrasi Google Analytics & Search Console diperbarui', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true), 200);
}

if ($action === 'google_oauth_start') {
    tkt_mkt_require_admin_only($user);
    if (!tkt_mkt_check_rate_limit('google_oauth_start_' . $user['username'], 10, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Terlalu banyak percobaan koneksi OAuth2. Tunggu beberapa menit.'), 429);
    }
    if (empty($config['google_oauth_client_id']) || empty($config['google_oauth_client_secret'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Simpan OAuth 2.0 Client ID dan Client Secret terlebih dahulu.'), 422);
    }
    $state = bin2hex(random_bytes(32));
    $redirectUri = tkt_mkt_google_oauth_redirect_uri();
    $built = tkt_mkt_google_oauth_build_auth_url($config, $state, $redirectUri);
    if (empty($built['ok'])) {
        tkt_mkt_send_json($built, 422);
    }
    $stateFile = __DIR__ . '/data/google_oauth_state.json';
    tkt_mkt_ensure_deny_htaccess(dirname($stateFile));
    tkt_mkt_atomic_write_file($stateFile, json_encode(array(
        'state_hash'   => hash('sha256', $state),
        'username'     => (string) $user['username'],
        'redirect_uri' => $redirectUri,
        'stage'        => 'pending',
        'exp'          => time() + 600,
    )));
    tkt_mkt_log('analytics', 'INFO', 'Memulai otorisasi Google OAuth2 Read-Only', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'auth_url' => $built['auth_url'], 'redirect_uri' => $redirectUri), 200);
}

if ($action === 'google_oauth_finish') {
    tkt_mkt_require_admin_only($user);
    $state = isset($input['state']) ? trim((string) $input['state']) : '';
    $stateFile = __DIR__ . '/data/google_oauth_state.json';
    if (!preg_match('/^[a-f0-9]{64}$/', $state) || !is_file($stateFile) || !is_readable($stateFile)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Sesi OAuth2 tidak ditemukan atau sudah digunakan.'), 422);
    }
    $savedRaw = @file_get_contents($stateFile);
    $saved = is_string($savedRaw) ? json_decode($savedRaw, true) : null;
    @unlink($stateFile); // Single-use anti-replay
    if (!is_array($saved)
        || !isset($saved['state_hash'], $saved['stage'], $saved['code_enc'], $saved['code_exp'], $saved['username'])
        || $saved['stage'] !== 'code_received'
        || (int) $saved['code_exp'] < time()
        || !hash_equals((string) $saved['state_hash'], hash('sha256', $state))) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Kode OAuth2 kedaluwarsa atau state tidak cocok. Silakan hubungkan ulang.'), 422);
    }
    if (!hash_equals((string) $saved['username'], (string) $user['username'])) {
        tkt_mkt_log('analytics', 'SECURITY', 'Mismatch user pada google_oauth_finish ditolak', $user['username'], $config);
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Sesi pengguna tidak cocok dengan pemrakarsa OAuth2.'), 403);
    }
    $code = tkt_mkt_decrypt_secret((string) $saved['code_enc'], $config);
    if ($code === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Gagal mendekripsi kode otorisasi Google.'), 422);
    }
    $redirectUri = isset($saved['redirect_uri']) ? (string) $saved['redirect_uri'] : tkt_mkt_google_oauth_redirect_uri();
    $ex = tkt_mkt_google_oauth_exchange_code($config, $code, $redirectUri);
    if (empty($ex['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => isset($ex['error']) ? $ex['error'] : 'Pertukaran kode OAuth2 gagal.'), 400);
    }
    $refreshTok = isset($ex['refresh_token']) ? trim((string) $ex['refresh_token']) : '';
    if ($refreshTok === '' && empty($config['google_oauth_refresh_token'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Google tidak mengembalikan refresh_token. Cabut akses lama di Akun Google lalu coba hubungkan ulang.'), 400);
    }
    $current = tkt_mkt_read_json('integrations', array());
    if (!is_array($current)) {
        $current = array();
    }
    if ($refreshTok !== '') {
        $current['google_oauth_refresh_token_enc'] = tkt_mkt_encrypt_secret($refreshTok, $config);
    }
    if (!empty($ex['email'])) {
        $current['google_oauth_account_email'] = (string) $ex['email'];
    }
    unset($current['google_oauth_refresh_token']);
    tkt_mkt_write_json('integrations', $current);
    $tokCache = __DIR__ . '/data/google_oauth_cache.json';
    if (is_file($tokCache)) {
        @unlink($tokCache);
    }
    tkt_mkt_log('analytics', 'INFO', 'Google OAuth2 Read-Only berhasil terhubung' . (!empty($ex['email']) ? ' (' . $ex['email'] . ')' : ''), $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'email' => isset($ex['email']) ? (string) $ex['email'] : ''), 200);
}

if ($action === 'analytics_test_connection') {
    tkt_mkt_require_admin_only($user);
    if (!tkt_mkt_check_rate_limit('analytics_test_' . $user['username'], 5, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas tes koneksi Google tercapai. Tunggu beberapa menit.'), 429);
    }
    $res = tkt_mkt_google_test_connection($config);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : 400);
}

if ($action === 'analytics_sync_now') {
    if (!tkt_mkt_is_supervisor_role(isset($user['role']) ? $user['role'] : 'staff')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Sinkronisasi manual khusus Ketua Divisi, CEO, atau Admin IT.'), 403);
    }
    if (!tkt_mkt_user_can_access_hub($user)) {
        tkt_mkt_require_property_scope($user, 'all', $config);
    }
    if (!tkt_mkt_check_rate_limit('analytics_sync_' . $user['username'], 6, 3600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas sinkronisasi manual tercapai (maks 6x/jam).'), 429);
    }
    $days = isset($input['days']) ? max(7, min(90, (int) $input['days'])) : 28;
    $pdo = tkt_mkt_analytics_pdo($config);
    if ($pdo instanceof PDO) {
        tkt_tas_drain_buffer($pdo, 24);
    }
    $res = tkt_mkt_google_run_sync($config, $pdo, $days, $user['username']);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : 400);
}

if ($action === 'analytics_fp_record') {
    $pid = isset($input['property_id']) ? (string) $input['property_id'] : '';
    tkt_mkt_require_property_scope($user, $pid, $config);
    if (!tkt_mkt_is_editor_role(isset($user['role']) ? $user['role'] : 'viewer')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akun Pengamat bersifat read-only.'), 403);
    }
    $evKey = isset($input['event_key']) ? (string) $input['event_key'] : '';
    $slug = isset($input['target_slug']) ? (string) $input['target_slug'] : '';
    $pdo = tkt_mkt_analytics_pdo($config);
    $ok = tkt_mkt_fp_record_event($pdo, $pid, $evKey, $slug, 1);
    tkt_mkt_send_json(array('ok' => $ok), $ok ? 200 : 422);
}

if ($action === 'analytics_ai_brief') {
    if (!tkt_mkt_is_editor_role(isset($user['role']) ? $user['role'] : 'viewer')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akun Pengamat bersifat read-only.'), 403);
    }
    if (!tkt_mkt_check_rate_limit('ai_analyst_brief_' . $user['username'], 12, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas permintaan ringkasan AI tercapai. Tunggu beberapa menit.'), 429);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : 'all';
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $startDate = isset($input['start_date']) ? (string) $input['start_date'] : '';
    $endDate = isset($input['end_date']) ? (string) $input['end_date'] : '';
    $forceRegen = !empty($input['force_regenerate']);
    $includeCrm = tkt_mkt_user_can_access_crm($user);
    $pdo = tkt_mkt_analytics_pdo($config);
    if (!($pdo instanceof PDO)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Database PDO SQLite3 tidak aktif di server.'), 500);
    }
    $dash = tkt_mkt_analytics_query_dashboard($pdo, $targetProps, $startDate, $endDate, true, array(
        'include_crm_stages' => $includeCrm,
    ));
    if (empty($dash['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Gagal memuat data analitik.'), 500);
    }
    $brief = tkt_mkt_di_ai_executive_brief($config, $dash, $targetProps, $includeCrm, $forceRegen);
    tkt_mkt_log('analytics', 'INFO', 'Ringkasan AI Analis v9.1 (' . $brief['engine'] . ($brief['cached'] ? ', cache' : '') . ')', $user['username'], $config);
    tkt_mkt_send_json($brief, 200);
}

if ($action === 'banner_save') {
    if (!tkt_mkt_check_rate_limit('banner_save_' . $user['username'], 30, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas perubahan banner sementara tercapai.'), 429);
    }
    $res = tkt_banner_validate_and_save($input, $user, $config);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'banner_delete') {
    if (!tkt_mkt_check_rate_limit('banner_save_' . $user['username'], 30, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas perubahan banner sementara tercapai.'), 429);
    }
    $res = tkt_banner_delete(isset($input['id']) ? $input['id'] : '', $user, $config);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'seo_inventory_scan') {
    if (!tkt_mkt_is_supervisor_role(isset($user['role']) ? $user['role'] : 'staff')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Pemindaian ulang sitemap khusus Ketua Divisi, CEO, atau Admin IT.'), 403);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : '';
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $pdo = tkt_mkt_analytics_pdo($config);
    $res = tkt_seo_scan_property_inventory($pdo, $targetProps[0]);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : 500);
}

if ($action === 'seo_page_preview_validate') {
    if (!tkt_mkt_is_editor_role(isset($user['role']) ? $user['role'] : 'viewer')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akun Pengamat bersifat read-only.'), 403);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : '';
    $pageKey = isset($input['page_key']) ? preg_replace('/[^a-f0-9]/i', '', (string) $input['page_key']) : '';
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $pdo = tkt_mkt_analytics_pdo($config);
    $pageRow = tkt_seo_get_page_row($pdo, $targetProps[0], $pageKey);
    if ($pageRow === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Halaman tidak ditemukan.'), 404);
    }
    $val = tkt_seo_validate_payload($targetProps[0], $pageRow, $input, $user);
    tkt_mkt_send_json($val, 200);
}

if ($action === 'seo_page_save_draft') {
    if (!tkt_mkt_is_editor_role(isset($user['role']) ? $user['role'] : 'viewer')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akun Pengamat tidak dapat menyimpan draf SEO.'), 403);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : '';
    $pageKey = isset($input['page_key']) ? preg_replace('/[^a-f0-9]/i', '', (string) $input['page_key']) : '';
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $pdo = tkt_mkt_analytics_pdo($config);
    $res = tkt_seo_save_draft($pdo, $targetProps[0], $pageKey, $input, $user, $config);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'seo_page_publish') {
    if (!tkt_mkt_is_supervisor_role(isset($user['role']) ? $user['role'] : 'staff')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Hanya Ketua Divisi, CEO, atau Admin IT yang dapat menerbitkan perubahan SEO live.'), 403);
    }
    if (!tkt_mkt_check_rate_limit('seo_pub_' . $user['username'], 20, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas publikasi SEO sementara tercapai. Tunggu beberapa menit.'), 429);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : '';
    $pageKey = isset($input['page_key']) ? preg_replace('/[^a-f0-9]/i', '', (string) $input['page_key']) : '';
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $pdo = tkt_mkt_analytics_pdo($config);
    $res = tkt_seo_publish($pdo, $targetProps[0], $pageKey, $input, $user, $config);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'seo_page_rollback') {
    if (!tkt_mkt_is_supervisor_role(isset($user['role']) ? $user['role'] : 'staff')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Rollback SEO khusus Ketua Divisi, CEO, atau Admin IT.'), 403);
    }
    if (!tkt_mkt_check_rate_limit('seo_pub_' . $user['username'], 20, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas perubahan SEO sementara tercapai.'), 429);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : '';
    $pageKey = isset($input['page_key']) ? preg_replace('/[^a-f0-9]/i', '', (string) $input['page_key']) : '';
    $revId = isset($input['revision_id']) ? (int) $input['revision_id'] : 0;
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $pdo = tkt_mkt_analytics_pdo($config);
    $res = tkt_seo_rollback($pdo, $targetProps[0], $pageKey, $revId, $user, $config);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'copilot_suggest_ctr') {
    if (!tkt_mkt_is_editor_role(isset($user['role']) ? $user['role'] : 'viewer')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akun Pengamat bersifat read-only.'), 403);
    }
    if (!tkt_mkt_check_rate_limit('ai_copilot_' . $user['username'], 15, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas permintaan AI Copilot tercapai. Tunggu beberapa menit.'), 429);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : '';
    $pageKey = isset($input['page_key']) ? preg_replace('/[^a-f0-9]/i', '', (string) $input['page_key']) : '';
    $query = isset($input['query_text']) ? (string) $input['query_text'] : '';
    $force = !empty($input['force_regenerate']);
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $pdo = tkt_mkt_analytics_pdo($config);
    $res = tkt_copilot_generate_ctr_suggestion($config, $pdo, $targetProps[0], $pageKey, $query, $force);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'copilot_approve_experiment') {
    if (!tkt_mkt_is_supervisor_role(isset($user['role']) ? $user['role'] : 'staff')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Persetujuan eksperimen CTR 14 hari khusus Ketua Divisi, CEO, atau Admin IT.'), 403);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : '';
    $pageKey = isset($input['page_key']) ? preg_replace('/[^a-f0-9]/i', '', (string) $input['page_key']) : '';
    $query = isset($input['query_text']) ? (string) $input['query_text'] : '';
    $title = isset($input['title']) ? (string) $input['title'] : '';
    $desc = isset($input['description']) ? (string) $input['description'] : '';
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $pdo = tkt_mkt_analytics_pdo($config);
    $res = tkt_copilot_start_experiment($pdo, $targetProps[0], $pageKey, $query, $title, $desc, $user, $config);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'copilot_revert_experiment') {
    if (!tkt_mkt_is_supervisor_role(isset($user['role']) ? $user['role'] : 'staff')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Revert eksperimen khusus Ketua Divisi, CEO, atau Admin IT.'), 403);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : '';
    $expId = isset($input['experiment_id']) ? (int) $input['experiment_id'] : 0;
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $pdo = tkt_mkt_analytics_pdo($config);
    $res = tkt_copilot_revert_experiment($pdo, $targetProps[0], $expId, $user, $config);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'copilot_trend_brief') {
    if (!tkt_mkt_is_editor_role(isset($user['role']) ? $user['role'] : 'viewer')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akun Pengamat bersifat read-only.'), 403);
    }
    if (!tkt_mkt_check_rate_limit('ai_copilot_' . $user['username'], 15, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas permintaan AI Copilot tercapai. Tunggu beberapa menit.'), 429);
    }
    $reqProp = isset($input['property_id']) ? (string) $input['property_id'] : '';
    $topic = isset($input['topic']) ? (string) $input['topic'] : '';
    $force = !empty($input['force_regenerate']);
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    $res = tkt_copilot_generate_trend_brief($config, $targetProps[0], $topic, $force);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'product_radar_refresh') {
    if (!tkt_mkt_is_editor_role(isset($user['role']) ? $user['role'] : 'viewer')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akun Pengamat bersifat read-only.'), 403);
    }
    $reqProp = isset($input['property_id']) ? trim((string) $input['property_id']) : '';
    if ($reqProp !== 'teknogame' && $reqProp !== 'teknotools') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Pilih properti teknogame atau teknotools.'), 422);
    }
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    if (!tkt_mkt_check_rate_limit('radar_refresh_' . $user['username'], 8, 3600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas penyegaran sinyal pasar eksternal tercapai (maks 8x/jam).'), 429);
    }
    $pdo = tkt_mkt_analytics_pdo($config);
    if ($pdo instanceof PDO) {
        tkt_tas_drain_buffer($pdo, 8);
    }
    $res = tkt_radar_build_opportunities($pdo, $targetProps[0], $config, true);
    tkt_mkt_log('radar', 'INFO', 'Segarkan Radar Ide Produk (' . $targetProps[0] . ')', $user['username'], $config);
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'product_radar_spec') {
    if (!tkt_mkt_is_editor_role(isset($user['role']) ? $user['role'] : 'viewer')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Akun Pengamat bersifat read-only.'), 403);
    }
    $reqProp = isset($input['property_id']) ? trim((string) $input['property_id']) : '';
    if ($reqProp !== 'teknogame' && $reqProp !== 'teknotools') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Pilih properti teknogame atau teknotools.'), 422);
    }
    $targetProps = tkt_mkt_require_property_scope($user, $reqProp, $config);
    if (!tkt_mkt_check_rate_limit('radar_spec_' . $user['username'], 20, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas pembuatan spesifikasi produk sementara tercapai. Tunggu beberapa menit.'), 429);
    }
    $ideaTitle = isset($input['idea_title']) ? (string) $input['idea_title'] : '';
    $catLabel = isset($input['category_label']) ? (string) $input['category_label'] : '';
    $arcId = isset($input['archetype_id']) ? (string) $input['archetype_id'] : '';
    $force = !empty($input['force_regenerate']);
    $res = tkt_radar_generate_product_spec($config, $targetProps[0], $ideaTitle, $catLabel, $force, '', $arcId);
    if (!empty($res['ok'])) {
        tkt_mkt_log('radar', 'INFO', 'Buat spesifikasi produk (' . $targetProps[0] . '): ' . $res['idea_title'] . ($res['cached'] ? ' [cache]' : ''), $user['username'], $config);
    }
    tkt_mkt_send_json($res, !empty($res['ok']) ? 200 : (isset($res['status']) ? $res['status'] : 422));
}

if ($action === 'lead_save') {
    $leadId = isset($input['lead_id']) ? tkt_mkt_clean_text($input['lead_id'], 40) : '';
    $existingRaw = $leadId !== '' ? tkt_mkt_find_item('leads', 'lead_id', $leadId) : null;
    $existing = $existingRaw !== null ? tkt_mkt_normalize_lead($existingRaw) : null;

    $company = tkt_mkt_clean_text(isset($input['company_name']) ? $input['company_name'] : '', 120);
    $pic = tkt_mkt_clean_text(isset($input['pic_name']) ? $input['pic_name'] : '', 80);
    $email = tkt_mkt_clean_text(isset($input['email']) ? $input['email'] : '', 120);
    $wa = tkt_mkt_clean_text(isset($input['whatsapp']) ? $input['whatsapp'] : '', 32);

    if ($company === '' || ($email === '' && $wa === '')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Nama perusahaan dan minimal salah satu kontak (Email / WhatsApp) wajib diisi.'), 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Format email tidak valid.'), 422);
    }

    $status = tkt_mkt_normalize_status(isset($input['status']) ? $input['status'] : ($existing !== null ? $existing['status'] : 'New Lead'));
    $clientType = isset($input['client_type']) && $input['client_type'] === 'Existing Partner'
        ? 'Existing Partner'
        : ($existing !== null && !isset($input['client_type']) ? $existing['client_type'] : 'New Candidate');
    $projectScheme = isset($input['project_scheme']) && $input['project_scheme'] === 'Jasa Pasang Saja'
        ? 'Jasa Pasang Saja'
        : ($existing !== null && !isset($input['project_scheme']) ? $existing['project_scheme'] : 'Turnkey A-Z');
    $branchCount = isset($input['branch_count']) ? (int) $input['branch_count'] : ($existing !== null ? (int) $existing['branch_count'] : 1);
    if ($branchCount < 1) {
        $branchCount = 1;
    }
    if ($branchCount > 999) {
        $branchCount = 999;
    }

    $blockerReason = tkt_mkt_clean_multiline(isset($input['blocker_reason']) ? $input['blocker_reason'] : ($existing !== null ? $existing['blocker_reason'] : ''), 400);
    $statusReason = tkt_mkt_clean_multiline(isset($input['status_reason']) ? $input['status_reason'] : '', 400);
    if ($status === 'Stuck / Lost') {
        $effectiveReason = $blockerReason !== '' ? $blockerReason : $statusReason;
        if ($effectiveReason === '') {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Alasan / kendala (Reason) wajib diisi saat menandai proyek sebagai Stuck / Lost agar tercatat di laporan manajemen.'), 422);
        }
        $blockerReason = $effectiveReason;
    }

    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
    $assignedTo = tkt_mkt_clean_text(
        isset($input['assigned_to']) ? $input['assigned_to'] : ($existing !== null ? $existing['assigned_to'] : $actor),
        80
    );
    if ($assignedTo === '') {
        $assignedTo = $actor;
    }
    $checklist = $existing !== null ? $existing['checklist'] : array(
        'followed_up'     => false,
        'meeting_done'    => false,
        'site_visit_done' => false,
        'docs_complete'   => false,
    );
    if ($status !== 'New Lead' && $status !== 'Stuck / Lost') {
        $checklist['followed_up'] = true;
    }
    if ($status === 'Dokumentasi & Selesai') {
        $checklist['docs_complete'] = true;
    }

    $closedAt = $existing !== null ? $existing['closed_at'] : '';
    if (tkt_mkt_is_closed_status($status) && $closedAt === '') {
        $closedAt = date('Y-m-d');
    } elseif (!tkt_mkt_is_closed_status($status)) {
        $closedAt = '';
    }

    $record = tkt_mkt_normalize_lead(array(
        'lead_id'          => $existing !== null ? $existing['lead_id'] : tkt_mkt_new_id('LD'),
        'created_at'       => $existing !== null ? $existing['created_at'] : date('Y-m-d H:i:s'),
        'source'           => tkt_mkt_clean_text(isset($input['source']) ? $input['source'] : ($existing !== null ? $existing['source'] : 'manual'), 40),
        'client_type'      => $clientType,
        'company_name'     => $company,
        'site_name'        => tkt_mkt_clean_text(isset($input['site_name']) ? $input['site_name'] : ($existing !== null ? $existing['site_name'] : ''), 120),
        'site_address'     => tkt_mkt_clean_multiline(isset($input['site_address']) ? $input['site_address'] : ($existing !== null ? $existing['site_address'] : ''), 320),
        'branch_count'     => $branchCount,
        'project_scheme'   => $projectScheme,
        'pic_name'         => $pic !== '' ? $pic : 'Bapak/Ibu',
        'assigned_to'      => $assignedTo,
        'email'            => $email,
        'whatsapp'         => $wa,
        'location'         => tkt_mkt_clean_text(isset($input['location']) ? $input['location'] : 'Jabodetabek', 120),
        'service_category' => tkt_mkt_clean_text(isset($input['service_category']) ? $input['service_category'] : 'Fiber Optic & LAN Cat6/Cat6A', 80),
        'boq_summary'      => tkt_mkt_clean_multiline(isset($input['boq_summary']) ? $input['boq_summary'] : '', 400),
        'status'           => $status,
        'blocker_reason'   => $blockerReason,
        'next_followup_at' => tkt_mkt_clean_text(isset($input['next_followup_at']) ? $input['next_followup_at'] : date('Y-m-d', strtotime('+3 days')), 20),
        'last_contact_at'  => $existing !== null ? $existing['last_contact_at'] : '',
        'closed_at'        => $closedAt,
        'notes'            => tkt_mkt_clean_multiline(isset($input['notes']) ? $input['notes'] : '', 800),
        'last_wa_draft'    => $existing !== null ? $existing['last_wa_draft'] : '',
        'ai_draft'         => $existing !== null && isset($existing['ai_draft']) ? $existing['ai_draft'] : null,
        'checklist'        => $checklist,
        'timeline'         => $existing !== null ? $existing['timeline'] : array(),
        'attachments'      => $existing !== null ? $existing['attachments'] : array(),
    ));

    if ($existing === null) {
        tkt_mkt_append_timeline($record, tkt_mkt_make_timeline_entry(
            $actor,
            'status_change',
            $status,
            'Proyek / prospek dibuat (' . $clientType . ' • ' . $projectScheme . ', ' . $branchCount . ' cabang).' . ($blockerReason !== '' ? ' Kendala: ' . $blockerReason : ''),
            'Jadwal follow-up awal: ' . ($record['next_followup_at'] !== '' ? $record['next_followup_at'] : 'Segera')
        ));
    } elseif ($existing['status'] !== $status || $statusReason !== '') {
        $tlType = ($status === 'Stuck / Lost') ? 'blocker' : 'status_change';
        $tlNote = $statusReason !== ''
            ? $statusReason
            : (($status === 'Stuck / Lost' && $blockerReason !== '') ? $blockerReason : ('Perubahan tahap: ' . $existing['status'] . ' -> ' . $status));
        tkt_mkt_append_timeline($record, tkt_mkt_make_timeline_entry($actor, $tlType, $status, $tlNote, ''));
    }

    $score = tkt_mkt_heuristic_lead_score($record);
    $record['ai_score'] = $score['tier'];
    $record['score_numeric'] = $score['score'];

    $saved = tkt_mkt_upsert_item('leads', 'lead_id', $record, true);
    $record['wa_url'] = tkt_mkt_build_wa_url($record['whatsapp'], "Halo Bapak/Ibu {$record['pic_name']} ({$record['company_name']}), kami dari {$business['company_name']} ingin menindaklanjuti rencana {$record['service_category']}.");

    if ($saved['mode'] === 'created') {
        tkt_mkt_log('leads', 'INFO', 'Lead baru ditambahkan: ' . $record['company_name'] . ' (' . $record['ai_score'] . ')', $user['username'], $config);
        tkt_mkt_send_telegram($config, "[Lead Baru - {$record['ai_score']}]\nPT: {$record['company_name']}\nTipe: {$record['client_type']} ({$record['project_scheme']})\nLayanan: {$record['service_category']}\nLokasi: {$record['location']}\nOleh: {$user['username']}");
        tkt_mkt_push_gas_webhook($config, 'lead_upsert', $record);
    } else {
        tkt_mkt_log('leads', 'INFO', 'Lead diperbarui: ' . $record['lead_id'] . ' -> ' . $record['status'], $user['username'], $config);
        tkt_mkt_push_gas_webhook($config, 'lead_upsert', $record);
    }

    tkt_mkt_send_json(array('ok' => true, 'mode' => $saved['mode'], 'item' => $record), 200);
}

if ($action === 'lead_delete') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    if ($leadId === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'lead_id wajib diisi.'), 400);
    }
    $existing = tkt_mkt_find_item('leads', 'lead_id', $leadId);
    if ($existing === null) {
        tkt_mkt_send_json(array('ok' => true, 'deleted' => false, 'trashed' => false), 200);
    }

    $normLead = tkt_mkt_normalize_lead($existing);
    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
    $leadLabel = $normLead['company_name'] . ($normLead['site_name'] !== '' ? ' — ' . $normLead['site_name'] : '');
    $trashEntry = array(
        'trash_id'   => tkt_mkt_new_id('TRSH'),
        'item_type'  => 'lead',
        'lead_id'    => $normLead['lead_id'],
        'lead_name'  => $leadLabel,
        'doc_id'     => '',
        'label'      => $leadLabel,
        'detail'     => $normLead['status'] . ' • ' . count($normLead['attachments']) . ' dokumen' . ($normLead['assigned_to'] !== '' ? ' • PIC: ' . $normLead['assigned_to'] : ''),
        'deleted_at' => date('Y-m-d H:i:s'),
        'deleted_by' => $actor . ' (@' . $user['username'] . ')',
        'payload'    => $normLead,
    );

    // Soft-delete: simpan salinan utuh di Kotak Sampah (file fisik di data/uploads/ TIDAK dihapus agar dapat dipulihkan)
    tkt_mkt_trash_push($trashEntry);
    $res = tkt_mkt_delete_item('leads', 'lead_id', $leadId);
    tkt_mkt_log('leads', 'INFO', 'Lead dipindahkan ke Kotak Sampah: ' . $leadId . ' (' . $normLead['company_name'] . ')', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'deleted' => $res['deleted'], 'trashed' => true, 'trash_id' => $trashEntry['trash_id']), 200);
}

if ($action === 'trash_restore') {
    $trashId = tkt_mkt_clean_text(isset($input['trash_id']) ? $input['trash_id'] : '', 40);
    if ($trashId === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'trash_id wajib diisi.'), 400);
    }
    $trashItems = tkt_mkt_read_json('trash', array());
    $targetIdx = -1;
    foreach ($trashItems as $idx => $tr) {
        if (isset($tr['trash_id']) && $tr['trash_id'] === $trashId) {
            $targetIdx = $idx;
            break;
        }
    }
    if ($targetIdx < 0) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Item di Kotak Sampah tidak ditemukan.'), 404);
    }

    $entry = $trashItems[$targetIdx];
    $itemType = isset($entry['item_type']) ? (string) $entry['item_type'] : 'lead';
    $payload = isset($entry['payload']) && is_array($entry['payload']) ? $entry['payload'] : array();
    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];

    if ($itemType === 'lead') {
        $restoredLead = tkt_mkt_normalize_lead($payload);
        if ($restoredLead['lead_id'] === '') {
            $restoredLead['lead_id'] = tkt_mkt_new_id('LD');
        }
        $already = tkt_mkt_find_item('leads', 'lead_id', $restoredLead['lead_id']);
        if ($already !== null) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Lead/Site dengan ID ini sudah aktif di Pipeline.'), 409);
        }
        tkt_mkt_append_timeline($restoredLead, tkt_mkt_make_timeline_entry($actor, 'status_change', $restoredLead['status'], 'Dipulihkan kembali dari Kotak Sampah.', ''));
        tkt_mkt_upsert_item('leads', 'lead_id', $restoredLead, true);

        array_splice($trashItems, $targetIdx, 1);
        tkt_mkt_write_json('trash', array_values($trashItems));
        tkt_mkt_log('trash', 'INFO', 'Lead dipulihkan dari Kotak Sampah: ' . $restoredLead['lead_id'] . ' (' . $restoredLead['company_name'] . ')', $user['username'], $config);
        tkt_mkt_send_json(array('ok' => true, 'restored' => true, 'item_type' => 'lead', 'lead_id' => $restoredLead['lead_id']), 200);
    }

    if ($itemType === 'document') {
        $parentLeadId = isset($entry['lead_id']) ? (string) $entry['lead_id'] : '';
        $rawLead = $parentLeadId !== '' ? tkt_mkt_find_item('leads', 'lead_id', $parentLeadId) : null;
        if ($rawLead === null) {
            $parentName = isset($entry['lead_name']) && $entry['lead_name'] !== '' ? $entry['lead_name'] : $parentLeadId;
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Site/Lead induk (' . $parentName . ') sedang di Kotak Sampah atau sudah dihapus permanen. Pulihkan Site/Lead induknya terlebih dahulu.'), 422);
        }
        $lead = tkt_mkt_normalize_lead($rawLead);
        $docId = isset($payload['doc_id']) ? (string) $payload['doc_id'] : '';
        $dup = false;
        foreach ($lead['attachments'] as $att) {
            if (isset($att['doc_id']) && $att['doc_id'] === $docId) {
                $dup = true;
                break;
            }
        }
        if (!$dup && !empty($payload)) {
            array_unshift($lead['attachments'], $payload);
        }
        $docLabel = isset($entry['label']) ? (string) $entry['label'] : $docId;
        tkt_mkt_append_timeline($lead, tkt_mkt_make_timeline_entry($actor, 'doc_upload', '', 'Dokumentasi "' . $docLabel . '" dipulihkan dari Kotak Sampah.', ''));
        tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);

        array_splice($trashItems, $targetIdx, 1);
        tkt_mkt_write_json('trash', array_values($trashItems));
        tkt_mkt_log('trash', 'INFO', 'Dokumentasi dipulihkan dari Kotak Sampah ke ' . $lead['lead_id'] . ': ' . $docId, $user['username'], $config);
        tkt_mkt_send_json(array('ok' => true, 'restored' => true, 'item_type' => 'document', 'lead_id' => $lead['lead_id'], 'doc_id' => $docId), 200);
    }

    tkt_mkt_send_json(array('ok' => false, 'error' => 'Tipe item Kotak Sampah tidak dikenali.'), 422);
}

if ($action === 'trash_purge') {
    tkt_mkt_require_supervisor_role($user);
    $trashId = tkt_mkt_clean_text(isset($input['trash_id']) ? $input['trash_id'] : '', 40);
    if ($trashId === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'trash_id wajib diisi.'), 400);
    }
    $trashItems = tkt_mkt_read_json('trash', array());
    $targetIdx = -1;
    foreach ($trashItems as $idx => $tr) {
        if (isset($tr['trash_id']) && $tr['trash_id'] === $trashId) {
            $targetIdx = $idx;
            break;
        }
    }
    if ($targetIdx < 0) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Item di Kotak Sampah tidak ditemukan.'), 404);
    }

    $entry = $trashItems[$targetIdx];
    array_splice($trashItems, $targetIdx, 1);
    $remainingTrash = array_values($trashItems);
    tkt_mkt_write_json('trash', $remainingTrash);

    $activeLeads = tkt_mkt_read_json('leads', array());
    $itemType = isset($entry['item_type']) ? (string) $entry['item_type'] : 'lead';
    $payload = isset($entry['payload']) && is_array($entry['payload']) ? $entry['payload'] : array();
    $entryLeadId = isset($entry['lead_id']) ? (string) $entry['lead_id'] : '';

    if ($itemType === 'lead' && !empty($payload['attachments']) && is_array($payload['attachments'])) {
        foreach ($payload['attachments'] as $att) {
            if (!empty($att['filename']) && !tkt_mkt_is_upload_referenced($entryLeadId, $att['filename'], $activeLeads, $remainingTrash)) {
                tkt_mkt_delete_attachment_file($entryLeadId, $att['filename']);
            }
        }
        tkt_mkt_cleanup_empty_lead_upload_dir($entryLeadId);
    } elseif ($itemType === 'document' && !empty($payload['filename'])) {
        if (!tkt_mkt_is_upload_referenced($entryLeadId, $payload['filename'], $activeLeads, $remainingTrash)) {
            tkt_mkt_delete_attachment_file($entryLeadId, $payload['filename']);
        }
        tkt_mkt_cleanup_empty_lead_upload_dir($entryLeadId);
    }

    $label = isset($entry['label']) ? (string) $entry['label'] : $trashId;
    tkt_mkt_log('trash', 'WARN', 'Item dihapus permanen dari Kotak Sampah (' . $itemType . '): ' . $label, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'purged' => true, 'trash_id' => $trashId), 200);
}

if ($action === 'lead_status_move') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $rawLead = $leadId !== '' ? tkt_mkt_find_item('leads', 'lead_id', $leadId) : null;
    if ($rawLead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Proyek / lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($rawLead);
    $newStatus = tkt_mkt_normalize_status(isset($input['status']) ? $input['status'] : $lead['status']);
    $reason = tkt_mkt_clean_multiline(isset($input['reason']) ? $input['reason'] : '', 600);
    $nextStep = tkt_mkt_clean_text(isset($input['next_step']) ? $input['next_step'] : '', 240);

    if ($newStatus === 'Stuck / Lost' && $reason === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Wajib isi alasan kendala / penyebab gagal (Reason) saat memindahkan ke Stuck / Lost.'), 422);
    }

    $prevStatus = $lead['status'];
    $lead['status'] = $newStatus;
    if ($newStatus === 'Stuck / Lost') {
        $lead['blocker_reason'] = $reason;
    } elseif ($reason !== '' && $newStatus !== 'Dokumentasi & Selesai') {
        $lead['blocker_reason'] = '';
    }
    if (tkt_mkt_is_closed_status($newStatus) && $lead['closed_at'] === '') {
        $lead['closed_at'] = date('Y-m-d');
    } elseif (!tkt_mkt_is_closed_status($newStatus)) {
        $lead['closed_at'] = '';
    }
    if ($newStatus !== 'New Lead' && $newStatus !== 'Stuck / Lost') {
        $lead['checklist']['followed_up'] = true;
    }
    if ($newStatus === 'Dokumentasi & Selesai') {
        $lead['checklist']['docs_complete'] = true;
    }

    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
    $tlType = ($newStatus === 'Stuck / Lost') ? 'blocker' : 'status_change';
    $tlReason = $reason !== '' ? $reason : ('Status dipindah dari ' . $prevStatus . ' ke ' . $newStatus);
    tkt_mkt_append_timeline($lead, tkt_mkt_make_timeline_entry($actor, $tlType, $newStatus, $tlReason, $nextStep));

    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    if (($newStatus === 'Won / Instalasi' || $newStatus === 'Dokumentasi & Selesai') && $prevStatus !== 'Won / Instalasi' && $prevStatus !== 'Dokumentasi & Selesai') {
        $pdoFp = tkt_mkt_analytics_pdo($config);
        if ($pdoFp instanceof PDO) {
            tkt_mkt_fp_record_event($pdoFp, 'company_profile', 'crm_deal_won', $leadId, 1);
        }
    }
    tkt_mkt_log('leads', 'INFO', 'Tahap proyek ' . $leadId . ' -> ' . $newStatus, $user['username'], $config);
    tkt_mkt_push_gas_webhook($config, 'lead_upsert', $lead);
    tkt_mkt_send_json(array('ok' => true, 'item' => $lead), 200);
}

if ($action === 'lead_checklist_save') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $rawLead = $leadId !== '' ? tkt_mkt_find_item('leads', 'lead_id', $leadId) : null;
    if ($rawLead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Proyek / lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($rawLead);
    $cl = isset($input['checklist']) && is_array($input['checklist']) ? $input['checklist'] : array();
    foreach (array('followed_up', 'meeting_done', 'site_visit_done', 'docs_complete') as $k) {
        if (array_key_exists($k, $cl)) {
            $lead['checklist'][$k] = !empty($cl[$k]);
        }
    }
    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_log('leads', 'INFO', 'Checklist proyek diperbarui: ' . $leadId, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'item' => $lead), 200);
}

if ($action === 'lead_timeline_add') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $rawLead = $leadId !== '' ? tkt_mkt_find_item('leads', 'lead_id', $leadId) : null;
    if ($rawLead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Proyek / lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($rawLead);
    $type = tkt_mkt_clean_text(isset($input['type']) ? $input['type'] : 'site_visit', 24);
    $reason = tkt_mkt_clean_multiline(isset($input['reason']) ? $input['reason'] : '', 700);
    $nextStep = tkt_mkt_clean_text(isset($input['next_step']) ? $input['next_step'] : '', 240);
    $nextFollowup = tkt_mkt_clean_text(isset($input['next_followup_at']) ? $input['next_followup_at'] : '', 20);
    $statusToRaw = tkt_mkt_clean_text(isset($input['status_to']) ? $input['status_to'] : '', 30);

    if ($reason === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Catatan kunjungan / alasan (Reason) wajib diisi agar tim tidak mengulang pertanyaan ke klien.'), 422);
    }

    $statusTo = '';
    if ($statusToRaw !== '') {
        $statusTo = tkt_mkt_normalize_status($statusToRaw);
        $lead['status'] = $statusTo;
        if ($statusTo === 'Stuck / Lost') {
            $lead['blocker_reason'] = $reason;
        }
        if (tkt_mkt_is_closed_status($statusTo) && $lead['closed_at'] === '') {
            $lead['closed_at'] = date('Y-m-d');
        } elseif (!tkt_mkt_is_closed_status($statusTo)) {
            $lead['closed_at'] = '';
        }
    } elseif ($type === 'blocker') {
        $lead['blocker_reason'] = $reason;
    }

    if ($type === 'followup') {
        $lead['checklist']['followed_up'] = true;
        $lead['last_contact_at'] = date('Y-m-d H:i:s');
    } elseif ($type === 'meeting') {
        $lead['checklist']['followed_up'] = true;
        $lead['checklist']['meeting_done'] = true;
        $lead['last_contact_at'] = date('Y-m-d H:i:s');
    } elseif ($type === 'site_visit') {
        $lead['checklist']['followed_up'] = true;
        $lead['checklist']['site_visit_done'] = true;
        $lead['last_contact_at'] = date('Y-m-d H:i:s');
    }

    if ($nextFollowup !== '') {
        $lead['next_followup_at'] = $nextFollowup;
    }

    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
    tkt_mkt_append_timeline($lead, tkt_mkt_make_timeline_entry($actor, $type, $statusTo, $reason, $nextStep));

    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_log('leads', 'INFO', 'Riwayat ' . $type . ' ditambahkan pada ' . $leadId, $user['username'], $config);
    tkt_mkt_push_gas_webhook($config, 'lead_upsert', $lead);
    tkt_mkt_send_json(array('ok' => true, 'item' => $lead), 200);
}

if ($action === 'doc_add_link') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $rawLead = $leadId !== '' ? tkt_mkt_find_item('leads', 'lead_id', $leadId) : null;
    if ($rawLead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Data site / proyek tidak ditemukan.'), 404);
    }

    $parsed = tkt_mkt_parse_embed_link(isset($input['url']) ? $input['url'] : '');
    if (empty($parsed['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => $parsed['error']), 422);
    }

    $lead = tkt_mkt_normalize_lead($rawLead);
    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
    $title = tkt_mkt_clean_text(isset($input['title']) ? $input['title'] : '', 120);
    if ($title === '') {
        $title = $parsed['provider'] . ' — Dokumentasi Lapangan';
    }
    $caption = tkt_mkt_clean_text(isset($input['caption']) ? $input['caption'] : '', 300);

    $att = array(
        'doc_id'       => tkt_mkt_new_id('LNK'),
        'kind'         => 'link',
        'provider'     => $parsed['provider'],
        'preview_mode' => $parsed['preview_mode'],
        'title'        => $title,
        'caption'      => $caption,
        'filename'     => '',
        'orig_name'    => '',
        'mime'         => 'text/uri-list',
        'size_bytes'   => 0,
        'external_url' => $parsed['external_url'],
        'embed_url'    => $parsed['embed_url'],
        'uploaded_by'  => tkt_mkt_clean_text($actor, 60),
        'uploaded_at'  => date('Y-m-d H:i:s'),
    );

    array_unshift($lead['attachments'], $att);
    tkt_mkt_append_timeline($lead, tkt_mkt_make_timeline_entry(
        $actor,
        'doc_upload',
        '',
        'Menambahkan link dokumentasi (' . $att['provider'] . '): ' . $att['title'],
        ''
    ));

    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_log('documents', 'INFO', 'Link dokumentasi (' . $att['provider'] . ') ditambahkan ke ' . $lead['lead_id'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'attachment' => $att, 'item' => $lead), 200);
}

if ($action === 'doc_delete') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $docId = tkt_mkt_clean_text(isset($input['doc_id']) ? $input['doc_id'] : '', 40);
    $rawLead = $leadId !== '' ? tkt_mkt_find_item('leads', 'lead_id', $leadId) : null;
    if ($rawLead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Data site / proyek tidak ditemukan.'), 404);
    }

    $lead = tkt_mkt_normalize_lead($rawLead);
    $remaining = array();
    $removedAtt = null;
    foreach ($lead['attachments'] as $att) {
        if (isset($att['doc_id']) && $att['doc_id'] === $docId && $removedAtt === null) {
            $removedAtt = $att;
            continue;
        }
        $remaining[] = $att;
    }

    $trashId = '';
    if ($removedAtt !== null) {
        $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
        $leadLabel = $lead['company_name'] . ($lead['site_name'] !== '' ? ' — ' . $lead['site_name'] : '');
        $docLabel = isset($removedAtt['title']) && $removedAtt['title'] !== '' ? (string) $removedAtt['title'] : $docId;
        $docKind = isset($removedAtt['kind']) ? strtoupper((string) $removedAtt['kind']) : 'FILE';
        $trashEntry = array(
            'trash_id'   => tkt_mkt_new_id('TRSH'),
            'item_type'  => 'document',
            'lead_id'    => $lead['lead_id'],
            'lead_name'  => $leadLabel,
            'doc_id'     => $docId,
            'label'      => $docLabel,
            'detail'     => $docKind . ' • Site: ' . $leadLabel,
            'deleted_at' => date('Y-m-d H:i:s'),
            'deleted_by' => $actor . ' (@' . $user['username'] . ')',
            'payload'    => $removedAtt,
        );
        // Soft-delete: file fisik tetap disimpan sementara agar dapat dipulihkan dari Kotak Sampah
        tkt_mkt_trash_push($trashEntry);
        $trashId = $trashEntry['trash_id'];
        $lead['attachments'] = $remaining;
        tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
        tkt_mkt_log('documents', 'INFO', 'Dokumentasi dipindahkan ke Kotak Sampah dari ' . $leadId . ': ' . $docId, $user['username'], $config);
    }
    tkt_mkt_send_json(array('ok' => true, 'deleted' => ($removedAtt !== null), 'trashed' => ($removedAtt !== null), 'trash_id' => $trashId, 'item' => $lead), 200);
}

if ($action === 'lead_score_draft') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $forceRegenerate = !empty($input['force_regenerate']);
    $lead = tkt_mkt_find_item('leads', 'lead_id', $leadId);
    if ($lead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($lead);
    $currentHash = tkt_mkt_lead_context_hash($lead, $user);

    if (!$forceRegenerate && is_array($lead['ai_draft']) && !empty($lead['ai_draft']['email_body'])) {
        $result = $lead['ai_draft'];
        $result['cached'] = true;
        $result['context_stale'] = !empty($result['context_hash']) && $result['context_hash'] !== $currentHash;
        $result['wa_url'] = tkt_mkt_build_wa_url(isset($lead['whatsapp']) ? $lead['whatsapp'] : '', isset($result['wa_draft']) ? $result['wa_draft'] : '');
        $result['lead_email'] = (string) $lead['email'];
        $result['lead_whatsapp'] = (string) $lead['whatsapp'];
        $result['company_name'] = (string) $lead['company_name'];
        tkt_mkt_send_json(array('ok' => true, 'draft' => $result), 200);
    }

    if (!tkt_mkt_check_rate_limit('ai_draft_' . $user['username'], 20, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas permintaan AI sementara tercapai. Tunggu beberapa menit.'), 429);
    }
    $result = tkt_mkt_ai_score_and_draft($config, $business, $lead, $user);

    $lead['ai_score'] = $result['ai_score'];
    $lead['score_numeric'] = $result['score_numeric'];
    $lead['last_wa_draft'] = $result['wa_draft'];
    $lead['ai_draft'] = $result;
    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);

    $result['cached'] = false;
    $result['context_stale'] = false;
    $result['wa_url'] = tkt_mkt_build_wa_url(isset($lead['whatsapp']) ? $lead['whatsapp'] : '', $result['wa_draft']);
    $result['lead_email'] = (string) $lead['email'];
    $result['lead_whatsapp'] = (string) $lead['whatsapp'];
    $result['company_name'] = (string) $lead['company_name'];
    tkt_mkt_log('ai_proxy', 'INFO', 'AI draft dibuat & disimpan ke DB untuk ' . $leadId . ' via ' . $result['engine'] . ' (' . $result['model'] . ')', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'draft' => $result), 200);
}

if ($action === 'lead_draft_save') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $lead = tkt_mkt_find_item('leads', 'lead_id', $leadId);
    if ($lead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($lead);
    if (array_key_exists('email', $input)) {
        $newEmail = tkt_mkt_clean_text($input['email'], 120);
        if ($newEmail !== '' && !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Format alamat email tujuan tidak valid.'), 422);
        }
        $lead['email'] = $newEmail;
    }
    if (array_key_exists('whatsapp', $input)) {
        $lead['whatsapp'] = tkt_mkt_clean_text($input['whatsapp'], 40);
    }
    $existingDraft = is_array($lead['ai_draft']) ? $lead['ai_draft'] : array();
    if (isset($input['email_subject'])) {
        $existingDraft['email_subject'] = tkt_mkt_clean_text($input['email_subject'], 180);
    }
    if (isset($input['email_body'])) {
        $existingDraft['email_body'] = tkt_mkt_clean_multiline($input['email_body'], 4500);
    }
    if (isset($input['wa_draft'])) {
        $waText = tkt_mkt_clean_multiline($input['wa_draft'], 1500);
        $existingDraft['wa_draft'] = $waText;
        $lead['last_wa_draft'] = $waText;
    }
    $existingDraft['edited_at'] = date('Y-m-d H:i:s');
    $lead['ai_draft'] = $existingDraft;
    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_send_json(array('ok' => true, 'item' => $lead), 200);
}

if ($action === 'lead_log_wa_outreach') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $waUsed = tkt_mkt_clean_text(isset($input['whatsapp']) ? $input['whatsapp'] : '', 40);
    $lead = tkt_mkt_find_item('leads', 'lead_id', $leadId);
    if ($lead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($lead);
    if ($waUsed !== '') {
        $lead['whatsapp'] = $waUsed;
    }
    if (isset($input['wa_draft']) && trim((string) $input['wa_draft']) !== '') {
        $lead['last_wa_draft'] = tkt_mkt_clean_multiline($input['wa_draft'], 1500);
    }
    $lead['last_contact_at'] = date('Y-m-d H:i:s');
    $lead['checklist']['followed_up'] = true;
    if ($lead['status'] === 'New Lead') {
        $lead['status'] = 'Contacted';
    }
    $lead['next_followup_at'] = date('Y-m-d', strtotime('+3 days'));
    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
    tkt_mkt_append_timeline($lead, tkt_mkt_make_timeline_entry($actor, 'followup', $lead['status'], 'Membuka WhatsApp (wa.me) untuk tindak lanjut prospek.', 'Jadwal follow-up berikutnya: ' . $lead['next_followup_at']));
    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_log('leads', 'INFO', 'Log WA outreach dicatat untuk ' . $leadId, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'item' => $lead), 200);
}

if ($action === 'lead_snooze_followup') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $days = isset($input['days']) ? max(1, min(14, (int) $input['days'])) : 2;
    $lead = tkt_mkt_find_item('leads', 'lead_id', $leadId);
    if ($lead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($lead);
    $lead['next_followup_at'] = date('Y-m-d', strtotime('+' . $days . ' days'));
    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
    tkt_mkt_append_timeline($lead, tkt_mkt_make_timeline_entry($actor, 'followup', $lead['status'], 'Jadwal follow-up ditunda +' . $days . ' hari ke ' . $lead['next_followup_at'] . '.', 'Follow-up dijadwalkan ulang'));
    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_send_json(array('ok' => true, 'item' => $lead), 200);
}

if ($action === 'lead_queue_outbound') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $subject = tkt_mkt_clean_text(isset($input['subject']) ? $input['subject'] : '', 180);
    $body = tkt_mkt_clean_multiline(isset($input['body']) ? $input['body'] : '', 4000);
    $overrideEmail = tkt_mkt_clean_text(isset($input['email']) ? $input['email'] : '', 120);
    $overrideWa = tkt_mkt_clean_text(isset($input['whatsapp']) ? $input['whatsapp'] : '', 40);
    $schedInput = tkt_mkt_clean_text(isset($input['scheduled_at']) ? $input['scheduled_at'] : '', 30);

    $lead = tkt_mkt_find_item('leads', 'lead_id', $leadId);
    if ($lead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($lead);
    if ($overrideEmail !== '') {
        $lead['email'] = $overrideEmail;
    }
    if ($overrideWa !== '') {
        $lead['whatsapp'] = $overrideWa;
    }
    if (empty($lead['email']) || !filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Email tujuan valid wajib diisi sebelum masuk Outbox / Antrean Terjadwal.'), 422);
    }
    if ($subject === '' || $body === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Subject dan isi email wajib diisi sebelum dijadwalkan.'), 422);
    }

    $schedAt = ($schedInput !== '' && strtotime($schedInput) !== false) ? date('Y-m-d H:i', strtotime($schedInput)) : date('Y-m-d H:i');
    $outboundList = tkt_mkt_read_json('outbound', array());
    $existingOut = null;
    foreach ($outboundList as $ob) {
        if (isset($ob['source_lead_id']) && $ob['source_lead_id'] === $leadId && isset($ob['approval_status']) && $ob['approval_status'] !== 'Sent') {
            $existingOut = $ob;
            break;
        }
    }

    $prospect = array(
        'prospect_id'      => $existingOut !== null ? $existingOut['prospect_id'] : tkt_mkt_new_id('OUT'),
        'source_lead_id'   => $leadId,
        'segment'          => $lead['service_category'],
        'company_name'     => $lead['company_name'],
        'pic_name'         => $lead['pic_name'],
        'pic_role'         => 'IT / Management',
        'email'            => $lead['email'],
        'whatsapp'         => $lead['whatsapp'],
        'trigger_signal'   => 'Pipeline Lead (' . $lead['status'] . ')',
        'ai_draft_subject' => $subject,
        'ai_draft_body'    => $body,
        'approval_status'  => 'Scheduled',
        'scheduled_at'     => $schedAt,
        'queued_by'        => $user['username'],
        'sent_at'          => '',
        'last_error'       => '',
    );
    tkt_mkt_upsert_item('outbound', 'prospect_id', $prospect, true);
    $lead['ai_draft'] = is_array($lead['ai_draft']) ? $lead['ai_draft'] : array();
    $lead['ai_draft']['email_subject'] = $subject;
    $lead['ai_draft']['email_body'] = $body;
    $lead['ai_draft']['edited_at'] = date('Y-m-d H:i:s');
    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_log('outbound', 'INFO', 'Draf lead ' . $leadId . ' dijadwalkan ke Outbox (' . $schedAt . ')', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'prospect' => $prospect, 'lead' => $lead), 200);
}

if ($action === 'lead_quick_contact_save') {
    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $lead = tkt_mkt_find_item('leads', 'lead_id', $leadId);
    if ($lead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($lead);
    if (array_key_exists('email', $input)) {
        $newEmail = tkt_mkt_clean_text($input['email'], 120);
        if ($newEmail !== '' && !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Format alamat email tujuan tidak valid.'), 422);
        }
        $lead['email'] = $newEmail;
    }
    if (array_key_exists('whatsapp', $input)) {
        $lead['whatsapp'] = tkt_mkt_clean_text($input['whatsapp'], 40);
    }
    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_log('leads', 'INFO', 'Kontak cepat lead diperbarui untuk ' . $leadId, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'item' => $lead), 200);
}

if ($action === 'lead_send_email') {
    if (!tkt_mkt_check_rate_limit('lead_mail_' . $user['username'], 10, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Terlalu banyak pengiriman email dalam 10 menit. Tunggu sebentar sebelum mengirim lagi.'), 429);
    }
    $quotaBefore = tkt_mkt_get_outbound_quota($config);
    if ($quotaBefore['remaining'] <= 0) {
        tkt_mkt_send_json(array(
            'ok'    => false,
            'error' => 'Batas aman pengiriman email harian (' . $quotaBefore['daily_limit'] . ' email/hari) sudah tercapai untuk menjaga reputasi domain.',
            'quota' => $quotaBefore,
        ), 429);
    }

    $leadId = tkt_mkt_clean_text(isset($input['lead_id']) ? $input['lead_id'] : '', 40);
    $subject = tkt_mkt_clean_text(isset($input['subject']) ? $input['subject'] : '', 180);
    $body = tkt_mkt_clean_multiline(isset($input['body']) ? $input['body'] : '', 4000);
    $overrideEmail = tkt_mkt_clean_text(isset($input['email']) ? $input['email'] : '', 120);
    $overrideWa = tkt_mkt_clean_text(isset($input['whatsapp']) ? $input['whatsapp'] : '', 40);
    $lead = tkt_mkt_find_item('leads', 'lead_id', $leadId);
    if ($lead === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Lead tidak ditemukan.'), 404);
    }
    $lead = tkt_mkt_normalize_lead($lead);
    if ($overrideEmail !== '') {
        if (!filter_var($overrideEmail, FILTER_VALIDATE_EMAIL)) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Format alamat email tujuan tidak valid.'), 422);
        }
        $lead['email'] = $overrideEmail;
    }
    if ($overrideWa !== '') {
        $lead['whatsapp'] = $overrideWa;
    }
    if (empty($lead['email'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Lead ini belum memiliki alamat email. Isi kolom Email Tujuan pada modal lalu kirim ulang.'), 422);
    }
    if ($subject === '' || $body === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Subject dan isi email wajib diisi sebelum mengirim.'), 422);
    }

    $mailRes = tkt_mkt_send_email_as_user($config, $business, $user, $lead['email'], $lead['pic_name'], $subject, $body);
    if (empty($mailRes['ok'])) {
        tkt_mkt_log('mailer', 'ERROR', 'Gagal mengirim email ke lead ' . $leadId . ': ' . $mailRes['error'], $user['username'], $config);
        tkt_mkt_send_json(array('ok' => false, 'error' => $mailRes['error']), 500);
    }
    $quotaCheck = tkt_mkt_consume_outbound_quota($config);
    $transportUsed = isset($mailRes['transport']) ? $mailRes['transport'] : 'system_mail';

    $lead = tkt_mkt_normalize_lead($lead);
    $lead['last_contact_at'] = date('Y-m-d H:i:s');
    $lead['checklist']['followed_up'] = true;
    if ($lead['status'] === 'New Lead') {
        $lead['status'] = 'Contacted';
    }
    $lead['next_followup_at'] = date('Y-m-d', strtotime('+3 days'));
    if (is_array($lead['ai_draft'])) {
        $lead['ai_draft']['email_subject'] = $subject;
        $lead['ai_draft']['email_body'] = $body;
        $lead['ai_draft']['edited_at'] = date('Y-m-d H:i:s');
    }
    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
    tkt_mkt_append_timeline($lead, tkt_mkt_make_timeline_entry($actor, 'followup', $lead['status'], 'Email penawaran/follow-up terkirim (' . $transportUsed . '): ' . $subject, 'Jadwal follow-up berikutnya: ' . $lead['next_followup_at']));
    tkt_mkt_upsert_item('leads', 'lead_id', $lead, false);
    tkt_mkt_log('mailer', 'INFO', 'Email human-approved terkirim ke lead ' . $leadId . ' via ' . $transportUsed, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'item' => $lead, 'transport' => $transportUsed, 'quota' => isset($quotaCheck['quota']) ? $quotaCheck['quota'] : $quotaBefore), 200);
}

if ($action === 'pricing_save') {
    tkt_mkt_require_supervisor_role($user);
    $code = tkt_mkt_clean_text(isset($input['item_code']) ? $input['item_code'] : '', 32);
    $existing = $code !== '' ? tkt_mkt_find_item('pricing', 'item_code', $code) : null;
    $name = tkt_mkt_clean_text(isset($input['item_name']) ? $input['item_name'] : '', 120);
    $category = tkt_mkt_clean_text(isset($input['category']) ? $input['category'] : 'Cabling & FO', 60);
    $unit = tkt_mkt_clean_text(isset($input['unit']) ? $input['unit'] : 'titik', 30);
    $minPrice = max(0, (int) (isset($input['min_price_idr']) ? $input['min_price_idr'] : 0));
    $maxPrice = max($minPrice, (int) (isset($input['max_price_idr']) ? $input['max_price_idr'] : $minPrice));

    if ($name === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Nama item layanan/material wajib diisi.'), 422);
    }

    $record = array(
        'item_code'     => $existing !== null ? $existing['item_code'] : ($code !== '' ? strtoupper($code) : tkt_mkt_new_id('PRC')),
        'category'      => $category,
        'item_name'     => $name,
        'unit'          => $unit !== '' ? $unit : 'unit',
        'min_price_idr' => $minPrice,
        'max_price_idr' => $maxPrice,
        'spec_notes'    => tkt_mkt_clean_text(isset($input['spec_notes']) ? $input['spec_notes'] : '', 200),
        'is_active'     => isset($input['is_active']) ? (bool) $input['is_active'] : true,
        'updated_at'    => date('Y-m-d H:i:s'),
    );

    $saved = tkt_mkt_upsert_item('pricing', 'item_code', $record, false);
    tkt_mkt_log('pricing', 'INFO', 'Master harga ' . $saved['mode'] . ': ' . $record['item_code'], $user['username'], $config);
    tkt_mkt_push_gas_webhook($config, 'pricing_upsert', $record);
    tkt_mkt_send_json(array('ok' => true, 'mode' => $saved['mode'], 'item' => $record), 200);
}

if ($action === 'pricing_delete') {
    tkt_mkt_require_supervisor_role($user);
    $code = tkt_mkt_clean_text(isset($input['item_code']) ? $input['item_code'] : '', 32);
    $res = tkt_mkt_delete_item('pricing', 'item_code', $code);
    tkt_mkt_log('pricing', 'INFO', 'Item harga dihapus: ' . $code, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'deleted' => $res['deleted']), 200);
}

if ($action === 'pricing_load_starter') {
    tkt_mkt_require_supervisor_role($user);
    $current = tkt_mkt_read_json('pricing', array());
    if (!empty($current)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Daftar harga sudah berisi item. Hapus atau edit langsung di tabel.'), 409);
    }
    // Template kategori standar dengan nominal awal 0 (tidak pernah hardcode harga material!)
    $now = date('Y-m-d H:i:s');
    $starter = array(
        array('item_code' => 'LAN-CAT6', 'category' => 'Structured Cabling', 'item_name' => 'Penarikan Kabel UTP Cat6 + Conduit & Terminasi', 'unit' => 'titik', 'min_price_idr' => 0, 'max_price_idr' => 0, 'spec_notes' => 'Isi tarif aktual per titik (termasuk jasa & aksesori)', 'is_active' => true, 'updated_at' => $now),
        array('item_code' => 'LAN-CAT6A', 'category' => 'Structured Cabling', 'item_name' => 'Penarikan Kabel UTP Cat6A Shielded + Label TIA-568', 'unit' => 'titik', 'min_price_idr' => 0, 'max_price_idr' => 0, 'spec_notes' => 'Isi tarif aktual per titik 10GbE', 'is_active' => true, 'updated_at' => $now),
        array('item_code' => 'TEST-FLUKE', 'category' => 'Sertifikasi & Uji', 'item_name' => 'Uji Sertifikasi Fluke DSX CableAnalyzer', 'unit' => 'titik', 'min_price_idr' => 0, 'max_price_idr' => 0, 'spec_notes' => 'Isi tarif per titik uji + laporan PDF', 'is_active' => true, 'updated_at' => $now),
        array('item_code' => 'FO-SPLICE', 'category' => 'Fiber Optic', 'item_name' => 'Fusion Splicing Fiber Optic + Uji OTDR', 'unit' => 'core', 'min_price_idr' => 0, 'max_price_idr' => 0, 'spec_notes' => 'Isi tarif per core splicing + OTB/pigtail', 'is_active' => true, 'updated_at' => $now),
        array('item_code' => 'CCTV-IP', 'category' => 'CCTV & Access', 'item_name' => 'Instalasi & Konfigurasi IP CCTV Enterprise PoE', 'unit' => 'kamera', 'min_price_idr' => 0, 'max_price_idr' => 0, 'spec_notes' => 'Isi tarif instalasi per kamera (di luar unit NVR)', 'is_active' => true, 'updated_at' => $now),
        array('item_code' => 'RACK-TIDY', 'category' => 'Data Center & Rack', 'item_name' => 'Perapihan Rack Server & Patch Panel Labeling', 'unit' => 'rack', 'min_price_idr' => 0, 'max_price_idr' => 0, 'spec_notes' => 'Isi tarif jasa per rack 20U-42U', 'is_active' => true, 'updated_at' => $now),
    );
    tkt_mkt_write_json('pricing', $starter);
    tkt_mkt_log('pricing', 'INFO', 'Template kategori standar (nominal Rp 0) dimuat oleh ' . $user['username'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'items' => $starter), 200);
}

if ($action === 'estimate_calculate') {
    $quantities = isset($input['quantities']) && is_array($input['quantities']) ? $input['quantities'] : array();
    $pricing = tkt_mkt_read_json('pricing', array());
    $breakdown = array();
    $totalMin = 0;
    $totalMax = 0;
    $hasZeroPrice = false;

    foreach ($pricing as $item) {
        if (empty($item['is_active'])) {
            continue;
        }
        $code = isset($item['item_code']) ? $item['item_code'] : '';
        $qty = isset($quantities[$code]) ? max(0, (int) $quantities[$code]) : 0;
        if ($qty <= 0) {
            continue;
        }
        $minU = (int) $item['min_price_idr'];
        $maxU = (int) $item['max_price_idr'];
        if ($minU === 0 && $maxU === 0) {
            $hasZeroPrice = true;
        }
        $subMin = $qty * $minU;
        $subMax = $qty * $maxU;
        $totalMin += $subMin;
        $totalMax += $subMax;
        $breakdown[] = array(
            'item_code' => $code,
            'item_name' => $item['item_name'],
            'unit'      => $item['unit'],
            'qty'       => $qty,
            'sub_min'   => $subMin,
            'sub_max'   => $subMax,
        );
    }

    tkt_mkt_send_json(array(
        'ok'             => true,
        'breakdown'      => $breakdown,
        'total_min_idr'  => $totalMin,
        'total_max_idr'  => $totalMax,
        'has_zero_price' => $hasZeroPrice,
    ), 200);
}

if ($action === 'outbound_save') {
    $pid = isset($input['prospect_id']) ? tkt_mkt_clean_text($input['prospect_id'], 40) : '';
    $existing = $pid !== '' ? tkt_mkt_find_item('outbound', 'prospect_id', $pid) : null;
    $company = tkt_mkt_clean_text(isset($input['company_name']) ? $input['company_name'] : '', 120);
    $email = tkt_mkt_clean_text(isset($input['email']) ? $input['email'] : '', 120);

    if ($company === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Nama perusahaan dan email target yang valid wajib diisi.'), 422);
    }

    $record = array(
        'prospect_id'      => $existing !== null ? $existing['prospect_id'] : tkt_mkt_new_id('OUT'),
        'source_lead_id'   => $existing !== null && isset($existing['source_lead_id']) ? $existing['source_lead_id'] : tkt_mkt_clean_text(isset($input['source_lead_id']) ? $input['source_lead_id'] : '', 40),
        'segment'          => tkt_mkt_clean_text(isset($input['segment']) ? $input['segment'] : 'IT Manager', 50),
        'company_name'     => $company,
        'pic_name'         => tkt_mkt_clean_text(isset($input['pic_name']) ? $input['pic_name'] : 'Bapak/Ibu', 80),
        'pic_role'         => tkt_mkt_clean_text(isset($input['pic_role']) ? $input['pic_role'] : 'IT / Facility Manager', 80),
        'email'            => $email,
        'whatsapp'         => tkt_mkt_clean_text(isset($input['whatsapp']) ? $input['whatsapp'] : '', 32),
        'trigger_signal'   => tkt_mkt_clean_text(isset($input['trigger_signal']) ? $input['trigger_signal'] : '', 240),
        'ai_draft_subject' => $existing !== null && isset($existing['ai_draft_subject']) ? $existing['ai_draft_subject'] : '',
        'ai_draft_body'    => $existing !== null && isset($existing['ai_draft_body']) ? $existing['ai_draft_body'] : '',
        'approval_status'  => ($existing !== null && !empty($existing['approval_status'])) ? $existing['approval_status'] : 'Draft',
        'scheduled_at'     => $existing !== null && isset($existing['scheduled_at']) ? $existing['scheduled_at'] : '',
        'queued_by'        => $existing !== null && !empty($existing['queued_by']) ? $existing['queued_by'] : $user['username'],
        'sent_at'          => ($existing !== null && isset($existing['sent_at'])) ? $existing['sent_at'] : '',
        'last_error'       => '',
    );

    $saved = tkt_mkt_upsert_item('outbound', 'prospect_id', $record, true);
    tkt_mkt_log('outbound', 'INFO', 'Target outbound ' . $saved['mode'] . ': ' . $company, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'mode' => $saved['mode'], 'item' => $record), 200);
}

if ($action === 'outbound_delete') {
    $pid = tkt_mkt_clean_text(isset($input['prospect_id']) ? $input['prospect_id'] : '', 40);
    $res = tkt_mkt_delete_item('outbound', 'prospect_id', $pid);
    tkt_mkt_send_json(array('ok' => true, 'deleted' => $res['deleted']), 200);
}

if ($action === 'outbound_generate_draft') {
    $pid = tkt_mkt_clean_text(isset($input['prospect_id']) ? $input['prospect_id'] : '', 40);
    $forceRegenerate = !empty($input['force_regenerate']);
    $prospect = tkt_mkt_find_item('outbound', 'prospect_id', $pid);
    if ($prospect === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Target prospek tidak ditemukan.'), 404);
    }
    if (!$forceRegenerate && !empty($prospect['ai_draft_body'])) {
        $cachedDraft = array(
            'subject' => isset($prospect['ai_draft_subject']) ? $prospect['ai_draft_subject'] : '',
            'body'    => (string) $prospect['ai_draft_body'],
            'engine'  => isset($prospect['ai_engine']) ? $prospect['ai_engine'] : 'cached_db',
            'model'   => isset($prospect['ai_model']) ? $prospect['ai_model'] : 'saved',
            'cached'  => true,
        );
        tkt_mkt_send_json(array('ok' => true, 'draft' => $cachedDraft, 'item' => $prospect), 200);
    }
    if (!tkt_mkt_check_rate_limit('ai_outbound_' . $user['username'], 20, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas permintaan AI tercapai. Tunggu beberapa menit.'), 429);
    }
    $draft = tkt_mkt_ai_outbound_draft($config, $business, $prospect, $user);
    $prospect['ai_draft_subject'] = $draft['subject'];
    $prospect['ai_draft_body'] = $draft['body'];
    $prospect['ai_engine'] = $draft['engine'];
    $prospect['ai_model'] = $draft['model'];
    $prospect['queued_by'] = $user['username'];
    if (empty($prospect['approval_status']) || $prospect['approval_status'] === 'Draft') {
        $prospect['approval_status'] = 'Ready Review';
    }
    tkt_mkt_upsert_item('outbound', 'prospect_id', $prospect, false);
    $draft['cached'] = false;
    tkt_mkt_log('ai_proxy', 'INFO', 'Draf outbound dibuat untuk ' . $pid . ' via ' . $draft['engine'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'draft' => $draft, 'item' => $prospect), 200);
}

if ($action === 'outbound_send_approved') {
    $pid = tkt_mkt_clean_text(isset($input['prospect_id']) ? $input['prospect_id'] : '', 40);
    $subject = tkt_mkt_clean_text(isset($input['subject']) ? $input['subject'] : '', 180);
    $body = tkt_mkt_clean_multiline(isset($input['body']) ? $input['body'] : '', 4000);
    $scheduleMode = !empty($input['schedule_only']);
    $schedInput = tkt_mkt_clean_text(isset($input['scheduled_at']) ? $input['scheduled_at'] : '', 30);
    $prospect = tkt_mkt_find_item('outbound', 'prospect_id', $pid);
    if ($prospect === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Target prospek tidak ditemukan.'), 404);
    }
    if ($subject === '' || $body === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Subject dan isi email hasil review manusia tidak boleh kosong.'), 422);
    }

    if ($scheduleMode) {
        $schedAt = ($schedInput !== '' && strtotime($schedInput) !== false) ? date('Y-m-d H:i', strtotime($schedInput)) : date('Y-m-d H:i');
        $prospect['ai_draft_subject'] = $subject;
        $prospect['ai_draft_body'] = $body;
        $prospect['approval_status'] = 'Scheduled';
        $prospect['scheduled_at'] = $schedAt;
        $prospect['queued_by'] = $user['username'];
        $prospect['last_error'] = '';
        tkt_mkt_upsert_item('outbound', 'prospect_id', $prospect, false);
        tkt_mkt_log('outbound', 'INFO', 'Prospek ' . $pid . ' masuk antrean terjadwal Outbox (' . $schedAt . ')', $user['username'], $config);
        tkt_mkt_send_json(array('ok' => true, 'scheduled' => true, 'item' => $prospect), 200);
    }

    $quotaBefore = tkt_mkt_get_outbound_quota($config);
    if ($quotaBefore['remaining'] <= 0) {
        tkt_mkt_send_json(array(
            'ok'    => false,
            'error' => 'Batas aman pengiriman outbound harian (' . $quotaBefore['daily_limit'] . ' email/hari) tercapai untuk menjaga reputasi domain teknotama.com.',
            'quota' => $quotaBefore,
        ), 429);
    }

    $mailRes = tkt_mkt_send_email_as_user($config, $business, $user, $prospect['email'], $prospect['pic_name'], $subject, $body);
    if (empty($mailRes['ok'])) {
        tkt_mkt_log('outbound', 'ERROR', 'Gagal kirim outbound ' . $pid . ': ' . $mailRes['error'], $user['username'], $config);
        tkt_mkt_send_json(array('ok' => false, 'error' => $mailRes['error'], 'quota' => $quotaBefore), 500);
    }
    $quotaCheck = tkt_mkt_consume_outbound_quota($config);
    $transportUsed = isset($mailRes['transport']) ? $mailRes['transport'] : 'system_mail';

    $prospect['ai_draft_subject'] = $subject;
    $prospect['ai_draft_body'] = $body;
    $prospect['approval_status'] = 'Sent';
    $prospect['sent_at'] = date('Y-m-d H:i:s');
    $prospect['transport_used'] = $transportUsed;
    $prospect['last_error'] = '';
    tkt_mkt_upsert_item('outbound', 'prospect_id', $prospect, false);

    if (!empty($prospect['source_lead_id'])) {
        $srcLead = tkt_mkt_find_item('leads', 'lead_id', $prospect['source_lead_id']);
        if ($srcLead !== null) {
            $srcLead = tkt_mkt_normalize_lead($srcLead);
            $srcLead['last_contact_at'] = date('Y-m-d H:i:s');
            $srcLead['checklist']['followed_up'] = true;
            if ($srcLead['status'] === 'New Lead') {
                $srcLead['status'] = 'Contacted';
            }
            $srcLead['next_followup_at'] = date('Y-m-d', strtotime('+3 days'));
            $actorName = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
            tkt_mkt_append_timeline($srcLead, tkt_mkt_make_timeline_entry($actorName, 'followup', $srcLead['status'], 'Email Outbox terkirim (' . $transportUsed . '): ' . $subject, 'Follow-up berikutnya: ' . $srcLead['next_followup_at']));
            tkt_mkt_upsert_item('leads', 'lead_id', $srcLead, false);
        }
    }

    tkt_mkt_log('outbound', 'INFO', 'Email outbound human-approved terkirim ke ' . $pid . ' via ' . $transportUsed, $user['username'], $config);
    tkt_mkt_push_gas_webhook($config, 'outbound_sent', $prospect);
    tkt_mkt_send_json(array('ok' => true, 'item' => $prospect, 'quota' => $quotaCheck['quota'], 'transport' => $transportUsed), 200);
}

if ($action === 'outbound_process_queue') {
    $res = tkt_mkt_process_outbound_queue($config, $business, $user['username'], 5);
    tkt_mkt_send_json(array_merge(array('ok' => true), $res, array('quota' => tkt_mkt_get_outbound_quota($config))), 200);
}

if ($action === 'casestudy_generate') {
    if (!tkt_mkt_check_rate_limit('ai_cs_' . $user['username'], 15, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas permintaan AI tercapai. Tunggu beberapa menit.'), 429);
    }
    $title = tkt_mkt_clean_text(isset($input['project_title']) ? $input['project_title'] : '', 140);
    $industry = tkt_mkt_clean_text(isset($input['industry']) ? $input['industry'] : '', 80);
    $problem = tkt_mkt_clean_multiline(isset($input['problem_summary']) ? $input['problem_summary'] : '', 500);
    $points = tkt_mkt_clean_text(isset($input['points_count']) ? $input['points_count'] : '', 200);
    $testResult = tkt_mkt_clean_text(isset($input['test_result']) ? $input['test_result'] : '', 200);

    if ($title === '' || $problem === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Judul proyek dan ringkasan masalah wajib diisi.'), 422);
    }

    $generated = tkt_mkt_ai_case_study_and_proposal($config, $business, array(
        'project_title'   => $title,
        'industry'        => $industry !== '' ? $industry : 'Perkantoran Korporat',
        'problem_summary' => $problem,
        'points_count'    => $points !== '' ? $points : 'Instalasi infrastruktur terstruktur',
        'test_result'     => $testResult !== '' ? $testResult : 'Terverifikasi uji fungsi dan pelabelan lengkap',
    ));

    $record = array(
        'case_id'           => tkt_mkt_new_id('CS'),
        'project_title'     => $title,
        'industry'          => $industry !== '' ? $industry : 'Perkantoran Korporat',
        'problem_summary'   => $problem,
        'points_count'      => $points,
        'test_result'       => $testResult,
        'seo_article_draft' => $generated['seo_article_draft'],
        'proposal_outline'  => $generated['proposal_outline'],
        'status'            => 'Draft Siap Review',
        'created_at'        => date('Y-m-d H:i:s'),
    );

    tkt_mkt_upsert_item('case_studies', 'case_id', $record, true);
    tkt_mkt_log('casestudy', 'INFO', 'Studi kasus & proposal dibuat: ' . $record['case_id'] . ' (' . $generated['engine'] . ')', $user['username'], $config);
    tkt_mkt_push_gas_webhook($config, 'casestudy_created', $record);
    tkt_mkt_send_json(array('ok' => true, 'item' => $record, 'engine' => $generated['engine']), 200);
}

if ($action === 'casestudy_delete') {
    $cid = tkt_mkt_clean_text(isset($input['case_id']) ? $input['case_id'] : '', 40);
    $res = tkt_mkt_delete_item('case_studies', 'case_id', $cid);
    tkt_mkt_send_json(array('ok' => true, 'deleted' => $res['deleted']), 200);
}

if ($action === 'business_save') {
    tkt_mkt_require_admin_only($user);
    $updated = array(
        'company_name'      => tkt_mkt_clean_text(isset($input['company_name']) ? $input['company_name'] : $business['company_name'], 120),
        'brand_short'       => tkt_mkt_clean_text(isset($input['brand_short']) ? $input['brand_short'] : $business['brand_short'], 80),
        'domain'            => tkt_mkt_clean_text(isset($input['domain']) ? $input['domain'] : $business['domain'], 120),
        'industry_focus'    => tkt_mkt_clean_text(isset($input['industry_focus']) ? $input['industry_focus'] : $business['industry_focus'], 160),
        'office_address'    => tkt_mkt_clean_text(isset($input['office_address']) ? $input['office_address'] : $business['office_address'], 240),
        'official_email'    => tkt_mkt_clean_text(isset($input['official_email']) ? $input['official_email'] : $business['official_email'], 120),
        'official_phone'    => tkt_mkt_clean_text(isset($input['official_phone']) ? $input['official_phone'] : $business['official_phone'], 40),
        'official_whatsapp' => tkt_mkt_normalize_phone_wa(isset($input['official_whatsapp']) ? $input['official_whatsapp'] : $business['official_whatsapp']),
        'services_summary'  => tkt_mkt_clean_multiline(isset($input['services_summary']) ? $input['services_summary'] : $business['services_summary'], 600),
        'value_proposition' => tkt_mkt_clean_multiline(isset($input['value_proposition']) ? $input['value_proposition'] : $business['value_proposition'], 500),
        'ai_tone'           => tkt_mkt_clean_text(isset($input['ai_tone']) ? $input['ai_tone'] : $business['ai_tone'], 300),
    );
    tkt_mkt_write_json('business', $updated);
    tkt_mkt_log('settings', 'INFO', 'Profil bisnis & modul AI diperbarui', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'business' => $updated), 200);
}

if ($action === 'integrations_save') {
    tkt_mkt_require_admin_only($user);
    $current = tkt_mkt_read_json('integrations', array());
    $newToken = trim((string) (isset($input['telegram_bot_token']) ? $input['telegram_bot_token'] : ''));
    $newSecret = trim((string) (isset($input['gas_shared_secret']) ? $input['gas_shared_secret'] : ''));
    $gasUrlRaw = trim((string) (isset($input['gas_webhook_url']) ? $input['gas_webhook_url'] : ''));
    $gasUrl = '';
    if ($gasUrlRaw !== '') {
        if (!filter_var($gasUrlRaw, FILTER_VALIDATE_URL) || stripos($gasUrlRaw, 'https://script.google.com/macros/s/') !== 0) {
            tkt_mkt_log('settings', 'SECURITY', 'URL Webhook GAS tidak valid ditolak: ' . tkt_mkt_clean_text($gasUrlRaw, 120), $user['username'], $config);
            tkt_mkt_send_json(array('ok' => false, 'error' => 'GAS Webhook URL harus diawali https://script.google.com/macros/s/...'), 422);
        }
        $gasUrl = tkt_mkt_clean_text($gasUrlRaw, 260);
    }

    $gdriveUrlRaw = trim((string) (isset($input['gdrive_folder_url']) ? $input['gdrive_folder_url'] : ''));
    $gsheetUrlRaw = trim((string) (isset($input['gsheet_url']) ? $input['gsheet_url'] : ''));
    $gdriveUrl = '';
    if ($gdriveUrlRaw !== '') {
        if (!filter_var($gdriveUrlRaw, FILTER_VALIDATE_URL) || stripos($gdriveUrlRaw, 'https://drive.google.com/') !== 0) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Link Folder Google Drive harus diawali https://drive.google.com/...'), 422);
        }
        $gdriveUrl = tkt_mkt_clean_text($gdriveUrlRaw, 320);
    }
    $gsheetUrl = '';
    if ($gsheetUrlRaw !== '') {
        if (!filter_var($gsheetUrlRaw, FILTER_VALIDATE_URL) || stripos($gsheetUrlRaw, 'https://docs.google.com/spreadsheets/') !== 0) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Link Google Sheet CRM harus diawali https://docs.google.com/spreadsheets/...'), 422);
        }
        $gsheetUrl = tkt_mkt_clean_text($gsheetUrlRaw, 320);
    }

    $newTavily = trim((string) (isset($input['tavily_api_key']) ? $input['tavily_api_key'] : ''));
    $newSerper = trim((string) (isset($input['serper_api_key']) ? $input['serper_api_key'] : ''));
    $newCronSecret = trim((string) (isset($input['cron_secret']) ? $input['cron_secret'] : ''));

    $sealSecretField = function ($plainInput, $fieldName) use ($current, $config) {
        if ($plainInput !== '') {
            return tkt_mkt_encrypt_secret($plainInput, $config);
        }
        if (!empty($current[$fieldName . '_enc'])) {
            $oldPlain = tkt_mkt_decrypt_secret($current[$fieldName . '_enc'], $config);
            if ($oldPlain !== '' && strpos($current[$fieldName . '_enc'], 'v1:') === 0) {
                return tkt_mkt_encrypt_secret($oldPlain, $config);
            }
            return $current[$fieldName . '_enc'];
        }
        if (!empty($current[$fieldName])) {
            return tkt_mkt_encrypt_secret((string) $current[$fieldName], $config);
        }
        return '';
    };

    $updated = array(
        'telegram_bot_token_enc' => $sealSecretField($newToken, 'telegram_bot_token'),
        'telegram_chat_id'       => tkt_mkt_clean_text(isset($input['telegram_chat_id']) ? $input['telegram_chat_id'] : '', 60),
        'gas_webhook_url'        => $gasUrl,
        'gas_shared_secret_enc'  => $sealSecretField($newSecret, 'gas_shared_secret'),
        'gdrive_folder_url'      => $gdriveUrl,
        'gsheet_url'             => $gsheetUrl,
        'outbound_daily_limit'   => max(1, min(200, (int) (isset($input['outbound_daily_limit']) ? $input['outbound_daily_limit'] : 25))),
        'email_reply_to'         => tkt_mkt_clean_text(isset($input['email_reply_to']) ? $input['email_reply_to'] : $config['email_reply_to'], 120),
        'alert_email_to'         => tkt_mkt_clean_text(isset($input['alert_email_to']) ? $input['alert_email_to'] : $config['alert_email_to'], 120),
        'tavily_api_key_enc'     => $sealSecretField($newTavily, 'tavily_api_key'),
        'serper_api_key_enc'     => $sealSecretField($newSerper, 'serper_api_key'),
        'cron_secret_enc'        => $sealSecretField($newCronSecret, 'cron_secret'),
    );
    tkt_mkt_write_json('integrations', $updated);
    tkt_mkt_log('settings', 'INFO', 'Pengaturan integrasi Telegram/GAS/Search/Kuota diperbarui (terenkripsi AES-256-GCM)', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true), 200);
}

if ($action === 'reminders_test_dispatch') {
    tkt_mkt_require_supervisor_role($user);
    $res = tkt_mkt_dispatch_daily_reminders($config, $business, $user['username'], true);
    tkt_mkt_send_json($res, 200);
}

if ($action === 'auto_tick') {
    $res = tkt_mkt_user_can_access_crm($user)
        ? tkt_mkt_maybe_run_auto_tasks($config, $business, 'auto_heartbeat_' . $user['username'], 180)
        : array('ok' => true, 'ran' => false);
    $tasDrain = array('ok' => true, 'drained_lines' => 0);
    if (tkt_mkt_user_can_access_hub($user)) {
        $tickPdo = tkt_mkt_analytics_pdo($config);
        if ($tickPdo instanceof PDO) {
            $tasDrain = tkt_tas_drain_buffer($tickPdo, 12);
        }
    }
    $resAn = (tkt_mkt_user_can_access_hub($user) && tkt_mkt_google_has_credentials($config))
        ? tkt_mkt_maybe_run_analytics_sync($config, 'auto_tick_' . $user['username'], 14400)
        : array('ok' => true, 'ran' => false);
    tkt_mkt_send_json(array(
        'ok'             => true,
        'result'         => $res,
        'tas_drain'      => $tasDrain,
        'analytics_sync' => $resAn,
        'auto_scheduler' => tkt_mkt_user_can_access_crm($user) ? tkt_mkt_read_auto_scheduler_status($config) : null,
    ), 200);
}

if ($action === 'test_telegram') {
    tkt_mkt_require_admin_only($user);
    $res = tkt_mkt_send_telegram($config, "[Uji Koneksi] Tekno AI Marketing berhasil terhubung ke Telegram Bot.\nDipicu oleh: " . $user['username'] . " (" . date('d M Y H:i') . " WIB)");
    if (empty($res['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => $res['error']), 400);
    }
    tkt_mkt_log('settings', 'INFO', 'Tes notifikasi Telegram berhasil', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true), 200);
}

if ($action === 'sync_gas') {
    tkt_mkt_require_supervisor_role($user);
    if (!tkt_mkt_check_rate_limit('sync_gas_' . $user['username'], 6, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Terlalu sering memicu sinkronisasi penuh. Tunggu beberapa menit.'), 429);
    }
    $res = tkt_mkt_push_gas_webhook($config, 'full_snapshot', array(
        'leads'             => tkt_mkt_read_json('leads', array()),
        'pricing'           => tkt_mkt_read_json('pricing', array()),
        'outbound'          => tkt_mkt_read_json('outbound', array()),
        'research_accounts' => tkt_mkt_read_json('research_accounts', array()),
        'market_signals'    => tkt_mkt_read_json('market_signals', array()),
        'case_studies'      => tkt_mkt_read_json('case_studies', array()),
    ));
    if (empty($res['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => $res['error']), 400);
    }
    tkt_mkt_log('sync', 'INFO', 'Sinkronisasi snapshot ke Google Apps Script berhasil', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true), 200);
}

if ($action === 'research_set_entity_level') {
    $rid = tkt_mkt_clean_text(isset($input['research_id']) ? $input['research_id'] : '', 40);
    $account = $rid !== '' ? tkt_mkt_find_item('research_accounts', 'research_id', $rid) : null;
    if ($account === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Data calon klien tidak ditemukan.'), 404);
    }
    $newLevel = tkt_mkt_normalize_entity_level(isset($input['entity_level']) ? $input['entity_level'] : 'subsidiary');
    $account['entity_level'] = $newLevel;
    $url = isset($account['website_url']) ? (string) $account['website_url'] : '';
    $emailsParts = tkt_mkt_partition_emails_by_host(isset($account['emails_found']) ? $account['emails_found'] : array(), tkt_mkt_normalize_root_host($url));
    $account['emails_primary'] = $emailsParts['primary'];
    $account['emails_affiliated'] = $emailsParts['affiliated'];
    if ($url !== '') {
        $prevTitle = isset($account['crawl_title']) && $account['crawl_title'] !== '' ? (string) $account['crawl_title'] : (string) $account['company_name'];
        $prevBody = (isset($account['company_summary']) ? (string) $account['company_summary'] : '') . ' ' . (isset($account['crawl_note']) ? (string) $account['crawl_note'] : '');
        $prevRedir = isset($account['website_verification']['redirected_from']) ? (string) $account['website_verification']['redirected_from'] : '';
        $account['website_verification'] = tkt_mkt_verify_website_entity_match(
            (string) $account['company_name'],
            $url,
            $prevTitle,
            $prevBody,
            $newLevel,
            $prevRedir !== '' ? ('https://' . $prevRedir . '/') : '',
            $emailsParts['affiliated']
        );
    }
    tkt_mkt_upsert_item('research_accounts', 'research_id', $account, false);
    $allNow = tkt_mkt_read_json('research_accounts', array());
    tkt_mkt_send_json(array('ok' => true, 'item' => tkt_mkt_enrich_research_account($account, $allNow)), 200);
}

if ($action === 'research_auto_resolve_site') {
    if (!tkt_mkt_check_rate_limit('ai_research_' . $user['username'], 25, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas pencarian & riset sementara tercapai. Tunggu beberapa menit.'), 429);
    }
    $rid = tkt_mkt_clean_text(isset($input['research_id']) ? $input['research_id'] : '', 40);
    $account = $rid !== '' ? tkt_mkt_find_item('research_accounts', 'research_id', $rid) : null;
    if ($account === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Data calon klien tidak ditemukan.'), 404);
    }
    $companyName = isset($account['company_name']) ? (string) $account['company_name'] : '';
    $notes = isset($account['notes']) ? (string) $account['notes'] : '';
    $entityLevel = tkt_mkt_normalize_entity_level(isset($account['entity_level']) ? $account['entity_level'] : 'subsidiary');
    $resolveRes = tkt_mkt_find_official_website($companyName, $config, $notes, empty($input['skip_domain_probe']));
    if (empty($resolveRes['ok']) || empty($resolveRes['best_url'])) {
        $account['website_candidates'] = isset($resolveRes['candidates']) ? $resolveRes['candidates'] : array();
        $account['website_resolution_source'] = 'none';
        $account['crawl_note'] = $resolveRes['note'];
        tkt_mkt_upsert_item('research_accounts', 'research_id', $account, false);
        $allNow = tkt_mkt_read_json('research_accounts', array());
        tkt_mkt_send_json(array('ok' => false, 'error' => $resolveRes['note'], 'item' => tkt_mkt_enrich_research_account($account, $allNow)), 404);
    }

    // Verify-Before-Lock: bila kandidat belum terverifikasi tinggi (misal terindikasi website induk / redirect),
    // tampilkan kandidat dulu untuk dikonfirmasi staf agar tidak salah sasaran.
    if (empty($resolveRes['auto_lock']) && empty($input['force_lock'])) {
        $account['website_candidates'] = $resolveRes['candidates'];
        $account['website_resolution_source'] = $resolveRes['provider'];
        $account['crawl_note'] = $resolveRes['note'];
        tkt_mkt_upsert_item('research_accounts', 'research_id', $account, false);
        $allNow = tkt_mkt_read_json('research_accounts', array());
        tkt_mkt_send_json(array(
            'ok'                 => true,
            'needs_confirmation' => true,
            'message'            => $resolveRes['note'],
            'item'               => tkt_mkt_enrich_research_account($account, $allNow),
            'resolution'         => $resolveRes,
        ), 200);
    }

    $foundUrl = $resolveRes['best_url'];
    $crawl = tkt_mkt_fetch_company_public_pages($foundUrl);
    $finalUrl = !empty($crawl['url']) ? $crawl['url'] : $foundUrl;
    $emailsAff = isset($crawl['emails_affiliated']) ? $crawl['emails_affiliated'] : array();
    $verification = !empty($crawl['ok'])
        ? tkt_mkt_verify_website_entity_match($companyName, $finalUrl, isset($crawl['title']) ? $crawl['title'] : '', isset($crawl['text_excerpt']) ? $crawl['text_excerpt'] : '', $entityLevel, $foundUrl, $emailsAff)
        : null;

    $analysis = tkt_mkt_analyze_company_account($config, $business, array(
        'company_name'         => $companyName,
        'industry'             => isset($account['industry']) ? $account['industry'] : '',
        'notes'                => $notes,
        'entity_level'         => $entityLevel,
        'website_verification' => $verification,
    ), $crawl);

    $account['entity_level'] = $entityLevel;
    $account['website_url'] = $finalUrl;
    $account['website_candidates'] = $resolveRes['candidates'];
    $account['website_resolution_source'] = $resolveRes['provider'];
    $account['website_verification'] = $verification;
    $account['crawl_title'] = isset($crawl['title']) ? $crawl['title'] : '';
    $account['crawl_ok'] = !empty($crawl['ok']);
    $account['crawl_note'] = !empty($crawl['ok'])
        ? ($resolveRes['note'] . ' Membaca ' . $crawl['pages_checked'] . ' halaman publik.')
        : ($resolveRes['note'] . ' Namun crawl gagal: ' . (isset($crawl['error']) ? $crawl['error'] : 'timeout'));
    $account['emails_found'] = isset($crawl['emails']) ? $crawl['emails'] : array();
    $account['emails_primary'] = isset($crawl['emails_primary']) ? $crawl['emails_primary'] : array();
    $account['emails_affiliated'] = $emailsAff;
    $account['phones_found'] = isset($crawl['phones']) ? $crawl['phones'] : array();
    $account['locations_found'] = isset($crawl['locations']) ? $crawl['locations'] : array();
    $account['icp_score'] = $analysis['icp_score'];
    $account['icp_tier'] = $analysis['icp_tier'];
    $account['company_summary'] = $analysis['company_summary'];
    $account['it_infrastructure_signals'] = $analysis['it_infrastructure_signals'];
    $account['pain_points'] = $analysis['pain_points'];
    $account['decision_maker_roles'] = $analysis['decision_maker_roles'];
    $account['recommended_entry_offer'] = $analysis['recommended_entry_offer'];
    $account['approach_strategy'] = $analysis['approach_strategy'];
    $account['engine'] = $analysis['engine'];
    if (empty($account['status']) || $account['status'] === 'Auto Discovered' || $account['status'] === 'Queued') {
        $account['status'] = 'Analyzed';
    }
    tkt_mkt_upsert_item('research_accounts', 'research_id', $account, false);
    tkt_mkt_log('research', 'INFO', 'Website resmi ditemukan otomatis (' . $resolveRes['provider'] . '): ' . $account['website_url'], $user['username'], $config);
    $allNow = tkt_mkt_read_json('research_accounts', array());
    tkt_mkt_send_json(array('ok' => true, 'needs_confirmation' => false, 'item' => tkt_mkt_enrich_research_account($account, $allNow), 'resolution' => $resolveRes), 200);
}

if ($action === 'research_analyze') {
    $researchId = tkt_mkt_clean_text(isset($input['research_id']) ? $input['research_id'] : '', 40);
    $forceRegenerate = !empty($input['force_regenerate']);
    $autoNameFromTitle = !empty($input['auto_name_from_title']);
    $existing = $researchId !== '' ? tkt_mkt_find_item('research_accounts', 'research_id', $researchId) : null;
    $companyName = tkt_mkt_clean_text(isset($input['company_name']) ? $input['company_name'] : ($existing !== null ? $existing['company_name'] : ''), 140);
    $websiteUrl = tkt_mkt_clean_text(isset($input['website_url']) ? $input['website_url'] : ($existing !== null ? $existing['website_url'] : ''), 260);
    $industry = tkt_mkt_clean_text(isset($input['industry']) ? $input['industry'] : ($existing !== null ? $existing['industry'] : ''), 80);
    $notes = tkt_mkt_clean_multiline(isset($input['notes']) ? $input['notes'] : ($existing !== null ? $existing['notes'] : ''), 500);
    $entityLevel = tkt_mkt_normalize_entity_level(isset($input['entity_level']) ? $input['entity_level'] : ($existing !== null && isset($existing['entity_level']) ? $existing['entity_level'] : 'subsidiary'));

    if ($companyName === '' && $websiteUrl === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Nama perusahaan atau URL website wajib diisi.'), 422);
    }

    // Zero-waste AI cache check: hanya pakai cache bila URL dan entitas sama (mencegah beda anak perusahaan tertukar cache)
    if (!$forceRegenerate && $existing === null && $websiteUrl !== '') {
        $normReqHost = tkt_mkt_normalize_root_host($websiteUrl);
        $reqKey = tkt_mkt_canonical_company_key($companyName);
        $allAccs = tkt_mkt_read_json('research_accounts', array());
        foreach ($allAccs as $candAcc) {
            $candHost = tkt_mkt_normalize_root_host(isset($candAcc['website_url']) ? (string) $candAcc['website_url'] : '');
            $candKey = tkt_mkt_canonical_company_key(isset($candAcc['company_name']) ? (string) $candAcc['company_name'] : '');
            $sameEntity = ($reqKey === '' || $candKey === $reqKey);
            if ($candHost !== '' && $candHost === $normReqHost && $sameEntity && !empty($candAcc['company_summary'])) {
                tkt_mkt_send_json(array('ok' => true, 'cached' => true, 'item' => tkt_mkt_enrich_research_account($candAcc, $allAccs)), 200);
            }
        }
    }

    if (!tkt_mkt_check_rate_limit('ai_research_' . $user['username'], 25, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas riset AI sementara tercapai. Tunggu beberapa menit.'), 429);
    }

    $needsConfirmation = false;
    $resolveMeta = array('ok' => false, 'auto_lock' => false, 'provider' => ($websiteUrl !== '' ? 'manual' : 'none'), 'candidates' => ($existing !== null && isset($existing['website_candidates']) ? $existing['website_candidates'] : array()), 'note' => '');
    if ($websiteUrl === '' && $companyName !== '' && empty($input['skip_auto_resolve'])) {
        $allowProbe = !empty($input['auto_resolve']) || (!empty($config['tavily_api_key']) || !empty($config['serper_api_key']));
        $resAuto = tkt_mkt_find_official_website($companyName, $config, $notes, $allowProbe);
        if (!empty($resAuto['ok']) && !empty($resAuto['best_url'])) {
            $resolveMeta = $resAuto;
            if (!empty($resAuto['auto_lock'])) {
                $websiteUrl = $resAuto['best_url'];
            } else {
                // Verify-Before-Lock: simpan kandidat agar user pilih manual sebelum dikunci
                $needsConfirmation = true;
            }
        }
    }

    $crawl = array('ok' => false, 'pages_checked' => 0, 'emails' => array(), 'emails_primary' => array(), 'emails_affiliated' => array(), 'phones' => array(), 'locations' => array(), 'title' => '', 'text_excerpt' => '', 'error' => '');
    if ($websiteUrl !== '') {
        $crawl = tkt_mkt_fetch_company_public_pages($websiteUrl);
        if (empty($crawl['ok']) && stripos((string) $crawl['error'], 'SSRF') !== false) {
            tkt_mkt_log('research', 'SECURITY', 'Percobaan URL terlarang diblokir: ' . $websiteUrl, $user['username'], $config);
            tkt_mkt_send_json(array('ok' => false, 'error' => $crawl['error']), 422);
        }
        if (($companyName === '' || $autoNameFromTitle) && !empty($crawl['title'])) {
            $cleanSiteTitle = trim(preg_replace('/\s*[\|\-\x{2013}\x{2014}]\s*(?:Home|Beranda|Official\s+Website|Website\s+Resmi|Contact|Hubungi\s+Kami).*$/iu', '', (string) $crawl['title']));
            if (strlen($cleanSiteTitle) >= 4) {
                $companyName = tkt_mkt_clean_text($cleanSiteTitle, 110);
            }
        }
        if ($companyName === '' && !empty($crawl['host'])) {
            $companyName = ucfirst(preg_replace('/^www\./i', '', $crawl['host']));
        }
    }

    $finalUrl = !empty($crawl['url']) ? $crawl['url'] : ($websiteUrl !== '' ? tkt_mkt_normalize_target_url($websiteUrl) : '');
    $emailsAff = isset($crawl['emails_affiliated']) ? $crawl['emails_affiliated'] : array();
    $verification = ($finalUrl !== '' && !empty($crawl['ok']))
        ? tkt_mkt_verify_website_entity_match($companyName, $finalUrl, isset($crawl['title']) ? $crawl['title'] : '', isset($crawl['text_excerpt']) ? $crawl['text_excerpt'] : '', $entityLevel, $websiteUrl, $emailsAff)
        : null;

    $analysis = tkt_mkt_analyze_company_account($config, $business, array(
        'company_name'         => $companyName,
        'industry'             => $industry,
        'notes'                => $notes,
        'entity_level'         => $entityLevel,
        'website_verification' => $verification,
    ), $crawl);

    $newStatus = $needsConfirmation ? 'Queued' : 'Analyzed';
    if ($existing !== null && !empty($existing['status'])) {
        $prevResStatus = (string) $existing['status'];
        if ($prevResStatus === 'Promoted Outbound' || $prevResStatus === 'Promoted CRM') {
            $newStatus = $prevResStatus;
        }
    }

    $crawlNoteText = !empty($crawl['ok'])
        ? ((!empty($resolveMeta['note']) ? $resolveMeta['note'] . ' ' : '') . 'Berhasil membaca ' . $crawl['pages_checked'] . ' halaman publik')
        : ($needsConfirmation && !empty($resolveMeta['note'])
            ? $resolveMeta['note']
            : (isset($crawl['error']) && $crawl['error'] !== '' ? $crawl['error'] : 'Analisa dari profil input'));

    $record = array(
        'research_id'               => $existing !== null ? $existing['research_id'] : tkt_mkt_new_id('RES'),
        'created_at'                => $existing !== null ? $existing['created_at'] : date('Y-m-d H:i:s'),
        'company_name'              => $companyName,
        'entity_level'              => $entityLevel,
        'website_url'               => $finalUrl,
        'website_candidates'        => isset($resolveMeta['candidates']) ? $resolveMeta['candidates'] : array(),
        'website_resolution_source' => isset($resolveMeta['provider']) ? $resolveMeta['provider'] : 'manual',
        'website_verification'      => $verification,
        'crawl_title'               => isset($crawl['title']) ? $crawl['title'] : '',
        'industry'                  => $industry !== '' ? $industry : 'Korporat B2B',
        'notes'                     => $notes,
        'crawl_ok'                  => !empty($crawl['ok']),
        'crawl_note'                => $crawlNoteText,
        'emails_found'              => isset($crawl['emails']) ? $crawl['emails'] : array(),
        'emails_primary'            => isset($crawl['emails_primary']) ? $crawl['emails_primary'] : array(),
        'emails_affiliated'         => $emailsAff,
        'phones_found'              => isset($crawl['phones']) ? $crawl['phones'] : array(),
        'locations_found'           => isset($crawl['locations']) ? $crawl['locations'] : array(),
        'icp_score'                 => $analysis['icp_score'],
        'icp_tier'                  => $analysis['icp_tier'],
        'company_summary'           => $analysis['company_summary'],
        'it_infrastructure_signals' => $analysis['it_infrastructure_signals'],
        'pain_points'               => $analysis['pain_points'],
        'decision_maker_roles'      => $analysis['decision_maker_roles'],
        'recommended_entry_offer'   => $analysis['recommended_entry_offer'],
        'approach_strategy'         => $analysis['approach_strategy'],
        'engine'                    => $analysis['engine'],
        'status'                    => $newStatus,
    );

    tkt_mkt_upsert_item('research_accounts', 'research_id', $record, true);
    tkt_mkt_remove_ignored_by_match($companyName, $finalUrl);
    tkt_mkt_log('research', 'INFO', 'Riset akun selesai: ' . $record['company_name'] . ' (ICP ' . $record['icp_score'] . ')', $user['username'], $config);
    tkt_mkt_push_gas_webhook($config, 'research_upsert', $record);
    $allNow = tkt_mkt_read_json('research_accounts', array());
    tkt_mkt_send_json(array('ok' => true, 'cached' => false, 'needs_confirmation' => $needsConfirmation, 'item' => tkt_mkt_enrich_research_account($record, $allNow)), 200);
}

if ($action === 'research_batch_import') {
    $rawRows = isset($input['rows']) && is_array($input['rows']) ? $input['rows'] : array();
    if (empty($rawRows)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Daftar perusahaan kosong.'), 422);
    }

    $added = 0;
    foreach (array_slice($rawRows, 0, 20) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $comp = tkt_mkt_clean_text(isset($row['company_name']) ? $row['company_name'] : '', 140);
        $url = tkt_mkt_clean_text(isset($row['website_url']) ? $row['website_url'] : '', 260);
        $ind = tkt_mkt_clean_text(isset($row['industry']) ? $row['industry'] : '', 80);
        if ($comp === '' && $url === '') {
            continue;
        }
        if ($url !== '') {
            $urlCheck = tkt_mkt_validate_public_url($url);
            if (empty($urlCheck['ok'])) {
                continue;
            }
            $url = $urlCheck['url'];
            if ($comp === '') {
                $comp = ucfirst(preg_replace('/^www\./i', '', $urlCheck['host']));
            }
        }
        $heur = tkt_mkt_heuristic_company_icp($comp, $ind, '', false);
        $rec = array(
            'research_id'               => tkt_mkt_new_id('RES'),
            'created_at'                => date('Y-m-d H:i:s'),
            'company_name'              => $comp,
            'website_url'               => $url,
            'industry'                  => $ind !== '' ? $ind : 'Korporat B2B',
            'notes'                     => tkt_mkt_clean_text(isset($row['notes']) ? $row['notes'] : 'Diimpor dari batch CSV', 300),
            'crawl_ok'                  => false,
            'crawl_note'                => 'Siap diriset — klik Analisa AI untuk membaca situs publik',
            'emails_found'              => array(),
            'phones_found'              => array(),
            'locations_found'           => array(),
            'icp_score'                 => $heur['score'],
            'icp_tier'                  => $heur['tier'],
            'company_summary'           => 'Menunggu analisa website & profil mendalam.',
            'it_infrastructure_signals' => $heur['signals'],
            'pain_points'               => array(),
            'decision_maker_roles'      => array('IT Manager', 'GA Manager'),
            'recommended_entry_offer'   => 'Free Site Survey & Technical Audit',
            'approach_strategy'         => 'Klik Analisa AI terlebih dahulu untuk memindai profil website resmi.',
            'engine'                    => 'batch_queue',
            'status'                    => 'Queued',
        );
        tkt_mkt_upsert_item('research_accounts', 'research_id', $rec, true);
        $added++;
    }

    tkt_mkt_log('research', 'INFO', 'Impor batch riset: ' . $added . ' perusahaan ditambahkan ke antrean', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'added' => $added), 200);
}

if ($action === 'research_delete') {
    $rid = tkt_mkt_clean_text(isset($input['research_id']) ? $input['research_id'] : '', 40);
    $existing = $rid !== '' ? tkt_mkt_find_item('research_accounts', 'research_id', $rid) : null;
    $res = tkt_mkt_delete_item('research_accounts', 'research_id', $rid);
    $ignoredEntry = null;
    if (!empty($res['deleted']) && $existing !== null && empty($input['skip_ignore'])) {
        $ignoredEntry = tkt_mkt_add_ignored_company(
            isset($existing['company_name']) ? $existing['company_name'] : '',
            isset($existing['website_url']) ? $existing['website_url'] : '',
            $user['username'],
            'deleted_by_user'
        );
        tkt_mkt_log('research', 'INFO', 'Calon klien dihapus & masuk Daftar Diabaikan: ' . (isset($existing['company_name']) ? $existing['company_name'] : $rid), $user['username'], $config);
    }
    tkt_mkt_send_json(array(
        'ok'           => true,
        'deleted'      => $res['deleted'],
        'ignored'      => ($ignoredEntry !== null),
        'ignored_item' => $ignoredEntry,
    ), 200);
}

if ($action === 'research_ignored_restore') {
    $ignId = tkt_mkt_clean_text(isset($input['ignore_id']) ? $input['ignore_id'] : '', 40);
    if ($ignId === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'ID entri Daftar Diabaikan wajib diisi.'), 422);
    }
    $res = tkt_mkt_remove_ignored_company($ignId);
    if (!empty($res['removed'])) {
        $nm = isset($res['item']['company_name']) ? $res['item']['company_name'] : $ignId;
        tkt_mkt_log('research', 'INFO', 'Perusahaan dihapus dari Daftar Diabaikan (bisa muncul lagi): ' . $nm, $user['username'], $config);
    }
    tkt_mkt_send_json(array('ok' => true, 'removed' => $res['removed'], 'item' => $res['item']), 200);
}

if ($action === 'research_signal_queue') {
    $sid = tkt_mkt_clean_text(isset($input['signal_id']) ? $input['signal_id'] : '', 40);
    $sig = $sid !== '' ? tkt_mkt_find_item('market_signals', 'signal_id', $sid) : null;
    $comp = tkt_mkt_clean_text(isset($input['company_name']) && trim((string) $input['company_name']) !== '' ? $input['company_name'] : ($sig !== null && !empty($sig['detected_company']) ? $sig['detected_company'] : ''), 140);
    $title = tkt_mkt_clean_text(isset($input['title']) && trim((string) $input['title']) !== '' ? $input['title'] : ($sig !== null && !empty($sig['title']) ? $sig['title'] : ''), 200);
    $link = tkt_mkt_clean_text(isset($input['link']) && trim((string) $input['link']) !== '' ? $input['link'] : ($sig !== null && !empty($sig['link']) ? $sig['link'] : ''), 320);
    $summary = tkt_mkt_clean_text(isset($input['summary']) && trim((string) $input['summary']) !== '' ? $input['summary'] : ($sig !== null && !empty($sig['summary']) ? $sig['summary'] : ''), 360);

    if ($comp === '') {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Nama perusahaan pada sinyal berita belum terdeteksi. Gunakan tab Input Manual untuk mengetik nama PT target.'), 422);
    }

    $accounts = tkt_mkt_read_json('research_accounts', array());
    $reqKey = tkt_mkt_canonical_company_key($comp);
    foreach ($accounts as $acc) {
        if ($reqKey !== '' && tkt_mkt_canonical_company_key(isset($acc['company_name']) ? $acc['company_name'] : '') === $reqKey) {
            tkt_mkt_send_json(array('ok' => true, 'already_exists' => true, 'item' => tkt_mkt_enrich_research_account($acc, $accounts)), 200);
        }
    }

    tkt_mkt_remove_ignored_by_match($comp, '');
    $heur = tkt_mkt_heuristic_company_icp($comp, 'Sinyal Ekspansi B2B', $title . ' ' . $summary, false);
    $relScore = ($sig !== null && isset($sig['relevance_score'])) ? (int) $sig['relevance_score'] : 70;
    $rec = array(
        'research_id'               => tkt_mkt_new_id('RES'),
        'created_at'                => date('Y-m-d H:i:s'),
        'company_name'              => $comp,
        'entity_level'              => 'subsidiary',
        'website_url'               => '',
        'industry'                  => 'Sinyal Ekspansi B2B',
        'notes'                     => 'Dari Sinyal Berita: ' . $title . ($link !== '' ? ' (' . $link . ')' : ''),
        'crawl_ok'                  => false,
        'crawl_note'                => 'Berasal dari berita — klik Auto-Cari Web atau tempel website resminya untuk menarik email & telepon kantor',
        'emails_found'              => array(),
        'emails_primary'            => array(),
        'emails_affiliated'         => array(),
        'phones_found'              => array(),
        'locations_found'           => array(),
        'icp_score'                 => max($heur['score'], $relScore),
        'icp_tier'                  => ($heur['score'] >= 75 ? 'High Fit' : 'Medium Fit'),
        'company_summary'           => $comp . ' diambil dari sinyal berita: "' . $title . '". Gunakan tombol Auto-Cari Web atau tempel website resminya untuk mengambil kontak.',
        'it_infrastructure_signals' => $heur['signals'],
        'pain_points'               => array('Kebutuhan infrastruktur jaringan, CCTV, dan rack server untuk proyek/ekspansi baru'),
        'decision_maker_roles'      => array('IT Manager', 'GA / Procurement Manager'),
        'recommended_entry_offer'   => 'Free Site Survey & Audit Jaringan / CCTV',
        'approach_strategy'         => 'Cari website & kontak resmi ' . $comp . ', lalu pindahkan ke Pipeline & Site untuk follow-up.',
        'engine'                    => 'signal_queue',
        'status'                    => 'Auto Discovered',
    );
    tkt_mkt_upsert_item('research_accounts', 'research_id', $rec, true);
    $allNow = tkt_mkt_read_json('research_accounts', array());
    tkt_mkt_log('research', 'INFO', 'Sinyal berita dimasukkan ke Meja Kerja: ' . $comp, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'already_exists' => false, 'item' => tkt_mkt_enrich_research_account($rec, $allNow)), 200);
}

if ($action === 'research_prospector_search') {
    if (!tkt_mkt_check_rate_limit('prospector_' . $user['username'], 30, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas pencarian Prospector sementara tercapai. Tunggu beberapa menit.'), 429);
    }
    $sector = tkt_mkt_clean_text(isset($input['sector']) ? $input['sector'] : 'manufacturing', 40);
    $region = tkt_mkt_clean_text(isset($input['region']) ? $input['region'] : 'Cikarang', 60);
    $intent = tkt_mkt_clean_text(isset($input['intent']) ? $input['intent'] : 'active_companies', 40);
    $customKw = tkt_mkt_clean_text(isset($input['custom_keyword']) ? $input['custom_keyword'] : '', 80);
    $forceRefresh = !empty($input['force_refresh']);

    $res = tkt_mkt_run_sector_prospector($config, $sector, $region, $intent, $customKw, $forceRefresh);
    $leads = tkt_mkt_read_json('leads', array());
    $outbound = tkt_mkt_read_json('outbound', array());
    $researchAccounts = tkt_mkt_read_json('research_accounts', array());
    $ignoredList = tkt_mkt_load_ignored_companies();

    $enriched = array();
    if (!empty($res['items']) && is_array($res['items'])) {
        foreach ($res['items'] as $it) {
            $it['collision'] = tkt_mkt_check_prospect_collision(
                isset($it['company_name']) ? $it['company_name'] : '',
                isset($it['website_url']) ? $it['website_url'] : '',
                $leads,
                $outbound,
                $researchAccounts,
                $ignoredList
            );
            $enriched[] = $it;
        }
    }
    $res['items'] = $enriched;
    tkt_mkt_log('research', 'INFO', 'Prospector Sektor (' . $sector . ' / ' . $region . '): ' . count($enriched) . ' kandidat' . (!empty($res['from_cache']) ? ' [cache 24j]' : ''), $user['username'], $config);
    tkt_mkt_send_json($res, 200);
}

if ($action === 'research_prospector_import') {
    if (!tkt_mkt_check_rate_limit('ai_research_' . $user['username'], 25, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas impor & riset sementara tercapai. Tunggu beberapa menit.'), 429);
    }
    $rawItems = array();
    if (isset($input['items']) && is_array($input['items'])) {
        $rawItems = $input['items'];
    } elseif (!empty($input['company_name']) || !empty($input['website_url'])) {
        $rawItems = array($input);
    }
    if (empty($rawItems)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Pilih minimal 1 kandidat perusahaan untuk dimasukkan ke Meja Kerja.'), 422);
    }

    $skipCrawl = !empty($input['skip_crawl']);
    $existingAccounts = tkt_mkt_read_json('research_accounts', array());
    $imported = array();
    $skippedExisting = array();
    $errors = array();

    foreach (array_slice($rawItems, 0, 5) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $comp = tkt_mkt_clean_text(isset($row['company_name']) ? $row['company_name'] : '', 140);
        $url = tkt_mkt_clean_text(isset($row['website_url']) ? $row['website_url'] : '', 260);
        $ind = tkt_mkt_clean_text(isset($row['industry']) ? $row['industry'] : 'Korporat B2B', 80);
        $region = tkt_mkt_clean_text(isset($row['region']) ? $row['region'] : '', 60);
        $snippet = tkt_mkt_clean_text(isset($row['snippet']) ? $row['snippet'] : '', 240);
        if ($comp === '' && $url === '') {
            continue;
        }

        if ($url !== '') {
            $urlCheck = tkt_mkt_validate_public_url($url);
            if (empty($urlCheck['ok'])) {
                $errors[] = ($comp !== '' ? $comp : $url) . ': ' . $urlCheck['error'];
                continue;
            }
            $url = $urlCheck['url'];
            if ($comp === '') {
                $comp = ucfirst(preg_replace('/^www\./i', '', $urlCheck['host']));
            }
        }

        $reqKey = tkt_mkt_canonical_company_key($comp);
        $reqHost = tkt_mkt_normalize_root_host($url);
        $dupAcc = null;
        foreach ($existingAccounts as $ex) {
            $exKey = tkt_mkt_canonical_company_key(isset($ex['company_name']) ? $ex['company_name'] : '');
            $exHost = tkt_mkt_normalize_root_host(isset($ex['website_url']) ? $ex['website_url'] : '');
            if (($reqKey !== '' && $exKey === $reqKey) || ($reqHost !== '' && $exHost === $reqHost)) {
                $dupAcc = $ex;
                break;
            }
        }
        if ($dupAcc !== null) {
            $skippedExisting[] = $dupAcc['research_id'];
            continue;
        }

        tkt_mkt_remove_ignored_by_match($comp, $url);
        $notes = trim('Ditemukan lewat Cari Prospek per Sektor' . ($region !== '' ? ' (' . $region . ')' : '') . ($snippet !== '' ? ': ' . $snippet : ''));
        $crawl = array('ok' => false, 'pages_checked' => 0, 'emails' => array(), 'emails_primary' => array(), 'emails_affiliated' => array(), 'phones' => array(), 'locations' => array(), 'title' => '', 'text_excerpt' => '', 'error' => '');
        if ($url !== '' && !$skipCrawl) {
            $crawl = tkt_mkt_fetch_company_public_pages($url);
        }
        $finalUrl = !empty($crawl['url']) ? $crawl['url'] : $url;
        $emailsAff = isset($crawl['emails_affiliated']) ? $crawl['emails_affiliated'] : array();
        $verification = ($finalUrl !== '' && !empty($crawl['ok']))
            ? tkt_mkt_verify_website_entity_match($comp, $finalUrl, isset($crawl['title']) ? $crawl['title'] : '', isset($crawl['text_excerpt']) ? $crawl['text_excerpt'] : '', 'subsidiary', $url, $emailsAff)
            : null;
        $analysis = tkt_mkt_analyze_company_account($config, $business, array(
            'company_name'         => $comp,
            'industry'             => $ind,
            'notes'                => $notes,
            'entity_level'         => 'subsidiary',
            'website_verification' => $verification,
        ), $crawl);

        $rec = array(
            'research_id'               => tkt_mkt_new_id('RES'),
            'created_at'                => date('Y-m-d H:i:s'),
            'company_name'              => $comp,
            'entity_level'              => 'subsidiary',
            'website_url'               => $finalUrl,
            'website_candidates'        => array(),
            'website_resolution_source' => 'prospector',
            'website_verification'      => $verification,
            'crawl_title'               => isset($crawl['title']) ? $crawl['title'] : '',
            'industry'                  => $ind !== '' ? $ind : 'Korporat B2B',
            'notes'                     => $notes,
            'crawl_ok'                  => !empty($crawl['ok']),
            'crawl_note'                => !empty($crawl['ok']) ? ('Prospector Sektor: membaca ' . $crawl['pages_checked'] . ' halaman publik') : ($skipCrawl ? 'Diimpor dari Prospector (klik Analisa Ulang untuk cek halaman kontak)' : (isset($crawl['error']) && $crawl['error'] !== '' ? $crawl['error'] : 'Analisa awal Prospector')),
            'emails_found'              => isset($crawl['emails']) ? $crawl['emails'] : array(),
            'emails_primary'            => isset($crawl['emails_primary']) ? $crawl['emails_primary'] : array(),
            'emails_affiliated'         => $emailsAff,
            'phones_found'              => isset($crawl['phones']) ? $crawl['phones'] : array(),
            'locations_found'           => !empty($crawl['locations']) ? $crawl['locations'] : ($region !== '' ? array($region) : array()),
            'icp_score'                 => $analysis['icp_score'],
            'icp_tier'                  => $analysis['icp_tier'],
            'company_summary'           => $analysis['company_summary'],
            'it_infrastructure_signals' => $analysis['it_infrastructure_signals'],
            'pain_points'               => $analysis['pain_points'],
            'decision_maker_roles'      => $analysis['decision_maker_roles'],
            'recommended_entry_offer'   => $analysis['recommended_entry_offer'],
            'approach_strategy'         => $analysis['approach_strategy'],
            'engine'                    => $analysis['engine'],
            'status'                    => !empty($crawl['ok']) ? 'Analyzed' : 'Queued',
        );
        array_unshift($existingAccounts, $rec);
        $imported[] = $rec;
    }

    if (!empty($imported)) {
        tkt_mkt_write_json('research_accounts', array_values($existingAccounts));
        tkt_mkt_log('research', 'INFO', 'Prospector mengimpor ' . count($imported) . ' perusahaan ke Meja Kerja', $user['username'], $config);
    }

    $enrichedImported = array();
    foreach ($imported as $imp) {
        $enrichedImported[] = tkt_mkt_enrich_research_account($imp, $existingAccounts);
    }
    $firstId = !empty($enrichedImported[0]['research_id']) ? $enrichedImported[0]['research_id'] : (!empty($skippedExisting[0]) ? $skippedExisting[0] : '');

    tkt_mkt_send_json(array(
        'ok'                => true,
        'imported'          => $enrichedImported,
        'imported_count'    => count($enrichedImported),
        'skipped_count'     => count($skippedExisting),
        'first_research_id' => $firstId,
        'errors'            => $errors,
    ), 200);
}

if ($action === 'research_promote_outbound') {
    $rid = tkt_mkt_clean_text(isset($input['research_id']) ? $input['research_id'] : '', 40);
    $account = tkt_mkt_find_item('research_accounts', 'research_id', $rid);
    if ($account === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Data riset perusahaan tidak ditemukan.'), 404);
    }

    $emailParts = tkt_mkt_partition_emails_by_host(isset($account['emails_found']) ? $account['emails_found'] : array(), tkt_mkt_normalize_root_host(isset($account['website_url']) ? $account['website_url'] : ''));
    $defaultEmail = !empty($emailParts['primary'][0]) ? $emailParts['primary'][0] : (!empty($account['emails_found'][0]) ? $account['emails_found'][0] : '');
    $email = tkt_mkt_clean_text(isset($input['email']) && trim((string) $input['email']) !== '' ? $input['email'] : $defaultEmail, 120);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Email target belum ditemukan otomatis di website. Masukkan alamat email resmi perusahaan untuk masuk ke Outbound Console.'), 422);
    }

    $segment = tkt_mkt_clean_text(isset($input['segment']) ? $input['segment'] : 'IT Manager / Head of Infra', 60);
    $picName = tkt_mkt_clean_text(isset($input['pic_name']) ? $input['pic_name'] : 'Tim Manajemen / IT', 80);
    $picRole = tkt_mkt_clean_text(isset($input['pic_role']) ? $input['pic_role'] : (!empty($account['decision_maker_roles'][0]) ? $account['decision_maker_roles'][0] : 'IT Manager'), 80);
    $wa = tkt_mkt_clean_text(isset($input['whatsapp']) && trim((string) $input['whatsapp']) !== '' ? $input['whatsapp'] : (!empty($account['phones_found'][0]) ? $account['phones_found'][0] : ''), 32);
    $entLbl = tkt_mkt_normalize_entity_level(isset($account['entity_level']) ? $account['entity_level'] : 'subsidiary') === 'holding' ? 'Induk/Holding' : 'Anak Usaha/Site';
    $trigger = tkt_mkt_clean_text('Riset ' . $entLbl . ' ICP ' . $account['icp_score'] . ' (' . $account['industry'] . '): ' . implode('; ', array_slice($account['it_infrastructure_signals'], 0, 2)), 240);

    $prospect = array(
        'prospect_id'      => tkt_mkt_new_id('OUT'),
        'source_lead_id'   => '',
        'segment'          => $segment,
        'company_name'     => $account['company_name'],
        'pic_name'         => $picName,
        'pic_role'         => $picRole,
        'email'            => $email,
        'whatsapp'         => $wa,
        'trigger_signal'   => $trigger,
        'ai_draft_subject' => '',
        'ai_draft_body'    => '',
        'approval_status'  => 'Draft',
        'scheduled_at'     => '',
        'queued_by'        => $user['username'],
        'sent_at'          => '',
        'last_error'       => '',
    );

    $draft = tkt_mkt_ai_outbound_draft($config, $business, $prospect, $user);
    $prospect['ai_draft_subject'] = $draft['subject'];
    $prospect['ai_draft_body'] = $draft['body'];
    $prospect['approval_status'] = 'Ready Review';

    tkt_mkt_upsert_item('outbound', 'prospect_id', $prospect, true);
    $account['status'] = 'Promoted Outbound';
    tkt_mkt_upsert_item('research_accounts', 'research_id', $account, false);

    tkt_mkt_log('research', 'INFO', 'Akun riset dipromosikan ke Outbound Console: ' . $account['company_name'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'prospect' => $prospect), 200);
}

if ($action === 'research_promote_lead') {
    $rid = tkt_mkt_clean_text(isset($input['research_id']) ? $input['research_id'] : '', 40);
    $account = tkt_mkt_find_item('research_accounts', 'research_id', $rid);
    if ($account === null) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Data riset perusahaan tidak ditemukan.'), 404);
    }

    $emailParts = tkt_mkt_partition_emails_by_host(isset($account['emails_found']) ? $account['emails_found'] : array(), tkt_mkt_normalize_root_host(isset($account['website_url']) ? $account['website_url'] : ''));
    $defaultEmail = !empty($emailParts['primary'][0]) ? $emailParts['primary'][0] : (!empty($account['emails_found'][0]) ? $account['emails_found'][0] : '');
    $reqEmail = isset($input['email']) ? tkt_mkt_clean_text($input['email'], 120) : '';
    $email = ($reqEmail !== '' && filter_var($reqEmail, FILTER_VALIDATE_EMAIL)) ? $reqEmail : $defaultEmail;
    $reqPhone = isset($input['whatsapp']) ? tkt_mkt_clean_text($input['whatsapp'], 32) : (isset($input['phone']) ? tkt_mkt_clean_text($input['phone'], 32) : '');
    $phone = $reqPhone !== '' ? $reqPhone : (!empty($account['phones_found'][0]) ? $account['phones_found'][0] : '');
    $loc = !empty($account['locations_found'][0]) ? $account['locations_found'][0] : 'Indonesia';
    $entLbl = tkt_mkt_normalize_entity_level(isset($account['entity_level']) ? $account['entity_level'] : 'subsidiary') === 'holding' ? 'Induk / Holding' : 'Anak Perusahaan / Site';

    $actor = !empty($user['full_name']) ? $user['full_name'] : $user['username'];
    $leadRecord = tkt_mkt_normalize_lead(array(
        'lead_id'          => tkt_mkt_new_id('LD'),
        'created_at'       => date('Y-m-d H:i:s'),
        'source'           => 'research_ai',
        'client_type'      => 'New Candidate',
        'company_name'     => $account['company_name'],
        'pic_name'         => !empty($account['decision_maker_roles'][0]) ? $account['decision_maker_roles'][0] : 'Tim IT / GA',
        'assigned_to'      => $actor,
        'email'            => $email,
        'whatsapp'         => $phone,
        'location'         => $loc,
        'service_category' => 'Fiber Optic & LAN Cat6/Cat6A',
        'boq_summary'      => implode(' | ', array_slice($account['it_infrastructure_signals'], 0, 2)),
        'status'           => 'New Lead',
        'next_followup_at' => date('Y-m-d'),
        'last_contact_at'  => '',
        'notes'            => "Sumber: Riset AI ({$account['website_url']})\nLevel Entitas: {$entLbl}\nICP: {$account['icp_score']} ({$account['icp_tier']})\nRekomendasi: {$account['recommended_entry_offer']}",
        'last_wa_draft'    => '',
        'ai_score'         => ($account['icp_score'] >= 75) ? 'High' : (($account['icp_score'] >= 55) ? 'Medium' : 'Low'),
        'score_numeric'    => (int) $account['icp_score'],
    ));
    tkt_mkt_append_timeline($leadRecord, tkt_mkt_make_timeline_entry($actor, 'status_change', 'New Lead', 'Dipromosikan dari Riset AI (ICP ' . $account['icp_score'] . '/100).', 'Hubungi PIC & jadwalkan perkenalan / Free Site Survey'));

    tkt_mkt_upsert_item('leads', 'lead_id', $leadRecord, true);
    $account['status'] = 'Promoted CRM';
    tkt_mkt_upsert_item('research_accounts', 'research_id', $account, false);
    tkt_mkt_log('research', 'INFO', 'Akun riset masuk ke Lead Pipeline: ' . $account['company_name'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'lead' => $leadRecord), 200);
}

if ($action === 'rss_feed_save') {
    tkt_mkt_require_supervisor_role($user);
    $label = tkt_mkt_clean_text(isset($input['label']) ? $input['label'] : '', 60);
    $feedUrl = tkt_mkt_clean_text(isset($input['feed_url']) ? $input['feed_url'] : '', 300);
    $keywords = tkt_mkt_clean_text(isset($input['keywords']) ? $input['keywords'] : tkt_mkt_default_signal_keywords(), 300);

    $check = tkt_mkt_validate_public_url($feedUrl);
    if (empty($check['ok'])) {
        tkt_mkt_log('rss', 'SECURITY', 'Percobaan RSS URL terlarang ditolak: ' . $feedUrl, $user['username'], $config);
        tkt_mkt_send_json(array('ok' => false, 'error' => $check['error']), 422);
    }

    $record = array(
        'feed_id'      => tkt_mkt_new_id('RSS'),
        'label'        => $label !== '' ? $label : $check['host'],
        'feed_url'     => $check['url'],
        'keywords'     => $keywords !== '' ? $keywords : tkt_mkt_default_signal_keywords(),
        'last_scan_at' => '',
        'active'       => true,
    );
    tkt_mkt_upsert_item('rss_feeds', 'feed_id', $record, true);
    tkt_mkt_log('rss', 'INFO', 'Feed RSS Radar ditambahkan: ' . $record['label'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'item' => $record), 200);
}

if ($action === 'rss_feed_delete') {
    tkt_mkt_require_supervisor_role($user);
    $fid = tkt_mkt_clean_text(isset($input['feed_id']) ? $input['feed_id'] : '', 40);
    $res = tkt_mkt_delete_item('rss_feeds', 'feed_id', $fid);
    tkt_mkt_send_json(array('ok' => true, 'deleted' => $res['deleted']), 200);
}

if ($action === 'rss_feed_toggle') {
    tkt_mkt_require_supervisor_role($user);
    $fid = tkt_mkt_clean_text(isset($input['feed_id']) ? $input['feed_id'] : '', 40);
    $activeProvided = array_key_exists('active', $input);
    $activeVal = $activeProvided ? (bool) $input['active'] : false;
    $updated = tkt_mkt_mutate_json('rss_feeds', array(), function ($feeds) use ($fid, $activeProvided, $activeVal) {
        if (!is_array($feeds)) {
            $feeds = array();
        }
        $hit = null;
        foreach ($feeds as $idx => $f) {
            if (isset($f['feed_id']) && $f['feed_id'] === $fid) {
                $feeds[$idx]['active'] = $activeProvided ? $activeVal : empty($f['active']);
                $hit = $feeds[$idx];
                break;
            }
        }
        return array('data' => $feeds, 'write' => ($hit !== null), 'result' => $hit);
    });
    if ($updated === null || $updated === false) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Sumber berita RSS tidak ditemukan.'), 404);
    }
    tkt_mkt_log('rss', 'INFO', 'Status sumber RSS ' . $updated['label'] . ' -> ' . (!empty($updated['active']) ? 'Aktif' : 'Nonaktif'), $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'item' => $updated), 200);
}

if ($action === 'rss_load_presets') {
    tkt_mkt_require_supervisor_role($user);
    $resPreset = tkt_mkt_mutate_json('rss_feeds', array(), function ($existing) {
        if (!is_array($existing)) {
            $existing = array();
        }
        $byUrl = array();
        foreach ($existing as $f) {
            if (!empty($f['feed_url'])) {
                $byUrl[$f['feed_url']] = true;
            }
        }
        $added = 0;
        foreach (tkt_mkt_preset_b2b_feeds() as $preset) {
            if (!isset($byUrl[$preset['feed_url']])) {
                $existing[] = $preset;
                $byUrl[$preset['feed_url']] = true;
                $added++;
            }
        }
        return array('data' => $existing, 'write' => ($added > 0), 'result' => array('added' => $added, 'total' => count($existing)));
    });
    $added = is_array($resPreset) ? (int) $resPreset['added'] : 0;
    $totalFeeds = is_array($resPreset) ? (int) $resPreset['total'] : 0;
    tkt_mkt_log('rss', 'INFO', 'Preset Radar B2B Indonesia dimuat (' . $added . ' feed ditambahkan)', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'added' => $added, 'total_feeds' => $totalFeeds), 200);
}

if ($action === 'rss_scan_now' || $action === 'rss_auto_discover') {
    if (!tkt_mkt_check_rate_limit('rss_scan_' . $user['username'], 20, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas scan RSS sementara tercapai. Tunggu beberapa menit.'), 429);
    }

    $autoQueue = ($action === 'rss_auto_discover') || !empty($input['auto_discover']);
    $scanRes = tkt_mkt_run_rss_scan($config, $business, $user, $autoQueue);
    tkt_mkt_log('rss', 'INFO', 'Scan RSS Radar selesai (' . $scanRes['new_count'] . ' sinyal baru, ' . $scanRes['queued_count'] . ' kandidat perusahaan)', $user['username'], $config);
    tkt_mkt_send_json(array_merge(array('ok' => true), $scanRes), 200);
}

if ($action === 'signal_delete') {
    $sid = tkt_mkt_clean_text(isset($input['signal_id']) ? $input['signal_id'] : '', 40);
    $res = tkt_mkt_delete_item('market_signals', 'signal_id', $sid);
    tkt_mkt_send_json(array('ok' => true, 'deleted' => $res['deleted']), 200);
}

if ($action === 'funnel_traffic_save') {
    tkt_mkt_require_supervisor_role($user);
    $webVisits = max(0, (int) (isset($input['web_visits']) ? $input['web_visits'] : 0));
    $boqUses = max(0, (int) (isset($input['boq_calculator_uses']) ? $input['boq_calculator_uses'] : 0));
    $periodLabel = tkt_mkt_clean_text(isset($input['period_label']) ? $input['period_label'] : 'Bulan Berjalan', 50);
    $traffic = tkt_mkt_mutate_json('funnel_traffic', array(), function ($existingTraffic) use ($webVisits, $boqUses, $periodLabel) {
        $rec = array(
            'web_visits'          => $webVisits,
            'boq_calculator_uses' => $boqUses,
            'period_label'        => $periodLabel,
            'updated_at'          => date('Y-m-d H:i:s'),
            'last_coach'          => (is_array($existingTraffic) && isset($existingTraffic['last_coach'])) ? $existingTraffic['last_coach'] : null,
        );
        return array('data' => $rec, 'write' => true, 'result' => $rec);
    });
    tkt_mkt_log('funnel', 'INFO', 'Metrik traffic TOFU diperbarui (' . $periodLabel . ')', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'traffic' => $traffic), 200);
}

if ($action === 'funnel_ai_coach') {
    $forceRegenerate = !empty($input['force_regenerate']);
    $trafficRaw = tkt_mkt_read_json('funnel_traffic', array('web_visits' => 0, 'boq_calculator_uses' => 0, 'period_label' => 'Bulan Berjalan'));
    $stats = tkt_mkt_compute_funnel_stats(
        tkt_mkt_read_json('leads', array()),
        tkt_mkt_read_json('outbound', array()),
        tkt_mkt_read_json('research_accounts', array()),
        tkt_mkt_read_json('market_signals', array()),
        $trafficRaw
    );
    $statsHash = sha1(json_encode($stats));
    if (!$forceRegenerate && !empty($trafficRaw['last_coach']) && is_array($trafficRaw['last_coach']) && !empty($trafficRaw['last_coach']['advice'])) {
        $cachedCoach = $trafficRaw['last_coach'];
        $cachedCoach['cached'] = true;
        $cachedCoach['context_stale'] = !empty($cachedCoach['stats_hash']) && $cachedCoach['stats_hash'] !== $statsHash;
        tkt_mkt_send_json(array('ok' => true, 'coach' => $cachedCoach), 200);
    }

    if (!tkt_mkt_check_rate_limit('ai_funnel_' . $user['username'], 15, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas permintaan AI Funnel Coach tercapai. Tunggu beberapa menit.'), 429);
    }
    $coach = tkt_mkt_ai_funnel_coach($config, $business, $stats);
    $coach['generated_at'] = date('Y-m-d H:i:s');
    $coach['stats_hash'] = $statsHash;
    $coach['cached'] = false;
    $coach['context_stale'] = false;
    $trafficRaw['last_coach'] = $coach;
    tkt_mkt_write_json('funnel_traffic', $trafficRaw);
    tkt_mkt_log('funnel', 'INFO', 'Diagnosa Funnel AI dijalankan & disimpan (' . $coach['engine'] . ')', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'coach' => $coach), 200);
}

if ($action === 'user_save') {
    tkt_mkt_require_admin_role($user);
    $username = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', trim((string) (isset($input['username']) ? $input['username'] : ''))));
    $fullName = tkt_mkt_clean_text(isset($input['full_name']) ? $input['full_name'] : '', 80);
    $email = tkt_mkt_clean_text(isset($input['email']) ? $input['email'] : '', 120);
    $role = tkt_mkt_normalize_role(isset($input['role']) ? $input['role'] : 'staff');
    $scopes = tkt_mkt_normalize_scopes_input(isset($input['scopes']) ? $input['scopes'] : array(), $role);
    if (!tkt_mkt_is_admin_only(isset($user['role']) ? $user['role'] : 'staff') && in_array('*', $scopes, true) && $role !== 'ceo') {
        $scopes = array('b2b_crm');
    }
    $password = isset($input['password']) ? (string) $input['password'] : '';

    if ($role === 'admin' && !tkt_mkt_is_admin_only(isset($user['role']) ? $user['role'] : 'staff')) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Hanya Admin IT yang dapat membuat akun dengan peran Admin IT.'), 403);
    }
    if (strlen($username) < 3 || strlen($username) > 32) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Username harus 3 hingga 32 karakter.'), 422);
    }
    $pwCheck = tkt_mkt_validate_password_strength($password, $username);
    if (empty($pwCheck['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => $pwCheck['error']), 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Format email anggota tidak valid.'), 422);
    }

    $record = array(
        'user_id'       => tkt_mkt_new_id('USR'),
        'username'      => $username,
        'full_name'     => $fullName !== '' ? $fullName : $username,
        'email'         => $email,
        'role'          => $role,
        'scopes'        => $scopes,
        'password_hash' => password_hash($password, PASSWORD_BCRYPT),
        'session_nonce' => bin2hex(random_bytes(16)),
        'active'        => true,
        'created_at'    => date('Y-m-d H:i:s'),
        'last_login_at' => '',
    );
    $saveRes = tkt_mkt_mutate_json('users', array(), function ($users) use ($username, $record) {
        if (!is_array($users)) {
            $users = array();
        }
        foreach ($users as $u) {
            if (isset($u['username']) && strtolower((string) $u['username']) === $username) {
                return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 409, 'error' => 'Username sudah terdaftar.'));
            }
        }
        $users[] = $record;
        return array('data' => $users, 'write' => true, 'result' => array('ok' => true));
    });
    if (!is_array($saveRes) || empty($saveRes['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => isset($saveRes['error']) ? $saveRes['error'] : 'Gagal menyimpan user.'), isset($saveRes['status']) ? $saveRes['status'] : 500);
    }
    tkt_mkt_log('users', 'INFO', 'Akun anggota baru dibuat: ' . $username . ' (' . $role . ')', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true), 200);
}

if ($action === 'user_reset_password') {
    tkt_mkt_require_admin_role($user);
    $uid = tkt_mkt_clean_text(isset($input['user_id']) ? $input['user_id'] : '', 40);
    $newPass = isset($input['new_password']) ? (string) $input['new_password'] : '';
    $actorIsAdminOnly = tkt_mkt_is_admin_only(isset($user['role']) ? $user['role'] : 'staff');
    $newNonce = bin2hex(random_bytes(16));

    $resetRes = tkt_mkt_mutate_json('users', array(), function ($users) use ($uid, $newPass, $actorIsAdminOnly, $newNonce) {
        if (!is_array($users)) {
            $users = array();
        }
        $targetIdx = -1;
        foreach ($users as $idx => $u) {
            if (isset($u['user_id']) && $u['user_id'] === $uid) {
                $targetIdx = $idx;
                break;
            }
        }
        if ($targetIdx < 0) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 404, 'error' => 'Pengguna tidak ditemukan.'));
        }
        $targetRole = tkt_mkt_normalize_role(isset($users[$targetIdx]['role']) ? $users[$targetIdx]['role'] : 'staff');
        if ($targetRole === 'admin' && !$actorIsAdminOnly) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 403, 'error' => 'Hanya Admin IT yang dapat mereset password akun Admin IT.'));
        }
        $pwCheck = tkt_mkt_validate_password_strength($newPass, isset($users[$targetIdx]['username']) ? $users[$targetIdx]['username'] : '');
        if (empty($pwCheck['ok'])) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 422, 'error' => $pwCheck['error']));
        }
        $users[$targetIdx]['password_hash'] = password_hash($newPass, PASSWORD_BCRYPT);
        $users[$targetIdx]['password_updated_at'] = date('Y-m-d H:i:s');
        $users[$targetIdx]['session_nonce'] = $newNonce;
        return array('data' => $users, 'write' => true, 'result' => array('ok' => true, 'username' => $users[$targetIdx]['username']));
    });

    if (!is_array($resetRes) || empty($resetRes['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => isset($resetRes['error']) ? $resetRes['error'] : 'Gagal mereset password.'), isset($resetRes['status']) ? $resetRes['status'] : 500);
    }
    if ($uid === $user['user_id']) {
        $_SESSION['_auth_nonce'] = $newNonce;
        $_SESSION['_auth_issued_at'] = time();
    }
    tkt_mkt_clear_user_reset_tokens($resetRes['username']);
    tkt_mkt_log('users', 'INFO', 'Password anggota direset oleh ' . $user['username'] . ' untuk @' . $resetRes['username'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true), 200);
}

if ($action === 'user_update_email') {
    tkt_mkt_require_admin_role($user);
    $uid = tkt_mkt_clean_text(isset($input['user_id']) ? $input['user_id'] : '', 40);
    $email = tkt_mkt_clean_text(isset($input['email']) ? $input['email'] : '', 120);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Format email pemulihan tidak valid.'), 422);
    }
    $actorIsAdminOnly = tkt_mkt_is_admin_only(isset($user['role']) ? $user['role'] : 'staff');
    $emRes = tkt_mkt_mutate_json('users', array(), function ($users) use ($uid, $email, $actorIsAdminOnly) {
        if (!is_array($users)) {
            $users = array();
        }
        $targetIdx = -1;
        foreach ($users as $idx => $u) {
            if (isset($u['user_id']) && $u['user_id'] === $uid) {
                $targetIdx = $idx;
                break;
            }
        }
        if ($targetIdx < 0) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 404, 'error' => 'Pengguna tidak ditemukan.'));
        }
        $targetRole = tkt_mkt_normalize_role(isset($users[$targetIdx]['role']) ? $users[$targetIdx]['role'] : 'staff');
        if ($targetRole === 'admin' && !$actorIsAdminOnly) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 403, 'error' => 'Hanya Admin IT yang dapat mengubah email akun Admin IT.'));
        }
        $users[$targetIdx]['email'] = $email;
        return array('data' => $users, 'write' => true, 'result' => array('ok' => true, 'username' => $users[$targetIdx]['username']));
    });
    if (!is_array($emRes) || empty($emRes['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => isset($emRes['error']) ? $emRes['error'] : 'Gagal mengubah email.'), isset($emRes['status']) ? $emRes['status'] : 500);
    }
    if ($uid === $user['user_id']) {
        $_SESSION['tkt_mkt_user']['email'] = $email;
    }
    tkt_mkt_log('users', 'INFO', 'Email pemulihan anggota @' . $emRes['username'] . ' diperbarui oleh ' . $user['username'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'email' => $email), 200);
}

if ($action === 'account_security_save') {
    $email = tkt_mkt_clean_text(isset($input['email']) ? $input['email'] : '', 120);
    $currentPass = isset($input['current_password']) ? (string) $input['current_password'] : '';
    $newPass = isset($input['new_password']) ? (string) $input['new_password'] : '';

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Format email pemulihan tidak valid.'), 422);
    }
    if ($newPass !== '') {
        if (!tkt_mkt_rate_limit_allowed('acct_pw_fail_' . $user['username'], 6, 900)) {
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Terlalu banyak percobaan ubah password gagal. Tunggu 15 menit.'), 429);
        }
        $pwCheck = tkt_mkt_validate_password_strength($newPass, $user['username']);
        if (empty($pwCheck['ok'])) {
            tkt_mkt_send_json(array('ok' => false, 'error' => $pwCheck['error']), 422);
        }
    }

    // Validasi awal konfigurasi SMTP kustom sebelum mutasi file users.json
    $reqSmtpMode = array_key_exists('smtp_mode', $input) ? ($input['smtp_mode'] === 'custom' ? 'custom' : 'system') : null;
    if ($reqSmtpMode === 'custom') {
        $candHost = array_key_exists('smtp_host', $input) ? trim((string) $input['smtp_host']) : (isset($user['smtp_host']) ? $user['smtp_host'] : '');
        $candPort = array_key_exists('smtp_port', $input) ? (int) $input['smtp_port'] : (isset($user['smtp_port']) ? (int) $user['smtp_port'] : 587);
        $candEnc = array_key_exists('smtp_encryption', $input) ? strtolower(trim((string) $input['smtp_encryption'])) : (isset($user['smtp_encryption']) ? $user['smtp_encryption'] : 'tls');
        $smtpNetCheck = tkt_mkt_smtp_validate_host($candHost, $candPort, $candEnc);
        if (empty($smtpNetCheck['ok'])) {
            tkt_mkt_log('mailer', 'SECURITY', 'Konfigurasi SMTP kustom ditolak untuk @' . $user['username'] . ': ' . $smtpNetCheck['error'], $user['username'], $config);
            tkt_mkt_send_json(array('ok' => false, 'error' => $smtpNetCheck['error']), 422);
        }
    }

    $newNonce = $newPass !== '' ? bin2hex(random_bytes(16)) : '';
    $mutRes = tkt_mkt_mutate_json('users', array(), function ($users) use ($user, $input, $email, $currentPass, $newPass, $newNonce, $config) {
        if (!is_array($users)) {
            $users = array();
        }
        $targetIdx = -1;
        foreach ($users as $idx => $u) {
            if (isset($u['user_id']) && $u['user_id'] === $user['user_id']) {
                $targetIdx = $idx;
                break;
            }
        }
        if ($targetIdx < 0) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 422, 'error' => 'Akun bootstrap tidak dapat diubah dari sini. Gunakan portal_config.php.'));
        }

        if ($newPass !== '') {
            if ($currentPass === '' || !password_verify($currentPass, (string) $users[$targetIdx]['password_hash'])) {
                return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'bad_pw' => true, 'status' => 422, 'error' => 'Password saat ini salah.'));
            }
            $users[$targetIdx]['password_hash'] = password_hash($newPass, PASSWORD_BCRYPT);
            $users[$targetIdx]['password_updated_at'] = date('Y-m-d H:i:s');
            $users[$targetIdx]['session_nonce'] = $newNonce;
        }

        $prevHost = isset($users[$targetIdx]['smtp_host']) ? (string) $users[$targetIdx]['smtp_host'] : '';
        $prevPort = isset($users[$targetIdx]['smtp_port']) ? (int) $users[$targetIdx]['smtp_port'] : 587;
        $prevUser = isset($users[$targetIdx]['smtp_user']) ? (string) $users[$targetIdx]['smtp_user'] : '';

        $users[$targetIdx]['email'] = $email;
        if (array_key_exists('phone_wa', $input)) {
            $users[$targetIdx]['phone_wa'] = tkt_mkt_clean_text($input['phone_wa'], 32);
        }
        if (array_key_exists('job_title', $input)) {
            $users[$targetIdx]['job_title'] = tkt_mkt_clean_text($input['job_title'], 80);
        }
        if (array_key_exists('email_signature', $input)) {
            $users[$targetIdx]['email_signature'] = tkt_mkt_clean_multiline($input['email_signature'], 600);
        }
        if (array_key_exists('smtp_mode', $input)) {
            $users[$targetIdx]['smtp_mode'] = ($input['smtp_mode'] === 'custom') ? 'custom' : 'system';
        }
        if (array_key_exists('smtp_host', $input)) {
            $users[$targetIdx]['smtp_host'] = strtolower(trim(preg_replace('/[^a-zA-Z0-9.\-]/', '', trim((string) $input['smtp_host'])), '.'));
        }
        if (array_key_exists('smtp_port', $input)) {
            $sp = (int) $input['smtp_port'];
            $users[$targetIdx]['smtp_port'] = ($sp === 465 || $sp === 587) ? $sp : 587;
        }
        if (array_key_exists('smtp_encryption', $input)) {
            $senc = strtolower(trim((string) $input['smtp_encryption']));
            if ($senc === 'none' || ($senc !== 'tls' && $senc !== 'ssl')) {
                return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 422, 'error' => 'Koneksi SMTP wajib menggunakan enkripsi TLS atau SSL.'));
            }
            $users[$targetIdx]['smtp_encryption'] = $senc;
        }
        if (array_key_exists('smtp_user', $input)) {
            $users[$targetIdx]['smtp_user'] = tkt_mkt_clean_text($input['smtp_user'], 120);
        }

        $newSmtpHost = isset($users[$targetIdx]['smtp_host']) ? (string) $users[$targetIdx]['smtp_host'] : '';
        $newSmtpPort = isset($users[$targetIdx]['smtp_port']) ? (int) $users[$targetIdx]['smtp_port'] : 587;
        $newSmtpUser = isset($users[$targetIdx]['smtp_user']) ? (string) $users[$targetIdx]['smtp_user'] : '';
        $endpointChanged = ($newSmtpHost !== $prevHost || $newSmtpPort !== $prevPort || $newSmtpUser !== $prevUser);
        $hasNewPassInput = isset($input['smtp_password']) && trim((string) $input['smtp_password']) !== '';

        if (!empty($input['clear_smtp_password'])) {
            $users[$targetIdx]['smtp_pass_enc'] = '';
        } elseif ($hasNewPassInput) {
            $users[$targetIdx]['smtp_pass_enc'] = tkt_mkt_encrypt_secret((string) $input['smtp_password'], $config);
        } elseif ($endpointChanged) {
            // SEC-03: cegah pencurian password tersimpan dengan mengganti host/user tanpa memasukkan ulang password
            $users[$targetIdx]['smtp_pass_enc'] = '';
            if (isset($users[$targetIdx]['smtp_mode']) && $users[$targetIdx]['smtp_mode'] === 'custom') {
                return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 422, 'error' => 'Masukkan ulang Password / App Password SMTP setiap kali mengubah Host, Port, atau Username SMTP.'));
            }
        }

        if (isset($users[$targetIdx]['smtp_mode']) && $users[$targetIdx]['smtp_mode'] === 'custom') {
            $finalCheck = tkt_mkt_smtp_validate_host($newSmtpHost, $newSmtpPort, isset($users[$targetIdx]['smtp_encryption']) ? $users[$targetIdx]['smtp_encryption'] : 'tls');
            if (empty($finalCheck['ok'])) {
                return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 422, 'error' => $finalCheck['error']));
            }
            if (empty($users[$targetIdx]['smtp_host']) || empty($users[$targetIdx]['smtp_user']) || empty($users[$targetIdx]['smtp_pass_enc'])) {
                return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 422, 'error' => 'Untuk mode SMTP Pribadi/Kantor, isi Host SMTP, Email/Username SMTP, dan Password / App Password.'));
            }
        }

        return array('data' => $users, 'write' => true, 'result' => array('ok' => true, 'record' => $users[$targetIdx]));
    });

    if (!is_array($mutRes) || empty($mutRes['ok'])) {
        if (!empty($mutRes['bad_pw'])) {
            tkt_mkt_record_rate_limit_hit('acct_pw_fail_' . $user['username'], 900);
            tkt_mkt_log('auth', 'SECURITY', 'Percobaan ubah password gagal (password lama salah) untuk @' . $user['username'], $user['username'], $config);
        }
        tkt_mkt_send_json(array('ok' => false, 'error' => isset($mutRes['error']) ? $mutRes['error'] : 'Gagal memperbarui pengaturan akun.'), isset($mutRes['status']) ? $mutRes['status'] : 422);
    }

    if ($newPass !== '') {
        tkt_mkt_clear_user_reset_tokens($user['username']);
        session_regenerate_id(true);
        if (PHP_VERSION_ID < 70300) {
            tkt_mkt_send_session_cookie_header(tkt_mkt_is_https());
        }
        $_SESSION['_auth_nonce'] = $newNonce;
        $_SESSION['_auth_issued_at'] = time();
    }

    $loginAt = isset($_SESSION['tkt_mkt_user']['login_at']) ? (string) $_SESSION['tkt_mkt_user']['login_at'] : date('Y-m-d H:i:s');
    $_SESSION['tkt_mkt_user'] = tkt_mkt_extract_safe_user_profile($mutRes['record'], $loginAt);
    tkt_mkt_log('auth', 'INFO', 'Pengaturan akun & profil pengiriman diperbarui oleh @' . $user['username'] . ($newPass !== '' ? ' (password & session nonce diganti)' : ''), $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'email' => $email, 'password_changed' => ($newPass !== ''), 'user' => $_SESSION['tkt_mkt_user']), 200);
}

if ($action === 'account_smtp_test') {
    if (!tkt_mkt_check_rate_limit('smtp_test_' . $user['username'], 5, 600)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas pengujian SMTP sementara tercapai (maks 5x per 10 menit).'), 429);
    }
    $toEmail = tkt_mkt_clean_text(isset($input['to_email']) ? $input['to_email'] : (isset($user['email']) ? $user['email'] : ''), 120);
    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Isi alamat email pemulihan/tujuan tes yang valid terlebih dahulu.'), 422);
    }
    $body = "Halo {$user['full_name']},\n\nIni adalah email pengujian koneksi pengiriman dari Tekno AI Marketing.\nMode pengiriman aktif saat ini: " . (isset($user['smtp_mode']) && $user['smtp_mode'] === 'custom' ? ('SMTP Kustom (' . $user['smtp_host'] . ':' . $user['smtp_port'] . ')') : 'Server Resmi @teknotama.com (Reply-To ke email Anda)') . ".\nWaktu server: " . date('d M Y H:i') . " WIB.";
    $res = tkt_mkt_send_email_as_user($config, $business, $user, $toEmail, $user['full_name'], '[Tes Pengiriman] Tekno AI Marketing (@' . $user['username'] . ')', $body);
    if (empty($res['ok'])) {
        tkt_mkt_log('mailer', 'WARN', 'Tes email akun gagal untuk @' . $user['username'] . ': ' . $res['error'], $user['username'], $config);
        tkt_mkt_send_json(array('ok' => false, 'error' => $res['error']), 400);
    }
    tkt_mkt_log('mailer', 'INFO', 'Tes pengiriman email berhasil (' . $res['transport'] . ') oleh @' . $user['username'], $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'transport' => $res['transport']), 200);
}

if ($action === 'user_update_role') {
    tkt_mkt_require_admin_role($user);
    $uid = tkt_mkt_clean_text(isset($input['user_id']) ? $input['user_id'] : '', 40);
    $newRole = tkt_mkt_normalize_role(isset($input['role']) ? $input['role'] : 'staff');
    $actorIsAdminOnly = tkt_mkt_is_admin_only(isset($user['role']) ? $user['role'] : 'staff');
    $resRole = tkt_mkt_mutate_json('users', array(), function ($users) use ($uid, $newRole, $actorIsAdminOnly) {
        if (!is_array($users)) {
            $users = array();
        }
        $targetIdx = -1;
        foreach ($users as $idx => $u) {
            if (isset($u['user_id']) && $u['user_id'] === $uid) {
                $targetIdx = $idx;
                break;
            }
        }
        if ($targetIdx < 0) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 404, 'error' => 'Pengguna tidak ditemukan.'));
        }
        $oldRole = tkt_mkt_normalize_role(isset($users[$targetIdx]['role']) ? $users[$targetIdx]['role'] : 'staff');
        if (($oldRole === 'admin' || $newRole === 'admin') && !$actorIsAdminOnly) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 403, 'error' => 'Hanya Admin IT yang dapat menetapkan atau mengubah peran Admin IT.'));
        }
        if (!tkt_mkt_is_privileged_role($newRole) && tkt_mkt_count_active_privileged($users, $uid) < 1) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 422, 'error' => 'Portal harus memiliki minimal 1 akun Admin atau CEO aktif.'));
        }
        $users[$targetIdx]['role'] = $newRole;
        return array('data' => $users, 'write' => true, 'result' => array('ok' => true, 'username' => $users[$targetIdx]['username'], 'old' => $oldRole));
    });
    if (!is_array($resRole) || empty($resRole['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => isset($resRole['error']) ? $resRole['error'] : 'Gagal mengubah peran.'), isset($resRole['status']) ? $resRole['status'] : 500);
    }
    tkt_mkt_log('users', 'INFO', 'Peran anggota ' . $resRole['username'] . ' diubah: ' . $resRole['old'] . ' -> ' . $newRole, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true), 200);
}

if ($action === 'user_update_scopes') {
    tkt_mkt_require_admin_role($user);
    $uid = tkt_mkt_clean_text(isset($input['user_id']) ? $input['user_id'] : '', 40);
    $rawScopes = isset($input['scopes']) ? $input['scopes'] : array();
    $actorIsAdminOnly = tkt_mkt_is_admin_only(isset($user['role']) ? $user['role'] : 'staff');
    $resSc = tkt_mkt_mutate_json('users', array(), function ($users) use ($uid, $rawScopes, $actorIsAdminOnly) {
        if (!is_array($users)) {
            $users = array();
        }
        $targetIdx = -1;
        foreach ($users as $idx => $u) {
            if (isset($u['user_id']) && $u['user_id'] === $uid) {
                $targetIdx = $idx;
                break;
            }
        }
        if ($targetIdx < 0) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 404, 'error' => 'Pengguna tidak ditemukan.'));
        }
        $tRole = tkt_mkt_normalize_role(isset($users[$targetIdx]['role']) ? $users[$targetIdx]['role'] : 'staff');
        if ($tRole === 'admin' && !$actorIsAdminOnly) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 403, 'error' => 'Hanya Admin IT yang dapat mengubah label akses akun Admin IT.'));
        }
        $newScopes = tkt_mkt_normalize_scopes_input($rawScopes, $tRole);
        if (($tRole === 'admin' || $tRole === 'ceo') && !in_array('*', $newScopes, true)) {
            $newScopes = array('*');
        }
        $users[$targetIdx]['scopes'] = $newScopes;
        return array('data' => $users, 'write' => true, 'result' => array('ok' => true, 'username' => $users[$targetIdx]['username'], 'scopes' => $newScopes));
    });
    if (!is_array($resSc) || empty($resSc['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => isset($resSc['error']) ? $resSc['error'] : 'Gagal mengubah label akses.'), isset($resSc['status']) ? $resSc['status'] : 500);
    }
    tkt_mkt_log('users', 'INFO', 'Label akses @' . $resSc['username'] . ' diperbarui: ' . implode(', ', $resSc['scopes']), $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true, 'scopes' => $resSc['scopes']), 200);
}

if ($action === 'user_toggle') {
    tkt_mkt_require_admin_role($user);
    $uid = tkt_mkt_clean_text(isset($input['user_id']) ? $input['user_id'] : '', 40);
    if ($uid === $user['user_id']) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang login.'), 422);
    }
    $actorIsAdminOnly = tkt_mkt_is_admin_only(isset($user['role']) ? $user['role'] : 'staff');
    $resTog = tkt_mkt_mutate_json('users', array(), function ($users) use ($uid, $actorIsAdminOnly) {
        if (!is_array($users)) {
            $users = array();
        }
        foreach ($users as $idx => $u) {
            if (isset($u['user_id']) && $u['user_id'] === $uid) {
                $tRole = tkt_mkt_normalize_role(isset($u['role']) ? $u['role'] : 'staff');
                if ($tRole === 'admin' && !$actorIsAdminOnly) {
                    return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 403, 'error' => 'Hanya Admin IT yang dapat menonaktifkan/mengaktifkan akun Admin IT.'));
                }
                $willDeactivate = !empty($u['active']);
                if ($willDeactivate && tkt_mkt_count_active_privileged($users, $uid) < 1) {
                    return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 422, 'error' => 'Portal harus memiliki minimal 1 akun Admin atau CEO aktif.'));
                }
                $users[$idx]['active'] = !$willDeactivate;
                return array('data' => $users, 'write' => true, 'result' => array('ok' => true));
            }
        }
        return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 404, 'error' => 'Pengguna tidak ditemukan.'));
    });
    if (!is_array($resTog) || empty($resTog['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => isset($resTog['error']) ? $resTog['error'] : 'Gagal mengubah status user.'), isset($resTog['status']) ? $resTog['status'] : 500);
    }
    tkt_mkt_log('users', 'INFO', 'Status pengguna diubah: ' . $uid, $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true), 200);
}

if ($action === 'user_delete') {
    tkt_mkt_require_admin_role($user);
    $uid = tkt_mkt_clean_text(isset($input['user_id']) ? $input['user_id'] : '', 40);
    if ($uid === '' || $uid === $user['user_id']) {
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.'), 422);
    }
    $actorIsAdminOnly = tkt_mkt_is_admin_only(isset($user['role']) ? $user['role'] : 'staff');
    $resDel = tkt_mkt_mutate_json('users', array(), function ($users) use ($uid, $actorIsAdminOnly) {
        if (!is_array($users)) {
            $users = array();
        }
        $targetUser = null;
        $remaining = array();
        foreach ($users as $u) {
            if (isset($u['user_id']) && $u['user_id'] === $uid) {
                $targetUser = $u;
                continue;
            }
            $remaining[] = $u;
        }
        if ($targetUser === null) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 404, 'error' => 'Pengguna tidak ditemukan.'));
        }
        $targetRole = tkt_mkt_normalize_role(isset($targetUser['role']) ? $targetUser['role'] : 'staff');
        if ($targetRole === 'admin' && !$actorIsAdminOnly) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 403, 'error' => 'Hanya Admin IT yang dapat menghapus akun Admin IT.'));
        }
        if (tkt_mkt_count_active_privileged($remaining, '') < 1) {
            return array('data' => $users, 'write' => false, 'result' => array('ok' => false, 'status' => 422, 'error' => 'Tidak dapat menghapus: portal harus menyisakan minimal 1 akun Admin atau CEO aktif.'));
        }
        return array('data' => $remaining, 'write' => true, 'result' => array('ok' => true, 'username' => $targetUser['username']));
    });
    if (!is_array($resDel) || empty($resDel['ok'])) {
        tkt_mkt_send_json(array('ok' => false, 'error' => isset($resDel['error']) ? $resDel['error'] : 'Gagal menghapus user.'), isset($resDel['status']) ? $resDel['status'] : 500);
    }
    tkt_mkt_log('users', 'INFO', 'Akun anggota dihapus: ' . $resDel['username'] . ' (' . $uid . ')', $user['username'], $config);
    tkt_mkt_send_json(array('ok' => true), 200);
}

tkt_mkt_send_json(array('ok' => false, 'error' => 'Action tidak dikenal.'), 400);

/* ============================================================================
 * STREAMING DOKUMENTASI TERPROTEKSI LOGIN (MINI-GDRIVE INTERNAL)
 * ============================================================================ */

function tkt_mkt_handle_doc_view($user)
{
    $leadId = isset($_GET['lead_id']) ? tkt_mkt_clean_text($_GET['lead_id'], 40) : '';
    $docId = isset($_GET['doc_id']) ? tkt_mkt_clean_text($_GET['doc_id'], 40) : '';
    $download = isset($_GET['download']) && $_GET['download'] === '1';

    $rawLead = $leadId !== '' ? tkt_mkt_find_item('leads', 'lead_id', $leadId) : null;
    if ($rawLead === null) {
        http_response_code(404);
        exit('Lead not found');
    }

    $lead = tkt_mkt_normalize_lead($rawLead);
    $foundAtt = null;
    foreach ($lead['attachments'] as $att) {
        if (isset($att['doc_id']) && $att['doc_id'] === $docId) {
            $foundAtt = $att;
            break;
        }
    }
    if ($foundAtt === null || empty($foundAtt['filename'])) {
        http_response_code(404);
        exit('Document not found');
    }

    tkt_mkt_stream_attachment($lead['lead_id'], $foundAtt, $download);
}

/* ============================================================================
 * EKSPOR CSV (MICROSOFT EXCEL & GOOGLE SHEETS READY)
 * ============================================================================ */

function tkt_mkt_handle_export_csv($user)
{
    if (!tkt_mkt_check_rate_limit('export_csv_' . $user['username'], 20, 600)) {
        tkt_mkt_send_security_headers(true);
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Batas ekspor CSV sementara tercapai. Tunggu beberapa menit.'), 429);
    }
    $module = isset($_GET['module']) ? trim((string) $_GET['module']) : 'leads';
    $period = isset($_GET['period']) ? preg_replace('/[^0-9\-]/', '', trim((string) $_GET['period'])) : '';
    $clientTypeFilter = isset($_GET['client_type']) ? trim((string) $_GET['client_type']) : '';

    // v9.0 / v9.1 Analytics CSV exports (scope-filtered!)
    if ($module === 'analytics_overview' || $module === 'analytics_keywords' || $module === 'analytics_pages' || $module === 'analytics_workbench') {
        $reqProp = isset($_GET['property_id']) ? (string) $_GET['property_id'] : 'all';
        $targetProps = tkt_mkt_require_property_scope($user, $reqProp, null);
        $pdo = tkt_mkt_analytics_pdo(null);
        $dash = tkt_mkt_analytics_query_dashboard($pdo, $targetProps, isset($_GET['start_date']) ? $_GET['start_date'] : '', isset($_GET['end_date']) ? $_GET['end_date'] : '', ($module === 'analytics_workbench'), array(
            'include_crm_stages' => tkt_mkt_user_can_access_crm($user),
            'skip_di'            => ($module !== 'analytics_workbench'),
        ));
        if (empty($dash['ok'])) {
            tkt_mkt_send_security_headers(true);
            tkt_mkt_send_json(array('ok' => false, 'error' => 'Gagal memuat data analitik.'), 500);
        }
        $filename = 'teknotama_' . $module . '_' . date('Ymd_His') . '.csv';
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('Cross-Origin-Resource-Policy: same-origin');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        if ($module === 'analytics_workbench') {
            foreach (tkt_mkt_di_build_workbench_csv_rows($dash) as $wbRow) {
                fputcsv($out, $wbRow);
            }
        } elseif ($module === 'analytics_keywords') {
            fputcsv($out, array('property_id', 'query_text', 'page_path', 'impressions', 'clicks', 'ctr_pct', 'avg_position', 'flags'));
            foreach ($dash['top_keywords'] as $kw) {
                fputcsv($out, array(
                    tkt_mkt_csv_safe_cell($kw['property_id']),
                    tkt_mkt_csv_safe_cell($kw['query_text']),
                    tkt_mkt_csv_safe_cell($kw['page_path']),
                    (int) $kw['impressions'],
                    (int) $kw['clicks'],
                    (float) $kw['ctr'],
                    (float) $kw['avg_position'],
                    tkt_mkt_csv_safe_cell(implode(';', $kw['flags'])),
                ));
            }
        } elseif ($module === 'analytics_pages') {
            fputcsv($out, array('property_id', 'page_path', 'gsc_impressions', 'gsc_clicks', 'gsc_ctr_pct', 'gsc_avg_position', 'ga4_active_users', 'ga4_pageviews'));
            foreach ($dash['top_pages'] as $pg) {
                fputcsv($out, array(
                    tkt_mkt_csv_safe_cell($pg['property_id']),
                    tkt_mkt_csv_safe_cell($pg['page_path']),
                    (int) $pg['gsc_impressions'],
                    (int) $pg['gsc_clicks'],
                    (float) $pg['gsc_ctr'],
                    (float) $pg['gsc_avg_position'],
                    (int) $pg['ga4_active_users'],
                    (int) $pg['ga4_pageviews'],
                ));
            }
        } else {
            fputcsv($out, array('date', 'gsc_impressions', 'gsc_clicks', 'ga4_active_users', 'ga4_sessions', 'ga4_pageviews', 'fp_conversions'));
            foreach ($dash['series'] as $sr) {
                fputcsv($out, array(
                    $sr['date'],
                    (int) $sr['gsc_impressions'],
                    (int) $sr['gsc_clicks'],
                    (int) $sr['ga4_active_users'],
                    (int) $sr['ga4_sessions'],
                    (int) $sr['ga4_pageviews'],
                    (int) $sr['fp_conversions'],
                ));
            }
        }
        fclose($out);
        tkt_mkt_log('export', 'INFO', 'Ekspor CSV analitik ' . $module, $user['username'], null);
        return;
    }

    if ($module !== 'logs') {
        tkt_mkt_require_scope($user, 'b2b_crm', null);
    }

    $schemas = array(
        'leads' => array(
            'store' => 'leads',
            'cols'  => array(
                'lead_id', 'created_at', 'client_type', 'source', 'company_name', 'site_name', 'site_address',
                'branch_count', 'project_scheme', 'pic_name', 'assigned_to', 'email', 'whatsapp', 'location',
                'service_category', 'boq_summary', 'ai_score', 'score_numeric', 'status',
                'blocker_reason', 'checklist_progress', 'docs_count', 'docs_complete',
                'last_timeline_note', 'next_followup_at', 'last_contact_at', 'closed_at', 'notes'
            ),
        ),
        'pricing' => array(
            'store' => 'pricing',
            'cols'  => array('item_code', 'category', 'item_name', 'unit', 'min_price_idr', 'max_price_idr', 'spec_notes', 'is_active', 'updated_at'),
        ),
        'outbound' => array(
            'store' => 'outbound',
            'cols'  => array('prospect_id', 'segment', 'company_name', 'pic_name', 'pic_role', 'email', 'whatsapp', 'trigger_signal', 'ai_draft_subject', 'approval_status', 'sent_at'),
        ),
        'research' => array(
            'store' => 'research_accounts',
            'cols'  => array('research_id', 'created_at', 'company_name', 'website_url', 'industry', 'icp_score', 'icp_tier', 'emails_found', 'phones_found', 'locations_found', 'recommended_entry_offer', 'approach_strategy', 'status'),
        ),
        'signals' => array(
            'store' => 'market_signals',
            'cols'  => array('signal_id', 'published_at', 'source_label', 'title', 'link', 'matched_keywords', 'relevance_score', 'status'),
        ),
        'casestudies' => array(
            'store' => 'case_studies',
            'cols'  => array('case_id', 'project_title', 'industry', 'problem_summary', 'points_count', 'test_result', 'status', 'created_at'),
        ),
        'logs' => array(
            'store' => 'logs',
            'cols'  => array('log_id', 'created_at', 'module', 'level', 'actor', 'message'),
        ),
    );

    if (!isset($schemas[$module])) {
        tkt_mkt_send_security_headers(true);
        tkt_mkt_send_json(array('ok' => false, 'error' => 'Modul ekspor tidak valid.'), 400);
    }

    if ($module === 'logs' && !tkt_mkt_is_admin_only(isset($user['role']) ? $user['role'] : 'staff')) {
        tkt_mkt_send_security_headers(true);
        tkt_mkt_require_admin_only($user);
    }

    $spec = $schemas[$module];
    $rawRows = tkt_mkt_read_json($spec['store'], array());
    $rows = array();

    if ($module === 'leads') {
        foreach ($rawRows as $r) {
            $norm = tkt_mkt_normalize_lead($r);
            if ($period !== '' && strpos((string) $norm['created_at'], $period) !== 0) {
                continue;
            }
            if ($clientTypeFilter !== '' && $clientTypeFilter !== 'all' && $norm['client_type'] !== $clientTypeFilter) {
                continue;
            }
            $cl = $norm['checklist'];
            $doneSteps = (int) !empty($cl['followed_up']) + (int) !empty($cl['meeting_done']) + (int) !empty($cl['site_visit_done']) + (int) !empty($cl['docs_complete']);
            $lastNote = '';
            if (!empty($norm['timeline']) && isset($norm['timeline'][0]['reason'])) {
                $t0 = $norm['timeline'][0];
                $lastNote = '[' . (isset($t0['created_at']) ? $t0['created_at'] : '') . '] ' . $t0['reason'];
            }
            $norm['checklist_progress'] = $doneSteps . '/4';
            $norm['docs_count'] = count($norm['attachments']);
            $norm['docs_complete'] = !empty($cl['docs_complete']) ? 'LENGKAP' : 'BELUM';
            $norm['last_timeline_note'] = $lastNote;
            $rows[] = $norm;
        }
    } else {
        $rows = $rawRows;
    }

    $suffix = $period !== '' ? ('_' . $period) : '';
    $filename = 'teknotama_' . $module . $suffix . '_' . date('Ymd_His') . '.csv';

    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Cross-Origin-Resource-Policy: same-origin');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $out = fopen('php://output', 'w');
    // UTF-8 BOM agar Microsoft Excel otomatis mengenali karakter Unicode & pemisah koma
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $spec['cols']);

    foreach ($rows as $row) {
        $line = array();
        foreach ($spec['cols'] as $col) {
            $val = isset($row[$col]) ? $row[$col] : '';
            if (is_array($val)) {
                $val = implode('; ', $val);
            } elseif (is_bool($val)) {
                $val = $val ? 'ACTIVE' : 'INACTIVE';
            }
            $line[] = tkt_mkt_csv_safe_cell($val);
        }
        fputcsv($out, $line);
    }
    fclose($out);
    tkt_mkt_log('export', 'INFO', 'Ekspor CSV modul ' . $module . ($period !== '' ? ' (' . $period . ')' : '') . ' (' . count($rows) . ' baris)', $user['username'], null);
}
