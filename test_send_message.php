<?php
session_start();
require_once './includes/config.php';

echo "<h2>Test Send Message</h2>";

if (!isset($_SESSION['user'])) {
    echo "<p>❌ Not logged in</p>";
    exit;
}

echo "<p>✅ Logged in as: " . $_SESSION['user']['username'] . " (ID: " . $_SESSION['user']['id'] . ")</p>";

try {
    // Get another user to send message to
    $stmt = $pdo->query("SELECT id, username FROM users WHERE id != " . $_SESSION['user']['id'] . " LIMIT 1");
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p>Testing send message to: @{$user['username']} (ID: {$user['id']})</p>";
        
        // Test sending a message
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/api/send_message.php");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, "receiver_id=" . $user['id'] . "&message_text=Test message from " . $_SESSION['user']['username']);
        curl_setopt($ch, CURLOPT_COOKIE, "PHPSESSID=" . session_id());
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        echo "<p>HTTP Code: $httpCode</p>";
        echo "<p>Response: " . htmlspecialchars($response) . "</p>";
        
        if ($httpCode == 200) {
            $data = json_decode($response, true);
            if ($data && $data['success']) {
                echo "<p>✅ Message sent successfully!</p>";
            } else {
                echo "<p>❌ Message send failed: " . ($data['message'] ?? 'Unknown error') . "</p>";
            }
        } else {
            echo "<p>❌ HTTP Error: $httpCode</p>";
        }
        
        // Test getting messages
        echo "<h3>Testing get messages:</h3>";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/api/get_messages.php?receiver_id=" . $user['id']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_COOKIE, "PHPSESSID=" . session_id());
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        echo "<p>Get Messages HTTP Code: $httpCode</p>";
        echo "<p>Get Messages Response: " . htmlspecialchars($response) . "</p>";
        
    } else {
        echo "<p>❌ No other users found to test with</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<h3>Quick Links:</h3>";
echo "<p><a href='messages.php'>Go to Messages</a></p>";
echo "<p><a href='fix_messages_table.php'>Fix Messages Table</a></p>";
?> 