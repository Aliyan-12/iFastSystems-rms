@extends('layout.layout')

@php
$title = 'Edit Parent Service';
$subTitle = 'Edit Parent Service';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24">
        <div class="d-flex align-items-center justify-content-between">
            <h5 class="fw-semibold text-primary-light mb-0">Edit  Service</h5>
            <a href="{{ route('parent-services.index') }}" class="btn btn-outline-secondary btn-sm">
                <iconify-icon icon="mdi:arrow-left" class="icon text-xl line-height-1"></iconify-icon>
                Back to  Services
            </a>
        </div>
    </div>

    <div class="card-body p-24">
        <form action="{{ route('parent-services.update', $parentService) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control radius-8 @error('name') is-invalid @enderror" 
                           name="name" value="{{ old('name', $parentService->name) }}" placeholder="Enter parent service name" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Category</label>
                    <select class="form-control radius-8 @error('category_id') is-invalid @enderror" name="category_id">
                        <option value="">Select category (optional)</option>
                        @foreach($categories as $category)
                        <option value="{{ $category->id }}" 
                            {{ old('category_id', $parentService->category_id) == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
                    <textarea class="form-control radius-8 @error('description') is-invalid @enderror" 
                              name="description" rows="4" placeholder="Describe what this parent service includes...">{{ old('description', $parentService->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-12">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Status</label>
                    <div class="d-flex align-items-center flex-wrap gap-28">
                        <div class="form-check checked-success d-flex align-items-center gap-2">
                            <input class="form-check-input" type="radio" name="is_active" id="status_active"
                                value="1" {{ old('is_active', $parentService->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>
                            <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                for="status_active">
                                <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Active
                            </label>
                        </div>
                        <div class="form-check checked-danger d-flex align-items-center gap-2">
                            <input class="form-check-input" type="radio" name="is_active" id="status_inactive"
                                value="0" {{ old('is_active', $parentService->is_active ? '1' : '0') == '0' ? 'checked' : '' }}>
                            <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1"
                                for="status_inactive">
                                <span class="w-8-px h-8-px bg-danger-600 rounded-circle"></span> Inactive
                            </label>
                        </div>
                    </div>
                    @error('is_active')
                        <div class="text-danger text-sm mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 mt-20">
                    <div class="d-flex align-items-center justify-content-end gap-3">
                        <a href="{{ route('parent-services.index') }}" 
                           class="btn btn-outline-secondary px-40 py-12 radius-8">Cancel</a>
                        <button type="submit" class="btn btn-primary px-48 py-12 radius-8">
                            <iconify-icon icon="mdi:content-save" class="icon text-xl line-height-1 me-2"></iconify-icon>
                            Update  Service
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection
