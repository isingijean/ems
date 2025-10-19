<?php
session_start();
require "db.php";

// Only LOGISTICS access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "LOGISTICS") {
    header("Location: login.php");
    exit();
}

// Handle actions: create, lock/unlock, reset password
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'];

    if ($action === "create") {
        $username = trim($_POST['username']);
        $full_name = trim($_POST['full_name']);
        $password = trim($_POST['password']);
        $role = $_POST['role'];
        $status = "ACTIVE";
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (username, full_name, password_hash, role, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$username, $full_name, $hash, $role, $status]);
        $success_message = "User created successfully!";

    } elseif ($action === "lock") {
        $stmt = $pdo->prepare("UPDATE users SET status = 'LOCKED' WHERE user_id = ?");
        $stmt->execute([$_POST['user_id']]);
        $success_message = "User account locked!";

    } elseif ($action === "unlock") {
        $stmt = $pdo->prepare("UPDATE users SET status = 'ACTIVE' WHERE user_id = ?");
        $stmt->execute([$_POST['user_id']]);
        $success_message = "User account unlocked!";

    } elseif ($action === "reset") {
        $new_password = "Admin@123"; // default password
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $stmt->execute([$hash, $_POST['user_id']]);
        $success_message = "Password reset to default! User will be required to change it on next login.";
    }
}

// Fetch all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

require "header.php";
?>

<!-- Include SweetAlert -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="dashboard-card">
    <h1 class="page-title">Manage Users</h1>
    
    <div style="margin-bottom: 2rem;">
        <p style="color: #666;">Create and manage system users, roles, and account status.</p>
    </div>

    <!-- Create User Section - Collapsible -->
    <div class="section-card">
        <div class="section-header" onclick="toggleSection('createUserSection')">
            <h2 style="color: #333; margin: 0; display: flex; align-items: center; gap: 10px;">
                <span>👤</span> Create New User
                <span id="createUserIcon" style="margin-left: auto; transition: transform 0.3s;">▼</span>
            </h2>
        </div>
        <div id="createUserSection" class="section-content" style="display: none;">
            <form method="POST" id="createUserForm">
                <input type="hidden" name="action" value="create">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label>Username:</label>
                        <input type="text" name="username" class="form-control" required placeholder="Enter username">
                    </div>
                    <div class="form-group">
                        <label>Full Name:</label>
                        <input type="text" name="full_name" class="form-control" required placeholder="Enter full name">
                    </div>
                    <div class="form-group">
                        <label>Password:</label>
                        <input type="text" name="password" class="form-control" required placeholder="Enter password">
                    </div>
                    <div class="form-group">
                        <label>Role:</label>
                        <select name="role" class="form-control" required>
                            <option value="">Select Role</option>
                            <option value="LOGISTICS">LOGISTICS</option>
                            <option value="STOCK_MANAGER">STOCK_MANAGER</option>
                            <option value="GATE_VERIFIER">GATE_VERIFIER</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-success" style="margin-top: 1rem;">
                    <span>✅</span> Create User
                </button>
            </form>
        </div>
    </div>

    <!-- Existing Users Section - Collapsible -->
    <div class="section-card">
        <div class="section-header" onclick="toggleSection('usersListSection')">
            <h2 style="color: #333; margin: 0; display: flex; align-items: center; gap: 10px;">
                <span>📋</span> Existing Users (<?= count($users) ?>)
                <span id="usersListIcon" style="margin-left: auto; transition: transform 0.3s;">▼</span>
            </h2>
        </div>
        <div id="usersListSection" class="section-content" style="display: none;">
            <?php if(empty($users)): ?>
                <div style="text-align: center; padding: 3rem; background: #f8f9fa; border-radius: 8px;">
                    <p style="color: #666; font-size: 1.1rem;">No users found in the system.</p>
                </div>
            <?php else: ?>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $u): ?>
                            <tr>
                                <td><?= $u['user_id'] ?></td>
                                <td><?= htmlspecialchars($u['username']) ?></td>
                                <td><?= htmlspecialchars($u['full_name']) ?></td>
                                <td>
                                    <span style="padding: 4px 8px; border-radius: 4px; 
                                        background: 
                                            <?= $u['role'] === 'LOGISTICS' ? '#667eea' : 
                                              ($u['role'] === 'STOCK_MANAGER' ? '#27ae60' : '#f39c12') ?>; 
                                        color: white; font-weight: 500;">
                                        <?= $u['role'] ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="padding: 4px 8px; border-radius: 4px; 
                                        background: <?= $u['status'] === 'ACTIVE' ? '#e8f5e8' : '#ffe6e6' ?>; 
                                        color: <?= $u['status'] === 'ACTIVE' ? '#27ae60' : '#e74c3c' ?>; 
                                        font-weight: 500;">
                                        <?= $u['status'] ?>
                                    </span>
                                </td>
                                <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <?php if ($u['status'] === 'ACTIVE'): ?>
                                            <button type="button" class="btn btn-danger" onclick="lockUser(<?= $u['user_id'] ?>, '<?= htmlspecialchars($u['username']) ?>')">
                                                🔒 Lock
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-success" onclick="unlockUser(<?= $u['user_id'] ?>, '<?= htmlspecialchars($u['username']) ?>')">
                                                🔓 Unlock
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn" onclick="resetPassword(<?= $u['user_id'] ?>, '<?= htmlspecialchars($u['username']) ?>')">
                                            🔑 Reset Password
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.section-card {
    background: white;
    border-radius: 8px;
    border: 1px solid #e0e0e0;
    margin-bottom: 1.5rem;
    overflow: hidden;
}

