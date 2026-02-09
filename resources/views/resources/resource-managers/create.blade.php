@extends('layout.layout')

@php
$title = 'Add Resource Manager';
$subTitle = 'Create new Resource Manager';
@endphp

@section('content')
<div class="card h-100 p-0 radius-12">
    <div class="card-header p-24">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0">Add New Resource Manager</h5>
                <p class="text-muted mb-0">Create a new Resource Manager for your organization</p>
            </div>
            <a href="{{ route('resource-managers.index') }}" class="btn btn-outline-secondary">
                <iconify-icon icon="lucide:arrow-left" class="me-2"></iconify-icon>
                Back to Resource Managers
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

        <form method="POST" action="{{ route('resource-managers.store') }}" enctype="multipart/form-data" autocomplete="off">
            @csrf

            <div class="row">
                {{-- Basic Information --}}
                <div class="col-12 mb-4">
                    <h6 class="mb-3">👤 Basic Information</h6>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}"
                        class="form-control radius-8 @error('name') is-invalid @enderror" placeholder="Enter full name"
                        required>
                    @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}"
                        class="form-control radius-8 @error('email') is-invalid @enderror"
                        placeholder="Enter email address" required>
                    @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="password" id="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Enter password (min 8 characters)" required style="border-radius: 8px 0 0 8px;">
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword" style="border-left: 0; border-radius: 0 8px 8px 0;">
                            <iconify-icon icon="mdi:eye-off" id="passwordIcon"></iconify-icon>
                        </button>
                    </div>
                    @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control"
                            placeholder="Confirm password" required style="border-radius: 8px 0 0 8px;">
                        <button class="btn btn-outline-secondary" type="button" id="togglePasswordConfirmation" style="border-left: 0; border-radius: 0 8px 8px 0;">
                            <iconify-icon icon="mdi:eye-off" id="passwordConfirmationIcon"></iconify-icon>
                        </button>
                    </div>
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">
                        Per Hour Rate <span class="text-danger">*</span> ({{ \App\Helpers\CurrencyHelper::symbol() ?? '$' }})
                    </label>
                    <input type="number" name="per_hour_rate" value="{{ old('per_hour_rate') }}" 
                        class="form-control radius-8 @error('per_hour_rate') is-invalid @enderror" 
                        placeholder="Per Hour Rate" required step="0.01">
                    @error('per_hour_rate')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Location Information --}}
                <div class="col-12 mb-4 mt-4">
                    <h6 class="mb-3">📍 Location Information</h6>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Country</label>
                    <select name="country_id" id="country_id" class="form-control radius-8">
                        <option value="">Select Country</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}" {{ old('country_id') == $country->id ? 'selected' : '' }}>
                                {{ $country->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">City</label>
                    <select name="city_id" id="city_id" class="form-control radius-8" disabled>
                        <option value="">Select City</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" value="{{ old('address') }}"
                        class="form-control radius-8" placeholder="Enter address">
                </div>

                {{-- Profile Image --}}
                <div class="col-12 mb-4 mt-4">
                    <h6 class="mb-3">🖼️ Profile Image</h6>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Profile Picture</label>
                    <input type="file" name="profile_image" accept="image/*"
                        class="form-control radius-8 @error('profile_image') is-invalid @enderror">
                    <small class="text-muted">Max size: 2MB. Allowed formats: JPEG, PNG, JPG, GIF</small>
                    @error('profile_image')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                <a href="{{ route('resource-managers.index') }}" class="btn btn-outline-secondary">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <iconify-icon icon="ic:baseline-plus" class="me-2"></iconify-icon>
                    Create Resource Manager
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Password toggle
    document.getElementById('togglePassword').addEventListener('click', function() {
        const passwordInput = document.getElementById('password');
        const icon = document.getElementById('passwordIcon');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.setAttribute('icon', 'mdi:eye');
        } else {
            passwordInput.type = 'password';
            icon.setAttribute('icon', 'mdi:eye-off');
        }
    });

    document.getElementById('togglePasswordConfirmation').addEventListener('click', function() {
        const passwordInput = document.getElementById('password_confirmation');
        const icon = document.getElementById('passwordConfirmationIcon');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.setAttribute('icon', 'mdi:eye');
        } else {
            passwordInput.type = 'password';
            icon.setAttribute('icon', 'mdi:eye-off');
        }
    });

    // Country-City dependency
    document.getElementById('country_id').addEventListener('change', function() {
        const countryId = this.value;
        const citySelect = document.getElementById('city_id');
        
        citySelect.innerHTML = '<option value="">Loading cities...</option>';
        citySelect.disabled = true;
        
        if (countryId) {
            fetch(`/dashboard/location-management/cities/country/${countryId}`)
                .then(response => response.json())
                .then(data => {
                    citySelect.innerHTML = '<option value="">Select City</option>';
                    if (data.success && data.cities && Array.isArray(data.cities)) {
                        data.cities.forEach(city => {
                            citySelect.innerHTML += `<option value="${city.id}">${city.name}</option>`;
                        });
                    }
                    citySelect.disabled = false;
                })
                .catch(error => {
                    console.error('Error:', error);
                    citySelect.innerHTML = '<option value="">Error loading cities</option>';
                    citySelect.disabled = false;
                });
        } else {
            citySelect.innerHTML = '<option value="">Select City</option>';
            citySelect.disabled = true;
        }
    });
</script>
@endpush

@endsection
