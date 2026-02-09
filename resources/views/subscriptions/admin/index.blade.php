@extends('layout.layout')

@php
    $title = 'Subscriptions History';
@endphp

@section('content')
<div class="row gy-4">
    <div class="col-12">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex flex-column">
                    <h5 class="mb-0">Subscriptions History</h5>
                    <small class="text-muted">Track all companies, plans and billing status in one place.</small>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center" style="gap: 0;">
                        <form class="navbar-search" method="GET" action="{{ route('admin-subscriptions.index') }}" id="subscriptionSearchForm">
                            <input type="text"
                                   class="bg-base h-40-px w-auto"
                                   name="company"
                                   value="{{ request('company') }}"
                                   placeholder="Search company">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </form>
                        <button type="submit"
                                form="subscriptionSearchForm"
                                class="btn btn-sm btn-primary d-flex align-items-center justify-content-center"
                                style="width: 40px; height: 40px; margin-left: -1px;"
                                title="Search">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </button>
                    </div>

                    <select name="status"
                            class="form-select form-select-sm radius-8"
                            style="width: 160px;"
                            form="subscriptionSearchForm"
                            onchange="document.getElementById('subscriptionSearchForm').submit();">
                        <option value="">All Status</option>
                        @foreach(['active', 'pending', 'cancelled', 'expired'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>

                    <a href="{{ route('admin-subscriptions.index') }}"
                       class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1"
                       style="width: auto; height: 40px;"
                       title="Clear Filter">
                        <iconify-icon icon="mdi:filter-off" class="text-sm"></iconify-icon>
                        <span>Clear Filter</span>
                    </a>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border input-form-dark" type="checkbox" disabled>
                                        </div>
                                        S.L
                                    </div>
                                </th>
                                <th>Company</th>
                                <th>Plan</th>
                                <th>Users</th>
                                <th>Amount</th>
                                <th>Billing</th>
                                <th>Status</th>
                                <th>Starts</th>
                                <th>Ends</th>
                                <th>Created</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($subscriptions as $index => $subscription)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-10">
                                            <div class="form-check style-check d-flex align-items-center">
                                                <input class="form-check-input radius-4 border border-neutral-400" type="checkbox" disabled>
                                            </div>
                                            {{ str_pad($index + 1 + (($subscriptions->currentPage() - 1) * $subscriptions->perPage()), 2, '0', STR_PAD_LEFT) }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-semibold">
                                                {{ $subscription->company->name ?? 'N/A' }}
                                            </span>
                                            <small class="text-muted">ID: {{ $subscription->company_id }}</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-semibold">{{ $subscription->plan->name ?? 'N/A' }}</span>
                                            <small class="text-muted">
                                                {{ $subscription->plan->min_users ?? 0 }}
                                                -
                                                {{ $subscription->plan->max_users ?? '∞' }} users
                                            </small>
                                        </div>
                                    </td>
                                    <td>{{ $subscription->user_count }}</td>
                                    <td>${{ number_format($subscription->amount, 2) }}</td>
                                    <td>{{ ucfirst($subscription->billing_period) }}</td>
                                    <td>
                                        @php
                                            $status = $subscription->status;
                                            $badgeClass = match($status) {
                                                'active' => 'bg-success',
                                                'pending' => 'bg-warning text-dark',
                                                'cancelled', 'expired' => 'bg-danger',
                                                default => 'bg-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">
                                            {{ ucfirst($status) }}
                                        </span>
                                    </td>
                                    <td>{{ optional($subscription->starts_at)->format('M d, Y') ?? 'N/A' }}</td>
                                    <td>{{ optional($subscription->ends_at)->format('M d, Y') ?? 'N/A' }}</td>
                                    <td>{{ $subscription->created_at->format('M d, Y') }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('admin-subscriptions.show', $subscription) }}"
                                           class="btn btn-sm btn-outline-primary radius-8 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="lucide:eye" class="text-sm"></iconify-icon>
                                            <span>View</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-4 text-muted">
                                        No subscriptions found. Adjust the filters or try a different search term.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-footer border-top bg-base py-12 px-24 d-flex justify-content-between align-items-center">
                <div>
                    Showing
                    @if($subscriptions->count())
                        {{ $subscriptions->firstItem() }} to {{ $subscriptions->lastItem() }}
                        of {{ $subscriptions->total() }} entries
                    @else
                        0 entries
                    @endif
                </div>
                <div>
                    {{ $subscriptions->withQueryString()->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


