@extends('layout.layout')

@php
$title = 'Task Details';
$subTitle = $task['task_name'] ?? 'Unnamed Task';
@endphp

@section('content')

<div class="container-fluid">
    <!-- Breadcrumb & Back -->
    <div class="d-flex align-items-center justify-content-between mb-24">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('projects.show', $project->id) }}" class="text-secondary-light hover-text-primary">
                <iconify-icon icon="lucide:arrow-left" class="text-xl"></iconify-icon>
            </a>
            <span class="text-secondary-light">Projects</span>
            <iconify-icon icon="bi:chevron-right" class="text-secondary-light text-sm"></iconify-icon>
            <span class="text-secondary-light">{{ $project->name }}</span>
            <iconify-icon icon="bi:chevron-right" class="text-secondary-light text-sm"></iconify-icon>
            <span class="fw-semibold text-primary-900">Task Details</span>
        </div>
        
        <div class="d-flex align-items-center gap-2">
           @php
               $hasAssignedUsers = false;
               if (!empty($task['assigned_user_id']) || (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids']) && count($task['assigned_user_ids']) > 0)) {
                   $hasAssignedUsers = true;
               }
               $hasEquipment = !empty($task['equipment_ids']) && is_array($task['equipment_ids']) && count($task['equipment_ids']) > 0;
               
               // Check if project or task is completed
               $isProjectCompleted = ($project->status === 'completed');
               $isTaskCompleted = ($task['status'] ?? 'todo') === 'completed';
           @endphp
           
           {{-- Edit Task Button - Only visible when task/project is NOT assigned and NOT completed --}}
           @if(!$hasAssignedUsers && !$hasEquipment && !$isProjectCompleted && !$isTaskCompleted && (auth()->user()->hasRole('Resource Manager') || auth()->user()->hasRole('Project Manager') || auth()->user()->hasRole('Project Manager Head') || (auth()->user()->hasRole('admin') && auth()->user()->type !== 'partner')))
            <a href="{{ route('projects.edit', $project->id) }}" class="btn btn-outline-primary d-flex align-items-center gap-2 px-20 py-10 radius-8">
                <iconify-icon icon="lucide:edit" class="text-lg"></iconify-icon> 
                Edit Task
            </a>
           @endif
           
           {{-- Assign Resource Button - Only for RM when no resources assigned and not completed --}}
           @if(auth()->user()->hasRole('Resource Manager') && !$hasAssignedUsers && !$hasEquipment && !$isProjectCompleted && !$isTaskCompleted)
            <button class="btn btn-primary d-flex align-items-center gap-2 px-20 py-10 radius-8" data-bs-toggle="modal" data-bs-target="#assignResourceModal">
                <iconify-icon icon="lucide:user-plus" class="text-lg"></iconify-icon> 
                Assign Resource
            </button>
           @endif
        </div>
    </div>
    
    <div class="row">
        <!-- Main Content Column -->
        <div class="col-xl-8">
            
            <!-- Task Header Card -->
            <div class="card border border-neutral-200 shadow-sm radius-12 overflow-hidden mb-24">
                <div class="card-body p-24">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-20">
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <span class="badge bg-neutral-100 text-neutral-600 border border-neutral-200 fw-medium px-8 py-4 radius-4 text-xs">
                                     {{ $task['job_name'] ?? 'No Job Name' }}
                                </span>
                                @php
                                    $status = $task['status'] ?? 'todo';
                                    
                                    // Check if task is delayed (end date passed and not completed)
                                    $isDelayed = false;
                                    if (!empty($task['end_date']) && $status !== 'completed') {
                                        $endDate = \Carbon\Carbon::parse($task['end_date'])->endOfDay();
                                        $now = \Carbon\Carbon::now();
                                        if ($now->gt($endDate)) {
                                            $isDelayed = true;
                                        }
                                    }
                                    
                                    // Check if task was completed late
                                    $wasCompletedLate = ($task['was_delayed'] ?? false);
                                    
                                    if ($status === 'completed' && $wasCompletedLate) {
                                        $statusClass = 'bg-success border-warning-100';
                                        $statusText = 'Completed (Delayed)';
                                    } elseif ($isDelayed) {
                                        $statusClass = 'bg-danger border-danger-100';
                                        $statusText = 'Delayed';
                                    } else {
                                        $statusClass = match($status) {
                                            'in_progress' => 'bg-primary border-primary-100',
                                            'completed' => 'bg-success border-success-100',
                                            default => 'bg-warning border-secondary-100',
                                        };
                                        $statusText = ucfirst(str_replace('_', ' ', $status));
                                    }
                                @endphp
                                <span class="badge {{ $statusClass }} border fw-semibold px-10 py-4 radius-4 text-xs text-uppercase">
                                    {{ $statusText }}
                                </span>
                            </div>
                            <h4 class="mb-8 fw-bold text-primary-900">{{ $task['task_name'] ?? 'Unnamed Task' }}</h4>
                        </div>
                    </div>

                    <div class="row g-3">
                         <div class="col-md-3 col-6">
                             <div class="p-12 radius-8 bg-neutral-50 border border-neutral-200">
                                 <span class="text-secondary-light text-xs d-block mb-4">Start Date</span>
                                 <div class="d-flex align-items-center gap-2">
                                     <iconify-icon icon="lucide:calendar" class="text-primary-500"></iconify-icon>
                                     <span class="fw-semibold text-primary-900 text-sm">
                                         {{ $task['start_date'] ? \Carbon\Carbon::parse($task['start_date'])->format('M d, Y') : 'Not Set' }}
                                     </span>
                                 </div>
                             </div>
                         </div>
                         <div class="col-md-3 col-6">
                             <div class="p-12 radius-8 bg-neutral-50 border border-neutral-200">
                                 <span class="text-secondary-light text-xs d-block mb-4">End Date</span>
                                 <div class="d-flex align-items-center gap-2">
                                     <iconify-icon icon="lucide:calendar-check" class="text-primary-500"></iconify-icon>
                                     <span class="fw-semibold text-primary-900 text-sm">
                                         {{ $task['end_date'] ? \Carbon\Carbon::parse($task['end_date'])->format('M d, Y') : 'Not Set' }}
                                     </span>
                                 </div>
                             </div>
                         </div>
                         <div class="col-md-3 col-6">
                             <div class="p-12 radius-8 bg-neutral-50 border border-neutral-200">
                                 <span class="text-secondary-light text-xs d-block mb-4">Required Hours</span>
                                 <div class="d-flex align-items-center gap-2">
                                     <iconify-icon icon="lucide:clock" class="text-primary-500"></iconify-icon>
                                     <span class="fw-semibold text-primary-900 text-sm">{{ $task['required_hours'] ?? 0 }}h</span>
                                 </div>
                             </div>
                         </div>
                         <div class="col-md-3 col-6">
                             <div class="p-12 radius-8 bg-neutral-50 border border-neutral-200">
                                 <span class="text-secondary-light text-xs d-block mb-4">Duration</span>
                                 <div class="d-flex align-items-center gap-2">
                                     <iconify-icon icon="lucide:hourglass" class="text-primary-500"></iconify-icon>
                                     <span class="fw-semibold text-primary-900 text-sm">
                                        @if($task['start_date'] && $task['end_date'])
                                            {{ \Carbon\Carbon::parse($task['start_date'])->diffInDays(\Carbon\Carbon::parse($task['end_date'])) + 1 }} Days
                                        @else
                                            -
                                        @endif
                                     </span>
                                 </div>
                             </div>
                         </div>
                    </div>
                    
                    @if($task['notes'])
                    <div class="mt-24 pt-24 border-top border-neutral-200">
                        <h6 class="text-md fw-bold text-primary-900 mb-8">Notes</h6>
                        <p class="text-secondary-light text-sm line-height-1.6 mb-0">
                            {{ $task['notes'] }}
                        </p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Resource Allocation Card -->
            <div class="card border border-neutral-200 shadow-sm radius-12 overflow-hidden mb-24">
                <div class="card-header bg-white border-bottom border-neutral-200 px-24 py-16">
                    <h6 class="text-md fw-bold text-primary-900 mb-0">Resource Allocation</h6>
                </div>
                <div class="card-body p-24">
                    @php
                        $hasAssignedUsers = !empty($task['assigned_user_id']) || (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids']) && count($task['assigned_user_ids']) > 0);
                        $hasEquipment = !empty($task['equipment_ids']) && is_array($task['equipment_ids']) && count($task['equipment_ids']) > 0;
                    @endphp
                    @if(!$hasAssignedUsers && !$hasEquipment)
                        <div class="text-center py-40">
                             <div class="w-64-px h-64-px rounded-circle bg-neutral-50 d-flex align-items-center justify-content-center mx-auto mb-16">
                                <iconify-icon icon="lucide:users" class="text-neutral-400 text-3xl"></iconify-icon>
                             </div>
                             <h6 class="text-neutral-800 fw-bold mb-8">No Resources Assigned</h6>
                             <p class="text-neutral-500 text-sm mb-24">Assign a team member or equipment to get this task started.</p>
                             @if(auth()->user()->hasRole('Resource Manager'))
                                <button class="btn btn-primary d-inline-flex align-items-center gap-2 px-20 py-10 radius-8" data-bs-toggle="modal" data-bs-target="#assignResourceModal">
                                    <iconify-icon icon="lucide:plus"></iconify-icon> Assign Resource
                                </button>
                             @endif
                        </div>
                    @else
                        <!-- Assigned Users (Single or Multiple) -->
                        @php
                            $assignedUserIds = [];
                            if (!empty($task['assigned_user_id'])) {
                                $assignedUserIds[] = $task['assigned_user_id'];
                            }
                            if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
                            }
                            
                            // Also check ResourceAllocation table via the passed $resourceAllocations
                            $taskName = $task['task_name'] ?? '';
                            if (isset($groupedAllocations[$taskName])) {
                                foreach ($groupedAllocations[$taskName] as $allocation) {
                                    if ($allocation->user_id) {
                                        $assignedUserIds[] = $allocation->user_id;
                                    }
                                }
                            }
                            
                            // fallback: if current user is assigning themselves via Hard Booking in RM view, 
                            // we also check all allocations for this project that match this user
                            if (auth()->user()->hasRole('Team')) {
                                foreach ($resourceAllocations as $allocation) {
                                    if ($allocation->user_id == auth()->id() && ($allocation->service?->name == $taskName)) {
                                        $assignedUserIds[] = $allocation->user_id;
                                    }
                                }
                            }

                            $assignedUserIds = array_unique(array_filter($assignedUserIds));
                            $assignedUsers = \App\Models\User::whereIn('id', $assignedUserIds)->get();
                        @endphp
                        @if($assignedUsers->count() > 0)
                            <div class="mb-24">
                                <span class="d-block text-secondary-light text-xs fw-bold text-uppercase letter-spacing-1 mb-12">
                                    Assigned {{ $assignedUsers->count() > 1 ? 'Members' : 'Person' }}
                                </span>
                                <div class="d-flex flex-column gap-3">
                                    @foreach($assignedUsers as $assignedUser)
                                    <div class="d-flex align-items-center justify-content-between p-16 border border-neutral-200 radius-8 bg-neutral-50">
                                        <div class="d-flex align-items-center gap-3">
                                            @if($assignedUser->profile_image)
                                                <img src="{{ asset('storage/' . $assignedUser->profile_image) }}" class="w-48-px h-48-px rounded-circle object-fit-cover border border-white shadow-sm">
                                            @else
                                                <div class="w-48-px h-48-px rounded-circle bg-primary-100 text-primary-600 d-flex align-items-center justify-content-center fw-bold border border-white shadow-sm text-lg">
                                                    {{ substr($assignedUser->name, 0, 1) }}
                                                </div>
                                            @endif
                                            <div>
                                                <h6 class="fw-semibold text-primary-900 mb-1">{{ $assignedUser->name }}</h6>
                                                <span class="text-xs text-secondary-light">{{ $assignedUser->email }}</span>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            @if(($assignedUser->type ?? '') === 'partner')
                                                <span class="badge bg-info-focus text-info-600 border border-info-200 text-xs px-8 py-4 radius-4">External</span>
                                            @else
                                                <span class="badge bg-success-focus text-success-600 border border-success-200 text-xs px-8 py-4 radius-4">Internal</span>
                                            @endif
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Assigned Equipment -->
                        @if($task['equipment_ids'] ?? null)
                            @php
                                $equipmentIds = is_array($task['equipment_ids']) ? $task['equipment_ids'] : explode(',', $task['equipment_ids']);
                                $assignedEquipment = \App\Models\Equipment::whereIn('id', $equipmentIds)->get();
                            @endphp
                            @if($assignedEquipment->count() > 0)
                            <div>
                                <span class="d-block text-secondary-light text-xs fw-bold text-uppercase letter-spacing-1 mb-12">Assigned Equipment</span>
                                <div class="d-flex flex-column gap-3">
                                    @foreach($assignedEquipment as $equipment)
                                    <div class="d-flex align-items-center justify-content-between p-16 border border-neutral-200 radius-8 bg-neutral-50">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="w-40-px h-40-px rounded-circle bg-warning-100 text-warning-600 d-flex align-items-center justify-content-center fw-bold border border-white shadow-sm">
                                                <iconify-icon icon="lucide:wrench"></iconify-icon>
                                            </div>
                                            <div>
                                                <h6 class="fw-semibold text-primary-900 mb-1">{{ $equipment->name }}</h6>
                                                <span class="text-xs text-secondary-light">{{ $equipment->category->name ?? 'Equipment' }}</span>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                             <span class="fw-bold text-primary-900 text-md">${{ $equipment->hourly_rate ?? 0 }}</span>
                                             <span class="text-xs text-secondary-light">/hr</span>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        @endif
                    @endif
                </div>
            </div>

        </div>

        <!-- Right Sidebar -->
        <div class="col-xl-4">
             
             <!-- Progress & Actions -->
             <div class="card border border-neutral-200 shadow-sm radius-12 overflow-hidden mb-24">
                <div class="card-header bg-white border-bottom border-neutral-200 px-24 py-16">
                    <h6 class="text-md fw-bold text-primary-900 mb-0">Progress & Actions</h6>
                </div>
                <div class="card-body p-24">
                     @php
                        $taskStatus = $task['status'] ?? 'todo';
                        $requiredHours = (float)($task['required_hours'] ?? 0);
                        $elapsedHours = (float)($task['elapsed_hours'] ?? 0);
                        
                        $progressPercentage = 0;
                        if ($taskStatus === 'completed') {
                            $progressPercentage = 100;
                        } elseif ($taskStatus === 'in_progress' && $requiredHours > 0) {
                            $progressPercentage = min(100, ($elapsedHours / $requiredHours) * 100);
                        }
                        $progressPercentage = round($progressPercentage);
                    @endphp

                    <div class="mb-24">
                        <div class="d-flex align-items-end justify-content-between mb-8">
                            <span class="text-secondary-light text-sm fw-medium">Completion</span>
                            <span class="text-primary-600 fw-bold font-heading text-xl">{{ $progressPercentage }}%</span>
                        </div>
                        <div class="progress h-8-px bg-neutral-100 radius-pill w-100">
                            <div class="progress-bar bg-primary-600 radius-pill" role="progressbar" style="width: {{ $progressPercentage }}%"></div>
                        </div>
                        <div class="mt-12 d-flex justify-content-between text-xs text-secondary-light">
                             <span>Elapsed: {{ number_format($elapsedHours, 2) }}h</span>
                             <span>Required: {{ $requiredHours }}h</span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    @php
                        $isUserAssigned = false;
                        if (($task['assigned_user_id'] ?? null) == auth()->id()) {
                            $isUserAssigned = true;
                        } elseif (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                            if (in_array(auth()->id(), $task['assigned_user_ids'])) {
                                $isUserAssigned = true;
                            }
                        }
                    @endphp
                    @if($isUserAssigned)
                        
                        @php
                            $isStarted = ($taskStatus === 'in_progress');
                            $isCompleted = ($taskStatus === 'completed');
                            
                            // Check if start date is in future
                            $canStart = true;
                            $startRestrictionMsg = '';
                            if (!empty($task['start_date'])) {
                                $startDate = \Carbon\Carbon::parse($task['start_date'])->startOfDay();
                                $today = \Carbon\Carbon::now()->startOfDay();
                                if ($startDate->gt($today)) {
                                    $canStart = false;
                                    $startRestrictionMsg = 'Available on ' . $startDate->format('M d, Y');
                                }
                            }
                        @endphp

                        @if(!$isStarted && !$isCompleted)
                             <div class="d-grid gap-3">
                                 @if($canStart)
                                 <button class="btn btn-primary w-100 py-12 radius-8 d-flex align-items-center justify-content-center gap-2" onclick="startTask({{ $taskIndex }})">
                                     <iconify-icon icon="lucide:play"></iconify-icon> Start Task
                                 </button>
                                 @else
                                 <button class="btn btn-neutral-300 w-100 py-12 radius-8 d-flex align-items-center justify-content-center gap-2 text-neutral-500" disabled>
                                     <iconify-icon icon="lucide:lock"></iconify-icon> Start Task
                                 </button>
                                 <div class="text-center">
                                     <span class="text-xs text-danger-600 bg-danger-50 px-8 py-4 radius-4 border border-danger-100 d-inline-block">
                                        <iconify-icon icon="lucide:clock" class="text-xs me-1 relative-top-1"></iconify-icon> {{ $startRestrictionMsg }}
                                     </span>
                                 </div>
                                 @endif
                                 <div class="d-flex gap-2">
                                     <button class="btn btn-outline-neutral w-100 radius-8 text-secondary-light hover-text-danger" data-bs-toggle="modal" data-bs-target="#requestUnavailabilityModal" onclick="setTaskForRequest({{ $taskIndex }})">
                                         Request Unavailability
                                     </button>
                                     <button class="btn btn-outline-neutral w-100 radius-8 text-secondary-light hover-text-warning" data-bs-toggle="modal" data-bs-target="#requestDelayTaskModal" onclick="setTaskForDelay({{ $taskIndex }})">
                                         Request Delay
                                     </button>
                                 </div>
                             </div>
                        @elseif($isStarted)
                             <div class="bg-primary-50 border border-primary-100 radius-8 p-16 mb-16 text-center">
                                 <span class="text-primary-600 text-xs fw-bold text-uppercase d-block mb-4">Timer Running</span>
                                 <div id="taskTimer" class="text-3xl fw-bold text-primary-600 font-monospace" data-started-at="{{ $task['started_at'] ?? '' }}">
                                     <span id="timerDisplay">00:00:00</span>
                                 </div>
                             </div>
                             <div class="d-grid gap-3">
                                 <button class="btn btn-outline-warning w-100 py-12 radius-8 d-flex align-items-center justify-content-center gap-2" id="stopTimerBtn" onclick="stopTimer({{ $taskIndex }})" style="display: none;">
                                     <iconify-icon icon="lucide:pause"></iconify-icon> Pause Timer
                                 </button>
                                 <button class="btn btn-primary w-100 py-12 radius-8 d-flex align-items-center justify-content-center gap-2" id="startTimerBtn" onclick="startTimer({{ $taskIndex }})" style="display: none;">
                                     <iconify-icon icon="lucide:play"></iconify-icon> Resume Timer
                                 </button>
                                 <button class="btn btn-success w-100 py-12 radius-8 d-flex align-items-center justify-content-center gap-2" onclick="completeTask({{ $taskIndex }})">
                                     <iconify-icon icon="lucide:check-circle"></iconify-icon> Mark Complete
                                 </button>
                             </div>
                        @else
                             <div class="text-center py-16 bg-success-50 border border-success-100 radius-8">
                                 <iconify-icon icon="lucide:check-circle" class="text-success-600 text-3xl mb-2"></iconify-icon>
                                 <h6 class="text-success-900 fw-bold mb-0">Task Completed</h6>
                                 <p class="text-success-700 text-xs mb-0">Great job!</p>
                             </div>
                        @endif

                    @endif

                </div>
             </div>

             <!-- Project Info Small -->
             <div class="card border border-neutral-200 shadow-sm radius-12 overflow-hidden mb-24">
                 <div class="card-body p-24">
                     <h6 class="fw-bold text-primary-900 mb-16">Project Context</h6>
                     <div class="d-flex flex-column gap-12">
                         <div class="d-flex align-items-center gap-3">
                             <div class="w-32-px h-32-px rounded-circle bg-neutral-100 d-flex align-items-center justify-content-center text-neutral-500">
                                 <iconify-icon icon="lucide:folder"></iconify-icon>
                             </div>
                             <div>
                                 <span class="d-block text-xs text-secondary-light">Project Name</span>
                                 <span class="fw-semibold text-primary-900 text-sm">{{ $project->name }}</span>
                             </div>
                         </div>
                         <div class="d-flex align-items-center gap-3">
                             <div class="w-32-px h-32-px rounded-circle bg-neutral-100 d-flex align-items-center justify-content-center text-neutral-500">
                                 <iconify-icon icon="lucide:building-2"></iconify-icon>
                             </div>
                             <div>
                                 <span class="d-block text-xs text-secondary-light">Client</span>
                                 <span class="fw-semibold text-primary-900 text-sm">{{ $project->company->name ?? 'N/A' }}</span>
                             </div>
                         </div>
                     </div>
                 </div>
             </div>
             
             <!-- PM Pending Requests -->
             @if(auth()->user()->hasRole('Project Manager') || auth()->user()->hasRole('Resource Manager'))
                 @php
                     $unavailabilityRequest = $task['unavailability_request'] ?? null;
                     $delayTaskRequest = $task['delay_task_request'] ?? null;
                 @endphp
                 
                 @if(($unavailabilityRequest && ($unavailabilityRequest['status'] ?? null) === 'pending') || ($delayTaskRequest && ($delayTaskRequest['status'] ?? null) === 'pending'))
                     <div class="card border border-neutral-200 shadow-sm radius-12 overflow-hidden mb-24">
                        <div class="card-header bg-warning-50 border-bottom border-warning-100 px-24 py-16">
                            <h6 class="text-md fw-bold text-warning-800 mb-0 d-flex align-items-center gap-2">
                                <iconify-icon icon="lucide:alert-circle"></iconify-icon> Pending Requests
                            </h6>
                        </div>
                        <div class="card-body p-24">
                             @if($unavailabilityRequest && ($unavailabilityRequest['status'] ?? null) === 'pending')
                                 <div class="p-16 border border-warning-200 bg-warning-50 radius-8 mb-16">
                                     <span class="text-xs fw-bold text-uppercase text-warning-800 d-block mb-4">Unavailability Request</span>
                                     <p class="text-sm text-neutral-600 mb-12">{{ $unavailabilityRequest['reason'] ?? 'No reason' }}</p>
                                     <div class="d-flex gap-2">
                                         <button class="btn btn-sm btn-success w-100" onclick="respondToUnavailability({{ $taskIndex }}, 'approved')">Approve</button>
                                         <button class="btn btn-sm btn-danger w-100" onclick="respondToUnavailability({{ $taskIndex }}, 'rejected')">Reject</button>
                                     </div>
                                 </div>
                             @endif
                             
                             @if($delayTaskRequest && ($delayTaskRequest['status'] ?? null) === 'pending')
                                 <div class="p-16 border border-warning-200 bg-warning-50 radius-8">
                                     <span class="text-xs fw-bold text-uppercase text-warning-800 d-block mb-4">Delay Request</span>
                                     <p class="text-sm text-neutral-600 mb-12">{{ $delayTaskRequest['reason'] ?? 'No reason' }}</p>
                                      <div class="d-flex gap-2">
                                         <button class="btn btn-sm btn-success w-100" onclick="respondToDelayTask({{ $taskIndex }}, 'approved')">Approve</button>
                                         <button class="btn btn-sm btn-danger w-100" onclick="respondToDelayTask({{ $taskIndex }}, 'rejected')">Reject</button>
                                     </div>
                                 </div>
                             @endif
                        </div>
                     </div>
                 @endif
             @endif

        </div>
    </div>
</div>

<!-- Assign Resource Modal -->
<div class="modal fade" id="assignResourceModal" tabindex="-1" aria-labelledby="assignResourceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="assignResourceModalLabel">
                    <iconify-icon icon="lucide:user-plus" class="text-primary"></iconify-icon>
                    Assign Resource to Task
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <h6 class="alert-heading">📋 Resource Assignment</h6>
                    <p class="mb-0">Assign internal users or equipment to this task. You can assign both users and equipment as needed.</p>
                </div>

                <!-- Service Selection -->
                <div class="mb-4">
                    <label class="form-label fw-semibold">Select Service Category <span class="text-danger">*</span></label>
                    <select class="form-select" id="serviceCategorySelect" onchange="loadParentServices()">
                        <option value="">Choose Service Category</option>
                        @foreach(\App\Models\ServiceCategory::all() as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Parent Service Selection -->
                <div class="mb-4" id="parentServiceSection" style="display: none;">
                    <label class="form-label fw-semibold">Select Parent Service <span class="text-danger">*</span></label>
                    <select class="form-select" id="parentServiceSelect" onchange="loadSubServices()">
                        <option value="">Choose Parent Service</option>
                    </select>
                </div>

                <!-- Sub Services Selection -->
                <div class="mb-4" id="subServicesSection" style="display: none;">
                    <label class="form-label fw-semibold">Select Sub Services <span class="text-danger">*</span></label>
                    <div id="subServicesCheckboxes" class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                        <!-- Sub services will be loaded here -->
                    </div>
                </div>

                <!-- Resource Selection -->
                <div class="mb-4" id="resourceSection" style="display: none;">
                    <label class="form-label fw-semibold">Select Resources</label>
                    
                    <!-- Job Type Selection -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Job Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="jobTypeSelect" onchange="toggleTaskWorkStation()">
                            <option value="">Select Job Type</option>
                            <option value="remote">Remote</option>
                            <option value="onsite">Onsite</option>
                        </select>
                    </div>

                    <!-- Work Station Selection (for onsite tasks) -->
                    <div class="mb-3" id="workStationSection" style="display: none;">
                        <label class="form-label fw-semibold">Work Station <span class="text-danger">*</span></label>
                        <select class="form-select" id="workStationSelect" onchange="reloadUsersForTask()">
                            <option value="">Select Work Station</option>
                            @foreach(\App\Models\Site::where('company_id', Auth::user()->company_id)->where('is_active', true)->get() as $workStation)
                                <option value="{{ $workStation->id }}" 
                                        data-country="{{ $workStation->country }}" 
                                        data-city="{{ $workStation->city }}"
                                        data-latitude="{{ $workStation->latitude }}"
                                        data-longitude="{{ $workStation->longitude }}">
                                    {{ $workStation->name }} ({{ $workStation->city }}, {{ $workStation->country }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Resource Columns -->
                    <div class="row" id="resourceColumns">
                        <!-- Internal Resources Column -->
                        <div class="col-md-4" id="internal-resources-col">
                            <h6 class="fw-semibold text-primary mb-2">Internal Resources</h6>
                            <div id="internalUsersContainer" class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                <!-- Internal users will be loaded here -->
                            </div>
                        </div>

                        <!-- External Resources Column -->
                        <div class="col-md-4" id="external-resources-col">
                            <h6 class="fw-semibold text-success mb-2">External Resources</h6>
                            <div id="externalUsersContainer" class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                <!-- External users will be loaded here -->
                            </div>
                        </div>

                        <!-- Nearby Resources Column -->
                        <div class="col-md-4" id="nearby-resources-col" style="display: none;">
                            <h6 class="fw-semibold text-success mb-2">Nearby Resources</h6>
                            <div id="nearbyUsersContainer" class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                <!-- Nearby users will be loaded here -->
                            </div>
                        </div>
                    </div>

                    <!-- Equipment -->
                    <div class="mb-3">
                        <h6 class="fw-semibold text-primary mb-2">Equipment</h6>
                        <div id="equipmentContainer" class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                            <!-- Equipment will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="assignResourceToTask()" id="assignResourceBtn" disabled>
                    <iconify-icon icon="lucide:check"></iconify-icon>
                    Assign Resource
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Request Unavailability Modal --}}
<div class="modal fade" id="requestUnavailabilityModal" tabindex="-1" aria-labelledby="requestUnavailabilityLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="requestUnavailabilityLabel">Request Unavailability</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Reason for Unavailability <span class="text-danger">*</span></label>
                    <textarea class="form-control radius-8" id="unavailabilityReason" rows="4" placeholder="Please provide a reason why you are unavailable for this task..." required></textarea>
                </div>
                <div class="alert alert-info radius-8">
                    <small><strong>Note:</strong> Your request will be sent to the project manager for review.</small>
                </div>
            </div>
            <div class="modal-footer py-16 px-24">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="submitUnavailabilityRequest()">
                    <iconify-icon icon="lucide:send" class="me-2"></iconify-icon>
                    Submit Request
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Request Task Delay Modal --}}
<div class="modal fade" id="requestDelayTaskModal" tabindex="-1" aria-labelledby="requestDelayTaskLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="requestDelayTaskLabel">Request Task Delay</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Current Schedule</label>
                    <div class="p-3 bg-light radius-8">
                        <small class="text-muted d-block">Start Date: <strong>{{ $task['start_date'] ?? 'Not set' }}</strong></small>
                        <small class="text-muted d-block">End Date: <strong>{{ $task['end_date'] ?? 'Not set' }}</strong></small>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">New Start Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control radius-8" id="delayStartDate" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">New End Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control radius-8" id="delayEndDate" required onchange="validateDelayDates()">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Reason for Delay <span class="text-danger">*</span></label>
                    <textarea class="form-control radius-8" id="delayReason" rows="3" placeholder="Please provide a reason for delaying this task..." required></textarea>
                </div>
                <div class="alert alert-warning radius-8">
                    <small><strong>Note:</strong> Your delay request will be sent to the project manager for approval.</small>
                </div>
            </div>
            <div class="modal-footer py-16 px-24">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" onclick="submitDelayTaskRequest()">
                    <iconify-icon icon="lucide:send" class="me-2"></iconify-icon>
                    Submit Request
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Currency symbol for dynamic currency display
const CURRENCY_SYMBOL = '{{ App\Helpers\CurrencyHelper::symbol() }}';
// Base URL from environment
const APP_URL = '{{ config('app.url') }}';

