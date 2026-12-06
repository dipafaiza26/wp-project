<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = $_SESSION['user_id'];
$message = "";

$sql = "SELECT u.name, u.email, p.phone,
               p.hearing_needs, p.communication_preference,
               p.profile_photo
        FROM users u
        LEFT JOIN user_profiles p ON u.user_id = p.user_id
        WHERE u.user_id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $phone = trim($_POST['phone'] ?? '');
    $hearing_needs = trim($_POST['hearing_needs'] ?? '');
    $communication = trim($_POST['communication_preference'] ?? '');

    if (strlen($phone) > 20 ||
        strlen($hearing_needs) > 255 ||
        strlen($communication) > 100) {

        $message = "Please enter valid information.";

    } else {

        $check = $pdo->prepare(
            "SELECT profile_id FROM user_profiles WHERE user_id = ?"
        );
        $check->execute([$user_id]);

        if ($check->fetch()) {

            $update = $pdo->prepare(
                "UPDATE user_profiles
                 SET phone = ?, hearing_needs = ?,
                     communication_preference = ?
                 WHERE user_id = ?"
            );

            $update->execute([
                $phone,
                $hearing_needs,
                $communication,
                $user_id
            ]);

        } else {

            $insert = $pdo->prepare(
                "INSERT INTO user_profiles
                 (user_id, phone, hearing_needs, communication_preference)
                 VALUES (?, ?, ?, ?)"
            );

            $insert->execute([
                $user_id,
                $phone,
                $hearing_needs,
                $communication
            ]);
        }

        header("Location: profile.php?updated=1");
        exit;
    }
}

if (isset($_GET['updated'])) {
    $message = "Profile updated successfully!";
}

// Refresh profile data
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - HearEase</title>
</head>
<body>

    <h1>My Profile</h1>

    <?php if ($message): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <?php if ($user): ?>

        <h3>Personal Information</h3>

        <p>Name: <?php echo htmlspecialchars($user['name']); ?></p>
        <p>Email: <?php echo htmlspecialchars($user['email']); ?></p>

        <h3>Edit Accessibility Information</h3>

        <form method="POST">

            <label>Phone:</label><br>
            <input type="text" name="phone"
                maxlength="20"
                value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
            <br><br>

            <label>Hearing Needs:</label><br>
            <input type="text" name="hearing_needs"
                maxlength="255"
                value="<?php echo htmlspecialchars($user['hearing_needs'] ?? ''); ?>">
            <br><br>

            <label>Communication Preference:</label><br>
            <input type="text" name="communication_preference"
                maxlength="100"
                value="<?php echo htmlspecialchars($user['communication_preference'] ?? ''); ?>">
            <br><br>

            <button type="submit">Update Profile</button>

        </form>

    <?php else: ?>

        <p>User profile not found.</p>

    <?php endif; ?>

    <br><br>

    <a href="change_password.php">Change Password</a>

    <br><br>

    <a href="../index.php">Back to Home</a>

</body>
</html>