@extends('layout.layout')

@php
    $title = 'Project Details';
    $subTitle = $project->name;
@endphp

@push('styles')
{{-- Include Common Work Plan Styles --}}
@include('resources.projects.partials.work-plan-styles')

<style>
    /* Modern gradient backgrounds */
    .gradient-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .gradient-success {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    }
    
    .gradient-info {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .gradient-warning {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }
    
    /* Card hover effects */
    .stat-card {
        transition: all 0.3s ease;
        border: none;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        position: relative;
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #667eea, #764ba2);
    }
    
    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }
    
    .stat-card .card-body {
        position: relative;
        z-index: 2;
    }
    
    /* Icon animations */
    .stat-icon {
        transition: all 0.3s ease;
        filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.1));
    }
    
    .stat-card:hover .stat-icon {
        transform: scale(1.1) rotate(5deg);
    }
    
    /* Content cards */
    .content-card {
        border: none;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        overflow: hidden;
    }
    
    .content-card:hover {
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        transform: translateY(-2px);
    }
    
    .content-card .card-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-bottom: 2px solid #e9ecef;
        border-radius: 16px 16px 0 0;
    }
    
    /* Status badge styling */
    .status-badge {
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    .status-planned {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
    }
    
    .status-in-progress {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .status-completed {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white;
    }
    
    /* Button styling */
    .btn-modern {
        border-radius: 12px;
        padding: 12px 24px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    
    .btn-modern:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }
    
    /* Loading animation */
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.5; }
        100% { opacity: 1; }
    }
    
    .loading {
        animation: pulse 1.5s ease-in-out infinite;
    }
    
    /* Responsive improvements */
    @media (max-width: 768px) {
        .stat-card {
            margin-bottom: 20px;
        }
    }
    
    /* Spinning animation for loading */
    .spinning {
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    
    /* Modal improvements */
    .modal-content {
        border-radius: 16px;
        border: none;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
    }
    
    .modal-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 16px 16px 0 0;
    }
    
    .modal-header .btn-close {
        filter: invert(1);
    }
    
    /* Highlight unassigned tasks */
    .table-warning {
        background-color: #fff3cd !important;
        border-left: 4px solid #ffc107 !important;
    }
    
    .table-warning:hover {
        background-color: #ffeaa7 !important;
    }
    
    /* Resource badges styling */
    .resource-badge {
        font-size: 10px;
        padding: 2px 6px;
        margin-right: 4px;
        border-radius: 10px;
    }
    
    .resource-badge.user {
        background-color: #007bff;
        color: white;
    }
    
    .resource-badge.equipment {
        background-color: #ffc107;
        color: #212529;
    }
    
    .resource-badge.unassigned {
        background-color: #dc3545;
        color: white;
    }

    /* Tinted Card Themes */
    .tinted-card { border: 1px solid transparent; transition: all 0.3s ease; }
    .tinted-card:hover { transform: translateY(-3px); }
    
    .tinted-card.blue { background-color: #eff6ff; border-color: #dbeafe; }
    .tinted-card.green { background-color: #f0fdf4; border-color: #dcfce7; }
    .tinted-card.pink { background-color: #fdf2f8; border-color: #fce7f3; }
    .tinted-card.orange { background-color: #fff7ed; border-color: #ffedd5; }
    .tinted-card.purple { background-color: #faf5ff; border-color: #f3e8ff; }

    /* Compact Sizes */
    .tinted-icon { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; color: white; box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.1); }
    .tinted-icon iconify-icon { font-size: 1.25rem; } /* 20px */
    
    .tinted-icon.blue { background-color: #3b82f6; }
    .tinted-icon.green { background-color: #22c55e; }
    .tinted-icon.pink { background-color: #ec4899; }
    .tinted-icon.orange { background-color: #f97316; }
    .tinted-icon.purple { background-color: #a855f7; }

    .card-label { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.15rem; display: block; opacity: 0.8; }
    .card-value { font-size: 1.1rem; font-weight: 700; color: #1f2937; line-height: 1.2; }
    .card-desc { font-size: 0.7rem; color: #6b7280; display: flex; align-items: center; gap: 0.25rem; margin-top: 0.15rem; }
</style>
@endpush

@section('content')

<div class="card h-100 p-0 radius-12 text-dark" style="border: none; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);">
    <div class="card-header border-bottom bg-white py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-3">
            <a href="{{ route('projects.index') }}"
                class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2 btn-modern py-8 px-16 text-xs">
                <iconify-icon icon="lucide:arrow-left" class="icon"></iconify-icon>
                Back
            </a>
            <div>
                <h5 class="mb-0 fw-bold text-secondary-900">{{ $project->name }}</h5>
               
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
          @php
            $isCloseWinStage = ($project->stage ?? null) === 'close_win';
            $authUser = auth()->user();
            $isAdminNonPartner = $authUser->hasRole('admin') && $authUser->type !== 'partner';
            $isProjectManagerRole = $authUser->hasRole('Project Manager');
            $isTemporaryPm = (bool) ($project->is_temporary_pm ?? false);
            $isOriginalPm = $project->original_project_manager_id && $project->original_project_manager_id === $authUser->id;
            $isCurrentPm = $project->project_manager_id && $project->project_manager_id === $authUser->id;
            $isResourceManagerRole = $authUser->hasRole('Resource Manager');
          @endphp

          {{-- Resource reassign - Only for Admin --}}
          @if($isAdminNonPartner && $project->status === 'planned')
            <a href="{{ route('projects.edit', $project->id) }}" class="btn btn-danger btn-sm btn-modern py-8 px-16 text-xs">
                <iconify-icon icon="lucide:user-cog"></iconify-icon>
                Reassign Resources
            </a>
          @endif
          
          {{-- Quote Generation Buttons --}}
          <div class="btn-group" role="group">
            <button type="button" class="btn btn-success btn-sm btn-modern py-8 px-16 text-xs" onclick="generateQuote({{ $project->id }}, false)" title="Generate Quote with Pricing">
                <iconify-icon icon="lucide:file-text"></iconify-icon>
                Quote
            </button>
            <button type="button" class="btn btn-outline-success btn-sm btn-modern py-8 px-16 text-xs" onclick="generateQuote({{ $project->id }}, true)" title="Generate Quote without Pricing (for external sharing)">
                <iconify-icon icon="lucide:file-x"></iconify-icon>
                No Price
            </button>
          </div>

          {{-- Edit Project Button --}}
          @php
            $isResourceManagerRole = $authUser->hasRole('Resource Manager');
            $canEdit = $isAdminNonPartner || $isProjectManagerRole || $isResourceManagerRole;
            $isCompleted = $project->status === 'completed';
          @endphp

          @if($canEdit)
             @if(!$isCloseWinStage)
                @if($isCompleted)
                    <button class="btn btn-primary btn-sm btn-modern py-8 px-16 text-xs opacity-50 cursor-not-allowed" title="Completed projects cannot be edited" disabled>
                        <iconify-icon icon="lucide:edit-3"></iconify-icon>
                        Edit Project
                    </button>
                @else
                    <a href="{{ route('projects.edit', $project->id) }}" class="btn btn-primary btn-sm btn-modern py-8 px-16 text-xs icon-hover" title="Edit Project Details">
                        <iconify-icon icon="lucide:edit-3"></iconify-icon>
                        Edit Project
                    </a>
                @endif
             @endif

             {{-- Extra "Add Task" Shortcut for easier access - Visible to Admin, PM, and RM even in Close Win --}}
             <a href="{{ route('projects.edit', $project->id) }}#edit-work-plan-tasks" class="btn btn-outline-primary btn-sm btn-modern py-8 px-16 text-xs icon-hover" title="Add new tasks to this project">
                 <iconify-icon icon="lucide:plus-circle"></iconify-icon>
                 Add Task
             </a>
          @endif

          {{-- Shuffle / Reclaim Project Manager (admin + PM) --}}
          @if($isAdminNonPartner || $isProjectManagerRole)
            {{-- If project is in temporary PM mode --}}
            @if($isTemporaryPm)
              {{-- Original PM sees Reclaim button + can also reshuffle --}}
              @if($isOriginalPm)
                <form method="POST" action="{{ route('projects.reclaim-pm', $project->id) }}" class="d-inline" id="reclaimPmForm">
                    @csrf
                    <button type="button"
                            class="btn btn-primary btn-sm btn-modern py-8 px-16 text-xs"
                            id="reclaimPmButton">
                      <iconify-icon icon="lucide:user-check"></iconify-icon>
                      Reclaim Project Ownership
                    </button>
                </form>
                <button type="button"
                        class="btn btn-outline-primary btn-sm btn-modern py-8 px-16 text-xs"
                        data-bs-toggle="modal"
                        data-bs-target="#reassignPmModal">
                  <iconify-icon icon="lucide:user-switch"></iconify-icon>
                  Shuffle Project Manager
                </button>
              @elseif($isCurrentPm)
                {{-- Temporary (delegated) PM: no shuffle button, just info message (shown below header) --}}
              @else
                {{-- Other admins/PMs can still shuffle --}}
                <button type="button"
                        class="btn btn-outline-primary btn-sm btn-modern py-8 px-16 text-xs"
                        data-bs-toggle="modal"
                        data-bs-target="#reassignPmModal">
                  <iconify-icon icon="lucide:user-switch"></iconify-icon>
                  Shuffle Project Manager
                </button>
              @endif
            @else
              {{-- Normal mode: allow shuffle for admin + PM --}}
              <button type="button"
                      class="btn btn-outline-primary btn-sm btn-modern py-8 px-16 text-xs"
                      data-bs-toggle="modal"
                      data-bs-target="#reassignPmModal">
                <iconify-icon icon="lucide:user-switch"></iconify-icon>
                Shuffle Project Manager
              </button>
            @endif
          @endif
        </div>
    </div>

    <div class="card-body p-20 text-dark">

        {{-- Info alert for delegated (temporary) Project Manager via SweetAlert --}}
        @if($isTemporaryPm && $isCurrentPm && !$isOriginalPm)
            @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'info',
                            title: 'Temporary project ownership',
                            text: 'The original Project Manager has temporarily delegated this project to you for active management. You can manage day-to-day delivery, but ownership may be reclaimed by the original Project Manager at any time.',
                            confirmButtonText: 'OK',
                            customClass: {
                                title: 'swal-title-small'
                            }
                        });
                    }
                });
            </script>
            @endpush
        @endif

        {{-- SweetAlert confirmation for reclaiming project ownership --}}
        @if($isTemporaryPm && $isOriginalPm)
            @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const reclaimBtn = document.getElementById('reclaimPmButton');
                    const reclaimForm = document.getElementById('reclaimPmForm');

                    if (reclaimBtn && reclaimForm && typeof Swal !== 'undefined') {
                        reclaimBtn.addEventListener('click', function (e) {
                            e.preventDefault();
                            Swal.fire({
                                icon: 'warning',
                                title: 'Reclaim project ownership?',
                                text: 'Are you sure you want to reclaim this project from the temporarily assigned Project Manager?',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, reclaim',
                                cancelButtonText: 'Cancel',
                                customClass: {
                                    title: 'swal-title-small'
                                }
                            }).then(function (result) {
                                if (result.isConfirmed) {
                                    reclaimForm.submit();
                                }
                            });
                        });
                    }
                });
            </script>
            @endpush
        @endif

        <!-- Project Overview Cards -->
<!-- Project Overview Cards -->
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 gy-4 mb-30">
            <!-- Start Date -->
            <div class="col">
                <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-1 clickable-metric-card"
                     style="transition: all 0.3s ease;" 
                     onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                     onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                    <div class="card-body p-0">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                            <div class="d-flex align-items-center gap-2">
                                <span class="mb-0 w-48-px h-48-px bg-primary-600 flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                    <iconify-icon icon="lucide:calendar" class="icon"></iconify-icon>
                                </span>
                                <div>
                                    <span class="mb-2 fw-medium text-secondary-light text-sm">Start Date</span>
                                    <h6 class="fw-semibold">{{ $project->start_date ? $project->start_date->format('M d, Y') : 'Not set' }}</h6>
                                </div>
                            </div>
                        </div>
                        <p class="text-sm mb-0">Project kick-off</p>
                    </div>
                </div>
            </div>

            <!-- End Date -->
            <div class="col">
                <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-2 clickable-metric-card"
                     style="transition: all 0.3s ease;" 
                     onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                     onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                    <div class="card-body p-0">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                            <div class="d-flex align-items-center gap-2">
                                <span class="mb-0 w-48-px h-48-px bg-success-main flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                    <iconify-icon icon="lucide:calendar-check" class="icon"></iconify-icon>
                                </span>
                                <div>
                                    <span class="mb-2 fw-medium text-secondary-light text-sm">End Date</span>
                                    <h6 class="fw-semibold">{{ $project->end_date ? $project->end_date->format('M d, Y') : 'Not set' }}</h6>
                                </div>
                            </div>
                        </div>
                        <p class="text-sm mb-0">Target completion</p>
                    </div>
                </div>
            </div>

            <!-- Budget -->
            <div class="col">
                <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-3 clickable-metric-card"
                     style="transition: all 0.3s ease;" 
                     onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                     onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                    <div class="card-body p-0">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                            <div class="d-flex align-items-center gap-2">
                                <span class="mb-0 w-48-px h-48-px bg-info-main flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                    <iconify-icon icon="lucide:dollar-sign" class="icon"></iconify-icon>
                                </span>
                                <div>
                                    <span class="mb-2 fw-medium text-secondary-light text-sm">Total Revenue</span>
                                    <h6 class="fw-semibold">{{ App\Helpers\CurrencyHelper::format($project->selling_price ?? 0) }}</h6>
                                </div>
                            </div>
                        </div>
                        <p class="text-sm mb-0">Allocated funds</p>
                    </div>
                </div>
            </div>

            <!-- Team / Collaborators -->
            <div class="col">
                <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-4 clickable-metric-card"
                     style="transition: all 0.3s ease;" 
                     onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                     onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                    <div class="card-body p-0">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                            <div class="d-flex align-items-center gap-2">
                                <span class="mb-0 w-48-px h-48-px bg-yellow flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                    <iconify-icon icon="lucide:users" class="icon"></iconify-icon>
                                </span>
                                <div>
                                    <span class="mb-2 fw-medium text-secondary-light text-sm">Team</span>
                                    <h6 class="fw-semibold">{{ $project->resourceAllocations->count() }}</h6>
                                </div>
                            </div>
                        </div>
                        <p class="text-sm mb-0">Active members</p>
                    </div>
                </div>
            </div>

            <!-- Project Manager -->
            <div class="col">
                <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-4 clickable-metric-card"
                     style="transition: all 0.3s ease;" 
                     onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                     onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                    <div class="card-body p-0">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                            <div class="d-flex align-items-center gap-2">
                                <span class="mb-0 w-48-px h-48-px bg-purple flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                    <iconify-icon icon="lucide:user-cog" class="icon"></iconify-icon>
                                </span>
                                <div>
                                    <span class="mb-2 fw-medium text-secondary-light text-sm">Project Manager</span>
                                    <h6 class="fw-semibold">{{ $project->projectManager ? $project->projectManager->name : 'Not assigned' }}</h6>
                                </div>
                            </div>
                        </div>
                        <p class="text-sm mb-0">
                            @if($project->is_temporary_pm && $project->originalProjectManager)
                                Temporary (Original: {{ $project->originalProjectManager->name }})
                            @else
                                Assigned manager
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Project Analytics Section --}}
        @php
            // Calculate Budget vs Actual Costs
            $budgetedCost = $project->budget ?? 0;
            $sellingPrice = $project->selling_price ?? 0;
            
            // Calculate actual costs from resource allocations
            $actualCost = 0;
            $totalPlannedHours = 0;
            $totalActualHours = 0;
            
            foreach ($project->resourceAllocations as $allocation) {
                $hourlyRate = $allocation->user->hourly_rate ?? 0;
                $allocatedHours = $allocation->allocated_hours ?? 0;
                $totalPlannedHours += $allocatedHours;
                $actualCost += ($hourlyRate * $allocatedHours);
            }
            
            // Get actual hours from completed tasks
            $workPlan = $project->work_plan ?? [];
            foreach ($workPlan as $task) {
                if (isset($task['actual_hours'])) {
                    $totalActualHours += $task['actual_hours'];
                }
            }
            
            
            // Calculate margins using actual project margin fields
            // Original margin: The planned margin (PM margin + Risk + Selling margin)
            $pmMargin = $project->project_manager_margin ?? 0;
            $riskAllocation = $project->risk_allocation ?? 0;
            $sellingMargin = $project->selling_margin ?? 0;
            $originalMarginPercent = $pmMargin + $riskAllocation + $sellingMargin;
            $originalMarginAmount = ($budgetedCost * $originalMarginPercent) / 100;
            
            // Real margin: What's actually achieved (selling price - actual cost)
            $realMarginAmount = $sellingPrice - $actualCost;
            $realMarginPercent = $sellingPrice > 0 ? ($realMarginAmount / $sellingPrice) * 100 : 0;
            
            // Margin change
            $marginChange = $realMarginAmount - $originalMarginAmount;
            $marginPercentChange = $realMarginPercent - $originalMarginPercent;

            
            // Calculate timeline
            $originalDays = 0;
            $actualDays = 0;
            $timelineStatus = 'on-track';
            $daysVariance = 0;
            
            if ($project->start_date && $project->end_date) {
                $originalDays = $project->start_date->diffInDays($project->end_date);
            }
            
            // Calculate actual days from work plan
            if ($project->status === 'completed') {
                $completedTasks = array_filter($workPlan, function($task) {
                    return isset($task['completed_at']);
                });
                
                if (count($completedTasks) > 0) {
                    $firstStartDate = null;
                    $lastCompletedDate = null;
                    
                    foreach ($completedTasks as $task) {
                        if (isset($task['started_at'])) {
                            $startDate = \Carbon\Carbon::parse($task['started_at']);
                            if (!$firstStartDate || $startDate->lt($firstStartDate)) {
                                $firstStartDate = $startDate;
                            }
                        }
                        if (isset($task['completed_at'])) {
                            $completedDate = \Carbon\Carbon::parse($task['completed_at']);
                            if (!$lastCompletedDate || $completedDate->gt($lastCompletedDate)) {
                                $lastCompletedDate = $completedDate;
                            }
                        }
                    }
                    
                    if ($firstStartDate && $lastCompletedDate) {
                        $actualDays = $firstStartDate->diffInDays($lastCompletedDate);
                        $daysVariance = $actualDays - $originalDays;
                        $timelineStatus = $daysVariance > 0 ? 'delayed' : ($daysVariance < 0 ? 'early' : 'on-time');
                    }
                }
            }
            
            // Budget progress percentage
            $budgetProgress = $budgetedCost > 0 ? min(($actualCost / $budgetedCost) * 100, 100) : 0;
            $budgetVariance = $actualCost - $budgetedCost;
            $isOverBudget = $actualCost > $budgetedCost;
        @endphp

        {{-- Show Analytics only for Completed Projects --}}
        @if($project->status === 'completed')
        <div class="row row-cols-1 row-cols-md-3 gy-4 mb-30">
            {{-- Budget vs Actual Cost Card --}}
            <div class="col">
                <div class="card tinted-card blue h-100 p-20 radius-12" style="border-width: 2px;">
                    <div class="d-flex align-items-start gap-16">
                        <div class="tinted-icon blue">
                            <iconify-icon icon="lucide:wallet"></iconify-icon>
                        </div>
                        <div class="flex-grow-1">
                            <span class="card-label text-primary-600">Actual Cost vs Budget</span>
                            <div class="d-flex align-items-baseline gap-8 mb-8">
                                <span class="card-value">{{ App\Helpers\CurrencyHelper::format($actualCost) }}</span>
                                <span class="text-xs text-secondary-light">of {{ App\Helpers\CurrencyHelper::format($budgetedCost) }}</span>
                            </div>
                            
                            {{-- Progress Bar --}}
                            <div class="progress mb-8" style="height: 8px; border-radius: 10px; background-color: #dbeafe;">
                                <div class="progress-bar {{ $isOverBudget ? 'bg-danger' : 'bg-primary-600' }}" 
                                     role="progressbar" 
                                     style="width: {{ min($budgetProgress, 100) }}%; border-radius: 10px;" 
                                     aria-valuenow="{{ $budgetProgress }}" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                </div>
                            </div>
                            
                            <div class="card-desc">
                                @if($isOverBudget)
                                    <iconify-icon icon="lucide:trending-up" class="text-danger"></iconify-icon>
                                    <span class="text-danger fw-semibold">Over by {{ App\Helpers\CurrencyHelper::format(abs($budgetVariance)) }}</span>
                                @else
                                    <iconify-icon icon="lucide:trending-down" class="text-success"></iconify-icon>
                                    <span class="text-success fw-semibold">Under by {{ App\Helpers\CurrencyHelper::format(abs($budgetVariance)) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Margin Analysis Card --}}
            <div class="col">
                <div class="card tinted-card green h-100 p-20 radius-12" style="border-width: 2px;">
                    <div class="d-flex align-items-start gap-16">
                        <div class="tinted-icon green">
                            <iconify-icon icon="lucide:trending-up"></iconify-icon>
                        </div>
                        <div class="flex-grow-1">
                            <span class="card-label text-success-600">Profit Margin</span>
                            <div class="d-flex align-items-baseline gap-8 mb-8">
                                <span class="card-value">{{ number_format($realMarginPercent, 1) }}%</span>
                                <span class="text-xs text-secondary-light">({{ App\Helpers\CurrencyHelper::format($realMarginAmount) }})</span>
                            </div>
                            
                            {{-- Margin Comparison --}}
                            <div class="d-flex justify-content-between align-items-center mb-8">
                                <div class="text-center flex-grow-1">
                                    <div class="text-2xs text-secondary-light mb-1">Planned</div>
                                    <div class="fw-bold text-sm">{{ number_format($originalMarginPercent, 1) }}%</div>
                                    <div class="text-2xs text-secondary-light">({{ App\Helpers\CurrencyHelper::format($originalMarginAmount) }})</div>
                                </div>
                                <iconify-icon icon="lucide:arrow-right" class="text-secondary-light"></iconify-icon>
                                <div class="text-center flex-grow-1">
                                    <div class="text-2xs text-secondary-light mb-1">Actual</div>
                                    <div class="fw-bold text-sm {{ $marginChange >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($realMarginPercent, 1) }}%
                                    </div>
                                    <div class="text-2xs {{ $marginChange >= 0 ? 'text-success' : 'text-danger' }}">({{ App\Helpers\CurrencyHelper::format($realMarginAmount) }})</div>
                                </div>
                            </div>
                            
                            <div class="card-desc">
                                @if($marginChange >= 0)
                                    <iconify-icon icon="lucide:arrow-up" class="text-success"></iconify-icon>
                                    <span class="text-success fw-semibold">Improved by {{ App\Helpers\CurrencyHelper::format($marginChange) }}</span>
                                @else
                                    <iconify-icon icon="lucide:arrow-down" class="text-danger"></iconify-icon>
                                    <span class="text-danger fw-semibold">Decreased by {{ App\Helpers\CurrencyHelper::format(abs($marginChange)) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Timeline Status Card --}}
            <div class="col">
                <div class="card tinted-card purple h-100 p-20 radius-12" style="border-width: 2px;">
                    <div class="d-flex align-items-start gap-16">
                        <div class="tinted-icon purple">
                            <iconify-icon icon="lucide:clock"></iconify-icon>
                        </div>
                        <div class="flex-grow-1">
                            <span class="card-label text-purple-600">Timeline Status</span>
                            <div class="d-flex align-items-baseline gap-8 mb-8">
                                <span class="card-value">
                                    @if($project->status === 'completed')
                                        {{ $actualDays }} days
                                    @else
                                        {{ $originalDays }} days
                                    @endif
                                </span>
                                <span class="text-xs text-secondary-light">planned</span>
                            </div>
                            
                            {{-- Timeline Comparison --}}
                            @if($project->status === 'completed')
                                <div class="d-flex justify-content-between align-items-center mb-8">
                                    <div class="text-center flex-grow-1">
                                        <div class="text-2xs text-secondary-light mb-1">Planned</div>
                                        <div class="fw-bold text-sm">{{ $originalDays }} days</div>
                                    </div>
                                    <iconify-icon icon="lucide:arrow-right" class="text-secondary-light"></iconify-icon>
                                    <div class="text-center flex-grow-1">
                                        <div class="text-2xs text-secondary-light mb-1">Actual</div>
                                        <div class="fw-bold text-sm {{ $timelineStatus === 'delayed' ? 'text-danger' : 'text-success' }}">
                                            {{ $actualDays }} days
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card-desc">
                                    @if($timelineStatus === 'delayed')
                                        <iconify-icon icon="lucide:alert-circle" class="text-danger"></iconify-icon>
                                        <span class="text-danger fw-semibold">Delayed by {{ abs($daysVariance) }} days</span>
                                    @elseif($timelineStatus === 'early')
                                        <iconify-icon icon="lucide:check-circle" class="text-success"></iconify-icon>
                                        <span class="text-success fw-semibold">Completed {{ abs($daysVariance) }} days early</span>
                                    @else
                                        <iconify-icon icon="lucide:check-circle" class="text-success"></iconify-icon>
                                        <span class="text-success fw-semibold">Completed on time</span>
                                    @endif
                                </div>
                            @else
                                <div class="mb-8">
                                    <div class="d-flex justify-content-between text-2xs text-secondary-light mb-1">
                                        <span>Progress</span>
                                        <span>{{ $project->start_date && $project->end_date ? now()->diffInDays($project->end_date) : 0 }} days remaining</span>
                                    </div>
                                    <div class="progress" style="height: 8px; border-radius: 10px; background-color: #f3e8ff;">
                                        @php
                                            $timeElapsed = 0;
                                            if ($project->start_date && $project->end_date) {
                                                $totalDays = $project->start_date->diffInDays($project->end_date);
                                                $daysPassed = $project->start_date->diffInDays(now());
                                                $timeElapsed = $totalDays > 0 ? min(($daysPassed / $totalDays) * 100, 100) : 0;
                                            }
                                        @endphp
                                        <div class="progress-bar bg-purple" 
                                             role="progressbar" 
                                             style="width: {{ $timeElapsed }}%; border-radius: 10px;" 
                                             aria-valuenow="{{ $timeElapsed }}" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card-desc">
                                    <iconify-icon icon="lucide:clock" class="text-secondary-light"></iconify-icon>
                                    <span>{{ ucfirst($project->status) }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Work Plan Tasks Table -->
<!-- Work Plan Tasks List -->
        <div class="row">
            <div class="col-12">
                <div class="card h-100 p-0 radius-12 shadow-sm border-0">
                    <div class="card-header border-bottom bg-white py-16 px-24 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-3">
                            <h6 class="fw-bold text-primary-900 mb-0 d-flex align-items-center gap-2 text-md">
                                <iconify-icon icon="lucide:list-checks" class="text-primary-600" style="font-size: 1.25rem;"></iconify-icon>
                                Work Plan Tasks
                            </h6>
                            <span class="badge bg-primary-50 text-primary-600 radius-pill px-8 py-2 text-xs fw-semibold border border-primary-200">
                                {{ count($project->work_plan ?? []) }} Tasks
                            </span>
                        </div>

                        @if($isAdminNonPartner || $isProjectManagerRole || $isResourceManagerRole)
                        <div class="d-flex gap-8">
                            <button type="button" class="btn btn-outline-light text-secondary-light btn-sm d-flex align-items-center gap-2 hover-bg-neutral-50 border-neutral-200 py-6 px-12 text-xs" onclick="exportWorkPlanToExcel()">
                                <iconify-icon icon="lucide:download"></iconify-icon>
                                <span>Export</span>
                            </button>
                            <button type="button" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2" onclick="showBulkImportModal()">
                                <iconify-icon icon="lucide:upload-cloud" class="icon text-xl line-height-1"></iconify-icon>
                                <span>Import Tasks</span>
                            </button>
                            <a href="{{ route('projects.edit', $project->id) }}#edit-work-plan-tasks" class="btn btn-primary btn-sm d-flex align-items-center gap-2 radius-8 px-12 py-12 text-sm">
                                <iconify-icon icon="lucide:plus" class="text-xl"></iconify-icon>
                                <span>Add Task</span>
                            </a>
                        </div>
                        @endif
                    </div>

                    <div class="card-body p-0">
                        @if($project->work_plan && count($project->work_plan) > 0)
                            
                            {{-- List Header --}}
                            <div class="d-none d-lg-flex bg-light py-8 px-20 border-bottom text-muted text-xs fw-bold text-uppercase letter-spacing-1">
                                <div style="width: 30px;">#</div>
                                <div class="col-3 ps-0">Task Name</div>
                                <div class="col-2">Assigned To</div>
                                <div class="col-1">Plan</div>
                                <div class="col-1">Start Date</div>
                                <div class="col-1">Due Date</div>
                                <div class="col-1">Priority</div>
                                <div class="col-1">Progress</div>
                                <div class="col-auto ms-auto text-end">Action</div>
                            </div>

                            <div class="d-flex flex-column">
                                @foreach($project->work_plan as $index => $task)
                                    @php
                                        // Resource Assigned Check (support both single and multiple)
                                        $assignedUserIds = [];
                                        if (!empty($task['assigned_user_id'])) {
                                            $assignedUserIds[] = $task['assigned_user_id'];
                                        }
                                        if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                            $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
                                        }
                                        $hasResource = !empty($assignedUserIds) || !empty($task['equipment_ids'] ?? null);
                                        
                                        // Priority Mock (Using required hours for logic if available, else Normal)
                                        $hours = $task['required_hours'] ?? 0;
                                        $priority = 'Normal';
                                        $priorityClass = 'bg-secondary text-white';
                                        if($hours > 20) {
                                            $priority = 'High';
                                            $priorityClass = 'bg-danger text-white';
                                        } elseif($hours < 5) {
                                            $priority = 'Low';
                                            $priorityClass = 'bg-success text-white';
                                        }

                                        // Real Status and Soft Booking Logic
                                        $taskStatus = strtolower($task['status'] ?? '');
                                        
                                        // Check if task is delayed (end date passed and not completed)
                                        $isDelayed = false;
                                        if (!empty($task['end_date']) && $taskStatus !== 'completed') {
                                            $endDate = \Carbon\Carbon::parse($task['end_date'])->endOfDay();
                                            $now = \Carbon\Carbon::now();
                                            if ($now->gt($endDate)) {
                                                $isDelayed = true;
                                            }
                                        }
                                        
                                        // Check if task was completed late
                                        $wasCompletedLate = ($task['was_delayed'] ?? false);
                                        
                                        if ($taskStatus === 'completed' && $wasCompletedLate) {
                                            $status = 'Completed (Delayed)';
                                            $statusClass = 'bg-success text-white border-warning';
                                        } elseif ($isDelayed) {
                                            $status = 'Delayed';
                                            $statusClass = 'bg-danger text-white';
                                        } elseif ($taskStatus === 'completed') {
                                            $status = 'Completed';
                                            $statusClass = 'bg-success text-white';
                                        } elseif ($taskStatus === 'in_progress' || $taskStatus === 'in-progress') {
                                            $status = 'In Progress';
                                            $statusClass = 'bg-primary text-white';
                                        } elseif ($hasResource) {
                                            $isSoft = false;
                                            if (isset($project) && $project->resourceAllocations) {
                                                foreach ($assignedUserIds as $uid) {
                                                    $isSoft = $project->resourceAllocations
                                                        ->where('user_id', $uid)
                                                        ->where('booking_type', 'soft')
                                                        ->count() > 0;
                                                    if ($isSoft) break;
                                                }
                                            }
                                            
                                            if ($isSoft) {
                                                $status = 'Soft Booked';
                                                $statusClass = 'bg-warning text-dark';
                                            } else {
                                                $status = 'In Progress';
                                                $statusClass = 'bg-primary text-white';
                                            }
                                        } else {
                                            $status = 'To Do';
                                            $statusClass = 'bg-light text-muted border';
                                        }

                                        // Pending Requests Override
                                        if(($task['unavailability_request'] ?? null) && ($task['unavailability_request']['status'] ?? null) === 'pending') {
                                           $status = 'Issues';
                                           $statusClass = 'bg-danger text-white';
                                        }
                                        
                                        $formattedStartDate = $task['start_date'] ? \Carbon\Carbon::parse($task['start_date'])->format('M d, Y') : '-';
                                        $formattedEndDate = $task['end_date'] ? \Carbon\Carbon::parse($task['end_date'])->format('M d, Y') : '-';
                                    @endphp

                                    <div class="task-row d-flex flex-column flex-lg-row align-items-lg-center py-12 px-20 border-bottom hover-shadow-sm transition-all-200 gap-2 gap-lg-0" 
                                         onclick="viewTask({{ $index }})" 
                                         style="cursor: pointer;">
                                        
                                        <!-- Mobile Label -->
                                        <div class="d-lg-none fw-bold text-muted mb-1 text-xs">#{{ $index + 1 }}</div>

                                        <div class="d-none d-lg-block text-muted fw-medium text-xs" style="width: 30px;">
                                            {{ $index + 1 }}
                                        </div>
                                        
                                        <!-- Task Name -->
                                        <div class="col-lg-3 ps-0 d-flex flex-column justify-content-center">
                                            <span class="text-dark fw-semibold text-sm mb-0 text-truncate" title="{{ $task['task_name'] ?? 'Unnamed Task' }}">
                                                {{ $task['task_name'] ?? 'Unnamed Task' }}
                                            </span>
                                            @if(!$hasResource)
                                                <span class="d-flex align-items-center gap-1 text-danger fw-medium" style="font-size: 0.65rem;">
                                                    <iconify-icon icon="lucide:alert-circle" class="text-xs"></iconify-icon> Unassigned
                                                </span>
                                            @endif
                                        </div>

                                        <!-- Assigned To -->
                                        <div class="col-lg-2 d-flex align-items-center">
                                            @php
                                                $assignedUserIds = [];
                                                if (!empty($task['assigned_user_id'])) {
                                                    $assignedUserIds[] = $task['assigned_user_id'];
                                                }
                                                if (!empty($task['assigned_user_ids']) && is_array($task['assigned_user_ids'])) {
                                                    $assignedUserIds = array_merge($assignedUserIds, $task['assigned_user_ids']);
                                                }
                                                $assignedUserIds = array_unique($assignedUserIds);
                                                $assignedUsers = \App\Models\User::whereIn('id', $assignedUserIds)->get();
                                            @endphp
                                            @if($assignedUsers->count() > 0)
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    @foreach($assignedUsers->take(3) as $assignedUser)
                                                        @if($assignedUser->image)
                                                            <img src="{{ asset('storage/' . $assignedUser->image) }}" class="w-24-px h-24-px rounded-circle object-fit-cover data-user-avatar" alt="{{ $assignedUser->name }}" title="{{ $assignedUser->name }}">
                                                        @else
                                                            <div class="w-24-px h-24-px rounded-circle bg-primary-50 d-flex align-items-center justify-content-center text-primary-600 fw-semibold border border-primary-200" style="font-size: 0.65rem;" title="{{ $assignedUser->name }}">
                                                                {{ strtoupper(substr($assignedUser->name, 0, 2)) }}
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                    @if($assignedUsers->count() > 3)
                                                        <span class="text-xs text-secondary-light">+{{ $assignedUsers->count() - 3 }}</span>
                                                    @endif
                                                </div>
                                            @else
                                                <div class="d-flex align-items-center gap-2 opacity-50">
                                                    <div class="w-24-px h-24-px rounded-circle bg-neutral-100 d-flex align-items-center justify-content-center text-neutral-400">
                                                        <iconify-icon icon="lucide:user" class="text-sm"></iconify-icon>
                                                    </div>
                                                    <span class="text-muted fst-italic" style="font-size: 0.7rem;">--</span>
                                                </div>
                                            @endif
                                        </div>

                                        <!-- Plan / Job Name -->
                                        <div class="col-lg-1 d-flex align-items-center">
                                             <span class="badge bg-light text-dark border radius-4 fw-medium px-6 py-2" style="font-size: 0.65rem;">
                                                 {{ Str::limit($task['job_name'] ?? 'General', 10) }}
                                             </span>
                                        </div>
                                        
                                        <!-- Start Date -->
                                        <div class="col-lg-1 d-flex align-items-center text-secondary text-xs fw-medium">
                                            {{ $formattedStartDate }}
                                        </div>

                                        <!-- Due Date -->
                                        <div class="col-lg-1 d-flex align-items-center text-secondary text-xs fw-medium">
                                            {{ $formattedEndDate }}
                                        </div>

                                        <!-- Priority -->
                                        <div class="col-lg-1 d-flex align-items-center">
                                            <span class="badge {{ $priorityClass }} radius-4 px-6 py-2 fw-medium" style="font-size: 0.65rem;">
                                                {{ $priority }}
                                            </span>
                                        </div>

                                        <!-- Progress -->
                                        <div class="col-lg-1 d-flex align-items-center">
                                             <span class="d-flex align-items-center gap-2 {{ $statusClass }} radius-pill px-8 py-2 fw-bold" style="font-size: 0.65rem;">
                                                 @if($hasResource)
                                                 <span class="w-4-px h-4-px rounded-circle bg-white"></span>
                                                 @endif
                                                 {{ $status }}
                                             </span>
                                        </div>

                                        <!-- Quick Look -->
                                        <div class="col-auto ms-auto text-end d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-icon btn-sm rounded-circle hover-bg-primary-50 text-neutral-500 hover-text-primary-600 transition-colors p-1" 
                                                    title="Quick Look"
                                                    onclick="event.stopPropagation(); viewTask({{ $index }});">
                                                <iconify-icon icon="lucide:eye" class="text-lg"></iconify-icon>
                                            </button>
                                            
                                            @if(!$hasResource && auth()->user()->hasRole('Resource Manager'))
                                            <button type="button" class="btn btn-icon btn-sm rounded-circle hover-bg-success-50 text-neutral-500 hover-text-success-600 transition-colors p-1"
                                                title="Quick Assign"
                                                onclick="event.stopPropagation(); quickAssignResource({{ $index }})">
                                                <iconify-icon icon="lucide:user-plus" class="text-lg"></iconify-icon>
                                            </button>
                                            @endif
                                        </div>

                                    </div>
                                @endforeach
                            </div>

                        @else
                            <div class="text-center py-60">
                                <div class="bg-neutral-50 w-64-px h-64-px rounded-circle d-flex align-items-center justify-content-center mx-auto mb-20">
                                    <iconify-icon icon="lucide:clipboard-list" class="text-neutral-400 text-4xl"></iconify-icon>
                                </div>
                                <h6 class="text-neutral-900 fw-bold mb-8">No Tasks Found</h6>
                                <p class="text-neutral-500 text-sm mb-24">This project doesn't have a work plan yet.</p>
                                @if($isAdminNonPartner)
                                    <a href="{{ route('projects.edit', $project->id) }}" class="btn btn-primary btn-sm px-20">
                                        <iconify-icon icon="lucide:plus" class="me-2"></iconify-icon> Create First Task
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>


    </div>
</div>

{{-- Reassign / Shuffle Project Manager Modal --}}
@if(isset($projectManagers) && (auth()->user()->hasRole('Project Manager') || (auth()->user()->hasRole('admin') && auth()->user()->type !== 'partner')))
<div class="modal fade" id="reassignPmModal" tabindex="-1" aria-labelledby="reassignPmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border-bottom">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="reassignPmModalLabel">
                    <iconify-icon icon="lucide:user-switch"></iconify-icon>
                    Shuffle Project Manager
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('projects.reassign-pm', $project->id) }}">
                @csrf
                <div class="modal-body p-24">
                    <div class="mb-16">
                        <label class="form-label fw-semibold text-sm text-secondary-light">Current Project Manager</label>
                        <div class="d-flex align-items-center gap-2">
                            @if($project->projectManager)
                                <span class="badge bg-primary-50 text-primary-700 px-3 py-2 radius-pill text-xs fw-semibold">
                                    {{ $project->projectManager->name }}
                                </span>
                            @else
                                <span class="text-muted text-sm fst-italic">Unassigned</span>
                            @endif
                        </div>
                    </div>

                    <div class="mb-16">
                        <label class="form-label fw-semibold text-sm text-secondary-light">New Project Manager</label>
                        <select name="new_pm_id" class="form-select" required>
                            <option value="">Select Project Manager</option>
                            @foreach($projectManagers as $pm)
                                <option value="{{ $pm->id }}" {{ $project->project_manager_id == $pm->id ? 'selected' : '' }}>
                                    {{ $pm->name }} ({{ $pm->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold text-sm text-secondary-light d-block mb-8">Shuffle Type</label>
                        <div class="form-check mb-6">
                            <input class="form-check-input" type="radio" name="mode" id="modeTemporary" value="temporary" checked>
                            <label class="form-check-label text-sm" for="modeTemporary">
                                Temporary – new PM will manage the project, but original PM will still have access.
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="mode" id="modePermanent" value="permanent">
                            <label class="form-check-label text-sm" for="modePermanent">
                                Permanent – new PM becomes the only project manager for this project.
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-16 px-24 border-top">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <iconify-icon icon="lucide:shuffle" class="me-1"></iconify-icon>
                        Apply Shuffle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Bulk Import Modal -->
<div class="modal fade" id="bulkImportModal" tabindex="-1" aria-labelledby="bulkImportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content radius-16">
            <div class="modal-header border-bottom p-24">
                <h5 class="modal-title d-flex align-items-center gap-2" id="bulkImportModalLabel">
                    <iconify-icon icon="lucide:upload-cloud" class="text-primary"></iconify-icon> 
                    Bulk Import Tasks
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <div class="row">
                    <!-- Left Column: Instructions & Upload -->
                    <div class="col-lg-5 border-end">
                        <div class="mb-4">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-2">Step 1: Download Template</label>
                            <p class="text-sm text-secondary-light mb-3">Get the standard Excel file format for importing tasks.</p>
                            <button type="button" class="btn btn-outline-primary w-100 d-flex align-items-center justify-content-center gap-2" onclick="downloadExcelTemplate()">
                                <iconify-icon icon="lucide:download"></iconify-icon> 
                                Download Template
                            </button>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-2">Step 2: Upload File</label>
                            <p class="text-sm text-secondary-light mb-3">Select your filled Excel file to preview tasks.</p>
                            
                            <div class="upload-area p-4 border border-2 border-dashed rounded-3 text-center bg-gray-50 position-relative" id="dropZone" style="transition: all 0.2s ease;">
                                <input type="file" id="bulkImportFile" class="position-absolute top-0 start-0 w-100 h-100 opacity-0 cursor-pointer" accept=".xlsx, .xls" onchange="handleFileUpload(event)">
                                <div class="d-flex flex-column align-items-center gap-2">
                                    <div class="w-48-px h-48-px bg-primary-50 text-primary rounded-circle d-flex align-items-center justify-content-center">
                                        <iconify-icon icon="lucide:file-spreadsheet" class="text-2xl"></iconify-icon>
                                    </div>
                                    <h6 class="mb-0 fw-semibold">Click to upload or drag & drop</h6>
                                    <p class="text-xs text-secondary-light mb-0">Excel files (.xlsx, .xls) only</p>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info border-0 bg-info-50 text-info-700 p-3 radius-8">
                            <div class="d-flex align-items-start gap-2">
                                <iconify-icon icon="lucide:info" class="text-lg mt-1 flex-shrink-0"></iconify-icon>
                                <div>
                                    <h6 class="fw-bold mb-1 text-sm">Duplicate Prevention</h6>
                                    <p class="text-xs mb-0">Tasks with the same "Task Name" and "Job Name" as existing tasks will be automatically skipped.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Preview -->
                    <div class="col-lg-7 ps-lg-4">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-2">Step 3: Preview & Confirm</label>
                        
                        <!-- Empty State -->
                        <div id="previewEmptyState" class="text-center py-5">
                            <div class="w-64-px h-64-px bg-gray-50 text-gray-300 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">
                                <iconify-icon icon="lucide:table-2" class="text-4xl"></iconify-icon>
                            </div>
                            <h6 class="text-secondary-light">No file uploaded yet</h6>
                            <p class="text-xs text-muted">Upload a file to preview the tasks here.</p>
                        </div>

                        <!-- Preview Content -->
                        <div id="importPreview" style="display: none;">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <h6 class="mb-0 fw-semibold text-primary" id="previewCount">0 Tasks Found</h6>
                                    <p class="text-xs text-secondary-light mb-0">Ready to import</p>
                                </div>
                                <span class="badge bg-success-subtle text-success-600 px-3 py-2 radius-8">Valid File</span>
                            </div>

                            <div class="table-responsive border rounded-3" style="max-height: 300px;">
                                <table class="table table-hover table-sm mb-0">
                                    <thead class="bg-gray-50 sticky-top">
                                        <tr>
                                            <th class="text-xs px-3 py-2">#</th>
                                            <th class="text-xs px-3 py-2">Task Name</th>
                                            <th class="text-xs px-3 py-2">Job Name</th>
                                            <th class="text-xs px-3 py-2">Hrs</th>
                                            <th class="text-xs px-3 py-2">Start Date</th>
                                        </tr>
                                    </thead>
                                    <tbody id="previewTableBody">
                                        <!-- Rows injected by JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Error State -->
                        <div id="importErrors" class="alert alert-danger mt-3 mb-0 border-0 radius-8" style="display: none;">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <iconify-icon icon="lucide:alert-circle" class="text-lg"></iconify-icon>
                                <h6 class="mb-0 fw-bold">Import Errors</h6>
                            </div>
                            <ul class="mb-0 text-sm ps-3" id="errorList"></ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top p-24 bg-gray-50 radius-16">
                <button type="button" class="btn btn-outline-secondary px-4 py-2" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary px-4 py-2 d-flex align-items-center gap-2" onclick="executeBulkImport()" id="executeImportBtn" disabled>
                    <iconify-icon icon="lucide:check-circle"></iconify-icon>
                    Import Tasks
                </button>
            </div>
        </div>
    </div>
</div>

@endsection


@push('scripts')
{{-- Include Common Work Plan Scripts --}}
@include('resources.projects.partials.work-plan-scripts')

<!-- SheetJS for Excel file parsing -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
// APP_URL is already declared in work-plan-scripts.blade.php, so we don't need to redeclare it here

// Quote generation function
function generateQuote(projectId, excludePricing = false) {
  // Show loading state
  const button = event.target.closest('button');
  const originalContent = button.innerHTML;
  button.innerHTML = '<iconify-icon icon="lucide:loader-2" class="animate-spin"></iconify-icon>';
  button.disabled = true;
  
  // Build URL with exclude_pricing parameter
  let url = APP_URL + '/dashboard/projects/' + projectId + '/quote';
  if (excludePricing) {
    url += '?exclude_pricing=1';
  }
  
  // Make API call to generate quote
  fetch(url)
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        // Show success message
        const message = excludePricing 
          ? 'Quote generated successfully (pricing excluded)!' 
          : 'Quote generated successfully!';
        alert(message);
        
        // Open quote download URL in new window
        if (data.download_url) {
          window.open(data.download_url, '_blank');
        }
      } else {
        alert(data.message || 'Error generating quote');
      }
    })
    .catch(error => {
      console.error('Error generating quote:', error);
      alert('Error generating quote. Please try again.');
    })
    .finally(() => {
      // Restore button state
      button.innerHTML = originalContent;
      button.disabled = false;
    });
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('Project Show Page Loaded');

    // Add loading animation to cards
    addLoadingAnimations();

    // Load assigned users for work plan tasks
    loadAssignedUsers();

    // Generate timeline
    generateTimeline();

    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Add intersection observer for animations
    addScrollAnimations();

    // Handle tab switching with gradient
    handleTabSwitching();
});

