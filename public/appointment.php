<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

if (!in_array($role, ['user', 'family'], true)) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$messageType = "";

if (isset($_GET['booked'])) {
    $message = "Appointment booked successfully!";
    $messageType = "success";
} elseif (isset($_GET['updated'])) {
    $message = "Appointment updated successfully!";
    $messageType = "success";
} elseif (isset($_GET['deleted'])) {
    $message = "Appointment deleted successfully!";
    $messageType = "success";
}

// Get available staff
$staffStmt = $pdo->prepare(
    "SELECT user_id, name FROM users
     WHERE role = 'staff' ORDER BY name"
);
$staffStmt->execute();
$staffList = $staffStmt->fetchAll();

// Load appointment for editing
$editAppointment = null;

if (isset($_GET['edit'])) {

    $edit_id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

    if ($edit_id) {

        $editStmt = $pdo->prepare(
            "SELECT * FROM appointments
             WHERE appointment_id = ?
             AND user_id = ?
             AND status = 'pending'"
        );

        $editStmt->execute([$edit_id, $user_id]);
        $editAppointment = $editStmt->fetch();

        if (!$editAppointment) {
            $message = "Appointment cannot be edited.";
            $messageType = "danger";
        }

    }
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    $appointment_id = filter_input(
        INPUT_POST,
        'appointment_id',
        FILTER_VALIDATE_INT
    );

    // DELETE APPOINTMENT
    if ($action === 'delete') {

        if (!$appointment_id) {
            $message = "Invalid appointment.";
            $messageType = "danger";
        } else {

            $deleteStmt = $pdo->prepare(
                "DELETE FROM appointments
                 WHERE appointment_id = ?
                 AND user_id = ?
                 AND status = 'pending'"
            );

            $deleteStmt->execute([$appointment_id, $user_id]);

            if ($deleteStmt->rowCount() > 0) {
                header("Location: appointment.php?deleted=1");
                exit;
            } else {
                $message = "Appointment cannot be deleted.";
                $messageType = "danger";
            }
        }

    }

    // CREATE OR UPDATE APPOINTMENT
    elseif (in_array($action, ['create', 'update'], true)) {

        $staff_id = filter_input(
            INPUT_POST,
            'staff_id',
            FILTER_VALIDATE_INT
        );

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

                $message = "Please enter a valid date and time.";
                $messageType = "danger";

            } elseif ($appointmentDate <= new DateTime()) {

                $message = "Appointment must be in the future.";
                $messageType = "danger";

            } else {

                // Verify staff
                $checkStaff = $pdo->prepare(
                    "SELECT user_id FROM users
                     WHERE user_id = ? AND role = 'staff'"
                );

                $checkStaff->execute([$staff_id]);

                if (!$checkStaff->fetch()) {

                    $message = "Invalid staff member.";
                    $messageType = "danger";

                } else {

                    $appointment_at = $appointmentDate->format(
                        'Y-m-d H:i:s'
                    );

                    if ($action === 'create') {

                        // CREATE
                        $insert = $pdo->prepare(
                            "INSERT INTO appointments
                            (user_id, staff_id, subject,
                             appointment_at, notes)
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

                    } elseif ($action === 'update' && $appointment_id) {

                        // UPDATE
                        $update = $pdo->prepare(
                            "UPDATE appointments
                             SET staff_id = ?,
                                 subject = ?,
                                 appointment_at = ?,
                                 notes = ?
                             WHERE appointment_id = ?
                             AND user_id = ?
                             AND status = 'pending'"
                        );

                        $update->execute([
                            $staff_id,
                            $subject,
                            $appointment_at,
                            $notes,
                            $appointment_id,
                            $user_id
                        ]);

                        if ($update->rowCount() > 0) {
                            header("Location: appointment.php?updated=1");
                            exit;
                        }

                        // Check if record still exists and belongs to user
                        $verify = $pdo->prepare(
                            "SELECT appointment_id FROM appointments
                             WHERE appointment_id = ?
                             AND user_id = ?
                             AND status = 'pending'"
                        );

                        $verify->execute([$appointment_id, $user_id]);

                        if ($verify->fetch()) {
                            header("Location: appointment.php?updated=1");
                            exit;
                        }

                        $message = "Appointment cannot be updated.";
                        $messageType = "danger";
                    }
                }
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

    <!-- Appointment Form -->

    <div class="card shadow p-4 mx-auto mb-5"
         style="max-width: 650px;">

        <h2 class="text-center mb-2">

            <?php echo $editAppointment
                ? 'Update Appointment'
                : 'Book an Appointment'; ?>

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

                <input type="hidden"
                       name="action"
                       value="<?php echo $editAppointment ? 'update' : 'create'; ?>">

                <?php if ($editAppointment): ?>

                    <input type="hidden"
                           name="appointment_id"
                           value="<?php echo $editAppointment['appointment_id']; ?>">

                <?php endif; ?>

                <div class="mb-3">

                    <label class="form-label">
                        Select Staff
                    </label>

                    <select name="staff_id" class="form-select" required>

                        <option value="">Choose a staff member</option>

                        <?php foreach ($staffList as $staff): ?>

                            <option
                                value="<?php echo $staff['user_id']; ?>"
                                <?php echo (
                                    $editAppointment &&
                                    $editAppointment['staff_id'] == $staff['user_id']
                                ) ? 'selected' : ''; ?>>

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
                           value="<?php echo htmlspecialchars($editAppointment['subject'] ?? ''); ?>"
                           required>

                </div>

                <div class="mb-3">

                    <label class="form-label">
                        Appointment Date and Time
                    </label>

                    <input type="datetime-local"
                           name="appointment_at"
                           class="form-control"
                           value="<?php
                           echo $editAppointment
                               ? date('Y-m-d\TH:i', strtotime($editAppointment['appointment_at']))
                               : '';
                           ?>"
                           required>

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Additional Notes
                    </label>

                    <textarea name="notes"
                              class="form-control"
                              rows="4"
                              placeholder="Additional information"><?php echo htmlspecialchars($editAppointment['notes'] ?? ''); ?></textarea>

                </div>

                <button type="submit" class="btn btn-primary w-100">

                    <?php echo $editAppointment
                        ? 'Update Appointment'
                        : 'Book Appointment'; ?>

                </button>

                <?php if ($editAppointment): ?>

                    <a href="appointment.php"
                       class="btn btn-secondary w-100 mt-2">

                        Cancel Edit

                    </a>

                <?php endif; ?>

            </form>

        <?php else: ?>

            <div class="alert alert-warning">
                No staff members are available yet.
            </div>

        <?php endif; ?>

    </div>


    <!-- Appointment History -->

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
                        <th>Actions</th>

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

                            <td>

                                <?php if ($status === 'pending'): ?>

                                    <!-- UPDATE BUTTON -->

                                    <a href="appointment.php?edit=<?php echo $appointment['appointment_id']; ?>"
                                       class="btn btn-sm btn-warning mb-1">

                                        Edit

                                    </a>

                                    <!-- DELETE BUTTON -->

                                    <form method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to delete this appointment?');">

                                        <input type="hidden"
                                               name="action"
                                               value="delete">

                                        <input type="hidden"
                                               name="appointment_id"
                                               value="<?php echo $appointment['appointment_id']; ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-danger mb-1">

                                            Delete

                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="text-muted">
                                        No actions available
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
            You have not booked any appointments yet.
        </div>

    <?php endif; ?>

</div>

</body>
</html>