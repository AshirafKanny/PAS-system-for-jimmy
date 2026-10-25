<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function update(User $user, array $input): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => [$user->isPatient() ? 'required' : 'nullable', 'string', CreateNewUser::PHONE_RULE],
        ];

        if ($user->isPatient()) {
            $rules['date_of_birth'] = ['required', 'date', 'before:today', 'after:1900-01-01'];
            $rules['clinic_number'] = ['nullable', 'string', 'max:30'];
        }

        $validated = Validator::make($input, $rules, [
            'phone.regex' => 'Enter a valid phone number, for example 0772 123456 or +256 772 123456.',
        ])->validateWithBag('updateProfileInformation');

        $emailChanged = $validated['email'] !== $user->email;

        DB::transaction(function () use ($user, $validated, $emailChanged) {
            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
            ]);

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $changed = array_keys($user->getDirty());
            $user->save();

            if ($user->isPatient()) {
                $profile = $user->patientProfile()->firstOrNew();
                $profile->fill([
                    'date_of_birth' => $validated['date_of_birth'],
                    'clinic_number' => $validated['clinic_number'] ?? null,
                ]);
                $changed = array_merge($changed, array_keys($profile->getDirty()));
                $profile->save();
            }

            if ($changed) {
                $this->audit->log('account.profile_updated', $user, ['fields' => array_values(array_diff($changed, ['email_verified_at']))]);
            }
        });

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }
    }
}
