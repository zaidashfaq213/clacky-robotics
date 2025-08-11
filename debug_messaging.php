<?php
session_start();
require_once './includes/config.php';

echo "<h2>Messaging System Debug</h2>";

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo "<p>❌ Not logged in</p>";
    exit;
}

echo "<p>✅ Logged in as: " . $_SESSION['user']['username'] . " (ID: " . $_SESSION['user']['id'] . ")</p>";

// Test database connection
try {
    $stmt = $pdo->query("SELECT COUNT(*) as user_count FROM users");
    $result = $stmt->fetch();
    echo "<p>✅ Database connection: OK (Users: " . $result['user_count'] . ")</p>";
    
    // Check if messages table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'messages'");
    if ($stmt->rowCount() > 0) {
        echo "<p>✅ Messages table exists</p>";
        
        $stmt = $pdo->query("SELECT COUNT(*) as message_count FROM messages");
        $result = $stmt->fetch();
        echo "<p>✅ Messages count: " . $result['message_count'] . "</p>";
    } else {
        echo "<p>❌ Messages table does not exist</p>";
    }
    
    // Get some users for testing
    $stmt = $pdo->query("SELECT id, username, full_name FROM users WHERE id != " . $_SESSION['user']['id'] . " LIMIT 3");
    $users = $stmt->fetchAll();
    
    echo "<h3>Available Users:</h3>";
    foreach ($users as $user) {
        echo "<p>• @{$user['username']} (ID: {$user['id']}) - {$user['full_name']}</p>";
    }
    
    // Test get_user API
    if (!empty($users)) {
        $testUserId = $users[0]['id'];
        echo "<h3>Testing get_user.php API:</h3>";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/api/get_user.php?id=" . $testUserId);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_COOKIE, "PHPSESSID=" . session_id());
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        echo "<p>HTTP Code: $httpCode</p>";
        echo "<p>Response: " . htmlspecialchars($response) . "</p>";
        
        $data = json_decode($response, true);
        if ($data && isset($data['success'])) {
            if ($data['success']) {
                echo "<p>✅ get_user.php API working</p>";
            } else {
                echo "<p>❌ get_user.php API error: " . $data['message'] . "</p>";
            }
        } else {
            echo "<p>❌ get_user.php API invalid response</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<h3>Quick Tests:</h3>";
echo "<p><a href='test_messaging_flow.php'>Test Messaging Flow</a></p>";
echo "<p><a href='messages.php'>Go to Messages</a></p>";
echo "<p><a href='feed.php'>Go to Feed</a></p>";
?> 