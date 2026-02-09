@extends('layout.layout')

@php
    $title = 'Notifications';
    $subTitle = 'View All Notifications';
    
    $script = <<<'HTML'
<script>
    function markAsRead(notificationId, element) {
        fetch('{{ route('notifications.read', ['id' => ':id']) }}'.replace(':id', notificationId), {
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
                element.classList.remove('notification-unread');
                element.classList.add('notification-read');
                const badge = element.querySelector('.notification-badge');
                if (badge) badge.remove();
                
                // Update unread count
                const unreadBadge = document.getElementById('unreadCountBadge');
                if (unreadBadge) {
                    const currentCount = parseInt(unreadBadge.textContent) || 0;
                    const newCount = Math.max(0, currentCount - 1);
                    if (newCount > 0) {
                        unreadBadge.textContent = newCount;
                    } else {
                        unreadBadge.parentElement?.remove();
                        const markAllBtn = document.getElementById('markAllReadBtn');
                        if (markAllBtn) markAllBtn.style.display = 'none';
                    }
                }
            }
        })
        .catch(error => console.error('Error marking notification as read:', error));
    }

    // Mark all as read
    document.getElementById('markAllReadBtn')?.addEventListener('click', function() {
        if (confirm('Mark all notifications as read?')) {
            const btn = this;
            const originalContent = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
            
            fetch('{{ route('notifications.read-all') }}', {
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
                    // Update all notification items
                    document.querySelectorAll('.notification-item').forEach(item => {
                        item.classList.remove('notification-unread');
                        item.classList.add('notification-read');
                        const badge = item.querySelector('.notification-badge');
                        if (badge) badge.remove();
                    });
                    
                    // Remove unread badge and button
                    const unreadBadge = document.getElementById('unreadCountBadge');
                    if (unreadBadge) unreadBadge.parentElement?.remove();
                    btn.style.display = 'none';
                }
                btn.disabled = false;
                btn.innerHTML = originalContent;
            })
            .catch(error => {
                console.error('Error marking all as read:', error);
                btn.disabled = false;
                btn.innerHTML = originalContent;
            });
        }
    });
</script>
HTML;
@endphp

