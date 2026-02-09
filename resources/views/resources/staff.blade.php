@extends('layout.layout')

@php
    $title    = 'Staff';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center" style="gap: 0;">
                <form class="navbar-search" method="GET" action="{{ route('staff.index') }}" id="searchForm">
                    <input name="search" type="text" class="bg-base h-40-px w-auto" placeholder="Search staff" value="{{ request('search') }}">
                    <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                </form>
                <button type="submit" form="searchForm" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
                    <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                </button>
            </div>
            <a href="{{ route('staff.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                <span>Clear Filter</span>
            </a>
        </div>

        @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('RM Head'))
        <div class="d-flex gap-2">
                <!-- Import Staff Button -->
                <button type="button" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#bulkImportModal">
                   <iconify-icon icon="lucide:upload-cloud" class="icon text-xl line-height-1"></iconify-icon>
                   Import
                </button>
                <a href="{{ route('staff.create') }}" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                    Add New Staff
                </a>
        </div>
        @endif
    </div>

    <div class="card-body p-24">
        @if(session('success'))
            <div class="alert alert-success radius-8">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger radius-8">{{ session('error') }}</div>
        @endif

        @if(session('warning') && session('planned_projects_warning'))
            @php
                $warningData = session('planned_projects_warning');
            @endphp
            <div class="alert alert-warning radius-8">
                <div class="d-flex align-items-start gap-3">
                    <iconify-icon icon="mdi:alert" class="text-warning" style="font-size: 24px; flex-shrink: 0;"></iconify-icon>
                    <div class="flex-grow-1">
                        <h6 class="fw-semibold mb-2">Warning: Planned Projects Assignment</h6>
                        <p class="mb-2">{{ $warningData['message'] }}</p>
                        <p class="mb-3"><strong>Projects:</strong> {{ implode(', ', $warningData['projects']) }}</p>
                        <form action="{{ route('staff.destroy', $warningData['staff_id']) }}" method="POST" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="confirm_delete" value="1">
                            <button type="submit" class="btn btn-sm btn-danger">
                                <iconify-icon icon="fluent:delete-24-regular" class="icon"></iconify-icon>
                                Delete Anyway & Unassign from Projects
                            </button>
                            <a href="{{ route('staff.index') }}" class="btn btn-sm btn-secondary ms-2">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        @elseif(session('warning'))
            <div class="alert alert-warning radius-8">{{ session('warning') }}</div>
        @endif

        @if($staff->count() > 0)
            <div class="table-responsive scroll-sm">
                <table id="staffTable" class="table bordered-table sm-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">
                                <div class="d-flex align-items-center gap-10">
                                    <div class="form-check style-check d-flex align-items-center">
                                        <input class="form-check-input radius-4 border input-form-dark" type="checkbox" id="selectAll">
                                    </div>
                                    S.L
                                </div>
                            </th>
                            <th scope="col">Name / Email</th>
                            <th scope="col">Country / City</th>
                            <th scope="col">Address</th>
                            <th scope="col" class="text-center">Role</th>
                           
                            <th scope="col" class="text-center">Assigned Team</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($staff as $index => $member)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border border-neutral-400" type="checkbox" value="{{ $member->id }}">
                                        </div>
                                        {{ $staff->firstItem() + $index }}
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-16">
                                        @if($member->profile_image)
                                            <img src="{{ asset('storage/'.$member->profile_image) }}" alt="Avatar" style="width:44px;height:44px;border-radius:50%;object-fit:cover;">
                                        @else
                                            <div style="width:44px;height:44px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;font-weight:700;">
                                                {{ $member->initials }}
                                            </div>
                                        @endif 
                                        <div class="flex-grow-1">
                                            <span class="text-md mb-0 fw-medium text-secondary-light d-block">{{ $member->name }}</span>
                                            <span class="text-sm text-secondary-light">{{ $member->email }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="text-secondary-light">{{ $member->country ?? 'N/A' }}</span>
                                        <span class="text-sm text-secondary-light">{{ $member->city ?? 'N/A' }}</span>
                                    </div>
                                </td>
                                <td>{{ $member->address ?? 'N/A' }}</td>
                                <td class="text-center">
                                    {{ $member->roles->pluck('name')->implode(', ') }}
                                </td>
                               
                                <td class="text-center">
                                    @php
                                        $memberRoles = $member->roles->pluck('name')->map(function($role) {
                                            return strtolower($role);
                                        });
                                        $isRmHead = $memberRoles->contains('rm head');
                                        $isResourceManager = $memberRoles->contains('resource manager');
                                        $isProjectManager = $memberRoles->contains('project manager');
                                    @endphp
                                    
                                    @if($isRmHead)
                                        <span class="text-muted">-</span>
                                    @elseif($member->teams->count() > 0)
                                        <div class="d-flex flex-column gap-1 align-items-center">
                                            @foreach($member->teams as $team)
                                                <span class="badge bg-info mb-1 d-inline-block" 
                                                      title="Team: {{ $team->name }}@if($team->resourceManager) | RM: {{ $team->resourceManager->name }}@endif">
                                                    {{ $team->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        @if(auth()->user()->hasRole('RM Head') || (auth()->user()->hasRole('admin') && auth()->user()->type !== 'partner') || auth()->user()->hasRole('Resource Manager'))
                                        <button type="button" 
                                                class="btn btn-sm btn-link p-0 text-primary"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#addToTeamModal"
                                                data-staff-id="{{ $member->id }}"
                                                data-staff-name="{{ $member->name }}"
                                                title="Assign Team">
                                            <iconify-icon icon="mdi:account-plus" class="text-primary"></iconify-icon>
                                            <span class="text-muted text-sm">Assign Team</span>
                                        </button>
                                        @else
                                        <span class="text-muted text-sm">No Team</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($member->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                        <a href="{{ route('staff.show', $member) }}" 
                                           class="bg-info-focus text-info-600 bg-hover-info-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                           title="View">
                                            <iconify-icon icon="lucide:eye" class="menu-icon"></iconify-icon>
                                        </a>
                                        @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('RM Head'))
                                        <a href="{{ route('staff.edit', $member) }}" 
                                           class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                           title="Edit">
                                            <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                        </a>
                                        @endif
                                        @if((auth()->user()->hasRole('admin') || auth()->user()->hasRole('super-admin')) && !$member->hasRole('admin') && !$member->hasRole('super-admin'))
                                        <button type="button" 
                                                class="bg-warning-focus text-warning-600 bg-hover-warning-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle border-0"
                                                onclick="loginAsUser({{ $member->id }}, '{{ addslashes($member->name) }}', event)"
                                                title="Login as {{ $member->name }}">
                                            <iconify-icon icon="mdi:login" class="menu-icon"></iconify-icon>
                                        </button>
                                        @endif
                                        <!-- @if($teams->count() > 0)
                                            @if($member->teams->count() > 0)
                                                <button type="button" 
                                                        class="bg-secondary-focus text-secondary-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                        disabled
                                                        title="Already assigned to team: {{ $member->teams->pluck('name')->implode(', ') }}"
                                                        data-bs-toggle="tooltip" data-bs-placement="top">
                                                    <iconify-icon icon="mdi:account-check" class="menu-icon"></iconify-icon>
                                                </button>
                                            @else
                                                <button type="button" 
                                                        class="bg-warning-focus text-warning-600 bg-hover-warning-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                        data-bs-toggle="modal" data-bs-target="#addToTeamModal"
                                                        data-staff-id="{{ $member->id }}" data-staff-name="{{ $member->name }}"
                                                        title="Add to Team">
                                                    <iconify-icon icon="mdi:account-plus" class="menu-icon"></iconify-icon>
                                                </button>
                                            @endif
                                        @endif -->
                                        @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('RM Head'))
                                        <form action="{{ route('staff.destroy', $member) }}" method="POST" class="d-inline" 
                                              onsubmit="return confirm('Are you sure you want to delete this staff member?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                    title="Delete">
                                                <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
            <span>
                Showing
                @if($staff->count())
                {{ ($staff->currentPage() - 1) * $staff->perPage() + 1 }}
                to
                {{ ($staff->currentPage() - 1) * $staff->perPage() + $staff->count() }}
                of
                {{ $staff->total() }}
                entries
                @else
                0 entries
                @endif
            </span>
            <x-pagination :paginator="$staff" />
        </div>
        @else
            <div class="text-center py-5">
                <div class="mb-4">
                    <iconify-icon icon="lucide:users" class="text-muted" style="font-size: 3rem;"></iconify-icon>
                </div>
                <h5 class="text-muted">No Staff Members Found</h5>
                <p class="text-muted">Get started by adding your first staff member.</p>
                @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('RM Head'))
                <a href="{{ route('staff.create') }}" class="btn btn-primary">
                    <iconify-icon icon="ic:baseline-plus" class="me-2"></iconify-icon>
                    Add First Staff Member
                </a>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- ===================== BULK IMPORT MODAL ===================== --}}
