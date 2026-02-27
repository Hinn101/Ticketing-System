<?php

namespace App\Http\Controllers;

use App\Models\MpesaPayment;
use App\Models\Setting;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    /**
     * Show ticket purchase page.
     */
    public function index()
    {
        return view('welcome', [
            'eventPrice' => $this->configuredEventPrice(),
            'currencyCode' => $this->currencyCode(),
        ]);
    }

    /**
     * Handle ticket purchase and trigger STK push.
     */
    public function buyTicket(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'amount' => 'nullable|numeric|min:1',
            'ticket_type' => 'nullable|in:single,corporate',
        ]);

        DB::beginTransaction();

        try {
            $phone = $this->normalizePhoneNumber($request->phone);
            $ticketType = (string) $request->input('ticket_type', 'single');
            $maxValidations = $ticketType === 'corporate' ? 8 : 1;
            $configuredEventPrice = $this->configuredEventPrice();
            $ticketAmount = $configuredEventPrice ?? (float) $request->input('amount', 0);

            if ($ticketAmount < 1) {
                throw new \InvalidArgumentException('Ticket amount is required and must be at least 1.');
            }

            $ticket = Ticket::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $phone,
                'ticket_code' => (string) Str::uuid(),
                'amount' => $ticketAmount,
                'ticket_type' => $ticketType,
                'validation_count' => 0,
                'max_validations' => $maxValidations,
                'is_paid' => false,
            ]);

            $checkoutRequestId = $this->initiateStkPush($ticket, $phone, $request);

            MpesaPayment::create([
                'ticket_id' => $ticket->id,
                'phone' => $phone,
                'amount' => (int) round($ticket->amount),
                'status' => 'pending',
                'checkout_request_id' => $checkoutRequestId,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'checkoutId' => $checkoutRequestId,
                'ticket_id' => $ticket->id,
                'message' => 'STK Push sent. Enter PIN on phone.',
            ]);
        } catch (\InvalidArgumentException $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();

            \Log::error('Ticket purchase failed.', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show ticket or payment waiting page.
     */
    public function showTicket($id)
    {
        $ticket = Ticket::with('payment')->findOrFail($id);

        if (
            !$ticket->is_paid &&
            $ticket->payment &&
            in_array($ticket->payment->status, ['completed', 'paid'], true)
        ) {
            $ticket->update(['is_paid' => true]);
            $ticket->refresh();
        }

        if (!$ticket->is_paid) {
            $checkoutRequestId = $ticket->payment ? $ticket->payment->checkout_request_id : null;

            return view('waiting', compact('ticket', 'checkoutRequestId'));
        }

        return view('ticket', compact('ticket'));
    }

    /**
     * Download paid ticket as PDF.
     */
    public function downloadTicket($id)
    {
        $ticket = Ticket::findOrFail($id);

        if (!$ticket->is_paid) {
            return redirect('/')->with('error', 'Payment not completed.');
        }

        $pdf = Pdf::loadView('ticket-pdf', compact('ticket'));

        return $pdf->download('Ticket-'.$ticket->ticket_code.'.pdf');
    }

    private function normalizePhoneNumber(string $phone): string
    {
        $normalized = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($normalized, '254') && strlen($normalized) === 12) {
            return $normalized;
        }

        if (str_starts_with($normalized, '0') && strlen($normalized) === 10) {
            return '254'.substr($normalized, 1);
        }

        if (str_starts_with($normalized, '7') && strlen($normalized) === 9) {
            return '254'.$normalized;
        }

        throw new \InvalidArgumentException('Invalid phone number format. Use 07XXXXXXXX or 2547XXXXXXXX.');
    }

    private function configuredEventPrice(): ?float
    {
        $configuredValue = Setting::getValue('event_price');
        if (!is_numeric($configuredValue)) {
            return null;
        }

        $eventPrice = (float) $configuredValue;

        return $eventPrice > 0 ? $eventPrice : null;
    }

    private function currencyCode(): string
    {
        return strtoupper(Setting::getValue('currency_code', 'KES') ?? 'KES');
    }

    private function initiateStkPush(Ticket $ticket, string $phone, Request $request): string
    {
        $consumerKey = (string) env('MPESA_CONSUMER_KEY');
        $consumerSecret = (string) env('MPESA_CONSUMER_SECRET');
        $shortcode = (string) env('MPESA_SHORTCODE');
        $passkey = (string) env('MPESA_PASSKEY');
        $configuredCallbackUrl = trim((string) env('MPESA_CALLBACK_URL'));
        $requestHost = (string) $request->getHost();
        $isLocalHost = in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);

        $baseUrl = rtrim($request->getBaseUrl(), '/');
        $baseUrl = preg_replace('/\/index\.php$/i', '', $baseUrl) ?: '';
        $requestCallbackUrl = $request->getSchemeAndHttpHost().$baseUrl.'/api/mpesa/callback';

        $callbackUrl = $configuredCallbackUrl !== '' ? $configuredCallbackUrl : $requestCallbackUrl;

        // Tunnels can rotate hostnames frequently, so prefer request-derived callback URL there.
        if (!$isLocalHost && str_contains($requestHost, 'ngrok')) {
            $callbackUrl = $requestCallbackUrl;
        }

        if (!$isLocalHost && !str_starts_with($callbackUrl, 'https://')) {
            $callbackUrl = preg_replace('/^http:\/\//i', 'https://', $callbackUrl) ?: $requestCallbackUrl;
        }

        if (!$consumerKey || !$consumerSecret || !$shortcode || !$passkey || !$callbackUrl) {
            throw new \RuntimeException('Missing M-Pesa configuration. Check MPESA_* environment variables.');
        }

        \Log::info('Initiating STK push.', [
            'ticket_id' => $ticket->id,
            'phone' => $phone,
            'host' => $requestHost,
            'request_base_url' => $request->getBaseUrl(),
            'configured_callback_url' => $configuredCallbackUrl ?: null,
            'callback_url' => $callbackUrl,
        ]);

        $client = new Client();

        $tokenResponse = $client->get(
            'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials',
            [
                'auth' => [$consumerKey, $consumerSecret],
                'verify' => false,
            ]
        );

        $token = json_decode($tokenResponse->getBody(), true);
        $accessToken = $token['access_token'] ?? null;

        if (!$accessToken) {
            throw new \RuntimeException('Access token not received from M-Pesa.');
        }

        $timestamp = now()->format('YmdHis');
        $password = base64_encode($shortcode.$passkey.$timestamp);

        $stkResponse = $client->post(
            'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest',
            [
                'headers' => [
                    'Authorization' => 'Bearer '.$accessToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'BusinessShortCode' => $shortcode,
                    'Password' => $password,
                    'Timestamp' => $timestamp,
                    'TransactionType' => 'CustomerPayBillOnline',
                    'Amount' => (int) round($ticket->amount),
                    'PartyA' => $phone,
                    'PartyB' => $shortcode,
                    'PhoneNumber' => $phone,
                    'CallBackURL' => $callbackUrl,
                    'AccountReference' => 'TICKET-'.$ticket->ticket_code,
                    'TransactionDesc' => 'Event Ticket Payment',
                ],
                'verify' => false,
            ]
        );

        $payload = json_decode($stkResponse->getBody(), true);
        $responseCode = (string) ($payload['ResponseCode'] ?? '');

        if ($responseCode !== '0') {
            $errorMessage = $payload['errorMessage']
                ?? $payload['ResponseDescription']
                ?? 'STK push request was not accepted.';

            throw new \RuntimeException($errorMessage);
        }

        $checkoutRequestId = $payload['CheckoutRequestID'] ?? null;
        if (!$checkoutRequestId) {
            throw new \RuntimeException('CheckoutRequestID not returned from M-Pesa.');
        }

        return $checkoutRequestId;
    }
}
