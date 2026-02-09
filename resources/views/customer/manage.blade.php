@extends('layout.layout')

@php
    $userType = auth()->user()->type;
@endphp

@if($userType == 'company')
    @php
        $title = 'Partners';
    @endphp
@else
    @php
        $title = 'Clients';
    @endphp
@endif
<script>
// Get app URL from environment
const APP_URL = @json(config('app.url'));

// ---------- CORE ----------
function toggleTypeSections(form) {
  if (!form) return;
  const type = form.querySelector('input[name="cust_type"]:checked')?.value || "";

  // hide & disable everything first
  form.querySelectorAll("[data-section]").forEach(sec => {
    sec.classList.add("d-none");
    sec.removeAttribute("data-active");
    sec.querySelectorAll("input,select,textarea").forEach(el => el.disabled = true);
  });

  // show & enable the active section
  const active = form.querySelector(`[data-section="${type}"]`);
  if (active) {
    active.classList.remove("d-none");
    active.setAttribute("data-active","1");
    active.querySelectorAll("input,select,textarea").forEach(el => el.disabled = false);
  }
}

// ---------- COUNTRY DROPDOWN LOADING ----------
function loadCountries(selectElement, selectedCountryName = null) {
  if (!selectElement) return;
  
  // Show loading state
  selectElement.disabled = true;
  selectElement.innerHTML = '<option value="">Loading countries...</option>';
  
  // Fetch countries from API
  fetch(`${APP_URL}/dashboard/location-management/api/countries`)
    .then(response => response.json())
    .then(data => {
      selectElement.innerHTML = '<option value="">Select Country</option>';
      
      if (data.success && data.countries.length > 0) {
        data.countries.forEach(country => {
          const option = document.createElement('option');
          option.value = country.name; // Store country name as value
          option.textContent = country.name;
          
          // Select if matches the provided country name
          if (selectedCountryName && country.name === selectedCountryName) {
            option.selected = true;
          }
          
          selectElement.appendChild(option);
        });
      } else {
        selectElement.innerHTML = '<option value="">No countries available</option>';
      }
      
      selectElement.disabled = false;
    })
    .catch(error => {
      console.error('Error loading countries:', error);
      selectElement.innerHTML = '<option value="">Error loading countries</option>';
      selectElement.disabled = false;
    });
}

function initForm(form) {
  if (!form) return;
  const checked = form.querySelector('input[name="cust_type"]:checked');
  if (!checked) {
    const first = form.querySelector('input[name="cust_type"]');
    if (first) first.checked = true;
  }
  toggleTypeSections(form);
}

// ---------- WIRING ----------
document.addEventListener("change", (e) => {
  if (e.target.matches('input[name="cust_type"]')) {
    const form = e.target.closest("form");
    toggleTypeSections(form);
  }
});

document.addEventListener("DOMContentLoaded", () => {
  initForm(document.getElementById("addCustomerForm"));
  initForm(document.getElementById("editCustomerForm"));
  
  // Load countries for add modal
  const addCountrySelect = document.getElementById("add_country");
  if (addCountrySelect) {
    loadCountries(addCountrySelect);
  }
  
  // Countries for edit modal will be loaded when modal opens with selected value
});

// Ensure correct init when Bootstrap shows a modal
document.addEventListener("shown.bs.modal", (e) => {
  const form = e.target.querySelector("form");
  if (form) initForm(form);
});