document.addEventListener('DOMContentLoaded', function() {
    console.log('Task Details Page Loaded');
    
    // Auto-refresh disabled - can be enabled for testing if needed
    // Uncomment below to enable auto-refresh every 5 seconds
    /*
    let autoRefreshInterval = setInterval(function() {
        const timerRunning = timerInterval !== null;
        if (!timerRunning) {
            console.log('Auto-refreshing page...');
            window.location.reload();
        } else {
            console.log('Timer is running, skipping auto-refresh');
        }
    }, 5000);
    
    window.addEventListener('beforeunload', function() {
        clearInterval(autoRefreshInterval);
    });
    */
});

// Resource Assignment Functions
function showAssignResourceModal() {
    const modal = new bootstrap.Modal(document.getElementById('assignResourceModal'));
    modal.show();
    
    // Reset form
    document.getElementById('serviceCategorySelect').value = '';
    document.getElementById('parentServiceSelect').value = '';
    document.getElementById('parentServiceSection').style.display = 'none';
    document.getElementById('subServicesSection').style.display = 'none';
    document.getElementById('resourceSection').style.display = 'none';
    document.getElementById('jobTypeSelect').value = '';
    document.getElementById('workStationSection').style.display = 'none';
    document.getElementById('workStationSelect').value = '';
    document.getElementById('assignResourceBtn').disabled = true;
}

