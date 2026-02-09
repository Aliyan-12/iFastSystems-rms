@extends('layout.layout')

@php
    $title = 'My Tasks';
    $subTitle = 'Manage your assigned project tasks';
@endphp

@section('content')
<div class="row gy-4">
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12 border-0 shadow-sm">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <iconify-icon icon="lucide:clipboard-list" class="text-primary-600 text-xl"></iconify-icon>
                    <h6 class="text-lg fw-semibold mb-0">List of Assigned Tasks</h6>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-primary-600 text-white rounded-pill px-12 py-6">{{ $tasks->count() }} Tasks</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Task Name & Project</th>
                                <th scope="col">Job Name</th>
                                <th scope="col">Timeline</th>
                                <th scope="col" class="text-center">Status</th>
                                <th scope="col" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tasks as $task)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="w-40-px h-40-px rounded-circle bg-primary-50 d-flex align-items-center justify-content-center flex-shrink-0">
                                                <iconify-icon icon="lucide:check-square" class="text-primary-600 text-xl"></iconify-icon>
                                            </div>
                                            <div>
                                                <h6 class="text-md mb-0 fw-semibold">{{ $task['task_name'] ?? 'Unnamed Task' }}</h6>
                                                <span class="text-xs text-secondary-light d-block mt-1">
                                                    <iconify-icon icon="lucide:briefcase" class="text-xs align-middle"></iconify-icon>
                                                    {{ $task['project_name'] }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border radius-6 fw-medium px-8 py-4">
                                            {{ $task['job_name'] ?? 'General' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <div class="d-flex align-items-center gap-2 text-xs">
                                                <span class="text-secondary-light" style="width: 40px;">Start:</span>
                                                <span class="fw-medium text-neutral-800">{{ $task['start_date'] ? \Carbon\Carbon::parse($task['start_date'])->format('d M, Y') : '-' }}</span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2 text-xs">
                                                <span class="text-secondary-light" style="width: 40px;">End:</span>
                                                <span class="fw-medium text-neutral-800">{{ $task['end_date'] ? \Carbon\Carbon::parse($task['end_date'])->format('d M, Y') : '-' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $status = strtolower($task['status'] ?? 'todo');
                                            $badgeClass = match($status) {
                                                'completed' => 'bg-success-focus text-success-600',
                                                'in_progress', 'in-progress' => 'bg-primary-focus text-primary-600',
                                                'todo' => 'bg-info-focus text-info-600',
                                                default => 'bg-neutral-100 text-neutral-600',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }} border-0 text-xs px-12 py-6 radius-pill fw-medium">
                                            {{ ucfirst(str_replace(['_', '-'], ' ', $status)) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center gap-2">
                                            <a href="{{ route('projects.task', ['project' => $task['project_id'], 'taskIndex' => $task['task_index']]) }}" 
                                               class="w-32-px h-32-px bg-primary-focus text-primary-600 rounded-8 d-inline-flex align-items-center justify-content-center hover-bg-primary-600 hover-text-white transition-all-200"
                                               title="View Details">
                                                <iconify-icon icon="lucide:eye" class="text-lg"></iconify-icon>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-48">
                                        <div class="d-flex flex-column align-items-center">
                                            <div class="w-80-px h-80-px bg-neutral-50 rounded-circle d-flex align-items-center justify-content-center mb-16">
                                                <iconify-icon icon="lucide:clipboard-list" class="text-neutral-300 display-4"></iconify-icon>
                                            </div>
                                            <h6 class="text-neutral-800 fw-bold mb-8">No assigned tasks found</h6>
                                            <p class="text-secondary-light mb-0">Tasks assigned specifically to you by Resource Managers will appear here.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if(method_exists($tasks, 'links'))
                <div class="p-24 border-top">
                    {{ $tasks->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