@section('content')
<div class="card h-100 p-0 radius-12 shadow-sm">
  {{-- Header --}}
  <div class="card-header border-bottom bg-gradient-primary-light py-20 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
    <div class="d-flex align-items-center flex-wrap gap-3">
      <div class="d-flex align-items-center gap-3">
        <div class="w-40-px h-40-px bg-primary-600 rounded-circle d-flex align-items-center justify-content-center shadow-sm">
          <iconify-icon icon="lucide:bell" class="text-white text-lg"></iconify-icon>
        </div>
        <div>
          <h5 class="mb-0 fw-bold notification-title" style="color: #2563eb !important; color: #2563eb !important;">All Notifications</h5>
          <small class="text-secondary-light text-xs">Stay updated with your activities</small>
        </div>
      </div>
      @if($unreadCount > 0)
      <div class="notification-pulse">
        <span class="badge bg-danger-600 text-white border-0 px-16 py-6 text-xs fw-bold radius-pill shadow-sm" id="unreadCountBadge">
          <iconify-icon icon="lucide:circle" class="text-xs me-1" style="font-size: 8px;"></iconify-icon>
          {{ $unreadCount }} Unread
        </span>
      </div>
      @endif
    </div>

    <div class="d-flex align-items-center gap-12">
      {{-- Auth User Avatar: image → initials → default --}}
      @php
          $auth = Auth::user();
          $authHasImage = $auth?->profile_image;
          $authInitials = trim((string) ($auth?->initials ?? ''));
      @endphp

      @if ($authHasImage)
        <img
          src="{{ asset('storage/' . $auth->profile_image) }}"
          alt="User image"
          class="w-40-px h-40-px object-fit-cover rounded-circle border border-neutral-200 shadow-sm">
      @elseif ($authInitials !== '')
        <div
          class="w-40-px h-40-px rounded-circle d-flex align-items-center justify-content-center bg-primary-100 text-primary-700 fw-semibold border border-neutral-200 shadow-sm"
          style="user-select:none;">
          {{ $authInitials }}
        </div>
      @else
        <img
          src="{{ asset('assets/images/user.png') }}"
          alt="Default user"
          class="w-40-px h-40-px object-fit-cover rounded-circle border border-neutral-200 shadow-sm">
      @endif
      
      @if($unreadCount > 0)
      <button type="button" class="btn btn-primary text-sm btn-sm px-20 py-12 radius-8 d-flex align-items-center gap-2 shadow-sm hover-lift" id="markAllReadBtn">
        <iconify-icon icon="lucide:check-circle-2" class="icon text-base"></iconify-icon>
        Mark All as Read
      </button>
      @endif
    </div>
  </div>

  {{-- Body --}}
  <div class="card-body p-24 bg-neutral-50">
    @if($notifications->count() > 0)
      <div class="d-flex flex-column gap-4">
        @foreach($notifications as $notification)
          @php
            $data = $notification->data;
            $isRead = $notification->read_at !== null;
            $iconBg = match($data['color'] ?? 'primary') {
              'primary' => 'bg-gradient-primary',
              'success' => 'bg-gradient-success',
              'warning' => 'bg-gradient-warning',
              'danger' => 'bg-gradient-danger',
              'info' => 'bg-gradient-info',
              default => 'bg-gradient-primary'
            };
            $iconText = match($data['color'] ?? 'primary') {
              'primary' => 'text-white',
              'success' => 'text-white',
              'warning' => 'text-white',
              'danger' => 'text-white',
              'info' => 'text-white',
              default => 'text-white'
            };
            $cardBg = match($data['color'] ?? 'primary') {
              'primary' => $isRead ? 'bg-white' : 'bg-primary-50',
              'success' => $isRead ? 'bg-white' : 'bg-success-50',
              'warning' => $isRead ? 'bg-white' : 'bg-warning-50',
              'danger' => $isRead ? 'bg-white' : 'bg-danger-50',
              'info' => $isRead ? 'bg-white' : 'bg-info-50',
              default => $isRead ? 'bg-white' : 'bg-primary-50'
            };
            $borderColor = match($data['color'] ?? 'primary') {
              'primary' => $isRead ? 'border-neutral-200' : 'border-primary-300',
              'success' => $isRead ? 'border-neutral-200' : 'border-success-300',
              'warning' => $isRead ? 'border-neutral-200' : 'border-warning-300',
              'danger' => $isRead ? 'border-neutral-200' : 'border-danger-300',
              'info' => $isRead ? 'border-neutral-200' : 'border-info-300',
              default => $isRead ? 'border-neutral-200' : 'border-primary-300'
            };
          @endphp
          
          <a href="{{ $data['url'] ?? 'javascript:void(0)' }}" 
             class="notification-item notification-card d-flex align-items-start gap-20 p-20 radius-16 {{ $cardBg }} border {{ $borderColor }} {{ $isRead ? 'notification-read' : 'notification-unread' }} transition-all-300 text-decoration-none shadow-sm"
             data-notification-id="{{ $notification->id }}"
             onclick="markAsRead('{{ $notification->id }}', this); return true;">
            
            {{-- Icon with gradient --}}
            <div class="flex-shrink-0">
              <div class="notification-icon-wrapper w-56-px h-56-px {{ $iconBg }} rounded-12 d-flex justify-content-center align-items-center shadow-md position-relative">
                <iconify-icon icon="{{ $data['icon'] ?? 'lucide:bell' }}" class="{{ $iconText }} text-xl"></iconify-icon>
                @if(!$isRead)
                  <span class="notification-dot position-absolute top-0 end-0 bg-danger-600 rounded-circle border border-white" style="width: 12px; height: 12px;"></span>
                @endif
              </div>
            </div>

            {{-- Content --}}
            <div class="flex-grow-1" style="min-width: 0;">
              <div class="d-flex justify-content-between align-items-start mb-10 gap-3">
                <h6 class="mb-0 fw-bold text-primary-900 ">
                  {{ $data['title'] ?? 'Notification' }}
                </h6>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                  @if(!$isRead)
                    <span class="notification-badge badge bg-primary-600 text-white px-10 py-4 text-xs fw-bold radius-pill shadow-sm pulse-animation">New</span>
                  @endif
                  <small class="text-secondary-light text-xs fw-medium d-flex align-items-center gap-1">
                    <iconify-icon icon="lucide:clock" class="text-xs"></iconify-icon>
                    {{ $notification->created_at->diffForHumans() }}
                  </small>
                </div>
              </div>
              
              <p class="mb-12 text-secondary-light text-sm line-height-1-7 fw-medium">
                {{ $data['message'] ?? '' }}
              </p>
              
              @if(isset($data['project_name']) || isset($data['task_name']))
                <div class="d-flex align-items-center flex-wrap gap-16 mt-12">
                  @if(isset($data['project_name']))
                    <div class="notification-tag d-flex align-items-center gap-2 bg-white px-12 py-6 radius-8 border border-neutral-200 shadow-sm">
                      <iconify-icon icon="lucide:folder" class="text-primary-600 text-base"></iconify-icon>
                      <span class="text-xs text-primary-700 fw-semibold">{{ $data['project_name'] }}</span>
                    </div>
                  @endif
                  @if(isset($data['task_name']))
                    <div class="notification-tag d-flex align-items-center gap-2 bg-white px-12 py-6 radius-8 border border-neutral-200 shadow-sm">
                      <iconify-icon icon="lucide:check-square" class="text-success-600 text-base"></iconify-icon>
                      <span class="text-xs text-success-700 fw-semibold">{{ $data['task_name'] }}</span>
                    </div>
                  @endif
                </div>
              @endif
            </div>

            {{-- Arrow Icon --}}
            <div class="flex-shrink-0 d-flex align-items-center">
              <div class="arrow-wrapper w-32-px h-32-px rounded-circle bg-neutral-100 d-flex align-items-center justify-content-center">
                <iconify-icon icon="lucide:chevron-right" class="text-base" style="color: #2563eb;"></iconify-icon>
              </div>
            </div>
          </a>
        @endforeach
      </div>
      
      {{-- Pagination --}}
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-32 pt-24 border-top border-neutral-200">
        <span class="text-secondary-light text-sm fw-medium">
          Showing
          @if($notifications->count())
            <span class="text-primary-600 fw-bold">{{ ($notifications->currentPage() - 1) * $notifications->perPage() + 1 }}</span>
            to
            <span class="text-primary-600 fw-bold">{{ ($notifications->currentPage() - 1) * $notifications->perPage() + $notifications->count() }}</span>
            of
            <span class="text-primary-600 fw-bold">{{ $notifications->total() }}</span>
            entries
          @else
            0 entries
          @endif
        </span>
        @if(method_exists($notifications, 'links'))
          <x-pagination :paginator="$notifications" />
        @endif
      </div>
    @else
      {{-- Empty State --}}
      <div class="text-center py-80">
        <div class="empty-state-icon bg-gradient-primary-light w-120-px h-120-px rounded-circle d-flex align-items-center justify-content-center mx-auto mb-24 shadow-lg">
          <iconify-icon icon="lucide:bell-off" class="text-primary-600 text-6xl"></iconify-icon>
        </div>
        <h5 class="text-neutral-800 fw-bold mb-12">No Notifications Found</h5>
        <p class="text-neutral-500 mb-0 text-sm">You're all caught up! When you receive notifications, they will appear here.</p>
      </div>
    @endif
  </div>
