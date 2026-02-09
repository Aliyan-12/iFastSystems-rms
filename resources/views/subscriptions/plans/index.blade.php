@extends('layout.layout')

@php
$title = 'Subscription Plans';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
                <div class="d-flex flex-column">
                    <h5 class="mb-0">Subscription Plans</h5>
                    <small class="text-muted mb-0">Configure and manage subscription packages.</small>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center" style="gap: 0;">
                        <form class="navbar-search" method="GET" action="{{ route('subscription-plans.index') }}" id="subscriptionPlansSearchForm">
                            <input type="text"
                                   class="bg-base h-40-px w-auto"
                                   name="q"
                                   value="{{ request('q') }}"
                                   placeholder="Search plan">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </form>
                        <button type="submit"
                                form="subscriptionPlansSearchForm"
                                class="btn btn-sm btn-primary d-flex align-items-center justify-content-center"
                                style="width: 40px; height: 40px; margin-left: -1px;"
                                title="Search">
                            <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                        </button>
                    </div>

                    <a href="{{ route('subscription-plans.index') }}"
                       class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1"
                       style="width: auto; height: 40px;"
                       title="Clear Filter">
                        <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                        <span>Clear Filter</span>
                    </a>

                    <a href="{{ route('subscription-plans.create') }}"
                       class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2">
                        <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
                        Add Plan
                    </a>
                </div>
            </div>

            <div class="card-body p-24">
                @if (session('success'))
                    <div class="alert alert-success mb-16">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger mb-16">{{ session('error') }}</div>
                @endif

                <div class="table-responsive scroll-sm">
                    <table class="table bordered-table sm-table mb-0">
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
                                <th>Name</th>
                                <th>User Range</th>
                                <th>Max Services</th>
                                <th>Max Equipment</th>
                                <th>Max Projects</th>
                                <th>Price/User/Month</th>
                                <th>Yearly Discount</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($plans as $index => $plan)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-10">
                                        <div class="form-check style-check d-flex align-items-center">
                                            <input class="form-check-input radius-4 border border-neutral-400" type="checkbox" disabled>
                                        </div>
                                        {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                                    </div>
                                </td>
                                <td><span class="fw-medium text-secondary-light">{{ $plan->name }}</span></td>
                                <td>
                                    <span class="text-secondary-light">
                                        {{ $plan->min_users }}-{{ $plan->max_users ?? '∞' }}
                                    </span>
                                </td>
                                <td><span class="text-secondary-light">{{ $plan->max_services ?? '∞' }}</span></td>
                                <td><span class="text-secondary-light">{{ $plan->max_equipment ?? '∞' }}</span></td>
                                <td><span class="text-secondary-light">{{ $plan->max_projects ?? '∞' }}</span></td>
                                <td><span class="text-secondary-light">${{ number_format($plan->price_per_user_per_month, 2) }}</span></td>
                                <td>
                                    <span class="text-secondary-light">
                                        @if($plan->yearly_discount_percentage)
                                            {{ number_format($plan->yearly_discount_percentage, 2) }}%
                                        @else
                                            —
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $plan->is_active ? 'success' : 'danger' }}">
                                        {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-10 justify-content-center">
                                        <a href="{{ route('subscription-plans.edit', $plan) }}" 
                                           class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">
                                            <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                        </a>
                                        <form action="{{ route('subscription-plans.destroy', $plan) }}" method="POST" 
                                              onsubmit="return confirm('Delete this plan?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle border-0">
                                                <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <span class="text-secondary-light">No plans found</span>
                                </td>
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

