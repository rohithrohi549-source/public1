<?php require_once __DIR__ . '/../includes/auth_extra.php';
if (is_user_logged_in()) { header('Location: ' . url('user/dashboard.php')); exit; }
if (!google_enabled()) { flash_set('danger', 'Google sign-in is not set up yet.'); header('Location: ' . url('login.php')); exit; }
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id' => GOOGLE_CLIENT_ID, 'redirect_uri' => absolute_url('oauth/google-callback.php'),
    'response_type' => 'code', 'scope' => 'openid email profile', 'state' => oauth_state_make('google'), 'prompt' => 'select_account',
])); exit;
