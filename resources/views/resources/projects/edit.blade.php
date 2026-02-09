@extends('layout.layout')

@php
$title = 'Edit Project';
$subTitle = 'Update Project Details';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
  

    <div class="card-body p-24">
        {{-- Alerts --}}
        @if (session('success'))
            <div class="alert alert-success mb-16">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger mb-16">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="editProjectForm" action="{{ route('projects.update', $project->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @php
                $workPlan = old('work_plan', $project->work_plan ?? []);
                $workPlan = is_array($workPlan) ? array_values($workPlan) : [];
            @endphp

            <div class="row">
                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Project Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control radius-8" name="name" value="{{ old('name', $project->name) }}" placeholder="e.g., Website Development" required {{ $project->stage == 'close_win' ? 'readonly' : '' }}>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country</label>
                    <select class="form-control radius-8" name="country">
                        <option value="">Select Country</option>
                        @foreach($countries as $country)
                        <option value="{{ $country->name }}" {{ old('country', $project->country) == $country->name ? 'selected' : '' }} {{ $project->stage == 'close_win' && old('country', $project->country) != $country->name ? 'disabled' : '' }}>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Stage of Project</label>
                    <select class="form-control radius-8" name="stage" id="stage" {{ $project->stage == 'close_win' ? 'disabled' : '' }}>
                        <option value="">Select Stage</option>
                        <option value="opportunity" {{ old('stage', $project->stage) == 'opportunity' ? 'selected' : '' }}>Opportunity</option>
                        <option value="quote" {{ old('stage', $project->stage) == 'quote' ? 'selected' : '' }}>Quote</option>
                        <option value="negotiation" {{ old('stage', $project->stage) == 'negotiation' ? 'selected' : '' }}>Negotiation</option>
                        <option value="probability_above_60" {{ old('stage', $project->stage) == 'probability_above_60' ? 'selected' : '' }}>Probability > 60%</option>
                        <option value="close_win" {{ old('stage', $project->stage) == 'close_win' ? 'selected' : '' }}>Close Win</option>
                    </select>
                    @if($project->stage == 'close_win')
                        <input type="hidden" name="stage" value="close_win">
                    @endif
                </div>

                @php
                $authUser = auth()->user();
                $isAdmin = $authUser->hasRole('admin') && $authUser->type !== 'partner';
                $isPlanned = old('status', $project->status ?? 'planned') == 'planned';
                @endphp

                <div class="col-md-6 mb-20">
                    <label for="edit_project_manager_id" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Project Manager
                    </label>
                    <div class="form-group">
                        <select name="project_manager_id" id="edit_project_manager_id" class="form-control radius-8"
                            {{ !$isAdmin || !$isPlanned ? 'disabled' : '' }}>
                            <option value="">Select Project Manager</option>
                            @if(isset($projectManagers) && $projectManagers->count() > 0)
                                @foreach($projectManagers as $manager)
                                    <option value="{{ $manager->id }}" {{
                                        old('project_manager_id', $project->project_manager_id) == $manager->id
                                        ? 'selected' : ''
                                    }}>
                                        {{ $manager->name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    @if(!$isAdmin || !$isPlanned)
                        <input type="hidden" name="project_manager_id" id="edit_project_manager_id_hidden" value="{{ $project->project_manager_id }}">
                    @endif
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Start Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control radius-8" name="start_date" id="editProjectStartDate" value="{{ old('start_date', $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('Y-m-d') : '') }}" readonly style="background-color: #f8f9fa; cursor: not-allowed;" required>
                    <small class="text-muted">Auto-updated based on first task's start date</small>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">End Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control radius-8" name="end_date" id="editProjectEndDate" value="{{ old('end_date', $project->end_date ? \Carbon\Carbon::parse($project->end_date)->format('Y-m-d') : '') }}" readonly style="background-color: #f8f9fa; cursor: not-allowed;" required>
                    <small class="text-muted">Auto-updated based on last task's end date</small>
                </div>

                {{-- Client Portal Section --}}
                <div class="col-12 mb-20">
                    <div class="card bg-light-soft border h-auto">
                        <div class="card-body py-3">
                            <h6 class="text-primary-light mb-3 d-flex align-items-center gap-2">
                                <iconify-icon icon="mdi:account-key-outline" class="fs-5"></iconify-icon>
                                Client Portal Access
                            </h6>
                            <div class="row align-items-center">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Select Existing Client</label>
                                    <select name="portal_client_id" id="portal_client_id" class="form-control radius-8">
                                        <option value="">-- No Client Access --</option>
                                        @foreach($portalClients as $client)
                                            <option value="{{ $client->id }}" {{ old('portal_client_id', $project->portal_client_id) == $client->id ? 'selected' : '' }}>{{ $client->name }} ({{ $client->email }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-center pt-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_new_client" id="is_new_client" value="1" {{ old('is_new_client') ? 'checked' : '' }} onchange="toggleNewClientForm()">
                                        <label class="form-check-label fw-semibold text-primary-light" for="is_new_client">
                                            Create New Client Account
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div id="new_client_form" class="row mt-3 border-top pt-3" style="display: none;">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label fw-semibold text-sm mb-1">Profile Image</label>
                                    <input type="file" name="new_client_profile_image" class="form-control radius-8" accept="image/*">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold text-sm mb-1">Client Name <span class="text-danger">*</span></label>
                                    <input type="text" name="new_client_name" class="form-control radius-8" value="{{ old('new_client_name') }}" placeholder="Client Name">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold text-sm mb-1">Email (Login ID) <span class="text-danger">*</span></label>
                                    <input type="email" name="new_client_email" class="form-control radius-8" value="{{ old('new_client_email') }}" placeholder="client@example.com">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold text-sm mb-1">Password <span class="text-danger">*</span></label>
                                    <input type="password" name="new_client_password" class="form-control radius-8" placeholder="Secure Password">
                                </div>
                                <div class="col-md-6 mb-0">
                                    <label class="form-label fw-semibold text-sm mb-1">Profile/Description</label>
                                    <textarea name="new_client_profile" class="form-control radius-8" rows="1" placeholder="Brief description">{{ old('new_client_profile') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 mb-20 mt-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <h5 class="fw-semibold text-primary-light mb-0">Work Plan</h5>
                        <div class="h-1px bg-primary-light flex-grow-1 opacity-25"></div>
                    </div>
                </div>

                <div class="col-12 mb-20" id="editWorkPlanContent">
                    <div class="border rounded p-3 bg-light-soft">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <label class="form-label fw-semibold text-primary-light text-sm mb-0">Project Tasks</label>
                                <p class="text-muted text-xs mb-0">Review and update project tasks and resources</p>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm px-4" onclick="addEditWorkPlanTask()">
                                <iconify-icon icon="mdi:plus" class="me-1"></iconify-icon> Add Task
                            </button>
                        </div>


                        <div id="edit-work-plan-tasks">
                            <!-- Task anchors for deep linking -->
                            @if(!empty($workPlan))
                                @foreach($workPlan as $index => $task)
                                <div class="edit-work-plan-task border rounded p-3 mb-3" id="task-{{ $index }}">
                                    <div class="task-content">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Task Name <span class="text-danger">*</span></label>
                                                <select class="form-control" name="work_plan[{{ $index }}][task_name]" required onchange="updateEditTaskEquipment({{ $index }})" data-auto-load="true">
                                                    <option value="">Select a sub-service...</option>
                                                    @if(isset($allServices) && $allServices->count() > 0)
                                                        @foreach($allServices as $service)
                                                            @php
                                                                $equipmentData = $service->equipments ? json_encode($service->equipments) : '[]';
                                                                $requiresMultiple = $service->requires_multiple_resources ? 'true' : 'false';
                                                            @endphp
                                                            <option value="{{ $service->name }}" 
                                                                    data-equipment="{{ $equipmentData }}"
                                                                    data-service-id="{{ $service->id }}"
                                                                    data-planned-hours="{{ $service->hours ?? $service->duration ?? 0 }}"
                                                                    data-requires-multiple-resources="{{ $requiresMultiple }}"
                                                                    {{ ($task['task_name'] ?? '') == $service->name ? 'selected' : '' }}>
                                                                {{ $service->name }}
                                                            </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Required Hours <span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" name="work_plan[{{ $index }}][required_hours]" value="{{ $task['required_hours'] ?? '' }}" placeholder="8" min="0" step="0.5" required onchange="updateEditEndDate({{ $index }}); calculateEditTotalBudget();">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Start Date <span class="text-danger">*</span></label>
                                                <input type="date" class="form-control" name="work_plan[{{ $index }}][start_date]" value="{{ $task['start_date'] ?? '' }}" data-task-index="{{ $index }}" onchange="checkPredecessorConflict({{ $index }}); updateEditEndDate({{ $index }}); reloadEditUsersOnDateChange({{ $index }}); syncEditProjectDatesWithTasks();" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">End Date <span class="text-danger">*</span></label>
                                                <input type="date" class="form-control" name="work_plan[{{ $index }}][end_date]" value="{{ $task['end_date'] ?? '' }}" data-task-index="{{ $index }}" data-start-date-field="work_plan[{{ $index }}][start_date]" onchange="checkDependentTasksConflicts({{ $index }}); updateEditNextTaskStartDate({{ $index }}); syncEditProjectDatesWithTasks();" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Predecessors</label>
                                                <select class="form-control" name="work_plan[{{ $index }}][predecessors]" id="edit_predecessors_{{ $index }}" onchange="updateEditStartDate({{ $index }})">
                                                    <option value="">None</option>
                                                    @for($i = 0; $i < $index; $i++)
                                                        @php
                                                            $predecessorValue = $i + 1; // 1-based value to match JavaScript
                                                            $jobName = $workPlan[$i]['job_name'] ?? 'Job-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT);
                                                            $isSelected = (isset($task['predecessors']) && (string)$task['predecessors'] === (string)$predecessorValue);
                                                        @endphp
                                                        <option value="{{ $predecessorValue }}" {{ $isSelected ? 'selected' : '' }}>{{ $jobName }}</option>
                                                    @endfor
                                                </select>
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-danger btn-sm" onclick="removeEditWorkPlanTask(this)">
                                                    <iconify-icon icon="mdi:delete"></iconify-icon>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-md-2">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Job Name</label>
                                                <input type="text" class="form-control" name="work_plan[{{ $index }}][job_name]" value="{{ $task['job_name'] ?? 'Job-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT) }}" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Job Type <span class="text-danger">*</span></label>
                                                <select class="form-control" name="work_plan[{{ $index }}][job_type]" required onchange="toggleEditTaskWorkStation({{ $index }})">
                                                    <option value="">Choose job type...</option>
                                                    <option value="onsite" {{ ($task['job_type'] ?? '') == 'onsite' ? 'selected' : '' }}>Onsite</option>
                                                    <option value="remote" {{ ($task['job_type'] ?? '') == 'remote' ? 'selected' : '' }}>Remote</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3" id="editWorkStationField_{{ $index }}" style="display: {{ ($task['job_type'] ?? '') == 'onsite' ? 'block' : 'none' }};">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Work Station/Site <span class="text-danger">*</span></label>
                                                <select class="form-control workstation-select" name="work_plan[{{ $index }}][work_station_id]" {{ ($task['job_type'] ?? '') == 'onsite' ? 'required' : '' }} onchange="checkNewSiteSelection(this, {{ $index }})">
                                                    <option value="">Choose work station...</option>
                                                    <option value="new_site" class="text-primary fw-bold">+ Add New Site</option>
                                                    @foreach($workStations as $workStation)
                                                        <option value="{{ $workStation->id }}" 
                                                                data-country="{{ $workStation->country ?? '' }}" 
                                                                data-city="{{ $workStation->city ?? '' }}" 
                                                                data-latitude="{{ $workStation->latitude ?? '' }}" 
                                                                data-longitude="{{ $workStation->longitude ?? '' }}"
                                                                {{ (string)($task['work_station_id'] ?? '') === (string)$workStation->id ? 'selected' : '' }}>
                                                            {{ $workStation->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Additional Task Notes</label>
                                                <input type="text" class="form-control" name="work_plan[{{ $index }}][notes]" value="{{ $task['notes'] ?? '' }}" placeholder="Additional task notes...">
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Task Attachment</label>
                                                <input type="file" class="form-control" name="work_plan[{{ $index }}][attachment][]" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx">
                                                <small class="text-muted">Upload files related to this task (images, PDF, documents)</small>
                                                @php
                                                    $taskAttachments = $project->taskAttachments()->where('task_index', $index)->get();
                                                @endphp
                                                @if($taskAttachments->count() > 0)
                                                    <div class="mt-2">
                                                        <small class="text-muted d-block mb-1">Existing attachments:</small>
                                                        @foreach($taskAttachments as $attachment)
                                                            <div class="d-flex align-items-center justify-content-between p-2 border rounded mb-1 bg-light">
                                                                <div>
                                                                    <small class="text-primary">
                                                                        <iconify-icon icon="mdi:file"></iconify-icon>
                                                                        {{ $attachment->original_name }}
                                                                    </small>
                                                                    <br>
                                                                    <small class="text-muted">{{ number_format($attachment->file_size / 1024, 2) }} KB</small>
                                                                </div>
                                                                <a href="{{ Storage::url($attachment->file_path) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                                    <iconify-icon icon="mdi:download"></iconify-icon>
                                                                </a>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Required Equipment</label>
                                                <div id="edit-equipment-display-{{ $index }}" class="equipment-display">
                                                    <small class="text-muted">Select a service to see equipment</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="row">
                                                <div class="col-md-6" id="edit-internal-resources-col-{{ $index }}">
                                                    <label class="form-label fw-semibold text-primary-light text-sm mb-2">Internal Resources</label>
                                                    <div id="edit-internal-users-display-{{ $index }}" class="assigned-users-display">
                                                        <small class="text-muted">Select service and equipment to see internal users</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6" id="edit-external-resources-col-{{ $index }}">
                                                    <label class="form-label fw-semibold text-primary-light text-sm mb-2">External Resources</label>
                                                    <div id="edit-external-users-display-{{ $index }}" class="assigned-users-display">
                                                        <small class="text-muted">Select service and equipment to see external resources</small>
                                                    </div>
                                                </div>
                                                <div class="col-md-4" id="edit-nearby-resources-col-{{ $index }}" style="display: none;">
                                                    <label class="form-label fw-semibold text-primary-light text-sm mb-2">Nearby Resources</label>
                                                    <div id="edit-nearby-users-display-{{ $index }}" class="assigned-users-display">
                                                        <small class="text-muted">Select workstation to see nearby resources</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-end mt-2">
                                            <button type="button" class="btn btn-success btn-sm" onclick="lockEditTask({{ $index }})">
                                                <iconify-icon icon="mdi:lock"></iconify-icon> Lock Task
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            @endif
                        </div>

                        <div class="mt-3">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Work Plan Notes</label>
                            <textarea class="form-control radius-8" name="work_plan_notes" rows="3" placeholder="Additional notes about the work plan...">{{ old('work_plan_notes', $project->work_plan_notes) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Financial & Status --}}
                <div class="col-12 mb-20 mt-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <h5 class="fw-semibold text-primary-light mb-0">Financial & Status</h5>
                        <div class="h-1px bg-primary-light flex-grow-1 opacity-25"></div>
                    </div>
                </div>

                {{-- Row 1: Budget Overview --}}
                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Total Project Budget</label>
                    <div class="input-group">
                        <span class="input-group-text bg-base border-end-0 radius-start-8 fw-bold text-primary">
                            $
                        </span>
                        <input type="text" class="form-control radius-end-8 bg-light-soft fw-bold text-primary" id="editTotalBudget" name="total_budget" readonly style="cursor: not-allowed;" value="{{ App\Helpers\CurrencyHelper::format($project->budget ?? 0) }}">
                    </div>
                    <small class="text-muted">Includes task costs + Project Manager & Risk margins</small>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Final Selling Price</label>
                    <div class="input-group">
                        <span class="input-group-text bg-base border-end-0 radius-start-8 fw-bold text-success">
                            $
                        </span>
                        <input type="text" class="form-control radius-end-8 bg-light-soft fw-bold text-success" id="editSellingPriceInput" name="selling_price" readonly style="cursor: not-allowed;" value="{{ App\Helpers\CurrencyHelper::format($project->selling_price ?? 0) }}">
                    </div>
                    <small class="text-muted">Auto-calculated: (Costs + Internal Margins) / (1 - Selling Margin)</small>
                </div>

                {{-- Row 2: Budget Breakdown --}}
                <div class="col-12 mb-30">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Cost Breakdown</label>
                    <div id="editBudgetBreakdown" class="border rounded p-3 bg-light-soft" style="min-height: 100px;">
                        @if(!empty($workPlan))
                            <div class="text-center py-2">
                                <small class="text-primary-light fw-medium">Budget breakdown will refresh on updates</small>
                            </div>
                        @else
                            <div class="text-center py-4">
                                <iconify-icon icon="mdi:chart-pie" class="fs-1 text-muted opacity-25"></iconify-icon>
                                <p class="text-muted text-sm mt-2">No tasks added yet</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Row 3: Internal Margins --}}
                <div class="col-12 mb-10">
                    <p class="fw-medium text-primary-light text-sm border-bottom pb-2 mb-3">Internal Margin Configuration</p>
                </div>
                <div class="col-md-6 mb-24">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Project Manager Margin (%)</label>
                    <div class="input-group">
                        <input type="number" class="form-control radius-start-8" name="project_manager_margin" id="editProjectManagerMargin" placeholder="0" min="0" max="100" step="0.01" value="{{ old('project_manager_margin', $project->project_manager_margin ?? 0) }}" onchange="calculateEditTotalBudget()">
                        <span class="input-group-text bg-base border-start-0 radius-end-8">%</span>
                    </div>
                    <small class="text-muted">Incentive margin for project management</small>
                </div>

                <div class="col-md-6 mb-24">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Risk Allocation (%)</label>
                    <div class="input-group">
                        <input type="number" class="form-control radius-start-8" name="risk_allocation" id="editRiskAllocation" placeholder="0" min="0" max="100" step="0.01" value="{{ old('risk_allocation', $project->risk_allocation ?? 0) }}" onchange="calculateEditTotalBudget()">
                        <span class="input-group-text bg-base border-start-0 radius-end-8">%</span>
                    </div>
                    <small class="text-muted">Buffer for unforeseen project risks</small>
                </div>

                {{-- Row 4: Profitability & Final Status --}}
                <div class="col-12 mb-10 mt-2">
                    <p class="fw-medium text-primary-light text-sm border-bottom pb-2 mb-3">Profitability & Final Status</p>
                </div>
                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Net Profit / Selling Margin (%)</label>
                    <div class="input-group">
                        <input type="number" class="form-control radius-start-8 border-success" name="selling_margin" id="editSellingMargin" placeholder="0" min="0" max="100" step="0.01" value="{{ old('selling_margin', $project->selling_margin ?? 0) }}" onchange="calculateEditSellingPrice()">
                        <span class="input-group-text bg-success-focus border-success border-start-0 radius-end-8 text-success fw-bold">%</span>
                    </div>
                    <small class="text-muted">Desired profit percentage on total selling price</small>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Project Status</label>
                    <div class="d-flex align-items-center h-100 ps-2 gap-3 flex-wrap">
                        <div class="form-check checked-warning d-flex align-items-center gap-2">
                            <input class="form-check-input" type="radio" name="status" id="status_planned"
                                value="planned" {{ old('status', $project->status) == 'planned' ? 'checked' : '' }}>
                            <label class="form-check-label line-height-1 fw-semibold text-secondary-light text-sm d-flex align-items-center gap-2" for="status_planned">
                                <span class="w-12-px h-12-px bg-warning-600 rounded-circle shadow-sm"></span> Planned
                            </label>
                        </div>
                        <div class="form-check checked-info d-flex align-items-center gap-2">
                            <input class="form-check-input" type="radio" name="status" id="status_ongoing"
                                value="ongoing" {{ old('status', $project->status) == 'ongoing' ? 'checked' : '' }}>
                            <label class="form-check-label line-height-1 fw-semibold text-secondary-light text-sm d-flex align-items-center gap-2" for="status_ongoing">
                                <span class="w-12-px h-12-px bg-info rounded-circle shadow-sm"></span> Ongoing
                            </label>
                        </div>
                        <div class="form-check checked-success d-flex align-items-center gap-2">
                            <input class="form-check-input" type="radio" name="status" id="status_completed"
                                value="completed" {{ old('status', $project->status) == 'completed' ? 'checked' : '' }}>
                            <label class="form-check-label line-height-1 fw-semibold text-secondary-light text-sm d-flex align-items-center gap-2" for="status_completed">
                                <span class="w-12-px h-12-px bg-success rounded-circle shadow-sm"></span> Completed
                            </label>
                        </div>
                    </div>
                </div>

                <div class="col-12 mb-30 border-top pt-20 mt-20">
                    <div class="d-flex align-items-center justify-content-end gap-3">
                        <a href="{{ route('projects.index') }}" class="btn btn-outline-secondary px-40 py-12 radius-8 fw-medium">Cancel Updates</a>

                        <button type="submit" class="btn btn-primary px-48 py-12 radius-8 fw-bold">
                            <iconify-icon icon="mdi:check-circle-outline" class="me-2"></iconify-icon>
                            Update Project Details
                        </button>
                    </div>
                </div>

            </div>
        </form>
    </div>
</div>

@endsection

{{-- Add New Site Modal --}}
<div class="modal fade" id="addSiteModal" tabindex="-1" aria-labelledby="addSiteModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border-bottom">
                <h1 class="modal-title fs-5" id="addSiteModalLabel">Add New Site</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="resetWorkstationDropdown()"></button>
            </div>
            <form id="ajaxAddSiteForm">
                @csrf
                <div class="modal-body p-24">
                    <div class="row">
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Site Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control radius-8" name="name" required placeholder="Enter site name">
                        </div>
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country <span class="text-danger">*</span></label>
                            <select name="country" id="modal_country_select" class="form-select radius-8" required>
                                <option value="">Select Country</option>
                                @foreach($countries as $country)
                                    <option value="{{ $country->name }}" data-id="{{ $country->id }}">{{ $country->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">City <span class="text-danger">*</span></label>
                            <select name="city" id="modal_city_select" class="form-select radius-8" required disabled>
                                <option value="">Select City</option>
                            </select>
                            {{-- Fallback input if needed --}}
                            <input type="hidden" id="modal_city" name="city_hidden"> 
                        </div>
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select radius-8" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                         {{-- Location Search and Map Section --}}
                         <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">
                                Location Search
                                <small class="text-muted">(Search for location or click on map to set coordinates)</small>
                            </label>
                            <div id="modal_mapContainer" style="height: 300px; width: 100%; border-radius: 8px; border: 2px solid #e9ecef; overflow: hidden; position: relative;">
                                <div id="modal_map" style="height: 100%; width: 100%;"></div>
                                <!-- Map Search Box -->
                                <div id="modal_mapSearchBox" style="position: absolute; top: 10px; left: 10px; width: 300px; z-index: 5;">
                                    <input type="text" id="modal_mapSearchInput" class="form-control radius-8 shadow-sm" placeholder="Search location..." autocomplete="off">
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Address <span class="text-danger">*</span></label>
                            <textarea name="address" id="modal_address" class="form-control radius-8" rows="2" required placeholder="Full site address"></textarea>
                        </div>
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Latitude</label>
                            <input type="number" name="latitude" id="modal_latitude" class="form-control radius-8" step="any" placeholder="e.g. 1.3521" readonly style="background-color: #f8f9fa;">
                        </div>
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Longitude</label>
                            <input type="number" name="longitude" id="modal_longitude" class="form-control radius-8" step="any" placeholder="e.g. 103.8198" readonly style="background-color: #f8f9fa;">
                        </div>
                        <div class="col-12 mb-0">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Notes</label>
                            <textarea name="notes" class="form-control radius-8" rows="2" placeholder="Internal notes..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal" onclick="resetWorkstationDropdown()">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4" id="saveSiteBtn">
                        <iconify-icon icon="mdi:content-save-outline" class="me-1"></iconify-icon> Save Site
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('resources.projects.partials.site-modal-scripts')

<style>
/* Spacing and Layout Enhancements */
.mb-20 { margin-bottom: 20px !important; }
.mb-24 { margin-bottom: 24px !important; }
.mb-30 { margin-bottom: 30px !important; }
.mt-24 { margin-top: 24px !important; }

.bg-light-soft {
    background-color: #f8faff !important;
    border: 1px solid #eef2f8 !important;
}

.text-xs {
    font-size: 0.75rem !important;
}

.text-sm {
    font-size: 0.875rem !important;
}

.radius-start-8 {
    border-top-left-radius: 8px !important;
    border-bottom-left-radius: 8px !important;
}

.radius-end-8 {
    border-top-right-radius: 8px !important;
    border-bottom-right-radius: 8px !important;
}

.input-group-text {
    border-color: #d1d9e2 !important;
}

.h-1px {
    height: 1px !important;
}

.workstation-select option[value="new_site"] {
    background-color: #e7f1ff;
    color: #0d6efd;
    font-weight: 600;
}
</style>

<script>
{{-- Site functions moved to partial --}}
</script>

{{-- Include Common Work Plan Styles --}}
@include('resources.projects.partials.work-plan-styles')

@push('scripts')
{{-- Include Common Work Plan Scripts --}}
@include('resources.projects.partials.work-plan-scripts')

<script>
    function toggleNewClientForm() {
        const isChecked = document.getElementById('is_new_client');
        if (!isChecked) return;
        
        const form = document.getElementById('new_client_form');
        const select = document.getElementById('portal_client_id');
        
        form.style.display = isChecked.checked ? 'flex' : 'none';
        
        if(isChecked.checked) {
            select.value = "";
            select.setAttribute('disabled', 'disabled');
        } else {
            select.removeAttribute('disabled');
        }
    }
    document.addEventListener('DOMContentLoaded', toggleNewClientForm);

// APP_URL is already declared in work-plan-scripts partial
// Currency symbol for dynamic currency display
const CURRENCY_SYMBOL = '{{ App\Helpers\CurrencyHelper::symbol() }}';

// ---------- PROJECT MANAGER DROPDOWN STATUS HANDLER ----------
function handleEditStatusChange() {
    const statusRadios = document.querySelectorAll('input[name="status"]');
    const projectManagerDropdown = document.getElementById('edit_project_manager_id');
    const isAdmin = {{ $isAdmin ? 'true' : 'false' }};
    let hiddenInput = document.getElementById('edit_project_manager_id_hidden');
    
    if (!projectManagerDropdown) return;
    
    // Find the selected status
    let selectedStatus = 'planned'; // default
    statusRadios.forEach(radio => {
        if (radio.checked) {
            selectedStatus = radio.value;
        }
    });
    
    // Enable dropdown only if status is "planned" and user is admin
    if (selectedStatus === 'planned' && isAdmin) {
        projectManagerDropdown.disabled = false;
        projectManagerDropdown.style.backgroundColor = '';
        projectManagerDropdown.style.cursor = '';
        // Remove hidden input if it exists (we'll use the dropdown value)
        if (hiddenInput) {
            hiddenInput.remove();
        }
    } else {
        projectManagerDropdown.disabled = true;
        projectManagerDropdown.style.backgroundColor = '#f8f9fa';
        projectManagerDropdown.style.cursor = 'not-allowed';
        // Add or update hidden input to preserve the current value
        const currentValue = projectManagerDropdown.value || '{{ $project->project_manager_id }}';
        if (!hiddenInput) {
            hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'project_manager_id';
            hiddenInput.id = 'edit_project_manager_id_hidden';
            hiddenInput.value = currentValue;
            projectManagerDropdown.parentElement.parentElement.appendChild(hiddenInput);
        } else {
            hiddenInput.value = currentValue;
        }
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    handleEditStatusChange();
    
    // Add event listeners to all status radio buttons
    const statusRadios = document.querySelectorAll('input[name="status"]');
    statusRadios.forEach(radio => {
        radio.addEventListener('change', handleEditStatusChange);
    });
});

// ---------- PROJECT STAGE FUNCTIONS ----------
// Stage descriptions storage (same as create form)
const editStageDescriptions = {
    'opportunity': 'Initial prospect or potential project identified',
    'proposal_sent': 'Detailed proposal submitted to client',
    'under_negotiation': 'Active discussions on terms and conditions',
    'high_probability': 'High confidence deal, verbal commitment received',
    'won': 'Contract signed, project confirmed and awarded'
};

// Stage names mapping (same as create form)
const editStageNames = {
    'opportunity': 'Opportunity',
    'proposal_sent': 'Proposal Sent',
    'under_negotiation': 'Under Negotiation',
    'high_probability': '70% Above Probability',
    'won': 'Won'
};

// Update stage info box when stage is selected in edit form
function updateEditStageInfo() {
    const stageSelect = document.getElementById('editProjectStageSelect');
    const stageInfoBox = document.getElementById('editStageInfoBox');
    const bookingBadge = document.getElementById('editBookingBadge');
    const stageDescription = document.getElementById('editStageDescription');
    
    if (!stageSelect || !stageSelect.value) {
        if (stageInfoBox) stageInfoBox.style.display = 'none';
        return;
    }
    
    const selectedOption = stageSelect.options[stageSelect.selectedIndex];
    const bookingType = selectedOption.getAttribute('data-booking');
    const stageValue = stageSelect.value;
    
    // Show info box
    if (stageInfoBox) stageInfoBox.style.display = 'block';
    
    // Update booking badge
    if (bookingBadge) {
        if (bookingType === 'soft') {
            bookingBadge.textContent = 'Soft Booking';
            bookingBadge.className = 'badge bg-info';
            stageInfoBox.style.borderColor = '#17a2b8';
        } else {
            bookingBadge.textContent = 'Hard Booking';
            bookingBadge.className = 'badge bg-success';
            stageInfoBox.style.borderColor = '#28a745';
        }
    }
    
    // Update description
    if (stageDescription) {
        stageDescription.textContent = editStageDescriptions[stageValue];
    }
}

// Initialize stage info on page load if stage is already selected
document.addEventListener('DOMContentLoaded', function() {
    const stageSelect = document.getElementById('editProjectStageSelect');
    if (stageSelect && stageSelect.value) {
        updateEditStageInfo();
    }
});

// ---------- JOB TYPE AND WORK STATION FUNCTIONS ----------
function toggleEditTaskWorkStation(taskCount) {
    const jobTypeSelect = document.querySelector(`select[name="work_plan[${taskCount}][job_type]"]`);
    const workStationField = document.getElementById(`editWorkStationField_${taskCount}`);
    const workStationSelect = document.querySelector(`select[name="work_plan[${taskCount}][work_station_id]"]`);
    
    if (jobTypeSelect && workStationField && workStationSelect) {
        if (jobTypeSelect.value === 'onsite') {
            workStationField.style.display = 'block';
            workStationSelect.required = true;
        } else {
            workStationField.style.display = 'none';
            workStationSelect.required = false;
            workStationSelect.value = ''; // Clear the value when hidden
        }
    }
    
    // Reload users when job type changes
    reloadEditUsersForTask(taskCount);
}

// ---------- HIERARCHICAL SERVICE SELECTION FUNCTIONS ----------
function loadEditParentServices() {
    const categoryId = document.getElementById('editServiceCategorySelect').value;
    const parentServiceSelect = document.getElementById('editParentServiceSelect');
    const subServicesSection = document.getElementById('editSubServicesSection');
    const subServicesList = document.getElementById('editSubServicesList');
    
    console.log('Loading parent services for category:', categoryId);
    
    // Store previously selected parent service ID before resetting
    const previouslySelectedParentServiceId = parentServiceSelect ? parentServiceSelect.value : '';
    console.log('Previously selected parent service ID:', previouslySelectedParentServiceId);
    
    // Get the parent service ID from server-side data (for initial load)
    const serverSideParentServiceId = '{{ ($project->projectServices->first() && $project->projectServices->first()->service) ? ($project->projectServices->first()->service->parent_service_id ?? "") : "" }}';
    const parentServiceIdToPreserve = previouslySelectedParentServiceId || serverSideParentServiceId;
    console.log('Parent service ID to preserve:', parentServiceIdToPreserve);
    
    // If no category selected, reset parent service select and sub-services area
    if (!categoryId) {
        parentServiceSelect.innerHTML = '<option value="">Choose a parent service...</option>';
        if (subServicesSection) subServicesSection.style.display = 'none';
        if (subServicesList) subServicesList.innerHTML = '';
        return;
    }
    
    // Reset parent services
    parentServiceSelect.innerHTML = '<option value="">Choose a parent service...</option>';
    if (subServicesSection) subServicesSection.style.display = 'none';
    if (subServicesList) subServicesList.innerHTML = `
        <div class="text-center text-muted py-5">
            <div class="d-flex flex-column align-items-center">
                <iconify-icon icon="mdi:format-list-bulleted" class="fs-1 text-muted mb-3" style="opacity: 0.5;"></iconify-icon>
                <p class="mb-0 fw-medium">Select a parent service to view sub-services</p>
                <small class="text-muted mt-1">Choose a parent service from the dropdown above</small>
            </div>
        </div>
    `;
    
    // Fetch parent services for this category
    fetch(`${APP_URL}/dashboard/parent-services/category/${categoryId}`)
        .then(response => response.json())
        .then(data => {
            console.log('Parent services API response:', data);
            if (data.success && data.parent_services.length > 0) {
                data.parent_services.forEach(parentService => {
                    const option = document.createElement('option');
                    option.value = parentService.id;
                    option.textContent = parentService.name;
                    parentServiceSelect.appendChild(option);
                });
                
                // Restore previously selected parent service if it exists in the loaded options
                if (parentServiceIdToPreserve) {
                    const optionExists = parentServiceSelect.querySelector(`option[value="${parentServiceIdToPreserve}"]`);
                    if (optionExists) {
                        parentServiceSelect.value = parentServiceIdToPreserve;
                        console.log('✓ Restored previously selected parent service:', parentServiceIdToPreserve);
                        
                        // Auto-load sub-services for the restored parent service
                        setTimeout(() => {
                            loadEditSubServices();
                        }, 300);
                    } else {
                        console.log('✗ Previously selected parent service not found in loaded options:', parentServiceIdToPreserve);
                    }
                }
            } else {
                // No parent services
                if (subServicesList) {
                    subServicesList.innerHTML = `
                        <div class="text-center text-muted py-5">
                            <div class="d-flex flex-column align-items-center">
                                <iconify-icon icon="mdi:folder-off-outline" class="fs-1 text-muted mb-3" style="opacity: 0.5;"></iconify-icon>
                                <p class="mb-0 fw-medium">No parent services available</p>
                                <small class="text-muted mt-1">This category doesn't have any parent services yet</small>
                            </div>
                        </div>
                    `;
                }
            }
        })
        .catch(error => {
            console.error('Error loading parent services:', error);
            if (subServicesList) {
                subServicesList.innerHTML = `
                    <div class="text-center text-danger py-5">
                        <div class="d-flex flex-column align-items-center">
                            <iconify-icon icon="mdi:alert-circle-outline" class="fs-1 mb-3"></iconify-icon>
                            <p class="mb-0 fw-medium">Error loading parent services</p>
                            <small class="text-muted mt-1">Please try again or contact support</small>
                        </div>
                    </div>
                `;
            }
        });
}

function loadEditSubServices() {
    const parentServiceId = document.getElementById('editParentServiceSelect').value;
    const subServicesSection = document.getElementById('editSubServicesSection');
    const subServicesList = document.getElementById('editSubServicesList');
    
    console.log('Loading sub-services for parent service:', parentServiceId);
    
    // Check if sub-services are already loaded (from server-side)
    const existingServices = subServicesList.querySelectorAll('.service-item');
    console.log('Existing services count:', existingServices.length);
    
    // Get previously selected service IDs from server-side data
    const previouslySelectedServiceIds = @json($project->projectServices->pluck('service_id')->toArray());
    console.log('Previously selected service IDs:', previouslySelectedServiceIds);
    
    // If we have existing services and no parent service selected, keep them
    if (existingServices.length > 0 && !parentServiceId) {
        console.log('Keeping existing services, no parent service selected');
        return;
    }
    
    // If we have existing services and they're already checked, don't reload
    const checkedServices = subServicesList.querySelectorAll('.service-item input[type="checkbox"]:checked');
    if (checkedServices.length > 0 && parentServiceId) {
        // Check if the parent service matches the current selection
        const firstCheckedService = checkedServices[0];
        const firstServiceItem = firstCheckedService.closest('.service-item');
        // If services are already loaded and match the parent, keep them
        console.log('Sub-services already loaded and selected, keeping them');
        subServicesSection.style.display = 'block';
        updateEditWorkPlanInfo();
        return;
    }
    
    // Clear existing sub-services only if we're loading new ones
    if (parentServiceId) {
        console.log('Clearing existing services and loading new ones');
        subServicesList.innerHTML = `
            <div class="text-center text-muted py-5">
                <div class="d-flex flex-column align-items-center">
                    <div class="spinner-border text-primary mb-3" role="status" style="width: 2.5rem; height: 2.5rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mb-0 fw-medium">Loading sub-services...</p>
                    <small class="text-muted mt-1">Fetching available services for the selected parent service</small>
                </div>
            </div>
        `;
    }
    
    if (parentServiceId) {
        // Show sub-services section
        subServicesSection.style.display = 'block';
        
        // Fetch sub-services for this parent service
        fetch(`${APP_URL}/dashboard/services/parent-service/${parentServiceId}`)
            .then(response => response.json())
            .then(data => {
                console.log('Sub-services API response:', data);
                if (data.success && data.services.length > 0) {
                    // Clear loading state
                    subServicesList.innerHTML = '';
                    
                    // Get previously selected service IDs from server-side data
                    const previouslySelectedServiceIds = @json($project->projectServices->pluck('service_id')->toArray());
                    console.log('Previously selected service IDs for checking:', previouslySelectedServiceIds);

                    data.services.forEach(service => {
                        // Prepare equipment data
                        const equipmentData = service.equipments ? JSON.stringify(service.equipments) : '[]';
                        // Handle 0 properly - if planned_hours is 0, keep it as '0', otherwise use the value or empty string
                        const plannedHours = service.planned_hours !== null && service.planned_hours !== undefined ? service.planned_hours : '';
                        // Get requires_multiple_resources flag
                        const requiresMultipleResources = service.requires_multiple_resources ? '1' : '0';
                        
                        // Check if this service was previously selected
                        const isPreviouslySelected = previouslySelectedServiceIds.includes(parseInt(service.id));
                        const checkedAttr = isPreviouslySelected ? 'checked' : '';
                        
                        if (isPreviouslySelected) {
                            console.log(`Service ${service.id} (${service.name}) was previously selected, marking as checked`);
                        }
                        
                        const serviceDiv = document.createElement('div');
                        serviceDiv.className = 'form-check mb-3 service-item';
                        serviceDiv.innerHTML = `
                            <input class="form-check-input service-checkbox me-3" type="checkbox" name="selected_services[]" value="${service.id}" id="edit_service_${service.id}" data-equipment='${equipmentData}' data-planned-hours='${plannedHours}' data-requires-multiple-resources='${requiresMultipleResources}' ${checkedAttr} onchange="updateEditWorkPlanInfo()">
                            <label class="form-check-label w-100 cursor-pointer d-flex align-items-center justify-content-between gap-3" for="edit_service_${service.id}">
                                <div class="d-flex flex-column">
                                    <span class="fw-semibold text-dark">${service.name}</span>
                                    ${service.description ? `<small class="text-muted mt-1">${service.description}</small>` : ''}
                                </div>
                                ${service.planned_hours ? `<span class="badge bg-primary px-3 py-2" style="border-radius: 20px; white-space: nowrap;"><iconify-icon icon="mdi:clock-outline" class="me-1"></iconify-icon>${service.planned_hours}h</span>` : ''}
                            </label>
                        `;
                        subServicesList.appendChild(serviceDiv);
                    });
                    console.log('Sub-services loaded successfully');
                } else {
                    subServicesList.innerHTML = `
                        <div class="text-center text-muted py-5">
                            <div class="d-flex flex-column align-items-center">
                                <iconify-icon icon="mdi:file-document-outline" class="fs-1 text-muted mb-3" style="opacity: 0.5;"></iconify-icon>
                                <p class="mb-0 fw-medium">No sub-services available</p>
                                <small class="text-muted mt-1">The selected parent service does not have any sub-services yet</small>
                            </div>
                        </div>
                    `;
                    console.log('No sub-services available');
                }

                // Update Work Plan section visibility
                updateEditWorkPlanInfo();
            })
            .catch(error => {
                console.error('Error loading sub-services:', error);
                subServicesList.innerHTML = `
                    <div class="text-center text-danger py-5">
                        <div class="d-flex flex-column align-items-center">
                            <iconify-icon icon="mdi:alert-circle-outline" class="fs-1 mb-3"></iconify-icon>
                            <p class="mb-0 fw-medium">Error loading sub-services</p>
                            <small class="text-muted mt-1">Please try again or contact support</small>
                        </div>
                    </div>
                `;

                // Update Work Plan section visibility
                updateEditWorkPlanInfo();
            });
    } else {
        subServicesSection.style.display = 'none';
        // Update Work Plan section visibility
        updateEditWorkPlanInfo();
    }
}

function updateEditWorkPlanInfo() {
    const selectedServices = document.querySelectorAll('#editSubServicesList input[type="checkbox"]:checked');
    const workPlanInfo = document.getElementById('editWorkPlanInfo');
    
    if (workPlanInfo) {
        if (selectedServices.length > 0) {
            workPlanInfo.style.display = 'block';
        } else {
            workPlanInfo.style.display = 'none';
        }
    }
}

// Update equipment display when service is selected (Edit Form)
function updateEditTaskEquipment(taskIndex) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    const equipmentDisplay = document.getElementById(`edit-equipment-display-${taskIndex}`);
    
    if (!taskNameSelect || !equipmentDisplay) return;
    
    const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
    
    if (selectedOption && selectedOption.value) {
        const equipmentData = selectedOption.getAttribute('data-equipment');
        const serviceId = selectedOption.getAttribute('data-service-id');
        const plannedHours = selectedOption.getAttribute('data-planned-hours');
        
        // Populate required hours - use planned_hours if available and > 0, otherwise default to 8
        const requiredHoursInput = currentTask.querySelector('input[name*="[required_hours]"]');
        
        if (requiredHoursInput) {
            let hoursToSet = 8; // Default value when planned_hours is 0 or empty
            
            // Parse planned hours - handle 0, empty string, null, undefined
            let plannedHoursNum = 0;
            if (plannedHours !== null && plannedHours !== undefined && plannedHours !== '' && plannedHours !== 'null') {
                plannedHoursNum = parseFloat(plannedHours);
                if (isNaN(plannedHoursNum) || plannedHoursNum < 0) {
                    plannedHoursNum = 0;
                }
            }
            
            // If planned hours > 0, use it; otherwise use default 8
            if (plannedHoursNum > 0) {
                hoursToSet = plannedHoursNum;
            }
            
            // Always set the value when service is selected (if field is empty or if planned_hours is 0/empty)
            const currentValue = requiredHoursInput.value ? requiredHoursInput.value.trim() : '';
            if (!currentValue || currentValue === '' || plannedHoursNum === 0) {
                requiredHoursInput.value = hoursToSet;
                // Trigger change event to update end date and budget
                requiredHoursInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
        
        if (equipmentData && equipmentData !== '[]') {
            try {
                const equipments = JSON.parse(equipmentData);
                if (equipments && equipments.length > 0) {
                    let equipmentHtml = '<div class="equipment-checkboxes">';
                    equipments.forEach((equipment, index) => {
                        equipmentHtml += `
                            <div class="form-check form-check-sm mb-1">
                                <input class="form-check-input" type="checkbox" 
                                       name="work_plan[${taskIndex}][equipment_ids][]" 
                                       value="${equipment.id}" 
                                       data-requires-multiple-resources="${equipment.requires_multiple_resources ? 'true' : 'false'}"
                                       id="edit_equipment_${taskIndex}_${equipment.id}"
                                       onchange="updateEditUsersOnEquipmentChange(${taskIndex})">
                                <label class="form-check-label text-sm" for="edit_equipment_${taskIndex}_${equipment.id}">
                                    ${equipment.name}
                                </label>
                            </div>
                        `;
                    });
                    equipmentHtml += '</div>';
                    equipmentDisplay.innerHTML = equipmentHtml;
                    
                    // Load users immediately when service is selected
                    loadEditAssignedUsers(taskIndex, equipments);
                } else {
                    equipmentDisplay.innerHTML = '<small class="text-muted">No equipment required for this service</small>';
                    loadEditAssignedUsers(taskIndex, []);
                }
            } catch (error) {
                console.error('Error parsing equipment data:', error);
                equipmentDisplay.innerHTML = '<small class="text-danger">Error loading equipment</small>';
            }
        } else {
            equipmentDisplay.innerHTML = '<small class="text-muted">No equipment required for this service</small>';
            loadEditAssignedUsers(taskIndex, []);
        }
    } else {
        equipmentDisplay.innerHTML = '<small class="text-muted">Select a service to see equipment</small>';
        document.getElementById(`edit-internal-users-display-${taskIndex}`).innerHTML = '<small class="text-muted">Select service and equipment to see internal users</small>';
        document.getElementById(`edit-external-users-display-${taskIndex}`).innerHTML = '<small class="text-muted">Select service and equipment to see external resources</small>';
    }
}

// Calculate distance between two coordinates using Haversine formula
function calculateEditDistance(lat1, lon1, lat2, lon2) {
    if (!lat1 || !lon1 || !lat2 || !lon2) {
        return null;
    }
    
    const R = 6371; // Earth's radius in kilometers
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = 
        Math.sin(dLat/2) * Math.sin(dLat/2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
        Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    const distance = R * c; // Distance in kilometers
    
    return distance;
}

// Load assigned users for edit form (matching create form exactly)
function loadEditAssignedUsers(taskIndex, equipments) {
    const internalUsersDisplay = document.getElementById(`edit-internal-users-display-${taskIndex}`);
    const externalUsersDisplay = document.getElementById(`edit-external-users-display-${taskIndex}`);
    
    if (!internalUsersDisplay || !externalUsersDisplay) return;
    
    // Get the selected service
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    if (!taskNameSelect || !taskNameSelect.value) {
        internalUsersDisplay.innerHTML = '<small class="text-muted">Select a service to see internal users</small>';
        externalUsersDisplay.innerHTML = '<small class="text-muted">Select a service to see external resources</small>';
        return;
    }
    
    // Get service ID from the selected option's data attribute
    const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
    const serviceId = selectedOption.getAttribute('data-service-id');
    
    if (!serviceId) {
        internalUsersDisplay.innerHTML = '<small class="text-muted">Service ID not found</small>';
        externalUsersDisplay.innerHTML = '<small class="text-muted">Service ID not found</small>';
        return;
    }
    
    // Check which equipment are actually selected
    const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
    const selectedEquipmentIds = Array.from(selectedEquipmentCheckboxes).map(cb => parseInt(cb.value));
    
    // Show loading state
    internalUsersDisplay.innerHTML = '<small class="text-muted">Loading internal users...</small>';
    externalUsersDisplay.innerHTML = '<small class="text-muted">Loading external resources...</small>';
    
    // Get task start date for availability check
    const taskStartDateInput = currentTask.querySelector('input[name*="[start_date]"]');
    const taskStartDate = taskStartDateInput ? taskStartDateInput.value : null;
    
    // Get current project ID (for excluding from conflict check)
    const currentProjectId = @json($project->id);
    
    // Get assigned user ID from task data (for including deactivated users who are already assigned)
    // Use assigned_user_id, or first of assigned_user_ids, so backend includes them in the list
    const taskData = @json($workPlan);
    const currentTaskData = taskData[taskIndex] || {};
    let assignedUserId = currentTaskData.assigned_user_id || null;
    if (!assignedUserId && currentTaskData.assigned_user_ids && Array.isArray(currentTaskData.assigned_user_ids) && currentTaskData.assigned_user_ids.length > 0) {
        assignedUserId = currentTaskData.assigned_user_ids[0];
    }
    
    // Fetch both internal and external users
    Promise.all([
        // Internal users (same company)
        fetch(`${APP_URL}/dashboard/users/with-skills`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                service_id: serviceId,
                equipment_ids: selectedEquipmentIds,
                user_type: 'internal',
                task_start_date: taskStartDate,
                current_project_id: currentProjectId,
                assigned_user_id: assignedUserId
            })
        }).then(response => response.json()),
        // External users (partner companies)
        fetch(`${APP_URL}/dashboard/users/with-skills`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                service_id: serviceId,
                equipment_ids: selectedEquipmentIds,
                user_type: 'external',
                task_start_date: taskStartDate,
                current_project_id: currentProjectId,
                assigned_user_id: assignedUserId
            })
        }).then(response => response.json()),
        // Nearby users (Top 5 sorted by price)
        fetch(`${APP_URL}/dashboard/users/with-skills`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                service_id: serviceId,
                equipment_ids: selectedEquipmentIds,
                user_type: 'nearby',
                task_start_date: taskStartDate,
                current_project_id: currentProjectId,
                assigned_user_id: assignedUserId,
                workstation_country: currentTask.querySelector('select[name*="[work_station_id]"]')?.options[currentTask.querySelector('select[name*="[work_station_id]"]')?.selectedIndex]?.getAttribute('data-country'),
                workstation_city: currentTask.querySelector('select[name*="[work_station_id]"]')?.options[currentTask.querySelector('select[name*="[work_station_id]"]')?.selectedIndex]?.getAttribute('data-city')
            })
        }).then(response => response.json())
    ])
    .then(([internalData, externalData, nearbyData]) => {
        // Get workstation info for nearby users
        const workstationCountry = currentTask.querySelector('select[name*="[work_station_id]"]')?.options[currentTask.querySelector('select[name*="[work_station_id]"]')?.selectedIndex]?.getAttribute('data-country');
        const workstationCity = currentTask.querySelector('select[name*="[work_station_id]"]')?.options[currentTask.querySelector('select[name*="[work_station_id]"]')?.selectedIndex]?.getAttribute('data-city');
        
        // Display internal users
        displayEditUsers(internalData, internalUsersDisplay, taskIndex, 'internal', workstationCountry, workstationCity);
        
        // Display external users
        displayEditUsers(externalData, externalUsersDisplay, taskIndex, 'external', workstationCountry, workstationCity);
        
        // Display nearby users
        const nearbyUsersDisplay = document.getElementById(`edit-nearby-users-display-${taskIndex}`);
        const nearbyCol = document.getElementById(`edit-nearby-resources-col-${taskIndex}`);
        
        if (nearbyUsersDisplay && workstationCountry && workstationCity) {
            // Show the column
            if (nearbyCol) nearbyCol.style.display = 'block';
            
            // Render nearby users
            displayEditUsers(nearbyData, nearbyUsersDisplay, taskIndex, 'nearby', workstationCountry, workstationCity);
        } else {
             if (nearbyCol) nearbyCol.style.display = 'none';
        }
        
        // Show/hide columns based on content
        toggleEditColumnsBasedOnContent(taskIndex, internalData, externalData, workstationCountry, workstationCity);
        
        // Restore selections after users are loaded (delay to ensure DOM is ready)
        setTimeout(() => {
            restoreTaskResourceSelections(taskIndex);
            calculateEditTotalBudget();
        }, 800);
    })
    .catch(error => {
        console.error('Error loading users:', error);
        internalUsersDisplay.innerHTML = '<small class="text-muted">Error loading internal users</small>';
        externalUsersDisplay.innerHTML = '<small class="text-muted">Error loading external resources</small>';
        const nearbyUsersDisplay = document.getElementById(`edit-nearby-users-display-${taskIndex}`);
        if (nearbyUsersDisplay) {
            nearbyUsersDisplay.innerHTML = '<small class="text-muted">Error loading nearby resources</small>';
        }
    });
}

// Display users in the specified container (matching create form exactly)
function displayEditUsers(data, container, taskIndex, userType, workstationCountry, workstationCity) {
    if (data.success && data.users.length > 0) {
        let usersHtml = '<div class="assigned-users-checkboxes">';
        
        // Filter out nearby users if workstation is selected
        let filteredUsers = data.users;
        if (workstationCountry && workstationCity) {
            filteredUsers = data.users.filter(user => 
                !(user.country === workstationCountry && user.city === workstationCity)
            );
        }
        
        filteredUsers.forEach(user => {
            // Get detailed skill information
            const serviceSkills = user.service_skills || [];
            const equipmentSkills = user.equipment_skills || [];
            const allRelevantSkills = user.all_relevant_skills || [];
            const hourlyRate = user.hourly_rate || 'Not set';
            
            // Create skill details
            let skillDetails = '';
            
            // Service skills (always show if available)
            if (serviceSkills.length > 0) {
                serviceSkills.forEach(skill => {
                    const serviceBadgeClass = getSkillLevelBadgeClass(skill.level);
                    skillDetails +=
                        `<span class="badge ${serviceBadgeClass} me-1 mb-1">📋 ${skill.service_name}: ${skill.level}</span>`;
                });
            }
            
            // Equipment skills (show if equipment is selected and user has equipment skills)
            if (equipmentSkills.length > 0) {
                equipmentSkills.forEach(skill => {
                    const equipmentBadgeClass = getSkillLevelBadgeClass(skill.level);
                    skillDetails +=
                        `<span class="badge ${equipmentBadgeClass} me-1 mb-1">⚙️ ${skill.equipment_name}: ${skill.level}</span>`;
                });
            }
            
            // If no skills found, show message
            if (allRelevantSkills.length === 0) {
                skillDetails = '<small class="text-muted">No matching skills found</small>';
            }
            
            // Create skill summary
            let skillSummary = '';
            if (serviceSkills.length > 0 && equipmentSkills.length > 0) {
                skillSummary = '<small class="text-success">✓ Has both service and equipment skills</small>';
            } else if (serviceSkills.length > 0) {
                skillSummary = '<small class="text-primary">✓ Has service skills</small>';
            } else if (equipmentSkills.length > 0) {
                skillSummary = '<small class="text-warning">✓ Has equipment skills</small>';
            }
            
            // Add user type indicator
            const userTypeBadge = userType === 'internal' ?
                '<span class="badge bg-primary text-white me-1">Internal</span>' :
                '<span class="badge bg-info text-white me-1">External</span>';
            
            // Add location indicator (no nearby highlighting here)
            let locationBadge = '';
            if (user.country && user.city) {
                locationBadge = `<span class="badge bg-secondary text-white me-1">📍 ${user.city}, ${user.country}</span>`;
            } else if (user.country) {
                locationBadge = `<span class="badge bg-warning text-dark me-1">📍 ${user.country}</span>`;
            }
            
            // Check if service OR equipment requires multiple resources (for edit form)
            let isMultipleSelection = false;
            
            // Get the current task element to check service and equipment
            const editContainer = document.getElementById('edit-work-plan-tasks');
            const editTasks = editContainer ? editContainer.querySelectorAll('.edit-work-plan-task') : [];
            const currentEditTask = editTasks[taskIndex];
            
            // Check if service requires multiple resources
            let serviceRequiresMultiple = false;
            if (currentEditTask) {
                const taskNameSelect = currentEditTask.querySelector('select[name*="[task_name]"]');
                if (taskNameSelect && taskNameSelect.value) {
                    const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
                    if (selectedOption) {
                        const serviceRequiresMultipleAttr = selectedOption.getAttribute('data-requires-multiple-resources');
                        serviceRequiresMultiple = serviceRequiresMultipleAttr === '1' || serviceRequiresMultipleAttr === 'true';
                    }
                }
            }
            
            // Check if any selected equipment requires multiple resources
            let equipmentRequiresMultiple = false;
            if (currentEditTask) {
                const selectedEquipmentCheckboxes = currentEditTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
                selectedEquipmentCheckboxes.forEach(checkbox => {
                    const equipmentId = parseInt(checkbox.value);
                    const taskNameSelect = currentEditTask.querySelector('select[name*="[task_name]"]');
                    if (taskNameSelect && taskNameSelect.value) {
                        const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
                        if (selectedOption) {
                            const equipmentDataStr = selectedOption.getAttribute('data-equipment');
                            if (equipmentDataStr) {
                                try {
                                    const equipmentData = JSON.parse(equipmentDataStr);
                                    const equipment = equipmentData.find(eq => eq.id === equipmentId);
                                    if (equipment && (equipment.requires_multiple_resources === true || equipment.requires_multiple_resources === 1)) {
                                        equipmentRequiresMultiple = true;
                                    }
                                } catch (e) {
                                    console.error('Error parsing equipment data:', e);
                                }
                            }
                        }
                    }
                });
            }
            
            // Use checkboxes if service OR equipment requires multiple resources
            isMultipleSelection = serviceRequiresMultiple || equipmentRequiresMultiple;
            
            const userInputName = isMultipleSelection ? 
                `work_plan[${taskIndex}][assigned_user_ids][]` : 
                `work_plan[${taskIndex}][assigned_user_id]`;
            const inputType = isMultipleSelection ? 'checkbox' : 'radio';
            
            // Check if this user is already selected (support both formats)
            const taskData = @json($workPlan);
            const currentTaskData = taskData[taskIndex] || {};
            const assignedUserIds = currentTaskData.assigned_user_ids ? 
                (Array.isArray(currentTaskData.assigned_user_ids) ? currentTaskData.assigned_user_ids : [currentTaskData.assigned_user_ids]) : 
                (currentTaskData.assigned_user_id ? [currentTaskData.assigned_user_id] : []);
            // Convert all to numbers for proper comparison
            const assignedUserIdsNum = assignedUserIds.map(id => parseInt(id));
            const userIdNum = parseInt(user.id);
            const isUserSelected = assignedUserIdsNum.includes(userIdNum);
            const checkedAttr = isUserSelected ? 'checked' : '';
            
            // Check availability
            const isAvailable = user.is_available !== false; // Default to true if not set
            const availabilityMessage = user.availability_message || '';
            const nextAvailabilityDate = user.next_availability_date || null;
            const disabledAttr = !isAvailable ? 'disabled' : '';
            const unavailableClass = !isAvailable ? 'bg-light-danger border-danger' : '';
            
            // Format next availability date for display
            let nextAvailabilityText = '';
            if (!isAvailable && nextAvailabilityDate) {
                try {
                    const dateObj = new Date(nextAvailabilityDate);
                    const formattedDate = dateObj.toLocaleDateString('en-US', { 
                        year: 'numeric', 
                        month: 'short', 
                        day: 'numeric' 
                    });
                    nextAvailabilityText = `<small class="text-danger d-block mt-1"><strong>Next Available: ${formattedDate}</strong></small>`;
                } catch (e) {
                    nextAvailabilityText = `<small class="text-danger d-block mt-1"><strong>Next Available: ${nextAvailabilityDate}</strong></small>`;
                }
            }
            
            const unavailableText = !isAvailable ? `<small class="text-danger d-block mt-1"><strong>${availabilityMessage}</strong></small>${nextAvailabilityText}` : '';
            
            usersHtml += `
                <div class="form-check form-check-sm mb-2 p-2 border rounded user-card ${unavailableClass}" ${!isAvailable ? 'style="opacity: 0.7;"' : ''}>
                    <input class="form-check-input user-checkbox" type="${inputType}" 
                           name="${userInputName}" 
                           value="${user.id}" 
                           id="edit_user_${taskIndex}_${user.id}"
                           ${checkedAttr}
                           ${disabledAttr}
                           onchange="toggleEditUserEquipmentSelection(${taskIndex}, ${user.id}, this.checked)">
                    <label class="form-check-label text-sm w-100 ${!isAvailable ? 'text-muted' : ''}" for="edit_user_${taskIndex}_${user.id}" style="${!isAvailable ? 'cursor: not-allowed;' : ''}">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div class="fw-medium">${user.name} ${userTypeBadge} ${locationBadge}</div>
                            <div class="text-success fw-semibold">${hourlyRate}/hr</div>
                        </div>
                        <div class="mb-1">${skillSummary}</div>
                        <div class="skill-badges-container">
                            ${skillDetails}
                        </div>
                        ${unavailableText}
                        <div class="mt-1" id="edit-user-equipment-${taskIndex}-${user.id}" style="display: none;">
                            <small class="text-muted d-block mb-1">Select skills to assign to ${user.name}:</small>
                            <div class="user-equipment-checkboxes" id="edit-user-equipment-checkboxes-${taskIndex}-${user.id}">
                                <!-- Skill options will be loaded here -->
                            </div>
                        </div>
                    </label>
                </div>
            `;
        });
        usersHtml += '</div>';
        container.innerHTML = usersHtml;
        
        // After users are displayed, for every pre-selected user trigger the selection handler (skills panel + budget)
        setTimeout(() => {
            const taskData = @json($workPlan);
            const currentTaskData = taskData[taskIndex] || {};
            const ids = [];
            if (currentTaskData.assigned_user_id) ids.push(currentTaskData.assigned_user_id);
            if (currentTaskData.assigned_user_ids && Array.isArray(currentTaskData.assigned_user_ids)) ids.push(...currentTaskData.assigned_user_ids);
            const uniqueIds = [...new Set(ids.map(id => parseInt(id, 10)))];
            uniqueIds.forEach(selectedUserId => {
                const input = document.getElementById(`edit_user_${taskIndex}_${selectedUserId}`);
                if (input && input.checked) {
                    toggleEditUserEquipmentSelection(taskIndex, selectedUserId, true);
                }
            });
            if (uniqueIds.length > 0) calculateEditTotalBudget();
        }, 300);
    } else {
        // No matching resources for this service & equipment selection (internal & external)
        container.innerHTML = `<small class="text-danger fw-semibold">No approved internal or external resources available for this service skill.</small>`;
    }
}

// Toggle equipment selection for individual user (single selection) - Edit Form
function toggleEditUserEquipmentSelection(taskIndex, userId, isChecked) {
    const userEquipmentDiv = document.getElementById(`edit-user-equipment-${taskIndex}-${userId}`);
    const userEquipmentCheckboxes = document.getElementById(`edit-user-equipment-checkboxes-${taskIndex}-${userId}`);
    
    if (isChecked) {
        // Check if service is selected for this task
        const container = document.getElementById('edit-work-plan-tasks');
        const tasks = container.querySelectorAll('.edit-work-plan-task');
        const currentTask = tasks[taskIndex];
        
        if (currentTask) {
            const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
            if (!taskNameSelect || !taskNameSelect.value) {
                // Show warning if no service selected
                showEditServiceRequiredWarning(taskIndex, userId);
                // Uncheck the user radio
                const userRadio = document.getElementById(`edit_user_${taskIndex}_${userId}`);
                if (userRadio) {
                    userRadio.checked = false;
                }
                return;
            }
        }
        
        // Check if service OR equipment requires multiple resources (for edit form)
        let isMultipleSelection = false;
        
        // Check if service requires multiple resources
        let serviceRequiresMultiple = false;
        if (currentTask) {
            const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
            if (taskNameSelect && taskNameSelect.value) {
                const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
                if (selectedOption) {
                    const serviceRequiresMultipleAttr = selectedOption.getAttribute('data-requires-multiple-resources');
                    serviceRequiresMultiple = serviceRequiresMultipleAttr === '1' || serviceRequiresMultipleAttr === 'true';
                }
            }
        }
        
        // Check if any selected equipment requires multiple resources
        let equipmentRequiresMultiple = false;
        if (currentTask) {
            const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
            selectedEquipmentCheckboxes.forEach(checkbox => {
                const equipmentId = parseInt(checkbox.value);
                const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
                if (taskNameSelect && taskNameSelect.value) {
                    const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
                    if (selectedOption) {
                        const equipmentDataStr = selectedOption.getAttribute('data-equipment');
                        if (equipmentDataStr) {
                            try {
                                const equipmentData = JSON.parse(equipmentDataStr);
                                const equipment = equipmentData.find(eq => eq.id === equipmentId);
                                if (equipment && (equipment.requires_multiple_resources === true || equipment.requires_multiple_resources === 1)) {
                                    equipmentRequiresMultiple = true;
                                }
                            } catch (e) {
                                console.error('Error parsing equipment data:', e);
                            }
                        }
                    }
                }
            });
        }
        
        // Use checkboxes if service OR equipment requires multiple resources
        isMultipleSelection = serviceRequiresMultiple || equipmentRequiresMultiple;
        
        // If single selection (radio), uncheck all other users
        if (!isMultipleSelection) {
            const allUserRadios = document.querySelectorAll(`input[name="work_plan[${taskIndex}][assigned_user_id]"]`);
            allUserRadios.forEach(radio => {
                if (radio.id !== `edit_user_${taskIndex}_${userId}`) {
                    radio.checked = false;
                    // Hide their skill sections
                    const otherUserId = radio.value;
                    const otherUserEquipmentDiv = document.getElementById(
                        `edit-user-equipment-${taskIndex}-${otherUserId}`);
                    if (otherUserEquipmentDiv) {
                        otherUserEquipmentDiv.style.display = 'none';
                    }
                    const otherUserEquipmentCheckboxes = document.getElementById(
                        `edit-user-equipment-checkboxes-${taskIndex}-${otherUserId}`);
                    if (otherUserEquipmentCheckboxes) {
                        otherUserEquipmentCheckboxes.innerHTML = '';
                    }
                }
            });
        }
        
        // Show equipment selection for this user immediately
        if (userEquipmentDiv) {
            userEquipmentDiv.style.display = 'block';
        }
        
        // Load equipment options for this user immediately
        loadEditUserEquipmentOptions(taskIndex, userId);
        
        // Remove highlight from task if it was highlighted for missing resources
        const taskElement = document.getElementById(`task-${taskIndex}`);
        if (taskElement) {
            taskElement.style.border = '';
            taskElement.style.boxShadow = '';
        }
        
        // Calculate budget when user is selected
        calculateEditTotalBudget();
    } else {
        // Hide equipment selection
        if (userEquipmentDiv) {
            userEquipmentDiv.style.display = 'none';
        }
        if (userEquipmentCheckboxes) {
            userEquipmentCheckboxes.innerHTML = '';
        }
        
        // Recalculate budget when user is unselected
        calculateEditTotalBudget();
    }
}

// Show warning when user is selected but no service is selected - Edit Form
function showEditServiceRequiredWarning(taskIndex, userId) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    // Get user name
    const userRadio = document.getElementById(`edit_user_${taskIndex}_${userId}`);
    const userName = userRadio ? userRadio.nextElementSibling.querySelector('.fw-medium').textContent.replace(/Internal|External/g, '').trim() : 'User';
    
    const alertHtml = `
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h6 class="alert-heading">⚠️ Service Required</h6>
            <p class="mb-2">Task Name (Service) must be selected before selecting ${userName}.</p>
            <hr>
            <p class="mb-0"><strong>Steps:</strong></p>
            <ol class="mb-0">
                <li>First, select a service from the "Task Name" dropdown</li>
                <li>Then, select a user</li>
                <li>Finally, assign skills to the user</li>
            </ol>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    // Remove any existing alerts
    const existingAlerts = document.querySelectorAll('.alert');
    existingAlerts.forEach(alert => alert.remove());
    
    // Add new alert
    document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
    
    // Scroll to top to show the alert
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Load equipment options for a specific user (only their skills) - Edit Form
function loadEditUserEquipmentOptions(taskIndex, userId) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    const userEquipmentCheckboxes = document.getElementById(`edit-user-equipment-checkboxes-${taskIndex}-${userId}`);
    if (!userEquipmentCheckboxes) return;
    
    // Find the user's skill data from the current display
    const userCard = document.getElementById(`edit_user_${taskIndex}_${userId}`).closest('.user-card');
    const skillBadges = userCard.querySelectorAll('.skill-badges-container .badge');
    
    let userSkills = [];
    skillBadges.forEach(badge => {
        const skillText = badge.textContent.trim();
        
        if (skillText.includes('📋')) {
            // Service skill: "📋 Laravel Development: advanced"
            const serviceName = skillText.replace('📋', '').split(':')[0].trim();
            userSkills.push({
                type: 'service',
                name: serviceName,
                level: skillText.split(':')[1]?.trim() || ''
            });
        } else if (skillText.includes('⚙️')) {
            // Equipment skill: "⚙️ Linux server: intermediate"
            const equipmentName = skillText.replace('⚙️', '').split(':')[0].trim();
            userSkills.push({
                type: 'equipment',
                name: equipmentName,
                level: skillText.split(':')[1]?.trim() || ''
            });
        }
    });
    
    if (userSkills.length === 0) {
        userEquipmentCheckboxes.innerHTML = '<small class="text-muted">No skills available for task assignment</small>';
        return;
    }
    
    // Create checkboxes for user's actual skills
    let skillsHtml = '';
    userSkills.forEach((skill, index) => {
        const skillIcon = skill.type === 'service' ? '📋' : '⚙️';
        const skillBadgeClass = getSkillLevelBadgeClass(skill.level);
        
        skillsHtml += `
            <div class="form-check form-check-sm mb-1">
                <input class="form-check-input" type="checkbox" 
                       name="work_plan[${taskIndex}][user_skills][${userId}][]" 
                       value="${skill.name}" 
                       id="edit_user_skill_${taskIndex}_${userId}_${index}">
                <label class="form-check-label text-sm" for="edit_user_skill_${taskIndex}_${userId}_${index}">
                    ${skillIcon} ${skill.name} (${skill.level})
                </label>
            </div>
        `;
    });
    
    userEquipmentCheckboxes.innerHTML = skillsHtml;
}

// Update users when equipment selection changes (Edit Form)
function updateEditUsersOnEquipmentChange(taskIndex) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Get the equipment data from the service selection
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    if (!taskNameSelect || !taskNameSelect.value) {
        clearEditAssignedUsers(taskIndex);
        return;
    }
    
    const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
    const equipmentData = selectedOption.getAttribute('data-equipment');
    
    // Parse equipment data
    let equipments = [];
    if (equipmentData && equipmentData !== '[]') {
        try {
            equipments = JSON.parse(equipmentData);
        } catch (e) {
            console.log('Error parsing equipment data:', e);
        }
    }
    
    // Always load users if service is selected, even if no equipment is selected
    // Service alone is enough to load users
    loadEditAssignedUsers(taskIndex, equipments);
}

// Clear assigned users display - Edit Form
function clearEditAssignedUsers(taskIndex) {
    const internalUsersDisplay = document.getElementById(`edit-internal-users-display-${taskIndex}`);
    const externalUsersDisplay = document.getElementById(`edit-external-users-display-${taskIndex}`);
    const nearbyUsersDisplay = document.getElementById(`edit-nearby-users-display-${taskIndex}`);
    
    if (internalUsersDisplay) {
        internalUsersDisplay.innerHTML =
            '<small class="text-muted">Select service and equipment to see internal users</small>';
    }
    
    if (externalUsersDisplay) {
        externalUsersDisplay.innerHTML =
            '<small class="text-muted">Select service and equipment to see external resources</small>';
    }
    
    if (nearbyUsersDisplay) {
        nearbyUsersDisplay.innerHTML =
            '<small class="text-muted">Select workstation to see nearby resources</small>';
    }
    
    // Reset column visibility
    const internalResourcesCol = document.getElementById(`edit-internal-resources-col-${taskIndex}`);
    const externalResourcesCol = document.getElementById(`edit-external-resources-col-${taskIndex}`);
    const nearbyResourcesCol = document.getElementById(`edit-nearby-resources-col-${taskIndex}`);
    
    if (internalResourcesCol) {
        internalResourcesCol.style.display = 'block';
        internalResourcesCol.className = 'col-md-6';
    }
    
    if (externalResourcesCol) {
        externalResourcesCol.style.display = 'block';
        externalResourcesCol.className = 'col-md-6';
    }
    
    if (nearbyResourcesCol) {
        nearbyResourcesCol.style.display = 'none';
    }
}

// Load resources and equipment for existing tasks
function loadExistingTaskResources() {
    const container = document.getElementById('edit-work-plan-tasks');
    if (!container) return;
    
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    console.log('Loading resources for', tasks.length, 'existing tasks');
    
    tasks.forEach((task, index) => {
        const taskNameSelect = task.querySelector('select[name*="[task_name]"]');
        if (taskNameSelect && taskNameSelect.value) {
            console.log(`Task ${index} has service: ${taskNameSelect.value}`);
            
            // Get service data from selected option
            const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
            const equipmentData = selectedOption.getAttribute('data-equipment');
            const serviceId = selectedOption.getAttribute('data-service-id');
            const plannedHours = selectedOption.getAttribute('data-planned-hours');
            
            console.log(`Task ${index} - Service ID: ${serviceId}, Equipment data:`, equipmentData);
            
            // Populate required hours - use planned_hours if available and > 0, otherwise default to 8
            const requiredHoursInput = task.querySelector('input[name*="[required_hours]"]');
            if (requiredHoursInput) {
                let hoursToSet = 8; // Default value when planned_hours is 0 or empty
                
                // Parse planned hours - handle 0, empty string, null, undefined
                let plannedHoursNum = 0;
                if (plannedHours !== null && plannedHours !== undefined && plannedHours !== '' && plannedHours !== 'null') {
                    plannedHoursNum = parseFloat(plannedHours);
                    if (isNaN(plannedHoursNum) || plannedHoursNum < 0) {
                        plannedHoursNum = 0;
                    }
                }
                
                // If planned hours > 0, use it; otherwise use default 8
                if (plannedHoursNum > 0) {
                    hoursToSet = plannedHoursNum;
                }
                
                // Always set the value when service is selected (if field is empty or if planned_hours is 0/empty)
                const currentValue = requiredHoursInput.value ? requiredHoursInput.value.trim() : '';
                if (!currentValue || currentValue === '' || plannedHoursNum === 0) {
                    requiredHoursInput.value = hoursToSet;
                    // Trigger change event to update end date and budget
                    requiredHoursInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
            
            // Load equipment display first (does not call loadEditAssignedUsers when called from here - we call it after restoring equipment)
            updateEditTaskEquipment(index);
            
            // Restore equipment checkboxes then load users (short delay so equipment checkboxes exist in DOM)
            setTimeout(() => {
                // Get selected equipment IDs from task data
                const taskData = @json($workPlan);
                let selectedEquipmentIds = [];
                
                if (taskData[index] && taskData[index].equipment_ids && Array.isArray(taskData[index].equipment_ids)) {
                    selectedEquipmentIds = taskData[index].equipment_ids;
                }
                
                console.log(`Task ${index} - Selected equipment IDs from data:`, selectedEquipmentIds);
                
                // Restore equipment checkboxes first so loadEditAssignedUsers gets correct selection
                if (selectedEquipmentIds.length > 0) {
                    selectedEquipmentIds.forEach(equipmentId => {
                        const equipmentCheckbox = document.getElementById(`edit_equipment_${index}_${equipmentId}`);
                        if (equipmentCheckbox) {
                            equipmentCheckbox.checked = true;
                            console.log(`✓ Equipment ${equipmentId} checked for task ${index}`);
                        }
                    });
                }
                
                // Parse equipment data for loadEditAssignedUsers
                let equipments = [];
                if (equipmentData && equipmentData !== '[]') {
                    try {
                        equipments = JSON.parse(equipmentData);
                    } catch (e) {
                        console.error('Error parsing equipment data:', e);
                    }
                }
                
                // Load assigned users once (with restored equipment); restoreTaskResourceSelections runs in loadEditAssignedUsers .then
                if (serviceId) {
                    console.log(`Loading users for task ${index} with service ID ${serviceId}`);
                    loadEditAssignedUsers(index, equipments);
                } else {
                    setTimeout(() => {
                        restoreTaskResourceSelections(index);
                        calculateEditTotalBudget();
                    }, 500);
                }
            }, 100);
        } else {
            console.log(`Task ${index} has no service selected`);
        }
    });
}

// When assigned user is not in the API list (e.g. skill filter / deactivated), preserve assignment via hidden input so save keeps it
function preserveAssignedUserHiddenInput(taskIndex, userId, uniqueAssignedUserIds) {
    const taskEl = document.getElementById(`task-${taskIndex}`);
    if (!taskEl) return;
    const name = uniqueAssignedUserIds.length === 1
        ? `work_plan[${taskIndex}][assigned_user_id]`
        : `work_plan[${taskIndex}][assigned_user_ids][]`;
    const id = `edit_assigned_user_hidden_${taskIndex}_${userId}`;
    if (document.getElementById(id)) return; // already added
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = name;
    hidden.value = userId;
    hidden.id = id;
    taskEl.appendChild(hidden);
    // Show a small notice once per task so user knows assignment is preserved
    const internalCol = document.getElementById(`edit-internal-resources-col-${taskIndex}`);
    const externalCol = document.getElementById(`edit-external-resources-col-${taskIndex}`);
    const target = (internalCol && internalCol.querySelector('.assigned-users-display')) ? internalCol.querySelector('.assigned-users-display') : (externalCol && externalCol.querySelector('.assigned-users-display')) ? externalCol.querySelector('.assigned-users-display') : null;
    if (target && !target.querySelector('.assigned-user-preserved-notice')) {
        const notice = document.createElement('div');
        notice.className = 'alert alert-warning py-2 px-2 mb-2 small assigned-user-preserved-notice';
        notice.innerHTML = 'One or more assigned users are not in the current list (e.g. skill filter or inactive). Their assignment will be kept on save.';
        target.insertBefore(notice, target.firstChild);
    }
}

// Restore resource selections for a specific task
function restoreTaskResourceSelections(taskIndex) {
    // Get task data from server-side data
    const taskData = @json($workPlan);
    
    if (!taskData || !taskData[taskIndex]) {
        console.log(`No task data found for index ${taskIndex}`);
        return;
    }
    
    const task = taskData[taskIndex];
    console.log(`Restoring selections for task ${taskIndex}:`, task);
    
    // Restore equipment selections
    if (task.equipment_ids && Array.isArray(task.equipment_ids)) {
        console.log(`Restoring equipment for task ${taskIndex}:`, task.equipment_ids);
        task.equipment_ids.forEach(equipmentId => {
            const equipmentCheckbox = document.getElementById(`edit_equipment_${taskIndex}_${equipmentId}`);
            if (equipmentCheckbox) {
                equipmentCheckbox.checked = true;
                console.log(`✓ Equipment ${equipmentId} selected for task ${taskIndex}`);
            } else {
                console.log(`✗ Equipment checkbox not found: edit_equipment_${taskIndex}_${equipmentId}`);
            }
        });
    }
    
    // Restore user selection - support both single and multiple (normalize to numbers for consistent ID matching)
    const assignedUserIds = [];
    if (task.assigned_user_id != null && task.assigned_user_id !== '') {
        assignedUserIds.push(parseInt(task.assigned_user_id, 10));
    }
    if (task.assigned_user_ids && Array.isArray(task.assigned_user_ids)) {
        task.assigned_user_ids.forEach(id => assignedUserIds.push(parseInt(id, 10)));
    }
    const uniqueAssignedUserIds = [...new Set(assignedUserIds)].filter(n => !isNaN(n));
    
    if (uniqueAssignedUserIds.length > 0) {
        console.log(`Restoring users for task ${taskIndex}:`, uniqueAssignedUserIds);
        
        // Wait a bit more to ensure user checkboxes/radios are rendered
        setTimeout(() => {
            uniqueAssignedUserIds.forEach(userId => {
                // Try to find the input by ID (works for both checkbox and radio)
                let userCheckbox = document.getElementById(`edit_user_${taskIndex}_${userId}`);
                
                // If not found by ID, try to find by name and value
                if (!userCheckbox) {
                    // Try checkbox name first (multiple selection)
                    const checkboxInputs = document.querySelectorAll(`input[name="work_plan[${taskIndex}][assigned_user_ids][]"][value="${userId}"]`);
                    if (checkboxInputs.length > 0) {
                        userCheckbox = checkboxInputs[0];
                    } else {
                        // Try radio name (single selection)
                        const radioInputs = document.querySelectorAll(`input[name="work_plan[${taskIndex}][assigned_user_id]"][value="${userId}"]`);
                        if (radioInputs.length > 0) {
                            userCheckbox = radioInputs[0];
                        }
                    }
                }
                
                if (userCheckbox) {
                    userCheckbox.checked = true;
                    console.log(`✓ User ${userId} selected for task ${taskIndex} (type: ${userCheckbox.type})`);
                    
                    // Trigger change event to update UI
                    userCheckbox.dispatchEvent(new Event('change', { bubbles: true }));
                    
                    // Trigger user equipment selection to show skills
                    toggleEditUserEquipmentSelection(taskIndex, parseInt(userId), true);
                    
                    // Restore user skills after a delay (support both string and number keys in user_skills)
                    setTimeout(() => {
                        const userSkills = task.user_skills && (task.user_skills[userId] ?? task.user_skills[String(userId)]);
                        if (userSkills && Array.isArray(userSkills)) {
                            console.log(`Restoring user skills for task ${taskIndex}, user ${userId}:`, userSkills);
                            userSkills.forEach(skillName => {
                                const skillCheckboxes = document.querySelectorAll(`input[name*="[user_skills][${userId}]"]`);
                                skillCheckboxes.forEach(cb => {
                                    if (cb.value === skillName || cb.value === String(skillName)) {
                                        cb.checked = true;
                                        console.log(`✓ Skill ${skillName} selected for user ${userId}`);
                                    }
                                });
                            });
                        }
                    }, 800);
                } else {
                    console.log(`✗ User input not found: edit_user_${taskIndex}_${userId}. Retrying...`);
                    // Retry after a longer delay
                    setTimeout(() => {
                        const retryUserInput = document.getElementById(`edit_user_${taskIndex}_${userId}`);
                        if (retryUserInput) {
                            retryUserInput.checked = true;
                            retryUserInput.dispatchEvent(new Event('change', { bubbles: true }));
                            toggleEditUserEquipmentSelection(taskIndex, parseInt(userId), true);
                        } else {
                            console.log(`✗ User input still not found after retry: edit_user_${taskIndex}_${userId} – preserving assignment via hidden input`);
                            // Assigned user not in API list (e.g. skill filter, deactivated, or wrong list). Preserve assignment so it is not lost on save.
                            preserveAssignedUserHiddenInput(taskIndex, userId, uniqueAssignedUserIds);
                        }
                    }, 2000);
                }
            });
            
            // Calculate budget after all users are selected
            setTimeout(() => {
                calculateEditTotalBudget();
            }, 1000);
        }, 1000);
    }
    
    // Restore external user selections
    if (task.external_user_ids && Array.isArray(task.external_user_ids)) {
        console.log(`Restoring external users for task ${taskIndex}:`, task.external_user_ids);
        task.external_user_ids.forEach(userId => {
            const externalUserCheckbox = document.getElementById(`edit_external_user_${taskIndex}_${userId}`);
            if (externalUserCheckbox) {
                externalUserCheckbox.checked = true;
                console.log(`✓ External user ${userId} selected for task ${taskIndex}`);
            } else {
                console.log(`✗ External user checkbox not found: edit_external_user_${taskIndex}_${userId}`);
            }
        });
    }
}


// ---------- BUDGET AND MARGIN FUNCTIONS ----------
// Calculate and update total budget for edit form
function calculateEditTotalBudget() {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    let totalCost = 0;
    let budgetBreakdown = [];

    tasks.forEach((task, taskIndex) => {
        // Get required hours
        const hoursInput = task.querySelector('input[name*="[required_hours]"]');
        const hours = hoursInput ? parseFloat(hoursInput.value) || 0 : 0;

        // Get assigned user(s) - support both single and multiple selection
        const assignedUserRadio = task.querySelector('input[name*="[assigned_user_id]"]:checked');
        const assignedUserCheckboxes = task.querySelectorAll('input[name*="[assigned_user_ids][]"]:checked');
        
        if (hours > 0) {
            let usersToCalculate = [];
            
            if (assignedUserRadio) {
                // Single user selection
                usersToCalculate.push(assignedUserRadio);
            } else if (assignedUserCheckboxes.length > 0) {
                // Multiple user selection
                usersToCalculate = Array.from(assignedUserCheckboxes);
            }
            
            // Calculate cost for each selected user
            usersToCalculate.forEach(userInput => {
                // Get user hourly rate from the display
                const userCard = userInput.closest('.user-card');
                const userLabel = userCard ? userCard.querySelector('label[for="' + userInput.id + '"]') : 
                                  (userInput.nextElementSibling && userInput.nextElementSibling.tagName === 'LABEL' ? userInput.nextElementSibling : null);
                const rateElement = userLabel ? userLabel.querySelector('.text-success.fw-semibold') : null;
                if (rateElement) {
                    let rateText = rateElement.textContent.trim();
                    
                    // Remove /hr suffix if present
                    rateText = rateText.replace(/\/hr$/i, '');
                    
                    // Handle "Not set" case
                    if (rateText.toLowerCase().includes('not set') || rateText === '') {
                        console.warn(`User rate not set for task ${taskIndex + 1}`);
                        // Skip this user in budget calculation
                    } else {
                        // Remove all currency symbols, commas, and spaces, then parse
                        // This handles formats like: $50.00, $1,234.56, €50.00, etc.
                        const cleanedRate = rateText.replace(/[^\d.]/g, '');
                        const rate = parseFloat(cleanedRate) || 0;
                        
                        if (rate > 0) {
                            const taskCost = hours * rate;
                            totalCost += taskCost;

                            // Get task name
                            const taskNameSelect = task.querySelector('select[name*="[task_name]"]');
                            const taskName = taskNameSelect ? taskNameSelect.value : `Task ${taskIndex + 1}`;
                            const userName = userLabel.querySelector('.fw-medium') ? 
                                userLabel.querySelector('.fw-medium').textContent.replace(/Internal|External/g, '').trim() : 
                                'Unknown User';

                            // Check if task is locked
                            const isLocked = task.classList.contains('locked');
                            
                            budgetBreakdown.push({
                                task: taskName,
                                user: userName,
                                hours: hours,
                                rate: rate,
                                cost: taskCost,
                                isLocked: isLocked
                            });
                        } else {
                            console.warn(`Invalid rate (${rateText}) for task ${taskIndex + 1}`);
                        }
                    }
                } else {
                    console.warn(`Rate element not found for user in task ${taskIndex + 1}`);
                }
            });
        }
    });

    // Get margin percentages
    const projectManagerMargin = parseFloat(document.getElementById('editProjectManagerMargin')?.value || 0);
    const riskAllocation = parseFloat(document.getElementById('editRiskAllocation')?.value || 0);
    
    // Calculate total margin percentage (combined PM and Risk margins)
    const totalMarginPercentage = projectManagerMargin + riskAllocation;
    
    // Calculate budget using proper margin formula: cost / (1 - margin/100)
    // This ensures the margin is a percentage of the final price, not the cost
    let totalBudgetWithMargins = totalCost;
    let totalMarginAmount = 0;
    
    if (totalMarginPercentage > 0 && totalMarginPercentage < 100) {
        totalBudgetWithMargins = totalCost / (1 - totalMarginPercentage / 100);
        totalMarginAmount = totalBudgetWithMargins - totalCost;
    } else if (totalMarginPercentage >= 100) {
        // Prevent division by zero or negative values
        totalBudgetWithMargins = totalCost;
        totalMarginAmount = 0;
    }

    // Update total budget display
    const totalBudgetInput = document.getElementById('editTotalBudget');
    if (totalBudgetInput) {
        totalBudgetInput.value = CURRENCY_SYMBOL + totalBudgetWithMargins.toFixed(2);
    }
    
    // Calculate and update selling price
    calculateEditSellingPrice();

    // Update budget breakdown
    const budgetBreakdownDiv = document.getElementById('editBudgetBreakdown');
    if (budgetBreakdownDiv) {
        if (budgetBreakdown.length === 0) {
            budgetBreakdownDiv.innerHTML = '<small class="text-muted">No tasks added yet</small>';
        } else {
            let breakdownHtml = '';
            budgetBreakdown.forEach(item => {
                const lockIcon = item.isLocked ? '<iconify-icon icon="mdi:lock" class="text-success me-1"></iconify-icon>' : '';
                const lockClass = item.isLocked ? 'bg-light border-success' : '';
                
                breakdownHtml += `
                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 border-bottom ${lockClass}">
                        <div>
                            <div class="fw-medium text-sm">${lockIcon}${item.task}</div>
                            <small class="text-muted">${item.user} - ${item.hours}h @ ${CURRENCY_SYMBOL}${item.rate}/hr</small>
                        </div>
                        <div class="fw-semibold text-success">${CURRENCY_SYMBOL}${item.cost.toFixed(2)}</div>
                    </div>
                `;
            });
            
            // Add margin breakdown
            if (totalMarginAmount > 0) {
                breakdownHtml += `
                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 border-bottom bg-light">
                        <div>
                            <div class="fw-medium text-sm">Project Manager Margin (${projectManagerMargin}%)</div>
                            <small class="text-muted">Risk Allocation (${riskAllocation}%)</small>
                        </div>
                        <div class="fw-semibold text-warning">${CURRENCY_SYMBOL}${totalMarginAmount.toFixed(2)}</div>
                    </div>
                `;
            }
            
            breakdownHtml += `
                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                    <div class="fw-bold">Total Project Budget:</div>
                    <div class="fw-bold text-primary fs-5">${CURRENCY_SYMBOL}${totalBudgetWithMargins.toFixed(2)}</div>
                </div>
            `;
            budgetBreakdownDiv.innerHTML = breakdownHtml;
        }
    }
}

// Calculate selling price based on budget and margins for edit form
function calculateEditSellingPrice() {
    // Get current budget from the total budget input (which now includes PM and Risk margins)
    const totalBudgetInput = document.getElementById('editTotalBudget');
    let budget = 0;
    
    if (totalBudgetInput && totalBudgetInput.value) {
        // Extract numeric value from currency format (remove currency symbol and commas)
        const budgetText = totalBudgetInput.value.replace(new RegExp(`[${CURRENCY_SYMBOL.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')},]`, 'g'), '');
        budget = parseFloat(budgetText) || 0;
    }
    
    // Get selling margin percentage (PM and Risk margins are already included in budget)
    const sellingMargin = parseFloat(document.getElementById('editSellingMargin')?.value || 0);
    
    // Calculate selling price using proper margin formula: budget / (1 - margin/100)
    // This ensures the margin is a percentage of the final selling price, not the budget
    let sellingPrice = budget;
    
    if (sellingMargin > 0 && sellingMargin < 100) {
        sellingPrice = budget / (1 - sellingMargin / 100);
    } else if (sellingMargin >= 100) {
        // Prevent division by zero or negative values
        sellingPrice = budget;
    }
    
    // Update selling price input field
    const sellingPriceInput = document.getElementById('editSellingPriceInput');
    if (sellingPriceInput) {
        sellingPriceInput.value = CURRENCY_SYMBOL + sellingPrice.toFixed(2);
        
        // Add visual feedback for different margin levels
        sellingPriceInput.style.borderColor = '#28a745';
        if (sellingMargin > 30) {
            sellingPriceInput.style.borderColor = '#ffc107';
        }
        if (sellingMargin > 50) {
            sellingPriceInput.style.borderColor = '#dc3545';
        }
    }
}

// Sync project start and end dates with tasks for edit form
function syncEditProjectDatesWithTasks() {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const projectStartDateInput = document.getElementById('editProjectStartDate');
    const projectEndDateInput = document.getElementById('editProjectEndDate');
    
    if (!projectStartDateInput || !projectEndDateInput) return;
    
    if (tasks.length === 0) {
        // No tasks, keep existing dates or clear them
        return;
    }
    
    // Get first task's start date
    const firstTask = tasks[0];
    const firstTaskStartDate = firstTask.querySelector('input[name*="[start_date]"]')?.value;
    
    if (firstTaskStartDate) {
        projectStartDateInput.value = firstTaskStartDate;
    }
    
    // Get last task's end date
    const lastTask = tasks[tasks.length - 1];
    const lastTaskEndDate = lastTask.querySelector('input[name*="[end_date]"]')?.value;
    
    if (lastTaskEndDate) {
        projectEndDateInput.value = lastTaskEndDate;
    }
}

// Recreate all tasks with new start date for edit form
function recreateAllEditTasksWithNewStartDate(newStartDate) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    
    if (tasks.length === 0) return;
    
    // Store task data before clearing
    const taskData = [];
    tasks.forEach((task, index) => {
        const taskDataItem = {
            taskName: task.querySelector('input[name*="[task_name]"]')?.value || '',
            requiredHours: task.querySelector('input[name*="[required_hours]"]')?.value || '',
            jobName: task.querySelector('input[name*="[job_name]"]')?.value || '',
            notes: task.querySelector('input[name*="[notes]"]')?.value || '',
            predecessors: task.querySelector('input[name*="[predecessors]"]')?.value || '',
            assignedUserId: task.querySelector('select[name*="[assigned_user_id]"]')?.value || '',
            equipmentIds: Array.from(task.querySelectorAll('select[name*="[equipment_ids]"] option:checked')).map(option => option.value)
        };
        
        taskData.push(taskDataItem);
    });
    
    // Clear all tasks
    container.innerHTML = '';
    
    // Recreate tasks with new start date
    taskData.forEach((data, index) => {
        addEditWorkPlanTask();
        
        // Get the newly created task
        const newTasks = container.querySelectorAll('.edit-work-plan-task');
        const newTask = newTasks[newTasks.length - 1];
        
        // Restore task data
        if (data.taskName) {
            const taskNameInput = newTask.querySelector('input[name*="[task_name]"]');
            taskNameInput.value = data.taskName;
        }
        
        if (data.requiredHours) {
            const hoursInput = newTask.querySelector('input[name*="[required_hours]"]');
            hoursInput.value = data.requiredHours;
        }
        
        if (data.jobName) {
            const jobNameInput = newTask.querySelector('input[name*="[job_name]"]');
            jobNameInput.value = data.jobName;
        }
        
        if (data.notes) {
            const notesInput = newTask.querySelector('input[name*="[notes]"]');
            notesInput.value = data.notes;
        }
        
        if (data.predecessors) {
            const predecessorsInput = newTask.querySelector('input[name*="[predecessors]"]');
            predecessorsInput.value = data.predecessors;
        }
        
        if (data.assignedUserId) {
            const assignedUserSelect = newTask.querySelector('select[name*="[assigned_user_id]"]');
            if (assignedUserSelect) {
                assignedUserSelect.value = data.assignedUserId;
            }
        }
        
        if (data.equipmentIds && data.equipmentIds.length > 0) {
            const equipmentSelect = newTask.querySelector('select[name*="[equipment_ids]"]');
            if (equipmentSelect) {
                data.equipmentIds.forEach(equipmentId => {
                    const option = equipmentSelect.querySelector(`option[value="${equipmentId}"]`);
                    if (option) {
                        option.selected = true;
                    }
                });
            }
        }
        
        // Set start date based on new project start date
        const startDateInput = newTask.querySelector('input[name*="[start_date]"]');
        if (index === 0) {
            // First task uses the new project start date
            startDateInput.value = newStartDate;
        } else {
            // Calculate start date based on previous task's end date
            const previousTask = newTasks[newTasks.length - 2];
            const previousEndDate = previousTask.querySelector('input[name*="[end_date]"]')?.value;
            if (previousEndDate) {
                const nextDay = new Date(previousEndDate);
                nextDay.setDate(nextDay.getDate() + 1);
                startDateInput.value = nextDay.toISOString().split('T')[0];
            }
        }
        
        // Update end date
        updateEditEndDate(index);
    });
    
    // Show success message
    const alertHtml = `
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>✓ Tasks Recreated!</strong> All ${taskData.length} tasks have been recreated with the new start date.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
}

// ---------- CORE FUNCTIONS ----------
function generateNumericJobKey() {
  // Generate a numeric job key based on current task count
  const container = document.getElementById('edit-work-plan-tasks');
  const taskCount = container ? container.querySelectorAll('.edit-work-plan-task').length : 0;
  const jobNumber = (taskCount + 1).toString().padStart(3, '0');
  return `Job-${jobNumber}`;
}

function getEditMinDate() {
  // Return today's date as minimum selectable date for edit form
  return new Date().toISOString().split('T')[0];
}

function getEditSuggestedStartDate(taskIndex) {
  // Get suggested start date based on previous task's end date for edit form
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  
  if (taskIndex === 0) {
    // First task - use today's date
    return new Date().toISOString().split('T')[0];
  }
  
  // Get previous task's end date
  const previousTask = tasks[taskIndex - 1];
  if (previousTask) {
    const previousEndDate = previousTask.querySelector('input[name*="[end_date]"]')?.value;
    if (previousEndDate) {
      // Set start date to day after previous task's end date
      const nextDay = new Date(previousEndDate);
      nextDay.setDate(nextDay.getDate() + 1);
      return nextDay.toISOString().split('T')[0];
    }
  }
  
  // Fallback to today's date
  return new Date().toISOString().split('T')[0];
}

// Reload users when start date changes to check availability
function reloadEditUsersOnDateChange(taskIndex) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Check if service is selected
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    if (!taskNameSelect || !taskNameSelect.value) {
        return; // Don't reload if no service selected
    }
    
    // Get currently selected user before reloading
    const currentlySelectedUserRadio = currentTask.querySelector('input[name*="[assigned_user_id]"]:checked');
    const currentlySelectedUserId = currentlySelectedUserRadio ? currentlySelectedUserRadio.value : null;
    const currentlySelectedUserName = currentlySelectedUserRadio ? 
        currentlySelectedUserRadio.nextElementSibling.querySelector('.fw-medium')?.textContent.replace(/Internal|External/g, '').trim() : null;
    
    // Get selected equipment
    const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
    const selectedEquipmentIds = Array.from(selectedEquipmentCheckboxes).map(cb => parseInt(cb.value));
    
    // Reload users with updated availability check
    loadEditAssignedUsers(taskIndex, selectedEquipmentIds);
    
    // After users are loaded, check if previously selected user is now unavailable
    // Wait for users to load (loadEditAssignedUsers has internal timeouts, so we wait a bit longer)
    if (currentlySelectedUserId) {
        setTimeout(() => {
            const userRadioAfterReload = document.getElementById(`edit_user_${taskIndex}_${currentlySelectedUserId}`);
            if (userRadioAfterReload) {
                // Check if user is now disabled (unavailable)
                if (userRadioAfterReload.disabled) {
                    // Uncheck the user
                    userRadioAfterReload.checked = false;
                    
                    // Show warning notification
                    const userName = currentlySelectedUserName || 'Selected user';
                    showEditNotification(
                        `⚠️ Warning: ${userName} is  unavailable . selecct another resource.`,
                        'warning'
                    );
                }
            }
        }, 2000); // Wait for loadEditAssignedUsers to complete (it has internal timeouts)
    }
}

function updateEditEndDate(taskIndex) {
  // Calculate end date based on start date and required hours for edit form
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  const currentTask = tasks[taskIndex];
  
  if (!currentTask) return;
  
  const startDateInput = currentTask.querySelector('input[name*="[start_date]"]');
  const endDateInput = currentTask.querySelector('input[name*="[end_date]"]');
  const hoursInput = currentTask.querySelector('input[name*="[required_hours]"]');
  
  if (startDateInput && endDateInput) {
    // Update end date min to be same as start date
    endDateInput.min = startDateInput.value;
    
    if (hoursInput && startDateInput.value && hoursInput.value) {
      const startDate = new Date(startDateInput.value);
      const hours = parseFloat(hoursInput.value);
      
      // Calculate working days (assuming 8 hours per day)
      const workingDays = Math.ceil(hours / 8);
      
      // Calculate end date
      const endDate = new Date(startDate);
      endDate.setDate(endDate.getDate() + workingDays - 1);
      
      endDateInput.value = endDate.toISOString().split('T')[0];
      
      // Check for conflicts with dependent tasks before updating
      checkDependentTasksConflicts(taskIndex);
      
      // Update next task's start date if it exists
      updateEditNextTaskStartDate(taskIndex);
    }
    
    // Sync project dates with tasks
    syncEditProjectDatesWithTasks();
  }
}

// Check for conflicts with predecessor task
function checkPredecessorConflict(taskIndex) {
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  const currentTask = tasks[taskIndex];
  
  if (!currentTask) return;
  
  const predecessorsSelect = currentTask.querySelector('select[name*="[predecessors]"]');
  const startDateInput = currentTask.querySelector('input[name*="[start_date]"]');
  
  if (!predecessorsSelect || !predecessorsSelect.value || !startDateInput || !startDateInput.value) {
    return; // No predecessor or no start date
  }
  
  const predecessorIndex = parseInt(predecessorsSelect.value) - 1;
  const predecessorTask = tasks[predecessorIndex];
  
  if (!predecessorTask) return;
  
  const predecessorEndDateInput = predecessorTask.querySelector('input[name*="[end_date]"]');
  const predecessorEndDate = predecessorEndDateInput ? predecessorEndDateInput.value : null;
  
  if (!predecessorEndDate) return;
  
  const currentStartDate = new Date(startDateInput.value);
  const predecessorEnd = new Date(predecessorEndDate);
  
  // Expected start date (day after predecessor's end date)
  const expectedStartDate = new Date(predecessorEnd);
  expectedStartDate.setDate(expectedStartDate.getDate() + 1);
  
  // Check if current start date is before or equal to predecessor's end date
  if (currentStartDate <= predecessorEnd) {
    // Conflict detected
    const predecessorTaskNameSelect = predecessorTask.querySelector('select[name*="[task_name]"]');
    const predecessorTaskName = predecessorTaskNameSelect ? predecessorTaskNameSelect.value : `Task ${predecessorIndex + 1}`;
    const currentTaskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    const currentTaskName = currentTaskNameSelect ? currentTaskNameSelect.value : `Task ${taskIndex + 1}`;
    
    const conflictMessage = `
      <strong>⚠️ Predecessor Conflict Detected!</strong><br>
      Task "${currentTaskName}" start date is before or equal to predecessor task "${predecessorTaskName}" end date.<br><br>
      - Predecessor End Date: <span class="text-danger">${predecessorEndDate}</span><br>
      - Current Start Date: <span class="text-danger">${startDateInput.value}</span><br>
      - Required Start Date: <span class="text-success">${expectedStartDate.toISOString().split('T')[0]}</span><br><br>
      <strong>Solution:</strong> Set the start date to ${expectedStartDate.toISOString().split('T')[0]} or later.
    `;
    
    showPredecessorConflictNotification(taskIndex, predecessorIndex, expectedStartDate.toISOString().split('T')[0], conflictMessage);
  }
}

// Show notification for predecessor conflict
function showPredecessorConflictNotification(taskIndex, predecessorIndex, expectedStartDate, message) {
  // Remove any existing predecessor conflict notifications
  const existingNotifications = document.querySelectorAll('.predecessor-conflict-notification');
  existingNotifications.forEach(notif => notif.remove());
  
  const notificationHtml = `
    <div class="alert alert-danger alert-dismissible fade show predecessor-conflict-notification" role="alert" style="margin-bottom: 20px;">
      ${message}
      <hr>
      <div class="d-flex gap-2 mt-2">
        <button type="button" class="btn btn-primary btn-sm" onclick="fixPredecessorConflict(${taskIndex}, '${expectedStartDate}')">
          <iconify-icon icon="lucide:refresh-cw"></iconify-icon>
          Auto-Fix Start Date
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="alert">
          <iconify-icon icon="lucide:x"></iconify-icon>
          Dismiss
        </button>
      </div>
    </div>
  `;
  
  // Insert notification at the top of the form
  const form = document.getElementById('editProjectForm');
  if (form) {
    form.insertAdjacentHTML('afterbegin', notificationHtml);
    
    // Scroll to notification
    const notification = document.querySelector('.predecessor-conflict-notification');
    if (notification) {
      setTimeout(() => {
        notification.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }, 100);
    }
  }
}

// Auto-fix predecessor conflict
function fixPredecessorConflict(taskIndex, expectedStartDate) {
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  const currentTask = tasks[taskIndex];
  
  if (!currentTask) return;
  
  const startDateInput = currentTask.querySelector('input[name*="[start_date]"]');
  const endDateInput = currentTask.querySelector('input[name*="[end_date]"]');
  
  if (startDateInput) {
    const oldStartDate = startDateInput.value;
    startDateInput.value = expectedStartDate;
    startDateInput.min = expectedStartDate;
    
    // Update end date based on new start date
    if (endDateInput) {
      endDateInput.min = expectedStartDate;
      updateEditEndDate(taskIndex);
    }
    
    // Check if date actually changed and reload resources for availability check
    if (oldStartDate !== expectedStartDate) {
      // Reload users/resources to check availability with new dates
      setTimeout(() => {
        reloadEditUsersOnDateChange(taskIndex);
      }, 300);
    }
    
    // Remove conflict notification
    const notifications = document.querySelectorAll('.predecessor-conflict-notification');
    notifications.forEach(notif => notif.remove());
    
    // Show success message
    showEditNotification('✓ Task ki start date successfully update ho gayi hai! Resource availability check kar rahe hain...', 'success');
    
    // Sync project dates
    syncEditProjectDatesWithTasks();
    
    // Show additional notification after resource check
    setTimeout(() => {
      showEditNotification('Resource availability check complete. Agar koi resource unavailable hai to wo disabled dikhayi jayegi.', 'info');
    }, 2000);
  }
}

// Check for conflicts with dependent tasks
function checkDependentTasksConflicts(taskIndex) {
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  const currentTask = tasks[taskIndex];
  
  if (!currentTask) return;
  
  const currentEndDateInput = currentTask.querySelector('input[name*="[end_date]"]');
  const currentEndDate = currentEndDateInput ? currentEndDateInput.value : null;
  
  if (!currentEndDate) return;
  
  // Find all tasks that have this task as a predecessor
  const dependentTasks = [];
  tasks.forEach((task, index) => {
    if (index === taskIndex) return; // Skip current task
    
    const predecessorsSelect = task.querySelector('select[name*="[predecessors]"]');
    if (predecessorsSelect && predecessorsSelect.value) {
      const predecessorIndex = parseInt(predecessorsSelect.value) - 1;
      if (predecessorIndex === taskIndex) {
        // This task depends on the current task
        const dependentStartDateInput = task.querySelector('input[name*="[start_date]"]');
        const dependentStartDate = dependentStartDateInput ? dependentStartDateInput.value : null;
        
        if (dependentStartDate) {
          // Check if there's a conflict
          const currentEnd = new Date(currentEndDate);
          const dependentStart = new Date(dependentStartDate);
          
          // Expected start date for dependent task (day after current task's end date)
          const expectedStartDate = new Date(currentEnd);
          expectedStartDate.setDate(expectedStartDate.getDate() + 1);
          
          // If dependent task's start date is before or equal to current task's end date, there's a conflict
          if (dependentStart <= currentEnd) {
            dependentTasks.push({
              index: index,
              task: task,
              currentStartDate: dependentStartDate,
              expectedStartDate: expectedStartDate.toISOString().split('T')[0],
              conflictType: 'start_before_end'
            });
          }
        }
      }
    }
  });
  
  // If conflicts found, show notification
  if (dependentTasks.length > 0) {
    showDependentTasksConflictNotification(taskIndex, dependentTasks);
  }
}

// Show notification for dependent tasks conflicts
function showDependentTasksConflictNotification(taskIndex, dependentTasks) {
  // Remove any existing conflict notifications
  const existingNotifications = document.querySelectorAll('.dependent-task-conflict-notification');
  existingNotifications.forEach(notif => notif.remove());
  
  // Get task name
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  const currentTask = tasks[taskIndex];
  const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
  const currentTaskName = taskNameSelect ? taskNameSelect.value : `Task ${taskIndex + 1}`;
  
  // Build conflict message
  let conflictMessage = `<strong>⚠️ Date Conflict Detected!</strong><br>`;
  conflictMessage += `Task "${currentTaskName}" ki end date change hone se ${dependentTasks.length} dependent task${dependentTasks.length > 1 ? 's' : ''} mein conflict aa raha hai:<br><br>`;
  
  dependentTasks.forEach((depTask, idx) => {
    const depTaskNameSelect = depTask.task.querySelector('select[name*="[task_name]"]');
    const depTaskName = depTaskNameSelect ? depTaskNameSelect.value : `Task ${depTask.index + 1}`;
    const depTaskJobNameInput = depTask.task.querySelector('input[name*="[job_name]"]');
    const depTaskJobName = depTaskJobNameInput ? depTaskJobNameInput.value : `Job-${String(depTask.index + 1).padStart(3, '0')}`;
    
    conflictMessage += `${idx + 1}. <strong>${depTaskName}</strong> (${depTaskJobName})<br>`;
    conflictMessage += `   - Current Start Date: <span class="text-danger">${depTask.currentStartDate}</span><br>`;
    conflictMessage += `   - Required Start Date: <span class="text-success">${depTask.expectedStartDate}</span><br><br>`;
  });
  
  conflictMessage += `<strong>Solution:</strong> Update the dependent tasks dates.`;
  
  // Create notification alert
  const notificationHtml = `
    <div class="alert alert-warning alert-dismissible fade show dependent-task-conflict-notification" role="alert" style="margin-bottom: 20px;">
      ${conflictMessage}
      <hr>
      <div class="d-flex gap-2 mt-2">
        <button type="button" class="btn btn-primary btn-sm" onclick="fixDependentTasksDates(${taskIndex}, [${dependentTasks.map(dt => dt.index).join(',')}])">
          <iconify-icon icon="lucide:refresh-cw"></iconify-icon>
          Auto-Fix Dependent Tasks Dates
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="alert">
          <iconify-icon icon="lucide:x"></iconify-icon>
          Dismiss
        </button>
      </div>
    </div>
  `;
  
  // Insert notification at the top of the form
  const form = document.getElementById('editProjectForm');
  if (form) {
    form.insertAdjacentHTML('afterbegin', notificationHtml);
    
    // Scroll to notification
    const notification = document.querySelector('.dependent-task-conflict-notification');
    if (notification) {
      setTimeout(() => {
        notification.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }, 100);
    }
  }
}

// Auto-fix dependent tasks dates
function fixDependentTasksDates(taskIndex, dependentTaskIndices) {
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  const currentTask = tasks[taskIndex];
  
  if (!currentTask) return;
  
  const currentEndDateInput = currentTask.querySelector('input[name*="[end_date]"]');
  const currentEndDate = currentEndDateInput ? currentEndDateInput.value : null;
  
  if (!currentEndDate) {
    showEditNotification('Error: Current task ki end date nahi mili', 'error');
    return;
  }
  
  // Calculate expected start date (day after current task's end date)
  const expectedStartDate = new Date(currentEndDate);
  expectedStartDate.setDate(expectedStartDate.getDate() + 1);
  const expectedStartDateString = expectedStartDate.toISOString().split('T')[0];
  
  let fixedCount = 0;
  
  // Update each dependent task
  dependentTaskIndices.forEach(depTaskIndex => {
    const depTask = tasks[depTaskIndex];
    if (!depTask) return;
    
    const depStartDateInput = depTask.querySelector('input[name*="[start_date]"]');
    const depEndDateInput = depTask.querySelector('input[name*="[end_date]"]');
    
    if (depStartDateInput) {
      const oldStartDate = depStartDateInput.value;
      depStartDateInput.value = expectedStartDateString;
      depStartDateInput.min = expectedStartDateString;
      
      // Update end date based on new start date
      if (depEndDateInput) {
        depEndDateInput.min = expectedStartDateString;
        // Recalculate end date if required hours are set
        updateEditEndDate(depTaskIndex);
      }
      
      // Check if date actually changed and reload resources for availability check
      if (oldStartDate !== expectedStartDateString) {
        // Reload users/resources to check availability with new dates
        setTimeout(() => {
          reloadEditUsersOnDateChange(depTaskIndex);
        }, 300);
      }
      
      fixedCount++;
    }
  });
  
  // Remove conflict notification
  const notifications = document.querySelectorAll('.dependent-task-conflict-notification');
  notifications.forEach(notif => notif.remove());
  
  // Show success message
  if (fixedCount > 0) {
    showEditNotification(`✓ ${fixedCount} dependent task${fixedCount > 1 ? 's' : ''} ki dates successfully update ho gayi hain! Resource availability check kar rahe hain...`, 'success');
    
    // Sync project dates
    syncEditProjectDatesWithTasks();
    
    // Show additional notification after resource check
    setTimeout(() => {
      showEditNotification('Resource availability check complete. If any resource is unavailable, it will be disabled.', 'info');
    }, 2000);
  }
}

// Helper function to show notifications
function showEditNotification(message, type = 'info') {
  const alertClass = type === 'success' ? 'alert-success' : 
                    type === 'error' ? 'alert-danger' : 
                    type === 'warning' ? 'alert-warning' : 'alert-info';
  
  const notification = document.createElement('div');
  notification.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
  notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px; max-width: 500px;';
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

function updateEditNextTaskStartDate(taskIndex) {
  // Update the start date of the next task based on current task's end date for edit form
  const container = document.getElementById('edit-work-plan-tasks');
  const tasks = container.querySelectorAll('.edit-work-plan-task');
  const currentTask = tasks[taskIndex];
  const nextTask = tasks[taskIndex + 1];
  
  if (!currentTask || !nextTask) return;
  
  const currentEndDate = currentTask.querySelector('input[name*="[end_date]"]')?.value;
  const nextStartDate = nextTask.querySelector('input[name*="[start_date]"]');
  const nextEndDate = nextTask.querySelector('input[name*="[end_date]"]');
  
  if (currentEndDate && nextStartDate) {
    // Set next task's start date to day after current task's end date
    const nextDay = new Date(currentEndDate);
    nextDay.setDate(nextDay.getDate() + 1);
    const nextDayString = nextDay.toISOString().split('T')[0];
    
    nextStartDate.value = nextDayString;
    nextStartDate.min = nextDayString;
    
    // Update next task's end date min to be same as start date
    if (nextEndDate) {
      nextEndDate.min = nextDayString;
    }
    
    // Recursively update subsequent tasks
    updateEditNextTaskStartDate(taskIndex + 1);
  }
  
  // Sync project dates with tasks
  syncEditProjectDatesWithTasks();
}

function addEditWorkPlanTask() {
  const container = document.getElementById('edit-work-plan-tasks');
  if (!container) {
    alert('edit-work-plan-tasks container not found');
    return;
  }

  const taskCount = container.querySelectorAll('.edit-work-plan-task').length;
  
  // Validate previous task if it exists
  if (taskCount > 0) {
    const previousTask = container.querySelectorAll('.edit-work-plan-task')[taskCount - 1];
    if (!validateEditTaskCompletion(previousTask, taskCount - 1)) {
      return; // Stop if previous task is not complete
    }
  }
  
  const predecessorsOptions = generateEditPredecessorsOptions(taskCount);
  
  // Calculate suggested start date based on previous task's end date
  let suggestedStartDate = getEditSuggestedStartDate(taskCount);
  
  // If this is the first task, use project start date if available
  if (taskCount === 0) {
      const projectStartDateInput = document.getElementById('editProjectStartDate');
      if (projectStartDateInput && projectStartDateInput.value) {
          suggestedStartDate = projectStartDateInput.value;
      }
  }

  const taskHtml = '<div class="edit-work-plan-task border rounded p-3 mb-3">' +
      '<div class="task-content">' +
      '<div class="row">' +
      '<div class="col-md-3">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Task Name <span class="text-danger">*</span></label>' +
      '<select class="form-control" name="work_plan[' + taskCount +
      '][task_name]" required onchange="updateEditTaskEquipment(' + taskCount + ')">' +
      '<option value="">Select a sub-service...</option>' +
      getEditSelectedServicesOptions() +
      '</select>' +
      '</div>' +
      '<div class="col-md-2">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Required Hours <span class="text-danger">*</span></label>' +
      '<input type="number" class="form-control" name="work_plan[' + taskCount +
      '][required_hours]" placeholder="8" min="0" step="0.5" required onchange="updateEditEndDate(' + taskCount + '); calculateEditTotalBudget();">' +
      '</div>' +
      '<div class="col-md-2">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Start Date <span class="text-danger">*</span></label>' +
      '<input type="date" class="form-control" name="work_plan[' + taskCount + '][start_date]" value="' +
      suggestedStartDate + '" min="' + getEditMinDate() + '" onchange="checkPredecessorConflict(' + taskCount + '); updateEditEndDate(' + taskCount + '); syncEditProjectDatesWithTasks();" required>' +
      '</div>' +
      '<div class="col-md-2">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">End Date <span class="text-danger">*</span></label>' +
      '<input type="date" class="form-control" name="work_plan[' + taskCount + '][end_date]" min="' +
      suggestedStartDate + '" onchange="checkDependentTasksConflicts(' + taskCount + '); updateEditNextTaskStartDate(' + taskCount + '); syncEditProjectDatesWithTasks();" required>' +
      '</div>' +
      '<div class="col-md-2">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Predecessors</label>' +
      '<select class="form-control" name="work_plan[' + taskCount + '][predecessors]" onchange="updateEditStartDate(' +
      taskCount + ')">' +
      '<option value="">None</option>' +
      predecessorsOptions +
      '</select>' +
      '</div>' +
      '<div class="col-md-1 d-flex align-items-end">' +
      '<button type="button" class="btn btn-danger btn-sm" onclick="removeEditWorkPlanTask(this)">' +
      '<iconify-icon icon="mdi:delete"></iconify-icon>' +
      '</button>' +
      '</div>' +
      '</div>' +
      '<div class="row mt-2">' +
      '<div class="col-md-2">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Job Name</label>' +
      '<input type="text" class="form-control" name="work_plan[' + taskCount + '][job_name]" value="' +
      generateNumericJobKey() + '" readonly style="background-color: #f8f9fa; cursor: not-allowed;">' +
      '</div>' +
      '<div class="col-md-3">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Job Type <span class="text-danger">*</span></label>' +
      '<select class="form-control" name="work_plan[' + taskCount + '][job_type]" required onchange="toggleEditTaskWorkStation(' + taskCount + ')">' +
      '<option value="">Choose job type...</option>' +
      '<option value="onsite">Onsite</option>' +
      '<option value="remote">Remote</option>' +
      '</select>' +
      '</div>' +
      '<div class="col-md-3" id="editWorkStationField_' + taskCount + '" style="display: none;">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Work Station/Site <span class="text-danger">*</span></label>' +
      '<select class="form-control workstation-select" name="work_plan[' + taskCount + '][work_station_id]" onchange="checkNewSiteSelection(this, ' + taskCount + ')">' +
      '<option value="">Choose work station...</option>' +
      getEditWorkStationOptions() +
      '</select>' +
      '</div>' +
      '<div class="col-md-4">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Additional Task Notes</label>' +
      '<input type="text" class="form-control" name="work_plan[' + taskCount + '][notes]" placeholder="Additional task notes...">' +
      '</div>' +
      '</div>' +
      '<div class="row mt-2">' +
      '<div class="col-md-6">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Task Attachment</label>' +
      '<input type="file" class="form-control" name="work_plan[' + taskCount + '][attachment][]" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx">' +
      '<small class="text-muted">Upload files related to this task (images, PDF, documents)</small>' +
      '</div>' +
      '<div class="col-md-6">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Required Equipment</label>' +
      '<div id="edit-equipment-display-' + taskCount + '" class="equipment-display">' +
      '<small class="text-muted">Select a service to see equipment</small>' +
      '</div>' +
      '</div>' +
      '</div>' +
      '<div class="row mt-2">' +
      '<div class="row">' +
      '<div class="col-md-6" id="edit-internal-resources-col-' + taskCount + '">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Internal Resources</label>' +
      '<div id="edit-internal-users-display-' + taskCount + '" class="assigned-users-display">' +
      '<small class="text-muted">Select service and equipment to see internal users</small>' +
      '</div>' +
      '</div>' +
      '<div class="col-md-6" id="edit-external-resources-col-' + taskCount + '">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">External Resources</label>' +
      '<div id="edit-external-users-display-' + taskCount + '" class="assigned-users-display">' +
      '<small class="text-muted">Select service and equipment to see external resources</small>' +
      '</div>' +
      '</div>' +
      '<div class="col-md-4" id="edit-nearby-resources-col-' + taskCount + '" style="display: none;">' +
      '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Nearby Resources</label>' +
      '<div id="edit-nearby-users-display-' + taskCount + '" class="assigned-users-display">' +
      '<small class="text-muted">Select workstation to see nearby resources</small>' +
      '</div>' +
      '</div>' +
      '</div>' +
      '</div>' +
      '<div class="d-flex justify-content-end mt-2">' +
      '<button type="button" class="btn btn-success btn-sm" onclick="lockEditTask(' + taskCount + ')">' +
      '<iconify-icon icon="mdi:lock"></iconify-icon> Lock Task' +
      '</button>' +
      '</div>' +
      '</div>';

  container.insertAdjacentHTML('beforeend', taskHtml);
  
  // Add event listener for job name changes
  addEditJobNameChangeListener(taskCount);
  
  // Calculate budget after adding task
  calculateEditTotalBudget();
  
  // Sync project dates with tasks
  syncEditProjectDatesWithTasks();
}

// Get selected services options for edit form
// Global variable for services
const allCompanyServices = @json($allServices);

// Get selected services options for edit form using allCompanyServices
function getEditSelectedServicesOptions() {
    let options = '';
    
    if (typeof allCompanyServices !== 'undefined' && Array.isArray(allCompanyServices)) {
        allCompanyServices.forEach(service => {
            const equipmentData = service.equipments ? JSON.stringify(service.equipments).replace(/"/g, '&quot;') : '[]';
            const requiresMultiple = service.requires_multiple_resources ? 'true' : 'false';
            
            options += `<option value="${service.name}" 
                      data-service-id="${service.id}"
                      data-equipment="${equipmentData}"
                      data-planned-hours="${service.hours || service.duration || 0}"
                      data-requires-multiple-resources="${requiresMultiple}">
                      ${service.name}
                    </option>`;
        });
    }
    
    return options;
}

function getEditWorkStationOptions() {
    // PHP work stations + any sites added via "Add New Site" this session (no refresh)
    const workStations = @json($workStations);
    const dynamicSites = window.dynamicallyAddedSites || [];
    const allSites = [...workStations, ...dynamicSites];
    let options = '<option value="new_site" class="text-primary fw-bold">+ Add New Site</option>';

    allSites.forEach(workStation => {
        options += `<option value="${workStation.id}" data-country="${workStation.country || ''}" data-city="${workStation.city || ''}" data-latitude="${workStation.latitude || ''}" data-longitude="${workStation.longitude || ''}">${workStation.name}</option>`;
    });

    return options;
}

// Add event listener for job name changes to update predecessors - Edit Form
function addEditJobNameChangeListener(taskIndex) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (currentTask) {
        const jobNameInput = currentTask.querySelector('input[name*="[job_name]"]');
        if (jobNameInput) {
            jobNameInput.addEventListener('input', function() {
                updateAllEditPredecessorsOptions();
            });
        }
    }
}

function removeEditWorkPlanTask(button) {
  button.closest('.edit-work-plan-task')?.remove();
  // Update predecessors options for remaining tasks
  updateAllEditPredecessorsOptions();
  
  // Recalculate budget after removing task
  calculateEditTotalBudget();
  
  // Sync project dates with tasks
  syncEditProjectDatesWithTasks();
}

// Lock task function - Edit Form
function lockEditTask(taskIndex) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Validate task completion before locking
    if (!validateEditTaskCompletion(currentTask, taskIndex)) {
        return; // Don't lock if task is incomplete
    }
    
    // Add locked class
    currentTask.classList.add('locked');
    
    // Add lock indicator and unlock button
    const lockHtml = `
        <div class="lock-indicator">✓ LOCKED</div>
        <button type="button" class="unlock-btn" onclick="unlockEditTask(${taskIndex})">Unlock</button>
    `;
    currentTask.insertAdjacentHTML('beforeend', lockHtml);
    
    // Hide the lock button
    const lockBtn = currentTask.querySelector('button[onclick*="lockEditTask"]');
    if (lockBtn) {
        lockBtn.style.display = 'none';
    }
    
    // Show success message
    const alertHtml = `
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>✓ Task Locked!</strong> Task ${taskIndex + 1} has been locked and minimized.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
}

// Unlock task function - Edit Form
function unlockEditTask(taskIndex) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Remove locked class
    currentTask.classList.remove('locked');
    
    // Remove lock indicator and unlock button
    const lockIndicator = currentTask.querySelector('.lock-indicator');
    const unlockBtn = currentTask.querySelector('.unlock-btn');
    if (lockIndicator) lockIndicator.remove();
    if (unlockBtn) unlockBtn.remove();
    
    // Show the lock button again
    const lockBtn = currentTask.querySelector('button[onclick*="lockEditTask"]');
    if (lockBtn) {
        lockBtn.style.display = 'inline-block';
    }
    
    // Show info message
    const alertHtml = `
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <strong>🔓 Task Unlocked!</strong> Task ${taskIndex + 1} has been unlocked for editing.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
}

// Validate resource assignment for all tasks before form submission
function validateResourceAssignment() {
    const container = document.getElementById('edit-work-plan-tasks');
    if (!container) return true; // No tasks, allow submission
    
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const tasksWithoutResources = [];
    
    tasks.forEach((task, index) => {
        // Check if task has required fields filled
        const taskNameSelect = task.querySelector('select[name*="[task_name]"]');
        const startDateInput = task.querySelector('input[name*="[start_date]"]');
        const endDateInput = task.querySelector('input[name*="[end_date]"]');
        
        // Only validate if task has basic info (task name and dates)
        if (taskNameSelect && taskNameSelect.value && startDateInput && startDateInput.value && endDateInput && endDateInput.value) {
            // Check if user is assigned (support both single and multiple selection)
            const assignedUserRadio = task.querySelector('input[name*="[assigned_user_id]"]:checked');
            const assignedUserCheckboxes = task.querySelectorAll('input[name*="[assigned_user_ids][]"]:checked');
            
            if (!assignedUserRadio && assignedUserCheckboxes.length === 0) {
                const taskName = taskNameSelect.value;
                const jobNameInput = task.querySelector('input[name*="[job_name]"]');
                const jobName = jobNameInput ? jobNameInput.value : `Task ${index + 1}`;
                tasksWithoutResources.push({
                    index: index + 1,
                    taskName: taskName,
                    jobName: jobName
                });
            } else {
                // Check if user(s) have skills OR equipment selected (at least one required)
                const selectedEquipmentCheckboxes = task.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
                
                // Also check if there are any skills/equipment in the task data (for existing tasks)
                const taskData = @json($workPlan);
                const hasExistingSkills = taskData[index] && taskData[index].user_skills && Object.keys(taskData[index].user_skills).length > 0;
                const hasExistingEquipment = taskData[index] && taskData[index].equipment_ids && taskData[index].equipment_ids.length > 0;
                
                let hasValidAssignment = false;
                
                if (assignedUserRadio) {
                    // Single user selection
                    const userId = assignedUserRadio.value;
                    const userSkillsCheckboxes = task.querySelectorAll(`input[name*="[user_skills][${userId}]"]:checked`);
                    
                    if (userSkillsCheckboxes.length > 0 || selectedEquipmentCheckboxes.length > 0 || hasExistingSkills || hasExistingEquipment) {
                        hasValidAssignment = true;
                    }
                } else if (assignedUserCheckboxes.length > 0) {
                    // Multiple user selection
                    // If equipment is selected, that's valid for all users
                    if (selectedEquipmentCheckboxes.length > 0 || hasExistingEquipment) {
                        hasValidAssignment = true;
                    } else {
                        // Check if any selected user has skills
                        assignedUserCheckboxes.forEach(checkbox => {
                            const userId = checkbox.value;
                            const userSkillsCheckboxes = task.querySelectorAll(`input[name*="[user_skills][${userId}]"]:checked`);
                            if (userSkillsCheckboxes.length > 0) {
                                hasValidAssignment = true;
                            }
                        });
                        
                        // Also check existing skills
                        if (hasExistingSkills) {
                            hasValidAssignment = true;
                        }
                    }
                }
                
                if (!hasValidAssignment) {
                    const taskName = taskNameSelect.value;
                    const jobNameInput = task.querySelector('input[name*="[job_name]"]');
                    const jobName = jobNameInput ? jobNameInput.value : `Task ${index + 1}`;
                    tasksWithoutResources.push({
                        index: index + 1,
                        taskName: taskName,
                        jobName: jobName,
                        reason: 'No skills or equipment assigned to selected user(s)'
                    });
                }
            }
        }
    });
    
    if (tasksWithoutResources.length > 0) {
        // Build error message
        let errorMessage = `<strong>⚠️ Resource Assignment Required!</strong><br>`;
        errorMessage += `Please assign resources to the following ${tasksWithoutResources.length} task${tasksWithoutResources.length > 1 ? 's' : ''} before submitting:<br><br>`;
        
        tasksWithoutResources.forEach((task, idx) => {
            errorMessage += `${idx + 1}. <strong>${task.taskName}</strong> (${task.jobName})<br>`;
            if (task.reason) {
                errorMessage += `   - ${task.reason}<br>`;
            } else {
                errorMessage += `   - No user assigned<br>`;
            }
        });
        
        errorMessage += `<br><strong>Solution:</strong> Assign a user and their skills/equipment to each task before saving.`;
        
        // Show error alert
        const alertHtml = `
            <div class="alert alert-danger alert-dismissible fade show" role="alert" style="margin-bottom: 20px;">
                ${errorMessage}
                <hr>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="alert">
                    <iconify-icon icon="lucide:x"></iconify-icon>
                    Dismiss
                </button>
            </div>
        `;
        
        // Remove any existing alerts
        const existingAlerts = document.querySelectorAll('.alert-danger, .alert-warning');
        existingAlerts.forEach(alert => {
            if (alert.textContent.includes('Resource Assignment Required') || alert.textContent.includes('Complete Previous Task')) {
                alert.remove();
            }
        });
        
        // Insert error at the top of the form
        const form = document.getElementById('editProjectForm');
        if (form) {
            form.insertAdjacentHTML('afterbegin', alertHtml);
            
            // Highlight tasks without resources
            tasksWithoutResources.forEach(taskInfo => {
                const taskElement = document.getElementById(`task-${taskInfo.index - 1}`);
                if (taskElement) {
                    taskElement.style.border = '2px solid #dc3545';
                    taskElement.style.boxShadow = '0 0 10px rgba(220, 53, 69, 0.3)';
                    
                    // Scroll to first missing resource task
                    if (taskInfo === tasksWithoutResources[0]) {
                        setTimeout(() => {
                            taskElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }, 300);
                    }
                }
            });
            
            // Scroll to error
            const errorAlert = document.querySelector('.alert-danger');
            if (errorAlert) {
                setTimeout(() => {
                    errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);
            }
        }
        
        return false;
    }
    
    return true;
}

// Validate if a task is complete before allowing next task - Edit Form
function validateEditTaskCompletion(task, taskIndex) {
    const requiredFields = [
        { selector: 'select[name*="[task_name]"]', name: 'Task Name' },
        { selector: 'input[name*="[required_hours]"]', name: 'Required Hours' },
        { selector: 'input[name*="[start_date]"]', name: 'Start Date' },
        { selector: 'input[name*="[end_date]"]', name: 'End Date' },
        { selector: 'select[name*="[job_type]"]', name: 'Job Type' }
    ];
    
    let missingFields = [];
    
    requiredFields.forEach(field => {
        const element = task.querySelector(field.selector);
        if (!element || !element.value.trim()) {
            missingFields.push(field.name);
        }
    });
    
    // Check work station only if job type is onsite
    const jobTypeSelect = task.querySelector('select[name*="[job_type]"]');
    if (jobTypeSelect && jobTypeSelect.value === 'onsite') {
        const workStationSelect = task.querySelector('select[name*="[work_station_id]"]');
        if (!workStationSelect || !workStationSelect.value.trim()) {
            missingFields.push('Work Station/Site');
        }
    }
    
    // Check if user is selected (support both single and multiple selection)
    const assignedUserRadio = task.querySelector('input[name*="[assigned_user_id]"]:checked');
    const assignedUserCheckboxes = task.querySelectorAll('input[name*="[assigned_user_ids][]"]:checked');
    
    if (!assignedUserRadio && assignedUserCheckboxes.length === 0) {
        missingFields.push('User Assignment');
    } else {
        // Check if user(s) have skills OR equipment selected (at least one required)
        const selectedEquipmentCheckboxes = task.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
        
        // Also check if there are any skills/equipment in the task data (for existing tasks)
        const taskData = @json($workPlan);
        const hasExistingSkills = taskData[taskIndex] && taskData[taskIndex].user_skills && Object.keys(taskData[taskIndex].user_skills).length > 0;
        const hasExistingEquipment = taskData[taskIndex] && taskData[taskIndex].equipment_ids && taskData[taskIndex].equipment_ids.length > 0;
        
        let hasValidAssignment = false;
        
        if (assignedUserRadio) {
            // Single user selection
            const userId = assignedUserRadio.value;
            const userSkillsCheckboxes = task.querySelectorAll(`input[name*="[user_skills][${userId}]"]:checked`);
            
            if (userSkillsCheckboxes.length > 0 || selectedEquipmentCheckboxes.length > 0 || hasExistingSkills || hasExistingEquipment) {
                hasValidAssignment = true;
            }
        } else if (assignedUserCheckboxes.length > 0) {
            // Multiple user selection
            // If equipment is selected, that's valid for all users
            if (selectedEquipmentCheckboxes.length > 0 || hasExistingEquipment) {
                hasValidAssignment = true;
            } else {
                // Check if any selected user has skills
                assignedUserCheckboxes.forEach(checkbox => {
                    const userId = checkbox.value;
                    const userSkillsCheckboxes = task.querySelectorAll(`input[name*="[user_skills][${userId}]"]:checked`);
                    if (userSkillsCheckboxes.length > 0) {
                        hasValidAssignment = true;
                    }
                });
                
                // Also check existing skills
                if (hasExistingSkills) {
                    hasValidAssignment = true;
                }
            }
        }
        
        if (!hasValidAssignment) {
            missingFields.push('User Skills OR Equipment Assignment (at least one required)');
        } else {
            // Check for Multiple Resources Requirement
            // 1. Check Service
            const taskNameSelect = task.querySelector('select[name*="[task_name]"]');
            let serviceRequiresMulti = false;
            if (taskNameSelect) {
                const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
                if (selectedOption && selectedOption.getAttribute('data-requires-multiple-resources') === 'true') {
                    serviceRequiresMulti = true;
                }
            }
            
            // 2. Check Selected Equipment
            let equipmentRequiresMulti = false;
            const selectedEquipmentCheckboxes = task.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
            selectedEquipmentCheckboxes.forEach(cb => {
                if (cb.getAttribute('data-requires-multiple-resources') === 'true') {
                    equipmentRequiresMulti = true;
                }
            });
            
            if (serviceRequiresMulti || equipmentRequiresMulti) {
                let assignedCount = 0;
                if (assignedUserRadio) assignedCount = 1;
                else assignedCount = assignedUserCheckboxes.length;
                
                if (assignedCount < 2) {
                     missingFields.push(`Multiple Resources Required (at least 2) because of ${serviceRequiresMulti ? 'Service' : 'Equipment'}`);
                }
            }
        }
    }
    
    if (missingFields.length > 0) {
        const alertHtml = `
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <h6 class="alert-heading">⚠️ Complete Previous Task First</h6>
                <p class="mb-2">Task ${taskIndex + 1} missing fields:</p>
                <ul class="mb-0">
                    ${missingFields.map(field => `<li>${field}</li>`).join('')}
                </ul>
                <hr>
                <p class="mb-0"><strong>Note:</strong> Complete the current task first, then create the next task.</p>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        // Remove any existing alerts
        const existingAlerts = document.querySelectorAll('.alert');
        existingAlerts.forEach(alert => alert.remove());
        
        // Add new alert
        document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
        
        // Scroll to top to show the alert
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return false;
    }
    
    return true;
}

// Update start date based on predecessor - Edit Form
function updateEditStartDate(taskIndex) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    const predecessorsSelect = currentTask.querySelector('select[name*="[predecessors]"]');
    const startDateInput = currentTask.querySelector('input[name*="[start_date]"]');
    
    if (predecessorsSelect && startDateInput && predecessorsSelect.value) {
        const predecessorIndex = parseInt(predecessorsSelect.value) - 1;
        const predecessorTask = tasks[predecessorIndex];
        
        if (predecessorTask) {
            const predecessorEndDate = predecessorTask.querySelector('input[name*="[end_date]"]').value;
            
            if (predecessorEndDate) {
                // Calculate next day after predecessor's end date
                const nextDay = new Date(predecessorEndDate);
                nextDay.setDate(nextDay.getDate() + 1);
                
                // Format as YYYY-MM-DD
                const formattedDate = nextDay.toISOString().split('T')[0];
                startDateInput.value = formattedDate;
                
                // Update end date based on new start date
                updateEditEndDate(taskIndex);
            }
        }
    } else if (startDateInput && !predecessorsSelect.value) {
        // If no predecessor selected, use suggested start date
        const suggestedDate = getEditSuggestedStartDate(taskIndex);
        startDateInput.value = suggestedDate;
        updateEditEndDate(taskIndex);
    }
    
    // Sync project dates with tasks
    syncEditProjectDatesWithTasks();
}

