@extends('layout.layout')

@php
    $title = 'User Profile';
    $subTitle = 'User Profile';

    $script = '<script>
       
        (function(){
            const form = document.getElementById("profileForm");
            const btnEdit   = document.getElementById("btnEditProfile");
            const btnSave   = document.getElementById("btnSaveProfile");
            const btnCancel = document.getElementById("btnCancelEdit");

            function setEditable(edit){
                form.querySelectorAll("input:not([type=file]), select, textarea").forEach(el => {
                    if(!el.hasAttribute("readonly") && !el.hasAttribute("disabled-role")){
                        el.disabled = !edit;
                    }
                });
                btnEdit.hidden   = edit;
                btnSave.hidden   = !edit;
                btnCancel.hidden = !edit;
                
                // Load cities when form becomes editable if country is selected
                if (edit) {
                    setTimeout(function() {
                        var countrySelect = document.getElementById("country_id");
                        if (countrySelect && countrySelect.value) {
                            // Try to call the function if available
                            try {
                                if (window.loadCitiesForCountry) {
                                    window.loadCitiesForCountry(countrySelect.value, true);
                                }
                            } catch(e) {
                                console.log("Cities loading function not ready yet");
                            }
                        }
                    }, 200);
                }
            }
            setEditable(false);

            btnEdit?.addEventListener("click", ()=> setEditable(true));
            btnCancel?.addEventListener("click", ()=>{
                form.reset();
                setEditable(false);
            });
        })();

        // ---------------- PASSWORD: simple client check + view toggle ----------------
        (function(){
            const form = document.getElementById("passwordForm");
            form?.addEventListener("submit", function(e){
                const n = form.querySelector("#new_password").value;
                const c = form.querySelector("#new_password_confirmation").value;
                if(n !== c){
                    e.preventDefault();
                    alert("New password and confirmation do not match.");
                }
            });

            // Show / hide password on eye button click
            document.addEventListener("click", function(e) {
                const btn = e.target.closest(".password-toggle-btn");
                if (!btn) return;

                const targetId = btn.getAttribute("data-target");
                const input = document.getElementById(targetId);
                if (!input) return;

                const icon = btn.querySelector("iconify-icon");
                if (input.type === "password") {
                    input.type = "text";
                    if (icon) icon.setAttribute("icon", "mdi:eye-outline");
                } else {
                    input.type = "password";
                    if (icon) icon.setAttribute("icon", "mdi:eye-off-outline");
                }
            });
        })();

        // ---------------- TIME SLOTS: enable/disable optional days ----------------
        (function(){
            function syncDay(day){
                const active = document.querySelector(`input[name="availability[${day}][status]"][value="active"]`)?.checked;
                const start  = document.querySelector(`#${day}_start`);
                const end    = document.querySelector(`#${day}_end`);
                [start,end].forEach(el => { if(el) el.disabled = !active; });
                const row = document.querySelector(`[data-row="${day}"]`);
                if(row){ row.style.opacity = active ? 1 : 0.7; }
            }

            document.querySelectorAll(".slot-status").forEach(r=>{
                r.addEventListener("change", ()=> syncDay(r.dataset.day));
            });

            ["monday","tuesday","wednesday","thursday","friday","saturday","sunday"].forEach(syncDay);
        })();

    </script>';
@endphp

@push('scripts')
@php
    $googleMapsApiKey = env('GOOGLE_MAPS_API_KEY', '');
@endphp
<script>
// Base URL from environment
const APP_URL = '{{ config('app.url') }}';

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
        preview.src = "{{ $user->profile_image_url ?? '' }}";
    }
}

