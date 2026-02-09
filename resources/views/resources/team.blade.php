@extends('layout.layout')

@php
$title = 'Teams';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div
        class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">

        <div class="d-flex align-items-center" style="gap: 0;">
            <form class="navbar-search" method="GET" action="{{ route('teams.index') }}" id="searchForm">
                <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}"
                    placeholder="Search Team">
                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
            </form>
            <button type="submit" form="searchForm" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
            </button>
        </div>
        <a href="{{ route('teams.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
            <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
            <span>Clear Filter</span>
        </a>
        @php
        $user = auth()->user();
        @endphp

        @if((auth()->user()->hasRole('admin') || auth()->user()->hasRole('RM Head') || auth()->user()->hasRole('Project Manager Head') || auth()->user()->hasRole('Project Manager')) && !($user->type === 'partner' && $teams->count() >= 1))
        <button type="button"
            class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
            data-bs-toggle="modal" data-bs-target="#addTeamModal">
            <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
            Add New Team
        </button>
        @endif

    </div>

    <div class="card-body p-24">
        <div class="table-responsive scroll-sm">
            <table id="teamsTable" class="table bordered-table sm-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border input-form-dark" type="checkbox"
                                        id="selectAll">
                                </div>
                                S.L
                            </div>
                        </th>
                        <th scope="col">Team Name</th>
                        <th scope="col">Resource Manager</th>
                        <th scope="col">Members</th>
                        <th scope="col">Team Type</th>
                        <th scope="col" class="text-center">Status</th>
                        <th scope="col" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody id="teamsTableBody">
                    @forelse($teams as $index => $team)
                    <tr data-team-id="{{ $team->id }}">
                        <td>
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border border-neutral-400" type="checkbox"
                                        value="{{ $team->id }}">
                                </div>
                                {{ $index + 1 }}
                            </div>
                        </td>
                        <td class="align-middle">
                            <span class="fw-medium text-secondary-light">{{ $team->name }}</span>
                        </td>
                        <td class="align-middle">
                            @if($team->resourceManager)
                                <span class="badge bg-primary">{{ $team->resourceManager->name }}</span>
                            @else
                                <span class="text-muted text-sm">Unassigned</span>
                            @endif
                        </td>
                        <td class="align-middle">
                            <div class="d-flex align-items-center">
                                @foreach($team->users->take(3) as $user)
                                @if($user->profile_image) <img src="{{asset('storage/' . $user->profile_image) }}"
                                    class="rounded-circle me-6" style="width:28px;height:28px;object-fit:cover;"
                                    title="{{ $user->name }}">
                                @else
                                <div class="rounded-circle me-6"
                                    style="width:28px;height:28px;object-fit:cover;background:#e2e8f0;display:flex;align-items:center;justify-content:center;font-weight:700; font-size:10px">
                                    {{ substr($user->name, 0, 2) }}
                                </div>
                                @endif




                                @endforeach
                                @if($team->users->count() > 3)
                                <span class="text-xs text-secondary-light">+{{ $team->users->count() - 3 }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="align-middle">
                            <span class="text-secondary-light">{{ $team->type }}</span>
                        </td>
                        <td class="text-center align-middle">
                            <span
                                class="bg-success-focus text-success-600 border border-success-main px-20 py-4 radius-4 fw-medium text-sm">Active</span>
                        </td>
                        <td class="text-center align-middle">
                            <div class="d-flex align-items-center gap-10 justify-content-center">
                                <a href="{{ route('teams.show', $team) }}" 
                                   class="bg-info-focus text-info-600 bg-hover-info-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                   title="View">
                                    <iconify-icon icon="lucide:eye" class="menu-icon"></iconify-icon>
                                </a>
                            @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('RM Head') || auth()->user()->hasRole('Project Manager Head') || auth()->user()->hasRole('Project Manager'))
                                <button type="button"
                                    class="edit-team-btn bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                    data-bs-toggle="modal" data-bs-target="#editTeamModal"
                                    data-team-id="{{ $team->id }}" data-team-name="{{ $team->name }}"
                                    data-members="{{ $team->users->pluck('id')->implode(',') }}"
                                    data-team-type="{{ $team->type }}" data-status="active"
                                    data-resource-manager-id="{{ $team->resource_manager_id ?? '' }}">
                                    <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                </button>
                                <button type="button"
                                    class="delete-team-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                    data-team-id="{{ $team->id }}" data-team-name="{{ $team->name }}">
                                    <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                </button>
                            @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <span class="text-secondary-light">No teams found</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
            <span>
                Showing
                @if($teams->count())
                {{ ($teams->currentPage() - 1) * $teams->perPage() + 1 }}
                to
                {{ ($teams->currentPage() - 1) * $teams->perPage() + $teams->count() }}
                of
                {{ $teams->total() }}
                entries
                @else
                0 entries
                @endif
            </span>
            <x-pagination :paginator="$teams" />
        </div>
    </div>
