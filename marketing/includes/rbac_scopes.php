<?php
/**
 * Tekno AI Marketing v9.0 - 2D RBAC (Role x Property Scope Labels) & URL Path Router
 * Strictly compatible with PHP 7.2+ (ea-php72) and PHP 8.3.37 (ea-php83).
 */
if (!defined('TEKNOTAMA_MARKETING_INTERNAL')) {
    http_response_code(403);
    exit('Forbidden');
}

function tkt_mkt_scope_catalog()
{
    return array(
        'b2b_crm' => array(
            'id'            => 'b2b_crm',
            'label'         => 'CRM Sales B2B',
            'short_label'   => 'CRM B2B',
            'workspace'     => 'crm',
            'path_prefix'   => '/marketing/',
            'sitemap_rel'   => '',
            'delivery_mode' => '',
            'badge_cls'     => 'bg-red-50 text-[#d9141d] border-red-200',
        ),
        'company_profile' => array(
            'id'            => 'company_profile',
            'label'         => 'Web Utama B2B (/)',
            'short_label'   => 'Web Utama',
            'workspace'     => 'hub',
            'path_prefix'   => '/',
            'sitemap_rel'   => 'sitemap.xml',
            'delivery_mode' => 'static_html',
            'badge_cls'     => 'bg-slate-100 text-slate-800 border-slate-300',
        ),
        'teknogame' => array(
            'id'            => 'teknogame',
            'label'         => 'TeknoGame (/games/)',
            'short_label'   => 'TeknoGame',
            'workspace'     => 'hub',
            'path_prefix'   => '/games/',
            'sitemap_rel'   => 'games/sitemap.xml',
            'delivery_mode' => 'nextjs_rsc',
            'badge_cls'     => 'bg-rose-50 text-rose-800 border-rose-200',
        ),
        'teknotools' => array(
            'id'            => 'teknotools',
            'label'         => 'TeknoTools (/teknotools/)',
            'short_label'   => 'TeknoTools',
            'workspace'     => 'hub',
            'path_prefix'   => '/teknotools/',
            'sitemap_rel'   => 'teknotools/sitemap.xml',
            'delivery_mode' => 'php_hook',
            'badge_cls'     => 'bg-sky-50 text-sky-800 border-sky-200',
        ),
        'teknoresearch' => array(
            'id'            => 'teknoresearch',
            'label'         => 'TeknoResearch (/teknoresearch/)',
            'short_label'   => 'TeknoResearch',
            'workspace'     => 'hub',
            'path_prefix'   => '/teknoresearch/',
            'sitemap_rel'   => 'teknoresearch/sitemap.xml',
            'delivery_mode' => 'php_hook',
            'badge_cls'     => 'bg-indigo-50 text-indigo-800 border-indigo-200',
        ),
        'teknotaxai' => array(
            'id'            => 'teknotaxai',
            'label'         => 'TeknoTax AI (/teknotaxai/)',
            'short_label'   => 'TeknoTax AI',
            'workspace'     => 'hub',
            'path_prefix'   => '/teknotaxai/',
            'sitemap_rel'   => 'teknotaxai/sitemap.xml',
            'delivery_mode' => 'php_hook',
            'badge_cls'     => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        ),
    );
}

function tkt_mkt_public_property_ids()
{
    return array('company_profile', 'teknogame', 'teknotools', 'teknoresearch', 'teknotaxai');
}

function tkt_mkt_allowed_scope_ids()
{
    return array('*', 'b2b_crm', 'company_profile', 'teknogame', 'teknotools', 'teknoresearch', 'teknotaxai');
}

function tkt_mkt_normalize_scopes_input($rawScopes, $role = 'staff')
{
    $r = strtolower(trim((string) $role));
    $whitelist = tkt_mkt_allowed_scope_ids();
    $clean = array();

    if (is_array($rawScopes)) {
        foreach ($rawScopes as $item) {
            $s = strtolower(trim((string) $item));
            if ($s === '*') {
                return array('*');
            }
            if (in_array($s, $whitelist, true) && !in_array($s, $clean, true)) {
                $clean[] = $s;
            }
        }
    } elseif (is_string($rawScopes) && trim($rawScopes) !== '') {
        $parts = explode(',', $rawScopes);
        foreach ($parts as $item) {
            $s = strtolower(trim((string) $item));
            if ($s === '*') {
                return array('*');
            }
            if (in_array($s, $whitelist, true) && !in_array($s, $clean, true)) {
                $clean[] = $s;
            }
        }
    }

    if (empty($clean)) {
        if ($r === 'admin' || $r === 'ceo') {
            return array('*');
        }
        if ($r === 'viewer') {
            return array('company_profile');
        }
        return array('b2b_crm');
    }

    return array_values($clean);
}