// Dynamic city loading based on country selection
document.addEventListener('DOMContentLoaded', function() {
    const countrySelect = document.getElementById('country_id');
    const citySelect = document.getElementById('city_id');
    const currentCityId = {{ $currentCityId ?? 'null' }};

    // Function to load cities for a country (make it globally accessible)
    window.loadCitiesForCountry = function(countryId, preserveCurrentCity) {
        // Set default value if not provided
        if (typeof preserveCurrentCity === 'undefined') {
            preserveCurrentCity = false;
        }
        
        // Get elements dynamically to ensure they're always available
        const countrySelectEl = document.getElementById('country_id');
        const citySelectEl = document.getElementById('city_id');
        const currentCityIdValue = {{ $currentCityId ?? 'null' }};
        
        if (!countrySelectEl || !citySelectEl) {
            return;
        }
        
        if (!countryId) {
            citySelectEl.innerHTML = '<option value="">Select City</option>';
            citySelectEl.disabled = countrySelectEl.disabled;
            return;
        }
        
        // Show loading state
        const wasDisabled = citySelectEl.disabled;
        citySelectEl.disabled = true;
        citySelectEl.innerHTML = '<option value="">Loading cities...</option>';
        
        // Fetch cities for selected country
        fetch(`${APP_URL}/dashboard/location-management/cities/country/${countryId}`)
            .then(response => response.json())
            .then(data => {
                citySelectEl.innerHTML = '<option value="">Select City</option>';
                
                if (data.success && data.cities.length > 0) {
                    let currentCityFound = false;
                    
                    data.cities.forEach(city => {
                        const option = document.createElement('option');
                        option.value = city.id;
                        option.textContent = city.name;
                        
                        // Select current city if it matches and we want to preserve it
                        if (preserveCurrentCity && currentCityIdValue && city.id == currentCityIdValue) {
                            option.selected = true;
                            currentCityFound = true;
                        }
                        
                        citySelectEl.appendChild(option);
                    });
                    
                    // If current city was not found in the new country's cities, clear selection
                    if (preserveCurrentCity && currentCityIdValue && !currentCityFound) {
                        citySelectEl.value = '';
                    }
                } else {
                    citySelectEl.innerHTML = '<option value="">No cities available</option>';
                }
                
                // Re-enable city select (respect form edit state)
                citySelectEl.disabled = countrySelectEl.disabled || wasDisabled;
            })
            .catch(error => {
                console.error('Error loading cities:', error);
                citySelectEl.innerHTML = '<option value="">Error loading cities</option>';
                citySelectEl.disabled = countrySelectEl.disabled || wasDisabled;
            });
    };

    if (countrySelect && citySelect) {
        // Update cities when country changes
        countrySelect.addEventListener('change', function() {
            // Only proceed if the form is in edit mode (not disabled)
            if (this.disabled) {
                return;
            }
            
            const countryId = this.value;
            
            // Clear city selection when country changes
            citySelect.value = '';
            
            // Load cities for the selected country
            // Don't preserve current city when country changes (user selected a new country)
            if (window.loadCitiesForCountry) {
                window.loadCitiesForCountry(countryId, false);
            }
        });

        // Load cities for current country on page load (only if form is editable)
        if (countrySelect.value && !countrySelect.disabled) {
            // Load cities for the selected country and preserve current city selection
            window.loadCitiesForCountry(countrySelect.value, true);
        } else if (countrySelect.value && countrySelect.disabled) {
            // Form is in view mode, but ensure city dropdown shows correct cities
            // This will be handled when form becomes editable via setEditable function
        }
    }

    // Get Current Location functionality
    const getCurrentLocationBtn = document.getElementById('getCurrentLocationBtn');
    const latitudeInput = document.getElementById('latitudeInput');
    const longitudeInput = document.getElementById('longitudeInput');
    const addressInput = document.querySelector('input[name="address"]');
    // countrySelect and citySelect are already declared above, reuse them

    if (getCurrentLocationBtn && latitudeInput && longitudeInput) {
        getCurrentLocationBtn.addEventListener('click', function() {
            // Check if geolocation is supported
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }

            // Disable button and show loading
            const originalHTML = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<iconify-icon icon="mdi:loading"></iconify-icon>';

            // Get current position
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    // Update latitude and longitude inputs
                    latitudeInput.value = lat.toFixed(6);
                    longitudeInput.value = lng.toFixed(6);

                    // Reverse geocode to get address
                    reverseGeocode(lat, lng);

                    // Re-enable button
                    getCurrentLocationBtn.disabled = false;
                    getCurrentLocationBtn.innerHTML = originalHTML;
                },
                function(error) {
                    // Handle errors
                    let errorMessage = 'Unable to get your location. ';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage += 'Please allow location access in your browser settings.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage += 'Location information is unavailable.';
                            break;
                        case error.TIMEOUT:
                            errorMessage += 'Location request timed out.';
                            break;
                        default:
                            errorMessage += 'An unknown error occurred.';
                            break;
                    }
                    alert(errorMessage);

                    // Re-enable button
                    getCurrentLocationBtn.disabled = false;
                    getCurrentLocationBtn.innerHTML = originalHTML;
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        });
    }

    // Helper function to find and set city by name (case-insensitive)
    function setCityByName(citySelectEl, cityName) {
        if (!citySelectEl || !cityName) {
            return false;
        }
        
        // Try exact match first (case-insensitive)
        for (let i = 0; i < citySelectEl.options.length; i++) {
            if (citySelectEl.options[i].text.toLowerCase() === cityName.toLowerCase()) {
                citySelectEl.value = citySelectEl.options[i].value;
                return true;
            }
        }
        
        // Try partial match
        const cityNameLower = cityName.toLowerCase();
        for (let i = 0; i < citySelectEl.options.length; i++) {
            const optionText = citySelectEl.options[i].text.toLowerCase();
            if (optionText.includes(cityNameLower) || cityNameLower.includes(optionText)) {
                citySelectEl.value = citySelectEl.options[i].value;
                return true;
            }
        }
        
        return false;
    }

    // Reverse geocode function to get address from coordinates
    function reverseGeocode(lat, lng) {
        @if($googleMapsApiKey)
        // Use Google Maps Geocoding API if available
        if (typeof loadGoogleMapsAPI !== 'undefined') {
            loadGoogleMapsAPI().then(() => {
                if (typeof google !== 'undefined' && typeof google.maps !== 'undefined') {
                    const geocoder = new google.maps.Geocoder();
                    const latlng = { lat: lat, lng: lng };

                    geocoder.geocode({ location: latlng }, function(results, status) {
                        if (status === 'OK' && results[0]) {
                            updateAddressFromGeocode(results[0]);
                        } else {
                            console.error('Geocoding failed:', status);
                            useOpenStreetMapFallback(lat, lng);
                        }
                    });
                } else {
                    useOpenStreetMapFallback(lat, lng);
                }
            }).catch(() => {
                useOpenStreetMapFallback(lat, lng);
            });
        } else if (typeof google !== 'undefined' && typeof google.maps !== 'undefined') {
            // Google Maps already loaded
            const geocoder = new google.maps.Geocoder();
            const latlng = { lat: lat, lng: lng };

            geocoder.geocode({ location: latlng }, function(results, status) {
                if (status === 'OK' && results[0]) {
                    updateAddressFromGeocode(results[0]);
                } else {
                    console.error('Geocoding failed:', status);
                    useOpenStreetMapFallback(lat, lng);
                }
            });
        } else {
            useOpenStreetMapFallback(lat, lng);
        }
        @else
        // Use OpenStreetMap Nominatim API (free, no API key needed)
        useOpenStreetMapFallback(lat, lng);
        @endif
    }

    // Update address from Google Maps geocode result
    function updateAddressFromGeocode(result) {
        // Update address field
        if (addressInput) {
            addressInput.value = result.formatted_address;
        }

        // Extract country and city from address components
        const addressComponents = result.address_components;
        let countryName = '';
        let cityName = '';

        addressComponents.forEach(component => {
            const types = component.types;
            if (types.includes('country')) {
                countryName = component.long_name;
            }
            if (types.includes('locality')) {
                cityName = component.long_name;
            } else if (types.includes('administrative_area_level_1') && !cityName) {
                cityName = component.long_name;
            }
        });

        // Get current country and city values
        const countrySelectEl = document.getElementById('country_id');
        const citySelectEl = document.getElementById('city_id');
        
        if (!countrySelectEl || !citySelectEl) {
            return;
        }

        const currentCountryId = countrySelectEl.value;
        const currentCityValue = citySelectEl.value;

        // Update country dropdown if found and different
        if (countryName && !countrySelectEl.disabled) {
            let newCountryId = null;
            for (let i = 0; i < countrySelectEl.options.length; i++) {
                if (countrySelectEl.options[i].text === countryName) {
                    newCountryId = countrySelectEl.options[i].value;
                    break;
                }
            }
            
            if (newCountryId && newCountryId !== currentCountryId) {
                // Country is changing, load cities and then set city
                countrySelectEl.value = newCountryId;
                
                // Load cities and set city after loading
                if (window.loadCitiesForCountry && cityName) {
                    // Load cities without preserving current city (since country changed)
                    window.loadCitiesForCountry(newCountryId, false);
                    
                    // Set city after cities are loaded
                    setTimeout(function() {
                        setCityByName(citySelectEl, cityName);
                    }, 1500); // Wait for cities to load
                } else {
                    // Fallback: trigger change event
                    countrySelectEl.dispatchEvent(new Event('change'));
                    if (cityName) {
                        setTimeout(function() {
                            setCityByName(citySelectEl, cityName);
                        }, 1500);
                    }
                }
            } else if (newCountryId === currentCountryId && cityName) {
                // Country hasn't changed, just update city if it exists
                setTimeout(function() {
                    setCityByName(citySelectEl, cityName);
                }, 100);
            }
        } else if (!countryName && cityName && currentCityValue) {
            // No country change, just try to set city if it exists
            setTimeout(function() {
                setCityByName(citySelectEl, cityName);
            }, 100);
        }
    }

    // Fallback: Use OpenStreetMap Nominatim API
    function useOpenStreetMapFallback(lat, lng) {
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`)
            .then(response => response.json())
            .then(data => {
                if (data && data.address) {
                    // Build address string
                    const addressParts = [];
                    if (data.address.road) addressParts.push(data.address.road);
                    if (data.address.house_number) addressParts.push(data.address.house_number);
                    if (data.address.city || data.address.town || data.address.village) {
                        addressParts.push(data.address.city || data.address.town || data.address.village);
                    }
                    if (data.address.state) addressParts.push(data.address.state);
                    if (data.address.country) addressParts.push(data.address.country);
                    if (data.address.postcode) addressParts.push(data.address.postcode);

                    // Update address field
                    if (addressInput) {
                        addressInput.value = addressParts.join(', ');
                    }

                    // Get current country and city values
                    const countrySelectEl = document.getElementById('country_id');
                    const citySelectEl = document.getElementById('city_id');
                    
                    if (!countrySelectEl || !citySelectEl) {
                        return;
                    }

                    const currentCountryId = countrySelectEl.value;
                    const cityName = data.address.city || data.address.town || data.address.village;
                    const currentCityValue = citySelectEl.value;

                    // Update country dropdown if found and different
                    if (data.address.country && !countrySelectEl.disabled) {
                        let newCountryId = null;
                        for (let i = 0; i < countrySelectEl.options.length; i++) {
                            if (countrySelectEl.options[i].text === data.address.country) {
                                newCountryId = countrySelectEl.options[i].value;
                                break;
                            }
                        }
                        
                        if (newCountryId && newCountryId !== currentCountryId) {
                            // Country is changing, load cities and then set city
                            countrySelectEl.value = newCountryId;
                            
                            // Load cities and set city after loading
                            if (window.loadCitiesForCountry && cityName) {
                                // Load cities without preserving current city (since country changed)
                                window.loadCitiesForCountry(newCountryId, false);
                                
                                // Set city after cities are loaded
                                setTimeout(function() {
                                    setCityByName(citySelectEl, cityName);
                                }, 1500); // Wait for cities to load
                            } else {
                                // Fallback: trigger change event
                                countrySelectEl.dispatchEvent(new Event('change'));
                                if (cityName) {
                                    setTimeout(function() {
                                        setCityByName(citySelectEl, cityName);
                                    }, 1500);
                                }
                            }
                        } else if (newCountryId === currentCountryId && cityName) {
                            // Country hasn't changed, just update city if it exists
                            setTimeout(function() {
                                setCityByName(citySelectEl, cityName);
                            }, 100);
                        }
                    } else if (!data.address.country && cityName && currentCityValue) {
                        // No country change, just try to set city if it exists
                        setTimeout(function() {
                            setCityByName(citySelectEl, cityName);
                        }, 100);
                    }
                } else {
                    // Fallback: just show coordinates
                    if (addressInput) {
                        addressInput.value = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
                    }
                }
            })
            .catch(error => {
                console.error('Reverse geocoding failed:', error);
                // Fallback: just show coordinates
                if (addressInput) {
                    addressInput.value = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
                }
            });
    }
});
</script>

@if($googleMapsApiKey)
<!-- Google Maps API for Geocoding -->
<script>
    // Load Google Maps API dynamically
    function loadGoogleMapsAPI() {
        return new Promise((resolve, reject) => {
            if (typeof google !== 'undefined' && typeof google.maps !== 'undefined' && typeof google.maps.Geocoder !== 'undefined') {
                resolve();
                return;
            }

            const script = document.createElement('script');
            script.src = `https://maps.googleapis.com/maps/api/js?key={{ $googleMapsApiKey }}&libraries=places&loading=async`;
            script.async = true;
            script.defer = true;
            script.onload = () => resolve();
            script.onerror = () => reject(new Error('Failed to load Google Maps API'));
            document.head.appendChild(script);
        });
    }
