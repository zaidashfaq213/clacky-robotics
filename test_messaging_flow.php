<?php
session_start();
require './includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    echo "Please log in first to test messaging flow.";
    exit;
}

echo "<h2>Messaging Flow Test</h2>";
echo "<p>Current user: " . $_SESSION['user']['username'] . " (ID: " . $_SESSION['user']['id'] . ")</p>";

// Get all users for testing
try {
    $stmt = $pdo->query("SELECT id, username, full_name FROM users WHERE id != " . $_SESSION['user']['id'] . " LIMIT 5");
    $users = $stmt->fetchAll();
    
    echo "<h3>Test Users:</h3>";
    foreach ($users as $user) {
        echo "<p>";
        echo "<strong>@{$user['username']}</strong> ({$user['full_name']}) - ";
        echo "<a href='profile.php?id={$user['id']}'>View Profile</a> - ";
        echo "<a href='messages.php?user_id={$user['id']}'>Send Message</a>";
        echo "</p>";
    }
    
    echo "<h3>Quick Links:</h3>";
    echo "<p><a href='feed.php'>Go to Feed</a></p>";
    echo "<p><a href='messages.php'>Go to Messages</a></p>";
    echo "<p><a href='test_messaging.php'>Test Messaging System</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?> 