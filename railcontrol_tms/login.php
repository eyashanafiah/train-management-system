<?php

require_once __DIR__ . '/config/app.php';


// Redirect users who are already logged in
if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}


// ================= BRUTE-FORCE RATE LIMITING CONFIG =================
$maxAttempts    = 5;    // Maximum consecutive failed attempts allowed
$lockoutSeconds = 30;  // 30 seconds cooldown lockout (300 seconds)

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_lockout_until'] = 0;
}

$error    = '';
$username = '';
$now      = time();
$isLocked = ($_SESSION['login_lockout_until'] > $now);


// Pre-computed dummy bcrypt hash to prevent timing-based username enumeration
$dummyHash = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';


// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

    // 1. Check Brute-Force Lockout Status
    if ($isLocked) {
        $remaining = $_SESSION['login_lockout_until'] - $now;
        $mins = ceil($remaining / 60);
        $error = "Too many failed attempts. Sign-in is locked for {$mins} minute(s).";
    }
    // 2. Verify Anti-CSRF Synchronizer Token (from config/app.php)
    elseif (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid or expired security token. Please refresh and try again.';
        log_event($pdo, 'Security Alert', "CSRF token validation failed from IP {$clientIp}.");
    }
    // 3. Input Validation
    elseif ($username === '' || $password === '' || strlen($username) > 100) {
        $error = 'Please enter a valid username and password.';
    }
    // 4. Authenticate Credentials (Prepared Statement + Timing-Safe Verification)
    else {
        $stmt = $pdo->prepare("
            SELECT *
            FROM users
            WHERE username = ?
            AND status = 'Active'
            LIMIT 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Always execute password_verify() even if user does not exist (prevents timing attack)
        $hashToCheck   = $user ? $user['password_hash'] : $dummyHash;
        $passwordValid = password_verify($password, $hashToCheck);

        if ($user && $passwordValid) {

            // Reset brute-force counters on valid login
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_lockout_until'] = 0;

            // Regenerate session ID & rotate CSRF token (prevents Session Fixation)
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);

            // Store authenticated operator profile in session
            $_SESSION['user'] = [
                'id'        => $user['id'],
                'full_name' => $user['full_name'],
                'username'  => $user['username'],
                'role'      => $user['role']
            ];

            // Record successful authentication in dispatch_logs
            log_event(
                $pdo,
                'Login',
                "User {$username} signed in from IP {$clientIp}."
            );

            header('Location: dashboard.php');
            exit;

        } else {

            // Increment failed login counter
            $_SESSION['login_attempts']++;

            if ($_SESSION['login_attempts'] >= $maxAttempts) {
                $_SESSION['login_lockout_until'] = $now + $lockoutSeconds;
                $isLocked = true;
                $error = 'Maximum login attempts exceeded. Sign-in locked for 5 minutes.';

                log_event(
                    $pdo,
                    'Security Lockout',
                    "Brute-force threshold reached for username '{$username}' from IP {$clientIp}."
                );
            } else {
                $attemptsLeft = $maxAttempts - $_SESSION['login_attempts'];
                $error = "Username or password is incorrect. ({$attemptsLeft} attempt(s) remaining)";

                log_event(
                    $pdo,
                    'Failed Login',
                    "Failed sign-in attempt for username '{$username}' from IP {$clientIp}."
                );
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign In | RAILCONTROL</title>

    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">

</head>

<body>

    <div class="login-page">


        <!-- Left Branding Section -->
        <section class="login-art">

            <div class="brand">

                <span class="brand-mark">
                    R
                </span>

                <span>
                    RAIL<span class="brand-light">CONTROL</span>

                    <small>
                        OPERATIONS PLATFORM
                    </small>
                </span>

            </div>


            <h1>
                One network.<br>
                One control centre.
            </h1>

            <p>
                Coordinate railway operations, manage train schedules
                and keep every journey moving with confidence.
            </p>

        </section>


        <!-- Right Login Form Section -->
        <section class="login-panel rc-login-panel">

            <div class="rc-login-nav-back">
                <a href="index.php">&larr; Back to Home</a>
            </div>

            <form class="login-box rc-login-box" method="post" autocomplete="off">

                <!-- Anti-CSRF Synchronizer Token -->
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <span class="eyebrow">
                    RAILWAY OPERATIONS PLATFORM
                </span>


                <h2>
                    Welcome back
                </h2>

                <p>
                    Sign in to access the RAILCONTROL workspace.
                </p>


                <!-- Login / Security Error Message -->
                <?php if ($error): ?>

                    <div class="alert">
                        <?= e($error) ?>
                    </div>

                <?php endif; ?>


                <!-- Username Field -->
                <div class="field rc-login-field">

                    <label for="rcUsername">USERNAME</label>

                    <div class="rc-input-wrap">
                        <span class="rc-input-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </span>
                        <input
                            id="rcUsername"
                            type="text"
                            name="username"
                            value="<?= e($username) ?>"
                            required
                            maxlength="100"
                            autocomplete="username"
                            placeholder="Enter your username"
                            <?= $isLocked ? 'disabled' : '' ?>
                        >
                    </div>

                </div>


                <!-- Password Field with Eye Toggle -->
                <div class="field rc-login-field">

                    <label for="rcPassword">PASSWORD</label>

                    <div class="rc-input-wrap">
                        <span class="rc-input-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                        </span>
                        <input
                            id="rcPassword"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            <?= $isLocked ? 'disabled' : '' ?>
                        >
                        <button
                            type="button"
                            class="rc-pass-toggle"
                            id="rcTogglePass"
                            aria-label="Show or hide password"
                            title="Show password"
                            <?= $isLocked ? 'disabled' : '' ?>
                        >
                            <svg id="rcEyeIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>

                </div>


                <!-- Theme-Matched Sign In Button -->
                <button type="submit" class="rc-login-submit" <?= $isLocked ? 'disabled' : '' ?>>
                    <?= $isLocked ? 'Sign-in Temporarily Locked' : 'Sign in to workspace &rarr;' ?>
                </button>

            </form>

        </section>

    </div>

    <script>
    (function () {
        const toggleBtn = document.getElementById('rcTogglePass');
        const passInput = document.getElementById('rcPassword');
        const eyeIcon   = document.getElementById('rcEyeIcon');
        if (!toggleBtn || !passInput || !eyeIcon) return;

        toggleBtn.addEventListener('click', function () {
            const isHidden = passInput.type === 'password';
            passInput.type = isHidden ? 'text' : 'password';
            toggleBtn.title = isHidden ? 'Hide password' : 'Show password';
            eyeIcon.innerHTML = isHidden
                ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>'
                : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
        });
    })();
    </script>

</body>

</html>