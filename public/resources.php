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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$isAdmin) {
        http_response_code(403);
        die("Access denied.");
    }

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $action = $_POST['action'] ?? '';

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
                            pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION)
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

                        if ($newDestination !== null) {
                            removeResourceFile($oldFilePath, $uploadDir);
                        }

                        header("Location: resources.php?updated=1");
                        exit;

                    } catch (PDOException $e) {

                        if (
                            $newDestination !== null &&
                            file_exists($newDestination)
                        ) {
                            unlink($newDestination);
                        }

                        $error = "Could not update resource.";
                    }
                }
            }
        }
    }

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

if (isset($_GET['created'])) {
    $message = "Resource uploaded successfully!";
} elseif (isset($_GET['updated'])) {
    $message = "Resource updated successfully!";
} elseif (isset($_GET['deleted'])) {
    $message = "Resource deleted successfully!";
}

$search = trim($_GET['search'] ?? '');
$selectedCategory = trim($_GET['category'] ?? '');

$limit = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "r.title LIKE ?";
    $params[] = "%" . $search . "%";
}

if ($selectedCategory !== '') {
    $where[] = "r.category = ?";
    $params[] = $selectedCategory;
}

$whereSQL = '';

if (!empty($where)) {
    $whereSQL = " WHERE " . implode(" AND ", $where);
}

$countSQL = "SELECT COUNT(*) FROM resources r" . $whereSQL;

$countStmt = $pdo->prepare($countSQL);
$countStmt->execute($params);

$totalResources = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalResources / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;

$resourceSQL = "
    SELECT r.*, u.name AS admin_name
    FROM resources r
    LEFT JOIN users u ON r.created_by = u.user_id
    $whereSQL
    ORDER BY r.created_at DESC
    LIMIT $limit OFFSET $offset
";

$stmt = $pdo->prepare($resourceSQL);
$stmt->execute($params);

$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categoryStmt = $pdo->query(
    "SELECT DISTINCT category
     FROM resources
     WHERE category IS NOT NULL AND category != ''
     ORDER BY category ASC"
);

$availableCategories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);

function paginationUrl($pageNumber, $search, $category)
{
    return 'resources.php?' . http_build_query([
        'search' => $search,
        'category' => $category,
        'page' => $pageNumber
    ]);
}

?>

<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Resources - HearEase</title>

    <script>
        const savedTheme = localStorage.getItem('hearease-theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        :root {
            --resource-bg: #f4f8fb;
            --resource-card: #ffffff;
            --resource-text: #243746;
            --resource-muted: #6c757d;
            --resource-border: #dee2e6;
            --resource-input: #ffffff;
            --resource-navbar: #087f8c;
        }

        :root[data-theme="dark"] {
            --resource-bg: #121c27;
            --resource-card: #1e2b38;
            --resource-text: #e7edf3;
            --resource-muted: #aab8c5;
            --resource-border: #394b5c;
            --resource-input: #263747;
            --resource-navbar: #142b3b;
        }

        body.resources-page {
            background: var(--resource-bg);
            color: var(--resource-text);
            transition: background 0.3s, color 0.3s;
        }

        .resources-navbar {
            background: var(--resource-navbar);
        }

        .resources-page .card {
            background: var(--resource-card);
            color: var(--resource-text);
            border: 1px solid var(--resource-border);
        }

        .resources-page .card-header {
            background: var(--resource-card) !important;
            color: var(--resource-text);
            border-bottom: 1px solid var(--resource-border);
        }

        .resources-page .form-control,
        .resources-page .form-select {
            background-color: var(--resource-input);
            color: var(--resource-text);
            border-color: var(--resource-border);
        }

        .resources-page .form-control:focus,
        .resources-page .form-select:focus {
            background-color: var(--resource-input);
            color: var(--resource-text);
            border-color: #0d6efd;
        }

        .resources-page .form-control::placeholder {
            color: var(--resource-muted);
        }

        .resources-page .form-select option {
            background: var(--resource-card);
            color: var(--resource-text);
        }

        .resources-page .text-muted {
            color: var(--resource-muted) !important;
        }

        .resources-page .text-dark {
            color: var(--resource-text) !important;
        }

        .resources-page hr {
            border-color: var(--resource-border);
        }

        .resources-page .page-link {
            background: var(--resource-card);
            color: var(--resource-text);
            border-color: var(--resource-border);
        }

        .resources-page .page-item.active .page-link {
            background: #0d6efd;
            color: #ffffff;
            border-color: #0d6efd;
        }

        .resources-page .page-item.disabled .page-link {
            background: var(--resource-bg);
            color: var(--resource-muted);
        }

        .resources-page details summary {
            cursor: pointer;
        }

        .theme-toggle {
            border: 1px solid rgba(255,255,255,0.7);
            background: transparent;
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 14px;
        }

        .theme-toggle:hover {
            background: rgba(255,255,255,0.15);
        }

        .resources-page .alert {
            border-radius: 8px;
        }
    </style>