// Generate predecessors options for edit form
function generateEditPredecessorsOptions(currentTaskIndex) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    let options = '';
    
    tasks.forEach((task, index) => {
        if (index < currentTaskIndex) {
            const jobName = task.querySelector('input[name*="[job_name]"]')?.value ||
                `Job-${(index + 1).toString().padStart(3, '0')}`;
            options += `<option value="${index + 1}">${jobName}</option>`;
        }
    });
    
    return options;
}

// Update all predecessors options for edit form
function updateAllEditPredecessorsOptions() {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    
    tasks.forEach((task, index) => {
        const predecessorsSelect = task.querySelector('select[name*="[predecessors]"]');
        if (predecessorsSelect) {
            const currentValue = predecessorsSelect.value;
            predecessorsSelect.innerHTML = '<option value="">None</option>' + generateEditPredecessorsOptions(
                index);
            predecessorsSelect.value = currentValue;
        }
    });
}

// Ensure sub-services are properly selected
function ensureSubServicesSelected() {
    const selectedServiceIds = @json($project->projectServices->pluck('service_id')->toArray());
    console.log('Ensuring sub-services are selected:', selectedServiceIds);
    
    if (selectedServiceIds.length === 0) {
        console.log('No services to select');
        return;
    }
    
    // Check if sub-services section is visible
    const subServicesSection = document.getElementById('editSubServicesSection');
    if (!subServicesSection || subServicesSection.style.display === 'none') {
        console.log('Sub-services section not visible, trying to load parent services first');
        
        // Try to load parent services first
        const serviceCategorySelect = document.getElementById('editServiceCategorySelect');
        if (serviceCategorySelect && serviceCategorySelect.value) {
            loadEditParentServices();
            
            setTimeout(() => {
                const parentServiceSelect = document.getElementById('editParentServiceSelect');
                const parentServiceId = '{{ ($project->projectServices->first() && $project->projectServices->first()->service) ? ($project->projectServices->first()->service->parent_service_id ?? "") : "" }}';
                
                if (parentServiceId && parentServiceSelect) {
                    parentServiceSelect.value = parentServiceId;
                    loadEditSubServices();
                    
                    setTimeout(() => {
                        selectSubServices(selectedServiceIds);
                    }, 2000);
                }
            }, 1000);
        }
    } else {
        // Sub-services section is visible, try to select them
        selectSubServices(selectedServiceIds);
    }
}

