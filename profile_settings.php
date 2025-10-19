<?php
session_start();
require "db.php";

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION["user_id"];
$success_message = "";
$error_message = "";

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        // Update personal information (username cannot be changed)
        $full_name = trim($_POST['full_name']);
        
        // Validate inputs
        if (empty($full_name)) {
            $error_message = "Full name is required.";
        } else {
            // Update user information (only full name)
            $stmt = $pdo->prepare("UPDATE users SET full_name = ? WHERE user_id = ?");
            if ($stmt->execute([$full_name, $current_user_id])) {
                $_SESSION["full_name"] = $full_name;
                $success_message = "Profile updated successfully!";
            } else {
                $error_message = "Failed to update profile. Please try again.";
            }
        }
        
    } elseif ($action === 'change_password') {
        // Change password
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate inputs
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "New password and confirmation do not match.";
        } elseif (strlen($new_password) < 6) {
            $error_message = "New password must be at least 6 characters long.";
        } else {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
            $stmt->execute([$current_user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!password_verify($current_password, $user['password_hash'])) {
                $error_message = "Current password is incorrect.";
            } else {
                // Update password
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                if ($stmt->execute([$new_hash, $current_user_id])) {
                    $success_message = "Password changed successfully!";
                } else {
                    $error_message = "Failed to change password. Please try again.";
                }
            }
        }
        
    }
}

// Fetch current user information
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$current_user_id]);
$current_user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user activity stats
$stats = [];

// Get scan count for GATE_VERIFIER users
if ($_SESSION["role"] === "GATE_VERIFIER") {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM scan_logs WHERE scanned_by = ?");
    $stmt->execute([$current_user_id]);
    $stats['scans'] = $stmt->fetchColumn();
}

// Get equipment managed for STOCK_MANAGER users
if ($_SESSION["role"] === "STOCK_MANAGER") {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE equipment_user_id IN (SELECT user_id FROM equipment_users)");
    $stmt->execute();
    $stats['assignments'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM equipment");
    $stmt->execute();
    $stats['equipment'] = $stmt->fetchColumn();
}

// Get system stats for LOGISTICS users
if ($_SESSION["role"] === "LOGISTICS") {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users");
    $stmt->execute();
    $stats['users'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM equipment");
    $stmt->execute();
    $stats['equipment'] = $stmt->fetchColumn();
}

require "header.php";
?>

<!-- Include SweetAlert -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="dashboard-card">
    <h1 class="page-title">Profile Settings</h1>
    
    <!-- Action Buttons -->
    <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
        <button id="showProfileBtn" class="btn btn-primary">Personal Info</button>
        <button id="showPasswordBtn" class="btn">Change Password</button>
        <button id="showStatsBtn" class="btn">Activity Stats</button>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($success_message): ?>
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
    
    <?php if ($error_message): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: '<?= htmlspecialchars($error_message) ?>',
                    confirmButtonText: 'OK'
                });
            });
        </script>
    <?php endif; ?>

    <!-- Personal Information Section -->
    <div id="profileSection" class="form-section">
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
            <h2 style="color: #333; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                <span>👤</span> Personal Information
            </h2>
            
            <form method="POST" id="profileForm">
                <input type="hidden" name="action" value="update_profile">
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" class="form-control" required 
                               value="<?= htmlspecialchars($current_user['full_name']) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" readonly 
                               value="<?= htmlspecialchars($current_user['username']) ?>"
                               style="background-color: #f8f9fa;">
                        <small style="color: #666; font-size: 0.8rem;">Username cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Role</label>
                        <input type="text" class="form-control" readonly 
                               value="<?= htmlspecialchars($_SESSION['role']) ?>"
                               style="background-color: #f8f9fa;">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Account Status</label>
                        <input type="text" class="form-control" readonly 
                               value="<?= htmlspecialchars($current_user['status']) ?>"
                               style="background-color: #f8f9fa;">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Member Since</label>
                        <input type="text" class="form-control" readonly 
                               value="<?= date('M j, Y', strtotime($current_user['created_at'])) ?>"
                               style="background-color: #f8f9fa;">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success" style="margin-top: 1rem;">
                    <span>💾</span> Update Profile
                </button>
            </form>
        </div>
    </div>

    <!-- Change Password Section -->
    <div id="passwordSection" class="form-section" style="display: none;">
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
            <h2 style="color: #333; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                <span>🔒</span> Change Password
            </h2>
            
            <form method="POST" id="passwordForm">
                <input type="hidden" name="action" value="change_password">
                
                <div style="display: grid; grid-template-columns: 1fr; gap: 1rem; max-width: 400px;">
                    <div class="form-group">
                        <label class="form-label">Current Password *</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">New Password *</label>
                        <input type="password" name="new_password" class="form-control" required minlength="6">
                        <small style="color: #666; font-size: 0.8rem;">Minimum 6 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Confirm New Password *</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success" style="margin-top: 1rem;">
                    <span>🔑</span> Change Password
                </button>
            </form>
        </div>
    </div>

    <!-- Activity Stats Section -->
    <div id="statsSection" class="form-section" style="display: none;">
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
            <h2 style="color: #333; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
                <span>📊</span> Activity Statistics
            </h2>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <?php if ($_SESSION["role"] === "GATE_VERIFIER"): ?>
                    <div style="background: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        <div style="font-size: 2rem; color: #667eea; margin-bottom: 0.5rem;">🔍</div>
                        <h4 style="margin: 0 0 0.5rem 0; color: #333;">Total Scans</h4>
                        <p style="font-size: 1.5rem; font-weight: bold; color: #667eea; margin: 0;"><?= $stats['scans'] ?? 0 ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($_SESSION["role"] === "STOCK_MANAGER"): ?>
                    <div style="background: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        <div style="font-size: 2rem; color: #27ae60; margin-bottom: 0.5rem;">📦</div>
                        <h4 style="margin: 0 0 0.5rem 0; color: #333;">Equipment Managed</h4>
                        <p style="font-size: 1.5rem; font-weight: bold; color: #27ae60; margin: 0;"><?= $stats['equipment'] ?? 0 ?></p>
                    </div>
                    
                    <div style="background: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        <div style="font-size: 2rem; color: #f39c12; margin-bottom: 0.5rem;">👥</div>
                        <h4 style="margin: 0 0 0.5rem 0; color: #333;">Assignments</h4>
                        <p style="font-size: 1.5rem; font-weight: bold; color: #f39c12; margin: 0;"><?= $stats['assignments'] ?? 0 ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($_SESSION["role"] === "LOGISTICS"): ?>
                    <div style="background: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        <div style="font-size: 2rem; color: #667eea; margin-bottom: 0.5rem;">👥</div>
                        <h4 style="margin: 0 0 0.5rem 0; color: #333;">Users Managed</h4>
                        <p style="font-size: 1.5rem; font-weight: bold; color: #667eea; margin: 0;"><?= $stats['users'] ?? 0 ?></p>
                    </div>
                    
                    <div style="background: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                        <div style="font-size: 2rem; color: #27ae60; margin-bottom: 0.5rem;">📦</div>
                        <h4 style="margin: 0 0 0.5rem 0; color: #333;">Equipment Total</h4>
                        <p style="font-size: 1.5rem; font-weight: bold; color: #27ae60; margin: 0;"><?= $stats['equipment'] ?? 0 ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<script>
