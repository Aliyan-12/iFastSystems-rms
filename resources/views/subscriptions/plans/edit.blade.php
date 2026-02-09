@extends('layout.layout')

@php
$title = 'Edit Subscription Plan';
$subTitle = 'Update subscription plan details';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-8">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <h5 class="mb-0">Edit Subscription Plan</h5>
            </div>

            <div class="card-body p-24">
                @if ($errors->any())
                    <div class="alert alert-danger mb-16">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('subscription-plans.update', $subscriptionPlan) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Plan Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control radius-8" name="name" value="{{ old('name', $subscriptionPlan->name) }}" required>
                        </div>
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Type <span class="text-danger">*</span></label>
                            <select class="form-control radius-8" name="slug" required>
                                <option value="">Select Type</option>
                                <option value="small" {{ old('slug', $subscriptionPlan->slug) == 'small' ? 'selected' : '' }}>Small</option>
                                <option value="medium" {{ old('slug', $subscriptionPlan->slug) == 'medium' ? 'selected' : '' }}>Medium</option>
                                <option value="corporate" {{ old('slug', $subscriptionPlan->slug) == 'corporate' ? 'selected' : '' }}>Corporate</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-20">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
                        <textarea class="form-control radius-8" name="description" rows="2">{{ old('description', $subscriptionPlan->description) }}</textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Min Users <span class="text-danger">*</span></label>
                            <input type="number" class="form-control radius-8" name="min_users" value="{{ old('min_users', $subscriptionPlan->min_users ?? 0) }}" min="0" required readonly style="background-color: #f8f9fa;">
                            <small class="text-muted">Default: 0</small>
                        </div>
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Max Users</label>
                            <input type="text" class="form-control radius-8" id="max_users_display" value="{{ old('max_users', $subscriptionPlan->max_users) ?? 'Auto-set based on plan type' }}" readonly style="background-color: #f8f9fa;">
                            <input type="hidden" name="max_users" id="max_users_hidden" value="{{ old('max_users', $subscriptionPlan->max_users) }}">
                            <small class="text-muted">Auto-set based on plan type (Small: 100, Medium: 250, Corporate: 500)</small>
                        </div>
                    </div>

                    {{-- Commented out for now --}}
                    {{-- <div class="row">
                        <div class="col-md-4 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Max Services</label>
                            <input type="number" class="form-control radius-8" name="max_services" value="{{ old('max_services', $subscriptionPlan->max_services) }}" min="0">
                        </div>
                        <div class="col-md-4 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Max Equipment</label>
                            <input type="number" class="form-control radius-8" name="max_equipment" value="{{ old('max_equipment', $subscriptionPlan->max_equipment) }}" min="0">
                        </div>
                        <div class="col-md-4 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Max Projects</label>
                            <input type="number" class="form-control radius-8" name="max_projects" value="{{ old('max_projects', $subscriptionPlan->max_projects) }}" min="0">
                        </div>
                    </div> --}}

                    <div class="row">
                        <div class="col-md-6 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Yearly Discount Percentage</label>
                            <input type="number" class="form-control radius-8" name="yearly_discount_percentage" value="{{ old('yearly_discount_percentage', $subscriptionPlan->yearly_discount_percentage) }}" min="0" max="100" step="0.01" placeholder="e.g., 10.00">
                            <small class="text-muted">Enter discount percentage for yearly subscriptions (0-100). Example: 10 means 10% discount.</small>
                        </div>
                    </div>

                    <div class="mb-20">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $subscriptionPlan->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3">
                        <a href="{{ route('subscription-plans.index') }}" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const planTypeSelect = document.querySelector('select[name="slug"]');
    const maxUsersDisplay = document.getElementById('max_users_display');
    const maxUsersHidden = document.getElementById('max_users_hidden');
    
    const maxUsersMap = {
        'small': 100,
        'medium': 250,
        'corporate': 500
    };
    
    function updateMaxUsers() {
        const selectedType = planTypeSelect.value;
        if (selectedType && maxUsersMap[selectedType]) {
            const maxUsers = maxUsersMap[selectedType];
            maxUsersDisplay.value = maxUsers;
            maxUsersHidden.value = maxUsers;
        } else {
            const currentValue = maxUsersHidden.value || 'Auto-set based on plan type';
            maxUsersDisplay.value = currentValue;
        }
    }
    
    planTypeSelect.addEventListener('change', updateMaxUsers);
    updateMaxUsers(); // Initial call
});
</script>

@endsection

