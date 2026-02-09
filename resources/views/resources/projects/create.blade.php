@extends('layout.layout')

@php
$title = 'Create Project';
$subTitle = 'Add New Project';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div
        class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-3">
            <a href="{{ route('projects.index') }}"
                class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2">
                <iconify-icon icon="lucide:arrow-left" class="icon"></iconify-icon>
                Back to Projects
            </a>
        </div>

    </div>

    <div class="card-body p-24">
        @if(session('success'))
        <div class="alert alert-success radius-8">{{ session('success') }}</div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger radius-8">{{ session('error') }}</div>
        @endif

        @if($errors->any())
        <div class="alert alert-danger radius-8">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form id="createProjectForm" action="{{ route('projects.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row">
                {{-- Basic Project Info --}}
                <div class="col-12 mb-20">
                    <h5 class="fw-semibold text-primary-light mb-3">Project Information</h5>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Project Name <span class="text-danger">*</span>
                    </label>
                    <input type="text" class="form-control radius-8" name="name" value="{{ old('name') }}" placeholder="e.g., Website Development" required>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country</label>
                    <select class="form-control radius-8" name="country">
                        <option value="">Select Country</option>
                        @foreach($countries as $country)
                        <option value="{{ $country->name }}" {{ old('country') == $country->name ? 'selected' : '' }}>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>


                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Project Stage <span class="text-danger">*</span></label>
                    <select class="form-control radius-8" name="project_stage" id="projectStageSelect" required onchange="updateStageInfo()">
                        <option value="">Select project stage...</option>
                        <optgroup label="Soft Booking">
                            <option value="opportunity" data-booking="soft" {{ old('project_stage') == 'opportunity' ? 'selected' : '' }}>Opportunity</option>
                            <option value="proposal_sent" data-booking="soft" {{ old('project_stage') == 'proposal_sent' ? 'selected' : '' }}>Proposal Sent</option>
                            <option value="under_negotiation" data-booking="soft" {{ old('project_stage') == 'under_negotiation' ? 'selected' : '' }}>Under Negotiation</option>
                        </optgroup>
                        <optgroup label="Hard Booking">
                            <option value="high_probability" data-booking="hard" {{ old('project_stage') == 'high_probability' ? 'selected' : '' }}>70% Above Probability</option>
                            <option value="won" data-booking="hard" {{ old('project_stage') == 'won' ? 'selected' : '' }}>Won</option>
                        </optgroup>
                    </select>
                    <div id="stageInfoBox" class="mt-2 p-2 border rounded" style="display: none; background-color: #f8f9fa; font-size: 0.85rem;">
                        <div class="d-flex justify-content-between align-items-center">
                            <small id="bookingBadge" class="badge"></small>
                            <small class="text-muted" id="stageDescription"></small>
                        </div>
                    </div>
                </div>


                @php
                $authUser = auth()->user();
                $isProjectManager = $authUser->hasRole('Project Manager');
                @endphp

                <div class="col-4 mb-20">
                    <label for="project_manager_id" class="form-label fw-semibold text-primary-light text-sm mb-8">
                        Project Manager
                    </label>

                    <div class="form-group">
                        <select name="project_manager_id" id="project_manager_id" class="form-control"
                            {{ $isProjectManager ? 'disabled' : '' }}>

                            {{-- Show placeholder only when not disabled --}}
                            @unless($isProjectManager)
                            <option value="">Select Project Manager</option>
                            @endunless

                                @foreach($projectManagers as $manager)
                            <option value="{{ $manager->id }}" {{
                        ($isProjectManager && $authUser->id == $manager->id) ||
                        (isset($project) && $project->project_manager_id == $manager->id) ||
                        (old('project_manager_id') == $manager->id)
                        ? 'selected' : ''
                    }}>
                                    {{ $manager->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                    {{-- Hidden input to preserve PM ID if dropdown is disabled --}}
                    @if($isProjectManager)
                    <input type="hidden" name="project_manager_id" value="{{ $authUser->id }}">
                    @endif
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Start Date</label>
                    <input type="date" class="form-control radius-8" name="start_date" id="projectStartDate"
                        min="<?php echo date('Y-m-d'); ?>" value="{{ old('start_date') }}" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                    <small class="text-muted">Auto-updated based on first task's start date</small>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">End Date</label>
                    <input type="date" class="form-control radius-8" name="end_date" id="projectEndDate" min="<?php echo date('Y-m-d'); ?>" value="{{ old('end_date') }}" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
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
                                            <option value="{{ $client->id }}" {{ old('portal_client_id') == $client->id ? 'selected' : '' }}>{{ $client->name }} ({{ $client->email }})</option>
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

                <div class="col-12 mb-20" id="workPlanContent">
                    <div class="border rounded p-3 bg-light-soft">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <label class="form-label fw-semibold text-primary-light text-sm mb-0">Project Tasks</label>
                                <p class="text-muted text-xs mb-0">Define the steps and assign resources for this project</p>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm px-4" onclick="addWorkPlanTask()">
                                <iconify-icon icon="mdi:plus" class="me-1"></iconify-icon> Add Task
                            </button>
                        </div>
                        
                        <div id="work-plan-tasks">
                            <!-- Tasks will be added dynamically here -->
                        </div>

                        <div class="mt-4 pt-3 border-top">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Overall Work Plan Notes</label>
                            <textarea class="form-control radius-8" name="work_plan_notes" rows="3"
                                placeholder="Any general instructions or notes for the entire project work plan...">{{ old('work_plan_notes') }}</textarea>
                        </div>
                    </div>
                </div>
                    <small class="text-muted">
                        <iconify-icon icon="mdi:information" class="text-primary"></iconify-icon> 
                        Select multiple parent services by checking the boxes
                    </small>

                
                {{-- Budget Information --}}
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
                        <input type="text" class="form-control radius-end-8 bg-light-soft fw-bold text-primary" id="totalBudget" name="total_budget" readonly style="cursor: not-allowed;" value="{{ App\Helpers\CurrencyHelper::format(0) }}">
                    </div>
                    <small class="text-muted">Includes task costs + Project Manager & Risk margins</small>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Final Selling Price</label>
                    <div class="input-group">
                        <span class="input-group-text bg-base border-end-0 radius-start-8 fw-bold text-success">
                            $
                        </span>
                        <input type="text" class="form-control radius-end-8 bg-light-soft fw-bold text-success" id="sellingPriceInput" name="selling_price" readonly style="cursor: not-allowed;" value="{{ App\Helpers\CurrencyHelper::format(0) }}">
                    </div>
                    <small class="text-muted">Auto-calculated: (Costs + Internal Margins) / (1 - Selling Margin)</small>
                </div>

                {{-- Row 2: Budget Breakdown --}}
                <div class="col-12 mb-30">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Cost Breakdown</label>
                    <div id="budgetBreakdown" class="border rounded p-3 bg-light-soft" style="min-height: 100px;">
                        <div class="text-center py-4">
                            <iconify-icon icon="mdi:chart-pie" class="fs-1 text-muted opacity-25"></iconify-icon>
                            <p class="text-muted text-sm mt-2">No tasks added yet</p>
                        </div>
                    </div>
                </div>

                {{-- Row 3: Internal Margins --}}
                <div class="col-12 mb-10">
                    <p class="fw-medium text-primary-light text-sm border-bottom pb-2 mb-3">Internal Margin Configuration</p>
                </div>
                <div class="col-md-6 mb-24">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Project Manager Margin (%)</label>
                    <div class="input-group">
                        <input type="number" class="form-control radius-start-8" name="project_manager_margin" id="projectManagerMargin" placeholder="0" min="0" max="100" step="0.01" value="{{ old('project_manager_margin', 0) }}" onchange="calculateTotalBudget()">
                        <span class="input-group-text bg-base border-start-0 radius-end-8">%</span>
                    </div>
                    <small class="text-muted">Incentive margin for project management</small>
                </div>

                <div class="col-md-6 mb-24">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Risk Allocation (%)</label>
                    <div class="input-group">
                        <input type="number" class="form-control radius-start-8" name="risk_allocation" id="riskAllocation" placeholder="0" min="0" max="100" step="0.01" value="{{ old('risk_allocation', 0) }}" onchange="calculateTotalBudget()">
                        <span class="input-group-text bg-base border-start-0 radius-end-8">%</span>
                    </div>
                    <small class="text-muted">Buffer for unforeseen project risks</small>
                </div>

                {{-- Row 4: Profitability & Status --}}
                <div class="col-12 mb-10 mt-2">
                    <p class="fw-medium text-primary-light text-sm border-bottom pb-2 mb-3">Profitability & Final Status</p>
                </div>
                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Net Profit / Selling Margin (%)</label>
                    <div class="input-group">
                        <input type="number" class="form-control radius-start-8 border-success" name="selling_margin" id="sellingMargin" placeholder="0" min="0" max="100" step="0.01" value="{{ old('selling_margin', 0) }}" onchange="calculateSellingPrice()">
                        <span class="input-group-text bg-success-focus border-success border-start-0 radius-end-8 text-success fw-bold">%</span>
                    </div>
                    <small class="text-muted">Desired profit percentage on total selling price</small>
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Project Status</label>
                    <div class="d-flex align-items-center h-100 ps-2">
                        <div class="form-check checked-warning d-flex align-items-center gap-2">
                            <input class="form-check-input" type="radio" name="status" id="status_planned"
                                value="planned" {{ old('status', 'planned') == 'planned' ? 'checked' : '' }}>
                            <label
                                class="form-check-label line-height-1 fw-semibold text-secondary-light text-sm d-flex align-items-center gap-2"
                                for="status_planned">
                                <span class="w-12-px h-12-px bg-warning-600 rounded-circle shadow-sm"></span> Initial Planning
                            </label>
                        </div>
                    </div>
                </div>

                <div class="col-12 mb-30 border-top pt-20 mt-20">
                    <div class="d-flex align-items-center justify-content-between">
                        <button type="button" class="btn btn-outline-info btn-sm px-3 radius-8 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#editStageDescModal">
                            <iconify-icon icon="mdi:information-outline" class="fs-5"></iconify-icon>
                            Review Stage Definitions
                        </button>
                        
                        <div class="d-flex align-items-center gap-3">
                            <a href="{{ route('projects.index') }}"
                                class="btn btn-outline-secondary px-40 py-12 radius-8 fw-medium">Cancel Changes</a>

                            <button type="submit" class="btn btn-primary px-48 py-12 radius-8 fw-bold">
                                <iconify-icon icon="mdi:check-circle-outline" class="me-2"></iconify-icon>
                                Confirm & Create Project
                            </button>
                        </div>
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
                            {{-- Fallback input if needed, but we try to match site create logic --}}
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

{{-- Edit Stage Descriptions Modal --}}
<div class="modal fade" id="editStageDescModal" tabindex="-1" aria-labelledby="editStageDescLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="editStageDescLabel">Edit Stage Descriptions</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light d-flex align-items-center gap-2">
                        <span class="badge bg-info">Soft Booking</span> Opportunity
                    </label>
                    <textarea class="form-control radius-8" id="edit_desc_opportunity" rows="2">Initial prospect or potential project identified</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light d-flex align-items-center gap-2">
                        <span class="badge bg-info">Soft Booking</span> Proposal Sent
                    </label>
                    <textarea class="form-control radius-8" id="edit_desc_proposal_sent" rows="2">Detailed proposal submitted to client</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light d-flex align-items-center gap-2">
                        <span class="badge bg-info">Soft Booking</span> Under Negotiation
                    </label>
                    <textarea class="form-control radius-8" id="edit_desc_under_negotiation" rows="2">Active discussions on terms and conditions</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light d-flex align-items-center gap-2">
                        <span class="badge bg-success">Hard Booking</span> 70% Above Probability
                    </label>
                    <textarea class="form-control radius-8" id="edit_desc_high_probability" rows="2">High confidence deal, verbal commitment received</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold text-primary-light d-flex align-items-center gap-2">
                        <span class="badge bg-success">Hard Booking</span> Won
                    </label>
                    <textarea class="form-control radius-8" id="edit_desc_won" rows="2">Contract signed, project confirmed and awarded</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updateStageDescriptions()">Save Changes</button>
            </div>
        </div>
    </div>
</div>

{{-- Include Common Work Plan Styles --}}
@include('resources.projects.partials.work-plan-styles')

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

.workplan-select option[value="new_site"] {
    background-color: #e7f1ff;
    color: #0d6efd;
    font-weight: 600;
}

/* Custom Alert for Task Validation */
.alert-warning {
    background-color: #fff9e6;
    border-color: #ffda6a;
    color: #856404;
}

.alert-heading {
    font-weight: 700;
}

/* ============================================================
   PARENT SERVICE CHECKBOXES - CLEAN DESIGN
   ============================================================ */

/* Checkbox Container */
#parentServiceCheckboxes {
    min-height: 100px;
}

#parentServiceCheckboxes::-webkit-scrollbar {
    width: 8px;
}

