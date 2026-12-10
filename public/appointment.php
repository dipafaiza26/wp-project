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

                        // Automatic staff notification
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

// Search and Filter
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

// Validate date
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

// SQL conditions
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

// Pagination
$limit = 5;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = max(1, $page ?: 1);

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

// Fetch appointments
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

// Preserve filters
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

    <title>Appointments | HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        :root {
            --primary: #0F8790;
            --primary-dark: #164E63;
            --secondary: #E5F3F1;
            --background: #F1F7F7;
            --surface: #FFFFFF;
            --text: #263449;
            --muted: #718096;
            --border: #DCE7E8;
            --shadow: 0 8px 25px rgba(22,78,99,0.08);
        }

        [data-theme="dark"] {
            --primary: #65C2BA;
            --primary-dark: #9FE5D9;
            --secondary: #263F49;
            --background: #111F25;
            --surface: #1C3038;
            --text: #F1F7F7;
            --muted: #A9C1C5;
            --border: #34505A;
            --shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: var(--background);
            color: var(--text);
            font-family: "Segoe UI", Arial, sans-serif;
            min-height: 100vh;
            transition: .25s;
        }

        /* Navbar */

        .appointment-navbar {
            background: #164E63;
            padding: 14px 0;
            box-shadow: 0 3px 12px rgba(22,78,99,.12);
        }

        .appointment-navbar .navbar-brand {
            color: #FFFFFF;
            font-size: 23px;
            font-weight: 800;
        }

        .appointment-navbar .btn {
            border-radius: 8px;
            font-weight: 600;
        }

        /* Main */

        .appointment-container {
            max-width: 1250px;
            margin: auto;
            padding: 35px 20px 60px;
        }

        .page-heading {
            margin-bottom: 28px;
        }

        .page-heading h1 {
            color: var(--primary-dark);
            font-size: 29px;
            font-weight: 750;
        }

        [data-theme="dark"] .page-heading h1 {
            color: var(--text);
        }

        .page-heading p {
            color: var(--muted);
        }

        /* Cards */

        .appointment-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 28px;
        }

        .appointment-card-header {
            background: #164E63;
            color: #FFFFFF;
            padding: 17px 22px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .appointment-card-header h4 {
            color: #FFFFFF;
            font-size: 17px;
            font-weight: 700;
            margin: 0;
        }

        .appointment-card-body {
            padding: 25px;
        }

        .heading-icon {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,.13);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 19px;
        }

        /* Forms */

        .form-label {
            color: var(--text);
            font-size: 14px;
            font-weight: 650;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            background: var(--background);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 11px 13px;
            min-height: 46px;
        }

        textarea.form-control {
            min-height: 110px;
        }

        .form-control:focus,
        .form-select:focus {
            background: var(--surface);
            color: var(--text);
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(15,135,144,.13);
        }

        .form-control::placeholder {
            color: var(--muted);
        }

        /* Buttons */

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            color: #FFFFFF;
            font-weight: 650;
            border-radius: 8px;
            padding: 10px 17px;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            color: #FFFFFF;
        }

        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: #FFFFFF;
        }

        .btn-warning {
            font-weight: 600;
        }

        .btn-danger {
            font-weight: 600;
        }

        /* Table */

        .table-responsive {
            border-radius: 10px;
        }

        .appointment-table {
            color: var(--text);
            margin-bottom: 0;
            vertical-align: middle;
        }

        .appointment-table thead th {
            background: var(--secondary);
            color: var(--primary-dark);
            border-color: var(--border);
            padding: 15px;
            font-size: 13px;
            white-space: nowrap;
        }

        [data-theme="dark"] .appointment-table thead th {
            color: var(--text);
        }

        .appointment-table td {
            background: var(--surface);
            color: var(--text);
            border-color: var(--border);
            padding: 15px;
            font-size: 14px;
        }

        .appointment-table tbody tr:hover td {
            background: var(--secondary);
        }

        /* Status */

        .status-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 650;
            text-transform: capitalize;
        }

        .status-pending {
            background: #FFF0CC;
            color: #875A00;
        }

        .status-approved {
            background: #DDF4E7;
            color: #187344;
        }

        .status-completed {
            background: #DDEBFF;
            color: #2457A7;
        }

        .status-cancelled {
            background: #FFE1E3;
            color: #B42332;
        }

        /* Pagination */

        .pagination {
            gap: 5px;
        }

        .page-link {
            color: var(--primary);
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 7px !important;
        }

        .page-link:hover {
            background: var(--secondary);
            color: var(--primary-dark);
        }

        .page-item.active .page-link {
            background: var(--primary);
            border-color: var(--primary);
            color: #FFFFFF;
        }

        .page-item.disabled .page-link {
            background: var(--background);
            color: var(--muted);
        }

        /* Empty */

        .empty-state {
            background: var(--surface);
            border: 1px dashed var(--border);
            padding: 45px 20px;
            border-radius: 14px;
            text-align: center;
        }

        .empty-state i {
            color: var(--primary);
            font-size: 45px;
        }

        .empty-state h5 {
            color: var(--primary-dark);
            font-weight: 700;
            margin-top: 15px;
        }

        [data-theme="dark"] .empty-state h5 {
            color: var(--text);
        }

        .empty-state p {
            color: var(--muted);
        }

        /* Footer */

        .appointment-footer {
            background: var(--surface);
            color: var(--muted);
            border-top: 1px solid var(--border);
            text-align: center;
            padding: 18px;
            font-size: 13px;
        }

        /* Dark Mode Bootstrap */

        [data-theme="dark"] .alert {
            border-color: var(--border);
        }

        [data-theme="dark"] .text-muted {
            color: var(--muted) !important;
        }

        [data-theme="dark"] .form-select option {
            background: var(--surface);
            color: var(--text);
        }

        /* Responsive */

        @media (max-width: 768px) {

            .appointment-container {
                padding: 25px 13px 40px;
            }

            .page-heading h1 {
                font-size: 24px;
            }

            .appointment-card-body {
                padding: 18px;
            }

            .appointment-table {
                font-size: 12px;
            }

            .appointment-table td,
            .appointment-table th {
                padding: 11px;
            }

            .appointment-card-header {
                padding: 15px;
            }

        }

        @media (max-width: 576px) {

            .appointment-navbar .navbar-brand {
                font-size: 19px;
            }

            .appointment-navbar .btn {
                font-size: 12px;
                padding: 7px 10px;
            }

            .page-heading h1 {
                font-size: 22px;
            }

            .appointment-card-body {
                padding: 15px;
            }

            .appointment-table {
                min-width: 700px;
            }

        }

    </style>

