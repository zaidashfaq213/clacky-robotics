<?php
session_start();
require '../includes/config.php';

header('Content-Type: text/plain');

if (!isset($_SESSION['user'])) {
    echo "error: User not logged in";
    exit;
}

$video_id = $_POST['video_id'] ?? null;
$comment = $_POST['comment'] ?? null;
$reply_to = $_POST['reply_to'] ?? null;
$user_id = $_SESSION['user']['id'];

if (!$video_id || !$comment) {
    echo "error: Missing video_id or comment";
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO comments (video_id, user_id, comment, reply_to) VALUES (?, ?, ?, ?)");
    $stmt->execute([$video_id, $user_id, $comment, $reply_to ?: null]);
    echo "success";
} catch (Exception $e) {
    echo "error: " . $e->getMessage();
}
?>