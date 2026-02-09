// Global SweetAlert functions
window.SweetAlert = {
    // Success alert
    success: function(title, text, timer = 3000) {
        if (typeof Swal !== 'undefined') {
            return Swal.fire({
                icon: 'success',
                title: title || 'Success!',
                text: text || '',
                timer: timer,
                showConfirmButton: timer === 0,
                customClass: {
                    title: 'swal-title-small'
                }
            });
        } else {
            alert(text || title);
            return Promise.resolve();
        }
    },

    // Error alert
    error: function(title, text, timer = 0) {
        if (typeof Swal !== 'undefined') {
            return Swal.fire({
                icon: 'error',
                title: title || 'Error!',
                text: text || '',
                timer: timer,
                showConfirmButton: true,
                customClass: {
                    title: 'swal-title-small'
                }
            });
        } else {
            alert(text || title);
            return Promise.resolve();
        }
    },

    // Warning alert
    warning: function(title, text, timer = 0) {
        if (typeof Swal !== 'undefined') {
            return Swal.fire({
                icon: 'warning',
                title: title || 'Warning!',
                text: text || '',
                timer: timer,
                showConfirmButton: true,
                customClass: {
                    title: 'swal-title-small'
                }
            });
        } else {
            alert(text || title);
            return Promise.resolve();
        }
    },

    // Info alert
    info: function(title, text, timer = 3000) {
        if (typeof Swal !== 'undefined') {
            return Swal.fire({
                icon: 'info',
                title: title || 'Info',
                text: text || '',
                timer: timer,
                showConfirmButton: timer === 0,
                customClass: {
                    title: 'swal-title-small'
                }
            });
        } else {
            alert(text || title);
            return Promise.resolve();
        }
    },

    // Confirmation dialog
    confirm: function(title, text, confirmText = 'Yes, do it!', cancelText = 'Cancel') {
        if (typeof Swal !== 'undefined') {
            return Swal.fire({
                title: title || 'Are you sure?',
                text: text || '',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: confirmText,
                cancelButtonText: cancelText,
                customClass: {
                    title: 'swal-title-small'
                }
            });
        } else {
            return confirm(text || title);
        }
    },

    // Delete confirmation
    confirmDelete: function(itemName, callback) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Are you sure?',
                text: `You want to delete "${itemName}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                customClass: {
                    title: 'swal-title-small'
                }
            }).then((result) => {
                if (result.isConfirmed && typeof callback === 'function') {
                    callback();
                }
            });
        } else {
            if (confirm(`Are you sure you want to delete "${itemName}"?`)) {
                if (typeof callback === 'function') {
                    callback();
                }
            }
        }
    },

    // Loading alert
    loading: function(title = 'Loading...') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                allowOutsideClick: false,
                customClass: {
                    title: 'swal-title-small'
                },
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }
    },

    // Close loading
    close: function() {
        if (typeof Swal !== 'undefined') {
            Swal.close();
        }
    }
};

// Auto-show alerts on page load
document.addEventListener('DOMContentLoaded', function() {
    // Check if SweetAlert is loaded
    if (typeof Swal === 'undefined') {
        console.error('SweetAlert2 not loaded. Please check CDN or include the library.');
    }
});