// Calculate distance between two points using Haversine formula
function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371; // Earth's radius in kilometers
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c; // Distance in kilometers
}

// Toggle work station field based on job type
function toggleTaskWorkStation() {
    const jobType = document.getElementById('jobTypeSelect').value;
    const workStationSection = document.getElementById('workStationSection');
    const nearbyColumn = document.getElementById('nearby-resources-col');
    const internalColumn = document.getElementById('internal-resources-col');
    const externalColumn = document.getElementById('external-resources-col');
    
    if (jobType === 'onsite') {
        workStationSection.style.display = 'block';
        nearbyColumn.style.display = 'block';
        // Adjust column widths
        internalColumn.className = 'col-md-4';
        externalColumn.className = 'col-md-4';
    } else {
        workStationSection.style.display = 'none';
        nearbyColumn.style.display = 'none';
        // Reset column widths
        internalColumn.className = 'col-md-6';
        externalColumn.className = 'col-md-6';
    }
    
    // Reload users when job type changes
    reloadUsersForTask();
    
    // Reset dynamic column visibility
    setTimeout(() => {
        toggleColumnsBasedOnContent();
    }, 500);
}

function loadParentServices() {
    const categoryId = document.getElementById('serviceCategorySelect').value;
    const parentServiceSection = document.getElementById('parentServiceSection');
    const parentServiceSelect = document.getElementById('parentServiceSelect');
    
    if (!categoryId) {
        parentServiceSection.style.display = 'none';
        document.getElementById('subServicesSection').style.display = 'none';
        document.getElementById('resourceSection').style.display = 'none';
        return;
    }
    
    // Show loading
    parentServiceSelect.innerHTML = '<option value="">Loading...</option>';
    parentServiceSection.style.display = 'block';
    
    // Fetch parent services
    fetch(`${APP_URL}/dashboard/parent-services/category/${categoryId}`)
        .then(response => response.json())
        .then(data => {
            parentServiceSelect.innerHTML = '<option value="">Choose Parent Service</option>';
            // Handle the response format with parent_services wrapper
            const services = data.parent_services || data;
            services.forEach(service => {
                parentServiceSelect.innerHTML += `<option value="${service.id}">${service.name}</option>`;
            });
        })
        .catch(error => {
            console.error('Error loading parent services:', error);
            parentServiceSelect.innerHTML = '<option value="">Error loading services</option>';
        });
}

