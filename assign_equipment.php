<?php
session_start();
require "db.php";

// Only STOCK_MANAGER access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "STOCK_MANAGER") {
    header("Location: login.php");
    exit();
}

$current_user = $_SESSION['user_id'];

// Handle assignment
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Handle returning equipment
    if (isset($_POST['return_assignment_id'])) {
        $assignment_id = $_POST['return_assignment_id'];

        // Get equipment_id from assignment
        $stmt = $pdo->prepare("SELECT equipment_id FROM assignments WHERE assignment_id = ?");
        $stmt->execute([$assignment_id]);
        $equipment = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($equipment) {
            $equipment_id = $equipment['equipment_id'];

            // Update assignments table
            $stmt = $pdo->prepare("UPDATE assignments SET return_date = NOW() WHERE assignment_id = ?");
            $stmt->execute([$assignment_id]);

            // Update equipment status
            $stmt = $pdo->prepare("UPDATE equipment SET status = 'WORKING' WHERE equipment_id = ?");
            $stmt->execute([$equipment_id]);
            
            $return_success = true;
        }
    }

    // Handle new assignment
    if (isset($_POST['equipment_id']) && isset($_POST['equipment_user_id'])) {
        $equipment_id = $_POST['equipment_id'];
        $equipment_user_id = $_POST['equipment_user_id'];

        if (!empty($equipment_id) && !empty($equipment_user_id)) {
            $stmt = $pdo->prepare("INSERT INTO assignments (equipment_user_id, equipment_id, assigned_date) VALUES (?, ?, NOW())");
            $stmt->execute([$equipment_user_id, $equipment_id]);

            $stmt = $pdo->prepare("UPDATE equipment SET status = 'ASSIGNED' WHERE equipment_id = ?");
            $stmt->execute([$equipment_id]);
            
            $assign_success = true;
        }
    }
}