#parentServiceCheckboxes::-webkit-scrollbar-track {
    background: #f1f3f5;
    border-radius: 4px;
}

#parentServiceCheckboxes::-webkit-scrollbar-thumb {
    background: #cbd5e0;
    border-radius: 4px;
}

#parentServiceCheckboxes::-webkit-scrollbar-thumb:hover {
    background: #a0aec0;
}

/* Checkbox Items */
.parent-service-checkbox {
    width: 1.2em;
    height: 1.2em;
    cursor: pointer;
    border: 2px solid #cbd5e0;
    border-radius: 4px;
}

.parent-service-checkbox:checked {
    background-color: #0d6efd;
    border-color: #0d6efd;
}

.parent-service-checkbox:hover {
    border-color: #0d6efd;
}

/* Hover effect for checkbox containers */
.hover-shadow:hover {
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.15);
    border-color: #0d6efd !important;
    transform: translateY(-2px);
}

.cursor-pointer {
    cursor: pointer;
}

/* Sub-services grouping */
.service-item {
    transition: background-color 0.2s ease;
}

.service-item:hover {
    background-color: #f8f9fa;
    border-radius: 4px;
}

/* Parent Service Count Badge Animation */
#parentServiceCount {
    transition: all 0.3s ease;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: scale(0.8);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}
</style>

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

// ---------- HIERARCHICAL SERVICE SELECTION FUNCTIONS ----------
// Note: APP_URL is already declared in work-plan-scripts.blade.php partial

function loadParentServices() {
    const categoryId = document.getElementById('serviceCategorySelect').value;
    const parentServiceCheckboxes = document.getElementById('parentServiceCheckboxes');
    const subServicesSection = document.getElementById('subServicesSection');
    const countBadge = document.getElementById('parentServiceCount');
    
    // Reset count badge
    if (countBadge) {
        countBadge.style.display = 'none';
    }
    
    // Clear existing checkboxes
    parentServiceCheckboxes.innerHTML = '';
    subServicesSection.style.display = 'none';
    document.getElementById('subServicesList').innerHTML = '';
    
    if (categoryId) {
        // Show loading state
        parentServiceCheckboxes.innerHTML = `
            <div class="text-center text-muted py-3">
                <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                <span>Loading parent services...</span>
            </div>
        `;
        
        // Fetch parent services for this category
        fetch(`${APP_URL}/dashboard/parent-services/category/${categoryId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.parent_services.length > 0) {
                    let checkboxesHtml = '<div class="row g-2">';
                    
                    data.parent_services.forEach(parentService => {
                        checkboxesHtml += `
                            <div class="col-md-6">
                                <div class="form-check p-3 border rounded-2 bg-white hover-shadow" style="transition: all 0.2s ease;">
                                    <input class="form-check-input parent-service-checkbox" 
                                           type="checkbox" 
                                           name="parent_service_ids[]" 
                                           value="${parentService.id}" 
                                           id="parent_service_${parentService.id}"
                                           onchange="updateParentServiceCount(); loadSubServices();">
                                    <label class="form-check-label w-100 cursor-pointer" for="parent_service_${parentService.id}">
                                        <div class="d-flex align-items-center">
                                            <iconify-icon icon="mdi:folder-open" class="text-primary me-2 fs-5"></iconify-icon>
                                            <span class="fw-medium">${parentService.name}</span>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        `;
                    });
                    
                    checkboxesHtml += '</div>';
                    parentServiceCheckboxes.innerHTML = checkboxesHtml;
                } else {
                    parentServiceCheckboxes.innerHTML = `
                        <div class="text-center text-muted py-3">
                            <iconify-icon icon="mdi:information-outline" class="fs-2"></iconify-icon>
                            <p class="mb-0 mt-2">No parent services available for this category</p>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error loading parent services:', error);
                parentServiceCheckboxes.innerHTML = `
                    <div class="text-center text-danger py-3">
                        <iconify-icon icon="mdi:alert-circle-outline" class="fs-2"></iconify-icon>
                        <p class="mb-0 mt-2">Error loading parent services</p>
                    </div>
                `;
            });
    } else {
        parentServiceCheckboxes.innerHTML = `
            <div class="text-center text-muted py-3">
                <iconify-icon icon="mdi:folder-open-outline" class="fs-2"></iconify-icon>
                <p class="mb-0 mt-2">Please select a service category first</p>
            </div>
        `;
    }
}

