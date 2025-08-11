<?php
session_start();
require './includes/config.php';

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user']['id'];
$data = json_decode(file_get_contents('php://input'), true);
$follow_id = $data['user_id'];

$checkStmt = $pdo->prepare("SELECT * FROM followers WHERE follower_id = ? AND user_id = ?");
$checkStmt->execute([$user_id, $follow_id]);
$following = $checkStmt->fetch();

if ($following) {
    $stmt = $pdo->prepare("DELETE FROM followers WHERE follower_id = ? AND user_id = ?");
    $stmt->execute([$user_id, $follow_id]);
    $following = false;
} else {
    $stmt = $pdo->prepare("INSERT INTO followers (follower_id, user_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $follow_id]);
    $following = true;
}

echo json_encode(['success' => true, 'following' => $following]);
?>