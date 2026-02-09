@extends('layout.layout')

@php
$title = 'Edit Customer';
$subTitle = 'Update customer information';
@endphp

@section('content')
<div class="card h-100 p-0 radius-12">
    <div class="card-header p-24">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0">Edit Customer</h5>
                <p class="text-muted mb-0">Update customer information</p>
            </div>
            <a href="{{ route('clients.index') }}" class="btn btn-outline-secondary">
                <iconify-icon icon="lucide:arrow-left" class="me-2"></iconify-icon>
                Back to Customers List
            </a>
        </div>
    </div>

    <div class="card-body p-24">
        @if($errors->any())
        <div class="alert alert-danger radius-8">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form method="POST" action="{{ route('clients.update', $client) }}" autocomplete="off">
            @csrf
            @method('PUT')

            <div class="row">
                {{-- Basic Information --}}
                <div class="col-12 mb-4">
                    <h6 class="mb-3">👤 Basic Information</h6>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $client->name) }}"
                        class="form-control radius-8 @error('name') is-invalid @enderror" placeholder="Enter full name"
                        required>
                    @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $client->email) }}"
                        class="form-control radius-8 @error('email') is-invalid @enderror"
                        placeholder="Enter email address" required>
                    @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Password <small class="text-muted">(Leave blank to keep current password)</small></label>
                    <input type="password" name="password"
                        class="form-control radius-8 @error('password') is-invalid @enderror"
                        placeholder="Enter new password">
                    @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control radius-8"
                        placeholder="Confirm new password">
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                <a href="{{ route('clients.index') }}" class="btn btn-outline-secondary">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <iconify-icon icon="lucide:save" class="me-2"></iconify-icon>
                    Update Customer
                </button>
            </div>
        </form>
    </div>
</div>
@endsection



