<?php
session_start();
require_once '../includes/config.php';

header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'User not logged in']);
        exit;
    }

    $userId = $_SESSION['user_id'];
    
    // Get unread message count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as unread_count 
        FROM messages 
        WHERE receiver_id = ? AND (is_read = FALSE OR is_read IS NULL) AND is_deleted = FALSE
    ");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    
    $unreadCount = (int)$result['unread_count'];
    
    echo json_encode([
        'success' => true,
        'unread_count' => $unreadCount
    ]);

} catch (Exception $e) {
    error_log('Error in get_unread_count.php: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'unread_count' => 0
    ]);
}
?> 