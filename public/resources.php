<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = (int) $_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'] ?? ''));

$isAdmin = ($role === 'admin');

$message = "";
$error = "";

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Admin resource upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$isAdmin) {
        die("Access denied.");
    }

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($title === '' || $category === '') {

        $error = "Title and category are required.";

    } elseif (
        !isset($_FILES['resource_file']) ||
        $_FILES['resource_file']['error'] !== UPLOAD_ERR_OK
    ) {

        $error = "Please select a valid file.";

    } elseif ($_FILES['resource_file']['size'] > 10 * 1024 * 1024) {

        $error = "File size must be below 10 MB.";

    } else {

        $originalName = $_FILES['resource_file']['name'];
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $allowedTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

        $mimeType = finfo_file(
            $fileInfo,
            $_FILES['resource_file']['tmp_name']
        );

        finfo_close($fileInfo);

        if (
            !isset($allowedTypes[$extension]) ||
            $allowedTypes[$extension] !== $mimeType
        ) {

            $error = "Only PDF, JPG, PNG, DOC and DOCX files are allowed.";

        } else {

            // Correct upload directory
            $uploadDir = dirname(__DIR__) . '/uploads/resources/';

            // Create directory if it does not exist
            if (!is_dir($uploadDir)) {
                if (!mkdir($uploadDir, 0755, true)) {
                    $error = "Upload directory could not be created.";
                }
            }

            // Check directory permission
            if ($error === "" && !is_writable($uploadDir)) {
                $error = "Upload directory is not writable.";
            }

            if ($error === "") {

                $newFileName = bin2hex(random_bytes(16)) . '.' . $extension;

                $destination = $uploadDir . $newFileName;

                if (move_uploaded_file(
                    $_FILES['resource_file']['tmp_name'],
                    $destination
                )) {

                    $filePath = 'uploads/resources/' . $newFileName;

                    try {

                        $stmt = $pdo->prepare(
                            "INSERT INTO resources
                            (created_by, title, category, description, file_path)
                            VALUES (?, ?, ?, ?, ?)"
                        );

                        $stmt->execute([
                            $user_id,
                            $title,
                            $category,
                            $description,
                            $filePath
                        ]);

                        header("Location: resources.php?uploaded=1");
                        exit;

                    } catch (PDOException $e) {

                        if (file_exists($destination)) {
                            unlink($destination);
                        }

                        $error = "Could not save resource.";

                    }

                } else {

                    $error = "File upload failed.";

                }
            }
        }
    }
}

if (isset($_GET['uploaded'])) {
    $message = "Resource uploaded successfully!";
}

// Load resources
$stmt = $pdo->query(
    "SELECT r.*, u.name AS admin_name
     FROM resources r
     LEFT JOIN users u ON r.created_by = u.user_id
     ORDER BY r.created_at DESC"
);

$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Resources - HearEase</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">

    <div class="container">

        <a href="dashboard.php" class="navbar-brand fw-bold">
            HearEase
        </a>

        <a href="dashboard.php" class="btn btn-light btn-sm">
            Dashboard
        </a>

    </div>

</nav>

<div class="container py-5">

    <h2 class="mb-2">Learning Resources</h2>

    <p class="text-muted mb-4">
        Explore helpful resources and learning materials.
    </p>

    <?php if ($message): ?>

        <div class="alert alert-success">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <!-- ADMIN UPLOAD FORM -->

    <?php if ($isAdmin): ?>

        <div class="card shadow-sm mb-4">

            <div class="card-header bg-primary text-white">
                Upload New Resource
            </div>

            <div class="card-body">

                <form method="POST"
                      enctype="multipart/form-data">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <div class="mb-3">

                        <label class="form-label">
                            Resource Title
                        </label>

                        <input type="text"
                               name="title"
                               class="form-control"
                               maxlength="150"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Category
                        </label>

                        <select name="category"
                                class="form-select"
                                required>

                            <option value="">Select Category</option>
                            <option value="Sign Language">Sign Language</option>
                            <option value="Education">Education</option>
                            <option value="Communication">Communication</option>
                            <option value="Health">Health</option>
                            <option value="Guides">Guides</option>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Description
                        </label>

                        <textarea name="description"
                                  class="form-control"
                                  rows="3"
                                  maxlength="2000"></textarea>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Upload File
                        </label>

                        <input type="file"
                               name="resource_file"
                               class="form-control"
                               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                               required>

                        <small class="text-muted">
                            PDF, JPG, PNG, DOC, DOCX (Maximum 10 MB)
                        </small>

                    </div>

                    <button type="submit"
                            class="btn btn-primary">
                        Upload Resource
                    </button>

                </form>

            </div>

        </div>

    <?php endif; ?>

    <!-- RESOURCE LIST -->

    <h4 class="mb-3">Available Resources</h4>

    <div class="row g-3">

        <?php if (count($resources) > 0): ?>

            <?php foreach ($resources as $resource): ?>

                <div class="col-md-6">

                    <div class="card shadow-sm h-100">

                        <div class="card-body">

                            <span class="badge bg-primary mb-2">
                                <?= htmlspecialchars($resource['category']) ?>
                            </span>

                            <h5 class="card-title">
                                <?= htmlspecialchars($resource['title']) ?>
                            </h5>

                            <p class="card-text">
                                <?= nl2br(htmlspecialchars($resource['description'] ?? '')) ?>
                            </p>

                            <small class="text-muted">
                                Added by:
                                <?= htmlspecialchars($resource['admin_name'] ?? 'Admin') ?>
                            </small>

                            <br>

                            <small class="text-muted">
                                <?= htmlspecialchars($resource['created_at']) ?>
                            </small>

                            <?php

                            $fileName = basename($resource['file_path'] ?? '');

                            $fileFullPath = dirname(__DIR__) .
                                '/uploads/resources/' . $fileName;

                            ?>

                            <?php if (
                                $fileName !== '' &&
                                is_file($fileFullPath)
                            ): ?>

                                <div class="mt-3">

                                    <a href="../uploads/resources/<?= rawurlencode($fileName) ?>"
                                       class="btn btn-success btn-sm"
                                       download>

                                        Download Resource

                                    </a>

                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="col-12">

                <div class="alert alert-info">
                    No resources available yet.
                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>