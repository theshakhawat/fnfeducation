<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ResetAdminPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class ForgotPasswordController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    /**
     * Email a reset link. The answer is the same whether or not the account
     * exists, so the form cannot be used to find admin email addresses.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        if (! Setting::canSendMail()) {
            return back()->withErrors(['email' => 'Password reset emails are not available because Mail Settings are not set up. Please ask another admin to change your password.']);
        }

        Password::sendResetLink(
            ['email' => $request->validated('email'), 'is_active' => true],
            function (User $user, string $token): void {
                ResetAdminPassword::sendTo($user, $token);
            },
        );

        return back()->with('success', 'If an active account uses this email address, a password reset link is on its way.');
    }
}
