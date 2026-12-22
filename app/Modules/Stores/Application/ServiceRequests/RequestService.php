<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\ServiceRequests;

use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;
use App\Modules\Stores\Domain\Models\ServiceRequest;
use App\Support\Geo\PostgisPoint;

/**
 * POST /customer/v1/stores/service-requests: put a mobile on the list for a place. Only saves it; staff
 * start the SMS later (ENG epic).
 */
final class RequestService
{
    public function __construct(private readonly ChecksServiceability $serviceability) {}

    /**
     * @param  string|null  $ownPhone  verified mobile of the signed-in customer
     * @return bool the number was on the list before. Only told to its owner: for everyone else always
     *              false, so nobody can test whether a number is known.
     */
    public function __invoke(ServiceRequestData $data, ?string $ownPhone): bool
    {
        $check = $this->serviceability->at($data->location->latitude, $data->location->longitude);

        // Also when the store is only closed now: then waiting for an SMS makes no sense.
        if ($check->store !== null) {
            throw ServiceRequestException::alreadyServed();
        }

        $known = $ownPhone === $data->phone
            && ServiceRequest::query()->where('phone', $data->phone)->where('pincode', $data->pincode)->exists();

        // Asking again renews the consent and the 12 months, the first place stays.
        ServiceRequest::query()->upsert([[
            'phone' => $data->phone,
            'pincode' => $data->pincode,
            'area' => $data->area,
            'city' => $data->city,
            'location' => PostgisPoint::encode($data->location),
            'city_id' => $check->city?->id,
            'consent_text' => $data->consentText,
            'requested_at' => now(),
        ]], ['phone', 'pincode'], ['consent_text', 'requested_at']);

        return $known;
    }
}
