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
    } elseif (isset($_POST['update_location'])) {
        $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
        $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;
        $address = trim($_POST['address'] ?? '');
        $preferred_radius = !empty($_POST['preferred_radius_km']) ? floatval($_POST['preferred_radius_km']) : 0;
        
        $stmt = $db->prepare("
            UPDATE drivers 
            SET latitude = ?, longitude = ?, address = ?, preferred_radius_km = ?, location_updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$latitude, $longitude, $address, $preferred_radius, $driver['id']]);
        $success = 'Location and preferred radius updated successfully.';
        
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

<!-- Location Update Section -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-geo-alt-fill"></i> Update Your Location</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Update your current location to receive trip assignments near your area.</p>
                <form method="POST">
                    <input type="hidden" name="update_location" value="1">
                    <div class="mb-3">
                        <label class="form-label">Select Your Location</label>
                        <div id="locationMapUpdate" style="width: 100%; height: 350px; border-radius: 10px; border: 2px solid #e2e8f0;"></div>
                        <div class="mt-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="getCurrentLocationBtnUpdate">
                                <i class="bi bi-crosshair"></i> Use My Current Location
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="searchLocationBtnUpdate">
                                <i class="bi bi-search"></i> Search Location
                            </button>
                        </div>
                        <input type="text" class="form-control mt-2" id="addressUpdate" name="address" 
                               placeholder="Selected address will appear here" 
                               value="<?php echo htmlspecialchars($driver['address'] ?? ''); ?>" readonly>
                        <input type="hidden" id="latitudeUpdate" name="latitude" 
                               value="<?php echo htmlspecialchars($driver['latitude'] ?? ''); ?>">
                        <input type="hidden" id="longitudeUpdate" name="longitude" 
                               value="<?php echo htmlspecialchars($driver['longitude'] ?? ''); ?>">
                        <small class="text-muted d-block mt-1">
                            <i class="bi bi-info-circle"></i> Click on the map or use the buttons to set your location
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="preferred_radius_km" class="form-label">
                            <i class="bi bi-compass"></i> Preferred Pickup Radius (km)
                        </label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="preferred_radius_km" name="preferred_radius_km" 
                                   min="0" step="0.5" value="<?php echo htmlspecialchars($driver['preferred_radius_km'] ?? '0'); ?>" 
                                   placeholder="Enter radius in kilometers">
                            <span class="input-group-text">km</span>
                        </div>
                        <small class="text-muted d-block mt-2">
                            <i class="bi bi-info-circle"></i> 
                            Maximum distance from your location where you're willing to pick up trips.
                            <br>
                            <strong>0 = No limit</strong> (you can take trips from anywhere)
                            <br>
                            <strong>Example:</strong> 5 = Only trips within 5 km from your location
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Update Location & Radius
                    </button>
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

<!-- Leaflet.js (OpenStreetMap) - Free Alternative -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@1.13.0/dist/Control.Geocoder.css" />
<script src="https://unpkg.com/leaflet-control-geocoder@1.13.0/dist/Control.Geocoder.js"></script>

<script>
let mapUpdate, markerUpdate, geocoderUpdate;

function initLocationUpdate() {
    const locationMapUpdate = document.getElementById('locationMapUpdate');
    if (!locationMapUpdate || typeof L === 'undefined') return;
    
    const currentLat = parseFloat(document.getElementById('latitudeUpdate').value) || 26.7923;
    const currentLng = parseFloat(document.getElementById('longitudeUpdate').value) || 82.1997;
    const hasLocation = currentLat !== 26.7923 && currentLng !== 82.1997;
    
    // Initialize map
    mapUpdate = L.map(locationMapUpdate).setView([currentLat, currentLng], hasLocation ? 15 : 12);
    
    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(mapUpdate);
    
    // Initialize geocoder
    geocoderUpdate = L.Control.Geocoder.nominatim();
    
    // Add search control
    const searchControl = L.Control.geocoder({
        geocoder: geocoderUpdate,
        placeholder: 'Search location...',
        errorMessage: 'Nothing found.',
        position: 'topright',
        defaultMarkGeocode: false
    }).on('markgeocode', function(e) {
        const latlng = e.geocode.center;
        mapUpdate.setView(latlng, 15);
        placeMarkerUpdate(latlng);
        document.getElementById('addressUpdate').value = e.geocode.name;
    }).addTo(mapUpdate);
    
    // Place existing marker if location exists
    if (hasLocation) {
        placeMarkerUpdate(L.latLng(currentLat, currentLng));
    }
    
    // Add click listener
    mapUpdate.on('click', function(e) {
        placeMarkerUpdate(e.latlng);
        updateAddressFromLatLngUpdate(e.latlng);
    });
    
    // Get current location button
    document.getElementById('getCurrentLocationBtnUpdate').addEventListener('click', function() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const latlng = L.latLng(position.coords.latitude, position.coords.longitude);
                    placeMarkerUpdate(latlng);
                    updateAddressFromLatLngUpdate(latlng);
                },
                function(error) {
                    alert('Unable to get your location. Please select manually on the map.');
                }
            );
        }
    });
    
    // Search location button
    document.getElementById('searchLocationBtnUpdate').addEventListener('click', function() {
        const searchQuery = prompt('Enter location to search:');
        if (searchQuery) {
            fetch(`<?php echo BASE_URL; ?>api/geocode.php?action=search&q=${encodeURIComponent(searchQuery)}`)
                .then(response => response.json())
                .then(data => {
                    if (data && !data.error && data.length > 0) {
                        const result = data[0];
                        const latlng = L.latLng(parseFloat(result.lat), parseFloat(result.lon));
                        mapUpdate.setView(latlng, 15);
                        placeMarkerUpdate(latlng);
                        document.getElementById('addressUpdate').value = result.display_name;
                    } else {
                        alert('Location not found. Please try a different search term or select on the map.');
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    alert('Error searching location. Please try selecting on the map directly.');
                });
        }
    });
}

function placeMarkerUpdate(latlng) {
    if (markerUpdate) {
        markerUpdate.setLatLng(latlng);
    } else {
        markerUpdate = L.marker(latlng, { draggable: true }).addTo(mapUpdate);
        
        markerUpdate.on('dragend', function() {
            updateAddressFromLatLngUpdate(markerUpdate.getLatLng());
        });
    }
    
    mapUpdate.setView(latlng, mapUpdate.getZoom() > 15 ? mapUpdate.getZoom() : 15);
    document.getElementById('latitudeUpdate').value = latlng.lat;
    document.getElementById('longitudeUpdate').value = latlng.lng;
}

function updateAddressFromLatLngUpdate(latlng) {
    const addressField = document.getElementById('addressUpdate');
    addressField.value = 'Loading address...';
    fetch(`<?php echo BASE_URL; ?>api/geocode.php?action=reverse&lat=${latlng.lat}&lng=${latlng.lng}`)
        .then(response => response.json())
        .then(data => {
            if (data && data.display_name) {
                addressField.value = data.display_name;
            } else if (data.error) {
                addressField.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
                console.error('Geocoding error:', data.error);
            } else {
                addressField.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
            }
        })
        .catch(error => {
            console.error('Geocoding error:', error);
            addressField.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
        });
}

// Initialize when Leaflet is loaded
if (typeof L !== 'undefined') {
    initLocationUpdate();
} else {
    window.addEventListener('load', function() {
        setTimeout(initLocationUpdate, 100);
    });
}
</script>

<?php include '../includes/footer.php'; ?>


