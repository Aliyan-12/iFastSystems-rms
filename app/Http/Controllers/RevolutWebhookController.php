<?php

namespace App\Http\Controllers;

use App\Models\RevolutWebhook;
use App\Services\RevolutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RevolutWebhookController extends Controller
{
    protected $revolutService;

    public function __construct(RevolutService $revolutService)
    {
        $this->revolutService = $revolutService;
    }

    /**
     * Handle Revolut webhook
     */
    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('Revolut-Signature', '');

        // Verify webhook signature
        if (!$this->revolutService->verifyWebhookSignature($payload, $signature)) {
            Log::warning('Revolut webhook signature verification failed');
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $data = json_decode($payload, true);
        
        if (!$data) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        // Store webhook
        $webhook = RevolutWebhook::create([
            'event_type' => $data['event'] ?? 'unknown',
            'revolut_id' => $data['id'] ?? null,
            'payload' => $data,
            'status' => 'pending',
        ]);

        try {
            // Process webhook
            $this->revolutService->processWebhook($data);
            $webhook->markAsProcessed();
        } catch (\Exception $e) {
            Log::error('Revolut webhook processing error: ' . $e->getMessage());
            $webhook->markAsFailed($e->getMessage());
            return response()->json(['error' => 'Processing failed'], 500);
        }

        return response()->json(['status' => 'ok'], 200);
    }
}

