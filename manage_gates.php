<?php
session_start();
require "db.php";

// Only LOGISTICS access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "LOGISTICS") {
    header("Location: login.php");
    exit();
}

$current_user = $_SESSION['user_id'];
$error_message = "";
$success_message = "";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_gate') {
        $gate_name = trim($_POST['gate_name']);
        $gate_location = trim($_POST['gate_location']);
        $gate_code = trim($_POST['gate_code']);
        
        if (empty($gate_name) || empty($gate_location) || empty($gate_code)) {
            $error_message = "All fields are required.";
        } else {
            // Check if gate code already exists
            $check = $pdo->prepare("SELECT * FROM gates WHERE gate_code = ?");
            $check->execute([$gate_code]);
            if ($check->rowCount() > 0) {
                $error_message = "Gate code already exists.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO gates (gate_name, gate_location, gate_code) VALUES (?, ?, ?)");
                if ($stmt->execute([$gate_name, $gate_location, $gate_code])) {
                    $success_message = "Gate created successfully!";
                } else {
                    $error_message = "Failed to create gate.";
                }
            }
        }
    } elseif ($action === 'update_gate') {
        $gate_id = $_POST['gate_id'];
        $gate_name = trim($_POST['gate_name']);
        $gate_location = trim($_POST['gate_location']);
        $gate_code = trim($_POST['gate_code']);
        $is_active = $_POST['is_active'] ?? 'YES';
        
        if (empty($gate_name) || empty($gate_location) || empty($gate_code)) {
            $error_message = "All fields are required.";
        } else {
            // Check if gate code already exists (excluding current gate)
            $check = $pdo->prepare("SELECT * FROM gates WHERE gate_code = ? AND gate_id != ?");
            $check->execute([$gate_code, $gate_id]);
            if ($check->rowCount() > 0) {
                $error_message = "Gate code already exists.";
            } else {
                $stmt = $pdo->prepare("UPDATE gates SET gate_name = ?, gate_location = ?, gate_code = ?, is_active = ? WHERE gate_id = ?");
                if ($stmt->execute([$gate_name, $gate_location, $gate_code, $is_active, $gate_id])) {
                    $success_message = "Gate updated successfully!";
                } else {
                    $error_message = "Failed to update gate.";
                }
            }
        }
    } elseif ($action === 'delete_gate') {
        $gate_id = $_POST['gate_id'];
        
        // Check if gate has active assignments
        $check = $pdo->prepare("SELECT COUNT(*) as count FROM gate_assignments WHERE gate_id = ? AND is_active = 'YES'");
        $check->execute([$gate_id]);
        $result = $check->fetch();
        
        if ($result['count'] > 0) {
            $error_message = "Cannot delete gate with active assignments.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM gates WHERE gate_id = ?");
            if ($stmt->execute([$gate_id])) {
                $success_message = "Gate deleted successfully!";
            } else {
                $error_message = "Failed to delete gate.";
            }
        }
    }
}

