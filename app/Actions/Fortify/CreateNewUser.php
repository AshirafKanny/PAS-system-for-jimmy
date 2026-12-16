<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/** Public self-registration. Always creates a patient account; staff accounts are created by an administrator. */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public const PHONE_RULE = 'regex:/^\+?[0-9][0-9 ]{8,18}$/';

    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['required', 'string', self::PHONE_RULE],
            'date_of_birth' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'password' => $this->passwordRules(),
            'privacy_consent' => ['accepted'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example 0772 123456 or +256 772 123456.',
            'privacy_consent.accepted' => 'You must accept the privacy notice to create an account.',
        ])->validate();

        return DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'password' => $input['password'],
            ]);
            // No email confirmation step: the account can be used as soon as it is created.
            $user->forceFill(['email_verified_at' => now()])->save();

            $user->patientProfile()->create(['date_of_birth' => $input['date_of_birth']]);
            $user->assignRole(User::ROLE_PATIENT);

            return $user;
        });
    }
}
