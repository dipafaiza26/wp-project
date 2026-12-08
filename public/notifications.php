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

// Handle Mark as Read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    $notification_id = filter_input(
        INPUT_POST,
        'notification_id',
        FILTER_VALIDATE_INT
    );

    if ($notification_id) {

        if ($action === 'read') {

            $stmt = $pdo->prepare(
                "UPDATE notifications
                 SET is_read = 1
                 WHERE notification_id = ?
                 AND user_id = ?"
            );

            $stmt->execute([$notification_id, $user_id]);

            header("Location: notifications.php?read=1");
            exit;

        } elseif ($action === 'delete') {

            $stmt = $pdo->prepare(
                "DELETE FROM notifications
                 WHERE notification_id = ?
                 AND user_id = ?"
            );

            $stmt->execute([$notification_id, $user_id]);

            header("Location: notifications.php?deleted=1");
            exit;
        }
    }
}

// Success messages
if (isset($_GET['read'])) {
    $message = "Notification marked as read!";
    $messageType = "success";
} elseif (isset($_GET['deleted'])) {
    $message = "Notification deleted successfully!";
    $messageType = "success";
}

// Get notifications
$stmt = $pdo->prepare(
    "SELECT * FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$stmt->execute([$user_id]);

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$unreadCount = 0;

foreach ($notifications as $notification) {
    if (!$notification['is_read']) {
        $unreadCount++;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifications - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

</head>

<body class="bg-light">

<div class="container py-5">

    <!-- Header -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2>My Notifications</h2>

        <a href="dashboard.php" class="btn btn-secondary">
            Dashboard
        </a>

    </div>

    <!-- Messages -->

    <?php if ($message): ?>

        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <!-- Unread Count -->

    <div class="alert alert-info">
        You have <?php echo $unreadCount; ?> unread notification(s).
    </div>

    <!-- Notification History -->

    <h4 class="mb-3">Notification History</h4>

    <?php if (empty($notifications)): ?>

        <div class="alert alert-info">
            No notifications available.
        </div>

    <?php else: ?>

        <?php foreach ($notifications as $notification): ?>

            <div class="card mb-3 shadow-sm">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center">

                        <h5>
                            <?php echo htmlspecialchars($notification['title']); ?>
                        </h5>

                        <?php if ($notification['is_read']): ?>

                            <span class="badge bg-success">
                                Read
                            </span>

                        <?php else: ?>

                            <span class="badge bg-warning text-dark">
                                Unread
                            </span>

                        <?php endif; ?>

                    </div>

                    <p class="mt-2">
                        <?php echo nl2br(htmlspecialchars($notification['body'])); ?>
                    </p>

                    <small class="text-muted">
                        Type:
                        <?php echo htmlspecialchars($notification['type'] ?? 'general'); ?>
                    </small>

                    <br>

                    <small class="text-muted">
                        <?php echo htmlspecialchars($notification['created_at']); ?>
                    </small>

                    <!-- Action Buttons -->

                    <div class="mt-3 d-flex gap-2 flex-wrap">

                        <?php if (!$notification['is_read']): ?>

                            <form method="POST">

                                <input type="hidden"
                                       name="action"
                                       value="read">

                                <input type="hidden"
                                       name="notification_id"
                                       value="<?php echo (int) $notification['notification_id']; ?>">

                                <button type="submit"
                                        class="btn btn-primary btn-sm">

                                    Mark as Read

                                </button>

                            </form>

                        <?php endif; ?>

                        <!-- Delete -->

                        <form method="POST"
                              onsubmit="return confirm('Are you sure you want to delete this notification?');">

                            <input type="hidden"
                                   name="action"
                                   value="delete">

                            <input type="hidden"
                                   name="notification_id"
                                   value="<?php echo (int) $notification['notification_id']; ?>">

                            <button type="submit"
                                    class="btn btn-danger btn-sm">

                                Delete

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>