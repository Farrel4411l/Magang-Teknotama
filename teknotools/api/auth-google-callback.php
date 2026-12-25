<?php
/**
 * TeknoTools — Google OAuth 2.0 Callback Handler (PKCE, PHP 8.3-strict)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';

tkt_auth_start_session();

$saved = is_array($_SESSION['tkt_oauth'] ?? null) ? $_SESSION['tkt_oauth'] : [];
unset($_SESSION['tkt_oauth']);

$lang = (($saved['lang'] ?? 'id') === 'en') ? 'en' : 'id';
$loginUrl = tkt_url($lang, tkt_auth_slug($lang, 'login'));
$next = tkt_auth_sanitize_next_url((string) ($saved['next'] ?? ''), $lang);

if (!tkt_auth_google_enabled()) {
    header('Location: ' . $loginUrl . '?oauth_err=unavailable', true, 302);
    exit;
}

$expectedState = (string) ($saved['state'] ?? '');
$verifier = (string) ($saved['verifier'] ?? '');
$createdAt = (int) ($saved['created_at'] ?? 0);
$state = (string) ($_GET['state'] ?? '');
$code = (string) ($_GET['code'] ?? '');

if (
    isset($_GET['error'])
    || $code === ''
    || $expectedState === ''
    || $verifier === ''
    || (time() - $createdAt) > 600
    || !hash_equals($expectedState, $state)
) {
    header('Location: ' . $loginUrl . '?oauth_err=cancelled', true, 302);
    exit;
}

if (!function_exists('curl_init')) {
    header('Location: ' . $loginUrl . '?oauth_err=server', true, 302);
    exit;
}

$cfg = tkt_auth_config()['google_oauth'];

// 1. Exchange authorization code for access token
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $code,
        'client_id'     => (string) $cfg['client_id'],
        'client_secret' => (string) $cfg['client_secret'],
        'redirect_uri'  => (string) $cfg['redirect_uri'],
        'grant_type'    => 'authorization_code',
        'code_verifier' => $verifier,
    ]),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_FOLLOWLOCATION => false,
]);
$tokenRaw = curl_exec($ch);
$tokenCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$tokenData = is_string($tokenRaw) ? json_decode($tokenRaw, true) : null;
$accessToken = is_array($tokenData) ? (string) ($tokenData['access_token'] ?? '') : '';
if ($tokenCode !== 200 || $accessToken === '') {
    header('Location: ' . $loginUrl . '?oauth_err=token', true, 302);
    exit;
}

// 2. Fetch verified user profile from Google OpenID UserInfo endpoint
$chInfo = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
curl_setopt_array($chInfo, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $accessToken],
    CURLOPT_TIMEOUT        => 12,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_FOLLOWLOCATION => false,
]);
$infoRaw = curl_exec($chInfo);
$infoCode = (int) curl_getinfo($chInfo, CURLINFO_HTTP_CODE);
curl_close($chInfo);

$info = is_string($infoRaw) ? json_decode($infoRaw, true) : null;
if ($infoCode !== 200 || !is_array($info) || empty($info['email_verified'])) {
    header('Location: ' . $loginUrl . '?oauth_err=email', true, 302);
    exit;
}

$sub = (string) ($info['sub'] ?? '');
$email = (string) ($info['email'] ?? '');
$name = (string) ($info['name'] ?? ($info['given_name'] ?? ''));
$picture = (string) ($info['picture'] ?? '');

try {
    $authPdo = tkt_auth_pdo();
    $res = tkt_auth_login_or_create_google($authPdo, $sub, $email, $name, $picture);
    if (!$res['ok']) {
        header('Location: ' . $loginUrl . '?oauth_err=account', true, 302);
        exit;
    }
    $sep = str_contains($next, '?') ? '&' : '?';
    $flag = !empty($res['is_new']) ? 'oauth_signup=1' : 'oauth_login=1';
    header('Location: ' . $next . $sep . $flag, true, 302);
    exit;
} catch (Throwable $e) {
    header('Location: ' . $loginUrl . '?oauth_err=server', true, 302);
    exit;
}