// Fetch all gates
$gates = $pdo->query("SELECT * FROM gates ORDER BY gate_name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch gate assignments
$assignments = $pdo->query("
    SELECT ga.*, g.gate_name, g.gate_location, u.full_name, u.username
    FROM gate_assignments ga
    JOIN gates g ON ga.gate_id = g.gate_id
    JOIN users u ON ga.user_id = u.user_id
    WHERE ga.is_active = 'YES'
    ORDER BY ga.assigned_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

require "header.php";
?>

<div class="dashboard-card">
    <h2 style="color: #333; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
        <span>🚪</span> Gate Management
    </h2>

    <?php if ($error_message): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <!-- Create/Edit Gate Form -->
    <div id="gateFormSection" class="form-section">
        <h3 style="color: #333; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 2px solid #2563eb;">
            <span>➕</span> Add New Gate
        </h3>
        
        <form method="POST" id="gateForm">
            <input type="hidden" name="action" value="create_gate">
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Gate Name *</label>
                    <input type="text" name="gate_name" class="form-control" required 
                           placeholder="e.g., Main Entrance">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Gate Location *</label>
                    <input type="text" name="gate_location" class="form-control" required 
                           placeholder="e.g., Building A - Main Entrance">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Gate Code *</label>
                    <input type="text" name="gate_code" class="form-control" required 
                           placeholder="e.g., GATE_001">
                </div>
            </div>
            
            <button type="submit" class="btn btn-success" style="margin-top: 1rem;">
                <span>➕</span> Create Gate
            </button>
        </form>
    </div>

    <!-- Gates List -->
    <div style="margin-top: 2rem;">
        <h3 style="color: #333; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 2px solid #2563eb;">
            <span>📋</span> All Gates
        </h3>
        
        <?php if (empty($gates)): ?>
            <div style="text-align: center; padding: 3rem; background: #f8f9fa; border-radius: 8px;">
                <p style="color: #666; font-size: 1.1rem;">No gates found.</p>
                <p style="color: #999; margin-top: 0.5rem;">Create your first gate using the form above.</p>
            </div>
        <?php else: ?>
            <div style="display: grid; gap: 1rem;">
                <?php foreach ($gates as $gate): ?>
                    <div style="background: white; border: 2px solid #e0e0e0; border-radius: 12px; padding: 1.5rem;">
                        <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 1rem;">
                            <div style="flex: 1;">
                                <h4 style="color: #333; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 8px;">
                                    <span>🚪</span> <?= htmlspecialchars($gate['gate_name']) ?>
                                    <span style="font-size: 0.8rem; padding: 2px 6px; border-radius: 4px; 
                                          background: <?= $gate['is_active'] === 'YES' ? '#e8f5e8' : '#ffebee' ?>; 
                                          color: <?= $gate['is_active'] === 'YES' ? '#27ae60' : '#e74c3c' ?>;">
                                        <?= $gate['is_active'] === 'YES' ? 'Active' : 'Inactive' ?>
                                    </span>
                                </h4>
                                <p style="color: #666; margin-bottom: 0.5rem;">
                                    <strong>Location:</strong> <?= htmlspecialchars($gate['gate_location']) ?>
                                </p>
                                <p style="color: #666; margin-bottom: 0.5rem;">
                                    <strong>Code:</strong> 
                                    <code style="background: #f8f9fa; padding: 2px 6px; border-radius: 4px; font-family: monospace;">
                                        <?= htmlspecialchars($gate['gate_code']) ?>
                                    </code>
                                </p>
                                <p style="color: #999; font-size: 0.9rem;">
                                    <strong>Created:</strong> <?= date('M j, Y g:i A', strtotime($gate['created_at'])) ?>
                                </p>
                            </div>
                            
                            <div style="display: flex; gap: 0.5rem;">
                                <button onclick="editGate(<?= htmlspecialchars(json_encode($gate)) ?>)" 
                                        class="btn" style="padding: 8px 12px; font-size: 0.9rem; background: #2196f3;">
                                    <span>✏️</span> Edit
                                </button>
                                <button onclick="deleteGate(<?= $gate['gate_id'] ?>, '<?= htmlspecialchars($gate['gate_name']) ?>')" 
                                        class="btn" style="padding: 8px 12px; font-size: 0.9rem; background: #e74c3c;">
                                    <span>🗑️</span> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Gate Assignments -->
    <div style="margin-top: 2rem;">
        <h3 style="color: #333; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 2px solid #2563eb;">
            <span>👥</span> Current Gate Assignments
        </h3>
        
        <?php if (empty($assignments)): ?>
            <div style="text-align: center; padding: 2rem; background: #f8f9fa; border-radius: 8px;">
                <p style="color: #666;">No active gate assignments.</p>
            </div>
        <?php else: ?>
            <div style="display: grid; gap: 1rem;">
                <?php foreach ($assignments as $assignment): ?>
                    <div style="background: #e3f2fd; border: 2px solid #2196f3; border-radius: 8px; padding: 1rem;">
                        <div style="display: flex; justify-content: between; align-items: center;">
                            <div>
                                <strong><?= htmlspecialchars($assignment['full_name']) ?></strong>
                                <span style="color: #666;">(<?= htmlspecialchars($assignment['username']) ?>)</span>
                                <br>
                                <span style="color: #1976d2; font-weight: bold;"><?= htmlspecialchars($assignment['gate_name']) ?></span>
                                <br>
                                <small style="color: #666;">Assigned: <?= date('M j, Y g:i A', strtotime($assignment['assigned_at'])) ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Gate Modal -->
<div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 12px; padding: 2rem; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto;">
        <h3 style="color: #333; margin-bottom: 1.5rem;">Edit Gate</h3>
        
        <form method="POST" id="editForm">
            <input type="hidden" name="action" value="update_gate">
            <input type="hidden" name="gate_id" id="edit_gate_id">
            
            <div class="form-group">
                <label class="form-label">Gate Name *</label>
                <input type="text" name="gate_name" id="edit_gate_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Gate Location *</label>
                <input type="text" name="gate_location" id="edit_gate_location" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Gate Code *</label>
                <input type="text" name="gate_code" id="edit_gate_code" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="is_active" id="edit_is_active" class="form-control">
                    <option value="YES">Active</option>
                    <option value="NO">Inactive</option>
                </select>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-success">
                    <span>💾</span> Update Gate
                </button>
                <button type="button" onclick="closeEditModal()" class="btn" style="background: #6c757d;">
                    <span>❌</span> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editGate(gate) {
    document.getElementById('edit_gate_id').value = gate.gate_id;
    document.getElementById('edit_gate_name').value = gate.gate_name;
    document.getElementById('edit_gate_location').value = gate.gate_location;
    document.getElementById('edit_gate_code').value = gate.gate_code;
    document.getElementById('edit_is_active').value = gate.is_active;
    document.getElementById('editModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

function deleteGate(gateId, gateName) {
    if (confirm(`Are you sure you want to delete gate "${gateName}"? This action cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_gate">
            <input type="hidden" name="gate_id" value="${gateId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Close modal when clicking outside
document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeEditModal();
    }
});
</script>

<?php require "footer.php"; ?>
