<?php
session_start();
require './includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo "Please log in first to test messaging system.";
    exit;
}

echo "<h2>Messaging System Test</h2>";
echo "<p>Current user: " . $_SESSION['user']['username'] . " (ID: " . $_SESSION['user']['id'] . ")</p>";

// Test database connection
try {
    $stmt = $pdo->query("SELECT COUNT(*) as user_count FROM users");
    $result = $stmt->fetch();
    echo "<p>✅ Database connection: OK (Users: " . $result['user_count'] . ")</p>";
    
    // Test messages table
    $stmt = $pdo->query("SELECT COUNT(*) as message_count FROM messages");
    $result = $stmt->fetch();
    echo "<p>✅ Messages table: OK (Messages: " . $result['message_count'] . ")</p>";
    
    // Test API endpoints
    echo "<h3>API Endpoints Test:</h3>";
    
    // Test get_conversations.php
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/api/get_conversations.php");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIE, "PHPSESSID=" . session_id());
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200) {
        $data = json_decode($response, true);
        if ($data && isset($data['success'])) {
            echo "<p>✅ get_conversations.php: OK</p>";
        } else {
            echo "<p>❌ get_conversations.php: Invalid response</p>";
        }
    } else {
        echo "<p>❌ get_conversations.php: HTTP $httpCode</p>";
    }
    
    echo "<h3>Quick Links:</h3>";
    echo "<p><a href='feed.php'>Go to Feed</a></p>";
    echo "<p><a href='messages.php'>Go to Messages</a></p>";
    echo "<p><a href='includes/update_messages_table.php'>Update Messages Table</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?> 