</div>

{{-- ===================== ADD TEAM MODAL ===================== --}}
<div class="modal fade" id="addTeamModal" tabindex="-1" aria-labelledby="addTeamLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="addTeamLabel">Add New Team</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-24">
                <form id="addTeamForm" action="{{ route('teams.store') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Team Name</label>
                            <input type="text" class="form-control radius-8" name="team_name"
                                placeholder="Enter team name" required>
                        </div>

                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Team Type</label>
                            @if(auth()->user()->type === 'partner')
                            <input type="text" class="form-control radius-8" value="External" disabled>
                            <input type="hidden" name="team_type" value="External">
                            @else
                            <input type="text" class="form-control radius-8" value="Internal" disabled>
                            <input type="hidden" name="team_type" value="Internal">
                            @endif

                        </div>

                        @if((auth()->user()->hasRole('RM Head') || auth()->user()->hasRole('Project Manager') || (auth()->user()->hasRole('admin') && auth()->user()->type !== 'partner')) && !auth()->user()->hasRole('Project Manager Head'))
                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Assign Resource Manager <span class="text-danger">*</span></label>
                            <select class="form-control radius-8" name="resource_manager_id" id="add_resource_manager_id">
                                <option value="">Select Resource Manager</option>
                                @php
                                    // Only show Resource Managers who are not managing any team
                                    $resourceManagers = \App\Models\User::role('Resource Manager')
                                        ->where('company_id', auth()->user()->company_id ?? null)
                                        ->whereDoesntHave('managedTeams')
                                        ->orderBy('name')
                                        ->get();
                                @endphp
                                @foreach($resourceManagers as $rm)
                                    <option value="{{ $rm->id }}">{{ $rm->name }} ({{ $rm->email }})</option>
                                @endforeach
                            </select>
                            <small class="text-secondary-light">Select a Resource Manager to manage this team. Only unassigned Resource Managers are shown.</small>
                        </div>
                        @endif

                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Select Team Members</label>
                            <div class="dropdown w-100">
                                <button id="addTeamMembersBtn" type="button"
                                    class="btn btn-outline-primary-600 px-18 py-11 dropdown-toggle w-100 text-start"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                    <span id="addTeamMembersText">Select Team Members</span>
                                </button>
                                <ul id="addTeamMembersDropdown" class="dropdown-menu w-100 p-2"
                                    style="max-height:240px;overflow-y:auto;">
                                    <li class="dropdown-item text-center text-muted">Click to load members...</li>
                                </ul>
                                <input type="hidden" name="selected_members" id="addSelectedMembers">
                            </div>
                            <small class="text-secondary-light">Click dropdown to load and select team members (only Team role users will be shown).</small>
                        </div>

                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Status</label>
                            <div class="d-flex align-items-center flex-wrap gap-28">
                                <div class="form-check checked-success d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="radio" name="status" id="add_status_active"
                                        value="active" checked>
                                    <label
                                        class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                        for="add_status_active">
                                        <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Active
                                    </label>
                                </div>
                                <div class="form-check checked-danger d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="radio" name="status" id="add_status_inactive"
                                        value="inactive">
                                    <label
                                        class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                        for="add_status_inactive">
                                        <span class="w-8-px h-8-px bg-danger-600 rounded-circle"></span> Inactive
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                            <button type="button"
                                class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8"
                                data-bs-dismiss="modal">Cancel</button>
                            <button type="submit"
                                class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">Save</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- ===================== EDIT TEAM MODAL ===================== --}}
