<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLoginForm(Request $request)
    {
        if ($request->session()->get('admin_authenticated', false)) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        $adminEmail = (string) env('ADMIN_EMAIL', 'admin@ticketing.local');
        $adminPassword = (string) env('ADMIN_PASSWORD', 'admin12345');
        $adminPasswordHash = trim((string) env('ADMIN_PASSWORD_HASH', ''));

        $emailMatches = strcasecmp($credentials['email'], $adminEmail) === 0;
        $passwordMatches = $adminPasswordHash !== ''
            ? Hash::check($credentials['password'], $adminPasswordHash)
            : hash_equals($adminPassword, $credentials['password']);

        if (!$emailMatches || !$passwordMatches) {
            return back()
                ->withErrors(['email' => 'Invalid admin credentials.'])
                ->withInput();
        }

        $request->session()->regenerate();
        $request->session()->put('admin_authenticated', true);
        $request->session()->put('admin_email', $adminEmail);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['admin_authenticated', 'admin_email']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('status', 'Logged out successfully.');
    }
}
