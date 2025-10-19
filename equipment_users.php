<?php
session_start();
require "db.php";

// Only STOCK_MANAGER access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "STOCK_MANAGER") {
    header("Location: login.php");
    exit();
}

// Handle add, edit, delete equipment users
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['add_user'])) {
        $full_name = trim($_POST['full_name']);
        $employee_id = trim($_POST['employee_id']);
        $department = trim($_POST['department']);
        $contact = trim($_POST['contact']);

        $stmt = $pdo->prepare("INSERT INTO equipment_users (full_name, employee_id, department, contact) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$full_name, $employee_id, $department, $contact])) {
            $success_message = "User added successfully!";
        } else {
            $error = "Failed to add user. Please try again.";
        }
        
    } elseif (isset($_POST['edit_user'])) {
        $user_id = $_POST['user_id'];
        $full_name = trim($_POST['full_name']);
        $employee_id = trim($_POST['employee_id']);
        $department = trim($_POST['department']);
        $contact = trim($_POST['contact']);

        $stmt = $pdo->prepare("UPDATE equipment_users SET full_name = ?, employee_id = ?, department = ?, contact = ? WHERE user_id = ?");
        if ($stmt->execute([$full_name, $employee_id, $department, $contact, $user_id])) {
            $success_message = "User updated successfully!";
        } else {
            $error = "Failed to update user. Please try again.";
        }
        
    } elseif (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        
        // Check if user has any assignments
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE equipment_user_id = ? AND return_date IS NULL");
        $stmt->execute([$user_id]);
        $active_assignments = $stmt->fetchColumn();
        
        if ($active_assignments > 0) {
            $error = "Cannot delete user with active equipment assignments.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM equipment_users WHERE user_id = ?");
            if ($stmt->execute([$user_id])) {
                $success_message = "User deleted successfully!";
            } else {
                $error = "Failed to delete user. Please try again.";
            }
        }
    }
}

// Fetch all equipment users
$equipment_users = $pdo->query("SELECT * FROM equipment_users ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

require "header.php";
?>

<!-- Include SweetAlert -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="dashboard-card">
    <h1 class="page-title">Manage Equipment Users</h1>
    
    <!-- Action Buttons -->
    <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
        <button id="showAddUserBtn" class="btn btn-primary">Add New User</button>
        <button id="showUsersListBtn" class="btn">View All Users</button>
    </div>

    <!-- Success/Warning Messages -->
    <?php if (isset($success_message)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: '<?= $success_message ?>',
                    confirmButtonText: 'OK'
                });
            });
        </script>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: '<?= htmlspecialchars($error) ?>',
                    confirmButtonText: 'OK'
                });
            });
        </script>
    <?php endif; ?>

    <!-- Add New User Form Section -->
    <div id="addUserSection" class="form-section">
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
            <h2 style="color: #333; margin-bottom: 1rem;">Add New Equipment User</h2>
            <form method="POST" id="addUserForm">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label>Full Name:</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Employee ID:</label>
                        <input type="text" name="employee_id" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Department:</label>
                        <input type="text" name="department" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Contact:</label>
                        <input type="text" name="contact" class="form-control" required>
                    </div>
                </div>
                <button type="submit" name="add_user" class="btn btn-success" style="margin-top: 1rem;">Add User</button>
            </form>
        </div>
    </div>

    <!-- Equipment Users List Section -->
    <div id="usersListSection" class="form-section" style="display: none;">
        <h2 style="color: #333; margin-bottom: 1rem;">Equipment Users</h2>
        <?php if (empty($equipment_users)): ?>
            <div style="text-align: center; padding: 2rem; background: #f8f9fa; border-radius: 8px;">
                <p style="color: #666;">No equipment users found.</p>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Employee ID</th>
                    <th>Department</th>
                    <th>Contact</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($equipment_users as $user): ?>
                <tr>
                    <td><?= $user['user_id'] ?></td>
                    <td><?= htmlspecialchars($user['full_name']) ?></td>
                    <td><?= htmlspecialchars($user['employee_id']) ?></td>
                    <td><?= htmlspecialchars($user['department']) ?></td>
                    <td><?= htmlspecialchars($user['contact']) ?></td>
                    <td><?= date('M j, Y g:i A', strtotime($user['created_at'])) ?></td>
                    <td>
                        <button class="btn" onclick="openEditModal(<?= $user['user_id'] ?>, '<?= htmlspecialchars($user['full_name']) ?>', '<?= htmlspecialchars($user['employee_id']) ?>', '<?= htmlspecialchars($user['department']) ?>', '<?= htmlspecialchars($user['contact']) ?>')">Edit</button>
                        <button class="btn btn-danger" onclick="confirmDelete(<?= $user['user_id'] ?>, '<?= htmlspecialchars($user['full_name']) ?>')">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <h3 style="color: #333; margin-bottom: 1rem;">Edit Equipment User</h3>
        <form method="POST" id="editForm">
            <input type="hidden" name="user_id" id="edit_user_id">
            <input type="hidden" name="edit_user" value="1">
            
            <div class="form-group">
                <label>Full Name:</label>
                <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Employee ID:</label>
                <input type="text" name="employee_id" id="edit_employee_id" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Department:</label>
                <input type="text" name="department" id="edit_department" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Contact:</label>
                <input type="text" name="contact" id="edit_contact" class="form-control" required>
            </div>
            
            <div style="display: flex; gap: 10px; margin-top: 1rem;">
                <button type="submit" class="btn btn-success">Update User</button>
                <button type="button" class="btn" onclick="closeEditModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Hidden Delete Form -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="user_id" id="delete_user_id">
    <input type="hidden" name="delete_user" value="1">