function loadSubServices() {
    const parentServiceId = document.getElementById('parentServiceSelect').value;
    const subServicesSection = document.getElementById('subServicesSection');
    const subServicesCheckboxes = document.getElementById('subServicesCheckboxes');
    
    if (!parentServiceId) {
        subServicesSection.style.display = 'none';
        document.getElementById('resourceSection').style.display = 'none';
        return;
    }
    
    // Show loading
    subServicesCheckboxes.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm" role="status"></div> Loading...</div>';
    subServicesSection.style.display = 'block';
    
    // Fetch sub services
    fetch(`${APP_URL}/dashboard/services/parent-service/${parentServiceId}`)
        .then(response => response.json())
        .then(data => {
            subServicesCheckboxes.innerHTML = '';
            // Handle the response format - could be wrapped in services or direct array
            const services = data.services || data;
            services.forEach(service => {
                // Prepare equipment data
                const equipmentData = service.equipments ? JSON.stringify(service.equipments) : '[]';
                const equipmentNames = service.equipments && service.equipments.length > 0 ? 
                    service.equipments.map(eq => eq.name).join(', ') : '';
                
                subServicesCheckboxes.innerHTML += `
                    <div class="form-check mb-2 service-item">
                        <input class="form-check-input service-checkbox" type="checkbox" 
                               value="${service.id}" 
                               id="service_${service.id}" 
                               data-equipment='${equipmentData}'
                               onchange="loadResources()">
                        <label class="form-check-label d-flex align-items-center gap-2" for="service_${service.id}">
                            <span class="fw-medium">${service.name}</span>
                            ${service.description ? `<small class="text-muted">- ${service.description}</small>` : ''}
                            ${service.planned_hours ? `<span class="badge bg-info text-white ms-auto">${service.planned_hours}h</span>` : ''}
                            ${equipmentNames ? `<small class="text-success ms-auto">📋 ${equipmentNames}</small>` : ''}
                        </label>
                    </div>
                `;
            });
        })
        .catch(error => {
            console.error('Error loading sub services:', error);
            subServicesCheckboxes.innerHTML = '<div class="text-danger">Error loading services</div>';
        });
}