<div class="modal fade" id="bulkImportModal" tabindex="-1" aria-labelledby="bulkImportLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-24 px-24 border-bottom">
        <div>
            <h5 class="modal-title fw-bold text-primary-900" id="bulkImportLabel">Bulk Import Staff</h5>
            <p class="text-sm text-secondary-light mb-0 mt-1">Easily add multiple staff members at once using an Excel template.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-32">
        <div class="row g-4">
            <!-- Left Side: Upload & Instructions -->
            <div class="col-lg-5 border-end">
                <div class="pe-lg-4">
                    <h6 class="fw-semibold text-primary-900 mb-16">1. Download Template</h6>
                    <div class="p-20 bg-neutral-50 radius-12 border border-neutral-200 mb-32">
                        <div class="d-flex align-items-center gap-3">
                            <div class="w-48-px h-48-px rounded-circle bg-success-50 text-success-600 d-flex align-items-center justify-content-center text-xl">
                                <iconify-icon icon="lucide:file-spreadsheet"></iconify-icon>
                            </div>
                            <div>
                                <h6 class="text-sm fw-semibold text-primary-900 mb-4">Excel Template</h6>
                                <p class="text-xs text-secondary-light mb-0">Contains required columns and example data.</p>
                            </div>
                            <button type="button" class="btn btn-outline-success btn-sm ms-auto d-flex align-items-center gap-2" onclick="downloadStaffTemplate()">
                                <iconify-icon icon="lucide:download"></iconify-icon> Download
                            </button>
                        </div>
                    </div>

                    <h6 class="fw-semibold text-primary-900 mb-16">2. Upload Filled File</h6>
                    <div class="upload-area p-32 border border-dashed border-primary-200 radius-12 bg-primary-50 text-center position-relative mb-24 transition-all hover-border-primary-400">
                        <input type="file" class="position-absolute top-0 start-0 w-100 h-100 opacity-0 cursor-pointer" id="importStaffFile" accept=".xlsx, .xls">
                        <div class="d-flex flex-column align-items-center justify-content-center">
                            <div class="w-64-px h-64-px rounded-circle bg-white text-primary-600 d-flex align-items-center justify-content-center text-3xl shadow-sm mb-16">
                                <iconify-icon icon="lucide:upload-cloud"></iconify-icon>
                            </div>
                            <h6 class="fw-semibold text-primary-900 mb-8">Click to upload or drag & drop</h6>
                            <p class="text-xs text-secondary-light mb-0">Supported formats: .xlsx, .xls</p>
                        </div>
                    </div>

                    <div class="alert alert-info d-flex align-items-start gap-3 radius-8 border-0 bg-info-50 text-info-800">
                        <iconify-icon icon="mdi:information-box-outline" class="text-xl mt-1"></iconify-icon>
                        <ul class="mb-0 ps-3 text-sm">
                            <li><strong>Name, Email, Role</strong> are required.</li>
                            <li><strong>Passwords</strong> must match if provided.</li>
                            <li><strong>Hourly Rate</strong> is numeric.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Right Side: Preview -->
            <div class="col-lg-7">
                <div class="d-flex justify-content-between align-items-center mb-16">
                     <h6 class="fw-semibold text-primary-900 mb-0">3. Preview & Confirm</h6>
                     <span id="previewStaffCount" class="badge bg-neutral-100 text-neutral-600 radius-pill px-12 py-6 text-xs fw-medium border border-neutral-200">
                        No file uploaded
                     </span>
                </div>

                <div class="border radius-12 overflow-hidden bg-white" style="height: 400px; position: relative;">
                    <!-- Table Preview -->
                    <div id="importStaffPreview" class="table-responsive h-100 scroll-sm">
                        <table class="table table-hover table-sm mb-0 align-middle">
                            <thead class="bg-neutral-50 sticky-top z-1">
                                <tr>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase ps-20">Name</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Email</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Role</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase text-end pe-20">Status</th>
                                </tr>
                            </thead>
                            <tbody id="previewStaffTableBody">
                                <!-- Preview rows -->
                                <tr id="previewStaffPlaceholder">
                                    <td colspan="4" class="text-center py-20 text-secondary-light">
                                        <div class="d-flex flex-column align-items-center justify-content-center">
                                            <iconify-icon icon="lucide:table-2" class="text-3xl mb-2 opacity-50"></iconify-icon>
                                            <span>Upload a file to preview data</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div id="importStaffErrors" class="alert alert-danger bg-danger-50 text-danger-800 border-0 radius-8 mt-16 d-flex align-items-start gap-3" style="display: none;">
                    <iconify-icon icon="lucide:alert-circle" class="text-xl mt-1 flex-shrink-0"></iconify-icon>
                    <div>
                        <h6 class="alert-heading text-sm fw-bold mb-1">Validation Issues Found</h6>
                        <ul id="errorStaffList" class="mb-0 ps-3 text-xs"></ul>
                    </div>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer border-top py-16 px-24 bg-neutral-50 radius-bottom-16">
        <button type="button" class="btn btn-outline-secondary px-20" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary px-24 d-flex align-items-center gap-2" id="executeStaffImportBtn" onclick="executeStaffImport()" disabled>
            <iconify-icon icon="lucide:check-circle"></iconify-icon> Import Data
        </button>
      </div>
    </div>
  </div>
