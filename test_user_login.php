<?php
// Test script to debug user login issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>User Login Diagnostic Tool</h2>";

require_once 'config/database.php';

try {
    $db = getDB();
    
    // Get username from URL or form
    $testUsername = $_GET['username'] ?? $_POST['username'] ?? '';
    
    if ($testUsername) {
        echo "<h3>Testing Login for: <strong>" . htmlspecialchars($testUsername) . "</strong></h3>";
        
        // Find user
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$testUsername]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "✅ <strong>User Found!</strong><br>";
            echo "ID: " . $user['id'] . "<br>";
            echo "Username: " . htmlspecialchars($user['username']) . "<br>";
            echo "Email: " . htmlspecialchars($user['email']) . "<br>";
            echo "Full Name: " . htmlspecialchars($user['full_name']) . "<br>";
            echo "Role: " . htmlspecialchars($user['role']) . "<br>";
            echo "Is Active: " . ($user['is_active'] ? '✅ Yes' : '❌ No') . "<br>";
            echo "Password Hash: " . substr($user['password'], 0, 30) . "...<br>";
            echo "</div>";
            
            // Test password
            if (isset($_POST['test_password'])) {
                $testPassword = $_POST['test_password'];
                echo "<h4>Password Test:</h4>";
                
                if (password_verify($testPassword, $user['password'])) {
                    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                    echo "✅ <strong>Password is CORRECT!</strong><br>";
                    echo "The password you entered matches the stored hash.<br>";
                    echo "</div>";
                    
                    // Check if account is active
                    if (!$user['is_active']) {
                        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                        echo "⚠️ <strong>Account is INACTIVE!</strong><br>";
                        echo "This is why you can't login. The account needs to be activated.<br>";
                        echo "<a href='?username=" . urlencode($testUsername) . "&activate=yes' style='display: inline-block; margin-top: 10px; padding: 8px 15px; background: #28a745; color: white; text-decoration: none; border-radius: 4px;'>Activate Account</a>";
                        echo "</div>";
                    } else {
                        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                        echo "✅ Account is active. Login should work!<br>";
                        echo "<a href='login.php' style='display: inline-block; margin-top: 10px; padding: 8px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 4px;'>Try Login</a>";
                        echo "</div>";
                    }
                } else {
                    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                    echo "❌ <strong>Password is INCORRECT!</strong><br>";
                    echo "The password you entered does not match the stored hash.<br>";
                    echo "<br><strong>Options:</strong><br>";
                    echo "1. Make sure you're entering the correct password<br>";
                    echo "2. Reset the password using the form below<br>";
                    echo "</div>";
                }
            }
            
            // Activate account
            if (isset($_GET['activate']) && $_GET['activate'] === 'yes') {
                $updateStmt = $db->prepare("UPDATE users SET is_active = 1 WHERE id = ?");
                $updateStmt->execute([$user['id']]);
                echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                echo "✅ <strong>Account Activated!</strong><br>";
                echo "You can now login.<br>";
                echo "<a href='login.php' style='display: inline-block; margin-top: 10px; padding: 8px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 4px;'>Go to Login</a>";
                echo "</div>";
            }
            
            // Password reset form
            if (isset($_POST['reset_password'])) {
                $newPassword = $_POST['new_password'];
                if (strlen($newPassword) >= 6) {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $resetStmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $resetStmt->execute([$newHash, $user['id']]);
                    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                    echo "✅ <strong>Password Reset Successfully!</strong><br>";
                    echo "New password: <strong>" . htmlspecialchars($newPassword) . "</strong><br>";
                    echo "<a href='login.php' style='display: inline-block; margin-top: 10px; padding: 8px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 4px;'>Go to Login</a>";
                    echo "</div>";
                } else {
                    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                    echo "❌ Password must be at least 6 characters!";
                    echo "</div>";
                }
            }
            
        } else {
            echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "❌ <strong>User NOT Found!</strong><br>";
            echo "Username '" . htmlspecialchars($testUsername) . "' does not exist in the database.<br>";
            echo "Check for typos or register a new account.";
            echo "</div>";
        }
    }
    
    // Show all users
    echo "<hr><h3>All Users in Database:</h3>";
    $allUsers = $db->query("SELECT id, username, email, full_name, role, is_active FROM users ORDER BY id")->fetchAll();
    
    if (empty($allUsers)) {
        echo "<p>No users found in database.</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Username</th><th>Email</th><th>Name</th><th>Role</th><th>Active</th><th>Test</th></tr>";
        foreach ($allUsers as $u) {
            $activeStatus = $u['is_active'] ? '✅ Yes' : '❌ No';
            $testLink = "<a href='?username=" . urlencode($u['username']) . "'>Test</a>";
            echo "<tr>";
            echo "<td>" . $u['id'] . "</td>";
            echo "<td>" . htmlspecialchars($u['username']) . "</td>";
            echo "<td>" . htmlspecialchars($u['email']) . "</td>";
            echo "<td>" . htmlspecialchars($u['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($u['role']) . "</td>";
            echo "<td>" . $activeStatus . "</td>";
            echo "<td>" . $testLink . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px;'>";
    echo "❌ Error: " . htmlspecialchars($e->getMessage());
    echo "</div>";
}
?>

<hr>
<h3>Test User Login</h3>
<form method="GET" style="background: #f8f9fa; padding: 20px; border-radius: 5px;">
    <div style="margin-bottom: 15px;">
        <label><strong>Enter Username to Test:</strong></label><br>
        <input type="text" name="username" value="<?php echo htmlspecialchars($testUsername); ?>" 
               style="padding: 8px; width: 300px; margin-top: 5px;" required>
    </div>
    <button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
        Check User
    </button>
</form>

<?php if ($testUsername && $user): ?>
<hr>
<h3>Test Password</h3>
<form method="POST" style="background: #f8f9fa; padding: 20px; border-radius: 5px;">
    <input type="hidden" name="username" value="<?php echo htmlspecialchars($testUsername); ?>">
    <div style="margin-bottom: 15px;">
        <label><strong>Enter Password to Test:</strong></label><br>
        <input type="password" name="test_password" 
               style="padding: 8px; width: 300px; margin-top: 5px;" required>
    </div>
    <button type="submit" name="test_password" 
            style="padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer;">
        Test Password
    </button>
</form>

<hr>
<h3>Reset Password</h3>
<form method="POST" style="background: #fff3cd; padding: 20px; border-radius: 5px;">
    <input type="hidden" name="username" value="<?php echo htmlspecialchars($testUsername); ?>">
    <div style="margin-bottom: 15px;">
        <label><strong>New Password (min 6 characters):</strong></label><br>
        <input type="password" name="new_password" 
               style="padding: 8px; width: 300px; margin-top: 5px;" required minlength="6">
    </div>
    <button type="submit" name="reset_password" 
            style="padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer;">
        Reset Password
    </button>
</form>
<?php endif; ?>

<hr>
<p><a href="login.php">← Back to Login</a> | <a href="register.php">Register New Account</a></p>

