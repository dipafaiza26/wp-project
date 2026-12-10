<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = (int) $_SESSION['user_id'];
$sender_name = $_SESSION['name'] ?? 'Someone';
$role = strtolower(trim($_SESSION['role'] ?? 'user'));

$permissions = [
    'admin'  => ['admin', 'user', 'staff', 'family'],
    'user'   => ['admin', 'staff'],
    'staff'  => ['admin', 'user', 'family'],
    'family' => ['admin', 'staff']
];

$allowed_roles = $permissions[$role] ?? [];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];
$error = '';
$success = '';

$selected_user = isset($_GET['user']) ? (int) $_GET['user'] : 0;

/* =========================
   SEND / EDIT / DELETE
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $posted_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrf_token, $posted_token)) {
        die("Invalid CSRF token.");
    }

    $action = $_POST['action'] ?? '';
    $receiver_id = (int) ($_POST['receiver_id'] ?? 0);

    try {

        if ($action === 'send') {

            $message_text = trim($_POST['message_text'] ?? '');

            if ($receiver_id <= 0) {
                $error = "Please select a contact.";
            } elseif ($message_text === '') {
                $error = "Message cannot be empty.";
            } elseif (mb_strlen($message_text) > 10000) {
                $error = "Message cannot exceed 10000 characters.";
            } else {

                $stmt = $pdo->prepare(
                    "SELECT user_id, name, role
                     FROM users
                     WHERE user_id = ?"
                );

                $stmt->execute([$receiver_id]);
                $receiver = $stmt->fetch(PDO::FETCH_ASSOC);

                if (
                    !$receiver ||
                    !in_array(strtolower($receiver['role']), $allowed_roles, true)
                ) {
                    $error = "You are not allowed to message this user.";
                } else {

                    $stmt = $pdo->prepare(
                        "INSERT INTO messages
                         (sender_id, receiver_id, message_text, is_read, created_at)
                         VALUES (?, ?, ?, 0, NOW())"
                    );

                    $stmt->execute([
                        $user_id,
                        $receiver_id,
                        $message_text
                    ]);

                    $notification_title = "New Message from " . $sender_name;

                    $stmt = $pdo->prepare(
                        "INSERT INTO notifications
                         (user_id, title, body, type)
                         VALUES (?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $receiver_id,
                        $notification_title,
                        "You have received a new message.",
                        "general"
                    ]);

                    header("Location: messages.php?user=" . $receiver_id . "&sent=1");
                    exit;
                }
            }
        }

        elseif ($action === 'edit') {

            $message_id = (int) ($_POST['message_id'] ?? 0);
            $message_text = trim($_POST['message_text'] ?? '');

            if ($message_id <= 0 || $receiver_id <= 0) {
                $error = "Invalid message request.";
            } elseif ($message_text === '') {
                $error = "Message cannot be empty.";
            } elseif (mb_strlen($message_text) > 10000) {
                $error = "Message cannot exceed 10000 characters.";
            } else {

                $stmt = $pdo->prepare(
                    "UPDATE messages
                     SET message_text = ?
                     WHERE message_id = ?
                     AND sender_id = ?
                     AND receiver_id = ?"
                );

                $stmt->execute([
                    $message_text,
                    $message_id,
                    $user_id,
                    $receiver_id
                ]);

                header("Location: messages.php?user=" . $receiver_id . "&updated=1");
                exit;
            }
        }

        elseif ($action === 'delete') {

            $message_id = (int) ($_POST['message_id'] ?? 0);

            if ($message_id > 0 && $receiver_id > 0) {

                $stmt = $pdo->prepare(
                    "DELETE FROM messages
                     WHERE message_id = ?
                     AND sender_id = ?
                     AND receiver_id = ?"
                );

                $stmt->execute([
                    $message_id,
                    $user_id,
                    $receiver_id
                ]);
            }

            header("Location: messages.php?user=" . $receiver_id . "&deleted=1");
            exit;
        }

    } catch (PDOException $e) {
        $error = "Something went wrong. Please try again.";
    }
}

/* =========================
   SUCCESS MESSAGES
========================= */