// ---------- IMAGE PREVIEW ----------
function previewFile(input, imgSel) {
  const img = document.querySelector(imgSel);
  if (!img || !input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = (ev) => img.src = ev.target.result;
  reader.readAsDataURL(input.files[0]);
}

// ---------- EDIT MODAL PREFILL ----------
let currentEditData = null;

document.addEventListener("click", (e) => {
  const btn = e.target.closest('[data-bs-target="#editCustomerModal"][data-update-url]');
  if (!btn) return;

  // Store data attributes globally
  currentEditData = {
    updateUrl: btn.getAttribute("data-update-url"),
    type: (btn.getAttribute("data-type") || "company").toLowerCase(),
    email: btn.getAttribute("data-email") || "",
    username: btn.getAttribute("data-username") || "",
    status: btn.getAttribute("data-status") == "1",
    companyName: btn.getAttribute("data-company-name") || "",
    country: btn.getAttribute("data-country") || ""
  };

  console.log("Edit data captured:", currentEditData);
});

// Handle modal shown event - set up after DOM loads
document.addEventListener("DOMContentLoaded", function() {
  const editModal = document.getElementById("editCustomerModal");
  if (editModal) {
    editModal.addEventListener("shown.bs.modal", function() {
      if (!currentEditData) {
        console.warn("No edit data available");
        return;
      }

      const form = document.getElementById("editCustomerForm");
      if (!form) {
        console.error("Edit form not found");
        return;
      }

      console.log("Populating form with data:", currentEditData);

      // Set form action
      form.action = currentEditData.updateUrl;

      // Reset form first
      form.reset();

      // Set type radio
      const typeRadio = form.querySelector("#edit_type_company");
      if (typeRadio) {
        typeRadio.checked = true;
      }

      // Show correct section & enable inputs
      toggleTypeSections(form);

      // Fill fields with a small delay to ensure DOM is ready
      setTimeout(() => {
        const coName = form.querySelector("#edit_company_name");
        const coCountry = form.querySelector("#edit_country");
        const coEmail = form.querySelector("#edit_email");
        const coUser = form.querySelector("#edit_username");
        const sActive = form.querySelector("#edit_status_active");
        const sInactive = form.querySelector("#edit_status_inactive");

        console.log("Form fields found:", {
          coName: !!coName,
          coCountry: !!coCountry,
          coEmail: !!coEmail,
          coUser: !!coUser,
          sActive: !!sActive,
          sInactive: !!sInactive
        });

        // Fill company name (prioritize companyName, fallback to username)
        if (coName) {
          coName.value = currentEditData.companyName || currentEditData.username || "";
          console.log("Set company name:", coName.value);
        }

        // Fill country (reload dropdown with selected country)
        if (coCountry) {
          const selectedCountryName = currentEditData.country || "";
          // Reload countries and select the matching one
          loadCountries(coCountry, selectedCountryName);
          console.log("Set country:", selectedCountryName);
        }

        // Fill email
        if (coEmail) {
          coEmail.value = currentEditData.email || "";
          console.log("Set email:", coEmail.value);
        }

        // Fill username/name
        if (coUser) {
          coUser.value = currentEditData.username || "";
          console.log("Set username:", coUser.value);
        }

        // Set status
        if (sActive && sInactive) {
          sActive.checked = currentEditData.status;
          sInactive.checked = !currentEditData.status;
          console.log("Set status:", currentEditData.status);
        }
      }, 200); // Increased delay to ensure countries are loaded
    });
  }
});
</script>

@section('content')

<div class="card h-100 p-0 radius-12">
  <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
    <div class="d-flex align-items-center flex-wrap gap-3">
      <div class="d-flex align-items-center" style="gap: 0;">
        <form class="navbar-search" method="GET" action="{{ route('customer') }}" id="searchForm">
          <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}" placeholder="">
          <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
        </form>
        <button type="submit" form="searchForm" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
          <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
        </button>
      </div>
      <a href="{{ route('customer') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" title="Clear Filter">
        <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
        <span>Clear Filter</span>
      </a>
    </div>

    <button type="button" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
      data-bs-toggle="modal" data-bs-target="#addCustomerModal">
      <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
      @if($userType == 'company')
        Add New Partner
      @else
        Add New Client
      @endif
    
    </button>
  </div>

  <div class="card-body p-24">
    <div class="table-responsive scroll-sm">
      <table class="table bordered-table sm-table mb-0">
        <thead>
          <tr>
            <th scope="col">
              <div class="d-flex align-items-center gap-10">
                <div class="form-check style-check d-flex align-items-center">
                  <input class="form-check-input radius-4 border input-form-dark" type="checkbox" id="selectAll">
                </div>
                S.L
              </div>
            </th>
            <th scope="col">Create Date</th>
            <th scope="col">Type</th>
            <th scope="col">Name / Email</th>
            <th scope="col" class="text-center">Status</th>
            <th scope="col" class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          @if(isset($customers))
            @foreach($customers as $index => $customer)
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-10">
                    <div class="form-check style-check d-flex align-items-center">
                      <input class="form-check-input radius-4 border border-neutral-400" type="checkbox">
                    </div>
                    {{ str_pad($index + 1 + (($customers->currentPage() - 1) * $customers->perPage()), 2, '0', STR_PAD_LEFT) }}
                  </div>
                </td>
                <td>{{ $customer->created_at }}</td>
                <td>{{ $customer->type }}</td>
                <td>
                  <div class="d-flex flex-column">
                    <span class="fw-medium">
                      @if($customer->company)
                        {{ $customer->company->name }}
                      @else
                        {{ $customer->name }}
                      @endif
                    </span>
                    <span class="text-secondary-light text-sm">
                      {{ $customer->email }}
                    </span>
                  </div>
                </td>
                <td class="text-center">
                  @php
                    $type = strtolower($customer->type ?? 'individual');
                    $isActive = $type === 'individual'
                      ? $customer->is_active
                      : ($customer->company->is_active ?? 0);
                  @endphp

                  @if($isActive)
                    <span class="bg-success-focus text-success-600 border border-success-main px-24 py-4 radius-4 fw-medium text-sm">Active</span>
                  @else
                    <span class="bg-danger-focus text-danger-600 border border-danger-main px-24 py-4 radius-4 fw-medium text-sm">Inactive</span>
                  @endif
                </td>
                <td class="text-center">
                  <div class="d-flex align-items-center gap-10 justify-content-center">
                    <button type="button"
                      class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                      data-bs-toggle="modal" data-bs-target="#editCustomerModal"
                      data-update-url="{{ route('customers.update', $customer->id ?? 0) }}"
                      data-type="{{ strtolower($customer->type ?? 'company') }}"
                      data-email="{{ $customer->email ?? '' }}"
                      data-username="{{ $customer->name ?? '' }}"
                      data-status="{{ $isActive ? 1 : 0 }}"
                      data-company-name="{{ ($customer->company ? $customer->company->name : ($customer->type == 'company' ? $customer->name : '')) }}"
                      data-country="{{ $customer->country ?? '' }}">
                      <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                    </button>

                    <form method="POST" action="{{ route('customers.toggle-status', $customer->id ?? 0) }}" class="d-inline">
                      @csrf
                      @method('PATCH')
                      <button type="submit" 
                        class="bg-{{ $isActive ? 'warning' : 'success' }}-focus text-{{ $isActive ? 'warning' : 'success' }}-600 bg-hover-{{ $isActive ? 'warning' : 'success' }}-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                        title="{{ $isActive ? 'Deactivate' : 'Activate' }}">
                        <iconify-icon icon="mdi:{{ $isActive ? 'eye-off' : 'eye' }}" class="menu-icon"></iconify-icon>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          @endif
        </tbody>
      </table>
    </div>

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
      <span>
        Showing
        @if($customers->count())
          {{ ($customers->currentPage() - 1) * $customers->perPage() + 1 }}
          to
          {{ ($customers->currentPage() - 1) * $customers->perPage() + $customers->count() }}
          of
          {{ $customers->total() }}
          entries
        @else
          0 entries
        @endif
      </span>
      <x-pagination :paginator="$customers" />
    </div>

  </div>
