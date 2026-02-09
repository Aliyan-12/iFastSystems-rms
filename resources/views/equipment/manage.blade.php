@extends('layout.layout')

@php
    $title = 'Equipment';
    $hasCategories = isset($allCategories) && $allCategories->count() > 0;
@endphp

@push('styles')
<style>
    /* Ensure the Bootstrap switch still shows the white circle (thumb) */
    #add_requires_multiple_resources,
    #edit_requires_multiple_resources {
        background-image: var(--bs-form-switch-bg-image);
        background-repeat: no-repeat;
        background-position: left center;
    }
</style>
@endpush

@section('content')

<div class="row gy-4">
    {{-- ===================== EQUIPMENT CATEGORIES ===================== --}}
    <div class="col-lg-4">
        <div class="card h-100 p-0 radius-12 {{ !$hasCategories ? 'border-warning shadow-sm' : '' }}">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
                <div>
                    <h6 class="mb-0 fw-semibold">Equipment Categories</h6>
                    @if(!$hasCategories)
                    <small class="text-warning fw-medium">
                        <iconify-icon icon="mdi:alert-circle"></iconify-icon>
                        Add category first
                    </small>
                    @endif
                </div>
                <button type="button"
                        class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                        data-bs-toggle="modal" 
                        data-bs-target="#addCategoryModal"
                        title="Add a new equipment category">
                    <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                    Add Category
                </button>
            </div>

            <div class="card-body p-24">
                <div class="table-responsive scroll-sm">
                    <table id="categoryTable" class="table bordered-table sm-table mb-0">
                        <thead>
                            <tr>
                                <th>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border input-form-dark" type="checkbox">
                                        </div>
                                        S.L
                                    </div>
                                </th>
                                <th>Name</th>
                             
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categories as $index => $category)
                            <tr data-category-id="{{ $category->id }}">
                                <td>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border border-neutral-400" type="checkbox">
                                        </div>
                                        {{ str_pad($index + 1 + (($categories->currentPage() - 1) * $categories->perPage()), 2, '0', STR_PAD_LEFT) }}
                                    </div>
                                </td>
                                <td class="align-middle"><span class="fw-medium text-secondary-light cat-name">{{ $category->name }}</span></td>
                                <td class="text-center align-middle">
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                        <button type="button"
                                            class="edit-category-btn bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editCategoryModal"
                                            title="Edit {{ $category->name }}"
                                            data-category-id="{{ $category->id }}"
                                            data-cat-name="{{ $category->name }}" 
                                            data-cat-desc="{{ e($category->description) }}"
                                            data-update-url="{{ route('equipment-categories.update', $category->id) }}">
                                            <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                        </button>
                                        <form action="{{ route('equipment-categories.destroy', $category->id) }}" method="POST" class="d-inline delete-category-form" data-category-name="{{ $category->name }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                class="delete-category-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                data-bs-toggle="tooltip"
                                                title="Delete {{ $category->name }}"
                                                data-category-name="{{ $category->name }}">
                                                <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    <span class="text-secondary-light">No categories found</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
            <span>
                Showing
                @if($categories->count())
                    {{ ($categories->currentPage() - 1) * $categories->perPage() + 1 }}
                    to
                    {{ ($categories->currentPage() - 1) * $categories->perPage() + $categories->count() }}
                    of
                    {{ $categories->total() }}
                    entries
                @else
                    0 entries
                @endif
            </span>
            <x-pagination :paginator="$categories" />
        </div>
            </div>
        </div>
    </div>

    {{-- ===================== EQUIPMENT ===================== --}}
    <div class="col-lg-8">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
                <div class="d-flex align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center" style="gap: 0;">
                <form class="navbar-search" method="GET" action="{{ route('equipment.index') }}" id="searchForm">
                <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}" placeholder="Search equiment">
                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
            </form>
            <button type="submit" form="searchForm" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" data-bs-toggle="tooltip" title="Search equipment">
                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
            </button>
            </div>
            <a href="{{ route('equipment.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" data-bs-toggle="tooltip" title="Clear all filters and reset search">
                <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                <span>Clear Filter</span>
            </a>
                </div>

                <div class="d-flex align-items-center gap-2">
                <!-- Import Equipment Button -->
                <button type="button" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#bulkImportModal">
                   <iconify-icon icon="lucide:upload-cloud" class="icon text-xl line-height-1"></iconify-icon>
                   Import
                </button>
                <button type="button" 
                        class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2 {{ !$hasCategories ? 'disabled' : '' }}"
                        data-bs-toggle="modal" 
                        data-bs-target="#addEquipmentModal"
                        @if(!$hasCategories) disabled title="Please add a category first" @else title="Add new equipment to the system" @endif>
                    <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                    Add Equipment
                </button>
            </div>
            </div>

            <div class="card-body p-24">
                <div class="table-responsive scroll-sm">
                    <table id="equipmentTable" class="table bordered-table sm-table mb-0">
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
                            
                                <th scope="col">Category</th>
                                <th scope="col" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($equipment as $index => $item)
                            <tr data-equipment-id="{{ $item->id }}">
                                <td>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border border-neutral-400" type="checkbox">
                                        </div>
                                        {{ str_pad($index + 1 + (($equipment->currentPage() - 1) * $equipment->perPage()), 2, '0', STR_PAD_LEFT) }}
                                    </div>
                                </td>
                                <td class="align-middle">
                                    <span class="fw-medium text-secondary-light">{{ $item->name }}</span>
                                    @if($item->requires_multiple_resources)
                                        <span class="badge bg-info text-white ms-2 text-2xs">Multi-resource</span>
                                    @endif
                                </td>
                                <td class="align-middle"><span class="text-secondary-light">{{ $item->category ? $item->category->name : '-' }}</span></td>
                                <td class="text-center align-middle">
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                        <button type="button"
                                            class="edit-equipment-btn bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editEquipmentModal"
                                            title="Edit {{ $item->name }}"
                                            data-equipment-id="{{ $item->id }}"
                                            data-eq-name="{{ $item->name }}"
                                            data-eq-desc="{{ e($item->description) }}"
                                            data-category-id="{{ $item->category_id }}"
                                            data-requires-multiple-resources="{{ $item->requires_multiple_resources ? '1' : '0' }}"
                                            data-update-url="{{ route('equipment.update', $item->id) }}">
                                            <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                        </button>
                                        <form action="{{ route('equipment.destroy', $item->id) }}" method="POST" class="d-inline delete-equipment-form" data-equipment-name="{{ $item->name }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                class="delete-equipment-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                data-bs-toggle="tooltip"
                                                title="Delete {{ $item->name }}"
                                                data-equipment-name="{{ $item->name }}">
                                                <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <span class="text-secondary-light">No equipment found</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
            <span>
                Showing
                @if($equipment->count())
                    {{ ($equipment->currentPage() - 1) * $equipment->perPage() + 1 }}
                    to
                    {{ ($equipment->currentPage() - 1) * $equipment->perPage() + $equipment->count() }}
                    of
                    {{ $equipment->total() }}
                    entries
                @else
                    0 entries
                @endif
            </span>
            <x-pagination :paginator="$equipment" />
        </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================== ADD EQUIPMENT MODAL ===================== --}}
