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

</head>

<body class="bg-light">

<div class="container min-vh-100 d-flex justify-content-center align-items-center">

    <div class="card shadow p-4" style="max-width: 450px; width: 100%;">

        <div class="text-center mb-4">

            <h2 class="text-primary fw-bold">HearEase</h2>

            <h4 class="mt-3">Login to Your Account</h4>

            <p class="text-muted">
                Welcome back! Please login to continue.
            </p>

        </div>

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

            <button type="submit" class="btn btn-primary w-100">
                Login
            </button>

        </form>

        <div class="text-center mt-4">

            <p class="mb-0">
                Don't have an account?

                <a href="signup.php" class="text-decoration-none fw-bold">
                    Sign Up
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