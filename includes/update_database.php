<?php
/**
 * Database schema update script
 * Adds language column to users table if it doesn't exist
 */

require './config.php';

try {
    // Check if language column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'language'");
    $columnExists = $stmt->rowCount() > 0;
    
    if (!$columnExists) {
        // Add language column with default value 'en'
        $sql = "ALTER TABLE users ADD COLUMN language VARCHAR(2) DEFAULT 'en'";
        $pdo->exec($sql);
        
        echo "✅ Language column added successfully to users table.\n";
        echo "📝 All existing users will have 'en' (English) as their default language.\n";
    } else {
        echo "ℹ️  Language column already exists in users table.\n";
    }
    
    echo "\n🎉 Database update completed successfully!\n";
    
} catch (PDOException $e) {
    echo "❌ Error updating database: " . $e->getMessage() . "\n";
    echo "\n💡 If you're using an older MySQL version, try running this SQL manually:\n";
    echo "ALTER TABLE users ADD COLUMN language VARCHAR(2) DEFAULT 'en';\n";
}
?> 