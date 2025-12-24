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
    
    // Address fields from pincode API
    $pincode = trim($_POST['pincode'] ?? '');
    $post_office_name = trim($_POST['post_office_name'] ?? '');
    $branch_type = trim($_POST['branch_type'] ?? '');
    $delivery_status = trim($_POST['delivery_status'] ?? '');
    $circle = trim($_POST['circle'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $division = trim($_POST['division'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $block = trim($_POST['block'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $country = trim($_POST['country'] ?? 'India');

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
                
                // Save address details if pincode is provided
                if ($pincode && $post_office_name) {
                    $addressStmt = $db->prepare("
                        INSERT INTO user_addresses 
                        (user_id, pincode, post_office_name, branch_type, delivery_status, circle, district, division, region, block, state, country)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $addressStmt->execute([
                        $userId, $pincode, $post_office_name, $branch_type, $delivery_status,
                        $circle, $district, $division, $region, $block, $state, $country
                    ]);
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
                        <h5><i class="bi bi-car-front-fill"></i> Vehicle Information</h5>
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
                        
                        <hr>
                        <h5><i class="bi bi-geo-alt-fill"></i> Address Information</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Pincode</label>
                                <input type="text" class="form-control" id="pincode" name="pincode" maxlength="10" pattern="[0-9]{6}" placeholder="Enter 6-digit pincode">
                                <small class="text-muted">Enter pincode to fetch address details</small>
                                <div id="pincodeLoading" class="spinner-border spinner-border-sm d-none" role="status" style="margin-left: 10px;">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Post Office / Area</label>
                                <select class="form-select" id="postOfficeSelect" name="post_office_name" disabled>
                                    <option value="">Select pincode first</option>
                                </select>
                                <small class="text-muted" id="postOfficeHelp">Enter pincode to see available options</small>
                            </div>
                        </div>
                        
                        <!-- Hidden fields to store address details -->
                        <input type="hidden" id="branch_type" name="branch_type">
                        <input type="hidden" id="delivery_status" name="delivery_status">
                        <input type="hidden" id="circle" name="circle">
                        <input type="hidden" id="district" name="district">
                        <input type="hidden" id="division" name="division">
                        <input type="hidden" id="region" name="region">
                        <input type="hidden" id="block" name="block">
                        <input type="hidden" id="state" name="state">
                        <input type="hidden" id="country" name="country" value="India">
                        
                        <!-- Display selected address details -->
                        <div id="addressDetails" class="alert alert-info mt-3" style="display: none;">
                            <h6 class="mb-2"><i class="bi bi-info-circle"></i> Selected Address Details:</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <small><strong>District:</strong> <span id="displayDistrict">-</span></small><br>
                                    <small><strong>State:</strong> <span id="displayState">-</span></small><br>
                                    <small><strong>Division:</strong> <span id="displayDivision">-</span></small>
                                </div>
                                <div class="col-md-6">
                                    <small><strong>Block:</strong> <span id="displayBlock">-</span></small><br>
                                    <small><strong>Region:</strong> <span id="displayRegion">-</span></small><br>
                                    <small><strong>Circle:</strong> <span id="displayCircle">-</span></small>
                                </div>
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
    
    // Pincode API integration
    const pincodeInput = document.getElementById('pincode');
    const postOfficeSelect = document.getElementById('postOfficeSelect');
    const pincodeLoading = document.getElementById('pincodeLoading');
    const postOfficeHelp = document.getElementById('postOfficeHelp');
    const addressDetails = document.getElementById('addressDetails');
    
    let pincodeData = [];
    
    pincodeInput.addEventListener('input', function() {
        const pincode = this.value.trim();
        
        // Reset fields
        postOfficeSelect.innerHTML = '<option value="">Select pincode first</option>';
        postOfficeSelect.disabled = true;
        addressDetails.style.display = 'none';
        clearHiddenFields();
        
        if (pincode.length === 6 && /^\d{6}$/.test(pincode)) {
            fetchPincodeData(pincode);
        } else if (pincode.length > 0) {
            postOfficeHelp.textContent = 'Please enter a valid 6-digit pincode';
            postOfficeHelp.className = 'text-muted text-danger';
        } else {
            postOfficeHelp.textContent = 'Enter pincode to see available options';
            postOfficeHelp.className = 'text-muted';
        }
    });
    
    function fetchPincodeData(pincode) {
        pincodeLoading.classList.remove('d-none');
        postOfficeHelp.textContent = 'Fetching address details...';
        postOfficeHelp.className = 'text-muted text-info';
        
        fetch(`https://api.postalpincode.in/pincode/${pincode}`)
            .then(response => response.json())
            .then(data => {
                pincodeLoading.classList.add('d-none');
                
                if (data && data[0] && data[0].Status === 'Success' && data[0].PostOffice && data[0].PostOffice.length > 0) {
                    pincodeData = data[0].PostOffice;
                    populatePostOfficeDropdown(pincodeData);
                    postOfficeHelp.textContent = `${pincodeData.length} location(s) found`;
                    postOfficeHelp.className = 'text-muted text-success';
                } else {
                    postOfficeHelp.textContent = 'No address found for this pincode';
                    postOfficeHelp.className = 'text-muted text-danger';
                    postOfficeSelect.innerHTML = '<option value="">No address found</option>';
                }
            })
            .catch(error => {
                pincodeLoading.classList.add('d-none');
                postOfficeHelp.textContent = 'Error fetching address. Please try again.';
                postOfficeHelp.className = 'text-muted text-danger';
                console.error('Error:', error);
            });
    }
    
    function populatePostOfficeDropdown(offices) {
        postOfficeSelect.innerHTML = '<option value="">Select a post office / area</option>';
        
        offices.forEach((office, index) => {
            const option = document.createElement('option');
            option.value = office.Name;
            option.textContent = office.Name;
            option.dataset.index = index;
            postOfficeSelect.appendChild(option);
        });
        
        postOfficeSelect.disabled = false;
    }
    
    postOfficeSelect.addEventListener('change', function() {
        const selectedIndex = this.options[this.selectedIndex]?.dataset.index;
        
        if (selectedIndex !== undefined && pincodeData[selectedIndex]) {
            const office = pincodeData[selectedIndex];
            updateHiddenFields(office);
            displayAddressDetails(office);
        } else {
            clearHiddenFields();
            addressDetails.style.display = 'none';
        }
    });
    
    function updateHiddenFields(office) {
        document.getElementById('branch_type').value = office.BranchType || '';
        document.getElementById('delivery_status').value = office.DeliveryStatus || '';
        document.getElementById('circle').value = office.Circle || '';
        document.getElementById('district').value = office.District || '';
        document.getElementById('division').value = office.Division || '';
        document.getElementById('region').value = office.Region || '';
        document.getElementById('block').value = office.Block || '';
        document.getElementById('state').value = office.State || '';
        document.getElementById('country').value = office.Country || 'India';
    }
    
    function displayAddressDetails(office) {
        document.getElementById('displayDistrict').textContent = office.District || '-';
        document.getElementById('displayState').textContent = office.State || '-';
        document.getElementById('displayDivision').textContent = office.Division || '-';
        document.getElementById('displayBlock').textContent = office.Block || '-';
        document.getElementById('displayRegion').textContent = office.Region || '-';
        document.getElementById('displayCircle').textContent = office.Circle || '-';
        addressDetails.style.display = 'block';
    }
    
    function clearHiddenFields() {
        document.getElementById('branch_type').value = '';
        document.getElementById('delivery_status').value = '';
        document.getElementById('circle').value = '';
        document.getElementById('district').value = '';
        document.getElementById('division').value = '';
        document.getElementById('region').value = '';
        document.getElementById('block').value = '';
        document.getElementById('state').value = '';
    }
</script>

<?php include '../includes/footer.php'; ?>

