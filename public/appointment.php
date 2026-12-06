<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['user', 'family'])) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$messageType = "";

if (isset($_GET['booked'])) {
    $message = "Appointment request submitted successfully!";
    $messageType = "success";
}

// Get available staff members
$staffStmt = $pdo->prepare(
    "SELECT user_id, name FROM users WHERE role = 'staff' ORDER BY name"
);
$staffStmt->execute();
$staffList = $staffStmt->fetchAll();

// Handle appointment booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $staff_id = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT);
    $subject = trim($_POST['subject'] ?? '');
    $appointment_input = $_POST['appointment_at'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if (!$staff_id || $subject === '' || $appointment_input === '') {

        $message = "Please fill in all required fields.";
        $messageType = "danger";

    } elseif (strlen($subject) > 150) {

        $message = "Subject must not exceed 150 characters.";
        $messageType = "danger";

    } else {

        $appointmentDate = DateTime::createFromFormat(
            'Y-m-d\TH:i',
            $appointment_input
        );

        $dateErrors = DateTime::getLastErrors();

        if (
            !$appointmentDate ||
            ($dateErrors !== false &&
            ($dateErrors['warning_count'] > 0 ||
             $dateErrors['error_count'] > 0)) ||
            $appointmentDate->format('Y-m-d\TH:i') !== $appointment_input
        ) {

            $message = "Please enter a valid appointment date and time.";
            $messageType = "danger";

        } elseif ($appointmentDate <= new DateTime()) {

            $message = "Appointment date and time must be in the future.";
            $messageType = "danger";

        } else {

            // Verify selected staff member
            $checkStaff = $pdo->prepare(
                "SELECT user_id FROM users
                 WHERE user_id = ? AND role = 'staff'"
            );

            $checkStaff->execute([$staff_id]);

            if (!$checkStaff->fetch()) {

                $message = "Please select a valid staff member.";
                $messageType = "danger";

            } else {

                $appointment_at = $appointmentDate->format('Y-m-d H:i:s');

                $insert = $pdo->prepare(
                    "INSERT INTO appointments
                    (user_id, staff_id, subject, appointment_at, notes)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $insert->execute([
                    $user_id,
                    $staff_id,
                    $subject,
                    $appointment_at,
                    $notes
                ]);

                header("Location: appointment.php?booked=1");
                exit;
            }
        }
    }
}

// Get user's appointment history
$historyStmt = $pdo->prepare(
    "SELECT a.*, s.name AS staff_name
     FROM appointments a
     JOIN users s ON a.staff_id = s.user_id
     WHERE a.user_id = ?
     ORDER BY a.created_at DESC"
);

$historyStmt->execute([$user_id]);
$appointments = $historyStmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Appointments - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            HearEase
        </a>

        <a href="dashboard.php" class="btn btn-outline-light btn-sm">
            Back to Dashboard
        </a>

    </div>
</nav>

<div class="container mt-5 mb-5">

    <div class="card shadow p-4 mx-auto mb-5"
         style="max-width: 650px;">

        <h2 class="text-center mb-2">
            Book an Appointment
        </h2>

        <p class="text-center text-muted mb-4">
            Schedule an appointment with our staff.
        </p>

        <?php if ($message): ?>

            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <?php if (count($staffList) > 0): ?>

            <form method="POST">

                <div class="mb-3">

                    <label class="form-label">
                        Select Staff
                    </label>

                    <select name="staff_id" class="form-select" required>

                        <option value="">Choose a staff member</option>

                        <?php foreach ($staffList as $staff): ?>

                            <option value="<?php echo $staff['user_id']; ?>">
                                <?php echo htmlspecialchars($staff['name']); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label class="form-label">
                        Appointment Subject
                    </label>

                    <input type="text"
                           name="subject"
                           class="form-control"
                           maxlength="150"
                           placeholder="Enter appointment subject"
                           required>

                </div>

                <div class="mb-3">

                    <label class="form-label">
                        Appointment Date and Time
                    </label>

                    <input type="datetime-local"
                           name="appointment_at"
                           class="form-control"
                           required>

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Additional Notes
                    </label>

                    <textarea name="notes"
                              class="form-control"
                              rows="4"
                              placeholder="Write additional information (optional)"></textarea>

                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Book Appointment
                </button>

            </form>

        <?php else: ?>

            <div class="alert alert-warning">
                No staff members are available yet.
            </div>

        <?php endif; ?>

    </div>

    <h3 class="mb-4">My Appointment History</h3>

    <?php if (count($appointments) > 0): ?>

        <div class="table-responsive">

            <table class="table table-bordered table-striped bg-white">

                <thead class="table-primary">

                    <tr>
                        <th>Subject</th>
                        <th>Staff</th>
                        <th>Date & Time</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($appointments as $appointment): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($appointment['subject']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($appointment['staff_name']); ?>
                            </td>

                            <td>
                                <?php echo date(
                                    'd M Y, h:i A',
                                    strtotime($appointment['appointment_at'])
                                ); ?>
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

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="alert alert-info">
            You have not booked any appointments yet.
        </div>

    <?php endif; ?>

</div>

</body>
</html>