</form>

<script>
// Section toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const addUserBtn = document.getElementById('showAddUserBtn');
    const usersListBtn = document.getElementById('showUsersListBtn');
    const addUserSection = document.getElementById('addUserSection');
    const usersListSection = document.getElementById('usersListSection');
    
    // Show add user section by default
    addUserSection.style.display = 'block';
    usersListSection.style.display = 'none';
    addUserBtn.classList.add('btn-primary');
    
    // Toggle sections
    addUserBtn.addEventListener('click', function() {
        addUserSection.style.display = 'block';
        usersListSection.style.display = 'none';
        addUserBtn.classList.add('btn-primary');
        usersListBtn.classList.remove('btn-primary');
    });
    
    usersListBtn.addEventListener('click', function() {
        addUserSection.style.display = 'none';
        usersListSection.style.display = 'block';
        usersListBtn.classList.add('btn-primary');
        addUserBtn.classList.remove('btn-primary');
    });
});

// Edit Modal Functions
function openEditModal(userId, fullName, employeeId, department, contact) {
    document.getElementById('edit_user_id').value = userId;
    document.getElementById('edit_full_name').value = fullName;
    document.getElementById('edit_employee_id').value = employeeId;
    document.getElementById('edit_department').value = department;
    document.getElementById('edit_contact').value = contact;
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Delete confirmation with SweetAlert
function confirmDelete(userId, userName) {
    Swal.fire({
        title: 'Are you sure?',
        text: `You are about to delete user: ${userName}`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('delete_user_id').value = userId;
            document.getElementById('deleteForm').submit();
        }
    });
}

// Form validation with SweetAlert
document.getElementById('addUserForm').addEventListener('submit', function(e) {
    const form = e.target;
    const inputs = form.querySelectorAll('input[required]');
    let valid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            valid = false;
            input.style.borderColor = '#e74c3c';
        } else {
            input.style.borderColor = '';
        }
    });
    
    if (!valid) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Missing Information',
            text: 'Please fill in all required fields.',
            confirmButtonText: 'OK'
        });
    }
});

document.getElementById('editForm').addEventListener('submit', function(e) {
    const form = e.target;
    const inputs = form.querySelectorAll('input[required]');
    let valid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            valid = false;
            input.style.borderColor = '#e74c3c';
        } else {
            input.style.borderColor = '';
        }
    });
    
    if (!valid) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Missing Information',
            text: 'Please fill in all required fields.',
            confirmButtonText: 'OK'
        });
    }
});

// Close modal when clicking outside
window.onclick = function(event) {
    var modal = document.getElementById('editModal');
    if (event.target == modal) {
        closeEditModal();
    }
}

// Success message handling
<?php if (isset($_POST['add_user']) || isset($_POST['edit_user']) || isset($_POST['delete_user'])): ?>
    document.addEventListener('DOMContentLoaded', function() {
        // Show users list after successful operation
        document.getElementById('showUsersListBtn').click();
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
    background-color: #2563eb;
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
    width: 90%;
    max-width: 500px;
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
    font-size: 1rem;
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
</style>

<?php require "footer.php"; ?>