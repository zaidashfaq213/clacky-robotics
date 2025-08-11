<?php
session_start();
require '../includes/config.php';

if (!isset($_SESSION['user'])) exit('Unauthorized');
$user_id = $_SESSION['user']['id'];
$target_id = intval($_POST['target_id']);

$stmt = $pdo->prepare("SELECT id FROM followers WHERE user_id=? AND follower_id=?");
$stmt->execute([$target_id, $user_id]);
if ($stmt->fetch()) {
    // Unfollow
    $pdo->prepare("DELETE FROM followers WHERE user_id=? AND follower_id=?")->execute([$target_id, $user_id]);
    echo 'unfollowed';
} else {
    // Follow
    $pdo->prepare("INSERT INTO followers (user_id, follower_id) VALUES (?, ?)")->execute([$target_id, $user_id]);
    echo 'followed';
}