</script>
@endif
@endpush

@section('content')

<div class="card h-100 p-0 radius-12">
    <div class="card-body p-24">

        {{-- Alerts --}}
        @if(session('success'))
            <div class="alert alert-success mb-16">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger mb-16">
                <ul class="mb-0">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Tabs --}}
        <ul class="nav bordered-tab border border-top-0 border-start-0 border-end-0 d-flex nav-pills mb-16 justify-content-center" id="user-tabs" role="tablist">
            <li class="nav-item flex-grow-1" role="presentation" style="flex:2;">
                <a class="nav-link px-20 py-12 d-flex align-items-center justify-content-center gap-2 w-100 text-md {{ $activeTab==='profile' ? 'active' : '' }}"
                   href="{{ route('profile.show', ['tab'=>'profile']) }}">
                    <iconify-icon icon="mdi:account-circle-outline" class="text-xl"></iconify-icon>
                    <span>Profile</span>
                </a>
            </li>
            <li class="nav-item flex-grow-1" role="presentation" style="flex:2;">
                <a class="nav-link px-20 py-12 d-flex align-items-center justify-content-center gap-2 w-100 text-md {{ $activeTab==='password' ? 'active' : '' }}"
                   href="{{ route('profile.show', ['tab'=>'password']) }}">
                    <iconify-icon icon="mdi:key-outline" class="text-xl"></iconify-icon>
                    <span>Password</span>
                </a>
            </li>

            {{-- Skills: staff & team only --}}
            @if(!empty($showSkills) && $showSkills)
            <li class="nav-item flex-grow-1" role="presentation" style="flex:2;">
                <a class="nav-link px-20 py-12 d-flex align-items-center justify-content-center gap-2 w-100 text-md {{ $activeTab==='skills' ? 'active' : '' }}"
                   href="{{ route('profile.show', ['tab'=>'skills']) }}">
                    <iconify-icon icon="mdi:school-outline" class="text-xl"></iconify-icon>
                    <span>Skills & Experience</span>
                </a>
            </li>
            @endif

            @if($showTimeSlots)
            <li class="nav-item flex-grow-1" role="presentation" style="flex:2;">
                <a class="nav-link px-20 py-12 d-flex align-items-center justify-content-center gap-2 w-100 text-md {{ $activeTab==='timeslots' ? 'active' : '' }}"
                   href="{{ route('profile.show', ['tab'=>'timeslots']) }}">
                    <iconify-icon icon="mdi:calendar-clock-outline" class="text-xl"></iconify-icon>
                    <span>Time Slots</span>
                </a>
            </li>
            @endif
        </ul>

        <div class="tab-content">
            {{-- =================== PROFILE =================== --}}
            <div class="tab-pane fade {{ $activeTab==='profile' ? 'show active' : '' }}" id="profileTab">
                <form id="profileForm" action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row justify-content-center">

                        {{-- Avatar --}}
                        <div class="col-md-5 mb-20 d-flex align-items-center gap-16">
                            @if($user->profile_image)
                                <img src="{{ asset('storage/'.$user->profile_image) }}" alt="Avatar" style="width:64px;height:64px;border-radius:50%;object-fit:cover;">
                            @else
                                <div class="w-40-px h-40-px d-flex align-items-center justify-content-center rounded-circle text-white"
                                     style="background: linear-gradient(135deg, #5FDEFF, #3BC8FF);">
                                    {{ Auth::user()->initials }}
                                </div>
                            @endif
                            <div class="d-flex flex-column gap-2">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-2">Profile Photo</label>
                                <input type="file" class="form-control radius-8" name="profile_image" accept="image/*">
                                @if($user->profile_image)
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" value="1" id="remove_profile_image" name="remove_profile_image">
                                        <label class="form-check-label text-sm text-danger" for="remove_profile_image">
                                            Remove current photo
                                        </label>
                                    </div>
                                @endif
                                <small class="text-muted text-xs">Leave empty to keep current photo, or tick "Remove" to delete it.</small>
                            </div>
                        </div>

                        {{-- Always for all roles --}}
                        <div class="col-md-5 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Username</label>
                            <input type="text" class="form-control radius-8" name="name" value="{{ old('name', $user->name) }}">
                        </div>

                        <div class="col-md-5 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Email</label>
                            <input type="email" class="form-control radius-8" name="email" value="{{ old('email', $user->email) }}">
                        </div>

                        {{-- Extra fields (staff/team, etc.) --}}
                        @if(!$isSuperAdmin)
                        <div class="col-md-5 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country</label>
                            <select name="country_id" id="country_id" 
                                class="form-select radius-8 @error('country_id') is-invalid @enderror">
                                <option value="">Select Country</option>
                                @foreach($countries as $country)
                                <option value="{{ $country->id }}" {{ old('country_id', $currentCountryId ?? '') == $country->id ? 'selected' : '' }}>
                                    {{ $country->name }}
                                </option>
                                @endforeach
                            </select>
                            @error('country_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">City</label>
                            <select name="city_id" id="city_id" 
                                class="form-select radius-8 @error('city_id') is-invalid @enderror">
                                <option value="">Select City</option>
                                @foreach($cities as $city)
                                <option value="{{ $city->id }}" {{ old('city_id', $currentCityId ?? '') == $city->id ? 'selected' : '' }}>
                                    {{ $city->name }}
                                </option>
                                @endforeach
                            </select>
                            @error('city_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Address</label>
                            <input type="text" class="form-control radius-8" name="address" value="{{ old('address', $user->address) }}">
                        </div>

                        {{-- Longitude and Latitude fields - only for team users --}}
                        @if($isTeam)
                        <div class="col-md-5 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Longitude</label>
                            <div class="d-flex gap-2">
                                <input type="number" step="any" id="longitudeInput" class="form-control radius-8 @error('longitude') is-invalid @enderror" 
                                    name="longitude" value="{{ old('longitude', $user->longitude) }}" 
                                    placeholder="e.g., -74.0059">
                                <button type="button" id="getCurrentLocationBtn" class="btn btn-primary radius-8" title="Get Current Location">
                                    <iconify-icon icon="mdi:crosshairs-gps"></iconify-icon>
                                </button>
                            </div>
                            @error('longitude')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Latitude</label>
                            <input type="number" step="any" id="latitudeInput" class="form-control radius-8 @error('latitude') is-invalid @enderror" 
                                name="latitude" value="{{ old('latitude', $user->latitude) }}" 
                                placeholder="e.g., 40.7128">
                            @error('latitude')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @endif
                        @endif

                        {{-- Role read-only --}}
                        <div class="col-md-5 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Role</label>
                            <input type="text" class="form-control radius-8" value="{{ $user->getRoleNames()->first() ?? '—' }}" disabled disabled-role>
                        </div>

                        {{-- 2FA Toggle for non-admins --}}
                        @if(!$user->hasRole('admin') && !$user->hasRole('super-admin'))
                        <div class="col-md-10 mb-20 mt-16">
                            <h6 class="text-md mb-16">Security Settings</h6>
                            <div class="form-check form-switch d-flex align-items-center gap-10">
                                <input class="form-check-input" type="checkbox" role="switch" name="two_factor_enabled" id="twoFactorEnabled" value="1" {{ old('two_factor_enabled', $user->two_factor_enabled) ? 'checked' : '' }}>
                                <label class="form-check-label fw-medium text-secondary-light" for="twoFactorEnabled">Enable 2-Step Verification (Email Code)</label>
                            </div>
                            <p class="text-sm text-secondary-light mt-8">When enabled, you will receive a secure code via email each time you log in to your account.</p>
                        </div>
                        @endif
                    </div>

                    <div class="d-flex align-items-center justify-content-center gap-10 mt-8">
                        <button type="button" id="btnEditProfile" class="btn btn-primary border border-primary-600 text-md px-40 py-12 radius-8">
                            Edit Profile
                        </button>
                        <button type="submit" id="btnSaveProfile" class="btn btn-primary border border-success-main text-md px-40 py-12 radius-8" hidden>
                            Save Changes
                        </button>
                        <button type="button" id="btnCancelEdit" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-12 radius-8" hidden>
                            Cancel
                        </button>
                    </div>
                </form>
            </div>

            {{-- =================== PASSWORD =================== --}}
            <div class="tab-pane fade {{ $activeTab==='password' ? 'show active' : '' }}" id="passwordTab">
                <form id="passwordForm" action="{{ route('profile.password') }}" method="POST" class="mt-8">
                    @csrf
                    <div class="row justify-content-center">
                        <div class="col-md-4 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Current Password</label>
                            <div class="position-relative">
                                <input type="password" class="form-control radius-8 password-input" id="current_password" name="current_password" placeholder="••••••••">
                                <button type="button" class="btn btn-sm btn-ghost-secondary position-absolute top-50 end-0 translate-middle-y me-2 password-toggle-btn" data-target="current_password" tabindex="-1">
                                    <iconify-icon icon="mdi:eye-off-outline" class="text-secondary-light"></iconify-icon>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">New Password</label>
                            <div class="position-relative">
                                <input type="password" class="form-control radius-8 password-input" id="new_password" name="new_password" placeholder="••••••••">
                                <button type="button" class="btn btn-sm btn-ghost-secondary position-absolute top-50 end-0 translate-middle-y me-2 password-toggle-btn" data-target="new_password" tabindex="-1">
                                    <iconify-icon icon="mdi:eye-off-outline" class="text-secondary-light"></iconify-icon>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Confirm New Password</label>
                            <div class="position-relative">
                                <input type="password" class="form-control radius-8 password-input" id="new_password_confirmation" name="new_password_confirmation" placeholder="••••••••">
                                <button type="button" class="btn btn-sm btn-ghost-secondary position-absolute top-50 end-0 translate-middle-y me-2 password-toggle-btn" data-target="new_password_confirmation" tabindex="-1">
                                    <iconify-icon icon="mdi:eye-off-outline" class="text-secondary-light"></iconify-icon>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-center gap-10">
                        <a href="{{ route('profile.show', ['tab'=>'password']) }}" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-12 radius-8">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-12 radius-8">
                            Update Password
                        </button>
                    </div>
                </form>
            </div>

         {{-- =================== SKILLS (staff & team only) =================== --}}
@if(!empty($showSkills) && $showSkills)
<div class="tab-pane fade {{ $activeTab==='skills' ? 'show active' : '' }}" id="skillsTab">
    <form id="skillsForm" action="{{ route('profile.skills.store') }}" method="POST" class="mt-8">
        @csrf

        <h5 class="fw-semibold text-primary-light mb-3">Skills & Experience</h5>
        <p class="text-secondary-light mb-4">Add your skills based on either services or equipment. Choose the type and then select the specific service/equipment with your experience level. All skills start as "Pending" and require approval. Experience levels can only be set when adding new skills - existing skills have read-only levels.</p>

        <div class="table-responsive">
            <table class="table bordered-table sm-table align-middle mb-0" id="skillsTable">
                <thead>
                <tr>
                    <th style="width: 12%">Type</th>
                    <th style="width: 18%">Category</th>
                    <th style="width: 18%">Parent/Sub-Category</th>
                    <th style="width: 18%">Service/Equipment</th>
                    <th style="width: 12%">Experience Level</th>
                    <th style="width: 12%">Status</th>
                    <th style="width: 10%" class="text-center">Action</th>
                </tr>
                </thead>
                <tbody id="skillsTbody"><!-- rows injected by JS --></tbody>
            </table>
        </div>

        {{-- Delete Confirmation Modal --}}
        <div class="modal fade" id="deleteSkillModal" tabindex="-1" aria-labelledby="deleteSkillModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteSkillModalLabel">
                            <iconify-icon icon="mdi:alert-circle-outline" class="text-danger me-2"></iconify-icon>
                            Confirm Skill Deletion
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">Are you sure you want to delete this skill?</p>
                        <div class="alert alert-warning mb-0">
                            <iconify-icon icon="mdi:information" class="me-2"></iconify-icon>
                            <strong>Warning:</strong> This action cannot be undone. The skill will be permanently removed from your profile.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <iconify-icon icon="mdi:cancel" class="me-1"></iconify-icon>
                            Cancel
                        </button>
                        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                            <iconify-icon icon="mdi:delete" class="me-1"></iconify-icon>
                            Yes, Delete Skill
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-10 mt-16">
            <div class="d-flex align-items-center gap-10">
                <button type="button" id="addServiceSkillBtn"
                        class="btn btn-primary text-sm btn-sm px-16 py-10 radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="mdi:plus" class="text-lg"></iconify-icon>
                    Add Service Skill
                </button>
                <button type="button" id="addEquipmentSkillBtn"
                        class="btn btn-success text-sm btn-sm px-16 py-10 radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="mdi:plus" class="text-lg"></iconify-icon>
                    Add Equipment Skill
                </button>
            </div>

            <div class="d-flex align-items-center gap-10">
                <a href="{{ route('profile.show', ['tab'=>'skills']) }}"
                   class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-12 radius-8">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-12 radius-8">
                    Save Skills
                </button>
            </div>
        </div>
    </form>

    @php
        // Service hierarchy data
        $serviceCategoriesPayload = collect($serviceCategories ?? [])->map(fn($c) => [
            'id'   => $c->id,
            'name' => $c->name,
        ])->values();

        $parentServicesPayload = collect($parentServices ?? [])->map(fn($p) => [
            'id'          => $p->id,
            'name'        => $p->name,
            'category_id' => $p->category_id,
        ])->values();

        $servicesPayload = collect($services ?? [])->map(fn($s) => [
            'id'                => $s->id,
            'name'              => $s->name,
            'category_id'       => $s->category_id,
            'parent_service_id' => $s->parent_service_id,
        ])->values();

        // Equipment hierarchy data
        $equipmentCategoriesPayload = collect($equipmentCategories ?? [])->map(fn($c) => [
            'id'   => $c->id,
            'name' => $c->name,
        ])->values();

        $equipmentsPayload = collect($equipments ?? [])->map(fn($e) => [
            'id'          => $e->id,
            'name'        => $e->name,
            'category_id' => $e->category_id,
        ])->values();

        // existing skills as plain array: id, skill_type, service_id, equipment_id, level, approval_status
        $existingSkillsPayload = collect($existingSkills ?? [])->map(fn($r) => [
            'id'               => $r['id']               ?? $r->id               ?? null,
            'skill_type'       => $r['skill_type']       ?? $r->skill_type       ?? 'service',
            'service_id'       => $r['service_id']       ?? $r->service_id       ?? null,
            'equipment_id'     => $r['equipment_id']     ?? $r->equipment_id     ?? null,
            'level'            => $r['level']            ?? $r->level            ?? null,
            'approval_status'  => $r['approval_status']  ?? $r->approval_status  ?? 'pending',
            'approved_at'      => $r['approved_at']      ?? $r->approved_at      ?? null,
            'rejection_reason' => $r['rejection_reason'] ?? $r->rejection_reason ?? null,
        ])->values();
    @endphp

    <script>
    (function () {
        // ---------- Data ----------
        const SERVICE_CATEGORIES = @json($serviceCategoriesPayload, JSON_UNESCAPED_UNICODE);
        const PARENT_SERVICES = @json($parentServicesPayload, JSON_UNESCAPED_UNICODE);
        const SERVICES = @json($servicesPayload, JSON_UNESCAPED_UNICODE);
        const EQUIPMENT_CATEGORIES = @json($equipmentCategoriesPayload, JSON_UNESCAPED_UNICODE);
        const EQUIPMENTS = @json($equipmentsPayload, JSON_UNESCAPED_UNICODE);
        const EXISTING = @json($existingSkillsPayload, JSON_UNESCAPED_UNICODE);
        const LEVELS = [
            { value: 'beginner',     label: 'Beginner' },
            { value: 'intermediate', label: 'Intermediate' },
            { value: 'advanced',     label: 'Advanced' },
        ];

        // URL templates for AJAX calls
        const PARENT_SERVICES_URL = @json(route('profile.skills.parent-services', ['categoryId' => '___ID___']));
        const SERVICES_URL = @json(route('profile.skills.services', ['parentServiceId' => '___ID___']));
        const EQUIPMENTS_URL = @json(route('profile.skills.equipments', ['categoryId' => '___ID___']));

        // ---------- DOM ----------
        const tbody = document.getElementById('skillsTbody');
        const addServiceBtn = document.getElementById('addServiceSkillBtn');
        const addEquipmentBtn = document.getElementById('addEquipmentSkillBtn');
        const skillsForm = document.getElementById('skillsForm');
        let rowIndex = 0;

        // ---------- CSRF Token ----------
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || 
                          document.querySelector('input[name="_token"]')?.value;

        // ---------- Helpers ----------
        function createOptions(list, placeholder = 'Select...') {
            const frag = document.createDocumentFragment();
            const ph = document.createElement('option');
            ph.value = '';
            ph.textContent = placeholder;
            frag.appendChild(ph);
            (list || []).forEach(i => {
                const op = document.createElement('option');
                op.value = i.id ?? i.value;
                op.textContent = i.name ?? i.label;
                frag.appendChild(op);
            });
            return frag;
        }

        async function fetchData(url) {
            try {
                const resp = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                });
                
                if (!resp.ok) {
                    if (resp.status === 403) {
                        throw new Error('You do not have permission to access this data.');
                    }
                    throw new Error(`Failed to load data: ${resp.status} ${resp.statusText}`);
                }
                
                const json = await resp.json();
                return Array.isArray(json.data) ? json.data : [];
            } catch (error) {
                console.error('Error fetching data:', error);
                throw error;
            }
        }

        async function populateSelect(selectEl, url, placeholder, selectedValue = '') {
            selectEl.innerHTML = '';
            const loading = document.createElement('option');
            loading.value = '';
            loading.textContent = 'Loading…';
            selectEl.appendChild(loading);
            selectEl.disabled = true;

            try {
                const list = await fetchData(url);
                selectEl.innerHTML = '';
                selectEl.appendChild(createOptions(list, placeholder));
                if (selectedValue) selectEl.value = String(selectedValue);
            } catch (error) {
                console.error('Error populating select:', error);
                selectEl.innerHTML = '';
                const err = document.createElement('option');
                err.value = '';
                err.textContent = `Error: ${error.message}`;
                selectEl.appendChild(err);
                // Show user-friendly error message
                showNotification('Error loading data. Please refresh the page and try again.', 'error');
            } finally {
                selectEl.disabled = false;
            }
        }

        function markRowDeleted(tr) {
            // Store reference to the row for deletion
            window.skillToDelete = tr;
            
            // Show confirmation modal
            const modal = new bootstrap.Modal(document.getElementById('deleteSkillModal'));
            modal.show();
        }

        async function confirmDeleteSkill() {
            const tr = window.skillToDelete;
            if (!tr) return;
            
            // Get skill ID for deletion
            const idInput = tr.querySelector('input[name*="[id]"]');
            const skillId = idInput ? idInput.value : null;
            
            if (!skillId) {
                // For new skills (not saved yet), just remove from UI
                tr.remove();
                showNotification('Skill removed successfully.', 'success');
            } else {
                // For existing skills, delete from database
                try {
                    const response = await fetch('{{ route("profile.skills.delete") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            skill_id: skillId
                        })
                    });
                    
                    if (response.ok) {
                        // Remove row from UI
                        tr.remove();
                        showNotification('Skill deleted successfully.', 'success');
                    } else {
                        const errorData = await response.json();
                        showNotification('Error deleting skill: ' + (errorData.message || 'Unknown error'), 'error');
                    }
                } catch (error) {
                    console.error('Error deleting skill:', error);
                    showNotification('Error deleting skill. Please try again.', 'error');
                }
            }
            
            // Hide modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('deleteSkillModal'));
            modal.hide();
            
            // Clear reference
            window.skillToDelete = null;
        }

        // ---------- Notification System ----------
        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px; max-width: 500px;';
            
            // Handle newlines in message
            const formattedMessage = message.replace(/\\n/g, '<br>');
            
            notification.innerHTML = `
                ${formattedMessage}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 7 seconds for errors, 5 seconds for others
            const timeout = type === 'error' ? 7000 : 5000;
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.classList.remove('show');
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.remove();
                        }
                    }, 150); // Wait for fade animation
                }
            }, timeout);
        }

        // ---------- Form Validation ----------
        function validateSkillsForm() {
            const rows = tbody.querySelectorAll('tr');
            const errors = [];
            
            rows.forEach((row, index) => {
                const deleteInput = row.querySelector('input[data-role="_delete"]');
                if (deleteInput && deleteInput.value === '1') return; // Skip deleted rows
                
                const skillType = row.querySelector('input[name*="[skill_type]"]')?.value;
                const idInput = row.querySelector('input[name*="[id]"]');
                const isExistingSkill = idInput && idInput.value && idInput.value !== '';
                
                const categorySelect = row.querySelector('select[name*="[category_id]"]');
                const serviceSelect = row.querySelector('select[name*="[service_id]"]');
                const equipmentSelect = row.querySelector('select[name*="[equipment_id]"]');
                const levelSelect = row.querySelector('select[name*="[level]"]');
                
                // Debug logging
                console.log(`Row ${index + 1}:`, {
                    skillType,
                    isExistingSkill,
                    categoryValue: categorySelect?.value,
                    serviceValue: serviceSelect?.value,
                    equipmentValue: equipmentSelect?.value,
                    levelValue: levelSelect?.value,
                    levelDisabled: levelSelect?.disabled
                });
                
                if (!categorySelect || !categorySelect.value) {
                    errors.push(`Row ${index + 1}: Please select a category.`);
                }
                
                // For new skills, validate service/equipment selection
                if (!isExistingSkill) {
                    if (skillType === 'service') {
                        if (!serviceSelect || !serviceSelect.value) {
                            errors.push(`Row ${index + 1}: Please select a service.`);
                        }
                    } else if (skillType === 'equipment') {
                        if (!equipmentSelect || !equipmentSelect.value) {
                            errors.push(`Row ${index + 1}: Please select an equipment.`);
                        }
                    }
                }
                
                // For new skills, validate level selection
                if (!isExistingSkill) {
                    if (!levelSelect || !levelSelect.value) {
                        errors.push(`Row ${index + 1}: Please select an experience level.`);
                    }
                } else {
                    // For existing skills, check if level select has a value (even if disabled)
                    if (levelSelect && !levelSelect.value) {
                        errors.push(`Row ${index + 1}: Experience level is missing for existing skill.`);
                    }
                }
            });
            
            return errors;
        }

        // ---------- Row builder ----------
        function addServiceSkillRow(prefill = {}) {
            const idx = rowIndex++;
            const tr = document.createElement('tr');

            // Hidden inputs
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = `skills[${idx}][id]`;
            if (prefill.id) idInput.value = String(prefill.id);

            const skillTypeInput = document.createElement('input');
            skillTypeInput.type = 'hidden';
            skillTypeInput.name = `skills[${idx}][skill_type]`;
            skillTypeInput.value = 'service';
            skillTypeInput.setAttribute('data-skill-type', 'service'); // For debugging
            skillTypeInput.setAttribute('required', 'required'); // Ensure it's required

            // Hidden equipment_id field (always null for service skills)
            const equipmentIdInput = document.createElement('input');
            equipmentIdInput.type = 'hidden';
            equipmentIdInput.name = `skills[${idx}][equipment_id]`;
            equipmentIdInput.value = '';
            equipmentIdInput.style.display = 'none'; // Hide it completely

            const delInput = document.createElement('input');
            delInput.type = 'hidden';
            delInput.name = `skills[${idx}][_delete]`;
            delInput.value = '0';
            delInput.setAttribute('data-role', '_delete');

            // Type column
            const tdType = document.createElement('td');
            tdType.innerHTML = '<span class="badge bg-primary">Service</span>';

            // Category column
            const tdCategory = document.createElement('td');
            const categorySelect = document.createElement('select');
            categorySelect.className = 'form-select radius-8';
            categorySelect.name = `skills[${idx}][category_id]`;
            categorySelect.appendChild(createOptions(SERVICE_CATEGORIES, 'Select category'));
            tdCategory.appendChild(categorySelect);

            // Parent Service column
            const tdParent = document.createElement('td');
            const parentSelect = document.createElement('select');
            parentSelect.className = 'form-select radius-8';
            parentSelect.name = `skills[${idx}][parent_service_id]`;
            parentSelect.appendChild(createOptions([], 'Select parent service'));
            tdParent.appendChild(parentSelect);

            // Service column
            const tdService = document.createElement('td');
            const serviceSelect = document.createElement('select');
            serviceSelect.className = 'form-select radius-8';
            serviceSelect.name = `skills[${idx}][service_id]`;
            serviceSelect.appendChild(createOptions([], 'Select service'));
            tdService.appendChild(serviceSelect);

            // Level column
            const tdLevel = document.createElement('td');
            const levelSelect = document.createElement('select');
            levelSelect.className = 'form-select radius-8';
            levelSelect.name = `skills[${idx}][level]`;
            levelSelect.appendChild(createOptions(LEVELS, 'Select level'));
            if (prefill.level) levelSelect.value = String(prefill.level);
            
            // Make level read-only for existing skills only
            if (prefill.id) {
                // Existing skill - make level read-only
                levelSelect.disabled = true;
                levelSelect.style.backgroundColor = '#f8f9fa';
                levelSelect.style.cursor = 'not-allowed';
            }
            // New skills - level remains editable
            
            tdLevel.appendChild(levelSelect);

            // Status column
            const tdStatus = document.createElement('td');
            const statusBadge = document.createElement('span');
            statusBadge.className = 'badge';
            if (prefill.approval_status === 'approved') {
                statusBadge.className += ' bg-success';
                statusBadge.textContent = 'Approved';
            } else if (prefill.approval_status === 'rejected') {
                statusBadge.className += ' bg-danger';
                statusBadge.textContent = 'Rejected';
            } else {
                statusBadge.className += ' bg-warning';
                statusBadge.textContent = 'Pending';
            }
            tdStatus.appendChild(statusBadge);

            // Action column
            const tdAction = document.createElement('td');
            tdAction.className = 'text-center';
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-36-px h-36-px d-inline-flex justify-content-center align-items-center rounded-circle';
            delBtn.innerHTML = '<iconify-icon icon="mdi:trash-can-outline"></iconify-icon>';
            delBtn.addEventListener('click', () => markRowDeleted(tr));
            tdAction.appendChild(delBtn);

            // Event listeners for cascading dropdowns
            categorySelect.addEventListener('change', () => {
                const categoryId = categorySelect.value;
                if (!categoryId) {
                    parentSelect.innerHTML = '';
                    parentSelect.appendChild(createOptions([], 'Select parent service'));
                    serviceSelect.innerHTML = '';
                    serviceSelect.appendChild(createOptions([], 'Select service'));
                    return;
                }
                const url = PARENT_SERVICES_URL.replace('___ID___', encodeURIComponent(categoryId));
                populateSelect(parentSelect, url, 'Select parent service').catch(error => {
                    console.error('Error loading parent services:', error);
                });
            });

            parentSelect.addEventListener('change', () => {
                const parentId = parentSelect.value;
                if (!parentId) {
                    serviceSelect.innerHTML = '';
                    serviceSelect.appendChild(createOptions([], 'Select service'));
                    return;
                }
                const url = SERVICES_URL.replace('___ID___', encodeURIComponent(parentId));
                populateSelect(serviceSelect, url, 'Select service').catch(error => {
                    console.error('Error loading services:', error);
                });
            });

            // Attach cells
            tr.appendChild(tdType);
            tr.appendChild(tdCategory);
            tr.appendChild(tdParent);
            tr.appendChild(tdService);
            tr.appendChild(tdLevel);
            tr.appendChild(tdStatus);
            tr.appendChild(tdAction);

            // Hidden inputs
            tr.appendChild(idInput);
            tr.appendChild(skillTypeInput);
            tr.appendChild(equipmentIdInput);
            tr.appendChild(delInput);

            tbody.appendChild(tr);

            // Prefill if editing existing skill
            if (prefill.service_id) {
                // For existing skills, show data as text instead of hiding fields
                // Find the service and its hierarchy
                const service = SERVICES.find(s => s.id == prefill.service_id);
                if (service) {
                    // Set category value and populate parent services
                    categorySelect.value = service.category_id;
                    categorySelect.disabled = true;
                    categorySelect.style.backgroundColor = '#f8f9fa';
                    categorySelect.style.cursor = 'not-allowed';
                    
                    // Populate parent services for this category
                    const parentServicesForCategory = PARENT_SERVICES.filter(p => p.category_id == service.category_id);
                    parentSelect.innerHTML = '';
                    parentSelect.appendChild(createOptions(parentServicesForCategory, 'Select parent service'));
                    
                    setTimeout(() => {
                        parentSelect.value = service.parent_service_id;
                        parentSelect.disabled = true;
                        parentSelect.style.backgroundColor = '#f8f9fa';
                        parentSelect.style.cursor = 'not-allowed';
                        
                        // Populate services for this parent service
                        const servicesForParent = SERVICES.filter(s => s.parent_service_id == service.parent_service_id);
                        serviceSelect.innerHTML = '';
                        serviceSelect.appendChild(createOptions(servicesForParent, 'Select service'));
                        
                        setTimeout(() => {
                            serviceSelect.value = prefill.service_id;
                            serviceSelect.disabled = true;
                            serviceSelect.style.backgroundColor = '#f8f9fa';
                            serviceSelect.style.cursor = 'not-allowed';
                        }, 100);
                    }, 100);
                }
            }
        }

        function addEquipmentSkillRow(prefill = {}) {
            const idx = rowIndex++;
            const tr = document.createElement('tr');

            // Hidden inputs
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = `skills[${idx}][id]`;
            if (prefill.id) idInput.value = String(prefill.id);

            const skillTypeInput = document.createElement('input');
            skillTypeInput.type = 'hidden';
            skillTypeInput.name = `skills[${idx}][skill_type]`;
            skillTypeInput.value = 'equipment';
            skillTypeInput.setAttribute('data-skill-type', 'equipment'); // For debugging
            skillTypeInput.setAttribute('required', 'required'); // Ensure it's required

            // Hidden service_id field (always null for equipment skills)
            const serviceIdInput = document.createElement('input');
            serviceIdInput.type = 'hidden';
            serviceIdInput.name = `skills[${idx}][service_id]`;
            serviceIdInput.value = '';
            serviceIdInput.style.display = 'none'; // Hide it completely

            const delInput = document.createElement('input');
            delInput.type = 'hidden';
            delInput.name = `skills[${idx}][_delete]`;
            delInput.value = '0';
            delInput.setAttribute('data-role', '_delete');

            // Type column
            const tdType = document.createElement('td');
            tdType.innerHTML = '<span class="badge bg-success">Equipment</span>';

            // Category column
            const tdCategory = document.createElement('td');
            const categorySelect = document.createElement('select');
            categorySelect.className = 'form-select radius-8';
            categorySelect.name = `skills[${idx}][category_id]`;
            categorySelect.appendChild(createOptions(EQUIPMENT_CATEGORIES, 'Select category'));
            tdCategory.appendChild(categorySelect);

            // Parent/Sub-Category column (empty for equipment)
            const tdParent = document.createElement('td');
            tdParent.innerHTML = '<span class="text-muted">—</span>';

            // Equipment column
            const tdEquipment = document.createElement('td');
            const equipmentSelect = document.createElement('select');
            equipmentSelect.className = 'form-select radius-8';
            equipmentSelect.name = `skills[${idx}][equipment_id]`;
            equipmentSelect.appendChild(createOptions([], 'Select equipment'));
            tdEquipment.appendChild(equipmentSelect);

            // Level column
            const tdLevel = document.createElement('td');
            const levelSelect = document.createElement('select');
            levelSelect.className = 'form-select radius-8';
            levelSelect.name = `skills[${idx}][level]`;
            levelSelect.appendChild(createOptions(LEVELS, 'Select level'));
            if (prefill.level) levelSelect.value = String(prefill.level);
            
            // Make level read-only for existing skills only
            if (prefill.id) {
                // Existing skill - make level read-only
                levelSelect.disabled = true;
                levelSelect.style.backgroundColor = '#f8f9fa';
                levelSelect.style.cursor = 'not-allowed';
            }
            // New skills - level remains editable
            
            tdLevel.appendChild(levelSelect);

            // Status column
            const tdStatus = document.createElement('td');
            const statusBadge = document.createElement('span');
            statusBadge.className = 'badge';
            if (prefill.approval_status === 'approved') {
                statusBadge.className += ' bg-success';
                statusBadge.textContent = 'Approved';
            } else if (prefill.approval_status === 'rejected') {
                statusBadge.className += ' bg-danger';
                statusBadge.textContent = 'Rejected';
            } else {
                statusBadge.className += ' bg-warning';
                statusBadge.textContent = 'Pending';
            }
            tdStatus.appendChild(statusBadge);

            // Action column
            const tdAction = document.createElement('td');
            tdAction.className = 'text-center';
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-36-px h-36-px d-inline-flex justify-content-center align-items-center rounded-circle';
            delBtn.innerHTML = '<iconify-icon icon="mdi:trash-can-outline"></iconify-icon>';
            delBtn.addEventListener('click', () => markRowDeleted(tr));
            tdAction.appendChild(delBtn);

            // Event listener for category -> equipment cascade
            categorySelect.addEventListener('change', () => {
                const categoryId = categorySelect.value;
                if (!categoryId) {
                    equipmentSelect.innerHTML = '';
                    equipmentSelect.appendChild(createOptions([], 'Select equipment'));
                    return;
                }
                const url = EQUIPMENTS_URL.replace('___ID___', encodeURIComponent(categoryId));
                populateSelect(equipmentSelect, url, 'Select equipment').catch(error => {
                    console.error('Error loading equipments:', error);
                });
            });

            // Attach cells
            tr.appendChild(tdType);
            tr.appendChild(tdCategory);
            tr.appendChild(tdParent);
            tr.appendChild(tdEquipment);
            tr.appendChild(tdLevel);
            tr.appendChild(tdStatus);
            tr.appendChild(tdAction);

            // Hidden inputs
            tr.appendChild(idInput);
            tr.appendChild(skillTypeInput);
            tr.appendChild(serviceIdInput);
            tr.appendChild(delInput);

            tbody.appendChild(tr);

            // Prefill if editing existing skill
            if (prefill.equipment_id) {
                // For existing skills, show data as text instead of hiding fields
                const equipment = EQUIPMENTS.find(e => e.id == prefill.equipment_id);
                if (equipment) {
                    // Set category value and populate equipments
                    categorySelect.value = equipment.category_id;
                    categorySelect.disabled = true;
                    categorySelect.style.backgroundColor = '#f8f9fa';
                    categorySelect.style.cursor = 'not-allowed';
                    
                    // Populate equipments for this category
                    const equipmentsForCategory = EQUIPMENTS.filter(e => e.category_id == equipment.category_id);
                    equipmentSelect.innerHTML = '';
                    equipmentSelect.appendChild(createOptions(equipmentsForCategory, 'Select equipment'));
                    
                    setTimeout(() => {
                        equipmentSelect.value = prefill.equipment_id;
                        equipmentSelect.disabled = true;
                        equipmentSelect.style.backgroundColor = '#f8f9fa';
                        equipmentSelect.style.cursor = 'not-allowed';
                    }, 100);
                }
            }
        }

        // ---------- Init ----------
        document.addEventListener('DOMContentLoaded', () => {
            if (Array.isArray(EXISTING) && EXISTING.length) {
                EXISTING.forEach(skill => {
                    if (skill.skill_type === 'service') {
                        addServiceSkillRow(skill);
                    } else {
                        addEquipmentSkillRow(skill);
                    }
                });
            }
        });

        // ---------- Form Submission ----------
        skillsForm?.addEventListener('submit', function(e) {
            // Clean up form data before submission
            const rows = tbody.querySelectorAll('tr');
            rows.forEach((row, index) => {
                const deleteInput = row.querySelector('input[data-role="_delete"]');
                if (deleteInput && deleteInput.value === '1') return; // Skip deleted rows
                
                const skillType = row.querySelector('input[name*="[skill_type]"]')?.value;
                const idInput = row.querySelector('input[name*="[id]"]');
                const isExistingSkill = idInput && idInput.value && idInput.value !== '';
                
                console.log(`Row ${index + 1} skill_type:`, skillType, 'isExisting:', isExistingSkill);
                
                if (isExistingSkill) {
                    // For existing skills, we need to preserve the level field as a hidden input
                    // because the select is disabled but we still need to send the value
                    const levelSelect = row.querySelector('select[name*="[level]"]');
                    if (levelSelect && levelSelect.disabled) {
                        // Create a hidden input with the same name and value
                        const hiddenLevelInput = document.createElement('input');
                        hiddenLevelInput.type = 'hidden';
                        hiddenLevelInput.name = levelSelect.name;
                        hiddenLevelInput.value = levelSelect.value;
                        row.appendChild(hiddenLevelInput);
                        
                        console.log(`Created hidden level input for existing skill row ${index + 1}:`, levelSelect.value);
                    }
                    
                    // Remove the disabled select to avoid conflicts
                    if (levelSelect) {
                        levelSelect.remove();
                    }
                    
                    // Remove service_id/equipment_id fields as they're read-only
                    const serviceInput = row.querySelector('input[name*="[service_id]"]');
                    const equipmentInput = row.querySelector('input[name*="[equipment_id]"]');
                    
                    if (serviceInput) {
                        console.log(`Removing service_id from existing skill row ${index + 1}`);
                        serviceInput.remove();
                    }
                    if (equipmentInput) {
                        console.log(`Removing equipment_id from existing skill row ${index + 1}`);
                        equipmentInput.remove();
                    }
                } else {
                    // For new skills, remove unnecessary fields based on skill type
                    if (skillType === 'service') {
                        // Remove equipment_id field for service skills
                        const equipmentInput = row.querySelector('input[name*="[equipment_id]"]');
                        if (equipmentInput) {
                            console.log(`Removing equipment_id from service skill row ${index + 1}`);
                            equipmentInput.remove();
                        }
                    } else if (skillType === 'equipment') {
                        // Remove service_id field for equipment skills
                        const serviceInput = row.querySelector('input[name*="[service_id]"]');
                        if (serviceInput) {
                            console.log(`Removing service_id from equipment skill row ${index + 1}`);
                            serviceInput.remove();
                        }
                    }
                }
            });
            
            // Debug: Log form data after cleanup
            const formData = new FormData(this);
            console.log('Form data being submitted after cleanup:');
            for (let [key, value] of formData.entries()) {
                console.log(key, value);
            }
            
            // Validate form AFTER cleanup
            const errors = validateSkillsForm();
            if (errors.length > 0) {
                e.preventDefault();
                showNotification('Please fix the following errors:\\n' + errors.join('\\n'), 'error');
                return;
            }
            
            // Check if there are any skills to save
            const hasValidRows = Array.from(rows).some(row => {
                const deleteInput = row.querySelector('input[data-role="_delete"]');
                return !deleteInput || deleteInput.value !== '1';
            });
            
            if (!hasValidRows) {
                e.preventDefault();
                showNotification('Please add at least one skill before saving.', 'error');
                return;
            }
            
            // Show loading state
            const submitBtn = skillsForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';
            
            // Allow form to submit normally
        });

        // ---------- Event Listeners ----------
        addServiceBtn?.addEventListener('click', () => addServiceSkillRow());
        addEquipmentBtn?.addEventListener('click', () => addEquipmentSkillRow());
        
        // Delete confirmation modal event listener
        document.getElementById('confirmDeleteBtn')?.addEventListener('click', confirmDeleteSkill);
    })();
    </script>
</div>
@endif




            {{-- =================== TIME SLOTS =================== --}}
            @if($showTimeSlots)
            <div class="tab-pane fade {{ $activeTab==='timeslots' ? 'show active' : '' }}" id="timeslotsTab">
                <form id="availabilityForm" action="{{ route('profile.availability') }}" method="POST" class="mt-8">
                    @csrf

                    <div class="row justify-content-center">
                        <div class="col-lg-10">
                            @php
                                $workdays = collect($days)->slice(0,5)->values(); // monday..friday
                            @endphp

                            @foreach($workdays as $d)
                                @php($key = $d['key'])
                                <div class="d-flex align-items-center justify-content-between py-10 border-bottom" data-row="{{ $key }}">
                                    <div class="d-flex align-items-center gap-24">
                                        <strong style="min-width:120px;">{{ $d['label'] }}:</strong>
                                        <div class="d-flex align-items-center gap-8">
                                            <input type="time" class="form-control radius-8 w-auto" id="{{ $key }}_start" name="availability[{{ $key }}][start]" value="{{ $availability[$key]['start'] ?? '' }}">
                                            <span class="text-secondary-light">-</span>
                                            <input type="time" class="form-control radius-8 w-auto" id="{{ $key }}_end" name="availability[{{ $key }}][end]" value="{{ $availability[$key]['end'] ?? '' }}">
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-20">
                                        <div class="form-check checked-success d-flex align-items-center gap-2">
                                            <input class="form-check-input slot-status" type="radio" name="availability[{{ $key }}][status]" id="{{ $key }}_active" value="active" data-day="{{ $key }}" {{ (($availability[$key]['status'] ?? 'inactive')==='active')?'checked':'' }}>
                                            <label class="form-check-label fw-medium text-secondary-light" for="{{ $key }}_active">Active</label>
                                        </div>
                                        <div class="form-check checked-danger d-flex align-items-center gap-2">
                                            <input class="form-check-input slot-status" type="radio" name="availability[{{ $key }}][status]" id="{{ $key }}_inactive" value="inactive" data-day="{{ $key }}" {{ (($availability[$key]['status'] ?? 'inactive')!=='active')?'checked':'' }}>
                                            <label class="form-check-label fw-medium text-secondary-light" for="{{ $key }}_inactive">Inactive</label>
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            {{-- Saturday --}}
                            @php($key='saturday')
                            <div class="d-flex align-items-center justify-content-between py-10 border-bottom" data-row="{{ $key }}">
                                <div class="d-flex align-items-center gap-24">
                                    <strong style="min-width:120px;">Saturday:</strong>
                                    <div class="d-flex align-items-center gap-8">
                                        <input type="time" class="form-control radius-8 w-auto" id="{{ $key }}_start" name="availability[{{ $key }}][start]" value="{{ $availability[$key]['start'] ?? '' }}">
                                        <span class="text-secondary-light">-</span>
                                        <input type="time" class="form-control radius-8 w-auto" id="{{ $key }}_end" name="availability[{{ $key }}][end]" value="{{ $availability[$key]['end'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-20">
                                    <div class="form-check checked-success d-flex align-items-center gap-2">
                                        <input class="form-check-input slot-status" type="radio" name="availability[{{ $key }}][status]" id="{{ $key }}_active" value="active" data-day="{{ $key }}" {{ (($availability[$key]['status'] ?? 'inactive')==='active')?'checked':'' }}>
                                        <label class="form-check-label fw-medium text-secondary-light" for="{{ $key }}_active">Active</label>
                                    </div>
                                    <div class="form-check checked-danger d-flex align-items-center gap-2">
                                        <input class="form-check-input slot-status" type="radio" name="availability[{{ $key }}][status]" id="{{ $key }}_inactive" value="inactive" data-day="{{ $key }}" {{ (($availability[$key]['status'] ?? 'inactive')!=='active')?'checked':'' }}>
                                        <label class="form-check-label fw-medium text-secondary-light" for="{{ $key }}_inactive">Inactive (Optional)</label>
                                    </div>
                                </div>
                            </div>

                            {{-- Sunday --}}
                            @php($key='sunday')
                            <div class="d-flex align-items-center justify-content-between py-10" data-row="{{ $key }}">
                                <div class="d-flex align-items-center gap-24">
                                    <strong style="min-width:120px;">Sunday:</strong>
                                    <div class="d-flex align-items-center gap-8">
                                        <input type="time" class="form-control radius-8 w-auto" id="{{ $key }}_start" name="availability[{{ $key }}][start]" value="{{ $availability[$key]['start'] ?? '' }}">
                                        <span class="text-secondary-light">-</span>
                                        <input type="time" class="form-control radius-8 w-auto" id="{{ $key }}_end" name="availability[{{ $key }}][end]" value="{{ $availability[$key]['end'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-20">
                                    <div class="form-check checked-success d-flex align-items-center gap-2">
                                        <input class="form-check-input slot-status" type="radio" name="availability[{{ $key }}][status]" id="{{ $key }}_active" value="active" data-day="{{ $key }}" {{ (($availability[$key]['status'] ?? 'inactive')==='active')?'checked':'' }}>
                                        <label class="form-check-label fw-medium text-secondary-light" for="{{ $key }}_active">Active</label>
                                    </div>
                                    <div class="form-check checked-danger d-flex align-items-center gap-2">
                                        <input class="form-check-input slot-status" type="radio" name="availability[{{ $key }}][status]" id="{{ $key }}_inactive" value="inactive" data-day="{{ $key }}" {{ (($availability[$key]['status'] ?? 'inactive')!=='active')?'checked':'' }}>
                                        <label class="form-check-label fw-medium text-secondary-light" for="{{ $key }}_inactive">Inactive (Optional)</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-center gap-10 mt-24">
                        <a href="{{ route('profile.show', ['tab'=>'timeslots']) }}" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-48 py-12 radius-8">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary border border-success-main text-md px-48 py-12 radius-8">
                            Save Availability
                        </button>
                    </div>
                </form>
            </div>
            @endif
        </div> {{-- /.tab-content --}}
    </div>
</div>

@endsection

