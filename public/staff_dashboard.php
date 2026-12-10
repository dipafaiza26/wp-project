<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = $_SESSION['user_id'];
$role = strtolower($_SESSION['role'] ?? '');

if ($role !== 'staff') {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$messageType = "";

// Handle appointment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $appointment_id = filter_input(
        INPUT_POST,
        'appointment_id',
        FILTER_VALIDATE_INT
    );

    $status = $_POST['status'] ?? '';

    $allowedStatuses = [
        'approved',
        'completed',
        'cancelled'
    ];

    if (!$appointment_id || !in_array($status, $allowedStatuses, true)) {

        $message = "Invalid appointment information.";
        $messageType = "danger";

    } else {

        $update = $pdo->prepare(
            "UPDATE appointments
             SET status = ?
             WHERE appointment_id = ?
             AND staff_id = ?
             AND (
                (status = 'pending' AND ? IN ('approved', 'cancelled'))
                OR
                (status = 'approved' AND ? IN ('completed', 'cancelled'))
             )"
        );

        $update->execute([
            $status,
            $appointment_id,
            $user_id,
            $status,
            $status
        ]);

        if ($update->rowCount() > 0) {
            header("Location: staff_dashboard.php?updated=1");
            exit;
        } else {
            $message = "Appointment not found or status unchanged.";
            $messageType = "warning";
        }
    }
}

// Display success message
if (isset($_GET['updated'])) {
    $message = "Appointment status updated successfully!";
    $messageType = "success";
}

// Get staff appointments
$stmt = $pdo->prepare(
    "SELECT
        a.appointment_id,
        a.subject,
        a.appointment_at,
        a.status,
        a.notes,
        u.name AS user_name,
        u.email AS user_email
     FROM appointments a
     JOIN users u ON a.user_id = u.user_id
     WHERE a.staff_id = ?
     ORDER BY a.appointment_at DESC"
);

$stmt->execute([$user_id]);

$appointments = $stmt->fetchAll();

$totalAppointments = count($appointments);
$pendingCount = 0;
$approvedCount = 0;
$completedCount = 0;

