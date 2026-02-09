@extends('layout.layout')

@php
    $title    = 'Sites Location';
@endphp

@section('content')
{{-- CSRF for AJAX --}}
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="card h-100 p-0 radius-12">
    <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3" style="flex-wrap: nowrap;">
            <div class="d-flex align-items-center" style="gap: 0; flex-shrink: 0;">
                <div class="navbar-search d-flex align-items-center">
                    <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}"
                        placeholder="Search Name, City, Country" id="searchInput">
                    <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                </div>
                <button type="button" onclick="loadSites()" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
                    <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                </button>
            </div>
            
            {{-- Status filter (wired to JS) --}}
            <select id="statusFilter" class="form-select form-select-sm w-auto ps-3 pe-5" style="height: 40px; flex-shrink: 0;">
                <option value="">All Status</option>
                <option value="active" {{ request('status')==='active'?'selected':'' }}>Active</option>
                <option value="inactive" {{ request('status')==='inactive'?'selected':'' }}>Inactive</option>
            </select>
            
            <a href="{{ route('sites.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px; flex-shrink: 0;" title="Clear Filter">
                <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                <span>Clear Filter</span>
            </a>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#bulkImportSiteModal">
                <iconify-icon icon="lucide:upload-cloud" class="icon text-xl line-height-1"></iconify-icon>
                Import
            </button>
            <a href="{{ route('sites.create') }}"
                    class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                Add New Site
            </a>
        </div>
    </div>

    <div class="card-body p-24">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="table-responsive scroll-sm">
            <table id="sitesTable" class="table bordered-table sm-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border input-form-dark" type="checkbox">
                                </div>
                                S.L
                            </div>
                        </th>
                        <th scope="col">Name</th>
                        <th scope="col">Country</th>
                        <th scope="col">City</th>
                        <th scope="col">Address</th>

                        <th scope="col">Location</th>
                        <th scope="col">Attachments</th>
                        <th scope="col" class="text-center">Status</th>
                        <th scope="col" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody id="sitesTableBody">
                    @forelse($sites as $index => $site)
                    <tr data-site-id="{{ $site->id }}">
                        <td>
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border border-neutral-400" type="checkbox" value="{{ $site->id }}">
                                </div>
                                {{ $sites->firstItem() + $index }}
                            </div>
                        </td>
                        <td class="align-middle"><span class="fw-medium text-secondary-light">{{ $site->name }}</span></td>
                        <td class="align-middle"><span class="text-secondary-light">{{ $site->country ?? 'N/A' }}</span></td>
                            <td class="align-middle"><span class="text-secondary-light">{{ $site->city ?? 'N/A' }}</span></td>
                        <td class="align-middle"><span class="text-secondary-light">{{ $site->address ?? 'N/A' }}</span></td>

                        <td class="align-middle">
                            @if($site->latitude && $site->longitude)
                                <span class="text-secondary-light">{{ number_format($site->latitude, 6) }}, {{ number_format($site->longitude, 6) }}</span>
                            @else
                                <span class="text-secondary-light">N/A</span>
                            @endif
                        </td>
                        <td class="align-middle">
                            @if($site->attachments && count($site->attachments) > 0)
                                <span class="badge bg-primary">{{ count($site->attachments) }} file(s)</span>
                            @else
                                <span class="text-secondary-light">None</span>
                            @endif
                        </td>
                        <td class="text-center align-middle">
                            <span class="px-20 py-4 radius-4 fw-medium text-sm {{ $site->is_active ? 'bg-success-focus text-success-600 border border-success-main' : 'bg-danger-focus text-danger-600 border border-danger-main' }}">
                                {{ $site->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-center align-middle">
                            <div class="d-flex align-items-center gap-10 justify-content-center">

                                <a href="{{ route('sites.edit', $site) }}"
                                   class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">

                                    <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                </a>
                                <form method="POST" action="{{ route('sites.toggle-status', $site) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" 
                                        class="bg-{{ $site->is_active ? 'warning' : 'success' }}-focus text-{{ $site->is_active ? 'warning' : 'success' }}-600 bg-hover-{{ $site->is_active ? 'warning' : 'success' }}-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                        title="{{ $site->is_active ? 'Deactivate' : 'Activate' }}">
                                        <iconify-icon icon="mdi:{{ $site->is_active ? 'eye-off' : 'eye' }}" class="menu-icon"></iconify-icon>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <span class="text-secondary-light">No sites found</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
            <span id="paginationInfo">
                @if($sites->count() > 0)
                    Showing {{ $sites->firstItem() }} to {{ $sites->lastItem() }} of {{ $sites->total() }} entries
                @else
                    No entries found
                @endif
            </span>
            <div id="paginationLinks">
                {{ $sites->links() }}
            </div>
        </div>
    </div>
</div>

{{-- ===================== BULK IMPORT SITE MODAL ===================== --}}
<div class="modal fade" id="bulkImportSiteModal" tabindex="-1" aria-labelledby="bulkImportSiteLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-24 px-24 border-bottom">
        <div>
            <h5 class="modal-title fw-bold text-primary-900" id="bulkImportSiteLabel">Bulk Import Sites</h5>
            <p class="text-sm text-secondary-light mb-0 mt-1">Easily add multiple sites at once using an Excel template.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-32">
        <div class="row g-4">
            <!-- Left Side: Upload & Instructions -->
            <div class="col-lg-5 border-end">
                <div class="pe-lg-4">
                    <h6 class="fw-semibold text-primary-900 mb-16">1. Download Template</h6>
                    <div class="p-20 bg-neutral-50 radius-12 border border-neutral-200 mb-32">
                        <div class="d-flex align-items-center gap-3">
                            <div class="w-48-px h-48-px rounded-circle bg-success-50 text-success-600 d-flex align-items-center justify-content-center text-xl">
                                <iconify-icon icon="lucide:file-spreadsheet"></iconify-icon>
                            </div>
                            <div>
                                <h6 class="text-sm fw-semibold text-primary-900 mb-4">Excel Template</h6>
                                <p class="text-xs text-secondary-light mb-0">Contains required columns and example data.</p>
                            </div>
                            <button type="button" class="btn btn-outline-success btn-sm ms-auto d-flex align-items-center gap-2" onclick="downloadSiteTemplate()">
                                <iconify-icon icon="lucide:download"></iconify-icon> Download
                            </button>
                        </div>
                    </div>

                    <h6 class="fw-semibold text-primary-900 mb-16">2. Upload Filled File</h6>
                    <div class="upload-area p-32 border border-dashed border-primary-200 radius-12 bg-primary-50 text-center position-relative mb-24 transition-all hover-border-primary-400">
                        <input type="file" class="position-absolute top-0 start-0 w-100 h-100 opacity-0 cursor-pointer" id="importSiteFile" accept=".xlsx, .xls">
                        <div class="d-flex flex-column align-items-center justify-content-center">
                            <div class="w-64-px h-64-px rounded-circle bg-white text-primary-600 d-flex align-items-center justify-content-center text-3xl shadow-sm mb-16">
                                <iconify-icon icon="lucide:upload-cloud"></iconify-icon>
                            </div>
                            <h6 class="fw-semibold text-primary-900 mb-8">Click to upload or drag & drop</h6>
                            <p class="text-xs text-secondary-light mb-0">Supported formats: .xlsx, .xls</p>
                        </div>
                    </div>

                    <div class="alert alert-info d-flex align-items-start gap-3 radius-8 border-0 bg-info-50 text-info-800">
                        <iconify-icon icon="mdi:information-box-outline" class="text-xl mt-1"></iconify-icon>
                        <ul class="mb-0 ps-3 text-sm">
                            <li><strong>Name</strong> is required.</li>
                            <li><strong>Status</strong> defaults to 'Active'.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Right Side: Preview -->
            <div class="col-lg-7">
                <div class="d-flex justify-content-between align-items-center mb-16">
                     <h6 class="fw-semibold text-primary-900 mb-0">3. Preview & Confirm</h6>
                     <span id="previewSiteCount" class="badge bg-neutral-100 text-neutral-600 radius-pill px-12 py-6 text-xs fw-medium border border-neutral-200">
                        No file uploaded
                     </span>
                </div>

                <div class="border radius-12 overflow-hidden bg-white" style="height: 400px; position: relative;">
                    <!-- Table Preview -->
                    <div id="importSitePreview" class="table-responsive h-100 scroll-sm">
                        <table class="table table-hover table-sm mb-0 align-middle">
                            <thead class="bg-neutral-50 sticky-top z-1">
                                <tr>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase ps-20">Name</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Address</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">City</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Country</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Location</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase">Status</th>
                                    <th class="text-xs fw-semibold text-secondary-light text-uppercase text-end pe-20">Valid</th>
                                </tr>
                            </thead>
                            <tbody id="previewSiteTableBody">
                                <tr id="previewSitePlaceholder">
                                    <td colspan="7" class="text-center py-20 text-secondary-light">
                                        <div class="d-flex flex-column align-items-center justify-content-center">
                                            <iconify-icon icon="lucide:table-2" class="text-3xl mb-2 opacity-50"></iconify-icon>
                                            <span>Upload a file to preview data</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div id="importSiteErrors" class="alert alert-danger bg-danger-50 text-danger-800 border-0 radius-8 mt-16 d-flex align-items-start gap-3" style="display: none;">
                    <iconify-icon icon="lucide:alert-circle" class="text-xl mt-1 flex-shrink-0"></iconify-icon>
                    <div>
                        <h6 class="alert-heading text-sm fw-bold mb-1">Validation Issues Found</h6>
                        <ul id="errorSiteList" class="mb-0 ps-3 text-xs"></ul>
                    </div>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer border-top py-16 px-24 bg-neutral-50 radius-bottom-16">
        <button type="button" class="btn btn-outline-secondary px-20" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary px-24 d-flex align-items-center gap-2" id="executeSiteImportBtn" onclick="executeSiteImport()" disabled>
            <iconify-icon icon="lucide:check-circle"></iconify-icon> Import Data
        </button>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script src="https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js"></script>
<script>
    let importSiteData = [];

    function downloadSiteTemplate() {
        const template = [
            {
                'Name': 'Site A',
                'Address': '123rd Street, Queens, NY, United States',
                'City': 'New York',
                'Country': 'United States',
                'Notes': 'Main HQ',
                'Status': 'Active',
                'latitude': '40.7128',
                'longitude': '-74.0060'
            },
            {
                'Name': 'Site B',
                'Address': '456 London Road, Carlisle, United Kingdom',
                'City': 'Carlisle',
                'Country': 'United Kingdom',
                'Notes': 'Remote Office',
                'Status': 'Inactive',
                'latitude': '51.5074',
                'longitude': '-0.1278'
            }
        ];

        const wb = XLSX.utils.book_new();
        const ws = XLSX.utils.json_to_sheet(template);
        
        const colWidths = [
            { wch: 25 }, // Name
            { wch: 30 }, // Address
            { wch: 15 }, // City
            { wch: 15 }, // Country
            { wch: 20 }, // Notes
            { wch: 10 }  // Status
        ];
        ws['!cols'] = colWidths;

        XLSX.utils.book_append_sheet(wb, ws, "Sites");
        XLSX.writeFile(wb, "Sites_Import_Template.xlsx");
    }

    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('importSiteFile');
        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (!file) return;

                const reader = new FileReader();
                reader.onload = function(e) {
                    try {
                        const data = new Uint8Array(e.target.result);
                        const workbook = XLSX.read(data, { type: 'array' });
                        const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                        const jsonData = XLSX.utils.sheet_to_json(firstSheet);

                        processSiteImportFile(jsonData);
                    } catch (error) {
                        console.error('Error parsing file:', error);
                        alert('Failed to parse Excel file.');
                    }
                };
                reader.readAsArrayBuffer(file);
            });
        }
    });

    async function processSiteImportFile(data) {
        importSiteData = [];
        const previewBody = document.getElementById('previewSiteTableBody');
        const errorDiv = document.getElementById('importSiteErrors');
        const errorList = document.getElementById('errorSiteList');
        const executeBtn = document.getElementById('executeSiteImportBtn');
        
        previewBody.innerHTML = '';
        errorDiv.style.display = 'none';
        errorList.innerHTML = '';
        
        // Show loading state
        previewBody.innerHTML = `
            <tr id="previewSiteLoading">
                <td colspan="7" class="text-center py-20 text-primary-600">
                    <div class="d-flex flex-column align-items-center justify-content-center">
                        <span class="spinner-border text-primary mb-2" role="status"></span>
                        <span>Processing file and fetching coordinates...</span>
                        <small class="text-secondary-light mt-1">This may take a moment for larger files.</small>
                    </div>
                </td>
            </tr>`;
        
        let hasErrors = false;
        
        if (data.length === 0) {
            previewBody.innerHTML = `
                <tr id="previewSitePlaceholder">
                    <td colspan="7" class="text-center py-20 text-secondary-light">
                        <div class="d-flex flex-column align-items-center justify-content-center">
                            <iconify-icon icon="lucide:table-2" class="text-3xl mb-2 opacity-50"></iconify-icon>
                            <span>No data found in file</span>
                        </div>
                    </td>
                </tr>`;
            executeBtn.disabled = true;
            return;
        }

        // Initialize Geocoder if not already available
        // Use window.geocoder to check global scope safely
        if ((typeof geocoder === 'undefined' || !geocoder) && typeof google !== 'undefined' && google.maps) {
            console.log('Initializing Geocoder for Import...');
            window.geocoder = new google.maps.Geocoder();
        } else if (typeof google === 'undefined') {
            console.error('Google Maps API not loaded. Cannot geocode.');
        }

        // Process rows sequentially to respect API limits
        const rowsFragment = document.createDocumentFragment();
        
        for (let index = 0; index < data.length; index++) {
            const row = data[index];
            
            // Map columns
            const name = row['Name'] || row['name'] || '';
            const address = row['Address'] || row['address'] || '';
            const city = row['City'] || row['city'] || '';
            const country = row['Country'] || row['country'] || '';
            const notes = row['Notes'] || row['notes'] || '';
            const status = row['Status'] || row['status'] || 'Active';
            
            // Robust check for Latitude and Longitude with various casing
            let lat = row['Latitude'] || row['latitude'] || row['LATITUDE'] || row['lat'] || '';
            let lng = row['Longitude'] || row['longitude'] || row['LONGITUDE'] || row['lng'] || '';
            
            let geocoded = false;

            // If coordinates are missing but address is present, try to geocode
            if ((!lat || !lng) && address) {
                try {
                   // ... existing geocoding logic (omitted for brevity in replacement, but kept in actual file) ...
                   // (Wait, I need to keep the logic I just added. I'll include it fully below)
                   
                   console.log(`Processing row ${index}: ${address}`);
                    // Small delay to prevent rate limiting
                    await new Promise(r => setTimeout(r, 300)); 
                    
                    let result = null;

                    // Method 1: Try Geocoding API
                    if (typeof window.geocoder !== 'undefined') {
                        result = await new Promise((resolve) => {
                            const geocodeRequest = { address: address };
                             if (country) geocodeRequest.componentRestrictions = { country: country };
    
                            window.geocoder.geocode(geocodeRequest, (results, status) => {
                                if (status === 'OK' && results[0]) {
                                    resolve({ lat: results[0].geometry.location.lat(), lng: results[0].geometry.location.lng() });
                                } else {
                                    resolve(null);
                                }
                            });
                        });
                    }

                    // Method 2: Fallback to Places API
                    if (!result && typeof google.maps.places !== 'undefined') {
                         result = await new Promise((resolve) => {
                            const dummyDiv = document.createElement('div');
                            const service = new google.maps.places.PlacesService(dummyDiv);
                            const request = {
                                query: address + (city ? `, ${city}` : '') + (country ? `, ${country}` : ''),
                                fields: ['name', 'geometry'],
                            };
                            service.findPlaceFromQuery(request, (results, status) => {
                                if (status === google.maps.places.PlacesServiceStatus.OK && results && results[0]) {
                                    resolve({ lat: results[0].geometry.location.lat(), lng: results[0].geometry.location.lng() });
                                } else {
                                    resolve(null);
                                }
                            });
                         });
                    }
    
                    if (result) {
                        lat = result.lat.toFixed(6);
                        lng = result.lng.toFixed(6);
                        geocoded = true;
                    }
                } catch (e) {
                    console.error('Geocoding exception for row ' + index, e);
                }
            }
            
            let invalidReason = [];
            if (!name) invalidReason.push('Name missing');
            if (!address) invalidReason.push('Address missing');
            
            const isValid = invalidReason.length === 0;
            
            importSiteData.push({
                name: name,
                address: address,
                city: city,
                country: country,
                notes: notes,
                status: status,
                latitude: lat,
                longitude: lng
            });
            
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><span class="fw-medium text-primary-900">${name || '<span class="text-danger">Missing</span>'}</span></td>
                <td>${address || '<span class="text-danger">Missing</span>'}</td>
                <td>${city}</td>
                <td>${country}</td>
                <td>
                    ${(lat && lng) 
                        ? (geocoded 
                            ? '<span class="d-flex align-items-center gap-1 text-success-600"><iconify-icon icon="mdi:map-marker-check" class="text-lg"></iconify-icon> <small>Auto</small></span>' 
                            : '<iconify-icon icon="mdi:map-marker" class="text-success-600"></iconify-icon>') 
                        : '-'}
                </td>
                <td><span class="badge ${status.toLowerCase() === 'active' ? 'bg-success-50 text-success-600' : 'bg-neutral-50 text-neutral-600'}">${status}</span></td>
                <td class="text-end">
                    ${isValid 
                        ? '<span class="badge bg-success-50 text-success-600 border border-success-100">Valid</span>' 
                        : `<span class="badge bg-danger-50 text-danger-600 border border-danger-100" title="${invalidReason.join(', ')}">Invalid</span>`}
                </td>
            `;
            rowsFragment.appendChild(tr);
            
            if (!isValid) hasErrors = true;
        }

        // Clear loading spinner explicitly
        previewBody.innerHTML = '';
        // Append all rows
        previewBody.appendChild(rowsFragment);
        console.log(`Appended ${importSiteData.length} rows to table.`);

        document.getElementById('previewSiteCount').textContent = `${importSiteData.length} records found`;
        executeBtn.disabled = hasErrors || importSiteData.length === 0;
        
        if (hasErrors) {
            errorDiv.style.display = 'block';
            errorList.innerHTML = '<li>Some rows have missing names. Please correct the file.</li>';
        }
    }

    function executeSiteImport() {
        const btn = document.getElementById('executeSiteImportBtn');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Importing...';

        fetch('{{ route("sites.bulk-import") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ sites: importSiteData })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let message = `Imported ${data.imported_count} sites successfully.`;
                if (data.skipped_count > 0) {
                    message += ` ${data.skipped_count} duplicates were skipped.`;
                }
                alert(message);
                window.location.reload();
            } else {
                throw new Error(data.message || 'Import failed');
            }
        })
        .catch(error => {
            console.error('Import error:', error);
            alert('Error: ' + (error.message || 'Failed to import sites.'));
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }
</script>
@endpush

{{-- ===================== ADD SITE MODAL ===================== --}}
<div class="modal fade" id="addSiteModal" tabindex="-1" aria-labelledby="addSiteLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-5" id="addSiteLabel">Add New Site</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="addSiteForm" action="{{ route('sites.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
          <div class="row">
            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control radius-8" name="name" required>
            </div>
            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country</label>
                <select id="country_select" class="form-select radius-8">
                    <option value="">Select Country</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->name }}" data-id="{{ $country->id }}">{{ $country->name }}</option>
                    @endforeach
                </select>
                <input type="hidden" name="country" id="country_input">
            </div>

            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">City</label>
                <select id="city_select" class="form-select radius-8">
                    <option value="">Select City</option>
                </select>
                <input type="hidden" name="city" id="city_input">
            </div>

            {{-- Location Search and Map Section --}}
            <div class="col-12 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">
                    Location Search <span class="text-danger">*</span>
                    <small class="text-muted">(Search for location or click on map to set coordinates)</small>
                </label>
                <gmp-place-autocomplete 
                    id="locationSearch" 
                    class="form-control radius-8" 
                    placeholder="Search for location (e.g., New York, London, etc.)"
                    style="width: 100%;">
                </gmp-place-autocomplete>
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
                        <gmp-place-autocomplete 
                            id="mapSearchInput" 
                            class="form-control radius-8 shadow-sm" 
                            placeholder="Search location on map..."
                            style="width: 100%;">
                        </gmp-place-autocomplete>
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
                <input type="number" id="latitudeInput" class="form-control radius-8" name="latitude" step="any" min="-90" max="90" placeholder="Auto-filled from map" required readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="col-md-6 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Longitude <span class="text-danger">*</span></label>
                <input type="number" id="longitudeInput" class="form-control radius-8" name="longitude" step="any" min="-180" max="180" placeholder="Auto-filled from map" required readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="col-12 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Address <span class="text-danger">*</span></label>
                <textarea id="addressInput" class="form-control radius-8" name="address" rows="2" required placeholder=""></textarea>
            </div>

           


            <div class="col-12 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Notes</label>
                <textarea class="form-control radius-8" name="notes" rows="3" placeholder="Additional notes about the site"></textarea>
            </div>

            <div class="col-12 mb-20">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8">Attachments</label>
                <input type="file" class="form-control radius-8" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx">
                <small class="text-muted">You can select multiple files. Max size: 10MB per file. Allowed types: JPG, PNG, PDF, DOC, DOCX, XLS, XLSX</small>
            </div>

            <div class="col-md-6 mb-12">
                <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Status</label>
                <div class="d-flex align-items-center flex-wrap gap-28">
                    <div class="form-check checked-success d-flex align-items-center gap-2">
                        <input class="form-check-input" type="radio" name="status" id="add_status_active" value="active" checked>
                        <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="add_status_active">
                            <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Active
                        </label>
                    </div>
                    <div class="form-check checked-danger d-flex align-items-center gap-2">
                        <input class="form-check-input" type="radio" name="status" id="add_status_inactive" value="inactive">
                        <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="add_status_inactive">
                            <span class="w-8-px h-8-px bg-danger-600 rounded-circle"></span> Inactive
                        </label>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
                <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">Add Site</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
console.log('📜 Script file loaded - Sites Page');

(function() {
    console.log('🚀 IIFE Started');
    
    function initSitesPage() {
        console.log('🔧 Initializing sites page...');
        
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
        let searchTimeout = null;

        const $searchInput   = document.getElementById('searchInput');
        const $statusFilter  = document.getElementById('statusFilter');
        const $tbody         = document.getElementById('sitesTableBody');
        const $paginationInfo= document.getElementById('paginationInfo');

        // Check if elements exist
        console.log('Elements check:', {
            searchInput: !!$searchInput,
            statusFilter: !!$statusFilter,
            tbody: !!$tbody,
            paginationInfo: !!$paginationInfo
        });

        if (!$statusFilter) {
            console.error('❌ Status filter element not found!');
            return;
        }
        if (!$searchInput) {
            console.error('❌ Search input element not found!');
            return;
        }
        if (!$tbody) {
            console.error('❌ Table body element not found!');
            return;
        }

    // Load sites function (define first)
    function loadSites() {
        const searchValue = $searchInput ? $searchInput.value.trim() : '';
        const statusValue = $statusFilter ? $statusFilter.value : '';
        
        console.log('🔍 Loading sites with params:', { 
            q: searchValue, 
            status: statusValue,
            searchLength: searchValue.length,
            statusLength: statusValue.length
        });
        
        const params = new URLSearchParams();
        if (searchValue) {
            params.append('q', searchValue);
        }
        if (statusValue) {
            params.append('status', statusValue);
        }

        const url = '{{ route('sites.index') }}' + (params.toString() ? '?' + params.toString() : '');
        console.log('🌐 Fetching URL:', url);
        console.log('📋 URL Params:', params.toString());
        fetch(url, {
            headers: { 
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.includes("application/json")) {
                return response.json();
            } else {
                throw new Error("Response is not JSON");
            }
        })
        .then(res => {
            console.log('📦 Full Response received:', JSON.stringify(res, null, 2));
            console.log('📦 Response type:', typeof res);
            console.log('📦 Response keys:', Object.keys(res || {}));
            
            if (!res || !res.success) {
                console.error('❌ Response not successful:', res);
                showAlert('error', res?.message || 'Failed to fetch sites');
                return;
            }
            
            // Handle response format - sites can be array or pagination object with data property
            let sitesArray = [];
            if (res.sites) {
                if (Array.isArray(res.sites)) {
                    // Direct array format
                    sitesArray = res.sites;
                } else if (res.sites.data && Array.isArray(res.sites.data)) {
                    // Pagination object format - extract data array
                    sitesArray = res.sites.data;
                    console.log('📊 Extracted sites from pagination object, count:', sitesArray.length);
                } else if (res.sites.current_page !== undefined) {
                    // Pagination object without data property (shouldn't happen but handle it)
                    sitesArray = [];
                    console.warn('⚠️ Sites is pagination object but no data property found');
                }
            }
            
            // Get pagination from res.pagination or extract from res.sites if it's a paginator
            let paginationData = {};
            if (res.pagination) {
                paginationData = res.pagination;
            } else if (res.sites && !Array.isArray(res.sites) && res.sites.current_page !== undefined) {
                paginationData = {
                    from: res.sites.from || null,
                    to: res.sites.to || null,
                    total: res.sites.total || 0,
                    current_page: res.sites.current_page || 1,
                    last_page: res.sites.last_page || 1,
                    per_page: res.sites.per_page || 10
                };
            }
            
            console.log('✅ Sites array length:', sitesArray.length);
            console.log('✅ First site:', sitesArray[0]);
            console.log('✅ Pagination data:', paginationData);
            
            if (sitesArray.length === 0) {
                console.log('⚠️ No sites in response array');
            }
            
            renderTable(sitesArray, paginationData);
            renderPaginationInfo(paginationData);
        })
        .catch(error => {
            console.error('Error loading sites:', error);
            showAlert('error', 'Failed to fetch sites');
        });
    }

    // Debounced search
    if ($searchInput) {
        console.log('✅ Attaching search input event');
        $searchInput.addEventListener('input', function() {
            const searchValue = this.value.trim();
            console.log('🔍 Search input changed:', searchValue);
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                console.log('⏰ Search timeout triggered, loading sites...');
                if (searchValue === '' && !$statusFilter.value) {
                    // If both search and filter are empty, reload page to show all data
                    console.log('🔄 Both search and filter empty, reloading page...');
                    window.location.href = '{{ route('sites.index') }}';
                } else {
                    loadSites();
                }
            }, 500);
        });
        
        $searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchTimeout);
                const searchValue = this.value.trim();
                if (searchValue === '' && !$statusFilter.value) {
                    window.location.href = '{{ route('sites.index') }}';
                } else {
                    loadSites();
                }
            }
        });
    } else {
        console.error('❌ Search input not found!');
    }

    // Filter change - trigger immediately
    if ($statusFilter) {
        console.log('✅ Status filter element found, attaching events');
        console.log('Current status filter value:', $statusFilter.value);
        
        // Primary change event
        $statusFilter.onchange = function(e) {
            const statusValue = this.value;
            console.log('🔄 Status filter CHANGED to:', statusValue);
            console.log('Event type:', e.type);
            if (statusValue === '' && !$searchInput.value.trim()) {
                // If both are empty, reload page
                console.log('🔄 Both filter and search empty, reloading page...');
                window.location.href = '{{ route('sites.index') }}';
            } else {
                loadSites();
            }
        };
        
        // Also addEventListener as backup
        $statusFilter.addEventListener('change', function(e) {
            const statusValue = this.value;
            console.log('🔄 Status filter CHANGED (addEventListener) to:', statusValue);
            if (statusValue === '' && !$searchInput.value.trim()) {
                window.location.href = '{{ route('sites.index') }}';
            } else {
                loadSites();
            }
        });
    } else {
        console.error('❌ Cannot attach event to statusFilter - element not found');
    }
    
    // Test if loadSites is accessible
    window.testLoadSites = function() {
        console.log('Testing loadSites function...');
        loadSites();
    };
    
    console.log('✅ All event listeners attached. Test with: window.testLoadSites()');

    // Add form submit (AJAX)
    document.getElementById('addSiteForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch(this.action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf },
            body: formData
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                document.querySelector('#addSiteModal .btn-close').click();
                this.reset();
                loadSites();
                showAlert('success', res.message);
            } else {
                showAlert('error', res.message || 'Error creating site');
            }
        })
        .catch(() => showAlert('error', 'Error creating site'));
    });

    function renderTable(sites, pagination) {
        console.log('🎨 Rendering table with', sites.length, 'sites');
        console.log('Pagination:', pagination);
        
        $tbody.innerHTML = '';
        if (!sites || !sites.length) {
            console.log('⚠️ No sites to render');
            $tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center py-4">
                        <span class="text-secondary-light">No sites found</span>
                    </td>
                </tr>
            `;
            return;
        }

        const startIndex = pagination && pagination.from ? pagination.from - 1 : 0;
        
        sites.forEach((site, index) => {
            const serialNumber = startIndex + index + 1;
            const statusClass = site.is_active
                ? 'bg-success-focus text-success-600 border border-success-main'
                : 'bg-danger-focus text-danger-600 border border-danger-main';
            const statusText = site.is_active ? 'Active' : 'Inactive';
            const locationText = (site.latitude && site.longitude)
                ? `${parseFloat(site.latitude).toFixed(6)}, ${parseFloat(site.longitude).toFixed(6)}`
                : 'N/A';
            const attachmentsCount = (site.attachments || []).length;
            const attachmentsHtml = attachmentsCount > 0
                ? `<span class="badge bg-primary">${attachmentsCount} file(s)</span>`
                : '<span class="text-secondary-light">None</span>';

            $tbody.insertAdjacentHTML('beforeend', `
                <tr data-site-id="${site.id}">
                    <td>
                        <div class="d-flex align-items-center gap-10">
                            <div class="form-check style-check d-flex align-items-center">
                                <input class="form-check-input radius-4 border border-neutral-400" type="checkbox" value="${site.id}">
                            </div>
                            ${serialNumber}
                        </div>
                    </td>
                    <td class="align-middle"><span class="fw-medium text-secondary-light">${escapeHtml(site.name || '')}</span></td>
                    <td class="align-middle"><span class="text-secondary-light">${escapeHtml(site.country || 'N/A')}</span></td>
                    <td class="align-middle"><span class="text-secondary-light">${escapeHtml(site.city || 'N/A')}</span></td>
                    <td class="align-middle"><span class="text-secondary-light">${escapeHtml(site.address || 'N/A')}</span></td>
                    <td class="align-middle"><span class="text-secondary-light">${locationText}</span></td>
                    <td class="align-middle">${attachmentsHtml}</td>
                    <td class="text-center align-middle">
                        <span class="px-20 py-4 radius-4 fw-medium text-sm ${statusClass}">
                            ${statusText}
                        </span>
                    </td>
                    <td class="text-center align-middle">
                        <div class="d-flex align-items-center gap-10 justify-content-center">

                            <a href="${site.edit_url}"
                               class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">

                                <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                            </a>
                            <form method="POST" action="${site.toggle_status_url || '/dashboard/sites/' + site.id + '/toggle-status'}" class="d-inline">
                                <input type="hidden" name="_token" value="${csrf}">
                                <input type="hidden" name="_method" value="PATCH">
                                <button type="submit" 
                                    class="bg-${site.is_active ? 'warning' : 'success'}-focus text-${site.is_active ? 'warning' : 'success'}-600 bg-hover-${site.is_active ? 'warning' : 'success'}-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                    title="${site.is_active ? 'Deactivate' : 'Activate'}">
                                    <iconify-icon icon="mdi:${site.is_active ? 'eye-off' : 'eye'}" class="menu-icon"></iconify-icon>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            `);
        });
    }


    function renderPaginationInfo(p) {
        if (!p || !p.total) {
            $paginationInfo.textContent = 'No entries found';
            return;
        }
        $paginationInfo.textContent = `Showing ${p.from} to ${p.to} of ${p.total} entries`;
    }

    function showAlert(type, message) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const html = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                ${escapeHtml(message || '')}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        document.querySelectorAll('.alert').forEach(a => a.remove());
        document.querySelector('.card').insertAdjacentHTML('beforebegin', html);
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(a => a.remove());
        }, 5000);
    }

    function escapeHtml(s) {
        return (s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }
    
    console.log('✅ All functions initialized');
    } // End of initSitesPage function
    
    // Try multiple initialization methods
    console.log('📜 Script executing, document.readyState:', document.readyState);
    
    // Don't load sites on initial page load - data is already rendered from server
    // Only attach event listeners
    if (document.readyState === 'loading') {
        console.log('⏳ DOM still loading, waiting for DOMContentLoaded...');
        document.addEventListener('DOMContentLoaded', function() {
            console.log('✅ DOM loaded, attaching event listeners only');
            initSitesPage();
        });
    } else {
        console.log('✅ DOM already loaded, attaching event listeners');
        initSitesPage();
    }
    
    // Fallback: also try on window load
    window.addEventListener('load', function() {
        console.log('🪟 Window load event fired');
        if (!window.sitesPageInitialized) {
            console.log('🔄 Attaching event listeners from window load');
            initSitesPage();
            window.sitesPageInitialized = true;
        }
    });
})();
</script>
@endpush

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
    /* Style for PlaceAutocompleteElement web component */
    gmp-place-autocomplete {
        display: block !important;
        width: 100% !important;
        position: relative;
        z-index: 1;
    }
    gmp-place-autocomplete input {
        width: 100% !important;
        padding: 10px 15px !important;
        border: 1px solid #ddd !important;
        border-radius: 8px !important;
        font-size: 14px !important;
        background: white !important;
    }
    gmp-place-autocomplete input:focus {
        outline: none !important;
        border-color: #0d6efd !important;
        box-shadow: 0 2px 8px rgba(13, 110, 253, 0.2) !important;
    }
    /* Ensure map search box is visible */
    #mapSearchBox gmp-place-autocomplete {
        z-index: 10000 !important;
    }
