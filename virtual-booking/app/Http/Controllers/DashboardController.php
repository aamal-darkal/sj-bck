<?php

namespace App\Http\Controllers;

use App\Models\Provider;
use App\Models\ProviderBooking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The page a provider's staff would use in their own system: review incoming requests and confirm or reject them.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $providers = Provider::query()->orderBy('id')->pluck('name', 'slug')->all();
        $provider = array_key_exists((string) $request->query('provider'), $providers) ? $request->query('provider') : null;

        $bookings = ProviderBooking::query()
            ->when($provider, fn ($query, string $code) => $query->where('provider_code', $code))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('dashboard', ['bookings' => $bookings, 'providers' => $providers, 'provider' => $provider]);
    }

    public function decide(Request $request, ProviderBooking $booking): RedirectResponse
    {
        $decision = $request->validate(['decision' => ['required', 'in:confirmed,rejected']])['decision'];

        if ($booking->status === 'pending') {
            $booking->update(['status' => $decision]);
        }

        return back()->with('status', "{$booking->reference}: {$booking->status}");
    }
}
