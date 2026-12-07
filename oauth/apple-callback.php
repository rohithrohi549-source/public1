<?php require_once __DIR__ . '/../includes/auth_extra.php';
// Apple sends the user back with a cross-site POST (response_mode=form_post).
$fail = function (string $m) { flash_set('danger', $m); header('Location: ' . url('login.php')); exit; };
if (!apple_enabled()) $fail('Apple sign-in is not set up yet.');
if (isset($_POST['error'])) $fail('Apple sign-in was cancelled.');
$state = (string)($_POST['state'] ?? '');
if (!oauth_state_check($state, 'apple') || empty($_POST['code'])) $fail('Sign-in session expired. Please try again.');

// Apple's client secret is a short-lived ES256 JWT signed with your .p8 key.
$pem = is_readable(APPLE_PRIVATE_KEY_PATH) ? file_get_contents(APPLE_PRIVATE_KEY_PATH) : '';
$key = $pem ? openssl_pkey_get_private($pem) : false;
if (!$key) $fail('Apple sign-in is not configured correctly.');
$head = b64u(json_encode(['alg' => 'ES256', 'kid' => APPLE_KEY_ID, 'typ' => 'JWT']));
$body = b64u(json_encode(['iss' => APPLE_TEAM_ID, 'iat' => time(), 'exp' => time() + 600, 'aud' => 'https://appleid.apple.com', 'sub' => APPLE_CLIENT_ID]));
openssl_sign("$head.$body", $der, $key, OPENSSL_ALGO_SHA256);
// Convert the DER signature to the raw R||S form JWT requires.
$off = 3; $rl = ord($der[$off]); $r = substr($der, $off + 1, $rl); $off += 1 + $rl + 1; $sl = ord($der[$off]); $s = substr($der, $off + 1, $sl);
$raw = str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT) . str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
$secret = "$head.$body." . b64u($raw);

$tok = http_json('https://appleid.apple.com/auth/token', [
    'grant_type' => 'authorization_code', 'code' => $_POST['code'], 'client_id' => APPLE_CLIENT_ID,
    'client_secret' => $secret, 'redirect_uri' => absolute_url('oauth/apple-callback.php'),
]);
$p = explode('.', (string)($tok['id_token'] ?? ''));
if (count($p) !== 3) $fail('Apple sign-in failed. Please try again.');
// The token came straight from Apple's token endpoint over HTTPS; we still check its claims.
$c = json_decode(b64u_dec($p[1]), true);
if (!is_array($c) || ($c['iss'] ?? '') !== 'https://appleid.apple.com' || ($c['aud'] ?? '') !== APPLE_CLIENT_ID
    || ($c['exp'] ?? 0) < time() || !hash_equals(hash('sha256', $state), (string)($c['nonce'] ?? ''))) $fail('Apple sign-in could not be verified.');

$name = '';
if (!empty($_POST['user'])) { $u = json_decode($_POST['user'], true); $name = trim(($u['name']['firstName'] ?? '') . ' ' . ($u['name']['lastName'] ?? '')); } // only sent the first time
$fail(social_login('apple', (string)($c['sub'] ?? ''), (string)($c['email'] ?? ''), $name, filter_var($c['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)));
