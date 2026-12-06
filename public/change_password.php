<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT password_hash FROM users WHERE user_id = ?"
    );
    $stmt->execute([$_SESSION['user_id']]);

    $user = $stmt->fetch();

    if (!$user || !password_verify($current_password, $user['password_hash'])) {

        $message = "Current password is incorrect.";

    } elseif (strlen($new_password) < 8) {

        $message = "New password must be at least 8 characters.";

    } elseif ($new_password !== $confirm_password) {

        $message = "New passwords do not match.";

    } else {

        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $update = $pdo->prepare(
            "UPDATE users SET password_hash = ? WHERE user_id = ?"
        );

        $update->execute([
            $new_hash,
            $_SESSION['user_id']
        ]);

        $message = "Password changed successfully!";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - HearEase</title>
</head>
<body>

    <h1>Change Password</h1>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST">

        <label>Current Password:</label><br>
        <input type="password" name="current_password" required>
        <br><br>

        <label>New Password:</label><br>
        <input type="password" name="new_password"
               minlength="8" required>
        <br><br>

        <label>Confirm New Password:</label><br>
        <input type="password" name="confirm_password"
               minlength="8" required>
        <br><br>

        <button type="submit">Change Password</button>

    </form>

    <br>

    <a href="profile.php">Back to Profile</a>

</body>
</html>