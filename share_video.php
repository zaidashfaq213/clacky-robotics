<?php
session_start();
require './includes/config.php';

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user']['id'];
$data = json_decode(file_get_contents('php://input'), true);
$video_id = $data['video_id'];
$platform = $data['platform'];

$stmt = $pdo->prepare("INSERT INTO shares (user_id, video_id, platform) VALUES (?, ?, ?)");
$stmt->execute([$user_id, $video_id, $platform]);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM shares WHERE video_id = ?");
$countStmt->execute([$video_id]);
$count = $countStmt->fetchColumn();

echo json_encode(['success' => true, 'count' => $count]);
?>