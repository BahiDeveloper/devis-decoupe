<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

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
    public function store(LoginRequest $request)
    {
        // Si c'est une requête AJAX (validation côté client)
        if ($request->wantsJson() || $request->ajax()) {
            try {
                $request->authenticate();
                $request->session()->regenerate();
                
                return response()->json([
                    'success' => true,
                    'redirect' => route('dashboard')
                ]);
                
            } catch (ValidationException $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Identifiants incorrects.',
                    'errors' => $e->errors()
                ], 422);
            }
        }
        
        // Fallback pour formulaire classique (progressive enhancement)
        $request->authenticate();
        $request->session()->regenerate();
        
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
        
        return redirect('/');
    }
}