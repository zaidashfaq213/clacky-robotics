<?php
session_start();
require_once './includes/config.php';

echo "<h2>Setting up Messages Table</h2>";

try {
    // Check if messages table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'messages'");
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        echo "<p>Creating messages table...</p>";
        
        $sql = "CREATE TABLE messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sender_id INT NOT NULL,
            receiver_id INT NOT NULL,
            message_text TEXT NOT NULL,
            is_read BOOLEAN DEFAULT FALSE,
            is_deleted BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_sender_receiver (sender_id, receiver_id),
            INDEX idx_receiver_read (receiver_id, is_read),
            INDEX idx_created_at (created_at)
        )";
        
        $pdo->exec($sql);
        echo "<p>✅ Messages table created successfully!</p>";
    } else {
        echo "<p>ℹ️ Messages table already exists. Checking columns...</p>";
        
        // Check and add missing columns
        $columns = [
            'is_read' => "ALTER TABLE messages ADD COLUMN is_read BOOLEAN DEFAULT FALSE",
            'is_deleted' => "ALTER TABLE messages ADD COLUMN is_deleted BOOLEAN DEFAULT FALSE"
        ];
        
        foreach ($columns as $column => $sql) {
            $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE '$column'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<p>✅ Added column '$column' to messages table</p>";
            } else {
                echo "<p>ℹ️ Column '$column' already exists</p>";
            }
        }
    }
    
    // Test the table
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM messages");
    $result = $stmt->fetch();
    echo "<p>✅ Messages table is working (Count: {$result['count']})</p>";
    
    // Show table structure
    echo "<h3>Messages Table Structure:</h3>";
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
    
    echo "<h3>Quick Links:</h3>";
    echo "<p><a href='debug_messaging.php'>Debug Messaging</a></p>";
    echo "<p><a href='messages.php'>Go to Messages</a></p>";
    echo "<p><a href='test_messaging_flow.php'>Test Messaging Flow</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?> 