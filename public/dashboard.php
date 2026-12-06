<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$name = $_SESSION['name'] ?? 'User';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            HearEase
        </a>

        <div>
            <a href="profile.php" class="btn btn-outline-light btn-sm">
                My Profile
            </a>

            <a href="logout.php" class="btn btn-light btn-sm">
                Logout
            </a>
        </div>

    </div>
</nav>

<div class="container mt-5">

    <div class="card shadow-sm p-4 mb-4">
        <h2>Welcome, <?php echo htmlspecialchars($name); ?>!</h2>

        <p class="text-muted mb-0">
            Welcome to HearEase Deaf & Hard-of-Hearing Support System.
        </p>
    </div>

    <h4 class="mb-4">Your Dashboard</h4>

    <div class="row g-4">

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>My Profile</h5>
                    <p class="text-muted">
                        View and update your personal information.
                    </p>
                    <a href="profile.php" class="btn btn-primary">
                        View Profile
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Appointments</h5>
                    <p class="text-muted">
                        Manage your appointments.
                    </p>
                    <a href="appointment.php" class="btn btn-primary">
                       Book Appointment
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Messages</h5>
                    <p class="text-muted">
                        Communicate through text messages.
                    </p>
                    <button class="btn btn-secondary" disabled>
                        Coming Soon
                    </button>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Notifications</h5>
                    <p class="text-muted">
                        Receive important visual notifications.
                    </p>
                    <button class="btn btn-secondary" disabled>
                        Coming Soon
                    </button>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Resources</h5>
                    <p class="text-muted">
                        Explore sign language learning resources.
                    </p>
                    <button class="btn btn-secondary" disabled>
                        Coming Soon
                    </button>
                </div>
            </div>
        </div>

    </div>

</div>

</body>
</html>