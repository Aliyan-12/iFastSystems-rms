@extends('layout.layout')

@php
$title = 'Staff Member Details';
$subTitle = 'View staff member information';
@endphp

@section('content')
<div class="card h-100 p-0 radius-12">
    <div class="card-header p-24">
        <div class="d-flex align-items-center justify-content-between">
            <div>

            </div>
            <div class="d-flex gap-2">
                @if ($staff->id === auth()->id())
                <a href="{{ route('staff.edit', $staff) }}" class="btn btn-outline-primary">
                    <iconify-icon icon="lucide:edit" class="me-2"></iconify-icon>
                    Edit
                </a>
                @endif

                <a href="{{ route('staff.index') }}" class="btn btn-outline-secondary">
                    <iconify-icon icon="lucide:arrow-left" class="me-2"></iconify-icon>
                    Back to Staff List
                </a>
            </div>
        </div>
    </div>

    <div class="card-body p-24">
        <div class="row">
            <div class="col-12">
          
                {{-- Basic Information --}}
                <div class="card border-0 bg-light mb-4">
                    <div class="card-header bg-transparent">
                        <h6 class="mb-0">👤 Basic Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                            @if($staff->profile_image)
                            <img src="{{ asset('storage/' . $staff->profile_image) }}" alt="{{ $staff->name }}"
                                class="rounded-circle flex-shrink-0" width="80" height="80">
                            @else
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width:80px; height:80px; font-size:24px;">
                                {{ $staff->initials }}
                            </div>
                            @endif
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Full Name</label>
                                <p class="mb-0">{{ $staff->name }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Email Address</label>
                                <p class="mb-0">{{ $staff->email }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Email Address</label>
                                <p class="mb-0">{{ $staff->email }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Role</label>
                                <p class="mb-0">
                                    <span
                                        class="badge bg-primary">{{ $staff->roles->pluck('name')->implode(', ') }}</span>
                                </p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Status</label>
                                <p class="mb-0">
                                    @if($staff->is_active)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Per Hour Rate</label>
                                <p class="mb-0">
                                    {{ \App\Helpers\CurrencyHelper::symbol() }}{{ number_format($staff->per_hour_rate, 2) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Location Information --}}
                <div class="card border-0 bg-light mb-4">
                    <div class="card-header bg-transparent">
                        <h6 class="mb-0">📍 Location Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Country</label>
                                <p class="mb-0">{{ $staff->country ?? 'Not specified' }}</p>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">City</label>
                                <p class="mb-0">{{ $staff->city ?? 'Not specified' }}</p>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Full Address</label>
                                <p class="mb-0">{{ $staff->full_address ?? 'Not specified' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Account Information --}}
                <div class="card border-0 bg-light">
                    <div class="card-header bg-transparent">
                        <h6 class="mb-0">🔐 Account Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Member Since</label>
                                <p class="mb-0">{{ $staff->created_at->format('M d, Y') }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Last Updated</label>
                                <p class="mb-0">{{ $staff->updated_at->format('M d, Y H:i') }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Email Verified</label>
                                <p class="mb-0">
                                    @if($staff->email_verified_at)
                                    <span class="badge bg-success">Verified</span>
                                    <small
                                        class="text-muted d-block">{{ $staff->email_verified_at->format('M d, Y') }}</small>
                                    @else
                                    <span class="badge bg-warning">Not Verified</span>
                                    @endif
                                </p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Company</label>
                                <p class="mb-0">{{ $staff->company->name ?? 'In House' }}</p>
                            </div>
                        </div>
                    </div>
                </div>




                {{-- Skills (read-only) --}}
                <div class="card border-0 bg-light mb-4">
                    <div class="card-header bg-transparent d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h6 class="mb-0">🧠 Skills</h6>
                        @role('Resource Manager')
                        @if(!$skills->isEmpty())
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <label class="mb-0 d-flex align-items-center gap-1 small">
                                <input type="checkbox" id="selectAllSkills" class="form-check-input"> Select all
                            </label>
                            <form id="bulkApproveSkillsForm" action="{{ route('skills.bulk-approve', $staff) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success" id="bulkApproveSkillsBtn" disabled title="Approve selected pending skills">
                                    <iconify-icon icon="mdi:check-circle-multiple" class="me-1"></iconify-icon>
                                    Bulk Approve
                                </button>
                            </form>
                            <button type="button" class="btn btn-sm btn-primary" id="bulkUpdateSkillsBtn" disabled data-bs-toggle="modal" data-bs-target="#bulkUpdateSkillModal" title="Update level for selected skills">
                                <iconify-icon icon="mdi:update" class="me-1"></iconify-icon>
                                Bulk Update
                            </button>
                        </div>
                        @endif
                        @endrole
                    </div>

                    <div class="card-body">
                        @if($skills->isEmpty())
                        <p class="text-muted">No skills found</p>
                        @else
                        <div class="table-responsive">
                            <table class="table bordered-table sm-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        @role('Resource Manager')
                                        <th class="text-nowrap" style="width: 2.5rem;">
                                            <input type="checkbox" id="selectAllSkillsHeader" class="form-check-input" title="Select all">
                                        </th>
                                        @endrole
                                        <th>Type</th>
                                        <th>Category</th>
                                        <th>Parent/Sub-Category</th>
                                        <th>Service/Equipment</th>
                                        <th>Level</th>
                                        <th> Status</th>
                                        @role('Resource Manager')
                                        <th>Action</th>
                                        @endrole
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($skills as $skill)
                                    <tr>
                                        @role('Resource Manager')
                                        <td>
                                            @php
                                                $skillName = $skill->skill_type === 'equipment' ? ($skill->equipment->name ?? '—') : ($skill->service->name ?? '—');
                                            @endphp
                                            <input type="checkbox" class="form-check-input skill-row-cb" name="skill_ids[]" value="{{ $skill->id }}" data-pending="{{ $skill->approval_status === 'pending' ? '1' : '0' }}" data-skill-name="{{ e($skillName) }}" data-skill-level="{{ $skill->level ?? 'beginner' }}">
                                        </td>
                                        @endrole
                                        <td>{{ ucfirst($skill->skill_type) ?? '—' }}</td>

                                        {{-- Category --}}
                                        <td>
                                            @if($skill->skill_type === 'equipment')
                                                @if($skill->equipment && $skill->equipment->category)
                                                    {{ $skill->equipment->category->name }}
                                                @else
                                                    —
                                                @endif
                                            @else
                                                @if($skill->service && $skill->service->category)
                                                    {{ $skill->service->category->name }}
                                                @else
                                                    —
                                                @endif
                                            @endif
                                        </td>

                                        {{-- Parent/Sub-Category --}}
                                        <td>
                                            @if($skill->skill_type === 'service')
                                                @if($skill->service && $skill->service->parentService)
                                                    {{ $skill->service->parentService->name }}
                                                @else
                                                    —
                                                @endif
                                            @else
                                                —
                                            @endif
                                        </td>

                                        {{-- Service/Equipment --}}
                                        <td>
                                            @if($skill->skill_type === 'equipment')
                                                {{ $skill->equipment->name ?? '—' }}
                                            @else
                                                {{ $skill->service->name ?? '—' }}
                                            @endif
                                        </td>

                                        {{-- Level --}}
                                        <td class="text-capitalize">
                                            @php
                                            $badge = match($skill->level) {
                                            'advanced' => 'bg-success',
                                            'intermediate' => 'bg-info',
                                            'beginner' => 'bg-warning',
                                            default => 'bg-secondary'
                                            };
                                            @endphp
                                            <span class="badge {{ $badge }}">
                                                {{ $skill->level ?? '—' }}
                                            </span>
                                        </td>

                                        {{-- Approval Status --}}
                                        <td>
                                            <span
                                                class="badge {{ $skill->approval_status === 'approved' ? 'bg-success' : 'bg-warning' }}">
                                                {{ ucfirst($skill->approval_status) }}
                                            </span>
                                        </td>

                                        {{-- Action --}}
                                        @role('Resource Manager')
                                        <td>
                                            @if($skill->approval_status === 'pending')
                                            {{-- Approve button --}}
                                            <form action="{{ route('skills.approve', $skill->id) }}" method="POST"
                                                class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                            </form>
                                            @endif
                                            {{-- Update button (always available) --}}
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                                                data-bs-target="#updateSkillModal" data-id="{{ $skill->id }}"
                                                data-level="{{ $skill->level }}">
                                                Update
                                            </button>
                                        </td>
                                        @endrole
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Update Modal (single skill) --}}
                <div class="modal fade" id="updateSkillModal" tabindex="-1" aria-labelledby="updateSkillLabel"
                    aria-hidden="true">
                    <div class="modal-dialog">
                        <form id="updateSkillForm" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="updateSkillLabel">Update Skill</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <label for="level" class="form-label fw-bold">Level</label>
                                    <select name="level" id="level" class="form-control">
                                        <option value="beginner">Beginner</option>
                                        <option value="intermediate">Intermediate</option>
                                        <option value="advanced">Advanced</option>
                                    </select>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Update</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Bulk Update Level Modal (per-skill level) --}}
                @role('Resource Manager')
                <div class="modal fade" id="bulkUpdateSkillModal" tabindex="-1" aria-labelledby="bulkUpdateSkillLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-scrollable">
                        <div class="modal-content">
                            <form id="bulkUpdateSkillsForm" action="{{ route('skills.bulk-update', $staff) }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title" id="bulkUpdateSkillLabel">Bulk Update Level</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="text-muted small mb-3">Set level for each selected skill.</p>
                                    <div id="bulkUpdateSkillsList" class="d-flex flex-column gap-3"></div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Update All</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endrole
            </div>

        </div>
    </div>
</div>
@endsection
<script>
document.addEventListener("DOMContentLoaded", function() {
    var updateModal = document.getElementById("updateSkillModal");
    if (updateModal) {
        updateModal.addEventListener("show.bs.modal", function(event) {
            var button = event.relatedTarget;
            var skillId = button.getAttribute("data-id");
            var level = button.getAttribute("data-level");
            var form = document.getElementById("updateSkillForm");
            var action = "{{ route('skills.custom-update', ':id') }}".replace(':id', skillId);
            form.action = action;
            document.getElementById("level").value = level || 'beginner';
        });
    }

    var bulkApproveForm = document.getElementById("bulkApproveSkillsForm");
    var bulkApproveBtn = document.getElementById("bulkApproveSkillsBtn");
    var bulkUpdateBtn = document.getElementById("bulkUpdateSkillsBtn");
    var selectAllHeader = document.getElementById("selectAllSkillsHeader");
    var selectAllCheckbox = document.getElementById("selectAllSkills");
    var checkboxes = document.querySelectorAll(".skill-row-cb");
    var bulkUpdateModal = document.getElementById("bulkUpdateSkillModal");
    var bulkUpdateForm = document.getElementById("bulkUpdateSkillsForm");
    var bulkUpdateSkillsList = document.getElementById("bulkUpdateSkillsList");

    function getCheckedPendingCount() {
        var n = 0;
        checkboxes.forEach(function(cb) {
            if (cb.checked && cb.getAttribute("data-pending") === "1") n++;
        });
        return n;
    }
    function getCheckedCount() {
        var n = 0;
        checkboxes.forEach(function(cb) { if (cb.checked) n++; });
        return n;
    }
    function updateBulkButtons() {
        var checkedPending = getCheckedPendingCount();
        var checkedAny = getCheckedCount();
        if (bulkApproveBtn) bulkApproveBtn.disabled = checkedPending === 0;
        if (bulkUpdateBtn) bulkUpdateBtn.disabled = checkedAny === 0;
        var allChecked = checkboxes.length > 0 && checkedAny === checkboxes.length;
        if (selectAllHeader) selectAllHeader.checked = allChecked;
        if (selectAllCheckbox) selectAllCheckbox.checked = allChecked;
    }

    function setAllChecked(checked) {
        checkboxes.forEach(function(cb) { cb.checked = checked; });
        if (selectAllHeader) selectAllHeader.checked = checked;
        if (selectAllCheckbox) selectAllCheckbox.checked = checked;
        updateBulkButtons();
    }

    if (checkboxes.length) {
        checkboxes.forEach(function(cb) { cb.addEventListener("change", updateBulkButtons); });
        if (selectAllHeader) {
            selectAllHeader.addEventListener("change", function() {
                setAllChecked(selectAllHeader.checked);
            });
        }
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener("change", function() {
                setAllChecked(selectAllCheckbox.checked);
            });
        }
    }

    if (bulkApproveForm) {
        bulkApproveForm.addEventListener("submit", function(e) {
            var pendingIds = [];
            checkboxes.forEach(function(cb) {
                if (cb.checked && cb.getAttribute("data-pending") === "1") pendingIds.push(cb.value);
            });
            if (pendingIds.length === 0) {
                e.preventDefault();
                return false;
            }
            bulkApproveForm.querySelectorAll("input[name='skill_ids[]']").forEach(function(inp) { inp.remove(); });
            pendingIds.forEach(function(id) {
                var input = document.createElement("input");
                input.type = "hidden";
                input.name = "skill_ids[]";
                input.value = id;
                bulkApproveForm.appendChild(input);
            });
        });
    }

    if (bulkUpdateModal && bulkUpdateSkillsList) {
        bulkUpdateModal.addEventListener("show.bs.modal", function() {
            var selected = [];
            checkboxes.forEach(function(cb) {
                if (cb.checked) {
                    selected.push({
                        id: cb.value,
                        name: cb.getAttribute("data-skill-name") || "Skill",
                        level: cb.getAttribute("data-skill-level") || "beginner"
                    });
                }
            });
            bulkUpdateSkillsList.innerHTML = "";
            var opts = "<option value=\"beginner\">Beginner</option><option value=\"intermediate\">Intermediate</option><option value=\"advanced\">Advanced</option>";
            selected.forEach(function(s, i) {
                var row = document.createElement("div");
                row.className = "border rounded p-2 bg-light";
                var levelSelect = document.createElement("select");
                levelSelect.name = "skills[" + i + "][level]";
                levelSelect.className = "form-select form-select-sm";
                levelSelect.innerHTML = opts;
                levelSelect.value = s.level;
                var hidden = document.createElement("input");
                hidden.type = "hidden";
                hidden.name = "skills[" + i + "][id]";
                hidden.value = s.id;
                var label = document.createElement("label");
                label.className = "form-label small fw-semibold mb-1 d-block";
                label.textContent = s.name;
                row.appendChild(label);
                row.appendChild(hidden);
                row.appendChild(levelSelect);
                bulkUpdateSkillsList.appendChild(row);
            });
        });
    }
});
</script>