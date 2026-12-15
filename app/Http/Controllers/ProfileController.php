<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $showCodes = in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true);

        return view('profile.security', ['user' => $request->user(), 'showCodes' => $showCodes]);
    }

    public function recoveryCodes(Request $request)
    {
        abort_unless($request->user()->hasEnabledTwoFactorAuthentication(), 404);

        return view('profile.security', ['user' => $request->user(), 'showCodes' => true]);
    }
}