// Update parent service count
function updateParentServiceCount() {
    const checkboxes = document.querySelectorAll('.parent-service-checkbox:checked');
    const countBadge = document.getElementById('parentServiceCount');
    
    if (countBadge) {
        if (checkboxes.length > 0) {
            countBadge.textContent = `${checkboxes.length} selected`;
            countBadge.style.display = 'inline-block';
        } else {
            countBadge.style.display = 'none';
        }
    }
}

function loadSubServices() {
    const subServicesSection = document.getElementById('subServicesSection');
    const subServicesList = document.getElementById('subServicesList');
    
    // Get all selected parent service IDs from checkboxes
    const selectedCheckboxes = document.querySelectorAll('.parent-service-checkbox:checked');
    const selectedParentServiceIds = Array.from(selectedCheckboxes).map(cb => cb.value);
    
    console.log('Selected parent service IDs:', selectedParentServiceIds);
    
    // Clear existing sub-services
    subServicesList.innerHTML = '';
    
    if (selectedParentServiceIds.length > 0) {
        // Show sub-services section
        subServicesSection.style.display = 'block';
        
        // Show loading message
        subServicesList.innerHTML = '<div class="text-muted text-center py-3"><span class="spinner-border spinner-border-sm me-2"></span>Loading sub-services...</div>';
        
        // Fetch sub-services for all selected parent services
        const fetchPromises = selectedParentServiceIds.map(parentServiceId =>
            fetch(`${APP_URL}/dashboard/services/parent-service/${parentServiceId}`)
                .then(response => response.json())
        );
        
        Promise.all(fetchPromises)
            .then(results => {
                // Clear loading message
                subServicesList.innerHTML = '';
                
                let allServices = [];
                let hasServices = false;
                
                // Combine all services from all parent services
                results.forEach((data, index) => {
                    if (data.success && data.services.length > 0) {
                        hasServices = true;
                        
                        // Get parent service name for grouping from checkbox label
                        const parentServiceCheckbox = document.getElementById(`parent_service_${selectedParentServiceIds[index]}`);
                        const parentServiceName = parentServiceCheckbox ? 
                            parentServiceCheckbox.nextElementSibling.querySelector('span').textContent : 
                            `Parent Service ${index + 1}`;
                        
                        // Add a heading for this parent service group
                        const groupHeading = document.createElement('div');
                        groupHeading.className = 'fw-semibold text-primary mb-2 mt-3 pb-2 border-bottom';
                        groupHeading.innerHTML = `<iconify-icon icon="mdi:folder-open" class="me-1"></iconify-icon>${parentServiceName}`;
                        subServicesList.appendChild(groupHeading);
                        
                        // Add services from this parent
                        data.services.forEach(service => {
                            // Prepare equipment data
                            const equipmentData = service.equipments ? JSON.stringify(service.equipments) : '[]';
                            // Handle 0 properly - if planned_hours is 0, keep it as '0', otherwise use the value or empty string
                            const plannedHours = service.planned_hours !== null && service.planned_hours !== undefined ? service.planned_hours : '';
                            // Get requires_multiple_resources flag
                            const requiresMultipleResources = service.requires_multiple_resources ? '1' : '0';
                            
                            const serviceDiv = document.createElement('div');
                            serviceDiv.className = 'form-check mb-2 service-item ps-3';
                            serviceDiv.innerHTML = `
                                <input class="form-check-input service-checkbox" type="checkbox" name="selected_services[]" value="${service.id}" id="service_${service.id}" data-equipment='${equipmentData}' data-planned-hours='${plannedHours}' data-requires-multiple-resources='${requiresMultipleResources}' onchange="updateWorkPlanInfo()">
                                <label class="form-check-label d-flex align-items-center gap-2" for="service_${service.id}">
                                    <span class="fw-medium">${service.name}</span>
                                    ${service.description ? `<small class="text-muted">- ${service.description}</small>` : ''}
                                    ${service.planned_hours ? `<span class="badge bg-info text-white ms-auto">${service.planned_hours}h</span>` : ''}
                                </label>
                            `;
                            subServicesList.appendChild(serviceDiv);
                        });
                    }
                });
                
                if (!hasServices) {
                    subServicesList.innerHTML =
                        '<div class="text-muted text-center py-3">No sub-services available for the selected parent services</div>';
                }

                // Update Work Plan section visibility
                updateWorkPlanInfo();
            })
            .catch(error => {
                console.error('Error loading sub-services:', error);
                subServicesList.innerHTML =
                    '<div class="text-danger text-center py-3">Error loading sub-services</div>';

                // Update Work Plan section visibility
                updateWorkPlanInfo();
            });
    } else {
        subServicesSection.style.display = 'none';
        // Update Work Plan section visibility
        updateWorkPlanInfo();
    }
}

// ---------- WORK PLAN FUNCTIONS ----------

