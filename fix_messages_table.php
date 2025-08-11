<?php
session_start();
require_once './includes/config.php';

echo "<h2>Fixing Messages Table</h2>";

try {
    // Check if is_read column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
    $columnExists = $stmt->rowCount() > 0;
    
    if (!$columnExists) {
        echo "<p>Adding is_read column to messages table...</p>";
        
        $sql = "ALTER TABLE messages ADD COLUMN is_read BOOLEAN DEFAULT FALSE";
        $pdo->exec($sql);
        echo "<p>✅ is_read column added successfully!</p>";
    } else {
        echo "<p>ℹ️ is_read column already exists</p>";
    }
    
    // Show current table structure
    echo "<h3>Current Messages Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE messages");
    $columns = $stmt->fetchAll();
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test the table
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM messages");
    $result = $stmt->fetch();
    echo "<p>✅ Messages table is working (Count: {$result['count']})</p>";
    
    echo "<h3>Quick Links:</h3>";
    echo "<p><a href='messages.php'>Go to Messages</a></p>";
    echo "<p><a href='debug_messaging.php'>Debug Messaging</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 