// Sidebar Toggle with Improved Animation
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mainContent = document.querySelector('.main-content');
    
    if (sidebar && sidebarToggle) {
        // Toggle sidebar
        sidebarToggle.addEventListener('click', function(e) {
            e.preventDefault();
            
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('expanded');
            
            // Update icon
            const icon = this.querySelector('i');
            if (sidebar.classList.contains('collapsed')) {
                icon.className = 'bi bi-chevron-right';
                localStorage.setItem('sidebarState', 'collapsed');
            } else {
                icon.className = 'bi bi-chevron-left';
                localStorage.setItem('sidebarState', 'expanded');
            }
            
            // Add animation class
            sidebar.classList.add('animating');
            setTimeout(() => {
                sidebar.classList.remove('animating');
            }, 300);
        });
        
        // Load saved state
        const savedState = localStorage.getItem('sidebarState');
        if (savedState === 'collapsed') {
            sidebar.classList.add('collapsed');
            sidebar.classList.remove('expanded');
            if (sidebarToggle.querySelector('i')) {
                sidebarToggle.querySelector('i').className = 'bi bi-chevron-right';
            }
        } else {
            sidebar.classList.remove('collapsed');
            sidebar.classList.add('expanded');
            if (sidebarToggle.querySelector('i')) {
                sidebarToggle.querySelector('i').className = 'bi bi-chevron-left';
            }
        }
        
        // Handle responsive behavior
        function handleResponsive() {
            const isMobile = window.innerWidth <= 768;
            
            if (isMobile) {
                // On mobile, start collapsed
                sidebar.classList.add('collapsed');
                sidebar.classList.remove('expanded');
                sidebarToggle.querySelector('i').className = 'bi bi-chevron-right';
                localStorage.setItem('sidebarState', 'collapsed');
            } else {
                // On desktop, restore saved state
                if (savedState === 'collapsed') {
                    sidebar.classList.add('collapsed');
                    sidebar.classList.remove('expanded');
                    sidebarToggle.querySelector('i').className = 'bi bi-chevron-right';
                } else {
                    sidebar.classList.remove('collapsed');
                    sidebar.classList.add('expanded');
                    sidebarToggle.querySelector('i').className = 'bi bi-chevron-left';
                }
            }
        }
        
        // Initial check
        handleResponsive();
        
        // Listen for resize
        window.addEventListener('resize', handleResponsive);
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768 && 
                !sidebar.contains(e.target) && 
                !sidebarToggle.contains(e.target) &&
                sidebar.classList.contains('expanded')) {
                sidebar.classList.remove('expanded');
                sidebar.classList.add('collapsed');
                sidebarToggle.querySelector('i').className = 'bi bi-chevron-right';
            }
        });
    }
});