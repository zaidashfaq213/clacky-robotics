<?php
require '../includes/config.php';
header('Content-Type: application/json');

$video_id = $_GET['video_id'] ?? null;

if (!$video_id) {
    echo json_encode([]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.username, u.profile_pic,
               r.comment AS reply_text, ru.username AS reply_username
        FROM comments c
        JOIN users u ON c.user_id = u.id
        LEFT JOIN comments r ON c.reply_to = r.id
        LEFT JOIN users ru ON r.user_id = ru.id
        WHERE c.video_id = ? AND c.hidden = 0
        ORDER BY c.pinned DESC, c.created_at DESC
    ");
    $stmt->execute([$video_id]);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($comments);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>