</div>

<style>
/* Title Styles - Override .text-base white color with higher specificity */
.notification-title {
  color: #2563eb !important;
}

h5.notification-title {
  color: #2563eb !important;
}

.card-header h5.notification-title {
  color: #2563eb !important;
}

.card-header .notification-title.text-base {
  color: #2563eb !important;
}

h5.notification-title.text-base {
  color: #2563eb !important;
}

.notification-title.text-base {
  color: #2563eb !important;
}

/* More specific selector to override .text-base */
.card-header h5.notification-title.text-base {
  color: #2563eb !important;
}

div.card-header div h5.notification-title.text-base {
  color: #2563eb !important;
}

/* Direct override for any element with notification-title */
[class*="notification-title"].text-base {
  color: #2563eb !important;
}

/* Card Styles */
.notification-card {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  overflow: hidden;
}

.notification-card::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 0;
  background: linear-gradient(90deg, rgba(99, 102, 241, 0.1), transparent);
  transition: width 0.3s ease;
}

.notification-card:hover::before {
  width: 4px;
}

.notification-card:hover {
  transform: translateY(-4px) scale(1.01);
  box-shadow: 0 12px 24px rgba(99, 102, 241, 0.15) !important;
  border-color: var(--primary-400) !important;
}

.notification-unread {
  position: relative;
  animation: slideIn 0.4s ease-out;
}

