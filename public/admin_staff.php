<?php

session_start();

if (
    !isset($_SESSION['user_id']) ||
    strtolower(trim($_SESSION['role'] ?? '')) !== 'admin'
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$staffMembers = [];
$error = "";

try {

    $sql = "SELECT user_id, name, email, role, created_at
            FROM users
            WHERE role = 'staff'
            ORDER BY user_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $staffMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $error = "Unable to load staff members.";

}

$totalStaff = count($staffMembers);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Staff | HearEase</title>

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
            --shadow: 0 5px 20px rgba(20, 70, 80, 0.07);
        }

        [data-theme="dark"] {
            --primary: #27b8c4;
            --primary-dark: #1596a2;
            --background: #101d23;
            --surface: #1b2b33;
            --text: #e7f1f3;
            --muted: #a5b8bd;
            --border: #34474f;
            --shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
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
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 18px;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h2 {
            font-weight: 700;
        }

        .page-header p {
            color: var(--muted);
        }

        .stat-card {
            background: linear-gradient(120deg, #087f8c, #16a6ad);
            color: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
        }

        .stat-card h2 {
            font-size: 34px;
            font-weight: 700;
            margin: 8px 0 0;
        }

        .stat-icon {
            font-size: 27px;
        }

        .content-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 23px;
            box-shadow: var(--shadow);
        }

        .content-card h5 {
            font-weight: 700;
            margin-bottom: 20px;
        }

        .table {
            color: var(--text);
            margin-bottom: 0;
            vertical-align: middle;
        }

        .table > :not(caption) > * > * {
            background-color: var(--surface);
            color: var(--text);
            border-color: var(--border);
            padding: 14px;
        }

        .table thead th {
            background: var(--primary);
            color: white;
            white-space: nowrap;
        }

        .staff-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(8,127,140,.13);
            color: var(--primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
        }

        .empty-state {
            text-align: center;
            padding: 40px 15px;
            color: var(--muted);
        }

        .empty-state i {
            font-size: 45px;
            color: var(--primary);
        }

        .footer-text {
            color: var(--muted);
            text-align: center;
            margin: 35px 0 20px;
            font-size: 14px;
        }

        @media (max-width: 576px) {
            .main-container {
                margin-top: 23px;
            }

            .content-card {
                padding: 14px;
            }

            .navbar-brand {
                font-size: 18px;
            }
        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark">

    <div class="container">

        <a class="navbar-brand fw-bold text-white text-decoration-none"
           href="dashboard.php">
            <i class="bi bi-ear me-2"></i>HearEase Admin
        </a>

        <div class="d-flex align-items-center gap-2">

            <button class="theme-btn" id="themeToggle"
                    type="button" aria-label="Toggle dark mode">
                <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
            </button>

            <a href="dashboard.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left me-1"></i>
                Dashboard
            </a>

        </div>

    </div>

</nav>

<main class="main-container">

    <!-- Page Header -->
    <div class="page-header">

        <h2>
            <i class="bi bi-people-fill me-2"
               style="color:var(--primary)"></i>
            Manage Staff
        </h2>

        <p class="mb-0">
            View all registered staff members in HearEase.
        </p>

    </div>

    <!-- Staff Statistics -->
    <div class="stat-card">

        <div class="stat-icon">
            <i class="bi bi-person-badge"></i>
        </div>

        <p class="mb-0">Total Staff Members</p>

        <h2><?php echo $totalStaff; ?></h2>

    </div>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php else: ?>

        <!-- Staff Table -->
        <div class="content-card">

            <h5>
                <i class="bi bi-list-ul me-2"
                   style="color:var(--primary)"></i>
                Registered Staff Members
            </h5>

            <?php if ($totalStaff > 0): ?>

                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle">

                        <thead>

                            <tr>
                                <th>Staff ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Registration Date</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($staffMembers as $staff): ?>

                                <tr>

                                    <td>
                                        #<?php echo (int)$staff['user_id']; ?>
                                    </td>

                                    <td>

                                        <span class="staff-avatar">
                                            <i class="bi bi-person-fill"></i>
                                        </span>

                                        <?php echo htmlspecialchars($staff['name']); ?>

                                    </td>

                                    <td>
                                        <i class="bi bi-envelope me-1"
                                           style="color:var(--primary)"></i>

                                        <?php echo htmlspecialchars($staff['email']); ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-success">
                                            <i class="bi bi-person-check me-1"></i>
                                            Staff
                                        </span>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            date(
                                                'd M Y',
                                                strtotime($staff['created_at'])
                                            )
                                        );
                                        ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <i class="bi bi-people"></i>

                    <h5 class="mt-3">No Staff Members Found</h5>

                    <p class="mb-0">
                        No staff members have registered yet.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <div class="footer-text">
        © <?php echo date('Y'); ?> HearEase. All rights reserved.
        <br>
        Admin Management Panel
    </div>

</main>

<script>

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