<div class="modal fade" id="editTeamModal" tabindex="-1" aria-labelledby="editTeamLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="editTeamLabel">Edit Team</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-24">
                <form id="editTeamForm" action="#" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="edit_team_id" name="team_id">
                    <div class="row">
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Team Name</label>
                            <input type="text" class="form-control radius-8" id="edit_team_name" name="team_name"
                                placeholder="Enter team name" required>
                        </div>

                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Team Type</label>
                            <input type="text" class="form-control radius-8" id="edit_team_type" value="Internal"
                                disabled>
                            <input type="hidden" name="team_type" value="Internal">
                        </div>

                        @if((auth()->user()->hasRole('RM Head') || auth()->user()->hasRole('Project Manager') || (auth()->user()->hasRole('admin') && auth()->user()->type !== 'partner')) && !auth()->user()->hasRole('Project Manager Head'))
                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Assign Resource Manager</label>
                            <select class="form-control radius-8" name="resource_manager_id" id="edit_resource_manager_id">
                                <option value="">Select Resource Manager</option>
                                @php
                                    // Get all Resource Managers - JavaScript will filter based on current team
                                    $resourceManagers = \App\Models\User::role('Resource Manager')
                                        ->where('company_id', auth()->user()->company_id ?? null)
                                        ->with('managedTeams')
                                        ->orderBy('name')
                                        ->get();
                                @endphp
                                @foreach($resourceManagers as $rm)
                                    <option value="{{ $rm->id }}" 
                                            data-manages-team="{{ $rm->managedTeams->count() > 0 ? $rm->managedTeams->first()->id : '' }}"
                                            data-manages-team-name="{{ $rm->managedTeams->count() > 0 ? $rm->managedTeams->first()->name : '' }}">
                                        {{ $rm->name }} ({{ $rm->email }})
                                        @if($rm->managedTeams->count() > 0)
                                            - Currently managing: {{ $rm->managedTeams->first()->name }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-secondary-light">Select a Resource Manager to manage this team. Only unassigned RMs or current team's RM are shown.</small>
                        </div>
                        @endif

                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Select Team Members</label>
                            <div class="dropdown w-100">
                                <button id="editTeamMembersBtn" type="button"
                                    class="btn btn-outline-primary-600 px-18 py-11 dropdown-toggle w-100 text-start"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                    <span id="editTeamMembersText">Select Team Members</span>
                                </button>
                                <ul id="editTeamMembersDropdown" class="dropdown-menu w-100 p-2"
                                    style="max-height:240px;overflow-y:auto;">
                                    <li class="dropdown-item text-center text-muted">Click to load members...</li>
                                </ul>
                                <input type="hidden" name="selected_members" id="editSelectedMembers">
                            </div>
                            <small class="text-secondary-light">Click dropdown to load and select team members (only Team role users will be shown).</small>
                        </div>

                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Status</label>
                            <div class="d-flex align-items-center flex-wrap gap-28">
                                <div class="form-check checked-success d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="radio" name="status" id="edit_status_active"
                                        value="active" checked>
                                    <label
                                        class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                        for="edit_status_active">
                                        <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Active
                                    </label>
                                </div>
                                <div class="form-check checked-danger d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="radio" name="status" id="edit_status_inactive"
                                        value="inactive">
                                    <label
                                        class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                        for="edit_status_inactive">
                                        <span class="w-8-px h-8-px bg-danger-600 rounded-circle"></span> Inactive
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                            <button type="button"
                                class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8"
                                data-bs-dismiss="modal">Cancel</button>
                            <button type="submit"
                                class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">Save
                                Changes</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Shuffle Team Resource Manager Modal --}}
