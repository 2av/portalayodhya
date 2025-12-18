<?php
// Test script to debug login issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Login Debug Test</h2>";

// Test 1: Database Connection
echo "<h3>1. Testing Database Connection...</h3>";
try {
    require_once 'config/database.php';
    $db = getDB();
    echo "✅ Database connection successful!<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Check if users table exists
echo "<h3>2. Checking users table...</h3>";
try {
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "✅ Users table exists. Total users: " . $result['count'] . "<br>";
} catch (Exception $e) {
    echo "❌ Users table error: " . $e->getMessage() . "<br>";
    exit;
}

// Test 3: Check admin user
echo "<h3>3. Checking admin user...</h3>";
try {
    $stmt = $db->prepare("SELECT * FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "✅ Admin user found!<br>";
        echo "Username: " . htmlspecialchars($admin['username']) . "<br>";
        echo "Email: " . htmlspecialchars($admin['email']) . "<br>";
        echo "Role: " . htmlspecialchars($admin['role']) . "<br>";
        echo "Is Active: " . ($admin['is_active'] ? 'Yes' : 'No') . "<br>";
        echo "Password Hash: " . substr($admin['password'], 0, 20) . "...<br>";
        
        // Test password verification
        echo "<h3>4. Testing password verification...</h3>";
        $testPassword = 'admin123';
        if (password_verify($testPassword, $admin['password'])) {
            echo "✅ Password 'admin123' is CORRECT!<br>";
        } else {
            echo "❌ Password 'admin123' is INCORRECT!<br>";
            echo "Generating new password hash...<br>";
            $newHash = password_hash($testPassword, PASSWORD_DEFAULT);
            echo "New hash: " . $newHash . "<br><br>";
            
            // Auto-fix option
            if (isset($_GET['fix']) && $_GET['fix'] === 'yes') {
                try {
                    $updateStmt = $db->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
                    $updateStmt->execute([$newHash]);
                    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                    echo "✅ <strong>Password has been FIXED automatically!</strong><br>";
                    echo "You can now login with username: <strong>admin</strong> and password: <strong>admin123</strong><br>";
                    echo "<a href='login.php' style='display: inline-block; margin-top: 10px; padding: 8px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 4px;'>Go to Login</a>";
                    echo "</div>";
                } catch (Exception $e) {
                    echo "❌ Error fixing password: " . $e->getMessage() . "<br>";
                }
            } else {
                echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                echo "<strong>Quick Fix Options:</strong><br><br>";
                echo "<a href='?fix=yes' style='display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 4px; margin-right: 10px;'>🔧 Auto-Fix Password (Recommended)</a>";
                echo "<a href='fix_admin_password.php' style='display: inline-block; padding: 10px 20px; background: #17a2b8; color: white; text-decoration: none; border-radius: 4px;'>🔧 Use Fix Script</a>";
                echo "<br><br><strong>Or run this SQL in phpMyAdmin:</strong><br>";
                echo "<code style='background: #f8f9fa; padding: 10px; display: block; margin-top: 10px;'>UPDATE users SET password = '" . $newHash . "' WHERE username = 'admin';</code>";
                echo "</div>";
            }
        }
    } else {
        echo "❌ Admin user NOT found!<br>";
        echo "Creating admin user...<br>";
        $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password, full_name, role) 
            VALUES ('admin', 'admin@ayodharefferal.com', ?, 'System Administrator', 'admin')
        ");
        $stmt->execute([$passwordHash]);
        echo "✅ Admin user created!<br>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Test 5: Session
echo "<h3>5. Testing session...</h3>";
session_start();
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "✅ Session is working!<br>";
} else {
    echo "❌ Session is NOT working!<br>";
}

echo "<hr>";
echo "<p><a href='login.php'>Go to Login Page</a></p>";
?>