// Calculate and update total budget
function calculateTotalBudget() {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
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
    const projectManagerMargin = parseFloat(document.getElementById('projectManagerMargin')?.value || 0);
    const riskAllocation = parseFloat(document.getElementById('riskAllocation')?.value || 0);
    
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
    const totalBudgetInput = document.getElementById('totalBudget');
    if (totalBudgetInput) {
        totalBudgetInput.value = CURRENCY_SYMBOL + totalBudgetWithMargins.toFixed(2);
    }
    
    // Calculate and update selling price
    calculateSellingPrice();

    // Update budget breakdown
    const budgetBreakdownDiv = document.getElementById('budgetBreakdown');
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

// Calculate selling price based on budget and margins
function calculateSellingPrice() {
    // Get current budget from the total budget input (which now includes PM and Risk margins)
    const totalBudgetInput = document.getElementById('totalBudget');
    let budget = 0;
    
    if (totalBudgetInput && totalBudgetInput.value) {
        // Extract numeric value from currency format (remove currency symbol and commas)
        const budgetText = totalBudgetInput.value.replace(new RegExp(`[${CURRENCY_SYMBOL.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')},]`, 'g'), '');
        budget = parseFloat(budgetText) || 0;
    }
    
    // Get selling margin percentage (PM and Risk margins are already included in budget)
    const sellingMargin = parseFloat(document.getElementById('sellingMargin')?.value || 0);
    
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
    const sellingPriceInput = document.getElementById('sellingPriceInput');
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

// Validate if a task is complete before allowing next task
function validateTaskCompletion(task, taskIndex) {
    const requiredFields = [
        { selector: 'select[name*="[task_name]"]', name: 'Task Name' },
        { selector: 'input[name*="[required_hours]"]', name: 'Required Hours' },
        { selector: 'input[name*="[start_date]"]', name: 'Start Date' },
        { selector: 'input[name*="[end_date]"]', name: 'End Date' }
    ];
    
    let missingFields = [];
    
    requiredFields.forEach(field => {
        const element = task.querySelector(field.selector);
        if (!element || !element.value.trim()) {
            missingFields.push(field.name);
        }
    });
    
    // Check if user is selected (support both single and multiple selection)
    const assignedUserRadio = task.querySelector('input[name*="[assigned_user_id]"]:checked');
    const assignedUserCheckboxes = task.querySelectorAll('input[name*="[assigned_user_ids][]"]:checked');
    
    if (!assignedUserRadio && assignedUserCheckboxes.length === 0) {
        missingFields.push('User Assignment');
    } else {
        // Check if user(s) have skills OR equipment selected (at least one required)
        let hasValidAssignment = false;
        
        if (assignedUserRadio) {
            // Single user selection
            const userId = assignedUserRadio.value;
            const userSkillsCheckboxes = task.querySelectorAll(`input[name*="[user_skills][${userId}]"]:checked`);
            const selectedEquipmentCheckboxes = task.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
            
            if (userSkillsCheckboxes.length > 0 || selectedEquipmentCheckboxes.length > 0) {
                hasValidAssignment = true;
            }
        } else if (assignedUserCheckboxes.length > 0) {
            // Multiple user selection - check if at least one user has skills/equipment OR equipment is selected
            const selectedEquipmentCheckboxes = task.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
            
            // If equipment is selected, that's valid
            if (selectedEquipmentCheckboxes.length > 0) {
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

function generateNumericJobKey() {
    // Generate a numeric job key based on current task count
    const container = document.getElementById('work-plan-tasks');
    const taskCount = container ? container.querySelectorAll('.work-plan-task').length : 0;
    const jobNumber = (taskCount + 1).toString().padStart(3, '0');
    return `Job-${jobNumber}`;
}

function getMinDate() {
    // Return today's date as minimum selectable date
    return new Date().toISOString().split('T')[0];
}

function getSuggestedStartDate(taskIndex) {
    // Get suggested start date based on previous task's end date
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    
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
function reloadUsersOnDateChange(taskIndex) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Check if service is selected
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    if (!taskNameSelect || !taskNameSelect.value) {
        return; // Don't reload if no service selected
    }
    
    // Get selected equipment
    const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
    const equipments = Array.from(selectedEquipmentCheckboxes).map(cb => {
        const equipmentId = parseInt(cb.value);
        const equipmentName = cb.closest('label').textContent.trim();
        return { id: equipmentId, name: equipmentName };
    });
    
    // Reload users with updated availability check
    loadAssignedUsers(taskIndex, equipments);
}

function updateEndDate(taskIndex) {
    // Calculate end date based on start date and required hours
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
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
            
            // Update next task's start date if it exists
            updateNextTaskStartDate(taskIndex);
        }
        
        // Sync project dates with tasks
        syncProjectDatesWithTasks();
    }
}

function updateNextTaskStartDate(taskIndex) {
    // Update the start date of the next task based on current task's end date
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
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
        updateNextTaskStartDate(taskIndex + 1);
    }
    
    // Sync project dates with tasks
    syncProjectDatesWithTasks();
}

// Sync project start and end dates with tasks
function syncProjectDatesWithTasks() {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const projectStartDateInput = document.getElementById('projectStartDate');
    const projectEndDateInput = document.getElementById('projectEndDate');
    
    if (!projectStartDateInput || !projectEndDateInput) return;
    
    if (tasks.length === 0) {
        // No tasks, clear project dates
        projectStartDateInput.value = '';
        projectEndDateInput.value = '';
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

// Global variable for services
const allCompanyServices = @json($allServices);

function getSelectedServicesOptions() {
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

function getWorkStationOptions() {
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

// ---------- JOB TYPE AND WORK STATION FUNCTIONS ----------
function toggleTaskWorkStation(taskIndex) {
    const jobTypeSelect = document.querySelector(`select[name="work_plan[${taskIndex}][job_type]"]`);
    const workStationField = document.getElementById(`workStationField_${taskIndex}`);
    const workStationSelect = document.querySelector(`select[name="work_plan[${taskIndex}][work_station_id]"]`);
    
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
    reloadUsersForTask(taskIndex);
}

// Reload users for a specific task (used when job type or workstation changes)
function reloadUsersForTask(taskIndex) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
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
    
    console.log('reloadUsersForTask called for task', taskIndex);
    
    // Check which equipment are actually selected
    const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
    const selectedEquipmentIds = Array.from(selectedEquipmentCheckboxes).map(cb => parseInt(cb.value));
    
    if (equipmentData && equipmentData !== '[]') {
        try {
            const equipments = JSON.parse(equipmentData);
            console.log('Reloading users for task', taskIndex, 'with equipments:', equipments);
            loadAssignedUsers(taskIndex, equipments);
        } catch (e) {
            console.log('Error parsing equipment data:', e);
            loadAssignedUsers(taskIndex, []);
        }
    } else {
        console.log('No equipment data, reloading users without equipment');
        loadAssignedUsers(taskIndex, []);
    }
}

function updateWorkPlanInfo() {
    const selectedServices = document.querySelectorAll('.service-checkbox:checked');
    const workPlanInfo = document.getElementById('workPlanInfo');
    const workPlanSection = document.getElementById('workPlanSection');
    const workPlanContent = document.getElementById('workPlanContent');

    if (selectedServices.length > 0) {
        // Show Work Plan section
        if (workPlanSection) {
            workPlanSection.style.display = 'block';
        }
        if (workPlanContent) {
            workPlanContent.style.display = 'block';
        }
    if (workPlanInfo) {
            workPlanInfo.style.display = 'block';
        }
    } else {
        // Hide Work Plan section
        if (workPlanSection) {
            workPlanSection.style.display = 'none';
        }
        if (workPlanContent) {
            workPlanContent.style.display = 'none';
        }
        if (workPlanInfo) {
            workPlanInfo.style.display = 'none';
        }

        // Clear any existing tasks
        const workPlanTasks = document.getElementById('work-plan-tasks');
        if (workPlanTasks) {
            workPlanTasks.innerHTML = '';
        }
    }
}

// ---------- WORK PLAN FUNCTIONS ----------
function addWorkPlanTask() {
    const container = document.getElementById('work-plan-tasks');
    if (!container) {
        alert('work-plan-tasks container not found');
        return;
    }

    const taskCount = container.querySelectorAll('.work-plan-task').length;
    
    // Validate previous task if it exists
    if (taskCount > 0) {
        const previousTask = container.querySelectorAll('.work-plan-task')[taskCount - 1];
        if (!validateTaskCompletion(previousTask, taskCount - 1)) {
            return; // Stop if previous task is not complete
        }
    }
    
    const predecessorsOptions = generatePredecessorsOptions(taskCount);
    
    // Calculate suggested start date based on previous task's end date
    const suggestedStartDate = getSuggestedStartDate(taskCount);

    const taskHtml = '<div class="work-plan-task border rounded p-3 mb-3">' +
        '<div class="task-content">' +
        '<div class="row">' +
        '<div class="col-md-3">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Task Name</label>' +
        '<select class="form-control" name="work_plan[' + taskCount +
        '][task_name]" required onchange="updateTaskEquipment(' + taskCount + ')">' +
        '<option value="">Select a sub-service...</option>' +
        getSelectedServicesOptions() +
        '</select>' +
        '</div>' +
        '<div class="col-md-2">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Required Hours</label>' +
        '<input type="number" class="form-control" name="work_plan[' + taskCount +
        '][required_hours]" placeholder="8" min="0" step="0.5" required onchange="updateEndDate(' + taskCount + '); calculateTotalBudget();">' +
        '</div>' +
        '<div class="col-md-2">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Start Date</label>' +
        '<input type="date" class="form-control" name="work_plan[' + taskCount + '][start_date]" value="' +
        suggestedStartDate + '" min="' + getMinDate() + '" onchange="updateEndDate(' + taskCount + '); reloadUsersOnDateChange(' + taskCount + '); syncProjectDatesWithTasks();">' +
        '</div>' +
        '<div class="col-md-2">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">End Date</label>' +
        '<input type="date" class="form-control" name="work_plan[' + taskCount + '][end_date]" min="' +
        suggestedStartDate + '" onchange="updateNextTaskStartDate(' + taskCount + '); syncProjectDatesWithTasks();">' +
        '</div>' +
        '<div class="col-md-2">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Predecessors</label>' +
        '<select class="form-control" name="work_plan[' + taskCount + '][predecessors]" onchange="updateStartDate(' +
        taskCount + ')">' +
        '<option value="">None</option>' +
        predecessorsOptions +
        '</select>' +
        '</div>' +
        '<div class="col-md-1 d-flex align-items-end">' +
        '<button type="button" class="btn btn-danger btn-sm" onclick="removeWorkPlanTask(this)">' +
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
        '<select class="form-control" name="work_plan[' + taskCount + '][job_type]" required onchange="toggleTaskWorkStation(' + taskCount + ')">' +
        '<option value="">Choose job type...</option>' +
        '<option value="onsite">Onsite</option>' +
        '<option value="remote">Remote</option>' +
        '</select>' +
        '</div>' +
        '<div class="col-md-3" id="workStationField_' + taskCount + '" style="display: none;">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Work Station/Site <span class="text-danger">*</span></label>' +
        '<select class="form-control workstation-select" name="work_plan[' + taskCount + '][work_station_id]" onchange="reloadUsersForTask(' + taskCount + '); checkNewSiteSelection(this, ' + taskCount + ')">' +
        '<option value="">Choose work station...</option>' +
        getWorkStationOptions() +
        '</select>' +
        '</div>' +
        '<div class="col-md-4">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Additional Task Notes</label>' +
        '<input type="text" class="form-control" name="work_plan[' + taskCount +
        '][notes]" placeholder="Additional task notes...">' +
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
        '<div id="equipment-display-' + taskCount + '" class="equipment-display">' +
        '<small class="text-muted">Select a service to see equipment</small>' +
        '</div>' +
        '</div>' +
        '</div>' +
        '<div class="row mt-2">' +
        '<div class="row">' +
        '<div class="col-md-6" id="internal-resources-col-' + taskCount + '">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Internal Available Users</label>' +
        '<div id="internal-users-display-' + taskCount + '" class="assigned-users-display">' +
        '<small class="text-muted">Select service and equipment to see internal users</small>' +
        '</div>' +
        '</div>' +
        '<div class="col-md-6" id="external-resources-col-' + taskCount + '">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">External Available Resources</label>' +
        '<div id="external-users-display-' + taskCount + '" class="assigned-users-display">' +
        '<small class="text-muted">Select service and equipment to see external resources</small>' +
        '</div>' +
        '</div>' +
        '<div class="col-md-4" id="nearby-resources-col-' + taskCount + '" style="display: none;">' +
        '<label class="form-label fw-semibold text-primary-light text-sm mb-2">Nearby Resources</label>' +
        '<div id="nearby-users-display-' + taskCount + '" class="assigned-users-display">' +
        '<small class="text-muted">Select workstation to see nearby resources</small>' +
        '</div>' +
        '</div>' +
        '</div>' +
        '</div>' +
        '<div class="d-flex justify-content-end mt-2">' +
        '<button type="button" class="btn btn-success btn-sm" onclick="lockTask(' + taskCount + ')">' +
        '<iconify-icon icon="mdi:lock"></iconify-icon> Lock Task' +
        '</button>' +
        '</div>' +
        '</div>';

    container.insertAdjacentHTML('beforeend', taskHtml);
    
    // Add event listener for job name changes
    addJobNameChangeListener(taskCount);
    
    // Calculate budget after adding task
    calculateTotalBudget();
    
    // Sync project dates with tasks
    syncProjectDatesWithTasks();
}

// Lock task function
function lockTask(taskIndex) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Validate task completion before locking
    if (!validateTaskCompletion(currentTask, taskIndex)) {
        return; // Don't lock if task is incomplete
    }
    
    // Add locked class
    currentTask.classList.add('locked');
    
    // Add lock indicator and unlock button
    const lockHtml = `
        <div class="lock-indicator">✓ LOCKED</div>
        <button type="button" class="unlock-btn" onclick="unlockTask(${taskIndex})">Unlock</button>
    `;
    currentTask.insertAdjacentHTML('beforeend', lockHtml);
    
    // Hide the lock button
    const lockBtn = currentTask.querySelector('button[onclick*="lockTask"]');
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

// Unlock task function
function unlockTask(taskIndex) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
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
    const lockBtn = currentTask.querySelector('button[onclick*="lockTask"]');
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

function removeWorkPlanTask(button) {
    button.closest('.work-plan-task').remove();
    // Update predecessors options for remaining tasks
    updateAllPredecessorsOptions();
    
    // Recalculate budget after removing task
    calculateTotalBudget();
    
    // Sync project dates with tasks
    syncProjectDatesWithTasks();
}

function generatePredecessorsOptions(currentTaskIndex) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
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

function updateAllPredecessorsOptions() {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    
    tasks.forEach((task, index) => {
        const predecessorsSelect = task.querySelector('select[name*="[predecessors]"]');
        if (predecessorsSelect) {
            const currentValue = predecessorsSelect.value;
            predecessorsSelect.innerHTML = '<option value="">None</option>' + generatePredecessorsOptions(
                index);
            predecessorsSelect.value = currentValue;
        }
    });
}

function updateStartDate(taskIndex) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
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
                updateEndDate(taskIndex);
            }
        }
    } else if (startDateInput && !predecessorsSelect.value) {
        // If no predecessor selected, use suggested start date
        const suggestedDate = getSuggestedStartDate(taskIndex);
        startDateInput.value = suggestedDate;
        updateEndDate(taskIndex);
    }
    
    // Sync project dates with tasks
    syncProjectDatesWithTasks();
}

// Add event listener for job name changes to update predecessors
function addJobNameChangeListener(taskIndex) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (currentTask) {
        const jobNameInput = currentTask.querySelector('input[name*="[job_name]"]');
        if (jobNameInput) {
            jobNameInput.addEventListener('input', function() {
                updateAllPredecessorsOptions();
            });
        }
    }
}

// Update equipment display when service is selected
function updateTaskEquipment(taskIndex) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    const equipmentDisplay = document.getElementById(`equipment-display-${taskIndex}`);
    
    if (!taskNameSelect || !equipmentDisplay) return;
    
    const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
    
    console.log('updateTaskEquipment - selected option:', selectedOption?.value);
    console.log('updateTaskEquipment - selectedOption element:', selectedOption);
    
    if (selectedOption && selectedOption.value) {
        const equipmentData = selectedOption.getAttribute('data-equipment');
        const serviceId = selectedOption.getAttribute('data-service-id');
        const plannedHours = selectedOption.getAttribute('data-planned-hours');
        
        console.log('=== REQUIRED HOURS DEBUG START ===');
        console.log('updateTaskEquipment - plannedHours from attribute:', plannedHours, 'type:', typeof plannedHours);
        console.log('updateTaskEquipment - all attributes:', {
            equipment: equipmentData,
            serviceId: serviceId,
            plannedHours: plannedHours
        });
        
        // Populate required hours FIRST - use planned_hours if available and > 0, otherwise default to 8
        const requiredHoursInput = currentTask.querySelector('input[name*="[required_hours]"]');
        console.log('updateTaskEquipment - requiredHoursInput found:', !!requiredHoursInput);
        console.log('updateTaskEquipment - requiredHoursInput element:', requiredHoursInput);
        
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
            
            console.log('updateTaskEquipment - parsed plannedHoursNum:', plannedHoursNum);
            
            // If planned hours > 0, use it; otherwise use default 8
            if (plannedHoursNum > 0) {
                hoursToSet = plannedHoursNum;
            }
            
            console.log('updateTaskEquipment - hoursToSet:', hoursToSet);
            console.log('updateTaskEquipment - current requiredHoursInput.value:', requiredHoursInput.value);
            
            // Always set the value when service is selected (if field is empty or if planned_hours is 0/empty)
            const currentValue = requiredHoursInput.value ? requiredHoursInput.value.trim() : '';
            if (!currentValue || currentValue === '' || plannedHoursNum === 0) {
                requiredHoursInput.value = hoursToSet;
                console.log('updateTaskEquipment - SET required hours to:', hoursToSet);
                // Trigger change event to update end date and budget
                requiredHoursInput.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                console.log('updateTaskEquipment - NOT setting required hours, current value exists:', currentValue);
            }
            console.log('=== REQUIRED HOURS DEBUG END ===');
        } else {
            console.error('updateTaskEquipment - requiredHoursInput NOT FOUND!');
            console.log('updateTaskEquipment - currentTask:', currentTask);
            console.log('updateTaskEquipment - searching for input with name containing [required_hours]');
        }
        
        console.log('updateTaskEquipment - equipmentData:', equipmentData);
        console.log('updateTaskEquipment - serviceId:', serviceId);
        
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
                                       id="equipment_${taskIndex}_${equipment.id}"
                                       onchange="updateUsersOnEquipmentChange(${taskIndex})">
                                <label class="form-check-label text-sm" for="equipment_${taskIndex}_${equipment.id}">
                                    ${equipment.name}
                                </label>
                            </div>
                        `;
                    });
                    equipmentHtml += '</div>';
                    equipmentDisplay.innerHTML = equipmentHtml;
                    
                    // Load users immediately when service is selected (with no equipment initially)
                    console.log('Service selected, loading users with no equipment initially');
                    loadAssignedUsers(taskIndex, equipments);
                } else {
                    console.log('No equipment found for this service');
                    equipmentDisplay.innerHTML =
                        '<small class="text-muted">No equipment available for this service</small>';
                    // Still try to load users even without equipment
                    console.log('Loading users without equipment');
                    loadAssignedUsers(taskIndex, []);
                }
            } catch (e) {
                console.log('Error parsing equipment data:', e);
                equipmentDisplay.innerHTML = '<small class="text-muted">Error loading equipment</small>';
                // Still try to load users even if equipment parsing fails
                console.log('Loading users despite equipment parsing error');
                loadAssignedUsers(taskIndex, []);
            }
        } else {
            console.log('No equipment data found, loading users without equipment');
            equipmentDisplay.innerHTML = '<small class="text-muted">No equipment available for this service</small>';
            loadAssignedUsers(taskIndex, []);
        }
    } else {
        console.log('No service selected');
        equipmentDisplay.innerHTML = '<small class="text-muted">Select a service to see equipment options</small>';
        clearAssignedUsers(taskIndex);
    }
}

// Load assigned users based on selected service and equipment
function loadAssignedUsers(taskIndex, equipments) {
    const internalUsersDisplay = document.getElementById(`internal-users-display-${taskIndex}`);
    const externalUsersDisplay = document.getElementById(`external-users-display-${taskIndex}`);
    
    if (!internalUsersDisplay || !externalUsersDisplay) return;
    
    // Get the selected service
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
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
    
    console.log('loadAssignedUsers - selected option:', selectedOption);
    console.log('loadAssignedUsers - service ID:', serviceId);
    
    if (!serviceId) {
        console.log('Service ID not found, returning early');
        internalUsersDisplay.innerHTML = '<small class="text-muted">Service ID not found</small>';
        externalUsersDisplay.innerHTML = '<small class="text-muted">Service ID not found</small>';
        return;
    }
    
    // Check which equipment are actually selected
    const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
    const selectedEquipmentIds = Array.from(selectedEquipmentCheckboxes).map(cb => parseInt(cb.value));
    
    // Get task start date for availability check
    const taskStartDateInput = currentTask.querySelector('input[name*="[start_date]"]');
    const taskStartDate = taskStartDateInput ? taskStartDateInput.value : null;
    
    // Show loading state
    internalUsersDisplay.innerHTML = '<small class="text-muted">Loading internal users...</small>';
    externalUsersDisplay.innerHTML = '<small class="text-muted">Loading external resources...</small>';

    // Debug logging
    console.log('loadAssignedUsers called with:', {
        taskIndex: taskIndex,
        serviceId: serviceId,
        selectedEquipmentIds: selectedEquipmentIds,
        taskStartDate: taskStartDate
    });
    
    // Fetch both internal and external users
    console.log(`Making AJAX requests to ${APP_URL}/dashboard/users/with-skills`);
    console.log('CSRF Token:', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'));
    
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
                task_start_date: taskStartDate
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
                task_start_date: taskStartDate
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
                workstation_country: currentTask.querySelector('select[name*="[work_station_id]"]')?.options[currentTask.querySelector('select[name*="[work_station_id]"]')?.selectedIndex]?.getAttribute('data-country'),
                workstation_city: currentTask.querySelector('select[name*="[work_station_id]"]')?.options[currentTask.querySelector('select[name*="[work_station_id]"]')?.selectedIndex]?.getAttribute('data-city')
            })
            }).then(response => response.json())
    ])
    .then(([internalData, externalData, nearbyData]) => {
        // Get workstation info for nearby users display context
        const workstationCountry = currentTask.querySelector('select[name*="[work_station_id]"]')?.options[currentTask.querySelector('select[name*="[work_station_id]"]')?.selectedIndex]?.getAttribute('data-country');
        const workstationCity = currentTask.querySelector('select[name*="[work_station_id]"]')?.options[currentTask.querySelector('select[name*="[work_station_id]"]')?.selectedIndex]?.getAttribute('data-city');
        
        // Display internal users
        displayUsers(internalData, internalUsersDisplay, taskIndex, 'internal', workstationCountry, workstationCity, false);
        
        // Display external users
        displayUsers(externalData, externalUsersDisplay, taskIndex, 'external', workstationCountry, workstationCity, false);
        
        // Display nearby users if workstation is selected
        const nearbyUsersDisplay = document.getElementById(`nearby-users-display-${taskIndex}`);
        const nearbyCol = document.getElementById(`nearby-resources-col-${taskIndex}`);
        
        if (nearbyUsersDisplay && workstationCountry && workstationCity) {
            // Show the column
            if (nearbyCol) nearbyCol.style.display = 'block';
            
            // Use displayUsers to render the nearby list (it handles checkbox generation)
            // Passing 'nearby' type might need handling in displayUsers if it expects specific classes
            // But usually it just renders checkboxes.
            displayUsers(nearbyData, nearbyUsersDisplay, taskIndex, 'nearby', workstationCountry, workstationCity, false);
        } else {
             if (nearbyCol) nearbyCol.style.display = 'none';
        }
        
        // Show/hide columns based on content
        toggleColumnsBasedOnContent(taskIndex, internalData, externalData, workstationCountry, workstationCity, false);
    })
    .catch(error => {
        console.error('Error loading users:', error);
        internalUsersDisplay.innerHTML = '<small class="text-muted">Error loading internal users</small>';
        externalUsersDisplay.innerHTML = '<small class="text-muted">Error loading external resources</small>';
        const nearbyUsersDisplay = document.getElementById(`nearby-users-display-${taskIndex}`);
        if (nearbyUsersDisplay) {
            nearbyUsersDisplay.innerHTML = '<small class="text-muted">Error loading nearby resources</small>';
        }
    });
}

// displayUsers is now in work-plan-scripts partial - using common function
// We'll use displayUsers from partials with isEditForm = false

// Toggle equipment selection for individual user (single selection)
function toggleUserEquipmentSelection(taskIndex, userId, isChecked) {
    const userEquipmentDiv = document.getElementById(`user-equipment-${taskIndex}-${userId}`);
    const userEquipmentCheckboxes = document.getElementById(`user-equipment-checkboxes-${taskIndex}-${userId}`);
    
    if (isChecked) {
        // Check if service is selected for this task
        const container = document.getElementById('work-plan-tasks');
        const tasks = container.querySelectorAll('.work-plan-task');
        const currentTask = tasks[taskIndex];
        
        if (currentTask) {
            const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
            if (!taskNameSelect || !taskNameSelect.value) {
                // Show warning if no service selected
                showServiceRequiredWarning(taskIndex, userId);
                // Uncheck the user radio
                const userRadio = document.getElementById(`user_${taskIndex}_${userId}`);
                if (userRadio) {
                    userRadio.checked = false;
                }
                return;
            }
        }
        
        // Check if service OR equipment requires multiple resources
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
                if (radio.id !== `user_${taskIndex}_${userId}`) {
                    radio.checked = false;
                    // Hide their skill sections
                    const otherUserId = radio.value;
                    const otherUserEquipmentDiv = document.getElementById(
                        `user-equipment-${taskIndex}-${otherUserId}`);
                    if (otherUserEquipmentDiv) {
                        otherUserEquipmentDiv.style.display = 'none';
                    }
                    const otherUserEquipmentCheckboxes = document.getElementById(
                        `user-equipment-checkboxes-${taskIndex}-${otherUserId}`);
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
        loadUserEquipmentOptions(taskIndex, userId);
        
        // Calculate budget when user is selected
        calculateTotalBudget();
    } else {
        // Hide equipment selection
        if (userEquipmentDiv) {
            userEquipmentDiv.style.display = 'none';
        }
        if (userEquipmentCheckboxes) {
            userEquipmentCheckboxes.innerHTML = '';
        }
        // Recalculate budget when user is unselected
        calculateTotalBudget();
    }
}

// Show warning when user is selected but no service is selected
function showServiceRequiredWarning(taskIndex, userId) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const currentTask = tasks[taskIndex];
    
    // Get user name
    const userRadio = document.getElementById(`user_${taskIndex}_${userId}`);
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

// Load equipment options for a specific user (only their skills)
function loadUserEquipmentOptions(taskIndex, userId) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    const userEquipmentCheckboxes = document.getElementById(`user-equipment-checkboxes-${taskIndex}-${userId}`);
    if (!userEquipmentCheckboxes) return;
    
    // Find the user's skill data from the current display
    const userCard = document.getElementById(`user_${taskIndex}_${userId}`).closest('.user-card');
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
                       id="user_skill_${taskIndex}_${userId}_${index}">
                <label class="form-check-label text-sm" for="user_skill_${taskIndex}_${userId}_${index}">
                    ${skillIcon} ${skill.name} (${skill.level})
                </label>
            </div>
        `;
    });
    
    userEquipmentCheckboxes.innerHTML = skillsHtml;
}