// Helper function to select sub-services
function selectSubServices(selectedServiceIds) {
    console.log('Selecting sub-services:', selectedServiceIds);
    
    selectedServiceIds.forEach(serviceId => {
        const checkbox = document.getElementById(`edit_service_${serviceId}`);
        console.log(`Looking for checkbox: edit_service_${serviceId}`, checkbox);
        
        if (checkbox) {
            checkbox.checked = true;
            console.log(`✓ Checked service ${serviceId}`);
        } else {
            console.log(`✗ Checkbox not found: edit_service_${serviceId}`);
            
            // Try to find by value instead
            const checkboxes = document.querySelectorAll('#editSubServicesList input[type="checkbox"]');
            checkboxes.forEach(cb => {
                if (cb.value == serviceId) {
                    cb.checked = true;
                    console.log(`✓ Checked service ${serviceId} (by value)`);
                }
            });
        }
    });
    
    updateEditWorkPlanInfo();
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('Edit Project Page Loaded');
    
    // Scroll to task if hash is present in URL (from task details page)
    if (window.location.hash) {
        const taskId = window.location.hash.substring(1); // Remove #
        const taskElement = document.getElementById(taskId);
        if (taskElement) {
            setTimeout(() => {
                taskElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                // Highlight the task briefly
                taskElement.style.transition = 'box-shadow 0.3s ease';
                taskElement.style.boxShadow = '0 0 20px rgba(102, 126, 234, 0.5)';
                setTimeout(() => {
                    taskElement.style.boxShadow = '';
                }, 2000);
            }, 100);
        }
    }
    
    // Prevent auto-scroll on form submission
    const editForm = document.getElementById('editProjectForm');
    if (editForm) {
        // Store scroll position before form submission
        let savedScrollPosition = 0;
        let isFormSubmitting = false;
        
        editForm.addEventListener('submit', function(e) {
            // Validate resource assignment before submission
            if (!validateResourceAssignment()) {
                e.preventDefault();
                return false;
            }
            
            // For date fields with values, temporarily remove min restrictions to allow past dates
            const dateFields = editForm.querySelectorAll('input[type="date"]');
            const dateFieldMins = new Map();
            
            dateFields.forEach(function(field) {
                if (field.value && field.min) {
                    // Store original min value
                    dateFieldMins.set(field, field.min);
                    // Remove min restriction if field has a value (allows past dates)
                    field.removeAttribute('min');
                }
            });
            
            // Save current scroll position
            savedScrollPosition = window.pageYOffset || document.documentElement.scrollTop || window.scrollY;
            
            // Save to sessionStorage so we can restore after page reload (if validation errors occur)
            sessionStorage.setItem('editFormScrollPosition', savedScrollPosition.toString());
            
            // Mark that form is submitting
            isFormSubmitting = true;
            
            // Restore min attributes after validation (if form doesn't submit)
            setTimeout(function() {
                dateFieldMins.forEach(function(originalMin, field) {
                    if (field) {
                        field.min = originalMin;
                    }
                });
            }, 100);
            
            // Restore scroll position after a short delay (in case browser tries to scroll)
            setTimeout(function() {
                if (isFormSubmitting && document.body.contains(editForm)) {
                    window.scrollTo({
                        top: savedScrollPosition,
                        behavior: 'instant'
                    });
                }
            }, 10);
            
            // Also restore after a longer delay in case of validation
            setTimeout(function() {
                if (isFormSubmitting && document.body.contains(editForm)) {
                    window.scrollTo({
                        top: savedScrollPosition,
                        behavior: 'instant'
                    });
                }
            }, 100);
            
            // Reset flag after a delay (in case form doesn't actually submit due to validation)
            setTimeout(function() {
                isFormSubmitting = false;
            }, 1000);
        });
        
        // Prevent browser from scrolling to invalid fields - only after form submit attempt
        setTimeout(function() {
            try {
                const formFields = editForm.querySelectorAll('input, select, textarea');
                if (formFields && formFields.length > 0) {
                    formFields.forEach(function(field) {
                        if (field) {
                            field.addEventListener('invalid', function(e) {
                                // Only prevent scroll if form was recently submitted
                                if (isFormSubmitting) {
                                    setTimeout(function() {
                                        window.scrollTo({
                                            top: savedScrollPosition || window.pageYOffset || document.documentElement.scrollTop,
                                            behavior: 'instant'
                                        });
                                    }, 10);
                                }
                            });
                        }
                    });
                }
            } catch (error) {
                console.error('Error setting up scroll prevention:', error);
            }
        }, 500); // Wait for form to be fully loaded
        
        // Restore scroll position if page was reloaded due to validation errors
        setTimeout(function() {
            const savedPos = sessionStorage.getItem('editFormScrollPosition');
            if (savedPos && (@json($errors->any() ?? false) || document.querySelector('.alert-danger'))) {
                // Page reloaded with errors, restore scroll position
                window.scrollTo({
                    top: parseInt(savedPos),
                    behavior: 'instant'
                });
                // Clear saved position after restoring
                sessionStorage.removeItem('editFormScrollPosition');
            }
        }, 100);
    }
    
    // Initialize date fields - set min attributes properly for existing tasks
    setTimeout(function() {
        const container = document.getElementById('edit-work-plan-tasks');
        if (container) {
            const tasks = container.querySelectorAll('.edit-work-plan-task');
            tasks.forEach(function(task, index) {
                const startDateInput = task.querySelector('input[name*="[start_date]"]');
                const endDateInput = task.querySelector('input[name*="[end_date]"]');
                
                if (startDateInput && startDateInput.value) {
                    // Set min for end date based on start date
                    if (endDateInput) {
                        endDateInput.min = startDateInput.value;
                    }
                } else {
                    // If start date is not set, allow any date (remove min restriction)
                    if (endDateInput) {
                        endDateInput.removeAttribute('min');
                    }
                }
            });
        }
        
        // Also ensure project end date min is set based on start date
        const projectStartDate = document.getElementById('editProjectStartDate');
        const projectEndDate = document.getElementById('editProjectEndDate');
        if (projectStartDate && projectEndDate && projectStartDate.value) {
            projectEndDate.min = projectStartDate.value;
        }
    }, 500);
    
    // Initialize selling price calculation
    calculateEditSellingPrice();
    
    // Add event listeners to margin fields
    const marginFields = ['editProjectManagerMargin', 'editRiskAllocation', 'editSellingMargin'];
    marginFields.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field) {
            field.addEventListener('input', calculateEditSellingPrice);
        }
    });
    
    // Add event listener to budget field
    const budgetField = document.getElementById('editTotalBudget');
    if (budgetField) {
        budgetField.addEventListener('input', calculateEditSellingPrice);
    }
    
    // Initialize service selection if already selected
    const serviceCategorySelect = document.getElementById('editServiceCategorySelect');
    const subServicesSection = document.getElementById('editSubServicesSection');
    
    // If sub-services are already loaded, show the section
    if (subServicesSection && subServicesSection.style.display !== 'none') {
        updateEditWorkPlanInfo();
    }
    
    if (serviceCategorySelect && serviceCategorySelect.value) {
        // Check if sub-services are already loaded from server-side
        const subServicesList = document.getElementById('editSubServicesList');
        const existingCheckedServices = subServicesList ? subServicesList.querySelectorAll('.service-item input[type="checkbox"]:checked') : [];
        
        // Check if parent service is already selected in the dropdown
        const parentServiceSelect = document.getElementById('editParentServiceSelect');
        const parentServiceAlreadySelected = parentServiceSelect && parentServiceSelect.value;
        
        // If sub-services are already loaded and checked, don't reload
        if (existingCheckedServices.length > 0 && parentServiceAlreadySelected) {
            console.log('Sub-services already loaded and checked from server-side, keeping them');
            const subServicesSection = document.getElementById('editSubServicesSection');
            if (subServicesSection) {
                subServicesSection.style.display = 'block';
            }
            updateEditWorkPlanInfo();
        } else {
            // Load parent services for the selected category
            // The loadEditParentServices function will automatically preserve and restore the selected parent service
            loadEditParentServices();
            
            // Ensure selected sub-services are checked after loading (backup)
            setTimeout(() => {
                const selectedServiceIds = @json($project->projectServices->pluck('service_id')->toArray());
                console.log('Ensuring selected service IDs are checked:', selectedServiceIds);
                
                selectedServiceIds.forEach(serviceId => {
                    const checkbox = document.getElementById(`edit_service_${serviceId}`);
                    if (checkbox) {
                        checkbox.checked = true;
                        console.log(`✓ Checked service ${serviceId}`);
                    } else {
                        console.log(`✗ Checkbox not found: edit_service_${serviceId}`);
                    }
                });
                updateEditWorkPlanInfo();
            }, 3000);
        }
    }
    
    // Load resources and equipment for existing tasks - trigger immediately for pre-selected services
    setTimeout(() => {
        const container = document.getElementById('edit-work-plan-tasks');
        if (container) {
            const tasks = container.querySelectorAll('.edit-work-plan-task');
            tasks.forEach((task, index) => {
                const taskNameSelect = task.querySelector('select[name*="[task_name]"]');
                // If service is already selected, trigger equipment and user loading
                if (taskNameSelect && taskNameSelect.value) {
                    console.log(`Auto-loading for task ${index} with service: ${taskNameSelect.value}`);
                    // Trigger change event to load equipment and users
                    taskNameSelect.dispatchEvent(new Event('change'));
                }
            });
            
            // Update all predecessors options to ensure they're properly populated
            updateAllEditPredecessorsOptions();
        }
    }, 500);
    
    // Load resources and equipment for existing tasks
    loadExistingTaskResources();
    
    // Calculate initial budget after page loads
    setTimeout(() => {
        console.log('Calculating initial budget...');
        calculateEditTotalBudget();
        // Sync project dates with tasks
        syncEditProjectDatesWithTasks();
    }, 2000);
    
    // Force refresh task resources after a longer delay to ensure everything is loaded
    setTimeout(() => {
        console.log('Force refreshing task resources...');
        loadExistingTaskResources();
        // Recalculate budget after refreshing resources
        setTimeout(() => {
            calculateEditTotalBudget();
        }, 4000);
    }, 5000);
    
    // Additional function to ensure sub-services are properly selected
    setTimeout(() => {
        console.log('Ensuring sub-services are properly selected...');
        ensureSubServicesSelected();
        // Final budget calculation
        setTimeout(() => {
            calculateEditTotalBudget();
        }, 2000);
    }, 6000);
});

