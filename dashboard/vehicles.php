<?php
$page_title = "Vehicle Management";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/Database.class.php';

$db = new Database();
$conn = $db->connect();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_vehicle' || $action === 'update_vehicle') {
        try {
            $data = [
                'vehicle_name' => $_POST['vehicle_name'],
                'registration_number' => $_POST['registration_number'],
                'imei_number' => $_POST['imei_number'],
                'vehicle_type' => $_POST['vehicle_type'],
                'driver_name' => $_POST['driver_name'] ?? '',
                'driver_phone' => $_POST['driver_phone'] ?? '',
                'status' => $_POST['status']
            ];
            
            if ($action === 'update_vehicle' && isset($_POST['vehicle_id'])) {
                $data['id'] = $_POST['vehicle_id'];
                $sql = "UPDATE vehicles SET 
                        vehicle_name = :vehicle_name,
                        registration_number = :registration_number,
                        imei_number = :imei_number,
                        vehicle_type = :vehicle_type,
                        driver_name = :driver_name,
                        driver_phone = :driver_phone,
                        status = :status,
                        updated_at = NOW()
                        WHERE id = :id";
            } else {
                $sql = "INSERT INTO vehicles 
                        (vehicle_name, registration_number, imei_number, vehicle_type, driver_name, driver_phone, status) 
                        VALUES (:vehicle_name, :registration_number, :imei_number, :vehicle_type, :driver_name, :driver_phone, :status)";
            }
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($data);
            
            $_SESSION['success_message'] = $action === 'update_vehicle' ? 'Vehicle updated successfully!' : 'Vehicle added successfully!';
            
        } catch (PDOException $e) {
            $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get all vehicles
$sql = "SELECT * FROM vehicles ORDER BY 
        FIELD(status, 'active', 'maintenance', 'inactive'), 
        vehicle_name";
$stmt = $conn->query($sql);
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vehicle types
$vehicle_types = [
    'drilling_rig' => 'Drilling Rig',
    'support_vehicle' => 'Support Vehicle',
    'solar_installation' => 'Solar Installation',
    'pickup_truck' => 'Pickup Truck',
    'crane_truck' => 'Crane Truck',
    'water_tanker' => 'Water Tanker',
    'other' => 'Other'
];
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

    <!-- Page Content -->
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Vehicle Management</h1>
                <p class="text-muted mb-0">Add, edit, and manage your fleet vehicles</p>
            </div>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
                    <i class="bi bi-plus-circle"></i> Add New Vehicle
                </button>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['error_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Vehicles Table -->
        <div class="card shadow">
            <div class="card-header bg-white">
                <div class="row align-items-center">
                    <div class="col">
                        <h5 class="card-title mb-0">Fleet Vehicles (<?php echo count($vehicles); ?>)</h5>
                    </div>
                    <div class="col-auto">
                        <div class="input-group input-group-sm" style="width: 250px;">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control" id="searchVehicles" placeholder="Search vehicles...">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="vehiclesTable">
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>Registration</th>
                                <th>IMEI</th>
                                <th>Type</th>
                                <th>Driver</th>
                                <th>Status</th>
                                <th>Last Updated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($vehicles) > 0): ?>
                                <?php foreach ($vehicles as $vehicle): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <?php 
                                                    $icon = match($vehicle['vehicle_type']) {
                                                        'drilling_rig' => 'bi-truck',
                                                        'solar_installation' => 'bi-sun',
                                                        'water_tanker' => 'bi-droplet',
                                                        'crane_truck' => 'bi-arrow-up',
                                                        default => 'bi-truck'
                                                    };
                                                    ?>
                                                    <i class="bi <?php echo $icon; ?> fs-4 text-primary"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></h6>
                                                    <?php if ($vehicle['status'] == 'active'): ?>
                                                        <small class="text-success">
                                                            <i class="bi bi-circle-fill"></i> Online
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <code class="bg-light p-1 rounded"><?php echo htmlspecialchars($vehicle['registration_number']); ?></code>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo htmlspecialchars($vehicle['imei_number']); ?></small>
                                        </td>
                                        <td>
                                            <?php echo $vehicle_types[$vehicle['vehicle_type']] ?? 'Other'; ?>
                                        </td>
                                        <td>
                                            <?php if ($vehicle['driver_name']): ?>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($vehicle['driver_name']); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($vehicle['driver_phone']); ?></small>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Not assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($vehicle['status'] == 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php elseif ($vehicle['status'] == 'maintenance'): ?>
                                                <span class="badge bg-warning">Maintenance</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('M d, Y', strtotime($vehicle['updated_at'])); ?>
                                                <br>
                                                <?php echo date('H:i', strtotime($vehicle['updated_at'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="live-map.php?focus=<?php echo $vehicle['id']; ?>" 
                                                   class="btn btn-outline-primary" 
                                                   data-bs-toggle="tooltip" 
                                                   title="Track on Map">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <button type="button" 
                                                        class="btn btn-outline-secondary" 
                                                        onclick="editVehicle(<?php echo $vehicle['id']; ?>)" 
                                                        data-bs-toggle="tooltip" 
                                                        title="Edit Vehicle">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-outline-danger" 
                                                        onclick="confirmDelete(<?php echo $vehicle['id']; ?>, '<?php echo htmlspecialchars($vehicle['vehicle_name']); ?>')"
                                                        data-bs-toggle="tooltip" 
                                                        title="Delete Vehicle">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="bi bi-truck fs-1 text-muted mb-3"></i>
                                        <h5 class="text-muted">No Vehicles Found</h5>
                                        <p class="text-muted small mb-4">Add your first vehicle to start tracking</p>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
                                            <i class="bi bi-plus-circle"></i> Add First Vehicle
                                        </button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Vehicle Modal -->
    <div class="modal fade" id="addVehicleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Vehicle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="vehicleForm" method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_vehicle">
                        <input type="hidden" name="vehicle_id" id="editVehicleId" value="">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="vehicle_name" class="form-label">Vehicle Name *</label>
                                <input type="text" class="form-control" id="vehicle_name" name="vehicle_name" required>
                                <div class="form-text">e.g., Drilling Rig #1, Solar Installation Van</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="registration_number" class="form-label">Registration Number *</label>
                                <input type="text" class="form-control" id="registration_number" name="registration_number" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="imei_number" class="form-label">IMEI Number *</label>
                                <input type="text" class="form-control" id="imei_number" name="imei_number" required 
                                       pattern="[0-9]{15}" title="15-digit IMEI number">
                                <div class="form-text">15-digit tracker IMEI number</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="vehicle_type" class="form-label">Vehicle Type</label>
                                <select class="form-select" id="vehicle_type" name="vehicle_type">
                                    <?php foreach ($vehicle_types as $value => $label): ?>
                                        <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="driver_name" class="form-label">Driver Name</label>
                                <input type="text" class="form-control" id="driver_name" name="driver_name">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="driver_phone" class="form-label">Driver Phone</label>
                                <input type="tel" class="form-control" id="driver_phone" name="driver_phone">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active">Active</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Vehicle</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php include '../includes/footer.php'; ?>

<script>
    // Initialize DataTable
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Initialize DataTable
        if ($.fn.DataTable) {
            $('#vehiclesTable').DataTable({
                pageLength: 10,
                responsive: true,
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
        }
        
        // Search functionality
        const searchInput = document.getElementById('searchVehicles');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                const rows = document.querySelectorAll('#vehiclesTable tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(filter) ? '' : 'none';
                });
            });
        }
    });
    
    function editVehicle(vehicleId) {
        fetch('<?php echo BASE_URL; ?>api/vehicles.php?id=' + vehicleId)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.vehicle) {
                    const vehicle = data.vehicle;
                    
                    // Fill form fields
                    document.getElementById('editVehicleId').value = vehicle.id;
                    document.getElementById('vehicle_name').value = vehicle.vehicle_name;
                    document.getElementById('registration_number').value = vehicle.registration_number;
                    document.getElementById('imei_number').value = vehicle.imei_number;
                    document.getElementById('vehicle_type').value = vehicle.vehicle_type;
                    document.getElementById('driver_name').value = vehicle.driver_name || '';
                    document.getElementById('driver_phone').value = vehicle.driver_phone || '';
                    document.getElementById('status').value = vehicle.status;
                    
                    // Update form action
                    document.querySelector('input[name="action"]').value = 'update_vehicle';
                    
                    // Update modal title
                    document.querySelector('#addVehicleModal .modal-title').textContent = 'Edit Vehicle';
                    
                    // Show modal
                    const modal = new bootstrap.Modal(document.getElementById('addVehicleModal'));
                    modal.show();
                } else {
                    showToast('Error', 'Could not load vehicle data', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error', 'Failed to load vehicle data', 'error');
            });
    }
    
    function confirmDelete(vehicleId, vehicleName) {
        Swal.fire({
            title: 'Delete Vehicle?',
            html: `Are you sure you want to delete <strong>${vehicleName}</strong>?<br><br>
                  <small class="text-danger">This will mark the vehicle as inactive but preserve its history.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                deleteVehicle(vehicleId);
            }
        });
    }
    
    function deleteVehicle(vehicleId) {
        const formData = new FormData();
        formData.append('id', vehicleId);
        
        fetch('<?php echo BASE_URL; ?>api/vehicles.php', {
            method: 'DELETE',
            body: new URLSearchParams({id: vehicleId})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Success', 'Vehicle deleted successfully', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showToast('Error', data.message || 'Failed to delete vehicle', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Error', 'Network error occurred', 'error');
        });
    }
    
    // Form validation
    document.getElementById('vehicleForm').addEventListener('submit', function(e) {
        const imeiInput = document.getElementById('imei_number');
        const imeiValue = imeiInput.value.trim();
        
        // Validate IMEI (15 digits)
        if (imeiValue && !/^\d{15}$/.test(imeiValue)) {
            e.preventDefault();
            showToast('Validation Error', 'IMEI must be exactly 15 digits', 'error');
            imeiInput.focus();
        }
    });
    
    // Reset form when modal is hidden
    document.getElementById('addVehicleModal').addEventListener('hidden.bs.modal', function () {
        document.getElementById('vehicleForm').reset();
        document.getElementById('editVehicleId').value = '';
        document.querySelector('input[name="action"]').value = 'add_vehicle';
        document.querySelector('#addVehicleModal .modal-title').textContent = 'Add New Vehicle';
    });
</script>