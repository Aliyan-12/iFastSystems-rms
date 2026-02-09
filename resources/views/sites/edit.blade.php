@extends('layout.layout')

@php
    $title = 'Edit Site';
    $subTitle = 'Edit Site';
@endphp

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card radius-16 bg-base">
                <div class="card-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                    <div class="d-flex align-items-center justify-content-between">
                        <h1 class="fs-6 fw-semibold text-primary-light mb-0">Edit Site</h1>
                        <a href="{{ route('sites.index') }}" class="btn btn-secondary">
                            <iconify-icon icon="lucide:arrow-left" class="menu-icon me-2"></iconify-icon>
                            Back to Sites
                        </a>
                    </div>
                </div>

                <div class="card-body p-24">
                    <form action="{{ route('sites.update', $site) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <div class="col-md-6 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control radius-8 @error('name') is-invalid @enderror" name="name" value="{{ old('name', $site->name) }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            

                            <div class="col-md-6 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country <span class="text-danger">*</span></label>
                                <select id="country_select" class="form-select radius-8 @error('country') is-invalid @enderror" required>
                                    <option value="">Select Country</option>
                                    @foreach($countries as $country)
                                        <option value="{{ $country->name }}" data-id="{{ $country->id }}" {{ old('country', $site->country) == $country->name ? 'selected' : '' }}>
                                            {{ $country->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="country" id="country_input" value="{{ old('country', $site->country) }}" required>
                                @error('country')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">City <span class="text-danger">*</span></label>
                                <select id="city_select" class="form-select radius-8 @error('city') is-invalid @enderror" required disabled>
                                    <option value="">Select City</option>
                                </select>
                                <input type="hidden" name="city" id="city_input" value="{{ old('city', $site->city) }}" required>
                                @error('city')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Location Search and Map Section --}}
                            <div class="col-12 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">
                                    Location Search <span class="text-danger">*</span>
                                    <small class="text-muted">(Search for location or click on map to set coordinates)</small>
                                </label>
                                <input 
                                    type="text" 
                                    id="locationSearch" 
                                    class="form-control radius-8" 
                                    placeholder="Search for location (e.g., New York, London, etc.)"
                                    autocomplete="off"
                                    value="{{ old('address', $site->address) }}">
                                <small class="text-muted d-block mt-2">
                                    <iconify-icon icon="mdi:information-outline"></iconify-icon> 
                                    Type location name or click on the map below to set coordinates automatically
                                </small>
                            </div>

                            <div class="col-12 mb-20">
                                <div id="mapContainer" style="height: 400px; width: 100%; border-radius: 8px; border: 2px solid #e9ecef; overflow: hidden; position: relative;">
                                    <div id="map" style="height: 100%; width: 100%;"></div>
                                    <!-- Map Search Box -->
                                    <div id="mapSearchBox">
                                        <input 
                                            id="mapSearchInput" 
                                            class="form-control radius-8 shadow-sm" 
                                            type="text"
                                            placeholder="Search location on map..."
                                            style="width: 100%;">
                                        <iconify-icon icon="ion:search-outline"></iconify-icon>
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    <iconify-icon icon="mdi:map-marker"></iconify-icon> 
                                    Click on the map to set location coordinates or use the search box on the map
                                </small>
                            </div>

                            <div class="col-md-6 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Latitude <span class="text-danger">*</span></label>
                                <input type="number" id="latitudeInput" class="form-control radius-8 @error('latitude') is-invalid @enderror" name="latitude" step="any" min="-90" max="90" placeholder="Auto-filled from map" value="{{ old('latitude', $site->latitude) }}" required readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                                @error('latitude')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Longitude <span class="text-danger">*</span></label>
                                <input type="number" id="longitudeInput" class="form-control radius-8 @error('longitude') is-invalid @enderror" name="longitude" step="any" min="-180" max="180" placeholder="Auto-filled from map" value="{{ old('longitude', $site->longitude) }}" required readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                                @error('longitude')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Address <span class="text-danger">*</span></label>
                                <textarea id="addressInput" class="form-control radius-8 @error('address') is-invalid @enderror" name="address" rows="2" required placeholder="Auto-filled from location search">{{ old('address', $site->address) }}</textarea>
                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Notes</label>
                                <textarea class="form-control radius-8 @error('notes') is-invalid @enderror" name="notes" rows="3" placeholder="Additional notes about the site">{{ old('notes', $site->notes) }}</textarea>
                                @error('notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Attachments</label>
                                <input type="file" class="form-control radius-8 @error('attachments.*') is-invalid @enderror" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx">
                                <small class="text-muted">You can select multiple files. Max size: 10MB per file. Allowed types: JPG, PNG, PDF, DOC, DOCX, XLS, XLSX</small>
                                @error('attachments.*')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            @if($site->attachments && count($site->attachments) > 0)
                            <div class="col-12 mb-20">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Current Attachments</label>
                                <div class="row">
                                    @foreach($site->attachments as $attachment)
                                    <div class="col-md-4 mb-10">
                                        <div class="card border">
                                            <div class="card-body p-12">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div>
                                                        <h6 class="mb-0 text-sm">{{ $attachment['original_name'] }}</h6>
                                                        <small class="text-muted">{{ number_format($attachment['size'] / 1024, 2) }} KB</small>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-danger" onclick="deleteAttachment('{{ $attachment['filename'] }}')">
                                                        <iconify-icon icon="lucide:trash-2" class="menu-icon"></iconify-icon>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif

                            <div class="col-md-6 mb-12">
                                <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Status</label>
                                <div class="d-flex align-items-center flex-wrap gap-28">
                                    <div class="form-check checked-success d-flex align-items-center gap-2">
                                        <input class="form-check-input @error('status') is-invalid @enderror" type="radio" name="status" id="status_active" value="active" {{ old('status', $site->is_active ? 'active' : 'inactive') === 'active' ? 'checked' : '' }}>
                                        <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="status_active">
                                            <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Active
                                        </label>
                                    </div>
                                    <div class="form-check checked-danger d-flex align-items-center gap-2">
                                        <input class="form-check-input @error('status') is-invalid @enderror" type="radio" name="status" id="status_inactive" value="inactive" {{ old('status', $site->is_active ? 'active' : 'inactive') === 'inactive' ? 'checked' : '' }}>
                                        <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="status_inactive">
                                            <span class="w-8-px h-8-px bg-danger-600 rounded-circle"></span> Inactive
                                        </label>
                                    </div>
                                </div>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <div class="d-flex align-items-center justify-content-center gap-3">
                                    <a href="{{ route('sites.index') }}" class="btn btn-secondary">Cancel</a>
                                    <button type="submit" class="btn btn-primary">Update Site</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .pac-container {
        z-index: 1055 !important;
    }
    #mapContainer {
        position: relative;
    }
    .map-loading {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 10;
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    #mapSearchBox {
        position: absolute;
        top: 10px;
        left: 10px;
        z-index: 9999 !important;
        width: calc(100% - 20px);
        max-width: 400px;
        background: white;
        border-radius: 8px;
        padding: 0;
    }
    #mapSearchInput {
        width: 100%;
        padding: 10px 40px 10px 15px;
        border: 1px solid #ddd;
        font-size: 14px;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        transition: all 0.3s ease;
    }
    #mapSearchInput:focus {
        outline: none;
        border-color: #0d6efd;
        box-shadow: 0 2px 8px rgba(13, 110, 253, 0.2);
    }
    #mapSearchBox iconify-icon {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #6c757d;
        pointer-events: none;
        font-size: 18px;
    }
    /* Ensure map search box is visible */
    #mapSearchBox {
        z-index: 10 !important;
    }
