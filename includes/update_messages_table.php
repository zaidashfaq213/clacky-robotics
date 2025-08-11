<?php
/**
 * Database schema update script for messages table
 * Ensures the messages table has all required columns for the messaging system
 */

require './config.php';

try {
    // Check if messages table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'messages'");
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        // Create messages table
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
        echo "✅ Messages table created successfully.\n";
    } else {
        echo "ℹ️  Messages table already exists.\n";
        
        // Check and add missing columns
        $columns = [
            'is_read' => "ALTER TABLE messages ADD COLUMN is_read BOOLEAN DEFAULT FALSE",
            'is_deleted' => "ALTER TABLE messages ADD COLUMN is_deleted BOOLEAN DEFAULT FALSE"
        ];
        
        foreach ($columns as $column => $sql) {
            $stmt = $pdo->query("SHOW COLUMNS FROM messages LIKE '$column'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "✅ Added column '$column' to messages table.\n";
            }
        }
    }
    
    echo "\n🎉 Messages table update completed successfully!\n";
    
} catch (PDOException $e) {
    echo "❌ Error updating messages table: " . $e->getMessage() . "\n";
}
?> 