<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Domain\Enums\VendorRole;

/** Fields of the add/edit staff form (IAM-W6, one form for both). */
final readonly class VendorStaffData
{
    public function __construct(
        public string $name,
        public string $phone,
        public ?string $email,
        public VendorRole $role,
    ) {}

    /** @return array{name: string, phone: string, email: string|null, role: string} */
    public function toArray(): array
    {
        return ['name' => $this->name, 'phone' => $this->phone, 'email' => $this->email, 'role' => $this->role->value];
    }
}
