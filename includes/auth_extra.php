<?php
// Social login (Google / Apple), password reset helpers. Credentials go in includes/config.local.php.
require_once __DIR__ . '/functions.php';
foreach (['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET', 'APPLE_CLIENT_ID', 'APPLE_TEAM_ID', 'APPLE_KEY_ID', 'APPLE_PRIVATE_KEY_PATH', 'MAIL_FROM'] as $c) { defined($c) || define($c, ''); }

function google_enabled(): bool { return GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== ''; }
function apple_enabled(): bool { return APPLE_CLIENT_ID !== '' && APPLE_TEAM_ID !== '' && APPLE_KEY_ID !== '' && APPLE_PRIVATE_KEY_PATH !== ''; }

function site_origin(): string {
    // Set SITE_ORIGIN in config.local.php (e.g. 'https://sam.macawbim.com') so OAuth redirect URIs never vary.
    if (defined('SITE_ORIGIN') && SITE_ORIGIN !== '') return rtrim(SITE_ORIGIN, '/');
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . preg_replace('/[^A-Za-z0-9.:\-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
}
function absolute_url(string $path): string { return site_origin() . url($path); }

function flash_set(string $type, string $msg): void { $_SESSION['flash'] = ['t' => $type, 'm' => $msg]; }
function flash_get(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

function b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64u_dec(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/')); }

function ensure_auth_tables(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS social_accounts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        provider VARCHAR(20) NOT NULL,
        provider_uid VARCHAR(190) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_provider_uid (provider, provider_uid),
        KEY idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/* ---- OAuth state: signed, expiring, and tied to this browser by a cookie ---- */
function oauth_key(): string { return hash('sha256', DB_PASS . '|' . DB_NAME . '|' . DB_USER . '|fwm-oauth'); }
function oauth_state_make(string $provider): string {
    $r = bin2hex(random_bytes(16));
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    // Apple posts back cross-site, so its cookie needs SameSite=None (HTTPS only). Google uses a normal redirect.
    setcookie('fwm_oauth', $r, ['expires' => time() + 600, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => ($provider === 'apple' && $secure) ? 'None' : 'Lax']);
    $payload = b64u(json_encode(['p' => $provider, 'e' => time() + 600, 'r' => $r]));
    return $payload . '.' . hash_hmac('sha256', $payload, oauth_key());
}
function oauth_state_check(string $state, string $provider): ?array {
    $parts = explode('.', $state);
    if (count($parts) !== 2 || !hash_equals(hash_hmac('sha256', $parts[0], oauth_key()), $parts[1])) return null;
    $d = json_decode(b64u_dec($parts[0]), true);
    if (!is_array($d) || ($d['p'] ?? '') !== $provider || ($d['e'] ?? 0) < time()) return null;
    if (!hash_equals((string)($_COOKIE['fwm_oauth'] ?? ''), (string)$d['r'])) return null;
    setcookie('fwm_oauth', '', time() - 3600, '/');
    return $d;
}

function http_json(string $url, ?array $post = null, array $headers = []): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => $headers]);
    if ($post !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $res = curl_exec($ch); curl_close($ch);
    $j = is_string($res) ? json_decode($res, true) : null;
    return is_array($j) ? $j : null;
}

/** Log in (or create / link) a user from a verified social identity. Returns an error message, or exits with a redirect. */
function social_login(string $provider, string $uid, string $email, string $name, bool $emailVerified): string {
    if ($uid === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return 'We could not read your email from ' . ucfirst($provider) . '.';
    if (!($pdo = db())) return 'Service unavailable.';
    ensure_auth_tables($pdo);
    $st = $pdo->prepare('SELECT u.id, u.name FROM social_accounts s JOIN users u ON u.id = s.user_id WHERE s.provider = ? AND s.provider_uid = ?');
    $st->execute([$provider, $uid]); $u = $st->fetch();
    if (!$u) {
        $st = $pdo->prepare('SELECT id, name FROM users WHERE email = ?'); $st->execute([$email]); $u = $st->fetch();
        if ($u && !$emailVerified) return 'Your ' . ucfirst($provider) . ' email is not verified.';
        if (!$u) {
            $name = trim($name) !== '' ? mb_substr(trim($name), 0, 100) : ucfirst(explode('@', $email)[0]);
            $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)')->execute([$name, $email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
            $u = ['id' => (int)$pdo->lastInsertId(), 'name' => $name];
        }
        $pdo->prepare('INSERT IGNORE INTO social_accounts (user_id, provider, provider_uid) VALUES (?, ?, ?)')->execute([(int)$u['id'], $provider, $uid]);
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$u['id']; $_SESSION['user_name'] = $u['name'];
    header('Location: ' . after_login_url()); exit;
}

function send_site_mail(string $to, string $subject, string $body): bool {
    $host = preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
    $from = MAIL_FROM !== '' ? MAIL_FROM : 'noreply@' . $host;
    $h = "From: " . SITE_NAME . " <" . str_replace(["\r", "\n"], '', $from) . ">\r\nContent-Type: text/plain; charset=UTF-8\r\nMIME-Version: 1.0";
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $h);
}
