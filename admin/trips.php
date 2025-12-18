<?php
require_once '../config/config.php';
requireAdmin();

$db = getDB();
$pageTitle = 'Trip Management';
include '../includes/header.php';

// Handle trip actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_trip'])) {
        $driver_id = intval($_POST['driver_id']);
        $pickup = trim($_POST['pickup_location']);
        $destination = trim($_POST['destination']);
        $trip_date = $_POST['trip_date'];
        $pickup_lat = !empty($_POST['pickup_latitude']) ? floatval($_POST['pickup_latitude']) : null;
        $pickup_lng = !empty($_POST['pickup_longitude']) ? floatval($_POST['pickup_longitude']) : null;
        $dest_lat = !empty($_POST['destination_latitude']) ? floatval($_POST['destination_latitude']) : null;
        $dest_lng = !empty($_POST['destination_longitude']) ? floatval($_POST['destination_longitude']) : null;
        
        $stmt = $db->prepare("
            INSERT INTO trips (driver_id, pickup_location, pickup_latitude, pickup_longitude, destination, destination_latitude, destination_longitude, trip_date, assigned_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$driver_id, $pickup, $pickup_lat, $pickup_lng, $destination, $dest_lat, $dest_lng, $trip_date, $_SESSION['user_id']]);
    } elseif (isset($_POST['update_status'])) {
        $trip_id = intval($_POST['trip_id']);
        $status = $_POST['status'];
        $stmt = $db->prepare("UPDATE trips SET status = ? WHERE id = ?");
        $stmt->execute([$status, $trip_id]);
    } elseif (isset($_POST['enter_fare'])) {
        $trip_id = intval($_POST['trip_id']);
        $fare = floatval($_POST['fare_amount']);
        
        // Log fare change
        $oldFare = $db->prepare("SELECT fare_amount FROM trips WHERE id = ?");
        $oldFare->execute([$trip_id]);
        $oldFareValue = $oldFare->fetchColumn();
        
        $stmt = $db->prepare("
            UPDATE trips 
            SET fare_amount = ?, 
                fare_entered_by = ?,
                status = CASE WHEN status = 'assigned' THEN 'completed' ELSE status END
            WHERE id = ?
        ");
        $stmt->execute([$fare, $_SESSION['user_id'], $trip_id]);
        
        // Audit log
        $audit = $db->prepare("
            INSERT INTO fare_audit_log (trip_id, old_fare, new_fare, changed_by, change_reason)
            VALUES (?, ?, ?, ?, 'Admin entered/updated fare')
        ");
        $audit->execute([$trip_id, $oldFareValue, $fare, $_SESSION['user_id']]);
    } elseif (isset($_POST['approve_fare'])) {
        $trip_id = intval($_POST['trip_id']);
        require_once '../classes/CommissionCalculator.php';
        $calculator = new CommissionCalculator();
        
        $stmt = $db->prepare("
            UPDATE trips 
            SET status = 'approved', 
                fare_approved_by = ?, 
                fare_approved_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$_SESSION['user_id'], $trip_id]);
        
        // Calculate commissions
        $calculator->calculateCommissions($trip_id);
    }
}

