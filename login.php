<?php
// Start session first, before any includes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define BASE_URL if not already defined
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost/ayodharefferal/');
}

// Check if already logged in (without requiring DB)
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
$dbError = false;

// Try to include config (but don't fail if DB is missing)
try {
    require_once 'config/config.php';
} catch (Exception $e) {
    $dbError = true;
    $error = 'Database connection failed. Please contact administrator.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$dbError) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user) {
                if (password_verify($password, $user['password'])) {
                    if ($user['is_active']) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['email'] = $user['email'];

                        header('Location: ' . BASE_URL . 'index.php');
                        exit;
                    } else {
                        $error = 'Your account is inactive. Please contact administrator.';
                    }
                } else {
                    $error = 'Invalid username or password';
                }
            } else {
                $error = 'Invalid username or password';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    } else {
        $error = 'Please enter both username and password';
    }
}

$pageTitle = 'Login';

// Include header (handle gracefully if config not loaded)
if (!function_exists('isLoggedIn')) {
    // Minimal header if config failed
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login - Ayodhya Kashi Yatra</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
        <style>
            :root { --primary-color: #2563eb; }
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc; }
        </style>
    </head>
    <body>
    <div class="container-fluid mt-4">
        <div class="container">
    <?php
} else {
    include 'includes/header.php';
}
?>

<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <i class="bi bi-geo-alt-fill" style="font-size: 3rem; color: var(--primary-color);"></i>
                    <h2 class="mt-3 mb-1">Ayodhya Kashi Yatra</h2>
                    <p class="text-muted">Yatra Trip & Referral Management Portal</p>
                    <small class="text-muted d-block mt-2">portal.ayodhyakashiyatra.com</small>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-<?php echo $dbError ? 'warning' : 'danger'; ?>">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                        <?php if ($dbError): ?>
                            <br><br><strong>Setup Instructions:</strong>
                            <ol class="mb-0 mt-2">
                                <li>Create database: <code>ayodharefferal_db</code></li>
                                <li>Import <code>database/schema.sql</code> in phpMyAdmin</li>
                                <li>Check database credentials in <code>config/database.php</code></li>
                            </ol>
                        <?php else: ?>
                            <br><small class="mt-2 d-block">
                                <a href="<?php echo BASE_URL; ?>forgot_password.php" class="text-decoration-none">
                                    Reset your password
                                </a> or 
                                <a href="<?php echo BASE_URL; ?>reset_password.php" class="text-decoration-none">
                                    use direct reset
                                </a>
                            </small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="POST"<?php echo $dbError ? ' style="opacity: 0.5; pointer-events: none;"' : ''; ?>>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required autofocus<?php echo $dbError ? ' disabled' : ''; ?>>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required<?php echo $dbError ? ' disabled' : ''; ?>>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"<?php echo $dbError ? ' disabled' : ''; ?>>
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </button>
                </form>

                <div class="text-center mt-4">
                    <p class="text-muted">Don't have an account? 
                        <a href="<?php echo BASE_URL; ?>register.php">Register here</a>
                    </p>
                    <p class="mt-2">
                        <a href="<?php echo BASE_URL; ?>forgot_password.php" class="text-decoration-none">
                            <i class="bi bi-key"></i> Forgot Password?
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
if (function_exists('isLoggedIn')) {
    include 'includes/footer.php';
} else {
    ?>
        </div>
    </div>
    </body>
    </html>
    <?php
}
?>

