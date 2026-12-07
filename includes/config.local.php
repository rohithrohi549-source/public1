<?php
// Copy to config.local.php and fill in. Never commit or share this file.
define('DB_HOST', 'localhost');
define('DB_NAME', 'u856444442_samdb');
define('DB_USER', 'u856444442_samuser');
define('DB_PASS', 'Freewebmart2026');
// Optional: force a URL instead of auto-detect
// define('BASE_URL', '');
// Razorpay TEST keys (Phase 4)
// define('RAZORPAY_KEY_ID', 'rzp_test_xxx');
// define('RAZORPAY_KEY_SECRET', 'xxx');

// One-time admin setup key: choose any random string of 16+ characters, used on setup/install.php
define('SETUP_KEY', 'Freewebmart2026-macaw-10-11-2026-1011-10112026');
// Where contact form messages are emailed
 define('CONTACT_EMAIL', 'tobi333511@gmail.com');

// ---- Google sign-in (Google Cloud Console > APIs & Services > Credentials > OAuth client ID, "Web application")
// Authorized redirect URI:https://sam.macawbim.com//oauth/google-callback.php
// define('GOOGLE_CLIENT_ID', 'xxxx.apps.googleusercontent.com');
// define('GOOGLE_CLIENT_SECRET', 'xxxx');

// ---- Apple sign-in (developer.apple.com > Identifiers > Services ID, with "Sign in with Apple" enabled)
// Return URL: https://sam.macawbim.com//oauth/apple-callback.php  (HTTPS required)
// define('APPLE_CLIENT_ID', 'com.https://sam.macawbim.com/.web');        // the Services ID
// define('APPLE_TEAM_ID', 'ABCDE12345');
// define('APPLE_KEY_ID', 'XYZ1234567');                   // key created for Sign in with Apple
// define('APPLE_PRIVATE_KEY_PATH', '/home/user/private/AuthKey_XYZ1234567.p8'); // keep OUTSIDE the public web folder

// Sender for password-reset emails (should be an address on your own domain)
// define('MAIL_FROM', 'noreply@https://sam.macawbim.com/');
define('GOOGLE_CLIENT_ID', '211037795707-n61jlclqban9hstoimsq0b2h1l1acivf.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', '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');
define('SITE_ORIGIN', 'https://sam.macawbim.com');