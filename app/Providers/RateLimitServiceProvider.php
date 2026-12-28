<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Api\ApiGroup;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Named rate limiters (KAN-72). Used as route middleware "throttle:<name>".
 *
 *   admin.v1 / customer.v1 / vendor.v1   every route of that API group (set by its middleware group)
 *   auth.login                           login endpoints: per IP + per identifier (email/phone)
 *   auth.otp                             OTP send endpoints: per phone + per IP, per hour
 *   auth.password                        forgot/reset password: per identifier + per IP, per hour
 *   service-requests                     "notify me when you deliver here": per IP, per hour (KAN-262)
 *
 * Over the limit Laravel throws ThrottleRequestsException; ProblemRenderer turns it into
 * 429 problem+json (code RATE_LIMITED) with Retry-After.
 */
final class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (ApiGroup::cases() as $group) {
            RateLimiter::for($group->key(), fn (Request $request): Limit => Limit::perMinute($this->limit("{$group->value}_per_minute"))
                ->by($group->key().'|'.self::userOrIp($request)));
        }

        RateLimiter::for('auth.login', function (Request $request): array {
            $limits = [Limit::perMinute($this->limit('login_per_ip_per_minute'))->by('ip|'.$request->ip())];

            if (($identifier = self::identifier($request, ['identifier', 'email', 'phone'])) !== null) {
                $limits[] = Limit::perMinute($this->limit('login_per_identifier_per_minute'))->by('id|'.$identifier);
            }

            return $limits;
        });

        RateLimiter::for('auth.password', function (Request $request): array {
            $limits = [Limit::perHour($this->limit('password_reset_per_ip_per_hour'))->by('pw-ip|'.$request->ip())];

            if (($identifier = self::identifier($request, ['identifier', 'email', 'phone'])) !== null) {
                $limits[] = Limit::perHour($this->limit('password_reset_per_identifier_per_hour'))->by('pw-id|'.$identifier);
            }

            return $limits;
        });

        RateLimiter::for('auth.otp', function (Request $request): array {
            $limits = [Limit::perHour($this->limit('otp_per_ip_per_hour'))->by('ip|'.$request->ip())];

            if (($phone = self::identifier($request, ['phone'])) !== null) {
                $limits[] = Limit::perHour($this->limit('otp_per_phone_per_hour'))->by('phone|'.$phone);
            }

            return $limits;
        });

        RateLimiter::for('service-requests', fn (Request $request): Limit => Limit::perHour($this->limit('service_requests_per_ip_per_hour'))
            ->by('service-requests|'.$request->ip()));

        RateLimiter::for('partners.uploads', fn (Request $request): Limit => Limit::perHour($this->limit('vendor_uploads_per_hour'))
            ->by('partners.uploads|'.self::userOrIp($request)));

        RateLimiter::for('catalog.request-photos', fn (Request $request): Limit => Limit::perHour($this->limit('vendor_request_photos_per_hour'))
            ->by('catalog.request-photos|'.self::userOrIp($request)));

        RateLimiter::for('inventory.stock-alerts', fn (Request $request): Limit => Limit::perMinute($this->limit('stock_alerts_per_minute'))
            ->by('inventory.stock-alerts|'.self::userOrIp($request)));

        RateLimiter::for('catalog.suggestions', fn (Request $request): Limit => Limit::perMinute($this->limit('suggestions_per_minute'))
            ->by('catalog.suggestions|'.self::userOrIp($request)));
    }

    private function limit(string $key): int
    {
        return max(1, (int) config("api.rate_limits.{$key}"));
    }

    private static function userOrIp(Request $request): string
    {
        $user = $request->user();

        return $user !== null ? 'user:'.$user->getAuthIdentifier() : 'ip:'.$request->ip();
    }

    /**
     * First non-empty field, normalised and hashed (no raw phone numbers or emails in Redis keys).
     *
     * @param  list<string>  $fields
     */
    private static function identifier(Request $request, array $fields): ?string
    {
        foreach ($fields as $field) {
            $value = $request->input($field);

            if (is_string($value) && trim($value) !== '') {
                // Phones: last 10 digits, so "98765 43210" and "+919876543210" share one counter.
                $value = $field === 'phone' ? substr(preg_replace('/\D+/', '', $value) ?? '', -10) : $value;

                return hash('sha256', mb_strtolower(trim($value)));
            }
        }

        return null;
    }
}
