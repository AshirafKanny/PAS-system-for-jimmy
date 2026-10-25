@use('App\Support\Abilities')
@use('App\Models\User')
@php
    $editing = $user->exists;
    $selectedRole = old('role', $role);
    $checked = old('permissions', $direct);
@endphp
<x-layouts.app :title="$editing ? 'Edit staff account' : 'New staff account'">
    <x-page-header :title="$editing ? $user->name : 'New staff account'" :back="route('admin.staff.index')" back-label="Staff accounts" />

    <form method="POST" action="{{ $editing ? route('admin.staff.update', $user) : route('admin.staff.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">Details</div>
                    <div class="card-body">
                        <x-input name="name" label="Full name" :value="$user->name" required />
                        <x-input name="email" type="email" label="Email address" :value="$user->email" required help="Used to sign in." />
                        <x-input name="phone" type="tel" label="Phone number (optional)" :value="$user->phone" />
                        <x-input name="password" type="password" :label="$editing ? 'Set a new password (optional)' : 'Initial password'" autocomplete="new-password" :required="! $editing"
                            :help="$editing ? 'Leave blank to keep the current password.' : 'At least 8 characters with letters and numbers. Ask them to change it after first sign-in.'" />
                        <x-input name="password_confirmation" type="password" label="Confirm password" autocomplete="new-password" :required="! $editing" />

                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input @class(['form-check-input', 'is-invalid' => $errors->has('is_active')]) type="checkbox" role="switch" name="is_active" id="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))>
                            <label class="form-check-label" for="is_active">Account active (can sign in)</label>
                            @error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">Access</div>
                    <div class="card-body">
                        <fieldset class="mb-4">
                            <legend class="form-label">Role <span class="text-danger" aria-hidden="true">*</span></legend>
                            @foreach ([User::ROLE_SCHEDULER => 'Scheduler', User::ROLE_ADMIN => 'Administrator'] as $value => $label)
                                <div class="form-check">
                                    <input @class(['form-check-input', 'is-invalid' => $errors->has('role')]) type="radio" name="role" id="role-{{ $value }}" value="{{ $value }}" @checked($selectedRole === $value)>
                                    <label class="form-check-label" for="role-{{ $value }}">
                                        {{ $label }}
                                        <span class="d-block small text-muted">{{ collect(Abilities::ROLE_DEFAULTS[$value])->map(fn ($p) => Abilities::DESCRIPTIONS[$p])->join('; ') }}</span>
                                    </label>
                                </div>
                            @endforeach
                            @error('role')<div class="text-danger small">{{ $message }}</div>@enderror
                        </fieldset>

                        <fieldset>
                            <legend class="form-label">Extra permissions</legend>
                            <p class="small text-muted">Grant individual permissions beyond the role. Permissions already included in the selected role are ignored.</p>
                            @foreach (Abilities::DESCRIPTIONS as $permission => $description)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" id="perm-{{ Str::slug($permission) }}" value="{{ $permission }}" @checked(in_array($permission, $checked, true))>
                                    <label class="form-check-label" for="perm-{{ Str::slug($permission) }}">{{ $description }}</label>
                                </div>
                            @endforeach
                        </fieldset>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create account' }}</button>
        </div>
    </form>
</x-layouts.app>