foreach ($appointments as $appointment) {
    if ($appointment['status'] === 'pending') {
        $pendingCount++;
    } elseif ($appointment['status'] === 'approved') {
        $approvedCount++;
    } elseif ($appointment['status'] === 'completed') {
        $completedCount++;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Dashboard | HearEase</title>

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
            max-width: 1250px;
            margin: 35px auto;
            padding: 0 18px;
        }

        .welcome-card {
            background: linear-gradient(120deg, #087f8c, #16a6ad);
            color: white;
            border-radius: 18px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .welcome-card p {
            color: rgba(255,255,255,.85);
        }

        .section-title {
            font-weight: 700;
            margin-bottom: 20px;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 22px;
            height: 100%;
            box-shadow: var(--shadow);
        }

        .stat-card h3 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-card p {
            color: var(--muted);
            margin: 0;
        }

        .stat-icon {
            font-size: 25px;
            color: var(--primary);
            margin-bottom: 12px;
        }

        .content-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 24px;
            box-shadow: var(--shadow);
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
            padding: 13px;
        }

        .table thead th {
            background: var(--primary);
            color: white;
            white-space: nowrap;
        }

        .form-select {
            background-color: var(--surface);
            color: var(--text);
            border-color: var(--border);
        }

        .btn-theme {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
        }

        .btn-theme:hover {
            background: var(--primary-dark);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 45px 20px;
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

        [data-theme="dark"] .alert {
            color: var(--text);
        }

        @media (max-width: 576px) {
            .welcome-card {
                padding: 23px;
            }

            .navbar-brand {
                font-size: 19px;
            }

            .main-container {
                margin-top: 22px;
            }

            .content-card {
                padding: 14px;
            }
        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark">

    <div class="container">

        <a class="navbar-brand fw-bold" href="staff_dashboard.php">
            <i class="bi bi-ear me-2"></i>HearEase Staff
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

    <!-- Welcome -->
    <section class="welcome-card">

        <h2 class="fw-bold">
            Welcome, <?php echo htmlspecialchars($_SESSION['name'] ?? 'Staff'); ?>!
        </h2>

        <p class="mb-3">
            Manage your assigned appointments and support HearEase users.
        </p>

        <span class="badge bg-light text-dark px-3 py-2">
            <i class="bi bi-person-badge me-1"></i> Staff Member
        </span>

    </section>

    <!-- Statistics -->
    <h4 class="section-title">
        <i class="bi bi-bar-chart-fill me-2" style="color:var(--primary)"></i>
        Appointment Overview
    </h4>

    <div class="row g-3 mb-4">

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-calendar-week"></i>
                </div>
                <h3><?php echo $totalAppointments; ?></h3>
                <p>Total Appointments</p>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <h3><?php echo $pendingCount; ?></h3>
                <p>Pending</p>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-check-circle"></i>
                </div>
                <h3><?php echo $approvedCount; ?></h3>
                <p>Approved</p>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-check2-all"></i>
                </div>
                <h3><?php echo $completedCount; ?></h3>
                <p>Completed</p>
            </div>
        </div>

    </div>

    <!-- Appointments -->
    <h4 class="section-title">
        <i class="bi bi-calendar-check me-2" style="color:var(--primary)"></i>
        My Assigned Appointments
    </h4>

    <?php if ($message): ?>

        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show">
            <?php echo htmlspecialchars($message); ?>

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>

    <div class="content-card">

        <?php if (count($appointments) > 0): ?>

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User Name</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Date & Time</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Update Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($appointments as $appointment): ?>

                            <?php
                                $status = $appointment['status'];

                                $badgeClass = 'secondary';

                                if ($status === 'pending') {
                                    $badgeClass = 'warning text-dark';
                                } elseif ($status === 'approved') {
                                    $badgeClass = 'success';
                                } elseif ($status === 'completed') {
                                    $badgeClass = 'primary';
                                } elseif ($status === 'cancelled') {
                                    $badgeClass = 'danger';
                                }
                            ?>

                            <tr>

                                <td>
                                    #<?php echo (int)$appointment['appointment_id']; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($appointment['user_name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($appointment['user_email']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($appointment['subject']); ?>
                                </td>

                                <td>
                                    <?php
                                    echo date(
                                        'd M Y, h:i A',
                                        strtotime($appointment['appointment_at'])
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($appointment['notes'] ?? ''); ?>
                                </td>

                                <td>
                                    <span class="badge text-bg-<?php echo $badgeClass; ?>">
                                        <?php echo htmlspecialchars(ucfirst($status)); ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if (in_array($status, ['pending', 'approved'], true)): ?>

                                        <form method="POST">

                                            <input type="hidden"
                                                   name="appointment_id"
                                                   value="<?php echo (int)$appointment['appointment_id']; ?>">

                                            <select name="status"
                                                    class="form-select form-select-sm mb-2"
                                                    required>

                                                <?php if ($status === 'pending'): ?>
                                                    <option value="approved">Approve</option>
                                                <?php endif; ?>

                                                <?php if ($status === 'approved'): ?>
                                                    <option value="completed">Complete</option>
                                                <?php endif; ?>

                                                <option value="cancelled">Cancel</option>

                                            </select>

                                            <button type="submit"
                                                    class="btn btn-theme btn-sm w-100">
                                                <i class="bi bi-check2-circle me-1"></i>
                                                Update
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            <i class="bi bi-lock me-1"></i>
                                            No action available
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <i class="bi bi-calendar-x"></i>

                <h5 class="mt-3">No Appointments Yet</h5>

                <p class="mb-0">
                    No appointments have been assigned to you yet.
                </p>

            </div>

        <?php endif; ?>

    </div>

    <div class="footer-text">
        © <?php echo date('Y'); ?> HearEase. All rights reserved.
        <br>
        Supporting communication and accessibility for everyone.
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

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