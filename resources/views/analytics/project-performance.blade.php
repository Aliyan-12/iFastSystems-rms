@extends('layout.layout')

@php
    $title = 'Project Performance Graphs';
    $subTitle = 'Dashboards & Analytics (Advanced)';
@endphp

@section('content')
<div class="row gy-4">
    <div class="col-12">
        <div class="card radius-8 border">
            <div class="card-header p-24 border-bottom">
                <h5 class="mb-0 fw-bold">Project Performance Graphs</h5>
                <p class="text-muted mb-0 text-sm">Performance metrics and analytics for all projects</p>
            </div>
            <div class="card-body p-24">
                <div class="row gy-4 mb-24">
                    @foreach($performanceData as $data)
                    <div class="col-md-6">
                        <div class="card p-20 radius-8 border">
                            <h6 class="fw-semibold mb-16">{{ $data['name'] }}</h6>
                            <div class="mb-12">
                                <span class="text-sm text-muted">Status: </span>
                                <span class="badge bg-{{ $data['status'] === 'completed' ? 'success' : ($data['status'] === 'in_progress' ? 'info' : 'warning') }}">
                                    {{ ucfirst(str_replace('_', ' ', $data['status'])) }}
                                </span>
                            </div>
                            <div class="row">
                                <div class="col-6 mb-12">
                                    <span class="text-sm text-muted d-block">Budget</span>
                                    <strong>{{ App\Helpers\CurrencyHelper::format($data['budget'], 2) }}</strong>
                                </div>
                                <div class="col-6 mb-12">
                                    <span class="text-sm text-muted d-block">Total Cost</span>
                                    <strong>{{ App\Helpers\CurrencyHelper::format($data['total_cost'], 2) }}</strong>
                                </div>
                                <div class="col-6">
                                    <span class="text-sm text-muted d-block">Allocated Hours</span>
                                    <strong>{{ number_format($data['allocated_hours']) }} hrs</strong>
                                </div>
                                <div class="col-6">
                                    @php
                                        $variance = $data['budget'] > 0 ? (($data['total_cost'] - $data['budget']) / $data['budget']) * 100 : 0;
                                    @endphp
                                    <span class="text-sm text-muted d-block">Variance</span>
                                    <strong class="text-{{ $variance > 0 ? 'danger' : 'success' }}">
                                        {{ number_format($variance, 1) }}%
                                    </strong>
                                </div>
                            </div>
                            @if($data['start_date'] && $data['end_date'])
                            <div class="mt-12 pt-12 border-top">
                                <small class="text-muted">
                                    {{ \Carbon\Carbon::parse($data['start_date'])->format('M d, Y') }} - 
                                    {{ \Carbon\Carbon::parse($data['end_date'])->format('M d, Y') }}
                                </small>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

