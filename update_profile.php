<?php
session_start();
require 'includes/config.php'; // adjust path as needed

if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit;
}

$userEmail = $_SESSION['user']['email'];

// Sanitize & fetch form inputs
$fullName = trim($_POST['full_name'] ?? '');
$username = trim($_POST['username'] ?? '');
$bio = trim($_POST['bio'] ?? '');

// Handle profile picture upload
$profilePicPath = null;
if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    $fileTmp = $_FILES['profile_pic']['tmp_name'];
    $fileName = basename($_FILES['profile_pic']['name']);
    $targetDir = "uploads/profile_pics/";
    $targetFile = $targetDir . time() . "_" . $fileName;

    // Create directory if not exists
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    // Move uploaded file
    if (move_uploaded_file($fileTmp, $targetFile)) {
        $profilePicPath = $targetFile;
    }
}

// Prepare SQL
$sql = "UPDATE users SET full_name = ?, username = ?, bio = ?" . ($profilePicPath ? ", profile_pic = ?" : "") . " WHERE email = ?";
$stmt = $pdo->prepare($sql);

// Bind values
$params = [$fullName, $username, $bio];
if ($profilePicPath) $params[] = $profilePicPath;
$params[] = $userEmail;

// Execute
if ($stmt->execute($params)) {
    // Update session
    $_SESSION['user']['name'] = $fullName;
    $_SESSION['user']['username'] = $username;
    $_SESSION['user']['bio'] = $bio;
    if ($profilePicPath) {
        $_SESSION['user']['profile_pic'] = $profilePicPath;
    }

    $_SESSION['success'] = "Profile updated successfully.";
} else {
    $_SESSION['error'] = "Something went wrong. Try again.";
}

header("Location: ./feed.php");

exit;
?>
