@extends('layout.layout')

@php
$title = 'Assign Projects';
$subTitle = 'Assign projects to client';
@endphp

@section('content')
<div class="card h-100 p-0 radius-12">
    <div class="card-header p-24">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0">Assign Projects to Client</h5>
                <p class="text-muted mb-0">Assign projects to: <strong>{{ $client->name }}</strong></p>
            </div>
            <a href="{{ route('clients.index') }}" class="btn btn-outline-secondary">
                <iconify-icon icon="lucide:arrow-left" class="me-2"></iconify-icon>
                Back to Clients List
            </a>
        </div>
    </div>

    <div class="card-body p-24">
        @if($errors->any())
        <div class="alert alert-danger radius-8">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        {{-- Client Information --}}
        <div class="card mb-24" style="background: #f8f9fa;">
            <div class="card-body p-20">
                <h6 class="mb-16 fw-bold">Client Information</h6>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="d-flex align-items-center gap-12">
                            @if($client->profile_image)
                                <img src="{{ asset('storage/'.$client->profile_image) }}" alt="Avatar" style="width:50px;height:50px;border-radius:50%;object-fit:cover;">
                            @else
                                <div style="width:50px;height:50px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;font-weight:700;">
                                    {{ $client->initials }}
                                </div>
                            @endif
                            <div>
                                <div class="text-sm text-muted">Name</div>
                                <div class="fw-medium">{{ $client->name }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div>
                            <div class="text-sm text-muted">Email</div>
                            <div class="fw-medium">{{ $client->email }}</div>
                        </div>
                    </div>
                    <div class="col-md-2 mb-3">
                        <div>
                            <div class="text-sm text-muted">Status</div>
                            <div>
                                @if($client->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 mb-3">
                        <div>
                            <div class="text-sm text-muted">Current Projects</div>
                            <div class="fw-medium">
                                <span class="badge bg-info">{{ $client->projects->count() }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 mb-3">
                        <div>
                            <div class="text-sm text-muted">Company</div>
                            <div class="fw-medium">{{ $client->company ? $client->company->name : 'N/A' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ url('/clients/' . $client->id . '/assign-projects') }}">
            @csrf

            @if($projects->count() > 0)
                <div class="mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="mb-0">Select Projects</h6>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAll()">Select All</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAll()">Deselect All</button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">
                                        <input type="checkbox" id="selectAllCheckbox" onchange="toggleAll(this)">
                                    </th>
                                    <th>Project Name</th>
                                    <th>Status</th>
                                    <th>Project Manager</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($projects as $project)
                                    <tr onclick="toggleProjectCheckbox({{ $project->id }})" style="cursor: pointer;" class="project-row">
                                        <td onclick="event.stopPropagation();">
                                            <div class="form-check">
                                                <input type="checkbox" 
                                                       name="project_ids[]" 
                                                       value="{{ $project->id }}"
                                                       class="form-check-input project-checkbox"
                                                       id="project_{{ $project->id }}"
                                                       {{ in_array($project->id, $assignedProjectIds) ? 'checked' : '' }}
                                                       onchange="updateRowStyle({{ $project->id }})">
                                            </div>
                                        </td>
                                        <td>
                                            <strong>{{ $project->name }}</strong>
                                            @if($project->description)
                                                <br><small class="text-muted">{{ Str::limit($project->description, 50) }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $project->status == 'completed' ? 'success' : ($project->status == 'in_progress' ? 'warning' : 'info') }}">
                                                {{ ucfirst($project->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $project->projectManager ? $project->projectManager->name : 'N/A' }}</td>
                                        <td>{{ $project->start_date ? $project->start_date->format('Y-m-d') : 'N/A' }}</td>
                                        <td>{{ $project->end_date ? $project->end_date->format('Y-m-d') : 'N/A' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="alert alert-info radius-8">
                    <iconify-icon icon="mdi:information" class="me-2"></iconify-icon>
                    No projects available. Please create projects first.
                </div>
            @endif

            <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                <a href="{{ route('clients.index') }}" class="btn btn-outline-secondary">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary" {{ $projects->count() == 0 ? 'disabled' : '' }}>
                    <iconify-icon icon="lucide:save" class="me-2"></iconify-icon>
                    Assign Projects
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function toggleAll(checkbox) {
    const checkboxes = document.querySelectorAll('.project-checkbox');
    checkboxes.forEach(cb => {
        cb.checked = checkbox.checked;
        const projectId = cb.value;
        updateRowStyle(projectId);
    });
}

function selectAll() {
    document.querySelectorAll('.project-checkbox').forEach(cb => {
        cb.checked = true;
        const projectId = cb.value;
        updateRowStyle(projectId);
    });
    document.getElementById('selectAllCheckbox').checked = true;
}

function deselectAll() {
    document.querySelectorAll('.project-checkbox').forEach(cb => {
        cb.checked = false;
        const projectId = cb.value;
        updateRowStyle(projectId);
    });
    document.getElementById('selectAllCheckbox').checked = false;
}

function toggleProjectCheckbox(projectId) {
    const checkbox = document.getElementById('project_' + projectId);
    if (checkbox) {
        checkbox.checked = !checkbox.checked;
        updateRowStyle(projectId);
    }
}

function updateRowStyle(projectId) {
    const checkbox = document.getElementById('project_' + projectId);
    if (checkbox) {
        const row = checkbox.closest('tr');
        if (checkbox.checked) {
            row.style.backgroundColor = '#e7f3ff';
            row.style.borderLeft = '3px solid #0d6efd';
        } else {
            row.style.backgroundColor = '';
            row.style.borderLeft = '';
        }
    }
}

// Initialize row styles on page load
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.project-checkbox').forEach(cb => {
        updateRowStyle(cb.value);
    });
});
</script>
@endpush
@endsection



