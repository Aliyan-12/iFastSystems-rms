@extends('layout.layout')

@php
$title = 'Subscriptions';
@endphp

@section('content')

<div class="row gy-4">
    @if (session('success'))
        <div class="col-12">
            <div class="alert alert-success">{{ session('success') }}</div>
        </div>
    @endif
    @if (session('error'))
        <div class="col-12">
            <div class="alert alert-danger">{{ session('error') }}</div>
        </div>
    @endif

    @if($activeSubscription)
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12 shadow-sm">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-0 fw-semibold">Current Subscription</h5>
                        <small class="text-muted">Your active subscription details</small>
                    </div>
                    <span class="badge bg-{{ $activeSubscription->status === 'active' ? 'success' : 'warning' }} px-12 py-8 radius-8">
                        {{ ucfirst($activeSubscription->status) }}
                    </span>
                </div>
            </div>
            <div class="card-body p-24">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Plan:</strong> {{ $activeSubscription->plan->name }}</p>
                        <p><strong>Billing Period:</strong> {{ ucfirst($activeSubscription->billing_period) }}</p>
                        <p><strong>User Count:</strong> {{ $activeSubscription->user_count }}</p>
                        <p><strong>Amount:</strong> ${{ number_format($activeSubscription->amount, 2) }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Status:</strong> 
                            <span class="badge bg-{{ $activeSubscription->status === 'active' ? 'success' : 'warning' }}">
                                {{ ucfirst($activeSubscription->status) }}
                            </span>
                        </p>
                        <p><strong>Starts At:</strong> {{ $activeSubscription->starts_at->format('M d, Y') }}</p>
                        @if($activeSubscription->ends_at)
                        <p><strong>Ends At:</strong> {{ $activeSubscription->ends_at->format('M d, Y') }}</p>
                        @endif
                        @if($activeSubscription->next_billing_date)
                        <p><strong>Next Billing:</strong> {{ $activeSubscription->next_billing_date->format('M d, Y') }}</p>
                        @endif
                    </div>
                </div>
                <div class="mt-3">
                    <a href="{{ route('subscriptions.show', $activeSubscription) }}" class="btn btn-primary">View Details</a>
                    @if($activeSubscription->status === 'active')
                    <form action="{{ route('subscriptions.cancel', $activeSubscription) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this subscription?')">
                        @csrf
                        <button type="submit" class="btn btn-danger">Cancel Subscription</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @else
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12 shadow-sm">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-0 fw-semibold">Subscribe to a Plan</h5>
                        <small class="text-muted">Choose a plan that fits your needs</small>
                    </div>
                </div>
            </div>
            <div class="card-body p-24">
                <div class="alert alert-light border radius-8 mb-4">
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="mdi:information-outline" class="text-info"></iconify-icon>
                        <span class="text-muted">Price Per User:</span>
                        <strong class="text-primary">${{ number_format($pricePerUser, 2) }}/month</strong>
                    </div>
                </div>

                <form action="{{ route('subscriptions.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="billing_period" value="monthly" id="billing_period">
                    <input type="hidden" name="user_count" value="0" id="user_count">
                    
                    <div class="mb-20">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">
                            <iconify-icon icon="mdi:package-variant" class="me-1"></iconify-icon>
                            Select Plan <span class="text-danger">*</span>
                        </label>
                        <select class="form-control radius-8 border h-48-px" name="subscription_plan_id" id="plan_select" required>
                            <option value="">-- Select Plan --</option>
                            @foreach($plans as $plan)
                                @if($plan->supportsUsers($userCount))
                                <option value="{{ $plan->id }}" 
                                    data-min-users="{{ $plan->min_users }}"
                                    data-max-users="{{ $plan->max_users ?? 'unlimited' }}"
                                    data-price="{{ $plan->price_per_user_per_month }}"
                                    data-yearly-discount="{{ $plan->yearly_discount_percentage ?? 0 }}">
                                    {{ $plan->name }} ({{ $plan->min_users }}-{{ $plan->max_users ?? '∞' }} users)
                                </option>
                                @endif
                            @endforeach
                        </select>
                        @if($userCount >= 500)
                        <div class="alert alert-warning radius-8 mt-3 border-0">
                            <iconify-icon icon="mdi:alert-circle" class="me-1"></iconify-icon>
                            <strong>500+ users:</strong> Please contact support for custom pricing.
                        </div>
                        @endif
                    </div>
                    <div class="mb-20">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">
                            Billing Period <span class="text-danger">*</span>
                        </label>

                        <div class="d-flex gap-3">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input billing-period-radio" 
                                       type="radio" 
                                       name="billing_period" 
                                       id="billing_monthly" 
                                       value="monthly" 
                                       checked 
                                       required>
                                <label class="form-check-label fw-medium" for="billing_monthly">
                                    Monthly
                                </label>
                            </div>

                            <div class="form-check form-check-inline">
                                <input class="form-check-input billing-period-radio" 
                                       type="radio" 
                                       name="billing_period" 
                                       id="billing_yearly" 
                                       value="yearly" 
                                       required>
                                <label class="form-check-label fw-medium" for="billing_yearly">
                                    Yearly
                                </label>
                            </div>
                        </div>

                        <small class="text-success fw-medium mt-2 d-block" id="discount_info" style="display: none;"></small>
                    </div>


                    <div class="mb-20">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">
                            <iconify-icon icon="mdi:account-group" class="me-1"></iconify-icon>
                            Number of Users
                        </label>
                        <input type="text" class="form-control radius-8 border h-48-px bg-light" id="user_count_display" value="0" readonly>
                        <small class="text-muted mt-1 d-block">
                            <iconify-icon icon="mdi:information-outline" class="me-1"></iconify-icon>
                            Auto-set based on selected plan
                        </small>
                    </div>

                    <div class="mb-20">
                        <div class="alert alert-info radius-8 border-0 shadow-sm">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <strong id="cost_label" class="d-block mb-1">Estimated Monthly Cost:</strong>
                                    <span id="estimated_cost" class="h4 mb-0 fw-bold text-primary">$0.00</span>
                                </div>
                                <iconify-icon icon="mdi:currency-usd-circle" class="text-primary" style="font-size: 2.5rem;"></iconify-icon>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary btn-lg px-24 py-12 radius-8 d-flex align-items-center gap-2">
                            <iconify-icon icon="mdi:check-circle"></iconify-icon>
                            Subscribe Now
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const planSelect = document.getElementById('plan_select');
    const billingPeriodRadios = document.querySelectorAll('.billing-period-radio');
    const billingPeriodHidden = document.getElementById('billing_period');
    const userCountHidden = document.getElementById('user_count');
    const userCountDisplay = document.getElementById('user_count_display');
    const estimatedCost = document.getElementById('estimated_cost');
    const costLabel = document.getElementById('cost_label');
    const discountInfo = document.getElementById('discount_info');

    function getSelectedBillingPeriod() {
        const selectedRadio = document.querySelector('.billing-period-radio:checked');
        return selectedRadio ? selectedRadio.value : 'monthly';
    }

    function calculateCost() {
        const selectedOption = planSelect.options[planSelect.selectedIndex];
        const billingPeriod = getSelectedBillingPeriod();
        
        // Update hidden billing period field
        if (billingPeriodHidden) {
            billingPeriodHidden.value = billingPeriod;
        }
        
        if (selectedOption && selectedOption.value) {
            const pricePerUser = parseFloat(selectedOption.getAttribute('data-price')) || {{ $pricePerUser }};
            const yearlyDiscount = parseFloat(selectedOption.getAttribute('data-yearly-discount')) || 0;
            const maxUsers = selectedOption.getAttribute('data-max-users');
            
            // Auto-set user count to plan's max users (or 0 if unlimited)
            let userCount = 0;
            if (maxUsers !== 'unlimited') {
                userCount = parseInt(maxUsers) || 0;
            }
            
            // Update hidden field and display
            userCountHidden.value = userCount;
            userCountDisplay.value = userCount;
            
            // Calculate cost based on billing period
            let cost = 0;
            let costText = '';
            
            if (billingPeriod === 'yearly') {
                // Calculate yearly cost with discount
                const monthlyCost = userCount * pricePerUser;
                const yearlyCost = monthlyCost * 12;
                const discountAmount = yearlyCost * (yearlyDiscount / 100);
                cost = yearlyCost - discountAmount;
                
                costText = '$' + cost.toFixed(2) + ' per year';
                costLabel.textContent = 'Estimated Yearly Cost:';
                
                // Show discount info if discount is available
                if (yearlyDiscount > 0) {
                    discountInfo.style.display = 'block';
                    discountInfo.textContent = '🎉 You save ' + yearlyDiscount + '% on yearly subscription! Original: $' + yearlyCost.toFixed(2) + ', Discount: $' + discountAmount.toFixed(2);
                    discountInfo.className = 'text-success fw-medium mt-2 d-block';
                } else {
                    discountInfo.style.display = 'none';
                }
            } else {
                // Monthly cost
                cost = userCount * pricePerUser;
                costText = '$' + cost.toFixed(2) + ' per month';
                costLabel.textContent = 'Estimated Monthly Cost:';
                discountInfo.style.display = 'none';
            }
            
            estimatedCost.textContent = costText;
        } else {
            userCountHidden.value = 0;
            userCountDisplay.value = 0;
            estimatedCost.textContent = '$0.00';
            costLabel.textContent = 'Estimated Monthly Cost:';
            discountInfo.style.display = 'none';
        }
    }

    // Plan change event
    if (planSelect) {
        planSelect.addEventListener('change', calculateCost);
    }
    
    // Billing period radio buttons change events
    billingPeriodRadios.forEach(function(radio) {
        radio.addEventListener('change', function() {
            calculateCost();
        });
    });
    
    // Initial calculation
    calculateCost();
});
</script>
@endpush

