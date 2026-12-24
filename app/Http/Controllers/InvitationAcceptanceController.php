<?php

namespace App\Http\Controllers;

use App\Actions\Users\AcceptInvitation;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvitationAcceptanceController extends Controller
{
    public function show(string $token): View|Response
    {
        $invitation = $this->findUsableInvitation($token);

        if ($invitation === null) {
            return response()->view('auth.invitation-invalid', status: 410);
        }

        return view('auth.accept-invitation', [
            'token' => $token,
            'email' => $invitation->email,
            'expiresAt' => $invitation->expires_at,
        ]);
    }

    public function store(Request $request, string $token, AcceptInvitation $action): RedirectResponse
    {
        $user = $action->handle(
            plainToken: $token,
            name: (string) $request->input('name', ''),
            password: (string) $request->input('password', ''),
            passwordConfirmation: (string) $request->input('password_confirmation', ''),
        );

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('home')
            ->with('status', __('Welcome! Your email has been verified and your account is ready.'));
    }

    private function findUsableInvitation(string $plainToken): ?UserInvitation
    {
        if (strlen($plainToken) < 32) {
            return null;
        }

        $tokenHash = hash('sha256', $plainToken);

        /** @var UserInvitation|null $invitation */
        $invitation = UserInvitation::query()
            ->where('token_hash', $tokenHash)
            ->first();

        return $invitation !== null && $invitation->isUsable()
            ? $invitation
            : null;
    }
}
