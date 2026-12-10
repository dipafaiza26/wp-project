<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

// Only admin can access this page
$role = $_SESSION['role'] ?? '';

if ($role !== 'admin') {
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
        'pending',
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
             WHERE appointment_id = ?"
        );

        $update->execute([$status, $appointment_id]);

        // Correct filename: admin_appointment.php
        header("Location: admin_appointment.php?updated=1");
        exit;
    }
}

// Display update message
if (isset($_GET['updated'])) {
    $message = "Appointment status updated successfully!";
    $messageType = "success";
}

// Get all appointments
$stmt = $pdo->prepare(
    "SELECT
        a.appointment_id,
        a.subject,
        a.appointment_at,
        a.status,
        a.notes,
        u.name AS user_name,
        u.email AS user_email,
        s.name AS staff_name

     FROM appointments a

     JOIN users u ON a.user_id = u.user_id
     JOIN users s ON a.staff_id = s.user_id

     ORDER BY a.created_at DESC"
);

$stmt->execute();
$appointments = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Appointments - HearEase</title>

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

        /* Page heading */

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

        /* Table container */

        .table-container {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }

        .table {
            color: var(--text);
            margin-bottom: 0;
            border-color: var(--border);
        }

        .table thead th {
            background: var(--primary);
            color: #ffffff;
            white-space: nowrap;
            padding: 14px 12px;
        }

        .table tbody td {
            background: var(--surface);
            color: var(--text);
            border-color: var(--border);
            padding: 13px 12px;
        }

        [data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) > * {
            background: #21343d;
            color: var(--text);
        }

        [data-theme="dark"] .table-striped > tbody > tr:nth-of-type(even) > * {
            background: var(--surface);
            color: var(--text);
        }

        /* Form controls */

        .form-select {
            background-color: var(--surface);
            color: var(--text);
            border-color: var(--border);
        }

        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(8,127,140,0.2);
        }

        [data-theme="dark"] .form-select {
            color-scheme: dark;
        }

        /* Buttons */

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        /* Alerts */

        .alert {
            border-radius: 10px;
        }

        /* Empty state */

        .empty-state {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 30px;
            text-align: center;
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

            <a href="dashboard.php"
               class="btn btn-outline-light btn-sm">
                Back to Dashboard
            </a>

        </div>

    </div>

</nav>

<div class="container mt-5 mb-5">

    <h2 class="page-title mb-2">
        Manage Appointments
    </h2>

    <p class="text-muted mb-4">
        View and manage all appointment requests.
    </p>

    <?php if ($message): ?>

        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <?php if (count($appointments) > 0): ?>

        <div class="table-responsive table-container">

            <table class="table table-bordered table-striped align-middle">

                <thead>

                    <tr>
                        <th>Appointment ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Staff</th>
                        <th>Subject</th>
                        <th>Date & Time</th>
                        <th>Notes</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($appointments as $appointment): ?>

                        <tr>

                            <td>
                                <?php echo (int) $appointment['appointment_id']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($appointment['user_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($appointment['user_email']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($appointment['staff_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($appointment['subject']); ?>
                            </td>

                            <td>
                                <?php echo date(
                                    'd M Y, h:i A',
                                    strtotime($appointment['appointment_at'])
                                ); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($appointment['notes'] ?? ''); ?>
                            </td>

                            <td>

                                <?php

                                $status = $appointment['status'];

                                $badgeClass = 'secondary';

                                if ($status === 'pending') {
                                    $badgeClass = 'warning';
                                } elseif ($status === 'approved') {
                                    $badgeClass = 'success';
                                } elseif ($status === 'completed') {
                                    $badgeClass = 'primary';
                                } elseif ($status === 'cancelled') {
                                    $badgeClass = 'danger';
                                }

                                ?>

                                <span class="badge text-bg-<?php echo $badgeClass; ?>">
                                    <?php echo htmlspecialchars(ucfirst($status)); ?>
                                </span>

                            </td>

                            <td>

                                <form method="POST"
                                      action="admin_appointment.php">

                                    <input type="hidden"
                                           name="appointment_id"
                                           value="<?php echo (int) $appointment['appointment_id']; ?>">

                                    <select name="status"
                                            class="form-select form-select-sm mb-2"
                                            required>

                                        <option value="pending"
                                            <?php echo $status === 'pending' ? 'selected' : ''; ?>>
                                            Pending
                                        </option>

                                        <option value="approved"
                                            <?php echo $status === 'approved' ? 'selected' : ''; ?>>
                                            Approved
                                        </option>

                                        <option value="completed"
                                            <?php echo $status === 'completed' ? 'selected' : ''; ?>>
                                            Completed
                                        </option>

                                        <option value="cancelled"
                                            <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>
                                            Cancelled
                                        </option>

                                    </select>

                                    <button type="submit"
                                            class="btn btn-primary btn-sm w-100">
                                        Update
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <h5>No Appointments Found</h5>

            <p class="text-muted mb-0">
                No appointments have been booked yet.
            </p>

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