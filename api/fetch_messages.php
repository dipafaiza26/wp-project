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

$receiver_id = filter_input(INPUT_GET, 'with', FILTER_VALIDATE_INT);

if (!$receiver_id || $receiver_id <= 0 || $receiver_id === $user_id) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid contact.'
    ]);
    exit;
}

try {

    // Verify receiver permission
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
            'message' => 'You cannot access this conversation.'
        ]);
        exit;
    }

    // Mark received messages as read
    $stmt = $pdo->prepare(
        "UPDATE messages
         SET is_read = 1
         WHERE sender_id = ?
         AND receiver_id = ?"
    );

    $stmt->execute([$receiver_id, $user_id]);

    // Fetch conversation
    $stmt = $pdo->prepare(
        "SELECT
            m.message_id,
            m.sender_id,
            m.receiver_id,
            m.message_text,
            m.created_at,
            m.is_read,
            u.name AS sender_name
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
        $receiver_id,
        $receiver_id,
        $user_id
    ]);

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);

} catch (Throwable $e) {

    error_log('Fetch messages error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to load messages.'
    ]);
}