</div>

{{-- ===================== ADD CUSTOMER MODAL ===================== --}}
<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-labelledby="addCustomerLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-5" id="addCustomerLabel">
        @if($userType == 'company')
          Add New Partner
        @else
            Add New Client
        @endif
        </h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="addCustomerForm" action="{{ route('customers.store') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="row">
            {{-- Type selector --}}
            <div class="col-12 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Client Type</label>
              <div class="d-flex align-items-center flex-wrap gap-28">
                <div class="form-check checked-primary d-flex align-items-center gap-2">
                @if(auth()->user()->type != 'company')
                  <input class="form-check-input" type="radio" name="cust_type" id="add_type_company" value="company" checked>
                  <label class="form-check-label fw-medium text-secondary-light" for="add_type_company">Client</label>
                @else
                <input class="form-check-input" type="radio" name="cust_type" id="add_type_company" value="company" checked>
                <label class="form-check-label fw-medium text-secondary-light" for="add_type_company">Partner</label>
                @endif  
                </div>
              </div>
            </div>

            {{-- COMPANY SECTION (default visible) --}}
            <div class="col-12" data-section="company">
              <div class="row">
                <div class="col-md-6 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Client Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control radius-8" id="add_company_name" name="company_name" placeholder="Enter Company Name" required>
                </div>
                <div class="col-md-6 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country</label>
                  <select class="form-select radius-8" id="add_country" name="country">
                    <option value="">Select Country</option>
                  </select>
                </div>
                <div class="col-md-6 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Logo</label>
                  <input type="file" class="form-control radius-8" name="logo" accept="image/*" onchange="previewFile(this, '#add_logo_preview')">
                </div>
                <div class="col-md-6 mb-20 d-flex align-items-end">
                  <img id="add_logo_preview" src="{{ asset('assets/images/logo-icon.png') }}" alt="logo preview" class="rounded" style="height:56px;">
                </div>
              </div>

              <div class="row">
                <div class="col-md-4 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Admin Email <span class="text-danger">*</span></label>
                  <input type="email" class="form-control radius-8" id="add_email_co" name="email" placeholder="name@company.com" required>
                </div>
                <div class="col-md-4 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Admin Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control radius-8" id="add_username_co" name="username" placeholder="username" required>
                </div>
                <div class="col-md-4 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Password <span class="text-danger">*</span></label>
                  <input type="password" class="form-control radius-8" id="add_password_co" name="password" placeholder="••••••••" required>
                </div>
              </div>
            </div>

            {{-- Status --}}
            <div class="col-12 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8">Status</label>
              <div class="d-flex align-items-center flex-wrap gap-28">
                <div class="form-check checked-success d-flex align-items-center gap-2">
                  <input class="form-check-input" type="radio" name="status" id="add_status_active" value="1" checked>
                  <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="add_status_active">
                    <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Active
                  </label>
                </div>
                <div class="form-check checked-danger d-flex align-items-center gap-2">
                  <input class="form-check-input" type="radio" name="status" id="add_status_inactive" value="0">
                  <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="add_status_inactive">
                    <span class="w-8-px h-8-px bg-danger-600 rounded-circle"></span> Inactive
                  </label>
                </div>
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
              <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">Save</button>
            </div>

          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== EDIT CUSTOMER MODAL ===================== --}}
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-labelledby="editCustomerLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-5" id="editCustomerLabel">Edit Client</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="editCustomerForm" action="#" method="POST" enctype="multipart/form-data">
          @csrf
          @method('PUT')

          <div class="row">
            {{-- Type selector --}}
            <div class="col-12 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8 d-block">Client Type</label>
              <div class="d-flex align-items-center flex-wrap gap-28">
                <div class="form-check checked-primary d-flex align-items-center gap-2">
                  <input class="form-check-input" type="radio" name="cust_type" id="edit_type_company" value="company" checked>
                  @if(auth()->user()->type == 'company')
                  <label class="form-check-label fw-medium text-secondary-light" for="edit_type_company">Partner</label>
                  @else
                  <label class="form-check-label fw-medium text-secondary-light" for="edit_type_company">Client</label>
                  @endif
                </div>
              </div>
            </div>

            {{-- COMPANY SECTION (default visible) --}}
            <div class="col-12" data-section="company">
              <div class="row">
                <div class="col-md-6 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Client Name</label>
                  <input type="text" class="form-control radius-8" id="edit_company_name" name="company_name" placeholder="Enter Company Name">
                </div>
                <div class="col-md-6 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country</label>
                  <select class="form-select radius-8" id="edit_country" name="country">
                    <option value="">Select Country</option>
                  </select>
                </div>
                <div class="col-md-6 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Admin Email</label>
                  <input type="email" class="form-control radius-8" id="edit_email" name="email" placeholder="name@company.com">
                </div>
                <div class="col-md-6 mb-20">
                  <label class="form-label fw-semibold text-primary-light text-sm mb-8">Admin Name</label>
                  <input type="text" class="form-control radius-8" id="edit_username" name="name" placeholder="username">
                </div>
              </div>
            </div>

            {{-- Status --}}
            <div class="col-12 mb-20">
              <label class="form-label fw-semibold text-primary-light text-sm mb-8">Status</label>
              <div class="d-flex align-items-center flex-wrap gap-28">
                <div class="form-check checked-success d-flex align-items-center gap-2">
                  <input class="form-check-input" type="radio" name="status" id="edit_status_active" value="1">
                  <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="edit_status_active">
                    <span class="w-8-px h-8-px bg-success-600 rounded-circle"></span> Active
                  </label>
                </div>
                <div class="form-check checked-danger d-flex align-items-center gap-2">
                  <input class="form-check-input" type="radio" name="status" id="edit_status_inactive" value="0">
                  <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="edit_status_inactive">
                    <span class="w-8-px h-8-px bg-danger-600 rounded-circle"></span> Inactive
                  </label>
                </div>
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
              <button type="button" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">Save Changes</button>
            </div>

          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@endsection
