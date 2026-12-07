<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$name = $_SESSION['name'] ?? 'User';
$role = strtolower(trim($_SESSION['role'] ?? 'user'));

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

        <p class="mt-2 mb-0">
            <strong>Role:</strong>
            <?php echo htmlspecialchars(ucfirst($role)); ?>
        </p>

    </div>

    <h4 class="mb-4">Your Dashboard</h4>

    <div class="row g-4">

        <!-- Profile -->
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>My Profile</h5>
                    <p class="text-muted">
                        View and update personal information.
                    </p>
                    <a href="profile.php" class="btn btn-primary">
                        View Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- ADMIN DASHBOARD -->
        <?php if ($role === 'admin'): ?>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Manage Users</h5>
                    <p class="text-muted">
                        View and manage registered users and family accounts.
                    </p>
                    <a href="admin_users.php" class="btn btn-primary">
                        View Users
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Manage Staff</h5>
                    <p class="text-muted">
                        View and manage staff members.
                    </p>
                    <a href="admin_staff.php" class="btn btn-primary">
                        View Staff
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Manage Appointments</h5>
                    <p class="text-muted">
                        View and update all appointment requests.
                    </p>
                    <a href="admin_appointment.php" class="btn btn-primary">
                        Manage Appointments
                    </a>
                </div>
            </div>
        </div>

        <?php endif; ?>

        <!-- USER DASHBOARD -->
        <?php if ($role === 'user'): ?>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Appointments</h5>
                    <p class="text-muted">
                        Book and manage your appointments.
                    </p>
                    <a href="appointment.php" class="btn btn-primary">
                        Book Appointment
                    </a>
                </div>
            </div>
        </div>

        <?php endif; ?>

        <!-- STAFF DASHBOARD -->
        <?php if ($role === 'staff'): ?>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Staff Dashboard</h5>
                    <p class="text-muted">
                        View and manage assigned appointments.
                    </p>
                    <a href="staff_dashboard.php" class="btn btn-primary">
                        Open Staff Dashboard
                    </a>
                </div>
            </div>
        </div>

        <?php endif; ?>

        <!-- FAMILY DASHBOARD -->
        <?php if ($role === 'family'): ?>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100 p-3">
                <div class="card-body">
                    <h5>Family Dashboard</h5>
                    <p class="text-muted">
                        View family information and appointments.
                    </p>
                    <a href="family_dashboard.php" class="btn btn-primary">
                        Open Family Dashboard
                    </a>
                </div>
            </div>
        </div>

        <?php endif; ?>

        <!-- Common Features -->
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

<div class="col-md-6 col-lg-4">
    <div class="card shadow-sm h-100 p-3">
        <div class="card-body">

            <h5>Manage All Accounts</h5>

            <p class="text-muted">
                Edit and delete user, family and staff accounts.
            </p>

            <a href="admin_manage_accounts.php"
               class="btn btn-primary">
                Manage Accounts
            </a>

        </div>
    </div>
</div>

</body>
</html>