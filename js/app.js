// Show/hide ID fields based on selections
document.addEventListener('DOMContentLoaded', function() {
    const primaryIdType = document.getElementById('primary_id_type');
    const secondaryIdType = document.getElementById('secondary_id_type');
    const tertiaryIdType = document.getElementById('tertiary_id_type');
    
    const dlFields = document.getElementById('dl_fields');
    const ppFields = document.getElementById('pp_fields');
    const medicareFields = document.getElementById('medicare_fields');
    
    function toggleIdFields() {
        // Hide all fields first
        if (dlFields) dlFields.style.display = 'none';
        if (ppFields) ppFields.style.display = 'none';
        if (medicareFields) medicareFields.style.display = 'none';
        
        // Get all selected ID types
        const idTypes = [];
        if (primaryIdType && primaryIdType.value) idTypes.push(primaryIdType.value);
        if (secondaryIdType && secondaryIdType.value && secondaryIdType.value !== 'None') idTypes.push(secondaryIdType.value);
        if (tertiaryIdType && tertiaryIdType.value && tertiaryIdType.value !== 'None') idTypes.push(tertiaryIdType.value);
        
        // Show fields based on selected types
        if (idTypes.includes('Driver Licence') && dlFields) {
            dlFields.style.display = 'block';
        }
        
        if (idTypes.includes('Passport') && ppFields) {
            ppFields.style.display = 'block';
        }
        
        if (idTypes.includes('Medicare') && medicareFields) {
            medicareFields.style.display = 'block';
        }
    }
    
    // Add event listeners
    if (primaryIdType) primaryIdType.addEventListener('change', toggleIdFields);
    if (secondaryIdType) secondaryIdType.addEventListener('change', toggleIdFields);
    if (tertiaryIdType) tertiaryIdType.addEventListener('change', toggleIdFields);
    
    // Initial toggle on page load
    toggleIdFields();
    
    // Medicare expiry date validation
    const medicareExpiry = document.getElementById('medicare_expiry');
    if (medicareExpiry) {
        medicareExpiry.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 6);
            }
            e.target.value = value;
        });
    }
    
    // Form validation
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let hasErrors = false;
            
            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    field.style.borderColor = '#dc3545';
                    hasErrors = true;
                } else {
                    field.style.borderColor = '#ddd';
                }
            });
            
            if (hasErrors) {
                e.preventDefault();
                alert('Please fill in all required fields');
                return false;
            }
        });
    }
    
    // Auto-resize textareas
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(function(textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
        
        // Trigger resize on page load
        if (textarea.value) {
            textarea.style.height = 'auto';
            textarea.style.height = (textarea.scrollHeight) + 'px';
        }
    });
});

// Utility functions
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}

function showAlert(message, type) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type || 'info'}`;
    alertDiv.textContent = message;
    
    const container = document.querySelector('.container');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);
        
        // Auto-remove after 5 seconds
        setTimeout(function() {
            if (alertDiv.parentNode) {
                alertDiv.parentNode.removeChild(alertDiv);
            }
        }, 5000);
    }
}