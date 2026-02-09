@extends('layout.layout')

@php
$title = 'Subscription Settings';
$subTitle = 'Configure subscription settings';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-8">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <h5 class="mb-0">Subscription Settings</h5>
            </div>

            <div class="card-body p-24">
                @if (session('success'))
                    <div class="alert alert-success mb-16">{{ session('success') }}</div>
                @endif

                <form action="{{ route('subscription-settings.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-20">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Price Per User Per Month (USD) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control radius-8" name="price_per_user_per_month" 
                               value="{{ old('price_per_user_per_month', $settings['price_per_user_per_month']->value ?? 1.00) }}" 
                               step="0.01" min="0" required>
                        <small class="text-muted">Default price per user per month for all plans</small>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3">
                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

