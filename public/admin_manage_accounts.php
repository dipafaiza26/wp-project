<?php

session_start();

if (
    !isset($_SESSION['user_id']) ||
    strtolower(trim($_SESSION['role'] ?? '')) !== 'admin'
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$admin_id = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";
$editAccount = null;

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please try again.");
    }

    $action = $_POST['action'] ?? '';

    // UPDATE ACCOUNT
    if ($action === 'update') {

        $user_id = (int) ($_POST['user_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (
            $user_id <= 0 ||
            $name === '' ||
            strlen($name) > 255 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $error = "Please enter a valid name and email.";

        } else {

            try {

                $check = $pdo->prepare(
                    "SELECT user_id FROM users
                     WHERE email = ? AND user_id != ?"
                );

                $check->execute([$email, $user_id]);

                if ($check->fetch()) {

                    $error = "This email is already used by another account.";

                } else {

                    $stmt = $pdo->prepare(
                        "UPDATE users
                         SET name = ?, email = ?
                         WHERE user_id = ?
                         AND role IN ('user', 'family', 'staff')"
                    );

                    $stmt->execute([$name, $email, $user_id]);

                    if ($stmt->rowCount() > 0) {
                        $message = "Account updated successfully.";
                    } else {
                        $checkAccount = $pdo->prepare(
                            "SELECT user_id FROM users
                             WHERE user_id = ?
                             AND role IN ('user', 'family', 'staff')"
                        );

                        $checkAccount->execute([$user_id]);

                        if ($checkAccount->fetch()) {
                            $message = "No changes were made.";
                        } else {
                            $error = "Account not found or cannot be updated.";
                        }
                    }
                }

            } catch (PDOException $e) {

                $error = "Unable to update account.";

            }
        }
    }

    // DELETE ACCOUNT
    elseif ($action === 'delete') {

        $user_id = (int) ($_POST['user_id'] ?? 0);

        if ($user_id <= 0 || $user_id === $admin_id) {

            $error = "You cannot delete this account.";

        } else {

            try {

                $stmt = $pdo->prepare(
                    "DELETE FROM users
                     WHERE user_id = ?
                     AND role IN ('user', 'family', 'staff')"
                );

                $stmt->execute([$user_id]);

                if ($stmt->rowCount() > 0) {
                    $message = "Account deleted successfully.";
                } else {
                    $error = "Account not found or cannot be deleted.";
                }

            } catch (PDOException $e) {

                $error = "This account has related records. Delete or reassign its related records first.";

            }
        }
    }
}