// Create separate task for user with specific equipment
function createSeparateTaskForUser(taskIndex, userId, equipmentName, equipmentId) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Get user name
    const userCheckbox = document.getElementById(`user_${taskIndex}_${userId}`);
    const userLabel = userCheckbox.nextElementSibling;
    const userName = userLabel.querySelector('.fw-medium').textContent.replace(/Internal|External/g, '').trim();
    
    // Get service name
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    const serviceName = taskNameSelect.value;
    
    // Create clear task name for the user
    let newTaskName;
    if (equipmentName.toLowerCase().includes('installation')) {
        newTaskName = `${equipmentName} - ${userName}`;
    } else {
        newTaskName = `${serviceName} - ${userName}`;
    }
    
    // Add new task
    addWorkPlanTask();
    
    // Get the newly added task (last one)
    const allTasks = container.querySelectorAll('.work-plan-task');
    const newTaskIndex = allTasks.length - 1;
    const newTask = allTasks[newTaskIndex];
    
    // Set the task name
    const newTaskNameSelect = newTask.querySelector('select[name*="[task_name]"]');
    newTaskNameSelect.innerHTML = `<option value="${newTaskName}">${newTaskName}</option>`;
    
    // Pre-select the user
    const newTaskUserCheckbox = newTask.querySelector(`input[value="${userId}"]`);
    if (newTaskUserCheckbox) {
        newTaskUserCheckbox.checked = true;
        // Trigger equipment loading for this user
        toggleUserEquipmentSelection(newTaskIndex, userId, true);
        
        // Pre-select the equipment
        setTimeout(() => {
            const newTaskEquipmentCheckbox = newTask.querySelector(`input[value="${equipmentId}"]`);
            if (newTaskEquipmentCheckbox) {
                newTaskEquipmentCheckbox.checked = true;
            }
        }, 100);
    }
    
    // Show success message with clear instruction
    const taskInstruction = equipmentName.toLowerCase().includes('installation') ?
        `${equipmentName} task has been assigned to ${userName}` :
        `${serviceName} task has been assigned to ${userName}`;
    
    const alertHtml = `
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Task Assigned!</strong> ${taskInstruction}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
}

// Create task with selected skills for user
function createTaskWithSelectedEquipment(taskIndex, userId) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Get user name
    const userCheckbox = document.getElementById(`user_${taskIndex}_${userId}`);
    const userLabel = userCheckbox.nextElementSibling;
    const userName = userLabel.querySelector('.fw-medium').textContent.replace(/Internal|External/g, '').trim();
    
    // Get service name
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    const serviceName = taskNameSelect.value;
    
    // Get selected skills
    const selectedSkillCheckboxes = currentTask.querySelectorAll(`input[name*="[user_skills][${userId}]"]:checked`);
    const selectedSkills = Array.from(selectedSkillCheckboxes).map(cb => ({
        name: cb.value,
        fullText: cb.nextElementSibling.textContent.trim()
    }));
    
    if (selectedSkills.length === 0) {
        alert('Please select at least one skill for ' + userName);
        return;
    }
    
    // Create task name based on selected skills
    let newTaskName;
    if (selectedSkills.length === 1) {
        const skillName = selectedSkills[0].name;
        newTaskName = `${skillName} - ${userName}`;
    } else {
        const skillNames = selectedSkills.map(skill => skill.name).join(' + ');
        newTaskName = `${skillNames} - ${userName}`;
    }
    
    // Add new task
    addWorkPlanTask();
    
    // Get the newly added task (last one)
    const allTasks = container.querySelectorAll('.work-plan-task');
    const newTaskIndex = allTasks.length - 1;
    const newTask = allTasks[newTaskIndex];
    
    // Set the task name
    const newTaskNameSelect = newTask.querySelector('select[name*="[task_name]"]');
    newTaskNameSelect.innerHTML = `<option value="${newTaskName}">${newTaskName}</option>`;
    
    // Pre-select the user
    const newTaskUserCheckbox = newTask.querySelector(`input[value="${userId}"]`);
    if (newTaskUserCheckbox) {
        newTaskUserCheckbox.checked = true;
    }
    
    // Show success message
    const skillText = selectedSkills.length === 1 ?
        selectedSkills[0].name :
        selectedSkills.map(skill => skill.name).join(' and ');
    
    const alertHtml = `
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Task Assigned!</strong> ${skillText} task has been assigned to ${userName}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
}