@if((auth()->user()->hasRole('RM Head') || auth()->user()->hasRole('Project Manager') || (auth()->user()->hasRole('admin') && auth()->user()->type !== 'partner')) && !auth()->user()->hasRole('Project Manager Head'))
<div class="modal fade" id="shuffleTeamRmModal" tabindex="-1" aria-labelledby="shuffleTeamRmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="shuffleTeamRmModalLabel">
                    <iconify-icon icon="lucide:user-switch"></iconify-icon>
                    Shuffle Team Resource Manager
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-24">
                <div id="teamRmModalErrors" class="alert alert-danger" style="display: none;"></div>
                
                <form id="shuffleTeamRmForm" method="POST" novalidate>
                    @csrf
                    <input type="hidden" id="teamRmTeamIdInput" name="team_id" value="">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Team</label>
                        <div class="form-control radius-8 bg-light" id="teamRmTeamNameDisplay" style="border: 1px solid #e2e8f0;">
                            <!-- Team name will be populated by JavaScript -->
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Current Resource Manager</label>
                        <div class="form-control radius-8 bg-light" id="teamRmCurrentRmDisplay" style="border: 1px solid #e2e8f0;">
                            <span id="teamRmCurrentRmName">Unassigned</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">New Resource Manager</label>
                        <select class="form-control radius-8" id="teamRmSelect" name="new_rm_id">
                            <option value="">Select Resource Manager...</option>
                            @php
                                $resourceManagers = \App\Models\User::role('Resource Manager')
                                    ->where('company_id', auth()->user()->company_id ?? null)
                                    ->with('managedTeams')
                                    ->orderBy('name')
                                    ->get();
                            @endphp
                            @foreach($resourceManagers as $rm)
                                <option value="{{ $rm->id }}" 
                                        data-manages-team="{{ $rm->managedTeams->count() > 0 ? $rm->managedTeams->first()->id : '' }}"
                                        data-manages-team-name="{{ $rm->managedTeams->count() > 0 ? $rm->managedTeams->first()->name : '' }}">
                                    {{ $rm->name }} ({{ $rm->email }})
                                    @if($rm->managedTeams->count() > 0)
                                        - Currently managing: {{ $rm->managedTeams->first()->name }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Shuffle Type</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="mode" id="teamRmModePermanent" value="permanent" checked>
                            <label class="form-check-label text-sm" for="teamRmModePermanent">
                                Permanent – new Resource Manager becomes the primary manager
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="mode" id="teamRmModeTemporary" value="temporary">
                            <label class="form-check-label text-sm" for="teamRmModeTemporary">
                                Temporary – temporary assignment
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="mode" id="teamRmModeRemove" value="remove">
                            <label class="form-check-label text-sm" for="teamRmModeRemove">
                                Remove – unassign resource manager
                            </label>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <iconify-icon icon="lucide:user-switch" class="me-2"></iconify-icon>
                            Update Resource Manager
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

@endsection

<script>
// Get app URL from environment
const APP_URL = @json(config('app.url'));
let staffMembers = [];
let selectedMembers = {
    add: [],
    edit: []
};

window.addEventListener('load', function() {
    // Add Members Button
    const addBtn = document.getElementById('addTeamMembersBtn');
    if (addBtn) {
        addBtn.addEventListener('click', function() {
            loadStaffMembers('add');
        });
    }

    // Edit Members Button
    const editBtn = document.getElementById('editTeamMembersBtn');
    if (editBtn) {
        editBtn.addEventListener('click', function() {
            const teamId = document.getElementById('edit_team_id')?.value;
            // Only reload if dropdown is empty or needs refresh
            if (staffMembers.length === 0 || !document.getElementById('editTeamMembersDropdown').querySelector('.member-checkbox')) {
                loadStaffMembers('edit', teamId);
            }
        });
    }

    // Add Team Form Submit
    const addForm = document.getElementById('addTeamForm');
    if (addForm) {
        addForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitTeamForm('add', this);
        });
    }

    // Edit Team Form Submit
    const editForm = document.getElementById('editTeamForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitTeamForm('edit', this);
        });
    }

    // Reset Resource Manager dropdown filter when edit modal closes
    const editTeamModal = document.getElementById('editTeamModal');
    if (editTeamModal) {
        editTeamModal.addEventListener('hidden.bs.modal', function() {
            const editRmSelect = document.getElementById('edit_resource_manager_id');
            if (editRmSelect) {
                // Show all options again
                Array.from(editRmSelect.options).forEach(option => {
                    option.style.display = 'block';
                });
            }
            // Reset selected members and staff members
            selectedMembers.edit = [];
            staffMembers = [];
        });
        
        // Pre-populate dropdown when modal is shown
        editTeamModal.addEventListener('shown.bs.modal', function() {
            const teamId = document.getElementById('edit_team_id')?.value;
            if (teamId && staffMembers.length === 0) {
                // Load members when modal is fully shown
                loadStaffMembers('edit', teamId);
            }
        });
    }

    // Handle Edit Button
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.edit-team-btn');
        if (btn) {
            const teamId = btn.dataset.teamId;
            const teamName = btn.dataset.teamName;
            const members = btn.dataset.members.split(',').filter(id => id);
            const teamType = btn.dataset.teamType;
            const status = btn.dataset.status;
            const resourceManagerId = btn.dataset.resourceManagerId || '';

            // Fill edit form
            document.getElementById('edit_team_id').value = teamId;
            document.getElementById('edit_team_name').value = teamName;
            document.getElementById('edit_team_type').value = teamType;
            document.querySelector(`#edit_status_${status}`).checked = true;
            document.getElementById('editTeamForm').action = `${APP_URL}/dashboard/teams/${teamId}`;

            // Set Resource Manager if field exists and filter dropdown
            const editRmSelect = document.getElementById('edit_resource_manager_id');
            if (editRmSelect) {
                // Filter Resource Managers: show only unassigned RMs or current team's RM
                Array.from(editRmSelect.options).forEach(option => {
                    if (option.value === '') return; // Keep "Select Resource Manager" option
                    
                    const managesTeamId = option.getAttribute('data-manages-team');
                    // Hide RMs managing other teams, but show current RM and unassigned RMs
                    if (managesTeamId && managesTeamId !== '' && managesTeamId != teamId) {
                        option.style.display = 'none';
                    } else {
                        option.style.display = 'block';
                    }
                });
                
                if (resourceManagerId) {
                    editRmSelect.value = resourceManagerId;
                }
            }

            // Set selected members
            selectedMembers.edit = members.map(id => parseInt(id.trim()));
            document.getElementById('editSelectedMembers').value = selectedMembers.edit.join(',');

            // Load dropdown and check selected members (pass team_id for edit mode)
            // Load immediately when modal opens
            loadStaffMembers('edit', teamId);
        }
    });

    // Handle Delete
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.delete-team-btn');
        if (btn) {
            const teamId = btn.dataset.teamId;
            const teamName = btn.dataset.teamName;
            if (confirm(`Are you sure you want to delete the team "${teamName}"?`)) {
                deleteTeam(teamId);
            }
        }
    });
});

