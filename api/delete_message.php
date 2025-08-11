<?php
session_start();
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']['id']) || !isset($_POST['message_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$user_id = (int)$_SESSION['user']['id'];
$message_id = (int)$_POST['message_id'];

try {
    // Check if message exists and belongs to current user
    $stmt = $pdo->prepare("SELECT sender_id FROM messages WHERE id = ? AND is_deleted = FALSE");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch();
    
    if ($message && $message['sender_id'] == $user_id) {
        // Soft delete the message
        $stmt = $pdo->prepare("UPDATE messages SET is_deleted = TRUE WHERE id = ?");
        $stmt->execute([$message_id]);
        
        echo json_encode(['success' => true, 'message_id' => $message_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Unauthorized or message not found']);
    }
    
} catch (Exception $e) {
    error_log('Delete message error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>