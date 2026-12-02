<?php

namespace App\Http\Controllers;

use App\Models\Provider;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The page of one hosted provider: its look, and the login form until its own staff are logged in.
 */
class ProviderPageController extends Controller
{
    public function show(Provider $provider): View
    {
        return view('provider.show', [
            'provider' => $provider,
            'loggedIn' => Auth::guard('provider')->id() === $provider->id,
        ]);
    }
}