// Fetch staff members from API
function loadStaffMembers(type, teamId = null) {
    const dropdown = document.getElementById(`${type}TeamMembersDropdown`);
    dropdown.innerHTML = '<li class="dropdown-item text-center text-muted">Loading members...</li>';

    // Build URL with team_id parameter for edit mode
    let url = '{{ route("teams.api.staff") }}';
    if (teamId) {
        url += `?team_id=${teamId}`;
    }

    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (Array.isArray(data)) {
                staffMembers = data;
            } else if (data.success && data.staff) {
                staffMembers = data.staff;
            } else {
                throw new Error("Invalid response");
            }
            
            // Debug: Log selected members and staff members
            console.log(`[${type}] Staff members from API:`, staffMembers.length);
            if (type === 'edit') {
                console.log('Selected members:', selectedMembers[type]);
                console.log('Current team members:', staffMembers.filter(m => m.is_in_current_team));
            }
            if (type === 'add' && staffMembers.length === 0) {
                console.warn('Add mode: No unassigned members found. Check backend filters.');
            }
            
            // Ensure selected members are preserved when populating dropdown
            populateDropdown(type);
            updateButtonText(type);
        })
        .catch(err => {
            console.error('Error loading staff members:', err);
            dropdown.innerHTML = '<li class="dropdown-item text-center text-danger">Failed to load members</li>';
        });
}

