<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$user_id = (int) $_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'] ?? ''));

$permissions = [
    'admin' => ['admin', 'user', 'staff', 'family'],
    'user' => ['admin', 'staff'],
    'staff' => ['admin', 'user', 'family'],
    'family' => ['admin', 'staff']
];

if (!isset($permissions[$role])) {
    die("Invalid user role.");
}

$allowedRoles = $permissions[$role];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];
$error = "";

$selected_id = (int) ($_GET['with'] ?? $_POST['receiver_id'] ?? 0);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrf_token, $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $action = $_POST['action'] ?? '';

    // Send message fallback (works if JavaScript is unavailable)
    if ($action === 'send') {

        $receiver_id = (int) ($_POST['receiver_id'] ?? 0);
        $message = trim($_POST['message_text'] ?? '');

        if ($receiver_id <= 0 || $message === '') {
            $error = "Please enter a message.";

        } elseif (strlen($message) > 10000) {
            $error = "Message is too long.";

        } else {

            $stmt = $pdo->prepare(
                "SELECT user_id, role FROM users WHERE user_id = ?"
            );

            $stmt->execute([$receiver_id]);
            $receiver = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$receiver || !in_array($receiver['role'], $allowedRoles, true)) {

                $error = "You are not allowed to message this account.";

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO messages
                    (sender_id, receiver_id, message_text)
                    VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $user_id,
                    $receiver_id,
                    $message
                ]);

                $sender_name = $_SESSION['name'] ?? 'Someone';

                $notification_stmt = $pdo->prepare(
                    "INSERT INTO notifications
                    (user_id, title, body, type)
                    VALUES (?, ?, ?, ?)"
                );

                $notification_stmt->execute([
                    $receiver_id,
                    "New Message from " . $sender_name,
                    "You have received a new message.",
                    'general'
                ]);

                header("Location: messages.php?with=" . $receiver_id);
                exit;
            }
        }
    }

    // Edit message
    elseif ($action === 'edit') {

        $message_id = (int) ($_POST['message_id'] ?? 0);
        $new_message = trim($_POST['message_text'] ?? '');

        if ($new_message === '' || strlen($new_message) > 10000) {

            $error = "Please enter a valid message.";

        } else {

            $stmt = $pdo->prepare(
                "UPDATE messages
                 SET message_text = ?
                 WHERE message_id = ?
                 AND sender_id = ?
                 AND receiver_id = ?"
            );

            $stmt->execute([
                $new_message,
                $message_id,
                $user_id,
                $selected_id
            ]);

            if ($stmt->rowCount() > 0) {
                header("Location: messages.php?with=" . $selected_id . "&updated=1");
                exit;
            }

            $error = "Message could not be updated.";
        }
    }

    // Delete message
    elseif ($action === 'delete') {

        $message_id = (int) ($_POST['message_id'] ?? 0);

        $stmt = $pdo->prepare(
            "DELETE FROM messages
             WHERE message_id = ?
             AND sender_id = ?
             AND receiver_id = ?"
        );

        $stmt->execute([
            $message_id,
            $user_id,
            $selected_id
        ]);

        if ($stmt->rowCount() > 0) {
            header("Location: messages.php?with=" . $selected_id . "&deleted=1");
            exit;
        }

        $error = "Message could not be deleted.";
    }
}

// Success messages
if (isset($_GET['updated'])) {
    $error = "Message updated successfully!";
}

if (isset($_GET['deleted'])) {
    $error = "Message deleted successfully!";
}

// Load contacts
$placeholders = implode(',', array_fill(0, count($allowedRoles), '?'));

$sql = "SELECT user_id, name, role
        FROM users
        WHERE role IN ($placeholders)
        AND user_id != ?
        ORDER BY name ASC";

$stmt = $pdo->prepare($sql);

$params = $allowedRoles;
$params[] = $user_id;

$stmt->execute($params);

$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Selected conversation
$selectedContact = null;
$conversation = [];

foreach ($contacts as $contact) {

    if ((int) $contact['user_id'] === $selected_id) {
        $selectedContact = $contact;
        break;
    }
}

if ($selectedContact) {

    // Mark received messages as read
    $stmt = $pdo->prepare(
        "UPDATE messages
         SET is_read = 1
         WHERE sender_id = ?
         AND receiver_id = ?"
    );

    $stmt->execute([$selected_id, $user_id]);

    // Load conversation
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
        $selected_id,
        $selected_id,
        $user_id
    ]);

    $conversation = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Load message for editing
$edit_id = (int) ($_GET['edit'] ?? 0);
$editMessage = null;

