<?php

require_once __DIR__ . '/../config/app.php';

require_login();

// Administrator only
if ((current_user()['role'] ?? '') !== 'Administrator') {
    http_response_code(403);
    exit('Administrator access required.');
}

$pageTitle  = 'User Management';
$activePage = 'users';

const UM_ROLES = ['Administrator', 'Dispatcher', 'Engineer', 'Inspector'];
const UM_PASSWORD_RULE = 'Password must contain at least 8 characters, one uppercase letter, one lowercase letter, one number and one special character.';

// Local helper (kept in this file so no other file needs to change)
function um_strong_password(string $p): bool
{
    return strlen($p) >= 8
        && preg_match('/[A-Z]/', $p)
        && preg_match('/[a-z]/', $p)
        && preg_match('/[0-9]/', $p)
        && preg_match('/[^A-Za-z0-9]/', $p);
}

function um_duplicate(PDOException $ex): bool
{
    return (int) ($ex->errorInfo[1] ?? 0) === 1062;
}

$meId   = (int) (current_user()['id'] ?? 0);
$errors = [];
$form   = ['full_name' => '', 'username' => '', 'email' => '', 'role' => 'Inspector'];
$editId = (int) ($_GET['edit'] ?? 0);


/* ================= HANDLE POST ================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mode     = $_POST['mode'] ?? '';
    $targetId = (int) ($_POST['id'] ?? 0);

    // ---- Create / Update ----
    if ($mode === 'create' || $mode === 'update') {

        foreach ($form as $k => $_) {
            $form[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        $password = (string) ($_POST['password'] ?? '');

        if ($form['full_name'] === '' || mb_strlen($form['full_name']) > 100) {
            $errors[] = 'Full name is required (maximum 100 characters).';
        }
        if ($form['email'] !== '' &&
            (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 120)) {
            $errors[] = 'Enter a valid email address (maximum 120 characters).';
        }
        if (!in_array($form['role'], UM_ROLES, true)) {
            $errors[] = 'Invalid role selected.';
        }

        if ($mode === 'create') {
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $form['username'])) {
                $errors[] = 'Username must be 3–50 characters: letters, numbers, dot, underscore or hyphen only.';
            }
            if (!um_strong_password($password)) {
                $errors[] = UM_PASSWORD_RULE;
            }
        } else {
            $editId = $targetId;
            if ($targetId === $meId && $form['role'] !== 'Administrator') {
                $errors[] = 'You cannot remove your own Administrator role.';
            }
        }

        if (!$errors) {
            try {
                if ($mode === 'create') {
                    $pdo->prepare(
                        "INSERT INTO users (full_name, username, email, password_hash, role)
                         VALUES (?, ?, ?, ?, ?)"
                    )->execute([
                        $form['full_name'],
                        $form['username'],
                        $form['email'] !== '' ? $form['email'] : null,   // NULL so UNIQUE works with blank emails
                        password_hash($password, PASSWORD_DEFAULT),
                        $form['role'],
                    ]);
                    log_event($pdo, 'User create', "Created user {$form['username']} ({$form['role']})");
                    $_SESSION['um_flash'] = "Account '{$form['username']}' created.";
                } else {
                    $pdo->prepare(
                        "UPDATE users SET full_name = ?, email = ?, role = ? WHERE id = ?"
                    )->execute([
                        $form['full_name'],
                        $form['email'] !== '' ? $form['email'] : null,
                        $form['role'],
                        $targetId,
                    ]);
                    log_event($pdo, 'User update', "Updated user ID {$targetId} (role: {$form['role']})");
                    $_SESSION['um_flash'] = 'User details updated.';
                }
                header('Location: index.php');
                exit;
            } catch (PDOException $ex) {
                $errors[] = um_duplicate($ex)
                    ? 'That username or email is already in use.'
                    : 'Could not save the account. Please try again.';
                error_log('users/index: ' . $ex->getMessage());
            }
        }
    }

    // ---- Activate / Deactivate ----
    elseif ($mode === 'toggle_status') {
        if ($targetId === $meId) {
            $errors[] = 'You cannot deactivate your own account.';
        } else {
            $st = $pdo->prepare("SELECT username, status FROM users WHERE id = ?");
            $st->execute([$targetId]);
            $row = $st->fetch();
            if (!$row) {
                $errors[] = 'User not found.';
            } else {
                $new = $row['status'] === 'Active' ? 'Inactive' : 'Active';
                $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$new, $targetId]);
                log_event($pdo, 'User status', "User {$row['username']} set to {$new}");
                $_SESSION['um_flash'] = "User '{$row['username']}' is now {$new}.";
                header('Location: index.php');
                exit;
            }
        }
    }

    // ---- Reset password ----
    elseif ($mode === 'reset_password') {
        $newPass = (string) ($_POST['new_password'] ?? '');
        $st = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $st->execute([$targetId]);
        $row = $st->fetch();
        if (!$row) {
            $errors[] = 'User not found.';
        } elseif (!um_strong_password($newPass)) {
            $errors[] = UM_PASSWORD_RULE;
        } else {
            $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $targetId]);
            log_event($pdo, 'Password reset', "Administrator reset password for {$row['username']}");
            $_SESSION['um_flash'] = "Password for '{$row['username']}' has been reset.";
            header('Location: index.php');
            exit;
        }
    }

    else {
        $errors[] = 'Invalid action.';
    }
}


/* ================= LOAD DATA ================= */

