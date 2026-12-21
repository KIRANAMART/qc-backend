<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Audit;

/**
 * Keeps secrets out of the audit log: any field whose name looks like a secret is stored as "[redacted]"
 * (IAM-W4 default: "changed", never the value). Works on nested arrays too.
 */
final class AuditRedactor
{
    public const REDACTED = '[redacted]';

    private const SECRET = '/(^|[_.-])(otp|pin|cvv)($|[_.-])|password|passcode|passphrase|secret|token|api[_-]?key|authori[sz]ation|cookie|card[_-]?number|private[_-]?key/i';

    public static function isSecret(string $field): bool
    {
        return preg_match(self::SECRET, $field) === 1;
    }

    /**
     * @param  array<array-key, mixed>  $changes
     * @return array<array-key, mixed>
     */
    public static function redact(array $changes): array
    {
        foreach ($changes as $field => $value) {
            if (is_string($field) && self::isSecret($field)) {
                $changes[$field] = is_array($value) && array_key_exists('from', $value)
                    ? ['from' => self::REDACTED, 'to' => self::REDACTED]
                    : self::REDACTED;
            } elseif (is_array($value)) {
                $changes[$field] = self::redact($value);
            }
        }

        return $changes;
    }
}