if ($edit_id > 0 && $selectedContact) {

    $stmt = $pdo->prepare(
        "SELECT * FROM messages
         WHERE message_id = ?
         AND sender_id = ?
         AND receiver_id = ?"
    );

    $stmt->execute([
        $edit_id,
        $user_id,
        $selected_id
    ]);

    $editMessage = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editMessage) {
        $error = "You cannot edit this message.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Messages - HearEase</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>

.message-box {
    height: 400px;
    overflow-y: auto;
    background: #f8f9fa;
    padding: 15px;
}

.sent {
    background: #cfe2ff;
    padding: 10px;
    border-radius: 10px;
    max-width: 85%;
    margin-left: auto;
    margin-bottom: 12px;
}

.received {
    background: #e2e3e5;
    padding: 10px;
    border-radius: 10px;
    max-width: 85%;
    margin-right: auto;
    margin-bottom: 12px;
}

</style>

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

<div class="container mt-4 mb-5">

<h2>Messages</h2>

<p class="text-muted">
Communicate with other members of HearEase.
</p>

<?php if ($error): ?>

<div class="alert alert-info">
<?php echo htmlspecialchars($error); ?>
</div>

<?php endif; ?>

<div class="row g-3">

<!-- Contact List -->
<div class="col-md-4">

<div class="card shadow-sm">

<div class="card-header bg-primary text-white">
Contacts
</div>

<div class="list-group list-group-flush">

<?php if (count($contacts) > 0): ?>

<?php foreach ($contacts as $contact): ?>

<a href="messages.php?with=<?php echo (int) $contact['user_id']; ?>"
class="list-group-item list-group-item-action
<?php echo $selected_id === (int) $contact['user_id'] ? 'active' : ''; ?>">

<strong>
<?php echo htmlspecialchars($contact['name']); ?>
</strong>

<br>

<small>
<?php echo htmlspecialchars(ucfirst($contact['role'])); ?>
</small>

</a>

<?php endforeach; ?>

<?php else: ?>

<div class="p-3 text-muted">
No contacts available.
</div>

<?php endif; ?>

</div>
</div>
</div>

<!-- Conversation -->
<div class="col-md-8">

<div class="card shadow-sm">

<?php if ($selectedContact): ?>

<div class="card-header bg-primary text-white">

<strong>
<?php echo htmlspecialchars($selectedContact['name']); ?>
</strong>

<small>
(<?php echo htmlspecialchars(ucfirst($selectedContact['role'])); ?>)
</small>

</div>

<!-- Message Box -->
<div
class="message-box"
id="messageBox"
data-fetch-url="../api/fetch_messages.php"
data-send-url="../api/send_messages.php"
data-receiver-id="<?php echo $selected_id; ?>"
data-user-id="<?php echo $user_id; ?>"
data-csrf-token="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>"
>

<?php if (count($conversation) > 0): ?>

<?php foreach ($conversation as $msg): ?>

<div class="<?php echo (int) $msg['sender_id'] === $user_id ? 'sent' : 'received'; ?>">

<strong>
<?php echo htmlspecialchars($msg['sender_name']); ?>
</strong>

<p class="mb-1">
<?php echo nl2br(htmlspecialchars($msg['message_text'])); ?>
</p>

<small class="text-muted">

<?php echo htmlspecialchars($msg['created_at']); ?>

<?php if ((int) $msg['sender_id'] === $user_id): ?>

<?php echo (int) $msg['is_read'] === 1 ? ' ✓✓ Read' : ' ✓ Sent'; ?>

<?php endif; ?>

</small>

<?php if ((int) $msg['sender_id'] === $user_id): ?>

<div class="mt-2">

<a href="messages.php?with=<?php echo $selected_id; ?>&edit=<?php echo (int) $msg['message_id']; ?>"
class="btn btn-sm btn-warning">
Edit
</a>

<form method="POST" class="d-inline"
onsubmit="return confirm('Are you sure you want to delete this message?');">

<input type="hidden" name="csrf_token"
value="<?php echo htmlspecialchars($csrf_token); ?>">

<input type="hidden" name="action" value="delete">

<input type="hidden" name="message_id"
value="<?php echo (int) $msg['message_id']; ?>">

<input type="hidden" name="receiver_id"
value="<?php echo $selected_id; ?>">

<button type="submit" class="btn btn-sm btn-danger">
Delete
</button>

</form>

</div>

<?php endif; ?>

</div>

<?php endforeach; ?>

<?php else: ?>

<p class="text-center text-muted mt-5">
No messages yet. Start a conversation!
</p>

<?php endif; ?>

</div>

<div class="card-body">

<?php if ($editMessage): ?>

<!-- Edit Form -->

<h5>Edit Message</h5>

<form method="POST">

<input type="hidden" name="csrf_token"
value="<?php echo htmlspecialchars($csrf_token); ?>">

<input type="hidden" name="action" value="edit">

<input type="hidden" name="message_id"
value="<?php echo (int) $editMessage['message_id']; ?>">

<input type="hidden" name="receiver_id"
value="<?php echo $selected_id; ?>">

<textarea name="message_text" class="form-control mb-2"
rows="3" maxlength="10000" required><?php
echo htmlspecialchars($editMessage['message_text']);
?></textarea>

<button type="submit" class="btn btn-warning">
Update Message
</button>

<a href="messages.php?with=<?php echo $selected_id; ?>"
class="btn btn-secondary">
Cancel
</a>

</form>

<?php else: ?>

<!-- Fetch API Send Form -->

<form id="messageForm" method="POST">

<input type="hidden" name="csrf_token"
value="<?php echo htmlspecialchars($csrf_token); ?>">

<input type="hidden" name="action" value="send">

<input type="hidden" name="receiver_id"
value="<?php echo $selected_id; ?>">

<div class="input-group">

<textarea
id="messageInput"
name="message_text"
class="form-control"
placeholder="Type your message..."
rows="2"
maxlength="10000"
required></textarea>

<button type="submit" class="btn btn-primary" id="sendButton">
Send
</button>

</div>

<!-- Loading Indicator -->
<div id="loadingIndicator" class="text-primary mt-2 d-none">
<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
<span>Sending message...</span>
</div>

<!-- Status Message -->
<div id="messageStatus" class="mt-2" role="status" aria-live="polite"></div>

</form>

<?php endif; ?>

</div>

<?php else: ?>

<div class="card-body text-center p-5">

<h5>Welcome to HearEase Messages</h5>

<p class="text-muted">
Select a contact to start messaging.
</p>

</div>

<?php endif; ?>

</div>

</div>

</div>

</div>

<script>
const initialMessageBox = document.getElementById('messageBox');

if (initialMessageBox) {
    initialMessageBox.scrollTop = initialMessageBox.scrollHeight;
}
</script>

<script src="../assets/js/message.js"></script>

</body>
</html>