</div>



@endsection

@push('scripts')
<script>


    // Template Download (if not defined elsewhere)
    if (typeof downloadStaffTemplate !== 'function') {
        window.downloadStaffTemplate = function() {
            // Re-using logic from existing script if possible, or defined here
            // The existing script likely has this function or similar logic. 
            // I observed 'downloadStaffTemplate' being called in my modal HTML.
            // I need to check if 'downloadStaffTemplate' is defined in the file later.
            // Based on previous view, it WAS NOT defined in lines 1000+, but 'processStaffImportFile' was.
            // I will define it if missing.
             const template = [
                {
                    'Name': 'John Doe',
                    'Email': 'john@example.com',
                    'Role': 'Team',
                    'Password': 'password123',
                    'Confirm Password': 'password123',
                    'Hourly Rate': '15.50',
                    'Address': '123 Main St, New York',
                    'City': 'New York',
                    'Country': 'USA'
                }
            ];
            const wb = XLSX.utils.book_new();
            const ws = XLSX.utils.json_to_sheet(template);
            XLSX.utils.book_append_sheet(wb, ws, "Staff_Template");
            XLSX.writeFile(wb, "Staff_Import_Template.xlsx");
        }
    }
</script>
<script>
// Get app URL from environment
const APP_URL = @json(config('app.url'));