</style>
@endpush

@push('scripts')
<!-- Google Maps API -->
@php
    $googleMapsApiKey = env('GOOGLE_MAPS_API_KEY', '');
@endphp

@if($googleMapsApiKey)
<!-- 
    ============================================
    REQUIRED GOOGLE CLOUD APIs TO ENABLE:
    ============================================
    
    1. Maps JavaScript API
       - Required for displaying the map
    
    2. Places API ⚠️ (THIS IS THE ONE CAUSING YOUR ERROR)
       - Required for location autocomplete/search
       - Enable at: https://console.cloud.google.com/apis/library/places-backend.googleapis.com
    
    3. Geocoding API
       - Required for reverse geocoding (converting coordinates to addresses)
       - Enable at: https://console.cloud.google.com/apis/library/geocoding-backend.googleapis.com
    
    Enable all APIs at: https://console.cloud.google.com/apis/library
    
    After enabling, also check API key restrictions:
    https://console.cloud.google.com/apis/credentials
    ============================================
-->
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
    // Default center (can be changed based on user's location or default location)
    const defaultCenter = { lat: 0, lng: 0 };
    
    // Initialize map
    map = new google.maps.Map(document.getElementById('map'), {
        center: defaultCenter,
        zoom: 2,
        mapTypeControl: true,
        streetViewControl: true,
        fullscreenControl: true
    });

    geocoder = new google.maps.Geocoder();

    // Initialize PlaceAutocompleteElement for map search (new API)
    try {
        const mapSearchInput = document.getElementById('mapSearchInput');
        const mapSearchBoxDiv = document.getElementById('mapSearchBox');
        
        // Ensure map search box is visible
        if (mapSearchBoxDiv) {
            mapSearchBoxDiv.style.display = 'block';
            mapSearchBoxDiv.style.visibility = 'visible';
            console.log('Map search box found and made visible');
        } else {
            console.error('Map search box element not found');
        }
        
        if (mapSearchInput && typeof google !== 'undefined' && typeof google.maps !== 'undefined' && typeof google.maps.places !== 'undefined') {
            console.log('Initializing map search box...');
            // Wait for the web component to be defined
            if (customElements.get('gmp-place-autocomplete')) {
                initializeMapSearchBox(mapSearchInput);
            } else {
                // Wait for the component to be defined
                customElements.whenDefined('gmp-place-autocomplete').then(() => {
                    console.log('PlaceAutocompleteElement defined, initializing map search...');
                    initializeMapSearchBox(mapSearchInput);
                }).catch(error => {
                    console.error('Failed to load PlaceAutocompleteElement:', error);
                    if (mapSearchBoxDiv) {
                        mapSearchBoxDiv.style.display = 'none';
                    }
                });
            }
        } else {
            console.error('Map search input or Google Maps not available');
        }
    } catch (error) {
        console.error('Map PlaceAutocompleteElement Error:', error);
        // Hide search box if it fails
        const mapSearchBoxDiv = document.getElementById('mapSearchBox');
        if (mapSearchBoxDiv) {
            mapSearchBoxDiv.style.display = 'none';
        }
    }

    function initializeMapSearchBox(mapSearchInput) {
        // PlaceAutocompleteElement works with minimal configuration
        // Most properties are set via HTML attributes or are not needed
        // The component will work with default settings

        console.log('Initializing map search box...');

        // Listen for place selection
        mapSearchInput.addEventListener('gmp-placeselect', function(event) {
            console.log('Map search place selected event triggered:', event);
            const place = event.place;
            console.log('Place object:', place);

            if (!place || !place.geometry || !place.geometry.location) {
                console.log("Returned place contains no geometry");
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

            console.log('Updating map to:', lat, lng);

            // Clear out the old markers
            function downloadTemplate() {
        const headers = ["Name", "Address", "City", "Country", "Notes", "Status", "Latitude", "Longitude"];
        const data = [
            ["Example Site", "123 Main St, New York, United States", "New York", "United States", "Main headquarters", "Active", "40.7128", "-74.0060"],
            ["Project Alpha", "456 Oak Ave, London, United Kingdom", "London", "United Kingdom", "Secondary site", "Inactive", "51.5074", "-0.1278"]
        ];
            // Create a marker for the place
            marker = new google.maps.Marker({
                map: map,
                position: { lat: lat, lng: lng },
                draggable: true,
                animation: google.maps.Animation.DROP,
                title: place.name || place.formattedAddress || ''
            });

            // Update coordinates
            updateCoordinates(lat, lng);
            
            // Update address (try both property names for compatibility)
            const addressValue = place.formattedAddress || place.formatted_address || '';
            const addressInput = document.getElementById('addressInput');
            if (addressInput) {
                addressInput.value = addressValue;
            }
            
            // Update location search input
            const locationSearchInput = document.getElementById('locationSearch');
            if (locationSearchInput) {
                locationSearchInput.value = place.name || addressValue;
            }
            
            // Extract location details (try both property names)
            const addressComponents = place.addressComponents || place.address_components;
            if (addressComponents) {
                extractLocationDetails(addressComponents);
            }

            // Center map on the place with animation
            if (place.geometry.viewport) {
                map.fitBounds(place.geometry.viewport);
                google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
                    if (map.getZoom() > 15) {
                        map.setZoom(15);
                    }
                });
            } else {
                map.setCenter({ lat: lat, lng: lng });
                map.setZoom(15);
            }

            // Add marker drag listener
            marker.addListener('dragend', function(event) {
                const newLat = event.latLng.lat();
                const newLng = event.latLng.lng();
                updateCoordinates(newLat, newLng);

                // Reverse geocode
                geocoder.geocode({ location: event.latLng }, function(results, status) {
                    if (status === 'OK' && results[0]) {
                        const addressInput = document.getElementById('addressInput');
                        if (addressInput) {
                            addressInput.value = results[0].formatted_address;
                        }
                        extractLocationDetails(results[0].address_components);
                    }
                });
            });

            console.log('Map updated successfully from map search');
        });
    }

    // Initialize PlaceAutocompleteElement for location search (new API)
    try {
        const locationSearchInput = document.getElementById('locationSearch');
        if (locationSearchInput && typeof google !== 'undefined' && typeof google.maps !== 'undefined' && typeof google.maps.places !== 'undefined') {
            // Wait for the web component to be defined
            if (customElements.get('gmp-place-autocomplete')) {
                initializeLocationSearch(locationSearchInput);
            } else {
                // Wait for the component to be defined
                customElements.whenDefined('gmp-place-autocomplete').then(() => {
                    initializeLocationSearch(locationSearchInput);
                }).catch(error => {
                    console.error('Failed to load PlaceAutocompleteElement:', error);
                    const errorMsg = 'Places API is not available. Please enable Places API in Google Cloud Console.';
                    showApiError(errorMsg);
                });
            }
        } else {
            throw new Error('Places API not available');
        }
    } catch (error) {
        console.error('Places API Error:', error);
        const errorMsg = error.message && error.message.includes('ApiTargetBlockedMapError') 
            ? 'Places API is not enabled for your API key. Please enable Places API in Google Cloud Console.'
            : 'Places API error: ' + error.message;
        showApiError(errorMsg);
    }

    function initializeLocationSearch(locationSearchInput) {
        // PlaceAutocompleteElement works with minimal configuration
        // Most properties are set via HTML attributes or are not needed
        // The component will work with default settings

        console.log('Initializing location search...');

        // Listen for place selection
        locationSearchInput.addEventListener('gmp-placeselect', function(event) {
            console.log('Location selected event triggered:', event);
            const place = event.place;
            console.log('Place object:', place);
            
            if (!place || !place.geometry || !place.geometry.location) {
                console.error('No place geometry available');
                alert('No details available for the selected location');
                return;
            }

            // Ensure map is available
            if (!map) {
                console.error('Map is not initialized');
                alert('Map is not initialized. Please wait for the map to load.');
                return;
            }

            const location = place.geometry.location;
            const lat = typeof location.lat === 'function' ? location.lat() : location.lat;
            const lng = typeof location.lng === 'function' ? location.lng() : location.lng;

            console.log('Updating map to:', lat, lng);

            // Clear existing marker
            if (marker) {
                marker.setMap(null);
                marker = null;
            }

            // Create new marker
            marker = new google.maps.Marker({
                position: { lat: lat, lng: lng },
                map: map,
                draggable: true,
                animation: google.maps.Animation.DROP,
                title: place.name || place.formattedAddress || ''
            });

            // Set map center and zoom with animation
            if (place.geometry.viewport) {
                map.fitBounds(place.geometry.viewport);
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
            
            // Update address (try both property names for compatibility)
            const addressValue = place.formattedAddress || place.formatted_address || '';
            const addressInput = document.getElementById('addressInput');
            if (addressInput) {
                addressInput.value = addressValue;
            }
            
            // Update map search input
            const mapSearchInput = document.getElementById('mapSearchInput');
            if (mapSearchInput) {
                mapSearchInput.value = place.name || addressValue;
            }
            
            // Try to extract country and city from address components (try both property names)
            const addressComponents = place.addressComponents || place.address_components;
            if (addressComponents) {
                extractLocationDetails(addressComponents);
            }

            // Add marker drag listener
            marker.addListener('dragend', function(event) {
                const newLat = event.latLng.lat();
                const newLng = event.latLng.lng();
                updateCoordinates(newLat, newLng);

                // Reverse geocode
                geocoder.geocode({ location: event.latLng }, function(results, status) {
                    if (status === 'OK' && results[0]) {
                        const addressInput = document.getElementById('addressInput');
                        if (addressInput) {
                            addressInput.value = results[0].formatted_address;
                        }
                        extractLocationDetails(results[0].address_components);
                    }
                });
            });

            console.log('Map updated successfully');
        });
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
                        extractLocationDetails(results[0].address_components);
                    }
                });
            });
        }
    });

    // Try to get user's current location
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                const userLocation = {
                    lat: position.coords.latitude,
                    lng: position.coords.longitude
                };
                map.setCenter(userLocation);
                map.setZoom(10);
            },
            function() {
                // If geolocation fails, use default center
                console.log('Geolocation not available');
            }
        );
    }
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

    // Update country dropdown if found
    if (country) {
        const countrySelect = document.getElementById('country_select');
        if (countrySelect) {
            for (let i = 0; i < countrySelect.options.length; i++) {
                if (countrySelect.options[i].text === country) {
                    $(countrySelect).val(countrySelect.options[i].value).trigger('change');
                    break;
                }
            }
        }
    }

    // Update city dropdown if found
    if (city) {
        setTimeout(() => {
            const citySelect = document.getElementById('city_select');
            if (citySelect) {
                for (let i = 0; i < citySelect.options.length; i++) {
                    if (citySelect.options[i].text === city) {
                        $(citySelect).val(citySelect.options[i].value).trigger('change');
                        break;
                    }
                }
            }
        }, 1000); // Wait for cities to load
    }
}

