// Admin Dashboard JavaScript Functions

// User search and filter functionality
document.addEventListener('DOMContentLoaded', function() {
    const userSearch = document.getElementById('userSearch');
    const roleFilter = document.getElementById('roleFilter');
    const statusFilter = document.getElementById('statusFilter');
    const usersTableBody = document.getElementById('usersTableBody');
    
    if (userSearch && usersTableBody) {
        // Search functionality
        userSearch.addEventListener('input', function() {
            filterUsers();
        });
        
        // Filter functionality
        if (roleFilter) {
            roleFilter.addEventListener('change', function() {
                filterUsers();
            });
        }
        
        if (statusFilter) {
            statusFilter.addEventListener('change', function() {
                filterUsers();
            });
        }
    }
    
    function filterUsers() {
        const searchTerm = userSearch.value.toLowerCase();
        const roleValue = roleFilter ? roleFilter.value : '';
        const statusValue = statusFilter ? statusFilter.value : '';
        const rows = usersTableBody.getElementsByTagName('tr');
        
        for (let row of rows) {
            const userNameCell = row.cells[0];
            const emailCell = row.cells[1];
            const roleData = row.getAttribute('data-role');
            const statusData = row.getAttribute('data-status');
            
            const userName = userNameCell.textContent.toLowerCase();
            const userEmail = emailCell.textContent.toLowerCase();
            
            const matchesSearch = userName.includes(searchTerm) || userEmail.includes(searchTerm);
            const matchesRole = !roleValue || roleData === roleValue;
            const matchesStatus = !statusValue || statusData === statusValue;
            
            if (matchesSearch && matchesRole && matchesStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    }
});

// View user details
function viewUser(userId) {
    // Show loading state
    const modal = document.getElementById('userModal');
    const modalContent = document.getElementById('userModalContent');
    
    modalContent.innerHTML = '<div class="loading-spinner">Yükleniyor...</div>';
    modal.style.display = 'block';
    
    // Fetch user details (in a real app, this would be an AJAX call)
    // For now, we'll redirect to the dashboard with user_id parameter
    window.location.href = `dashboard.php?user_id=${userId}`;
}

// Toggle user status
function toggleUserStatus(userId, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    const statusText = newStatus === 'active' ? 'aktifleştirmek' : 'pasifleştirmek';
    
    if (confirm(`Bu kullanıcıyı ${statusText} istediğinizden emin misiniz?`)) {
        document.getElementById('statusUserId').value = userId;
        document.getElementById('newStatus').value = newStatus;
        document.getElementById('statusForm').submit();
    }
}

// Change user role
function changeUserRole(userId, currentRole) {
    const newRole = currentRole === 'admin' ? 'user' : 'admin';
    const roleText = newRole === 'admin' ? 'yönetici yapmak' : 'kullanıcı yapmak';
    
    if (confirm(`Bu kullanıcıyı ${roleText} istediğinizden emin misiniz?`)) {
        document.getElementById('roleUserId').value = userId;
        document.getElementById('newRole').value = newRole;
        document.getElementById('roleForm').submit();
    }
}

// Delete user
function deleteUser(userId, userName) {
    if (confirm(`"${userName}" kullanıcısını silmek istediğinizden emin misiniz?\n\nBu işlem geri alınamaz!`)) {
        if (confirm('Son kez soruyorum: Bu kullanıcıyı kalıcı olarak silmek istediğinizden emin misiniz?')) {
            document.getElementById('deleteUserId').value = userId;
            document.getElementById('deleteForm').submit();
        }
    }
}

// Close user modal
function closeUserModal() {
    document.getElementById('userModal').style.display = 'none';
}

// Modal click outside to close
window.onclick = function(event) {
    const modal = document.getElementById('userModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}

// Escape key to close modal
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const modal = document.getElementById('userModal');
        if (modal.style.display === 'block') {
            modal.style.display = 'none';
        }
    }
});

// Table sorting functionality
function sortTable(columnIndex, tableId = 'usersTable') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const tbody = table.getElementsByTagName('tbody')[0];
    const rows = Array.from(tbody.getElementsByTagName('tr'));
    
    // Get current sort direction
    const headers = table.getElementsByTagName('th');
    const currentHeader = headers[columnIndex];
    const isAscending = currentHeader.classList.contains('sort-asc');
    
    // Remove sort classes from all headers
    for (let header of headers) {
        header.classList.remove('sort-asc', 'sort-desc');
    }
    
    // Add appropriate sort class
    if (isAscending) {
        currentHeader.classList.add('sort-desc');
    } else {
        currentHeader.classList.add('sort-asc');
    }
    
    // Sort rows
    rows.sort((a, b) => {
        const aText = a.cells[columnIndex].textContent.trim();
        const bText = b.cells[columnIndex].textContent.trim();
        
        // Try to parse as numbers
        const aNum = parseFloat(aText);
        const bNum = parseFloat(bText);
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return isAscending ? bNum - aNum : aNum - bNum;
        }
        
        // Try to parse as dates
        const aDate = new Date(aText);
        const bDate = new Date(bText);
        
        if (!isNaN(aDate.getTime()) && !isNaN(bDate.getTime())) {
            return isAscending ? bDate - aDate : aDate - bDate;
        }
        
        // Default string comparison
        return isAscending ? bText.localeCompare(aText) : aText.localeCompare(bText);
    });
    
    // Re-append sorted rows
    rows.forEach(row => tbody.appendChild(row));
}

