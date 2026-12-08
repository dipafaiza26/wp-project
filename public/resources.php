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

$uploadDir = dirname(__DIR__) . '/uploads/resources/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$allowedTypes = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];

// Validate uploaded file
function validateResourceFile($file, $allowedTypes)
{
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return "Please select a valid file.";
    }

    if ($file['size'] > 10 * 1024 * 1024) {
        return "File size must be below 10 MB.";
    }

    $extension = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if (!isset($allowedTypes[$extension])) {
        return "Invalid file extension.";
    }

    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($fileInfo, $file['tmp_name']);
    finfo_close($fileInfo);

    if ($allowedTypes[$extension] !== $mimeType) {
        return "Invalid file type.";
    }

    return "";
}

// Delete uploaded physical file safely
function removeResourceFile($filePath, $uploadDir)
{
    $fileName = basename($filePath);

    if ($fileName === '') {
        return;
    }

    $fullPath = $uploadDir . $fileName;

    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}

// Handle Admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$isAdmin) {
        die("Access denied.");
    }

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $action = $_POST['action'] ?? '';

    // CREATE RESOURCE
    if ($action === 'create') {

        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($title === '' || $category === '') {

            $error = "Title and category are required.";

        } elseif (!isset($_FILES['resource_file'])) {

            $error = "Please select a file.";

        } else {

            $fileError = validateResourceFile(
                $_FILES['resource_file'],
                $allowedTypes
            );

            if ($fileError !== '') {

                $error = $fileError;

            } elseif (!is_writable($uploadDir)) {

                $error = "Upload directory is not writable.";

            } else {

                $extension = strtolower(
                    pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION)
                );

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

                        header("Location: resources.php?created=1");
                        exit;

                    } catch (PDOException $e) {

                        removeResourceFile($filePath, $uploadDir);
                        $error = "Could not save resource.";

                    }

                } else {

                    $error = "File upload failed.";

                }
            }
        }
    }

    // UPDATE RESOURCE
    elseif ($action === 'update') {

        $resource_id = (int) ($_POST['resource_id'] ?? 0);

        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($resource_id <= 0 || $title === '' || $category === '') {

            $error = "Please enter valid resource information.";

        } else {

            $stmt = $pdo->prepare(
                "SELECT * FROM resources WHERE resource_id = ?"
            );

            $stmt->execute([$resource_id]);
            $oldResource = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$oldResource) {

                $error = "Resource not found.";

            } else {

                $oldFilePath = $oldResource['file_path'];
                $newFilePath = $oldFilePath;
                $newDestination = null;

                // Replace file only if a new file is selected
                if (
                    isset($_FILES['resource_file']) &&
                    $_FILES['resource_file']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    $fileError = validateResourceFile(
                        $_FILES['resource_file'],
                        $allowedTypes
                    );

                    if ($fileError !== '') {

                        $error = $fileError;

                    } else {

                        $extension = strtolower(
                            pathinfo(
                                $_FILES['resource_file']['name'],
                                PATHINFO_EXTENSION
                            )
                        );

                        $newFileName = bin2hex(random_bytes(16)) . '.' . $extension;

                        $newDestination = $uploadDir . $newFileName;

                        if (move_uploaded_file(
                            $_FILES['resource_file']['tmp_name'],
                            $newDestination
                        )) {

                            $newFilePath = 'uploads/resources/' . $newFileName;

                        } else {

                            $error = "New file upload failed.";

                        }
                    }
                }

                if ($error === '') {

                    try {

                        $stmt = $pdo->prepare(
                            "UPDATE resources
                             SET title = ?, category = ?,
                                 description = ?, file_path = ?
                             WHERE resource_id = ?"
                        );

                        $stmt->execute([
                            $title,
                            $category,
                            $description,
                            $newFilePath,
                            $resource_id
                        ]);

                        // Remove old file after successful update
                        if ($newDestination !== null) {
                            removeResourceFile($oldFilePath, $uploadDir);
                        }

                        header("Location: resources.php?updated=1");
                        exit;

                    } catch (PDOException $e) {

                        if ($newDestination !== null &&
                            file_exists($newDestination)) {
                            unlink($newDestination);
                        }

                        $error = "Could not update resource.";

                    }
                }
            }
        }
    }

    // DELETE RESOURCE
    elseif ($action === 'delete') {

        $resource_id = (int) ($_POST['resource_id'] ?? 0);

        if ($resource_id <= 0) {

            $error = "Invalid resource ID.";

        } else {

            try {

                $stmt = $pdo->prepare(
                    "SELECT file_path FROM resources
                     WHERE resource_id = ?"
                );

                $stmt->execute([$resource_id]);
                $resource = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$resource) {

                    $error = "Resource not found.";

                } else {

                    $stmt = $pdo->prepare(
                        "DELETE FROM resources WHERE resource_id = ?"
                    );

                    $stmt->execute([$resource_id]);

                    removeResourceFile(
                        $resource['file_path'],
                        $uploadDir
                    );

                    header("Location: resources.php?deleted=1");
                    exit;
                }

            } catch (PDOException $e) {

                $error = "Could not delete resource.";

            }
        }
    }
}

