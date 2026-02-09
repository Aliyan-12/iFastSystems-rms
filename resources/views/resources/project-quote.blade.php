@extends('layout.layout')

@php
$title = 'Project Quote';
$subTitle = 'Quote Generation';
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
  <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
    <div class="d-flex align-items-center flex-wrap gap-3">
      <h4 class="fw-semibold text-primary-light mb-0">{{ $project->name }} - Quote</h4>
    </div>

    <div class="d-flex align-items-center gap-2">
      <button type="button" class="btn btn-secondary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
        onclick="window.print()">
        <iconify-icon icon="mdi:printer" class="icon text-xl line-height-1"></iconify-icon>
        Print Quote
      </button>
      <button type="button" class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
        onclick="window.history.back()">
        <iconify-icon icon="mdi:arrow-left" class="icon text-xl line-height-1"></iconify-icon>
        Back to Projects
      </button>
    </div>
  </div>

  <div class="card-body p-24">
    <div class="row">
      {{-- Project Details --}}
      <div class="col-md-8">
        <div class="card border">
          <div class="card-header bg-light">
            <h5 class="fw-semibold text-primary-light mb-0">Project Information</h5>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6">
                <p><strong>Project Name:</strong> {{ $project->name }}</p>
                <p><strong>Country:</strong> {{ $project->country ?? 'N/A' }}</p>
                <p><strong>Start Date:</strong> {{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('M d, Y') : 'TBD' }}</p>
              </div>
              <div class="col-md-6">
                <p><strong>End Date:</strong> {{ $project->end_date ? \Carbon\Carbon::parse($project->end_date)->format('M d, Y') : 'TBD' }}</p>
                <p><strong>Status:</strong> 
                  @php
                    $statusClass = match($project->status) {
                      'planned' => 'text-warning',
                      'in_progress' => 'text-info',
                      'completed' => 'text-success',
                      default => 'text-secondary'
                    };
                    $statusText = ucfirst(str_replace('_', ' ', $project->status));
                  @endphp
                  <span class="{{ $statusClass }} fw-semibold">{{ $statusText }}</span>
                </p>
                <p><strong>Company:</strong> {{ $project->company->name ?? 'N/A' }}</p>
              </div>
            </div>
          </div>
        </div>

        {{-- Services Breakdown --}}
        <div class="card border mt-4">
          <div class="card-header bg-light">
            <h5 class="fw-semibold text-primary-light mb-0">Services & Scope</h5>
          </div>
          <div class="card-body">
            @if($project->projectServices->count() > 0)
              @foreach($project->projectServices as $projectService)
                @if($projectService->service)
                <div class="border rounded p-3 mb-3">
                  <h6 class="fw-semibold text-primary-light">{{ $projectService->service->name ?? 'Service' }}</h6>
                  <p class="text-muted mb-2">Planned Hours: <strong>{{ $projectService->planned_hours ?? 0 }}</strong></p>
                  
                  {{-- Sub Services (if available) --}}
                  @if(isset($quoteData['breakdown']) && count($quoteData['breakdown']) > 0)
                    <div class="mt-3">
                      <h6 class="fw-semibold text-secondary-light text-sm mb-2">Sub Services:</h6>
                      <ul class="list-unstyled">
                        @foreach($quoteData['breakdown'] as $breakdown)
                          <li class="d-flex justify-content-between align-items-center py-1">
                            <span>{{ $breakdown['service'] }}</span>
                            <span class="fw-semibold">{{ $breakdown['hours'] }}h @ {{ App\Helpers\CurrencyHelper::format($breakdown['rate'], 2) }}/h = {{ App\Helpers\CurrencyHelper::format($breakdown['cost'], 2) }}</span>
                          </li>
                        @endforeach
                      </ul>
                    </div>
                  @endif

                  {{-- Equipment --}}
                  @if($projectService->projectServiceEquipments->count() > 0)
                    <div class="mt-3">
                      <h6 class="fw-semibold text-secondary-light text-sm mb-2">Required Equipment:</h6>
                      <ul class="list-unstyled">
                        @foreach($projectService->projectServiceEquipments as $equipment)
                          <li class="d-flex justify-content-between align-items-center py-1">
                            <span>{{ $equipment->equipment->name ?? 'Equipment' }}</span>
                            <span class="text-muted">Available</span>
                          </li>
                        @endforeach
                      </ul>
                    </div>
                  @endif
                </div>
                @endif
              @endforeach
            @else
              <p class="text-muted">No services defined for this project.</p>
            @endif
          </div>
        </div>
      </div>

      {{-- Quote Summary --}}
      <div class="col-md-4">
        <div class="card border">
          <div class="card-header bg-primary text-white">
            <h5 class="fw-semibold mb-0">Quote Summary</h5>
          </div>
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
              <span>Total Hours:</span>
              <strong>{{ $quoteData['total_hours'] ?? 0 }}</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
              <span>Hourly Rate:</span>
              <strong>{{ App\Helpers\CurrencyHelper::format($quoteData['hourly_rate'] ?? 0, 2) }}</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
              <span>Labor Cost:</span>
              <strong>{{ App\Helpers\CurrencyHelper::format(($quoteData['total_hours'] ?? 0) * ($quoteData['hourly_rate'] ?? 0), 2) }}</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
              <span>Equipment Cost:</span>
              <strong>{{ App\Helpers\CurrencyHelper::format($quoteData['equipment_costs'] ?? 0, 2) }}</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
              <span>Subtotal:</span>
              <strong>{{ App\Helpers\CurrencyHelper::format($quoteData['subtotal'] ?? 0, 2) }}</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
              <span>Tax ({{ number_format(($quoteData['tax_rate'] ?? 0) * 100, 0) }}%):</span>
              <strong>{{ App\Helpers\CurrencyHelper::format($quoteData['tax_amount'] ?? 0, 2) }}</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center py-3">
              <span class="fw-bold fs-5">Total:</span>
              <strong class="fw-bold fs-5 text-primary">{{ App\Helpers\CurrencyHelper::format($quoteData['total'] ?? 0, 2) }}</strong>
            </div>
          </div>
        </div>

        {{-- Quote Actions --}}
        <div class="card border mt-3">
          <div class="card-body">
            <h6 class="fw-semibold text-primary-light mb-3">Quote Actions</h6>
            <div class="d-grid gap-2">
              <button type="button" class="btn btn-success" onclick="acceptQuote()">
                <iconify-icon icon="mdi:check"></iconify-icon> Accept Quote
              </button>
              <button type="button" class="btn btn-warning" onclick="modifyQuote()">
                <iconify-icon icon="mdi:pencil"></iconify-icon> Modify Quote
              </button>
              <button type="button" class="btn btn-info" onclick="sendQuote()">
                <iconify-icon icon="mdi:send"></iconify-icon> Send to Client
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function acceptQuote() {
  if (confirm('Are you sure you want to accept this quote?')) {
    // Implement quote acceptance logic
    alert('Quote accepted! This will update the project status.');
  }
}

function modifyQuote() {
  // Redirect to project edit page
  window.location.href = '{{ route("projects.show", $project->id) }}';
}

function sendQuote() {
  if (confirm('Send this quote to the client?')) {
    // Implement quote sending logic
    alert('Quote sent to client via email!');
  }
}
</script>

@endsection
