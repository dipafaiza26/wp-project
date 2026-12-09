<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = (int) $_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'] ?? ''));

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

// Available staff
$staffStmt = $pdo->prepare(
    "SELECT user_id, name
     FROM users
     WHERE role = 'staff'
     ORDER BY name"
);

$staffStmt->execute();
$staffList = $staffStmt->fetchAll();

// Load appointment for editing
$editAppointment = null;

if (isset($_GET['edit'])) {

    $edit_id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

    if ($edit_id) {

        $editStmt = $pdo->prepare(
            "SELECT *
             FROM appointments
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

    // DELETE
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

    // CREATE OR UPDATE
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
                (
                    $dateErrors['warning_count'] > 0 ||
                    $dateErrors['error_count'] > 0
                )) ||
                $appointmentDate->format('Y-m-d\TH:i') !== $appointment_input
            ) {

                $message = "Please enter a valid date and time.";
                $messageType = "danger";

            } elseif ($appointmentDate <= new DateTime()) {

                $message = "Appointment must be in the future.";
                $messageType = "danger";

            } else {

                // Verify staff member
                $checkStaff = $pdo->prepare(
                    "SELECT user_id
                     FROM users
                     WHERE user_id = ?
                     AND role = 'staff'"
                );

                $checkStaff->execute([$staff_id]);

                if (!$checkStaff->fetch()) {

                    $message = "Invalid staff member.";
                    $messageType = "danger";

                } else {

                    $appointment_at = $appointmentDate->format(
                        'Y-m-d H:i:s'
                    );

                    // CREATE
                    if ($action === 'create') {

                        $insert = $pdo->prepare(
                            "INSERT INTO appointments
                            (
                                user_id,
                                staff_id,
                                subject,
                                appointment_at,
                                notes
                            )
                            VALUES (?, ?, ?, ?, ?)"
                        );

                        $insert->execute([
                            $user_id,
                            $staff_id,
                            $subject,
                            $appointment_at,
                            $notes
                        ]);

                        // ==================================
                        // AUTOMATIC STAFF NOTIFICATION
                        // ==================================

                        $userStmt = $pdo->prepare(
                            "SELECT name FROM users WHERE user_id = ?"
                        );

                        $userStmt->execute([$user_id]);
                        $userName = $userStmt->fetchColumn();

                        $notificationTitle = "New Appointment Request";

                        $notificationBody =
                            $userName . " has booked an appointment: " .
                            $subject . " on " .
                            date('d M Y, h:i A', strtotime($appointment_at));

                        $notificationStmt = $pdo->prepare(
                            "INSERT INTO notifications
                            (user_id, title, body, type)
                            VALUES (?, ?, ?, ?)"
                        );

                        $notificationStmt->execute([
                            $staff_id,
                            $notificationTitle,
                            $notificationBody,
                            'general'
                        ]);

                        header("Location: appointment.php?booked=1");
                        exit;
                    }

                    // UPDATE
                    elseif ($action === 'update' && $appointment_id) {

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

                        // Verify if appointment still exists
                        $verify = $pdo->prepare(
                            "SELECT appointment_id
                             FROM appointments
                             WHERE appointment_id = ?
                             AND user_id = ?
                             AND status = 'pending'"
                        );

                        $verify->execute([
                            $appointment_id,
                            $user_id
                        ]);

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

// ======================================
// APPOINTMENT SEARCH AND FILTER
// ======================================

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$allowedStatuses = [
    'pending',
    'approved',
    'completed',
    'cancelled'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// Validate date filter
if ($dateFilter !== '') {

    $dateObject = DateTime::createFromFormat('!Y-m-d', $dateFilter);

    $dateErrors = DateTime::getLastErrors();

    if (
        !$dateObject ||
        ($dateErrors !== false &&
        (
            $dateErrors['warning_count'] > 0 ||
            $dateErrors['error_count'] > 0
        )) ||
        $dateObject->format('Y-m-d') !== $dateFilter
    ) {
        $dateFilter = '';
    }
}

// Build SQL conditions
$where = ["a.user_id = ?"];
$params = [$user_id];

if ($search !== '') {

    $where[] = "(a.subject LIKE ? OR s.name LIKE ?)";

    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($statusFilter !== '') {

    $where[] = "a.status = ?";
    $params[] = $statusFilter;
}

if ($dateFilter !== '') {

    $where[] = "DATE(a.appointment_at) = ?";
    $params[] = $dateFilter;
}

$whereSQL = implode(" AND ", $where);

// ======================================
// PAGINATION
// ======================================

$limit = 5;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = max(1, $page ?: 1);

// Count matching appointments
$countStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM appointments a
     JOIN users s ON a.staff_id = s.user_id
     WHERE $whereSQL"
);

$countStmt->execute($params);

$totalAppointments = (int) $countStmt->fetchColumn();

$totalPages = max(
    1,
    (int) ceil($totalAppointments / $limit)
);

$page = min($page, $totalPages);

$offset = ($page - 1) * $limit;

// ======================================
// FETCH FILTERED APPOINTMENTS
// ======================================

$historyStmt = $pdo->prepare(
    "SELECT a.*, s.name AS staff_name
     FROM appointments a
     JOIN users s ON a.staff_id = s.user_id
     WHERE $whereSQL
     ORDER BY a.created_at DESC
     LIMIT ? OFFSET ?"
);

$paramIndex = 1;

foreach ($params as $value) {

    $type = is_int($value)
        ? PDO::PARAM_INT
        : PDO::PARAM_STR;

    $historyStmt->bindValue($paramIndex, $value, $type);

    $paramIndex++;
}

$historyStmt->bindValue($paramIndex, $limit, PDO::PARAM_INT);
$historyStmt->bindValue($paramIndex + 1, $offset, PDO::PARAM_INT);

$historyStmt->execute();

$appointments = $historyStmt->fetchAll();

// Preserve filters in pagination links
$queryParams = [];

if ($search !== '') {
    $queryParams['search'] = $search;
}

if ($statusFilter !== '') {
    $queryParams['status'] = $statusFilter;
}

if ($dateFilter !== '') {
    $queryParams['date'] = $dateFilter;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Appointments - HearEase</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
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

    <!-- APPOINTMENT FORM -->

    <div class="card shadow p-4 mx-auto mb-5"
         style="max-width: 650px;">

        <h2 class="text-center mb-2">

            <?php
            echo $editAppointment
                ? 'Update Appointment'
                : 'Book an Appointment';
            ?>

        </h2>

        <p class="text-center text-muted mb-4">
            Schedule an appointment with our staff.
        </p>

        <?php if ($message): ?>

            <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>">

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
                           value="<?php echo (int) $editAppointment['appointment_id']; ?>">

                <?php endif; ?>

                <div class="mb-3">

                    <label class="form-label">Select Staff</label>

                    <select name="staff_id" class="form-select" required>

                        <option value="">Choose a staff member</option>

                        <?php foreach ($staffList as $staff): ?>

                            <option
                                value="<?php echo (int) $staff['user_id']; ?>"
                                <?php
                                echo (
                                    $editAppointment &&
                                    $editAppointment['staff_id'] == $staff['user_id']
                                ) ? 'selected' : '';
                                ?>>

                                <?php echo htmlspecialchars($staff['name']); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label class="form-label">Appointment Subject</label>

                    <input
                        type="text"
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

                    <input
                        type="datetime-local"
                        name="appointment_at"
                        class="form-control"
                        value="<?php
                        echo $editAppointment
                            ? date(
                                'Y-m-d\TH:i',
                                strtotime($editAppointment['appointment_at'])
                            )
                            : '';
                        ?>"
                        required>

                </div>

                <div class="mb-4">

                    <label class="form-label">Additional Notes</label>

                    <textarea
                        name="notes"
                        class="form-control"
                        rows="4"
                        placeholder="Additional information"><?php
                        echo htmlspecialchars($editAppointment['notes'] ?? '');
                        ?></textarea>

                </div>

                <button type="submit" class="btn btn-primary w-100">

                    <?php
                    echo $editAppointment
                        ? 'Update Appointment'
                        : 'Book Appointment';
                    ?>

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

    <!-- APPOINTMENT HISTORY -->

    <h3 class="mb-4">My Appointment History</h3>

    <!-- SEARCH AND FILTER -->

    <div class="card shadow-sm p-3 mb-4">

        <form method="GET">

            <div class="row g-3">

                <div class="col-md-4">

                    <label class="form-label">Search Appointment</label>

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search subject or staff name"
                        value="<?php echo htmlspecialchars($search); ?>">

                </div>

                <div class="col-md-3">

                    <label class="form-label">Filter by Status</label>

                    <select name="status" class="form-select">

                        <option value="">All Statuses</option>

                        <option value="pending"
                            <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>
                            Pending
                        </option>

                        <option value="approved"
                            <?php echo $statusFilter === 'approved' ? 'selected' : ''; ?>>
                            Approved
                        </option>

                        <option value="completed"
                            <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>
                            Completed
                        </option>

                        <option value="cancelled"
                            <?php echo $statusFilter === 'cancelled' ? 'selected' : ''; ?>>
                            Cancelled
                        </option>

                    </select>

                </div>

                <div class="col-md-3">

                    <label class="form-label">Filter by Date</label>

                    <input
                        type="date"
                        name="date"
                        class="form-control"
                        value="<?php echo htmlspecialchars($dateFilter); ?>">

                </div>

                <div class="col-md-2 d-flex align-items-end">

                    <button type="submit" class="btn btn-primary w-100">
                        Search
                    </button>

                </div>

            </div>

            <div class="mt-3">

                <a href="appointment.php"
                   class="btn btn-outline-secondary btn-sm">
                    Clear Filters
                </a>

            </div>

        </form>

    </div>

    <!-- RESULTS -->

    <div class="mb-3 text-muted">

        Showing <?php echo count($appointments); ?>

        of <?php echo $totalAppointments; ?>

        appointments

    </div>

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

                                <?php
                                echo date(
                                    'd M Y, h:i A',
                                    strtotime($appointment['appointment_at'])
                                );
                                ?>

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

                                    <a
                                        href="appointment.php?edit=<?php echo (int) $appointment['appointment_id']; ?>"
                                        class="btn btn-sm btn-warning mb-1">
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Are you sure you want to delete this appointment?');">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete">

                                        <input
                                            type="hidden"
                                            name="appointment_id"
                                            value="<?php echo (int) $appointment['appointment_id']; ?>">

                                        <button
                                            type="submit"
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

        <!-- PAGINATION -->

        <?php if ($totalPages > 1): ?>

            <nav aria-label="Appointment pagination">

                <ul class="pagination justify-content-center">

                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">

                        <a
                            class="page-link"
                            href="?<?php
                            echo htmlspecialchars(
                                http_build_query(
                                    array_merge(
                                        $queryParams,
                                        ['page' => max(1, $page - 1)]
                                    )
                                )
                            );
                            ?>">
                            Previous
                        </a>

                    </li>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">

                            <a
                                class="page-link"
                                href="?<?php
                                echo htmlspecialchars(
                                    http_build_query(
                                        array_merge(
                                            $queryParams,
                                            ['page' => $i]
                                        )
                                    )
                                );
                                ?>">
                                <?php echo $i; ?>
                            </a>

                        </li>

                    <?php endfor; ?>

                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">

                        <a
                            class="page-link"
                            href="?<?php
                            echo htmlspecialchars(
                                http_build_query(
                                    array_merge(
                                        $queryParams,
                                        ['page' => min($totalPages, $page + 1)]
                                    )
                                )
                            );
                            ?>">
                            Next
                        </a>

                    </li>

                </ul>

            </nav>

        <?php endif; ?>

    <?php else: ?>

        <div class="alert alert-info">
            No appointments found matching your search or filters.
        </div>

    <?php endif; ?>

</div>

</body>
</html>