// Success messages
if (isset($_GET['created'])) {
    $message = "Resource uploaded successfully!";
} elseif (isset($_GET['updated'])) {
    $message = "Resource updated successfully!";
} elseif (isset($_GET['deleted'])) {
    $message = "Resource deleted successfully!";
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

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken) ?>">

                    <input type="hidden" name="action" value="create">

                    <div class="mb-3">

                        <label class="form-label">Resource Title</label>

                        <input type="text" name="title"
                               class="form-control"
                               maxlength="150" required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Category</label>

                        <select name="category"
                                class="form-select" required>

                            <option value="">Select Category</option>
                            <option value="Sign Language">Sign Language</option>
                            <option value="Education">Education</option>
                            <option value="Communication">Communication</option>
                            <option value="Health">Health</option>
                            <option value="Guides">Guides</option>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Description</label>

                        <textarea name="description"
                                  class="form-control"
                                  rows="3"
                                  maxlength="2000"></textarea>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Upload File</label>

                        <input type="file" name="resource_file"
                               class="form-control"
                               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                               required>

                        <small class="text-muted">
                            PDF, JPG, PNG, DOC, DOCX (Maximum 10 MB)
                        </small>

                    </div>

                    <button type="submit" class="btn btn-primary">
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
                                <?= nl2br(htmlspecialchars(
                                    $resource['description'] ?? ''
                                )) ?>
                            </p>

                            <small class="text-muted">
                                Added by:
                                <?= htmlspecialchars(
                                    $resource['admin_name'] ?? 'Admin'
                                ) ?>
                            </small>

                            <br>

                            <small class="text-muted">
                                <?= htmlspecialchars($resource['created_at']) ?>
                            </small>

                            <?php

                            $fileName = basename(
                                $resource['file_path'] ?? ''
                            );

                            $fileFullPath = $uploadDir . $fileName;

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


                            <!-- ADMIN EDIT AND DELETE -->

                            <?php if ($isAdmin): ?>

                                <hr>

                                <details>

                                    <summary class="btn btn-outline-primary btn-sm">
                                        Edit Resource
                                    </summary>

                                    <form method="POST"
                                          enctype="multipart/form-data"
                                          class="mt-3">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($csrfToken) ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="update">

                                        <input type="hidden"
                                               name="resource_id"
                                               value="<?= (int) $resource['resource_id'] ?>">

                                        <div class="mb-2">

                                            <label class="form-label">
                                                Title
                                            </label>

                                            <input type="text"
                                                   name="title"
                                                   class="form-control"
                                                   value="<?= htmlspecialchars($resource['title']) ?>"
                                                   maxlength="150"
                                                   required>

                                        </div>

                                        <div class="mb-2">

                                            <label class="form-label">
                                                Category
                                            </label>

                                            <select name="category"
                                                    class="form-select"
                                                    required>

                                                <?php
                                                $categories = [
                                                    'Sign Language',
                                                    'Education',
                                                    'Communication',
                                                    'Health',
                                                    'Guides'
                                                ];
                                                ?>

                                                <?php foreach ($categories as $cat): ?>

                                                    <option value="<?= htmlspecialchars($cat) ?>"
                                                        <?= $resource['category'] === $cat ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($cat) ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>

                                        <div class="mb-2">

                                            <label class="form-label">
                                                Description
                                            </label>

                                            <textarea name="description"
                                                      class="form-control"
                                                      rows="3"
                                                      maxlength="2000"><?= htmlspecialchars($resource['description'] ?? '') ?></textarea>

                                        </div>

                                        <div class="mb-3">

                                            <label class="form-label">
                                                Replace File (Optional)
                                            </label>

                                            <input type="file"
                                                   name="resource_file"
                                                   class="form-control"
                                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">

                                            <small class="text-muted">
                                                Leave empty to keep the existing file.
                                            </small>

                                        </div>

                                        <button type="submit"
                                                class="btn btn-primary btn-sm">
                                            Update Resource
                                        </button>

                                    </form>

                                </details>

                                <form method="POST"
                                      class="mt-3"
                                      onsubmit="return confirm('Are you sure you want to delete this resource?');">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= htmlspecialchars($csrfToken) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="delete">

                                    <input type="hidden"
                                           name="resource_id"
                                           value="<?= (int) $resource['resource_id'] ?>">

                                    <button type="submit"
                                            class="btn btn-danger btn-sm">
                                        Delete Resource
                                    </button>

                                </form>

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