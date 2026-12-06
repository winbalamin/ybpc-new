<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $user = User::query()->where('username', $credentials['username'])->first();

        if ($user === null) {
            return back()->withErrors(['username' => 'Username or password is incorrect'])->onlyInput('username');
        }

        if ($user->user_active !== 'Y') {
            return back()->withErrors(['username' => 'User account not active'])->onlyInput('username');
        }

        if ($user->login_attempt >= 3) {
            return back()->withErrors(['username' => 'User account is currently locked out'])->onlyInput('username');
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            $user->increment('login_attempt');

            return back()->withErrors(['username' => 'Username or password is incorrect'])->onlyInput('username');
        }

        $user->update(['login_attempt' => 0]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
