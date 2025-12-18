<?php
require_once 'config/config.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Profile';
include 'includes/header.php';

// Get user details
$user = $db->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$userId]);
$user = $user->fetch();

// Get driver details if applicable
$driver = null;
if (isDriver()) {
    $driverStmt = $db->prepare("SELECT * FROM drivers WHERE user_id = ?");
    $driverStmt->execute([$userId]);
    $driver = $driverStmt->fetch();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    if ($full_name && $email) {
        $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->execute([$full_name, $email, $phone, $userId]);
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email'] = $email;
        $success = 'Profile updated successfully!';
        $user['full_name'] = $full_name;
        $user['email'] = $email;
        $user['phone'] = $phone;
    } else {
        $error = 'Please fill all required fields';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password && strlen($new_password) >= 6) {
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);
            $success = 'Password updated successfully!';
        } else {
            $error = 'New passwords do not match or are too short';
        }
    } else {
        $error = 'Current password is incorrect';
    }
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2><i class="bi bi-person"></i> My Profile</h2>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person-circle"></i> Profile Information</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="full_name" 
                               value="<?php echo htmlspecialchars($user['full_name']); ?>" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled maxlength="50">
                        <small class="text-muted">Username cannot be changed</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="tel" class="form-control" name="phone" 
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" maxlength="20">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <input type="text" class="form-control" value="<?php echo ucfirst($user['role']); ?>" disabled>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="bi bi-check"></i> Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-key-fill"></i> Change Password</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Current Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="current_password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="new_password" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="confirm_password" required minlength="6">
                    </div>
                    <button type="submit" name="update_password" class="btn btn-primary">
                        <i class="bi bi-key"></i> Update Password
                    </button>
                </form>
            </div>
        </div>
        
        <?php if (isDriver() && $driver): ?>
            <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-car-front-fill"></i> Vehicle Information</h5>
            </div>
                <div class="card-body">
                    <p><strong>Vehicle Type:</strong> <?php echo htmlspecialchars($driver['vehicle_type'] ?? 'N/A'); ?></p>
                    <p><strong>Vehicle Model:</strong> <?php echo htmlspecialchars($driver['vehicle_model'] ?? 'N/A'); ?></p>
                    <p><strong>Vehicle Number:</strong> <?php echo htmlspecialchars($driver['vehicle_number'] ?? 'N/A'); ?></p>
                    <p><strong>License Number:</strong> <?php echo htmlspecialchars($driver['license_number'] ?? 'N/A'); ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

