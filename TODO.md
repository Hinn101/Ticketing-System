# TODO - Fix M-Pesa Payment Callback Issue

## Task
Fix the M-Pesa payment callback URL construction in TicketController so payments reflect in the system.

## Steps:
- [x] Analyze the payment flow and identify the issue
- [ ] Fix the callback URL construction in TicketController::initiateStkPush()
- [ ] Add debug logging to track callback URL
- [ ] Test the fix

## Issue Identified:
The callback URL construction in TicketController::initiateStkPush() doesn't correctly handle production environments, especially when the application is hosted in a subdirectory or behind a proxy.

The current code:
```
php
$requestCallbackUrl = ($isLocalHost ? $request->getSchemeAndHttpHost() : 'https://'.$requestHost).$callbackPath;
```

This uses `$requestHost` which only contains the hostname (e.g., "example.com") without the base path. It should use `$request->getSchemeAndHttpHost()` which includes the full host URL.
