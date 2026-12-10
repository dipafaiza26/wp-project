<?php

session_start();

if (!isset($_SESSION['user_id']) ||
    strtolower(trim($_SESSION['role'] ?? '')) !== 'admin') {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$users = [];
$error = "";

try {

    $sql = "SELECT user_id, name, email, role, created_at
            FROM users
            WHERE role IN ('user', 'family')
            ORDER BY user_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Unable to load users.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Users - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        :root {
            --primary: #087f8c;
            --primary-dark: #06636d;
            --background: #f3f8fa;
            --surface: #ffffff;
            --text: #18343b;
            --muted: #6c858b;
            --border: #dce8eb;
        }

        [data-theme="dark"] {
            --background: #101d23;
            --surface: #1b2b33;
            --text: #e7f1f3;
            --muted: #a9bdc3;
            --border: #354951;
        }

        body {
            background: var(--background);
            color: var(--text);
            min-height: 100vh;
            transition: background 0.3s, color 0.3s;
        }

        /* Navbar */

        .navbar {
            background: var(--primary) !important;
        }

        .navbar-brand {
            color: #ffffff !important;
            font-size: 21px;
        }

        /* Heading */

        .page-title {
            color: var(--text);
            font-weight: 700;
        }

        .text-muted {
            color: var(--muted) !important;
        }

        /* Theme button */

        .theme-btn {
            border: 1px solid rgba(255,255,255,0.8);
            color: #ffffff;
            background: transparent;
            border-radius: 8px;
        }

        .theme-btn:hover {
            background: rgba(255,255,255,0.15);
            color: #ffffff;
        }

        /* Cards */

        .custom-card {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }

        .custom-card .card-body {
            padding: 22px;
        }

        .total-count {
            color: var(--primary);
            font-weight: 700;
        }

        /* Table */

        .table-container {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }

        .table {
            color: var(--text);
            border-color: var(--border);
            margin-bottom: 0;
        }

        .table thead th {
            background: var(--primary);
            color: #ffffff;
            padding: 14px;
            white-space: nowrap;
        }

        .table tbody td {
            background: var(--surface);
            color: var(--text);
            border-color: var(--border);
            padding: 13px;
        }

        .table-hover tbody tr:hover > * {
            background: rgba(8,127,140,0.08);
            color: var(--text);
        }

        [data-theme="dark"] .table-hover tbody tr:hover > * {
            background: #29434c;
            color: var(--text);
        }

        [data-theme="dark"] .table {
            --bs-table-bg: var(--surface);
            --bs-table-color: var(--text);
            --bs-table-border-color: var(--border);
            --bs-table-hover-bg: #29434c;
            --bs-table-hover-color: var(--text);
        }

        /* Error alert */

        .alert {
            border-radius: 10px;
        }

        /* Responsive */

        @media (max-width: 768px) {

            .page-title {
                font-size: 23px;
            }

            .table-container {
                padding: 8px;
            }

            .navbar .container {
                gap: 10px;
                flex-wrap: wrap;
            }

            .navbar-actions {
                display: flex;
                gap: 8px;
                flex-wrap: wrap;
            }

        }

    </style>

    <script>

        // Apply saved theme
        const savedTheme = localStorage.getItem('hearease-theme') || 'light';

        document.documentElement.setAttribute('data-theme', savedTheme);

    </script>

</head>

<body>

<nav class="navbar navbar-dark">

    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            HearEase Admin
        </a>

        <div class="navbar-actions d-flex align-items-center gap-2">

            <button class="btn theme-btn btn-sm"
                    id="themeToggle"
                    type="button">

                <i class="bi bi-moon-stars-fill"></i>
                <span>Dark Mode</span>

            </button>

            <a href="dashboard.php" class="btn btn-outline-light btn-sm">
                Back to Dashboard
            </a>

        </div>

    </div>

</nav>

<div class="container mt-5 mb-5">

    <h2 class="page-title mb-2">
        Manage Users
    </h2>

    <p class="text-muted mb-4">
        View all registered users and family accounts.
    </p>

    <div class="card custom-card mb-4">

        <div class="card-body">

            <h5>Total User Accounts</h5>

            <h2 class="total-count mb-0">
                <?php echo count($users); ?>
            </h2>

        </div>

    </div>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php else: ?>

        <div class="card custom-card">

            <div class="card-body">

                <div class="table-responsive table-container">

                    <table class="table table-bordered table-hover align-middle">

                        <thead>

                            <tr>
                                <th>User ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Registration Date</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if (count($users) > 0): ?>

                            <?php foreach ($users as $user): ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars((string)$user['user_id']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($user['name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </td>

                                    <td>

                                        <?php if ($user['role'] === 'family'): ?>

                                            <span class="badge bg-info text-dark">
                                                Family
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-primary">
                                                User
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($user['created_at']); ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="text-center">
                                    No user accounts found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

    const themeToggle = document.getElementById('themeToggle');

    function updateThemeButton(theme) {

        if (theme === 'dark') {

            themeToggle.innerHTML =
                '<i class="bi bi-sun-fill"></i> <span>Light Mode</span>';

        } else {

            themeToggle.innerHTML =
                '<i class="bi bi-moon-stars-fill"></i> <span>Dark Mode</span>';

        }

    }

    // Initialize button
    updateThemeButton(savedTheme);

    // Toggle theme
    themeToggle.addEventListener('click', function () {

        const currentTheme =
            document.documentElement.getAttribute('data-theme');

        const newTheme =
            currentTheme === 'dark' ? 'light' : 'dark';

        document.documentElement.setAttribute('data-theme', newTheme);

        localStorage.setItem('hearease-theme', newTheme);

        updateThemeButton(newTheme);

    });

</script>

</body>
</html>