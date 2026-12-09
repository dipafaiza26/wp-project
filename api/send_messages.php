<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Please login first.'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'] ?? ''));

$permissions = [
    'admin' => ['admin', 'user', 'staff', 'family'],
    'user' => ['admin', 'staff'],
    'staff' => ['admin', 'user', 'family'],
    'family' => ['admin', 'staff']
];

if (!isset($permissions[$role])) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid user role.'
    ]);
    exit;
}

// Verify CSRF token
$csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf_token)
) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid security token.'
    ]);
    exit;
}

// Read JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON data.'
    ]);
    exit;
}

$receiver_id = (int) ($data['receiver_id'] ?? 0);
$message_text = trim($data['message_text'] ?? '');

if (
    $receiver_id <= 0 ||
    $receiver_id === $user_id ||
    $message_text === ''
) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid message.'
    ]);
    exit;
}

if (strlen($message_text) > 10000) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Message is too long.'
    ]);
    exit;
}

try {

    // Verify receiver
    $stmt = $pdo->prepare(
        "SELECT user_id, role
         FROM users
         WHERE user_id = ?"
    );

    $stmt->execute([$receiver_id]);

    $receiver = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$receiver ||
        !in_array(
            strtolower(trim($receiver['role'])),
            $permissions[$role],
            true
        )
    ) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'You are not allowed to message this account.'
        ]);
        exit;
    }

    // Save message
    $stmt = $pdo->prepare(
        "INSERT INTO messages
         (sender_id, receiver_id, message_text)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([
        $user_id,
        $receiver_id,
        $message_text
    ]);

    $message_id = (int) $pdo->lastInsertId();

    // Create notification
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

    echo json_encode([
        'success' => true,
        'message' => 'Message sent successfully.',
        'message_id' => $message_id
    ]);

} catch (Throwable $e) {

    error_log('Send message error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to send message.'
    ]);
}