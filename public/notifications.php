<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = $_SESSION['user_id'];

// Mark notification as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notification_id'])) {

    $notification_id = (int) $_POST['notification_id'];

    $sql = "UPDATE notifications
            SET is_read = 1
            WHERE notification_id = :notification_id
            AND user_id = :user_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':notification_id' => $notification_id,
        ':user_id' => $user_id
    ]);

    header("Location: notifications.php");
    exit;
}

// Get user notifications
$sql = "SELECT * FROM notifications
        WHERE user_id = :user_id
        ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $user_id]);

$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifications - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Notifications</h2>
        <a href="dashboard.php" class="btn btn-secondary">Dashboard</a>
    </div>

    <?php if (empty($notifications)): ?>

        <div class="alert alert-info">
            No notifications available.
        </div>

    <?php else: ?>

        <?php foreach ($notifications as $notification): ?>

            <div class="card mb-3 shadow-sm">

                <div class="card-body">

                    <div class="d-flex justify-content-between">

                        <h5>
                            <?= htmlspecialchars($notification['title']) ?>
                        </h5>

                        <?php if ($notification['is_read']): ?>

                            <span class="badge bg-success">Read</span>

                        <?php else: ?>

                            <span class="badge bg-warning text-dark">Unread</span>

                        <?php endif; ?>

                    </div>

                    <p class="mt-2">
                        <?= nl2br(htmlspecialchars($notification['body'])) ?>
                    </p>

                    <small class="text-muted">
                        Type: <?= htmlspecialchars($notification['type'] ?? 'general') ?>
                    </small>

                    <br>

                    <small class="text-muted">
                        <?= htmlspecialchars($notification['created_at']) ?>
                    </small>

                    <?php if (!$notification['is_read']): ?>

                        <form method="POST" class="mt-3">

                            <input type="hidden"
                                   name="notification_id"
                                   value="<?= (int) $notification['notification_id'] ?>">

                            <button type="submit" class="btn btn-primary btn-sm">
                                Mark as Read
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>