// Record being edited
$editing = null;
if ($editId > 0) {
    $st = $pdo->prepare("SELECT id, full_name, username, email, role FROM users WHERE id = ?");
    $st->execute([$editId]);
    $editing = $st->fetch() ?: null;
    if ($editing && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $form = [
            'full_name' => $editing['full_name'],
            'username'  => $editing['username'],
            'email'     => (string) ($editing['email'] ?? ''),
            'role'      => $editing['role'],
        ];
    }
}

$rows = $pdo->query(
    "SELECT id, full_name, username, email, role, status, created_at
     FROM users
     ORDER BY id"
)->fetchAll();

$flash = $_SESSION['um_flash'] ?? '';
unset($_SESSION['um_flash']);

require __DIR__ . '/../includes/header.php';
?>

<div class="page-intro">
    <div>
        <h2>System Users</h2>
        <p>Create staff accounts and assign access roles.</p>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert success" role="status"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert error" role="alert">
        <?php foreach ($errors as $msg): ?>
            <div><?= e($msg) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>


<!-- Add / Edit User -->
<section class="card">

    <h3 class="section-title"><?= $editing ? 'Edit User' : 'Add User' ?></h3>

    <form method="post" class="form-grid" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="mode" value="<?= $editing ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

        <div class="field">
            <label for="um_full_name">FULL NAME</label>
            <input id="um_full_name" type="text" name="full_name" maxlength="100" required
                   value="<?= e($form['full_name']) ?>">
        </div>

        <div class="field">
            <label for="um_username">USERNAME</label>
            <input id="um_username" type="text" name="username" maxlength="50" required
                   pattern="[A-Za-z0-9._\-]{3,50}"
                   value="<?= e($form['username']) ?>"
                   <?= $editing ? 'readonly' : '' ?>>
            <p class="hint">
                <?= $editing
                    ? 'Username cannot be changed.'
                    : '3–50 characters: letters, numbers, . _ - only.' ?>
            </p>
        </div>

        <div class="field">
            <label for="um_email">EMAIL (OPTIONAL)</label>
            <input id="um_email" type="email" name="email" maxlength="120"
                   value="<?= e($form['email']) ?>">
        </div>

        <?php if (!$editing): ?>
            <div class="field">
                <label for="um_password">INITIAL PASSWORD</label>
                <div style="position:relative;display:flex;align-items:center">
                    <input id="um_password" type="password" name="password" minlength="8" required
                           autocomplete="new-password" placeholder="Enter a strong password"
                           style="padding-right:42px">
                    <button type="button" class="rc-pass-toggle" id="umTogglePass"
                            aria-label="Show or hide password" title="Show password">
                        <svg id="umEyeIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                <p class="hint">Min. 8 characters with uppercase, lowercase, number and symbol.</p>
            </div>
        <?php endif; ?>

        <div class="field">
            <label for="um_role">ROLE</label>
            <select id="um_role" name="role">
                <?php foreach (UM_ROLES as $r): ?>
                    <option value="<?= e($r) ?>" <?= $form['role'] === $r ? 'selected' : '' ?>>
                        <?= e($r) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="hint">
                Administrator: full access · Dispatcher / Engineer: manage records ·
                Inspector: view and log asset inspections.
            </p>
        </div>

        <div class="field full form-actions">
            <button type="submit" class="btn btn-primary">
                <?= $editing ? 'Save Changes' : 'Create Account' ?>
            </button>
            <?php if ($editing): ?>
                <a class="btn btn-light" href="index.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>

