<?php

namespace App\Http\Controllers;

use App\Mail\TicketIssuedMail;
use App\Models\MpesaPayment;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class MpesaController extends Controller
{
    public function callback(Request $request)
    {
        Log::info('M-Pesa callback received.', ['payload' => $request->all()]);

        $callback = $request->input('Body.stkCallback');
        if (!$callback) {
            Log::warning('M-Pesa callback missing stkCallback node.');
            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Callback acknowledged'
            ]);
        }

        $checkoutId = data_get($callback, 'CheckoutRequestID');
        $resultCode = (int) data_get($callback, 'ResultCode', 1);
        $metadataItems = data_get($callback, 'CallbackMetadata.Item', []);
        $metadataItems = is_array($metadataItems) ? $metadataItems : [];
        $mpesaReceipt = $this->extractMetadataValue($metadataItems, 'MpesaReceiptNumber');

        if (!$checkoutId) {
            Log::warning('M-Pesa callback missing CheckoutRequestID.', ['callback' => $callback]);
            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Callback acknowledged'
            ]);
        }

        $payment = MpesaPayment::where('checkout_request_id', $checkoutId)->first();
        if (!$payment) {
            Log::warning('M-Pesa callback received for unknown checkout ID.', ['checkout_id' => $checkoutId]);
            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Callback acknowledged'
            ]);
        }

        $isSuccessful = $resultCode === 0;
        $this->applyPaymentResult($payment, $isSuccessful, $mpesaReceipt);

        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Callback processed successfully'
        ]);
    }

    public function checkPayment($checkoutId)
    {
        $payment = MpesaPayment::where('checkout_request_id', $checkoutId)->first();
        if (!$payment) {
            return response()->json(['status' => 'not_found'], 404);
        }

        if ($payment->status === 'pending' && $this->shouldSyncPendingPaymentFromDaraja($payment)) {
            $this->syncPendingPaymentFromDaraja($payment);
            $payment->refresh();
        }

        if (in_array($payment->status, ['completed', 'paid'], true)) {
            if ($payment->ticket && !$payment->ticket->is_paid) {
                $payment->ticket->update(['is_paid' => true]);
            }

            return response()->json([
                'status' => 'paid',
                'ticket_id' => $payment->ticket_id,
                'receipt' => $payment->mpesa_receipt
            ]);
        }

        if ($payment->status === 'failed') {
            return response()->json(['status' => 'failed']);
        }

        return response()->json(['status' => 'pending']);
    }

    private function syncPendingPaymentFromDaraja(MpesaPayment $payment): void
    {
        if ($payment->status !== 'pending' || empty($payment->checkout_request_id)) {
            return;
        }

        try {
            $queryResult = $this->queryDarajaStkStatus($payment->checkout_request_id);
            if (!$queryResult) {
                return;
            }

            if ($queryResult['status'] === 'completed') {
                Log::info('Pending payment reconciled as completed via STK query.', [
                    'checkout_id' => $payment->checkout_request_id,
                    'result_code' => $queryResult['result_code'] ?? null
                ]);
                $this->applyPaymentResult($payment, true, null);
                return;
            }

            if ($queryResult['status'] === 'failed') {
                Log::info('Pending payment reconciled as failed via STK query.', [
                    'checkout_id' => $payment->checkout_request_id,
                    'result_code' => $queryResult['result_code'] ?? null,
                    'result_desc' => $queryResult['result_desc'] ?? null
                ]);
                $this->applyPaymentResult($payment, false, null);
            }
        } catch (\Throwable $e) {
            Log::warning('Unable to reconcile pending payment using STK query.', [
                'checkout_id' => $payment->checkout_request_id,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function shouldSyncPendingPaymentFromDaraja(MpesaPayment $payment): bool
    {
        if ($payment->status !== 'pending' || empty($payment->checkout_request_id)) {
            return false;
        }

        $cooldownSeconds = (int) env('MPESA_STK_QUERY_COOLDOWN_SECONDS', 20);
        $cooldownSeconds = max(5, min($cooldownSeconds, 120));
        $cacheKey = 'mpesa:stk-query:last-attempt:'.$payment->checkout_request_id;

        if (Cache::has($cacheKey)) {
            return false;
        }

        Cache::put($cacheKey, now()->timestamp, now()->addSeconds($cooldownSeconds));

        return true;
    }

    /**
     * @return array{status:string,result_code:int|null,result_desc:string|null}|null
     */
    private function queryDarajaStkStatus(string $checkoutRequestId): ?array
    {
        $consumerKey = (string) env('MPESA_CONSUMER_KEY');
        $consumerSecret = (string) env('MPESA_CONSUMER_SECRET');
        $shortcode = (string) env('MPESA_SHORTCODE');
        $passkey = (string) env('MPESA_PASSKEY');

        if (!$consumerKey || !$consumerSecret || !$shortcode || !$passkey) {
            return null;
        }

        $client = new Client();

        $tokenResponse = $client->get(
            'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials',
            [
                'auth' => [$consumerKey, $consumerSecret],
                'verify' => false,
                'timeout' => 20
            ]
        );

        $tokenPayload = json_decode((string) $tokenResponse->getBody(), true);
        $accessToken = $tokenPayload['access_token'] ?? null;
        if (!$accessToken) {
            return null;
        }

        $timestamp = now()->format('YmdHis');
        $password = base64_encode($shortcode.$passkey.$timestamp);

        $queryResponse = $client->post(
            'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query',
            [
                'headers' => [
                    'Authorization' => 'Bearer '.$accessToken,
                    'Content-Type' => 'application/json'
                ],
                'json' => [
                    'BusinessShortCode' => $shortcode,
                    'Password' => $password,
                    'Timestamp' => $timestamp,
                    'CheckoutRequestID' => $checkoutRequestId
                ],
                'verify' => false,
                'timeout' => 20
            ]
        );

        $payload = json_decode((string) $queryResponse->getBody(), true);
        $resultCode = array_key_exists('ResultCode', $payload) ? (int) $payload['ResultCode'] : null;
        $resultDesc = isset($payload['ResultDesc']) ? (string) $payload['ResultDesc'] : null;

        $status = 'pending';
        if ($resultCode === 0) {
            $status = 'completed';
        } elseif (in_array($resultCode, [1032, 1037, 2001], true)) {
            $status = 'failed';
        } elseif (is_string($resultDesc)) {
            $desc = strtolower($resultDesc);
            if (
                str_contains($desc, 'cancelled') ||
                str_contains($desc, 'timeout') ||
                str_contains($desc, 'declined') ||
                str_contains($desc, 'insufficient')
            ) {
                $status = 'failed';
            }
        }

        return [
            'status' => $status,
            'result_code' => $resultCode,
            'result_desc' => $resultDesc,
        ];
    }

    private function applyPaymentResult(MpesaPayment $payment, bool $isSuccessful, ?string $mpesaReceipt): void
    {
        $wasAlreadySuccessful = in_array($payment->status, ['completed', 'paid'], true);

        $payment->update([
            'status' => $isSuccessful ? 'completed' : 'failed',
            'mpesa_receipt' => $mpesaReceipt ?: $payment->mpesa_receipt
        ]);

        $ticket = $payment->ticket;
        if ($ticket) {
            $ticketUpdates = ['is_paid' => $isSuccessful];

            if (Schema::hasColumn('tickets', 'payment_status')) {
                $ticketUpdates['payment_status'] = $isSuccessful ? 'paid' : 'failed';
            }

            if (($mpesaReceipt ?: $payment->mpesa_receipt) && Schema::hasColumn('tickets', 'mpesa_receipt')) {
                $ticketUpdates['mpesa_receipt'] = $mpesaReceipt ?: $payment->mpesa_receipt;
            }

            $ticket->update($ticketUpdates);
        }

        if ($isSuccessful && !$wasAlreadySuccessful && $ticket && !empty($ticket->email)) {
            try {
                Mail::to($ticket->email)->send(new TicketIssuedMail($ticket->fresh()));
                Log::info('Ticket email sent.', [
                    'ticket_id' => $ticket->id,
                    'email' => $ticket->email
                ]);
            } catch (\Throwable $e) {
                Log::error('Failed to send ticket email.', [
                    'ticket_id' => $ticket->id,
                    'email' => $ticket->email,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    private function extractMetadataValue(array $metadataItems, string $fieldName)
    {
        foreach ($metadataItems as $item) {
            if (is_array($item) && ($item['Name'] ?? null) === $fieldName) {
                return $item['Value'] ?? null;
            }
        }

        return null;
    }
}
