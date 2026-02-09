@extends('layout.layout')

@php
$title = 'Resource Managers';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <h5 class="mb-0 fw-bold">Resource Managers</h5>
        <div class="d-flex align-items-center gap-2">
            <form class="navbar-search" method="GET" action="{{ route('resource-managers.index') }}">
                <input type="text" class="bg-base h-40-px w-auto" name="search" value="{{ request('search') }}"
                    placeholder="Search Resource Manager">
                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
            </form>
            <a href="{{ route('resource-managers.create') }}" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                Add Resource Manager
            </a>
        </div>
    </div>

    <div class="card-body p-24">
        @if(session('success'))
            <div class="alert alert-success radius-8">{{ session('success') }}</div>
        @endif

        @if($resourceManagers->count() > 0)
            <div class="table-responsive scroll-sm">
                <table class="table bordered-table sm-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">S.L</th>
                            <th scope="col">Name / Email</th>
                            <th scope="col">Managed Resources</th>
                            <th scope="col">Managed Teams</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($resourceManagers as $index => $rm)
                            <tr>
                                <td>{{ $resourceManagers->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-16">
                                        @if($rm->profile_image)
                                            <img src="{{ asset('storage/'.$rm->profile_image) }}" alt="Avatar" style="width:44px;height:44px;border-radius:50%;object-fit:cover;">
                                        @else
                                            <div style="width:44px;height:44px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;font-weight:700;">
                                                {{ $rm->initials }}
                                            </div>
                                        @endif 
                                        <div class="flex-grow-1">
                                            <span class="text-md mb-0 fw-medium text-secondary-light d-block">{{ $rm->name }}</span>
                                            <span class="text-sm text-secondary-light">{{ $rm->email }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ $rm->managedResources->count() }} Resources</span>
                                </td>
                                <td>
                                    <span class="badge bg-primary">{{ $rm->managedTeams->count() }} Teams</span>
                                </td>
                                <td class="text-center">
                                    @if($rm->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                        <a href="{{ route('staff.show', $rm) }}" 
                                           class="bg-info-focus text-info-600 bg-hover-info-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                           title="View">
                                            <iconify-icon icon="lucide:eye" class="menu-icon"></iconify-icon>
                                        </a>
                                        <a href="{{ route('staff.edit', $rm) }}" 
                                           class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                           title="Edit">
                                            <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $resourceManagers->links() }}
            </div>
        @else
            <div class="text-center py-5">
                <iconify-icon icon="mdi:account-off-outline" style="font-size: 48px; color: #ccc;"></iconify-icon>
                <p class="text-muted mt-3">No Resource Managers found.</p>
                <a href="{{ route('resource-managers.create') }}" class="btn btn-primary mt-2">
                    <iconify-icon icon="ic:baseline-plus" class="me-2"></iconify-icon>
                    Add First Resource Manager
                </a>
            </div>
        @endif
    </div>
</div>

@endsection
