<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Audit;

/**
 * Keeps secrets out of the audit log: any field whose name looks like a secret is stored as "[redacted]"
 * (IAM-W4 default: "changed", never the value). Works on nested arrays too.
 *
 * KAN-173: a second net on the values themselves, for secrets under a harmless field name or typed into
 * free text (a reason): our session tokens (qc?a_/qc?r_), password hashes, JWTs (Google ID tokens)
 * and "Bearer ..." strings are cut out of every string value.
 */
final class AuditRedactor
{
    public const REDACTED = '[redacted]';

    private const SECRET = '/(^|[_.-])(otp|pin|cvv)($|[_.-])|password|passcode|passphrase|secret|token|api[_-]?key|authori[sz]ation|cookie|card[_-]?number|private[_-]?key/i';

    /** Secret-looking text inside any string value. */
    private const SECRET_VALUE = '/\bqc[scv][ar]_[A-Za-z0-9_-]{16,}|\$(2[aby]|argon2i?d?)\$[^\s"]+|\beyJ[A-Za-z0-9_-]{8,}\.eyJ[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]+|\bBearer\s+[^\s"]+/';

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
            } elseif (is_string($value)) {
                $changes[$field] = self::scrub($value);
            }
        }

        return $changes;
    }

    /** Free text (a reason, a note) with any secret-looking part replaced. */
    public static function scrub(string $text): string
    {
        return (string) preg_replace(self::SECRET_VALUE, self::REDACTED, $text);
    }
}
