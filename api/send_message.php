<?php
session_start();
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']['id']) || !isset($_POST['receiver_id']) || !isset($_POST['message_text'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    error_log('Send message failed: Missing parameters - Session ID: ' . ($_SESSION['user']['id'] ?? 'none') . ', Receiver ID: ' . ($_POST['receiver_id'] ?? 'none'));
    exit;
}

$sender_id = (int)$_SESSION['user']['id'];
$receiver_id = (int)$_POST['receiver_id'];
$message_text = trim($_POST['message_text']);

if (empty($message_text)) {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
    error_log('Send message failed: Empty message');
    exit;
}

if ($sender_id === $receiver_id) {
    echo json_encode(['success' => false, 'message' => 'Cannot send message to self']);
    error_log('Send message failed: Self message - Sender ID: ' . $sender_id);
    exit;
}

try {
    // Insert the message
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message_text) VALUES (?, ?, ?)");
    $stmt->execute([$sender_id, $receiver_id, $message_text]);
    $message_id = $pdo->lastInsertId();
    
    // Get the created message with sender info
    $stmt = $pdo->prepare("
        SELECT m.*, u.username as sender_username 
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE m.id = ?
    ");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch();
    
    echo json_encode(['success' => true, 'message' => $message]);
    
} catch (Exception $e) {
    error_log('Send message failed: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>