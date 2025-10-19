<?php
session_start();
require "db.php";

// Only LOGISTICS access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "LOGISTICS") {
    header("Location: login.php");
    exit();
}

$current_user = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'], $_POST['serial'], $_POST['category'], $_POST['tag_id'])) {
    $tag_id = $_POST['tag_id'];
    $name = $_POST['name'];
    $serial = $_POST['serial'];
    $category = $_POST['category'] ?: null;
    $gate_id = $_POST['gate_id'] ?: null;
    $registered_by = $current_user;

    // Prevent duplicate tag
    $check = $pdo->prepare("SELECT * FROM equipment WHERE tag_id=?");
    $check->execute([$tag_id]);
    if ($check->rowCount() > 0) {
        $row = $check->fetch(PDO::FETCH_ASSOC);
        $duplicate_error = true;
        $duplicate_data = $row;
    } else {
        // Insert new equipment
        $stmt = $pdo->prepare("INSERT INTO equipment (name, serial_number, tag_id, category, gate_id, status, registered_by, registered_at) 
                               VALUES (?, ?, ?, ?, ?, 'WORKING', ?, NOW())");
        $stmt->execute([$name, $serial, $tag_id, $category, $gate_id, $registered_by]);
        $success = true;
    }
}

// Fetch categories for dropdown (assuming categories table exists)
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // If categories table doesn't exist, create a default list
    $categories = [
        ['id' => 'electronic', 'name' => 'Electronic'],
        ['id' => 'plastic', 'name' => 'Plastic'],
        ['id' => 'metal', 'name' => 'Metal'],
        ['id' => 'glass', 'name' => 'Glass'],
        ['id' => 'other', 'name' => 'Other']
    ];
}

