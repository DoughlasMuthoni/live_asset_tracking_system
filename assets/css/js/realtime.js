// Real-time updates for the dashboard
let updateInterval;
let lastUpdateTime = Date.now();
const UPDATE_INTERVAL = 10000; // 10 seconds

// Start real-time updates
function startRealTimeUpdates() {
    // Clear any existing interval
    if (updateInterval) {
        clearInterval(updateInterval);
    }
    
    // Initial update
    updateDashboard();
    
    // Set up periodic updates
    updateInterval = setInterval(updateDashboard, UPDATE_INTERVAL);
    
    // Also update when window gains focus
    window.addEventListener('focus', updateDashboard);
}

// Update dashboard with latest data
function updateDashboard() {
    // Only update if page is visible and not recently updated
    if (document.hidden || (Date.now() - lastUpdateTime < 5000)) {
        return;
    }
    
    // Update vehicle positions
    fetch('../api/positions.php?action=latest')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                lastUpdateTime = Date.now();
                
                // Update map if function exists
                if (typeof updateMap === 'function') {
                    updateMap(data.positions);
                }
                
                // Update dashboard stats
                updateDashboardStats(data.positions);
                
                // Update vehicle list if on live-map page
                if (typeof updateVehicleList === 'function') {
                    updateVehicleList(data.positions);
                }
                
                // Update last update time display
                const updateTimeElement = document.getElementById('last-update-time');
                if (updateTimeElement) {
                    updateTimeElement.textContent = new Date().toLocaleTimeString();
                }
                
                // Show notification for new updates
                showUpdateNotification(data.positions.length);
            }
        })
        .catch(error => {
            console.error('Update error:', error);
        });
}

// Update dashboard statistics
function updateDashboardStats(positions) {
    const activeVehicles = positions.filter(p => p.status === 'active').length;
    const movingVehicles = positions.filter(p => p.speed > 5).length;
    
    // Update DOM elements if they exist
    const activeElement = document.getElementById('active-vehicles');
    if (activeElement) {
        activeElement.textContent = activeVehicles;
    }
    
    const movingElement = document.getElementById('moving-vehicles');
    if (movingElement) {
        movingElement.textContent = movingVehicles;
    }
    
    // Calculate total distance (simplified - would need actual distance calculation)
    const totalDistance = positions.reduce((sum, vehicle) => {
        return sum + (vehicle.speed * (UPDATE_INTERVAL / 3600000)); // km/h * hours
    }, 0);
    
    const distanceElement = document.getElementById('total-distance');
    if (distanceElement) {
        distanceElement.textContent = `${totalDistance.toFixed(1)} km`;
    }
}

// Update vehicle list on live map page
function updateVehicleList(positions) {
    const vehicleList = document.getElementById('vehicle-list');
    if (!vehicleList) return;
    
    // Update count
    const heading = vehicleList.querySelector('h3');
    if (heading) {
        heading.textContent = `Vehicles (${positions.length})`;
    }
    
    // Update each vehicle item
    positions.forEach(position => {
        const item = vehicleList.querySelector(`[data-vehicle-id="${position.id}"]`);
        if (item) {
            // Update status
            const statusSpan = item.querySelector('.vehicle-status');
            if (statusSpan) {
                const isActive = position.status === 'active';
                const isMoving = position.speed > 5;
                
                statusSpan.className = 'vehicle-status ' + 
                    (!isActive ? 'status-inactive' : 
                     isMoving ? 'status-moving' : 'status-stopped');
                statusSpan.textContent = !isActive ? 'Inactive' : 
                    isMoving ? 'Moving' : 'Stopped';
            }
            
            // Update info
            const infoDiv = item.querySelector('.vehicle-info');
            if (infoDiv) {
                let infoText = '';
                if (position.driver_name) {
                    infoText += `Driver: ${position.driver_name} | `;
                }
                infoText += `Speed: ${parseFloat(position.speed).toFixed(1)} km/h<br>`;
                infoText += `Last seen: ${new Date(position.gps_time).toLocaleString()}`;
                
                infoDiv.innerHTML = infoText;
            }
        }
    });
}

// Show update notification
function showUpdateNotification(vehicleCount) {
    // Only show if not already showing a notification
    if (document.querySelector('.update-notification')) return;
    
    const notification = document.createElement('div');
    notification.className = 'update-notification';
    notification.innerHTML = `
        <div style="position: fixed; top: 20px; right: 20px; background: #4caf50; color: white; padding: 10px 20px; border-radius: 5px; box-shadow: 0 2px 10px rgba(0,0,0,0.2); z-index: 1000;">
            Updated ${vehicleCount} vehicles
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Remove after 2 seconds
    setTimeout(() => {
        notification.remove();
    }, 2000);
}

// Stop real-time updates
function stopRealTimeUpdates() {
    if (updateInterval) {
        clearInterval(updateInterval);
        updateInterval = null;
    }
    
    window.removeEventListener('focus', updateDashboard);
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Only start updates if on a page that needs them
    if (window.location.pathname.includes('live-map') || 
        window.location.pathname.includes('index.php')) {
        startRealTimeUpdates();
    }
    
    // Stop updates when leaving page
    window.addEventListener('beforeunload', stopRealTimeUpdates);
});

// Export functions for use in other scripts
window.startRealTimeUpdates = startRealTimeUpdates;
window.stopRealTimeUpdates = stopRealTimeUpdates;