document.addEventListener('DOMContentLoaded', function() {
    // Initialize Bootstrap tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Prevent any accidental form submissions to wrong routes
    document.addEventListener('submit', function(e) {
        // If this is the add to team form, let our specific handler deal with it
        if (e.target.id === 'addToTeamForm') {
            return; // Let the specific handler deal with it
        }
        
        // For other forms, ensure they don't interfere
        console.log('Form submission detected:', {
            formId: e.target.id,
            action: e.target.action,
            method: e.target.method
        });
    });

    // Role update functionality
    document.querySelectorAll('.role-option').forEach(option => {
        option.addEventListener('click', function() {
            const newRole = this.getAttribute('data-role');
            const button = this.closest('.dropdown').querySelector('.role-button');
            const staffId = button.getAttribute('data-staff-id');
            
            // Update button text
            button.textContent = newRole;
            button.setAttribute('data-current-role', newRole);
            
            // Send AJAX request to update role
            fetch(`${APP_URL}/dashboard/staff/${staffId}/update-role`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ role: newRole })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const contentType = response.headers.get("content-type");
                if (contentType && contentType.includes("application/json")) {
                    return response.json();
                } else {
                    throw new Error("Response is not JSON");
                }
            })
            .then(data => {
                if (data.success) {
                    // Show success message
                    showAlert('Role updated successfully!', 'success');
                } else {
                    // Show error message
                    showAlert(data.message || 'Failed to update role', 'error');
                    // Revert button text
                    button.textContent = button.getAttribute('data-current-role');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while updating role', 'error');
                // Revert button text
                button.textContent = button.getAttribute('data-current-role');
            });
        });
    });

    // Per page select functionality
    const perPageSelect = document.getElementById('perPageSelect');
    if (perPageSelect) {
        perPageSelect.addEventListener('change', function() {
            const url = new URL(window.location);
            url.searchParams.set('per_page', this.value);
            window.location.href = url.toString();
        });
    }

    // Select all functionality
    const selectAllCheckbox = document.getElementById('selectAll');
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('tbody input[type="checkbox"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }

    // Handle modal show event to set staff_id
    const addToTeamModal = document.getElementById('addToTeamModal');
    if (addToTeamModal) {
        addToTeamModal.addEventListener('show.bs.modal', function() {
            // Set staff_id when modal is about to show
            if (window.currentStaffId) {
                const staffIdInput = document.getElementById('staffIdInput');
                if (staffIdInput) {
                    staffIdInput.value = window.currentStaffId;
                 
                }
            }
        });
        
        addToTeamModal.addEventListener('shown.bs.modal', function() {
            // Set staff_id when modal is fully shown
            if (window.currentStaffId) {
                const staffIdInput = document.getElementById('staffIdInput');
                if (staffIdInput) {
                    staffIdInput.value = window.currentStaffId;
                  
                }
            }
        });

        // Handle team selection change to show team info
        const teamSelect = document.getElementById('teamSelect');
        const teamInfoDisplay = document.getElementById('teamInfoDisplay');
        const selectedTeamName = document.getElementById('selectedTeamName');
        const selectedRmName = document.getElementById('selectedRmName');

        if (teamSelect && teamInfoDisplay && selectedTeamName && selectedRmName) {
            teamSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                
                if (this.value && selectedOption) {
                    const teamName = selectedOption.getAttribute('data-team-name') || '';
                    const rmName = selectedOption.getAttribute('data-resource-manager-name') || 'Unassigned';
                    
                    selectedTeamName.textContent = teamName;
                    selectedRmName.textContent = rmName;
                    teamInfoDisplay.style.display = 'block';
                } else {
                    teamInfoDisplay.style.display = 'none';
                }
            });
        }

        // Reset team info when modal closes
        addToTeamModal.addEventListener('hidden.bs.modal', function() {
            if (teamSelect) {
                teamSelect.value = '';
            }
            if (teamInfoDisplay) {
                teamInfoDisplay.style.display = 'none';
            }
            if (selectedTeamName) {
                selectedTeamName.textContent = '';
            }
            if (selectedRmName) {
                selectedRmName.textContent = '';
            }
        });
    }
});



