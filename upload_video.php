<?php
session_start();
require './includes/config.php';

// Check if user is logged in and session contains user ID
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ensure directories exist
    $videoDir = 'Uploads/videos/';
    $draftDir = 'Uploads/drafts/';
    if (!is_dir($videoDir)) mkdir($videoDir, 0777, true);
    if (!is_dir($draftDir)) mkdir($draftDir, 0777, true);

    if (isset($_POST['uploadBtn']) && isset($_FILES['videoFile'])) {
        $title = $_POST['title'] ?? '';
        $hashtags = $_POST['hashtags'] ?? '';
        $file = $_FILES['videoFile'];

        if ($file['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            $uploadPath = $videoDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $stmt = $pdo->prepare("INSERT INTO videos (user_id, video_path, title, hashtags) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $uploadPath, $title, $hashtags]);
                header("Location: feed.php?upload=success");
                exit;
            } else {
                echo "Failed to upload video.";
            }
        } else {
            echo "File upload error: " . $file['error'];
        }
    } elseif (isset($_POST['draftBtn']) && isset($_FILES['videoFile'])) {
        $title = $_POST['title'] ?? '';
        $hashtags = $_POST['hashtags'] ?? '';
        $file = $_FILES['videoFile'];

        if ($file['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            $uploadPath = $draftDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $stmt = $pdo->prepare("INSERT INTO drafts (user_id, video_path, title, hashtags) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $uploadPath, $title, $hashtags]);
                header("Location: feed.php?draft=saved");
                exit;
            } else {
                echo "Failed to save draft.";
            }
        } else {
            echo "File upload error: " . $file['error'];
        }
    } else {
        echo "Invalid form submission.";
    }
} else {
    echo "Invalid request method.";
}
?>