<div class="modal fade" id="addEquipmentModal" tabindex="-1" aria-labelledby="addEquipmentLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-5" id="addEquipmentLabel">Add Equipment</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="addEquipmentForm" action="{{ route('equipment.store') }}" method="POST">
          @csrf
          <div class="row">
            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name</label>
                <input type="text" class="form-control radius-8" name="eq_name" placeholder="Equipment name" required>
            </div>
            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Category <span class="text-danger">*</span></label>
                <select class="form-control radius-8" name="category_id" required {{ !$hasCategories ? 'disabled' : '' }}>
                    <option value="">-- Select Category --</option>
                    @if($hasCategories)
                        @foreach($allCategories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    @else
                        <option value="" disabled>No categories available</option>
                    @endif
                </select>
                @if(!$hasCategories)
                <small class="text-danger mt-1 d-block">
                    <iconify-icon icon="mdi:information-outline"></iconify-icon>
                    Please add a category first
                </small>
                @endif
            </div>
            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Multiple Resources Required</label>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="add_requires_multiple_resources" name="requires_multiple_resources" value="1">
                    <label class="form-check-label text-sm text-secondary-light" for="add_requires_multiple_resources">
                        This equipment typically requires multiple resources to operate or manage.
                    </label>
                </div>
            </div>
            <div class="col-12 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
                <textarea class="form-control radius-8" name="eq_desc" rows="3" placeholder="Brief description"></textarea>
            </div>
            <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
                <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8" {{ !$hasCategories ? 'disabled' : '' }}>Add Equipment</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== EDIT EQUIPMENT MODAL ===================== --}}
<div class="modal fade" id="editEquipmentModal" tabindex="-1" aria-labelledby="editEquipmentLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-5" id="editEquipmentLabel">Edit Equipment</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="editEquipmentForm" action="" method="POST">
          @csrf
          @method('PUT')
          <input type="hidden" id="edit_equipment_id" name="equipment_id">
          <div class="row">
            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name</label>
                <input type="text" class="form-control radius-8" id="edit_eq_name" name="eq_name" required>
            </div>
            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Category</label>
                <select class="form-control radius-8" id="edit_category" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    @foreach($allCategories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Multiple Resources Required</label>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="edit_requires_multiple_resources" name="requires_multiple_resources" value="1">
                    <label class="form-check-label text-sm text-secondary-light" for="edit_requires_multiple_resources">
                        This equipment typically requires multiple resources to operate or manage.
                    </label>
                </div>
            </div>
            <div class="col-12 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
                <textarea class="form-control radius-8" id="edit_eq_desc" name="eq_desc" rows="3"></textarea>
            </div>
            <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
                <button type="button" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">Save Changes</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== ADD CATEGORY MODAL ===================== --}}
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-6" id="addCategoryLabel">Add Equipment Category</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="addCategoryForm" action="{{ route('equipment-categories.store') }}" method="POST">
          @csrf
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name</label>
            <input type="text" class="form-control radius-8" name="cat_name" placeholder="e.g., Server" required>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
            <textarea class="form-control radius-8" name="cat_desc" rows="2" placeholder="Short description"></textarea>
          </div>
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-32 py-10 radius-8" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-11 radius-8">Add Category</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== EDIT CATEGORY MODAL ===================== --}}
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editCategoryLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-6" id="editCategoryLabel">Edit Equipment Category</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="editCategoryForm" action="" method="POST">
          @csrf
          @method('PUT')
          <input type="hidden" id="edit_category_id" name="category_id">
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name</label>
            <input type="text" class="form-control radius-8" id="edit_cat_name" name="cat_name" required>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
            <textarea class="form-control radius-8" id="edit_cat_desc" name="cat_desc" rows="2"></textarea>
          </div>
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="button" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-32 py-10 radius-8" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-11 radius-8">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== BULK IMPORT MODAL ===================== --}}
<div class="modal fade" id="bulkImportModal" tabindex="-1" aria-labelledby="bulkImportLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-24 px-24 border-bottom">
        <div>
            <h5 class="modal-title fw-bold text-primary-900" id="bulkImportLabel">Bulk Import Equipment</h5>
            <p class="text-sm text-secondary-light mb-0 mt-1">Easily add multiple equipment items at once using an Excel template.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-32">
        <div class="row g-4">
            <!-- Left Side: Upload & Instructions -->
            <div class="col-lg-5 border-end">
                <div class="pe-lg-4">
                    <h6 class="fw-semibold text-primary-900 mb-16">1. Download Template</h6>
                    <div class="p-20 bg-neutral-50 radius-12 border border-neutral-200 mb-32">
                        <div class="d-flex align-items-center gap-3">
                            <div class="w-48-px h-48-px rounded-circle bg-success-50 text-success-600 d-flex align-items-center justify-content-center text-xl">
                                <iconify-icon icon="lucide:file-spreadsheet"></iconify-icon>
                            </div>
                            <div>
                                <h6 class="text-sm fw-semibold text-primary-900 mb-4">Excel Template</h6>
                                <p class="text-xs text-secondary-light mb-0">Contains required columns and example data.</p>
                            </div>
                            <button type="button" class="btn btn-outline-success btn-sm ms-auto d-flex align-items-center gap-2" onclick="downloadTemplate()">
                                <iconify-icon icon="lucide:download"></iconify-icon> Download
                            </button>
                        </div>
                    </div>

                    <h6 class="fw-semibold text-primary-900 mb-16">2. Upload Filled File</h6>
                    <div class="upload-area p-32 border border-dashed border-primary-200 radius-12 bg-primary-50 text-center position-relative mb-24 transition-all hover-border-primary-400">
                        <input type="file" class="position-absolute top-0 start-0 w-100 h-100 opacity-0 cursor-pointer" id="importFile" accept=".xlsx, .xls">
                        <div class="d-flex flex-column align-items-center justify-content-center">
                            <div class="w-64-px h-64-px rounded-circle bg-white text-primary-600 d-flex align-items-center justify-content-center text-3xl shadow-sm mb-16">
                                <iconify-icon icon="lucide:upload-cloud"></iconify-icon>
                            </div>
                            <h6 class="fw-semibold text-primary-900 mb-8">Click to upload or drag & drop</h6>
                            <p class="text-xs text-secondary-light mb-0">Supported formats: .xlsx, .xls</p>
                        </div>
                    </div>

                    <div class="alert alert-info d-flex align-items-start gap-3 radius-8 border-0 bg-info-50 text-info-800">
                        <iconify-icon icon="mdi:information-box-outline" class="text-xl mt-1"></iconify-icon>
                        <ul class="mb-0 ps-3 text-sm">
                            <li><strong>Category Name</strong> is required.</li>
                            <li>New categories will be <strong>created automatically</strong>.</li>
                            <li><strong>Multi-Resource</strong> column should be "Yes" or "No".</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Right Side: Preview -->
            <div class="col-lg-7">
                <div class="d-flex justify-content-between align-items-center mb-16">
                     <h6 class="fw-semibold text-primary-900 mb-0">3. Preview & Confirm</h6>
                     <span id="previewCount" class="badge bg-neutral-100 text-neutral-600 radius-pill px-12 py-6 text-xs fw-medium border border-neutral-200">
                        No file uploaded
                     </span>
                </div>

                <div class="border radius-12 overflow-hidden bg-white" style="height: 400px; position: relative;">
                    <!-- Table Preview -->
                    <div id="importPreview" class="table-responsive h-100 scroll-sm">
                        <table class="table table-hover table-sm mb-0 align-middle">
                            <thead class="bg-neutral-50 sticky-top z-1">
                                <tr>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase ps-20">Name</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Description</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Category</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase text-center">Multi-Res</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase text-end pe-20">Status</th>
                                </tr>
                            </thead>
                            <tbody id="previewTableBody">
                                <!-- Preview rows -->
                                <tr id="previewPlaceholder">
                                    <td colspan="5" class="text-center py-20 text-secondary-light">
                                        <div class="d-flex flex-column align-items-center justify-content-center">
                                            <iconify-icon icon="lucide:table-2" class="text-3xl mb-2 opacity-50"></iconify-icon>
                                            <span>Upload a file to preview data</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div id="importErrors" class="alert alert-danger bg-danger-50 text-danger-800 border-0 radius-8 mt-16 d-flex align-items-start gap-3" style="display: none;">
                    <iconify-icon icon="lucide:alert-circle" class="text-xl mt-1 flex-shrink-0"></iconify-icon>
                    <div>
                        <h6 class="alert-heading text-sm fw-bold mb-1">Validation Issues Found</h6>
                        <ul id="errorList" class="mb-0 ps-3 text-xs"></ul>
                    </div>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer border-top py-16 px-24 bg-neutral-50 radius-bottom-16">
        <button type="button" class="btn btn-outline-secondary px-20" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary px-24 d-flex align-items-center gap-2" id="executeImportBtn" onclick="executeImport()" disabled>
            <iconify-icon icon="lucide:check-circle"></iconify-icon> Import Data
        </button>
      </div>
    </div>
  </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js"></script>