function handleTabSwitching() {
    const tabButtons = document.querySelectorAll('#projectTabs .nav-link');

    tabButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            // Remove active class from all tabs
            tabButtons.forEach(function(btn) {
                btn.classList.remove('active');
            });

            // Add active class to clicked tab
            this.classList.add('active');
        });
    });
}

function addLoadingAnimations() {
    // Add staggered animation to stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';

        setTimeout(() => {
            card.style.transition = 'all 0.6s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 150);
    });
}

function addScrollAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    // Observe content cards
    const contentCards = document.querySelectorAll('.content-card, .service-card, .work-plan-task, .resource-card');
    contentCards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'all 0.6s ease';
        observer.observe(card);
    });
}

function loadAssignedUsers() {
    const workPlanTasks = document.querySelectorAll('.work-plan-task');

    workPlanTasks.forEach(function(taskElement) {
        const taskIndex = taskElement.getAttribute('data-task-index');
        const assignedUserElement = document.getElementById(`assignedUser_${taskIndex}`);

        if (assignedUserElement) {
            // Get task data from the work plan
            const taskData = @json($project->work_plan);
            const task = taskData[taskIndex];

            // Get all assigned user IDs (single or multiple)
            let assignedUserIds = [];
            if (task && task.assigned_user_id) {
                assignedUserIds.push(task.assigned_user_id);
            }
            if (task && task.assigned_user_ids && Array.isArray(task.assigned_user_ids)) {
                assignedUserIds = assignedUserIds.concat(task.assigned_user_ids);
            }
            assignedUserIds = [...new Set(assignedUserIds)]; // Remove duplicates
            
            if (assignedUserIds.length > 0) {
                // Find users in resource allocations
                const allocations = @json($resourceAllocations);
                let userNames = [];

                // Search through allocations to find the users
                Object.values(allocations).forEach(function(serviceAllocations) {
                    serviceAllocations.forEach(function(allocation) {
                        if (assignedUserIds.includes(allocation.user_id)) {
                            userNames.push(allocation.user.name);
                        }
                    });
                });

                if (userNames.length > 0) {
                    if (userNames.length === 1) {
                        assignedUserElement.textContent = userNames[0];
                    } else {
                        assignedUserElement.textContent = userNames.slice(0, 2).join(', ') + (userNames.length > 2 ? ` +${userNames.length - 2}` : '');
                    }
                    assignedUserElement.className = 'fw-semibold text-success';
                } else {
                    assignedUserElement.textContent = assignedUserIds.length + ' user(s) assigned';
                    assignedUserElement.className = 'fw-semibold text-success';
                }
            } else {
                assignedUserElement.textContent = 'Not assigned';
                assignedUserElement.className = 'fw-semibold text-muted';
            }
        }
    });
}

