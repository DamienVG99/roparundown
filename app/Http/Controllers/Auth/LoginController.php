<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, remember: true)) {
            return back()->withErrors(['email' => 'E-mail of wachtwoord klopt niet.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(self::homeFor($request->user()));
    }

    /** Persoonlijke inloglink voor verslaggevers: /l/{token}. */
    public function magic(Request $request, string $token): RedirectResponse
    {
        $user = User::findByLoginToken($token);
        abort_unless($user, 404);

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect(self::homeFor($user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Startscherm per rol. Elke feature-route bestaat al als placeholder. */
    public static function homeFor(User $user): string
    {
        return match ($user->role) {
            Role::Verslaggever => route('insturen.create'),
            Role::Dj => route('schermen.dj'),
            Role::Nieuwslezer => route('schermen.nieuws'),
            Role::Redactie => route('schermen.redactie'),
            default => route('regie.rundown'),
        };
    }
}
