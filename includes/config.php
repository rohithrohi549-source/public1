<?php
// Local overrides (DB credentials, Razorpay keys) live in config.local.php, never in frontend files.
if (file_exists(__DIR__ . '/config.local.php')) { require __DIR__ . '/config.local.php'; }
defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_NAME') || define('DB_NAME', 'free_web_mart');
defined('DB_USER') || define('DB_USER', '');
defined('DB_PASS') || define('DB_PASS', '');
defined('SITE_NAME') || define('SITE_NAME', 'Free Web Mart');
defined('SITE_TAGLINE') || define('SITE_TAGLINE', 'Discover. Preview. Download.');
define('ROOT_PATH', dirname(__DIR__));
// BASE_URL is auto-detected from the folder, so it works on a subdomain or the main domain.
if (!defined('BASE_URL')) {
    $doc = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
    $root = str_replace('\\', '/', ROOT_PATH);
    define('BASE_URL', $doc !== '' && strpos($root, $doc) === 0 ? substr($root, strlen($doc)) : '');
}