// Render dropdown
function populateDropdown(type) {
    const dropdown = document.getElementById(`${type}TeamMembersDropdown`);
    dropdown.innerHTML = '';

    if (!staffMembers.length) {
        dropdown.innerHTML = '<li class="dropdown-item text-center text-muted">No members available</li>';
        return;
    }

    // Separate current team members and unassigned members for edit mode
    let currentTeamMembers = [];
    let unassignedMembers = [];
    
    if (type === 'edit') {
        staffMembers.forEach(member => {
            // Check if member is in current team (using is_in_current_team flag or by checking selectedMembers)
            const isInCurrentTeam = member.is_in_current_team === true || 
                                   member.is_in_current_team === 1 || 
                                   selectedMembers[type].includes(parseInt(member.id));
            
            if (isInCurrentTeam) {
                currentTeamMembers.push(member);
            } else {
                unassignedMembers.push(member);
            }
        });
        
        // Ensure all selected members are in the list (edge case: if API didn't return them)
        selectedMembers[type].forEach(selectedId => {
            const found = staffMembers.find(m => parseInt(m.id) === selectedId);
            if (!found) {
                // This shouldn't happen, but if it does, we'll handle it
                console.warn('Selected member ID', selectedId, 'not found in API response');
            }
        });
    } else {
        // For add mode, all are unassigned
        unassignedMembers = staffMembers;
    }

    // Add section header for current team members (edit mode only)
    if (type === 'edit' && currentTeamMembers.length > 0) {
        const headerLi = document.createElement('li');
        headerLi.className = 'dropdown-header fw-semibold text-primary';
        headerLi.textContent = 'Current Team Members';
        dropdown.appendChild(headerLi);
    }

    // Render current team members first (edit mode)
    currentTeamMembers.forEach(member => {
        const isSelected = selectedMembers[type].includes(parseInt(member.id));
        const profileImageUrl = member.profile_image ?
            `{{ asset('storage') }}/${member.profile_image}` :
            `{{ asset('assets/images/avatar.png') }}`;





        const li = document.createElement('li');
        li.className = 'dropdown-item';
        li.innerHTML = `
            <div class="form-check d-flex align-items-center gap-2">
                <input class="form-check-input member-checkbox" type="checkbox" 
                       value="${member.id}" id="${type}_member_${member.id}" 
                       ${isSelected ? 'checked' : ''}>
                ${member.profile_image ? 
                    `<img src="${profileImageUrl}" class="rounded-circle" style="width:24px;height:24px;object-fit:cover;">` :
                    `<div class="rounded-circle d-flex align-items-center justify-content-center" style="width:24px;height:24px;background:#e2e8f0;font-weight:700;font-size:10px;">${member.name.substring(0, 2).toUpperCase()}</div>`
                }
                <label class="form-check-label flex-grow-1" for="${type}_member_${member.id}">
                    <div class="fw-medium">${member.name} <span class="badge bg-info text-white ms-1" style="font-size: 0.7rem;">Current</span></div>
                    <small class="text-muted">${member.role || 'No Role'}</small>
                </label>
            </div>
        `;

        li.querySelector('.member-checkbox').addEventListener('change', function() {
            updateSelectedMembers(type, parseInt(member.id), this.checked);
        });

        dropdown.appendChild(li);
    });

    // Add separator if both sections exist
    if (type === 'edit' && currentTeamMembers.length > 0 && unassignedMembers.length > 0) {
        const separatorLi = document.createElement('li');
        separatorLi.className = 'dropdown-divider';
        dropdown.appendChild(separatorLi);
    }

    // Add section header for unassigned members (edit mode only)
    if (type === 'edit' && unassignedMembers.length > 0) {
        const headerLi = document.createElement('li');
        headerLi.className = 'dropdown-header fw-semibold text-success';
        headerLi.textContent = 'Available (Unassigned) Members';
        dropdown.appendChild(headerLi);
    }

    // Render unassigned members
    unassignedMembers.forEach(member => {
        const isSelected = selectedMembers[type].includes(parseInt(member.id));
        const profileImageUrl = member.profile_image ?
            `{{ asset('storage') }}/${member.profile_image}` :
            `{{ asset('assets/images/avatar.png') }}`;

        const li = document.createElement('li');
        li.className = 'dropdown-item';
        li.innerHTML = `
            <div class="form-check d-flex align-items-center gap-2">
                <input class="form-check-input member-checkbox" type="checkbox" 
                       value="${member.id}" id="${type}_member_${member.id}" 
                       ${isSelected ? 'checked' : ''}>
                ${member.profile_image ? 
                    `<img src="${profileImageUrl}" class="rounded-circle" style="width:24px;height:24px;object-fit:cover;">` :
                    `<div class="rounded-circle d-flex align-items-center justify-content-center" style="width:24px;height:24px;background:#e2e8f0;font-weight:700;font-size:10px;">${member.name.substring(0, 2).toUpperCase()}</div>`
                }
                <label class="form-check-label flex-grow-1" for="${type}_member_${member.id}">
                    <div class="fw-medium">${member.name}</div>
                    <small class="text-muted">${member.role || 'No Role'}</small>
                </label>
            </div>
        `;

        li.querySelector('.member-checkbox').addEventListener('change', function() {
            updateSelectedMembers(type, parseInt(member.id), this.checked);
        });

        dropdown.appendChild(li);
    });
}

