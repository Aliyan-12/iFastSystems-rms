@extends('layout.layout')

@php
$title = 'Add Staff Member';
$subTitle = 'Create new staff member';
@endphp

@section('content')
<div class="card h-100 p-0 radius-12">
    <div class="card-header p-24">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0">Add New Staff Member</h5>
                <p class="text-muted mb-0">Create a new staff member for your organization</p>
            </div>
            <a href="{{ route('staff.index') }}" class="btn btn-outline-secondary">
                <iconify-icon icon="lucide:arrow-left" class="me-2"></iconify-icon>
                Back to Staff List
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

        <form method="POST" action="{{ route('staff.store') }}" enctype="multipart/form-data" autocomplete="off">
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
                            placeholder="Enter password" required style="border-radius: 8px 0 0 8px;">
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
                        Per Hour Rate  <span class="text-danger">*</span> ({{ \App\Helpers\CurrencyHelper::symbol() }})

                    </label>
                    <input type="number" name="per_hour_rate" value="{{ old('per_hour_rate') }}" class="form-control radius-8" placeholder="Per Hour Rate" required>
                </div>
                {{-- Location Information --}}
                <div class="col-12 mb-4 mt-4">
                    <h6 class="mb-3">📍 Location Information</h6>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Country</label>
                    <select name="country_id" id="country_id" 
                        class="form-select radius-8 @error('country_id') is-invalid @enderror">
                        <option value="">Loading countries...</option>
                    </select>
                    @error('country_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">City</label>
                    <select name="city_id" id="city_id" 
                        class="form-select radius-8 @error('city_id') is-invalid @enderror">
                        <option value="">Select City</option>
                        @if(old('city_id'))
                            @php
                                $selectedCity = \App\Models\City::find(old('city_id'));
                            @endphp
                            @if($selectedCity)
                                <option value="{{ $selectedCity->id }}" selected>{{ $selectedCity->name }}</option>
                            @endif
                        @endif
                    </select>
                    @error('city_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="role" class="form-select radius-8 @error('role') is-invalid @enderror" required>
                        <option value="">Select Role</option>

                        @php
                        $user = auth()->user();
                        if ($user->hasRole('RM Head')) {
                            // RM Head: Only show 'admin' role
                            $filteredRoles = collect($roles)->filter(fn($role) => $role === 'admin')->values()->all();
                        } elseif ($user->hasRole('Project Manager Head')) {
                            // Project Manager Head: Only show 'Project Manager' role
                            $filteredRoles = collect($roles)->filter(fn($role) => $role === 'Project Manager')->values()->all();
                        } elseif ($user->type === 'partner') {
                            // Partner: Reject Project Manager, client, admin
                            $filteredRoles = collect($roles)->reject(fn($role) => in_array($role, ['Project Manager','client','admin']))->values()->all();
                        } else {
                            // Others: Filter out admin and client
                            $filteredRoles = collect($roles)->filter(fn($role) => !in_array($role, ['admin', 'client']))->values()->all();
                        }
                        @endphp

                        @foreach($filteredRoles as $role)
                        <option value="{{ $role }}" {{ old('role') == $role ? 'selected' : '' }}>
                            {{ $role }}
                        </option>
                        @endforeach

                    </select>
                    @error('role')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" rows="3"
                        class="form-control radius-8 @error('address') is-invalid @enderror"
                        placeholder="Enter full address">{{ old('address') }}</textarea>
                    @error('address')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Profile Image --}}
                <div class="col-12 mb-4 mt-4">
                    <h6 class="mb-3">🖼️ Profile Image</h6>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Profile Image</label>
                    <input type="file" name="profile_image" accept="image/*"
                        class="form-control radius-8 @error('profile_image') is-invalid @enderror"
                        onchange="previewImage(this, 'profile_preview')">
                    <small class="form-text text-muted">Accepted formats: JPEG, PNG, JPG, GIF. Max size: 2MB</small>
                    @error('profile_image')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3 d-flex align-items-end">
                    <div class="text-center">
                        <img id="profile_preview" src="{{ asset('assets/images/avatar.png') }}" alt="Profile Preview"
                            class="rounded-circle"
                            style="height: 80px; width: 80px; object-fit: cover; border: 2px solid #e9ecef;">
                        <p class="text-muted mt-2 mb-0">Profile Preview</p>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center justify-content-end gap-3 mt-4">
                <a href="{{ route('staff.index') }}" class="btn btn-outline-secondary">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <iconify-icon icon="lucide:save" class="me-2"></iconify-icon>
                    Create Staff Member
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Get app URL from environment
const APP_URL = @json(config('app.url'));

