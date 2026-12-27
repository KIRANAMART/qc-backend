<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Application\Access\ActAsStaffMember;
use App\Modules\Identity\Application\Access\CityHeadDirectory;
use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Application\Access\RoleAccessResolver;
use App\Modules\Identity\Application\Access\SignedInCustomer;
use App\Modules\Identity\Application\Access\SignedInStaffMember;
use App\Modules\Identity\Application\Access\SignedInStaffScope;
use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Application\CustomerAuth\ApplicantMobileCodes;
use App\Modules\Identity\Application\CustomerAuth\Google\VerifiesGoogleIdToken;
use App\Modules\Identity\Application\Customers\CustomerDirectory;
use App\Modules\Identity\Application\Users\NotifyStaffMember;
use App\Modules\Identity\Application\VendorAuth\AllVendorsActive;
use App\Modules\Identity\Application\VendorAuth\EndVendorSessions;
use App\Modules\Identity\Application\VendorAuth\SignedInVendorUser;
use App\Modules\Identity\Application\VendorStaff\InviteVendorOwnerAgain;
use App\Modules\Identity\Application\VendorStaff\VendorOwnerAccounts;
use App\Modules\Identity\Application\VendorStaff\VendorPeopleDirectory;
use App\Modules\Identity\Contracts\ActsAsStaff;
use App\Modules\Identity\Contracts\ChecksVendorStatus;
use App\Modules\Identity\Contracts\ConfirmsApplicantMobile;
use App\Modules\Identity\Contracts\CreatesVendorOwner;
use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Identity\Contracts\EndsVendorSessions;
use App\Modules\Identity\Contracts\FindsCityHeads;
use App\Modules\Identity\Contracts\FindsCustomers;
use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Identity\Contracts\InvitesVendorOwner;
use App\Modules\Identity\Contracts\NotifiesStaff;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Http\Middleware\RequireStaffPermission;
use App\Modules\Identity\Http\Middleware\RequireVendorPermission;
use App\Modules\Identity\Infrastructure\Auth\CustomerTokenGuard;
use App\Modules\Identity\Infrastructure\Auth\StaffTokenGuard;
use App\Modules\Identity\Infrastructure\Auth\VendorTokenGuard;
use App\Modules\Identity\Infrastructure\Console\ArchiveAuditCommand;
use App\Modules\Identity\Infrastructure\Console\CreateStaffUserCommand;
use App\Modules\Identity\Infrastructure\Console\CreateVendorOwnerCommand;
use App\Modules\Identity\Infrastructure\Console\SyncAccessCommand;
use App\Modules\Identity\Infrastructure\Google\DisabledGoogleIdTokenVerifier;
use App\Modules\Identity\Infrastructure\Google\GoogleIdTokenVerifier;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Http\Client\Factory;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ResolvesStaffAccess::class, RoleAccessResolver::class);
        // Staff scope and city heads for other modules (KAN-259).
        $this->app->bind(CurrentStaffScope::class, SignedInStaffScope::class);
        $this->app->bind(CurrentStaffMember::class, SignedInStaffMember::class);
        // Jobs that work in the name of a staff member (KAN-407).
        $this->app->bind(ActsAsStaff::class, ActAsStaffMember::class);
        $this->app->bind(NotifiesStaff::class, NotifyStaffMember::class);
        $this->app->bind(CurrentCustomer::class, SignedInCustomer::class);
        $this->app->bind(FindsCustomers::class, CustomerDirectory::class);
        $this->app->bind(CurrentVendorUser::class, SignedInVendorUser::class);
        $this->app->bind(FindsCityHeads::class, CityHeadDirectory::class);
        // Shared audit log for every module (KAN-161).
        $this->app->bind(RecordAudit::class, AuditTrail::class);
        // Is a vendor allowed to use the portal? The Partners module binds the real check (KAN-315).
        $this->app->bindIf(ChecksVendorStatus::class, AllVendorsActive::class);
        // The first login of a new vendor, made when staff approve its application (KAN-314).
        $this->app->bind(CreatesVendorOwner::class, VendorOwnerAccounts::class);
        // SMS code for a business that registers as a vendor (KAN-316).
        $this->app->bind(ConfirmsApplicantMobile::class, ApplicantMobileCodes::class);
        // Suspend a vendor, show its people, invite its owner again: used by the Partners module (KAN-315).
        $this->app->bind(EndsVendorSessions::class, EndVendorSessions::class);
        $this->app->bind(FindsVendorPeople::class, VendorPeopleDirectory::class);
        $this->app->bind(InvitesVendorOwner::class, InviteVendorOwnerAgain::class);
        // Google ID token check for customer sign-in (KAN-162): "none" = off, "google" = real check (KAN-174).
        $this->app->bind(VerifiesGoogleIdToken::class, function (): VerifiesGoogleIdToken {
            $driver = (string) config('identity.customer.google_driver');

            return match ($driver) {
                'none' => new DisabledGoogleIdTokenVerifier,
                'google' => new GoogleIdTokenVerifier(
                    clientIds: (array) config('identity.customer.google_client_ids'),
                    cache: $this->app->make('cache')->store(),
                    http: $this->app->make(Factory::class),
                    certsUrl: (string) config('identity.customer.google_certs_url'),
                ),
                default => throw new \InvalidArgumentException("Unknown Google sign-in driver [{$driver}] (config identity.customer.google_driver)."),
            };
        });
    }

    public function boot(): void
    {
        parent::boot();

        // Guard "staff" (config/auth.php): bearer access tokens of the admin web.
        Auth::viaRequest('staff-token', new StaffTokenGuard);
        // Guard "customer": bearer access tokens of the customer web and app (KAN-162).
        Auth::viaRequest('customer-token', new CustomerTokenGuard);
        // Guard "vendor": bearer access tokens of the vendor portal (KAN-163).
        Auth::viaRequest('vendor-token', new VendorTokenGuard);

        // Route middleware "staff.permission:<code>" and {staff_user} / {role} / {audit_entry} bindings (ULID only, else 404).
        $this->app->make(Router::class)->aliasMiddleware(RequireStaffPermission::ALIAS, RequireStaffPermission::class);
        // "vendor.permission:<code>": vendor role permission + 404 for another vendor's records (KAN-163).
        $this->app->make(Router::class)->aliasMiddleware(RequireVendorPermission::ALIAS, RequireVendorPermission::class);
        Route::pattern('staff_user', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('staff_user', StaffUser::class);
        Route::pattern('role', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('role', Role::class);
        Route::pattern('audit_entry', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('audit_entry', AuditEntry::class);
        Route::pattern('vendor_user', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::model('vendor_user', VendorUser::class);
        // Only among the addresses of the signed-in customer, so an id of someone else is a 404 on every route (KAN-262).
        Route::pattern('address', '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}');
        Route::bind('address', fn (string $id): CustomerAddress => CustomerAddress::query()
            ->ownedBy((string) Auth::guard('customer')->id())
            ->findOrFail($id));

        if ($this->app->runningInConsole()) {
            $this->commands([CreateStaffUserCommand::class, CreateVendorOwnerCommand::class, SyncAccessCommand::class, ArchiveAuditCommand::class]);
        }
    }

    protected function moduleName(): string
    {
        return 'Identity';
    }
}
