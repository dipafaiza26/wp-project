<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$message = "";
$messageType = "";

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
        $messageType = "danger";

    } elseif (strlen($new_password) < 8) {

        $message = "New password must be at least 8 characters.";
        $messageType = "danger";

    } elseif ($new_password !== $confirm_password) {

        $message = "New passwords do not match.";
        $messageType = "danger";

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
        $messageType = "success";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5 mb-5">

    <div class="card shadow p-4 mx-auto" style="max-width: 500px;">

        <h2 class="text-center mb-2">Change Password</h2>

        <p class="text-center text-muted mb-4">
            Update your account password securely.
        </p>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Current Password</label>
                <input type="password"
                       name="current_password"
                       id="current_password"
                       class="form-control"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">New Password</label>
                <input type="password"
                       name="new_password"
                       id="new_password"
                       class="form-control"
                       minlength="8"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Confirm New Password</label>
                <input type="password"
                       name="confirm_password"
                       id="confirm_password"
                       class="form-control"
                       minlength="8"
                       required>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input"
                       type="checkbox"
                       id="showPassword">

                <label class="form-check-label" for="showPassword">
                    Show Password
                </label>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Change Password
            </button>

        </form>

        <div class="mt-4 text-center">
            <a href="profile.php" class="btn btn-outline-secondary">
                Back to Profile
            </a>
        </div>

    </div>

</div>

<script>

document.getElementById('showPassword').addEventListener('change', function () {

    const fields = [
        'current_password',
        'new_password',
        'confirm_password'
    ];

    fields.forEach(function(id) {

        document.getElementById(id).type =
            this.checked ? 'text' : 'password';

    }, this);

});

</script>

</body>
</html>