function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    const file = input.files[0];

    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
        };
        reader.readAsDataURL(file);
    } else {
        preview.src = "{{ asset('assets/images/avatar.png') }}";
    }
}

// Dynamic country and city loading
document.addEventListener('DOMContentLoaded', function() {
    const countrySelect = document.getElementById('country_id');
    const citySelect = document.getElementById('city_id');
    const oldCountryId = {{ old('country_id') ?: 'null' }};

    // Load countries on page load
    if (countrySelect) {
        countrySelect.disabled = true;
        countrySelect.innerHTML = '<option value="">Loading countries...</option>';
        
        fetch(`${APP_URL}/dashboard/location-management/api/countries`)
            .then(response => response.json())
            .then(data => {
                countrySelect.innerHTML = '<option value="">Select Country</option>';
                
                if (data.success && data.countries.length > 0) {
                    data.countries.forEach(country => {
                        const option = document.createElement('option');
                        option.value = country.id;
                        option.textContent = country.name;
                        
                        // Select old value if exists
                        if (oldCountryId && country.id == oldCountryId) {
                            option.selected = true;
                        }
                        
                        countrySelect.appendChild(option);
                    });
                } else {
                    countrySelect.innerHTML = '<option value="">No countries available</option>';
                }
                
                countrySelect.disabled = false;
                
                // If old country is selected, load its cities
                if (oldCountryId) {
                    loadCitiesForCountry(oldCountryId);
                }
            })
            .catch(error => {
                console.error('Error loading countries:', error);
                countrySelect.innerHTML = '<option value="">Error loading countries</option>';
                countrySelect.disabled = false;
            });
    }

    // Function to load cities for a country
    function loadCitiesForCountry(countryId) {
        if (!countryId) {
            citySelect.innerHTML = '<option value="">Select City</option>';
            citySelect.disabled = true;
            return;
        }
        
        // Show loading state
        citySelect.disabled = true;
        citySelect.innerHTML = '<option value="">Loading cities...</option>';
        
        // Fetch cities for selected country
        fetch(`${APP_URL}/dashboard/location-management/api/cities/country/${countryId}`)
            .then(response => response.json())
            .then(data => {
                citySelect.innerHTML = '<option value="">Select City</option>';
                
                if (data.success && data.cities.length > 0) {
                    data.cities.forEach(city => {
                        const option = document.createElement('option');
                        option.value = city.id;
                        option.textContent = city.name;
                        citySelect.appendChild(option);
                    });
                } else {
                    citySelect.innerHTML = '<option value="">No cities available</option>';
                }
                
                citySelect.disabled = false;
            })
            .catch(error => {
                console.error('Error loading cities:', error);
                citySelect.innerHTML = '<option value="">Error loading cities</option>';
                citySelect.disabled = false;
            });
    }

    // Country dropdown change handler
    if (countrySelect) {
        countrySelect.addEventListener('change', function() {
            const countryId = this.value;
            loadCitiesForCountry(countryId);
        });
    }

    // Password visibility toggle
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const passwordIcon = document.getElementById('passwordIcon');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            if (type === 'text') {
                passwordIcon.setAttribute('icon', 'mdi:eye');
            } else {
                passwordIcon.setAttribute('icon', 'mdi:eye-off');
            }
        });
    }

    // Password confirmation visibility toggle
    const togglePasswordConfirmation = document.getElementById('togglePasswordConfirmation');
    const passwordConfirmationInput = document.getElementById('password_confirmation');
    const passwordConfirmationIcon = document.getElementById('passwordConfirmationIcon');

    if (togglePasswordConfirmation && passwordConfirmationInput) {
        togglePasswordConfirmation.addEventListener('click', function() {
            const type = passwordConfirmationInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordConfirmationInput.setAttribute('type', type);
            
            if (type === 'text') {
                passwordConfirmationIcon.setAttribute('icon', 'mdi:eye');
            } else {
                passwordConfirmationIcon.setAttribute('icon', 'mdi:eye-off');
            }
        });
    }
});
</script>
@endpush