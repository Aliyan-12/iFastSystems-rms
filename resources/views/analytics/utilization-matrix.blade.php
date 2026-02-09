@extends('layout.layout')

@php
    $title = 'Utilization Matrix';
    $subTitle = 'Dashboards & Analytics (Advanced)';
@endphp

@section('content')
<div class="row gy-4">
    <div class="col-12">
        <div class="card radius-8 border">
            <div class="card-header p-24 border-bottom">
                <h5 class="mb-0 fw-bold">Utilization Matrix</h5>
                <p class="text-muted mb-0 text-sm">Resource utilization for {{ $startOfMonth->format('F Y') }}</p>
            </div>
            <div class="card-body p-24">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="bg-light">
                            <tr>
                                <th>Resource</th>
                                <th>Allocated Hours</th>
                                <th>Available Hours</th>
                                <th>Utilization %</th>
                                <th>Status</th>
                                <th>Projects</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($utilizationData as $data)
                            <tr>
                                <td class="fw-semibold">{{ $data['resource']->name }}</td>
                                <td>{{ number_format($data['allocated_hours'], 1) }} hrs</td>
                                <td>{{ number_format($data['available_hours'], 1) }} hrs</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 20px;">
                                            <div class="progress-bar bg-{{ $data['utilization_percentage'] > 100 ? 'danger' : ($data['utilization_percentage'] > 80 ? 'warning' : 'success') }}" 
                                                 style="width: {{ min($data['utilization_percentage'], 100) }}%">
                                            </div>
                                        </div>
                                        <span class="fw-semibold">{{ number_format($data['utilization_percentage'], 1) }}%</span>
                                    </div>
                                </td>
                                <td>
                                    @if($data['utilization_percentage'] > 100)
                                        <span class="badge bg-danger">Over-allocated</span>
                                    @elseif($data['utilization_percentage'] > 80)
                                        <span class="badge bg-warning">High</span>
                                    @elseif($data['utilization_percentage'] > 50)
                                        <span class="badge bg-info">Medium</span>
                                    @else
                                        <span class="badge bg-success">Low</span>
                                    @endif
                                </td>
                                <td>
                                    @foreach($data['allocations']->take(3) as $allocation)
                                        <span class="badge bg-secondary me-1">{{ $allocation->project->name ?? 'N/A' }}</span>
                                    @endforeach
                                    @if($data['allocations']->count() > 3)
                                        <span class="text-muted">+{{ $data['allocations']->count() - 3 }} more</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-24 text-muted">No resource data found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