// ---------- NEW FUNCTIONS FOR THREE-COLUMN LAYOUT AND DISTANCE ----------

// Display nearby users (filtered from both internal and external)
function displayEditNearbyUsers(internalData, externalData, container, taskIndex, workstationCountry, workstationCity) {
    if (!workstationCountry || !workstationCity) {
        container.innerHTML = '<small class="text-muted">Select workstation to see nearby resources</small>';
        return;
    }
    
    // Get workstation coordinates
    const containerElement = document.getElementById('edit-work-plan-tasks');
    const tasks = containerElement.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    let workstationLatitude = null;
    let workstationLongitude = null;
    
    if (currentTask) {
        const workStationSelect = currentTask.querySelector('select[name*="[work_station_id]"]');
        if (workStationSelect && workStationSelect.value) {
            const selectedWorkStationOption = workStationSelect.options[workStationSelect.selectedIndex];
            if (selectedWorkStationOption) {
                workstationLatitude = parseFloat(selectedWorkStationOption.getAttribute('data-latitude'));
                workstationLongitude = parseFloat(selectedWorkStationOption.getAttribute('data-longitude'));
            }
        }
    }
    
    let nearbyUsers = [];
    
    // Filter nearby users from internal data
    if (internalData.success && internalData.users.length > 0) {
        nearbyUsers = nearbyUsers.concat(
            internalData.users.filter(user => 
                user.country === workstationCountry && user.city === workstationCity
            )
        );
    }
    
    // Filter nearby users from external data
    if (externalData.success && externalData.users.length > 0) {
        nearbyUsers = nearbyUsers.concat(
            externalData.users.filter(user => 
                user.country === workstationCountry && user.city === workstationCity
            )
        );
    }
    
    if (nearbyUsers.length > 0) {
        let usersHtml = '<div class="assigned-users-checkboxes">';
        
        // Add nearby indicator with distance info
        const distanceInfo = workstationLatitude && workstationLongitude ? 
            'Distance calculated from workstation location' : 
            'Distance calculation requires workstation coordinates';
        
        usersHtml += `
            <div class="alert alert-success alert-sm mb-2" role="alert">
                <small><strong>📍 Nearby Resources:</strong> ${nearbyUsers.length} resources in ${workstationCity}, ${workstationCountry}</small><br>
                <small class="text-muted">${distanceInfo}</small>
            </div>
        `;
        
        nearbyUsers.forEach(user => {
            // Get detailed skill information
            const serviceSkills = user.service_skills || [];
            const equipmentSkills = user.equipment_skills || [];
            const allRelevantSkills = user.all_relevant_skills || [];
            const hourlyRate = user.hourly_rate || 'Not set';
            
            // Create skill details
            let skillDetails = '';
            
            // Service skills (always show if available)
            if (serviceSkills.length > 0) {
                serviceSkills.forEach(skill => {
                    const serviceBadgeClass = getSkillLevelBadgeClass(skill.level);
                    skillDetails +=
                        `<span class="badge ${serviceBadgeClass} me-1 mb-1">📋 ${skill.service_name}: ${skill.level}</span>`;
                });
            }
            
            // Equipment skills (show if equipment is selected and user has equipment skills)
            if (equipmentSkills.length > 0) {
                equipmentSkills.forEach(skill => {
                    const equipmentBadgeClass = getSkillLevelBadgeClass(skill.level);
                    skillDetails +=
                        `<span class="badge ${equipmentBadgeClass} me-1 mb-1">⚙️ ${skill.equipment_name}: ${skill.level}</span>`;
                });
            }
            
            // If no skills found, show message
            if (allRelevantSkills.length === 0) {
                skillDetails = '<small class="text-muted">No matching skills found</small>';
            }
            
            // Create skill summary
            let skillSummary = '';
            if (serviceSkills.length > 0 && equipmentSkills.length > 0) {
                skillSummary = '<small class="text-success">✓ Has both service and equipment skills</small>';
            } else if (serviceSkills.length > 0) {
                skillSummary = '<small class="text-primary">✓ Has service skills</small>';
            } else if (equipmentSkills.length > 0) {
                skillSummary = '<small class="text-warning">✓ Has equipment skills</small>';
            }
            
            // Determine user type
            const userType = internalData.users.some(u => u.id === user.id) ? 'internal' : 'external';
            const userTypeBadge = userType === 'internal' ?
                '<span class="badge bg-primary text-white me-1">Internal</span>' :
                '<span class="badge bg-info text-white me-1">External</span>';
            
            // Calculate distance between user and workstation
            const distance = calculateEditDistance(user.latitude, user.longitude, workstationLatitude, workstationLongitude);
            const distanceText = distance ? `${distance.toFixed(1)} km` : 'Distance unknown';
            
            // Determine distance color based on proximity
            let distanceColor = 'bg-secondary'; // Default for unknown distance
            if (distance !== null) {
                if (distance <= 5) {
                    distanceColor = 'bg-success'; // Green for very close (0-5 km)
                } else if (distance <= 15) {
                    distanceColor = 'bg-warning text-dark'; // Yellow for close (5-15 km)
                } else if (distance <= 50) {
                    distanceColor = 'bg-info'; // Blue for moderate (15-50 km)
                } else {
                    distanceColor = 'bg-danger'; // Red for far (50+ km)
                }
            }
            
            // Location badge for nearby users with highlighted distance
            const locationBadge = `<span class="badge bg-success text-white me-1">📍 ${user.city}, ${user.country}</span> <span class="badge ${distanceColor} me-1">${distanceText}</span>`;
            
            // Check availability
            const isAvailable = user.is_available !== false;
            const availabilityMessage = user.availability_message || '';
            const disabledAttr = !isAvailable ? 'disabled' : '';
            const unavailableClass = !isAvailable ? 'border-danger' : '';
            const unavailableText = !isAvailable ? `<small class="text-danger d-block mt-1"><strong>${availabilityMessage}</strong></small>` : '';
            
            usersHtml += `
                <div class="form-check form-check-sm mb-2 p-2 border rounded user-card border-success bg-light-success ${unavailableClass}" ${!isAvailable ? 'style="opacity: 0.7;"' : ''}>
                    <input class="form-check-input" type="radio" 
                           name="work_plan[${taskIndex}][assigned_user_id]" 
                           value="${user.id}" 
                           id="edit_user_${taskIndex}_${user.id}"
                           ${disabledAttr}
                           onchange="toggleEditUserEquipmentSelection(${taskIndex}, ${user.id}, this.checked)">
                    <label class="form-check-label text-sm w-100 ${!isAvailable ? 'text-muted' : ''}" for="edit_user_${taskIndex}_${user.id}" style="${!isAvailable ? 'cursor: not-allowed;' : ''}">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div class="fw-medium">${user.name} ${userTypeBadge} ${locationBadge}</div>
                            <div class="text-success fw-semibold">${hourlyRate}/hr</div>
                        </div>
                        <div class="mb-1">${skillSummary}</div>
                        <div class="skill-badges-container">
                            ${skillDetails}
                        </div>
                        ${unavailableText}
                        <div class="mt-1" id="edit-user-equipment-${taskIndex}-${user.id}" style="display: none;">
                            <small class="text-muted d-block mb-1">Select skills to assign to ${user.name}:</small>
                            <div class="user-equipment-checkboxes" id="edit-user-equipment-checkboxes-${taskIndex}-${user.id}">
                                <!-- Skill options will be loaded here -->
                            </div>
                        </div>
                    </label>
                </div>
            `;
        });
        usersHtml += '</div>';
        container.innerHTML = usersHtml;
    } else {
        container.innerHTML = '<small class="text-muted">No nearby resources found in ' + workstationCity + ', ' + workstationCountry + '</small>';
    }
}

