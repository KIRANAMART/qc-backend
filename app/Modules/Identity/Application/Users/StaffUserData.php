<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

/** Profile fields an admin can set on a staff user. Email is lower case, phone is +91XXXXXXXXXX or null. */
final readonly class StaffUserData
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
    ) {}

    /** @return array{name: string, email: string, phone: string|null} */
    public function toArray(): array
    {
        return ['name' => $this->name, 'email' => $this->email, 'phone' => $this->phone];
    }
}
