<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = strtolower($_SESSION['role'] ?? '');

if ($role !== 'family') {
    header("Location: dashboard.php");
    exit;
}

$name = $_SESSION['name'] ?? 'Family Member';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Family Dashboard | HearEase</title>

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
            font-size: 23px;
            letter-spacing: .5px;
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
            max-width: 1150px;
            margin: 35px auto;
            padding: 0 18px;
        }

        .welcome-card {
            background: linear-gradient(120deg, #087f8c, #16a6ad);
            color: white;
            border-radius: 18px;
            padding: 32px;
            margin-bottom: 35px;
            box-shadow: var(--shadow);
        }

        .welcome-card p {
            color: rgba(255,255,255,.85);
        }

        .section-title {
            font-weight: 700;
            margin-bottom: 20px;
        }

        .dashboard-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 25px;
            height: 100%;
            box-shadow: var(--shadow);
            transition: transform .2s, border-color .2s;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
        }

        .icon-box {
            width: 55px;
            height: 55px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(8,127,140,.12);
            color: var(--primary);
            font-size: 25px;
            margin-bottom: 18px;
        }

        .dashboard-card h5 {
            font-weight: 700;
            margin-bottom: 10px;
        }

        .dashboard-card p {
            color: var(--muted);
            min-height: 48px;
            line-height: 1.6;
        }

        .btn-theme {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 9px 17px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-theme:hover {
            background: var(--primary-dark);
            color: white;
        }

        .footer-text {
            color: var(--muted);
            text-align: center;
            margin: 35px 0 20px;
            font-size: 14px;
        }

        @media (max-width: 576px) {
            .welcome-card {
                padding: 23px;
            }

            .navbar-brand {
                font-size: 20px;
            }

            .main-container {
                margin-top: 22px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark">

    <div class="container">

        <a class="navbar-brand fw-bold" href="family_dashboard.php">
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

            <a href="logout.php" class="btn btn-light btn-sm">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>

        </div>

    </div>

</nav>

<main class="main-container">

    <section class="welcome-card">

        <h2 class="fw-bold">
            Welcome, <?php echo htmlspecialchars($name); ?>!
        </h2>

        <p class="mb-3">
            Welcome to your HearEase Family Support Dashboard.
            Stay connected and support your loved ones.
        </p>

        <span class="badge bg-light text-dark px-3 py-2">
            <i class="bi bi-people-fill me-1"></i>
            Family Member
        </span>

    </section>

    <h4 class="section-title">
        <i class="bi bi-grid-fill me-2" style="color:var(--primary)"></i>
        Family Dashboard
    </h4>

    <div class="row g-4">

        <!-- Profile -->
        <div class="col-md-6 col-lg-4">
            <div class="dashboard-card">

                <div class="icon-box">
                    <i class="bi bi-person-circle"></i>
                </div>

                <h5>My Profile</h5>

                <p>
                    View and update your personal information and preferences.
                </p>

                <a href="profile.php" class="btn-theme">
                    View Profile <i class="bi bi-arrow-right ms-1"></i>
                </a>

            </div>
        </div>

        <!-- Appointments -->
        <div class="col-md-6 col-lg-4">
            <div class="dashboard-card">

                <div class="icon-box">
                    <i class="bi bi-calendar-check"></i>
                </div>

                <h5>Appointments</h5>

                <p>
                    Book appointments and manage your appointment requests.
                </p>

                <a href="appointment.php" class="btn-theme">
                    View Appointments <i class="bi bi-arrow-right ms-1"></i>
                </a>

            </div>
        </div>

        <!-- Messages -->
        <div class="col-md-6 col-lg-4">
            <div class="dashboard-card">

                <div class="icon-box">
                    <i class="bi bi-chat-dots"></i>
                </div>

                <h5>Messages</h5>

                <p>
                    Communicate with authorized HearEase members through text messages.
                </p>

                <a href="messages.php" class="btn-theme">
                    Open Messages <i class="bi bi-arrow-right ms-1"></i>
                </a>

            </div>
        </div>

        <!-- Notifications -->
        <div class="col-md-6 col-lg-4">
            <div class="dashboard-card">

                <div class="icon-box">
                    <i class="bi bi-bell"></i>
                </div>

                <h5>Notifications</h5>

                <p>
                    Check important updates, appointment information and alerts.
                </p>

                <a href="notifications.php" class="btn-theme">
                    View Notifications <i class="bi bi-arrow-right ms-1"></i>
                </a>

            </div>
        </div>

        <!-- Resources -->
        <div class="col-md-6 col-lg-4">
            <div class="dashboard-card">

                <div class="icon-box">
                    <i class="bi bi-book"></i>
                </div>

                <h5>Resources</h5>

                <p>
                    Explore sign language learning materials and helpful resources.
                </p>

                <a href="resources.php" class="btn-theme">
                    Explore Resources <i class="bi bi-arrow-right ms-1"></i>
                </a>

            </div>
        </div>

        <!-- Emergency -->
        <div class="col-md-6 col-lg-4">
            <div class="dashboard-card">

                <div class="icon-box">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>

                <h5>Emergency Alerts</h5>

                <p>
                    Access emergency alert features when urgent assistance is needed.
                </p>

                <a href="emergency.php" class="btn-theme">
                    Emergency Support <i class="bi bi-arrow-right ms-1"></i>
                </a>

            </div>
        </div>

    </div>

    <div class="footer-text">
        © <?php echo date('Y'); ?> HearEase. All rights reserved.
        <br>
        Supporting communication and accessibility for everyone.
    </div>

</main>

<script>
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);

        if (theme === 'dark') {
            themeIcon.className = 'bi bi-sun-fill';
        } else {
            themeIcon.className = 'bi bi-moon-stars-fill';
        }
    }

    const savedTheme = localStorage.getItem('hearease-theme') || 'light';
    applyTheme(savedTheme);

    themeToggle.addEventListener('click', function () {
        const currentTheme =
            document.documentElement.getAttribute('data-theme');

        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

        localStorage.setItem('hearease-theme', newTheme);
        applyTheme(newTheme);
    });
</script>

</body>
</html>