</head>

<body class="resources-page">

<nav class="navbar navbar-dark resources-navbar">

    <div class="container py-3 resources-container">

        <a href="dashboard.php" class="navbar-brand fw-bold">
            HearEase
        </a>

        <div class="d-flex gap-2 align-items-center">

            <button type="button" id="themeToggle" class="theme-toggle">
                🌙 Dark Mode
            </button>

            <a href="dashboard.php" class="btn btn-light btn-sm">
                Dashboard
            </a>

        </div>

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

                        <select name="category" class="form-select" required>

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

    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h5 class="mb-0">Search & Filter Resources</h5>
        </div>

        <div class="card-body">

            <form method="GET" action="resources.php">

                <div class="row g-3">

                    <div class="col-md-5">

                        <label class="form-label">
                            Search by Title
                        </label>

                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Enter resource title..."
                               value="<?= htmlspecialchars($search) ?>">

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            Filter by Category
                        </label>

                        <select name="category" class="form-select">

                            <option value="">All Categories</option>

                            <?php foreach ($availableCategories as $cat): ?>

                                <option value="<?= htmlspecialchars($cat) ?>"
                                    <?= $selectedCategory === $cat ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($cat) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-3 d-flex align-items-end gap-2">

                        <button type="submit" class="btn btn-primary">
                            Search
                        </button>

                        <a href="resources.php"
                           class="btn btn-outline-secondary">
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

        <h4 class="mb-0">Available Resources</h4>

        <span class="badge bg-primary">
            Total Results: <?= $totalResources ?>
        </span>

    </div>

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
                    No resources found. Try another search or category.
                </div>

            </div>

        <?php endif; ?>

    </div>

    <?php if ($totalPages > 1): ?>

        <nav aria-label="Resource pagination" class="mt-4">

            <ul class="pagination justify-content-center flex-wrap">

                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                    <a class="page-link"
                       href="<?= htmlspecialchars(
                           paginationUrl(max(1, $page - 1), $search, $selectedCategory)
                       ) ?>">
                        Previous
                    </a>

                </li>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                    <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                        <a class="page-link"
                           href="<?= htmlspecialchars(
                               paginationUrl($i, $search, $selectedCategory)
                           ) ?>">
                            <?= $i ?>
                        </a>

                    </li>

                <?php endfor; ?>

                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                    <a class="page-link"
                       href="<?= htmlspecialchars(
                           paginationUrl(min($totalPages, $page + 1), $search, $selectedCategory)
                       ) ?>">
                        Next
                    </a>

                </li>

            </ul>

        </nav>

    <?php endif; ?>

    <p class="text-center text-muted mt-3">

        Showing
        <?= $totalResources > 0 ? $offset + 1 : 0 ?>
        -
        <?= min($offset + $limit, $totalResources) ?>
        of
        <?= $totalResources ?>
        resources

    </p>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const themeToggle = document.getElementById('themeToggle');

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);

        localStorage.setItem('hearease-theme', theme);

        if (theme === 'dark') {
            themeToggle.innerHTML = '☀️ Light Mode';
        } else {
            themeToggle.innerHTML = '🌙 Dark Mode';
        }
    }

    applyTheme(
        localStorage.getItem('hearease-theme') || 'light'
    );

    themeToggle.addEventListener('click', function () {
        const currentTheme =
            document.documentElement.getAttribute('data-theme');

        applyTheme(currentTheme === 'dark' ? 'light' : 'dark');
    });
</script>

</body>
</html>