<script>
    let importData = [];

    function downloadTemplate() {
        // Create template data
        const template = [
            {
                'Equipment Name': 'Excavator 30T',
                'Description': 'Heavy duty excavator',
                'Category Name': 'Heavy Machinery',
                'Requires Multi-Resource (Yes/No)': 'Yes'
            },
            {
                'Equipment Name': 'Welding Toolkit',
                'Description': 'Standard welding kit',
                'Category Name': 'Tools',
                'Requires Multi-Resource (Yes/No)': 'No'
            }
        ];

        // Create workbook
        const wb = XLSX.utils.book_new();
        const ws = XLSX.utils.json_to_sheet(template);
        
        // Auto-width columns
        const colWidths = [
            { wch: 25 }, // Name
            { wch: 30 }, // Description
            { wch: 20 }, // Category
            { wch: 30 }  // Multi-Resource
        ];
        ws['!cols'] = colWidths;

        XLSX.utils.book_append_sheet(wb, ws, "Template");
        XLSX.writeFile(wb, "Equipment_Import_Template.xlsx");
    }

    document.getElementById('importFile').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                const jsonData = XLSX.utils.sheet_to_json(firstSheet);

                processImportFile(jsonData);
            } catch (error) {
                console.error('Error parsing file:', error);
                if (typeof SweetAlert !== 'undefined') {
                    SweetAlert.error('Error', 'Failed to parse Excel file.');
                }
            }
        };
        reader.readAsArrayBuffer(file);
    });

    function processImportFile(data) {
        importData = [];
        const previewBody = document.getElementById('previewTableBody');
        const errorDiv = document.getElementById('importErrors');
        const errorList = document.getElementById('errorList');
        const executeBtn = document.getElementById('executeImportBtn');
        
        previewBody.innerHTML = '';
        errorDiv.style.display = 'none';
        errorList.innerHTML = '';
        
        let hasErrors = false;
        
        data.forEach((row, index) => {
            // Map columns (handling potential variations in header names)
            const name = row['Equipment Name'] || row['Name'] || row['eq_name'] || '';
            const desc = row['Description'] || row['desc'] || '';
            const category = row['Category Name'] || row['Category'] || row['category_name'] || '';
            const multiResource = row['Requires Multi-Resource (Yes/No)'] || row['Requires Multi-Resource'] || '';
            
            const isValid = name && category;
            
            importData.push({
                eq_name: name,
                eq_desc: desc,
                category_name: category,
                requires_multiple_resources: multiResource
            });

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${name || '<span class="text-danger">Missing</span>'}</td>
                <td>${desc}</td>
                <td>${category || '<span class="text-danger">Missing</span>'}</td>
                <td>${multiResource}</td>
                <td>${isValid ? '<span class="badge bg-success text-white">Valid</span>' : '<span class="badge bg-danger text-white">Invalid</span>'}</td>
            `;
            previewBody.appendChild(tr);
            
            if (!isValid) hasErrors = true;
        });

        if (importData.length === 0) {
            previewBody.innerHTML = `
                <tr id="previewPlaceholder">
                    <td colspan="5" class="text-center py-20 text-secondary-light">
                        <div class="d-flex flex-column align-items-center justify-content-center">
                            <iconify-icon icon="lucide:table-2" class="text-3xl mb-2 opacity-50"></iconify-icon>
                            <span>No data found in file</span>
                        </div>
                    </td>
                </tr>`;
        }

        document.getElementById('previewCount').textContent = `${importData.length} records found`;
        
        executeBtn.disabled = hasErrors || importData.length === 0;
        
        if (hasErrors) {
            errorDiv.style.display = 'block';
            errorDiv.classList.add('d-flex');
            errorList.innerHTML = '<li>Some rows are missing required fields (Name or Category). Please correct the file and upload again.</li>';
        }
    }

    function executeImport() {
        const btn = document.getElementById('executeImportBtn');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Importing...';

        fetch('{{ route("equipment.bulk-import") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ equipment: importData })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (typeof SweetAlert !== 'undefined') {
                    SweetAlert.success('Success', `Imported ${data.imported_count} equipment items successfully.`).then(() => {
                        window.location.reload();
                    });
                } else {
                    alert(`Imported ${data.imported_count} items.`);
                    window.location.reload();
                }
            } else {
                throw new Error(data.message || 'Import failed');
            }
        })
        .catch(error => {
            console.error('Import error:', error);
            if (typeof SweetAlert !== 'undefined') {
                SweetAlert.error('Error', error.message || 'Failed to import data.');
            } else {
                alert('Error: ' + (error.message || 'Failed to import data.'));
            }
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }
</script>
<script>
/* ---------- Show SweetAlert warning if no categories on page load ---------- */
document.addEventListener('DOMContentLoaded', function() {
    @if(!$hasCategories)
    if (typeof SweetAlert !== 'undefined') {
        SweetAlert.warning(
            'No Categories Available',
            'Please add at least one equipment category first before adding equipment. Use the "Add Category" button on the right side.',
            0
        );
    }
    @endif
});

/* ---------- Prevent Add Equipment modal if no categories ---------- */
const addEquipmentBtn = document.querySelector('[data-bs-target="#addEquipmentModal"]');
const addEquipmentModal = document.getElementById('addEquipmentModal');
if (addEquipmentBtn && addEquipmentModal) {
  addEquipmentBtn.addEventListener('click', function(e) {
    @if(!$hasCategories)
    e.preventDefault();
    if (typeof SweetAlert !== 'undefined') {
        SweetAlert.warning(
            'No Categories Available',
            'Please add at least one equipment category first before adding equipment. Use the "Add Category" button on the right side.',
            0
        ).then(() => {
            const categoryModal = new bootstrap.Modal(document.getElementById('addCategoryModal'));
            categoryModal.show();
        });
    } else {
        const categoryModal = new bootstrap.Modal(document.getElementById('addCategoryModal'));
        categoryModal.show();
    }
    @endif
  });
  
  addEquipmentModal.addEventListener('show.bs.modal', function(event) {
    @if(!$hasCategories)
    event.preventDefault();
    if (typeof SweetAlert !== 'undefined') {
        SweetAlert.warning(
            'No Categories Available',
            'Please add at least one equipment category first before adding equipment.',
            0
        ).then(() => {
            const categoryModal = new bootstrap.Modal(document.getElementById('addCategoryModal'));
            categoryModal.show();
        });
    } else {
        const categoryModal = new bootstrap.Modal(document.getElementById('addCategoryModal'));
        categoryModal.show();
    }
    @endif
  });
}

/* ---------- fill EDIT EQUIPMENT modal using Bootstrap modal event ---------- */
        const editEquipmentModal = document.getElementById('editEquipmentModal');
if (editEquipmentModal) {
  editEquipmentModal.addEventListener('show.bs.modal', function (event) {
    // Button that triggered the modal
    const button = event.relatedTarget;
    
    // Extract info from data-* attributes
    const equipmentId = button.getAttribute('data-equipment-id');
    const eqName      = button.getAttribute('data-eq-name') || '';
    const eqDesc      = button.getAttribute('data-eq-desc') || '';
    const categoryId  = button.getAttribute('data-category-id') || '';
    const updateUrl   = button.getAttribute('data-update-url') || '';

    // Update the modal's content
    const form = document.getElementById('editEquipmentForm');
    form.action = updateUrl;

    document.getElementById('edit_equipment_id').value = equipmentId;
    document.getElementById('edit_eq_name').value = eqName;
    document.getElementById('edit_eq_desc').value = eqDesc;

    const select = document.getElementById('edit_category');
    if (select && categoryId) {
      select.value = categoryId;
    }

    // Set multiple resources required toggle
    const requiresMultiple = button.getAttribute('data-requires-multiple-resources') === '1';
    const requiresMultipleCheckbox = document.getElementById('edit_requires_multiple_resources');
    if (requiresMultipleCheckbox) {
        requiresMultipleCheckbox.checked = requiresMultiple;
    }
  });
}

/* ---------- fill EDIT CATEGORY modal using Bootstrap modal event ---------- */
const editCategoryModal = document.getElementById('editCategoryModal');
if (editCategoryModal) {
  editCategoryModal.addEventListener('show.bs.modal', function (event) {
    // Button that triggered the modal
    const button = event.relatedTarget;
    
    // Extract info from data-* attributes
    const categoryId = button.getAttribute('data-category-id');
    const catName    = button.getAttribute('data-cat-name') || '';
    const catDesc    = button.getAttribute('data-cat-desc') || '';
    const updateUrl  = button.getAttribute('data-update-url') || '';

    // Update the modal's content
    const form = document.getElementById('editCategoryForm');
    form.action = updateUrl;

    document.getElementById('edit_category_id').value = categoryId;
    document.getElementById('edit_cat_name').value = catName;
    document.getElementById('edit_cat_desc').value = catDesc;
  });
}

/* ---------- Delete Equipment with SweetAlert confirmation ---------- */
document.addEventListener('DOMContentLoaded', function() {
    const deleteEquipmentBtns = document.querySelectorAll('.delete-equipment-btn');
    deleteEquipmentBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            const form = this.closest('.delete-equipment-form');
            const equipmentName = this.getAttribute('data-equipment-name') || 'this equipment';
            
            if (typeof SweetAlert !== 'undefined') {
                SweetAlert.confirm(
                    'Delete Equipment?',
                    `Are you sure you want to delete "${equipmentName}"? This action cannot be undone.`,
                    'Yes, delete it!',
                    'Cancel'
                ).then((result) => {
                    if (result.isConfirmed && form) {
                        form.submit();
                    }
                });
            } else {
                if (confirm(`Delete "${equipmentName}"?`)) {
                    form.submit();
                }
            }
        });
    });

    /* ---------- Delete Category with SweetAlert confirmation ---------- */
    const deleteCategoryBtns = document.querySelectorAll('.delete-category-btn');
    deleteCategoryBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            const form = this.closest('.delete-category-form');
            const categoryName = this.getAttribute('data-category-name') || 'this category';
            
            if (typeof SweetAlert !== 'undefined') {
                SweetAlert.confirm(
                    'Delete Category?',
                    `Are you sure you want to delete "${categoryName}"? This will also remove all equipment in this category. This action cannot be undone.`,
                    'Yes, delete it!',
                    'Cancel'
                ).then((result) => {
                    if (result.isConfirmed && form) {
                        form.submit();
                    }
                });
            } else {
                if (confirm(`Delete "${categoryName}"?`)) {
                    form.submit();
                }
            }
        });
    });

    /* ---------- Multiple Resources switch color (red OFF, blue ON) ---------- */
    function updateMultipleSwitchColor(el) {
        if (!el) return;
        if (el.checked) {
            el.style.backgroundColor = '#2563eb';
            el.style.borderColor = '#2563eb';
        } else {
            el.style.backgroundColor = '#dc2626';
            el.style.borderColor = '#dc2626';
        }
    }

    const multipleSwitches = document.querySelectorAll('#add_requires_multiple_resources, #edit_requires_multiple_resources');
    multipleSwitches.forEach(function(sw) {
        updateMultipleSwitchColor(sw);
        sw.addEventListener('change', function() {
            updateMultipleSwitchColor(sw);
        });
    });
});

/* ---------- Reload page after category is added successfully ---------- */
const addCategoryForm = document.getElementById('addCategoryForm');
if (addCategoryForm) {
  addCategoryForm.addEventListener('submit', function(e) {
    // Let form submit normally, page will reload
    setTimeout(function() {
      // If form submission is successful, page will reload automatically
    }, 100);
  });
}
</script>
@endpush
