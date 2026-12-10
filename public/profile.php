<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = "success";

$sql = "SELECT u.name, u.email, p.phone,
               p.hearing_needs, p.communication_preference,
               p.profile_photo
        FROM users u
        LEFT JOIN user_profiles p ON u.user_id = p.user_id
        WHERE u.user_id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

/* =========================
   UPDATE PROFILE
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $phone = trim($_POST['phone'] ?? '');
    $hearing_needs = trim($_POST['hearing_needs'] ?? '');
    $communication = trim($_POST['communication_preference'] ?? '');

    if (
        strlen($phone) > 20 ||
        strlen($hearing_needs) > 255 ||
        strlen($communication) > 100
    ) {

        $message = "Please enter valid information.";
        $message_type = "danger";

    } else {

        try {

            $check = $pdo->prepare(
                "SELECT profile_id
                 FROM user_profiles
                 WHERE user_id = ?"
            );

            $check->execute([$user_id]);

            if ($check->fetch()) {

                $update = $pdo->prepare(
                    "UPDATE user_profiles
                     SET phone = ?,
                         hearing_needs = ?,
                         communication_preference = ?
                     WHERE user_id = ?"
                );

                $update->execute([
                    $phone,
                    $hearing_needs,
                    $communication,
                    $user_id
                ]);

            } else {

                $insert = $pdo->prepare(
                    "INSERT INTO user_profiles
                     (user_id, phone, hearing_needs,
                      communication_preference)
                     VALUES (?, ?, ?, ?)"
                );

                $insert->execute([
                    $user_id,
                    $phone,
                    $hearing_needs,
                    $communication
                ]);
            }

            header("Location: profile.php?updated=1");
            exit;

        } catch (PDOException $e) {

            $message = "Something went wrong. Please try again.";
            $message_type = "danger";
        }
    }
}

/* =========================
   SUCCESS MESSAGE
========================= */

if (isset($_GET['updated'])) {
    $message = "Profile updated successfully!";
}

/* =========================
   REFRESH PROFILE DATA
========================= */

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | HearEase</title>

    <!-- Load Saved Theme -->
    <script>
        (function () {
            const savedTheme =
                localStorage.getItem('hearease-theme') || 'light';

            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        /* =========================
           THEME VARIABLES
        ========================= */

        :root {

            color-scheme: light;

            --primary: #087f8c;
            --primary-dark: #075d65;
            --secondary: #e5f4f7;
            --accent: #2563eb;

            --surface: #ffffff;
            --background: #f1f7fa;

            --text: #263746;
            --muted: #64748b;

            --border: #dce7ed;

            --shadow: 0 5px 20px rgba(15, 60, 80, 0.08);
        }

        :root[data-theme="dark"] {

            color-scheme: dark;

            --primary: #20a5ad;
            --primary-dark: #8bdde0;
            --secondary: #263b4d;
            --accent: #60a5fa;

            --surface: #1e293b;
            --background: #111827;

            --text: #e5e7eb;
            --muted: #a1aab8;

            --border: #374151;

            --shadow: 0 5px 20px rgba(0, 0, 0, 0.25);
        }

        /* =========================
           GENERAL
        ========================= */

        * {
            box-sizing: border-box;
        }

        body {
            background: var(--background);
            color: var(--text);
            min-height: 100vh;
            transition: background .25s, color .25s;
        }

        /* =========================
           NAVBAR
        ========================= */

        .navbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            box-shadow: var(--shadow);
        }

        .navbar-brand {
            color: var(--primary-dark) !important;
            font-size: 23px;
            font-weight: 800;
        }

        /* =========================
           PROFILE CONTAINER
        ========================= */

        .profile-container {
            max-width: 750px;
            margin: 45px auto;
        }

        .profile-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 35px;
            box-shadow: var(--shadow);
        }

        .profile-title {
            color: var(--primary-dark);
            font-weight: 800;
        }

        .section-title {
            color: var(--primary-dark);
            font-weight: 700;
            font-size: 20px;
        }

        .profile-subtitle {
            color: var(--muted);
        }

        /* =========================
           PERSONAL INFORMATION
        ========================= */

        .info-box {
            background: var(--secondary);
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 25px;
        }

        .info-box p {
            color: var(--text);
            margin-bottom: 10px;
            overflow-wrap: anywhere;
        }

        .info-box p:last-child {
            margin-bottom: 0;
        }

        /* =========================
           FORM
        ========================= */

        .form-label {
            color: var(--text);
            font-weight: 600;
        }

        .form-control {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 11px 13px;
        }

        .form-control:focus {
            background: var(--surface);
            color: var(--text);
            border-color: var(--primary);
            box-shadow: 0 0 0 .2rem rgba(8, 127, 140, .15);
        }

        .form-control::placeholder {
            color: var(--muted);
        }

        /* =========================
           BUTTONS
        ========================= */

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
            font-weight: 600;
            padding: 11px;
            border-radius: 9px;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: #ffffff;
        }

        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
        }

        .btn-outline-secondary {
            color: var(--muted);
            border-color: var(--border);
        }

        .btn-outline-secondary:hover {
            background: var(--secondary);
            color: var(--text);
            border-color: var(--border);
        }

        /* =========================
           DARK MODE
        ========================= */

        html[data-theme="dark"] .text-muted {
            color: var(--muted) !important;
        }

        html[data-theme="dark"] .info-box {
            background: #263449;
        }

        html[data-theme="dark"] .form-control {
            background: #263449;
            color: #ffffff;
            border-color: var(--border);
        }

        html[data-theme="dark"] .form-control:focus {
            background: #263449;
            color: #ffffff;
        }

        html[data-theme="dark"] .form-control::placeholder {
            color: #a1aab8;
        }

        /* =========================
           THEME TOGGLE
        ========================= */

        .theme-toggle {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 25px;
            padding: 8px 15px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }

        .theme-toggle:hover {
            background: var(--secondary);
        }

        /* =========================
           DIVIDER
        ========================= */

        hr {
            border-color: var(--border);
            opacity: 1;
            margin: 25px 0;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 576px) {

            .profile-container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .profile-card {
                padding: 22px 18px;
            }

            .profile-title {
                font-size: 25px;
            }

            .navbar-brand {
                font-size: 20px;
            }

            .theme-toggle {
                padding: 7px 10px;
                font-size: 12px;
            }
        }

    </style>

