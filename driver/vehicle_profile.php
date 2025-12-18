<?php
require_once '../config/config.php';
requireRole('driver');

$db = getDB();
$userId = $_SESSION['user_id'];
$pageTitle = 'Vehicle & Photos';

// Get driver record
$driverStmt = $db->prepare("
    SELECT d.*, u.full_name, u.email, u.phone 
    FROM drivers d
    INNER JOIN users u ON d.user_id = u.id
    WHERE u.id = ?
");
$driverStmt->execute([$userId]);
$driver = $driverStmt->fetch();

// If driver row doesn't exist yet, create a basic one
if (!$driver) {
    $insert = $db->prepare("INSERT INTO drivers (user_id) VALUES (?)");
    $insert->execute([$userId]);
    $driverId = $db->lastInsertId();
    $driverStmt->execute([$userId]);
    $driver = $driverStmt->fetch();
}

$success = '';
$error = '';

// Helper to process and optimize base64 image and return binary
function process_image_base64($base64, $maxWidth = 800, $maxHeight = 800, $quality = 80) {
    if (!$base64) return null;
    if (strpos($base64, 'base64,') !== false) {
        $base64 = explode('base64,', $base64)[1];
    }
    $data = base64_decode($base64);
    if (!$data) return null;

    // Create image from string
    $src = @imagecreatefromstring($data);
    if (!$src) return null;

    $width = imagesx($src);
    $height = imagesy($src);

    // Calculate new size
    $scale = min($maxWidth / $width, $maxHeight / $height, 1);
    $newWidth = (int)($width * $scale);
    $newHeight = (int)($height * $scale);

    $dst = imagecreatetruecolor($newWidth, $newHeight);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    ob_start();
    imagejpeg($dst, null, $quality);
    $optimized = ob_get_clean();

    imagedestroy($src);
    imagedestroy($dst);

    return $optimized;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_vehicle'])) {
        $vehicle_type = trim($_POST['vehicle_type'] ?? '');
        $vehicle_model = trim($_POST['vehicle_model'] ?? '');
        $vehicle_number = trim($_POST['vehicle_number'] ?? '');
        $license_number = trim($_POST['license_number'] ?? '');
        $license_expiry = $_POST['license_expiry'] ?? null;

        $stmt = $db->prepare("
            UPDATE drivers 
            SET vehicle_type = ?, vehicle_model = ?, vehicle_number = ?, license_number = ?, license_expiry = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $vehicle_type,
            $vehicle_model,
            $vehicle_number,
            $license_number,
            $license_expiry ?: null,
            $driver['id']
        ]);

        $success = 'Vehicle details updated successfully.';

        // Refresh driver data
        $driverStmt->execute([$userId]);
        $driver = $driverStmt->fetch();
    } elseif (isset($_POST['update_photos'])) {
        $profileImageData = $_POST['profile_image_data'] ?? '';
        $vehicleImageData = $_POST['vehicle_image_data'] ?? '';
        $rcImageData = $_POST['rc_image_data'] ?? '';
        $licenseImageData = $_POST['license_image_data'] ?? '';

        $fields = [];
        $params = [];

        if ($profileImageData) {
            $bin = process_image_base64($profileImageData, 400, 400, 80);
            if ($bin) {
                $fields[] = "profile_photo = ?";
                $params[] = $bin;
            }
        }

        if ($vehicleImageData) {
            $bin = process_image_base64($vehicleImageData, 800, 600, 80);
            if ($bin) {
                $fields[] = "vehicle_photo = ?";
                $params[] = $bin;
            }
        }

        if ($rcImageData) {
            $bin = process_image_base64($rcImageData, 800, 600, 80);
            if ($bin) {
                $fields[] = "rc_photo = ?";
                $params[] = $bin;
            }
        }

        if ($licenseImageData) {
            $bin = process_image_base64($licenseImageData, 800, 600, 80);
            if ($bin) {
                $fields[] = "license_photo = ?";
                $params[] = $bin;
            }
        }

        if (!empty($fields)) {
            $params[] = $driver['id'];
            $sql = "UPDATE drivers SET " . implode(', ', $fields) . " WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $success = 'Photos updated successfully.';

            $driverStmt->execute([$userId]);
            $driver = $driverStmt->fetch();
        } else {
            $error = 'No photos selected for upload.';
        }
    }
}

