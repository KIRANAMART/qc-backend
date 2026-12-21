<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Audit;

/**
 * IAM-W4 default: email and mobile numbers in the audit log are shown masked to everyone except
 *
 * super admins (r****@kiranamart.in, ******3210). Applied when reading, so the stored log stays complete.
 */
final class MaskPersonalData
{
    private const EMAIL_FIELDS = '/(^|_)e?mail$/i';

    private const PHONE_FIELDS = '/(^|_)(phone|mobile)$/i';

    public static function email(?string $email): ?string
    {
        if ($email === null || ! str_contains($email, '@')) {
            return $email === null ? null : self::phone($email);
        }

        [$local, $domain] = explode('@', $email, 2);

        return mb_substr($local, 0, 1).'****@'.$domain;
    }

    public static function phone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $length = mb_strlen($phone);
        $visible = min(4, intdiv($length, 2));

        return str_repeat('*', $length - $visible).($visible > 0 ? mb_substr($phone, -$visible) : '');
    }

    /**
     * @param  array<array-key, mixed>  $changes
     * @return array<array-key, mixed>
     */
    public static function inChanges(array $changes): array
    {
        foreach ($changes as $field => $value) {
            $masker = match (true) {
                ! is_string($field) => null,
                preg_match(self::EMAIL_FIELDS, $field) === 1 => self::email(...),
                preg_match(self::PHONE_FIELDS, $field) === 1 => self::phone(...),
                default => null,
            };

            if ($masker !== null && is_array($value) && array_key_exists('from', $value)) {
                $changes[$field] = [
                    'from' => is_string($value['from']) ? $masker($value['from']) : $value['from'],
                    'to' => is_string($value['to'] ?? null) ? $masker($value['to']) : ($value['to'] ?? null),
                ];
            } elseif ($masker !== null && is_string($value)) {
                $changes[$field] = $masker($value);
            } elseif (is_array($value)) {
                $changes[$field] = self::inChanges($value);
            }
        }

        return $changes;
    }
}