.notification-unread::after {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 5px;
  height: 70%;
  background: linear-gradient(180deg, var(--primary-600), var(--primary-400));
  border-radius: 0 8px 8px 0;
  box-shadow: 0 0 8px rgba(99, 102, 241, 0.4);
}

.notification-read {
  opacity: 0.85;
}

/* Icon Styles */
.notification-icon-wrapper {
  transition: all 0.3s ease;
  position: relative;
}

.notification-card:hover .notification-icon-wrapper {
  transform: scale(1.1) rotate(5deg);
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2) !important;
}

.notification-dot {
  animation: pulse 2s infinite;
}

/* Badge Animation */
.pulse-animation {
  animation: pulse-badge 2s infinite;
}

@keyframes pulse-badge {
  0%, 100% {
    transform: scale(1);
    opacity: 1;
  }
  50% {
    transform: scale(1.05);
    opacity: 0.9;
  }
}

/* Arrow Animation */
.arrow-wrapper {
  transition: all 0.3s ease;
}

.arrow-wrapper iconify-icon {
  color: #2563eb !important;
}

.notification-card:hover .arrow-wrapper {
  background: #2563eb !important;
  transform: translateX(4px);
}

.notification-card:hover .arrow-wrapper iconify-icon {
  color: white !important;
}

/* Tag Styles */
.notification-tag {
  transition: all 0.2s ease;
}

.notification-card:hover .notification-tag {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

/* Gradient Backgrounds */
.bg-gradient-primary {
  background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
}

.bg-gradient-success {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
}

.bg-gradient-warning {
  background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
}

.bg-gradient-danger {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
}

.bg-gradient-info {
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
}

.bg-gradient-primary-light {
  background: linear-gradient(135deg, #f5f7ff 0%, #eef2ff 100%);
}

/* Animations */
@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(-20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
    transform: scale(1);
  }
  50% {
    opacity: 0.7;
    transform: scale(1.2);
  }
}

.notification-pulse {
  animation: pulse-badge 2s infinite;
}

/* Hover Effects */
.hover-lift:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 16px rgba(99, 102, 241, 0.3) !important;
}

.transition-all-300 {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Empty State */
.empty-state-icon {
  animation: float 3s ease-in-out infinite;
}

@keyframes float {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-10px);
  }
}

/* Responsive */
@media (max-width: 768px) {
  .notification-card {
    padding: 16px !important;
    gap: 12px !important;
  }
  
  .notification-icon-wrapper {
    width: 48px !important;
    height: 48px !important;
  }
}
</style>
@endsection

