<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\UpdateContactsRequest;
use App\Http\Resources\ProviderProfileResource;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    /**
     * Replace the provider's contacts with the given list.
     */
    public function update(UpdateContactsRequest $request): ProviderProfileResource
    {
        $profile = $request->user()->providerProfile;

        DB::transaction(function () use ($request, $profile): void {
            $profile->contacts()->delete();
            $profile->contacts()->createMany(array_map(
                fn (array $contact): array => [...$contact, 'value' => trim($contact['value'])],
                $request->validated('contacts'),
            ));
        });

        return ProviderProfileResource::make(ProfileController::loadDetails($profile));
    }
}
