// Dashboard-specific JavaScript

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    initDashboard();
});

function initDashboard() {
    // Initialize DataTables if any table has class 'data-table'
    if ($.fn.DataTable) {
        $('.data-table').DataTable({
            pageLength: 10,
            responsive: true,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    }
    
    // Initialize Select2 dropdowns
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });
    }
    
    // Initialize date pickers
    flatpickr('.datepicker', {
        dateFormat: 'Y-m-d',
        allowInput: true
    });
    
    flatpickr('.datetimepicker', {
        enableTime: true,
        dateFormat: 'Y-m-d H:i',
        allowInput: true
    });
    
    // Initialize charts if needed
    initDashboardCharts();
}

function initDashboardCharts() {
    // Vehicle status chart
    const statusCtx = document.getElementById('vehicleStatusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Active', 'Moving', 'Stopped', 'Maintenance', 'Inactive'],
                datasets: [{
                    data: [12, 8, 4, 2, 1],
                    backgroundColor: [
                        '#198754',
                        '#0dcaf0',
                        '#ffc107',
                        '#dc3545',
                        '#6c757d'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    }
    
    // Speed distribution chart
    const speedCtx = document.getElementById('speedDistributionChart');
    if (speedCtx) {
        new Chart(speedCtx, {
            type: 'bar',
            data: {
                labels: ['0-20', '20-40', '40-60', '60-80', '80+'],
                datasets: [{
                    label: 'Vehicles',
                    data: [3, 7, 5, 2, 1],
                    backgroundColor: '#1a73e8'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Vehicles'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Speed Range (km/h)'
                        }
                    }
                }
            }
        });
    }
}

// Export functions
function exportToCSV(data, filename) {
    const csvContent = "data:text/csv;charset=utf-8," + data;
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", filename);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function printReport(elementId) {
    const printContent = document.getElementById(elementId).innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    window.location.reload();
}

// Real-time update functions
function updateDashboardStats(stats) {
    // Update stats cards dynamically
    const elements = {
        'active-vehicles': stats.active_vehicles || 0,
        'moving-vehicles': stats.moving_vehicles || 0,
        'total-distance': (stats.total_distance || 0) + ' km'
    };
    
    Object.keys(elements).forEach(id => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = elements[id];
        }
    });
}

// Vehicle search/filter
function filterVehicles(searchTerm) {
    const rows = document.querySelectorAll('#vehicleTable tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm.toLowerCase()) ? '' : 'none';
    });
}