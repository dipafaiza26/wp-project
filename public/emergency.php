<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = (int) $_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'] ?? ''));

$isAdminOrStaff = in_array($role, ['admin', 'staff'], true);
$isUser = in_array($role, ['user', 'family'], true);

if (!$isAdminOrStaff && !$isUser) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$messageType = "";

// ======================================
// HANDLE EMERGENCY ACTIONS
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // USER SEND EMERGENCY ALERT
    if ($action === 'send' && $isUser) {

        $emergencyMessage = trim($_POST['message'] ?? '');

        if ($emergencyMessage === '') {

            $message = "Please enter an emergency message.";
            $messageType = "danger";

        } elseif (strlen($emergencyMessage) > 2000) {

            $message = "Message must not exceed 2000 characters.";
            $messageType = "danger";

        } else {

            $insert = $pdo->prepare(
                "INSERT INTO emergency_alerts
                (user_id, message)
                VALUES (?, ?)"
            );

            $insert->execute([
                $user_id,
                $emergencyMessage
            ]);

            header("Location: emergency.php?sent=1");
            exit;
        }
    }

    // ADMIN OR STAFF RESOLVE ALERT
    elseif ($action === 'resolve' && $isAdminOrStaff) {

        $alert_id = filter_input(
            INPUT_POST,
            'alert_id',
            FILTER_VALIDATE_INT
        );

        if (!$alert_id) {

            $message = "Invalid alert.";
            $messageType = "danger";

        } else {

            $update = $pdo->prepare(
                "UPDATE emergency_alerts
                 SET status = 'resolved'
                 WHERE alert_id = ?
                 AND status = 'pending'"
            );

            $update->execute([$alert_id]);

            header("Location: emergency.php?resolved=1");
            exit;
        }
    }
}

// ======================================
// SUCCESS MESSAGES
// ======================================

if (isset($_GET['sent'])) {
    $message = "Emergency alert sent successfully!";
    $messageType = "success";
}

if (isset($_GET['resolved'])) {
    $message = "Emergency alert resolved successfully!";
    $messageType = "success";
}

// ======================================
// FETCH EMERGENCY ALERTS
// ======================================

$alerts = [];

if ($isAdminOrStaff) {

    $alertStmt = $pdo->prepare(
        "SELECT
            e.alert_id,
            e.user_id,
            e.message,
            e.status,
            e.created_at,
            u.name AS user_name
         FROM emergency_alerts e
         JOIN users u ON e.user_id = u.user_id
         ORDER BY
            CASE WHEN e.status = 'pending' THEN 0 ELSE 1 END,
            e.created_at DESC"
    );

    $alertStmt->execute();

    $alerts = $alertStmt->fetchAll();

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Emergency Alerts - HearEase</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-danger">

    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            HearEase
        </a>

        <a href="dashboard.php"
           class="btn btn-outline-light btn-sm">
            Back to Dashboard
        </a>

    </div>

</nav>

<div class="container mt-5 mb-5">

    <div class="card shadow p-4 mb-4">

        <h2 class="text-center text-danger mb-3">
            Emergency Alert System
        </h2>

        <p class="text-center text-muted">
            HearEase Emergency Support
        </p>

        <?php if ($message): ?>

            <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>

        <?php if ($isUser): ?>

            <h4 class="mb-3">
                Send an Emergency Alert
            </h4>

            <form method="POST">

                <input type="hidden"
                       name="action"
                       value="send">

                <div class="mb-3">

                    <label class="form-label">
                        Describe Your Emergency
                    </label>

                    <textarea
                        name="message"
                        class="form-control"
                        rows="5"
                        maxlength="2000"
                        placeholder="Describe your emergency situation..."
                        required></textarea>

                </div>

                <button type="submit"
                        class="btn btn-danger w-100"
                        onclick="return confirm('Are you sure you want to send this emergency alert?');">

                    Send Emergency Alert

                </button>

            </form>

            <div class="alert alert-warning mt-3 mb-0">

                <strong>Important:</strong>
                This alert notifies HearEase Admin and Staff.
                It is not a replacement for emergency services.

            </div>

        <?php endif; ?>

    </div>

    <?php if ($isAdminOrStaff): ?>

        <h3 class="mb-4">
            Emergency Alert Management
        </h3>

        <?php if (count($alerts) > 0): ?>

            <?php foreach ($alerts as $alert): ?>

                <div class="card shadow-sm mb-3">

                    <div class="card-body">

                        <div class="d-flex justify-content-between flex-wrap mb-3">

                            <h5 class="text-danger">
                                Emergency #<?php echo (int) $alert['alert_id']; ?>
                            </h5>

                            <?php if ($alert['status'] === 'pending'): ?>

                                <span class="badge text-bg-danger">
                                    Pending
                                </span>

                            <?php else: ?>

                                <span class="badge text-bg-success">
                                    Resolved
                                </span>

                            <?php endif; ?>

                        </div>

                        <p>
                            <strong>User:</strong>
                            <?php echo htmlspecialchars($alert['user_name']); ?>
                        </p>

                        <p>
                            <strong>Emergency Message:</strong>
                        </p>

                        <div class="bg-light p-3 rounded mb-3">

                            <?php echo nl2br(htmlspecialchars($alert['message'])); ?>

                        </div>

                        <p class="text-muted small">

                            <strong>Submitted:</strong>

                            <?php
                            echo date(
                                'd M Y, h:i A',
                                strtotime($alert['created_at'])
                            );
                            ?>

                        </p>

                        <?php if ($alert['status'] === 'pending'): ?>

                            <form method="POST"
                                  onsubmit="return confirm('Mark this alert as resolved?');">

                                <input type="hidden"
                                       name="action"
                                       value="resolve">

                                <input type="hidden"
                                       name="alert_id"
                                       value="<?php echo (int) $alert['alert_id']; ?>">

                                <button type="submit"
                                        class="btn btn-success">

                                    Mark as Resolved

                                </button>

                            </form>

                        <?php else: ?>

                            <span class="text-success fw-bold">
                                This alert has been resolved.
                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="alert alert-info">
                No emergency alerts found.
            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>