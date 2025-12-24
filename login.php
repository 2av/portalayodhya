<?php
// Start session first, before any includes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define BASE_URL if not already defined (auto-detect, no folder hard-code)
// This is a fallback - normally config/config.php will define it
if (!defined('BASE_URL')) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

    $scheme = $isHttps ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Calculate from project root (login.php is in project root)
    $projectRoot = __DIR__;
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    
    if ($documentRoot && strpos($projectRoot, $documentRoot) === 0) {
        $relativePath = str_replace('\\', '/', substr($projectRoot, strlen($documentRoot)));
        $basePath = rtrim($relativePath, '/');
    } else {
        // Fallback: extract project folder from SCRIPT_NAME
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
        $parts = array_filter(explode('/', $scriptName));
        if (count($parts) > 0) {
            $basePath = '/' . array_values($parts)[0];
        } else {
            $basePath = '/';
        }
    }

    define('BASE_URL', $scheme . $host . $basePath . '/');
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
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($phone && $password) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE phone = ? AND is_active = 1");
            $stmt->execute([$phone]);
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
                        $error = 'आपका अकाउंट निष्क्रिय है। कृपया प्रशासक से संपर्क करें।';
                    }
                } else {
                    $error = 'गलत मोबाइल नंबर या पासवर्ड';
                }
            } else {
                $error = 'गलत मोबाइल नंबर या पासवर्ड';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    } else {
        $error = 'कृपया मोबाइल नंबर और पासवर्ड दोनों डालें';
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
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
        <style>
            :root { --primary-color: #2563eb; }
            body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
            h1, h2, h3, h4, h5, h6 { font-family: 'Poppins', sans-serif; font-weight: 600; }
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

<style>
    .login-page {
        background: linear-gradient(135deg, #8b1a1a 0%, #a52a2a 30%, #d97706 60%, #f59e0b 80%, #fef3c7 100%);
        min-height: 100vh;
        padding: 40px 0;
        position: relative;
        overflow: hidden;
    }
    .login-page::before {
        content: '';
        position: absolute;
        width: 500px;
        height: 500px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        top: -250px;
        right: -250px;
        animation: float 6s ease-in-out infinite;
    }
    .login-page::after {
        content: '';
        position: absolute;
        width: 400px;
        height: 400px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        bottom: -200px;
        left: -200px;
        animation: float 8s ease-in-out infinite reverse;
    }
    @keyframes float {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        50% { transform: translateY(-20px) rotate(5deg); }
    }
    .login-card {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        border: none;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        overflow: hidden;
        position: relative;
        z-index: 1;
        animation: slideUp 0.6s ease-out;
    }
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    .login-header {
        background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%);
        color: white;
        padding: 40px 30px;
        text-align: center;
        position: relative;
    }
    .login-header::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.5), transparent);
    }
    .login-header h2 {
        font-size: 2rem;
        font-weight: 700;
        margin: 15px 0 5px 0;
        text-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    .login-header .icon-wrapper {
        width: 100px;
        height: 100px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 15px;
        font-size: 3rem;
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        animation: pulse 2s ease-in-out infinite;
    }
    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }
    .login-header p {
        margin: 0;
        opacity: 0.95;
        font-size: 1.1rem;
    }
    .login-header small {
        display: block;
        margin-top: 8px;
        opacity: 0.85;
        font-size: 0.9rem;
    }
    .form-group-icon {
        position: relative;
    }
    .form-group-icon i {
        position: absolute;
        left: 8px;
        top: 50%;
        transform: translateY(-50%);
            color: #d97706;
        font-size: 1.1rem;
        z-index: 2;
    }
    .form-group-icon input {
        padding-left: 45px !important;
    }
    .form-group-icon.password-field {
        position: relative;
    }
    .form-group-icon.password-field input {
        padding-right: 45px !important;
    }
    .password-toggle {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #64748b;
        cursor: pointer;
        padding: 5px;
        z-index: 3;
        transition: color 0.3s ease;
    }
    .password-toggle:hover {
        color: #d97706;
    }
    .password-toggle:focus {
        outline: none;
    }
    .form-label {
        font-weight: 600;
        color: #334155;
        margin-bottom: 8px;
        font-size: 0.95rem;
    }
    .form-control {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 15px;
        transition: all 0.3s ease;
        font-size: 0.95rem;
        color: #334155;
    }
    .form-control::placeholder {
        color: #94a3b8;
        opacity: 0.7;
    }
    .form-control::-webkit-input-placeholder {
        color: #94a3b8;
        opacity: 0.7;
    }
    .form-control::-moz-placeholder {
        color: #94a3b8;
        opacity: 0.7;
    }
    .form-control:-ms-input-placeholder {
        color: #94a3b8;
        opacity: 0.7;
    }
    .form-control:focus {
            border-color: #d97706;
        box-shadow: 0 0 0 0.2rem rgba(217, 119, 6, 0.15);
        transform: translateY(-2px);
    }
    .btn-login {
        background: linear-gradient(135deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%);
        border: none;
        border-radius: 12px;
        padding: 15px 30px;
        font-size: 1.1rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 8px 20px rgba(217, 119, 6, 0.4);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        color: white;
    }
    .btn-login::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transform: translate(-50%, -50%);
        transition: width 0.6s, height 0.6s;
    }
    .btn-login:hover::before {
        width: 300px;
        height: 300px;
    }
    .btn-login:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(217, 119, 6, 0.5);
        color: white;
    }
    .btn-login:active {
        transform: translateY(-1px);
    }
    .alert {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .register-link, .forgot-link {
            color: #d97706;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    .register-link:hover, .forgot-link:hover {
            color: #8b1a1a;
        text-decoration: underline;
    }
    .login-footer {
        text-align: center;
        padding-top: 20px;
    }
    .login-footer p {
        margin-bottom: 10px;
        color: #64748b;
    }
</style>

<div class="login-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5 col-xl-4">
                <div class="login-card">
                    <div class="login-header">
                       
                        <h2>अयोध्या काशी यात्रा</h2>
                        <p>यात्रा सफर और रेफरल प्रबंधन पोर्टल</p>
                        
                    </div>
                    <div class="card-body p-4 p-md-5">
                        <?php if ($error): ?>
                            <div class="alert alert-<?php echo $dbError ? 'warning' : 'danger'; ?> mb-4">
                                <i class="bi bi-exclamation-triangle-fill"></i> <?php echo htmlspecialchars($error); ?>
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
                                            <i class="bi bi-key"></i> Reset your password
                                        </a> or 
                                        <a href="<?php echo BASE_URL; ?>reset_password.php" class="text-decoration-none">
                                            use direct reset
                                        </a>
                                    </small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST"<?php echo $dbError ? ' style="opacity: 0.5; pointer-events: none;"' : ''; ?>>
                            <div class="mb-4">
                                <label for="phone" class="form-label">
                                    <i class="bi bi-phone"></i> मोबाइल नंबर
                                </label>
                                <div class="form-group-icon">
                                    <i class="bi bi-telephone-fill"></i>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           required autofocus placeholder="अपना मोबाइल नंबर डालें"<?php echo $dbError ? ' disabled' : ''; ?>>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label">
                                    <i class="bi bi-lock"></i> पासवर्ड
                                </label>
                                <div class="form-group-icon password-field">
                                    <i class="bi bi-shield-lock-fill"></i>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           required placeholder="अपना पासवर्ड डालें"<?php echo $dbError ? ' disabled' : ''; ?>>
                                    <button type="button" class="password-toggle" id="togglePassword" aria-label="Show password">
                                        <i class="bi bi-eye" id="eyeIcon"></i>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-login w-100"<?php echo $dbError ? ' disabled' : ''; ?>>
                                <i class="bi bi-box-arrow-in-right"></i> लॉगिन करें
                            </button>
                        </form>

                        <div class="login-footer">
                            <p class="mb-2">
                                अकाउंट नहीं है? 
                                <a href="<?php echo BASE_URL; ?>register.php" class="register-link">
                                    <i class="bi bi-person-plus"></i> यहाँ रजिस्टर करें
                                </a>
                            </p>
                            <p class="mb-0">
                                <a href="<?php echo BASE_URL; ?>forgot_password.php" class="forgot-link">
                                    <i class="bi bi-key"></i> पासवर्ड भूल गए?
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Password visibility toggle
    (function() {
        const passwordInput = document.getElementById('password');
        const toggleButton = document.getElementById('togglePassword');
        const eyeIcon = document.getElementById('eyeIcon');
        
        if (passwordInput && toggleButton && eyeIcon) {
            toggleButton.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    eyeIcon.classList.remove('bi-eye');
                    eyeIcon.classList.add('bi-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    eyeIcon.classList.remove('bi-eye-slash');
                    eyeIcon.classList.add('bi-eye');
                }
            });
        }
    })();
</script>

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

