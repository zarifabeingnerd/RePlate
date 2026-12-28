<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Send each user to their role's dashboard (or account status page). */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isActive()) {
            return redirect()->route('account.status');
        }

        return redirect()->route($user->dashboardRoute());
    }
}
