<?php
session_start();
require "db.php";

// Only STOCK_MANAGER access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "STOCK_MANAGER") {
    header("Location: login.php");
    exit();
}
$current_user = $_SESSION['user_id'];

// Handle AJAX update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_equipment'])) {
    $equipment_id = $_POST['equipment_id'];
    $status = $_POST['status'];
    $allowed = $_POST['allowed'] ?? null;
    $valid_until = $_POST['valid_until'] ?: null;

    // Update equipment status
    $stmt = $pdo->prepare("UPDATE equipment SET status = ? WHERE equipment_id = ?");
    $stmt->execute([$status, $equipment_id]);

    // Insert or update permission
    if ($allowed !== null) {
        $stmt = $pdo->prepare("SELECT permission_id FROM permissions WHERE equipment_id = ?");
        $stmt->execute([$equipment_id]);
        $permission = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($permission) {
            $stmt = $pdo->prepare("UPDATE permissions SET allowed = ?, valid_until = ?, updated_by = ?, updated_at = NOW() WHERE equipment_id = ?");
            $stmt->execute([$allowed, $valid_until, $current_user, $equipment_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO permissions (equipment_id, allowed, valid_until, updated_by, updated_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$equipment_id, $allowed, $valid_until, $current_user]);
        }
    }

    echo "success";
    exit();
}