// Toggle columns visibility based on content
function toggleEditColumnsBasedOnContent(taskIndex, internalData, externalData, workstationCountry, workstationCity) {
    const internalResourcesCol = document.getElementById(`edit-internal-resources-col-${taskIndex}`);
    const externalResourcesCol = document.getElementById(`edit-external-resources-col-${taskIndex}`);
    const nearbyResourcesCol = document.getElementById(`edit-nearby-resources-col-${taskIndex}`);
    
    // Check if internal column has content
    const hasInternalUsers = internalData.success && internalData.users.length > 0;
    let hasFilteredInternalUsers = false;
    
    if (hasInternalUsers) {
        // Check if there are non-nearby internal users
        if (workstationCountry && workstationCity) {
            hasFilteredInternalUsers = internalData.users.some(user => 
                !(user.country === workstationCountry && user.city === workstationCity)
            );
        } else {
            hasFilteredInternalUsers = true;
        }
    }
    
    // Check if external column has content
    const hasExternalUsers = externalData.success && externalData.users.length > 0;
    let hasFilteredExternalUsers = false;
    
    if (hasExternalUsers) {
        // Check if there are non-nearby external users
        if (workstationCountry && workstationCity) {
            hasFilteredExternalUsers = externalData.users.some(user => 
                !(user.country === workstationCountry && user.city === workstationCity)
            );
        } else {
            hasFilteredExternalUsers = true;
        }
    }
    
    // Check if nearby column has content
    let hasNearbyUsers = false;
    if (workstationCountry && workstationCity) {
        const nearbyUsers = [];
        
        // Check internal nearby users
        if (internalData.success && internalData.users.length > 0) {
            nearbyUsers.push(...internalData.users.filter(user => 
                user.country === workstationCountry && user.city === workstationCity
            ));
        }
        
        // Check external nearby users
        if (externalData.success && externalData.users.length > 0) {
            nearbyUsers.push(...externalData.users.filter(user => 
                user.country === workstationCountry && user.city === workstationCity
            ));
        }
        
        hasNearbyUsers = nearbyUsers.length > 0;
    }
    
    // If absolutely no users anywhere, keep internal column visible full width for the message
    const noUsersAtAll = !hasInternalUsers && !hasExternalUsers && !hasNearbyUsers;
    if (noUsersAtAll) {
        if (internalResourcesCol) {
            internalResourcesCol.style.display = 'block';
            internalResourcesCol.className = 'col-md-12';
        }
        if (externalResourcesCol) {
            externalResourcesCol.style.display = 'none';
        }
        if (nearbyResourcesCol) {
            nearbyResourcesCol.style.display = 'none';
        }
        console.log('Edit Column visibility updated (no users at all):', {
            taskIndex: taskIndex,
            visibleColumns: ['internal'],
            columnWidth: 'col-md-12',
            hasInternal: false,
            hasExternal: false,
            hasNearby: false
        });
        return;
    }
    
    // Count visible columns
    const visibleColumns = [];
    if (hasFilteredInternalUsers) visibleColumns.push('internal');
    if (hasFilteredExternalUsers) visibleColumns.push('external');
    if (hasNearbyUsers) visibleColumns.push('nearby');
    
    // Calculate column widths based on visible columns
    let columnWidth = '';
    if (visibleColumns.length === 1) {
        columnWidth = 'col-md-12';
    } else if (visibleColumns.length === 2) {
        columnWidth = 'col-md-6';
    } else if (visibleColumns.length === 3) {
        columnWidth = 'col-md-4';
    }
    
    // Show/hide and resize columns
    if (internalResourcesCol) {
        if (hasFilteredInternalUsers) {
            internalResourcesCol.style.display = 'block';
            internalResourcesCol.className = columnWidth;
        } else {
            internalResourcesCol.style.display = 'none';
        }
    }
    
    if (externalResourcesCol) {
        if (hasFilteredExternalUsers) {
            externalResourcesCol.style.display = 'block';
            externalResourcesCol.className = columnWidth;
        } else {
            externalResourcesCol.style.display = 'none';
        }
    }
    
    if (nearbyResourcesCol) {
        if (hasNearbyUsers) {
            nearbyResourcesCol.style.display = 'block';
            nearbyResourcesCol.className = columnWidth;
        } else {
            nearbyResourcesCol.style.display = 'none';
        }
    }
    
    console.log('Edit Column visibility updated:', {
        taskIndex: taskIndex,
        visibleColumns: visibleColumns,
        columnWidth: columnWidth,
        hasInternal: hasFilteredInternalUsers,
        hasExternal: hasFilteredExternalUsers,
        hasNearby: hasNearbyUsers
    });
}

// Reload users for a specific task (used when job type or workstation changes)
function reloadEditUsersForTask(taskIndex) {
    const container = document.getElementById('edit-work-plan-tasks');
    const tasks = container.querySelectorAll('.edit-work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Get the equipment data from the service selection
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    if (!taskNameSelect || !taskNameSelect.value) {
        console.log('No service selected, cannot reload users');
        return;
    }
    
    const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
    const equipmentData = selectedOption.getAttribute('data-equipment');
    
    console.log('reloadEditUsersForTask called for task', taskIndex);
    
    if (equipmentData && equipmentData !== '[]') {
        try {
            const equipments = JSON.parse(equipmentData);
            console.log('Reloading users for task', taskIndex, 'with equipments:', equipments);
            loadEditAssignedUsers(taskIndex, equipments);
        } catch (e) {
            console.log('Error parsing equipment data:', e);
            loadEditAssignedUsers(taskIndex, []);
        }
    } else {
        console.log('No equipment data, reloading users without equipment');
        loadEditAssignedUsers(taskIndex, []);
    }
}
</script>
@endpush