/**
 * Backward-compatible scope normalization for user records.
 * Legacy records without `scopes` automatically map:
 * - admin / ceo   -> ['*']
 * - manager/staff -> ['b2b_crm']
 * - viewer        -> ['company_profile']
 */
function tkt_mkt_normalize_user_scopes($record)
{
    $role = 'staff';
    if (is_array($record) && isset($record['role'])) {
        $role = strtolower(trim((string) $record['role']));
    }
    if (!is_array($record) || !array_key_exists('scopes', $record) || !is_array($record['scopes']) || empty($record['scopes'])) {
        if ($role === 'admin' || $role === 'ceo') {
            return array('*');
        }
        if ($role === 'viewer') {
            return array('company_profile');
        }
        return array('b2b_crm');
    }
    return tkt_mkt_normalize_scopes_input($record['scopes'], $role);
}

function tkt_mkt_user_has_scope($user, $scope)
{
    $target = strtolower(trim((string) $scope));
    if ($target === '') {
        return false;
    }
    $scopes = tkt_mkt_normalize_user_scopes($user);
    if (in_array('*', $scopes, true)) {
        return true;
    }
    return in_array($target, $scopes, true);
}

function tkt_mkt_user_allowed_properties($user)
{
    $pub = tkt_mkt_public_property_ids();
    $scopes = tkt_mkt_normalize_user_scopes($user);
    if (in_array('*', $scopes, true)) {
        return $pub;
    }
    $allowed = array();
    foreach ($pub as $pid) {
        if (in_array($pid, $scopes, true)) {
            $allowed[] = $pid;
        }
    }
    return $allowed;
}

function tkt_mkt_user_can_access_crm($user)
{
    return tkt_mkt_user_has_scope($user, 'b2b_crm');
}

function tkt_mkt_user_can_access_hub($user)
{
    return count(tkt_mkt_user_allowed_properties($user)) > 0;
}

function tkt_mkt_user_default_workspace($user)
{
    if (tkt_mkt_user_can_access_crm($user)) {
        return 'crm';
    }
    if (tkt_mkt_user_can_access_hub($user)) {
        return 'hub';
    }
    return 'crm';
}

function tkt_mkt_require_scope($user, $scope, $config = null)
{
    if (tkt_mkt_user_has_scope($user, $scope)) {
        return true;
    }
    $actor = is_array($user) && isset($user['username']) ? (string) $user['username'] : 'unknown';
    tkt_mkt_log('rbac', 'SECURITY', 'Akses scope "' . $scope . '" ditolak (403) untuk @' . $actor, $actor, $config);
    tkt_mkt_send_json(array(
        'ok'    => false,
        'error' => 'Akses ditolak. Akun Anda tidak memiliki label izin untuk area "' . $scope . '".',
    ), 403);
    return false;
}

/**
 * Validates requested property_id against user's allowed public property scopes.
 * Returns array of resolved property_ids (e.g. ['teknogame']) or sends HTTP 403.
 */
function tkt_mkt_require_property_scope($user, $propertyId, $config = null)
{
    $allowed = tkt_mkt_user_allowed_properties($user);
    $actor = is_array($user) && isset($user['username']) ? (string) $user['username'] : 'unknown';

    if (empty($allowed)) {
        tkt_mkt_log('rbac', 'SECURITY', 'Akses SEO & Analytics Hub ditolak (tidak ada label properti) untuk @' . $actor, $actor, $config);
        tkt_mkt_send_json(array(
            'ok'    => false,
            'error' => 'Akses ditolak. Akun Anda belum memiliki label akses ke properti web mana pun.',
        ), 403);
    }

    $req = strtolower(trim((string) $propertyId));
    if ($req === '' || $req === 'all') {
        return $allowed;
    }

    $pub = tkt_mkt_public_property_ids();
    if (!in_array($req, $pub, true)) {
        tkt_mkt_send_json(array(
            'ok'    => false,
            'error' => 'Parameter property_id tidak valid.',
        ), 400);
    }

    if (!in_array($req, $allowed, true)) {
        tkt_mkt_log('rbac', 'SECURITY', 'Percobaan akses lintas-label properti "' . $req . '" ditolak (403) untuk @' . $actor, $actor, $config);
        tkt_mkt_send_json(array(
            'ok'    => false,
            'error' => 'Akses ditolak. Akun Anda tidak memiliki label izin untuk properti "' . $req . '".',
        ), 403);
    }

    return array($req);
}

