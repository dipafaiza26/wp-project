<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = (int) $_SESSION['user_id'];

$message = "";
$messageType = "";

/* CSRF TOKEN */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

/* HANDLE MARK AS READ AND DELETE */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $posted_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrf_token, $posted_token)) {
        die("Invalid CSRF token.");
    }

    $action = $_POST['action'] ?? '';

    $notification_id = filter_input(
        INPUT_POST,
        'notification_id',
        FILTER_VALIDATE_INT
    );

    if ($notification_id && $notification_id > 0) {

        if ($action === 'read') {

            $stmt = $pdo->prepare(
                "UPDATE notifications
                 SET is_read = 1
                 WHERE notification_id = ?
                 AND user_id = ?"
            );

            $stmt->execute([
                $notification_id,
                $user_id
            ]);

            header("Location: notifications.php?read=1");
            exit;

        } elseif ($action === 'delete') {

            $stmt = $pdo->prepare(
                "DELETE FROM notifications
                 WHERE notification_id = ?
                 AND user_id = ?"
            );

            $stmt->execute([
                $notification_id,
                $user_id
            ]);

            header("Location: notifications.php?deleted=1");
            exit;
        }
    }
}

/* SUCCESS MESSAGES */

if (isset($_GET['read'])) {

    $message = "Notification marked as read!";
    $messageType = "success";

} elseif (isset($_GET['deleted'])) {

    $message = "Notification deleted successfully!";
    $messageType = "success";
}

/* GET NOTIFICATIONS */

$stmt = $pdo->prepare(
    "SELECT *
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$stmt->execute([$user_id]);

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* COUNT UNREAD NOTIFICATIONS */

$unreadCount = 0;

foreach ($notifications as $notification) {

    if (!(int) $notification['is_read']) {
        $unreadCount++;
    }
}

$totalNotifications = count($notifications);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Notifications | HearEase</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg">

    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            HearEase
        </a>

        <div class="ms-auto">

            <a href="dashboard.php"
               class="btn btn-outline-primary btn-sm">

                Back to Dashboard

            </a>

        </div>

    </div>

</nav>


<!-- MAIN CONTAINER -->

<div class="container notifications-page">

    <!-- PAGE HEADER -->

    <div class="mb-4">

        <h2 class="notification-heading">
            My Notifications
        </h2>

        <p class="notification-subtitle mb-0">
            Stay updated with your latest HearEase activities.
        </p>

    </div>


    <!-- SUCCESS MESSAGE -->

    <?php if ($message): ?>

        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show"
             role="alert">

            <?php echo htmlspecialchars($message); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>

        </div>

    <?php endif; ?>


    <!-- NOTIFICATION SUMMARY -->

    <div class="notification-summary">

        <div>

            <div class="summary-label">
                Unread Notifications
            </div>

            <div class="summary-number">
                <?php echo $unreadCount; ?>
            </div>

            <small class="text-muted">
                You have <?php echo $unreadCount; ?> unread notification(s).
            </small>

        </div>

        <div class="text-end">

            <span class="badge rounded-pill"
                  style="background:#164E63; color:white; padding:10px 14px;">

                <?php echo $totalNotifications; ?> Total

            </span>

        </div>

    </div>


    <!-- NOTIFICATION HISTORY -->

    <h4 class="notification-section-title">
        Notification History
    </h4>


    <?php if (empty($notifications)): ?>

        <!-- EMPTY STATE -->

        <div class="empty-notifications">

            <h5>No Notifications Yet</h5>

            <p class="mb-0">
                You are all caught up! New notifications will appear here.
            </p>

        </div>

    <?php else: ?>


        <?php foreach ($notifications as $notification): ?>

            <?php
                $isRead = (int) $notification['is_read'] === 1;
            ?>

            <div class="notification-card <?php echo $isRead ? 'read' : 'unread'; ?>">

                <div class="notification-card-body">


                    <!-- TITLE AND STATUS -->

                    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">

                        <h5 class="notification-title">

                            <?php echo htmlspecialchars($notification['title']); ?>

                        </h5>


                        <?php if ($isRead): ?>

                            <span class="status-badge status-read">
                                Read
                            </span>

                        <?php else: ?>

                            <span class="status-badge status-unread">
                                Unread
                            </span>

                        <?php endif; ?>

                    </div>


                    <!-- NOTIFICATION BODY -->

                    <p class="notification-body">

                        <?php echo nl2br(htmlspecialchars($notification['body'])); ?>

                    </p>


                    <!-- NOTIFICATION DETAILS -->

                    <div class="notification-meta">

                        <span>
                            Type:
                            <?php echo htmlspecialchars($notification['type'] ?? 'general'); ?>
                        </span>

                        <span>
                            <?php echo htmlspecialchars($notification['created_at']); ?>
                        </span>

                    </div>


                    <!-- ACTION BUTTONS -->

                    <div class="notification-actions">


                        <?php if (!$isRead): ?>

                            <!-- MARK AS READ -->

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo htmlspecialchars($csrf_token); ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="read"
                                >

                                <input
                                    type="hidden"
                                    name="notification_id"
                                    value="<?php echo (int) $notification['notification_id']; ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn btn-primary btn-sm"
                                >

                                    Mark as Read

                                </button>

                            </form>

                        <?php endif; ?>


                        <!-- DELETE -->

                        <form
                            method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this notification?');"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?php echo htmlspecialchars($csrf_token); ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="delete"
                            >

                            <input
                                type="hidden"
                                name="notification_id"
                                value="<?php echo (int) $notification['notification_id']; ?>"
                            >

                            <button
                                type="submit"
                                class="btn btn-outline-danger btn-sm"
                            >

                                Delete

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>


    <?php endif; ?>

</div>


<!-- BOOTSTRAP JS -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>