@extends('layout.layout')

@php
    $title    = 'Customers';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-3">
            <form class="navbar-search" method="GET" action="{{ route('clients.index') }}">
                <input name="search" type="text" class="bg-base h-40-px w-auto" placeholder="Search customers" value="{{ request('search') }}">
                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
            </form>
            <a href="{{ route('clients.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                <span>Clear Filter</span>
            </a>
        </div>

        <a href="{{ route('clients.create') }}" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
            <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
            Add New Customer
        </a>
    </div>

    <div class="card-body p-24">
        @if(session('success'))
            <div class="alert alert-success radius-8">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger radius-8">{{ session('error') }}</div>
        @endif

        @if($clients->count() > 0)
            <div class="table-responsive scroll-sm">
                <table id="clientsTable" class="table bordered-table sm-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">S.L</th>
                            <th scope="col">Name / Email</th>
                            <th scope="col" class="text-center">Projects</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($clients as $index => $client)
                            <tr>
                                <td>{{ $clients->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-16">
                                        @if($client->profile_image)
                                            <img src="{{ asset('storage/'.$client->profile_image) }}" alt="Avatar" style="width:44px;height:44px;border-radius:50%;object-fit:cover;">
                                        @else
                                            <div style="width:44px;height:44px;border-radius:50%;background:#e2e8f0;display:flex;align-items:center;justify-content:center;font-weight:700;">
                                                {{ $client->initials }}
                                            </div>
                                        @endif
                                        <div class="flex-grow-1">
                                            <span class="text-md mb-0 fw-medium text-secondary-light d-block">{{ $client->name }}</span>
                                            <span class="text-sm text-secondary-light">{{ $client->email }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-info">{{ $client->projects->count() }} Project(s)</span>
                                </td>
                                <td class="text-center">
                                    @if($client->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                        <a href="{{ route('clients.assign-projects', $client) }}" 
                                           class="bg-primary-focus text-primary-600 bg-hover-primary-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                           title="Assign Projects">
                                            <iconify-icon icon="mdi:folder-multiple-outline" class="menu-icon"></iconify-icon>
                                        </a>
                                        <a href="{{ route('clients.edit', $client) }}" 
                                           class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                           title="Edit">
                                            <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                        </a>
                                        <form action="{{ route('clients.destroy', $client) }}" method="POST" class="d-inline" 
                                              onsubmit="return confirm('Are you sure you want to delete this client?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle border-0"
                                                    title="Delete">
                                                <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-24">
                {{ $clients->links() }}
            </div>
        @else
            <div class="text-center py-48">
                <iconify-icon icon="mdi:account-off-outline" class="text-secondary-light" style="font-size: 64px;"></iconify-icon>
                <p class="text-secondary-light mt-16 mb-0">No customers found</p>
                <a href="{{ route('clients.create') }}" class="btn btn-primary mt-16">
                    <iconify-icon icon="ic:baseline-plus" class="me-2"></iconify-icon>
                    Add Your First Customer
                </a>
            </div>
        @endif
    </div>
</div>

@endsection

