<?php
// TEMPORARY diagnostic: shows what the site sends to Google. Delete this file once Google sign-in works.
require_once __DIR__ . '/../includes/auth_extra.php';
header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');
echo "Redirect URI sent to Google (paste this EXACTLY into Google Console > Authorized redirect URIs):\n\n";
echo absolute_url('oauth/google-callback.php'), "\n\n";
echo "SITE_ORIGIN set in config.local.php: ", (defined('SITE_ORIGIN') && SITE_ORIGIN !== '' ? 'yes (' . SITE_ORIGIN . ')' : 'NO'), "\n";
echo "Client ID in use: ", (GOOGLE_CLIENT_ID !== '' ? GOOGLE_CLIENT_ID : '(not set)'), "\n";
echo "Client secret set: ", (GOOGLE_CLIENT_SECRET !== '' ? 'yes' : 'NO'), "\n";
