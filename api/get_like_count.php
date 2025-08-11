<?php
session_start();
require '../includes/config.php';

$video_id = intval($_GET['video_id'] ?? 0);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE video_id = ?");
$stmt->execute([$video_id]);
$likes = (int)$stmt->fetchColumn();

$liked_by_user = false;
if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user']['id'];
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND video_id = ?");
    $stmt->execute([$user_id, $video_id]);
    $liked_by_user = $stmt->fetch() ? true : false;
}

echo json_encode(['likes' => $likes, 'liked_by_user' => $liked_by_user]);