if (isset($_GET['sent'])) {
    $success = "Message sent successfully.";
} elseif (isset($_GET['updated'])) {
    $success = "Message updated successfully.";
} elseif (isset($_GET['deleted'])) {
    $success = "Message deleted successfully.";
}

/* =========================
   LOAD CONTACTS
========================= */

$contacts = [];

if (!empty($allowed_roles)) {

    $placeholders = implode(',', array_fill(0, count($allowed_roles), '?'));

    $stmt = $pdo->prepare(
        "SELECT user_id, name, role
         FROM users
         WHERE user_id != ?
         AND role IN ($placeholders)
         ORDER BY name ASC"
    );

    $stmt->execute(array_merge([$user_id], $allowed_roles));

    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* =========================
   VALIDATE SELECTED CONTACT
========================= */

$selected_contact = null;

foreach ($contacts as $contact) {
    if ((int) $contact['user_id'] === $selected_user) {
        $selected_contact = $contact;
        break;
    }
}

/* =========================
   LOAD CONVERSATION
========================= */

$messages = [];
$edit_message = null;

if ($selected_contact) {

    /* Mark received messages as read */

    $stmt = $pdo->prepare(
        "UPDATE messages
         SET is_read = 1
         WHERE sender_id = ?
         AND receiver_id = ?"
    );

    $stmt->execute([
        $selected_user,
        $user_id
    ]);

    /* Get conversation */

    $stmt = $pdo->prepare(
        "SELECT m.*, u.name AS sender_name
         FROM messages m
         JOIN users u ON m.sender_id = u.user_id
         WHERE
            (m.sender_id = ? AND m.receiver_id = ?)
            OR
            (m.sender_id = ? AND m.receiver_id = ?)
         ORDER BY m.created_at ASC, m.message_id ASC"
    );

    $stmt->execute([
        $user_id,
        $selected_user,
        $selected_user,
        $user_id
    ]);

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* Get message for editing */

    if (isset($_GET['edit'])) {

        $edit_id = (int) $_GET['edit'];

        $stmt = $pdo->prepare(
            "SELECT *
             FROM messages
             WHERE message_id = ?
             AND sender_id = ?
             AND receiver_id = ?"
        );

        $stmt->execute([
            $edit_id,
            $user_id,
            $selected_user
        ]);

        $edit_message = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Messages | HearEase</title>

    <!-- Load saved theme before page rendering -->
    <script>
        (function () {
            const savedTheme = localStorage.getItem('hearease-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        /* =========================
           THEME VARIABLES
        ========================= */

        :root {
            color-scheme: light;

            --primary: #0f8790;
            --primary-dark: #075d65;
            --secondary: #e8f4f5;
            --surface: #ffffff;
            --background: #f5f8fa;
            --text: #263238;
            --muted: #6c757d;
            --border: #e1e7eb;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
        }

        :root[data-theme="dark"] {
            color-scheme: dark;

            --primary: #20a5ad;
            --primary-dark: #8bdde0;
            --secondary: #263b4d;
            --surface: #1e293b;
            --background: #111827;
            --text: #e5e7eb;
            --muted: #a1aab8;
            --border: #374151;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.25);
        }

        /* =========================
           GENERAL
        ========================= */

        body {
            background: var(--background);
            color: var(--text);
            transition: background .25s, color .25s;
        }

        .messages-page {
            padding: 30px 0 45px;
        }

        .messages-heading {
            color: var(--primary-dark);
            font-weight: 700;
        }

        /* =========================
           NAVBAR
        ========================= */

        .navbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }

        .navbar-brand {
            color: var(--primary-dark);
        }

        /* =========================
           CARDS
        ========================= */

        .message-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .message-card-header {
            padding: 17px 20px;
            border-bottom: 1px solid var(--border);
            color: var(--primary-dark);
            font-weight: 700;
            background: var(--surface);
        }

        /* =========================
           CONTACT LIST
        ========================= */

        .contact-list {
            max-height: 550px;
            overflow-y: auto;
        }

        .contact-item {
            display: block;
            padding: 15px 18px;
            text-decoration: none;
            color: var(--text);
            border-bottom: 1px solid var(--border);
            transition: .2s;
        }

        .contact-item:hover,
        .contact-item.active {
            background: var(--secondary);
            color: var(--primary-dark);
        }

        .contact-name {
            font-weight: 600;
        }

        .contact-role {
            color: var(--muted);
            font-size: 12px;
            text-transform: capitalize;
        }

        /* =========================
           CONVERSATION
        ========================= */

        .conversation-header {
            background: var(--primary);
            color: #fff;
            padding: 17px 20px;
            font-weight: 600;
        }

        .message-box {
            height: 420px;
            overflow-y: auto;
            padding: 20px;
            background: var(--background);
            display: flex;
            flex-direction: column;
            gap: 13px;
        }

        .message {
            max-width: 75%;
            padding: 12px 16px;
            border-radius: 14px;
            overflow-wrap: anywhere;
            color: var(--text);
        }

        .message.sent {
            align-self: flex-end;
            background: var(--primary);
            color: #fff;
            border-bottom-right-radius: 4px;
        }

        .message.received {
            align-self: flex-start;
            background: var(--surface);
            border: 1px solid var(--border);
            border-bottom-left-radius: 4px;
        }

        .message-time {
            display: block;
            font-size: 11px;
            margin-top: 7px;
            opacity: .75;
        }

        .message-actions {
            display: flex;
            gap: 12px;
            margin-top: 7px;
        }

        .message-actions a,
        .message-actions button {
            color: inherit;
            font-size: 12px;
            text-decoration: underline;
        }

        /* =========================
           MESSAGE FORM
        ========================= */

        .message-form {
            padding: 18px;
            background: var(--surface);
            border-top: 1px solid var(--border);
        }

        .message-form textarea {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        .message-form textarea:focus {
            background: var(--surface);
            color: var(--text);
            border-color: var(--primary);
            box-shadow: 0 0 0 .2rem rgba(15, 135, 144, .12);
        }

        .message-empty {
            color: var(--muted);
            text-align: center;
            margin: auto;
        }

        /* =========================
           LOADING
        ========================= */

        #loadingIndicator {
            display: none;
            color: var(--primary);
            font-size: 13px;
            margin-bottom: 10px;
        }

        #messageStatus {
            font-size: 13px;
            margin-bottom: 8px;
        }

        /* =========================
           DARK MODE COMPONENTS
        ========================= */

        html[data-theme="dark"] .text-muted {
            color: var(--muted) !important;
        }

        html[data-theme="dark"] .form-label {
            color: var(--text);
        }

        html[data-theme="dark"] .message-form textarea::placeholder {
            color: var(--muted);
        }

        html[data-theme="dark"] .message-form textarea {
            background: #263449;
            color: #ffffff;
        }

        html[data-theme="dark"] .message.received {
            background: #263449;
            color: var(--text);
            border-color: var(--border);
        }

        html[data-theme="dark"] .btn-outline-primary {
            color: #8bdde0;
            border-color: #8bdde0;
        }

        html[data-theme="dark"] .btn-outline-primary:hover {
            background: var(--primary);
            color: #ffffff;
        }

        html[data-theme="dark"] .btn-outline-secondary {
            color: #d1d5db;
            border-color: #6b7280;
        }

        /* =========================
           THEME TOGGLE
        ========================= */

        .theme-toggle {
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            border-radius: 25px;
            padding: 7px 14px;
            font-size: 14px;
            font-weight: 600;
            transition: .2s;
            cursor: pointer;
        }

        .theme-toggle:hover {
            background: var(--secondary);
            color: var(--text);
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 767px) {

            .messages-page {
                padding-top: 18px;
            }

            .message-box {
                height: 350px;
                padding: 12px;
            }

            .message {
                max-width: 90%;
            }

            .theme-toggle {
                padding: 6px 10px;
                font-size: 12px;
            }
        }

    </style>

</head>

<body>

<!-- =========================
     NAVBAR
========================= -->

<nav class="navbar navbar-expand-lg">

    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            HearEase
        </a>

        <div class="ms-auto d-flex align-items-center gap-2">

            <button
                type="button"
                id="themeToggle"
                class="theme-toggle"
                aria-label="Toggle dark mode"
                aria-pressed="false"
            >
                🌙 Dark Mode
            </button>

            <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
                Back to Dashboard
            </a>

        </div>

    </div>

</nav>

<!-- =========================
     MAIN CONTENT
========================= -->

<div class="container messages-page">

    <div class="mb-4">

        <h2 class="messages-heading">
            Messages
        </h2>

        <p class="text-muted mb-0">
            Communicate with your HearEase contacts.
        </p>

    </div>

    <?php if ($success): ?>

        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <div class="row g-4">

        <!-- CONTACT LIST -->

        <div class="col-lg-4">

            <div class="message-card h-100">

                <div class="message-card-header">
                    Contacts
                </div>

                <div class="contact-list">

                    <?php if (empty($contacts)): ?>

                        <p class="text-muted text-center p-4 mb-0">
                            No contacts available.
                        </p>

                    <?php else: ?>

                        <?php foreach ($contacts as $contact): ?>

                            <a
                                href="messages.php?user=<?= (int) $contact['user_id'] ?>"
                                class="contact-item <?= $selected_user === (int) $contact['user_id'] ? 'active' : '' ?>"
                            >

                                <div class="contact-name">
                                    <?= htmlspecialchars($contact['name']) ?>
                                </div>

                                <div class="contact-role">
                                    <?= htmlspecialchars($contact['role']) ?>
                                </div>

                            </a>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- CHAT AREA -->

        <div class="col-lg-8">

            <div class="message-card">

                <?php if ($selected_contact): ?>

                    <div class="conversation-header">

                        <?= htmlspecialchars($selected_contact['name']) ?>

                        <small class="ms-2 opacity-75">
                            (<?= htmlspecialchars($selected_contact['role']) ?>)
                        </small>

                    </div>

                    <div
                        class="message-box"
                        id="messageBox"
                        data-fetch-url="../api/fetch_messages.php"
                        data-send-url="../api/send_messages.php"
                        data-receiver-id="<?= $selected_user ?>"
                        data-user-id="<?= $user_id ?>"
                        data-csrf-token="<?= htmlspecialchars($csrf_token) ?>"
                    >

                        <?php if (empty($messages)): ?>

                            <div class="message-empty">
                                No messages yet. Start a conversation!
                            </div>

                        <?php else: ?>

                            <?php foreach ($messages as $msg): ?>

                                <?php
                                $is_sent = (int) $msg['sender_id'] === $user_id;
                                ?>

                                <div class="message <?= $is_sent ? 'sent' : 'received' ?>">

                                    <div>
                                        <?= nl2br(htmlspecialchars($msg['message_text'])) ?>
                                    </div>

                                    <span class="message-time">
                                        <?= htmlspecialchars(date(
                                            'd M Y, h:i A',
                                            strtotime($msg['created_at'])
                                        )) ?>
                                    </span>

                                    <?php if ($is_sent): ?>

                                        <div class="message-actions">

                                            <a href="messages.php?user=<?= $selected_user ?>&edit=<?= (int) $msg['message_id'] ?>">
                                                Edit
                                            </a>

                                            <form method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Are you sure you want to delete this message?');">

                                                <input type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($csrf_token) ?>">

                                                <input type="hidden"
                                                    name="action"
                                                    value="delete">

                                                <input type="hidden"
                                                    name="message_id"
                                                    value="<?= (int) $msg['message_id'] ?>">

                                                <input type="hidden"
                                                    name="receiver_id"
                                                    value="<?= $selected_user ?>">

                                                <button type="submit" class="btn btn-link p-0">
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                    <!-- MESSAGE INPUT -->

                    <div class="message-form">

                        <?php if ($edit_message): ?>

                            <form method="POST">

                                <input type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($csrf_token) ?>">

                                <input type="hidden"
                                    name="action"
                                    value="edit">

                                <input type="hidden"
                                    name="message_id"
                                    value="<?= (int) $edit_message['message_id'] ?>">

                                <input type="hidden"
                                    name="receiver_id"
                                    value="<?= $selected_user ?>">

                                <label class="form-label fw-semibold">
                                    Edit Message
                                </label>

                                <textarea
                                    name="message_text"
                                    class="form-control mb-3"
                                    rows="3"
                                    maxlength="10000"
                                    required
                                ><?= htmlspecialchars($edit_message['message_text']) ?></textarea>

                                <button type="submit" class="btn btn-primary">
                                    Update Message
                                </button>

                                <a href="messages.php?user=<?= $selected_user ?>"
                                    class="btn btn-outline-secondary">
                                    Cancel
                                </a>

                            </form>

                        <?php else: ?>

                            <form method="POST" id="messageForm">

                                <input type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($csrf_token) ?>">

                                <input type="hidden"
                                    name="action"
                                    value="send">

                                <input type="hidden"
                                    name="receiver_id"
                                    value="<?= $selected_user ?>">

                                <label class="form-label fw-semibold">
                                    Write a Message
                                </label>

                                <textarea
                                    name="message_text"
                                    id="messageInput"
                                    class="form-control mb-3"
                                    rows="3"
                                    maxlength="10000"
                                    placeholder="Type your message here..."
                                    required
                                ></textarea>

                                <div id="loadingIndicator">
                                    Sending message...
                                </div>

                                <div id="messageStatus"></div>

                                <button type="submit" class="btn btn-primary">
                                    Send Message
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <div class="p-5 text-center">

                        <h5 class="messages-heading">
                            Welcome to HearEase Messages
                        </h5>

                        <p class="text-muted mb-0">
                            Select a contact from the left side to start messaging.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<!-- =========================
     JAVASCRIPT
========================= -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

    /* Scroll chat to bottom */

    const messageBox = document.getElementById('messageBox');

    if (messageBox) {
        messageBox.scrollTop = messageBox.scrollHeight;
    }

</script>

<!-- Existing Fetch API JavaScript -->
<script src="../assets/js/message.js"></script>

<script>

    /* =========================
       DARK / LIGHT MODE
    ========================= */

    const themeToggle = document.getElementById('themeToggle');

    function applyTheme(theme) {

        document.documentElement.setAttribute('data-theme', theme);

        localStorage.setItem('hearease-theme', theme);

        if (themeToggle) {

            if (theme === 'dark') {

                themeToggle.innerHTML = '☀️ Light Mode';

                themeToggle.setAttribute('aria-pressed', 'true');

            } else {

                themeToggle.innerHTML = '🌙 Dark Mode';

                themeToggle.setAttribute('aria-pressed', 'false');

            }
        }
    }

    // Load saved theme

    const savedTheme = localStorage.getItem('hearease-theme') || 'light';

    applyTheme(savedTheme);

    // Toggle theme

    if (themeToggle) {

        themeToggle.addEventListener('click', function () {

            const currentTheme =
                document.documentElement.getAttribute('data-theme');

            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

            applyTheme(newTheme);

        });
    }

</script>

</body>
</html>