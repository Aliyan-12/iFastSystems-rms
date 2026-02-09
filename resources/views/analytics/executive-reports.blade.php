@extends('layout.layout')

@php
    $title = 'Executive Reports';
    $subTitle = 'Dashboards & Analytics (Advanced)';
@endphp

@section('content')
<div class="row gy-4">
    <div class="col-12">
        <div class="card radius-8 border">
            <div class="card-header p-24 border-bottom">
                <h5 class="mb-0 fw-bold">Executive Reports</h5>
                <p class="text-muted mb-0 text-sm">Comprehensive overview of projects and resources</p>
            </div>
            <div class="card-body p-24">
                <div class="row gy-4 mb-24">
                    <div class="col-md-3">
                        <div class="card p-20 radius-8 border bg-primary-focus">
                            <div class="d-flex align-items-center gap-2">
                                <iconify-icon icon="mdi:folder-multiple" class="text-primary-600" style="font-size: 32px;"></iconify-icon>
                                <div>
                                    <span class="text-secondary-light text-sm d-block">Total Projects</span>
                                    <h4 class="fw-bold mb-0">{{ $totalProjects }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card p-20 radius-8 border bg-success-focus">
                            <div class="d-flex align-items-center gap-2">
                                <iconify-icon icon="mdi:play-circle" class="text-success-600" style="font-size: 32px;"></iconify-icon>
                                <div>
                                    <span class="text-secondary-light text-sm d-block">Active Projects</span>
                                    <h4 class="fw-bold mb-0">{{ $activeProjects }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card p-20 radius-8 border bg-info-focus">
                            <div class="d-flex align-items-center gap-2">
                                <iconify-icon icon="mdi:check-circle" class="text-info-600" style="font-size: 32px;"></iconify-icon>
                                <div>
                                    <span class="text-secondary-light text-sm d-block">Completed Projects</span>
                                    <h4 class="fw-bold mb-0">{{ $completedProjects }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card p-20 radius-8 border bg-warning-focus">
                            <div class="d-flex align-items-center gap-2">
                                <iconify-icon icon="mdi:account-group" class="text-warning-600" style="font-size: 32px;"></iconify-icon>
                                <div>
                                    <span class="text-secondary-light text-sm d-block">Total Resources</span>
                                    <h4 class="fw-bold mb-0">{{ $totalResources }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card radius-8 border">
                    <div class="card-header p-16 border-bottom">
                        <h6 class="mb-0 fw-semibold">Project Summary</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Project Name</th>
                                        <th>Status</th>
                                        <th>Budget</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Resources</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($projects as $project)
                                    <tr>
                                        <td>{{ $project->name }}</td>
                                        <td>
                                            <span class="badge bg-{{ $project->status === 'completed' ? 'success' : ($project->status === 'in_progress' ? 'info' : 'warning') }}">
                                                {{ ucfirst($project->status) }}
                                            </span>
                                        </td>
                                        <td>{{ App\Helpers\CurrencyHelper::format($project->budget ?? 0, 2) }}</td>
                                        <td>{{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('M d, Y') : '-' }}</td>
                                        <td>{{ $project->end_date ? \Carbon\Carbon::parse($project->end_date)->format('M d, Y') : '-' }}</td>
                                        <td>{{ $project->resourceAllocations->count() }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-24 text-muted">No projects found</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

