@extends('layout.layout')
@php
    $title='Welcome '.auth()->user()->name.'!';
    
    // Prepare chart data for Project Performance Graphs
    $chartData = [];
    if(isset($performanceData) && count($performanceData) > 0) {
        $projectNames = [];
        $budgetData = [];
        $costData = [];
        $hoursData = [];
        $varianceData = [];
        
        foreach($performanceData as $data) {
            $projectNames[] = addslashes($data['name']);
            $budgetData[] = $data['budget'];
            $costData[] = $data['total_cost'];
            $hoursData[] = $data['allocated_hours'];
            $variance = $data['budget'] > 0 ? (($data['total_cost'] - $data['budget']) / $data['budget']) * 100 : 0;
            $varianceData[] = round($variance, 2);
        }
        
        $chartData = [
            'names' => $projectNames,
            'budget' => $budgetData,
            'cost' => $costData,
            'hours' => $hoursData,
            'variance' => $varianceData
        ];
    }
@endphp

@section('content')

    {{-- Team/Staff Dashboard Cards - Assigned Tasks --}}
    @if(auth()->check() && (auth()->user()->hasRole('Team') || auth()->user()->hasRole('staff')))
    <div class="row gy-4">
        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-1 clickable-metric-card" 
                 data-metric="tasks" data-type="all" 
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-primary-600 flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                <iconify-icon icon="mdi:clipboard-list" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Assigned Tasks</span>
                                <h6 class="fw-semibold">{{ $totalAssignedTasks ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="total-tasks-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">All tasks assigned to you <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-2 clickable-metric-card" 
                 data-metric="tasks" data-type="pending"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-warning flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:clock-outline" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Pending Tasks</span>
                                <h6 class="fw-semibold">{{ $pendingTasks ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="pending-tasks-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Tasks waiting to start <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-3 clickable-metric-card" 
                 data-metric="tasks" data-type="ongoing"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-info-main flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:play-circle" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Ongoing Tasks</span>
                                <h6 class="fw-semibold">{{ $ongoingTasks ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="ongoing-tasks-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Tasks in progress <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-4 clickable-metric-card" 
                 data-metric="tasks" data-type="completed"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-success-main flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:check-circle" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Completed Tasks</span>
                                <h6 class="fw-semibold">{{ $completedTasks ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="completed-tasks-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Successfully finished tasks <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

    </div>
    @endif

    {{-- Super-Admin Dashboard Cards - Client Statistics --}}
    @if(auth()->check() && auth()->user()->hasRole('super-admin'))
    <div class="row gy-4">
        <div class="col-xxl-3 col-sm-3">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-1 clickable-metric-card" 
                 data-metric="clients" data-type="all"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-primary-600 flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                <iconify-icon icon="mdi:account-group" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Total Clients</span>
                                <h6 class="fw-semibold">{{ $totalClients ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="total-clients-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">All clients in the system <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-sm-3">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-2 clickable-metric-card" 
                 data-metric="clients" data-type="active"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-success-main flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:account-check" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Active Clients</span>
                                <h6 class="fw-semibold">{{ $activeClients ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="active-clients-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Currently active clients <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-sm-3">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-3 clickable-metric-card" 
                 data-metric="clients" data-type="inactive"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-secondary flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:account-off" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Inactive Clients</span>
                                <h6 class="fw-semibold">{{ $inactiveClients ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="inactive-clients-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Currently inactive clients <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-3 col-sm-3">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-4 clickable-metric-card" 
                 data-metric="users" data-type="all"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-info-main flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:account-multiple" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Registered Users</span>
                                <h6 class="fw-semibold">{{ $totalUsers ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="total-users-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">All registered users in system <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>
    </div>
    @endif

  

    {{-- Executive Reports Cards - Top Section --}}
    @if(auth()->check() && auth()->user()->company_id && !auth()->user()->hasRole('super-admin') && !auth()->user()->hasRole('staff') && !auth()->user()->hasRole('Team')&& !auth()->user()->hasRole('Project Manager'))
    <div class="row gy-4">
        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-1 clickable-metric-card" 
                 data-metric="projects" data-type="all"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-primary-600 flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6 mb-0">
                                <iconify-icon icon="mdi:folder-multiple" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Total Projects</span>
                                <h6 class="fw-semibold">{{ $totalProjects ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="total-projects-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">All projects in your company <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-2 clickable-metric-card" 
                 data-metric="projects" data-type="active"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-success-main flex-shrink-0 text-white d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:play-circle" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Active Projects</span>
                                <h6 class="fw-semibold">{{ $activeProjects ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="active-projects-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Currently in progress <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-3 clickable-metric-card" 
                 data-metric="projects" data-type="completed"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-yellow text-white flex-shrink-0 d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:check-circle" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Completed Projects</span>
                                <h6 class="fw-semibold">{{ $completedProjects ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="completed-projects-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Successfully finished <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-4 clickable-metric-card" 
                 data-metric="resources" data-type="all"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-purple text-white flex-shrink-0 d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:account-group" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Total Resources</span>
                                <h6 class="fw-semibold">{{ $totalResources ?? 0 }}</h6>
                            </div>
                        </div>
                        <div id="total-resources-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Available team members <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-5 clickable-metric-card" 
                 data-metric="budget" data-type="all"
                 style="cursor: pointer; transition: all 0.3s ease;" 
                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(0,0,0,0.1)'">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-pink text-white flex-shrink-0 d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="streamline:bag-dollar-solid" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Total Revenue</span>
                                <h6 class="fw-semibold">{{ App\Helpers\CurrencyHelper::format($totalBudget ?? 0, 0) }}</h6>
                            </div>
                        </div>
                        <div id="total-budget-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Combined project budget <iconify-icon icon="mdi:chevron-right" class="ms-1"></iconify-icon></p>
                </div>
            </div>
        </div>

        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 shadow-2 radius-8 border input-form-light h-100 bg-gradient-end-6">
                <div class="card-body p-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-8">
                        <div class="d-flex align-items-center gap-2">
                            <span class="mb-0 w-48-px h-48-px bg-cyan text-white flex-shrink-0 d-flex justify-content-center align-items-center rounded-circle h6">
                                <iconify-icon icon="mdi:chart-line" class="icon"></iconify-icon>
                            </span>
                            <div>
                                <span class="mb-2 fw-medium text-secondary-light text-sm">Completion Rate</span>
                                <h6 class="fw-semibold">{{ ($totalProjects ?? 0) > 0 ? number_format((($completedProjects ?? 0) / ($totalProjects ?? 1)) * 100, 1) : 0 }}%</h6>
                            </div>
                        </div>
                        <div id="completion-rate-mini-chart" class="remove-tooltip-title rounded-tooltip-value"></div>
                    </div>
                    <p class="text-sm mb-0">Projects completed successfully</p>
                </div>
            </div>
        </div>
    </div>
    @endif
    {{-- Project Overview Section (Progress, Delayed Tasks, etc.) --}}
    @if(auth()->check() && (auth()->user()->hasRole('Project Manager') || auth()->user()->hasRole('Resource Manager') || auth()->user()->hasRole('admin')))
 
    @endif
    {{-- Project Performance Graphs and Project Overview --}}
    <div class="row gy-4 mt-4">
        <!-- Project Performance Graphs start -->
        <div class="col-xxl-8 col-lg-8">
            <div class="card h-100 radius-8 border-0">
                <div class="card-body p-24">
                    <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                        <div>
                            <h6 class="mb-2 fw-bold text-lg">Project Performance Graphs</h6>
                            <span class="text-sm fw-medium text-secondary-light">Performance metrics and analytics for all projects</span>
                        </div>
                        <div class="">
                            <select id="projectPerformanceFilter" class="form-select form-select-sm w-auto bg-base border text-secondary-light">
                                <option value="all">All Projects</option>
                                <option value="active">Active Only</option>
                                <option value="completed">Completed Only</option>
                            </select>
                        </div>
                    </div>
                    @if(isset($performanceData) && count($performanceData) > 0)
                    <div class="mt-20">
                        <div id="projectPerformanceChart" style="min-height: 400px;"></div>
                    </div>
                    @else
                    <div class="mt-20">
                        <p class="text-center text-muted py-24 mb-0">No project data available</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        <!-- Project Performance Graphs End -->

        <!-- Project Overview start -->
        <div class="col-xxl-4 col-lg-4">
            <div class="card h-100 radius-8 border-0 overflow-hidden">
                <div class="card-body p-24">
                    <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between">
                        <h6 class="mb-2 fw-bold text-lg">Project Overview</h6>
                        <div class="">
                            <select id="projectOverviewFilter" class="form-select form-select-sm w-auto bg-base border text-secondary-light">
                                <option value="all">All Time</option>
                                <option value="year">This Year</option>
                                <option value="month">This Month</option>
                                <option value="week">This Week</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center mt-3">
                        <ul class="flex-shrink-0">
                            <li class="d-flex align-items-center gap-2 mb-28">
                                <span class="w-12-px h-12-px rounded-circle bg-primary-600"></span>
                                <span class="text-secondary-light text-sm fw-medium">Total: {{ $totalProjects ?? 0 }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2 mb-28">
                                <span class="w-12-px h-12-px rounded-circle bg-info-main"></span>
                                <span class="text-secondary-light text-sm fw-medium">Active: {{ $activeProjects ?? 0 }}</span>
                            </li>
                            <li class="d-flex align-items-center gap-2">
                                <span class="w-12-px h-12-px rounded-circle bg-success-main"></span>
                                <span class="text-secondary-light text-sm fw-medium">Completed: {{ $completedProjects ?? 0 }}</span>
                            </li>
                        </ul>
                        <div id="projectOverviewChart" class="flex-grow-1 apexcharts-tooltip-z-none title-style circle-none"></div>
                    </div>

                </div>
            </div>
        </div>
        <!-- Project Overview End -->
    </div>

    {{-- Resource Heatmap and Other Analytics Sections --}}
    @if(auth()->check() && (auth()->user()->hasRole('admin') || auth()->user()->hasRole('Resource Manager') || auth()->user()->hasRole('Project Manager Head')))

    {{-- Resource Heatmap Section --}}
    <div class="row gy-4 mt-4">
        <div class="col-12">
            <div class="card h-100 radius-8 border-0">
                <div class="card-body p-24">
                    <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between mb-20">
                        <div>
                            <h6 class="mb-2 fw-bold text-lg">Resource Heatmap</h6>
                            <span class="text-sm fw-medium text-secondary-light">Visual representation of resource allocation and availability</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="d-flex align-items-center gap-2">
                                <iconify-icon icon="octicon:dot-fill-24" class="text-danger text-xl"></iconify-icon>
                                <span class="text-sm text-secondary-light">Hard Booked</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <iconify-icon icon="octicon:dot-fill-24" class="text-warning text-xl"></iconify-icon>
                                <span class="text-sm text-secondary-light">Soft Booked</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <iconify-icon icon="octicon:dot-fill-24" class="text-success text-xl"></iconify-icon>
                                <span class="text-sm text-secondary-light">Available</span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <div style="min-width: 140px;">
                                    <select id="heatmapDashboardView" class="form-select form-select-sm w-100 bg-base border text-secondary-light">
                                        <option value="month">Month (date-wise)</option>
                                        <option value="year">Full Year (date-wise)</option>
                                    </select>
                                </div>
                                <div id="heatmapDashboardMonthWrap" style="min-width: 130px;">
                                    <select id="heatmapDashboardMonth" class="form-select form-select-sm w-100 bg-base border text-secondary-light">
                                        @foreach(['January'=>1,'February'=>2,'March'=>3,'April'=>4,'May'=>5,'June'=>6,'July'=>7,'August'=>8,'September'=>9,'October'=>10,'November'=>11,'December'=>12] as $label => $num)
                                        <option value="{{ $num }}" {{ (int)($month ?? now()->month) === $num ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div style="min-width: 100px;">
                                    <select id="heatmapDashboardYear" class="form-select form-select-sm w-100 bg-base border text-secondary-light">
                                        @foreach(range((int)now()->year - 2, (int)now()->year + 1) as $y)
                                        <option value="{{ $y }}" {{ (int)($year ?? now()->year) === $y ? 'selected' : '' }}>{{ $y }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" id="heatmapDashboardApply" class="btn btn-primary-600 btn-sm px-3">Apply</button>
                            </div>
                        </div>
                    </div>
                    <div id="heatmapDashboardTableContainer" class="card radius-8 border">
                        <div class="card-body p-0">
                            @include('dashboard.partials.heatmap-table', [
                                'resources' => $resources ?? [],
                                'startDate' => $startDate ?? now()->startOfMonth(),
                                'endDate' => $endDate ?? now()->endOfMonth(),
                                'period' => $period ?? 'day'
                            ])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    {{-- Utilization Matrix Section --}}
    <div class="row gy-4 mt-4">
        <div class="col-12">
            <div class="card h-100 radius-8 border-0">
                        <div class="card-body p-24">
                    <div class="d-flex align-items-center flex-wrap gap-2 justify-content-between mb-20">
                        <div>
                            <h6 class="mb-2 fw-bold text-lg">Utilization Matrix</h6>
                            <span class="text-sm fw-medium text-secondary-light">Resource utilization for {{ isset($startOfMonth) ? $startOfMonth->format('F Y') : \Carbon\Carbon::now()->format('F Y') }}</span>
                        </div>
                                <div class="">
                                    <select class="form-select form-select-sm w-auto bg-base border text-secondary-light">
                                <option>Current Month</option>
                                <option>Last Month</option>
                                <option>Last 3 Months</option>
                                    </select>
                                </div>
                            </div>
                    <div class="card radius-8 border">
                        <div class="card-body p-0">
                            <div id="utilizationAccordion" class="accordion">
                                @forelse($utilizationData ?? [] as $index => $data)
                                <div class="accordion-item utilization-resource-item" data-resource-index="{{ $index }}">
                                    <h2 class="accordion-header" id="heading{{ $index }}">
                                        <button class="accordion-button {{ $index === 0 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $index }}" aria-expanded="{{ $index === 0 ? 'true' : 'false' }}" aria-controls="collapse{{ $index }}">
                                            <div class="d-flex align-items-center justify-content-between w-100 me-3">
                                                <div class="d-flex align-items-center gap-3">
                                                    <span class="fw-semibold">{{ $data['resource']->name }}</span>
                                                    <span class="badge bg-secondary">{{ $data['allocations']->count() }} project(s)</span>
                                                    @php
                                                        $priority = '';
                                                        $priorityClass = '';
                                                        $priorityIcon = '';
                                                        if ($data['utilization_percentage'] > 100) {
                                                            $priority = 'High Priority';
                                                            $priorityClass = 'bg-danger';
                                                            $priorityIcon = 'mdi:alert-circle';
                                                        } elseif ($data['utilization_percentage'] > 80) {
                                                            $priority = 'Medium-High Priority';
                                                            $priorityClass = 'bg-warning';
                                                            $priorityIcon = 'mdi:alert';
                                                        } elseif ($data['utilization_percentage'] > 50) {
                                                            $priority = 'Medium Priority';
                                                            $priorityClass = 'bg-info';
                                                            $priorityIcon = 'mdi:information';
                                                        } else {
                                                            $priority = 'Low Priority';
                                                            $priorityClass = 'bg-success';
                                                            $priorityIcon = 'mdi:check-circle';
                                                        }
                                                    @endphp
                                                    <span class="badge {{ $priorityClass }} d-flex align-items-center gap-1">
                                                        <iconify-icon icon="{{ $priorityIcon }}" style="font-size: 14px;"></iconify-icon>
                                                        {{ $priority }}
                                                    </span>
                                                </div>
                                                <div class="d-flex align-items-center gap-4">
                                                    <div class="text-end">
                                                        <small class="text-muted d-block">Allocated</small>
                                                        <strong>{{ number_format($data['allocated_hours'], 1) }} hrs</strong>
                                                    </div>
                                                    <div class="text-end">
                                                        <small class="text-muted d-block">Available</small>
                                                        <strong>{{ number_format($data['available_hours'], 1) }} hrs</strong>
                                                    </div>
                                                    <div class="text-end" style="min-width: 120px;">
                                                        <small class="text-muted d-block">Utilization</small>
                                                <div class="d-flex align-items-center gap-2">
                                                            <div class="progress flex-grow-1" style="height: 20px;">
                                                        <div class="progress-bar bg-{{ $data['utilization_percentage'] > 100 ? 'danger' : ($data['utilization_percentage'] > 80 ? 'warning' : ($data['utilization_percentage'] > 50 ? 'info' : 'success')) }}" 
                                                             style="width: {{ min($data['utilization_percentage'], 100) }}%">
                                                        </div>
                                                    </div>
                                                    <span class="fw-semibold text-sm">{{ number_format($data['utilization_percentage'], 1) }}%</span>
                                                </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse{{ $index }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}" aria-labelledby="heading{{ $index }}" data-bs-parent="#utilizationAccordion">
                                        <div class="accordion-body">
                                                @if($data['allocations']->count() > 0)
                                                <div class="table-responsive">
                                                    <table class="table table-hover mb-0">
                                                        <thead class="bg-light">
                                                            <tr>
                                                                <th class="fw-semibold">Project Name</th>
                                                                <th class="fw-semibold">Start Date</th>
                                                                <th class="fw-semibold">End Date</th>
                                                                <th class="fw-semibold text-center">Allocated Hours</th>
                                                                <th class="fw-semibold text-center">Total Cost</th>
                                                                <th class="fw-semibold text-center">Actions</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($data['allocations'] as $allocation)
                                                            <tr>
                                                                <td class="fw-medium">
                                                                    <a href="{{ route('projects.show', $allocation->project_id) }}" class="text-decoration-none">
                                                                        {{ $allocation->project->name ?? 'N/A' }}
                                                                    </a>
                                                                </td>
                                                                <td>{{ $allocation->start_date ? \Carbon\Carbon::parse($allocation->start_date)->format('M d, Y') : 'N/A' }}</td>
                                                                <td>{{ $allocation->end_date ? \Carbon\Carbon::parse($allocation->end_date)->format('M d, Y') : 'N/A' }}</td>
                                                                <td class="text-center">{{ number_format($allocation->allocated_hours, 1) }} hrs</td>
                                                                <td class="text-center">{{ App\Helpers\CurrencyHelper::format($allocation->total_cost ?? 0) }}</td>
                                                                <td class="text-center">
                                                                    @if(auth()->user()->hasRole('Resource Manager'))
                                                                        <a href="{{ route('projects.edit', $allocation->project_id) }}" class="btn btn-sm btn-primary">
                                                                            <iconify-icon icon="mdi:account-switch"></iconify-icon>
                                                                            Reassign
                                                                        </a>
                                                @else
                                                                        <a href="{{ route('projects.show', $allocation->project_id) }}" class="btn btn-sm btn-outline-primary">
                                                                            <iconify-icon icon="mdi:eye"></iconify-icon>
                                                                            View
                                                                        </a>
                                                @endif
                                            </td>
                                        </tr>
                                                            @endforeach
                                    </tbody>
                                </table>
                            </div>
                                            @else
                                                <div class="text-center py-24 text-muted">
                                                    <p class="mb-0">No project allocations found for this resource</p>
                        </div>
                                            @endif
                    </div>
                </div>
            </div>
                                @empty
                                <div class="text-center py-24 text-muted">
                                    <p class="mb-0">No resource data found</p>
                                </div>
                                @endforelse
                            </div>
                            
                            {{-- Pagination --}}
                            @if(isset($utilizationData) && count($utilizationData) > 0)
                            <div class="card-footer bg-light border-top">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="text-muted">
                                        Showing <span id="utilizationShowingFrom">1</span> to <span id="utilizationShowingTo">{{ min(10, count($utilizationData)) }}</span> of <span id="utilizationTotal">{{ count($utilizationData) }}</span> resources
                                    </div>
                                    <nav>
                                        <ul class="pagination pagination-sm mb-0" id="utilizationPagination">
                                            {{-- Pagination will be generated by JavaScript --}}
                                        </ul>
                                    </nav>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @include('dashboard.partials.metric-modal')

@if(auth()->user()->hasRole('Resource Manager') || auth()->user()->hasRole('Project Manager Head'))
<!-- Heatmap Detailed Modal -->
<div class="modal fade" id="heatmapModal" tabindex="-1" aria-labelledby="heatmapModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content radius-16 border-0 shadow-lg">
            <div class="modal-header p-20 border-bottom d-flex justify-content-between align-items-center bg-white radius-top-16">
                <h6 class="modal-title fw-bold text-dark mb-0" id="heatmapModalLabel">Detailed Resource Heatmap</h6>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" id="heatmapModalBody">
                <div class="d-flex justify-content-center align-items-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const heatmapModal = document.getElementById('heatmapModal');
    if (heatmapModal) {
        heatmapModal.addEventListener('show.bs.modal', function() {
            loadHeatmap();
        });

        // Use delegation for form submission
        document.getElementById('heatmapModalBody').addEventListener('submit', function(e) {
            if (e.target.tagName === 'FORM') {
                e.preventDefault();
                const formData = new FormData(e.target);
                const params = new URLSearchParams(formData).toString();
                loadHeatmap(params);
            }
        });

        function loadHeatmap(params = '') {
            const modalBody = document.getElementById('heatmapModalBody');
            const url = '{{ route("analytics.resource-heatmap") }}' + (params ? '?' + params : '');
            
            modalBody.innerHTML = `
                <div class="d-flex justify-content-center align-items-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;
            
            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                modalBody.innerHTML = html;
                if (window.iconify) {
                    window.iconify.scan();
                }
            })
            .catch(error => {
                modalBody.innerHTML = '<div class="alert alert-danger m-3">Error loading heatmap data. Please try again.</div>';
            });
        }
    }
});
</script>
@endif
@endsection

@push('scripts')
@if(auth()->check() && (auth()->user()->company_id || auth()->user()->hasRole('super-admin')))
<script>
const APP_URL = @json(config('app.url'));
document.addEventListener("DOMContentLoaded", function() {
 
    // Create mini charts for Executive Reports cards (Dashboard style)
    function createMiniChart(chartId, value, color) {
        // Ensure value is a number, default to 0 if null/undefined
        var chartValue = (value == null || value === undefined || isNaN(value)) ? 0 : parseFloat(value);
        var options = {
            series: [chartValue],
            chart: {
                type: 'area',
                width: 80,
                height: 40,
                sparkline: { enabled: true },
                toolbar: { show: false }
            },
            stroke: { curve: 'smooth', width: 2, colors: [color] },
            fill: { type: 'gradient', gradient: { shade: 'light', type: 'vertical', shadeIntensity: 0.5, gradientToColors: [color], inverseColors: false, opacityFrom: 0.8, opacityTo: 0.2 } },
            colors: [color],
            tooltip: { fixed: { enabled: false }, x: { show: false } }
        };
        var chart = new ApexCharts(document.querySelector(chartId), options);
        chart.render();
    }
    
    // Create mini charts for Team/Staff dashboard cards
    @if(auth()->check() && (auth()->user()->hasRole('Team') || auth()->user()->hasRole('staff')))
    if (document.querySelector("#total-tasks-mini-chart")) {
        createMiniChart("#total-tasks-mini-chart", {{ $totalAssignedTasks ?? 0 }}, "#487FFF");
    }
    if (document.querySelector("#pending-tasks-mini-chart")) {
        createMiniChart("#pending-tasks-mini-chart", {{ $pendingTasks ?? 0 }}, "#FF9F29");
    }
    if (document.querySelector("#ongoing-tasks-mini-chart")) {
        createMiniChart("#ongoing-tasks-mini-chart", {{ $ongoingTasks ?? 0 }}, "#17A2B8");
    }
    if (document.querySelector("#completed-tasks-mini-chart")) {
        createMiniChart("#completed-tasks-mini-chart", {{ $completedTasks ?? 0 }}, "#45B369");
    }
    if (document.querySelector("#delayed-tasks-mini-chart")) {
        createMiniChart("#delayed-tasks-mini-chart", {{ $totalDelayedTasks ?? 0 }}, "#EF4A00");
    }
    @endif
    
    // Create mini charts for super-admin dashboard cards
    @if(auth()->check() && auth()->user()->hasRole('super-admin'))
    if (document.querySelector("#total-clients-mini-chart")) {
        createMiniChart("#total-clients-mini-chart", {{ $totalClients ?? 0 }}, "#487FFF");
    }
    if (document.querySelector("#active-clients-mini-chart")) {
        createMiniChart("#active-clients-mini-chart", {{ $activeClients ?? 0 }}, "#45B369");
    }
    if (document.querySelector("#inactive-clients-mini-chart")) {
        createMiniChart("#inactive-clients-mini-chart", {{ $inactiveClients ?? 0 }}, "#6c757d");
    }
    if (document.querySelector("#total-users-mini-chart")) {
        createMiniChart("#total-users-mini-chart", {{ $totalUsers ?? 0 }}, "#17A2B8");
    }
    @endif
    
    // Create mini charts for dashboard-style cards
    if (document.querySelector("#total-projects-mini-chart")) {
        createMiniChart("#total-projects-mini-chart", {{ $totalProjects ?? 0 }}, "#487FFF");
    }
    if (document.querySelector("#active-projects-mini-chart")) {
        createMiniChart("#active-projects-mini-chart", {{ $activeProjects ?? 0 }}, "#45B369");
    }
    if (document.querySelector("#completed-projects-mini-chart")) {
        createMiniChart("#completed-projects-mini-chart", {{ $completedProjects ?? 0 }}, "#FF9F29");
    }
    if (document.querySelector("#total-resources-mini-chart")) {
        createMiniChart("#total-resources-mini-chart", {{ $totalResources ?? 0 }}, "#9C27B0");
    }
    if (document.querySelector("#total-budget-mini-chart")) {
        createMiniChart("#total-budget-mini-chart", {{ ($totalBudget ?? 0) / 1000 }}, "#E91E63");
    }
    if (document.querySelector("#completion-rate-mini-chart")) {
        var totalProjects = {{ $totalProjects ?? 0 }};
        var completedProjects = {{ $completedProjects ?? 0 }};
        var completionRate = totalProjects > 0 ? (completedProjects / totalProjects) * 100 : 0;
        createMiniChart("#completion-rate-mini-chart", completionRate, "#00BCD4");
    }
});
</script>
@endif

@if(isset($chartData) && !empty($chartData))
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Store original performance data for filtering
    var originalPerformanceData = {!! json_encode($performanceData ?? []) !!};
    var originalChartData = {
        names: {!! json_encode($chartData['names'] ?? []) !!},
        budget: {!! json_encode($chartData['budget'] ?? []) !!},
        cost: {!! json_encode($chartData['cost'] ?? []) !!},
        hours: {!! json_encode($chartData['hours'] ?? []) !!},
        variance: {!! json_encode($chartData['variance'] ?? []) !!}
    };
    
    var performanceChart = null;
    
    // Function to filter performance data by status
    function filterPerformanceData(filterType) {
        if (!originalPerformanceData || originalPerformanceData.length === 0) {
            return {
                names: [],
                budget: [],
                cost: [],
                hours: [],
                variance: []
            };
        }
        
        var filtered = originalPerformanceData;
        
        if (filterType === 'active') {
            filtered = originalPerformanceData.filter(function(item) {
                return item.status === 'in_progress' || item.status === 'active';
            });
        } else if (filterType === 'completed') {
            filtered = originalPerformanceData.filter(function(item) {
                return item.status === 'completed';
            });
        }
        // If filterType is 'all', use all data (no filtering)
        
        // Build chart data from filtered results
        var names = [];
        var budget = [];
        var cost = [];
        var hours = [];
        var variance = [];
        
        filtered.forEach(function(data) {
            names.push(data.name);
            budget.push(parseFloat(data.budget) || 0);
            cost.push(parseFloat(data.total_cost) || 0);
            hours.push(parseFloat(data.allocated_hours) || 0);
            var varValue = data.budget > 0 ? ((data.total_cost - data.budget) / data.budget) * 100 : 0;
            variance.push(Math.round(varValue * 100) / 100);
        });
        
        return {
            names: names,
            budget: budget,
            cost: cost,
            hours: hours,
            variance: variance
        };
    }
    
    // Function to update chart with filtered data
    function updatePerformanceChart(filterType) {
        var filteredData = filterPerformanceData(filterType);
        
        if (performanceChart && filteredData.names.length > 0) {
            performanceChart.updateOptions({
                series: [
                    { name: "Budget", type: "column", data: filteredData.budget },
                    { name: "Total Cost", type: "column", data: filteredData.cost },
                    { name: "Allocated Hours", type: "line", data: filteredData.hours },
                    { name: "Variance %", type: "line", data: filteredData.variance }
                ],
                xaxis: {
                    categories: filteredData.names
                }
            });
        } else if (performanceChart) {
            // If no data after filtering, show empty chart
            performanceChart.updateOptions({
                series: [
                    { name: "Budget", type: "column", data: [] },
                    { name: "Total Cost", type: "column", data: [] },
                    { name: "Allocated Hours", type: "line", data: [] },
                    { name: "Variance %", type: "line", data: [] }
                ],
                xaxis: {
                    categories: []
                }
            });
        }
    }
    
    // Combined Project Performance Chart
    var options = {
        series: [
            {
                name: "Budget",
                type: "column",
                data: {!! json_encode($chartData['budget'] ?? []) !!}
            },
            {
                name: "Total Cost",
                type: "column",
                data: {!! json_encode($chartData['cost'] ?? []) !!}
            },
            {
                name: "Allocated Hours",
                type: "line",
                data: {!! json_encode($chartData['hours'] ?? []) !!}
            },
            {
                name: "Variance %",
                type: "line",
                data: {!! json_encode($chartData['variance'] ?? []) !!}
            }
        ],
        chart: {
            height: 400,
            type: "line",
            toolbar: { show: true },
            zoom: { enabled: true },
            stacked: false
        },
        colors: ["#487FFF", "#FF9F29", "#45B369", "#EF4A00"],
        stroke: {
            width: [0, 0, 3, 3],
            curve: ['straight', 'straight', 'smooth', 'smooth']
        },
        fill: {
            opacity: [1, 1, 1, 1],
            type: ['solid', 'solid', 'solid', 'solid']
        },
        plotOptions: {
            bar: {
                columnWidth: "50%",
                borderRadius: 4
            }
        },
        dataLabels: {
            enabled: true,
            enabledOnSeries: [2, 3],
            formatter: function(val, opts) {
                if (val == null || val === undefined) return "";
                if (opts.seriesIndex === 2) {
                    return (val || 0).toLocaleString() + " hrs";
                } else if (opts.seriesIndex === 3) {
                    return (val || 0).toFixed(1) + "%";
                }
                return "";
            }
        },
        xaxis: {
            categories: {!! json_encode($chartData['names'] ?? []) !!},
            title: {
                text: "Projects"
            }
        },
        yaxis: [
            {
                title: {
                    text: "Amount ({{ App\Helpers\CurrencyHelper::symbol() }})"
                },
                labels: {
                    formatter: function(val) {
                        if (val == null || val === undefined) return "{{ App\Helpers\CurrencyHelper::symbol() }}0";
                        return "{{ App\Helpers\CurrencyHelper::symbol() }}" + (val || 0).toLocaleString();
                    }
                }
            },
            {
                opposite: true,
                title: {
                    text: "Hours / Variance (%)"
                },
                labels: {
                    formatter: function(val) {
                        if (val == null || val === undefined) return "0";
                        return (val || 0).toLocaleString();
                    }
                }
            }
        ],
        tooltip: {
            shared: true,
            intersect: false,
            y: {
                formatter: function(val, opts) {
                    if (val == null || val === undefined) val = 0;
                    if (opts.seriesIndex === 0 || opts.seriesIndex === 1) {
                        return "{{ App\Helpers\CurrencyHelper::symbol() }}" + (val || 0).toLocaleString();
                    } else if (opts.seriesIndex === 2) {
                        return (val || 0).toLocaleString() + " hours";
                    } else if (opts.seriesIndex === 3) {
                        return (val || 0).toFixed(1) + "%";
                    }
                    return val || 0;
                }
            }
        },
        legend: {
            position: "top",
            horizontalAlign: "center"
        }
    };
    
    performanceChart = new ApexCharts(document.querySelector("#projectPerformanceChart"), options);
    performanceChart.render();
    
    // Add event listener for Project Performance filter
    var performanceFilter = document.getElementById("projectPerformanceFilter");
    if (performanceFilter) {
        performanceFilter.addEventListener("change", function() {
            updatePerformanceChart(this.value);
        });
    }
});
</script>
@endif

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Project Overview Donut Chart
    var totalProjects = {{ $totalProjects ?? 0 }};
    var activeProjects = {{ $activeProjects ?? 0 }};
    var completedProjects = {{ $completedProjects ?? 0 }};
    
    // Only show chart if there are projects
    if (totalProjects > 0 || activeProjects > 0 || completedProjects > 0) {
        var projectOverviewOptions = {
            series: [totalProjects, activeProjects, completedProjects],
            chart: {
                type: 'donut',
                width: '100%',
                height: 250
            },
            labels: ['Total Projects', 'Active Projects', 'Completed Projects'],
            colors: ['#487FFF', '#17A2B8', '#45B369'],
            legend: {
                show: false
            },
            dataLabels: {
                enabled: true,
                formatter: function(val, opts) {
                    return opts.w.globals.series[opts.seriesIndex];
                }
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            name: {
                                show: true,
                                fontSize: '14px',
                                fontWeight: 600,
                                color: '#6c757d'
                            },
                            value: {
                                show: true,
                                fontSize: '20px',
                                fontWeight: 700,
                                color: '#212529',
                                formatter: function(val) {
                                    return val;
                                }
                            },
                            total: {
                                show: true,
                                label: 'Total',
                                fontSize: '14px',
                                fontWeight: 600,
                                color: '#6c757d',
                                formatter: function(w) {
                                    return totalProjects;
                                }
                            }
                        }
                    }
                }
            },
            tooltip: {
                y: {
                    formatter: function(val) {
                        return val + " projects";
                    }
                }
            }
        };
        
        var projectOverviewChart = new ApexCharts(document.querySelector("#projectOverviewChart"), projectOverviewOptions);
        projectOverviewChart.render();
        
        // Store original values for filtering
        var originalTotalProjects = totalProjects;
        var originalActiveProjects = activeProjects;
        var originalCompletedProjects = completedProjects;
        
        // Add event listener for Project Overview filter
        var overviewFilter = document.getElementById("projectOverviewFilter");
        if (overviewFilter) {
            overviewFilter.addEventListener("change", function() {
                // For date filtering, we would need to make an AJAX call to get filtered data
                // For now, we'll show a message or keep the same data
                // You can implement AJAX filtering here if needed
                var filterValue = this.value;
                
                // If you want to implement date filtering, you would need to:
                // 1. Make an AJAX call to the server with the filter value
                // 2. Get filtered project counts
                // 3. Update the chart with new data
                
                // For now, we'll just log the filter change
                console.log("Project Overview filter changed to:", filterValue);
                
                // If you have date filtering implemented on server side, uncomment below:
                /*
                fetch('${APP_URL}/dashboard/filter-overview?period=' + filterValue)
                    .then(response => response.json())
                    .then(data => {
                        projectOverviewChart.updateSeries([data.total, data.active, data.completed]);
                    });
                */
            });
        }
    }
});

// Interactive Dashboard - Clickable Metrics
document.addEventListener('DOMContentLoaded', function() {
    const metricCards = document.querySelectorAll('.clickable-metric-card');
    const modalElement = document.getElementById('metricDetailModal');
    const modal = new bootstrap.Modal(modalElement);
    const modalTitle = document.getElementById('metricDetailModalLabel');
    const modalContent = document.getElementById('metricDetailContent');

    // Keep track of current metric for AJAX pagination
    let currentMetric = null;
    let currentMetricType = null;
    let currentMetricBaseUrl = null;

    // Metric title mapping
    const metricTitles = {
        'projects': {
            'all': 'All Projects',
            'active': 'Active Projects',
            'completed': 'Completed Projects'
        },
        'clients': {
            'all': 'All Clients',
            'active': 'Active Clients',
            'inactive': 'Inactive Clients'
        },
        'users': {
            'all': 'All Users'
        },
        'resources': {
            'all': 'All Resources',
            'pm-assigned': 'Assigned Resources'
        },
        'tasks': {
            'all': 'All Tasks',
            'pending': 'Pending Tasks',
            'ongoing': 'Ongoing Tasks',
            'completed': 'Completed Tasks',
            'delayed': 'Delayed Tasks'
        },
        'budget': {
            'all': 'Budget Breakdown'
        }
    };
    
    metricCards.forEach(card => {
        card.addEventListener('click', function() {
            const metric = this.dataset.metric;
            const type = this.dataset.type;
            
            // Set modal title
            const title = metricTitles[metric]?.[type] || 'Metric Details';
            modalTitle.textContent = title;
            
            // Show loading state
            modalContent.innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted">Loading data...</p>
                </div>
            `;
            
            // Determine base API URL (without page parameter)
            let apiUrl = '';
            if (metric === 'projects') {
                apiUrl = '{{ route("dashboard.api.projects") }}?type=' + type;
            } else if (metric === 'clients') {
                apiUrl = '{{ route("dashboard.api.clients") }}?type=' + type;
            } else if (metric === 'users') {
                apiUrl = '{{ route("dashboard.api.users") }}';
            } else if (metric === 'resources') {
                if (type === 'pm-assigned') {
                    apiUrl = '{{ route("dashboard.api.resources") }}?pm_assigned=1';
                } else {
                    apiUrl = '{{ route("dashboard.api.resources") }}';
                }
            } else if (metric === 'tasks') {
                if (type === 'delayed') {
                    apiUrl = '{{ route("dashboard.api.tasks") }}?type=delayed';
                } else {
                    apiUrl = '{{ route("dashboard.api.tasks") }}?type=' + type;
                }
            } else if (metric === 'budget') {
                apiUrl = '{{ route("dashboard.api.budget") }}';
            }

            if (!apiUrl) {
                return;
            }

            // Save current context for AJAX pagination
            currentMetric = metric;
            currentMetricType = type;
            currentMetricBaseUrl = apiUrl;

            // Show modal
            modal.show();

            // Load first page
            fetchMetricPage(1);
        });
    });

    function fetchMetricPage(page) {
        if (!currentMetricBaseUrl) return;

        // Show loading state
        modalContent.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 text-muted">Loading data...</p>
            </div>
        `;

        let url = currentMetricBaseUrl;
        url += currentMetricBaseUrl.includes('?') ? '&' : '?';
        url += 'page=' + page;

        fetch(url)
            .then(response => response.json())
            .then(data => {
                renderMetricData(currentMetric, currentMetricType, data);
                setupMetricPagination(data);
            })
            .catch(error => {
                console.error('Error:', error);
                modalContent.innerHTML = `
                    <div class="alert alert-danger">
                        <strong>Error loading data:</strong> ${error.message}
                    </div>
                `;
            });
    }
    
    function renderMetricData(metric, type, data) {
        let html = '';
        const items = data.data || [];
        const hasPagination = typeof data.current_page !== 'undefined';
        const pagination = hasPagination ? {
            current_page: data.current_page,
            last_page: data.last_page,
            from: data.from,
            to: data.to,
            total: data.total,
            per_page: data.per_page
        } : null;

        if (metric === 'projects') {
            html = renderProjectsTable(items, pagination);
        } else if (metric === 'clients') {
            html = renderClientsTable(items, pagination);
        } else if (metric === 'users') {
            html = renderUsersTable(items, pagination);
        } else if (metric === 'resources') {
            html = renderResourcesTable(items, pagination);
        } else if (metric === 'tasks') {
            // Tasks endpoint is now paginated as well
            html = renderTasksTable(items, pagination);
        } else if (metric === 'budget') {
            // Budget endpoint is now paginated as well
            html = renderBudgetTable(items, pagination);
        }
        
        modalContent.innerHTML = html;
    }
    
    function renderProjectsTable(projects, pagination = null) {
        if (projects.length === 0) {
            return '<p class="text-center text-muted py-4">No projects found</p>';
        }
        
        let html = '<div class="table-responsive"><table class="table table-hover mb-0"><thead><tr>';
        html += '<th>Project Name</th><th>Status</th><th>Budget</th><th>Start Date</th><th>End Date</th><th>Actions</th>';
        html += '</tr></thead><tbody>';
        
        projects.forEach(project => {
            const statusBadge = project.status === 'completed' ? 'success' : 
                              (project.status === 'in_progress' ? 'info' : 'secondary');
            html += `<tr>
                <td><strong>${escapeHtml(project.name)}</strong></td>
                <td><span class="badge bg-${statusBadge}">${escapeHtml(project.status || 'N/A')}</span></td>
                <td>${formatCurrency(project.budget || 0)}</td>
                <td>${formatDate(project.start_date)}</td>
                <td>${formatDate(project.end_date)}</td>
                <td><a href="${APP_URL}/dashboard/projects/${project.id}" class="btn btn-sm btn-primary">View</a></td>
            </tr>`;
        });
        
        html += '</tbody></table></div>';
        
        if (pagination && pagination.total > pagination.per_page) {
            html += renderMetricPaginationFooter(pagination);
        }

        return html;
    }
    
    function renderClientsTable(clients, pagination = null) {
        if (clients.length === 0) {
            return '<p class="text-center text-muted py-4">No clients found</p>';
        }
        
        let html = '<div class="table-responsive"><table class="table table-hover mb-0"><thead><tr>';
        html += '<th>Name</th><th>Email</th><th>Company</th><th>Status</th><th>Actions</th>';
        html += '</tr></thead><tbody>';
        
        clients.forEach(client => {
            const statusBadge = client.is_active ? 'success' : 'secondary';
            html += `<tr>
                <td><strong>${escapeHtml(client.name)}</strong></td>
                <td>${escapeHtml(client.email)}</td>
                <td>${escapeHtml(client.company?.name || 'N/A')}</td>
                <td><span class="badge bg-${statusBadge}">${client.is_active ? 'Active' : 'Inactive'}</span></td>
                <td><a href="${APP_URL}/dashboard/clients/${client.id}/edit" class="btn btn-sm btn-primary">View</a></td>
            </tr>`;
        });
        
        html += '</tbody></table></div>';

        if (pagination && pagination.total > pagination.per_page) {
            html += renderMetricPaginationFooter(pagination);
        }

        return html;
    }
    
    function renderUsersTable(users, pagination = null) {
        if (users.length === 0) {
            return '<p class="text-center text-muted py-4">No users found</p>';
        }
        
        let html = '<div class="table-responsive"><table class="table table-hover mb-0"><thead><tr>';
        html += '<th>Name</th><th>Email</th><th>Company</th><th>Roles</th><th>Status</th>';
        html += '</tr></thead><tbody>';
        
        users.forEach(user => {
            const roles = user.roles?.map(r => r.name).join(', ') || 'N/A';
            const statusBadge = user.is_active ? 'success' : 'secondary';
            html += `<tr>
                <td><strong>${escapeHtml(user.name)}</strong></td>
                <td>${escapeHtml(user.email)}</td>
                <td>${escapeHtml(user.company?.name || 'N/A')}</td>
                <td>${escapeHtml(roles)}</td>
                <td><span class="badge bg-${statusBadge}">${user.is_active ? 'Active' : 'Inactive'}</span></td>
            </tr>`;
        });
        
        html += '</tbody></table></div>';

        if (pagination && pagination.total > pagination.per_page) {
            html += renderMetricPaginationFooter(pagination);
        }

        return html;
    }
    
    function renderResourcesTable(resources, pagination = null) {
        if (resources.length === 0) {
            return '<p class="text-center text-muted py-4">No resources found</p>';
        }
        
        let html = '<div class="table-responsive"><table class="table table-hover mb-0"><thead><tr>';
        html += '<th>Name</th><th>Email</th><th>Company</th><th>Allocations</th><th>Actions</th>';
        html += '</tr></thead><tbody>';
        
        resources.forEach(resource => {
            const allocationCount = resource.resource_allocations?.length || 0;
            html += `<tr>
                <td><strong>${escapeHtml(resource.name)}</strong></td>
                <td>${escapeHtml(resource.email)}</td>
                <td>${escapeHtml(resource.company?.name || 'N/A')}</td>
                <td><span class="badge bg-info">${allocationCount} allocation(s)</span></td>
                <td><a href="${APP_URL}/dashboard/staff/${resource.id}" class="btn btn-sm btn-primary">View</a></td>
            </tr>`;
        });
        
        html += '</tbody></table></div>';

        if (pagination && pagination.total > pagination.per_page) {
            html += renderMetricPaginationFooter(pagination);
        }

        return html;
    }
    
    function renderTasksTable(tasks, pagination = null) {
        if (tasks.length === 0) {
            return '<p class="text-center text-muted py-4">No tasks found</p>';
        }
        
        let html = '<div class="table-responsive"><table class="table table-hover mb-0"><thead><tr>';
        html += '<th>Task Name</th><th>Project</th><th>Status</th><th>Due Date</th><th>Estimated Hours</th><th>Actions</th>';
        html += '</tr></thead><tbody>';
        
        tasks.forEach(task => {
            const statusBadge = task.status === 'completed' ? 'success' : 
                              (task.status === 'in_progress' || task.status === 'in-progress' ? 'info' : 'warning');
            
            // Check if task is delayed
            const isDelayed = task.end_date && new Date(task.end_date) < new Date() && task.status !== 'completed';
            const rowClass = isDelayed ? 'table-danger' : '';
            
            html += `<tr class="${rowClass}">
                <td>
                    <strong>${escapeHtml(task.task_name)}</strong>
                    ${isDelayed ? ' <span class="badge bg-danger" style="font-size: 10px; padding: 2px 6px;">Overdue</span>' : ''}
                </td>
                <td>${escapeHtml(task.project_name)}</td>
                <td><span class="badge bg-${statusBadge}">${escapeHtml(task.status || 'pending')}</span></td>
                <td>${formatDate(task.end_date || task.due_date)} ${isDelayed ? '<iconify-icon icon="mdi:alert-circle" class="text-danger ms-1"></iconify-icon>' : ''}</td>
                <td>${task.estimated_hours || 'N/A'}</td>
                <td><a href="${APP_URL}/projects/${task.project_id}/task/${task.task_index}" class="btn btn-sm btn-primary">View Details</a></td>
            </tr>`;
        });
        
        html += '</tbody></table></div>';

        if (pagination && pagination.total > pagination.per_page) {
            html += renderMetricPaginationFooter(pagination);
        }

        return html;
    }
    
    function renderBudgetTable(projects, pagination = null) {
        if (projects.length === 0) {
            return '<p class="text-center text-muted py-4">No budget data found</p>';
        }
        
        const totalBudget = projects.reduce((sum, p) => sum + (parseFloat(p.budget) || 0), 0);
        
        let html = `<div class="mb-4">
            <h6>Total Budget: <strong>${formatCurrency(totalBudget)}</strong></h6>
        </div>`;
        html += '<div class="table-responsive"><table class="table table-hover mb-0"><thead><tr>';
        html += '<th>Project Name</th><th>Status</th><th>Budget</th><th>Percentage</th><th>Start Date</th><th>End Date</th>';
        html += '</tr></thead><tbody>';
        
        projects.forEach(project => {
            const percentage = totalBudget > 0 ? ((parseFloat(project.budget) || 0) / totalBudget * 100).toFixed(1) : 0;
            const statusBadge = project.status === 'completed' ? 'success' : 
                              (project.status === 'in_progress' ? 'info' : 'secondary');
            html += `<tr>
                <td><strong>${escapeHtml(project.name)}</strong></td>
                <td><span class="badge bg-${statusBadge}">${escapeHtml(project.status || 'N/A')}</span></td>
                <td>${formatCurrency(project.budget || 0)}</td>
                <td>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar" role="progressbar" style="width: ${percentage}%">${percentage}%</div>
                    </div>
                </td>
                <td>${formatDate(project.start_date)}</td>
                <td>${formatDate(project.end_date)}</td>
            </tr>`;
        });
        
        html += '</tbody></table></div>';

        if (pagination && pagination.total > pagination.per_page) {
            html += renderMetricPaginationFooter(pagination);
        }

        return html;
    }

    function renderMetricPaginationFooter(pagination) {
        const from = pagination.from || 0;
        const to = pagination.to || 0;
        const total = pagination.total || 0;
        return `
            <div class="d-flex align-items-center justify-content-between mt-3">
                <div class="text-muted">
                    Showing ${from} to ${to} of ${total} entries
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="metricPagination"></ul>
                </nav>
            </div>
        `;
    }

    function setupMetricPagination(data) {
        if (typeof data.current_page === 'undefined') {
            return;
        }

        const currentPage = data.current_page;
        const lastPage = data.last_page;
        const paginationEl = document.getElementById('metricPagination');
        if (!paginationEl) return;

        paginationEl.innerHTML = '';

        // Previous
        const prevLi = document.createElement('li');
        prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `<a class="page-link" href="#">Previous</a>`;
        prevLi.addEventListener('click', function(e) {
            e.preventDefault();
            if (currentPage > 1) {
                fetchMetricPage(currentPage - 1);
            }
        });
        paginationEl.appendChild(prevLi);

        const maxVisiblePages = 5;
        let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
        let endPage = Math.min(lastPage, startPage + maxVisiblePages - 1);

        if (endPage - startPage < maxVisiblePages - 1) {
            startPage = Math.max(1, endPage - maxVisiblePages + 1);
        }

        if (startPage > 1) {
            const firstLi = document.createElement('li');
            firstLi.className = 'page-item';
            firstLi.innerHTML = `<a class="page-link" href="#">1</a>`;
            firstLi.addEventListener('click', function(e) {
                e.preventDefault();
                fetchMetricPage(1);
            });
            paginationEl.appendChild(firstLi);

            if (startPage > 2) {
                const ellipsisLi = document.createElement('li');
                ellipsisLi.className = 'page-item disabled';
                ellipsisLi.innerHTML = `<span class="page-link">...</span>`;
                paginationEl.appendChild(ellipsisLi);
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            const li = document.createElement('li');
            li.className = `page-item ${i === currentPage ? 'active' : ''}`;
            li.innerHTML = `<a class="page-link" href="#">${i}</a>`;
            li.addEventListener('click', function(e) {
                e.preventDefault();
                if (i !== currentPage) {
                    fetchMetricPage(i);
                }
            });
            paginationEl.appendChild(li);
        }

        if (endPage < lastPage) {
            if (endPage < lastPage - 1) {
                const ellipsisLi = document.createElement('li');
                ellipsisLi.className = 'page-item disabled';
                ellipsisLi.innerHTML = `<span class="page-link">...</span>`;
                paginationEl.appendChild(ellipsisLi);
            }

            const lastLi = document.createElement('li');
            lastLi.className = 'page-item';
            lastLi.innerHTML = `<a class="page-link" href="#">${lastPage}</a>`;
            lastLi.addEventListener('click', function(e) {
                e.preventDefault();
                fetchMetricPage(lastPage);
            });
            paginationEl.appendChild(lastLi);
        }

        // Next
        const nextLi = document.createElement('li');
        nextLi.className = `page-item ${currentPage === lastPage ? 'disabled' : ''}`;
        nextLi.innerHTML = `<a class="page-link" href="#">Next</a>`;
        nextLi.addEventListener('click', function(e) {
            e.preventDefault();
            if (currentPage < lastPage) {
                fetchMetricPage(currentPage + 1);
            }
        });
        paginationEl.appendChild(nextLi);
    }
    
    // Helper functions
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatCurrency(amount) {
        return '{{ App\Helpers\CurrencyHelper::symbol() }}' + parseFloat(amount || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }
    
    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    }
});

// Utilization Matrix Pagination
document.addEventListener('DOMContentLoaded', function() {
    const itemsPerPage = 10;
    const resourceItems = document.querySelectorAll('.utilization-resource-item');
    const totalItems = resourceItems.length;
    
    if (totalItems === 0) return;
    
    let currentPage = 1;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    
    function showPage(page) {
        const start = (page - 1) * itemsPerPage;
        const end = start + itemsPerPage;
        
        resourceItems.forEach((item, index) => {
            if (index >= start && index < end) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
                // Close accordion when hiding
                const collapse = item.querySelector('.accordion-collapse');
                if (collapse && collapse.classList.contains('show')) {
                    const button = item.querySelector('.accordion-button');
                    if (button) {
                        button.classList.add('collapsed');
                        collapse.classList.remove('show');
                    }
                }
            }
        });
        
        // Update showing text
        const showingFrom = document.getElementById('utilizationShowingFrom');
        const showingTo = document.getElementById('utilizationShowingTo');
        const total = document.getElementById('utilizationTotal');
        
        if (showingFrom) showingFrom.textContent = totalItems > 0 ? start + 1 : 0;
        if (showingTo) showingTo.textContent = Math.min(end, totalItems);
        if (total) total.textContent = totalItems;
        
        // Update pagination
        updatePagination(page, totalPages);
    }
    
    function updatePagination(page, totalPages) {
        const pagination = document.getElementById('utilizationPagination');
        if (!pagination) return;
        
        pagination.innerHTML = '';
        
        // Previous button
        const prevLi = document.createElement('li');
        prevLi.className = `page-item ${page === 1 ? 'disabled' : ''}`;
        prevLi.innerHTML = `<a class="page-link" href="#" data-page="${page - 1}">Previous</a>`;
        prevLi.addEventListener('click', (e) => {
            e.preventDefault();
            if (page > 1) {
                currentPage = page - 1;
                showPage(currentPage);
            }
        });
        pagination.appendChild(prevLi);
        
        // Page numbers
        const maxVisiblePages = 5;
        let startPage = Math.max(1, page - Math.floor(maxVisiblePages / 2));
        let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
        
        if (endPage - startPage < maxVisiblePages - 1) {
            startPage = Math.max(1, endPage - maxVisiblePages + 1);
        }
        
        if (startPage > 1) {
            const firstLi = document.createElement('li');
            firstLi.className = 'page-item';
            firstLi.innerHTML = `<a class="page-link" href="#" data-page="1">1</a>`;
            firstLi.addEventListener('click', (e) => {
                e.preventDefault();
                currentPage = 1;
                showPage(currentPage);
            });
            pagination.appendChild(firstLi);
            
            if (startPage > 2) {
                const ellipsisLi = document.createElement('li');
                ellipsisLi.className = 'page-item disabled';
                ellipsisLi.innerHTML = `<span class="page-link">...</span>`;
                pagination.appendChild(ellipsisLi);
            }
        }
        
        for (let i = startPage; i <= endPage; i++) {
            const li = document.createElement('li');
            li.className = `page-item ${i === page ? 'active' : ''}`;
            li.innerHTML = `<a class="page-link" href="#" data-page="${i}">${i}</a>`;
            li.addEventListener('click', (e) => {
                e.preventDefault();
                currentPage = i;
                showPage(currentPage);
            });
            pagination.appendChild(li);
        }
        
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                const ellipsisLi = document.createElement('li');
                ellipsisLi.className = 'page-item disabled';
                ellipsisLi.innerHTML = `<span class="page-link">...</span>`;
                pagination.appendChild(ellipsisLi);
            }
            
            const lastLi = document.createElement('li');
            lastLi.className = 'page-item';
            lastLi.innerHTML = `<a class="page-link" href="#" data-page="${totalPages}">${totalPages}</a>`;
            lastLi.addEventListener('click', (e) => {
                e.preventDefault();
                currentPage = totalPages;
                showPage(currentPage);
            });
            pagination.appendChild(lastLi);
        }
        
        // Next button
        const nextLi = document.createElement('li');
        nextLi.className = `page-item ${page === totalPages ? 'disabled' : ''}`;
        nextLi.innerHTML = `<a class="page-link" href="#" data-page="${page + 1}">Next</a>`;
        nextLi.addEventListener('click', (e) => {
            e.preventDefault();
            if (page < totalPages) {
                currentPage = page + 1;
                showPage(currentPage);
            }
        });
        pagination.appendChild(nextLi);
    }
    
    // Initialize pagination
    if (totalItems > itemsPerPage) {
        showPage(1);
    } else {
        // Show all items if less than itemsPerPage
        const showingFrom = document.getElementById('utilizationShowingFrom');
        const showingTo = document.getElementById('utilizationShowingTo');
        const total = document.getElementById('utilizationTotal');
        const pagination = document.getElementById('utilizationPagination');
        
        if (showingFrom) showingFrom.textContent = totalItems > 0 ? 1 : 0;
        if (showingTo) showingTo.textContent = totalItems;
        if (total) total.textContent = totalItems;
        if (pagination) pagination.innerHTML = '';
    }

    // Heatmap Dashboard: View / Month / Year
    const heatmapView = document.getElementById('heatmapDashboardView');
    const heatmapMonthWrap = document.getElementById('heatmapDashboardMonthWrap');
    const heatmapMonth = document.getElementById('heatmapDashboardMonth');
    const heatmapYear = document.getElementById('heatmapDashboardYear');
    const heatmapApply = document.getElementById('heatmapDashboardApply');

    if (heatmapView) {
        heatmapView.addEventListener('change', function() {
            const isYear = this.value === 'year';
            if (heatmapMonthWrap) heatmapMonthWrap.style.display = isYear ? 'none' : '';
        });
    }

    function fetchDashboardHeatmap() {
        const container = document.querySelector('#heatmapDashboardTableContainer .card-body');
        if (!container) return;
        const viewMode = heatmapView ? heatmapView.value : 'month';
        const month = heatmapMonth ? heatmapMonth.value : new Date().getMonth() + 1;
        const year = heatmapYear ? heatmapYear.value : new Date().getFullYear();
        const params = new URLSearchParams({
            dashboard: '1',
            view_mode: viewMode,
            month: month,
            year: year
        });
        container.style.opacity = '0.5';
        fetch('{{ route("analytics.resource-heatmap") }}?' + params.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.text();
        })
        .then(html => {
            container.innerHTML = html;
            container.style.opacity = '1';
        })
        .catch(error => {
            console.error('Error fetching heatmap:', error);
            container.style.opacity = '1';
        });
    }

    if (heatmapApply) heatmapApply.addEventListener('click', fetchDashboardHeatmap);
});
</script>
@endpush

