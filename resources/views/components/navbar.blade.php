<div class="navbar-header">
    <div class="row align-items-center justify-content-between">
        <div class="col-auto">
            <div class="d-flex flex-wrap align-items-center gap-4">
                {{-- Desktop sidebar toggle (shown on xl and up) --}}
                <button type="button" class="sidebar-toggle">
                    <iconify-icon icon="heroicons:bars-3-solid" class="icon text-2xl non-active"></iconify-icon>
                    <iconify-icon icon="iconoir:arrow-right" class="icon text-2xl active"></iconify-icon>
                </button>

                {{-- Mobile sidebar toggle (shown below xl) --}}
                <button type="button" class="sidebar-mobile-toggle">
                    <iconify-icon icon="heroicons:bars-3-solid" class="icon text-2xl"></iconify-icon>
                </button>
            </div>
        </div>
        <div class="col-auto">
            <div class="d-flex flex-wrap align-items-center gap-3">
               

                

                <div class="dropdown">
                    <button
                        class="has-indicator w-40-px h-40-px bg-neutral-200 rounded-circle d-flex justify-content-center align-items-center position-relative"
                        type="button" data-bs-toggle="dropdown" id="notificationDropdown">
                        <iconify-icon icon="iconoir:bell" class="text-primary-light text-xl"></iconify-icon>
                        <span id="notificationBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display: none; font-size: 0.7rem; padding: 2px 6px;">
                            <span id="notificationCount">0</span>
                        </span>
                    </button>
                    <div class="dropdown-menu to-top dropdown-menu-lg p-0" id="notificationDropdownMenu">
                        <div
                            class="m-16 py-12 px-16 radius-8 bg-primary-50 mb-16 d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <h6 class="text-lg text-primary-light fw-semibold mb-0">Notifications</h6>
                            </div>
                            <span
                                id="notificationHeaderCount"
                                class="text-primary-600 fw-semibold text-lg w-40-px h-40-px rounded-circle bg-base d-flex justify-content-center align-items-center">0</span>
                        </div>

                        <div class="max-h-400-px overflow-y-auto scroll-sm pe-4" id="notificationsList">
                            <div class="text-center py-4">
                                <div class="spinner-border spinner-border-sm text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                        </div>

                        <div class="text-center py-12 px-16 d-flex flex-column gap-2">
                            <a href="javascript:void(0)" class="text-primary-600 fw-semibold text-md" id="markAllReadBtn" style="display: none;">Mark All as Read</a>
                            <a href="{{ route('notifications.all') }}" class="text-primary-600 fw-semibold text-md">View All Notifications</a>
                        </div>

                    </div>
                </div><!-- Notification dropdown end -->
                
                <script>
                (function() {
                    const APP_URL = '{{ config('app.url') }}';
                    let notificationPollInterval;
                    
                    // Load notifications
                    function loadNotifications() {
                        fetch(`${APP_URL}/dashboard/notifications`, {
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                updateNotificationBadge(data.unread_count);
                                renderNotifications(data.notifications);
                            }
                        })
                        .catch(error => {
                            console.error('Error loading notifications:', error);
                        });
                    }
                    
                    // Update badge
                    function updateNotificationBadge(count) {
                        const badge = document.getElementById('notificationBadge');
                        const countSpan = document.getElementById('notificationCount');
                        const headerCount = document.getElementById('notificationHeaderCount');
                        
                        if (count > 0) {
                            badge.style.display = 'block';
                            countSpan.textContent = count > 99 ? '99+' : count;
                            headerCount.textContent = count > 99 ? '99+' : count;
                        } else {
                            badge.style.display = 'none';
                            headerCount.textContent = '0';
                        }
                    }
                    
                    // Render notifications
                    function renderNotifications(notifications) {
                        const container = document.getElementById('notificationsList');
                        const markAllReadBtn = document.getElementById('markAllReadBtn');
                        
                        if (notifications.length === 0) {
                            container.innerHTML = '<div class="text-center py-4 text-muted">No notifications</div>';
                            markAllReadBtn.style.display = 'none';
                            return;
                        }
                        
                        markAllReadBtn.style.display = 'block';
                        
                        let html = '';
                        notifications.forEach(notif => {
                            const isRead = notif.read_at !== null;
                            const bgClass = isRead ? '' : 'bg-neutral-50';
                            const iconColor = getIconColor(notif.color || 'primary');
                            
                            html += `
                                <a href="${notif.url || 'javascript:void(0)'}" 
                                   class="px-24 py-12 d-flex align-items-start gap-3 mb-2 justify-content-between notification-item ${bgClass}" 
                                   data-notification-id="${notif.id}"
                                   ${notif.url ? '' : 'onclick="markNotificationAsRead(\'' + notif.id + '\', this); return false;"'}>
                                    <div class="text-black hover-bg-transparent hover-text-primary d-flex align-items-center gap-3">
                                        <span class="w-44-px h-44-px ${iconColor} rounded-circle d-flex justify-content-center align-items-center flex-shrink-0">
                                            <iconify-icon icon="${notif.icon || 'iconoir:bell'}" class="icon text-xxl"></iconify-icon>
                                        </span>
                                        <div>
                                            <h6 class="text-md fw-semibold mb-4">${escapeHtml(notif.title)}</h6>
                                            <p class="mb-0 text-sm text-secondary-light text-w-200-px">${escapeHtml(notif.message)}</p>
                                        </div>
                                    </div>
                                    <span class="text-sm text-secondary-light flex-shrink-0">${notif.created_at}</span>
                                </a>
                            `;
                        });
                        
                        container.innerHTML = html;
                        
                        // Add click handlers for notifications with URLs
                        container.querySelectorAll('.notification-item[href]').forEach(item => {
                            item.addEventListener('click', function(e) {
                                if (this.getAttribute('href') !== 'javascript:void(0)') {
                                    markNotificationAsRead(this.dataset.notificationId, this);
                                }
                            });
                        });
                    }
                    
                    // Get icon color class
                    function getIconColor(color) {
                        const colors = {
                            'primary': 'bg-primary-subtle text-primary-main',
                            'success': 'bg-success-subtle text-success-main',
                            'warning': 'bg-warning-subtle text-warning-main',
                            'danger': 'bg-danger-subtle text-danger-main',
                            'info': 'bg-info-subtle text-info-main'
                        };
                        return colors[color] || colors.primary;
                    }
                    
                    // Mark notification as read
                    window.markNotificationAsRead = function(id, element) {
                        fetch(`${APP_URL}/dashboard/notifications/${id}/read`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Content-Type': 'application/json'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success && element) {
                                element.classList.remove('bg-neutral-50');
                            }
                            loadNotifications(); // Reload to update count
                        })
                        .catch(error => console.error('Error marking notification as read:', error));
                    };
                    
                    // Mark all as read
                    document.getElementById('markAllReadBtn')?.addEventListener('click', function(e) {
                        e.preventDefault();
                        fetch(`${APP_URL}/dashboard/notifications/read-all`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Content-Type': 'application/json'
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                loadNotifications();
                            }
                        })
                        .catch(error => console.error('Error marking all as read:', error));
                    });
                    
                    // Escape HTML
                    function escapeHtml(text) {
                        const div = document.createElement('div');
                        div.textContent = text;
                        return div.innerHTML;
                    }
                    
                    // Initial load
                    loadNotifications();
                    
                    // Poll for new notifications every 30 seconds
                    notificationPollInterval = setInterval(loadNotifications, 30000);
                    
                    // Also check when dropdown is opened
                    document.getElementById('notificationDropdown')?.addEventListener('shown.bs.dropdown', function() {
                        loadNotifications();
                    });
                })();
                </script>

                <div class="dropdown">
                    <button class="d-flex justify-content-center align-items-center rounded-circle" type="button"
                        data-bs-toggle="dropdown">
                        @if (Auth::user()->profile_image)
    <img 
        src="{{ asset('storage/' . Auth::user()->profile_image) }}" 
        alt="User image" 
        class="w-40-px h-40-px object-fit-cover rounded-circle">