function showAlert(message, type) {
    let alertClass;
    switch(type) {
        case 'success':
            alertClass = 'alert-success';
            break;
        case 'warning':
            alertClass = 'alert-warning';
            break;
        case 'danger':
        case 'error':
            alertClass = 'alert-danger';
            break;
        default:
            alertClass = 'alert-info';
    }
    
    const alertHtml = `<div class="alert ${alertClass} radius-8 alert-dismissible fade show" role="alert">
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
    
    // Insert alert at the top of the card body
    const cardBody = document.querySelector('.card-body');
    cardBody.insertAdjacentHTML('afterbegin', alertHtml);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        const alert = cardBody.querySelector('.alert');
        if (alert) {
            alert.remove();
        }
    }, 5000);
}

// Add to Team functionality
document.addEventListener('click', function(e) {
    // Handle disabled buttons (staff already in team)
    if (e.target.closest('button[disabled]') && e.target.closest('button[disabled]').title.includes('Already assigned to team')) {
        e.preventDefault();
        const button = e.target.closest('button[disabled]');
        const teamNames = button.title.replace('Already assigned to team: ', '');
        showAlert(`This staff member is already assigned to team(s): ${teamNames}`, 'warning');
        return;
    }
    
    // Handle active "Add to Team" buttons
    if (e.target.closest('[data-bs-target="#addToTeamModal"]')) {
        const button = e.target.closest('[data-bs-target="#addToTeamModal"]');
        const staffId = button.getAttribute('data-staff-id');
        const staffName = button.getAttribute('data-staff-name');
        
        console.log('Button clicked:', {
            button: button,
            staffId: staffId,
            staffName: staffName,
            dataStaffId: button.getAttribute('data-staff-id'),
            dataStaffName: button.getAttribute('data-staff-name')
        });
        
       
        
        // Store staff info globally for later use
        window.currentStaffId = staffId;
        window.currentStaffName = staffName;
        
        // Set staff_id immediately in the form
        const staffIdInput = document.getElementById('staffIdInput');
        if (staffIdInput) {
            staffIdInput.value = staffId;
            console.log('Staff ID set immediately:', staffIdInput.value);
           
        } else {
            alert('Staff ID input not found!');
        }
        
        // Also set it after a small delay to ensure modal is loaded
        setTimeout(() => {
            const delayedStaffIdInput = document.getElementById('staffIdInput');
            if (delayedStaffIdInput) {
                delayedStaffIdInput.value = staffId;
               
            }
        }, 100);
        
        // Clear any previous errors
        const modalErrors = document.getElementById('modalErrors');
        if (modalErrors) {
            modalErrors.style.display = 'none';
            modalErrors.innerHTML = '';
        }
        
        // Update modal with staff info
        const staffNameDisplay = document.getElementById('staffNameDisplay');
        if (staffNameDisplay) {
            staffNameDisplay.textContent = staffName;
        }
        
        // Reset team select and hide team info
        const teamSelect = document.getElementById('teamSelect');
        const teamInfoDisplay = document.getElementById('teamInfoDisplay');
        if (teamSelect) {
            teamSelect.value = '';
        }
        if (teamInfoDisplay) {
            teamInfoDisplay.style.display = 'none';
        }
        
        // Load teams for this staff member
        loadTeamsForStaff(staffId);
    }
});

function loadTeamsForStaff(staffId) {
    fetch(`${APP_URL}/dashboard/staff/${staffId}/teams`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.includes("application/json")) {
                return response.json();
            } else {
                throw new Error("Response is not JSON");
            }
        })
        .then(data => {
            const teamSelect = document.getElementById('teamSelect');
            if (!teamSelect) return;
            
            teamSelect.innerHTML = '<option value="">Select a team...</option>';
            
            if (data.success && data.teams) {
                data.teams.forEach(team => {
                    const option = document.createElement('option');
                    option.value = team.id;
                    option.textContent = team.name;
                    // Add attributes for info display
                    option.setAttribute('data-team-name', team.name);
                    const rmName = team.resource_manager ? team.resource_manager.name : 'Unassigned';
                    option.setAttribute('data-resource-manager-name', rmName);
                    option.setAttribute('data-resource-manager-id', team.resource_manager_id || '');
                    
                    teamSelect.appendChild(option);
                });
            } else {
                teamSelect.innerHTML = '<option value="">No teams available</option>';
            }
        })
        .catch(error => {
            console.error('Error loading teams:', error);
            const teamSelect = document.getElementById('teamSelect');
            if (teamSelect) {
                teamSelect.innerHTML = '<option value="">Error loading teams</option>';
            }
        });
}

// Login as user functionality
function loginAsUser(userId, userName, event) {
    if (!confirm(`Are you sure you want to login as ${userName}?`)) {
        return;
    }

    // Show loading state
    const button = event ? event.target.closest('button') : document.querySelector(`button[onclick*="${userId}"]`);
    const originalHTML = button.innerHTML;
    button.innerHTML = '<iconify-icon icon="lucide:loader-2" class="menu-icon animate-spin"></iconify-icon>';
    button.disabled = true;

    fetch(`${APP_URL}/login-as/${userId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(data => {
                throw new Error(data.message || 'Failed to login as user');
            });
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            // Redirect to dashboard after short delay
            setTimeout(() => {
                window.location.href = data.redirect || `${APP_URL}/dashboard`;
            }, 1000);
        } else {
            showAlert(data.message || 'Failed to login as user', 'danger');
            button.innerHTML = originalHTML;
            button.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert(error.message || 'An error occurred while logging in as user', 'danger');
        button.innerHTML = originalHTML;
        button.disabled = false;
    });
}

