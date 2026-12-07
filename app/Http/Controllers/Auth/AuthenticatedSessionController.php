<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        //Redirección según rol
        if ($user->is_super_admin) {
            // Dashboard del súper admin
            return redirect()->intended(route('super.dashboard'));
        }

        // El mesero no tiene dashboard de negocio: lo mandamos a su propia
        // pantalla de inicio (nuevo pedido / cuentas abiertas).
        if ($user->roleNameInBusiness() === 'mesero') {
            return redirect()->intended(route('mesero.home'));
        }

        // Dashboard del admin de comercio
        return redirect()->intended(route('dashboard'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
