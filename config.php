<?php
// ============================================================
// config.php – DrivingAssist
// ============================================================

define('API_BASE', 'http://localhost:5000');   // URL Flask API
define('APP_NAME', 'DrivingAssist');

// ── Helper: kirim request ke Flask API ──────────────────────
function api_request(string $method, string $endpoint, array $data = [], bool $with_session = true): array
{
    $url = API_BASE . $endpoint;
    $ch  = curl_init($url);

    $headers = ['Content-Type: application/json'];

    // kirim session cookie ke Flask
    if ($with_session) {
        $cookies = [];
        foreach ($_COOKIE as $name => $value) {
            $cookies[] = $name . '=' . $value;
        }
        if (!empty($cookies)) {
            $headers[] = 'Cookie: ' . implode('; ', $cookies);
        }
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 10,
    ]);

    if (!empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    // teruskan Set-Cookie dari Flask ke browser
    curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $header) {
        if (stripos($header, 'Set-Cookie:') !== false) {
            header(trim($header));
        }
        return strlen($header);
    });

    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($body, true) ?? [];
    $result['_http_code'] = $code;
    return $result;
}

// ── Cek apakah user sudah login (via session cookie) ─────────
function check_auth(): ?array
{
    if (!isset($_COOKIE['session'])) return null;
    $res = api_request('GET', '/api/me');
    return ($res['success'] ?? false) ? $res['user'] : null;
}

// ── Redirect kalau belum login ───────────────────────────────
function require_login(string $redirect = 'login.php'): array
{
    $user = check_auth();
    if (!$user) {
        header("Location: $redirect");
        exit;
    }
    return $user;
}

// ── Redirect kalau bukan admin ───────────────────────────────
function require_admin(string $redirect = 'login.php', string $non_admin_redirect = 'profil.php'): array
{
    $user = require_login($redirect);
    if ($user['role'] !== 'admin') {
        header("Location: $non_admin_redirect");
        exit;
    }
    return $user;
}

// ── Inisial dari username (maks 2 huruf) ──────────────────────
function initials(string $name): string
{
    $parts = explode('_', $name);
    $init  = '';
    foreach ($parts as $p) {
        $init .= strtoupper($p[0] ?? '');
        if (strlen($init) >= 2) break;
    }
    return $init ?: strtoupper(substr($name, 0, 2));
}