include '../includes/header.php';
?>

<link href="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.js"></script>

<div class="row mb-4">
    <div class="col-12">
        <h2><i class="bi bi-car-front"></i> My Vehicle & Photos</h2>
        <p class="text-muted mb-0">Update your vehicle information and upload required photos for verification.</p>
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
                <h5 class="mb-0"><i class="bi bi-car-front-fill"></i> Vehicle Details</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="update_vehicle" value="1">
                    <div class="mb-3">
                        <label class="form-label">Vehicle Type</label>
                        <input type="text" class="form-control" name="vehicle_type" maxlength="50"
                               value="<?php echo htmlspecialchars($driver['vehicle_type'] ?? ''); ?>"
                               placeholder="e.g., Car, Bike, Auto">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Vehicle Model</label>
                        <input type="text" class="form-control" name="vehicle_model" maxlength="100"
                               value="<?php echo htmlspecialchars($driver['vehicle_model'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Vehicle Number</label>
                        <input type="text" class="form-control" name="vehicle_number" maxlength="50"
                               value="<?php echo htmlspecialchars($driver['vehicle_number'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">License Number</label>
                        <input type="text" class="form-control" name="license_number" maxlength="50"
                               value="<?php echo htmlspecialchars($driver['license_number'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">License Expiry</label>
                        <input type="date" class="form-control" name="license_expiry"
                               value="<?php echo htmlspecialchars($driver['license_expiry'] ?? ''); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Save Vehicle Details
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-image"></i> Photos (Profile & Documents)</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="update_photos" value="1">
                    <input type="hidden" name="profile_image_data" id="profile_image_data">
                    <input type="hidden" name="vehicle_image_data" id="vehicle_image_data">
                    <input type="hidden" name="rc_image_data" id="rc_image_data">
                    <input type="hidden" name="license_image_data" id="license_image_data">

                    <div class="row">
                        <div class="col-6 mb-3 text-center">
                            <label class="form-label d-block">Profile Photo</label>
                            <div class="mb-2">
                                <?php if (!empty($driver['profile_photo'])): ?>
                                    <img src="show_image.php?type=profile" alt="Profile Photo" class="img-fluid rounded-circle" style="max-width: 120px; height: 120px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width:120px;height:120px;margin:0 auto;">
                                        <i class="bi bi-person-circle" style="font-size: 3rem; color: #cbd5f5;"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="openImagePicker('profile')">
                                <i class="bi bi-upload"></i> Upload
                            </button>
                        </div>
                        <div class="col-6 mb-3 text-center">
                            <label class="form-label d-block">Vehicle Photo</label>
                            <div class="mb-2">
                                <?php if (!empty($driver['vehicle_photo'])): ?>
                                    <img src="show_image.php?type=vehicle" alt="Vehicle Photo" class="img-fluid rounded" style="max-height: 120px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:100%;height:120px;">
                                        <i class="bi bi-car-front" style="font-size: 3rem; color: #cbd5f5;"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="openImagePicker('vehicle')">
                                <i class="bi bi-upload"></i> Upload
                            </button>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-6 mb-3 text-center">
                            <label class="form-label d-block">RC Document</label>
                            <div class="mb-2">
                                <?php if (!empty($driver['rc_photo'])): ?>
                                    <img src="show_image.php?type=rc" alt="RC Photo" class="img-fluid rounded" style="max-height: 120px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:100%;height:120px;">
                                        <i class="bi bi-file-earmark-text" style="font-size: 2.5rem; color: #cbd5f5;"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="openImagePicker('rc')">
                                <i class="bi bi-upload"></i> Upload
                            </button>
                        </div>
                        <div class="col-6 mb-3 text-center">
                            <label class="form-label d-block">License Photo</label>
                            <div class="mb-2">
                                <?php if (!empty($driver['license_photo'])): ?>
                                    <img src="show_image.php?type=license" alt="License Photo" class="img-fluid rounded" style="max-height: 120px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:100%;height:120px;">
                                        <i class="bi bi-credit-card-2-front" style="font-size: 2.5rem; color: #cbd5f5;"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="openImagePicker('license')">
                                <i class="bi bi-upload"></i> Upload
                            </button>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-circle"></i> Save Photos
                        </button>
                        <small class="text-muted d-block mt-2">
                            Supported formats: JPG, PNG. Images will be automatically cropped and optimized before upload.
                        </small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Cropping Modal -->
