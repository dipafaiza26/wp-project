<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/User.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {

        $error = "Please enter email and password.";

    } else {

        try {

            $userObj = new User($pdo);

            $user = $userObj->login($email, $password);

            if ($user) {

                $allowed_roles = ['admin', 'user', 'staff', 'family'];

                if (in_array($user['role'], $allowed_roles, true)) {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];

                    header("Location: dashboard.php");
                    exit;

                } else {

                    $error = "Invalid user role.";

                }

            } else {

                $error = "Invalid email or password.";

            }

        } catch (PDOException $e) {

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

    <title>Login - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="auth-page">

<div class="auth-shell">

    <div class="auth-intro">

        <div class="auth-brand">HearEase</div>

        <h1>Communication without barriers.</h1>

        <p>
            A supportive community where Deaf and Hard-of-Hearing
            individuals can connect, communicate and access services.
        </p>

        <div class="auth-feature">
            <span>✓</span> Accessible communication support
        </div>

        <div class="auth-feature">
            <span>✓</span> Visual notifications and alerts
        </div>

        <div class="auth-feature">
            <span>✓</span> Appointments and community resources
        </div>

        <div class="auth-feature">
            <span>✓</span> A connected and supportive community
        </div>

        <div class="auth-footer">
            HearEase | Accessibility for Everyone
        </div>

    </div>

    <div class="auth-form-wrap">

        <h2>Welcome Back!</h2>

        <p class="auth-description">
            Sign in to your HearEase account to continue.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label">Email Address</label>

                <input type="email"
                       name="email"
                       class="form-control"
                       placeholder="Enter your email"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Password</label>

                <input type="password"
                       name="password"
                       id="password"
                       class="form-control"
                       placeholder="Enter your password"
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

            <button type="submit" class="btn auth-submit w-100">
                Sign In
            </button>

        </form>

        <div class="text-center mt-4">

            <p class="mb-0 text-muted">
                Don't have an account?
                <a href="signup.php" class="auth-link">
                    Create an Account
                </a>
            </p>

        </div>

    </div>

</div>

<script>
document.getElementById('showPassword').addEventListener('change', function () {
    document.getElementById('password').type =
        this.checked ? 'text' : 'password';
});
</script>

</body>
</html>