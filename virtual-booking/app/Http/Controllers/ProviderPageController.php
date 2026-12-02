<?php

namespace App\Http\Controllers;

use App\Models\Provider;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The page of one hosted provider: its look, and either the login form or, for its own logged-in staff,
 * its own booking requests.
 */
class ProviderPageController extends Controller
{
    public function show(Provider $provider): View
    {
        $loggedIn = Auth::guard('provider')->id() === $provider->id;

        return view('provider.show', [
            'provider' => $provider,
            'loggedIn' => $loggedIn,
            'bookings' => $loggedIn ? $provider->bookings()->latest('id')->simplePaginate(30) : null,
        ]);
    }
}
