<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/User.php';

$user = new User($pdo);

$error = '';
$success = '';

$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' ||
        $password === '' || $confirmPassword === '') {

        $error = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $error = "Password must be at least 8 characters.";

    } elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match.";

    } else {

        try {

            $result = $user->register($name, $email, $password);

            if ($result === true) {
                $success = "Registration successful!";
                $name = '';
                $email = '';
            } else {
                $error = $result;
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());
            $error = "Something went wrong. Please try again.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign Up - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="auth-page">

<div class="auth-shell">

    <div class="auth-intro">

        <div class="auth-brand">HearEase</div>

        <h1>Be part of an inclusive community.</h1>

        <p>
            Join HearEase and discover accessible communication,
            helpful resources and a supportive community.
        </p>

        <div class="auth-feature">
            <span>✓</span> Connect with the community
        </div>

        <div class="auth-feature">
            <span>✓</span> Access helpful resources
        </div>

        <div class="auth-feature">
            <span>✓</span> Manage your appointments
        </div>

        <div class="auth-feature">
            <span>✓</span> Stay informed with visual alerts
        </div>

        <div class="auth-footer">
            HearEase | Accessibility for Everyone
        </div>

    </div>

    <div class="auth-form-wrap">

        <h2>Create Your Account</h2>

        <p class="auth-description">
            Fill in your details to join HearEase.
        </p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="signupForm">

            <div class="mb-3">

                <label class="form-label">Full Name</label>

                <input type="text"
                       name="name"
                       class="form-control"
                       placeholder="Enter your full name"
                       value="<?= htmlspecialchars($name) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Email Address</label>

                <input type="email"
                       name="email"
                       class="form-control"
                       placeholder="Enter your email"
                       value="<?= htmlspecialchars($email) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Password</label>

                <input type="password"
                       name="password"
                       class="form-control"
                       placeholder="Minimum 8 characters"
                       minlength="8"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Confirm Password</label>

                <input type="password"
                       name="confirm_password"
                       class="form-control"
                       placeholder="Confirm your password"
                       minlength="8"
                       required>

            </div>

            <button type="submit" class="btn auth-submit w-100">
                Create Account
            </button>

        </form>

        <p class="text-center mt-4 mb-0 text-muted">
            Already have an account?
            <a href="login.php" class="auth-link">Sign In</a>
        </p>

    </div>

</div>

</body>
</html>