function generateTimeline() {
    const timelineContainer = document.getElementById('timelineContainer');
    const workPlan = @json($project->work_plan);

    if (!workPlan || workPlan.length === 0) {
        timelineContainer.innerHTML = `
            <div class="timeline-empty">
                <iconify-icon icon="lucide:timeline"></iconify-icon>
                <h6>No Timeline Data Available</h6>
                <p>Create work plan tasks with dates to see the project timeline</p>
            </div>
        `;
        return;
    }

    let timelineHtml = '';

    // Sort tasks by start date
    const sortedTasks = workPlan.filter(task => task.start_date).sort((a, b) => {
        return new Date(a.start_date) - new Date(b.start_date);
    });

    if (sortedTasks.length === 0) {
        timelineContainer.innerHTML = `
            <div class="timeline-empty">
                <iconify-icon icon="lucide:calendar"></iconify-icon>
                <h6>No Tasks with Dates Found</h6>
                <p>Add start dates to your work plan tasks to create a timeline</p>
            </div>
        `;
        return;
    }

    sortedTasks.forEach(function(task, index) {
        const startDate = new Date(task.start_date);
        const endDate = task.end_date ? new Date(task.end_date) : null;
        const taskNumber = index + 1;

        // Calculate duration
        const duration = endDate ? Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24)) : 1;

        timelineHtml += `
            <div class="card mb-20 timeline-task" data-task-index="${index}">
                <div class="card-body p-20">
                    <div class="row">
                        <div class="col-md-8">
                            <h6 class="fw-semibold text-primary-light mb-8">Task ${taskNumber}: ${task.task_name || 'Unnamed Task'}</h6>
                            
                            <div class="row mb-8">
                                <div class="col-6">
                                    <small class="text-muted fw-medium">Job Name:</small>
                                    <div>${task.job_name || 'Not set'}</div>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted fw-medium">Required Hours:</small>
                                    <div>${task.required_hours || 0}h</div>
                                </div>
                            </div>
                            
                            <div class="row mb-8">
                                <div class="col-6">
                                    <small class="text-muted fw-medium">Start Date:</small>
                                    <div>${startDate.toLocaleDateString('en-US', { 
                                        month: 'short', 
                                        day: 'numeric', 
                                        year: 'numeric' 
                                    })}</div>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted fw-medium">End Date:</small>
                                    <div>${endDate ? endDate.toLocaleDateString('en-US', { 
                                        month: 'short', 
                                        day: 'numeric', 
                                        year: 'numeric' 
                                    }) : 'Not set'}</div>
                                </div>
                            </div>
                            
                            <div class="row mb-8">
                                <div class="col-6">
                                    <small class="text-muted fw-medium">Duration:</small>
                                    <div>${duration} days</div>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted fw-medium">Predecessors:</small>
                                    <div>${task.predecessors || 'None'}</div>
                                </div>
                            </div>
                            
                            ${task.notes ? `
                                <div class="row mb-8">
                                    <div class="col-12">
                                        <small class="text-muted fw-medium">Notes:</small>
                                        <div>${task.notes}</div>
                                    </div>
                                </div>
                            ` : ''}
                        </div>
                        
                        <div class="col-md-4">
                            <div class="text-end">
                                <div class="badge bg-primary-focus text-primary-600 mb-8">
                                    Task ${taskNumber}
                                </div>
                                <div class="small text-muted">
                                    ${duration} day${duration > 1 ? 's' : ''} duration
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    timelineContainer.innerHTML = timelineHtml;

    // Animate timeline items
    setTimeout(() => {
        const timelineTasks = timelineContainer.querySelectorAll('.timeline-task');
        timelineTasks.forEach((task, index) => {
            setTimeout(() => {
                task.style.opacity = '1';
                task.style.transform = 'translateY(0)';
            }, index * 200);
        });
    }, 100);
}

// Add some interactive features
function toggleTaskDetails(taskIndex) {
    const taskElement = document.querySelector(`[data-task-index="${taskIndex}"]`);
    const detailsElement = taskElement.querySelector('.task-details');

    if (detailsElement.style.display === 'none') {
        detailsElement.style.display = 'block';
    } else {
        detailsElement.style.display = 'none';
    }
}

// Toggle between board and list view
function toggleView(viewType) {
    const boardView = document.getElementById('plannerBoard');
    const listView = document.getElementById('listView');
    const boardBtn = document.querySelector('button[onclick="toggleView(\'board\')"]');
    const listBtn = document.querySelector('button[onclick="toggleView(\'list\')"]');

    if (viewType === 'board') {
        boardView.style.display = 'block';
        listView.style.display = 'none';
        boardBtn.classList.add('btn-primary');
        boardBtn.classList.remove('btn-outline-primary');
        listBtn.classList.add('btn-outline-primary');
        listBtn.classList.remove('btn-primary');
    } else {
        boardView.style.display = 'none';
        listView.style.display = 'block';
        listBtn.classList.add('btn-primary');
        listBtn.classList.remove('btn-outline-primary');
        boardBtn.classList.add('btn-outline-primary');
        boardBtn.classList.remove('btn-primary');
    }
}

// View individual task
function viewTask(taskIndex) {
    const projectId = @json($project -> id);
    const taskData = @json($project -> work_plan);
    const task = taskData[taskIndex];

    if (!task) {
        showNotification('Task not found', 'error');
        return;
    }

    // Navigate to task page in same tab
    const taskUrl = `{{ route('projects.task', [':project', ':taskIndex']) }}`.replace(':project', projectId).replace(':taskIndex', taskIndex);
    console.log('Navigating to task URL:', taskUrl);
    
    // Navigate in same tab
    window.location.href = taskUrl;
}

// Quick assign resource to task
function quickAssignResource(taskIndex) {
    const projectId = @json($project->id);
    const taskUrl = `{{ route('projects.task', [':project', ':taskIndex']) }}`.replace(':project', projectId).replace(':taskIndex', taskIndex);
    
    // Show notification
    showNotification('Opening task page for resource assignment...', 'info');
    
    // Navigate to task page
    window.location.href = taskUrl;
}

// Export project data function
function exportProjectData() {
    const projectData = {
        project: @json($project),
        resourceAllocations: @json($resourceAllocations),
        workPlan: @json($project -> work_plan)
    };

    const dataStr = JSON.stringify(projectData, null, 2);
    const dataBlob = new Blob([dataStr], {
        type: 'application/json'
    });

    const link = document.createElement('a');
    link.href = URL.createObjectURL(dataBlob);
    link.download = `project-${@json($project->name)}-data.json`;
    link.click();
}

// Print project details
function printProjectDetails() {
    window.print();
}

// Bulk Import Functions
let importData = [];

function showBulkImportModal() {
    const modal = new bootstrap.Modal(document.getElementById('bulkImportModal'));
    modal.show();
    
    // Reset form
    document.getElementById('bulkImportFile').value = '';
    document.getElementById('importPreview').style.display = 'none';
    document.getElementById('importErrors').style.display = 'none';
    document.getElementById('executeImportBtn').disabled = true;
    importData = [];
}

function processImportData(tasks) {
    const previewDiv = document.getElementById('importPreview');
    const emptyState = document.getElementById('previewEmptyState');
    const errorDiv = document.getElementById('importErrors');
    const executeBtn = document.getElementById('executeImportBtn');
    
    // Hide previous results
    previewDiv.style.display = 'none';
    errorDiv.style.display = 'none';
    emptyState.style.display = 'block'; // Default to empty state
    executeBtn.disabled = true;
    
    if (!Array.isArray(tasks)) {
        showError(['Data must be an array of tasks']);
        return;
    }
    
    if (tasks.length === 0) {
        showError(['No tasks found in the Excel file']);
        return;
    }
    
    // Get existing tasks to check for duplicates
    const existingWorkPlan = @json($project->work_plan);
    const existingTasks = existingWorkPlan || [];
    
    // Filter out duplicate tasks
    const newTasks = [];
    const duplicateTasks = [];
    
    tasks.forEach((task, index) => {
        // Check if task already exists (by task name and job name)
        const isDuplicate = existingTasks.some(existingTask => 
            existingTask.task_name === task.task_name && 
            existingTask.job_name === task.job_name
        );
        
        if (isDuplicate) {
            duplicateTasks.push({
                index: index + 1,
                task_name: task.task_name,
                job_name: task.job_name
            });
        } else {
            newTasks.push(task);
        }
    });
    
    // Show duplicate warning if any
    if (duplicateTasks.length > 0) {
        const duplicateMessage = `Found ${duplicateTasks.length} duplicate task(s) that will be skipped:\n` +
            duplicateTasks.map(dup => `Row ${dup.index}: "${dup.task_name}" (${dup.job_name})`).join('\n');
        
        // Show warning but continue with new tasks
        showNotification(duplicateMessage, 'warning');
    }
    
    if (newTasks.length === 0) {
        showError(['All tasks in the Excel file already exist. No new tasks to import.']);
        return;
    }
    
    // Validate only new tasks
    const errors = validateImportData(newTasks);
    if (errors.length > 0) {
        showError(errors);
        return;
    }
    
    // Show preview with only new tasks
    showPreview(newTasks, duplicateTasks);
    
    // Update UI state for success
    emptyState.style.display = 'none'; // Hide empty state
    previewDiv.style.display = 'block'; // Show preview
    executeBtn.disabled = false;
    importData = newTasks;
}

function handleFileUpload(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    const fileExtension = file.name.split('.').pop().toLowerCase();
    
    if (fileExtension === 'xlsx' || fileExtension === 'xls') {
        // Handle Excel files
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                
                // Get the first worksheet
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                
                // Convert to JSON
                const jsonData = XLSX.utils.sheet_to_json(worksheet);
                
                // Convert to our required format
                const tasks = jsonData.map(row => ({
                    task_name: row.task_name || row['Task Name'] || '',
                    required_hours: row.required_hours || row['Required Hours'] || row['Hours'] || 0,
                    start_date: formatDate(row.start_date || row['Start Date'] || ''),
                    end_date: formatDate(row.end_date || row['End Date'] || ''),
                    job_name: row.job_name || row['Job Name'] || '',
                    notes: row.notes || row['Notes'] || '',
                    predecessors: row.predecessors || row['Predecessors'] || ''
                }));
                
                // Process the tasks directly
                processImportData(tasks);
                
            } catch (error) {
                console.error('Error parsing Excel file:', error);
                showError(['Error parsing Excel file: ' + error.message]);
            }
        };
        reader.readAsArrayBuffer(file);
    } else {
        showError(['Unsupported file format. Please use Excel files (.xlsx, .xls).']);
    }
}

function formatDate(dateValue) {
    if (!dateValue) return '';
    
    // If it's already a string in YYYY-MM-DD format
    if (typeof dateValue === 'string' && dateValue.match(/^\d{4}-\d{2}-\d{2}$/)) {
        return dateValue;
    }
    
    // If it's a Date object or Excel date number
    let date;
    if (typeof dateValue === 'number') {
        // Excel date numbers (days since 1900-01-01)
        date = new Date((dateValue - 25569) * 86400 * 1000);
    } else {
        date = new Date(dateValue);
    }
    
    if (isNaN(date.getTime())) return '';
    
    return date.toISOString().split('T')[0];
}


function validateImportData(tasks) {
    const errors = [];
    const requiredFields = ['task_name', 'required_hours', 'start_date', 'end_date'];
    
    tasks.forEach((task, index) => {
        // Check required fields
        requiredFields.forEach(field => {
            if (!task[field]) {
                errors.push(`Task ${index + 1}: Missing required field "${field}"`);
            }
        });
        
        // Validate data types
        if (task.required_hours && isNaN(parseFloat(task.required_hours))) {
            errors.push(`Task ${index + 1}: "required_hours" must be a number`);
        }
        
        // Validate dates
        if (task.start_date && !isValidDate(task.start_date)) {
            errors.push(`Task ${index + 1}: Invalid start_date format (use YYYY-MM-DD)`);
        }
        
        if (task.end_date && !isValidDate(task.end_date)) {
            errors.push(`Task ${index + 1}: Invalid end_date format (use YYYY-MM-DD)`);
        }
        
        // Validate date order
        if (task.start_date && task.end_date && new Date(task.start_date) > new Date(task.end_date)) {
            errors.push(`Task ${index + 1}: Start date cannot be after end date`);
        }
    });
    
    return errors;
}

function isValidDate(dateString) {
    const date = new Date(dateString);
    return date instanceof Date && !isNaN(date) && dateString.match(/^\d{4}-\d{2}-\d{2}$/);
}

function showPreview(tasks, duplicateTasks = []) {
    const previewDiv = document.getElementById('importPreview');
    const tableBody = document.getElementById('previewTableBody');
    const countLabel = document.getElementById('previewCount');
    
    // Update count
    if (countLabel) {
        countLabel.textContent = `${tasks.length} Tasks Found`;
    }
    
    // Clear existing rows
    if (tableBody) {
        tableBody.innerHTML = '';
        
        // Add new rows
        tasks.forEach((task, index) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="text-xs px-3 py-2 align-middle">${index + 1}</td>
                <td class="text-xs px-3 py-2 align-middle fw-medium text-dark">${task.task_name || '-'}</td>
                <td class="text-xs px-3 py-2 align-middle">${task.job_name || '-'}</td>
                <td class="text-xs px-3 py-2 align-middle">${task.required_hours || '-'}</td>
                <td class="text-xs px-3 py-2 align-middle">${task.start_date || '-'}</td>
            `;
            tableBody.appendChild(row);
        });
    }

    // Show warning for skipped duplicates if any
    if (duplicateTasks && duplicateTasks.length > 0) {
        // We can either append this to a specific container or just keep the notification we showed earlier.
        // For this UI, the notification is likely sufficient, or we could add a small alert above the table if desired.
        // Given the design has "Valid File" badge, we might not want to clutter it too much.
    }
    
    previewDiv.style.display = 'block';
}

