@extends('layout.layout')

@php
$title = 'Sub Services';
@endphp

@push('styles')
<style>
    /* Smooth transition for equipment column */
    #add_equipment_column, #edit_equipment_column {
        transition: all 0.3s ease-in-out;
    }
    
    /* Equipment column styling */
    .equipment-column {
        animation: slideIn 0.3s ease-in-out;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* Simple multiselect styling */
    .simple-multiselect {
        border: 1px solid #d1d5db;
        border-radius: 8px;
        min-height: 40px;
        padding: 8px;
        background-color: white;
    }
    
    .selected-items {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-bottom: 8px;
    }
    
    .selected-item {
        background-color: #3b82f6;
        color: white;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    
    .selected-item .remove-btn {
        background: none;
        border: none;
        color: white;
        cursor: pointer;
        font-size: 14px;
        padding: 0;
        margin-left: 4px;
    }
    
    .selected-item .remove-btn:hover {
        color: #fbbf24;
    }
    
    .equipment-dropdown {
        width: 100%;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 8px;
        background-color: white;
    }
    
    /* Loading state styling */
    .loading-dropdown {
        background-color: #f8f9fa;
        color: #6c757d;
        font-style: italic;
    }
    
    .loading-dropdown:disabled {
        cursor: not-allowed;
        opacity: 0.7;
    }
    
    /* Error state styling */
    .error-dropdown {
        background-color: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }
    
    /* No data state styling */
    .no-data-dropdown {
        background-color: #fff3cd;
        color: #856404;
        border-color: #ffeaa7;
    }
</style>
@endpush

@section('content')

<div class="card h-100 p-0 radius-12">
    <div
        class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center" style="gap: 0;">
                <form class="navbar-search" method="GET" action="{{ route('services.index') }}" id="searchForm">
                    <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}"
                        placeholder="Search Service">
                    <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                </form>
                <button type="submit" form="searchForm" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
                    <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                </button>
            </div>
            <a href="{{ route('services.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                <span>Clear Filter</span>
            </a>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('services.template.download') }}"
                class="btn btn-outline-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                title="Download CSV template">
                <iconify-icon icon="mdi:file-download-outline" class="icon text-xl line-height-1"></iconify-icon>
                Download Template
            </a>
            <button type="button"
                class="btn btn-outline-secondary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                data-bs-toggle="modal" data-bs-target="#bulkUploadModal">
                <iconify-icon icon="mdi:upload-outline" class="icon text-xl line-height-1"></iconify-icon>
                Bulk Upload
            </button>
            <button type="button"
                class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                data-bs-toggle="modal" data-bs-target="#addServiceModal">
                <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                Add  Sub-Service
            </button>
        </div>
    </div>

    <div class="card-body p-24">
        @if(session('bulk_errors') && is_array(session('bulk_errors')))
            <div class="alert alert-warning alert-dismissible fade show radius-8" role="alert">
                <strong>Some rows were skipped:</strong>
                <ul class="mb-0 mt-2 small">
                    @foreach(array_slice(session('bulk_errors'), 0, 10) as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                    @if(count(session('bulk_errors')) > 10)
                        <li>... and {{ count(session('bulk_errors')) - 10 }} more.</li>
                    @endif
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        <div class="table-responsive scroll-sm">
            <table id="servicesTable" class="table bordered-table sm-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border input-form-dark" type="checkbox">
                                </div>
                                S.L
                            </div>
                        </th>
                        <th scope="col">Name</th>
                        <th scope="col">Parent Service</th>
                        <th scope="col">Equipment</th>
                        <th scope="col">Multi-Resource</th>
                        <th scope="col">Planned Hours</th>
                        <th scope="col" class="text-center">Status</th>
                        <th scope="col" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @isset($services)
                    @forelse($services as $idx => $service)
                    <tr data-service-id="{{ $service->id }}">
                        <td>
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border border-neutral-400" type="checkbox">
                                </div>
                                {{ str_pad($idx + 1, 2, '0', STR_PAD_LEFT) }}
                            </div>
                        </td>
                        <td class="align-middle">
                            <span class="fw-medium text-secondary-light">{{ $service->name }}</span>
                            @if(($service->approved_service_skills_count ?? 0) === 0)
                                <div class="mt-1">
                                    <span class="badge bg-danger-soft text-danger-600 text-2xs">
                                        No skilled resources available 
                                    </span>
                                </div>
                            @endif
                        </td>
                    
                        <td class="align-middle">
                            @if($service->category)
                                <span class="badge bg-primary text-white">{{ $service->category->name }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="align-middle">
                            @if($service->parentService)
                                <span class="badge bg-info text-white">{{ $service->parentService->name }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="align-middle">
                            @if($service->requires_multiple_resources)
                                <span class="badge bg-info text-white">Yes</span>
                            @else
                                <span class="text-muted">No</span>
                            @endif
                        </td>
                        <td class="align-middle">
                            <span class="text-secondary-light">{{ $service->planned_hours ?? 0 }} hrs</span>
                        </td>
                        <td class="text-center align-middle">
                            @if($service->is_active)
                            <span
                                class="bg-success-focus text-success-600 border border-success-main px-20 py-4 radius-4 fw-medium text-sm">Active</span>
                            @else
                            <span
                                class="bg-danger-focus text-danger-600 border border-danger-main px-20 py-4 radius-4 fw-medium text-sm">Inactive</span>
                            @endif
                        </td>
                        <td class="text-center align-middle">
                            <div class="d-flex align-items-center gap-10 justify-content-center">
                                <button type="button"
                                    class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                    data-bs-toggle="modal" data-bs-target="#editServiceModal"
                                    data-service-id="{{ $service->id }}" data-name="{{ $service->name }}"
                                    data-description="{{ e($service->description) }}"
                                    data-equipment-ids="{{ $service->equipments->pluck('id')->toJson() }}"
                                    data-planned-hours="{{ $service->planned_hours }}"
                                    data-is-active="{{ $service->is_active ? '1' : '0' }}"
                                    data-requires-multiple-resources="{{ $service->requires_multiple_resources ? '1' : '0' }}">
                                    <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                </button>


                                <form action="{{ route('services.destroy', $service->id) }}" method="POST"
                                    class="d-inline" onsubmit="return confirm('Delete this service?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">
                                        <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <span class="text-secondary-light">No services found</span>
                        </td>
                    </tr>
                    @endforelse
                    @else
                    {{-- No $services passed from controller --}}
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <span class="text-secondary-light">Provide $services from controller to render rows
                                here.</span>
                        </td>
                    </tr>
                    @endisset
                </tbody>
            </table>
        </div>

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
            <span>
                Showing
                @if($services->count())
                {{ ($services->currentPage() - 1) * $services->perPage() + 1 }}
                to
                {{ ($services->currentPage() - 1) * $services->perPage() + $services->count() }}
                of
                {{ $services->total() }}
                entries
                @else
                0 entries
                @endif
            </span>
            <x-pagination :paginator="$services" />
        </div>
    </div>
</div>

{{-- ===================== BULK UPLOAD MODAL ===================== --}}
<div class="modal fade" id="bulkUploadModal" tabindex="-1" aria-labelledby="bulkUploadLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="bulkUploadLabel">Bulk Upload Sub-Services</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <p class="text-secondary-light text-sm mb-3">
                    Upload a CSV file with sub-services. Select a file to see a live preview, then click Upload.
                </p>
                <ol class="small text-secondary-light mb-4">
                    <li>Download the CSV template, fill in the columns, then select your file below.</li>
                    <li>Required: <strong>category_name</strong>, <strong>parent_service_name</strong>, <strong>sub_service_name</strong>.</li>
                </ol>
                <div class="d-flex align-items-center gap-2 mb-4">
                    <a href="{{ route('services.template.download') }}" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1">
                        <iconify-icon icon="mdi:file-download-outline"></iconify-icon>
                        Download Template
                    </a>
                </div>
                <form id="bulkUploadForm" action="{{ route('services.bulk-upload') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">CSV File</label>
                    <input type="file" class="form-control radius-8" name="file" id="bulkUploadCsvInput" accept=".csv,.txt" required>
                    @error('file')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror

                    {{-- Live preview --}}
                    <div id="csvPreviewWrap" class="mt-4 d-none">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <h6 class="mb-0 fw-semibold text-primary-light">Preview</h6>
                            <span id="csvPreviewSummary" class="text-sm text-secondary-light"></span>
                        </div>
                        <div id="csvPreviewError" class="alert alert-danger py-2 px-3 small d-none" role="alert"></div>
                        <div id="csvPreviewValidationAlert" class="alert alert-warning py-2 px-3 small d-none" role="alert">
                            <strong>Rows that will be skipped (fix or remove before upload):</strong>
                            <ul id="csvPreviewValidationList" class="mb-0 mt-1 ps-3"></ul>
                        </div>
                        <div class="table-responsive border radius-8" style="max-height: 280px; overflow: auto;">
                            <table class="table table-sm table-bordered mb-0" id="csvPreviewTable">
                                <thead class="table-light sticky-top">
                                    <tr id="csvPreviewThead"></tr>
                                </thead>
                                <tbody id="csvPreviewTbody"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="bulkUploadSubmitBtn">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- ===================== ADD SERVICE MODAL ===================== --}}
<div class="modal fade" id="addServiceModal" tabindex="-1" aria-labelledby="addServiceLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="addServiceLabel">Add Sub Service</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-24">
                <form id="addServiceForm" action="{{ route('services.store') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Category</label>
                            <select class="form-control radius-8" name="category_id" id="add_category_id" onchange="loadParentServices()">
                                <option value="">Select category</option>
                                @isset($categories)
                                @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                                @endisset
                            </select>
                        </div>

                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Parent Service </label>
                            <select class="form-control radius-8" name="parent_service_id" id="add_parent_service_id" required>
                                <option value="">Select parent service</option>
                            </select>
                        </div>


                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Equipment Category (Optional)</label>
                            <select class="form-control radius-8" name="equipment_category_id" id="add_equipment_category_id" onchange="toggleEquipmentColumn('add')">
                                <option value="">Select equipment category</option>
                                @isset($equipmentCategories)
                                @foreach($equipmentCategories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                                @endisset
                            </select>
                        </div>

                        <div class="col-md-6 mb-20 equipment-column" id="add_equipment_column" style="display: none;">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Equipment (Optional)</label>
                            <div class="simple-multiselect">
                                <div class="selected-items" id="add_selected_items"></div>
                                <select class="equipment-dropdown" id="add_equipment_dropdown" onchange="addEquipment('add', this.value)">
                                    <option value="">Select equipment to add</option>
                                </select>
                                <!-- Hidden inputs to store selected equipment IDs -->
                                <div id="add_hidden_inputs"></div>
                            </div>
                            <small class="text-muted">Select equipment from the selected category</small>
                        </div>
                    </div>

                    {{-- Dynamic sub-service rows --}}
                    <div id="subServiceRows">
                        <div class="sub-service-row border rounded p-3 mb-3">
                            <div class="row">
                                <div class="col-md-4 mb-20">
                                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Sub Service Name</label>
                                    <input type="text" class="form-control radius-8" name="services[0][name]" placeholder="Service name" required>
                                </div>
                                <div class="col-md-3 mb-20">
                                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Planned Hours</label>
                                    <input type="number" min="0" class="form-control radius-8" name="services[0][planned_hours]" placeholder="e.g., 8">
                                </div>
                                <div class="col-md-3 mb-20">
                                    <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Multiple Resources Required</label>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="services[0][requires_multiple_resources]" value="1">
                                        <label class="form-check-label text-sm text-secondary-light">
                                            Requires multiple resources
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-2 mb-20 d-flex align-items-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm w-100 d-none" onclick="removeSubServiceRow(this)">
                                        Remove
                                    </button>
                                </div>
                                <div class="col-12 mb-0">
                                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
                                    <textarea class="form-control radius-8" name="services[0][description]" rows="2" placeholder="Describe what this sub service includes..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addSubServiceRow()">
                            <iconify-icon icon="ic:baseline-plus" class="me-1"></iconify-icon>
                            Add Another Sub Service
                        </button>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-12">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Status</label>
                            <div class="d-flex align-items-center flex-wrap gap-28">
                                <div class="form-check checked-success d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="radio" name="is_active" id="add_status_active"
                                        value="1" checked>
                                    <label
                                        class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                        for="add_status_active">
                                        <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Active
                                    </label>
                                </div>
                                <div class="form-check checked-danger d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="radio" name="is_active"
                                        id="add_status_inactive" value="0">
                                    <label
                                        class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                        for="add_status_inactive">
                                        <span class="w-8-px h-8-px bg-danger-600 rounded-circle"></span> Inactive
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
                            <button type="reset"
                                class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8"
                                data-bs-dismiss="modal">Cancel</button>
                            <button type="submit"
                                class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">Add
                                Service</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- ===================== EDIT SERVICE MODAL ===================== --}}
