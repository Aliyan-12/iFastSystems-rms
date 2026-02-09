<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Payment;
use App\Models\Subscription;

class RevolutService
{
    private string $apiKey;
    private string $baseUrl;
    private bool $isSandbox;
    private bool $enabled;

    public function __construct()
    {
        // Ensure apiKey is always a string (never null) to satisfy typed property
        $this->apiKey = (string) (config('services.revolut.api_key') ?? '');
        $this->isSandbox = config('services.revolut.sandbox', true);
        $this->enabled = !empty($this->apiKey);
        
        // Set base URL based on environment (as per Revolut documentation)
        // Sandbox: https://sandbox-b2b.revolut.com/api/1.0
        // Production: https://b2b.revolut.com/api/1.0
        // Reference: https://developer.revolut.com/docs/guides/manage-accounts/get-started/prepare-sandbox-environment
        $this->baseUrl = $this->isSandbox 
            ? 'https://sandbox-b2b.revolut.com/api/1.0' 
            : 'https://b2b.revolut.com/api/1.0';
        
        // If API key is missing, Revolut integration is effectively disabled.
        // We intentionally do NOT throw/log here to allow the app to run without keys.
    }

    /**
     * Create an order in Revolut
     */
    public function createOrder(array $data): array
    {
        // If Revolut is disabled (no API key), short-circuit with a safe response
        if (!$this->enabled) {
            return [
                'success' => false,
                'error' => 'Revolut integration is disabled (no API key configured).',
            ];
        }
        
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/orders", [
                'amount' => $data['amount'],
                'currency' => $data['currency'] ?? 'USD',
                'description' => $data['description'] ?? 'Subscription Payment',
                'customer_email' => $data['customer_email'] ?? null,
                'metadata' => $data['metadata'] ?? [],
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Failed to create order',
                'status' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('Revolut createOrder error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get order details
     */
    public function getOrder(string $orderId): array
    {
        if (!$this->enabled) {
            return [
                'success' => false,
                'error' => 'Revolut integration is disabled (no API key configured).',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])->get("{$this->baseUrl}/orders/{$orderId}");

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Failed to get order',
                'status' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('Revolut getOrder error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a payment link for an order
     */
    public function createPaymentLink(string $orderId, array $options = []): array
    {
        if (!$this->enabled) {
            return [
                'success' => false,
                'error' => 'Revolut integration is disabled (no API key configured).',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/orders/{$orderId}/payment-link", $options);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Failed to create payment link',
                'status' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('Revolut createPaymentLink error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Capture a payment
     */
    public function capturePayment(string $orderId): array
    {
        if (!$this->enabled) {
            return [
                'success' => false,
                'error' => 'Revolut integration is disabled (no API key configured).',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])->post("{$this->baseUrl}/orders/{$orderId}/capture");

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Failed to capture payment',
                'status' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('Revolut capturePayment error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Cancel an order
     */
    public function cancelOrder(string $orderId): array
    {
        if (!$this->enabled) {
            return [
                'success' => false,
                'error' => 'Revolut integration is disabled (no API key configured).',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])->post("{$this->baseUrl}/orders/{$orderId}/cancel");

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Failed to cancel order',
                'status' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('Revolut cancelOrder error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Refund a payment
     */
    public function refundPayment(string $orderId, ?float $amount = null): array
    {
        if (!$this->enabled) {
            return [
                'success' => false,
                'error' => 'Revolut integration is disabled (no API key configured).',
            ];
        }

        try {
            $data = [];
            if ($amount !== null) {
                $data['amount'] = $amount;
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/orders/{$orderId}/refund", $data);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Failed to refund payment',
                'status' => $response->status(),
            ];
        } catch (\Exception $e) {
            Log::error('Revolut refundPayment error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $webhookSecret = config('services.revolut.webhook_secret', '');
        $expectedSignature = hash_hmac('sha256', $payload, $webhookSecret);
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Process webhook event
     */
    public function processWebhook(array $event): void
    {
        $eventType = $event['event'] ?? null;
        $orderId = $event['order_id'] ?? null;

        if (!$eventType || !$orderId) {
            return;
        }

        // Find payment by order ID
        $payment = Payment::where('revolut_order_id', $orderId)->first();
        
        if (!$payment) {
            Log::warning("Payment not found for Revolut order: {$orderId}");
            return;
        }

        // Update payment status based on event type
        match ($eventType) {
            'ORDER_COMPLETED', 'PAYMENT_COMPLETED' => $payment->markAsCompleted(),
            'ORDER_FAILED', 'PAYMENT_FAILED' => $payment->markAsFailed(),
            default => null,
        };

        // Update subscription if payment is completed
        if ($eventType === 'ORDER_COMPLETED' || $eventType === 'PAYMENT_COMPLETED') {
            $subscription = $payment->subscription;
            if ($subscription && $subscription->status === 'pending') {
                $subscription->update([
                    'status' => 'active',
                    'starts_at' => now(),
                    'ends_at' => $subscription->calculateNextBillingDate(),
                    'next_billing_date' => $subscription->calculateNextBillingDate(),
                ]);
            }
        }
    }
}

