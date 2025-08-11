<?php
/**
 * Language switching handler
 * Handles AJAX requests to change user's session language
 */

session_start();

// Valid languages
$validLanguages = ['en', 'fr', 'ht', 'sp'];

// Check if language parameter is provided and valid
if (isset($_POST['language']) && in_array($_POST['language'], $validLanguages)) {
    $language = $_POST['language'];
    
    // Set session language
    $_SESSION['user_language'] = $language;
    
    // Update user's language preference in database if logged in
    if (isset($_SESSION['user']['id'])) {
        try {
            require './includes/config.php';
            $stmt = $pdo->prepare("UPDATE users SET language = ? WHERE id = ?");
            $stmt->execute([$language, $_SESSION['user']['id']]);
        } catch (Exception $e) {
            // Log error silently - language change still works for session
        }
    }
    
    // Return success response
    http_response_code(200);
    echo json_encode(['success' => true, 'language' => $language]);
} else {
    // Return error response
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid language']);
}
?> 