// Leaflet Map Manager for OpenStreetMap
let map;
let markers = {};
let markerCluster;
let drawnItems;
let drawControl;
let geofenceLayers = {};

// Initialize the map
function initMap(initialPositions = []) {
    // Default center (Nigeria - Lagos)
    const defaultCenter = [6.5244, 3.3792];
    
    // Create map
    map = L.map('map').setView(defaultCenter, 6);
    
    // Add OpenStreetMap tile layer
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19
    }).addTo(map);
    
    // Add fullscreen control
    L.control.fullscreen({
        position: 'topleft',
        title: 'Toggle fullscreen',
        titleCancel: 'Exit fullscreen',
        forceSeparateButton: true
    }).addTo(map);
    
    // Initialize marker cluster
    markerCluster = L.markerClusterGroup({
        maxClusterRadius: 40,
        spiderfyOnMaxZoom: true,
        showCoverageOnHover: true,
        zoomToBoundsOnClick: true
    });
    map.addLayer(markerCluster);
    
    // Initialize drawn items layer (for geofences)
    drawnItems = new L.FeatureGroup();
    map.addLayer(drawnItems);
    
    // Add scale control
    L.control.scale().addTo(map);
    
    // Add initial markers
    if (initialPositions && initialPositions.length > 0) {
        updateMap(initialPositions);
        
        // Center map on first vehicle
        if (initialPositions[0].latitude && initialPositions[0].longitude) {
            map.setView([initialPositions[0].latitude, initialPositions[0].longitude], 10);
        }
    }
    
    return map;
}

// Update map with new positions
function updateMap(positions) {
    // Clear existing markers from cluster
    markerCluster.clearLayers();
    markers = {};
    
    positions.forEach(position => {
        if (!position.latitude || !position.longitude) return;
        
        const vehicleId = position.id;
        const latLng = [parseFloat(position.latitude), parseFloat(position.longitude)];
        
        // Determine marker color based on status/speed
        let markerColor = 'gray'; // Default for inactive
        
        if (position.status === 'active') {
            if (position.speed > 5) {
                markerColor = 'green'; // Moving
            } else {
                markerColor = 'orange'; // Stopped
            }
        } else if (position.status === 'maintenance') {
            markerColor = 'red';
        }
        
        // Create custom icon
        const icon = L.divIcon({
            html: `
                <div style="
                    background-color: ${markerColor};
                    width: 24px;
                    height: 24px;
                    border-radius: 50%;
                    border: 3px solid white;
                    box-shadow: 0 2px 5px rgba(0,0,0,0.3);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    color: white;
                    font-weight: bold;
                    font-size: 12px;
                ">
                    <i class="bi bi-truck" style="font-size: 12px;"></i>
                </div>
            `,
            className: 'vehicle-marker',
            iconSize: [24, 24],
            iconAnchor: [12, 12]
        });
        
        // Create marker
        const marker = L.marker(latLng, { icon: icon })
            .bindPopup(createPopupContent(position))
            .on('click', function(e) {
                this.openPopup();
                map.panTo(latLng);
            });
        
        markers[vehicleId] = marker;
        markerCluster.addLayer(marker);
    });
}

// Create popup content for vehicle
function createPopupContent(position) {
    const speed = position.speed ? parseFloat(position.speed).toFixed(1) : '0.0';
    const status = position.status !== 'active' ? 'Inactive' : 
                  (position.speed > 5 ? 'Moving' : 'Stopped');
    
    let content = `
        <div class="vehicle-popup" style="min-width: 200px;">
            <h4 style="margin: 0 0 10px 0; color: #2196f3;">${position.vehicle_name}</h4>
            <p style="margin: 5px 0;"><strong>Reg No:</strong> ${position.registration_number}</p>
            <p style="margin: 5px 0;">
                <strong>Status:</strong> 
                <span style="color: ${status === 'Moving' ? '#4caf50' : status === 'Stopped' ? '#ff9800' : '#9e9e9e'}">
                    ${status}
                </span>
            </p>
            <p style="margin: 5px 0;"><strong>Speed:</strong> ${speed} km/h</p>
    `;
    
    if (position.driver_name) {
        content += `<p style="margin: 5px 0;"><strong>Driver:</strong> ${position.driver_name}</p>`;
    }
    
    if (position.driver_phone) {
        content += `<p style="margin: 5px 0;"><strong>Phone:</strong> ${position.driver_phone}</p>`;
    }
    
    content += `
            <p style="margin: 5px 0;"><strong>Last Update:</strong> ${new Date(position.gps_time).toLocaleTimeString()}</p>
            <p style="margin: 5px 0;"><strong>Position:</strong> ${parseFloat(position.latitude).toFixed(6)}, ${parseFloat(position.longitude).toFixed(6)}</p>
            <div style="margin-top: 10px;">
                <button onclick="focusOnVehicle(${position.id})" style="
                    background: #2196f3; 
                    color: white; 
                    border: none; 
                    padding: 5px 10px; 
                    border-radius: 3px; 
                    cursor: pointer;
                    margin-right: 5px;
                ">Center Map</button>
                <button onclick="showHistory(${position.id})" style="
                    background: #4caf50; 
                    color: white; 
                    border: none; 
                    padding: 5px 10px; 
                    border-radius: 3px; 
                    cursor: pointer;
                ">History</button>
            </div>
        </div>
    `;
    
    return content;
}

// Focus map on specific vehicle
function focusOnVehicle(vehicleId) {
    if (markers[vehicleId]) {
        const marker = markers[vehicleId];
        map.setView(marker.getLatLng(), 15);
        marker.openPopup();
    }
}

// Show vehicle history (redirect)
function showHistory(vehicleId) {
    window.location.href = `history.php?vehicle_id=${vehicleId}`;
}

