<style>
    /* Fix Google Maps Autocomplete in Modals */
    .pac-container {
        z-index: 10000 !important;
    }
</style>
<script>
    // Load Google Maps API if not already loaded
    (function() {
        if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
            var script = document.createElement('script');
            script.src = "https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_api_key') }}&libraries=places&loading=async&callback=initModalMap";
            script.async = true;
            script.defer = true;
            document.head.appendChild(script);
        } else {
            // If already loaded, just init map if modal is open (handled by modal events)
        }
    })();

    let modalMap;
    let modalMarker;
    let modalGeocoder;
    let mapInitialized = false;

    // Initialize Map
    window.initModalMap = function() {
        if (mapInitialized) return;
        
        try {
            const mapElement = document.getElementById('modal_map');
            if (!mapElement) return;

            // Default centered on world or company location
            const defaultLocation = { lat: 0, lng: 0 }; 
            
            modalMap = new google.maps.Map(mapElement, {
                center: defaultLocation,
                zoom: 2,
                mapTypeControl: true,
                streetViewControl: false,
                fullscreenControl: true
            });

            modalGeocoder = new google.maps.Geocoder();

            // Setup Place Autocomplete
            const input = document.getElementById('modal_mapSearchInput');
            if (input) {
                const autocomplete = new google.maps.places.Autocomplete(input);
                autocomplete.bindTo('bounds', modalMap);

                autocomplete.addListener('place_changed', function() {
                    const place = autocomplete.getPlace();

                    if (!place.geometry || !place.geometry.location) {
                        return;
                    }

                    if (place.geometry.viewport) {
                        modalMap.fitBounds(place.geometry.viewport);
                    } else {
                        modalMap.setCenter(place.geometry.location);
                        modalMap.setZoom(17);
                    }

                    setModalMarker(place.geometry.location);
                    updateModalCoordinates(place.geometry.location.lat(), place.geometry.location.lng());
                    
                    // Fill address
                    if (place.formatted_address) {
                        document.getElementById('modal_address').value = place.formatted_address;
                    }
                    
                    // Fill city/country components
                    if (place.address_components) {
                        extractModalLocationDetails(place.address_components);
                    }
                });
            }

            // Map Click Event
            modalMap.addListener('click', function(event) {
                setModalMarker(event.latLng);
                updateModalCoordinates(event.latLng.lat(), event.latLng.lng());
                
                // Reverse geocode
                modalGeocoder.geocode({ location: event.latLng }, function(results, status) {
                    if (status === 'OK' && results[0]) {
                        document.getElementById('modal_address').value = results[0].formatted_address;
                        extractModalLocationDetails(results[0].address_components);
                    }
                });
            });

            mapInitialized = true;

        } catch (error) {
            console.error('Google Maps initialization error:', error);
        }
    }

    function setModalMarker(location) {
        if (modalMarker) {
            modalMarker.setPosition(location);
        } else {
            modalMarker = new google.maps.Marker({
                position: location,
                map: modalMap,
                draggable: true,
                animation: google.maps.Animation.DROP
            });

            // Drag event
            modalMarker.addListener('dragend', function(event) {
                updateModalCoordinates(event.latLng.lat(), event.latLng.lng());
                modalGeocoder.geocode({ location: event.latLng }, function(results, status) {
                    if (status === 'OK' && results[0]) {
                        document.getElementById('modal_address').value = results[0].formatted_address;
                        extractModalLocationDetails(results[0].address_components);
                    }
                });
            });
        }
    }

    function updateModalCoordinates(lat, lng) {
        document.getElementById('modal_latitude').value = lat.toFixed(6);
        document.getElementById('modal_longitude').value = lng.toFixed(6);
    }

    function extractModalLocationDetails(addressComponents) {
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

        if (country) {
            const countrySelect = document.getElementById('modal_country_select');
            // Try to select country
            for (let i = 0; i < countrySelect.options.length; i++) {
                if (countrySelect.options[i].text === country || countrySelect.options[i].value === country) {
                    countrySelect.value = countrySelect.options[i].value;
                    $(countrySelect).trigger('change'); // Trigger change to load cities
                    
                    // Set city after a delay to allow cities to load
                    if (city) {
                        setTimeout(() => {
                            const cityInput = document.getElementById('modal_city');
                            if (cityInput) cityInput.value = city;
                        }, 1000);
                    }
                    break;
                }
            }
        } else if (city) {
             const cityInput = document.getElementById('modal_city');
             if (cityInput) cityInput.value = city;
        }
    }

    // Modal Events to Resize Map
    document.addEventListener('DOMContentLoaded', function() {
        const modalEl = document.getElementById('addSiteModal');
        modalEl.addEventListener('shown.bs.modal', function () {
            // If map not init (maybe script loaded late), try init
            if (!mapInitialized && typeof google !== 'undefined' && typeof google.maps !== 'undefined') {
                initModalMap();
            }
            
            // Resize map
            if (modalMap) {
                google.maps.event.trigger(modalMap, "resize");
                modalMap.setCenter(modalMarker ? modalMarker.getPosition() : {lat: 0, lng: 0});
            }
        });

        // Country/City Logic (Simplified for Modal - Using Text Input for City often in Quick Add, but User requested Dropdown)
        // Re-implementing City Dropdown logic from sites/create.blade.php
        /*
         * Note: The original request asked for City Dropdown.
         * The extracted logic uses a fetch to load cities.
         */
         
         const countrySelect = document.getElementById('modal_country_select');
         // No city select in the modal initially? Let's check the modal structure plan.
         // Original modal had `input type="text" name="city"`. I need to change it to SELECT in the blade file.
         // I will assume the BLADE file will have `select id="modal_city_select"`.
         
         if (countrySelect) {
             countrySelect.addEventListener('change', function() {
                 loadModalCities(this.value);
             });
         }
    });

    function loadModalCities(countryName) {
        const citySelect = document.getElementById('modal_city_select');
        if (!citySelect) return; // Fallback if using input text
        
        // Find country ID if needed, or pass name if API accepts name.
        // The original code used `url('dashboard/location-management/api/cities/country')}/${countryId}`
        // We probably have country name. We need to find country ID from the option data-id attribute if possible.
        
        const countrySelectEl = document.getElementById('modal_country_select');
        const selectedOption = countrySelectEl.options[countrySelectEl.selectedIndex];
        const countryId = selectedOption.getAttribute('data-id'); // Make sure to add data-id in Blade
        
        if (!countryId) return;

        citySelect.innerHTML = '<option value="">Loading...</option>';
        citySelect.disabled = true;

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
                     citySelect.disabled = false;
                } else {
                    citySelect.innerHTML = '<option value="">No cities available</option>';
                     citySelect.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error loading cities:', error);
                citySelect.innerHTML = '<option value="">Error loading cities</option>';
                 citySelect.disabled = false;
            });
    }

    // AJAX Form Handling is already in the original file, but I should update it to include the validation/loading state logic
    // The original file had a clean listener. I will let the original file keep its listener IF it's generic enough, 
    // BUT I need to ensure it gathers the data correctly. The form inputs inside the modal will be submitted.
    // I should NOT duplicate the listener if it's already in create.blade.php.
    // However, create.blade.php handles `ajaxAddSiteForm`. I will keep that logic there or overwrite it here if I want to be simpler.
    // I'll leave the form submission logic in the main file (or move it here if I delete it there).
    // Better to keep it in the main file or this partial.
    // Let's overwite the listener here to be safe and consistent.

    document.getElementById('ajaxAddSiteForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const form = this;
        const formData = new FormData(form);
        const saveBtn = document.getElementById('saveSiteBtn');
        
        // Disable button
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
        
        fetch('{{ route("sites.store") }}', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                 'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Store so getWorkStationOptions() can include it for newly added tasks
                window.dynamicallyAddedSites = window.dynamicallyAddedSites || [];
                window.dynamicallyAddedSites.push({
                    id: data.site_id,
                    name: data.site_name,
                    country: (data.site_details && data.site_details.country) || '',
                    city: (data.site_details && data.site_details.city) || '',
                    latitude: (data.site_details && data.site_details.latitude) || '',
                    longitude: (data.site_details && data.site_details.longitude) || ''
                });
                // Update all existing workstation dropdowns
                if (typeof updateAllWorkstationDropdowns === 'function') {
                    updateAllWorkstationDropdowns(data.site_id, data.site_name, data.site_details);
                }
                
                // Close modal
                const modalElement = document.getElementById('addSiteModal');
                const modal = bootstrap.Modal.getInstance(modalElement);
                modal.hide();
                
                // Reset form
                form.reset();
                if(modalMarker) modalMarker.setMap(null);
                modalMarker = null;
                document.getElementById('modal_city_select').innerHTML = '<option value="">Select City</option>';
                 document.getElementById('modal_city_select').disabled = true;

                // Show Swal
                 Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: 'New site created successfully.',
                    timer: 1500,
                    showConfirmButton: false
                });

            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Failed to create site.'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An unexpected error occurred.'
            });
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<iconify-icon icon="mdi:content-save-outline" class="me-1"></iconify-icon> Save Site';
        });
    });

    // ---------- DYNAMIC SITE FUNCTIONS (Moved from create.blade.php) ----------
    let activeTaskIndexForSite = null;
    // Sites added via "Add New Site" in this session (so new tasks get them in dropdown)
    window.dynamicallyAddedSites = window.dynamicallyAddedSites || [];

    function checkNewSiteSelection(select, taskIndex) {
        if (select.value === 'new_site') {
            activeTaskIndexForSite = taskIndex;
            // Open the modal
            const addSiteModal = new bootstrap.Modal(document.getElementById('addSiteModal'));
            addSiteModal.show();
        }
    }

    function resetWorkstationDropdown() {
        if (activeTaskIndexForSite !== null) {
            // Try to find helper input or just reset the select
            // We need to find the select that triggered this. 
            // Since we store activeTaskIndexForSite, we can construct the selector.
            // Note: selector might vary between create and edit?
            // Create: work_plan[index][work_station_id]
            // Edit: work_plan[index][work_station_id] (usually same)
            
            let select = document.querySelector(`select[name="work_plan[${activeTaskIndexForSite}][work_station_id]"]`);
            if (select) {
                select.value = '';
            }
            activeTaskIndexForSite = null;
        }
    }

    function updateAllWorkstationDropdowns(newSiteId, newSiteName, siteDetails) {
        // Target all workstation selects (all tasks on create/edit page).
        const allSelects = document.querySelectorAll('select[name*="[work_station_id]"]');
        
        allSelects.forEach(select => {
            let exists = false;
            for (let i = 0; i < select.options.length; i++) {
                if (select.options[i].value == newSiteId) {
                    exists = true;
                    break;
                }
            }
            if (!exists) {
                // Create a new option per select (one DOM node can only belong to one parent)
                const option = document.createElement('option');
                option.value = newSiteId;
                option.text = newSiteName;
                if (siteDetails) {
                    option.setAttribute('data-country', siteDetails.country || '');
                    option.setAttribute('data-city', siteDetails.city || '');
                    option.setAttribute('data-latitude', siteDetails.latitude || '');
                    option.setAttribute('data-longitude', siteDetails.longitude || '');
                }
                const addNewOption = select.querySelector('option[value="new_site"]');
                if (addNewOption) {
                    select.insertBefore(option, addNewOption);
                } else {
                    select.appendChild(option);
                }
            }
        });
        
        // Select the new site for the active task
        if (activeTaskIndexForSite !== null) {
            const activeSelect = document.querySelector(`select[name="work_plan[${activeTaskIndexForSite}][work_station_id]"]`);
            if (activeSelect) {
                activeSelect.value = newSiteId;
                // Trigger change to reload users (important!)
                activeSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
    }

</script>
