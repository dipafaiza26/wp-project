<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$message = "";
$messageType = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT password_hash FROM users WHERE user_id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current_password, $user['password_hash'])) {

        $message = "Current password is incorrect.";
        $messageType = "danger";

    } elseif (strlen($new_password) < 8) {

        $message = "New password must be at least 8 characters.";
        $messageType = "danger";

    } elseif ($new_password !== $confirm_password) {

        $message = "New passwords do not match.";
        $messageType = "danger";

    } elseif ($current_password === $new_password) {

        $message = "New password must be different from your current password.";
        $messageType = "warning";

    } else {

        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $update = $pdo->prepare(
            "UPDATE users SET password_hash = ? WHERE user_id = ?"
        );

        $update->execute([
            $new_hash,
            $_SESSION['user_id']
        ]);

        $message = "Password changed successfully!";
        $messageType = "success";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password | HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>

        :root {
            --primary: #087f8c;
            --primary-dark: #06636d;
            --background: #f3f8fa;
            --surface: #ffffff;
            --text: #18343b;
            --muted: #71858b;
            --border: #e1ebee;
            --shadow: 0 8px 25px rgba(20, 70, 80, 0.08);
        }

        [data-theme="dark"] {
            --primary: #27b8c4;
            --primary-dark: #1596a2;
            --background: #101d23;
            --surface: #1b2b33;
            --text: #e7f1f3;
            --muted: #a5b8bd;
            --border: #34474f;
            --shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: var(--background);
            color: var(--text);
            font-family: Arial, sans-serif;
            transition: background .2s, color .2s;
        }

        .navbar {
            background: var(--primary-dark);
            padding: 15px 0;
        }

        .navbar-brand {
            font-size: 22px;
            font-weight: 700;
        }

        .theme-btn {
            border: 1px solid rgba(255,255,255,.6);
            color: white;
            background: transparent;
            border-radius: 8px;
            padding: 7px 12px;
        }

        .theme-btn:hover {
            background: rgba(255,255,255,.15);
            color: white;
        }

        .main-container {
            min-height: calc(100vh - 75px);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 35px 15px;
        }

        .password-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 35px;
            width: 100%;
            max-width: 500px;
            box-shadow: var(--shadow);
        }

        .password-icon {
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            border-radius: 17px;
            background: rgba(8,127,140,.12);
            color: var(--primary);
            font-size: 30px;
        }

        .password-card h2 {
            font-weight: 700;
        }

        .description {
            color: var(--muted);
        }

        .form-label {
            color: var(--text);
            font-weight: 600;
        }

        .form-control {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            padding: 11px 13px;
            border-radius: 9px;
        }

        .form-control:focus {
            background: var(--surface);
            color: var(--text);
            border-color: var(--primary);
            box-shadow: 0 0 0 .2rem rgba(8,127,140,.12);
        }

        .form-control::placeholder {
            color: var(--muted);
        }

        .input-group-text {
            background: var(--surface);
            color: var(--muted);
            border-color: var(--border);
        }

        .form-check-label {
            color: var(--muted);
        }

        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .btn-theme {
            background: var(--primary);
            color: white;
            border: none;
            padding: 11px;
            border-radius: 9px;
            font-weight: 600;
        }

        .btn-theme:hover {
            background: var(--primary-dark);
            color: white;
        }

        .btn-back {
            border: 1px solid var(--border);
            color: var(--text);
            padding: 10px;
            border-radius: 9px;
        }

        .btn-back:hover {
            background: var(--background);
            color: var(--primary);
        }

        .password-hint {
            font-size: 13px;
            color: var(--muted);
        }

        [data-theme="dark"] .alert {
            color: var(--text);
        }

        @media (max-width: 576px) {
            .password-card {
                padding: 25px 20px;
            }
        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark">

    <div class="container">

        <a href="dashboard.php" class="navbar-brand text-white text-decoration-none">
            <i class="bi bi-ear me-2"></i>HearEase
        </a>

        <div class="d-flex align-items-center gap-2">

            <button class="theme-btn" id="themeToggle"
                    type="button" aria-label="Toggle dark mode">
                <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
            </button>

            <a href="profile.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-person-circle"></i> Profile
            </a>

        </div>

    </div>

</nav>

<main class="main-container">

    <div class="password-card">

        <div class="password-icon">
            <i class="bi bi-shield-lock"></i>
        </div>

        <h2 class="text-center mb-2">
            Change Password
        </h2>

        <p class="text-center description mb-4">
            Update your account password securely.
        </p>

        <?php if ($message): ?>

            <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show">

                <i class="bi bi-info-circle me-2"></i>

                <?php echo htmlspecialchars($message); ?>

                <button type="button" class="btn-close"
                        data-bs-dismiss="alert"></button>

            </div>

        <?php endif; ?>

        <form method="POST">

            <!-- Current Password -->
            <div class="mb-3">

                <label class="form-label" for="current_password">
                    Current Password
                </label>

                <div class="input-group">

                    <input type="password"
                           name="current_password"
                           id="current_password"
                           class="form-control"
                           placeholder="Enter current password"
                           required>

                    <button class="btn btn-outline-secondary password-toggle"
                            type="button"
                            data-target="current_password"
                            aria-label="Show current password">

                        <i class="bi bi-eye"></i>

                    </button>

                </div>

            </div>

            <!-- New Password -->
            <div class="mb-3">

                <label class="form-label" for="new_password">
                    New Password
                </label>

                <div class="input-group">

                    <input type="password"
                           name="new_password"
                           id="new_password"
                           class="form-control"
                           placeholder="Enter new password"
                           minlength="8"
                           required>

                    <button class="btn btn-outline-secondary password-toggle"
                            type="button"
                            data-target="new_password"
                            aria-label="Show new password">

                        <i class="bi bi-eye"></i>

                    </button>

                </div>

                <div class="password-hint mt-1">
                    <i class="bi bi-info-circle me-1"></i>
                    Password must contain at least 8 characters.
                </div>

            </div>

            <!-- Confirm Password -->
            <div class="mb-3">

                <label class="form-label" for="confirm_password">
                    Confirm New Password
                </label>

                <div class="input-group">

                    <input type="password"
                           name="confirm_password"
                           id="confirm_password"
                           class="form-control"
                           placeholder="Confirm new password"
                           minlength="8"
                           required>

                    <button class="btn btn-outline-secondary password-toggle"
                            type="button"
                            data-target="confirm_password"
                            aria-label="Show confirm password">

                        <i class="bi bi-eye"></i>

                    </button>

                </div>

            </div>

            <div class="form-check mb-4">

                <input class="form-check-input"
                       type="checkbox"
                       id="showPassword">

                <label class="form-check-label" for="showPassword">
                    Show all passwords
                </label>

            </div>

            <button type="submit" class="btn btn-theme w-100">

                <i class="bi bi-shield-check me-2"></i>
                Change Password

            </button>

        </form>

        <div class="mt-4">

            <a href="profile.php" class="btn btn-back w-100">
                <i class="bi bi-arrow-left me-2"></i>
                Back to Profile
            </a>

        </div>

    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

    // Individual password visibility
    document.querySelectorAll('.password-toggle').forEach(function(button) {

        button.addEventListener('click', function() {

            const targetId = this.dataset.target;
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'bi bi-eye';
            }

            updateShowAllCheckbox();

        });

    });

    // Show all passwords
    const showPassword = document.getElementById('showPassword');

    showPassword.addEventListener('change', function() {

        const fields = [
            'current_password',
            'new_password',
            'confirm_password'
        ];

        fields.forEach(function(id) {

            const input = document.getElementById(id);
            const button = document.querySelector(
                '[data-target="' + id + '"]'
            );

            const icon = button.querySelector('i');

            input.type = showPassword.checked ? 'text' : 'password';

            icon.className = showPassword.checked
                ? 'bi bi-eye-slash'
                : 'bi bi-eye';

        });

    });

    function updateShowAllCheckbox() {

        const fields = [
            'current_password',
            'new_password',
            'confirm_password'
        ];

        showPassword.checked = fields.every(function(id) {
            return document.getElementById(id).type === 'text';
        });

    }

    // Dark Mode
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');

    function applyTheme(theme) {

        document.documentElement.setAttribute('data-theme', theme);

        themeIcon.className = theme === 'dark'
            ? 'bi bi-sun-fill'
            : 'bi bi-moon-stars-fill';

    }

    const savedTheme = localStorage.getItem('hearease-theme') || 'light';

    applyTheme(savedTheme);

    themeToggle.addEventListener('click', function() {

        const currentTheme =
            document.documentElement.getAttribute('data-theme');

        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

        localStorage.setItem('hearease-theme', newTheme);

        applyTheme(newTheme);

    });

</script>

</body>
</html>