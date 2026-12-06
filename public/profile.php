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

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <div class="container mt-5 mb-5">

        <div class="card shadow p-4 mx-auto" style="max-width: 650px;">

            <h1 class="text-center mb-4">My Profile</h1>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($user): ?>

                <h3 class="mb-3">Personal Information</h3>

                <div class="mb-4">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                </div>

                <hr>

                <h3 class="mb-3">Edit Accessibility Information</h3>

                <form method="POST">

                    <div class="mb-3">
                        <label class="form-label">Phone:</label>
                        <input
                            type="text"
                            name="phone"
                            class="form-control"
                            maxlength="20"
                            value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Hearing Needs:</label>
                        <input
                            type="text"
                            name="hearing_needs"
                            class="form-control"
                            maxlength="255"
                            value="<?php echo htmlspecialchars($user['hearing_needs'] ?? ''); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Communication Preference:</label>
                        <input
                            type="text"
                            name="communication_preference"
                            class="form-control"
                            maxlength="100"
                            value="<?php echo htmlspecialchars($user['communication_preference'] ?? ''); ?>">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Update Profile
                    </button>

                </form>

            <?php else: ?>

                <div class="alert alert-warning">
                    User profile not found.
                </div>

            <?php endif; ?>

            <div class="mt-4 d-flex flex-wrap gap-2">

                <a href="change_password.php" class="btn btn-outline-primary">
                    Change Password
                </a>

                <a href="../index.php" class="btn btn-outline-secondary">
                    Back to Home
                </a>

            </div>

        </div>

    </div>

</body>
</html>