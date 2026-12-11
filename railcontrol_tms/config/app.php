<?php

// ================= SECURITY HARDENING (OWASP BEST PRACTICES) =================

// 1. Secure Session Cookie Configuration & Start
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
               || (($_SERVER['SERVER_PORT'] ?? 80) == 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,          // Expire session cookie when browser closes
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,   // Automatically enabled when served over HTTPS
        'httponly' => true,       // Block JavaScript access (XSS session theft protection)
        'samesite' => 'Lax',      // Protect against Cross-Site Request Forgery (CSRF)
    ]);

    session_start();
}

// 2. HTTP Security Response Headers
if (!headers_sent()) {
    header('X-Frame-Options: DENY');                            // Prevent Clickjacking
    header('X-Content-Type-Options: nosniff');                  // Prevent MIME-type sniffing
    header('Referrer-Policy: strict-origin-when-cross-origin');   // Restrict referrer leakage
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

// Set Malaysia timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Connect to database
require_once __DIR__ . '/database.php';


// ================= SECURITY & ACCESS HELPERS =================

// Generate per-session Anti-CSRF Synchronizer Token
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}


// Constant-time CSRF Token Verification (prevents timing attacks)
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}


// Escape HTML characters to prevent XSS
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// Check if user is logged in
function require_login(): void
{
    if (empty($_SESSION['user'])) {
        header('Location: /railcontrol_tms/login.php');
        exit;
    }
}


// Get current logged-in user
function current_user(): array
{
    return $_SESSION['user'] ?? [];
}


// Check permission to manage records (RBAC)
function can_manage(): bool
{
    return in_array(
        current_user()['role'] ?? '',
        [
            'Administrator',
            'Dispatcher',
            'Engineer'
        ],
        true
    );
}


// Record system & security activity in dispatch_logs
function log_event(
    PDO $pdo,
    string $type,
    string $description
): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO dispatch_logs
            (user_id, event_type, description)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([
        current_user()['id'] ?? null,
        $type,
        $description
    ]);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && basename($_SERVER['SCRIPT_NAME']) !== 'login.php') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? ($_POST['csrf'] ?? null))) {
        http_response_code(403);
        exit('Invalid or expired security token. Go back, reload the page and try again.');
    }
}
