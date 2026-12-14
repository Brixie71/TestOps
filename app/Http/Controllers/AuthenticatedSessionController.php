<?php

namespace App\Http\Controllers;

use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['account_status'] = 'active';

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors([
                    'email' => 'The provided credentials do not match our records.',
                ])
                ->onlyInput('email');
        }

        // A forced password reset (§11.3) must be completed through the
        // emailed single-use link before the account can sign in again.
        if ($request->user()->password_reset_required) {
            Auth::logout();

            return back()
                ->withErrors([
                    'email' => 'A password reset is required for this account. Use the reset link emailed to you before signing in.',
                ])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $this->auditLogger->log(
            $request->user(),
            $request->user(),
            'auth.login',
        );

        return redirect()->intended('/dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        if ($user !== null) {
            $this->auditLogger->log($user, $user, 'auth.logout');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
