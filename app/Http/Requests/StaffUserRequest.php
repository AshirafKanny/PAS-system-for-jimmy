<?php

namespace App\Http\Requests;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use App\Support\Abilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StaffUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'permissions' => array_values((array) $this->input('permissions', [])),
        ]);
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', CreateNewUser::PHONE_RULE],
            'role' => ['required', Rule::in(User::STAFF_ROLES)],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(array_keys(Abilities::DESCRIPTIONS))],
            'is_active' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $target = $this->route('user');

                // Prevent administrators from locking themselves out.
                if ($target && $target->is($this->user())) {
                    if ($this->input('role') !== User::ROLE_ADMIN) {
                        $validator->errors()->add('role', 'You cannot remove your own administrator role.');
                    }
                    if (! $this->boolean('is_active')) {
                        $validator->errors()->add('is_active', 'You cannot deactivate your own account.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Enter a valid phone number, for example 0772 123456.'];
    }
}