@else (!empty(Auth::user()->initials))
    <div class="w-40-px h-40-px d-flex align-items-center justify-content-center rounded-circle text-white"
     style="background: linear-gradient(135deg, #5FDEFF, #3BC8FF);">     {{ Auth::user()->initials }}
    </div>
@endif

                    </button>
                    <div class="dropdown-menu to-top dropdown-menu-sm">
                        <div
                            class="py-12 px-16 radius-8 bg-primary-50 mb-16 d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <h6 class="text-lg text-primary-light fw-semibold mb-2">{{  (Auth::user()->name) }}</h6>
                                <span class="text-secondary-light fw-medium text-sm">{{ Auth::user()->email }}</span>
                            </div>
                            <button type="button" class="hover-text-danger">
                                <iconify-icon icon="radix-icons:cross-1" class="icon text-xl"></iconify-icon>
                            </button>
                        </div>
                        <ul class="to-top-list">
                            <li>
                                <a href="{{ route('profile.show') }}"
                                    class="dropdown-item text-black px-0 py-8 hover-bg-transparent hover-text-primary d-flex align-items-center gap-3">
                                    <iconify-icon icon="solar:user-linear" class="icon text-xl"></iconify-icon> My
                                    Profile
                                </a>
                            </li>
                         
                          
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                        class="dropdown-item text-black px-0 py-8 hover-bg-transparent hover-text-danger d-flex align-items-center gap-3">
                                        <iconify-icon icon="lucide:power" class="icon text-xl"></iconify-icon>
                                        Logout
                                    </button>
                                </form>

                            </li>
                        </ul>
                    </div>
                </div><!-- Profile dropdown end -->
            </div>
        </div>
    </div>
</div>