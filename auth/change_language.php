<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['language'])) {
    $language = $_POST['language'];
    
    // Validate language
    $validLanguages = ['en', 'fr', 'ht', 'sp'];
    if (in_array($language, $validLanguages)) {
        $_SESSION['user_language'] = $language;
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid language']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?> 