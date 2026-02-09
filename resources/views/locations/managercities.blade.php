@extends('layout.layout')

@php
    $title='Manage Cities';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
                <div class="d-flex align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center" style="gap: 0;">
                        <form class="navbar-search" method="GET" action="{{ route('location-management.cities.index') }}" id="searchForm">
                            <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}" placeholder="Search cities">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </form>
                        <button type="submit" form="searchForm" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </button>
                    </div>
                    <a href="{{ route('location-management.cities.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                        <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                        <span>Clear Filter</span>
                    </a>
                </div>

                <button type="button"
                        class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                        data-bs-toggle="modal" data-bs-target="#addCityModal">
                    <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                    Add City
                </button>
            </div>

            <div class="card-body p-24">
                <div class="table-responsive scroll-sm">
                    <table id="cityTable" class="table bordered-table sm-table mb-0">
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
                                <th scope="col" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($cities as $index => $city)
                            <tr data-city-id="{{ $city->id }}">
                                <td>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border border-neutral-400" type="checkbox">
                                        </div>
                                        {{ str_pad($index + 1 + (($cities->currentPage() - 1) * $cities->perPage()), 2, '0', STR_PAD_LEFT) }}
                                    </div>
                                </td>
                                <td class="align-middle"><span class="fw-medium text-secondary-light">{{ $city->name }}</span></td>
                                <td class="align-middle"><span class="text-secondary-light">{{ $city->country->name }}</span></td>
                                <td class="text-center align-middle">
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                        <button type="button"
                                            class="edit-city-btn bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                            onclick="editCity({{ $city->id }}, '{{ $city->name }}', {{ $city->country_id }})">
                                            <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                        </button>
                                        <form action="{{ route('location-management.cities.destroy', $city) }}" method="POST" class="d-inline delete-city-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" 
                                                class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                                onclick="deleteCity(this, '{{ $city->name }}')">
                                                <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    <span class="text-secondary-light">No cities found</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
                    <span>
                        Showing
                        @if($cities->count())
                            {{ ($cities->currentPage() - 1) * $cities->perPage() + 1 }}
                            to
                            {{ ($cities->currentPage() - 1) * $cities->perPage() + $cities->count() }}
                            of
                            {{ $cities->total() }}
                            entries
                        @else
                            0 entries
                        @endif
                    </span>
                    <x-pagination :paginator="$cities" />
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================== ADD CITY MODAL ===================== --}}
<div class="modal fade" id="addCityModal" tabindex="-1" aria-labelledby="addCityLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-6" id="addCityLabel">Add City</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="addCityForm" action="{{ route('location-management.cities.store') }}" method="POST">
          @csrf
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Name</label>
            <input type="text" class="form-control radius-8" name="name" placeholder="e.g., New York" required>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country</label>
            <select class="form-control radius-8" name="country_id" id="add_city_country" required>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                @endforeach
            </select>
          </div>
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-32 py-10 radius-8" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-11 radius-8">Add City</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== EDIT CITY MODAL ===================== --}}

<div class="modal fade" id="editCityModal" tabindex="-1" aria-labelledby="editCityLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-6" id="editCityLabel">Edit City</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="editCityForm" method="POST">
          @csrf
        @method('PUT')
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">City Name</label>
            <input type="text" class="form-control radius-8" id="edit_city_name" name="name" required>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country</label>
            <select class="form-control radius-8" id="edit_city_country" name="country_id" required>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                @endforeach
            </select>
          </div>
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-32 py-10 radius-8" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-11 radius-8">Edit City</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
/* ---------- fill EDIT CITY modal ---------- */
function editCity(id, name, countryId) {
    document.getElementById('edit_city_name').value = name;
    document.getElementById('edit_city_country').value = countryId;
    document.getElementById('editCityForm').action = '{{ url('/dashboard/location-management/cities') }}/' + id;
    
    // Use Bootstrap 5 modal API
    const modal = new bootstrap.Modal(document.getElementById('editCityModal'));
    modal.show();
}

function deleteCity(button, cityName) {
    const form = button.closest('form');
    SweetAlert.confirm(
        'Delete City?',
        `Are you sure you want to delete "${cityName}"?`,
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
