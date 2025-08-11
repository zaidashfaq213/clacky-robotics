<?php
session_start();
require_once './includes/config.php';

echo "<h2>API Test</h2>";

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo "<p>❌ Not logged in</p>";
    exit;
}

echo "<p>✅ Logged in as: " . $_SESSION['user']['username'] . " (ID: " . $_SESSION['user']['id'] . ")</p>";

// Test get_user API directly
try {
    $stmt = $pdo->query("SELECT id, username FROM users WHERE id != " . $_SESSION['user']['id'] . " LIMIT 1");
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p>Testing get_user API with user ID: " . $user['id'] . "</p>";
        
        // Test the API endpoint
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/api/get_user.php?id=" . $user['id']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_COOKIE, "PHPSESSID=" . session_id());
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        echo "<p>HTTP Code: $httpCode</p>";
        echo "<p>Response: " . htmlspecialchars($response) . "</p>";
        
        if ($httpCode == 200) {
            echo "<p>✅ get_user.php API is working!</p>";
        } else {
            echo "<p>❌ get_user.php API returned HTTP $httpCode</p>";
        }
    } else {
        echo "<p>❌ No other users found to test with</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<h3>Quick Links:</h3>";
echo "<p><a href='messages.php'>Go to Messages</a></p>";
echo "<p><a href='debug_messaging.php'>Debug Messaging</a></p>";
echo "<p><a href='setup_messages_table.php'>Setup Messages Table</a></p>";
?> 