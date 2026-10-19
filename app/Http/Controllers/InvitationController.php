<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class InvitationController extends Controller
{
    public function show(string $token)
    {
        $user = User::where('invitation_token', $token)->firstOrFail();

        if (! $user->isPendingInvitation() || $user->invitationHasExpired()) {
            abort(410, 'Cette invitation n\'est plus valide. Demandez-en une nouvelle à votre gérant.');
        }

        return view('invitations.accept', ['user' => $user, 'token' => $token]);
    }

    public function store(Request $request, string $token)
    {
        $user = User::where('invitation_token', $token)->firstOrFail();

        if (! $user->isPendingInvitation() || $user->invitationHasExpired()) {
            abort(410, 'Cette invitation n\'est plus valide. Demandez-en une nouvelle à votre gérant.');
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->update([
            'password' => $validated['password'],
            'invitation_token' => null,
            'invitation_expires_at' => null,
            'invitation_accepted_at' => now(),
            'email_verified_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        \App\Models\LoginEvent::record(\App\Models\LoginEvent::LOGIN, $request, $user);

        return redirect()->route('admin.dashboard')->with('status', 'Bienvenue, votre compte est activé.');
    }
}