// Fetch available gates
try {
    $gates = $pdo->query("SELECT * FROM gates WHERE is_active = 'YES' ORDER BY gate_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $gates = [];
}

// Fetch all equipment for the table
$equipment_list = $pdo->query("SELECT e.*, u.username AS registered_by_name, g.gate_name, g.gate_location
                               FROM equipment e 
                               LEFT JOIN users u ON e.registered_by = u.user_id 
                               LEFT JOIN gates g ON e.gate_id = g.gate_id
                               ORDER BY e.registered_at DESC")->fetchAll(PDO::FETCH_ASSOC);

require "header.php";
?>

<div class="dashboard-card">
    <h1 class="page-title">Register Equipment</h1>
    
    <div style="margin-bottom: 2rem;">
        <p style="color: #666;">Scan RFID tag and fill equipment details to register new equipment.</p>
    </div>

    <!-- Success/Warning Messages -->
    <?php if (isset($success) && $success): ?>
        <div class="alert alert-success">
            <h3 style="margin: 0 0 10px 0;">✅ Equipment Registered Successfully!</h3>
            <div style="background: white; padding: 1rem; border-radius: 6px; margin: 1rem 0;">
                <p><strong>Name:</strong> <?= htmlspecialchars($_POST['name']) ?></p>
                <p><strong>Serial:</strong> <?= htmlspecialchars($_POST['serial']) ?></p>
                <p><strong>Tag:</strong> <?= htmlspecialchars($_POST['tag_id']) ?></p>
            </div>
        </div>
    <?php elseif (isset($duplicate_error) && $duplicate_error): ?>
        <div class="alert alert-error">
            <h3 style="margin: 0 0 10px 0;">⚠️ Tag Already Registered</h3>
            <p>This RFID tag is already associated with existing equipment.</p>
            <div style="background: white; padding: 1rem; border-radius: 6px; margin: 1rem 0;">
                <p><strong>Equipment:</strong> <?= htmlspecialchars($duplicate_data['name']) ?></p>
                <p><strong>Serial:</strong> <?= htmlspecialchars($duplicate_data['serial_number']) ?></p>
                <p><strong>Tag:</strong> <?= htmlspecialchars($duplicate_data['tag_id']) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- RFID Scanner Section -->
    <div style="background: #f8f9fa; border: 2px dashed #dee2e6; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem; text-align: center;">
        <div style="font-size: 2.5rem; margin-bottom: 1rem;">📱</div>
        <div style="color: #666; font-size: 0.9rem; margin-bottom: 1rem;">Ready to scan RFID tag...</div>
        <div style="font-weight: 600; color: #667eea; font-size: 1.1rem;" id="scannerStatus">Waiting for tag scan</div>
        <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #666;">
            Scanner Status: <span id="connectionStatus" style="color: #27ae60;">Connected</span>
        </div>
    </div>

    <!-- Registration Form -->
    <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 3rem;">
        <h2 style="color: #333; margin-bottom: 1.5rem;">Register New Equipment</h2>
        <form method="POST" id="registrationForm">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">RFID Tag UID:</label>
                    <input type="text" name="tag_id" id="tag_id_input" class="form-control" readonly 
                           placeholder="Tag will auto-populate when scanned"
                           style="background-color: #fff9c4; transition: all 0.3s ease;">
                    <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                        <button type="button" class="btn" onclick="clearTag()" style="padding: 5px 10px; font-size: 0.8rem;">Clear</button>
                        <button type="button" class="btn" onclick="testScan()" style="padding: 5px 10px; font-size: 0.8rem; background: #f39c12;">Test Scan</button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Equipment Name:</label>
                    <input type="text" name="name" class="form-control" required placeholder="Enter equipment name">
                </div>

                <div class="form-group">
                    <label class="form-label">Serial Number:</label>
                    <input type="text" name="serial" class="form-control" required placeholder="Enter serial number">
                </div>

                <div class="form-group">
                    <label class="form-label">Category:</label>
                    <select name="category" class="form-control" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= htmlspecialchars(is_array($cat) ? $cat['id'] : $cat) ?>">
                                <?= htmlspecialchars(is_array($cat) ? $cat['name'] : $cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Gate Assignment:</label>
                    <select name="gate_id" class="form-control">
                        <option value="">-- Select Gate (Optional) --</option>
                        <?php foreach($gates as $gate): ?>
                            <option value="<?= htmlspecialchars($gate['gate_id']) ?>">
                                <?= htmlspecialchars($gate['gate_name']) ?> - <?= htmlspecialchars($gate['gate_location']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color: #666; font-size: 0.8rem;">Assign this equipment to a specific gate for tracking</small>
                </div>
            </div>
            <button type="submit" class="btn btn-success" style="margin-top: 1rem; width: 100%;">Register Equipment</button>
        </form>
    </div>

    <!-- Equipment Inventory -->
    <div>
        <h2 style="color: #333; margin-bottom: 1.5rem;">Equipment Inventory</h2>
        <?php if(empty($equipment_list)): ?>
            <div style="text-align: center; padding: 3rem; background: #f8f9fa; border-radius: 8px;">
                <p style="color: #666; font-size: 1.1rem;">No equipment registered in the system.</p>
                <p style="color: #999; margin-top: 0.5rem;">Use the form above to register new equipment.</p>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Serial Number</th>
                    <th>Tag ID</th>
                    <th>Category</th>
                    <th>Gate Assignment</th>
                    <th>Status</th>
                    <th>Registered By</th>
                    <th>Registered At</th>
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
                            <?php if ($eq['gate_name']): ?>
                                <span style="background: #e3f2fd; color: #1976d2; padding: 4px 8px; border-radius: 4px; font-weight: bold;">
                                    <?= htmlspecialchars($eq['gate_name']) ?>
                                </span>
                                <br><small style="color: #666;"><?= htmlspecialchars($eq['gate_location']) ?></small>
                            <?php else: ?>
                                <span style="color: #999; font-style: italic;">Not Assigned</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="padding: 4px 8px; border-radius: 4px; 
                                background: 
                                    <?= $eq['status'] === 'WORKING' ? '#e8f5e8' : 
                                      ($eq['status'] === 'ASSIGNED' ? '#e3f2fd' : 
                                      ($eq['status'] === 'DAMAGED' ? '#ffebee' : '#f5f5f5')) ?>; 
                                color: 
                                    <?= $eq['status'] === 'WORKING' ? '#27ae60' : 
                                      ($eq['status'] === 'ASSIGNED' ? '#1976d2' : 
                                      ($eq['status'] === 'DAMAGED' ? '#e74c3c' : '#666')) ?>; 
                                font-weight: 500;">
                                <?= $eq['status'] ?: 'WORKING' ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($eq['registered_by_name']) ?></td>
                        <td><?= date('M j, Y g:i A', strtotime($eq['registered_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Summary -->
        <div style="margin-top: 1rem; text-align: center;">
            <p style="color: #666; font-size: 0.9rem;">
                Total Equipment: <?= count($equipment_list) ?>
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Audio for scan feedback -->
<audio id="beepSound" preload="auto">
    <source src="https://assets.mixkit.co/active_storage/sfx/250/250-preview.mp3" type="audio/mpeg">
</audio>

<script>
// Auto-update last scanned UID from scan.php
let lastTag = "";
const tagInput = document.getElementById('tag_id_input');
const scannerStatus = document.getElementById('scannerStatus');
const connectionStatus = document.getElementById('connectionStatus');

// Store recent scans to avoid duplicates
let recentScans = [];
const MAX_RECENT_SCANS = 10;

async function fetchLatestScan() {
    try {
        // Fetch the latest scan data from scan.php
        const response = await fetch('scan.php?get_latest=true');
        
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        
        const data = await response.json();
        
        // Check if we have a valid tag ID
        if (data && data.tag_id && data.tag_id.trim() !== '') {
            const newTag = data.tag_id.trim();
            
            // Check if this is a new tag (not in recent scans)
            if (newTag !== lastTag && !recentScans.includes(newTag)) {
                lastTag = newTag;
                tagInput.value = newTag;
                
                // Add to recent scans and manage array size
                recentScans.unshift(newTag);
                if (recentScans.length > MAX_RECENT_SCANS) {
                    recentScans.pop();
                }
                
                // Visual feedback
                tagInput.style.backgroundColor = '#fff9c4';
                tagInput.style.borderColor = '#ff9800';
                tagInput.style.transform = 'scale(1.02)';
                scannerStatus.textContent = 'Tag scanned successfully!';
                scannerStatus.style.color = '#27ae60';
                connectionStatus.textContent = 'Connected';
                connectionStatus.style.color = '#27ae60';
                
                // Play beep sound
                const beepSound = document.getElementById('beepSound');
                beepSound.currentTime = 0;
                beepSound.play().catch(e => console.log('Audio play failed:', e));
                
                // Reset visual effects after 2 seconds
                setTimeout(() => {
                    tagInput.style.backgroundColor = '#fff9c4';
                    tagInput.style.borderColor = '#e0e0e0';
                    tagInput.style.transform = 'scale(1)';
                    scannerStatus.textContent = 'Ready for next scan';
                    scannerStatus.style.color = '#667eea';
                }, 2000);
                
                console.log('New tag scanned:', newTag);
            }
        }
        
    } catch (error) {
        console.error('Error fetching scan data:', error);
        connectionStatus.textContent = 'Disconnected';
        connectionStatus.style.color = '#e74c3c';
        scannerStatus.textContent = 'Scanner connection error';
        scannerStatus.style.color = '#e74c3c';
    }
}

// Clear tag input
function clearTag() {
    tagInput.value = '';
    lastTag = '';
    scannerStatus.textContent = 'Tag cleared - Ready for scan';
    scannerStatus.style.color = '#667eea';
    tagInput.focus();
}

// Test scan function
function testScan() {
    const testTag = 'TEST_' + Math.random().toString(36).substr(2, 8).toUpperCase();
    lastTag = testTag;
    tagInput.value = testTag;
    
    tagInput.style.backgroundColor = '#fff9c4';
    tagInput.style.borderColor = '#ff9800';
    scannerStatus.textContent = 'Test tag entered!';
    scannerStatus.style.color = '#f39c12';
    
    setTimeout(() => {
        tagInput.style.backgroundColor = '#fff9c4';
        tagInput.style.borderColor = '#e0e0e0';
        scannerStatus.textContent = 'Ready for next scan';
        scannerStatus.style.color = '#667eea';
    }, 2000);
}

// Form validation
document.getElementById('registrationForm').addEventListener('submit', function(e) {
    if (!tagInput.value) {
        e.preventDefault();
        alert('Please scan an RFID tag before submitting.');
        tagInput.focus();
    }
});

// Manual tag input for testing
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 't') {
        const testTag = prompt('Enter test tag ID:');
        if (testTag) {
            lastTag = testTag;
            tagInput.value = testTag;
            tagInput.style.backgroundColor = '#fff9c4';
            scannerStatus.textContent = 'Manual tag entered!';
            scannerStatus.style.color = '#27ae60';
        }
    }
});

// Fetch scan data every second
setInterval(fetchLatestScan, 1000);

// Initial fetch
fetchLatestScan();

// Instructions for testing
console.log('RFID Scanner Integration:');
console.log('- Scanner is connected to scan.php endpoint');
console.log('- Press Ctrl+T to manually enter a test tag');
console.log('- Use "Test Scan" button for quick testing');
console.log('- Use "Clear" button to reset the tag field');
</script>

<?php require "footer.php"; ?>