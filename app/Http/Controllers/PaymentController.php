<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Subscription;
use App\Services\RevolutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    protected $revolutService;

    public function __construct(RevolutService $revolutService)
    {
        $this->revolutService = $revolutService;
    }

    /**
     * Display payment history
     */
    public function index()
    {
        $user = Auth::user();
        $company = $user->company;

        if (!$company) {
            return redirect()->route('dashboard')
                ->with('error', 'No company associated with your account.');
        }

        $payments = Payment::where('company_id', $company->id)
            ->with(['subscription.plan'])
            ->latest()
            ->paginate(10);

        return view('payments.index', compact('payments'));
    }

    /**
     * Show payment details
     */
    public function show(Payment $payment)
    {
        $user = Auth::user();
        
        if ($user->company_id !== $payment->company_id && !$user->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $payment->load(['subscription.plan', 'company']);

        // Refresh payment status from Revolut if pending
        if ($payment->isPending() && $payment->revolut_order_id) {
            $orderResult = $this->revolutService->getOrder($payment->revolut_order_id);
            if ($orderResult['success']) {
                $orderData = $orderResult['data'];
                $status = $this->mapRevolutStatusToPaymentStatus($orderData['state'] ?? '');
                if ($status !== $payment->status) {
                    $payment->update([
                        'status' => $status,
                        'revolut_response' => $orderData,
                        'paid_at' => $status === 'completed' ? now() : null,
                    ]);
                }
            }
        }

        return view('payments.show', compact('payment'));
    }

    /**
     * Retry payment
     */
    public function retry(Payment $payment)
    {
        $user = Auth::user();
        
        if ($user->company_id !== $payment->company_id && !$user->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        if ($payment->status !== 'failed') {
            return redirect()->back()->with('error', 'Only failed payments can be retried.');
        }

        $subscription = $payment->subscription;
        
        if (!$subscription || $subscription->revolut_order_id) {
            // Create new payment link
            $paymentLinkResult = $this->revolutService->createPaymentLink($subscription->revolut_order_id);
            
            if ($paymentLinkResult['success']) {
                $paymentLink = $paymentLinkResult['data']['checkout_url'] ?? $paymentLinkResult['data']['public_id'] ?? null;
                return redirect()->route('subscriptions.payment', $subscription)
                    ->with('payment_link', $paymentLink);
            }
        }

        return redirect()->back()->with('error', 'Failed to create payment link.');
    }

    /**
     * Map Revolut order state to payment status
     */
    private function mapRevolutStatusToPaymentStatus(string $state): string
    {
        return match (strtolower($state)) {
            'completed', 'authorised' => 'completed',
            'pending', 'processing' => 'processing',
            'failed', 'declined' => 'failed',
            'cancelled' => 'cancelled',
            default => 'pending',
        };
    }
}

