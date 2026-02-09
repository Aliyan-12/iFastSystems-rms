@extends('layout.layout')

@php
$title = 'Complete Payment';
$subTitle = 'Complete your subscription payment';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-8 offset-lg-2">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <h5 class="mb-0">Complete Payment</h5>
            </div>
            <div class="card-body p-24">
                <div class="text-center mb-4">
                    <h6>Subscription: {{ $subscription->plan->name }}</h6>
                    <p class="text-muted">Amount: ${{ number_format($subscription->amount, 2) }}</p>
                </div>

                @if($paymentLink)
                <div class="alert alert-info">
                    <p>Click the button below to complete your payment via Revolut:</p>
                    <a href="{{ $paymentLink }}" target="_blank" class="btn btn-primary btn-lg w-100">
                        Pay with Revolut
                    </a>
                </div>
                @else
                <div class="alert alert-warning">
                    <p>Payment link is being generated. Please wait...</p>
                </div>
                @endif

                <div class="mt-4">
                    <p class="text-muted small">
                        After completing the payment, your subscription will be activated automatically.
                        You can check the payment status in your subscription details.
                    </p>
                </div>

                <div class="mt-4">
                    <a href="{{ route('subscriptions.show', $subscription) }}" class="btn btn-secondary">View Subscription</a>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