/**
 * Deterministic URL/path router to map GSC URLs & GA4 pagePaths to teknotama.com property scopes.
 * Excludes internal /marketing/, /admin-testimoni.html, and staging /Work/ paths.
 */
function tkt_mkt_map_path_to_property($pathOrUrl)
{
    $raw = trim((string) $pathOrUrl);
    if ($raw === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $raw)) {
        $parsed = @parse_url($raw);
        $path = isset($parsed['path']) ? (string) $parsed['path'] : '/';
    } else {
        $qPos = strpos($raw, '?');
        if ($qPos !== false) {
            $raw = substr($raw, 0, $qPos);
        }
        $hPos = strpos($raw, '#');
        if ($hPos !== false) {
            $raw = substr($raw, 0, $hPos);
        }
        $path = $raw;
    }

    if ($path === '' || $path[0] !== '/') {
        $path = '/' . $path;
    }
    $pathLow = strtolower($path);

    // Exclude internal/staging/non-public routes
    if (strpos($pathLow, '/marketing') === 0
        || strpos($pathLow, '/work/') === 0
        || $pathLow === '/work'
        || strpos($pathLow, '/admin-testimoni') === 0
        || strpos($pathLow, '/teknotama_api.php') === 0
        || strpos($pathLow, '/cgi-bin/') === 0
        || strpos($pathLow, '/.well-known/') === 0
        || strpos($pathLow, '/ai/') === 0
        || $pathLow === '/ai') {
        return '';
    }

    if ($pathLow === '/games' || strpos($pathLow, '/games/') === 0) {
        return 'teknogame';
    }
    if ($pathLow === '/teknotools' || strpos($pathLow, '/teknotools/') === 0) {
        return 'teknotools';
    }
    if ($pathLow === '/teknoresearch' || strpos($pathLow, '/teknoresearch/') === 0) {
        return 'teknoresearch';
    }
    if ($pathLow === '/teknotaxai' || strpos($pathLow, '/teknotaxai/') === 0) {
        return 'teknotaxai';
    }

    // Root B2B Company Profile pages
    if ($pathLow === '/' || $pathLow === '/index.html' || preg_match('#^/[a-z0-9\-]+\.html$#', $pathLow)) {
        return 'company_profile';
    }

    return '';
}

function tkt_mkt_normalize_url_path_key($pathOrUrl)
{
    $raw = trim((string) $pathOrUrl);
    if ($raw === '') {
        return '/';
    }
    if (preg_match('#^https?://#i', $raw)) {
        $parsed = @parse_url($raw);
        $path = isset($parsed['path']) ? (string) $parsed['path'] : '/';
    } else {
        $qPos = strpos($raw, '?');
        if ($qPos !== false) {
            $raw = substr($raw, 0, $qPos);
        }
        $hPos = strpos($raw, '#');
        if ($hPos !== false) {
            $raw = substr($raw, 0, $hPos);
        }
        $path = $raw;
    }
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . $path;
    }
    $path = preg_replace('#/+#', '/', $path);
    return $path;
}

function tkt_mkt_scope_labels_summary($scopes)
{
    $catalog = tkt_mkt_scope_catalog();
    $out = array();
    if (!is_array($scopes) || empty($scopes)) {
        return array();
    }
    if (in_array('*', $scopes, true)) {
        return array('Semua Ekosistem (*)');
    }
    foreach ($scopes as $s) {
        if (isset($catalog[$s])) {
            $out[] = $catalog[$s]['short_label'];
        }
    }
    return $out;
}