function loadResources() {
    const selectedServices = Array.from(document.querySelectorAll('#subServicesCheckboxes input:checked'));
    
    if (selectedServices.length === 0) {
        document.getElementById('resourceSection').style.display = 'none';
        document.getElementById('assignResourceBtn').disabled = true;
        return;
    }
    
    document.getElementById('resourceSection').style.display = 'block';
    
    // Get service IDs for user loading
    const serviceIds = selectedServices.map(cb => cb.value);
    
    // Get equipment data from selected services
    const allEquipment = [];
    selectedServices.forEach(checkbox => {
        const equipmentData = checkbox.getAttribute('data-equipment');
        if (equipmentData && equipmentData !== '[]') {
            try {
                const equipments = JSON.parse(equipmentData);
                allEquipment.push(...equipments);
            } catch (e) {
                console.error('Error parsing equipment data:', e);
            }
        }
    });
    
    // Load users and equipment for selected services
    loadAssignedUsers(serviceIds, allEquipment);
    loadEquipmentForServices(allEquipment);
}

// Load assigned users with three-column layout
function loadAssignedUsers(serviceIds, equipments = []) {
    const internalContainer = document.getElementById('internalUsersContainer');
    const externalContainer = document.getElementById('externalUsersContainer');
    const nearbyContainer = document.getElementById('nearbyUsersContainer');
    
    // Get job type and workstation info
    const jobType = document.getElementById('jobTypeSelect').value;
    const workStationSelect = document.getElementById('workStationSelect');
    const workStationCountry = workStationSelect.selectedOptions[0]?.getAttribute('data-country') || '';
    const workStationCity = workStationSelect.selectedOptions[0]?.getAttribute('data-city') || '';
    
    // Show loading for all containers
    internalContainer.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm" role="status"></div> Loading internal users...</div>';
    externalContainer.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm" role="status"></div> Loading external users...</div>';
    nearbyContainer.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm" role="status"></div> Loading nearby users...</div>';
    
    // Get equipment IDs
    const equipmentIds = equipments.map(eq => eq.id);
    
    // Load internal users
    loadUsersByType(serviceIds, equipmentIds, 'internal', internalContainer, jobType, workStationCountry, workStationCity);
    
    // Load external users
    loadUsersByType(serviceIds, equipmentIds, 'external', externalContainer, jobType, workStationCountry, workStationCity);
    
    // Load nearby users if onsite and workstation selected
    if (jobType === 'onsite' && workStationCountry && workStationCity) {
        loadNearbyUsers(serviceIds, equipmentIds, nearbyContainer, workStationCountry, workStationCity);
    } else {
        nearbyContainer.innerHTML = '<div class="text-muted text-center py-3">Select onsite job type and workstation to see nearby resources</div>';
    }
    
    // Store data for dynamic column visibility
    window.currentResourceData = {
        internalData: null,
        externalData: null,
        nearbyData: null,
        jobType: jobType,
        workStationCountry: workStationCountry,
        workStationCity: workStationCity
    };
}

// Reload users when job type or workstation changes
function reloadUsersForTask() {
    const selectedServices = Array.from(document.querySelectorAll('#subServicesCheckboxes input:checked'));
    if (selectedServices.length > 0) {
        const serviceIds = selectedServices.map(cb => cb.value);
        const allEquipment = [];
        selectedServices.forEach(checkbox => {
            const equipmentData = checkbox.getAttribute('data-equipment');
            if (equipmentData && equipmentData !== '[]') {
                try {
                    const equipments = JSON.parse(equipmentData);
                    allEquipment.push(...equipments);
                } catch (e) {
                    console.error('Error parsing equipment data:', e);
                }
            }
        });
        loadAssignedUsers(serviceIds, allEquipment);
    }
}

// Load nearby users for onsite tasks
function loadNearbyUsers(serviceIds, equipmentIds, container, workStationCountry, workStationCity) {
    const workStationLat = document.getElementById('workStationSelect').selectedOptions[0]?.getAttribute('data-latitude');
    const workStationLon = document.getElementById('workStationSelect').selectedOptions[0]?.getAttribute('data-longitude');
    
    // Load both internal and external users to find nearby ones
    Promise.all([
        fetch(`${APP_URL}/dashboard/users/with-skills`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                service_id: serviceIds[0],
                equipment_ids: equipmentIds,
                user_type: 'internal',
                job_type: 'onsite',
                workstation_country: workStationCountry,
                workstation_city: workStationCity
            })
        }).then(response => response.json()),
        fetch(`${APP_URL}/dashboard/users/with-skills`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                service_id: serviceIds[0],
                equipment_ids: equipmentIds,
                user_type: 'external',
                job_type: 'onsite',
                workstation_country: workStationCountry,
                workstation_city: workStationCity
            })
        }).then(response => response.json())
    ])
    .then(([internalData, externalData]) => {
        container.innerHTML = '';
        
        // Combine internal and external users with type information
        const internalUsersWithType = (internalData.users || []).map(user => ({ ...user, user_type: 'internal' }));
        const externalUsersWithType = (externalData.users || []).map(user => ({ ...user, user_type: 'external' }));
        const allUsers = [...internalUsersWithType, ...externalUsersWithType];
        
        // Filter nearby users
        const nearbyUsers = allUsers.filter(user => 
            user.country === workStationCountry && user.city === workStationCity
        );
        
        // Store nearby data for dynamic column visibility
        window.currentResourceData.nearbyData = nearbyUsers;
        
        if (nearbyUsers.length > 0) {
            // Show success alert
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-success alert-sm mb-2';
            alertDiv.innerHTML = `<small><strong>✅ Found ${nearbyUsers.length} nearby resources!</strong></small>`;
            container.appendChild(alertDiv);
            
            nearbyUsers.forEach(user => {
                // Determine user type by checking which original array the user came from (same logic as create page)
                const userType = internalData.users.some(u => u.id === user.id) ? 'internal' : 'external';
                const badgeColor = userType === 'internal' ? 'bg-primary' : 'bg-success';
                const badgeText = userType === 'internal' ? 'Internal' : 'External';
                
                // Calculate distance if coordinates are available
                let distanceBadge = '';
                if (workStationLat && workStationLon && user.latitude && user.longitude) {
                    const distance = calculateDistance(
                        parseFloat(workStationLat), parseFloat(workStationLon),
                        parseFloat(user.latitude), parseFloat(user.longitude)
                    );
                    let distanceClass = 'bg-secondary';
                    if (distance <= 5) distanceClass = 'bg-success';
                    else if (distance <= 15) distanceClass = 'bg-warning';
                    else if (distance <= 50) distanceClass = 'bg-info';
                    else distanceClass = 'bg-danger';
                    
                    distanceBadge = `<span class="badge ${distanceClass} ms-1">${distance.toFixed(1)}km</span>`;
                }
                
                container.innerHTML += `
                    <div class="form-check mb-2 user-card border-success bg-light-success">
                        <input class="form-check-input" type="radio" name="assigned_user" value="${user.id}" id="nearby_user_${user.id}" onchange="enableAssignButton()">
                        <label class="form-check-label" for="nearby_user_${user.id}">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm ${badgeColor} text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 24px; height: 24px; font-size: 12px;">
                                    ${user.name.charAt(0)}
                                </div>
                                <div>
                                    <div class="fw-semibold">${user.name}</div>
                                    <small class="text-muted">${CURRENCY_SYMBOL}${user.per_hour_rate}/hour</small>
                                    <div class="mt-1">
                                        <span class="badge ${badgeColor} text-white" style="font-size: 8px;">${badgeText}</span>
                                        <span class="badge bg-success ms-1">(NEARBY)</span>
                                        ${distanceBadge}
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                `;
            });
        } else {
            container.innerHTML = '<div class="text-muted text-center py-3">No nearby resources found for this workstation</div>';
        }
        
        // Call dynamic column visibility after nearby users are loaded
        toggleColumnsBasedOnContent();
    })
    .catch(error => {
        console.error('Error loading nearby users:', error);
        container.innerHTML = '<div class="text-danger">Error loading nearby users</div>';
    });
}

