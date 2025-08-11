<?php
session_start();
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    error_log('Get conversations failed: No session');
    exit;
}

$user_id = (int)$_SESSION['user']['id'];

try {
    // Get all conversations for the current user
    $stmt = $pdo->prepare("
        SELECT DISTINCT 
            u.id AS user_id, 
            u.username,
            u.profile_pic,
            (SELECT message_text 
             FROM messages m 
             WHERE (m.sender_id = u.id AND m.receiver_id = ? OR m.sender_id = ? AND m.receiver_id = u.id) 
             AND m.is_deleted = FALSE 
             ORDER BY m.created_at DESC LIMIT 1) AS last_message,
            (SELECT MAX(created_at) 
             FROM messages 
             WHERE (sender_id = u.id AND receiver_id = ? OR sender_id = ? AND receiver_id = u.id) 
             AND is_deleted = FALSE) AS last_message_time,
            (SELECT COUNT(*) 
             FROM messages 
             WHERE sender_id = u.id AND receiver_id = ? AND (is_read = FALSE OR is_read IS NULL) AND is_deleted = FALSE) AS unread_count
        FROM users u
        JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id)
        WHERE (m.sender_id = ? OR m.receiver_id = ?) 
        AND u.id != ? 
        AND m.is_deleted = FALSE
        GROUP BY u.id
        ORDER BY last_message_time DESC
    ");
    
    $stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
    $conversations = $stmt->fetchAll();

    echo json_encode(['success' => true, 'conversations' => $conversations]);
    
} catch (Exception $e) {
    error_log('Get conversations error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>