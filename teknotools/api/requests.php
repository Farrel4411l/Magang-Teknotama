<?php
/**
 * TeknoTools — Tool Request & Voting Micro-API (PHP 8.3-strict)
 *
 * Keamanan:
 * - Stateless Signed HMAC Token (tanpa session /tmp)
 * - Same-origin validation + Honeypot + Time-trap >= 2 detik (untuk create)
 * - Filter anti-URL & anti-HTML/XSS + PDO Prepared Statements
 * - Unique vote per (request_id, voter_hash) & Rate limit SQLite
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/rate_limit.php';
require_once __DIR__ . '/../includes/csrf_token.php';
require_once __DIR__ . '/../includes/request_repository.php';

function tkt_utf8_len(string $str): int
{
    return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
}

function tkt_validate_request_input(string $title, string $description, string $category, string $lang, array $categoriesConfig): array
{
    $t = trim(preg_replace('/\s+/', ' ', $title) ?? '');
    $d = trim(preg_replace('/\s+/', ' ', $description) ?? '');

    if (preg_match('/[\x00-\x1f\x7f]/', $t) === 1 || preg_match('/[\x00-\x1f\x7f]/', $d) === 1) {
        return ['ok' => false, 'error' => 'Invalid control characters detected.'];
    }

    if (strip_tags($t) !== $t || strip_tags($d) !== $d) {
        return ['ok' => false, 'error' => 'HTML tags are not permitted.'];
    }

    $urlPattern = '/(?:https?:\/\/|www\.|[a-z0-9-]+\.(?:com|net|org|id|xyz|io|top|site|online)\/)/i';
    if (preg_match($urlPattern, $t) === 1 || preg_match($urlPattern, $d) === 1) {
        return ['ok' => false, 'error' => 'Links and URLs are not allowed in tool suggestions.'];
    }

    $tLen = tkt_utf8_len($t);
    $dLen = tkt_utf8_len($d);
    if ($tLen < 5 || $tLen > 80) {
        return ['ok' => false, 'error' => 'Title must be between 5 and 80 characters.'];
    }
    if ($dLen < 10 || $dLen > 400) {
        return ['ok' => false, 'error' => 'Description must be between 10 and 400 characters.'];
    }

    $allowedCategories = array_keys($categoriesConfig);
    $allowedCategories[] = 'other';
    if (!in_array($category, $allowedCategories, true)) {
        return ['ok' => false, 'error' => 'Invalid tool category.'];
    }

    $safeLang = in_array($lang, TKT_SUPPORTED_LANGS, true) ? $lang : 'id';

    return [
        'ok'          => true,
        'title'       => $t,
        'description' => $d,
        'category'    => $category,
        'lang'        => $safeLang,
    ];
}

function tkt_handle_requests_api(
    string $method,
    array $query,
    array $body,
    string $token,
    PDO $pdo,
    array $categoriesConfig,
    string $ipHash,
    string $voterHash,
    bool $bypassOriginCheck = false
): array {
    $repo = new TktSqliteRequestRepository($pdo);

    if ($method === 'GET') {
        $sort = (($query['sort'] ?? 'top') === 'newest') ? 'newest' : 'top';
        $cat = isset($query['category']) ? trim((string) $query['category']) : 'all';
        $items = $repo->listRequests($voterHash, $sort, $cat);
        return [
            'status_code' => 200,
            'body'        => [
                'ok'    => true,
                'items' => $items,
                'token' => tkt_issue_action_token(),
            ],
        ];
    }

    if ($method !== 'POST') {
        return ['status_code' => 405, 'body' => ['ok' => false, 'error' => 'Method not allowed.']];
    }

    if (!$bypassOriginCheck && !tkt_is_same_origin_request()) {
        return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Cross-origin request blocked.']];
    }

    $action = isset($body['action']) ? (string) $body['action'] : '';
    if ($action === 'create') {
        // Honeypot check: tolak diam-diam bila terisi bot
        if (isset($body['company_website']) && trim((string) $body['company_website']) !== '') {
            return ['status_code' => 400, 'body' => ['ok' => false, 'error' => 'Invalid submission.']];
        }

        $tokRes = tkt_verify_action_token($token, 2, 7200);
        if (!$tokRes['ok']) {
            return [
                'status_code' => 403,
                'body'        => ['ok' => false, 'error' => 'Security token invalid or submission too fast. Please reload the page.'],
            ];
        }

        $valid = tkt_validate_request_input(
            (string) ($body['title'] ?? ''),
            (string) ($body['description'] ?? ''),
            (string) ($body['category'] ?? ''),
            (string) ($body['lang'] ?? 'id'),
            $categoriesConfig
        );
        if (!$valid['ok']) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'error' => $valid['error']]];
        }

        $limit = tkt_rate_limit_consume($pdo, 'req_create_day', $ipHash, 86400, 3);
        if (!$limit['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $limit['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Daily suggestion limit (3/day) reached.'],
            ];
        }

        $created = $repo->createRequest($valid['title'], $valid['description'], $valid['category'], $valid['lang'], $voterHash);
        return [
            'status_code' => 201,
            'body'        => [
                'ok'    => true,
                'item'  => $created,
                'token' => tkt_issue_action_token(),
            ],
        ];
    }

    if ($action === 'vote') {
        $tokRes = tkt_verify_action_token($token, 0, 7200);
        if (!$tokRes['ok']) {
            return ['status_code' => 403, 'body' => ['ok' => false, 'error' => 'Security token invalid or expired. Please reload.']];
        }

        $reqId = isset($body['request_id']) ? (int) $body['request_id'] : 0;
        if ($reqId <= 0) {
            return ['status_code' => 422, 'body' => ['ok' => false, 'error' => 'Invalid request ID.']];
        }

        $limit = tkt_rate_limit_consume($pdo, 'req_vote_10m', $ipHash, 600, 20);
        if (!$limit['allowed']) {
            return [
                'status_code' => 429,
                'retry_after' => $limit['retry_after'],
                'body'        => ['ok' => false, 'error' => 'Too many votes. Please wait a few minutes.'],
            ];
        }

        $voteRes = $repo->toggleVote($reqId, $voterHash);
        if (empty($voteRes['found'])) {
            return ['status_code' => 404, 'body' => ['ok' => false, 'error' => 'Request item not found.']];
        }

        return [
            'status_code' => 200,
            'body'        => [
                'ok'          => true,
                'id'          => $voteRes['id'],
                'votes_count' => $voteRes['votes_count'],
                'has_voted'   => $voteRes['has_voted'],
            ],
        ];
    }

    return ['status_code' => 400, 'body' => ['ok' => false, 'error' => 'Unknown action.']];
}

if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $rawBody = $method === 'POST' ? json_decode((string) file_get_contents('php://input'), true) : [];
    if (!is_array($rawBody)) {
        $rawBody = [];
    }
    $headerToken = isset($_SERVER['HTTP_X_TKT_TOKEN']) ? (string) $_SERVER['HTTP_X_TKT_TOKEN'] : '';
    $bodyToken   = isset($rawBody['token']) ? (string) $rawBody['token'] : '';
    $token       = $headerToken !== '' ? $headerToken : $bodyToken;

    try {
        $pdo = tkt_pdo();
        $res = tkt_handle_requests_api(
            $method,
            $_GET,
            $rawBody,
            $token,
            $pdo,
            $tktCategories,
            tkt_get_ip_hash(),
            tkt_get_voter_hash(),
            false
        );
        if (!empty($res['retry_after'])) {
            header('Retry-After: ' . (int) $res['retry_after']);
        }
        tkt_send_json($res['body'], (int) $res['status_code']);
    } catch (Throwable $e) {
        tkt_send_json(['ok' => false, 'error' => 'Request board service temporarily unavailable.'], 500);
    }
}