// Handle form submission - specifically for add to team form
document.addEventListener('submit', function(e) {
    // Only handle the add to team form
    if (e.target.id === 'addToTeamForm') {
        e.preventDefault();
        e.stopPropagation();
        
        const formData = new FormData(e.target);
        let staffId = formData.get('staff_id');
        const teamId = formData.get('team_id');
        
        // Fallback to global staff_id if form data is empty
        if (!staffId || staffId === '') {
            staffId = window.currentStaffId;
            console.log('Using fallback staff_id:', staffId);
        }
        
        console.log('Add to Team form submitted:', { 
            staffId, 
            teamId, 
            action: e.target.action,
            staffIdInputElement: document.getElementById('staffIdInput'),
            staffIdInputValue: document.getElementById('staffIdInput').value,
            globalStaffId: window.currentStaffId
        });
        
        
        if (!teamId) {
            showAlert('Please select a team', 'danger');
            return;
        }
        
        if (!staffId || staffId === '') {
            console.error('Staff ID is missing or empty:', staffId);
            showAlert('Staff ID is missing. Please try again.', 'danger');
            return;
        }
        
        // Update the form data with the correct staff_id
        formData.set('staff_id', staffId);
        
        // Show loading state
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<iconify-icon icon="lucide:loader-2" class="me-2 animate-spin"></iconify-icon>Adding...';
        submitBtn.disabled = true;
        
        fetch(e.target.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.includes("application/json")) {
                return response.json();
            } else {
                throw new Error("Response is not JSON");
            }
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                showAlert(data.message, 'success');
                // Close modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('addToTeamModal'));
                modal.hide();
                // Reload the page to show updated team members
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('An error occurred while adding staff to team', 'danger');
        })
        .finally(() => {
            // Restore button state
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    }
});

</script>
@endpush