function showError(errors) {
    const errorDiv = document.getElementById('importErrors');
    const errorList = document.getElementById('errorList');
    
    errorList.innerHTML = errors.map(error => `<li>${error}</li>`).join('');
    errorDiv.style.display = 'block';
}

function executeBulkImport() {
    if (importData.length === 0) {
        showError(['No data to import']);
        return;
    }
    
    const projectId = @json($project->id);
    
    // Show loading state
    const executeBtn = document.getElementById('executeImportBtn');
    const originalText = executeBtn.innerHTML;
    executeBtn.innerHTML = '<iconify-icon icon="lucide:loader-2" class="spinning"></iconify-icon> Importing...';
    executeBtn.disabled = true;
    
    // Send import request
    fetch(`{{ route('projects.bulk-import-tasks', ':projectId') }}`.replace(':projectId', projectId), {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            tasks: importData
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message with duplicate info
            const duplicateCount = importData.length > 0 ? 
                (importData.length - data.imported_count) : 0;
            let message = `Successfully imported ${data.imported_count} new task(s)!`;
            
            if (duplicateCount > 0) {
                message += ` ${duplicateCount} duplicate(s) were skipped.`;
            }
            
            showNotification(message, 'success');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('bulkImportModal'));
            modal.hide();
            
            // Reload page to show new tasks
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showError(data.errors || ['Import failed']);
        }
    })
    .catch(error => {
        console.error('Import error:', error);
        showError(['Failed to import tasks. Please try again.']);
    })
    .finally(() => {
        // Restore button state
        executeBtn.innerHTML = originalText;
        executeBtn.disabled = false;
    });
}