</style>
@endpush

@push('scripts')
<!-- Google Maps API -->
@php
    $googleMapsApiKey = env('GOOGLE_MAPS_API_KEY', '');
@endphp

@if($googleMapsApiKey)
<script>
    // Error handler for script loading
    window.gmErrorHandler = function() {
        console.error('Google Maps script failed to load');
        if (typeof showApiError === 'function') {
            showApiError('Failed to load Google Maps script. Please check your API key and ensure required APIs are enabled.');
        }
    };
</script>
<script src="https://maps.googleapis.com/maps/api/js?key={{ $googleMapsApiKey }}&libraries=places&loading=async&callback=initMap" 
        async 
        defer 
        onerror="window.gmErrorHandler()"></script>
@else
<script>
console.warn('Google Maps API key is not configured. Please add GOOGLE_MAPS_API_KEY to your .env file');
</script>
@endif

<script>
let map;
let marker;
let geocoder;
let mapInitialized = false;

// Global error handler for Google Maps API errors
window.gm_authFailure = function() {
    console.error('Google Maps API authentication failed');
    showApiError('Google Maps API authentication failed. Please check your API key and ensure required APIs are enabled.');
};

// Function to show API error messages
function showApiError(message) {
    const mapContainer = document.getElementById('mapContainer');
    if (mapContainer) {
        mapContainer.innerHTML = `
            <div class="map-loading">
                <div class="text-center">
                    <iconify-icon icon="mdi:alert-circle" class="fs-1 text-danger"></iconify-icon>
                    <p class="mt-2 mb-0 fw-semibold">Google Maps API Error</p>
                    <p class="text-muted small mt-2">${message}</p>
                    <div class="mt-3 p-3 bg-light rounded">
                        <p class="mb-2 fw-semibold text-sm">Required APIs to enable in Google Cloud Console:</p>
                        <ul class="text-start text-sm mb-0" style="list-style: none; padding-left: 0;">
                            <li>✓ Maps JavaScript API</li>
                            <li>✓ Places API</li>
                            <li>✓ Geocoding API</li>
                        </ul>
                        <p class="text-muted small mt-2 mb-0">
                            <a href="https://console.cloud.google.com/apis/library" target="_blank" class="text-primary">Enable APIs here</a>
                        </p>
                    </div>
                    <p class="text-muted small mt-3 mb-0">You can still manually enter latitude, longitude, and address below.</p>
                </div>
            </div>
        `;
    }
    
    // Make lat/lon fields editable
    const latInput = document.getElementById('latitudeInput');
    const lngInput = document.getElementById('longitudeInput');
    if (latInput) {
        latInput.readOnly = false;
        latInput.style.backgroundColor = '';
        latInput.style.cursor = '';
        latInput.placeholder = 'Enter latitude manually';
    }
    if (lngInput) {
        lngInput.readOnly = false;
        lngInput.style.backgroundColor = '';
        lngInput.style.cursor = '';
        lngInput.placeholder = 'Enter longitude manually';
    }
    
    // Disable location search if Places API is not available
    const locationSearch = document.getElementById('locationSearch');
    if (locationSearch) {
        locationSearch.disabled = true;
        locationSearch.placeholder = 'Location search unavailable - Enter coordinates manually';
    }
}