</head>

<body>

    <!-- =========================
         NAVBAR
    ========================= -->

    <nav class="navbar">

        <div class="container">

            <a class="navbar-brand" href="dashboard.php">
                HearEase
            </a>

            <button
                type="button"
                id="themeToggle"
                class="theme-toggle"
                aria-label="Toggle dark mode"
                aria-pressed="false"
            >
                🌙 Dark Mode
            </button>

        </div>

    </nav>

    <!-- =========================
         PROFILE CONTENT
    ========================= -->

    <div class="container profile-container">

        <div class="profile-card">

            <h1 class="profile-title text-center mb-2">
                My Profile
            </h1>

            <p class="profile-subtitle text-center mb-4">
                Manage your personal and accessibility information.
            </p>

            <?php if ($message): ?>

                <div class="alert alert-<?= htmlspecialchars($message_type) ?>">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <?php if ($user): ?>

                <!-- PERSONAL INFORMATION -->

                <h3 class="section-title mb-3">
                    Personal Information
                </h3>

                <div class="info-box">

                    <p>
                        <strong>Name:</strong>
                        <?= htmlspecialchars($user['name']) ?>
                    </p>

                    <p>
                        <strong>Email:</strong>
                        <?= htmlspecialchars($user['email']) ?>
                    </p>

                </div>

                <hr>

                <!-- ACCESSIBILITY INFORMATION -->

                <h3 class="section-title mb-3">
                    Edit Accessibility Information
                </h3>

                <form method="POST">

                    <div class="mb-3">

                        <label class="form-label">
                            Phone
                        </label>

                        <input
                            type="text"
                            name="phone"
                            class="form-control"
                            maxlength="20"
                            placeholder="Enter your phone number"
                            value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                        >

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Hearing Needs
                        </label>

                        <input
                            type="text"
                            name="hearing_needs"
                            class="form-control"
                            maxlength="255"
                            placeholder="Enter your hearing needs"
                            value="<?= htmlspecialchars($user['hearing_needs'] ?? '') ?>"
                        >

                    </div>

                    <div class="mb-4">

                        <label class="form-label">
                            Communication Preference
                        </label>

                        <input
                            type="text"
                            name="communication_preference"
                            class="form-control"
                            maxlength="100"
                            placeholder="Enter your communication preference"
                            value="<?= htmlspecialchars($user['communication_preference'] ?? '') ?>"
                        >

                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Update Profile
                    </button>

                </form>

            <?php else: ?>

                <div class="alert alert-warning">
                    User profile not found.
                </div>

            <?php endif; ?>

            <!-- NAVIGATION BUTTONS -->

            <div class="mt-4 d-flex flex-wrap gap-2">

                <a href="change_password.php"
                   class="btn btn-outline-primary">
                    Change Password
                </a>

                <a href="../index.php"
                   class="btn btn-outline-secondary">
                    Back to Home
                </a>

            </div>

        </div>

    </div>

    <!-- =========================
         JAVASCRIPT
    ========================= -->

    <script>

        const themeToggle = document.getElementById('themeToggle');

        function applyTheme(theme) {

            document.documentElement.setAttribute('data-theme', theme);

            localStorage.setItem('hearease-theme', theme);

            if (theme === 'dark') {

                themeToggle.innerHTML = '☀️ Light Mode';

                themeToggle.setAttribute('aria-pressed', 'true');

            } else {

                themeToggle.innerHTML = '🌙 Dark Mode';

                themeToggle.setAttribute('aria-pressed', 'false');

            }
        }

        // Load saved theme

        const savedTheme =
            localStorage.getItem('hearease-theme') || 'light';

        applyTheme(savedTheme);

        // Toggle theme

        themeToggle.addEventListener('click', function () {

            const currentTheme =
                document.documentElement.getAttribute('data-theme');

            const newTheme =
                currentTheme === 'dark' ? 'light' : 'dark';

            applyTheme(newTheme);

        });

    </script>

</body>
</html>