</section>


<!-- Registered Users -->
<section class="card">

    <h3 class="section-title">Registered Users (<?= count($rows) ?>)</h3>

    <div class="toolbar">
        <input class="search" id="umSearch" type="search" placeholder="Search name, username, email, role...">
    </div>

    <div class="table-wrap">
        <table id="umTable">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <?php $isSelf = ((int) $r['id'] === $meId); ?>
                <tr>
                    <td><?= e($r['full_name']) ?><?= $isSelf ? ' <span class="badge">You</span>' : '' ?></td>
                    <td><?= e($r['username']) ?></td>
                    <td><?= e($r['email'] ?: '—') ?></td>
                    <td><span class="badge badge-blue"><?= e($r['role']) ?></span></td>
                    <td>
                        <span class="badge <?= $r['status'] === 'Active' ? 'badge-green' : 'badge-red' ?>">
                            <?= e($r['status']) ?>
                        </span>
                    </td>
                    <td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
                    <td>
                        <a class="btn btn-light" href="?edit=<?= (int) $r['id'] ?>">Edit</a>

                        <?php if (!$isSelf): ?>
                            <form method="post" style="display:inline"
                                  onsubmit="return confirm('<?= $r['status'] === 'Active' ? 'Deactivate' : 'Reactivate' ?> this user?')">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="mode" value="toggle_status">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button class="btn <?= $r['status'] === 'Active' ? 'btn-danger' : 'btn-primary' ?>">
                                    <?= $r['status'] === 'Active' ? 'Deactivate' : 'Reactivate' ?>
                                </button>
                            </form>
                        <?php endif; ?>

                        <details style="margin-top:6px">
                            <summary style="cursor:pointer;font-size:11px;color:var(--muted)">Reset password</summary>
                            <form method="post" style="display:flex;gap:6px;margin-top:6px"
                                  onsubmit="return confirm('Reset password for this user?')">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="mode" value="reset_password">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <input type="password" name="new_password" minlength="8" required
                                       autocomplete="new-password" placeholder="New password"
                                       style="min-width:140px;border:1px solid #dce4eb;border-radius:8px;padding:8px 10px;font:12px 'DM Sans'">
                                <button class="btn btn-light">Reset</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$rows): ?>
                <tr><td colspan="7" class="empty">No users registered yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</section>

<script>
(function () {
    // Search filter
    var search = document.getElementById('umSearch');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.toLowerCase();
            document.querySelectorAll('#umTable tbody tr').forEach(function (row) {
                row.hidden = !row.innerText.toLowerCase().includes(q);
            });
        });
    }

    // Show / hide password
    var toggle = document.getElementById('umTogglePass');
    var pass   = document.getElementById('um_password');
    var eye    = document.getElementById('umEyeIcon');
    if (toggle && pass && eye) {
        toggle.addEventListener('click', function () {
            var hidden = pass.type === 'password';
            pass.type = hidden ? 'text' : 'password';
            toggle.title = hidden ? 'Hide password' : 'Show password';
            eye.innerHTML = hidden
                ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>'
                : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
        });
    }
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