function loadUsersByType(serviceIds, equipmentIds, userType, container, jobType = '', workStationCountry = '', workStationCity = '') {
    // Prepare request body
    const requestBody = {
        service_id: serviceIds[0], // Use first selected service
        equipment_ids: equipmentIds,
        user_type: userType
    };
    
    // Add location info for onsite tasks
    if (jobType === 'onsite' && workStationCountry && workStationCity) {
        requestBody.job_type = jobType;
        requestBody.workstation_country = workStationCountry;
        requestBody.workstation_city = workStationCity;
    }
    
    fetch(`${APP_URL}/dashboard/users/with-skills`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(requestBody)
    })
    .then(response => response.json())
    .then(data => {
        container.innerHTML = '';
        
        // Store data for dynamic column visibility
        if (userType === 'internal') {
            window.currentResourceData.internalData = data.users || [];
        } else if (userType === 'external') {
            window.currentResourceData.externalData = data.users || [];
        }
        
        if (data.users && data.users.length > 0) {
            data.users.forEach(user => {
                const badgeColor = userType === 'internal' ? 'bg-primary' : 'bg-success';
                const badgeText = userType === 'internal' ? 'Internal' : 'External';
                
                // Check if user is nearby (for onsite tasks)
                let isNearby = false;
                let distanceBadge = '';
                if (jobType === 'onsite' && workStationCountry && workStationCity && 
                    user.country === workStationCountry && user.city === workStationCity) {
                    isNearby = true;
                    // Calculate distance if coordinates are available
                    const workStationLat = document.getElementById('workStationSelect').selectedOptions[0]?.getAttribute('data-latitude');
                    const workStationLon = document.getElementById('workStationSelect').selectedOptions[0]?.getAttribute('data-longitude');
                    if (workStationLat && workStationLon && user.latitude && user.longitude) {
                        const distance = calculateDistance(
                            parseFloat(workStationLat), parseFloat(workStationLon),
                            parseFloat(user.latitude), parseFloat(user.longitude)
                        );
                        let distanceClass = 'bg-secondary';
                        if (distance <= 5) distanceClass = 'bg-success';
                        else if (distance <= 15) distanceClass = 'bg-warning';
                        else if (distance <= 50) distanceClass = 'bg-info';
                        else distanceClass = 'bg-danger';
                        
                        distanceBadge = `<span class="badge ${distanceClass} ms-1">${distance.toFixed(1)}km</span>`;
                    }
                }
                
                // Filter out nearby users from internal/external columns if onsite
                if (jobType === 'onsite' && workStationCountry && workStationCity && isNearby) {
                    return; // Skip nearby users in internal/external columns
                }
                
                const cardClass = isNearby ? 'user-card border-success bg-light-success' : 'user-card';
                
                container.innerHTML += `
                    <div class="form-check mb-2 ${cardClass}">
                        <input class="form-check-input" type="radio" name="assigned_user" value="${user.id}" id="user_${user.id}" onchange="enableAssignButton()">
                        <label class="form-check-label" for="user_${user.id}">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm ${badgeColor} text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 24px; height: 24px; font-size: 12px;">
                                    ${user.name.charAt(0)}
                                </div>
                                <div>
                                    <div class="fw-semibold">${user.name}</div>
                                    <small class="text-muted">${CURRENCY_SYMBOL}${user.per_hour_rate}/hour</small>
                                    <div class="mt-1">
                                        <span class="badge ${badgeColor} text-white" style="font-size: 8px;">${badgeText}</span>
                                        ${distanceBadge}
                                        ${isNearby ? '<span class="badge bg-success ms-1">(NEARBY)</span>' : ''}
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                `;
            });
        } else {
            container.innerHTML = `<div class="text-muted text-center py-3">No ${userType} users available for selected services</div>`;
        }
        
        // Call dynamic column visibility after both internal and external are loaded
        if (userType === 'external') {
            toggleColumnsBasedOnContent();
        }
    })
    .catch(error => {
        console.error(`Error loading ${userType} users:`, error);
        container.innerHTML = `<div class="text-danger">Error loading ${userType} users</div>`;
    });
}

// Dynamic column visibility based on content
function toggleColumnsBasedOnContent() {
    const internalColumn = document.getElementById('internal-resources-col');
    const externalColumn = document.getElementById('external-resources-col');
    const nearbyColumn = document.getElementById('nearby-resources-col');
    
    const jobType = window.currentResourceData?.jobType || '';
    const internalData = window.currentResourceData?.internalData || [];
    const externalData = window.currentResourceData?.externalData || [];
    const nearbyData = window.currentResourceData?.nearbyData || [];
    
    // Filter out nearby users from internal/external data for onsite tasks
    let filteredInternalData = internalData;
    let filteredExternalData = externalData;
    
    if (jobType === 'onsite' && window.currentResourceData?.workStationCountry && window.currentResourceData?.workStationCity) {
        filteredInternalData = internalData.filter(user => 
            !(user.country === window.currentResourceData.workStationCountry && user.city === window.currentResourceData.workStationCity)
        );
        filteredExternalData = externalData.filter(user => 
            !(user.country === window.currentResourceData.workStationCountry && user.city === window.currentResourceData.workStationCity)
        );
    }
    
    // Check which columns have content
    const hasInternal = filteredInternalData.length > 0;
    const hasExternal = filteredExternalData.length > 0;
    const hasNearby = nearbyData.length > 0 && jobType === 'onsite';
    
    // Count visible columns
    const visibleColumns = [hasInternal, hasExternal, hasNearby].filter(Boolean).length;
    
    // Set column visibility and width
    if (hasInternal) {
        internalColumn.style.display = 'block';
        if (visibleColumns === 1) {
            internalColumn.className = 'col-md-12';
        } else if (visibleColumns === 2) {
            internalColumn.className = 'col-md-6';
        } else {
            internalColumn.className = 'col-md-4';
        }
    } else {
        internalColumn.style.display = 'none';
    }
    
    if (hasExternal) {
        externalColumn.style.display = 'block';
        if (visibleColumns === 1) {
            externalColumn.className = 'col-md-12';
        } else if (visibleColumns === 2) {
            externalColumn.className = 'col-md-6';
        } else {
            externalColumn.className = 'col-md-4';
        }
    } else {
        externalColumn.style.display = 'none';
    }
    
    if (hasNearby) {
        nearbyColumn.style.display = 'block';
        if (visibleColumns === 1) {
            nearbyColumn.className = 'col-md-12';
        } else if (visibleColumns === 2) {
            nearbyColumn.className = 'col-md-6';
        } else {
            nearbyColumn.className = 'col-md-4';
        }
    } else {
        nearbyColumn.style.display = 'none';
    }
    
    console.log(`Dynamic columns: ${visibleColumns} visible (Internal: ${hasInternal}, External: ${hasExternal}, Nearby: ${hasNearby})`);
}

function loadEquipmentForServices(equipments) {
    const container = document.getElementById('equipmentContainer');
    container.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm" role="status"></div> Loading equipment...</div>';
    
    // Simulate loading delay for better UX
    setTimeout(() => {
        container.innerHTML = '';
        if (equipments && equipments.length > 0) {
            equipments.forEach(equipment => {
                container.innerHTML += `
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" value="${equipment.id}" id="equipment_${equipment.id}" onchange="enableAssignButton()">
                        <label class="form-check-label" for="equipment_${equipment.id}">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm bg-warning text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 24px; height: 24px; font-size: 12px;">
                                    <iconify-icon icon="lucide:wrench"></iconify-icon>
                                </div>
                                <div>
                                    <div class="fw-semibold">${equipment.name}</div>
                                    <small class="text-muted">$${equipment.hourly_rate || 0}/hour</small>
                                </div>
                            </div>
                        </label>
                    </div>
                `;
            });
        } else {
            container.innerHTML = '<div class="text-muted text-center py-3">No equipment available for selected services</div>';
        }
    }, 500);
}

function enableAssignButton() {
    const assignedUser = document.querySelector('input[name="assigned_user"]:checked');
    const selectedEquipment = Array.from(document.querySelectorAll('#equipmentContainer input:checked'));
    
    const assignBtn = document.getElementById('assignResourceBtn');
    assignBtn.disabled = !assignedUser && selectedEquipment.length === 0;
}

