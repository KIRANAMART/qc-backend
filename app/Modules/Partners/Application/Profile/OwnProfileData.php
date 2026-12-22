<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Profile;

/** What a vendor may change itself. The rest was checked with documents, or our staff change it. */
final readonly class OwnProfileData
{
    public function __construct(
        public string $shopName,
        public string $contactPhone,
        public string $contactEmail,
    ) {}

    /** @return array<string, string> */
    public function toArray(): array
    {
        return ['shop_name' => $this->shopName, 'contact_phone' => $this->contactPhone, 'contact_email' => $this->contactEmail];
    }
}
