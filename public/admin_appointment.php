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

        header("Location: admin_appointments.php?updated=1");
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

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">

    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            HearEase Admin
        </a>

        <a href="dashboard.php"
           class="btn btn-outline-light btn-sm">
            Back to Dashboard
        </a>

    </div>

</nav>

<div class="container mt-5 mb-5">

    <h2 class="mb-2">Manage Appointments</h2>

    <p class="text-muted mb-4">
        View and manage all appointment requests.
    </p>

    <?php if ($message): ?>

        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <?php if (count($appointments) > 0): ?>

        <div class="table-responsive">

            <table class="table table-bordered table-striped bg-white align-middle">

                <thead class="table-primary">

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
                                <?php echo $appointment['appointment_id']; ?>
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

                                <form method="POST">

                                    <input type="hidden"
                                           name="appointment_id"
                                           value="<?php echo $appointment['appointment_id']; ?>">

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

        <div class="alert alert-info">
            No appointments have been booked yet.
        </div>

    <?php endif; ?>

</div>

</body>
</html>