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

// Handle Edit and Delete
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

        if ($user_id <= 0 || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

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

                    $message = "Account updated successfully.";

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

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Accounts - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">

    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            HearEase Admin
        </a>

        <a href="dashboard.php" class="btn btn-outline-light btn-sm">
            Back to Dashboard
        </a>

    </div>

</nav>

<div class="container mt-5 mb-5">

    <h2>Manage Accounts</h2>

    <p class="text-muted">
        Edit or delete User, Family and Staff accounts.
    </p>

    <?php if ($message): ?>

        <div class="alert alert-success">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <!-- EDIT FORM -->

    <?php if ($editAccount): ?>

        <div class="card shadow-sm mb-4">

            <div class="card-body">

                <h4 class="mb-3">Edit Account</h4>

                <form method="POST">

                    <input type="hidden" name="csrf_token"
                           value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <input type="hidden" name="action" value="update">

                    <input type="hidden" name="user_id"
                           value="<?php echo (int)$editAccount['user_id']; ?>">

                    <div class="mb-3">

                        <label class="form-label">Name</label>

                        <input type="text" name="name"
                               class="form-control"
                               value="<?php echo htmlspecialchars($editAccount['name']); ?>"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Email</label>

                        <input type="email" name="email"
                               class="form-control"
                               value="<?php echo htmlspecialchars($editAccount['email']); ?>"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Role</label>

                        <input type="text" class="form-control"
                               value="<?php echo htmlspecialchars(ucfirst($editAccount['role'])); ?>"
                               disabled>

                        <small class="text-muted">
                            Role cannot be changed from this page.
                        </small>

                    </div>

                    <button type="submit" class="btn btn-success">
                        Save Changes
                    </button>

                    <a href="admin_manage_accounts.php"
                       class="btn btn-secondary">
                        Cancel
                    </a>

                </form>

            </div>

        </div>

    <?php endif; ?>


    <!-- ACCOUNT TABLE -->

    <div class="card shadow-sm">

        <div class="card-body">

            <h4 class="mb-3">All Accounts</h4>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-primary">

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

                    <?php if (count($accounts) > 0): ?>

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
                                        : ($account['role'] === 'family' ? 'warning text-dark' : 'info text-dark');
                                    ?>

                                    <span class="badge bg-<?php echo $badge; ?>">
                                        <?php echo htmlspecialchars(ucfirst($account['role'])); ?>
                                    </span>

                                </td>

                                <td>
                                    <?php echo htmlspecialchars($account['created_at']); ?>
                                </td>

                                <td>

                                    <a href="admin_manage_accounts.php?edit=<?php echo (int)$account['user_id']; ?>"
                                       class="btn btn-sm btn-primary mb-1">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to delete this account?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                        <input type="hidden" name="action"
                                               value="delete">

                                        <input type="hidden" name="user_id"
                                               value="<?php echo (int)$account['user_id']; ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-danger mb-1">
                                            Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="text-center">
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

</body>
</html>