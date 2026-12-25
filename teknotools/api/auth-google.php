<?php
/**
 * TeknoTools — Google OAuth 2.0 Authorization Code + PKCE Starter (PHP 8.3-strict)
 * Zero Composer bloat: menggunakan cURL & hash('sha256') native PHP 8.3.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/storage.php';

$lang = (($_GET['lang'] ?? 'id') === 'en') ? 'en' : 'id';
$next = tkt_auth_sanitize_next_url((string) ($_GET['next'] ?? ''), $lang);
$loginUrl = tkt_url($lang, tkt_auth_slug($lang, 'login'));

if (!tkt_auth_google_enabled()) {
    header('Location: ' . $loginUrl . '?oauth_err=unavailable', true, 302);
    exit;
}

tkt_auth_start_session();
$cfg = tkt_auth_config()['google_oauth'];

$state = bin2hex(random_bytes(24));
$verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
$challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

$_SESSION['tkt_oauth'] = [
    'state'      => $state,
    'verifier'   => $verifier,
    'next'       => $next,
    'lang'       => $lang,
    'created_at' => time(),
];

$params = [
    'client_id'             => (string) $cfg['client_id'],
    'redirect_uri'          => (string) $cfg['redirect_uri'],
    'response_type'         => 'code',
    'scope'                 => 'openid email profile',
    'state'                 => $state,
    'code_challenge'        => $challenge,
    'code_challenge_method' => 'S256',
    'prompt'                => 'select_account',
];

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params), true, 302);
exit;
