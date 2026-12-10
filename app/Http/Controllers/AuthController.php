<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showBuyerLogin(Request $request): View|RedirectResponse
    {
        if ($user = $request->user()) {
            return $this->dashboardFor($user->role);
        }

        return view('auth.index');
    }

    public function showOwnerLogin(Request $request): View|RedirectResponse
    {
        if ($user = $request->user()) {
            return $this->dashboardFor($user->role);
        }

        return view('auth.owner');
    }

    public function loginBuyer(Request $request): RedirectResponse
    {
        return $this->attemptLogin($request, 'pembeli');
    }

    public function loginOwner(Request $request): RedirectResponse
    {
        return $this->attemptLogin($request, 'pemilik');
    }

    private function attemptLogin(Request $request, string $role): RedirectResponse
    {
        if ($user = $request->user()) {
            return $this->dashboardFor($user->role);
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $role,
        ])) {
            $message = $role === 'pemilik'
                ? 'Email atau password salah, atau akun ini bukan pemilik warung.'
                : 'Email atau password tidak sesuai dengan akun pembeli.';

            return back()
                ->withErrors([
                    'email' => $message,
                ])
                ->withInput($request->only('email', '_form_tab'));
        }

        $request->session()->regenerate();

        return $this->dashboardFor($role);
    }

    public function registerBuyer(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            return $this->dashboardFor($user->role);
        }

        foreach (['role', 'account_type'] as $field) {
            if ($request->exists($field) && $request->input($field) !== 'pembeli') {
                abort(403, 'Registrasi hanya tersedia untuk pembeli.');
            }
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $user = User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'],
            'password' => Hash::make($validated['password']),
            'role' => 'pembeli',
        ]);

        return redirect()->route('login')
            ->with('status', 'Registrasi berhasil. Silakan login menggunakan akun yang baru dibuat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $loginRoute = $user && $user->role === 'pemilik' ? 'pemilik.login' : 'login';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($loginRoute)->with('status', 'Anda telah keluar.');
    }

    private function dashboardFor(string $role): RedirectResponse
    {
        if ($role === 'pembeli') {
            return redirect()->route('pembeli.home');
        }

        if ($role === 'pemilik') {
            return redirect()->route('pemilik.dashboard');
        }

        abort(403, 'Role akun tidak valid.');
    }
}