// Add click handlers to table headers for sorting
document.addEventListener('DOMContentLoaded', function() {
    const table = document.querySelector('.users-table');
    if (table) {
        const headers = table.getElementsByTagName('th');
        for (let i = 0; i < headers.length - 1; i++) { // Exclude last column (actions)
            headers[i].style.cursor = 'pointer';
            headers[i].addEventListener('click', function() {
                sortTable(i);
            });
            
            // Add sort indicator
            headers[i].innerHTML += ' <span class="sort-indicator">↕️</span>';
        }
    }
});

// Auto-refresh functionality
let autoRefreshInterval;

function startAutoRefresh() {
    autoRefreshInterval = setInterval(function() {
        // In a real application, this would fetch updated data via AJAX
        // For now, we'll just reload the page
        if (document.hidden === false) { // Only refresh if tab is visible
            location.reload();
        }
    }, 30000); // Refresh every 30 seconds
}

function stopAutoRefresh() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
}

// Start auto-refresh when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Uncomment the next line to enable auto-refresh
    // startAutoRefresh();
});

// Stop auto-refresh when page is hidden
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        stopAutoRefresh();
    } else {
        // startAutoRefresh();
    }
});

// Bulk actions functionality
function selectAllUsers() {
    const checkboxes = document.querySelectorAll('input[name="selected_users[]"]');
    const selectAllCheckbox = document.getElementById('selectAll');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    updateBulkActions();
}

function updateBulkActions() {
    const selectedCheckboxes = document.querySelectorAll('input[name="selected_users[]"]:checked');
    const bulkActions = document.getElementById('bulkActions');
    
    if (bulkActions) {
        if (selectedCheckboxes.length > 0) {
            bulkActions.style.display = 'block';
            document.getElementById('selectedCount').textContent = selectedCheckboxes.length;
        } else {
            bulkActions.style.display = 'none';
        }
    }
}

// Export functionality
function exportUsers(format = 'csv') {
    const table = document.querySelector('.users-table');
    if (!table) return;
    
    const rows = table.getElementsByTagName('tr');
    let data = [];
    
    // Get headers
    const headers = [];
    const headerCells = rows[0].getElementsByTagName('th');
    for (let i = 0; i < headerCells.length - 1; i++) { // Exclude actions column
        headers.push(headerCells[i].textContent.trim());
    }
    data.push(headers);
    
    // Get data rows
    for (let i = 1; i < rows.length; i++) {
        if (rows[i].style.display !== 'none') { // Only visible rows
            const rowData = [];
            const cells = rows[i].getElementsByTagName('td');
            for (let j = 0; j < cells.length - 1; j++) { // Exclude actions column
                rowData.push(cells[j].textContent.trim());
            }
            data.push(rowData);
        }
    }
    
    if (format === 'csv') {
        downloadCSV(data);
    } else if (format === 'json') {
        downloadJSON(data);
    }
}

function downloadCSV(data) {
    const csv = data.map(row => 
        row.map(cell => `"${cell.replace(/"/g, '""')}"`).join(',')
    ).join('\n');
    
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `users_${new Date().toISOString().split('T')[0]}.csv`;
    link.click();
}

function downloadJSON(data) {
    const headers = data[0];
    const jsonData = data.slice(1).map(row => {
        const obj = {};
        headers.forEach((header, index) => {
            obj[header] = row[index];
        });
        return obj;
    });
    
    const blob = new Blob([JSON.stringify(jsonData, null, 2)], { type: 'application/json' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `users_${new Date().toISOString().split('T')[0]}.json`;
    link.click();
}

// Add keyboard shortcuts
document.addEventListener('keydown', function(event) {
    // Ctrl+F to focus search
    if (event.ctrlKey && event.key === 'f') {
        event.preventDefault();
        const searchInput = document.getElementById('userSearch');
        if (searchInput) {
            searchInput.focus();
        }
    }
    
    // Ctrl+R to refresh
    if (event.ctrlKey && event.key === 'r') {
        event.preventDefault();
        location.reload();
    }
    
    // Ctrl+E to export
    if (event.ctrlKey && event.key === 'e') {
        event.preventDefault();
        exportUsers('csv');
    }
});

// Notification system
function showNotification(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <span class="notification-message">${message}</span>
        <button class="notification-close" onclick="this.parentElement.remove()">×</button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after duration
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, duration);
}

// Add notification styles dynamically
const notificationStyles = `
    .notification {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        z-index: 3000;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: 400px;
        animation: slideInRight 0.3s ease-out;
    }
    
    .notification-info {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }
    
    .notification-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    .notification-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .notification-warning {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }
    
    .notification-close {
        background: none;
        border: none;
        font-size: 18px;
        cursor: pointer;
        opacity: 0.7;
    }
    
    .notification-close:hover {
        opacity: 1;
    }
    
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;

// Add styles to head
const styleSheet = document.createElement('style');
styleSheet.textContent = notificationStyles;
document.head.appendChild(styleSheet);

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipElements = document.querySelectorAll('[title]');
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', function() {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.title;
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
            
            this.title = ''; // Remove original title to prevent default tooltip
            this.dataset.originalTitle = tooltip.textContent;
        });
        
        element.addEventListener('mouseleave', function() {
            const tooltip = document.querySelector('.tooltip');
            if (tooltip) tooltip.remove();
            
            if (this.dataset.originalTitle) {
                this.title = this.dataset.originalTitle;
            }
        });
    });
});

// Add tooltip styles
const tooltipStyles = `
    .tooltip {
        position: absolute;
        background: #333;
        color: white;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 12px;
        z-index: 4000;
        pointer-events: none;
        white-space: nowrap;
    }
    
    .tooltip::after {
        content: '';
        position: absolute;
        top: 100%;
        left: 50%;
        margin-left: -5px;
        border-width: 5px;
        border-style: solid;
        border-color: #333 transparent transparent transparent;
    }
`;

// Add tooltip styles to existing style sheet
styleSheet.textContent += tooltipStyles;