function downloadExcelTemplate() {
    const workPlan = @json($project->work_plan);
    const projectName = @json($project->name);
    
    let templateData = [];
    
    // If tasks exist, use existing data as template
    if (workPlan && workPlan.length > 0) {
        templateData = workPlan.map((task, index) => ({
            'Task Name': task.task_name || '',
            'Required Hours': task.required_hours || 0,
            'Start Date': task.start_date || '',
            'End Date': task.end_date || '',
            'Predecessors': task.predecessors || '',
            'Job Name': task.job_name || '',
            'Notes': task.notes || ''
        }));
        
        // Add a blank row for new task
        templateData.push({
            'Task Name': '',
            'Required Hours': '',
            'Start Date': '',
            'End Date': '',
            'Predecessors': '',
            'Job Name': '',
            'Notes': ''
        });
    } else {
        // Use dummy data if no tasks exist
        templateData = [
            {
                'Task Name': 'Sample Task 1',
                'Required Hours': 8,
                'Start Date': '2025-01-15',
                'End Date': '2025-01-16',
                'Predecessors': '',
                'Job Name': 'Job-001',
                'Notes': 'Sample task notes'
            },
            {
                'Task Name': 'Sample Task 2',
                'Required Hours': 16,
                'Start Date': '2025-01-17',
                'End Date': '2025-01-18',
                'Predecessors': '1',
                'Job Name': 'Job-002',
                'Notes': 'Another sample task'
            }
        ];
    }
    
    // Create workbook
    const wb = XLSX.utils.book_new();
    const ws = XLSX.utils.json_to_sheet(templateData);
    
    // Set column widths for better readability
    const colWidths = [
        { wch: 25 },  // Task Name
        { wch: 12 },  // Required Hours
        { wch: 12 },  // Start Date
        { wch: 12 },  // End Date
        { wch: 15 },  // Predecessors
        { wch: 15 },  // Job Name
        { wch: 30 }   // Notes
    ];
    ws['!cols'] = colWidths;
    
    // Add worksheet to workbook
    XLSX.utils.book_append_sheet(wb, ws, 'Tasks');
    
    // Generate filename
    const currentDate = new Date().toISOString().split('T')[0];
    const fileName = workPlan && workPlan.length > 0 ? 
        `${projectName.replace(/[^a-zA-Z0-9]/g, '_')}_ExistingTasks_Template_${currentDate}.xlsx` :
        `${projectName.replace(/[^a-zA-Z0-9]/g, '_')}_TaskTemplate_${currentDate}.xlsx`;
    
    // Generate and download file
    XLSX.writeFile(wb, fileName);
    
    // Show notification
    const message = workPlan && workPlan.length > 0 ? 
        `Template downloaded with ${workPlan.length} existing tasks! You can modify and re-import.` :
        'Excel template downloaded successfully!';
    showNotification(message, 'success');
}

