@extends('layout.layout')

@php
$title = 'Currency Management';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
                <div class="d-flex align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center" style="gap: 0;">
                        <form class="navbar-search" method="GET" action="{{ route('currencies.index') }}" id="searchForm">
                            <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}" placeholder="Search currencies">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </form>
                        <button type="submit" form="searchForm" class="btn btn-sm btn-primary d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; margin-left: -1px;" title="Search">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </button>
                    </div>
                    <a href="{{ route('currencies.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" style="width: auto; height: 40px;" title="Clear Filter">
                        <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                        <span>Clear Filter</span>
                    </a>
                </div>

                <button type="button"
                        class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
                        data-bs-toggle="modal" data-bs-target="#addCurrencyModal">
                    <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                    Add Currency
                </button>
            </div>

            <div class="card-body p-24">
                {{-- Alerts --}}
                @if (session('success'))
                    <div class="alert alert-success mb-16">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger mb-16">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger mb-16">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="table-responsive scroll-sm">
                    <table id="currenciesTable" class="table bordered-table sm-table mb-0">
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
                                <th scope="col">Currency Name</th>
                                <th scope="col">Code</th>
                                <th scope="col">Symbol</th>
                                <th scope="col">Country</th>
                                <th scope="col">Status</th>
                                <th scope="col">Current</th>
                                <th scope="col" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($currencies as $idx => $currency)
                            <tr data-currency-id="{{ $currency->id }}">
                                <td>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border border-neutral-400" type="checkbox">
                                        </div>
                                        {{ str_pad(($currencies->currentPage() - 1) * $currencies->perPage() + $idx + 1, 2, '0', STR_PAD_LEFT) }}
                                    </div>
                                </td>
                                <td class="align-middle"><span class="fw-medium text-secondary-light">{{ $currency->name }}</span></td>
                                <td class="align-middle"><span class="text-secondary-light">{{ $currency->code ?? '-' }}</span></td>
                                <td class="align-middle"><span class="text-secondary-light">{{ $currency->symbol }}</span></td>
                                <td class="align-middle"><span class="text-secondary-light">{{ $currency->country->name ?? '-' }}</span></td>
                                <td class="align-middle"><span class="text-secondary-light">{{ $currency->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="align-middle">
                                    @if($currency->is_current)
                                        <span class="badge bg-success">Default</span>
                                    @else
                                        <form action="{{ route('currencies.set-current', $currency->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Set {{ $currency->name }} ({{ $currency->symbol }}) as default currency?')">
                                            @csrf
                                            <div class="form-check d-flex align-items-center gap-2">
                                                <input class="form-check-input" type="checkbox" onchange="this.form.submit()">
                                                <label class="form-check-label text-secondary-light text-sm">
                                                    Set Default
                                                </label>
                                            </div>
                                        </form>
                                    @endif
                                </td>
                                <td class="text-center align-middle">
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                        <button type="button"
                                            class="edit-currency-btn bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                            onclick="editCurrency({{ $currency->id }}, '{{ $currency->name }}', '{{ $currency->code }}', '{{ $currency->symbol }}', {{ $currency->country_id ?? 'null' }})">
                                            <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                        </button>
                                        
                                        <form action="{{ route('currencies.toggle-status', $currency->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="bg-{{ $currency->is_active ? 'warning' : 'success' }}-focus text-{{ $currency->is_active ? 'warning' : 'success' }}-600 bg-hover-{{ $currency->is_active ? 'warning' : 'success' }}-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle" title="{{ $currency->is_active ? 'Deactivate' : 'Activate' }}">
                                                <iconify-icon icon="mdi:{{ $currency->is_active ? 'eye-off' : 'eye' }}" class="menu-icon"></iconify-icon>
                                            </button>
                                        </form>
                                        
                                        @if(!$currency->is_current)
                                        <form action="{{ route('currencies.destroy', $currency) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this currency?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">
                                                <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <span class="text-secondary-light">No currencies found</span>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
                    <span>
                        Showing
                        @if($currencies->count())
                            {{ ($currencies->currentPage() - 1) * $currencies->perPage() + 1 }}
                            to
                            {{ ($currencies->currentPage() - 1) * $currencies->perPage() + $currencies->count() }}
                            of
                            {{ $currencies->total() }}
                            entries
                        @else
                            0 entries
                        @endif
                    </span>
                    <x-pagination :paginator="$currencies" />
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===================== ADD CURRENCY MODAL ===================== --}}
<div class="modal fade" id="addCurrencyModal" tabindex="-1" aria-labelledby="addCurrencyLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-6" id="addCurrencyLabel">Add Currency</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="addCurrencyForm" action="{{ route('currencies.store') }}" method="POST">
          @csrf
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Currency Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control radius-8" name="name" placeholder="e.g., US Dollar" required>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Code <span class="text-danger">*</span></label>
            <input type="text" class="form-control radius-8" name="code" placeholder="e.g., USD" maxlength="3" required>
            <small class="text-muted">ISO 4217 currency code (3 letters)</small>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Symbol <span class="text-danger">*</span></label>
            <input type="text" class="form-control radius-8" name="symbol" placeholder="e.g., $" required>
            <small class="text-muted">Currency symbol to display</small>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country (Optional)</label>
            <select class="form-control radius-8" name="country_id">
                <option value="">-- Select Country --</option>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                @endforeach
            </select>
            <small class="text-muted">Associate this currency with a country</small>
          </div>
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-32 py-10 radius-8" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-11 radius-8">Add Currency</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- ===================== EDIT CURRENCY MODAL ===================== --}}
<div class="modal fade" id="editCurrencyModal" tabindex="-1" aria-labelledby="editCurrencyLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
        <h1 class="modal-title fs-6" id="editCurrencyLabel">Edit Currency</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-24">
        <form id="editCurrencyForm" method="POST">
          @csrf
          @method('PUT')
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Currency Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control radius-8" id="edit_currency_name" name="name" required>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Code <span class="text-danger">*</span></label>
            <input type="text" class="form-control radius-8" id="edit_currency_code" name="code" maxlength="3" required>
            <small class="text-muted">ISO 4217 currency code (3 letters)</small>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Symbol <span class="text-danger">*</span></label>
            <input type="text" class="form-control radius-8" id="edit_currency_symbol" name="symbol" required>
            <small class="text-muted">Currency symbol to display</small>
          </div>
          <div class="mb-20">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Country (Optional)</label>
            <select class="form-control radius-8" id="edit_currency_country_id" name="country_id">
                <option value="">-- Select Country --</option>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                @endforeach
            </select>
            <small class="text-muted">Associate this currency with a country</small>
          </div>
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-32 py-10 radius-8" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary border border-primary-600 text-md px-40 py-11 radius-8">Update Currency</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@endsection

@push('scripts')
<script>
/* ---------- fill EDIT CURRENCY modal ---------- */
function editCurrency(id, name, code, symbol, countryId) {
    document.getElementById('edit_currency_name').value = name;
    document.getElementById('edit_currency_code').value = code;
    document.getElementById('edit_currency_symbol').value = symbol;
    document.getElementById('edit_currency_country_id').value = countryId || '';
    document.getElementById('editCurrencyForm').action = '{{ url('/dashboard/currencies') }}/' + id;
    
    // Use Bootstrap 5 modal API
    const modal = new bootstrap.Modal(document.getElementById('editCurrencyModal'));
    modal.show();
}
</script>
@endpush