// Update users when equipment selection changes
function updateUsersOnEquipmentChange(taskIndex) {
    const container = document.getElementById('work-plan-tasks');
    const tasks = container.querySelectorAll('.work-plan-task');
    const currentTask = tasks[taskIndex];
    
    if (!currentTask) return;
    
    // Get the equipment data from the service selection
    const taskNameSelect = currentTask.querySelector('select[name*="[task_name]"]');
    if (!taskNameSelect || !taskNameSelect.value) return;
    
    const selectedOption = taskNameSelect.options[taskNameSelect.selectedIndex];
    const equipmentData = selectedOption.getAttribute('data-equipment');
    
    if (equipmentData && equipmentData !== '[]') {
        try {
            const equipments = JSON.parse(equipmentData);
            // Check if any equipment is actually selected
            const selectedEquipmentCheckboxes = currentTask.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
            console.log('updateUsersOnEquipmentChange - selected equipment count:', selectedEquipmentCheckboxes.length);
            if (selectedEquipmentCheckboxes.length > 0) {
                console.log('Calling loadAssignedUsers from updateUsersOnEquipmentChange');
            loadAssignedUsers(taskIndex, equipments);
            } else {
                console.log('Clearing assigned users - no equipment selected');
                clearAssignedUsers(taskIndex);
            }
        } catch (e) {
            console.log('Error parsing equipment data:', e);
        }
    }
}

