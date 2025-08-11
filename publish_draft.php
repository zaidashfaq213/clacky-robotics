<?php
session_start();
require './includes/config.php';

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user']['id'];
$data = json_decode(file_get_contents('php://input'), true);
$draft_id = $data['draft_id'];

$draftStmt = $pdo->prepare("SELECT * FROM drafts WHERE id = ? AND user_id = ?");
$draftStmt->execute([$draft_id, $user_id]);
$draft = $draftStmt->fetch();

if ($draft) {
    $stmt = $pdo->prepare("INSERT INTO videos (user_id, video_path, title, hashtags) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $draft['video_path'], $draft['title'], $draft['hashtags']]);
    $pdo->prepare("DELETE FROM drafts WHERE id = ?")->execute([$draft_id]);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Draft not found']);
}
?>