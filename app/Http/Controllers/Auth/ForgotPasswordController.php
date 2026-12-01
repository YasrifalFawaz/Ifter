<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    /**
     * Display the forgot password card.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle a password reset request by NUPTK with rate limiting.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'nuptk' => ['required', 'string', 'max:32'],
            ],
            [
                'nuptk.required' => 'NUPTK wajib diisi.',
                'nuptk.max' => 'NUPTK maksimal 32 karakter.',
            ],
        );

        $nuptk = trim($validated['nuptk']);
        $throttleKey = 'forgot-password|'.Str::lower($nuptk).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'nuptk' => "Terlalu banyak permintaan reset. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($throttleKey, 60);
        AuditLog::record('auth.password_reset_requested', actorNuptk: $nuptk);

        return redirect()
            ->route('password.request')
            ->with('status', "Permintaan reset kata sandi untuk NUPTK {$nuptk} telah dicatat. Silakan hubungi Kepala Sekolah atau Operator SDN 115 Turangga untuk pemulihan akses.");
    }
}
