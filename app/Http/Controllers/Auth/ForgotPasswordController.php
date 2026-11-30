<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     * Handle a password reset request by NUPTK.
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

        return redirect()
            ->route('password.request')
            ->with('status', "Permintaan reset kata sandi untuk NUPTK {$nuptk} telah dicatat. Silakan hubungi Kepala Sekolah atau Operator SDN 115 Turangga untuk pemulihan akses.");
    }
}
