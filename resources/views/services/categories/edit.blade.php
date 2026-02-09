@extends('layout.layout')

@php
$title = 'Edit Service Category';
$subTitle = 'Update Service Category';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-3">
            <a href="{{ route('service-categories.index') }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2">
                <iconify-icon icon="lucide:arrow-left" class="icon"></iconify-icon>
                Back to Categories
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

        <form action="{{ route('service-categories.update', $serviceCategory) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-12 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Category Name</label>
                    <input type="text" class="form-control radius-8" name="name" placeholder="e.g., Web Development" 
                           value="{{ old('name', $serviceCategory->name) }}" required>
                </div>

                <div class="col-12 mb-20">
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
                    <textarea class="form-control radius-8" name="description" rows="3" 
                              placeholder="Describe what services this category includes...">{{ old('description', $serviceCategory->description) }}</textarea>
                </div>

                <div class="col-12 mb-20">
                    <div class="form-check d-flex align-items-center gap-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                               {{ old('is_active', $serviceCategory->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label fw-medium text-secondary-light" for="is_active">
                            Active Category
                        </label>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                    <a href="{{ route('service-categories.index') }}" class="btn btn-outline-secondary px-40 py-12 radius-8">Cancel</a>
                    <button type="submit" class="btn btn-primary px-48 py-12 radius-8">
                        <iconify-icon icon="mdi:content-save" class="me-2"></iconify-icon>
                        Update Category
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>


@endsection
