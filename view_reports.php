<?php
session_start();
require "db.php";

// Allow GATE_VERIFIER, STOCK_MANAGER, or LOGISTICS access
if (!isset($_SESSION["user_id"]) || !in_array($_SESSION["role"], ["GATE_VERIFIER", "STOCK_MANAGER", "LOGISTICS"])) {
    header("Location: login.php");
    exit();
}

$user_role = $_SESSION["role"];
$user_id = $_SESSION["user_id"];

// Optional filters
$filter_gate = $_GET['gate_id'] ?? '';
$filter_decision = $_GET['decision'] ?? '';
$filter_date = $_GET['date'] ?? '';
$filter_user = $_GET['user_id'] ?? '';

// Build query based on user role
$query = "
    SELECT s.log_id, e.name AS equipment_name, s.tag_id, s.scanned_at, s.decision, 
           s.scanned_by, s.gate_id,
           g.gate_name, g.gate_location,
           u.username, u.full_name as scanned_by_name,
           eu.full_name as assigned_user_name,
           a.assigned_date, a.return_date
    FROM scan_logs s
    LEFT JOIN equipment e ON s.equipment_id = e.equipment_id
    LEFT JOIN gates g ON s.gate_id = g.gate_id
    LEFT JOIN users u ON s.scanned_by = u.user_id
    LEFT JOIN assignments a ON (e.equipment_id = a.equipment_id AND a.return_date IS NULL)
    LEFT JOIN equipment_users eu ON a.equipment_user_id = eu.user_id
    WHERE 1=1
";

$params = [];

// Role-based filtering
if ($user_role === "GATE_VERIFIER") {
    // GATE_VERIFIER can only see their own scans
    $query .= " AND s.scanned_by = ?";
    $params[] = $user_id;
} else {
    // LOGISTICS and STOCK_MANAGER can see all scans
    // Additional filters can be applied
}

// Apply additional filters
if ($filter_gate) {
    $query .= " AND s.gate_id = ?";
    $params[] = $filter_gate;
}
if ($filter_decision) {
    $query .= " AND s.decision = ?";
    $params[] = $filter_decision;
}
if ($filter_date) {
    $query .= " AND DATE(s.scanned_at) = ?";
    $params[] = $filter_date;
}
if ($filter_user && in_array($user_role, ["LOGISTICS", "STOCK_MANAGER"])) {
    $query .= " AND s.scanned_by = ?";
    $params[] = $filter_user;
}

$query .= " ORDER BY s.scanned_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch gate locations for filter dropdown
try {
    $gate_locations = $pdo->query("SELECT gate_id, gate_name FROM gates WHERE is_active = 'YES' ORDER BY gate_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $gate_locations = [];
}

// Fetch users for filter dropdown (only for LOGISTICS and STOCK_MANAGER)
$users = [];
if (in_array($user_role, ["LOGISTICS", "STOCK_MANAGER"])) {
    try {
        $users = $pdo->query("
            SELECT u.user_id, u.username, u.full_name 
            FROM users u 
            WHERE u.role = 'GATE_VERIFIER' 
            ORDER BY u.full_name
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $users = [];
    }
}

// Get summary statistics
$total_scans = count($logs);
$allowed_scans = 0;
$denied_scans = 0;

foreach ($logs as $log) {
    if ($log['decision'] === 'ALLOWED') {
        $allowed_scans++;
    } else {
        $denied_scans++;
    }
}

require "header.php";
?>

<!-- Include SweetAlert -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="dashboard-card">
    <h1 class="page-title">Scan Reports & Analytics</h1>
    
    <!-- Role-based information -->
    <div style="background: #e8f5e8; border: 2px solid #4caf50; border-radius: 12px; padding: 15px; margin-bottom: 20px;">
        <h3 style="color: #2e7d32; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
            <span>👤</span> Report Access Level
        </h3>
        <?php if ($user_role === "GATE_VERIFIER"): ?>
            <p style="color: #2e7d32; margin: 0;">
                <strong>Your Scans Only:</strong> You can view only the scans you performed. 
                This includes equipment details, gate location, and scan decisions.
            </p>
        <?php else: ?>
            <p style="color: #2e7d32; margin: 0;">
                <strong>Full System Access:</strong> You can view all scans from all users. 
                This includes comprehensive information about who scanned what, when, and where.
            </p>
        <?php endif; ?>
    </div>
    
    <!-- Action Buttons -->
    <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
        <button id="showFiltersBtn" class="btn btn-primary">Filter Reports</button>
        <button id="showAnalyticsBtn" class="btn">View Analytics</button>
        <button id="showLogsBtn" class="btn">View Scan Logs</button>
    </div>

    <!-- Filters Section -->
    <div id="filtersSection" class="form-section">
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
            <h3 style="color: #333; margin-bottom: 1rem;">Filter Reports</h3>
            <form method="GET" id="filterForm" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; align-items: end;">
                <div class="form-group">
                    <label>Gate Location:</label>
                    <select name="gate_id" class="form-control">
                        <option value="">All Gates</option>
                        <?php foreach($gate_locations as $gate): ?>
                            <option value="<?= $gate['gate_id'] ?>" <?= $filter_gate == $gate['gate_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($gate['gate_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (in_array($user_role, ["LOGISTICS", "STOCK_MANAGER"])): ?>
                <div class="form-group">
                    <label>Scanned By:</label>
                    <select name="user_id" class="form-control">
                        <option value="">All Users</option>
                        <?php foreach($users as $user): ?>
                            <option value="<?= $user['user_id'] ?>" <?= $filter_user == $user['user_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['username']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Decision:</label>
                    <select name="decision" class="form-control">
                        <option value="">All Decisions</option>
                        <option value="ALLOWED" <?= $filter_decision == 'ALLOWED' ? 'selected' : '' ?>>ALLOWED</option>
                        <option value="DENIED" <?= $filter_decision == 'DENIED' ? 'selected' : '' ?>>DENIED</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Date:</label>
                    <input type="date" name="date" value="<?= $filter_date ?>" class="form-control">
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-success" style="width: 100%;">Apply Filters</button>
                </div>
                
                <?php if ($filter_user || $filter_decision || $filter_date): ?>
                <div class="form-group">
                    <a href="view_reports.php" class="btn btn-danger" style="width: 100%;">Clear Filters</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Analytics Section -->
    <div id="analyticsSection" class="form-section" style="display: none;">
        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
            <h3 style="color: #333; margin-bottom: 1rem;">Scan Analytics</h3>
            
            <!-- Summary Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div style="background: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div style="font-size: 2rem; color: #667eea; margin-bottom: 0.5rem;">📊</div>
                    <h4 style="margin: 0 0 0.5rem 0; color: #333;">Total Scans</h4>
                    <p style="font-size: 1.5rem; font-weight: bold; color: #667eea; margin: 0;"><?= $total_scans ?></p>
                </div>
                
                <div style="background: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div style="font-size: 2rem; color: #27ae60; margin-bottom: 0.5rem;">✅</div>
                    <h4 style="margin: 0 0 0.5rem 0; color: #333;">Allowed</h4>
                    <p style="font-size: 1.5rem; font-weight: bold; color: #27ae60; margin: 0;"><?= $allowed_scans ?></p>
                </div>
                
                <div style="background: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div style="font-size: 2rem; color: #e74c3c; margin-bottom: 0.5rem;">❌</div>
                    <h4 style="margin: 0 0 0.5rem 0; color: #333;">Denied</h4>
                    <p style="font-size: 1.5rem; font-weight: bold; color: #e74c3c; margin: 0;"><?= $denied_scans ?></p>
                </div>
                
                <div style="background: white; padding: 1.5rem; border-radius: 8px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div style="font-size: 2rem; color: #f39c12; margin-bottom: 0.5rem;">📈</div>
                    <h4 style="margin: 0 0 0.5rem 0; color: #333;">Success Rate</h4>
                    <p style="font-size: 1.5rem; font-weight: bold; color: #f39c12; margin: 0;">
                        <?= $total_scans > 0 ? round(($allowed_scans / $total_scans) * 100, 1) : 0 ?>%
                    </p>
                </div>
            </div>

            <!-- Quick Stats -->
            <div style="background: white; padding: 1.5rem; border-radius: 8px;">
                <h4 style="color: #333; margin-bottom: 1rem;">Quick Statistics</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                    <div>
                        <p style="margin: 0.5rem 0;"><strong>Allowed Rate:</strong> <?= $allowed_scans ?> / <?= $total_scans ?></p>
                        <p style="margin: 0.5rem 0;"><strong>Denied Rate:</strong> <?= $denied_scans ?> / <?= $total_scans ?></p>
                    </div>
                    <div>
                        <p style="margin: 0.5rem 0;"><strong>Filters Applied:</strong> 
                            <?= ($filter_user || $filter_decision || $filter_date) ? 'Yes' : 'No' ?>
                        </p>
                        <p style="margin: 0.5rem 0;"><strong>Date Range:</strong> 
                            <?= $filter_date ?: 'All dates' ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scan Logs Section -->
    <div id="logsSection" class="form-section" style="display: none;">
        <!-- Results Summary -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <div>
                <strong>Total Records: <?= count($logs) ?></strong>
            </div>
            <div>
                <?php if ($filter_user || $filter_decision || $filter_date): ?>
                    <span style="color: #666; font-size: 0.9rem;">Filters applied</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Scan Logs Table -->
        <?php if(empty($logs)): ?>
            <div style="text-align: center; padding: 3rem; background: #f8f9fa; border-radius: 8px;">
                <p style="color: #666; font-size: 1.1rem;">No scan records found.</p>
                <?php if ($filter_user || $filter_decision || $filter_date): ?>
                    <p style="color: #999; margin-top: 0.5rem;">Try adjusting your filters</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Log ID</th>
                        <th>Equipment</th>
                        <th>Tag ID</th>
                        <th>Scanned At</th>
                        <th>Decision</th>
                        <th>Gate Location</th>
                        <?php if (in_array($user_role, ["LOGISTICS", "STOCK_MANAGER"])): ?>
                        <th>Scanned By</th>
                        <th>Assigned To</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($logs as $log): ?>
                    <tr>
                        <td><?= $log['log_id'] ?></td>
                        <td><?= htmlspecialchars($log['equipment_name'] ?? 'Unknown') ?></td>
                        <td>
                            <code style="background: #f8f9fa; padding: 2px 6px; border-radius: 4px; font-family: monospace;">
                                <?= htmlspecialchars($log['tag_id']) ?>
                            </code>
                        </td>
                        <td><?= date('M j, Y g:i A', strtotime($log['scanned_at'])) ?></td>
                        <td>
                            <span class="decision-badge decision-<?= strtolower($log['decision']) ?>">
                                <?= $log['decision'] ?>
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 500;"><?= htmlspecialchars($log['gate_name'] ?? 'Unknown Gate') ?></div>
                            <div style="font-size: 0.9rem; color: #666;"><?= htmlspecialchars($log['gate_location'] ?? 'Unknown Location') ?></div>
                        </td>
                        <?php if (in_array($user_role, ["LOGISTICS", "STOCK_MANAGER"])): ?>
                        <td>
                            <div style="font-weight: 500;"><?= htmlspecialchars($log['scanned_by_name'] ?? 'Unknown User') ?></div>
                            <div style="font-size: 0.9rem; color: #666;">@<?= htmlspecialchars($log['username'] ?? 'unknown') ?></div>
                        </td>
                        <td>
                            <?php if ($log['assigned_user_name']): ?>
                                <div style="font-weight: 500; color: #27ae60;"><?= htmlspecialchars($log['assigned_user_name']) ?></div>
                                <div style="font-size: 0.9rem; color: #666;">
                                    Since: <?= date('M j, Y', strtotime($log['assigned_date'])) ?>
                                </div>
                            <?php else: ?>
                                <span style="color: #e74c3c; font-style: italic;">Not Assigned</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Summary -->
        <?php if(!empty($logs)): ?>
        <div style="margin-top: 2rem; text-align: center;">
            <p style="color: #666; font-size: 0.9rem;">
                Showing <?= count($logs) ?> scan record<?= count($logs) !== 1 ? 's' : '' ?>
                <?php if ($filter_user || $filter_decision || $filter_date): ?>
                    with current filters
                <?php endif; ?>
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Section toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const filtersBtn = document.getElementById('showFiltersBtn');
    const analyticsBtn = document.getElementById('showAnalyticsBtn');
    const logsBtn = document.getElementById('showLogsBtn');
    const filtersSection = document.getElementById('filtersSection');
    const analyticsSection = document.getElementById('analyticsSection');
    const logsSection = document.getElementById('logsSection');
    
    // Show filters section by default
    filtersSection.style.display = 'block';
    analyticsSection.style.display = 'none';
    logsSection.style.display = 'none';
    filtersBtn.classList.add('btn-primary');
    
    // Toggle sections
    filtersBtn.addEventListener('click', function() {
        filtersSection.style.display = 'block';
        analyticsSection.style.display = 'none';
        logsSection.style.display = 'none';
        setActiveButton(filtersBtn, [analyticsBtn, logsBtn]);
    });
    
    analyticsBtn.addEventListener('click', function() {
        filtersSection.style.display = 'none';
        analyticsSection.style.display = 'block';
        logsSection.style.display = 'none';
        setActiveButton(analyticsBtn, [filtersBtn, logsBtn]);
    });
    
    logsBtn.addEventListener('click', function() {
        filtersSection.style.display = 'none';
        analyticsSection.style.display = 'none';
        logsSection.style.display = 'block';
        setActiveButton(logsBtn, [filtersBtn, analyticsBtn]);
    });
    
    function setActiveButton(activeBtn, otherBtns) {
        activeBtn.classList.add('btn-primary');
        otherBtns.forEach(btn => btn.classList.remove('btn-primary'));
    }
    
    // Show success message if filters were applied
    <?php if ($filter_user || $filter_decision || $filter_date): ?>
        Swal.fire({
            icon: 'success',
            title: 'Filters Applied!',
            text: 'Your filters have been applied successfully.',
            timer: 2000,
            showConfirmButton: false
        });
        
        // Auto-show logs section when filters are applied
        setTimeout(() => {
            logsBtn.click();
        }, 500);
    <?php endif; ?>
});

// Form validation with SweetAlert
document.getElementById('filterForm').addEventListener('submit', function(e) {
    const dateInput = this.querySelector('input[name="date"]');
    if (dateInput.value) {
        const selectedDate = new Date(dateInput.value);
        const today = new Date();
        
        if (selectedDate > today) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Invalid Date',
                text: 'Cannot filter for future dates.',
                confirmButtonText: 'OK'
            });
            dateInput.focus();
        }
    }
});

// Initialize with some interactive features
document.addEventListener('DOMContentLoaded', function() {
    // Add some visual feedback for the current user role
    const userRole = '<?= $_SESSION["role"] ?>';
    const pageTitle = document.querySelector('.page-title');
    
    if (pageTitle) {
        pageTitle.innerHTML += ` <span style="font-size: 0.8rem; color: #667eea; background: #f0f4ff; padding: 2px 8px; border-radius: 12px; margin-left: 10px;">${userRole}</span>`;
    }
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

.btn-danger {
    background-color: #dc3545;
    color: white;
}

.btn:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

.decision-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: 500;
    font-size: 0.8rem;
}

.decision-allowed {
    background: #e8f5e8;
    color: #27ae60;
}

.decision-denied {
    background: #ffe6e6;
    color: #e74c3c;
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
    box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.1);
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

/* Responsive design */
@media (max-width: 768px) {
    .dashboard-card {
        padding: 1rem;
    }
    
    table {
        font-size: 0.8rem;
    }
    
    .btn {
        padding: 6px 12px;
        font-size: 0.8rem;
    }
}
</style>

<?php require "footer.php"; ?>