// Update selection
function updateSelectedMembers(type, memberId, isChecked) {
    if (isChecked) {
        if (!selectedMembers[type].includes(memberId)) {
            selectedMembers[type].push(memberId);
        }
    } else {
        selectedMembers[type] = selectedMembers[type].filter(id => id !== memberId);
    }

    document.getElementById(`${type}SelectedMembers`).value = selectedMembers[type].join(',');
    updateButtonText(type);
}

// Update dropdown button text
function updateButtonText(type) {
    const textSpan = document.getElementById(`${type}TeamMembersText`);
    const count = selectedMembers[type].length;

    if (count === 0) {
        textSpan.textContent = 'Select Team Members';
    } else if (count === 1) {
        const member = staffMembers.find(m => parseInt(m.id) === selectedMembers[type][0]);
        textSpan.textContent = member ? member.name : '1 member selected';
    } else {
        textSpan.textContent = `${count} members selected`;
    }
}

// Submit team form (add/edit)
function submitTeamForm(type, form) {
    if (selectedMembers[type].length === 0) {
        alert('Please select at least one team member');
        return;
    }

    const formData = new FormData(form);
    const url = type === 'add' ? form.action : `${APP_URL}/dashboard/teams/${document.getElementById('edit_team_id').value}`;
    const method = type === 'add' ? 'POST' : 'POST';

    fetch(url, {
            method: method,
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                ...(type === 'edit' && {
                    'X-HTTP-Method-Override': 'PUT'
                })
            }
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
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to save team'));
            }
        })
        .catch(error => {
            console.error(error);
            alert('An error occurred while saving the team');
        });
}

