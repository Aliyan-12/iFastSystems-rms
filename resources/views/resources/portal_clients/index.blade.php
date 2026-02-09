@extends('layout.layout')

@php
    $title = 'Clients';
@endphp

@section('content')
<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <h5 class="mb-0">Clients</h5>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#importClientModal">
                <iconify-icon icon="lucide:upload" class="icon text-xl line-height-1"></iconify-icon>
                Bulk Import
            </button>
            <button type="button" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addClientModal">
                <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                Add New Client
            </button>
        </div>
    </div>
    
    <div class="card-body p-24">
        @if(session('success'))
            <div class="alert alert-success radius-8">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger radius-8">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table bordered-table sm-table mb-0">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Projects</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clients as $client)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                @if($client->profile_image)
                                    <img src="{{ asset('storage/'.$client->profile_image) }}" class="w-40-px h-40-px rounded-circle object-fit-cover" alt="">
                                @else
                                    <div class="w-40-px h-40-px rounded-circle bg-info-50 text-info-600 d-flex justify-content-center align-items-center fw-bold">
                                        {{ strtoupper(substr($client->name, 0, 2)) }}
                                    </div>
                                @endif
                                <div>
                                    <h6 class="text-md mb-0 fw-medium">{{ $client->name }}</h6>
                                    <span class="text-sm text-secondary-light">{{ $client->email }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-info">{{ $client->projects_count }}</span>
                        </td>
                        <td>
                            @if($client->is_active)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-danger">Inactive</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editClientModal{{ $client->id }}">
                                    <iconify-icon icon="lucide:edit" class="icon text-lg"></iconify-icon>
                                </button>
                                
                                <form action="{{ route('portal-clients.destroy', $client) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this client?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">
                                        <iconify-icon icon="lucide:trash-2" class="icon text-lg"></iconify-icon>
                                    </button>
                                </form>
                            </div>

                            <!-- Edit Modal -->
                            <div class="modal fade" id="editClientModal{{ $client->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Client</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form action="{{ route('portal-clients.update', $client) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-body text-start">
                                                <div class="d-flex align-items-center justify-content-center mb-3">
                                                    @if($client->profile_image)
                                                        <img src="{{ asset('storage/'.$client->profile_image) }}" class="w-80-px h-80-px rounded-circle object-fit-cover" alt="">
                                                    @else
                                                        <div class="w-80-px h-80-px rounded-circle bg-info-50 text-info-600 d-flex justify-content-center align-items-center text-2xl fw-bold">
                                                            {{ strtoupper(substr($client->name, 0, 2)) }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Profile Image</label>
                                                    <input type="file" name="profile_image" class="form-control" accept="image/*">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Name</label>
                                                    <input type="text" name="name" class="form-control" value="{{ $client->name }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Email</label>
                                                    <input type="email" name="email" class="form-control" value="{{ $client->email }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Password (Leave blank to keep current)</label>
                                                    <input type="password" name="password" class="form-control" minlength="8">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Bio / Details</label>
                                                    <textarea name="profile" class="form-control" rows="3">{{ $client->profile }}</textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <button type="submit" class="btn btn-primary">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center">No clients found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $clients->links() }}
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addClientModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Client</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('portal-clients.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Profile Image</label>
                        <input type="file" name="profile_image" class="form-control" accept="image/*">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required minlength="8">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Bio / Details</label>
                        <textarea name="profile" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create Client</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Import Modal -->
<div class="modal fade" id="importClientModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Import Clients</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('portal-clients.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Choose File (CSV, Excel)</label>
                        <input type="file" name="file" class="form-control" accept=".csv, .xlsx, .xls" required>
                    </div>
                    <div class="mb-3">
                         <p class="text-sm text-secondary-light">Expected Columns: <code>name</code>, <code>email</code>, <code>profile</code> (optional)</p>
                         <p class="text-sm text-secondary-light mb-0">Default password will be set to: <code>12345678</code></p>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="sendCredentials" name="send_credentials" value="1">
                        <label class="form-check-label" for="sendCredentials">Send credentials via email</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Import Clients</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
