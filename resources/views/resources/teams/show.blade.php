@extends('layout.layout')

@php
$title = 'Team Details';
$subTitle = 'View team information';
@endphp

@section('content')
<div class="card h-100 p-0 radius-12">
    <div class="card-header p-24">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0">Team Details</h5>
                <p class="text-muted mb-0">View team information and members</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('teams.index') }}" class="btn btn-outline-secondary">
                    <iconify-icon icon="lucide:arrow-left" class="me-2"></iconify-icon>
                    Back to Teams List
                </a>
            </div>
        </div>
    </div>

    <div class="card-body p-24">
        <div class="row">
            <div class="col-md-9">
                {{-- Basic Information --}}
                <div class="card border-0 bg-light mb-4">
                    <div class="card-header bg-transparent">
                        <h6 class="mb-0">👥 Team Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Team Name</label>
                                <p class="mb-0">{{ $team->name }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Team Type</label>
                                <p class="mb-0">
                                    <span class="badge bg-info">{{ $team->type }}</span>
                                </p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Resource Manager</label>
                                <p class="mb-0">
                                    @if($team->resourceManager)
                                        <span class="badge bg-primary">{{ $team->resourceManager->name }}</span>
                                    @else
                                        <span class="text-muted">Unassigned</span>
                                    @endif
                                </p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Status</label>
                                <p class="mb-0">
                                    <span class="badge bg-success">Active</span>
                                </p>
                            </div>
                            @if($team->description)
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold">Description</label>
                                <p class="mb-0">{{ $team->description }}</p>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Team Members --}}
                <div class="card border-0 bg-light mb-4">
                    <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
                        <h6 class="mb-0">👤 Team Members ({{ $team->users->count() }})</h6>
                    </div>
                    <div class="card-body">
                        @if($team->users->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($team->users as $member)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    @if($member->profile_image)
                                                        <img src="{{ asset('storage/'.$member->profile_image) }}" 
                                                             alt="Avatar" 
                                                             style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                                                    @else
                                                        <div style="width:32px;height:32px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;">
                                                            {{ substr($member->name, 0, 2) }}
                                                        </div>
                                                    @endif
                                                    <span>{{ $member->name }}</span>
                                                </div>
                                            </td>
                                            <td>{{ $member->email }}</td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    {{ $member->roles->pluck('name')->implode(', ') }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($member->is_active)
                                                    <span class="badge bg-success">Active</span>
                                                @else
                                                    <span class="badge bg-secondary">Inactive</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0">No members assigned to this team.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                {{-- Quick Stats --}}
                <div class="card border-0 bg-light mb-4">
                    <div class="card-header bg-transparent">
                        <h6 class="mb-0">📊 Quick Stats</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Total Members</label>
                            <h4 class="mb-0">{{ $team->users->count() }}</h4>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Active Members</label>
                            <h4 class="mb-0">{{ $team->users->where('is_active', true)->count() }}</h4>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Created At</label>
                            <p class="mb-0">{{ $team->created_at->format('M d, Y') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