.section-header {
    background: #f8f9fa;
    padding: 1.5rem;
    cursor: pointer;
    border-bottom: 1px solid #e0e0e0;
    transition: background-color 0.3s;
}

.section-header:hover {
    background: #e9ecef;
}

.section-content {
    padding: 1.5rem;
    background: white;
}

/* Smooth transitions */
.section-content {
    transition: all 0.3s ease-in-out;
}

/* Rotate arrow when section is open */
.section-header.active .section-arrow {
    transform: rotate(180deg);
}
</style>

<script>
// Toggle section visibility
function toggleSection(sectionId) {
    const section = document.getElementById(sectionId);
    const icon = document.getElementById(sectionId.replace('Section', 'Icon'));
    
    if (section.style.display === 'none') {
        section.style.display = 'block';
        icon.style.transform = 'rotate(180deg)';
    } else {
        section.style.display = 'none';
        icon.style.transform = 'rotate(0deg)';
    }
}

// SweetAlert confirmations for user actions
function lockUser(userId, username) {
    Swal.fire({
        title: 'Lock User Account?',
        html: `Are you sure you want to lock <strong>${username}</strong>?<br>They will not be able to login until unlocked.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#667eea',
        confirmButtonText: 'Yes, Lock Account!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            submitForm('lock', userId);
        }
    });
}

function unlockUser(userId, username) {
    Swal.fire({
        title: 'Unlock User Account?',
        html: `Are you sure you want to unlock <strong>${username}</strong>?<br>They will be able to login again.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#27ae60',
        cancelButtonColor: '#667eea',
        confirmButtonText: 'Yes, Unlock Account!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            submitForm('unlock', userId);
        }
    });
}

function resetPassword(userId, username) {
    Swal.fire({
        title: 'Reset Password?',
        html: `Reset password for <strong>${username}</strong> to default?<br>New password will be: <code>Admin@123</code>`,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#f39c12',
        cancelButtonColor: '#667eea',
        confirmButtonText: 'Yes, Reset Password!',
        cancelButtonText: 'Cancel',
        input: 'text',
        inputLabel: 'Confirm username',
        inputPlaceholder: 'Type the username to confirm',
        inputValidator: (value) => {
            if (value !== username) {
                return 'Username does not match!';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            submitForm('reset', userId);
        }
    });
}

// Submit form via AJAX
function submitForm(action, userId) {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('user_id', userId);

    fetch('manage_users.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        let message = '';
        let icon = 'success';
        
        switch(action) {
            case 'lock':
                message = 'User account locked successfully!';
                icon = 'success';
                break;
            case 'unlock':
                message = 'User account unlocked successfully!';
                icon = 'success';
                break;
            case 'reset':
                message = 'Password reset to default (Admin@123)!';
                icon = 'info';
                break;
        }

        Swal.fire({
            title: 'Success!',
            text: message,
            icon: icon,
            confirmButtonColor: '#667eea'
        }).then(() => {
            location.reload(); // Reload to see changes
        });
    })
    .catch(error => {
        Swal.fire({
            title: 'Error!',
            text: 'An error occurred. Please try again.',
            icon: 'error',
            confirmButtonColor: '#e74c3c'
        });
        console.error('Error:', error);
    });
}

// Enhanced form submission with SweetAlert
document.getElementById('createUserForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const username = formData.get('username');
    const role = formData.get('role');

    Swal.fire({
        title: 'Create New User?',
        html: `Create user <strong>${username}</strong> as <strong>${role}</strong>?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#27ae60',
        cancelButtonColor: '#667eea',
        confirmButtonText: 'Yes, Create User!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Submit the form
            this.submit();
        }
    });
});

// Auto-open sections if there's a success message
<?php if (isset($success_message)): ?>
document.addEventListener('DOMContentLoaded', function() {
    // Show success message
    Swal.fire({
        title: 'Success!',
        text: '<?= $success_message ?>',
        icon: 'success',
        confirmButtonColor: '#667eea'
    });
    
    // Open users list section to see changes
    toggleSection('usersListSection');
});
<?php endif; ?>

// Auto-open create user section on page load if no users exist
document.addEventListener('DOMContentLoaded', function() {
    <?php if (empty($users)): ?>
        toggleSection('createUserSection');
    <?php else: ?>
        toggleSection('usersListSection');
    <?php endif; ?>
});
</script>

<?php require "footer.php"; ?>