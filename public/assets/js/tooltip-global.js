// Global Tooltip Initializer
// This script automatically initializes Bootstrap tooltips on all elements with title attribute

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips for elements with data-bs-toggle="tooltip"
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        try {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        } catch (e) {
            console.warn('Tooltip initialization failed:', e);
            return null;
        }
    });

    // Initialize tooltips for elements with title attribute
    // Skip elements that already have data-bs-toggle="modal" or data-bs-toggle="dropdown"
    var elementsWithTitle = document.querySelectorAll('[title]:not([data-bs-toggle="modal"]):not([data-bs-toggle="dropdown"])');
    elementsWithTitle.forEach(function(element) {
        // Skip if it's a form element or already has tooltip initialized
        if (element.tagName === 'INPUT' || element.tagName === 'TEXTAREA' || element.tagName === 'SELECT') {
            return;
        }
        
        // Skip if already has data-bs-toggle="tooltip"
        if (element.hasAttribute('data-bs-toggle') && element.getAttribute('data-bs-toggle') === 'tooltip') {
            return;
        }
        
        // Add data-bs-toggle attribute and initialize tooltip
        element.setAttribute('data-bs-toggle', 'tooltip');
        element.setAttribute('data-bs-placement', element.getAttribute('data-bs-placement') || 'top');
        try {
            new bootstrap.Tooltip(element);
        } catch (e) {
            console.warn('Tooltip initialization failed for element:', e);
        }
    });

    // Initialize tooltips for icon buttons and action buttons without title
    var iconButtons = document.querySelectorAll('button[class*="btn"], a[class*="btn"], .edit-equipment-btn, .delete-equipment-btn, .edit-category-btn, .delete-category-btn, .btn-preview-template');
    iconButtons.forEach(function(btn) {
        // Skip if already has tooltip or modal/dropdown toggle
        if (btn.hasAttribute('data-bs-toggle') && btn.getAttribute('data-bs-toggle') !== 'tooltip') {
            return;
        }
        
        if (!btn.hasAttribute('title') && !btn.hasAttribute('data-bs-toggle')) {
            // Add default tooltip based on button class or icon
            var icon = btn.querySelector('iconify-icon');
            if (icon) {
                var iconName = icon.getAttribute('icon');
                if (iconName) {
                    var tooltipText = '';
                    if (iconName.includes('edit') || iconName.includes('pencil') || btn.classList.contains('edit')) {
                        tooltipText = 'Edit';
                    } else if (iconName.includes('delete') || iconName.includes('trash') || btn.classList.contains('delete')) {
                        tooltipText = 'Delete';
                    } else if (iconName.includes('eye') || iconName.includes('view') || btn.classList.contains('preview')) {
                        tooltipText = 'View';
                    } else if (iconName.includes('plus') || iconName.includes('add')) {
                        tooltipText = 'Add';
                    } else if (iconName.includes('search')) {
                        tooltipText = 'Search';
                    } else if (iconName.includes('filter')) {
                        tooltipText = 'Filter';
                    } else if (iconName.includes('copy')) {
                        tooltipText = 'Copy';
                    }
                    
                    if (tooltipText) {
                        btn.setAttribute('data-bs-toggle', 'tooltip');
                        btn.setAttribute('title', tooltipText);
                        btn.setAttribute('data-bs-placement', 'top');
                        try {
                            new bootstrap.Tooltip(btn);
                        } catch (e) {
                            console.warn('Tooltip initialization failed:', e);
                        }
                    }
                }
            }
        }
    });
});

// Re-initialize tooltips after dynamic content is added
window.reinitializeTooltips = function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]:not([data-bs-tooltip-initialized])'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        tooltipTriggerEl.setAttribute('data-bs-tooltip-initialized', 'true');
        try {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        } catch (e) {
            console.warn('Tooltip re-initialization failed:', e);
            return null;
        }
    });
};