function assignResourceToTask() {
    const assignedUser = document.querySelector('input[name="assigned_user"]:checked');
    const selectedEquipment = Array.from(document.querySelectorAll('#equipmentContainer input:checked')).map(cb => cb.value);
    const jobType = document.getElementById('jobTypeSelect').value;
    const workStationId = document.getElementById('workStationSelect').value;
    
    if (!assignedUser && selectedEquipment.length === 0) {
        alert('Please select at least one user or equipment');
        return;
    }
    
    const projectId = @json($project->id);
    const taskIndex = @json($taskIndex);
    
    // Get existing task data from PHP
    const existingTask = @json($task);
    
    // Show loading
    const assignBtn = document.getElementById('assignResourceBtn');
    const originalText = assignBtn.innerHTML;
    assignBtn.innerHTML = '<iconify-icon icon="lucide:loader-2" class="spinning"></iconify-icon> Assigning...';
    assignBtn.disabled = true;
    
    // Calculate duration from start and end dates
    let duration = '1 day';
    if (existingTask.start_date && existingTask.end_date) {
        const startDate = new Date(existingTask.start_date);
        const endDate = new Date(existingTask.end_date);
        const diffTime = Math.abs(endDate - startDate);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
        duration = diffDays + ' day' + (diffDays > 1 ? 's' : '');
    }
    
    // Send assignment request with all required fields
    fetch(`{{ route('projects.work-plan.update-task', [':project', ':taskIndex']) }}`.replace(':project', projectId).replace(':taskIndex', taskIndex), {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            // Required fields from existing task
            task_name: existingTask.task_name || 'Unnamed Task',
            duration: duration,
            start_date: existingTask.start_date,
            end_date: existingTask.end_date,
            predecessors: existingTask.predecessors || '',
            notes: existingTask.notes || '',
            
            // Resource assignment fields
            assigned_user_id: assignedUser ? assignedUser.value : null,
            equipment_ids: selectedEquipment,
            
            // Job type and workstation
            job_type: jobType,
            work_station_id: workStationId || null,
            
            _method: 'PUT'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showNotification('Resource assigned successfully!', 'success');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('assignResourceModal'));
            modal.hide();
            
            // Reload page to show updated assignment
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showNotification('Failed to assign resource: ' + (data.message || 'Unknown error'), 'error');
        }
    })
    .catch(error => {
        console.error('Error assigning resource:', error);
        showNotification('Failed to assign resource. Please try again.', 'error');
    })
    .finally(() => {
        // Restore button state
        assignBtn.innerHTML = originalText;
        assignBtn.disabled = false;
    });
}

function showNotification(message, type = 'info') {
    const alertClass = type === 'success' ? 'alert-success' : 
                      type === 'error' ? 'alert-danger' : 'alert-info';
    
    const notification = document.createElement('div');
    notification.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Set task for unavailability request
function setTaskForRequest(taskIndex) {
    window.currentTaskIndex = taskIndex;
}

// Set task for delay request
function setTaskForDelay(taskIndex) {
    window.currentTaskIndex = taskIndex;
    // Set current task dates in delay modal
    const taskData = @json($task);
    const delayStartDateInput = document.getElementById('delayStartDate');
    const delayEndDateInput = document.getElementById('delayEndDate');
    
    if (delayStartDateInput && taskData.start_date) {
        delayStartDateInput.value = taskData.start_date;
        delayStartDateInput.min = taskData.start_date;
    }
    if (delayEndDateInput && taskData.end_date) {
        delayEndDateInput.value = taskData.end_date;
    }
    
    // Update end date min when start date changes
    if (delayStartDateInput) {
        delayStartDateInput.addEventListener('change', function() {
            if (delayEndDateInput && this.value) {
                delayEndDateInput.min = this.value;
                if (delayEndDateInput.value && delayEndDateInput.value < this.value) {
                    delayEndDateInput.value = this.value;
                }
            }
        });
    }
}

// Validate delay dates
function validateDelayDates() {
    const delayStartDate = document.getElementById('delayStartDate').value;
    const delayEndDate = document.getElementById('delayEndDate').value;
    
    if (delayStartDate && delayEndDate && delayEndDate < delayStartDate) {
        showNotification('End date must be after or equal to start date', 'error');
        document.getElementById('delayEndDate').value = delayStartDate;
    }
}

// Set task for reschedule request
function setTaskForReschedule(taskIndex) {
    window.currentTaskIndex = taskIndex;
    // Set current task dates in reschedule modal
    const taskData = @json($task);
    const newStartDateInput = document.getElementById('newStartDate');
    const newEndDateInput = document.getElementById('newEndDate');
    
    if (newStartDateInput && taskData.start_date) {
        newStartDateInput.value = taskData.start_date;
        newStartDateInput.min = taskData.start_date; // Set min to current start date
    }
    if (newEndDateInput && taskData.end_date) {
        newEndDateInput.value = taskData.end_date;
    }
    
    // Update end date min when start date changes
    if (newStartDateInput) {
        newStartDateInput.addEventListener('change', function() {
            if (newEndDateInput && this.value) {
                newEndDateInput.min = this.value;
                if (newEndDateInput.value && newEndDateInput.value < this.value) {
                    newEndDateInput.value = this.value;
                }
            }
        });
    }
}

// Validate reschedule dates
function validateRescheduleDates() {
    const newStartDate = document.getElementById('newStartDate').value;
    const newEndDate = document.getElementById('newEndDate').value;
    
    if (newStartDate && newEndDate && newEndDate < newStartDate) {
        showNotification('End date must be after or equal to start date', 'error');
        document.getElementById('newEndDate').value = newStartDate;
    }
}

// Submit unavailability request
function submitUnavailabilityRequest() {
    const taskStartDate = @json($task['start_date'] ?? null);
    const taskEndDate = @json($task['end_date'] ?? null);
    const reason = document.getElementById('unavailabilityReason').value;
    if (!reason.trim()) {
        showNotification('Please provide a reason for unavailability', 'error');
        return;
    }
    
    const taskIndex = window.currentTaskIndex;
    const projectId = @json($project->id);
    const taskData = @json($task);
    
    // Build URL - ensure it matches the route pattern exactly
    const url = `${APP_URL}/dashboard/projects/${projectId}/tasks/${taskIndex}/request-unavailability`;
    
    console.log('Request URL:', url); // Debug log
    
    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            reason: reason,
            task_start_date: taskData.start_date,
            task_end_date: taskData.end_date
        })
    })
    .then(response => {
        console.log('Response status:', response.status, 'URL:', url);
        if (!response.ok) {
            return response.text().then(text => {
                console.error('Response error:', text);
                throw new Error(`HTTP ${response.status}: ${text}`);
            });
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showNotification('Unavailability request submitted successfully!', 'success');
            const modal = bootstrap.Modal.getInstance(document.getElementById('requestUnavailabilityModal'));
            modal.hide();
            document.getElementById('unavailabilityReason').value = '';
        } else {
            showNotification(data.message || 'Failed to submit request', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to submit unavailability request: ' + error.message, 'error');
    });
}

// Submit delay task request
function submitDelayTaskRequest() {
    const delayStartDate = document.getElementById('delayStartDate').value;
    const delayEndDate = document.getElementById('delayEndDate').value;
    const reason = document.getElementById('delayReason').value;
    
    if (!delayStartDate || !delayEndDate) {
        showNotification('Please select both new start and end dates', 'error');
        return;
    }
    
    if (!reason.trim()) {
        showNotification('Please provide a reason for delay', 'error');
        return;
    }
    
    if (delayEndDate < delayStartDate) {
        showNotification('End date must be after or equal to start date', 'error');
        return;
    }
    
    const taskIndex = window.currentTaskIndex;
    const projectId = @json($project->id);
    
    fetch(`${APP_URL}/dashboard/projects/${projectId}/tasks/${taskIndex}/request-delay`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            reason: reason,
            new_start_date: delayStartDate,
            new_end_date: delayEndDate
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Task delay request submitted successfully!', 'success');
            const modal = bootstrap.Modal.getInstance(document.getElementById('requestDelayTaskModal'));
            modal.hide();
            document.getElementById('delayReason').value = '';
            document.getElementById('delayStartDate').value = '';
            document.getElementById('delayEndDate').value = '';
        } else {
            showNotification(data.message || 'Failed to submit request', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to submit delay request', 'error');
    });
}

// Start task
function startTask(taskIndex) {
    // [DEPENDENCY CHECK]
    const task = @json($task);
    const allTaskStatuses = @json($allTaskStatuses ?? []); // Map of index -> status
    
    if (task.predecessors) {
        // Parse predecessors (comma separated integers, usually 1-indexed from UI but stored as is)
        // Assuming predecessors are stored as "1, 2" referring to task indexes 1 and 2 (1-based)
        // We need to convert them to 0-based indexes for array lookup
        const predecessorIndexes = task.predecessors.toString().split(',').map(p => parseInt(p.trim()) - 1);
        
        const incompletePredecessors = predecessorIndexes.filter(index => {
            const status = allTaskStatuses[index];
            return status !== 'completed';
        });

        if (incompletePredecessors.length > 0) {
            const incompleteList = incompletePredecessors.map(i => `Task ${i + 1}`).join(', ');
            showNotification(`Cannot start this task. The following predecessor tasks are incomplete: ${incompleteList}`, 'error');
            return;
        }
    }

    // Check if task can be started (from PHP validation - legacy)
    const canStartTask = @json($canStartTask ?? true);
    if (!canStartTask) {
        const disabledReason = @json($startTaskDisabledReason ?? 'Task cannot be started at this time');
        showNotification(disabledReason, 'error');
        return;
    }
    
    // Also check if button is disabled (client-side check)
    const startBtn = document.querySelector('button[onclick*="startTask(' + taskIndex + ')"]');
    if (startBtn && startBtn.disabled) {
        const disabledReason = startBtn.getAttribute('title') || 'Task cannot be started at this time';
        showNotification(disabledReason, 'error');
        return;
    }
    
    const projectId = @json($project->id);
    
    fetch(`${APP_URL}/dashboard/projects/${projectId}/tasks/${taskIndex}/start`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Task started successfully!', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(data.message || 'Failed to start task', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to start task', 'error');
    });
}

