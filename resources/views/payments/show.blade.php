@extends('layout.layout')

@php
$title = 'Payment Details';
$subTitle = 'View payment information';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-8">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <h5 class="mb-0">Payment Details</h5>
            </div>
            <div class="card-body p-24">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Payment Information</h6>
                        <p><strong>Amount:</strong> ${{ number_format($payment->amount, 2) }}</p>
                        <p><strong>Currency:</strong> {{ $payment->currency }}</p>
                        <p><strong>Status:</strong> 
                            <span class="badge bg-{{ $payment->status === 'completed' ? 'success' : ($payment->status === 'pending' ? 'warning' : 'danger') }}">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </p>
                        <p><strong>Payment Method:</strong> {{ ucfirst($payment->payment_method) }}</p>
                        @if($payment->paid_at)
                        <p><strong>Paid At:</strong> {{ $payment->paid_at->format('M d, Y H:i') }}</p>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <h6>Subscription Information</h6>
                        @if($payment->subscription)
                        <p><strong>Plan:</strong> {{ $payment->subscription->plan->name }}</p>
                        <p><strong>Billing Period:</strong> {{ ucfirst($payment->subscription->billing_period) }}</p>
                        <p><strong>User Count:</strong> {{ $payment->subscription->user_count }}</p>
                        @endif
                        @if($payment->revolut_order_id)
                        <p><strong>Revolut Order ID:</strong> {{ $payment->revolut_order_id }}</p>
                        @endif
                        @if($payment->revolut_payment_id)
                        <p><strong>Revolut Payment ID:</strong> {{ $payment->revolut_payment_id }}</p>
                        @endif
                    </div>
                </div>

                @if($payment->description)
                <div class="mt-4">
                    <h6>Description</h6>
                    <p>{{ $payment->description }}</p>
                </div>
                @endif

                <div class="mt-4">
                    <a href="{{ route('payments.index') }}" class="btn btn-secondary">Back</a>
                    @if($payment->status === 'failed')
                    <form action="{{ route('payments.retry', $payment) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-warning">Retry Payment</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