// Ensure map search box is visible when modal is shown
document.getElementById('addSiteModal').addEventListener('shown.bs.modal', function() {
    // Ensure map search box is visible
    const mapSearchBoxDiv = document.getElementById('mapSearchBox');
    if (mapSearchBoxDiv) {
        mapSearchBoxDiv.style.display = 'block';
        mapSearchBoxDiv.style.visibility = 'visible';
        mapSearchBoxDiv.style.zIndex = '9999';
        console.log('Map search box made visible on modal show');
    }
    
    // Re-initialize map search if needed
    setTimeout(function() {
        const mapSearchInput = document.getElementById('mapSearchInput');
        if (mapSearchInput && map && typeof google !== 'undefined' && typeof google.maps !== 'undefined' && typeof google.maps.places !== 'undefined') {
            if (customElements.get('gmp-place-autocomplete')) {
                // Check if already initialized
                if (!mapSearchInput.hasAttribute('data-initialized')) {
                    initializeMapSearchBox(mapSearchInput);
                    mapSearchInput.setAttribute('data-initialized', 'true');
                }
            }
        }
    }, 500);
});

// Reset map when modal is closed
document.getElementById('addSiteModal').addEventListener('hidden.bs.modal', function() {
    // Reset form fields - web components need to reset their value property
    const locationSearch = document.getElementById('locationSearch');
    if (locationSearch) {
        locationSearch.value = '';
        // Also reset the internal input if it exists
        const locationInput = locationSearch.querySelector('input');
        if (locationInput) {
            locationInput.value = '';
        }
    }
    
    const mapSearchInput = document.getElementById('mapSearchInput');
    if (mapSearchInput) {
        mapSearchInput.value = '';
        // Also reset the internal input if it exists
        const mapInput = mapSearchInput.querySelector('input');
        if (mapInput) {
            mapInput.value = '';
        }
    }
    
    document.getElementById('latitudeInput').value = '';
    document.getElementById('longitudeInput').value = '';
    document.getElementById('addressInput').value = '';
    
    // Remove marker
    if (marker) {
        marker.setMap(null);
        marker = null;
    }
    
    // Reset map to default
    if (map) {
        map.setCenter({ lat: 0, lng: 0 });
        map.setZoom(2);
    }
});

