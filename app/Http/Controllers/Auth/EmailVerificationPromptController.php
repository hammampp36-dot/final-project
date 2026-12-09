<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        if ($request->user()->hasVerifiedEmail()) {
            $targetRoute = $request->user()->isAdmin()
                ? route('admin.dashboard', absolute: false)
                : route('dashboard', absolute: false);

            return redirect()->intended($targetRoute);
        }

        return view('auth.verify-email');
    }
}
