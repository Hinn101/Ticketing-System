<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MpesaPayment;
use App\Models\Setting;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PanelController extends Controller
{
    public function dashboard()
    {
        $currency = $this->currencyCode();
        $configuredEventPrice = Setting::getValue('event_price');
        $eventPrice = is_numeric($configuredEventPrice) ? (float) $configuredEventPrice : null;

        $stats = [
            'total_tickets' => Ticket::count(),
            'paid_tickets' => Ticket::where('is_paid', true)->count(),
            'pending_tickets' => Ticket::where('is_paid', false)->count(),
            'failed_tickets' => Ticket::where('is_paid', false)->where('payment_status', 'failed')->count(),
            'used_tickets' => Ticket::where('is_used', true)->count(),
            'unused_paid_tickets' => Ticket::where('is_paid', true)->where('is_used', false)->count(),
            'total_revenue' => (float) Ticket::where('is_paid', true)->sum('amount'),
            'today_tickets' => Ticket::whereDate('created_at', now()->toDateString())->count(),
            'today_revenue' => (float) Ticket::where('is_paid', true)->whereDate('updated_at', now()->toDateString())->sum('amount'),
        ];

        $recentTickets = Ticket::with('payment')->latest('id')->take(10)->get();
        $recentPayments = MpesaPayment::with('ticket')->latest('id')->take(10)->get();

        return view('admin.dashboard', [
            'pageTitle' => 'Dashboard',
            'systemName' => $this->systemName(),
            'currency' => $currency,
            'eventPrice' => $eventPrice,
            'stats' => $stats,
            'recentTickets' => $recentTickets,
            'recentPayments' => $recentPayments,
        ]);
    }

    public function tickets(Request $request)
    {
        $query = Ticket::with('payment')->latest('id');

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('ticket_code', 'like', '%'.$search.'%')
                    ->orWhereHas('payment', function ($paymentQuery) use ($search) {
                        $paymentQuery->where('mpesa_receipt', 'like', '%'.$search.'%')
                            ->orWhere('checkout_request_id', 'like', '%'.$search.'%');
                    });
            });
        }

        $status = $request->query('status');
        if (in_array($status, ['paid', 'pending', 'failed'], true)) {
            if ($status === 'paid') {
                $query->where('is_paid', true);
            } else {
                $query->where('is_paid', false)->where('payment_status', $status);
            }
        }

        $used = $request->query('used');
        if ($used === '1') {
            $query->where('is_used', true);
        } elseif ($used === '0') {
            $query->where('is_used', false);
        }

        $ticketType = $request->query('ticket_type');
        if (in_array($ticketType, ['single', 'corporate'], true)) {
            $query->where('ticket_type', $ticketType);
        }

        $perPage = (int) Setting::getValue('admin_items_per_page', '20');
        $perPage = max(5, min($perPage, 100));

        $tickets = $query->paginate($perPage)->withQueryString();

        return view('admin.tickets.index', [
            'pageTitle' => 'Tickets',
            'systemName' => $this->systemName(),
            'currency' => $this->currencyCode(),
            'tickets' => $tickets,
            'filters' => [
                'search' => $search,
                'status' => (string) $status,
                'used' => (string) $used,
                'ticket_type' => (string) $ticketType,
            ],
        ]);
    }

    public function ticketDetails(Ticket $ticket)
    {
        $ticket->load('payment');

        return view('admin.tickets.show', [
            'pageTitle' => 'Ticket Details',
            'systemName' => $this->systemName(),
            'currency' => $this->currencyCode(),
            'ticket' => $ticket,
        ]);
    }

    public function validationPage()
    {
        $latestValidated = Ticket::with('payment')
            ->where('validation_count', '>', 0)
            ->latest('used_at')
            ->take(12)
            ->get();

        return view('admin.validate', [
            'pageTitle' => 'Scan & Validate',
            'systemName' => $this->systemName(),
            'currency' => $this->currencyCode(),
            'latestValidated' => $latestValidated,
        ]);
    }

    public function validateTicket(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'ticket_code' => 'required|string|max:255',
        ]);

        $ticketCode = trim($payload['ticket_code']);

        return DB::transaction(function () use ($ticketCode) {
            $ticket = Ticket::with('payment')
                ->where('ticket_code', $ticketCode)
                ->lockForUpdate()
                ->first();

            if (!$ticket) {
                return response()->json([
                    'result' => 'invalid',
                    'message' => 'Ticket not found. Check the QR code and try again.',
                    'ticket' => null,
                ]);
            }

            if (!$ticket->is_paid) {
                return response()->json([
                    'result' => 'unpaid',
                    'message' => 'Ticket exists but payment is not completed.',
                    'ticket' => $this->ticketPayload($ticket),
                ]);
            }

            $maxValidations = $ticket->validationLimit();
            $usedValidations = $ticket->validationsUsed();

            if ($usedValidations >= $maxValidations) {
                return response()->json([
                    'result' => 'used',
                    'message' => 'Ticket has reached the validation limit.',
                    'ticket' => $this->ticketPayload($ticket),
                ]);
            }

            $updatedValidationCount = $usedValidations + 1;
            $isFullyUsed = $updatedValidationCount >= $maxValidations;

            $ticket->update([
                'validation_count' => $updatedValidationCount,
                'max_validations' => $maxValidations,
                'is_used' => $isFullyUsed,
                'used_at' => now(),
            ]);

            $ticket->refresh()->load('payment');
            $remaining = $ticket->remainingValidations();

            return response()->json([
                'result' => 'valid',
                'message' => $isFullyUsed
                    ? 'Ticket is valid. Final allowed entry approved.'
                    : 'Ticket is valid. Entry approved. Remaining validations: '.$remaining.'.',
                'ticket' => $this->ticketPayload($ticket),
            ]);
        });
    }

    public function settings()
    {
        $settingsReady = Schema::hasTable('settings');
        $defaults = $this->settingsDefaults();

        $settings = [];
        foreach ($defaults as $key => $value) {
            $settings[$key] = Setting::getValue($key, $value);
        }

        return view('admin.settings', [
            'pageTitle' => 'General Settings',
            'systemName' => $this->systemName(),
            'settingsReady' => $settingsReady,
            'settings' => $settings,
        ]);
    }

    public function updateSettings(Request $request)
    {
        if (!Schema::hasTable('settings')) {
            return back()->with('error', 'Settings table is missing. Run database migrations first.');
        }

        $data = $request->validate([
            'system_name' => 'required|string|max:120',
            'organization_name' => 'nullable|string|max:160',
            'support_email' => 'nullable|email|max:255',
            'support_phone' => 'nullable|string|max:30',
            'currency_code' => 'required|string|max:8',
            'event_price' => 'nullable|numeric|min:1|max:99999999.99',
            'ticket_footer_note' => 'nullable|string|max:500',
            'admin_items_per_page' => 'required|integer|min:5|max:100',
        ]);

        Setting::setMany([
            'system_name' => $data['system_name'],
            'organization_name' => $data['organization_name'] ?? null,
            'support_email' => $data['support_email'] ?? null,
            'support_phone' => $data['support_phone'] ?? null,
            'currency_code' => strtoupper($data['currency_code']),
            'event_price' => isset($data['event_price']) && $data['event_price'] !== null
                ? number_format((float) $data['event_price'], 2, '.', '')
                : null,
            'ticket_footer_note' => $data['ticket_footer_note'] ?? null,
            'admin_items_per_page' => (string) $data['admin_items_per_page'],
        ]);

        return back()->with('status', 'Settings updated successfully.');
    }

    private function systemName(): string
    {
        return Setting::getValue('system_name', 'Rainforest Ticketing Admin') ?? 'Rainforest Ticketing Admin';
    }

    private function currencyCode(): string
    {
        return strtoupper(Setting::getValue('currency_code', 'KES') ?? 'KES');
    }

    /**
     * @return array<string, string>
     */
    private function settingsDefaults(): array
    {
        return [
            'system_name' => 'Rainforest Ticketing Admin',
            'organization_name' => 'Rainforest Express',
            'support_email' => '',
            'support_phone' => '',
            'currency_code' => 'KES',
            'event_price' => '',
            'ticket_footer_note' => 'Present a valid QR code at boarding.',
            'admin_items_per_page' => '20',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ticketPayload(Ticket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'name' => $ticket->name,
            'email' => $ticket->email,
            'phone' => $ticket->phone,
            'ticket_code' => $ticket->ticket_code,
            'amount' => $ticket->amount,
            'ticket_type' => $ticket->ticket_type ?: 'single',
            'is_paid' => (bool) $ticket->is_paid,
            'is_used' => (bool) $ticket->is_used,
            'validation_count' => $ticket->validationsUsed(),
            'max_validations' => $ticket->validationLimit(),
            'remaining_validations' => $ticket->remainingValidations(),
            'used_at' => optional($ticket->used_at)->toDateTimeString(),
            'mpesa_receipt' => $ticket->mpesa_receipt ?: optional($ticket->payment)->mpesa_receipt,
            'transaction_id' => optional($ticket->payment)->checkout_request_id,
        ];
    }
}
