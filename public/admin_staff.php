<?php

session_start();

if (!isset($_SESSION['user_id']) ||
    strtolower(trim($_SESSION['role'] ?? '')) !== 'admin') {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$staffMembers = [];
$error = "";

try {

    $sql = "SELECT user_id, name, email, role, created_at
            FROM users
            WHERE role = 'staff'
            ORDER BY user_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $staffMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $error = "Unable to load staff members.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Staff - HearEase</title>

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

<div class="container mt-5">

    <h2 class="mb-2">Manage Staff</h2>

    <p class="text-muted">
        View all registered staff members.
    </p>

    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <h5>Total Staff Members</h5>

            <h2 class="text-primary">
                <?php echo count($staffMembers); ?>
            </h2>

        </div>

    </div>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php else: ?>

        <div class="card shadow-sm">

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-primary">

                            <tr>
                                <th>Staff ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Registration Date</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if (count($staffMembers) > 0): ?>

                            <?php foreach ($staffMembers as $staff): ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars((string)$staff['user_id']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($staff['name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($staff['email']); ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-success">
                                            Staff
                                        </span>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($staff['created_at']); ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="text-center">
                                    No staff members found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>

</body>
</html>