// Fetch available equipment (WORKING)
$equipment_list = $pdo->query("SELECT * FROM equipment WHERE status = 'WORKING' ORDER BY registered_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all equipment users
$equipment_users = $pdo->query("SELECT user_id, full_name, employee_id FROM equipment_users ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch current assignments (not returned)
$assignments = $pdo->query("
    SELECT a.assignment_id, eu.full_name AS equipment_user, e.name AS equipment_name, e.serial_number, a.assigned_date, a.return_date
    FROM assignments a
    JOIN equipment_users eu ON a.equipment_user_id = eu.user_id
    JOIN equipment e ON a.equipment_id = e.equipment_id
    WHERE a.return_date IS NULL
    ORDER BY a.assigned_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

require "header.php";
?>

<!-- Include SweetAlert -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="dashboard-card">
    <h1 class="page-title">Equipment Assignment Management</h1>
    
    <!-- Action Buttons -->
    <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
        <button id="showAssignBtn" class="btn btn-primary">Assign Equipment</button>
        <button id="showAssignedBtn" class="btn">View Assigned Equipment</button>
    </div>

    <!-- Success Messages -->
    <?php if (isset($assign_success) && $assign_success): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Equipment Assigned!',
                    text: 'The equipment has been successfully assigned to the user.',
                    confirmButtonText: 'OK'
                });
            });
        </script>
    <?php endif; ?>
    
    <?php if (isset($return_success) && $return_success): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Equipment Returned!',
                    text: 'The equipment has been successfully returned.',
                    confirmButtonText: 'OK'
                });
            });
        </script>
    <?php endif; ?>

    <!-- Assign Equipment Section -->
    <div id="assignSection" class="form-section">
        <h2 style="color: #333; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 2px solid #2563eb;">Available Equipment</h2>
        
        <?php if(empty($equipment_list)): ?>
            <div style="text-align: center; padding: 2rem; background: #f8f9fa; border-radius: 8px;">
                <p style="color: #666;">No available equipment.</p>
                <p style="color: #999; margin-top: 0.5rem;">All equipment is currently assigned or unavailable.</p>
            </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Serial Number</th>
                        <th>Tag ID</th>
                        <th>Category</th>
                        <th>Assign To</th>
                        <th>Action</th>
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
                                <form method="POST" class="assign-form" data-equipment="<?= htmlspecialchars($eq['name']) ?>">
                                    <input type="hidden" name="equipment_id" value="<?= $eq['equipment_id'] ?>">
                                    
                                    <div class="user-search-container">
                                        <input type="text" 
                                               id="searchUser<?= $eq['equipment_id'] ?>" 
                                               placeholder="Search user..." 
                                               onkeyup="filterUsers(<?= $eq['equipment_id'] ?>)"
                                               class="form-control search-input"
                                               style="margin-bottom: 5px;">
                                        
                                        <select name="equipment_user_id" id="userSelect<?= $eq['equipment_id'] ?>" required class="form-control user-select">
                                            <option value="">Select User</option>
                                            <?php foreach($equipment_users as $u): ?>
                                                <option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['full_name']) ?> (<?= $u['employee_id'] ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                            </td>
                            <td>
                                    <button type="submit" class="btn btn-success assign-btn">Assign</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Summary -->
        <div style="margin-top: 1rem; text-align: center;">
            <p style="color: #666; font-size: 0.9rem;">
                Available Equipment: <?= count($equipment_list) ?> | 
                Total Users: <?= count($equipment_users) ?>
            </p>
        </div>
    </div>

    <!-- Currently Assigned Equipment Section -->
    <div id="assignedSection" class="form-section" style="display: none;">
        <h2 style="color: #333; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 2px solid #2563eb;">Currently Assigned Equipment</h2>
        
        <?php if(empty($assignments)): ?>
            <div style="text-align: center; padding: 2rem; background: #f8f9fa; border-radius: 8px;">
                <p style="color: #666;">No equipment currently assigned.</p>
                <p style="color: #999; margin-top: 0.5rem;">All equipment is available for assignment.</p>
            </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Assignment ID</th>
                        <th>Equipment User</th>
                        <th>Equipment</th>
                        <th>Serial Number</th>
                        <th>Assigned Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($assignments as $a): ?>
                        <tr>
                            <td><?= $a['assignment_id'] ?></td>
                            <td><?= htmlspecialchars($a['equipment_user']) ?></td>
                            <td><?= htmlspecialchars($a['equipment_name']) ?></td>
                            <td>
                                <code style="background: #f8f9fa; padding: 2px 6px; border-radius: 4px; font-family: monospace;">
                                    <?= htmlspecialchars($a['serial_number']) ?>
                                </code>
                            </td>
                            <td><?= date('M j, Y g:i A', strtotime($a['assigned_date'])) ?></td>
                            <td>
                                <span style="padding: 4px 8px; border-radius: 4px; background: #e3f2fd; color: #1976d2; font-weight: 500;">
                                    ASSIGNED
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-danger return-btn" 
                                        data-assignment-id="<?= $a['assignment_id'] ?>"
                                        data-equipment-name="<?= htmlspecialchars($a['equipment_name']) ?>"
                                        data-user-name="<?= htmlspecialchars($a['equipment_user']) ?>">
                                    Return
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Summary -->
        <div style="margin-top: 1rem; text-align: center;">
            <p style="color: #666; font-size: 0.9rem;">
                Currently Assigned: <?= count($assignments) ?>
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Hidden Return Form -->
<form method="POST" id="returnForm" style="display: none;">
    <input type="hidden" name="return_assignment_id" id="return_assignment_id">
</form>

<script>
// Section toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const assignBtn = document.getElementById('showAssignBtn');
    const assignedBtn = document.getElementById('showAssignedBtn');
    const assignSection = document.getElementById('assignSection');
    const assignedSection = document.getElementById('assignedSection');
    
    // Show assign section by default
    assignSection.style.display = 'block';
    assignedSection.style.display = 'none';
    assignBtn.classList.add('btn-primary');
    
    // Toggle sections
    assignBtn.addEventListener('click', function() {
        assignSection.style.display = 'block';
        assignedSection.style.display = 'none';
        assignBtn.classList.add('btn-primary');
        assignedBtn.classList.remove('btn-primary');
    });
    
    assignedBtn.addEventListener('click', function() {
        assignSection.style.display = 'none';
        assignedSection.style.display = 'block';
        assignedBtn.classList.add('btn-primary');
        assignBtn.classList.remove('btn-primary');
    });
    
    // Initialize search functionality for all equipment rows
    <?php foreach($equipment_list as $eq): ?>
        var searchInput = document.getElementById('searchUser<?= $eq['equipment_id'] ?>');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                filterUsers(<?= $eq['equipment_id'] ?>);
            });
        }
    <?php endforeach; ?>
    
    // Add form validation with SweetAlert
    const assignForms = document.querySelectorAll('.assign-form');
    assignForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const userSelect = form.querySelector('.user-select');
            const equipmentName = form.getAttribute('data-equipment');
            
            if (!userSelect.value) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'User Not Selected',
                    text: `Please select a user to assign "${equipmentName}" to.`,
                    confirmButtonText: 'OK'
                });
                return;
            }
            
            const userName = userSelect.options[userSelect.selectedIndex].text;
            e.preventDefault();
            
            Swal.fire({
                title: 'Confirm Assignment',
                html: `Assign <strong>${equipmentName}</strong> to <strong>${userName}</strong>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Assign',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
    
    // Add return button functionality with SweetAlert
    const returnButtons = document.querySelectorAll('.return-btn');
    returnButtons.forEach(button => {
        button.addEventListener('click', function() {
            const assignmentId = this.getAttribute('data-assignment-id');
            const equipmentName = this.getAttribute('data-equipment-name');
            const userName = this.getAttribute('data-user-name');
            
            Swal.fire({
                title: 'Return Equipment?',
                html: `Return <strong>${equipmentName}</strong> from <strong>${userName}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Return',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('return_assignment_id').value = assignmentId;
                    document.getElementById('returnForm').submit();
                }
            });
        });
    });
});

function filterUsers(equipmentId) {
    var input = document.getElementById('searchUser' + equipmentId);
    var filter = input.value.toUpperCase();
    var select = document.getElementById('userSelect' + equipmentId);
    var options = select.options;

    for (var i = 0; i < options.length; i++) {
        var txtValue = options[i].text;
        if (txtValue.toUpperCase().indexOf(filter) > -1 || options[i].value === "") {
            options[i].style.display = "";
        } else {
            options[i].style.display = "none";
        }
    }
}

// Auto-switch to assigned section after return
<?php if (isset($return_success) && $return_success): ?>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('showAssignedBtn').click();
    });
<?php endif; ?>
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
    background-color: #667eea;
    color: white;
}

.btn-success {
    background-color: #28a745;
    color: white;
}

.btn-danger {
    background-color: #dc3545;
    color: white;
}

.btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

.user-search-container {
    min-width: 200px;
}

.search-input {
    font-size: 0.9rem;
    padding: 0.4rem 0.5rem;
}

.user-select {
    font-size: 0.9rem;
    padding: 0.4rem 0.5rem;
    max-height: 150px;
    overflow-y: auto;
}

.assign-form {
    display: flex;
    gap: 10px;
    align-items: center;
    margin: 0;
}

.assign-btn {
    white-space: nowrap;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    font-size: 0.9rem;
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

.form-control {
    width: 100%;
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 0.9rem;
}

.form-control:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.1);
}

code {
    font-family: 'Courier New', monospace;
    font-size: 0.85rem;
}
</style>

<?php require "footer.php"; ?>