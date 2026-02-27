@extends('admin.layout')

@section('content')
    @if (!$settingsReady)
        <div class="flash warning">
            Settings table is missing. Run <code>php artisan migrate</code> to enable persistent settings.
        </div>
    @endif

    <div class="card">
        <h3 style="margin:0 0 12px;font-family:'Manrope',sans-serif;font-size:20px;">General System Settings</h3>
        <p style="margin:0 0 14px;font-size:14px;color:#5f788d;">
            Configure branding, support contacts, event pricing, currency, and admin panel behavior.
        </p>

        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            <div class="form-row">
                <div class="field">
                    <label for="system_name">System Name</label>
                    <input id="system_name" type="text" name="system_name" value="{{ old('system_name', $settings['system_name']) }}" required>
                </div>
                <div class="field">
                    <label for="organization_name">Organization Name</label>
                    <input id="organization_name" type="text" name="organization_name" value="{{ old('organization_name', $settings['organization_name']) }}">
                </div>
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="support_email">Support Email</label>
                    <input id="support_email" type="email" name="support_email" value="{{ old('support_email', $settings['support_email']) }}">
                </div>
                <div class="field">
                    <label for="support_phone">Support Phone</label>
                    <input id="support_phone" type="text" name="support_phone" value="{{ old('support_phone', $settings['support_phone']) }}">
                </div>
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="currency_code">Currency Code</label>
                    <input id="currency_code" type="text" name="currency_code" value="{{ old('currency_code', $settings['currency_code']) }}" maxlength="8" required>
                </div>
                <div class="field">
                    <label for="event_price">Event Price</label>
                    <input id="event_price" type="number" min="1" step="0.01" name="event_price" value="{{ old('event_price', $settings['event_price']) }}" placeholder="Leave blank to allow manual amount">
                </div>
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="admin_items_per_page">Admin Items Per Page</label>
                    <input id="admin_items_per_page" type="number" min="5" max="100" name="admin_items_per_page" value="{{ old('admin_items_per_page', $settings['admin_items_per_page']) }}" required>
                </div>
                <div></div>
            </div>

            <div class="field">
                <label for="ticket_footer_note">Ticket Footer Note</label>
                <textarea id="ticket_footer_note" name="ticket_footer_note">{{ old('ticket_footer_note', $settings['ticket_footer_note']) }}</textarea>
            </div>

            <button class="btn btn-primary" type="submit">Save Settings</button>
        </form>
    </div>
@endsection