<div class="modal fade" id="editServiceModal" tabindex="-1" aria-labelledby="editServiceLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="editServiceLabel">Edit Service</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-24">
                {{-- NOTE: Without JS, you'll need to open this modal with server-filled values or separate edit page --}}
                <form id="editServiceForm"
                    action="{{ isset($editingService) ? route('services.update', $editingService->id) : '#' }}"
                    method="POST">
                    @csrf
                    @method('PUT')


                    <div class="row">
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name</label>
                            <input type="text" class="form-control radius-8" id="edit_name" name="name"
                                value="{{ $editingService->name ?? '' }}" required>
                        </div>
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Equipment Category (Optional)</label>
                            <select class="form-control radius-8" id="edit_equipment_category_id" onchange="toggleEquipmentColumn('edit')">
                                <option value="">Select equipment category</option>
                                @isset($equipmentCategories)
                                @foreach($equipmentCategories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                                @endisset
                            </select>
                        </div>

                        <div class="col-md-6 mb-20 equipment-column" id="edit_equipment_column" style="display: none;">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Equipment (Optional)</label>
                            <div class="simple-multiselect">
                                <div class="selected-items" id="edit_selected_items"></div>
                                <select class="equipment-dropdown" id="edit_equipment_dropdown" onchange="addEquipment('edit', this.value)">
                                    <option value="">Select equipment to add</option>
                                </select>
                                <!-- Hidden inputs to store selected equipment IDs -->
                                <div id="edit_hidden_inputs"></div>
                            </div>
                            <small class="text-muted">Select equipment from the selected category</small>
                        </div>

                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
                            <textarea class="form-control radius-8" id="edit_description" name="description"
                                rows="3">{{ $editingService->description ?? '' }}</textarea>
                        </div>

                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Planned Hours</label>
                            <input type="number" min="0" class="form-control radius-8" id="edit_planned_hours"
                                name="planned_hours" value="{{ $editingService->planned_hours ?? '' }}">
                        </div>

                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Multiple Resources Required</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="edit_requires_multiple_resources" name="requires_multiple_resources" value="1"
                                       @if(isset($editingService) && $editingService->requires_multiple_resources) checked @endif>
                                <label class="form-check-label text-sm text-secondary-light" for="edit_requires_multiple_resources">
                                    This service typically requires multiple resources (people/equipment) simultaneously.
                                </label>
                            </div>
                        </div>

                        <div class="col-md-6 mb-12">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Status</label>
                            <div class="d-flex align-items-center flex-wrap gap-28">
                                <div class="form-check checked-success d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="radio" name="is_active"
                                        id="edit_status_active" value="1" @if(!isset($editingService) ||
                                        (isset($editingService) && $editingService->is_active)) checked @endif>
                                    <label
                                        class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                        for="edit_status_active">
                                        <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Active
                                    </label>
                                </div>
                                <div class="form-check checked-danger d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="radio" name="is_active"
                                        id="edit_status_inactive" value="0" @if(isset($editingService) &&
                                        !$editingService->is_active) checked @endif>
                                    <label
                                        class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                        for="edit_status_inactive">
                                        <span class="w-8-px h-8-px bg-danger-600 rounded-circle"></span> Inactive
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
                            <button type="button"
                                class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8"
                                data-bs-dismiss="modal">Cancel</button>

                            <button type="submit"
                                class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">Save
                                Changes</button>

                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@php
    $bulkValidationData = [
        'categories' => isset($categories) ? $categories->map(function($c) { return ['id' => $c->id, 'name' => $c->name]; })->values()->toArray() : [],
        'parent_services' => isset($parentServices) ? $parentServices->map(function($p) { return ['id' => $p->id, 'name' => $p->name, 'category_id' => $p->category_id]; })->values()->toArray() : [],
        'equipments' => isset($equipments) ? $equipments->map(function($e) { return ['id' => $e->id, 'name' => $e->name]; })->values()->toArray() : [],
    ];
@endphp
@push('scripts')
<script>
// Get app URL from environment
const appUrl = @json(config('app.url'));

// Data for bulk upload preview validation (categories, parent services, equipment - must match server)
window.BULK_VALIDATION = @json($bulkValidationData);

// Store selected equipment for each modal
let selectedEquipments = {
    add: [],
    edit: []
};

// Load parent services when category is selected
function loadParentServices() {
    const categoryId = document.getElementById('add_category_id').value;
    const parentServiceSelect = document.getElementById('add_parent_service_id');
    
    // Clear existing options
    parentServiceSelect.innerHTML = '<option value="">Select parent service</option>';
    
    if (categoryId) {
        // Show loading state
        parentServiceSelect.innerHTML = '<option value="">⏳ Loading parent services...</option>';
        parentServiceSelect.disabled = true;
        parentServiceSelect.className = 'form-control radius-8 loading-dropdown';
        
        // Fetch parent services for this category
        fetch(`${appUrl}/dashboard/parent-services/category/${categoryId}`)
            .then(response => response.json())
            .then(data => {
                // Clear loading state
                parentServiceSelect.innerHTML = '<option value="">Select parent service</option>';
                parentServiceSelect.disabled = false;
                parentServiceSelect.className = 'form-control radius-8';
                
                if (data.success && data.parent_services && data.parent_services.length > 0) {
                    data.parent_services.forEach(parentService => {
                        const option = document.createElement('option');
                        option.value = parentService.id;
                        option.textContent = parentService.name;
                        parentServiceSelect.appendChild(option);
                    });
                } else {
                    // No parent services available
                    parentServiceSelect.innerHTML = '<option value="">❌ No parent services available</option>';
                    parentServiceSelect.className = 'form-control radius-8 no-data-dropdown';
                }
            })
            .catch(error => {
                console.error('Error loading parent services:', error);
                // Show error state
                parentServiceSelect.innerHTML = '<option value="">⚠️ Error loading services</option>';
                parentServiceSelect.disabled = false;
                parentServiceSelect.className = 'form-control radius-8 error-dropdown';
            });
    }
}

// Toggle equipment column visibility and load equipments
function toggleEquipmentColumn(modalType) {
    const categoryId = document.getElementById(`${modalType}_equipment_category_id`).value;
    const equipmentColumn = document.getElementById(`${modalType}_equipment_column`);
    const equipmentDropdown = document.getElementById(`${modalType}_equipment_dropdown`);
    const selectedItemsDiv = document.getElementById(`${modalType}_selected_items`);
    
    if (categoryId) {
        // Show equipment column
        equipmentColumn.style.display = 'block';
        
        // Clear existing options and selections
        equipmentDropdown.innerHTML = '<option value="">⏳ Loading equipment...</option>';
        equipmentDropdown.disabled = true;
        equipmentDropdown.className = 'equipment-dropdown loading-dropdown';
        selectedItemsDiv.innerHTML = '';
        selectedEquipments[modalType] = [];
        updateHiddenInputs(modalType);
        
        // Fetch equipments for this category
        fetch(`${appUrl}/dashboard/equipments/category/${categoryId}`)
            .then(response => response.json())
            .then(data => {
                // Clear loading state
                equipmentDropdown.disabled = false;
                
                if (data.success && data.equipments && data.equipments.length > 0) {
                    // Clear loading message and add equipment options
                    equipmentDropdown.innerHTML = '<option value="">Select equipment to add</option>';
                    equipmentDropdown.className = 'equipment-dropdown';
                    data.equipments.forEach(equipment => {
                        const option = document.createElement('option');
                        option.value = equipment.id;
                        option.textContent = equipment.name;
                        equipmentDropdown.appendChild(option);
                    });
                } else {
                    // No equipment available
                    equipmentDropdown.innerHTML = '<option value="">❌ No equipment available</option>';
                    equipmentDropdown.className = 'equipment-dropdown no-data-dropdown';
                }
            })
            .catch(error => {
                console.error('Error loading equipments:', error);
                // Show error state
                equipmentDropdown.innerHTML = '<option value="">⚠️ Error loading equipment</option>';
                equipmentDropdown.disabled = false;
                equipmentDropdown.className = 'equipment-dropdown error-dropdown';
            });
    } else {
        // Hide equipment column
        equipmentColumn.style.display = 'none';
        
        // Clear selections
        selectedItemsDiv.innerHTML = '';
        selectedEquipments[modalType] = [];
        updateHiddenInputs(modalType);
    }
}

// Add equipment to selected list
function addEquipment(modalType, equipmentId) {
    if (!equipmentId) return;
    
    const equipmentDropdown = document.getElementById(`${modalType}_equipment_dropdown`);
    const selectedOption = equipmentDropdown.options[equipmentDropdown.selectedIndex];
    const equipmentName = selectedOption.textContent;
    
    // Check if already selected
    if (selectedEquipments[modalType].find(eq => eq.id == equipmentId)) {
        equipmentDropdown.value = '';
        return;
    }
    
    // Add to selected list
    selectedEquipments[modalType].push({
        id: equipmentId,
        name: equipmentName
    });
    
    // Update display
    updateSelectedItemsDisplay(modalType);
    updateHiddenInputs(modalType);
    
    // Reset dropdown
    equipmentDropdown.value = '';
}

// Remove equipment from selected list
function removeEquipment(modalType, equipmentId) {
    selectedEquipments[modalType] = selectedEquipments[modalType].filter(eq => eq.id != equipmentId);
    updateSelectedItemsDisplay(modalType);
    updateHiddenInputs(modalType);
}

// Update the visual display of selected items
function updateSelectedItemsDisplay(modalType) {
    const selectedItemsDiv = document.getElementById(`${modalType}_selected_items`);
    selectedItemsDiv.innerHTML = '';
    
    selectedEquipments[modalType].forEach(equipment => {
        const itemDiv = document.createElement('div');
        itemDiv.className = 'selected-item';
        itemDiv.innerHTML = `
            ${equipment.name}
            <button type="button" class="remove-btn" onclick="removeEquipment('${modalType}', '${equipment.id}')">×</button>
        `;
        selectedItemsDiv.appendChild(itemDiv);
    });
}

// Update hidden inputs for form submission
function updateHiddenInputs(modalType) {
    const hiddenInputsDiv = document.getElementById(`${modalType}_hidden_inputs`);
    hiddenInputsDiv.innerHTML = '';
    
    selectedEquipments[modalType].forEach(equipment => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'equipment_ids[]';
        input.value = equipment.id;
        hiddenInputsDiv.appendChild(input);
    });
}

// Clear all selections
function clearAllEquipments(modalType) {
    selectedEquipments[modalType] = [];
    updateSelectedItemsDisplay(modalType);
    updateHiddenInputs(modalType);
}

// Load existing equipment selections for edit modal
function loadExistingEquipments(modalType, equipmentIds) {
    if (!equipmentIds || equipmentIds.length === 0) return;
    
    // Show loading state for equipment dropdown
    const equipmentDropdown = document.getElementById(`${modalType}_equipment_dropdown`);
    equipmentDropdown.innerHTML = '<option value="">⏳ Loading equipment...</option>';
    equipmentDropdown.disabled = true;
    equipmentDropdown.className = 'equipment-dropdown loading-dropdown';
    
    // Get the first equipment to determine category
    fetch(`${appUrl}/dashboard/equipments/${equipmentIds[0]}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.equipment.category_id) {
                // Set the category
                document.getElementById(`${modalType}_equipment_category_id`).value = data.equipment.category_id;
                // Toggle equipment column and load equipments
                toggleEquipmentColumn(modalType);
                
                // After loading equipments, select the ones that were previously selected
                setTimeout(() => {
                    // Load all equipment details
                    const promises = equipmentIds.map(id => 
                        fetch(`${appUrl}/dashboard/equipments/${id}`)
                            .then(response => response.json())
                            .then(data => data.equipment)
                    );
                    
                    Promise.all(promises).then(equipments => {
                        selectedEquipments[modalType] = equipments.filter(eq => eq);
                        updateSelectedItemsDisplay(modalType);
                        updateHiddenInputs(modalType);
                    });
                }, 500);
            } else {
                // No category found, hide equipment column
                document.getElementById(`${modalType}_equipment_column`).style.display = 'none';
                equipmentDropdown.disabled = false;
                equipmentDropdown.className = 'equipment-dropdown';
            }
        })
        .catch(error => {
            console.error('Error loading equipment details:', error);
            // Show error state
            equipmentDropdown.innerHTML = '<option value="">⚠️ Error loading equipment</option>';
            equipmentDropdown.disabled = false;
            equipmentDropdown.className = 'equipment-dropdown error-dropdown';
        });
}

document.addEventListener('DOMContentLoaded', function() {
    const editModal = document.getElementById('editServiceModal');

    if (editModal) {
        editModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;

        // Extract data from button attributes
        const serviceId = button.getAttribute('data-service-id');
        const name = button.getAttribute('data-name');
        const description = button.getAttribute('data-description');
        const equipmentIds = button.getAttribute('data-equipment-ids'); // JSON string of equipment IDs
        const plannedHours = button.getAttribute('data-planned-hours');
        const isActive = button.getAttribute('data-is-active');
        const requiresMultiple = button.getAttribute('data-requires-multiple-resources') === '1';

        // Update form action URL dynamically
        const form = editModal.querySelector('form#editServiceForm');
        form.action = `${appUrl}/dashboard/services/${serviceId}`;

        // Fill input fields
        form.querySelector('#edit_name').value = name;
        form.querySelector('#edit_description').value = description;
        form.querySelector('#edit_planned_hours').value = plannedHours || '';

        // Handle equipment selections
        if (equipmentIds) {
            try {
                const selectedIds = JSON.parse(equipmentIds);
                loadExistingEquipments('edit', selectedIds);
            } catch (e) {
                console.error('Error parsing equipment IDs:', e);
                // No equipment selected, hide equipment column
                document.getElementById('edit_equipment_column').style.display = 'none';
            }
        } else {
            // No equipment selected, hide equipment column
            document.getElementById('edit_equipment_column').style.display = 'none';
        }

        // Set radio buttons for status
        form.querySelector('#edit_status_active').checked = isActive === '1';
        form.querySelector('#edit_status_inactive').checked = isActive === '0';

        const requiresMultipleCheckbox = form.querySelector('#edit_requires_multiple_resources');
        if (requiresMultipleCheckbox) {
            requiresMultipleCheckbox.checked = requiresMultiple;
        }
    });
    }

    // ---------- Dynamic Sub Service Rows (Add Modal) ----------
    let subServiceIndex = 1;

    window.addSubServiceRow = function () {
        const container = document.getElementById('subServiceRows');
        if (!container) return;

        const idx = subServiceIndex++;

        const row = document.createElement('div');
        row.className = 'sub-service-row border rounded p-3 mb-3';
        row.innerHTML = `
            <div class="row">
                <div class="col-md-4 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Sub Service Name</label>
                    <input type="text" class="form-control radius-8" name="services[${idx}][name]" placeholder="Service name" required>
                </div>
                <div class="col-md-3 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Planned Hours</label>
                    <input type="number" min="0" class="form-control radius-8" name="services[${idx}][planned_hours]" placeholder="e.g., 8">
                </div>
                <div class="col-md-3 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Multiple Resources Required</label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="services[${idx}][requires_multiple_resources]" value="1">
                        <label class="form-check-label text-sm text-secondary-light">
                            Requires multiple resources
                        </label>
                    </div>
                </div>
                <div class="col-md-2 mb-20 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="removeSubServiceRow(this)">
                        Remove
                    </button>
                </div>
                <div class="col-12 mb-0">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
                    <textarea class="form-control radius-8" name="services[${idx}][description]" rows="2" placeholder="Describe what this sub service includes..."></textarea>
                </div>
            </div>
        `;

        const rows = container.querySelectorAll('.sub-service-row');
        if (rows.length === 1) {
            const firstRemoveBtn = rows[0].querySelector('button.btn-outline-danger');
            if (firstRemoveBtn) firstRemoveBtn.classList.remove('d-none');
        }

        container.appendChild(row);
    };

    window.removeSubServiceRow = function (button) {
        const row = button.closest('.sub-service-row');
        if (row) row.remove();

        const container = document.getElementById('subServiceRows');
        if (!container) return;

        const rows = container.querySelectorAll('.sub-service-row');
        if (rows.length === 1) {
            const onlyRowRemoveBtn = rows[0].querySelector('button.btn-outline-danger');
            if (onlyRowRemoveBtn) {
                onlyRowRemoveBtn.classList.add('d-none');
            }
        }
    };

    // ---------- Bulk Upload CSV Live Preview ----------
    const REQUIRED_CSV_COLUMNS = ['category_name', 'parent_service_name', 'sub_service_name'];
    const PREVIEW_MAX_ROWS = 20;

    function parseCSVLine(line, delimiter) {
        delimiter = delimiter || ',';
        var out = [];
        var cur = '';
        var inQuotes = false;
        for (var i = 0; i < line.length; i++) {
            var c = line[i];
            if (c === '"') {
                inQuotes = !inQuotes;
            } else if ((c === delimiter && !inQuotes) || (c === '\r' && !inQuotes)) {
                out.push(cur.trim());
                cur = '';
                if (c === '\r') break;
            } else {
                cur += c;
            }
        }
        out.push(cur.trim());
        return out;
    }

    function detectDelimiter(firstLine) {
        var inQuotes = false;
        var commas = 0, semicolons = 0;
        for (var i = 0; i < firstLine.length; i++) {
            var c = firstLine[i];
            if (c === '"') inQuotes = !inQuotes;
            else if (!inQuotes) {
                if (c === ',') commas++;
                if (c === ';') semicolons++;
            }
        }
        return semicolons > commas ? ';' : ',';
    }

    function parseCSVText(text) {
        var rawLines = text.split(/\r?\n/).filter(function(l) { return l.length > 0; });
        if (rawLines.length === 0) return { headers: [], rows: [] };
        var firstLine = rawLines[0];
        firstLine = firstLine.replace(/^\uFEFF/, '').replace(/^\u00EF\u00BB\u00BF/, '');
        var delimiter = detectDelimiter(firstLine);
        var headers = parseCSVLine(firstLine, delimiter);
        if (headers.length === 1 && headers[0].indexOf(';') !== -1) {
            delimiter = ';';
            headers = parseCSVLine(firstLine, delimiter);
        }
        var rows = [];
        for (var i = 1; i < rawLines.length; i++) {
            rows.push(parseCSVLine(rawLines[i], delimiter));
        }
        return { headers: headers, rows: rows };
    }

    // Strip BOM and normalize header to expected key (handles BOM, spaces, case)
    function normalizeHeaderKey(h) {
        var s = String(h).trim();
        if (!s) return '';
        while (s.length > 0 && (s.charCodeAt(0) <= 0x20 || s.charCodeAt(0) === 0xFEFF)) {
            s = s.slice(1);
        }
        if (s.indexOf('\u00EF\u00BB\u00BF') === 0) s = s.slice(3);
        if (s.indexOf('\uFEFF') === 0) s = s.slice(1);
        s = s.replace(/\s+/g, '_').toLowerCase();
        return s;
    }

    // Map normalized header to our required key (accept exact + common variants)
    function headerToRequiredKey(normalized) {
        var map = {
            'category_name': 'category_name',
            'category': 'category_name',
            'parent_service_name': 'parent_service_name',
            'parent_service': 'parent_service_name',
            'parent': 'parent_service_name',
            'sub_service_name': 'sub_service_name',
            'sub_service': 'sub_service_name',
            'service_name': 'sub_service_name',
            'name': 'sub_service_name'
        };
        return map[normalized] || normalized;
    }

    function validateBulkRow(row, headerIndex, categories, parentServices, equipments) {
        const get = (key) => {
            const i = headerIndex[key];
            if (i === undefined) return '';
            return String((row[i] || '')).trim();
        };
        const categoryName = get('category_name');
        const parentName = get('parent_service_name');
        const subName = get('sub_service_name');
        const equipmentNames = get('equipment_names');

        if (!subName) return { ok: false, msg: 'Skipped (no sub service name)' };

        const cat = categoryName ? categories.find(c => c.name === categoryName) : null;
        if (categoryName && !cat) return { ok: false, msg: 'Category "' + categoryName + '" not found or inactive.' };

        let parent = null;
        if (parentName) {
            const list = cat ? parentServices.filter(p => p.category_id === cat.id) : parentServices;
            parent = list.find(p => p.name === parentName);
            if (!parent) return { ok: false, msg: 'Parent service "' + parentName + '" not found or not in this category.' };
        }

        if (equipmentNames) {
            const names = equipmentNames.split(',').map(n => n.trim()).filter(Boolean);
            const equipNames = (equipments || []).map(e => e.name);
            const missing = names.filter(n => !equipNames.includes(n));
            if (missing.length) return { ok: false, msg: 'Equipment not found: ' + missing.join(', ') };
        }

        return { ok: true, msg: 'OK' };
    }

    function renderCSVPreview(file) {
        const wrap = document.getElementById('csvPreviewWrap');
        const thead = document.getElementById('csvPreviewThead');
        const tbody = document.getElementById('csvPreviewTbody');
        const summary = document.getElementById('csvPreviewSummary');
        const errEl = document.getElementById('csvPreviewError');
        const validationAlert = document.getElementById('csvPreviewValidationAlert');
        const validationList = document.getElementById('csvPreviewValidationList');
        const submitBtn = document.getElementById('bulkUploadSubmitBtn');

        wrap.classList.add('d-none');
        errEl.classList.add('d-none');
        validationAlert.classList.add('d-none');
        validationList.innerHTML = '';
        thead.innerHTML = '';
        tbody.innerHTML = '';
        summary.textContent = '';

        const validationData = window.BULK_VALIDATION || {};
        const categories = validationData.categories || [];
        const parentServices = validationData.parent_services || [];
        const equipments = validationData.equipments || [];

        const reader = new FileReader();
        reader.onload = function (e) {
            var text = e.target.result;
            var parsed = parseCSVText(text);
            var headers = parsed.headers;
            var rows = parsed.rows;
            var headerIndex = {};
            headers.forEach(function(h, i) {
                var norm = normalizeHeaderKey(h);
                if (!norm) return;
                headerIndex[norm] = i;
                var standard = headerToRequiredKey(norm);
                if (standard !== norm) headerIndex[standard] = i;
            });

            var missing = REQUIRED_CSV_COLUMNS.filter(function(c) { return headerIndex[c] === undefined; });
            if (missing.length > 0) {
                var found = headers.map(function(h) { return '"' + (normalizeHeaderKey(h) || h).substring(0, 30) + '"'; }).join(', ');
                errEl.textContent = 'Missing: ' + missing.join(', ') + '. Detected columns: ' + (found || 'none') + '. Use the download template.';
                errEl.classList.remove('d-none');
                wrap.classList.remove('d-none');
                submitBtn.disabled = true;
                return;
            }

            var dataRows = rows.filter(function(r) { return r.some(function(cell) { return String(cell).trim() !== ''; }); });
            var validations = dataRows.map(function(row, i) { var v = validateBulkRow(row, headerIndex, categories, parentServices, equipments); v.rowNum = i + 2; return v; });
            const errorRows = validations.filter(v => !v.ok && v.msg !== 'Skipped (no sub service name)');
            const skipEmpty = validations.filter(v => v.msg === 'Skipped (no sub service name)');
            const okCount = validations.filter(v => v.ok).length;
            const willSkipCount = errorRows.length + skipEmpty.length;

            headers.forEach(h => {
                const th = document.createElement('th');
                th.className = 'text-nowrap px-2 py-2 small';
                th.scope = 'col';
                th.textContent = h;
                thead.appendChild(th);
            });
            const thVal = document.createElement('th');
            thVal.className = 'text-nowrap px-2 py-2 small bg-light';
            thVal.scope = 'col';
            thVal.textContent = 'Validation';
            thead.appendChild(thVal);

            const previewRows = dataRows.slice(0, PREVIEW_MAX_ROWS);
            const previewValidations = validations.slice(0, PREVIEW_MAX_ROWS);

            previewRows.forEach((row, i) => {
                const v = previewValidations[i] || null;
                const tr = document.createElement('tr');
                if (v && !v.ok) tr.classList.add('table-danger');
                row.forEach((cell, j) => {
                    const td = document.createElement('td');
                    td.className = 'px-2 py-1 small';
                    td.textContent = (cell || '').toString().trim() || '—';
                    if (cell && cell.length > 40) td.title = cell;
                    tr.appendChild(td);
                });
                while (tr.children.length < headers.length) {
                    const td = document.createElement('td');
                    td.className = 'px-2 py-1 small text-muted';
                    td.textContent = '—';
                    tr.appendChild(td);
                }
                const tdVal = document.createElement('td');
                tdVal.className = 'px-2 py-1 small ' + (v && !v.ok ? 'text-danger fw-medium' : 'text-success');
                tdVal.textContent = v ? v.msg : '—';
                if (v && !v.ok) tdVal.title = v.msg;
                tr.appendChild(tdVal);
                tbody.appendChild(tr);
            });

            if (errorRows.length > 0) {
                validationList.innerHTML = '';
                errorRows.forEach(function(v) {
                    const li = document.createElement('li');
                    li.textContent = 'Row ' + v.rowNum + ': ' + v.msg;
                    validationList.appendChild(li);
                });
                validationAlert.classList.remove('d-none');
                submitBtn.disabled = true;
            } else {
                submitBtn.disabled = false;
            }

            let summaryText = okCount + ' row(s) will be uploaded';
            if (willSkipCount) summaryText += ', ' + willSkipCount + ' skipped';
            if (dataRows.length > PREVIEW_MAX_ROWS) summaryText += ' (table shows first ' + PREVIEW_MAX_ROWS + ')';
            summary.textContent = summaryText;
            wrap.classList.remove('d-none');
        };
        reader.onerror = function () {
            errEl.textContent = 'Could not read file.';
            errEl.classList.remove('d-none');
            wrap.classList.remove('d-none');
            submitBtn.disabled = true;
        };
        reader.readAsText(file, 'UTF-8');
    }

    const bulkInput = document.getElementById('bulkUploadCsvInput');
    if (bulkInput) {
        bulkInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (file) {
                if (!/\.(csv|txt)$/i.test(file.name)) {
                    document.getElementById('csvPreviewError').textContent = 'Please select a CSV or TXT file.';
                    document.getElementById('csvPreviewError').classList.remove('d-none');
                    document.getElementById('csvPreviewWrap').classList.remove('d-none');
                    document.getElementById('bulkUploadSubmitBtn').disabled = true;
                    return;
                }
                renderCSVPreview(file);
            } else {
                document.getElementById('csvPreviewWrap').classList.add('d-none');
                document.getElementById('bulkUploadSubmitBtn').disabled = false;
            }
        });
    }

    const bulkModal = document.getElementById('bulkUploadModal');
    if (bulkModal) {
        bulkModal.addEventListener('hidden.bs.modal', function () {
            const input = document.getElementById('bulkUploadCsvInput');
            if (input) input.value = '';
            document.getElementById('csvPreviewWrap').classList.add('d-none');
            document.getElementById('csvPreviewThead').innerHTML = '';
            document.getElementById('csvPreviewTbody').innerHTML = '';
            document.getElementById('csvPreviewSummary').textContent = '';
            document.getElementById('csvPreviewError').classList.add('d-none');
            const valAlert = document.getElementById('csvPreviewValidationAlert');
            if (valAlert) { valAlert.classList.add('d-none'); document.getElementById('csvPreviewValidationList').innerHTML = ''; }
            document.getElementById('bulkUploadSubmitBtn').disabled = false;
        });
    }
});
</script>
@endpush