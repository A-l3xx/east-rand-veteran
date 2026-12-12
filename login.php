<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$loginError = portal_flash('login_error');
$loginNotice = portal_flash('login_notice');
$loginDatabaseIssue = (bool) ($_SESSION['login_database_issue'] ?? false);
unset($_SESSION['login_database_issue']);
$loginIdentifier = (string) ($_SESSION['login_identifier'] ?? $_SESSION['login_email'] ?? '');
unset($_SESSION['login_identifier'], $_SESSION['login_email']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f2f5f8">
    <meta name="description" content="Secure East Rand Veteran member portal login.">
    <title>Sign In | <?= htmlspecialchars(APP_NAME); ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/auth-v52.css')); ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(erv_asset('css/auth-responsive.css')); ?>">
</head>
<body class="auth-body">
<main class="auth-shell">
    <a class="auth-back" href="<?= BASE_URL; ?>/index.php" aria-label="Back to East Rand Veteran website">← Back to club website</a>

    <section class="auth-card" aria-labelledby="loginTitle">
        <div class="auth-card-inner">
            <div class="auth-brand">
                <div class="auth-brand-logo">
                    <img src="<?= htmlspecialchars(erv_asset('images/logo.png')); ?>" alt="East Rand Veteran Football Club crest">
                </div>
                <span class="auth-brand-name"><span class="auth-brand-east">East Rand</span> <span class="auth-brand-veteran">Veteran</span> FC</span>
            </div>

            <header class="auth-heading">
                <h1 id="loginTitle">Sign in to the Club Portal</h1>
                <p>Sign in with the email and password you created when joining.</p>
            </header>

            <?php if ($loginError): ?>
                <div class="auth-alert auth-alert--error" role="alert">
                    <strong>Sign in failed</strong>
                    <span><?= htmlspecialchars($loginError); ?></span>
                    <?php if ($loginDatabaseIssue && APP_ENV !== 'production'): ?>
                        <a class="auth-repair-link" href="<?= BASE_URL; ?>/setup.php">Open database setup &amp; repair</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($loginNotice): ?>
                <div class="auth-alert auth-alert--success" role="status">
                    <span><?= htmlspecialchars($loginNotice); ?></span>
                </div>
            <?php endif; ?>

            <form class="auth-form" action="<?= BASE_URL; ?>/auth/login-process.php" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()); ?>">

                <div class="auth-field">
                    <label for="loginIdentifier">Email address or username <span class="required">*</span></label>
                    <input
                        class="auth-input"
                        id="loginIdentifier"
                        name="identifier"
                        type="text"
                        autocomplete="username"
                        value="<?= htmlspecialchars($loginIdentifier); ?>"
                        placeholder="name@example.com or username"
                        required
                    >
                </div>

                <div class="auth-field">
                    <div class="auth-label-row">
                        <label for="loginPassword">Password <span class="required">*</span></label>
                        <button class="auth-link-button" type="button" id="forgotPasswordButton">Forgot password?</button>
                    </div>
                    <div class="auth-input-wrap">
                        <input
                            class="auth-input"
                            id="loginPassword"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            required
                        >
                        <button class="auth-password-toggle" type="button" id="passwordToggle" aria-label="Show password">Show</button>
                    </div>
                </div>

                <label class="auth-check">
                    <input type="checkbox" name="remember_me" value="1">
                    <span>Keep me signed in on this device.</span>
                </label>

                <button class="auth-submit" type="submit">Sign in</button>
            </form>

            <div class="auth-divider">New to East Rand Veteran?</div>

            <div class="auth-secondary">
                <p>Create your account and submit your membership application in one step.</p>
                <a class="auth-secondary-link" href="<?= BASE_URL; ?>/join.php">Create account</a>
            </div>

            <div class="auth-security">
                <span class="auth-security-icon">✓</span>
                <span>Portal access is restricted to approved club accounts. Passwords are stored securely and are never shown in the portal.</span>
            </div>
        </div>
    </section>
</main>

<div class="auth-modal" id="forgotPasswordModal" hidden role="dialog" aria-modal="true" aria-labelledby="forgotPasswordTitle">
    <div class="auth-modal-backdrop" data-close-modal></div>
    <div class="auth-modal-card">
        <button class="auth-modal-close" type="button" data-close-modal aria-label="Close">×</button>
        <h2 id="forgotPasswordTitle">Password recovery</h2>
        <p>Automated recovery requires the club's outbound email service. Until it is configured, contact a club administrator to reset an approved account securely.</p>
        <div class="auth-field">
            <label for="recoveryEmail">Registered email address</label>
            <input class="auth-input" id="recoveryEmail" type="email" placeholder="name@example.com">
        </div>
    </div>
</div>

<script>
(() => {
    const password = document.getElementById('loginPassword');
    const toggle = document.getElementById('passwordToggle');
    toggle?.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.textContent = show ? 'Hide' : 'Show';
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });

    const modal = document.getElementById('forgotPasswordModal');
    const open = document.getElementById('forgotPasswordButton');
    const close = () => { modal.hidden = true; };
    open?.addEventListener('click', () => { modal.hidden = false; });
    modal?.querySelectorAll('[data-close-modal]').forEach(el => el.addEventListener('click', close));
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !modal.hidden) close(); });
})();
</script>
</body>
</html>
