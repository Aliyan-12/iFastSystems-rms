@extends('layout.layout')

@php
    $title='Manage Countries';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
                <div class="d-flex align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center" style="gap: 0;">
                        <form class="navbar-search" method="GET" action="{{ route('location-management.countries.index') }}" id="searchForm">
                            <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}" placeholder="Search countries">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </form>
                        <button type="submit" form="searchForm" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </button>
                    </div>
                    <a href="{{ route('location-management.countries.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                        <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                        <span>Clear Filter</span>
                    </a>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button"
                            class="btn btn-success text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                            data-bs-toggle="modal" data-bs-target="#importExcelModal">
                        <iconify-icon icon="mdi:file-excel" class="icon text-xl line-height-1"></iconify-icon>
                        Import Excel
                    </button>
                    <button type="button"
                            class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                            data-bs-toggle="modal" data-bs-target="#addCountryModal">
                        <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                        Add Country
                    </button>
                </div>
            </div>

            <div class="card-body p-24">
                <div class="table-responsive scroll-sm">
                    <table id="countryTable" class="table bordered-table sm-table mb-0">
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
                                <th scope="col">Cities</th>
                                <th scope="col" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($countries as $index => $country)
                            <tr data-country-id="{{ $country->id }}">
                                <td>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border border-neutral-400" type="checkbox">
                                        </div>
                                        {{ str_pad($index + 1 + (($countries->currentPage() - 1) * $countries->perPage()), 2, '0', STR_PAD_LEFT) }}
                                    </div>
                                </td>
                                <td class="align-middle"><span class="fw-medium text-secondary-light">{{ $country->name }}</span></td>
                                <td class="align-middle"><span class="text-secondary-light">{{ $country->cities->count() }}</span></td>
                                <td class="text-center align-middle">
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                        <a href="{{ route('location-management.countries.cities', $country->id) }}"
                                            class="bg-info-focus text-info-600 bg-hover-info-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                            title="View Cities">
                                            <iconify-icon icon="mdi:city" class="menu-icon"></iconify-icon>
                                        </a>
                                        <button type="button"
                                            class="edit-country-btn bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                            onclick="editCountry({{ $country->id }}, '{{ $country->name }}', '{{ $country->code }}')">
                                            <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                        </button>
                                        <form action="{{ route('location-management.countries.destroy', $country) }}" method="POST" class="d-inline delete-country-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                onclick="deleteCountry(this, '{{ $country->name }}')">
                                                <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    <span class="text-secondary-light">No countries found</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
                    <span>
                        Showing
                        @if($countries->count())
                            {{ ($countries->currentPage() - 1) * $countries->perPage() + 1 }}
                            to
                            {{ ($countries->currentPage() - 1) * $countries->perPage() + $countries->count() }}
                            of
                            {{ $countries->total() }}
                            entries
                        @else
                            0 entries
                        @endif
                    </span>
                    <x-pagination :paginator="$countries" />
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================== ADD COUNTRY MODAL ===================== --}}
<div class="modal fade" id="addCountryModal" tabindex="-1" aria-labelledby="addCountryLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-6" id="addCountryLabel">Add Country</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="addCountryForm" action="{{ route('location-management.countries.store') }}" method="POST">
          @csrf
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name</label>
            <input type="text" class="form-control radius-8" name="name" placeholder="e.g., United States" required>
          </div>
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-32 py-10 radius-8" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-11 radius-8">Add Country</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== IMPORT EXCEL MODAL ===================== --}}
<div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importExcelLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-6" id="importExcelLabel">Import Countries from Excel</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <div class="alert alert-warning mb-3">
          <strong>⚠️ Warning:</strong> This will clear all existing countries and cities data before importing new data from Excel.
        </div>

        <div class="bg-light p-3 rounded mb-3">
          <h6 class="fw-semibold text-primary mb-2">📊 Excel Format Requirements:</h6>
          <div class="row">
            <div class="col-md-12">
              <small class="text-muted">
                <strong>Required Columns:</strong><br>
                • Country Name (or Name)<br>
                • City Name (or City) - Optional (can have multiple cities per country)
              </small>
            </div>
          </div>
          <div class="mt-2">
            <small class="text-muted">
              <strong>Format:</strong> Each row should have Country Name and optionally City Name. Multiple cities for the same country should be in separate rows with the same Country Name.
            </small>
          </div>
        </div>

        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <label for="countryImportFile" class="form-label fw-semibold mb-0">Upload Excel File:</label>
          </div>
          <input type="file" class="form-control" id="countryImportFile" accept=".xlsx,.xls" onchange="handleCountryFileUpload(event)">
          <small class="text-muted">Supported formats: Excel (.xlsx, .xls)</small>
        </div>

        <div id="countryImportPreview" class="mb-3" style="display: none;">
          <h6 class="fw-semibold text-primary">Preview:</h6>
          <div id="countryPreviewContent" class="bg-light p-3 rounded" style="max-height: 300px; overflow-y: auto;"></div>
        </div>

        <div id="countryImportErrors" class="alert alert-danger" style="display: none;">
          <h6 class="alert-heading">❌ Import Errors:</h6>
          <ul id="countryErrorList" class="mb-0"></ul>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" onclick="executeCountryImport()" id="executeCountryImportBtn" disabled>
          <iconify-icon icon="lucide:check"></iconify-icon>
          Import Countries
        </button>
      </div>
    </div>
  </div>
</div>

{{-- ===================== EDIT COUNTRY MODAL ===================== --}}

