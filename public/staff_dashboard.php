<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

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
             AND staff_id = ?"
        );

        $update->execute([
            $status,
            $appointment_id,
            $user_id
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

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Staff Dashboard - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">

    <div class="container">

        <a class="navbar-brand fw-bold" href="staff_dashboard.php">
            HearEase Staff
        </a>

        <div>

            <a href="profile.php"
               class="btn btn-outline-light btn-sm">
                My Profile
            </a>

            <a href="logout.php"
               class="btn btn-light btn-sm">
                Logout
            </a>

        </div>

    </div>

</nav>

<div class="container mt-5 mb-5">

    <div class="card shadow-sm p-4 mb-4">

        <h2>
            Welcome, <?php echo htmlspecialchars($_SESSION['name'] ?? 'Staff'); ?>!
        </h2>

        <p class="text-muted mb-0">
            Manage your assigned appointments from here.
        </p>

    </div>

    <h3 class="mb-4">My Assigned Appointments</h3>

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

                                <?php if (in_array($status, ['pending', 'approved'], true)): ?>

                                    <form method="POST">

                                        <input type="hidden"
                                               name="appointment_id"
                                               value="<?php echo $appointment['appointment_id']; ?>">

                                        <select name="status"
                                                class="form-select form-select-sm mb-2"
                                                required>

                                            <?php if ($status === 'pending'): ?>

                                                <option value="approved">
                                                    Approve
                                                </option>

                                            <?php endif; ?>

                                            <?php if ($status === 'approved'): ?>

                                                <option value="completed">
                                                    Completed
                                                </option>

                                            <?php endif; ?>

                                            <option value="cancelled">
                                                Cancel
                                            </option>

                                        </select>

                                        <button type="submit"
                                                class="btn btn-primary btn-sm w-100">
                                            Update
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="text-muted">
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

        <div class="alert alert-info">
            No appointments have been assigned to you yet.
        </div>

    <?php endif; ?>

</div>

</body>
</html>