<?php
// Script to fix admin password in database
require_once 'config/database.php';

try {
    $db = getDB();
    
    // Generate new password hash for admin123
    $newPasswordHash = password_hash('admin123', PASSWORD_DEFAULT);
    
    // Update admin password
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$newPasswordHash]);
    
    echo "✅ Admin password updated successfully!<br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br>";
    echo "<br><a href='login.php'>Go to Login</a>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>