// Initialize Google Map
function initMap() {
    try {
        @if(!$googleMapsApiKey)
        // Show warning if API key is not configured
        document.getElementById('mapContainer').innerHTML = `
            <div class="map-loading">
                <div class="text-center">
                    <iconify-icon icon="mdi:alert-circle" class="fs-1 text-warning"></iconify-icon>
                    <p class="mt-2 mb-0">Google Maps API key is not configured.</p>
                    <p class="text-muted small">Please add GOOGLE_MAPS_API_KEY to your .env file</p>
                    <p class="text-muted small">You can still manually enter latitude and longitude.</p>
                </div>
            </div>
        `;
        // Make lat/lon fields editable if API key is missing
        document.getElementById('latitudeInput').readOnly = false;
        document.getElementById('latitudeInput').style.backgroundColor = '';
        document.getElementById('latitudeInput').style.cursor = '';
        document.getElementById('longitudeInput').readOnly = false;
        document.getElementById('longitudeInput').style.backgroundColor = '';
        document.getElementById('longitudeInput').style.cursor = '';
        return;
        @endif

        mapInitialized = true;
        
        // Get existing site coordinates or use default
        const existingLat = parseFloat(document.getElementById('latitudeInput').value) || 0;
        const existingLng = parseFloat(document.getElementById('longitudeInput').value) || 0;
        const defaultCenter = existingLat && existingLng ? { lat: existingLat, lng: existingLng } : { lat: 0, lng: 0 };
        const defaultZoom = existingLat && existingLng ? 15 : 2;
        
        // Initialize map
        map = new google.maps.Map(document.getElementById('map'), {
            center: defaultCenter,
            zoom: defaultZoom,
            mapTypeControl: true,
            streetViewControl: true,
            fullscreenControl: true
        });

        geocoder = new google.maps.Geocoder();

        // Add marker if coordinates exist
        if (existingLat && existingLng) {
            marker = new google.maps.Marker({
                position: { lat: existingLat, lng: existingLng },
                map: map,
                draggable: true,
                animation: google.maps.Animation.DROP
            });

            // Add marker drag listener
            marker.addListener('dragend', function(event) {
                const newLat = event.latLng.lat();
                const newLng = event.latLng.lng();
                updateCoordinates(newLat, newLng);

                // Reverse geocode
                geocoder.geocode({ location: event.latLng }, function(results, status) {
                    if (status === 'OK' && results[0]) {
                        document.getElementById('addressInput').value = results[0].formatted_address;
                        document.getElementById('locationSearch').value = results[0].formatted_address;
                        extractLocationDetails(results[0].address_components);
                    }
                });
            });
        }

        // Initialize standard Autocomplete for map search
        try {
            const mapSearchInput = document.getElementById('mapSearchInput');
            const mapSearchBoxDiv = document.getElementById('mapSearchBox');
            
            if (mapSearchBoxDiv) {
                mapSearchBoxDiv.style.display = 'block';
                mapSearchBoxDiv.style.visibility = 'visible';
                
                // Position the search box on the map
                map.controls[google.maps.ControlPosition.TOP_LEFT].push(mapSearchBoxDiv);
            }
            
            if (mapSearchInput && typeof google !== 'undefined' && typeof google.maps !== 'undefined' && typeof google.maps.places !== 'undefined') {
                initializeMapSearchBox(mapSearchInput);
            }
        } catch (error) {
            console.error('Map Search Box Error:', error);
        }

        function initializeMapSearchBox(mapSearchInput) {
            const autocomplete = new google.maps.places.Autocomplete(mapSearchInput, {
                fields: ['geometry', 'name', 'formatted_address', 'address_components']
            });
            
            // Bind the map's bounds (viewport) bias to the autocomplete object,
            // so that the autocomplete results are biased towards the map's viewport.
            autocomplete.bindTo('bounds', map);

            // Listen for place selection
            autocomplete.addListener('place_changed', function() {
                const place = autocomplete.getPlace();

                if (!place || !place.geometry || !place.geometry.location) {
                    console.log("Returned place contains no geometry");
                    return;
                }

                // If the place has a geometry, then present it on a map.
                if (place.geometry.viewport) {
                    map.fitBounds(place.geometry.viewport);
                } else {
                    map.setCenter(place.geometry.location);
                    map.setZoom(17);
                }

                // Create marker
                if (marker) {
                    marker.setMap(null);
                }
                
                marker = new google.maps.Marker({
                    map: map,
                    position: place.geometry.location,
                    draggable: true,
                    animation: google.maps.Animation.DROP,
                    title: place.name || place.formatted_address
                });

                // Update coordinates
                updateCoordinates(place.geometry.location.lat(), place.geometry.location.lng());
                
                // Update address
                if (place.formatted_address) {
                    document.getElementById('addressInput').value = place.formatted_address;
                }
                
                // Also update location search input
                const locationSearchInput = document.getElementById('locationSearch');
                if (locationSearchInput) {
                    locationSearchInput.value = place.name || place.formatted_address;
                }
                
                if (place.address_components) {
                    extractLocationDetails(place.address_components);
                }

                // Add drag listener to new marker
                marker.addListener('dragend', function(event) {
                    updateCoordinates(event.latLng.lat(), event.latLng.lng());
                    geocoder.geocode({ location: event.latLng }, function(results, status) {
                        if (status === 'OK' && results[0]) {
                            document.getElementById('addressInput').value = results[0].formatted_address;
                            document.getElementById('locationSearch').value = results[0].formatted_address;
                            extractLocationDetails(results[0].address_components);
                        }
                    });
                });
            });
        }

        // Initialize Places Autocomplete for location search
        // Wait a bit to ensure map is fully initialized
        setTimeout(function() {
            try {
                const locationSearchInput = document.getElementById('locationSearch');
                console.log('Location search input element:', locationSearchInput);
                
                if (locationSearchInput && typeof google !== 'undefined' && typeof google.maps !== 'undefined' && typeof google.maps.places !== 'undefined') {
                    console.log('Google Maps and Places API available, initializing location search...');
                    initializeLocationSearch(locationSearchInput);
                } else {
                    console.error('Location search input or Google Maps not available');
                    throw new Error('Places API not available');
                }
            } catch (error) {
                console.error('Places API Error:', error);
                const errorMsg = error.message && error.message.includes('ApiTargetBlockedMapError') 
                    ? 'Places API is not enabled for your API key. Please enable Places API in Google Cloud Console.'
                    : 'Places API error: ' + error.message;
                showApiError(errorMsg);
            }
        }, 500); // Wait 500ms for map to initialize

        function initializeLocationSearch(locationSearchInput) {
            console.log('Initializing location search with Places Autocomplete...');
            console.log('Location search input element:', locationSearchInput);

            // Note: Using google.maps.places.Autocomplete (deprecated but functional)
            // PlaceAutocompleteElement was tried but event listeners were not triggering properly
            // This warning is expected and can be ignored - functionality works correctly
            try {
                const autocomplete = new google.maps.places.Autocomplete(locationSearchInput, {
                    types: ['geocode', 'establishment'],
                    fields: ['geometry', 'formatted_address', 'address_components', 'name']
                });

                console.log('Places Autocomplete initialized');

                // Listen for place selection
                autocomplete.addListener('place_changed', function() {
                    const place = autocomplete.getPlace();
                    console.log('Place selected from Autocomplete:', place);
                    
                    if (!place || !place.geometry || !place.geometry.location) {
                        console.error('No place geometry available');
                        alert('No details available for the selected location');
                        return;
                    }

                    // Ensure map is available
                    if (!map) {
                        console.error('Map is not initialized');
                        return;
                    }

                    const location = place.geometry.location;
                    const lat = typeof location.lat === 'function' ? location.lat() : location.lat;
                    const lng = typeof location.lng === 'function' ? location.lng() : location.lng;

                    console.log('Updating map to location:', lat, lng);

                    // Clear existing marker first
                    if (marker) {
                        marker.setMap(null);
                        marker = null;
                    }

                    // Create new marker with animation
                    marker = new google.maps.Marker({
                        position: { lat: lat, lng: lng },
                        map: map,
                        draggable: true,
                        animation: google.maps.Animation.DROP,
                        title: place.name || place.formatted_address || ''
                    });

                    // Set map center and zoom with smooth animation
                    if (place.geometry.viewport) {
                        map.fitBounds(place.geometry.viewport);
                        // Set a minimum zoom level
                        google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
                            if (map.getZoom() > 15) {
                                map.setZoom(15);
                            }
                        });
                    } else {
                        map.setCenter({ lat: lat, lng: lng });
                        map.setZoom(15);
                    }

                    // Update coordinates
                    updateCoordinates(lat, lng);
                    
                    // Update address
                    const addressValue = place.formatted_address || '';
                    document.getElementById('addressInput').value = addressValue;
                    
                    // Also update map search input to show selected place
                    const mapSearchInput = document.getElementById('mapSearchInput');
                    if (mapSearchInput) {
                        mapSearchInput.value = place.name || addressValue;
                    }
                    
                    // Try to extract country and city from address components
                    if (place.address_components) {
                        extractLocationDetails(place.address_components);
                    }

                    // Add marker drag listener
                    marker.addListener('dragend', function(event) {
                        const newLat = event.latLng.lat();
                        const newLng = event.latLng.lng();
                        updateCoordinates(newLat, newLng);

                        // Reverse geocode
                        geocoder.geocode({ location: event.latLng }, function(results, status) {
                            if (status === 'OK' && results[0]) {
                                document.getElementById('addressInput').value = results[0].formatted_address;
                                document.getElementById('locationSearch').value = results[0].formatted_address;
                                extractLocationDetails(results[0].address_components);
                            }
                        });
                    });

                    console.log('Map updated successfully from location search');
                });

                console.log('Location search Autocomplete ready');
            } catch (error) {
                console.error('Error initializing Places Autocomplete:', error);
            }

        }

        // Handle map click
        map.addListener('click', function(event) {
            const lat = event.latLng.lat();
            const lng = event.latLng.lng();

            // Update marker position
            if (marker) {
                marker.setPosition(event.latLng);
            } else {
                marker = new google.maps.Marker({
                    position: event.latLng,
                    map: map,
                    draggable: true,
                    animation: google.maps.Animation.DROP
                });
            }

            // Update coordinates
            updateCoordinates(lat, lng);

            // Reverse geocode to get address
            geocoder.geocode({ location: event.latLng }, function(results, status) {
                if (status === 'OK' && results[0]) {
                    document.getElementById('addressInput').value = results[0].formatted_address;
                    document.getElementById('locationSearch').value = results[0].formatted_address;
                    extractLocationDetails(results[0].address_components);
                }
            });
        });

        // Handle marker drag
        google.maps.event.addListener(map, 'idle', function() {
            if (marker) {
                google.maps.event.addListener(marker, 'dragend', function(event) {
                    const lat = event.latLng.lat();
                    const lng = event.latLng.lng();
                    updateCoordinates(lat, lng);

                    // Reverse geocode
                    geocoder.geocode({ location: event.latLng }, function(results, status) {
                        if (status === 'OK' && results[0]) {
                            document.getElementById('addressInput').value = results[0].formatted_address;
                            document.getElementById('locationSearch').value = results[0].formatted_address;
                            extractLocationDetails(results[0].address_components);
                        }
                    });
                });
            }
        });
    } catch (error) {
        console.error('Google Maps initialization error:', error);
        const errorMsg = error.message && error.message.includes('ApiTargetBlockedMapError')
            ? 'One or more required Google Maps APIs are not enabled. Please enable Maps JavaScript API, Places API, and Geocoding API in Google Cloud Console.'
            : 'Google Maps initialization failed: ' + error.message;
        showApiError(errorMsg);
    }
}

