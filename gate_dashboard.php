<?php
session_start();
require "db.php";

// Only GATE_VERIFIER access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "GATE_VERIFIER") {
    header("Location: login.php");
    exit();
}

require "header.php";
?>

<div class="dashboard-card">
    <h2 style="color: #333; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 10px;">
        📱 Live Scan Monitor
        <span id="liveStatus" style="font-size: 0.8rem; padding: 4px 8px; border-radius: 4px; background: #f39c12; color: white;">LOADING</span>
    </h2>
    

    <!-- Combined Scan Display -->
    <div id="currentScan" style="background: #f8f9fa; border: 3px solid #e0e0e0; border-radius: 12px; padding: 2rem; margin-bottom: 2rem; text-align: center;">
        <div style="font-size: 4rem; margin-bottom: 1rem;" id="scanIcon">🔍</div>
        <div style="color: #666; font-size: 1.2rem; margin-bottom: 0.5rem;" id="scanMessage">Ready for RFID Scan</div>
        <div style="font-weight: 600; color: #667eea; font-size: 1.3rem; margin-bottom: 2rem;" id="scanStatus">Scanner Active</div>
        
        <!-- Equipment Information - Hidden by default, appears when scan occurs -->
        <div id="scanDetails" style="display: none; margin-top: 2rem; text-align: left;">
            <h3 style="color: #333; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 8px; text-align: center; justify-content: center;">
                <span>📱</span> Latest Scan Information
            </h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
                
                <!-- Equipment & Assignment -->
                <div style="background: white; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #667eea;">
                    <h4 style="color: #333; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
                        <span>🖥️</span> Equipment Details
                    </h4>
                    <div style="space-y-3">
                        <div>
                            <strong>Name:</strong><br>
                            <span id="equipmentName" style="font-size: 1.1rem; font-weight: 500; color: #333;"></span>
                        </div>
                        <div>
                            <strong>Assigned To:</strong><br>
                            <span id="assignedUser" style="font-size: 1.1rem; color: #27ae60; font-weight: 500;"></span>
                        </div>
                    </div>
                </div>

                <!-- Permission & Decision -->
                <div style="background: white; padding: 1.5rem; border-radius: 8px; border-left: 4px solid #e74c3c;">
                    <h4 style="color: #333; margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">
                        <span>⚡</span> Access Control
                    </h4>
                    <div style="space-y-3">
                        <div>
                            <strong>Permission:</strong><br>
                            <span id="permissionStatus" style="font-size: 1.1rem; font-weight: 500;"></span>
                        </div>
                        <div>
                            <strong>Decision:</strong><br>
                            <span id="scanDecision" style="font-size: 1.3rem; font-weight: bold;"></span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>

<script>
// Global variables
let lastScanId = 0;
let isFetching = false;

// Track processed scans to prevent duplicates
let processedScans = new Set();
const MAX_PROCESSED_SCANS = 100;

// DOM elements
const currentScanElement = document.getElementById('currentScan');
const scanIconElement = document.getElementById('scanIcon');
const scanMessageElement = document.getElementById('scanMessage');
const scanStatusElement = document.getElementById('scanStatus');
const scanDetailsElement = document.getElementById('scanDetails');
const liveStatusElement = document.getElementById('liveStatus');

// Essential info elements
const equipmentNameElement = document.getElementById('equipmentName');
const assignedUserElement = document.getElementById('assignedUser');
const permissionStatusElement = document.getElementById('permissionStatus');
const scanDecisionElement = document.getElementById('scanDecision');

// Initialize the display
function initializeDisplay() {
    scanIconElement.textContent = '🔍';
    scanMessageElement.textContent = 'Ready for RFID Scan';
    scanStatusElement.textContent = 'Scanner Active';
    scanStatusElement.style.color = '#667eea';
    currentScanElement.style.borderColor = '#e0e0e0';
    currentScanElement.style.borderWidth = '3px';
    
    // Force hide scan details
    scanDetailsElement.style.display = 'none';
    scanDetailsElement.style.visibility = 'hidden';
    scanDetailsElement.style.opacity = '0';
    
    // Clear any existing content
    equipmentNameElement.textContent = '';
    assignedUserElement.textContent = '';
    permissionStatusElement.textContent = '';
    scanDecisionElement.textContent = '';
    
    // Update live status
    liveStatusElement.style.background = '#27ae60';
    liveStatusElement.textContent = 'LIVE';
    
    console.log('Scanner ready - Monitoring for RFID scans');
}