// Section toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const profileBtn = document.getElementById('showProfileBtn');
    const passwordBtn = document.getElementById('showPasswordBtn');
    const statsBtn = document.getElementById('showStatsBtn');
    
    const profileSection = document.getElementById('profileSection');
    const passwordSection = document.getElementById('passwordSection');
    const statsSection = document.getElementById('statsSection');
    
    // Show profile section by default
    profileSection.style.display = 'block';
    passwordSection.style.display = 'none';
    statsSection.style.display = 'none';
    profileBtn.classList.add('btn-primary');
    
    // Toggle sections
    profileBtn.addEventListener('click', function() {
        showSection(profileSection, [passwordSection, statsSection]);
        setActiveButton(profileBtn, [passwordBtn, statsBtn]);
    });
    
    passwordBtn.addEventListener('click', function() {
        showSection(passwordSection, [profileSection, statsSection]);
        setActiveButton(passwordBtn, [profileBtn, statsBtn]);
    });
    
    statsBtn.addEventListener('click', function() {
        showSection(statsSection, [profileSection, passwordSection]);
        setActiveButton(statsBtn, [profileBtn, passwordBtn]);
    });
    
    function showSection(activeSection, otherSections) {
        activeSection.style.display = 'block';
        otherSections.forEach(section => section.style.display = 'none');
    }
    
    function setActiveButton(activeBtn, otherBtns) {
        activeBtn.classList.add('btn-primary');
        otherBtns.forEach(btn => btn.classList.remove('btn-primary'));
    }
});

// Form validation with SweetAlert
document.getElementById('profileForm').addEventListener('submit', function(e) {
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
    } else {
        e.preventDefault();
        
        Swal.fire({
            title: 'Update Profile?',
            text: 'Are you sure you want to update your profile information?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Update',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    }
});

document.getElementById('passwordForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const currentPassword = this.querySelector('input[name="current_password"]').value;
    const newPassword = this.querySelector('input[name="new_password"]').value;
    const confirmPassword = this.querySelector('input[name="confirm_password"]').value;
    
    if (!currentPassword || !newPassword || !confirmPassword) {
        Swal.fire({
            icon: 'error',
            title: 'Missing Information',
            text: 'Please fill in all password fields.',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    if (newPassword !== confirmPassword) {
        Swal.fire({
            icon: 'error',
            title: 'Password Mismatch',
            text: 'New password and confirmation do not match.',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    if (newPassword.length < 6) {
        Swal.fire({
            icon: 'error',
            title: 'Password Too Short',
            text: 'New password must be at least 6 characters long.',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    Swal.fire({
        title: 'Change Password?',
        text: 'Are you sure you want to change your password?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Change',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            this.submit();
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
    background-color: #667eea;
    color: white;
}

.btn-success {
    background-color: #28a745;
    color: white;
}

.btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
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
    border-color: #667eea;
    box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.15);
}

.form-control:read-only {
    background-color: #f8f9fa;
    cursor: not-allowed;
}

small {
    display: block;
    margin-top: 0.25rem;
    color: #666;
}

/* Responsive design */
@media (max-width: 768px) {
    .dashboard-card {
        padding: 1rem;
    }
    
    .btn {
        padding: 6px 12px;
        font-size: 0.8rem;
    }
}
</style>

<?php require "footer.php"; ?>
