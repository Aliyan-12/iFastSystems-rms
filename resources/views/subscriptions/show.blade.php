@extends('layout.layout')

@php
$title = 'Subscription Details';
$subTitle = 'View subscription information';
@endphp

@section('content')

<div class="row gy-4">
    <div class="col-lg-12">
        <div class="card h-100 p-0 radius-12">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <h5 class="mb-0">Subscription Details</h5>
            </div>
            <div class="card-body p-24">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Plan Information</h6>
                        <p><strong>Plan:</strong> {{ $subscription->plan->name }}</p>
                        <p><strong>Description:</strong> {{ $subscription->plan->description ?? 'N/A' }}</p>
                        <p><strong>Billing Period:</strong> {{ ucfirst($subscription->billing_period) }}</p>
                        <p><strong>User Count:</strong> {{ $subscription->user_count }}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Subscription Details</h6>
                        <p><strong>Status:</strong> 
                            <span class="badge bg-{{ $subscription->status === 'active' ? 'success' : ($subscription->status === 'pending' ? 'warning' : 'danger') }}">
                                {{ ucfirst($subscription->status) }}
                            </span>
                        </p>
                        <p><strong>Amount:</strong> ${{ number_format($subscription->amount, 2) }}</p>
                        <p><strong>Starts At:</strong> {{ $subscription->starts_at->format('M d, Y') }}</p>
                        @if($subscription->ends_at)
                        <p><strong>Ends At:</strong> {{ $subscription->ends_at->format('M d, Y') }}</p>
                        @endif
                        @if($subscription->next_billing_date)
                        <p><strong>Next Billing:</strong> {{ $subscription->next_billing_date->format('M d, Y') }}</p>
                        @endif
                        <p><strong>Auto Renew:</strong> {{ $subscription->auto_renew ? 'Yes' : 'No' }}</p>
                    </div>
                </div>

                <div class="mt-4">
                    <h6>Payment History</h6>
                    @if($subscription->payments->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($subscription->payments as $payment)
                                <tr>
                                    <td>{{ $payment->created_at->format('M d, Y') }}</td>
                                    <td>${{ number_format($payment->amount, 2) }}</td>
                                    <td>
                                        <span class="badge bg-{{ $payment->status === 'completed' ? 'success' : ($payment->status === 'pending' ? 'warning' : 'danger') }}">
                                            {{ ucfirst($payment->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('payments.show', $payment) }}" class="btn btn-sm btn-primary">View</a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <p class="text-muted">No payments found</p>
                    @endif
                </div>

                <div class="mt-4">
                    <a href="{{ route('subscriptions.index') }}" class="btn btn-secondary">Back</a>
                    @if($subscription->status === 'active')
                    <form action="{{ route('subscriptions.cancel', $subscription) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this subscription?')">
                        @csrf
                        <button type="submit" class="btn btn-danger">Cancel Subscription</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

