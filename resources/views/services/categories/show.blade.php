@extends('layout.layout')

@php
$title = 'Service Category Details';
$subTitle = $serviceCategory->name;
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
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('service-categories.edit', $serviceCategory) }}" class="btn btn-primary btn-sm">
                <iconify-icon icon="lucide:edit" class="me-1"></iconify-icon>
                Edit
            </a>
        </div>
    </div>

    <div class="card-body p-24">
        <div class="row">
            <div class="col-md-8">
                <div class="mb-24">
                    <h4 class="fw-semibold text-primary-light mb-3">
                        {{ $serviceCategory->name }}
                    </h4>
                    
                    @if($serviceCategory->description)
                        <p class="text-secondary-light mb-3">{{ $serviceCategory->description }}</p>
                    @endif

                    <div class="d-flex align-items-center gap-4 mb-3">
                        <span class="badge {{ $serviceCategory->is_active ? 'bg-success' : 'bg-danger' }} text-white">
                            {{ $serviceCategory->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        
                        <span class="badge bg-info text-white">
                            Sort Order: {{ $serviceCategory->sort_order }}
                        </span>
                    </div>
                </div>

                <div class="mb-24">
                    <h5 class="fw-semibold text-primary-light mb-3">Services in this Category</h5>
                    
                    @if($serviceCategory->services->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($serviceCategory->services as $service)
                                    <tr>
                                        <td>
                                            <span class="fw-medium">{{ $service->name }}</span>
                                        </td>
                                        <td>
                                            <span class="badge {{ $service->is_active ? 'bg-success' : 'bg-danger' }} text-white">
                                                {{ $service->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('services.show', $service) }}" class="btn btn-sm btn-outline-primary">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <iconify-icon icon="mdi:information" class="me-2"></iconify-icon>
                            No services found in this category.
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-md-4">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6 class="fw-semibold text-primary-light mb-3">Category Statistics</h6>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Total Services:</span>
                                <span class="fw-medium">{{ $serviceCategory->services->count() }}</span>
                            </div>
                        </div>
                        
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Active Services:</span>
                                <span class="fw-medium">{{ $serviceCategory->services->where('is_active', true)->count() }}</span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Created:</span>
                                <span class="fw-medium">{{ $serviceCategory->created_at->format('M d, Y') }}</span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Updated:</span>
                                <span class="fw-medium">{{ $serviceCategory->updated_at->format('M d, Y') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