// Fetch equipment with current permission info only
$equipment_list = $pdo->query("
    SELECT e.*, p.allowed, p.valid_until
    FROM equipment e
    LEFT JOIN permissions p ON e.equipment_id = p.equipment_id
    ORDER BY e.registered_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch status options dynamically
$status_options = $pdo->query("SELECT status_value FROM status_options")->fetchAll(PDO::FETCH_COLUMN);

// Permission options (YES / NO)
$permission_options = ['YES', 'NO'];

require "header.php";
?>

<!-- Include SweetAlert -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="dashboard-card">
    <h1 class="page-title">Equipment Management</h1>
    
    <!-- Action Buttons -->
    <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
        <button id="showEquipmentBtn" class="btn btn-primary">View Equipment</button>
        <button id="showBulkEditBtn" class="btn">Bulk Edit</button>
    </div>

    <div style="margin-bottom: 2rem;">
        <p style="color: #666;">Update equipment status and permissions for gate access control.</p>
    </div>

    <!-- Equipment List Section -->
    <div id="equipmentSection" class="form-section">
        <?php if(empty($equipment_list)): ?>
            <div style="text-align: center; padding: 3rem; background: #f8f9fa; border-radius: 8px;">
                <p style="color: #666; font-size: 1.1rem;">No equipment found in the system.</p>
            </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Serial</th>
                        <th>Tag ID</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Permission</th>
                        <th>Valid Until</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($equipment_list as $eq): ?>
                    <tr>
                        <td><?= $eq['equipment_id'] ?></td>
                        <td><?= htmlspecialchars($eq['name']) ?></td>
                        <td>
                            <code style="background: #f8f9fa; padding: 2px 6px; border-radius: 4px; font-family: monospace;">
                                <?= htmlspecialchars($eq['serial_number']) ?>
                            </code>
                        </td>
                        <td>
                            <code style="background: #f8f9fa; padding: 2px 6px; border-radius: 4px; font-family: monospace;">
                                <?= htmlspecialchars($eq['tag_id']) ?>
                            </code>
                        </td>
                        <td><?= htmlspecialchars($eq['category']) ?></td>
                        <td>
                            <?php if ($eq['status']): ?>
                                <span class="status-badge status-<?= strtolower($eq['status']) ?>">
                                    <?= $eq['status'] ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #999;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($eq['allowed']): ?>
                                <span class="permission-badge permission-<?= strtolower($eq['allowed']) ?>">
                                    <?= $eq['allowed'] ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #999;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($eq['valid_until']): ?>
                                <?= date('M j, Y', strtotime($eq['valid_until'])) ?>
                            <?php else: ?>
                                <span style="color: #999;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-edit" onclick="openEditModal(
                                <?= $eq['equipment_id'] ?>, 
                                '<?= htmlspecialchars($eq['name']) ?>',
                                '<?= $eq['status'] ?>', 
                                '<?= $eq['allowed'] ?>', 
                                '<?= $eq['valid_until'] ?>'
                            )">Edit</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Summary -->
        <div style="margin-top: 1rem; text-align: center;">
            <p style="color: #666; font-size: 0.9rem;">
                Total Equipment: <?= count($equipment_list) ?>
            </p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Bulk Edit Section -->
    <div id="bulkEditSection" class="form-section" style="display: none;">
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
            <h2 style="color: #333; margin-bottom: 1rem;">Bulk Edit Equipment</h2>
            <p style="color: #666; margin-bottom: 1rem;">Update multiple equipment items at once.</p>
            
            <form id="bulkEditForm">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group">
                        <label>Status:</label>
                        <select name="bulk_status" id="bulk_status" class="form-control">
                            <option value="">-- No Change --</option>
                            <?php foreach($status_options as $status): ?>
                                <option value="<?= $status ?>"><?= $status ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Permission:</label>
                        <select name="bulk_allowed" id="bulk_allowed" class="form-control">
                            <option value="">-- No Change --</option>
                            <?php foreach($permission_options as $perm): ?>
                                <option value="<?= $perm ?>"><?= $perm ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Valid Until:</label>
                        <input type="date" name="bulk_valid_until" id="bulk_valid_until" class="form-control">
                    </div>
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Select Equipment:</label>
                    <div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 0.5rem;">
                        <?php foreach($equipment_list as $eq): ?>
                            <div style="display: flex; align-items: center; margin-bottom: 0.5rem;">
                                <input type="checkbox" name="bulk_equipment[]" value="<?= $eq['equipment_id'] ?>" id="eq_<?= $eq['equipment_id'] ?>" class="bulk-checkbox">
                                <label for="eq_<?= $eq['equipment_id'] ?>" style="margin-left: 0.5rem; cursor: pointer;">
                                    <?= htmlspecialchars($eq['name']) ?> (<?= $eq['serial_number'] ?>)
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="margin-top: 0.5rem;">
                        <button type="button" class="btn" onclick="selectAllBulk()" style="padding: 4px 8px; font-size: 0.8rem;">Select All</button>
                        <button type="button" class="btn" onclick="deselectAllBulk()" style="padding: 4px 8px; font-size: 0.8rem;">Deselect All</button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">Apply Bulk Update</button>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content" style="width: 400px;">
        <h3 style="color: #333; margin-bottom: 1.5rem;">Edit Equipment</h3>
        <form id="editForm">
            <input type="hidden" name="equipment_id" id="equipment_id">
            
            <div style="background: #f8f9fa; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                <p style="margin: 0; font-weight: 500;" id="equipmentNameDisplay"></p>
            </div>

            <div class="form-group">
                <label>Status:</label>
                <select name="status" id="status" class="form-control" required>
                    <option value="">-- Select Status --</option>
                    <?php foreach($status_options as $status): ?>
                        <option value="<?= $status ?>"><?= $status ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Permission:</label>
                <select name="allowed" id="allowed" class="form-control">
                    <option value="">-- Select Permission --</option>
                    <?php foreach($permission_options as $perm): ?>
                        <option value="<?= $perm ?>"><?= $perm ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Valid Until:</label>
                <input type="date" name="valid_until" id="valid_until" class="form-control">
            </div>

            <div style="display: flex; gap: 10px; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-success">Update Equipment</button>
                <button type="button" class="btn" onclick="closeEditModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// Section toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const equipmentBtn = document.getElementById('showEquipmentBtn');
    const bulkEditBtn = document.getElementById('showBulkEditBtn');
    const equipmentSection = document.getElementById('equipmentSection');
    const bulkEditSection = document.getElementById('bulkEditSection');
    
    // Show equipment section by default
    equipmentSection.style.display = 'block';
    bulkEditSection.style.display = 'none';
    equipmentBtn.classList.add('btn-primary');
    
    // Toggle sections
    equipmentBtn.addEventListener('click', function() {
        equipmentSection.style.display = 'block';
        bulkEditSection.style.display = 'none';
        equipmentBtn.classList.add('btn-primary');
        bulkEditBtn.classList.remove('btn-primary');
    });
    
    bulkEditBtn.addEventListener('click', function() {
        equipmentSection.style.display = 'none';
        bulkEditSection.style.display = 'block';
        bulkEditBtn.classList.add('btn-primary');
        equipmentBtn.classList.remove('btn-primary');
    });
});

