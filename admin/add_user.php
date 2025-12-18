<?php
require_once '../config/config.php';
requireAdmin();

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'referrer';
    $referrer_id = !empty($_POST['referrer_id']) ? intval($_POST['referrer_id']) : null;
    
    $vehicle_type = trim($_POST['vehicle_type'] ?? '');
    $vehicle_model = trim($_POST['vehicle_model'] ?? '');
    $vehicle_number = trim($_POST['vehicle_number'] ?? '');
    $license_number = trim($_POST['license_number'] ?? '');

    if ($username && $email && $password && $full_name) {
        $check = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        if ($check->fetch()) {
            $error = 'Username or email already exists';
        } else {
            try {
                $db->beginTransaction();
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("
                    INSERT INTO users (username, email, password, full_name, phone, role, referrer_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$username, $email, $hashedPassword, $full_name, $phone, $role, $referrer_id]);
                $userId = $db->lastInsertId();

                if ($role === 'driver' && ($vehicle_type || $vehicle_model || $vehicle_number)) {
                    $driverStmt = $db->prepare("
                        INSERT INTO drivers (user_id, vehicle_type, vehicle_model, vehicle_number, license_number)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $driverStmt->execute([$userId, $vehicle_type, $vehicle_model, $vehicle_number, $license_number]);
                }

                $db->commit();
                $success = 'User created successfully!';
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } else {
        $error = 'Please fill all required fields';
    }
}

// Get referrers for dropdown
$referrers = $db->query("SELECT id, username, full_name FROM users WHERE role IN ('referrer', 'driver') ORDER BY full_name")->fetchAll();

$pageTitle = 'Add User';
include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0"><i class="bi bi-person-plus-fill"></i> Add New User</h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="full_name" required maxlength="100">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="username" required maxlength="50">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required maxlength="100">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone" maxlength="20">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password" required minlength="6">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select class="form-select" name="role" id="role" required>
                                <option value="referrer">Referrer</option>
                                <option value="driver">Driver</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Referrer (Optional)</label>
                        <select class="form-select" name="referrer_id">
                            <option value="">None</option>
                            <?php foreach ($referrers as $ref): ?>
                                <option value="<?php echo $ref['id']; ?>">
                                    <?php echo htmlspecialchars($ref['full_name'] . ' (' . $ref['username'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="driverFields" style="display: none;">
                        <hr>
                        <h5>Vehicle Information</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Vehicle Type</label>
                                <input type="text" class="form-control" name="vehicle_type" maxlength="50">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Vehicle Model</label>
                                <input type="text" class="form-control" name="vehicle_model" maxlength="100">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Vehicle Number</label>
                                <input type="text" class="form-control" name="vehicle_number" maxlength="50">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">License Number</label>
                                <input type="text" class="form-control" name="license_number" maxlength="50">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle-fill"></i> Create User
                        </button>
                        <a href="<?php echo BASE_URL; ?>admin/users.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('role').addEventListener('change', function() {
        document.getElementById('driverFields').style.display = this.value === 'driver' ? 'block' : 'none';
    });
</script>

<?php include '../includes/footer.php'; ?>