<div class="modal fade" id="editCountryModal" tabindex="-1" aria-labelledby="editCountryLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-6" id="editCountryModal">Edit Country</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="editCountryForm" method="POST">
          @csrf
          @method('PUT')
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country Name</label>
            <input type="text" class="form-control radius-8" id="edit_country_name" name="name" required>
          </div>
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-32 py-10 radius-8" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-11 radius-8">Edit Country</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>


@endsection

@push('scripts')
<!-- SheetJS for Excel file parsing -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
let countryImportData = [];

/* ---------- fill EDIT COUNTRY modal ---------- */
function editCountry(id, name, code) {
    document.getElementById('edit_country_name').value = name;
    document.getElementById('editCountryForm').action = '{{ url('/dashboard/location-management/countries') }}/' + id;
    
    // Use Bootstrap 5 modal API
    const modal = new bootstrap.Modal(document.getElementById('editCountryModal'));
    modal.show();
}

/* ---------- Excel Import Functions ---------- */
function handleCountryFileUpload(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    const fileExtension = file.name.split('.').pop().toLowerCase();
    
    if (fileExtension === 'xlsx' || fileExtension === 'xls') {
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, { type: 'array' });
                
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                const jsonData = XLSX.utils.sheet_to_json(worksheet);
                
                // Process data
                const processedData = [];
                const errors = [];
                
                jsonData.forEach((row, index) => {
                    const countryName = row['Country Name'] || row['country_name'] || row['Country'] || row['country'] || '';
                    const cityName = row['City Name'] || row['city_name'] || row['City'] || row['city'] || '';
                    
                    if (!countryName) {
                        errors.push(`Row ${index + 2}: Country Name is required`);
                        return;
                    }
                    
                    processedData.push({
                        country_name: countryName,
                        city_name: cityName
                    });
                });
                
                if (errors.length > 0) {
                    showCountryError(errors);
                    return;
                }
                
                if (processedData.length === 0) {
                    showCountryError(['No valid data found in Excel file']);
                    return;
                }
                
                showCountryPreview(processedData);
                countryImportData = processedData;
                document.getElementById('executeCountryImportBtn').disabled = false;
                
            } catch (error) {
                console.error('Error parsing Excel file:', error);
                showCountryError(['Error parsing Excel file: ' + error.message]);
            }
        };
        reader.readAsArrayBuffer(file);
    } else {
        showCountryError(['Unsupported file format. Please use Excel files (.xlsx, .xls).']);
    }
}

function showCountryPreview(data) {
    const previewDiv = document.getElementById('countryImportPreview');
    const previewContent = document.getElementById('countryPreviewContent');
    const errorDiv = document.getElementById('countryImportErrors');
    
    errorDiv.style.display = 'none';
    previewDiv.style.display = 'block';
    
    // Group by country
    const countriesMap = {};
    data.forEach(item => {
        if (!countriesMap[item.country_name]) {
            countriesMap[item.country_name] = {
                cities: []
            };
        }
        if (item.city_name) {
            countriesMap[item.country_name].cities.push(item.city_name);
        }
    });
    
    let html = '<table class="table table-sm table-bordered">';
    html += '<thead><tr><th>Country Name</th><th>Cities</th></tr></thead><tbody>';
    
    Object.keys(countriesMap).forEach(countryName => {
        const country = countriesMap[countryName];
        html += `<tr>
            <td>${countryName}</td>
            <td>${country.cities.length > 0 ? country.cities.join(', ') : 'No cities'}</td>
        </tr>`;
    });
    
    html += '</tbody></table>';
    html += `<p class="mt-2 mb-0"><strong>Total:</strong> ${Object.keys(countriesMap).length} countries, ${data.filter(d => d.city_name).length} cities</p>`;
    
    previewContent.innerHTML = html;
}

function showCountryError(errors) {
    const errorDiv = document.getElementById('countryImportErrors');
    const errorList = document.getElementById('countryErrorList');
    const previewDiv = document.getElementById('countryImportPreview');
    
    previewDiv.style.display = 'none';
    errorDiv.style.display = 'block';
    errorList.innerHTML = errors.map(err => `<li>${err}</li>`).join('');
    document.getElementById('executeCountryImportBtn').disabled = true;
    countryImportData = [];
}

function executeCountryImport() {
    if (countryImportData.length === 0) {
        SweetAlert.warning('No Data', 'No data to import');
        return;
    }
    
    SweetAlert.confirm(
        'Are you sure?',
        'Are you sure you want to clear all existing countries and cities data and import new data? This action cannot be undone.',
        'Yes, import it!',
        'Cancel'
    ).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('data', JSON.stringify(countryImportData));
            formData.append('_token', '{{ csrf_token() }}');
            
            // Show loading
            SweetAlert.loading('Importing data...');
            
            fetch('{{ route("location-management.countries.import") }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                SweetAlert.close();
                if (data.success) {
                    SweetAlert.success('Success!', 'Countries and cities imported successfully!', 2000);
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else {
                    SweetAlert.error('Error', data.message || 'Failed to import data');
                }
            })
            .catch(error => {
                SweetAlert.close();
                console.error('Error:', error);
                SweetAlert.error('Error', 'Error importing data: ' + error.message);
            });
        }
    });
}

function deleteCountry(button, countryName) {
    const form = button.closest('form');
    SweetAlert.confirm(
        'Delete Country?',
        `Are you sure you want to delete "${countryName}"? This will also delete all cities associated with this country.`,
        'Yes, delete it!',
        'Cancel'
    ).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
}
</script>
@endpush