// Clear assigned users display
function clearAssignedUsers(taskIndex) {
    const internalUsersDisplay = document.getElementById(`internal-users-display-${taskIndex}`);
    const externalUsersDisplay = document.getElementById(`external-users-display-${taskIndex}`);
    
    if (internalUsersDisplay) {
        internalUsersDisplay.innerHTML =
            '<small class="text-muted">Select service and equipment to see internal users</small>';
    }
    
    if (externalUsersDisplay) {
        externalUsersDisplay.innerHTML =
            '<small class="text-muted">Select service and equipment to see external resources</small>';
    }
}


// getSkillLevelBadgeClass is now in work-plan-scripts partial

// Test function
function testJavaScript() {
    alert('JavaScript functions are working!');

    // Test if we can find the work plan container
    const container = document.getElementById('work-plan-tasks');
    if (container) {

    } else {
        alert('Work plan container NOT found!');
    }
}

// Test AJAX call function
function testAjaxCall() {
    console.log('Testing AJAX call...');
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    console.log('CSRF Token:', csrfToken);
    
    if (!csrfToken) {
        alert('CSRF token not found!');
        return;
    }
    
    fetch(`${APP_URL}/dashboard/users/with-skills`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            service_id: 1, // Test with service ID 1
            equipment_ids: [1], // Test with equipment ID 1
            user_type: 'internal'
        })
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        alert('AJAX call successful! Check console for details.');
    })
    .catch(error => {
        console.error('AJAX call failed:', error);
        alert('AJAX call failed! Check console for error details.');
    });
}

// Site functions moved to site-modal-scripts partial

// Handle AJAX Site Creation - Logic moved to site-modal-scripts partial

