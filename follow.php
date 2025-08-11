<?php
session_start();
require 'includes/config.php';

$userId = $_SESSION['user']['id'];
$targetUserId = $_POST['target_user_id'];

$stmt = $pdo->prepare("SELECT * FROM followers WHERE user_id = ? AND follower_id = ?");
$stmt->execute([$targetUserId, $userId]);

if ($stmt->rowCount() > 0) {
    // Already following — unfollow
    $pdo->prepare("DELETE FROM followers WHERE user_id = ? AND follower_id = ?")
        ->execute([$targetUserId, $userId]);
    echo "unfollowed";
} else {
    // Follow
    $pdo->prepare("INSERT INTO followers (user_id, follower_id) VALUES (?, ?)")
        ->execute([$targetUserId, $userId]);
    echo "followed";
}
?>
