@extends('layout.portal')

@php
    $title = 'Project Details';
    $subTitle = $project->name;
@endphp

@section('content')
<div class="row gy-4">
    <!-- Project Info Card -->
    <div class="col-lg-8">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <h6 class="text-lg fw-semibold mb-0">Project Information</h6>
            </div>
            <div class="card-body p-24">
                <div class="d-flex align-items-center justify-content-between gap-3 mb-24">
                    <div>
                        <span class="text-secondary-light text-sm mb-1 d-block">Project Name</span>
                        <h6 class="mb-0">{{ $project->name }}</h6>
                    </div>
                     <div>
                        <span class="text-secondary-light text-sm mb-1 d-block">Status</span>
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
                        <span class="badge {{ $statusClass }} px-16 py-8 radius-8 text-sm">
                            {{ $statusLabel }}
                        </span>
                    </div>
                </div>
                
                <div class="row g-4 mb-24">
                    <div class="col-sm-6">
                        <span class="text-secondary-light text-sm mb-1 d-block">Start Date</span>
                        <p class="text-primary-light fw-medium mb-0">{{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('d M Y') : 'TBD' }}</p>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-secondary-light text-sm mb-1 d-block">End Date</span>
                        <p class="text-primary-light fw-medium mb-0">{{ $project->end_date ? \Carbon\Carbon::parse($project->end_date)->format('d M Y') : 'TBD' }}</p>
                    </div>
                </div>

                <div class="mb-24">
                    <span class="text-secondary-light text-sm mb-1 d-block">Description</span>
                    <p class="text-secondary-light mb-0">
                        {{ $project->description ?? 'No description provided.' }}
                    </p>
                </div>
                
                 <!-- Tasks / Milestones Preview if available -->
                 @if($project->work_plan)
                 <div class="mt-32">
                     <h6 class="text-md fw-semibold mb-16">Work Plan Summary</h6>
                     <div class="alert alert-info bg-info-50 text-info-800 border-0 radius-8">
                         <div class="d-flex align-items-start gap-2">
                             <iconify-icon icon="solar:info-circle-outline" class="text-xl mt-1"></iconify-icon>
                             <p class="mb-0 text-sm">Detailed task progress is managed internally. Please contact your Project Manager for specific updates.</p>
                         </div>
                     </div>
                 </div>
                 @endif

            </div>
        </div>
    </div>

    <!-- Project Manager Card -->
    <div class="col-lg-4">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <h6 class="text-lg fw-semibold mb-0">Project Manager</h6>
            </div>
            <div class="card-body p-24">
                @if($project->projectManager)
                    <div class="text-center">
                        @if($project->projectManager->profile_image)
                            <img src="{{ asset('storage/'.$project->projectManager->profile_image) }}" alt="" class="w-80-px h-80-px rounded-circle object-fit-cover mb-16">
                        @else
                           <div class="w-80-px h-80-px rounded-circle bg-info-50 text-info-600 d-flex justify-content-center align-items-center text-3xl fw-bold mb-16 mx-auto">
                                {{ $project->projectManager->initials }}
                            </div>
                        @endif
                        <h6 class="mb-1">{{ $project->projectManager->name }}</h6>
                        <span class="text-secondary-light text-sm d-block mb-3">Project Manager</span>
                        
                        <div class="d-flex flex-column gap-2 text-start mt-24">
                            <div class="d-flex align-items-center gap-2">
                                <span class="w-32-px h-32-px bg-base rounded-circle d-flex justify-content-center align-items-center text-primary-600 shadow-sm border border-neutral-200">
                                    <iconify-icon icon="solar:letter-outline"></iconify-icon>
                                </span>
                                <span class="text-secondary-light text-sm">{{ $project->projectManager->email }}</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="text-center py-4">
                        <iconify-icon icon="solar:user-circle-outline" class="text-4xl text-secondary-light opacity-50 mb-2"></iconify-icon>
                        <p class="text-secondary-light mb-0">No Project Manager assigned.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
