<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\RegistrationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.register', ['role' => $request->query('role', 'donor')]);
    }

    public function store(Request $request, RegistrationService $registration): RedirectResponse
    {
        $data = $request->validate(RegistrationService::rules());

        if ($request->role !== 'rider' && ! RegistrationService::typeMatchesRole($data['role'], $data['org_type'] ?? null)) {
            return back()->withInput()->withErrors(['org_type' => 'Choose a type that matches your role.']);
        }

        $user = $registration->register($data);

        event(new Registered($user));
        Auth::login($user);

        return redirect()->route('account.status')
            ->with('success', 'Welcome to RePlate! Upload a verification document so an administrator can activate your account.');
    }
}
