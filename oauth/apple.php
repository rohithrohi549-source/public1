<?php require_once __DIR__ . '/../includes/auth_extra.php';
if (is_user_logged_in()) { header('Location: ' . url('user/dashboard.php')); exit; }
if (!apple_enabled()) { flash_set('danger', 'Apple sign-in is not set up yet.'); header('Location: ' . url('login.php')); exit; }
$state = oauth_state_make('apple');
header('Location: https://appleid.apple.com/auth/authorize?' . http_build_query([
    'client_id' => APPLE_CLIENT_ID, 'redirect_uri' => absolute_url('oauth/apple-callback.php'),
    'response_type' => 'code', 'response_mode' => 'form_post', 'scope' => 'name email',
    'state' => $state, 'nonce' => hash('sha256', $state),
], '', '&', PHP_QUERY_RFC3986)); exit;