// Get all trips
$trips = $db->query("
    SELECT t.*, 
           u.full_name as driver_name,
           u.username as driver_username,
           (SELECT full_name FROM users WHERE id = t.assigned_by) as assigned_by_name
    FROM trips t
    INNER JOIN users u ON t.driver_id = u.id
    ORDER BY t.created_at DESC
")->fetchAll();

// Get drivers for dropdown
$drivers = $db->query("SELECT id, username, full_name FROM users WHERE role = 'driver' AND is_active = 1 ORDER BY full_name")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-map"></i> Trip Management</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTripModal">
        <i class="bi bi-plus-circle"></i> Assign New Trip
    </button>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-map-fill"></i> All Trips</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th><i class="bi bi-hash"></i> ID</th>
                        <th><i class="bi bi-person-badge"></i> Driver</th>
                        <th><i class="bi bi-geo-alt"></i> Pickup</th>
                        <th><i class="bi bi-geo-alt-fill"></i> Destination</th>
                        <th><i class="bi bi-calendar"></i> Date</th>
                        <th><i class="bi bi-currency-rupee"></i> Fare</th>
                        <th><i class="bi bi-info-circle"></i> Status</th>
                        <th><i class="bi bi-gear"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trips as $trip): ?>
                        <tr>
                            <td><?php echo $trip['id']; ?></td>
                            <td><i class="bi bi-person text-primary"></i> <?php echo htmlspecialchars($trip['driver_name']); ?></td>
                            <td><i class="bi bi-geo-alt text-success"></i> <?php echo htmlspecialchars($trip['pickup_location']); ?></td>
                            <td><i class="bi bi-geo-alt-fill text-danger"></i> <?php echo htmlspecialchars($trip['destination']); ?></td>
                            <td><i class="bi bi-calendar-event text-info"></i> <?php echo formatDate($trip['trip_date']); ?></td>
                            <td><i class="bi bi-cash-coin text-success"></i> <?php echo formatCurrency($trip['fare_amount']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $trip['status']; ?>">
                                    <i class="bi bi-<?php 
                                        echo $trip['status'] === 'assigned' ? 'clock' : 
                                            ($trip['status'] === 'in_progress' ? 'arrow-right-circle' : 
                                            ($trip['status'] === 'completed' ? 'check-circle' : 'check-circle-fill')); 
                                    ?>"></i> <?php echo ucfirst(str_replace('_', ' ', $trip['status'])); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <?php if ($trip['status'] === 'completed' && $trip['fare_amount'] > 0): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <button type="submit" name="approve_fare" class="btn btn-success">
                                                <i class="bi bi-check-circle"></i> Approve Fare
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-primary btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#enterFareModal<?php echo $trip['id']; ?>">
                                            <i class="bi bi-<?php echo $trip['fare_amount'] > 0 ? 'pencil' : 'currency-rupee'; ?>"></i> <?php echo $trip['fare_amount'] > 0 ? 'Edit Fare' : 'Enter Fare'; ?>
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editTripModal<?php echo $trip['id']; ?>">
                                            <i class="bi bi-pencil-square"></i> Edit Trip
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <!-- Enter Fare Modal -->
                        <div class="modal fade" id="enterFareModal<?php echo $trip['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-currency-rupee"></i> Enter/Edit Fare Amount</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Fare Amount (₹) <span class="text-danger">*</span></label>
                                                <input type="number" step="0.01" min="0" class="form-control" 
                                                       name="fare_amount" value="<?php echo $trip['fare_amount']; ?>" required>
                                                <small class="text-muted">Enter the trip fare amount</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="enter_fare" class="btn btn-primary">Save Fare</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Trip Modal -->
                        <div class="modal fade" id="editTripModal<?php echo $trip['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Trip</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
                                    <form method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Status</label>
                                                <select class="form-select" name="status">
                                                    <option value="assigned" <?php echo $trip['status'] === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                                                    <option value="in_progress" <?php echo $trip['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                                    <option value="completed" <?php echo $trip['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Trip Modal -->
<div class="modal fade" id="addTripModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign New Trip</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Driver <span class="text-danger">*</span></label>
                        <select class="form-select" name="driver_id" required>
                            <option value="">Select Driver</option>
                            <?php foreach ($drivers as $driver): ?>
                                <option value="<?php echo $driver['id']; ?>">
                                    <?php echo htmlspecialchars($driver['full_name'] . ' (' . $driver['username'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pickup Location <span class="text-danger">*</span></label>
                        <small class="text-muted d-block mb-2">Select pickup location on the map to find nearest drivers</small>
                        <div id="pickupMap" style="width: 100%; height: 250px; border-radius: 8px; border: 2px solid #e2e8f0; margin-bottom: 10px;"></div>
                        <input type="text" class="form-control" id="pickup_location" name="pickup_location" required maxlength="255" placeholder="Pickup address">
                        <input type="hidden" id="pickup_latitude" name="pickup_latitude">
                        <input type="hidden" id="pickup_longitude" name="pickup_longitude">
                        <small class="text-muted d-block mt-2">
                            <i class="bi bi-info-circle"></i> Click on map or use search box (top-right) to select pickup location
                        </small>
                    </div>
                    
                    <!-- Nearest Drivers Section -->
                    <div id="nearestDriversSection" style="display: none;">
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="bi bi-people-fill"></i> Nearest Drivers (within 10 km radius)
                            </label>
                            <div id="nearestDriversList" class="list-group" style="max-height: 200px; overflow-y: auto;">
                                <!-- Drivers will be populated here -->
                            </div>
                            <small class="text-muted d-block mt-2">
                                <i class="bi bi-info-circle"></i> Select a driver from the list above or choose manually below
                            </small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Driver <span class="text-danger">*</span></label>
                        <select class="form-select" name="driver_id" id="driverSelect" required>
                            <option value="">Select Driver</option>
                            <?php foreach ($drivers as $driver): ?>
                                <option value="<?php echo $driver['id']; ?>">
                                    <?php echo htmlspecialchars($driver['full_name'] . ' (' . $driver['username'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Destination <span class="text-danger">*</span></label>
                        <div id="destinationMap" style="width: 100%; height: 250px; border-radius: 8px; border: 2px solid #e2e8f0; margin-bottom: 10px;"></div>
                        <input type="text" class="form-control" id="destination" name="destination" required maxlength="255" placeholder="Destination address">
                        <input type="hidden" id="destination_latitude" name="destination_latitude">
                        <input type="hidden" id="destination_longitude" name="destination_longitude">
                        <small class="text-muted d-block mt-2">
                            <i class="bi bi-info-circle"></i> Click on map or use search box (top-right) to select destination
                        </small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Trip Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="trip_date" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_trip" class="btn btn-primary">Assign Trip</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Leaflet.js (OpenStreetMap) - Free Alternative -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@1.13.0/dist/Control.Geocoder.css" />
<script src="https://unpkg.com/leaflet-control-geocoder@1.13.0/dist/Control.Geocoder.js"></script>

<script>
let pickupMap, destMap, pickupMarker, destMarker, pickupGeocoder, destGeocoder;
let selectedPickupLat = null, selectedPickupLng = null;

function initTripMaps() {
    if (typeof L === 'undefined') return;
    
    // Initialize Pickup Map
    const pickupMapDiv = document.getElementById('pickupMap');
    if (pickupMapDiv) {
        pickupMap = L.map(pickupMapDiv).setView([26.7923, 82.1997], 12);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(pickupMap);
        
        pickupGeocoder = L.Control.Geocoder.nominatim();
        
        // Add search control for pickup
        const pickupSearchControl = L.Control.geocoder({
            geocoder: pickupGeocoder,
            placeholder: 'Search pickup location...',
            errorMessage: 'Nothing found.',
            position: 'topright',
            defaultMarkGeocode: false
        }).on('markgeocode', function(e) {
            const latlng = e.geocode.center;
            pickupMap.setView(latlng, 15);
            placePickupMarker(latlng);
            document.getElementById('pickup_location').value = e.geocode.name;
            document.getElementById('pickup_latitude').value = latlng.lat;
            document.getElementById('pickup_longitude').value = latlng.lng;
            findNearestDrivers(latlng.lat, latlng.lng);
        }).addTo(pickupMap);
        
        pickupMarker = L.marker([26.7923, 82.1997], { draggable: true }).addTo(pickupMap);
        
        pickupMap.on('click', function(e) {
            placePickupMarker(e.latlng);
            updatePickupAddress(e.latlng);
            findNearestDrivers(e.latlng.lat, e.latlng.lng);
        });
        
        pickupMarker.on('dragend', function() {
            updatePickupAddress(pickupMarker.getLatLng());
            findNearestDrivers(pickupMarker.getLatLng().lat, pickupMarker.getLatLng().lng);
        });
    }
    
    // Initialize Destination Map
    const destMapDiv = document.getElementById('destinationMap');
    if (destMapDiv) {
        destMap = L.map(destMapDiv).setView([26.7923, 82.1997], 12);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(destMap);
        
        destGeocoder = L.Control.Geocoder.nominatim();
        
        // Add search control for destination
        const destSearchControl = L.Control.geocoder({
            geocoder: destGeocoder,
            placeholder: 'Search destination...',
            errorMessage: 'Nothing found.',
            position: 'topright',
            defaultMarkGeocode: false
        }).on('markgeocode', function(e) {
            const latlng = e.geocode.center;
            destMap.setView(latlng, 15);
            placeDestMarker(latlng);
            document.getElementById('destination').value = e.geocode.name;
            document.getElementById('destination_latitude').value = latlng.lat;
            document.getElementById('destination_longitude').value = latlng.lng;
        }).addTo(destMap);
        
        destMarker = L.marker([26.7923, 82.1997], { draggable: true }).addTo(destMap);
        
        destMap.on('click', function(e) {
            placeDestMarker(e.latlng);
            updateDestAddress(e.latlng);
        });
        
        destMarker.on('dragend', function() {
            updateDestAddress(destMarker.getLatLng());
        });
    }
}

function placePickupMarker(latlng) {
    pickupMarker.setLatLng(latlng);
    pickupMap.setView(latlng, pickupMap.getZoom() > 15 ? pickupMap.getZoom() : 15);
}

function placeDestMarker(latlng) {
    destMarker.setLatLng(latlng);
    destMap.setView(latlng, destMap.getZoom() > 15 ? destMap.getZoom() : 15);
}

function updatePickupAddress(latlng) {
    const pickupField = document.getElementById('pickup_location');
    pickupField.value = 'Loading address...';
    fetch(`<?php echo BASE_URL; ?>api/geocode.php?action=reverse&lat=${latlng.lat}&lng=${latlng.lng}`)
        .then(response => response.json())
        .then(data => {
            if (data && data.display_name) {
                pickupField.value = data.display_name;
                selectedPickupLat = latlng.lat;
                selectedPickupLng = latlng.lng;
                document.getElementById('pickup_latitude').value = selectedPickupLat;
                document.getElementById('pickup_longitude').value = selectedPickupLng;
            } else if (data.error) {
                pickupField.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
                selectedPickupLat = latlng.lat;
                selectedPickupLng = latlng.lng;
                document.getElementById('pickup_latitude').value = selectedPickupLat;
                document.getElementById('pickup_longitude').value = selectedPickupLng;
                console.error('Geocoding error:', data.error);
            } else {
                pickupField.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
                selectedPickupLat = latlng.lat;
                selectedPickupLng = latlng.lng;
                document.getElementById('pickup_latitude').value = selectedPickupLat;
                document.getElementById('pickup_longitude').value = selectedPickupLng;
            }
        })
        .catch(error => {
            console.error('Geocoding error:', error);
            pickupField.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
            selectedPickupLat = latlng.lat;
            selectedPickupLng = latlng.lng;
            document.getElementById('pickup_latitude').value = selectedPickupLat;
            document.getElementById('pickup_longitude').value = selectedPickupLng;
        });
}

function updateDestAddress(latlng) {
    const destField = document.getElementById('destination');
    destField.value = 'Loading address...';
    fetch(`<?php echo BASE_URL; ?>api/geocode.php?action=reverse&lat=${latlng.lat}&lng=${latlng.lng}`)
        .then(response => response.json())
        .then(data => {
            if (data && data.display_name) {
                destField.value = data.display_name;
                document.getElementById('destination_latitude').value = latlng.lat;
                document.getElementById('destination_longitude').value = latlng.lng;
            } else if (data.error) {
                destField.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
                document.getElementById('destination_latitude').value = latlng.lat;
                document.getElementById('destination_longitude').value = latlng.lng;
                console.error('Geocoding error:', data.error);
            } else {
                destField.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
                document.getElementById('destination_latitude').value = latlng.lat;
                document.getElementById('destination_longitude').value = latlng.lng;
            }
        })
        .catch(error => {
            console.error('Geocoding error:', error);
            destField.value = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
            document.getElementById('destination_latitude').value = latlng.lat;
            document.getElementById('destination_longitude').value = latlng.lng;
        });
}

function findNearestDrivers(pickupLat, pickupLng) {
    if (!pickupLat || !pickupLng) return;
    
    // Fetch nearest drivers via AJAX
    fetch('<?php echo BASE_URL; ?>admin/get_nearest_drivers.php?lat=' + pickupLat + '&lng=' + pickupLng)
        .then(response => response.json())
        .then(data => {
            const driversList = document.getElementById('nearestDriversList');
            const driversSection = document.getElementById('nearestDriversSection');
            
            if (data.drivers && data.drivers.length > 0) {
                driversList.innerHTML = '';
                data.drivers.forEach(function(driver) {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'list-group-item list-group-item-action';
                    const radiusBadge = driver.preferred_radius == 0 
                        ? '<span class="badge bg-success">Unlimited</span>' 
                        : `<span class="badge bg-info">Max ${driver.preferred_radius} km</span>`;
                    item.innerHTML = `
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>${driver.full_name}</strong> (${driver.username})<br>
                                <small class="text-muted">${driver.address || 'Location not specified'}</small><br>
                                <small class="text-muted">${radiusBadge}</small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary">${driver.distance} km away</span>
                            </div>
                        </div>
                    `;
                    item.addEventListener('click', function() {
                        document.getElementById('driverSelect').value = driver.id;
                        // Highlight selected
                        document.querySelectorAll('#nearestDriversList button').forEach(btn => {
                            btn.classList.remove('active');
                        });
                        item.classList.add('active');
                    });
                    driversList.appendChild(item);
                });
                driversSection.style.display = 'block';
            } else {
                driversSection.style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error fetching nearest drivers:', error);
        });
}

// Initialize when Leaflet is loaded
if (typeof L !== 'undefined') {
    initTripMaps();
} else {
    window.addEventListener('load', function() {
        setTimeout(initTripMaps, 100);
    });
}
</script>

<?php include '../includes/footer.php'; ?>

