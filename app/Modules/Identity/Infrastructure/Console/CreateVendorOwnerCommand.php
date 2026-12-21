<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Console;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Application\Auth\IndianMobile;
use App\Modules\Identity\Application\VendorStaff\CreateVendorOwner;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Creates the owner login of a vendor from the command line (local testing, until vendor onboarding in
 * the VND module calls CreateVendorOwner). The owner gets a set-password SMS (log driver: storage/logs).
 *
 *   php artisan identity:create-vendor-owner 01JVENDOR0000000000000000 "Ravi Stores Owner" 9876543210 --email=ravi@example.test
 */
final class CreateVendorOwnerCommand extends Command
{
    protected $signature = 'identity:create-vendor-owner {vendor_id : ULID of the vendor} {name} {phone : 10-digit mobile number} {--email=}';

    protected $description = 'Create the owner login of a vendor and send the set-password SMS';

    public function handle(CreateVendorOwner $create): int
    {
        $phone = IndianMobile::normalise((string) $this->argument('phone'));
        $emailOption = $this->option('email');
        $email = is_string($emailOption) && $emailOption !== '' ? mb_strtolower(trim($emailOption)) : null;

        $validator = Validator::make(
            ['vendor_id' => $this->argument('vendor_id'), 'name' => $this->argument('name'), 'phone' => $phone, 'email' => $email],
            [
                'vendor_id' => ['required', 'ulid'],
                'name' => ['required', 'string', 'min:2', 'max:120'],
                'phone' => ['required', Rule::unique(VendorUser::class, 'phone')],
                'email' => ['nullable', 'email', Rule::unique(VendorUser::class, 'email')],
            ],
            ['phone.required' => 'Enter a valid 10-digit mobile number.'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        try {
            $owner = $create((string) $this->argument('vendor_id'), (string) $this->argument('name'), (string) $phone, $email);
        } catch (ProblemException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Owner {$owner->phone} created ({$owner->id}). The set-password link was sent by SMS (SMS_DRIVER=log: see the log).");

        return self::SUCCESS;
    }
}
