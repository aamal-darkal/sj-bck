<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePhoneRequest;
use App\Http\Resources\UserContactResource;
use App\Models\UserContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhoneController extends Controller
{
    /**
     * The tourist's primary phone, or null.
     */
    public function show(Request $request): JsonResponse|UserContactResource
    {
        return $this->respond($this->primaryPhone($request));
    }

    /**
     * Save the primary phone; an empty value removes it. Other contacts are never touched.
     */
    public function update(UpdatePhoneRequest $request): JsonResponse|UserContactResource
    {
        $phone = $this->primaryPhone($request);
        $value = $request->validated('value');

        if ($value === null) {
            $phone?->delete();

            return $this->respond(null);
        }

        $phone ??= new UserContact(['user_id' => $request->user()->id, 'type' => 'phone', 'is_primary' => true, 'is_public' => false]);
        $phone->value = $value;
        $phone->save();

        return $this->respond($phone);
    }

    private function primaryPhone(Request $request): ?UserContact
    {
        return $request->user()->contacts()->where('type', 'phone')->where('is_primary', true)->first();
    }

    private function respond(?UserContact $phone): JsonResponse|UserContactResource
    {
        return $phone ? UserContactResource::make($phone) : response()->json(['data' => null]);
    }
}
