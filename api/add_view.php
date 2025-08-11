<?php
session_start();
require '../includes/config.php';

$video_id = intval($_POST['video_id'] ?? 0);
$user_id = isset($_SESSION['user']) ? $_SESSION['user']['id'] : null;

// Only count a view if video_id is valid
if ($video_id > 0) {
    // Insert into views table (one view per user per video per session)
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT id FROM views WHERE user_id = ? AND video_id = ?");
        $stmt->execute([$user_id, $video_id]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO views (user_id, video_id) VALUES (?, ?)")->execute([$user_id, $video_id]);
            $pdo->prepare("UPDATE videos SET views = views + 1 WHERE id = ?")->execute([$video_id]);
        }
    } else {
        // For guests, just increment views (optional: use IP/session for uniqueness)
        $pdo->prepare("UPDATE videos SET views = views + 1 WHERE id = ?")->execute([$video_id]);
    }
    // Get updated view count
    $stmt = $pdo->prepare("SELECT views FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    $views = (int)$stmt->fetchColumn();
    echo json_encode(['success' => true, 'views' => $views]);
} else {
    echo json_encode(['success' => false]);
}
