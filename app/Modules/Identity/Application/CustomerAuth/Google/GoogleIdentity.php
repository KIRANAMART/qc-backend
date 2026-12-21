<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Google;

/** What a verified Google ID token tells us about the person. */
final readonly class GoogleIdentity
{
    public function __construct(
        // Google's stable account id ("sub"); emails can change, this does not.
        public string $subject,
        public ?string $email,
        public bool $emailVerified,
        public ?string $name,
    ) {}

    /** @return array{sub: string, email: string|null, email_verified: bool, name: string|null} */
    public function toArray(): array
    {
        return ['sub' => $this->subject, 'email' => $this->email, 'email_verified' => $this->emailVerified, 'name' => $this->name];
    }

    /** @param  array<mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            subject: (string) ($data['sub'] ?? ''),
            email: isset($data['email']) ? (string) $data['email'] : null,
            emailVerified: (bool) ($data['email_verified'] ?? false),
            name: isset($data['name']) ? (string) $data['name'] : null,
        );
    }
}
