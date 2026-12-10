<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$name = $_SESSION['name'] ?? 'User';
$role = strtolower(trim($_SESSION['role'] ?? 'user'));

$allowedRoles = ['admin', 'user', 'staff', 'family'];

if (!in_array($role, $allowedRoles, true)) {
    $role = 'user';
}

$safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$displayRole = htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8');

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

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
            transition: background 0.3s, color 0.3s;
            min-height: 100vh;
        }

        /* Navbar */

        .navbar {
            background: var(--surface) !important;
            border-bottom: 1px solid var(--border);
            transition: background 0.3s;
        }

        .navbar-brand {
            color: var(--primary) !important;
            font-weight: 700;
        }

        .navbar .nav-link {
            color: var(--text) !important;
        }

        .navbar .nav-link:hover,
        .navbar .nav-link.active {
            color: var(--primary) !important;
        }

        .navbar-toggler {
            border-color: var(--border);
        }

        [data-theme="dark"] .navbar-toggler-icon {
            filter: invert(1);
        }

        /* Theme button */

        .theme-btn {
            border: 1px solid var(--primary);
            color: var(--primary);
            background: transparent;
            border-radius: 8px;
        }

        .theme-btn:hover {
            background: var(--primary);
            color: #ffffff;
        }

        /* Main content */

        .main-content {
            padding-top: 35px;
            padding-bottom: 45px;
        }

        .page-title,
        .section-heading {
            color: var(--text);
            font-weight: 700;
        }

        .page-subtitle {
            color: var(--muted);
        }

        .welcome-label {
            color: var(--primary);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        /* Welcome section */

        .dashboard-hero {
            background: var(--surface);
            border: 1px solid var(--border);
            border-left: 5px solid var(--primary);
            border-radius: 14px;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }

        .role-badge {
            display: inline-block;
            background: rgba(8,127,140,0.12);
            color: var(--primary);
            padding: 7px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .welcome-icon {
            font-size: 65px;
            background: rgba(8,127,140,0.10);
            width: 100px;
            height: 100px;
            min-width: 100px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
        }

        /* Dashboard cards */

        .dashboard-card {
            background: var(--surface) !important;
            color: var(--text) !important;
            border: 1px solid var(--border) !important;
            border-radius: 13px;
            transition: transform 0.25s, box-shadow 0.25s,
                        background 0.3s, color 0.3s;
            box-shadow: 0 4px 12px rgba(0,0,0,0.04);
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.10);
        }

        .dashboard-card .card-body {
            padding: 25px;
        }

        .dashboard-icon {
            font-size: 35px;
            margin-bottom: 15px;
        }

        .dashboard-card .card-title {
            color: var(--text);
            font-weight: 700;
        }

        .card-description {
            color: var(--muted);
            min-height: 65px;
        }

        /* Primary buttons */

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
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

        /* Footer */

        footer {
            background: var(--surface);
            color: var(--muted);
            border-top: 1px solid var(--border);
            padding: 20px 0;
            text-align: center;
            transition: background 0.3s, color 0.3s;
        }

        /* Dark mode extra adjustments */

        [data-theme="dark"] .dashboard-hero,
        [data-theme="dark"] .dashboard-card {
            box-shadow: 0 4px 15px rgba(0,0,0,0.18);
        }

        [data-theme="dark"] .navbar .navbar-collapse {
            background: var(--surface);
        }

        /* Responsive */

        @media (max-width: 768px) {

            .main-content {
                padding-top: 22px;
            }

            .dashboard-hero {
                padding: 22px;
            }

            .welcome-icon {
                width: 70px;
                height: 70px;
                min-width: 70px;
                font-size: 40px;
            }

            .page-title {
                font-size: 25px;
            }

            .navbar-nav {
                padding-top: 12px;
            }

            .theme-btn {
                margin-top: 8px;
            }

        }

    </style>

    <script>

        // Apply saved theme before page loads
        const savedTheme = localStorage.getItem('hearease-theme') || 'light';

        document.documentElement.setAttribute('data-theme', savedTheme);

    </script>

</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg">

    <div class="container">

        <a class="navbar-brand" href="dashboard.php">
            HearEase
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link active">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a href="profile.php" class="nav-link">
                        My Profile
                    </a>
                </li>

                <li class="nav-item ms-lg-2">

                    <button class="btn theme-btn btn-sm"
                            id="themeToggle"
                            type="button">

                        <i class="bi bi-moon-stars-fill"></i>
                        <span>Dark Mode</span>

                    </button>

                </li>

                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">

                    <a href="logout.php"
                       class="btn btn-outline-primary btn-sm">

                        Logout

                    </a>

                </li>

            </ul>

        </div>

    </div>

</nav>


<!-- Main Content -->
<main class="container main-content">

    <!-- Welcome Section -->
    <section class="dashboard-hero mb-4">

        <div>

            <span class="welcome-label">
                HEAREASE SUPPORT SYSTEM
            </span>

            <h1 class="page-title mt-2">
                Welcome, <?php echo $safeName; ?>!
            </h1>

            <p class="page-subtitle mb-3">
                Your communication, support and accessibility
                services are all in one place.
            </p>

            <span class="role-badge">
                <?php echo $displayRole; ?> Account
            </span>

        </div>

        <div class="welcome-icon">
            <span>👋</span>
        </div>

    </section>


    <!-- Dashboard Heading -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center mb-4">

        <div>

            <h2 class="section-heading">
                Your Dashboard
            </h2>

            <p class="page-subtitle mb-0">
                Access your services and manage your activities.
            </p>

        </div>

    </div>


    <!-- Dashboard Cards -->
    <div class="row g-4">

        <!-- Profile -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">👤</div>

                    <h5 class="card-title">My Profile</h5>

                    <p class="card-description">
                        View and update your personal information
                        and communication preferences.
                    </p>

                    <a href="profile.php" class="btn btn-primary">
                        View Profile
                    </a>

                </div>

            </div>

        </div>


        <?php if ($role === 'admin'): ?>

        <!-- Manage Users -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">👥</div>

                    <h5 class="card-title">Manage Users</h5>

                    <p class="card-description">
                        View and manage registered users and family accounts.
                    </p>

                    <a href="admin_users.php" class="btn btn-primary">
                        View Users
                    </a>

                </div>

            </div>

        </div>


        <!-- Manage Staff -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">🧑‍💼</div>

                    <h5 class="card-title">Manage Staff</h5>

                    <p class="card-description">
                        View and manage HearEase staff members.
                    </p>

                    <a href="admin_staff.php" class="btn btn-primary">
                        View Staff
                    </a>

                </div>

            </div>

        </div>


        <!-- Manage Appointments -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">📅</div>

                    <h5 class="card-title">Manage Appointments</h5>

                    <p class="card-description">
                        Review appointment requests and update their status.
                    </p>

                    <a href="admin_appointment.php" class="btn btn-primary">
                        Manage Appointments
                    </a>

                </div>

            </div>

        </div>


        <!-- Manage All Accounts -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">⚙️</div>

                    <h5 class="card-title">Manage All Accounts</h5>

                    <p class="card-description">
                        Edit and delete user, family and staff accounts.
                    </p>

                    <a href="admin_manage_accounts.php"
                       class="btn btn-primary">

                        Manage Accounts

                    </a>

                </div>

            </div>

        </div>

        <?php endif; ?>


        <?php if ($role === 'user'): ?>

        <!-- User Appointments -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">📅</div>

                    <h5 class="card-title">My Appointments</h5>

                    <p class="card-description">
                        Book appointments and manage your requests.
                    </p>

                    <a href="appointment.php" class="btn btn-primary">
                        Book Appointment
                    </a>

                </div>

            </div>

        </div>

        <?php endif; ?>


        <?php if ($role === 'staff'): ?>

        <!-- Staff Dashboard -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">🧑‍💼</div>

                    <h5 class="card-title">Staff Dashboard</h5>

                    <p class="card-description">
                        View assigned appointments and manage their status.
                    </p>

                    <a href="staff_dashboard.php" class="btn btn-primary">
                        Open Staff Dashboard
                    </a>

                </div>

            </div>

        </div>

        <?php endif; ?>


        <?php if ($role === 'family'): ?>

        <!-- Family Dashboard -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">👨‍👩‍👧</div>

                    <h5 class="card-title">Family Dashboard</h5>

                    <p class="card-description">
                        View family information and related appointments.
                    </p>

                    <a href="family_dashboard.php" class="btn btn-primary">
                        Open Family Dashboard
                    </a>

                </div>

            </div>

        </div>

        <?php endif; ?>


        <!-- Messages -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">💬</div>

                    <h5 class="card-title">Messages</h5>

                    <p class="card-description">
                        Communicate with other permitted HearEase members.
                    </p>

                    <a href="messages.php" class="btn btn-primary">
                        Open Messages
                    </a>

                </div>

            </div>

        </div>


        <!-- Notifications -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">🔔</div>

                    <h5 class="card-title">Notifications</h5>

                    <p class="card-description">
                        Stay updated with important visual notifications.
                    </p>

                    <a href="notifications.php" class="btn btn-primary">
                        View Notifications
                    </a>

                </div>

            </div>

        </div>


        <!-- Resources -->
        <div class="col-md-6 col-lg-4">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <div class="dashboard-icon">📚</div>

                    <h5 class="card-title">Learning Resources</h5>

                    <p class="card-description">
                        Explore sign language and accessibility resources.
                    </p>

                    <a href="resources.php" class="btn btn-primary">
                        Explore Resources
                    </a>

                </div>

            </div>

        </div>

    </div>

</main>


<!-- Footer -->
<footer>

    <div class="container">

        <p class="mb-0">
            &copy; <?php echo date('Y'); ?> HearEase.
            Deaf & Hard-of-Hearing Support System.
        </p>

    </div>

</footer>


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

    // Initialize theme button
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