</head>

<body>

<!-- Navbar -->

<nav class="navbar appointment-navbar">

    <div class="container">

        <a class="navbar-brand" href="dashboard.php">
            <i class="bi bi-heart-pulse me-2"></i>HearEase
        </a>

        <div class="d-flex align-items-center gap-2">

            <!-- Dark Mode Toggle -->

            <button type="button"
                    id="themeToggle"
                    class="btn btn-outline-light btn-sm"
                    aria-label="Toggle dark mode">

                <i class="bi bi-moon-stars-fill" id="themeIcon"></i>

                <span id="themeText">Dark Mode</span>

            </button>

            <a href="dashboard.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left me-1"></i>
                Dashboard
            </a>

        </div>

    </div>

</nav>

<main class="appointment-container">

    <!-- Page Heading -->

    <div class="page-heading">

        <h1>
            <i class="bi bi-calendar-check me-2"></i>
            Appointment Management
        </h1>

        <p>
            Book, manage and track your appointments with our staff.
        </p>

    </div>

    <!-- Messages -->

    <?php if ($message): ?>

        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show">

            <i class="bi bi-info-circle me-2"></i>

            <?php echo htmlspecialchars($message); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>

    <!-- Appointment Form -->

    <section class="appointment-card">

        <div class="appointment-card-header">

            <div class="heading-icon">
                <i class="bi bi-calendar-plus"></i>
            </div>

            <h4>
                <?php
                echo $editAppointment
                    ? 'Update Appointment'
                    : 'Book an Appointment';
                ?>
            </h4>

        </div>

        <div class="appointment-card-body">

            <p class="text-muted mb-4">
                Complete the information below to schedule your appointment.
            </p>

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

                    <div class="row g-4">

                        <div class="col-md-6">

                            <label class="form-label">
                                <i class="bi bi-person-badge me-1"></i>
                                Select Staff
                            </label>

                            <select name="staff_id"
                                    class="form-select"
                                    required>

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

                        <div class="col-md-6">

                            <label class="form-label">
                                <i class="bi bi-card-text me-1"></i>
                                Appointment Subject
                            </label>

                            <input
                                type="text"
                                name="subject"
                                class="form-control"
                                maxlength="150"
                                placeholder="Enter appointment subject"
                                value="<?php echo htmlspecialchars($editAppointment['subject'] ?? ''); ?>"
                                required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                <i class="bi bi-calendar-event me-1"></i>
                                Appointment Date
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

                        <div class="col-12">

                            <label class="form-label">
                                <i class="bi bi-pencil-square me-1"></i>
                                Additional Notes
                            </label>

                            <textarea
                                name="notes"
                                class="form-control"
                                rows="4"
                                placeholder="Write any additional information here..."><?php
                                echo htmlspecialchars($editAppointment['notes'] ?? '');
                                ?></textarea>

                        </div>

                        <div class="col-12">

                            <button type="submit"
                                    class="btn btn-primary w-100">

                                <i class="bi bi-check-circle me-2"></i>

                                <?php
                                echo $editAppointment
                                    ? 'Update Appointment'
                                    : 'Book Appointment';
                                ?>

                            </button>

                            <?php if ($editAppointment): ?>

                                <a href="appointment.php"
                                   class="btn btn-outline-secondary w-100 mt-2">

                                    Cancel Edit

                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                </form>

            <?php else: ?>

                <div class="alert alert-warning mb-0">

                    <i class="bi bi-exclamation-triangle me-2"></i>

                    No staff members are available yet.

                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- Appointment History -->

    <section>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

            <div>

                <h3 class="fw-bold mb-1" style="color:var(--primary-dark);">
                    <i class="bi bi-clock-history me-2"></i>
                    My Appointment History
                </h3>

                <p class="text-muted mb-0">
                    View and manage your appointment records.
                </p>

            </div>

            <span class="badge rounded-pill"
                  style="background:var(--secondary);color:var(--primary);padding:10px 15px;">

                <?php echo $totalAppointments; ?> Appointments

            </span>

        </div>

        <!-- Search and Filter -->

        <div class="appointment-card">

            <div class="appointment-card-header">

                <div class="heading-icon">
                    <i class="bi bi-funnel"></i>
                </div>

                <h4>Search & Filter Appointments</h4>

            </div>

            <div class="appointment-card-body">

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

                            <button type="submit"
                                    class="btn btn-primary w-100">

                                <i class="bi bi-search me-1"></i>
                                Search

                            </button>

                        </div>

                    </div>

                    <div class="mt-3">

                        <a href="appointment.php"
                           class="btn btn-outline-secondary btn-sm">

                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            Clear Filters

                        </a>

                    </div>

                </form>

            </div>

        </div>

        <!-- Results -->

        <div class="d-flex justify-content-between align-items-center mb-3">

            <small class="text-muted">

                Showing <strong><?php echo count($appointments); ?></strong>
                of <strong><?php echo $totalAppointments; ?></strong>
                appointments

            </small>

        </div>

        <?php if (count($appointments) > 0): ?>

            <div class="appointment-card">

                <div class="table-responsive">

                    <table class="table appointment-table">

                        <thead>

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

                                        <strong>
                                            <?php echo htmlspecialchars($appointment['subject']); ?>
                                        </strong>

                                    </td>

                                    <td>

                                        <i class="bi bi-person-circle me-1"
                                           style="color:var(--primary);"></i>

                                        <?php echo htmlspecialchars($appointment['staff_name']); ?>

                                    </td>

                                    <td>

                                        <i class="bi bi-calendar3 me-1"
                                           style="color:var(--primary);"></i>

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

                                        $statusClass = 'secondary';

                                        if ($status === 'pending') {
                                            $statusClass = 'pending';
                                        } elseif ($status === 'approved') {
                                            $statusClass = 'approved';
                                        } elseif ($status === 'completed') {
                                            $statusClass = 'completed';
                                        } elseif ($status === 'cancelled') {
                                            $statusClass = 'cancelled';
                                        }

                                        ?>

                                        <span class="status-badge status-<?php echo $statusClass; ?>">

                                            <?php echo htmlspecialchars(ucfirst($status)); ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?php if ($status === 'pending'): ?>

                                            <a
                                                href="appointment.php?edit=<?php echo (int) $appointment['appointment_id']; ?>"
                                                class="btn btn-warning btn-sm mb-1">

                                                <i class="bi bi-pencil-square"></i>
                                                Edit

                                            </a>

                                            <form
                                                method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Are you sure you want to delete this appointment?');">

                                                <input type="hidden"
                                                       name="action"
                                                       value="delete">

                                                <input type="hidden"
                                                       name="appointment_id"
                                                       value="<?php echo (int) $appointment['appointment_id']; ?>">

                                                <button type="submit"
                                                        class="btn btn-danger btn-sm mb-1">

                                                    <i class="bi bi-trash"></i>
                                                    Delete

                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <small class="text-muted">
                                                No actions available
                                            </small>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <!-- Pagination -->

            <?php if ($totalPages > 1): ?>

                <nav aria-label="Appointment pagination">

                    <ul class="pagination justify-content-center flex-wrap">

                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">

                            <a class="page-link"
                               href="?<?php
                               echo htmlspecialchars(
                                   http_build_query(
                                       array_merge(
                                           $queryParams,
                                           ['page' => max(1, $page - 1)]
                                       )
                                   )
                               ); ?>">

                                Previous

                            </a>

                        </li>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                            <li class="page-item <?php echo $page === $i ? 'active' : ''; ?>">

                                <a class="page-link"
                                   href="?<?php
                                   echo htmlspecialchars(
                                       http_build_query(
                                           array_merge(
                                               $queryParams,
                                               ['page' => $i]
                                           )
                                       )
                                   ); ?>">

                                    <?php echo $i; ?>

                                </a>

                            </li>

                        <?php endfor; ?>

                        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">

                            <a class="page-link"
                               href="?<?php
                               echo htmlspecialchars(
                                   http_build_query(
                                       array_merge(
                                           $queryParams,
                                           ['page' => min($totalPages, $page + 1)]
                                       )
                                   )
                               ); ?>">

                                Next

                            </a>

                        </li>

                    </ul>

                </nav>

            <?php endif; ?>

        <?php else: ?>

            <div class="empty-state">

                <i class="bi bi-calendar-x"></i>

                <h5>No Appointments Found</h5>

                <p>
                    No appointments match your current search or filters.
                </p>

                <a href="appointment.php" class="btn btn-outline-primary">

                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    View All Appointments

                </a>

            </div>

        <?php endif; ?>

    </section>

</main>

<footer class="appointment-footer">

    <strong>HearEase</strong> - Deaf Community Support System

    <p class="mb-0 mt-1">
        Making communication and support more accessible.
    </p>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Dark Mode / Light Mode -->

<script>

    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const themeText = document.getElementById('themeText');

    function applyTheme(theme) {

        document.documentElement.setAttribute('data-theme', theme);

        localStorage.setItem('hearease-theme', theme);

        if (theme === 'dark') {

            themeIcon.className = 'bi bi-sun-fill';
            themeText.textContent = 'Light Mode';

        } else {

            themeIcon.className = 'bi bi-moon-stars-fill';
            themeText.textContent = 'Dark Mode';

        }
    }

    // Load previously saved theme
    const savedTheme = localStorage.getItem('hearease-theme') || 'light';

    applyTheme(savedTheme);

    // Toggle theme
    themeToggle.addEventListener('click', function () {

        const currentTheme =
            document.documentElement.getAttribute('data-theme');

        applyTheme(currentTheme === 'dark' ? 'light' : 'dark');

    });

</script>

</body>
</html>