// Fallback initialization if Google Maps API fails to load
window.addEventListener('load', function() {
    setTimeout(function() {
        if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
            @if($googleMapsApiKey)
            console.error('Google Maps API failed to load');
            if (!mapInitialized) {
                showApiError('Failed to load Google Maps API. Please check your internet connection, API key, and ensure required APIs are enabled in Google Cloud Console.');
            }
            @endif
        }
    }, 3000); // Wait 3 seconds for API to load
});

// Update latitude and longitude inputs
function updateCoordinates(lat, lng) {
    document.getElementById('latitudeInput').value = lat.toFixed(6);
    document.getElementById('longitudeInput').value = lng.toFixed(6);
}

// Extract country and city from address components
function extractLocationDetails(addressComponents) {
    let country = '';
    let city = '';

    addressComponents.forEach(component => {
        const types = component.types;
        
        if (types.includes('country')) {
            country = component.long_name;
        }
        
        if (types.includes('locality')) {
            city = component.long_name;
        } else if (types.includes('administrative_area_level_1') && !city) {
            city = component.long_name;
        }
    });

    // Store city value before country change
    const cityToSet = city;
    
    // Update country dropdown if found
    if (country) {
        const countrySelect = document.getElementById('country_select');
        const cityInput = document.getElementById('city_input');
        
        // Store city value temporarily
        if (cityToSet) {
            cityInput.value = cityToSet;
        }
        
        for (let i = 0; i < countrySelect.options.length; i++) {
            if (countrySelect.options[i].text === country) {
                // Check if country is already selected
                if (countrySelect.value === countrySelect.options[i].value) {
                    // Country already selected, just set city
                    if (cityToSet) {
                        setTimeout(() => {
                            const citySelect = document.getElementById('city_select');
                            if (citySelect) {
                                for (let j = 0; j < citySelect.options.length; j++) {
                                    if (citySelect.options[j].text === cityToSet) {
                                        $(citySelect).val(citySelect.options[j].value).trigger('change');
                                        break;
                                    }
                                }
                            }
                        }, 500);
                    }
                } else {
                    // Country needs to be changed, trigger change and set city after
                    $(countrySelect).val(countrySelect.options[i].value).trigger('change');
                    
                    // Set city after cities are loaded
                    if (cityToSet) {
                        setTimeout(() => {
                            const citySelect = document.getElementById('city_select');
                            if (citySelect) {
                                // Wait for cities to load
                                const checkCity = setInterval(() => {
                                    if (citySelect.options.length > 1) {
                                        clearInterval(checkCity);
                                        for (let j = 0; j < citySelect.options.length; j++) {
                                            if (citySelect.options[j].text === cityToSet) {
                                                $(citySelect).val(citySelect.options[j].value).trigger('change');
                                                break;
                                            }
                                        }
                                    }
                                }, 100);
                                
                                // Timeout after 3 seconds
                                setTimeout(() => clearInterval(checkCity), 3000);
                            }
                        }, 500);
                    }
                }
                break;
            }
        }
    } else if (cityToSet) {
        // If no country found but city found, try to set city in current dropdown
        setTimeout(() => {
            const citySelect = document.getElementById('city_select');
            if (citySelect && !citySelect.disabled) {
                for (let i = 0; i < citySelect.options.length; i++) {
                    if (citySelect.options[i].text === cityToSet) {
                        $(citySelect).val(citySelect.options[i].value).trigger('change');
                        break;
                    }
                }
            }
        }, 500);
    }
}
</script>
<script>
// Country and City Dropdown Handler
document.addEventListener('DOMContentLoaded', function() {
    const countrySelect = document.getElementById('country_select');
    const citySelect = document.getElementById('city_select');
    const countryInput = document.getElementById('country_input');
    const cityInput = document.getElementById('city_input');
    const currentCityValue = cityInput ? cityInput.value : '';

    // Function to load cities for a country
    function loadCitiesForCountry(countryId, selectedCityValue) {
        if (!countryId) {
            citySelect.disabled = true;
            citySelect.innerHTML = '<option value="">Select City</option>';
            return;
        }

        citySelect.disabled = true;
        citySelect.innerHTML = '<option value="">Loading cities...</option>';
        
        fetch(`{{ url('dashboard/location-management/api/cities/country') }}/${countryId}`)
            .then(response => response.json())
            .then(data => {
                citySelect.innerHTML = '<option value="">Select City</option>';
                
                if (data.success && data.cities.length > 0) {
                    data.cities.forEach(city => {
                        const option = document.createElement('option');
                        option.value = city.name;
                        option.textContent = city.name;
                        citySelect.appendChild(option);
                    });
                } else {
                    citySelect.innerHTML = '<option value="">No cities available</option>';
                }
                
                citySelect.disabled = false;
                
                // Set selected city value if exists
                if (selectedCityValue) {
                    citySelect.value = selectedCityValue;
                    if (cityInput) {
                        cityInput.value = selectedCityValue;
                    }
                }
            })
            .catch(error => {
                console.error('Error loading cities:', error);
                citySelect.innerHTML = '<option value="">Error loading cities</option>';
                citySelect.disabled = false;
            });
    }

    // If country is already selected (from old input), load cities
    if (countrySelect && countrySelect.value) {
        const selectedOption = countrySelect.options[countrySelect.selectedIndex];
        const countryId = selectedOption ? selectedOption.getAttribute('data-id') : null;
        
        // Load cities for the selected country with current city value
        if (countryId) {
            loadCitiesForCountry(countryId, currentCityValue);
        }
    }

    // When country changes
    if (countrySelect) {
        countrySelect.addEventListener('change', function() {
        const countryName = this.value;
        const selectedOption = this.options[this.selectedIndex];
        const countryId = selectedOption ? selectedOption.getAttribute('data-id') : null;
        
        // Remove validation error if any
        this.classList.remove('is-invalid');
        
        // Update hidden input with country name
        countryInput.value = countryName;
        
        // Preserve city value if it exists (from extractLocationDetails)
        const preservedCityValue = cityInput.value;
        
        // Reset city dropdown but keep hidden input value if it exists
        citySelect.classList.remove('is-invalid');
        
        // Load cities for selected country with preserved city value
        loadCitiesForCountry(countryId, preservedCityValue || null);
        });
    }

    // When city changes
    if (citySelect) {
        citySelect.addEventListener('change', function() {
            cityInput.value = this.value;
            // Remove validation error if any
            this.classList.remove('is-invalid');
        });
    }

    // Form validation before submit
    const editSiteForm = document.querySelector('form[action*="sites.update"]');
    if (editSiteForm) {
        editSiteForm.addEventListener('submit', function(e) {
            let isValid = true;

            // Validate country
            if (!countrySelect.value || !countryInput.value) {
                e.preventDefault();
                countrySelect.classList.add('is-invalid');
                alert('Please select a country');
                countrySelect.focus();
                isValid = false;
            } else {
                countrySelect.classList.remove('is-invalid');
            }

            // Validate city
            if (!citySelect.value || !cityInput.value) {
                e.preventDefault();
                citySelect.classList.add('is-invalid');
                alert('Please select a city');
                if (!citySelect.disabled) {
                    citySelect.focus();
                } else {
                    countrySelect.focus();
                }
                isValid = false;
            } else {
                citySelect.classList.remove('is-invalid');
            }

            // If city select is disabled, enable it temporarily for validation
            if (citySelect.disabled && cityInput.value) {
                citySelect.disabled = false;
            }

            return isValid;
        });
    }
});

function deleteAttachment(filename) {
    if (!filename) return;
    if (!confirm('Are you sure you want to delete this attachment?')) return;

    fetch('{{ route('sites.delete-attachment', $site) }}', {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ filename: filename })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error deleting attachment: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error deleting attachment');
    });
}
</script>
@endpush