// updateAllWorkstationDropdowns moved to site-modal-scripts partial
// Stage descriptions storage
const stageDescriptions = {
    'opportunity': 'Initial prospect or potential project identified',
    'proposal_sent': 'Detailed proposal submitted to client',
    'under_negotiation': 'Active discussions on terms and conditions',
    'high_probability': 'High confidence deal, verbal commitment received',
    'won': 'Contract signed, project confirmed and awarded'
};

// Stage names mapping
const stageNames = {
    'opportunity': 'Opportunity',
    'proposal_sent': 'Proposal Sent',
    'under_negotiation': 'Under Negotiation',
    'high_probability': '70% Above Probability',
    'won': 'Won'
};

// Update stage info box when stage is selected
function updateStageInfo() {
    const stageSelect = document.getElementById('projectStageSelect');
    const stageInfoBox = document.getElementById('stageInfoBox');
    const bookingBadge = document.getElementById('bookingBadge');
    const stageDescription = document.getElementById('stageDescription');
    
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
        stageDescription.textContent = stageDescriptions[stageValue];
    }
}

// Update stage descriptions from modal
function updateStageDescriptions() {
    // Get values from modal textareas
    const stages = ['opportunity', 'proposal_sent', 'under_negotiation', 'high_probability', 'won'];
    
    stages.forEach(stageId => {
        const editTextarea = document.getElementById(`edit_desc_${stageId}`);
        
        if (editTextarea) {
            stageDescriptions[stageId] = editTextarea.value;
        }
    });
    
    // Update current display if a stage is selected
    updateStageInfo();
    
    // Close modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('editStageDescModal'));
    if (modal) {
        modal.hide();
    }
    
    // Show success message
    const alertHtml = `
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>✓ Updated!</strong> Stage descriptions have been updated successfully.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    // Remove any existing alerts
    const existingAlerts = document.querySelectorAll('.alert-success');
    existingAlerts.forEach(alert => alert.remove());
    
    // Add new alert
    document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
    
    // Auto-hide alert after 3 seconds
    setTimeout(() => {
        const alertElement = document.querySelector('.alert-success');
        if (alertElement) {
            alertElement.remove();
        }
    }, 3000);
}

// Load current descriptions into modal when opened
document.addEventListener('DOMContentLoaded', function() {
    const editStageModal = document.getElementById('editStageDescModal');
    if (editStageModal) {
        editStageModal.addEventListener('show.bs.modal', function() {
            const stages = ['opportunity', 'proposal_sent', 'under_negotiation', 'high_probability', 'won'];
            
            stages.forEach(stageId => {
                const editTextarea = document.getElementById(`edit_desc_${stageId}`);
                
                if (editTextarea) {
                    editTextarea.value = stageDescriptions[stageId];
                }
            });
        });
    }
});

// ---------- WIRING ----------
document.addEventListener("DOMContentLoaded", function() {
    console.log('DOM Content Loaded - Project Create Form initialized');

    const createForm = document.getElementById("createProjectForm");
    if (createForm) {
        console.log('Create form found');
    } else {
        console.log('Create form not found');
    }

    // Attach event listener for service category select
    const serviceCategorySelect = document.getElementById('serviceCategorySelect');
    if (serviceCategorySelect) {
        serviceCategorySelect.addEventListener('change', loadParentServices);
    }
});

// Validate user assignments before form submission
function validateUserAssignments() {
    const workPlanTasks = document.querySelectorAll('.work-plan-task');
    let hasErrors = false;
    let errorMessages = [];

    workPlanTasks.forEach((task, taskIndex) => {
        // Check if task has a service selected
        const taskNameSelect = task.querySelector('select[name*="[task_name]"]');
        const serviceName = taskNameSelect ? taskNameSelect.value : '';
        
        if (!serviceName) {
            return; // Skip tasks without service
        }

        // Check if user is selected (support both single and multiple selection)
        const assignedUserRadio = task.querySelector('input[name*="[assigned_user_id]"]:checked');
        const assignedUserCheckboxes = task.querySelectorAll('input[name*="[assigned_user_ids][]"]:checked');
        
        if (!assignedUserRadio && assignedUserCheckboxes.length === 0) {
            return; // Skip tasks without user assignment
        }

        // Check if user(s) have skills OR equipment selected (at least one required)
        let hasValidAssignment = false;
        const selectedEquipmentCheckboxes = task.querySelectorAll('input[name*="[equipment_ids][]"]:checked');
        
        if (assignedUserRadio) {
            // Single user selection
            const userId = assignedUserRadio.value;
            const userName = assignedUserRadio.nextElementSibling.querySelector('.fw-medium').textContent.replace(/Internal|External/g, '').trim();
            const userSkillsCheckboxes = task.querySelectorAll(`input[name*="[user_skills][${userId}]"]:checked`);
            
            if (userSkillsCheckboxes.length === 0 && selectedEquipmentCheckboxes.length === 0) {
                hasErrors = true;
                errorMessages.push(`Task "${serviceName}": ${userName} must be assigned skills or equipment`);
            }
        } else if (assignedUserCheckboxes.length > 0) {
            // Multiple user selection
            // If equipment is selected, that's valid for all users
            if (selectedEquipmentCheckboxes.length > 0) {
                hasValidAssignment = true;
            } else {
                // Check if any selected user has skills
                assignedUserCheckboxes.forEach(checkbox => {
                    const userId = checkbox.value;
                    const userName = checkbox.closest('.user-card').querySelector('.fw-medium').textContent.replace(/Internal|External/g, '').trim();
                    const userSkillsCheckboxes = task.querySelectorAll(`input[name*="[user_skills][${userId}]"]:checked`);
                    
                    if (userSkillsCheckboxes.length === 0) {
                        hasErrors = true;
                        errorMessages.push(`Task "${serviceName}": ${userName} must be assigned skills or equipment`);
                    }
                });
            }
        }
    });

    if (hasErrors) {
        // Show error alert
        const errorHtml = `
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <h6 class="alert-heading">⚠️ Assignment Required</h6>
                <p class="mb-2">The following users must be assigned skills or equipment:</p>
                <ul class="mb-0">
                    ${errorMessages.map(msg => `<li>${msg}</li>`).join('')}
                </ul>
                <hr>
                <p class="mb-0"><strong>Solution:</strong> After selecting a user, assign at least one skill or equipment to them.</p>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        // Remove any existing alerts
        const existingAlerts = document.querySelectorAll('.alert');
        existingAlerts.forEach(alert => alert.remove());
        
        // Add new alert
        document.querySelector('.card-body').insertAdjacentHTML('afterbegin', errorHtml);
        
        // Scroll to top to show the alert
        window.scrollTo({ top: 0, behavior: 'smooth' });
        
        return false;
    }

    return true;
}

// ---------- FORM SUBMISSION ----------
document.addEventListener('submit', function(e) {
    if (e.target.id === 'createProjectForm') {
        e.preventDefault();

        // Validate user assignments
        if (!validateUserAssignments()) {
            return; // Stop submission if validation fails
        }

        const formData = new FormData(e.target);
        const submitBtn = e.target.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;

        // Show loading state
        submitBtn.innerHTML = 'Creating...';
        submitBtn.disabled = true;

        fetch(e.target.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                        'content')
                }
            })
            .then(function(response) {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(function(data) {
                if (data.success) {
                    // Show success message
                    const alertHtml =
                        '<div class="alert alert-success radius-8 alert-dismissible fade show" role="alert">' +
                        data.message +
                        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
                        '</div>';
                    document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);

                    // Redirect to projects list after 2 seconds
                    setTimeout(function() {
                        window.location.href = "{{ route('projects.index') }}";
                    }, 2000);
                } else {
                    // Show error message
                    const alertHtml =
                        '<div class="alert alert-danger radius-8 alert-dismissible fade show" role="alert">' +
                        (data.message || 'An error occurred while creating the project') +
                        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
                        '</div>';
                    document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
                }
            })
            .catch(function(error) {
                console.error('Error:', error);
                const alertHtml =
                    '<div class="alert alert-danger radius-8 alert-dismissible fade show" role="alert">' +
                    'An error occurred while creating the project. Please try again.' +
                    '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' +
                    '</div>';
                document.querySelector('.card-body').insertAdjacentHTML('afterbegin', alertHtml);
            })
            .finally(function() {
                // Restore button state
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
    }
});
</script>
@endpush