// Fit map to show all markers
function fitMapToMarkers() {
    const bounds = L.latLngBounds(Object.values(markers).map(marker => marker.getLatLng()));
    if (bounds.isValid()) {
        map.fitBounds(bounds, { padding: [50, 50] });
    }
}

// Initialize drawing tools for geofences
function initDrawingTools() {
    // Remove existing draw control if any
    if (drawControl) {
        map.removeControl(drawControl);
    }
    
    // Initialize draw control
    drawControl = new L.Control.Draw({
        position: 'topright',
        draw: {
            polygon: {
                allowIntersection: false,
                drawError: {
                    color: '#e1e100',
                    message: 'Polygon cannot intersect itself'
                },
                shapeOptions: {
                    color: '#3B82F6',
                    fillColor: '#3B82F6',
                    fillOpacity: 0.3,
                    weight: 2
                },
                showArea: true,
                metric: true,
                guideLines: true
            },
            polyline: false,
            rectangle: false,
            circle: false,
            circlemarker: false,
            marker: false
        },
        edit: {
            featureGroup: drawnItems
        }
    });
    
    map.addControl(drawControl);
    
    // Handle drawn items
    map.on(L.Draw.Event.CREATED, function(event) {
        const layer = event.layer;
        drawnItems.addLayer(layer);
        updateGeofenceCoordinates(layer);
    });
    
    map.on(L.Draw.Event.EDITED, function(event) {
        const layers = event.layers;
        layers.eachLayer(function(layer) {
            updateGeofenceCoordinates(layer);
        });
    });
    
    map.on(L.Draw.Event.DELETED, function(event) {
        const layers = event.layers;
        layers.eachLayer(function(layer) {
            // Remove from geofenceLayers if exists
            const layerId = Object.keys(geofenceLayers).find(
                key => geofenceLayers[key] === layer
            );
            if (layerId) {
                delete geofenceLayers[layerId];
            }
        });
    });
}

// Update geofence coordinates from drawn layer
function updateGeofenceCoordinates(layer) {
    const latlngs = layer.getLatLngs()[0]; // Get polygon coordinates
    const coordinates = latlngs.map(latlng => [latlng.lat, latlng.lng]);
    
    // Update hidden input for form submission
    const coordinatesInput = document.getElementById('geofenceCoordinates');
    if (coordinatesInput) {
        coordinatesInput.value = JSON.stringify(coordinates);
    }
    
    return coordinates;
}

// Load geofences on map
function loadGeofences(geofencesData) {
    // Clear existing geofences
    Object.values(geofenceLayers).forEach(layer => {
        map.removeLayer(layer);
    });
    geofenceLayers = {};
    
    if (!geofencesData || !Array.isArray(geofencesData)) return;
    
    geofencesData.forEach(geofence => {
        try {
            const coordinates = JSON.parse(geofence.coordinates);
            const latlngs = coordinates.map(coord => [coord[0], coord[1]]);
            
            // Determine color based on type
            const color = geofence.color || 
                (geofence.type === 'restricted' ? '#EF4444' :
                 geofence.type === 'worksite' ? '#3B82F6' :
                 geofence.type === 'office' ? '#10B981' : '#6B7280');
            
            // Create polygon
            const polygon = L.polygon(latlngs, {
                color: color,
                fillColor: color,
                fillOpacity: 0.3,
                weight: 2
            }).addTo(map);
            
            // Add popup
            polygon.bindPopup(`
                <div style="min-width: 200px;">
                    <h5 style="margin: 0 0 10px 0;">${geofence.name}</h5>
                    <p style="margin: 5px 0;"><strong>Type:</strong> ${geofence.type}</p>
                    ${geofence.description ? `<p style="margin: 5px 0;">${geofence.description}</p>` : ''}
                </div>
            `);
            
            geofenceLayers[geofence.id] = polygon;
        } catch (e) {
            console.error('Error loading geofence:', e);
        }
    });
}

// Clear all routes/polylines
function clearAllRoutes() {
    // Not implemented in basic version
    console.log('Clear routes function - implement as needed');
}

// Toggle traffic layer (not available in OSM)
function toggleTraffic() {
    alert('Traffic layer not available with OpenStreetMap. Switch to Google Maps for traffic data.');
}

// Toggle satellite view
function toggleSatellite() {
    // Remove existing tile layers
    map.eachLayer(function(layer) {
        if (layer instanceof L.TileLayer) {
            map.removeLayer(layer);
        }
    });
    
    // Check current view
    const currentTile = map.getContainer().querySelector('.leaflet-tile-container img');
    if (currentTile && currentTile.src.includes('openstreetmap')) {
        // Switch to satellite (using OSM Humanitarian)
        L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
            maxZoom: 17,
            attribution: 'Map data: &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, <a href="http://viewfinderpanoramas.org">SRTM</a> | Map style: &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (<a href="https://creativecommons.org/licenses/by-sa/3.0/">CC-BY-SA</a>)'
        }).addTo(map);
        showToast('Satellite View', 'Switched to satellite imagery', 'info');
    } else {
        // Switch back to standard OSM
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: 19
        }).addTo(map);
        showToast('Map View', 'Switched to standard map view', 'info');
    }
}

// Export functions to global scope
window.initMap = initMap;
window.updateMap = updateMap;
window.focusOnVehicle = focusOnVehicle;
window.fitMapToMarkers = fitMapToMarkers;
window.initDrawingTools = initDrawingTools;
window.loadGeofences = loadGeofences;
window.clearAllRoutes = clearAllRoutes;
window.toggleTraffic = toggleTraffic;
window.toggleSatellite = toggleSatellite;