// Export work plan to Excel
function exportWorkPlanToExcel() {
    const workPlan = @json($project->work_plan);
    const projectName = @json($project->name);
    
    if (!workPlan || workPlan.length === 0) {
        showNotification('No tasks to export', 'warning');
        return;
    }
    
    // Prepare data for export
    const exportData = workPlan.map((task, index) => ({
        'Task #': index + 1,
        'Task Name': task.task_name || '',
        'Job Name': task.job_name || '',
        'Required Hours': task.required_hours || 0,
        'Start Date': task.start_date || '',
        'End Date': task.end_date || '',
        'Predecessors': task.predecessors || '',
        'Notes': task.notes || '',
        'Work Station ID': task.work_station_id || '',
        'Assigned User ID': task.assigned_user_id || '',
        'Equipment IDs': Array.isArray(task.equipment_ids) ? task.equipment_ids.join(',') : (task.equipment_ids || ''),
        'User Skills': task.user_skills ? JSON.stringify(task.user_skills) : '',
        'External User IDs': Array.isArray(task.external_user_ids) ? task.external_user_ids.join(',') : (task.external_user_ids || ''),
        'Outline Level': task.outline_level || 1,
        'Duration': task.duration || ''
    }));
    
    // Create workbook
    const wb = XLSX.utils.book_new();
    const ws = XLSX.utils.json_to_sheet(exportData);
    
    // Set column widths for better readability
    const colWidths = [
        { wch: 8 },   // Task #
        { wch: 25 },  // Task Name
        { wch: 15 },  // Job Name
        { wch: 12 },  // Required Hours
        { wch: 12 },  // Start Date
        { wch: 12 },  // End Date
        { wch: 15 },  // Predecessors
        { wch: 30 },  // Notes
        { wch: 15 },  // Work Station ID
        { wch: 15 },  // Assigned User ID
        { wch: 15 },  // Equipment IDs
        { wch: 20 },  // User Skills
        { wch: 15 },  // External User IDs
        { wch: 12 },  // Outline Level
        { wch: 12 }   // Duration
    ];
    ws['!cols'] = colWidths;
    
    // Add worksheet to workbook
    XLSX.utils.book_append_sheet(wb, ws, 'Work Plan Tasks');
    
    // Generate filename with project name and current date
    const currentDate = new Date().toISOString().split('T')[0];
    const fileName = `${projectName.replace(/[^a-zA-Z0-9]/g, '_')}_WorkPlan_${currentDate}.xlsx`;
    
    // Generate and download file
    XLSX.writeFile(wb, fileName);
    
    // Show success notification
    showNotification(`Successfully exported ${workPlan.length} tasks to Excel!`, 'success');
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
</script>
@endpush