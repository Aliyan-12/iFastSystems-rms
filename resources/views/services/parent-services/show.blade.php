@extends('layout.layout')

@php
$title = 'Parent Service Details';
$subTitle = 'Parent Service Details';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24">
        <div class="d-flex align-items-center justify-content-between">
            <h5 class="fw-semibold text-primary-light mb-0"> Service Details</h5>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('parent-services.edit', $parentService) }}" class="btn btn-outline-primary btn-sm">
                    <iconify-icon icon="lucide:edit" class="icon text-xl line-height-1"></iconify-icon>
                    Edit
                </a>
                <a href="{{ route('parent-services.index') }}" class="btn btn-outline-secondary btn-sm">
                    <iconify-icon icon="mdi:arrow-left" class="icon text-xl line-height-1"></iconify-icon>
                    Back to  Services
                </a>
            </div>
        </div>
    </div>

    <div class="card-body p-24">
        <div class="row">
            <div class="col-md-8">
                <div class="mb-4">
                    <h4 class="fw-semibold text-primary-light mb-2">{{ $parentService->name }}</h4>
                    @if($parentService->category)
                        <span class="badge bg-primary text-white mb-3">{{ $parentService->category->name }}</span>
                    @endif
                    <div class="mt-2">
                        <span class="badge {{ $parentService->is_active ? 'bg-success' : 'bg-danger' }} text-white">
                            {{ $parentService->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>

                @if($parentService->description)
                <div class="mb-4">
                    <h6 class="fw-semibold text-primary-light mb-2">Description</h6>
                    <p class="text-secondary-light">{{ $parentService->description }}</p>
                </div>
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="fw-semibold text-primary-light mb-2">Statistics</h6>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Total Services:</span>
                                        <span class="fw-medium">{{ $parentService->services->count() }}</span>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Active Services:</span>
                                        <span class="fw-medium">{{ $parentService->services->where('is_active', true)->count() }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($parentService->services->count() > 0)
        <div class="mt-4">
            <h5 class="fw-semibold text-primary-light mb-3">Child Services</h5>
            
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Status</th>
                            <th>Equipment</th>
                            <th>Planned Hours</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($parentService->services as $service)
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
                                <span class="text-muted">{{ $service->equipment->name ?? '-' }}</span>
                            </td>
                            <td>
                                <span class="text-muted">{{ $service->planned_hours ?? 0 }} hrs</span>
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
        </div>
        @else
        <div class="alert alert-info">
            <iconify-icon icon="mdi:information" class="icon text-xl line-height-1 me-2"></iconify-icon>
            No child services found for this  service.
        </div>
        @endif
    </div>
</div>

@endsection
