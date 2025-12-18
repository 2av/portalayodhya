<?php
require_once 'config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
$success = '';
$step = $_GET['step'] ?? 'request'; // request, reset

$db = getDB();

// Handle password reset request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if ($username && $email) {
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND email = ?");
        $stmt->execute([$username, $email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate reset token (simple approach - in production, use secure tokens with expiry)
            $resetToken = bin2hex(random_bytes(32));
            $resetTokenHash = password_hash($resetToken, PASSWORD_DEFAULT);
            
            // Store reset token (we'll use a simple approach - store in session for demo)
            // In production, create a password_resets table with tokens and expiry
            $_SESSION['reset_token_' . $user['id']] = $resetTokenHash;
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_expiry'] = time() + 3600; // 1 hour
            
            $success = 'Reset link generated. Please proceed to reset your password.';
            $step = 'reset';
        } else {
            $error = 'Username and email combination not found.';
        }
    } else {
        $error = 'Please enter both username and email.';
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $userId = $_SESSION['reset_user_id'] ?? null;
    
    if ($userId && isset($_SESSION['reset_token_' . $userId])) {
        if ($newPassword === $confirmPassword && strlen($newPassword) >= 6) {
            // Check if token hasn't expired
            if (isset($_SESSION['reset_expiry']) && $_SESSION['reset_expiry'] > time()) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $userId]);
                
                // Clear reset session
                unset($_SESSION['reset_token_' . $userId]);
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['reset_expiry']);
                
                $success = 'Password reset successfully! You can now login with your new password.';
                $step = 'complete';
            } else {
                $error = 'Reset link has expired. Please request a new one.';
                $step = 'request';
            }
        } else {
            $error = 'Passwords do not match or are too short (minimum 6 characters).';
        }
    } else {
        $error = 'Invalid or expired reset session. Please request a new password reset.';
        $step = 'request';
    }
}

$pageTitle = 'Forgot Password';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0"><i class="bi bi-key-fill"></i> Password Reset</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php if ($step === 'request'): ?>
                    <form method="POST">
                        <p class="text-muted">Enter your username and email to reset your password.</p>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <button type="submit" name="request_reset" class="btn btn-primary w-100">
                            <i class="bi bi-arrow-right"></i> Request Password Reset
                        </button>
                    </form>
                    
                <?php elseif ($step === 'reset'): ?>
                    <form method="POST">
                        <p class="text-muted">Enter your new password below.</p>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                        </div>
                        <button type="submit" name="reset_password" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Reset Password
                        </button>
                    </form>
                    
                <?php elseif ($step === 'complete'): ?>
                    <div class="text-center">
                        <i class="bi bi-check-circle" style="font-size: 3rem; color: var(--success-color);"></i>
                        <h5 class="mt-3">Password Reset Successful!</h5>
                        <p class="text-muted">Your password has been reset. You can now login with your new password.</p>
                        <a href="<?php echo BASE_URL; ?>login.php" class="btn btn-primary">
                            <i class="bi bi-box-arrow-in-right"></i> Go to Login
                        </a>
                    </div>
                <?php endif; ?>

                <div class="text-center mt-4">
                    <a href="<?php echo BASE_URL; ?>login.php" class="text-decoration-none">
                        <i class="bi bi-arrow-left"></i> Back to Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>