{{-- Add to Team Modal --}}
<div class="modal fade" id="addToTeamModal" tabindex="-1" aria-labelledby="addToTeamLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="addToTeamLabel">Add Staff to Team</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-24">
                <!-- Clear any previous validation errors -->
                <div id="modalErrors" class="alert alert-danger" style="display: none;"></div>
                
                <form id="addToTeamForm" action="{{ route('staff.assign-team') }}" method="POST" novalidate data-form-type="add-to-team" data-route="add-to-team" data-unique="add-to-team-form">
                    @csrf
                    <input type="hidden" id="staffIdInput" name="staff_id" value="">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Staff Member</label>
                        <div class="form-control radius-8 bg-light" id="staffNameDisplay" style="border: 1px solid #e2e8f0;">
                            <!-- Staff name will be populated by JavaScript -->
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Select Team</label>
                        <select class="form-control radius-8" id="teamSelect" name="team_id" required>
                            <option value="">Select Team...</option>
                            @foreach($teams as $team)
                                <option value="{{ $team->id }}" 
                                        data-team-name="{{ $team->name }}"
                                        data-resource-manager-name="{{ $team->resourceManager->name ?? 'Unassigned' }}"
                                        data-resource-manager-id="{{ $team->resource_manager_id ?? '' }}">
                                    {{ $team->name }}
                                    @if($team->resourceManager)
                                        - RM: {{ $team->resourceManager->name }}
                                    @else
                                        - RM: Unassigned
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3" id="teamInfoDisplay" style="display: none;">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Team Information</label>
                        <div class="p-3 bg-light rounded">
                            <div class="mb-2">
                                <strong>Team Name:</strong> <span id="selectedTeamName" class="text-primary"></span>
                            </div>
                            <div>
                                <strong>Resource Manager:</strong> <span id="selectedRmName" class="text-info"></span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <iconify-icon icon="mdi:account-plus" class="me-2"></iconify-icon>
                            Add to Team
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- ===================== BULK IMPORT STAFF MODAL ===================== --}}
<div class="modal fade" id="bulkImportStaffModal" tabindex="-1" aria-labelledby="bulkImportStaffLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-24 px-24 border-bottom">
        <div>
            <h5 class="modal-title fw-bold text-primary-900" id="bulkImportStaffLabel">Bulk Import Staff</h5>
            <p class="text-sm text-secondary-light mb-0 mt-1">Easily add multiple staff members at once using an Excel template.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-32">
        <div class="row g-4">
            <!-- Left Side: Upload & Instructions -->
            <div class="col-lg-5 border-end">
                <div class="pe-lg-4">
                    <h6 class="fw-semibold text-primary-900 mb-16">1. Download Template</h6>
                    <div class="p-20 bg-neutral-50 radius-12 border border-neutral-200 mb-32">
                        <div class="d-flex align-items-center gap-3">
                            <div class="w-48-px h-48-px rounded-circle bg-success-50 text-success-600 d-flex align-items-center justify-content-center text-xl">
                                <iconify-icon icon="lucide:file-spreadsheet"></iconify-icon>
                            </div>
                            <div>
                                <h6 class="text-sm fw-semibold text-primary-900 mb-4">Excel Template</h6>
                                <p class="text-xs text-secondary-light mb-0">Contains required columns and example data.</p>
                            </div>
                            <button type="button" class="btn btn-outline-success btn-sm ms-auto d-flex align-items-center gap-2" onclick="downloadStaffTemplate()">
                                <iconify-icon icon="lucide:download"></iconify-icon> Download
                            </button>
                        </div>
                    </div>

                    <h6 class="fw-semibold text-primary-900 mb-16">2. Upload Filled File</h6>
                    <div class="upload-area p-32 border border-dashed border-primary-200 radius-12 bg-primary-50 text-center position-relative mb-24 transition-all hover-border-primary-400">
                        <input type="file" class="position-absolute top-0 start-0 w-100 h-100 opacity-0 cursor-pointer" id="importStaffFile" accept=".xlsx, .xls">
                        <div class="d-flex flex-column align-items-center justify-content-center">
                            <div class="w-64-px h-64-px rounded-circle bg-white text-primary-600 d-flex align-items-center justify-content-center text-3xl shadow-sm mb-16">
                                <iconify-icon icon="lucide:upload-cloud"></iconify-icon>
                            </div>
                            <h6 class="fw-semibold text-primary-900 mb-8">Click to upload or drag & drop</h6>
                            <p class="text-xs text-secondary-light mb-0">Supported formats: .xlsx, .xls</p>
                        </div>
                    </div>

                    <div class="alert alert-info d-flex align-items-start gap-3 radius-8 border-0 bg-info-50 text-info-800">
                        <iconify-icon icon="mdi:information-box-outline" class="text-xl mt-1"></iconify-icon>
                        <ul class="mb-0 ps-3 text-sm">
                            <li><strong>Name, Email, Role</strong> are required.</li>
                            <li><strong>Email</strong> must be unique. Existing emails will be skipped.</li>
                            <li>Default password will be set for new accounts.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Right Side: Preview -->
            <div class="col-lg-7">
                <div class="d-flex justify-content-between align-items-center mb-16">
                     <h6 class="fw-semibold text-primary-900 mb-0">3. Preview & Confirm</h6>
                     <span id="previewStaffCount" class="badge bg-neutral-100 text-neutral-600 radius-pill px-12 py-6 text-xs fw-medium border border-neutral-200">
                        No file uploaded
                     </span>
                </div>

                <div class="border radius-12 overflow-hidden bg-white" style="height: 400px; position: relative;">
                    <!-- Table Preview -->
                    <div id="importStaffPreview" class="table-responsive h-100 scroll-sm">
                        <table class="table table-hover table-sm mb-0 align-middle">
                            <thead class="bg-neutral-50 sticky-top z-1">
                                <tr>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase ps-20">Name</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Email</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Role</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase text-end pe-20">Status</th>
                                </tr>
                            </thead>
                            <tbody id="previewStaffTableBody">
                                <!-- Preview rows -->
                                <tr id="previewStaffPlaceholder">
                                    <td colspan="4" class="text-center py-20 text-secondary-light">
                                        <div class="d-flex flex-column align-items-center justify-content-center">
                                            <iconify-icon icon="lucide:table-2" class="text-3xl mb-2 opacity-50"></iconify-icon>
                                            <span>Upload a file to preview data</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div id="importStaffErrors" class="alert alert-danger bg-danger-50 text-danger-800 border-0 radius-8 mt-16 d-flex align-items-start gap-3" style="display: none;">
                    <iconify-icon icon="lucide:alert-circle" class="text-xl mt-1 flex-shrink-0"></iconify-icon>
                    <div>
                        <h6 class="alert-heading text-sm fw-bold mb-1">Validation Issues Found</h6>
                        <ul id="errorStaffList" class="mb-0 ps-3 text-xs"></ul>
                    </div>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer border-top py-16 px-24 bg-neutral-50 radius-bottom-16">
        <button type="button" class="btn btn-outline-secondary px-20" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary px-24 d-flex align-items-center gap-2" id="executeStaffImportBtn" onclick="executeStaffImport()" disabled>
            <iconify-icon icon="lucide:check-circle"></iconify-icon> Import Data
        </button>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script src="https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js"></script>
