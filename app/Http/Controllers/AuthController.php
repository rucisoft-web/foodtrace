<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        return view('auth.login', ['demoUsers' => $this->demoUsers()]);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['username' => 'required', 'password' => 'required']);
        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password'], 'active' => true], $request->boolean('remember'))) {
            return back()->withInput()->withErrors(['username' => 'Username atau password salah.']);
        }
        $request->session()->regenerate();
        $user = Auth::user();

        // Peran lapangan langsung diarahkan ke layar handheld.
        if (! $user->allows('dashboard') && $user->allows('hh')) {
            return redirect()->route('hh.menu');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public static function demoUsers()
    {
        if (! config('foodtrace.demo_mode')) {
            return collect();
        }
        $order = array_keys(config('foodtrace.roles'));

        return User::where('active', true)->get()->sortBy(fn ($u) => array_search($u->role, $order))->values();
    }
}
