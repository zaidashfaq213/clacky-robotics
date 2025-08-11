<?php
session_start();
require './includes/config.php';

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'likes' => 0]);
    exit;
}

$user_id = $_SESSION['user']['id'];
// Support both JSON and form POST
if ($_SERVER['CONTENT_TYPE'] === 'application/json') {
    $data = json_decode(file_get_contents('php://input'), true);
    $video_id = $data['video_id'] ?? 0;
} else {
    $video_id = $_POST['video_id'] ?? 0;
}
$video_id = intval($video_id);

// Check if already liked
$stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND video_id = ?");
$stmt->execute([$user_id, $video_id]);
$liked = $stmt->fetch();

if ($liked) {
    // Unlike
    $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND video_id = ?")->execute([$user_id, $video_id]);
    $status = 'unliked';
} else {
    // Like
    $pdo->prepare("INSERT INTO likes (user_id, video_id) VALUES (?, ?)")->execute([$user_id, $video_id]);
    $status = 'liked';
}

// Get like count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE video_id = ?");
$countStmt->execute([$video_id]);
$likes = (int)$countStmt->fetchColumn();

echo json_encode(['status' => $status, 'likes' => $likes]);
?>