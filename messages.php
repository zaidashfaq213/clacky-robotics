<?php
session_start();
require_once './includes/config.php';
require_once './includes/languages.php';

if (!isset($_SESSION['user']['id'])) {
    header('Location: login.php');
    exit;
}

$currentLang = getCurrentLanguage();
error_log('Session user ID in messages.php: ' . $_SESSION['user']['id']);
?>

<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($currentLang); ?>">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <link rel="shortcut icon" href="./assets/images/logo.jpg" type="image/x-icon">
    <title><?php echo getText('messages', $currentLang); ?> - Clacky</title>
    <link rel="stylesheet" href="./assets/css/messages.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <script defer src="./assets/js/messages.js"></script>
</head>
<body>
    <div id="app">
        <!-- Language Selector -->
        <div class="lang-selector-main">
            <select id="language-selector" onchange="changeLanguage()">
                <option value="en" <?php echo $currentLang === 'en' ? 'selected' : ''; ?>><?php echo getText('english', $currentLang); ?></option>
                <option value="fr" <?php echo $currentLang === 'fr' ? 'selected' : ''; ?>><?php echo getText('french', $currentLang); ?></option>
                <option value="ht" <?php echo $currentLang === 'ht' ? 'selected' : ''; ?>><?php echo getText('haitian_creole', $currentLang); ?></option>
                <option value="sp" <?php echo $currentLang === 'sp' ? 'selected' : ''; ?>><?php echo getText('spanish', $currentLang); ?></option>
            </select>
        </div>

        <!-- Messages Page -->
        <div class="page page-messages active">
            <div class="messages-container">
                <!-- Conversations Sidebar -->
                <div class="conversations-sidebar">
                    <div class="sidebar-header">
                        <a href="feed.php" class="back-btn"><i class="fas fa-chevron-left"></i></a>
                        <h2><?php echo getText('messages', $currentLang); ?></h2>
                    </div>
                    <div class="conversations-list" id="conversationsList"></div>
                </div>

                <!-- Chat Area -->
                <div class="chat-area" id="chatArea">
                    <div class="chat-header" id="chatHeader">
                        <h3 id="chatWithUser"><?php echo getText('chat_with', $currentLang); ?> @<span id="chatUsername"></span></h3>
                    </div>
                    <div class="chat-messages" id="chatMessages"></div>
                    <form id="sendMessageForm" class="chat-form">
                        <input type="text" id="messageInput" name="message_text" placeholder="<?php echo getText('type_message', $currentLang); ?>" required>
                        <button type="submit"><?php echo getText('send', $currentLang); ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const currentUserId = <?php echo (int)$_SESSION['user']['id']; ?>;
        const translations = {
            chat_with: "<?php echo getText('chat_with', $currentLang); ?>",
            chat_error: "<?php echo getText('chat_error', $currentLang); ?>",
            send_message_error: "<?php echo getText('send_message_error', $currentLang); ?>",
            delete_message_error: "<?php echo getText('delete_message_error', $currentLang); ?>",
            confirm_delete_message: "<?php echo getText('confirm_delete_message', $currentLang); ?>",
            select_user: "<?php echo getText('select_user', $currentLang); ?>"
        };
        console.log('Current User ID:', currentUserId);
        
        // Check if user_id is passed in URL
        const urlParams = new URLSearchParams(window.location.search);
        const userIdFromUrl = urlParams.get('user_id');
        if (userIdFromUrl) {
            console.log('User ID from URL:', userIdFromUrl);
        }
    </script>
</body>
</html>