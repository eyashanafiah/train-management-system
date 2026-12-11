<?php

require_once __DIR__ . '/config/app.php';


// Redirect users who are already logged in
if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}


// Initialize error message and sticky username
$error = '';
$username = '';


// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';


    // Find active user account
    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE username = ?
        AND status = 'Active'
        LIMIT 1
    ");

    $stmt->execute([$username]);

    $user = $stmt->fetch();


    // Verify username and password
    if ($user && password_verify($password, $user['password_hash'])) {

        // Regenerate session ID for security
        session_regenerate_id(true);


        // Store user information in session
        $_SESSION['user'] = [
            'id'        => $user['id'],
            'full_name' => $user['full_name'],
            'username'  => $user['username'],
            'role'      => $user['role']
        ];


        // Record login activity
        log_event(
            $pdo,
            'Login',
            'User ' . $username . ' signed in.'
        );


        // Redirect to dashboard
        header('Location: dashboard.php');
        exit;

    } else {

        // Display login error
        $error = 'Username or password is incorrect.';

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

            <form class="login-box rc-login-box" method="post" autocomplete="on">

                <span class="eyebrow">
                    RAILWAY OPERATIONS PLATFORM
                </span>


                <h2>
                    Welcome back
                </h2>

                <p>
                    Sign in to access the RAILCONTROL workspace.
                </p>


                <!-- Login Error Message -->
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
                            autocomplete="username"
                            placeholder="Enter your username"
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
                        >
                        <button
                            type="button"
                            class="rc-pass-toggle"
                            id="rcTogglePass"
                            aria-label="Show or hide password"
                            title="Show password"
                        >
                            <svg id="rcEyeIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>

                </div>


                <!-- Theme-Matched Sign In Button -->
                <button type="submit" class="rc-login-submit">
                    Sign in to workspace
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