// Complete task
function completeTask(taskIndex) {
    const projectId = @json($project->id);
    
    fetch(`${APP_URL}/dashboard/projects/${projectId}/tasks/${taskIndex}/complete`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Task marked as complete!', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(data.message || 'Failed to complete task', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to complete task', 'error');
    });
}

// Start Timer - Global variables for auto-refresh check
var timerInterval = null;
var timerStartTime = null;
var baseElapsedTime = 0; // Time from backend (already saved)
var sessionStartTime = null; // When current session started
var sessionElapsedTime = 0; // Only current session time (not saved yet)

function startTimer(taskIndex) {
    const startBtn = document.getElementById('startTimerBtn');
    const stopBtn = document.getElementById('stopTimerBtn');
    const timerDisplay = document.getElementById('timerDisplay');
    
    if (timerInterval) {
        // Timer already running
        return;
    }
    
    // Start current session
    sessionStartTime = Date.now();
    
    // Update UI
    startBtn.style.display = 'none';
    stopBtn.style.display = 'block';
    
    // Start timer interval
    timerInterval = setInterval(() => {
        const now = Date.now();
        // Calculate only current session elapsed time
        sessionElapsedTime = now - sessionStartTime;
        
        // Total display time = base (from backend) + current session
        const totalElapsed = baseElapsedTime + sessionElapsedTime;
        
        const hours = Math.floor(totalElapsed / (1000 * 60 * 60));
        const minutes = Math.floor((totalElapsed % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((totalElapsed % (1000 * 60)) / 1000);
        
        timerDisplay.textContent = 
            String(hours).padStart(2, '0') + ':' +
            String(minutes).padStart(2, '0') + ':' +
            String(seconds).padStart(2, '0');
    }, 1000);
    
    showNotification('Timer started!', 'success');
}

// Stop Timer
function stopTimer(taskIndex) {
    const startBtn = document.getElementById('startTimerBtn');
    const stopBtn = document.getElementById('stopTimerBtn');
    const timerDisplay = document.getElementById('timerDisplay');
    const projectId = @json($project->id);
    
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
    
    // Calculate ONLY current session elapsed time in hours (not including base time)
    let sessionElapsedHours = 0;
    if (sessionStartTime && sessionElapsedTime > 0) {
        // Convert current session time from milliseconds to hours
        sessionElapsedHours = sessionElapsedTime / (1000 * 60 * 60);
    }
    
    // Save ONLY current session elapsed time to backend (it will add to existing)
    if (sessionElapsedHours > 0) {
        fetch(`${APP_URL}/dashboard/projects/${projectId}/tasks/${taskIndex}/update-timer`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                elapsed_hours: sessionElapsedHours
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update baseElapsedTime with total from backend (includes newly saved time)
                if (data.total_elapsed_hours) {
                    baseElapsedTime = data.total_elapsed_hours * 60 * 60 * 1000; // Convert to milliseconds
                    sessionElapsedTime = 0; // Reset session time
                    sessionStartTime = null;
                    
                    // Update display with total elapsed time
                    const hours = Math.floor(data.total_elapsed_hours);
                    const minutes = Math.floor((data.total_elapsed_hours % 1) * 60);
                    const totalMinutes = data.total_elapsed_hours * 60;
                    const secs = Math.floor((totalMinutes % 1) * 60);
                    if (timerDisplay) {
                        timerDisplay.textContent = 
                            String(hours).padStart(2, '0') + ':' +
                            String(minutes).padStart(2, '0') + ':' +
                            String(secs).padStart(2, '0');
                    }
                }
                showNotification('Timer stopped and saved!', 'success');
            } else {
                showNotification(data.message || 'Failed to save timer', 'error');
            }
        })
        .catch(error => {
            console.error('Error saving timer:', error);
            showNotification('Failed to save timer', 'error');
        });
    }
    
    // Update UI
    startBtn.style.display = 'block';
    stopBtn.style.display = 'none';
}

// Timer functionality for in-progress tasks - Initialize timer display
@php
    $taskStatus = $task['status'] ?? 'todo';
    $isStarted = ($taskStatus === 'in_progress' || $taskStatus === 'in-progress' || isset($task['started_at']));
    $isCompleted = ($taskStatus === 'completed');
    $taskStartedAt = $task['started_at'] ?? null;
    $showTimer = $isStarted && !$isCompleted;
    $taskElapsedHours = $task['elapsed_hours'] ?? 0;
@endphp
@if($showTimer)
document.addEventListener('DOMContentLoaded', function() {
    const timerDisplay = document.getElementById('timerDisplay');
    const startBtn = document.getElementById('startTimerBtn');
    const stopBtn = document.getElementById('stopTimerBtn');
    
    // Initialize elapsed time from task data (if task was previously worked on)
    if (timerDisplay) {
        const totalHours = {{ $taskElapsedHours }};
        const hours = Math.floor(totalHours);
        const minutes = Math.floor((totalHours % 1) * 60);
        const totalMinutes = totalHours * 60;
        const seconds = Math.floor((totalMinutes % 1) * 60);
        
        timerDisplay.textContent = 
            String(hours).padStart(2, '0') + ':' +
            String(minutes).padStart(2, '0') + ':' +
            String(seconds).padStart(2, '0');
        
        // Set base elapsed time (already saved in backend) in milliseconds
        baseElapsedTime = totalHours * 60 * 60 * 1000;
        sessionElapsedTime = 0; // No active session yet
        sessionStartTime = null;
    }
    
    // Show Start Timer button by default (timer not running)
    if (startBtn) {
        startBtn.style.display = 'block';
    }
    if (stopBtn) {
        stopBtn.style.display = 'none';
    }
});
@endif

// Respond to unavailability request
function respondToUnavailability(taskIndex, response) {
    if (!confirm(`Are you sure you want to ${response} this unavailability request?`)) {
        return;
    }
    
    const projectId = @json($project->id);
    
    fetch(`${APP_URL}/dashboard/projects/${projectId}/tasks/${taskIndex}/respond-unavailability`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            response: response
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`Unavailability request ${response}ed successfully!`, 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(data.message || 'Failed to respond to request', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to respond to unavailability request', 'error');
    });
}

// Respond to delay task request
function respondToDelayTask(taskIndex, response) {
    if (!confirm(`Are you sure you want to ${response} this task delay request?`)) {
        return;
    }
    
    const projectId = @json($project->id);
    
    fetch(`${APP_URL}/dashboard/projects/${projectId}/tasks/${taskIndex}/respond-delay`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            response: response
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`Task delay request ${response}ed successfully!`, 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(data.message || 'Failed to respond to request', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to respond to delay request', 'error');
    });
}

// Respond to reschedule request (deprecated)
function respondToReschedule(taskIndex, response) {
    if (!confirm(`Are you sure you want to ${response} this reschedule request?`)) {
        return;
    }
    
    const projectId = @json($project->id);
    
    fetch(`${APP_URL}/dashboard/projects/${projectId}/tasks/${taskIndex}/respond-reschedule`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            response: response
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`Reschedule request ${response}ed successfully!`, 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(data.message || 'Failed to respond to request', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Failed to respond to reschedule request', 'error');
    });
}


</script>
@endpush