<div class="modal fade" id="cropperModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-crop"></i> Crop & Zoom Image</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-8">
                        <div style="max-height: 400px; overflow: hidden;">
                            <img id="cropperImage" src="" style="max-width: 100%; display: block;">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <h6>Preview</h6>
                        <div class="bg-light d-flex align-items-center justify-content-center mb-3" style="width: 150px; height: 150px; overflow: hidden;">
                            <div id="cropperPreview" style="width: 150px; height: 150px; border-radius: 8px; overflow: hidden;"></div>
                        </div>
                        <p class="text-muted mb-1">Zoom</p>
                        <input type="range" id="zoomRange" class="form-range" min="0.5" max="3" step="0.1" value="1">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="cropperSaveBtn">
                    <i class="bi bi-check-circle"></i> Save Cropped Image
                </button>
            </div>
        </div>
    </div>
</div>

<input type="file" id="hiddenFileInput" accept="image/*" style="display:none;">

<script>
let currentTargetField = null;
let cropper = null;

function openImagePicker(target) {
    currentTargetField = target;
    document.getElementById('hiddenFileInput').click();
}

document.getElementById('hiddenFileInput').addEventListener('change', function (event) {
    const file = event.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (e) {
        const image = document.getElementById('cropperImage');
        image.src = e.target.result;

        const modalEl = document.getElementById('cropperModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        if (cropper) {
            cropper.destroy();
        }

        cropper = new Cropper(image, {
            aspectRatio: currentTargetField === 'profile' ? 1 : NaN,
            viewMode: 1,
            preview: '#cropperPreview',
            autoCropArea: 1,
        });

        const zoomRange = document.getElementById('zoomRange');
        zoomRange.value = 1;
        zoomRange.oninput = function () {
            const zoomLevel = parseFloat(this.value);
            cropper.zoomTo(zoomLevel);
        };
    };
    reader.readAsDataURL(file);
});

document.getElementById('cropperSaveBtn').addEventListener('click', function () {
    if (!cropper || !currentTargetField) return;

    const canvas = cropper.getCroppedCanvas({
        width: currentTargetField === 'profile' ? 400 : 800,
        height: currentTargetField === 'profile' ? 400 : 600,
    });

    const dataUrl = canvas.toDataURL('image/jpeg', 0.8);

    if (currentTargetField === 'profile') {
        document.getElementById('profile_image_data').value = dataUrl;
    } else if (currentTargetField === 'vehicle') {
        document.getElementById('vehicle_image_data').value = dataUrl;
    } else if (currentTargetField === 'rc') {
        document.getElementById('rc_image_data').value = dataUrl;
    } else if (currentTargetField === 'license') {
        document.getElementById('license_image_data').value = dataUrl;
    }

    const modalEl = document.getElementById('cropperModal');
    const modal = bootstrap.Modal.getInstance(modalEl);
    modal.hide();

    cropper.destroy();
    cropper = null;
    currentTargetField = null;

    document.getElementById('hiddenFileInput').value = '';
});
</script>

<?php include '../includes/footer.php'; ?>


