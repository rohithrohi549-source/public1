<?php require_once __DIR__ . '/../includes/auth_extra.php';
$fail = function (string $m) { flash_set('danger', $m); header('Location: ' . url('login.php')); exit; };
if (!google_enabled()) $fail('Google sign-in is not set up yet.');
if (isset($_GET['error'])) $fail('Google sign-in was cancelled.');
if (!oauth_state_check((string)($_GET['state'] ?? ''), 'google') || empty($_GET['code'])) $fail('Sign-in session expired. Please try again.');
$tok = http_json('https://oauth2.googleapis.com/token', [
    'code' => $_GET['code'], 'client_id' => GOOGLE_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => absolute_url('oauth/google-callback.php'), 'grant_type' => 'authorization_code',
]);
if (empty($tok['access_token'])) $fail('Google sign-in failed. Please try again.');
$info = http_json('https://openidconnect.googleapis.com/v1/userinfo', null, ['Authorization: Bearer ' . $tok['access_token']]);
if (empty($info['sub'])) $fail('Could not read your Google profile.');
$fail(social_login('google', (string)$info['sub'], (string)($info['email'] ?? ''), (string)($info['name'] ?? ''), filter_var($info['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)));
