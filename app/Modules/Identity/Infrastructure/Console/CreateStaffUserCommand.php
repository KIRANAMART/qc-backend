<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Console;

use App\Modules\Identity\Application\Auth\StaffIdentifier;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Creates a staff login from the command line (first super admin, local testing).
 * Staff invites from the admin web come with IAM-B2.
 *
 *   php artisan identity:create-staff admin@kiranamart.test "Super Admin" --phone=9876543210
 */
final class CreateStaffUserCommand extends Command
{
    protected $signature = 'identity:create-staff {email} {name} {--phone= : 10-digit mobile number}';

    protected $description = 'Create a staff user who can sign in to the admin web';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $phoneOption = $this->option('phone');
        $phone = is_string($phoneOption) && $phoneOption !== '' ? StaffIdentifier::normalisePhone($phoneOption) : null;
        $password = (string) $this->secret('Password (min 10, upper + lower case + number)');

        $validator = Validator::make(
            ['email' => $email, 'name' => $this->argument('name'), 'password' => $password, 'phone' => $phoneOption],
            [
                'email' => ['required', 'email', Rule::unique(StaffUser::class, 'email')],
                'name' => ['required', 'string', 'max:120'],
                'password' => ['required', Password::min(10)->mixedCase()->numbers()],
                'phone' => ['nullable', fn (string $attribute, mixed $value, \Closure $fail) => $phone === null && $value !== null ? $fail('Enter a valid 10-digit mobile number.') : null],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = StaffUser::query()->create([
            'email' => $email,
            'name' => (string) $this->argument('name'),
            'phone' => $phone,
            'password' => $password,
        ]);

        $this->info("Staff user {$user->email} created ({$user->id}).");

        return self::SUCCESS;
    }
}