// Load account for editing
if (isset($_GET['edit'])) {

    $edit_id = (int) $_GET['edit'];

    $stmt = $pdo->prepare(
        "SELECT user_id, name, email, role
         FROM users
         WHERE user_id = ?
         AND role IN ('user', 'family', 'staff')"
    );

    $stmt->execute([$edit_id]);

    $editAccount = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Load all accounts
$stmt = $pdo->query(
    "SELECT user_id, name, email, role, created_at
     FROM users
     WHERE role IN ('user', 'family', 'staff')
     ORDER BY user_id DESC"
);

$accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalAccounts = count($accounts);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Accounts | HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>

        :root {
            --primary: #087f8c;
            --primary-dark: #06636d;
            --background: #f3f8fa;
            --surface: #ffffff;
            --text: #18343b;
            --muted: #6c858b;
            --border: #dce8eb;
        }

        [data-theme="dark"] {
            --background: #101d23;
            --surface: #1b2b33;
            --text: #e7f1f3;
            --muted: #a9bdc3;
            --border: #354951;
        }

        body {
            background: var(--background);
            color: var(--text);
            font-family: Arial, sans-serif;
            transition: 0.3s;
        }

        .navbar {
            background: var(--primary-dark);
        }

        .navbar-brand {
            font-weight: 700;
            letter-spacing: 0.4px;
        }

        .main-container {
            max-width: 1250px;
        }

        .page-title {
            font-weight: 700;
            color: var(--text);
        }

        .page-subtitle {
            color: var(--muted);
        }

        .custom-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
            color: var(--text);
        }

        .custom-card .card-body {
            padding: 25px;
        }

        .section-title {
            font-weight: 700;
            color: var(--text);
        }

        .form-label {
            color: var(--text);
            font-weight: 600;
        }

        .form-control {
            background: var(--surface);
            color: var(--text);
            border-color: var(--border);
        }

        .form-control:focus {
            background: var(--surface);
            color: var(--text);
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(8, 127, 140, 0.15);
        }

        .form-control:disabled {
            background: var(--background);
            color: var(--muted);
        }

        .table {
            color: var(--text);
            margin-bottom: 0;
        }

        .table thead th {
            background: var(--primary);
            color: white;
            white-space: nowrap;
            border-color: var(--primary);
        }

        .table td {
            background: var(--surface);
            color: var(--text);
            border-color: var(--border);
        }

        .table-hover tbody tr:hover td {
            background: var(--background);
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .btn-success {
            background: #198754;
        }

        .theme-btn {
            border: 1px solid rgba(255,255,255,0.6);
            color: white;
        }

        .theme-btn:hover {
            background: white;
            color: var(--primary-dark);
        }

        .stat-card {
            border-left: 5px solid var(--primary);
        }

        .stat-number {
            color: var(--primary);
            font-size: 30px;
            font-weight: 700;
        }

        .empty-state {
            padding: 35px;
            color: var(--muted);
        }

        .role-badge {
            min-width: 65px;
            display: inline-block;
        }

        [data-theme="dark"] .alert-success {
            background: #153d31;
            color: #c6f5df;
            border-color: #28664e;
        }

        [data-theme="dark"] .alert-danger {
            background: #482528;
            color: #ffd7d7;
            border-color: #743b40;
        }

        [data-theme="dark"] .text-muted {
            color: var(--muted) !important;
        }

        @media (max-width: 768px) {
            .custom-card .card-body {
                padding: 17px;
            }

            .page-header {
                gap: 15px;
                align-items: flex-start !important;
            }

            .table {
                font-size: 14px;
            }
        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark navbar-expand-lg">

    <div class="container">

        <a class="navbar-brand" href="dashboard.php">
            <i class="bi bi-ear-fill me-2"></i>HearEase Admin
        </a>

        <div class="d-flex gap-2">

            <button class="btn theme-btn btn-sm"
                    id="themeToggle"
                    type="button">
                <i class="bi bi-moon-stars-fill"></i>
                <span>Dark Mode</span>
            </button>

            <a href="dashboard.php"
               class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left me-1"></i>
                Dashboard
            </a>

        </div>

    </div>

</nav>

<div class="container main-container mt-5 mb-5">

    <!-- PAGE HEADER -->

    <div class="d-flex justify-content-between page-header mb-4">

        <div>
            <h2 class="page-title">
                <i class="bi bi-people-fill me-2"></i>
                Manage Accounts
            </h2>

            <p class="page-subtitle mb-0">
                Edit or delete User, Family and Staff accounts.
            </p>
        </div>

    </div>

    <!-- ALERT MESSAGES -->

    <?php if ($message): ?>

        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>

            <?php echo htmlspecialchars($message); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>

            <?php echo htmlspecialchars($error); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>

    <?php endif; ?>

    <!-- ACCOUNT STATISTICS -->

    <div class="row mb-4">

        <div class="col-md-4">

            <div class="card custom-card stat-card">
                <div class="card-body">

                    <div class="text-muted">
                        Total Accounts
                    </div>

                    <div class="stat-number">
                        <?php echo $totalAccounts; ?>
                    </div>

                    <small class="text-muted">
                        Registered non-admin accounts
                    </small>

                </div>
            </div>

        </div>

    </div>

    <!-- EDIT ACCOUNT FORM -->

    <?php if ($editAccount): ?>

        <div class="card custom-card mb-4">

            <div class="card-body">

                <h4 class="section-title mb-4">
                    <i class="bi bi-pencil-square me-2"></i>
                    Edit Account
                </h4>

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <input type="hidden"
                           name="action"
                           value="update">

                    <input type="hidden"
                           name="user_id"
                           value="<?php echo (int)$editAccount['user_id']; ?>">

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">Name</label>

                            <input type="text"
                                   name="name"
                                   class="form-control"
                                   maxlength="255"
                                   value="<?php echo htmlspecialchars($editAccount['name']); ?>"
                                   required>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">Email</label>

                            <input type="email"
                                   name="email"
                                   class="form-control"
                                   value="<?php echo htmlspecialchars($editAccount['email']); ?>"
                                   required>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label class="form-label">Role</label>

                            <input type="text"
                                   class="form-control"
                                   value="<?php echo htmlspecialchars(ucfirst($editAccount['role'])); ?>"
                                   disabled>

                            <small class="text-muted">
                                Role cannot be changed from this page.
                            </small>

                        </div>

                    </div>

                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save me-1"></i>
                        Save Changes
                    </button>

                    <a href="admin_manage_accounts.php"
                       class="btn btn-secondary">
                        <i class="bi bi-x-circle me-1"></i>
                        Cancel
                    </a>

                </form>

            </div>

        </div>

    <?php endif; ?>

    <!-- ALL ACCOUNTS TABLE -->

    <div class="card custom-card">

        <div class="card-body">

            <h4 class="section-title mb-4">
                <i class="bi bi-list-ul me-2"></i>
                All Accounts
            </h4>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Registration Date</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (!empty($accounts)): ?>

                        <?php foreach ($accounts as $account): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$account['user_id']; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($account['name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($account['email']); ?>
                                </td>

                                <td>

                                    <?php
                                    $badge = $account['role'] === 'staff'
                                        ? 'success'
                                        : ($account['role'] === 'family'
                                            ? 'warning text-dark'
                                            : 'info text-dark');
                                    ?>

                                    <span class="badge bg-<?php echo $badge; ?> role-badge">
                                        <?php echo htmlspecialchars(ucfirst($account['role'])); ?>
                                    </span>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($account['created_at']); ?>
                                </td>

                                <td>

                                    <a href="admin_manage_accounts.php?edit=<?php echo (int)$account['user_id']; ?>"
                                       class="btn btn-sm btn-primary mb-1">

                                        <i class="bi bi-pencil-square"></i>
                                        Edit

                                    </a>

                                    <form method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to delete this account? This action cannot be undone.');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="delete">

                                        <input type="hidden"
                                               name="user_id"
                                               value="<?php echo (int)$account['user_id']; ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-danger mb-1">

                                            <i class="bi bi-trash"></i>
                                            Delete

                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="text-center empty-state">
                                <i class="bi bi-people fs-2 d-block mb-2"></i>
                                No accounts found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

    const themeToggle = document.getElementById('themeToggle');
    const savedTheme = localStorage.getItem('hearease-theme') || 'light';

    document.documentElement.setAttribute('data-theme', savedTheme);

    function updateThemeButton() {

        const currentTheme = document.documentElement.getAttribute('data-theme');

        if (currentTheme === 'dark') {
            themeToggle.innerHTML =
                '<i class="bi bi-sun-fill"></i> <span>Light Mode</span>';
        } else {
            themeToggle.innerHTML =
                '<i class="bi bi-moon-stars-fill"></i> <span>Dark Mode</span>';
        }
    }

    updateThemeButton();

    themeToggle.addEventListener('click', function () {

        const currentTheme =
            document.documentElement.getAttribute('data-theme');

        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

        document.documentElement.setAttribute('data-theme', newTheme);

        localStorage.setItem('hearease-theme', newTheme);

        updateThemeButton();

    });

</script>

</body>
</html>