<script>
    let importStaffData = [];

    function downloadStaffTemplate() {
        // Create template data
        const template = [
            {
                'Name': 'John Doe',
                'Email': 'john.doe@example.com',
                'Role': 'Team',
                'Password': 'password123',
                'Confirm Password': 'password123',
                'Hourly Rate': '15.50',
                'Address': '123 Main St, New York',
                'City': 'New York',
                'Country': 'USA'
            },
            {
                'Name': 'Jane Smith',
                'Email': 'jane.smith@example.com',
                'Role': 'Resource Manager',
                'Password': 'securePass789',
                'Confirm Password': 'securePass789',
                'Hourly Rate': '20.00',
                'Address': '456 Oak Ave, London',
                'City': 'London',
                'Country': 'UK'
            }
        ];

        // Create workbook
        const wb = XLSX.utils.book_new();
        const ws = XLSX.utils.json_to_sheet(template);
        
        // Auto-width columns
        const colWidths = [
            { wch: 20 }, // Name
            { wch: 30 }, // Email
            { wch: 15 }, // Role
            { wch: 15 }, // Password
            { wch: 15 }, // Confirm Password
            { wch: 15 }, // Hourly Rate
            { wch: 30 }, // Address
            { wch: 15 }, // City
            { wch: 15 }  // Country
        ];
        ws['!cols'] = colWidths;

        XLSX.utils.book_append_sheet(wb, ws, "Staff_Template");
        XLSX.writeFile(wb, "Staff_Import_Template.xlsx");
    }

    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('importStaffFile');
        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (!file) return;

                const reader = new FileReader();
                reader.onload = function(e) {
                    try {
                        const data = new Uint8Array(e.target.result);
                        const workbook = XLSX.read(data, { type: 'array' });
                        const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                        const jsonData = XLSX.utils.sheet_to_json(firstSheet);

                        processStaffImportFile(jsonData);
                    } catch (error) {
                        console.error('Error parsing file:', error);
                        if (typeof SweetAlert !== 'undefined') {
                            SweetAlert.error('Error', 'Failed to parse Excel file.');
                        }
                    }
                };
                reader.readAsArrayBuffer(file);
            });
        }
    });

    function processStaffImportFile(data) {
        importStaffData = [];
        const previewBody = document.getElementById('previewStaffTableBody');
        const errorDiv = document.getElementById('importStaffErrors');
        const errorList = document.getElementById('errorStaffList');
        const executeBtn = document.getElementById('executeStaffImportBtn');
        
        previewBody.innerHTML = '';
        errorDiv.style.display = 'none';
        errorList.innerHTML = '';
        
        let hasErrors = false;
        
        if (data.length === 0) {
            previewBody.innerHTML = `
                <tr id="previewStaffPlaceholder">
                    <td colspan="4" class="text-center py-20 text-secondary-light">
                        <div class="d-flex flex-column align-items-center justify-content-center">
                            <iconify-icon icon="lucide:table-2" class="text-3xl mb-2 opacity-50"></iconify-icon>
                            <span>No data found in file</span>
                        </div>
                    </td>
                </tr>`;
        }
        
        data.forEach((row, index) => {
            // Map columns
            const name = row['Name'] || row['name'] || '';
            const email = row['Email'] || row['email'] || '';
            const role = row['Role'] || row['role'] || '';
            const password = row['Password'] || row['password'] || null;
            const confirmPassword = row['Confirm Password'] || row['confirm password'] || null;
            const hourlyRate = row['Hourly Rate'] || row['hourly rate'] || row['per_hour_rate'] || null;
            
            // Optional fields
            const address = row['Address'] || row['address'] || null;
            const city = row['City'] || row['city'] || null;
            const country = row['Country'] || row['country'] || null;
            
            // Validation
            let invalidReason = [];
            if (!name) invalidReason.push('Name missing');
            if (!email) invalidReason.push('Email missing');
            if (!role) invalidReason.push('Role missing');
            if (password && password !== confirmPassword) invalidReason.push('Passwords do not match');
            
            const isValid = invalidReason.length === 0;
            
            importStaffData.push({
                name: name,
                email: email,
                role: role,
                password: password,
                per_hour_rate: hourlyRate,
                address: address,
                city: city,
                country: country
            });

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><span class="fw-medium text-primary-900">${name || '<span class="text-danger">Missing</span>'}</span></td>
                <td>${email || '<span class="text-danger">Missing</span>'}</td>
                <td>${role || '<span class="text-danger">Missing</span>'}</td>
                <td class="text-end">
                    ${isValid 
                        ? '<span class="badge bg-success text-white">Valid</span>' 
                        : `<span class="badge bg-danger text-white" title="${invalidReason.join(', ')}">Invalid</span>`}
                </td>
            `;
            previewBody.appendChild(tr);
            
            if (!isValid) hasErrors = true;
        });

        document.getElementById('previewStaffCount').textContent = `${importStaffData.length} records found`;
        
        executeBtn.disabled = hasErrors || importStaffData.length === 0;
        
        if (hasErrors) {
            errorDiv.style.display = 'block';
            errorDiv.classList.add('d-flex');
            errorList.innerHTML = '<li>Some rows have errors (check "Invalid" badge tooltip). Please correct the file and upload again.</li>';
        }
    }

    function executeStaffImport() {
        const btn = document.getElementById('executeStaffImportBtn');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Importing...';

        fetch('{{ route("staff.bulk-import") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ staff: importStaffData })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let message = `Imported ${data.imported_count} staff members successfully.`;
                if (data.skipped_count > 0) {
                    message += ` ${data.skipped_count} duplicates were skipped.`;
                }
                
                if (typeof SweetAlert !== 'undefined') {
                    SweetAlert.success('Success', message).then(() => {
                        window.location.reload();
                    });
                } else {
                    alert(message);
                    window.location.reload();
                }
            } else {
                throw new Error(data.message || 'Import failed');
            }
        })
        .catch(error => {
            console.error('Import error:', error);
            if (typeof SweetAlert !== 'undefined') {
                SweetAlert.error('Error', error.message || 'Failed to import staff.');
            } else {
                alert('Error: ' + (error.message || 'Failed to import staff.'));
            }
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }
</script>
@endpush