async function fetchLatestScans() {
    if (isFetching) return;
    
    isFetching = true;
    
    try {
        const response = await fetch(`get_scans_fast.php?last_id=${lastScanId}&t=${Date.now()}`, {
            method: 'GET',
            headers: {
                'Cache-Control': 'no-cache',
                'Pragma': 'no-cache'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.success && data.scans && data.scans.length > 0) {
            // Process only new scans (not already processed)
            const newScans = data.scans.filter(scan => {
                const scanKey = `${scan.log_id}_${scan.tag_id}_${scan.scanned_at}`;
                return !processedScans.has(scanKey);
            });
            
            if (newScans.length > 0) {
                newScans.forEach(scan => {
                    processNewScan(scan);
                    lastScanId = Math.max(lastScanId, scan.log_id);
                    
                    // Add to processed scans set
                    const scanKey = `${scan.log_id}_${scan.tag_id}_${scan.scanned_at}`;
                    processedScans.add(scanKey);
                });
                
                // Clean up old processed scans to prevent memory issues
                if (processedScans.size > MAX_PROCESSED_SCANS) {
                    const arrayFromSet = Array.from(processedScans);
                    const excess = arrayFromSet.length - MAX_PROCESSED_SCANS;
                    for (let i = 0; i < excess; i++) {
                        processedScans.delete(arrayFromSet[i]);
                    }
                }
            }
        }
        
    } catch (error) {
        console.error('Scan fetch error:', error);
        liveStatusElement.style.background = '#e74c3c';
        liveStatusElement.textContent = 'OFFLINE';
    } finally {
        isFetching = false;
    }
}

function processNewScan(scan) {
    // Update display with essential information
    updateCurrentScan(scan);
    
    console.log('New scan processed:', scan.log_id, scan.equipment_name, scan.decision);
}

function updateCurrentScan(scan) {
    const decisionColor = scan.decision === 'ALLOWED' ? '#27ae60' : '#e74c3c';
    const decisionIcon = scan.decision === 'ALLOWED' ? '✅' : '❌';
    const permissionColor = scan.permission_allowed === 'YES' ? '#27ae60' : '#e74c3c';

    // Show scan details with proper visibility
    scanDetailsElement.style.display = 'block';
    scanDetailsElement.style.visibility = 'visible';
    scanDetailsElement.style.opacity = '1';
    
    // Update essential information
    equipmentNameElement.textContent = scan.equipment_name || 'Unknown Equipment';
    assignedUserElement.textContent = scan.assigned_user || 'Not Assigned';
    
    // Permission status with color
    permissionStatusElement.innerHTML = scan.permission_allowed ? 
        `<span style="color: ${permissionColor}; font-weight: bold;">${scan.permission_allowed}</span>` : 
        '<span style="color: #e74c3c; font-weight: bold;">NO</span>';
    
    // Decision with large colored text
    scanDecisionElement.innerHTML = `<span style="color: ${decisionColor}; font-size: 1.4rem;">${scan.decision}</span>`;
    
    // Update header elements
    scanIconElement.textContent = decisionIcon;
    scanMessageElement.textContent = scan.equipment_name ? `Scanned: ${scan.equipment_name}` : 'Unknown Equipment Scanned';
    scanStatusElement.textContent = `Access ${scan.decision}`;
    scanStatusElement.style.color = decisionColor;
    
    // Update border color based on decision
    currentScanElement.style.borderColor = decisionColor;
    currentScanElement.style.borderWidth = '4px';
    
    // Auto reset after 5 seconds
    setTimeout(() => {
        resetScanDisplay();
    }, 5000);
}

function resetScanDisplay() {
    scanIconElement.textContent = '🔍';
    scanMessageElement.textContent = 'Ready for RFID Scan';
    scanStatusElement.textContent = 'Scanner Active';
    scanStatusElement.style.color = '#667eea';
    currentScanElement.style.borderColor = '#e0e0e0';
    currentScanElement.style.borderWidth = '3px';
    
    // Hide details after reset
    setTimeout(() => {
        scanDetailsElement.style.display = 'none';
        scanDetailsElement.style.visibility = 'hidden';
        scanDetailsElement.style.opacity = '0';
        
        // Clear content
        equipmentNameElement.textContent = '';
        assignedUserElement.textContent = '';
        permissionStatusElement.textContent = '';
        scanDecisionElement.textContent = '';
    }, 1000);
}


// Initialize everything when page loads
document.addEventListener('DOMContentLoaded', async function() {
    // Initialize the display immediately
    initializeDisplay();
    
    // Get the current timestamp to only show scans from now onwards
    const pageLoadTime = new Date().toISOString();
    console.log('Page loaded at:', pageLoadTime);
    
    // Display monitoring start time
    const startTimeElement = document.createElement('div');
    startTimeElement.style.cssText = 'color: #666; font-size: 0.9rem; margin-top: 0.5rem; font-style: italic;';
    startTimeElement.textContent = `Monitoring started: ${new Date().toLocaleString()}`;
    document.querySelector('.dashboard-card').appendChild(startTimeElement);
    
    // Get the latest scan ID to avoid showing existing scans
    try {
        const response = await fetch(`get_scans_fast.php?last_id=0&t=${Date.now()}`);
        const data = await response.json();
        if (data.success && data.scans && data.scans.length > 0) {
            // Set lastScanId to the highest existing scan ID
            lastScanId = Math.max(...data.scans.map(scan => scan.log_id));
            console.log('Initialized lastScanId to:', lastScanId);
        }
    } catch (error) {
        console.log('Could not initialize lastScanId, starting fresh');
    }
    
    // Start background scanning
    setInterval(fetchLatestScans, 1000);
    
    console.log('Gate Dashboard Ready - Monitoring for NEW scans only');
});

// Clear processed scans and reset display when page becomes visible
document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        fetchLatestScans();
    }
});
</script>

<style>
/* Smooth transitions for all elements */
.dashboard-card > div {
    transition: all 0.5s ease;
}

/* Responsive design */
@media (max-width: 768px) {
    .dashboard-card {
        padding: 1rem;
    }
}
</style>

<?php require "footer.php"; ?>