// Delete team
function deleteTeam(teamId) {
    fetch(`${APP_URL}/dashboard/teams/${teamId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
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
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to delete team'));
            }
        })
        .catch(error => {
            console.error(error);
            alert('An error occurred while deleting the team');
        });
}

// Manage Members functionality
document.addEventListener('click', function(e) {
    if (e.target.closest('.manage-members-btn')) {
        const button = e.target.closest('.manage-members-btn');
        const teamId = button.getAttribute('data-team-id');
        const teamName = button.getAttribute('data-team-name');
        
        // Update modal with team info
        document.getElementById('teamNameDisplay').textContent = teamName;
        document.getElementById('manageMembersForm').action = `${APP_URL}/dashboard/teams/${teamId}/remove-member`;
        document.getElementById('teamIdInput').value = teamId;
        
        // Load team members
        loadTeamMembers(teamId);
    }
});

function loadTeamMembers(teamId) {
    fetch(`${APP_URL}/dashboard/teams/${teamId}/members`)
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
            const membersList = document.getElementById('teamMembersList');
            membersList.innerHTML = '';
            
            if (data.success && data.members) {
                data.members.forEach(member => {
                    const memberItem = document.createElement('div');
                    memberItem.className = 'd-flex align-items-center justify-content-between p-3 border rounded mb-2';
                    memberItem.innerHTML = `
                        <div class="d-flex align-items-center">
                            ${member.profile_image ? 
                                `<img src="/storage/${member.profile_image}" class="rounded-circle me-3" style="width:40px;height:40px;object-fit:cover;">` :
                                `<div class="rounded-circle me-3 d-flex align-items-center justify-content-center bg-light" style="width:40px;height:40px;">${member.name.substring(0, 2).toUpperCase()}</div>`
                            }
                            <div>
                                <div class="fw-medium">${member.name}</div>
                                <small class="text-muted">${member.email}</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeFromTeam(${member.id}, ${teamId})">
                            <iconify-icon icon="mdi:account-remove"></iconify-icon> Remove
                        </button>
                    `;
                    membersList.appendChild(memberItem);
                });
            } else {
                membersList.innerHTML = '<div class="text-center text-muted p-3">No members found</div>';
            }
        })
        .catch(error => {
            console.error('Error loading team members:', error);
            document.getElementById('teamMembersList').innerHTML = '<div class="text-center text-danger p-3">Error loading members</div>';
        });
}

function removeFromTeam(memberId, teamId) {
    if (confirm('Are you sure you want to remove this member from the team?')) {
        fetch(`${APP_URL}/dashboard/teams/${teamId}/remove-member`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ member_id: memberId })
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
                // Reload team members
                loadTeamMembers(teamId);
                // Show success message
                alert(data.message);
            } else {
                alert('Error: ' + (data.message || 'Failed to remove member'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while removing the member');
        });
    }
}

// Shuffle Team Resource Manager Modal
document.addEventListener('DOMContentLoaded', function() {
    const shuffleTeamRmModal = document.getElementById('shuffleTeamRmModal');
    if (shuffleTeamRmModal) {
        shuffleTeamRmModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const teamId = button.getAttribute('data-team-id');
            const teamName = button.getAttribute('data-team-name');
            const currentRmId = button.getAttribute('data-current-rm-id');
            const currentRmName = button.getAttribute('data-current-rm-name');

            document.getElementById('teamRmTeamIdInput').value = teamId;
            document.getElementById('teamRmTeamNameDisplay').textContent = teamName;
            document.getElementById('teamRmCurrentRmName').textContent = currentRmName || 'Unassigned';
            
            const rmSelect = document.getElementById('teamRmSelect');
            
            // Filter Resource Managers: show only unassigned RMs or current team's RM
            if (rmSelect) {
                Array.from(rmSelect.options).forEach(option => {
                    if (option.value === '') return; // Keep "Select Resource Manager" option
                    
                    const managesTeamId = option.getAttribute('data-manages-team');
                    // Hide RMs managing other teams, but show current RM and unassigned RMs
                    if (managesTeamId && managesTeamId !== '' && managesTeamId != teamId) {
                        option.style.display = 'none';
                    } else {
                        option.style.display = 'block';
                    }
                });
                
                if (currentRmId) {
                    rmSelect.value = currentRmId;
                } else {
                    rmSelect.value = '';
                }
            }
        });

        // Reset filter when modal closes
        shuffleTeamRmModal.addEventListener('hidden.bs.modal', function() {
            const rmSelect = document.getElementById('teamRmSelect');
            if (rmSelect) {
                Array.from(rmSelect.options).forEach(option => {
                    option.style.display = 'block';
                });
            }
        });

        const shuffleTeamRmForm = document.getElementById('shuffleTeamRmForm');
        if (shuffleTeamRmForm) {
            shuffleTeamRmForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const teamId = document.getElementById('teamRmTeamIdInput').value;
                const formData = new FormData(shuffleTeamRmForm);
                const submitBtn = shuffleTeamRmForm.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<iconify-icon icon="lucide:loader-2" class="me-2 spin"></iconify-icon>Processing...';

                fetch(`/dashboard/teams/${teamId}/reassign-resource-manager`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        const modal = bootstrap.Modal.getInstance(shuffleTeamRmModal);
                        modal.hide();
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        const errorDiv = document.getElementById('teamRmModalErrors');
                        errorDiv.textContent = data.message || 'An error occurred';
                        errorDiv.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while updating resource manager');
                })
                .finally(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                });
            });
        }
    }
});
</script>

{{-- Manage Members Modal --}}
<div class="modal fade" id="manageMembersModal" tabindex="-1" aria-labelledby="manageMembersLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="manageMembersLabel">Manage Team Members</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-24">
                <form id="manageMembersForm" action="#" method="POST">
                    @csrf
                    <input type="hidden" id="teamIdInput" name="team_id">
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Team</label>
                        <div class="p-3 bg-light rounded">
                            <span id="teamNameDisplay" class="fw-medium"></span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Current Members</label>
                        <div id="teamMembersList" style="max-height: 300px; overflow-y: auto;">
                            <!-- Members will be loaded here -->
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            Close
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>