// Edit Modal Functions
function openEditModal(id, name, status, allowed, validUntil) {
    document.getElementById('editModal').style.display = 'block';
    document.getElementById('equipment_id').value = id;
    document.getElementById('equipmentNameDisplay').textContent = name;
    document.getElementById('status').value = status || '';
    document.getElementById('allowed').value = allowed || '';
    document.getElementById('valid_until').value = validUntil || '';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Bulk Edit Functions
function selectAllBulk() {
    const checkboxes = document.querySelectorAll('.bulk-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
}

function deselectAllBulk() {
    const checkboxes = document.querySelectorAll('.bulk-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
}

// Close modal when clicking outside
window.onclick = function(event) {
    var modal = document.getElementById('editModal');
    if (event.target == modal) {
        closeEditModal();
    }
}

// Single Equipment Update with SweetAlert
document.getElementById('editForm').addEventListener('submit', function(e){
    e.preventDefault();
    
    const equipmentId = document.getElementById('equipment_id').value;
    const equipmentName = document.getElementById('equipmentNameDisplay').textContent;
    const status = document.getElementById('status').value;
    const allowed = document.getElementById('allowed').value;
    
    Swal.fire({
        title: 'Update Equipment?',
        html: `Update <strong>${equipmentName}</strong>?<br>
               Status: <strong>${status}</strong><br>
               Permission: <strong>${allowed || 'No Change'}</strong>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Update',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            let formData = new FormData(this);
            formData.append('update_equipment', 1);

            fetch('manage_equipment.php', { method: 'POST', body: formData })
            .then(res => res.text())
            .then(data => {
                if(data.trim() === 'success'){
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated!',
                        text: 'Equipment updated successfully.',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Update Failed',
                        text: 'Failed to update equipment. Please try again.',
                        confirmButtonText: 'OK'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Update Failed',
                    text: 'An error occurred. Please try again.',
                    confirmButtonText: 'OK'
                });
            });
        }
    });
});

// Bulk Update with SweetAlert
document.getElementById('bulkEditForm').addEventListener('submit', function(e){
    e.preventDefault();
    
    const selectedEquipment = document.querySelectorAll('.bulk-checkbox:checked');
    if (selectedEquipment.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'No Equipment Selected',
            text: 'Please select at least one equipment item to update.',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    const status = document.getElementById('bulk_status').value;
    const allowed = document.getElementById('bulk_allowed').value;
    const validUntil = document.getElementById('bulk_valid_until').value;
    
    if (!status && !allowed && !validUntil) {
        Swal.fire({
            icon: 'warning',
            title: 'No Changes Selected',
            text: 'Please select at least one field to update.',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    let changes = [];
    if (status) changes.push(`Status: ${status}`);
    if (allowed) changes.push(`Permission: ${allowed}`);
    if (validUntil) changes.push(`Valid Until: ${validUntil}`);
    
    Swal.fire({
        title: 'Bulk Update?',
        html: `Update <strong>${selectedEquipment.length}</strong> equipment items?<br><br>
               Changes:<br>${changes.join('<br>')}`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Update All',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Updating...',
                text: 'Please wait while we update the equipment.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Process each selected equipment
            const equipmentIds = Array.from(selectedEquipment).map(cb => cb.value);
            let completed = 0;
            let errors = 0;
            
            equipmentIds.forEach(equipmentId => {
                const formData = new FormData();
                formData.append('update_equipment', 1);
                formData.append('equipment_id', equipmentId);
                if (status) formData.append('status', status);
                if (allowed) formData.append('allowed', allowed);
                if (validUntil) formData.append('valid_until', validUntil);
                
                fetch('manage_equipment.php', { method: 'POST', body: formData })
                .then(res => res.text())
                .then(data => {
                    completed++;
                    if (completed + errors === equipmentIds.length) {
                        if (errors === 0) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Bulk Update Complete!',
                                html: `Successfully updated <strong>${completed}</strong> equipment items.`,
                                confirmButtonText: 'OK'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Update Completed with Errors',
                                html: `Updated: <strong>${completed}</strong><br>Failed: <strong>${errors}</strong>`,
                                confirmButtonText: 'OK'
                            }).then(() => {
                                location.reload();
                            });
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    errors++;
                    completed++;
                    if (completed + errors === equipmentIds.length) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Update Completed with Errors',
                            html: `Updated: <strong>${completed - errors}</strong><br>Failed: <strong>${errors}</strong>`,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            location.reload();
                        });
                    }
                });
            });
        }
    });
});
</script>

<style>
.form-section {
    transition: all 0.3s ease;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.2s ease;
    font-size: 0.9rem;
}

.btn-primary {
    background-color: #2563eb;
    color: white;
}

.btn-success {
    background-color: #28a745;
    color: white;
}

.btn-edit {
    background-color: #17a2b8;
    color: white;
}

.btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

.status-badge, .permission-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 0.8rem;
}

.status-working {
    background: #e8f5e8;
    color: #27ae60;
}

.status-assigned {
    background: #e3f2fd;
    color: #1976d2;
}

.status-damaged {
    background: #ffebee;
    color: #e74c3c;
}

.permission-yes {
    background: #e8f5e8;
    color: #27ae60;
}

.permission-no {
    background: #ffebee;
    color: #e74c3c;
}

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 10% auto;
    padding: 2rem;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.form-group {
    margin-bottom: 1rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: #333;
}

.form-control {
    width: 100%;
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 0.9rem;
}

.form-control:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

table th,
table td {
    padding: 0.75rem;
    text-align: left;
    border-bottom: 1px solid #eee;
}

table th {
    background-color: #f8f9fa;
    font-weight: 600;
    color: #333;
}

table tr:hover {
    background-color: #f8f9fa;
}

code {
    font-family: 'Courier New', monospace;
    font-size: 0.85rem;
}

.bulk-checkbox {
    margin-right: 0.5rem;
}
</style>

<?php require "footer.php"; ?>