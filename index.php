<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: public/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HearEase</title>
</head>
<body>

    <h1>Welcome to HearEase</h1>

    <p>Deaf Community Support System</p>

    <h3>
        Hello, <?php echo htmlspecialchars($_SESSION['name']); ?>!
    </h3>

    <a href="public/logout.php">Logout</a>

</body>
</html>