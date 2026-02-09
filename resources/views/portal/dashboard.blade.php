@extends('layout.portal')

@php
    $title = 'Dashboard';
    $subTitle = 'Overview';
@endphp

@section('content')
<div class="row gy-4">
    <div class="col-xxl-3 col-sm-6">
        <div class="card p-3 radius-8 shadow-none bg-primary-50 border-0 h-100">
            <div class="d-flex align-items-center gap-2">
                <span class="mb-0 w-48-px h-48-px bg-primary-600 flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                    <iconify-icon icon="solar:folder-bold-duotone" class="icon"></iconify-icon>
                </span>
                <div>
                    <span class="mb-2 fw-medium text-secondary-light text-md">Total Projects</span>
                    <h6 class="fw-semibold text-primary-light mb-1">{{ $projects->total() }}</h6>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
                <h6 class="text-lg fw-semibold mb-0">My Projects</h6>
            </div>
            <div class="card-body p-24">
                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Project Name</th>
                                <th scope="col">Project Manager</th>
                                <th scope="col">Status</th>
                                <th scope="col">Start Date</th>
                                <th scope="col" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($projects as $project)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="w-40-px h-40-px rounded-circle flex-shrink-0 bg-primary-50 text-primary-600 d-flex justify-content-center align-items-center">
                                            <span class="fw-semibold">{{ strtoupper(substr($project->name, 0, 2)) }}</span>
                                        </div>
                                        <div>
                                            <h6 class="text-md fw-semibold mb-1">{{ $project->name }}</h6>
                                            <span class="text-sm text-secondary-light">{{ $project->service_category_id ? 'Service Project' : 'General Project' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($project->projectManager)
                                        <div class="d-flex align-items-center gap-2">
                                            @if($project->projectManager->profile_image)
                                                <img src="{{ asset('storage/'.$project->projectManager->profile_image) }}" alt="" class="w-32-px h-32-px rounded-circle object-fit-cover">
                                            @else
                                                <div class="w-32-px h-32-px rounded-circle bg-info-50 text-info-600 d-flex justify-content-center align-items-center text-xs fw-bold">
                                                    {{ $project->projectManager->initials }}
                                                </div>
                                            @endif
                                            <span class="text-secondary-light text-sm">{{ $project->projectManager->name }}</span>
                                        </div>
                                    @else
                                        <span class="text-secondary-light text-sm">Unassigned</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $statusClass = match($project->status) {
                                            'completed' => 'bg-success-focus text-success-main',
                                            'in_progress' => 'bg-primary-focus text-primary-main',
                                            'on_hold' => 'bg-warning-focus text-warning-main',
                                            'cancelled' => 'bg-danger-focus text-danger-main',
                                            default => 'bg-info-focus text-info-main'
                                        };
                                        $statusLabel = ucfirst(str_replace('_', ' ', $project->status));
                                    @endphp
                                    <span class="badge {{ $statusClass }} px-16 py-8 radius-8 text-sm status-badge">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td>{{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('d M Y') : 'TBD' }}</td>
                                <td class="text-center">
                                    <a href="{{ route('portal.project', $project) }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-2">
                                        <iconify-icon icon="solar:eye-bold" class="text-lg"></iconify-icon>
                                        Details
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center">
                                        <iconify-icon icon="solar:folder-with-files-outline" class="text-secondary-light text-5xl mb-3"></iconify-icon>
                                        <h6 class="text-secondary-light">No projects assigned yet.</h6>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    {{ $projects->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