// Country and City Dropdown Handler for Add Site Form
document.addEventListener('DOMContentLoaded', function() {
    const countrySelect = document.getElementById('country_select');
    const citySelect = document.getElementById('city_select');
    const countryInput = document.getElementById('country_input');
    const cityInput = document.getElementById('city_input');
    const addSiteForm = document.getElementById('addSiteForm');
    const addSiteModal = document.getElementById('addSiteModal');

    // When country changes
    if (countrySelect) {
        countrySelect.addEventListener('change', function() {
            const countryName = this.value;
            const selectedOption = this.options[this.selectedIndex];
            const countryId = selectedOption ? selectedOption.getAttribute('data-id') : null;
            
            // Update hidden input with country name
            countryInput.value = countryName;
            
            // Reset city dropdown and hidden input
            citySelect.innerHTML = '<option value="">Select City</option>';
            cityInput.value = '';
            
            // If country is selected, load cities
            if (countryId) {
                citySelect.disabled = true;
                citySelect.innerHTML = '<option value="">Loading cities...</option>';
                
                fetch(`{{ url('dashboard/location-management/cities/country') }}/${countryId}`)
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
                    })
                    .catch(error => {
                        console.error('Error loading cities:', error);
                        citySelect.innerHTML = '<option value="">Error loading cities</option>';
                        citySelect.disabled = false;
                    });
            } else {
                citySelect.disabled = true;
            }
        });
    }

    // When city changes
    if (citySelect) {
        citySelect.addEventListener('change', function() {
            cityInput.value = this.value;
        });
    }

    // Reset dropdowns when modal is hidden
    if (addSiteModal) {
        addSiteModal.addEventListener('hidden.bs.modal', function() {
            if (countrySelect) {
                $(countrySelect).val(null).trigger('change');
            }
            if (citySelect) {
                citySelect.innerHTML = '<option value="">Select City</option>';
                $(citySelect).val(null).trigger('change');
            }
            countryInput.value = '';
            cityInput.value = '';
        });
    }
});
</script>
@endpush
