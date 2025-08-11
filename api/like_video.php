<?php
session_start();
require '../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user']['id'];
$video_id = intval($_POST['video_id'] ?? 0);
$action = $_POST['action'] ?? 'toggle';

if (!$video_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid video ID']);
    exit;
}

try {
    // Check if user already liked this video
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND video_id = ?");
    $stmt->execute([$user_id, $video_id]);
    $liked = $stmt->fetch();

    if ($liked) {
        // Unlike
        $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND video_id = ?")->execute([$user_id, $video_id]);
        $status = 'unliked';
    } else {
        // Like (only one like per user per video)
        $pdo->prepare("INSERT INTO likes (user_id, video_id) VALUES (?, ?)")->execute([$user_id, $video_id]);
        $status = 'liked';
    }

    // Get updated like count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE video_id = ?");
    $countStmt->execute([$video_id]);
    $likes = (int)$countStmt->fetchColumn();

    echo json_encode([
        'success' => true, 
        'status' => $status, 
        'likes' => $likes,
        'message' => $status === 'liked' ? 'Video liked!' : 'Video unliked!'
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
