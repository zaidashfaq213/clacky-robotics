<?php
session_start();
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']['id']) || !isset($_GET['receiver_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$sender_id = (int)$_SESSION['user']['id'];
$receiver_id = (int)$_GET['receiver_id'];

try {
    // Get messages between the two users
    $stmt = $pdo->prepare("
        SELECT m.*, u.username as sender_username 
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE (m.sender_id = ? AND m.receiver_id = ? OR m.sender_id = ? AND m.receiver_id = ?) 
        AND m.is_deleted = FALSE 
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$sender_id, $receiver_id, $receiver_id, $sender_id]);
    $messages = $stmt->fetchAll();
    
    // Mark messages as read if they were sent to current user
    try {
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET is_read = TRUE 
            WHERE sender_id = ? AND receiver_id = ? AND (is_read = FALSE OR is_read IS NULL) AND is_deleted = FALSE
        ");
        $stmt->execute([$receiver_id, $sender_id]);
    } catch (Exception $e) {
        // If is_read column doesn't exist, ignore the error
        error_log('Update is_read failed (column might not exist): ' . $e->getMessage());
    }

    echo json_encode(['success' => true, 'messages' => $messages]);
    
} catch (Exception $e) {
    error_log('Get messages error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>